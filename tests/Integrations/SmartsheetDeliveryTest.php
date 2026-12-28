<?php

use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use verbb\formie\errors\IntegrationException;
use verbb\formie\Formie;
use verbb\formie\helpers\References;
use verbb\formie\integrations\miscellaneous\Smartsheet;

class SmartsheetDeliveryFixture extends Smartsheet
{
    public mixed $transport;

    protected function createDeliveryHttpHandler(): callable
    {
        return $this->transport;
    }
}

function smartsheetDeliveryFixture(array &$history, array $responses, array $config = []): SmartsheetDeliveryFixture
{
    // Keep the real client, auth and origin guards, replacing only network I/O.
    $transport = HandlerStack::create(new MockHandler($responses));
    $transport->push(Middleware::history($history));
    $integration = new SmartsheetDeliveryFixture(array_merge([
        'name' => 'Smartsheet',
        'handle' => 'smartsheet' . uniqid(),
        'accessToken' => 'ss-synthetic-token',
        'region' => 'us',
        'sheetId' => '4583173393803140',
    ], $config));
    $integration->transport = $transport;

    return $integration;
}

function smartsheetJson(array $body): Response
{
    return new Response(200, ['Content-Type' => 'application/json'], json_encode($body, JSON_THROW_ON_ERROR));
}

function smartsheetRequests(array $history): array
{
    return array_map(fn($entry) => $entry['request']->getMethod() . ' ' . rawurldecode((string)$entry['request']->getUri()), $history);
}

function smartsheetColumns(): array
{
    return ['data' => [
        ['id' => 101, 'title' => 'Name', 'type' => 'TEXT_NUMBER', 'primary' => true],
        ['id' => 102, 'title' => 'Row ID', 'type' => 'TEXT_NUMBER', 'systemColumnType' => 'AUTO_NUMBER'],
        ['id' => 103, 'title' => 'Total', 'type' => 'TEXT_NUMBER', 'formula' => '=SUM([Score]@row)'],
        ['id' => 104, 'title' => 'Subscribed', 'type' => 'CHECKBOX'],
        ['id' => 105, 'title' => 'Start', 'type' => 'DATE'],
        ['id' => 106, 'title' => 'Topics', 'type' => 'MULTI_PICKLIST', 'options' => ['News', 'Events']],
        ['id' => 107, 'title' => 'Modified', 'type' => 'DATETIME', 'systemColumnType' => 'MODIFIED_DATE'],
        ['id' => 108, 'title' => 'Owner', 'type' => 'CONTACT_LIST'],
    ]];
}

function smartsheetMappedSubmission(SmartsheetDeliveryFixture $integration): mixed
{
    $form = formie()->form()
        ->singleLineTextField('name')
        ->agreeField('subscribed')
        ->dateField('start')
        ->checkboxesField('topics', ['options' => [['label' => 'News', 'value' => 'News'], ['label' => 'Events', 'value' => 'Events']]])
        ->emailField('owner')
        ->create();
    $token = fn(string $handle) => ['kind' => 'reference', 'value' => References::field($form->getFieldByHandle($handle)->reference)];
    $integration->fieldMapping = [
        '101' => $token('name'),
        '104' => $token('subscribed'),
        '105' => $token('start'),
        '106' => $token('topics'),
        '108' => $token('owner'),
    ];

    return formie()->submission($form)->with([
        'name' => 'Rory',
        'subscribed' => true,
        'start' => '2027-02-03',
        'topics' => ['News', 'Events'],
        'owner' => 'owner@example.test',
    ])->save();
}

it('is registered as a miscellaneous integration', function(): void {
    expect(Formie::$plugin->getIntegrations()->getAllIntegrationTypes()['miscellaneous'])->toContain(Smartsheet::class);
});

