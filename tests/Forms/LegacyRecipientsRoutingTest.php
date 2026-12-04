<?php

use verbb\formie\fields\Recipients;

// Formie 2 and 3 never checked Recipients option values. Forms used an option's own label as its value to route
// enquiries, with notification conditions deciding who gets the email. The upgrade migration and the importer keep
// these options, and the form must still save afterwards.
function legacyRoutingOptions(): array
{
    return [
        ['label' => 'Select type of enquiry', 'value' => 'feedback@example.test', 'isDefault' => true],
        ['label' => 'General', 'value' => 'General'],
        ['label' => 'Media Request', 'value' => 'Media Request'],
    ];
}

it('saves Recipients options that use their own label as a routing value', function () {
    $form = formie()->form()->recipientsField('enquiryType', ['displayType' => 'dropdown', 'options' => legacyRoutingOptions()])->create();
    $field = $form->getFieldByHandle('enquiryType');

    expect(array_column($field->options, 'value'))->toBe(['feedback@example.test', 'General', 'Media Request']);

    $field->validateOptions();
    expect($field->hasErrors('options'))->toBeFalse(json_encode($field->getErrors()));
});

it('still refuses Recipients option values that are neither an email nor the option label', function (array $option, string $message) {
    $field = new Recipients(['displayType' => 'dropdown', 'options' => [$option]]);
    $field->validateOptions();

    expect($field->getErrors('options'))->toBe([$message]);
})->with([
    'an address without a domain' => [['label' => 'Test', 'value' => 'testing@sgroup'], '“testing@sgroup” is not a valid email address.'],
    'a label with an @ as its own value' => [['label' => 'team@sales', 'value' => 'team@sales'], '“team@sales” is not a valid email address.'],
    'another word' => [['label' => 'Sales', 'value' => 'sales'], '“sales” is not a valid email address.'],
]);
