<?php

use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use verbb\formie\errors\IntegrationException;
use verbb\formie\helpers\References;
use verbb\formie\integrations\crm\CiviCrm;
use verbb\formie\models\IntegrationSettingsContext;

class CiviCrmGroupsFixture extends CiviCrm
{
    public mixed $transport;

    protected function createDeliveryHttpHandler(): callable
    {
        return $this->transport;
    }
}

function civiCrmGroupsFixture(array &$history, array $responses, array $config = []): CiviCrmGroupsFixture
{
    // Keep the real client, auth and origin guards, replacing only network I/O.
    $transport = HandlerStack::create(new MockHandler($responses));
    $transport->push(Middleware::history($history));
    $integration = new CiviCrmGroupsFixture(array_merge([
        'name' => 'CiviCRM',
        'handle' => 'civiCrm' . uniqid(),
        'apiKey' => 'civi-synthetic-key',
        'siteKey' => 'civi-synthetic-site-key',
        'apiDomain' => 'https://example.org',
        'mapToContact' => true,
    ], $config));
    $integration->transport = $transport;

    return $integration;
}

function civiCrmJson(array $body): Response
{
    return new Response(200, ['Content-Type' => 'application/json'], json_encode($body, JSON_THROW_ON_ERROR));
}

function civiCrmRequests(array $history): array
{
    return array_map(fn($entry) => $entry['request']->getMethod() . ' ' . (string)$entry['request']->getUri(), $history);
}

// Reads a request as CiviCRM 5.69 to 6.21 does, which take API4 parameters from the `params` query or form value only.
function civiCrmGroupsParams(array $history, int $index): array
{
    $request = $history[$index]['request'];
    parse_str($request->getUri()->getQuery(), $values);

    if (str_starts_with($request->getHeaderLine('Content-Type'), 'application/x-www-form-urlencoded')) {
        parse_str((string)$request->getBody(), $body);
        $values = $body + $values;
    }

    return isset($values['params']) ? json_decode($values['params'], true, 512, JSON_THROW_ON_ERROR) : [];
}

function civiCrmSubmission(CiviCrmGroupsFixture $integration): mixed
{
    $form = formie()->form()->emailField('email')->singleLineTextField('firstName')->create();
    $token = fn(string $handle) => ['kind' => 'reference', 'value' => References::field($form->getFieldByHandle($handle)->reference)];
    $integration->contactFieldMapping = [
        'email_primary.email' => $token('email'),
        'first_name' => $token('firstName'),
    ];

    return formie()->submission($form)->with(['email' => 'reader@example.test', 'firstName' => 'Rory'])->save();
}

it('loads active groups with their types when the contact fields refresh', function(): void {
    $history = [];
    $integration = civiCrmGroupsFixture($history, [
        civiCrmJson(['values' => []]),
        civiCrmJson(['values' => [['name' => 'first_name', 'label' => 'First Name', 'input_type' => 'Text']]]),
        civiCrmJson(['values' => [
            ['id' => 4, 'title' => 'Newsletter', 'group_type:label' => ['Mailing List']],
            ['id' => 7, 'title' => 'Volunteers', 'group_type:label' => null],
            ['id' => ['bad'], 'title' => 'Broken'],
        ]]),
    ]);

    expect($integration->checkConnection(false))->toBeTrue();
    $integration->settingsContext = new IntegrationSettingsContext(['dataKey' => 'contact']);
    $groups = $integration->refreshConfig()->get('groups');

    expect(civiCrmRequests($history))->toBe([
        'GET https://example.org/civicrm/ajax/api4/Contact/getFields',
        'GET https://example.org/civicrm/ajax/api4/Contact/getFields',
        'POST https://example.org/civicrm/ajax/api4/Group/get',
    ])
        ->and(civiCrmGroupsParams($history, 2))->toBe([
            'select' => ['id', 'title', 'group_type:label'],
            'where' => [['is_active', '=', true], ['is_hidden', '=', false]],
            'orderBy' => ['title' => 'ASC'],
        ])
        ->and($groups)->toBe([
            ['id' => '4', 'name' => 'Newsletter', 'types' => ['Mailing List']],
            ['id' => '7', 'name' => 'Volunteers', 'types' => []],
        ]);
});

it('adds the new contact to each selected group', function(): void {
    $history = [];
    $integration = civiCrmGroupsFixture($history, [
        civiCrmJson(['values' => [['id' => 42]]]),
        civiCrmJson(['values' => [['id' => 501, 'group_id' => 4, 'contact_id' => 42, 'status' => 'Added']]]),
        civiCrmJson(['values' => [['id' => 502, 'group_id' => 7, 'contact_id' => 42, 'status' => 'Added']]]),
    ], ['groupIds' => ['4', '7', '4', '']]);

    $submission = civiCrmSubmission($integration);

    expect($integration->sendPayload($submission))->toBeTrue()
        ->and(civiCrmRequests($history))->toBe([
            'POST https://example.org/civicrm/ajax/api4/Contact/create',
            'POST https://example.org/civicrm/ajax/api4/GroupContact/create',
            'POST https://example.org/civicrm/ajax/api4/GroupContact/create',
        ])
        ->and(civiCrmGroupsParams($history, 1))->toBe(['values' => ['group_id' => 4, 'contact_id' => 42, 'status' => 'Added']])
        ->and(civiCrmGroupsParams($history, 2))->toBe(['values' => ['group_id' => 7, 'contact_id' => 42, 'status' => 'Added']]);
});

it('creates only the contact when no group is selected', function(): void {
    $history = [];
    $integration = civiCrmGroupsFixture($history, [civiCrmJson(['values' => [['id' => 42]]])]);

    expect($integration->sendPayload(civiCrmSubmission($integration)))->toBeTrue()
        ->and(civiCrmRequests($history))->toBe(['POST https://example.org/civicrm/ajax/api4/Contact/create']);
});

it('fails the delivery when CiviCRM does not add the contact to a group', function(): void {
    $history = [];
    $integration = civiCrmGroupsFixture($history, [
        civiCrmJson(['values' => [['id' => 42]]]),
        civiCrmJson(['error_code' => 'not-found', 'error_message' => 'Group not found']),
    ], ['groupIds' => ['9']]);

    expect(fn() => $integration->sendPayload(civiCrmSubmission($integration)))->toThrow(IntegrationException::class, 'Group not found');
});
