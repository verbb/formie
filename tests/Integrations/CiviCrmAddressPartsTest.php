<?php

declare(strict_types=1);

use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use verbb\formie\helpers\References;
use verbb\formie\integrations\crm\CiviCrm;
use verbb\formie\models\IntegrationSettingsContext;

class CiviCrmAddressFixture extends CiviCrm
{
    public mixed $transport;

    protected function createDeliveryHttpHandler(): callable
    {
        return $this->transport;
    }
}

function civiCrmAddressFixture(array &$history, array $responses): CiviCrmAddressFixture
{
    $transport = HandlerStack::create(new MockHandler(array_map(
        fn(array $body) => new Response(200, ['Content-Type' => 'application/json'], json_encode($body, JSON_THROW_ON_ERROR)),
        $responses,
    )));
    $transport->push(Middleware::history($history));
    $integration = new CiviCrmAddressFixture([
        'name' => 'CiviCRM',
        'handle' => 'civiCrm' . uniqid(),
        'apiKey' => 'civi-synthetic-key',
        'siteKey' => 'civi-synthetic-site-key',
        'apiDomain' => 'https://example.org',
        'mapToContact' => true,
    ]);
    $integration->transport = $transport;

    return $integration;
}

it('offers each part of an address in place of the address record CiviCRM lists', function(): void {
    $history = [];
    $integration = civiCrmAddressFixture($history, [
        ['values' => []],
        ['values' => [
            ['name' => 'first_name', 'label' => 'First Name', 'input_type' => 'Text'],
            ['name' => 'address_primary', 'label' => 'Primary Address', 'data_type' => 'Integer', 'fk_entity' => 'Address'],
            ['name' => 'address_billing', 'label' => 'Billing Address', 'data_type' => 'Integer', 'fk_entity' => 'Address'],
        ]],
        ['values' => []],
    ]);

    expect($integration->checkConnection(false))->toBeTrue();
    $integration->settingsContext = new IntegrationSettingsContext(['dataKey' => 'contact']);
    $fields = array_column(array_map(fn($field) => ['handle' => $field->handle, 'name' => $field->name], $integration->refreshConfig()->get('contact')), 'name', 'handle');

    expect(array_slice($fields, 0, 9))->toBe([
        'first_name' => 'First Name',
        'address_primary__street_address' => 'Primary Address: Address 1',
        'address_primary__supplemental_address_1' => 'Primary Address: Address 2',
        'address_primary__supplemental_address_2' => 'Primary Address: Address 3',
        'address_primary__city' => 'Primary Address: City',
        'address_primary__state_province_id' => 'Primary Address: State / Province',
        'address_primary__postal_code' => 'Primary Address: ZIP / Postal Code',
        'address_primary__country_id' => 'Primary Address: Country',
        'address_billing__street_address' => 'Billing Address: Address 1',
    ])
        ->and($fields)->toHaveCount(15)
        ->and($fields)->not->toHaveKey('address_primary');
});

it('sends mapped address parts the way CiviCRM reads them', function(array $answers, array $expected): void {
    $history = [];
    $integration = civiCrmAddressFixture($history, [['values' => [['id' => 42]]]]);
    $form = formie()->form()->singleLineTextField('firstName')->singleLineTextField('street')->singleLineTextField('city')->singleLineTextField('state')->singleLineTextField('country')->create();
    $token = fn(string $handle) => ['kind' => 'reference', 'value' => References::field($form->getFieldByHandle($handle)->reference)];
    $integration->contactFieldMapping = [
        'first_name' => $token('firstName'),
        'address_primary__street_address' => $token('street'),
        'address_primary__city' => $token('city'),
        'address_primary__state_province_id' => $token('state'),
        'address_primary__country_id' => $token('country'),
    ];
    $submission = formie()->submission($form)->with(['firstName' => 'Rory'] + $answers)->save();

    expect($integration->sendPayload($submission))->toBeTrue();
    parse_str((string)$history[0]['request']->getBody(), $body);

    expect(json_decode($body['params'], true)['values'])->toBe(['first_name' => 'Rory'] + $expected);
})->with([
    // CiviCRM ignores a state or country unless it's told whether it has the code or the name.
    'codes' => [
        ['street' => '1 Main St', 'city' => 'Perth', 'state' => 'WA', 'country' => 'AU'],
        ['address_primary.street_address' => '1 Main St', 'address_primary.city' => 'Perth', 'address_primary.state_province_id:abbr' => 'WA', 'address_primary.country_id:abbr' => 'AU'],
    ],
    'names' => [
        ['street' => '1 Main St', 'city' => 'Perth', 'state' => 'Western Australia', 'country' => 'Australia'],
        ['address_primary.street_address' => '1 Main St', 'address_primary.city' => 'Perth', 'address_primary.state_province_id:label' => 'Western Australia', 'address_primary.country_id:label' => 'Australia'],
    ],
    // Blank parts would still create an empty address on the contact.
    'blank' => [
        ['street' => '', 'city' => '', 'state' => '', 'country' => ''],
        [],
    ],
    'partly blank' => [
        ['street' => '', 'city' => 'Perth', 'state' => '', 'country' => ''],
        ['address_primary.city' => 'Perth'],
    ],
]);

it('leaves out a whole address mapped before its parts could be', function(): void {
    // CiviCRM refused the contact over these, and the form builder no longer lists them to be cleared.
    $history = [];
    $integration = civiCrmAddressFixture($history, [['values' => [['id' => 42]]]]);
    $form = formie()->form()->singleLineTextField('firstName')->singleLineTextField('address')->create();
    $token = fn(string $handle) => ['kind' => 'reference', 'value' => References::field($form->getFieldByHandle($handle)->reference)];
    $integration->contactFieldMapping = ['first_name' => $token('firstName'), 'address_primary' => $token('address'), 'address_billing' => $token('address')];

    expect($integration->sendPayload(formie()->submission($form)->with(['firstName' => 'Rory', 'address' => '1 Main St'])->save()))->toBeTrue();
    parse_str((string)$history[0]['request']->getBody(), $body);

    expect(json_decode($body['params'], true)['values'])->toBe(['first_name' => 'Rory']);
});
