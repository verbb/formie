<?php

use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use verbb\formie\errors\IntegrationException;
use verbb\formie\Formie;
use verbb\formie\helpers\References;
use verbb\formie\integrations\crm\LeadSquared;
use verbb\formie\models\IntegrationSettingsContext;

class LeadSquaredDeliveryFixture extends LeadSquared
{
    public mixed $transport;

    protected function createDeliveryHttpHandler(): callable
    {
        return $this->transport;
    }
}

function leadSquaredFixture(array &$history, array $responses, array $config = []): LeadSquaredDeliveryFixture
{
    // Keep the real client, headers and origin guards, replacing only network I/O.
    $transport = HandlerStack::create(new MockHandler($responses));
    $transport->push(Middleware::history($history));
    $integration = new LeadSquaredDeliveryFixture(array_merge([
        'name' => 'LeadSquared',
        'handle' => 'leadSquared' . uniqid(),
        'accessKey' => 'u$synthetic-access',
        'secretKey' => 'synthetic-secret',
        'apiHost' => 'https://api-us11.leadsquared.com/v2/',
        'mapToLead' => true,
    ], $config));
    $integration->transport = $transport;

    return $integration;
}

function leadSquaredJson(array $body, int $status = 200): Response
{
    return new Response($status, ['Content-Type' => 'application/json'], json_encode($body, JSON_THROW_ON_ERROR));
}

function leadSquaredMetadata(): array
{
    return [
        ['SchemaName' => 'FirstName', 'DisplayName' => 'First Name', 'DataType' => 'String', 'IsMandatory' => false, 'IsReadOnly' => false],
        ['SchemaName' => 'EmailAddress', 'DisplayName' => 'Email', 'DataType' => 'Email', 'IsMandatory' => true, 'IsReadOnly' => false],
        ['SchemaName' => 'Phone', 'DisplayName' => 'Phone Number', 'DataType' => 'Phone', 'IsMandatory' => false, 'IsReadOnly' => false],
        ['SchemaName' => 'mx_Budget', 'DisplayName' => 'Budget', 'DataType' => 'Number', 'IsMandatory' => false, 'IsReadOnly' => false],
        ['SchemaName' => 'mx_Interest', 'DisplayName' => 'Interest', 'DataType' => 'Select', 'IsMandatory' => false, 'IsReadOnly' => false, 'Options' => [['Value' => 'Sales', 'Text' => 'Sales'], ['Value' => 'Support', 'Text' => 'Support']]],
        ['SchemaName' => 'Score', 'DisplayName' => 'Score', 'DataType' => 'Number', 'IsMandatory' => false, 'IsReadOnly' => true],
    ];
}

it('is registered as a CRM integration', function(): void {
    expect(Formie::$plugin->getIntegrations()->getAllIntegrationTypes()['crm'])->toContain(LeadSquared::class);
});

it('loads writable lead fields from the account host with the key headers', function(): void {
    $history = [];
    $integration = leadSquaredFixture($history, [
        leadSquaredJson([['SchemaName' => 'EmailAddress']]),
        leadSquaredJson(leadSquaredMetadata()),
    ], ['settingsContext' => new IntegrationSettingsContext(['dataKey' => 'lead'])]);

    expect($integration->checkConnection(false))->toBeTrue();
    $fields = $integration->refreshConfig()->get('lead');

    expect(array_map(fn($entry) => $entry['request']->getMethod() . ' ' . (string)$entry['request']->getUri(), $history))->toBe([
        'GET https://api-us11.leadsquared.com/v2/LeadManagement.svc/LeadsMetaData.Get?excludeOptionSets=1',
        'GET https://api-us11.leadsquared.com/v2/LeadManagement.svc/LeadsMetaData.Get',
    ])
        ->and($history[0]['request']->getHeaderLine('x-LSQ-AccessKey'))->toBe('u$synthetic-access')
        ->and($history[0]['request']->getHeaderLine('x-LSQ-SecretKey'))->toBe('synthetic-secret')
        ->and(array_column($fields, 'handle'))->toBe(['FirstName', 'EmailAddress', 'Phone', 'mx_Budget', 'mx_Interest'])
        ->and(array_column($fields, 'type'))->toBe(['string', 'string', 'phone', 'number', 'string'])
        ->and((bool)$fields[1]['required'])->toBeTrue()
        ->and(array_column($fields[4]['options']['options'], 'value'))->toBe(['Sales', 'Support']);
});

