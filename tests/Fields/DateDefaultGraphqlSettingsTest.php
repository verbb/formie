<?php

declare(strict_types=1);

use craft\errors\GqlException;
use craft\helpers\StringHelper;
use craft\models\GqlSchema;
use verbb\formie\elements\Form;
use verbb\formie\fields\subfields\DateDate;
use verbb\formie\fields\subfields\DateTime as DateTimeSubfield;
use verbb\formie\Formie;

function dateDefaultGraphqlSettings(Form $form): array
{
    $gql = Craft::$app->getGql();
    $previous = null;

    try {
        $previous = $gql->getActiveSchema();
    } catch (GqlException) {
    }

    $schema = new GqlSchema([
        'name' => 'Date default settings',
        'uid' => StringHelper::UUID(),
        'scope' => ["formieForms.{$form->uid}:read"],
    ]);

    $gql->flushCaches();
    $gql->setActiveSchema($schema);

    try {
        $result = $gql->executeQuery($schema, '{ formieForm(handle: "' . $form->handle . '") { formFields { ... on Field_Date { defaultValue defaultDate fields { handle defaultValue } } } } }');
    } finally {
        $gql->flushCaches();
        $gql->setActiveSchema($previous);
    }

    expect($result['errors'] ?? [])->toBe([]);

    $field = json_decode(json_encode($result['data']['formieForm']['formFields'][0]), true);
    $field['fields'] = array_column($field['fields'], 'defaultValue', 'handle');

    return $field;
}

function createDateDefaultGraphqlForm(array $config): Form
{
    $form = formie()->form()->dateField('eventDate', $config)->create();

    return Formie::$plugin->getForms()->getFormById($form->id);
}

function resaveDateDefaultGraphqlForm(Form $form, array $settings): Form
{
    $field = $form->getFieldByHandle('eventDate');

    foreach ($settings as $name => $value) {
        $field->$name = $value;
    }

    expect(Craft::$app->getElements()->saveElement($form))->toBeTrue();

    return Formie::$plugin->getForms()->getFormById($form->id);
}

it('returns today’s date as the default value', function (string $displayType): void {
    $settings = dateDefaultGraphqlSettings(createDateDefaultGraphqlForm([
        'displayType' => $displayType,
        'defaultOption' => 'today',
    ]));

    expect($settings['defaultValue'])->toStartWith((new DateTime())->format('Y-m-d') . 'T')
        ->and($settings['defaultDate'])->toStartWith((new DateTime())->format('Y-m-d') . 'T');
})->with(['calendar', 'datePicker', 'dropdowns', 'inputs']);

it('returns the start of today for a date-only field', function (): void {
    $form = createDateDefaultGraphqlForm([
        'displayType' => 'calendar',
        'defaultOption' => 'today',
        'layouts' => ['calendar' => [['fields' => [
            ['type' => DateDate::class, 'handle' => 'date', 'label' => 'Date'],
            ['type' => DateTimeSubfield::class, 'handle' => 'time', 'label' => 'Time', 'enabled' => false],
        ]]]],
    ]);

    expect($form->getFieldByHandle('eventDate')->getIsDate())->toBeTrue()
        ->and(dateDefaultGraphqlSettings($form)['defaultValue'])->toBe((new DateTime())->format('Y-m-d') . 'T00:00:00');
});

it('returns today’s date for the sub-fields', function (): void {
    $calendar = dateDefaultGraphqlSettings(createDateDefaultGraphqlForm(['displayType' => 'calendar', 'defaultOption' => 'today']));
    $dropdowns = dateDefaultGraphqlSettings(createDateDefaultGraphqlForm(['displayType' => 'dropdowns', 'defaultOption' => 'today']));
    $today = new DateTime();

    expect($calendar['fields']['date'])->toBe($today->format('Y-m-d'))
        ->and($calendar['fields']['time'])->toMatch('/^\d{2}:\d{2}$/')
        ->and((int)$dropdowns['fields']['year'])->toBe((int)$today->format('Y'))
        ->and((int)$dropdowns['fields']['month'])->toBe((int)$today->format('n'))
        ->and((int)$dropdowns['fields']['day'])->toBe((int)$today->format('j'));
});

it('returns a specific date for the field and its sub-fields', function (string $displayType, array $parts): void {
    $settings = dateDefaultGraphqlSettings(createDateDefaultGraphqlForm([
        'displayType' => $displayType,
        'defaultOption' => 'date',
        'defaultValue' => '2026-03-04 00:00:00',
    ]));

    expect($settings['defaultValue'])->toBe('2026-03-04T00:00:00');

    foreach ($parts as $handle => $value) {
        expect(is_int($value) ? (int)$settings['fields'][$handle] : $settings['fields'][$handle])->toBe($value);
    }
})->with([
    'calendar' => ['calendar', ['date' => '2026-03-04', 'time' => '00:00']],
    'date picker' => ['datePicker', ['date' => '2026-03-04', 'time' => '00:00']],
    'dropdowns' => ['dropdowns', ['year' => 2026, 'month' => 3, 'day' => 4]],
    'inputs' => ['inputs', ['year' => 2026, 'month' => 3, 'day' => 4]],
]);

it('follows a changed or removed default in the sub-fields', function (): void {
    $form = createDateDefaultGraphqlForm([
        'displayType' => 'calendar',
        'defaultOption' => 'date',
        'defaultValue' => '2026-03-04 00:00:00',
    ]);

    $form = resaveDateDefaultGraphqlForm($form, ['defaultValue' => new DateTime('2026-08-09 00:00:00', new DateTimeZone('UTC'))]);
    $settings = dateDefaultGraphqlSettings($form);

    expect($settings['defaultValue'])->toBe('2026-08-09T00:00:00')
        ->and($settings['fields']['date'])->toBe('2026-08-09');

    $form = resaveDateDefaultGraphqlForm($form, ['defaultOption' => '']);

    expect(dateDefaultGraphqlSettings($form))->toBe([
        'defaultValue' => null,
        'defaultDate' => null,
        'fields' => ['date' => null, 'time' => null],
    ]);
});

it('returns null without a default', function (string $displayType): void {
    $settings = dateDefaultGraphqlSettings(createDateDefaultGraphqlForm(['displayType' => $displayType]));

    expect($settings['defaultValue'])->toBeNull()
        ->and($settings['defaultDate'])->toBeNull()
        ->and(array_filter($settings['fields'], static fn($value) => $value !== null))->toBe([]);
})->with(['calendar', 'datePicker', 'dropdowns', 'inputs']);
