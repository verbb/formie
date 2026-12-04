<?php

use verbb\formie\fields\FileUpload;
use verbb\formie\integrations\crm\Salesforce;
use verbb\formie\models\IntegrationField;

// Formie 3 skipped these checks on save, though the settings failed every submission that reached them. Formie 4
// refuses the save, so the message has to say where the editor goes to fix it. The builder lists it at the top.
it('names the integration and object when a required mapping is missing', function () {
    $integration = new Salesforce(['name' => 'Salesforce']);
    $integration->opportunityFieldMapping = [];
    $integration->validateFieldMapping('opportunityFieldMapping', [
        new IntegrationField(['handle' => 'Name', 'name' => 'Name', 'required' => true]),
    ]);

    expect($integration->getErrors('opportunityFieldMapping'))->toBe(['Salesforce: Name must be mapped for Opportunity.']);

    $integration->clearErrors();
    $integration->validateFieldMapping('campaignMemberFieldMapping', [
        new IntegrationField(['handle' => 'CampaignId', 'name' => 'Campaign ID', 'required' => true]),
    ]);

    expect($integration->getErrors('campaignMemberFieldMapping'))->toBe(['Salesforce: Campaign ID must be mapped for Campaign Member.']);
});

it('names the field when a File Upload field has no Upload Location', function () {
    $field = new FileUpload(['label' => 'Upload your CV', 'handle' => 'cv', 'uploadLocationSource' => null]);
    $field->validate(['uploadLocationSource']);

    expect($field->getErrors('uploadLocationSource'))->toBe(['Upload Location must be selected for the Upload your CV field.']);
});