it('loads each sheet with only the columns the API can write to', function(): void {
    $history = [];
    $integration = smartsheetDeliveryFixture($history, [
        smartsheetJson(['id' => 1, 'email' => 'owner@example.test']),
        smartsheetJson(['data' => [['id' => 4583173393803140, 'name' => 'Enquiries']]]),
        smartsheetJson(smartsheetColumns()),
    ]);

    expect($integration->checkConnection(false))->toBeTrue();
    $sheets = $integration->refreshConfig()->get('sheets');

    expect(smartsheetRequests($history))->toBe([
        'GET https://api.smartsheet.com/2.0/users/me',
        'GET https://api.smartsheet.com/2.0/sheets?includeAll=true',
        'GET https://api.smartsheet.com/2.0/sheets/4583173393803140/columns?includeAll=true',
    ])
        ->and($history[0]['request']->getHeaderLine('Authorization'))->toBe('Bearer ss-synthetic-token')
        ->and($sheets[0]['id'])->toBe('4583173393803140')
        ->and($sheets[0]['name'])->toBe('Enquiries')
        ->and(array_column($sheets[0]['fields'], 'name'))->toBe(['Name', 'Subscribed', 'Start', 'Topics', 'Owner'])
        ->and((bool)$sheets[0]['fields'][0]['required'])->toBeTrue()
        ->and(array_column($sheets[0]['fields'], 'type'))->toBe(['string', 'boolean', 'date', 'array', 'string']);
});

it('uses the API host for the account region', function(string $region, string $host): void {
    $history = [];
    $integration = smartsheetDeliveryFixture($history, [smartsheetJson(['id' => 1])], ['region' => $region]);

    expect($integration->checkConnection(false))->toBeTrue()
        ->and(smartsheetRequests($history))->toBe(["GET https://{$host}/2.0/users/me"]);
})->with([
    'US' => ['us', 'api.smartsheet.com'],
    'EU' => ['eu', 'api.smartsheet.eu'],
    'AU' => ['au', 'api.smartsheet.au'],
]);

it('adds a row with values shaped for each column type', function(): void {
    $history = [];
    $integration = smartsheetDeliveryFixture($history, [
        smartsheetJson(['id' => 1]),
        smartsheetJson(['data' => [['id' => 4583173393803140, 'name' => 'Enquiries']]]),
        smartsheetJson(smartsheetColumns()),
        smartsheetJson(['message' => 'SUCCESS', 'resultCode' => 0, 'result' => ['id' => 7670198317295492, 'rowNumber' => 4]]),
    ]);
    $integration->checkConnection(false);
    $integration->refreshConfig();

    $submission = smartsheetMappedSubmission($integration);

    expect($integration->sendPayload($submission))->toBeTrue()
        ->and(smartsheetRequests($history)[3])->toBe('POST https://api.smartsheet.com/2.0/sheets/4583173393803140/rows')
        ->and(json_decode((string)$history[3]['request']->getBody(), true))->toBe([
            'toBottom' => true,
            'cells' => [
                ['columnId' => 101, 'value' => 'Rory', 'strict' => false],
                ['columnId' => 104, 'value' => true, 'strict' => false],
                ['columnId' => 105, 'value' => '2027-02-03', 'strict' => false],
                ['columnId' => 106, 'objectValue' => ['objectType' => 'MULTI_PICKLIST', 'values' => ['News', 'Events']]],
                ['columnId' => 108, 'value' => 'owner@example.test', 'strict' => false],
            ],
        ]);
});

it('fails the delivery when Smartsheet returns no row', function(): void {
    $history = [];
    $integration = smartsheetDeliveryFixture($history, [smartsheetJson(['errorCode' => 1006, 'message' => 'Not Found'])]);
    $form = formie()->form()->singleLineTextField('name')->create();
    $integration->fieldMapping = ['101' => ['kind' => 'reference', 'value' => References::field($form->getFieldByHandle('name')->reference)]];

    $submission = formie()->submission($form)->with(['name' => 'Rory'])->save();

    expect(fn() => $integration->sendPayload($submission))->toThrow(IntegrationException::class, 'Not Found');
});
