<?php

declare(strict_types=1);

use craft\db\Query;
use craft\helpers\Db;
use craft\helpers\Json;
use verbb\formie\elements\Form;
use verbb\formie\Formie;
use verbb\formie\helpers\Table;
use verbb\formie\migrations\m231125_000000_craft5;
use verbb\formie\migrations\m240318_000000_migrate_stencils;
use verbb\formie\services\Stencils as StencilsService;

// Runs a Formie 2 layout through the conversion a direct upgrade uses, then saves and reloads the form.
function upgradedLegacyDateForm(array $settings, bool $nested = false): Form
{
    $field = ['type' => 'verbb\formie\fields\formfields\Date', 'label' => 'When', 'handle' => 'when', ...$settings];

    if ($nested) {
        $field = ['type' => 'verbb\formie\fields\formfields\Group', 'label' => 'Details', 'handle' => 'details', 'rows' => [['fields' => [$field]]]];
    }

    $migration = new m231125_000000_craft5();
    $layout = ['pages' => [['label' => 'Page 1', 'rows' => [['fields' => [$field]]]]]];

    foreach (['_processLayoutSubFields', '_processLayoutFields'] as $method) {
        $layout = (new ReflectionMethod($migration, $method))->invoke($migration, $layout);
    }

    $form = formie()->form()->create();
    $form->getFormLayout()->setPages($layout['pages']);
    expect(Craft::$app->getElements()->saveElement($form))->toBeTrue();

    Formie::$plugin->getFields()->resetFieldRegistryCache();
    Craft::$app->getElements()->invalidateAllCaches();

    return Form::find()->id($form->id)->one();
}

function upgradedLegacyDateStencil(array $settings): Form
{
    $handle = 'legacyDate' . random_int(1000, 999999);

    Db::insert(Table::FORMIE_STENCILS, [
        'name' => 'Legacy Date',
        'handle' => $handle,
        'data' => Json::encode([
            'settings' => [],
            'notifications' => [],
            'pages' => [['label' => 'Page 1', 'rows' => [['fields' => [['type' => 'verbb\formie\fields\formfields\Date', 'handle' => 'when', 'label' => 'When', 'settings' => $settings]]]]]],
        ]),
    ]);

    $id = (int)(new Query())->select('id')->from(Table::FORMIE_STENCILS)->where(['handle' => $handle])->scalar();

    try {
        (new m240318_000000_migrate_stencils())->safeUp();

        $form = new Form();
        (new StencilsService())->getStencilById($id)->data->populateToForm($form);

        return $form;
    } finally {
        Db::delete(Table::FORMIE_STENCILS, ['id' => $id]);
    }
}

function legacyDateInputTypes(Form $form, string $handle): array
{
    $document = new DOMDocument();
    @$document->loadHTML('<?xml encoding="UTF-8">' . Formie::$plugin->getRendering()->renderField($form, $handle));
    $types = [];

    foreach ((new DOMXPath($document))->query('//input[@name]') as $input) {
        $types[$input->getAttribute('name')] = $input->getAttribute('type');
    }

    return $types;
}

it('keeps the pop-up calendar of a Formie 2 Calendar field', function(array $settings): void {
    $form = upgradedLegacyDateForm([
        'includeDate' => true,
        'includeTime' => false,
        'availableDaysOfWeek' => ['1', '2'],
        'datePickerOptions' => [['label' => 'weekNumbers', 'value' => 'true']],
        ...$settings,
    ]);
    $field = $form->getFieldByHandle('when');
    $modules = (new ReflectionMethod($field, 'defineBrowserModules'))->invoke($field);
    $module = array_values(array_filter($modules, static fn($module) => $module->moduleId === 'formie:date-picker'))[0] ?? null;

    expect($field->displayType)->toBe('datePicker')
        ->and(array_map(static fn($child) => $child->handle, $field->getFields()))->toBe(['date', 'time'])
        ->and(legacyDateInputTypes($form, 'when'))->toBe(['fields[when][datetime]' => 'text'])
        ->and($module?->config['availableDaysOfWeek'])->toBe(['1', '2'])
        ->and($module?->config['datePickerOptions'])->toBe([['label' => 'weekNumbers', 'value' => true]]);
})->with([
    'calendar' => [['displayType' => 'calendar', 'useDatePicker' => true]],
    'no display type' => [['useDatePicker' => true]],
]);

it('keeps the pop-up calendar of a Formie 2 Calendar field in a Group', function(): void {
    $form = upgradedLegacyDateForm(['displayType' => 'calendar', 'useDatePicker' => true], true);

    expect($form->getFieldByHandle('details')->getFieldByHandle('when')->displayType)->toBe('datePicker');
});

it('leaves other Formie 2 Date fields on the display they had', function(string $displayType, bool $useDatePicker): void {
    $form = upgradedLegacyDateForm(['displayType' => $displayType, 'useDatePicker' => $useDatePicker]);

    expect($form->getFieldByHandle('when')->displayType)->toBe($displayType);
})->with([
    'plain calendar' => ['calendar', false],
    'dropdowns with the setting left on' => ['dropdowns', true],
    'inputs with the setting left on' => ['inputs', true],
    'dropdowns' => ['dropdowns', false],
]);

it('keeps the display of a Date field in a Formie 2 stencil', function(array $settings, string $expected): void {
    expect(upgradedLegacyDateStencil($settings)->getFieldByHandle('when')->displayType)->toBe($expected);
})->with([
    'pop-up calendar' => [['displayType' => 'calendar', 'useDatePicker' => true], 'datePicker'],
    // Older stencils never stored the setting, which Formie 2 read as on.
    'calendar without the setting' => [['displayType' => 'calendar'], 'datePicker'],
    'plain calendar' => [['displayType' => 'calendar', 'useDatePicker' => false], 'calendar'],
    'dropdowns without the setting' => [['displayType' => 'dropdowns'], 'dropdowns'],
]);