it('creates or updates the lead with attribute pairs matched on email', function(): void {
    $history = [];
    $integration = leadSquaredFixture($history, [
        leadSquaredJson(['Status' => 'Success', 'Message' => ['Id' => 'lead-guid-1', 'AffectedRows' => 1]]),
    ]);
    $form = formie()->form()->emailField('email')->singleLineTextField('firstName')->singleLineTextField('lastName')->numberField('budget')->create();
    $token = fn(string $handle) => ['kind' => 'reference', 'value' => References::field($form->getFieldByHandle($handle)->reference)];
    $integration->leadFieldMapping = [
        'EmailAddress' => $token('email'),
        'FirstName' => $token('firstName'),
        'LastName' => $token('lastName'),
        'mx_Budget' => $token('budget'),
    ];
    $submission = formie()->submission($form)->with(['email' => 'lead@example.test', 'firstName' => 'Lee', 'budget' => 5000])->save();

    expect($integration->sendPayload($submission))->toBeTrue()
        ->and($history)->toHaveCount(1)
        ->and($history[0]['request']->getMethod() . ' ' . $history[0]['request']->getUri())->toBe('POST https://api-us11.leadsquared.com/v2/LeadManagement.svc/Lead.CreateOrUpdate')
        ->and(json_decode((string)$history[0]['request']->getBody(), true))->toBe([
            ['Attribute' => 'EmailAddress', 'Value' => 'lead@example.test'],
            ['Attribute' => 'FirstName', 'Value' => 'Lee'],
            ['Attribute' => 'mx_Budget', 'Value' => '5000'],
            ['Attribute' => 'SearchBy', 'Value' => 'EmailAddress'],
        ]);
});

it('matches on phone when no email is mapped', function(): void {
    $history = [];
    $integration = leadSquaredFixture($history, [
        leadSquaredJson(['Status' => 'Success', 'Message' => ['Id' => 'lead-guid-2']]),
    ]);
    $form = formie()->form()->singleLineTextField('phone')->create();
    $integration->leadFieldMapping = ['Phone' => ['kind' => 'reference', 'value' => References::field($form->getFieldByHandle('phone')->reference)]];

    expect($integration->sendPayload(formie()->submission($form)->with(['phone' => '+61 400 000 000'])->save()))->toBeTrue()
        ->and(json_decode((string)$history[0]['request']->getBody(), true))->toBe([
            ['Attribute' => 'Phone', 'Value' => '+61 400 000 000'],
            ['Attribute' => 'SearchBy', 'Value' => 'Phone'],
        ]);
});

it('fails the delivery on a LeadSquared error', function(): void {
    $history = [];
    $integration = leadSquaredFixture($history, [
        leadSquaredJson(['Status' => 'Error', 'ExceptionType' => 'MXInvalidInputException', 'ExceptionMessage' => 'Invalid email'], 500),
    ]);
    $form = formie()->form()->emailField('email')->create();
    $integration->leadFieldMapping = ['EmailAddress' => ['kind' => 'reference', 'value' => References::field($form->getFieldByHandle('email')->reference)]];
    $submission = formie()->submission($form)->with(['email' => 'lead@example.test'])->save();

    expect(fn() => $integration->sendPayload($submission))->toThrow(IntegrationException::class);
});

it('only sends the keys to a LeadSquared API host', function(string $host, bool $valid): void {
    $integration = new LeadSquared(['name' => 'LeadSquared', 'handle' => 'leadSquared' . uniqid(), 'accessKey' => 'a', 'secretKey' => 'b', 'apiHost' => $host]);
    $integration->validate(['apiHost']);

    expect($integration->hasErrors('apiHost'))->toBe(!$valid);
})->with([
    'regional host' => ['https://api-in21.leadsquared.com', true],
    'host with version path' => ['https://api.leadsquared.com/v2/', true],
    'host without scheme' => ['api-us11.leadsquared.com', true],
    'other host' => ['https://api.leadsquared.com.example.test', false],
    'plain http' => ['http://api.leadsquared.com', false],
]);
