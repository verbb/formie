<?php

declare(strict_types=1);

use verbb\formie\base\Integration;
use verbb\formie\integrations\crm\Salesforce;
use verbb\formie\models\IntegrationConfig;
use verbb\formie\models\IntegrationField;

/**
 * A Salesforce integration whose shared config cache holds the Case and Campaign Member fields, as it does once any
 * form has refreshed with Map to Case on.
 */
function salesforceWithCachedCaseAndCampaignMember(array $settings): Salesforce
{
    $integration = new Salesforce(['name' => 'Salesforce', 'handle' => 'salesforce']);
    $integration->cache = [
        'config' => (new IntegrationConfig([
            'case' => [
                new IntegrationField(['handle' => 'Subject', 'name' => 'Subject']),
                new IntegrationField(['handle' => 'BusinessHoursId', 'name' => 'Business Hours ID', 'required' => true]),
            ],
            'campaignMember' => [
                new IntegrationField(['handle' => 'CampaignId', 'name' => 'Campaign ID', 'required' => true]),
                new IntegrationField(['handle' => 'Status', 'name' => 'Status']),
            ],
        ], $integration->getIntegrationConfigKey(), time()))->toStorage(),
    ];
    $integration->enabled = true;
    $integration->setAttributes($settings, false);
    $integration->setScenario(Integration::SCENARIO_FORM);

    return $integration;
}

it('validates the Campaign Member mapping against the Campaign Member fields', function(): void {
    $integration = salesforceWithCachedCaseAndCampaignMember([
        'mapToCampaignMember' => true,
        'campaignMemberFieldMapping' => ['CampaignId' => '701CAMPAIGN', 'Status' => 'Responded'],
    ]);

    expect($integration->validate(['campaignMemberFieldMapping']))->toBeTrue()
        ->and($integration->getErrors())->toBe([]);
});

it('requires the Campaign ID when mapping a Campaign Member', function(): void {
    $integration = salesforceWithCachedCaseAndCampaignMember([
        'mapToCampaignMember' => true,
        'campaignMemberFieldMapping' => ['Status' => 'Responded'],
    ]);

    expect($integration->validate(['campaignMemberFieldMapping']))->toBeFalse()
        ->and($integration->getFirstError('campaignMemberFieldMapping'))->toBe('Salesforce: Campaign ID must be mapped for Campaign Member.');
});

it('still validates the Case mapping against the Case fields', function(): void {
    $integration = salesforceWithCachedCaseAndCampaignMember([
        'mapToCase' => true,
        'caseFieldMapping' => ['Subject' => 'Website enquiry'],
    ]);

    expect($integration->validate(['caseFieldMapping']))->toBeFalse()
        ->and($integration->getFirstError('caseFieldMapping'))->toBe('Salesforce: Business Hours ID must be mapped for Case.');
});
