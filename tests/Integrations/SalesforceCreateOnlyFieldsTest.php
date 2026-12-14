<?php

declare(strict_types=1);

use verbb\formie\integrations\crm\Salesforce;
use verbb\formie\models\IntegrationField;
use verbb\formie\models\IntegrationSettingsContext;

/**
 * Refreshes one Salesforce object's fields from a describe response.
 *
 * @return IntegrationField[]
 */
function salesforceDescribedFields(string $dataKey, array $fields): array
{
    $integration = new class(['name' => 'Salesforce', 'handle' => 'salesforce']) extends Salesforce {
        public array $described = [];

        public static function supportsConnection(): bool
        {
            return false;
        }

        public function request(string $method, string $uri, array $options = []): mixed
        {
            return str_ends_with($uri, '/describe') ? ['fields' => $this->described] : ['records' => []];
        }
    };
    $integration->described = array_map(static fn(array $field) => $field + [
        'label' => $field['name'],
        'type' => 'string',
        'createable' => true,
        'updateable' => true,
        'nillable' => true,
        'defaultedOnCreate' => false,
    ], $fields);
    $integration->{'mapTo' . ucfirst($dataKey)} = true;
    $integration->settingsContext = new IntegrationSettingsContext(['dataKey' => $dataKey]);

    return $integration->fetchConfig()->get($dataKey);
}

it('lists the fields Salesforce allows on insert for objects that are only created', function(string $dataKey): void {
    $fields = salesforceDescribedFields($dataKey, [
        ['name' => 'CreateOnly', 'updateable' => false, 'nillable' => false],
        ['name' => 'UpdateOnly', 'createable' => false],
        ['name' => 'ReadOnly', 'createable' => false, 'updateable' => false],
    ]);
    $described = array_values(array_filter($fields, static fn(IntegrationField $field) => $field->handle !== 'CampaignId'));

    expect(array_column($described, 'handle'))->toBe(['CreateOnly'])
        ->and((bool)$described[0]->required)->toBeTrue();
})->with(['lead', 'opportunity', 'account', 'case', 'campaignMember']);

it('lists only editable Contact fields, as delivery can update an existing Contact', function(): void {
    $fields = salesforceDescribedFields('contact', [
        ['name' => 'CreateOnly', 'updateable' => false],
        ['name' => 'LastName'],
    ]);

    expect(array_column($fields, 'handle'))->toBe(['LastName']);
});

it('does not list the Campaign Member fields Formie sets itself', function(): void {
    $fields = salesforceDescribedFields('campaignMember', [
        ['name' => 'CampaignId', 'type' => 'reference', 'updateable' => false, 'nillable' => false],
        ['name' => 'LeadId', 'type' => 'reference', 'updateable' => false],
        ['name' => 'ContactId', 'type' => 'reference', 'updateable' => false],
        ['name' => 'Status', 'type' => 'picklist'],
    ]);

    expect(array_column($fields, 'handle'))->toBe(['CampaignId', 'Status']);
});

it('does not require insert-only fields that Salesforce fills in', function(): void {
    // Salesforce's "Set Audit Fields upon Record Creation" permission makes these createable.
    $fields = salesforceDescribedFields('lead', [
        ['name' => 'CreatedDate', 'type' => 'datetime', 'updateable' => false, 'nillable' => false, 'defaultedOnCreate' => true],
        ['name' => 'OwnerId', 'type' => 'reference', 'nillable' => false, 'defaultedOnCreate' => true],
    ]);

    expect(array_map(static fn($required) => (bool)$required, array_column($fields, 'required', 'handle')))->toBe(['CreatedDate' => false, 'OwnerId' => true]);
});
