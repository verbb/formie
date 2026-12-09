<?php

declare(strict_types=1);

use craft\errors\GqlException;
use craft\helpers\StringHelper;
use craft\models\GqlSchema;
use verbb\formie\elements\Form;
use verbb\formie\Formie;

function dateLimitGraphqlSettings(Form $form): array
{
    $gql = Craft::$app->getGql();
    $previous = null;

    try {
        $previous = $gql->getActiveSchema();
    } catch (GqlException) {
    }

    $schema = new GqlSchema([
        'name' => 'Date limit settings',
        'uid' => StringHelper::UUID(),
        'scope' => ["formieForms.{$form->uid}:read"],
    ]);

    $gql->flushCaches();
    $gql->setActiveSchema($schema);

    try {
        $result = $gql->executeQuery($schema, '{ formieForm(handle: "' . $form->handle . '") { formFields { ... on Field_Date { minDate maxDate } } } }');
    } finally {
        $gql->flushCaches();
        $gql->setActiveSchema($previous);
    }

    expect($result['errors'] ?? [])->toBe([]);

    return json_decode(json_encode($result['data']['formieForm']['formFields'][0]), true);
}

function createDateLimitGraphqlForm(): Form
{
    $form = formie()->form()->dateField('eventDate', [
        'displayType' => 'datePicker',
        'minDateOption' => 'date',
        'minDate' => '2026-01-05',
        'maxDateOption' => 'date',
        'maxDate' => '2026-12-20',
    ])->create();

    return Formie::$plugin->getForms()->getFormById($form->id);
}

it('returns specific min and max dates', function (): void {
    expect(dateLimitGraphqlSettings(createDateLimitGraphqlForm()))->toBe([
        'minDate' => '2026-01-05T00:00:00',
        'maxDate' => '2026-12-20T00:00:00',
    ]);
});

it('returns null for limits changed away from a specific date', function (string $option): void {
    $form = createDateLimitGraphqlForm();
    $field = $form->getFieldByHandle('eventDate');
    $field->minDateOption = $option;
    $field->maxDateOption = $option;

    expect(Craft::$app->getElements()->saveElement($form))->toBeTrue();

    $form = Formie::$plugin->getForms()->getFormById($form->id);
    $field = $form->getFieldByHandle('eventDate');

    // The builder keeps the previous date in settings when the option changes, as this save does.
    expect($field->minDateOption)->toBe($option)
        ->and($field->minDate)->toBeInstanceOf(DateTime::class)
        ->and(dateLimitGraphqlSettings($form))->toBe(['minDate' => null, 'maxDate' => null]);
})->with([
    'none' => [''],
    'today' => ['today'],
]);
