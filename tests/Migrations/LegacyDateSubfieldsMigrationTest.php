<?php

declare(strict_types=1);

use craft\db\Query;
use craft\helpers\Json;
use verbb\formie\elements\Form;
use verbb\formie\fields\SingleLineText;
use verbb\formie\fields\subfields\DateDate;
use verbb\formie\fields\subfields\DateTime;
use verbb\formie\Formie;
use verbb\formie\helpers\FormSerializer;
use verbb\formie\helpers\Table;
use verbb\formie\migrations\m261203_000000_legacy_date_subfields;
use yii\base\InvalidConfigException;

function legacyDateReload(Form $form): Form
{
    Formie::$plugin->getFields()->resetFieldRegistryCache();
    Craft::$app->getElements()->invalidateCachesForElementType(Form::class);

    return Form::find()->id($form->id)->one();
}

function legacyDateSettings(Form $form): array
{
    return Json::decode((new Query())->select('settings')->from(Table::FORMIE_FIELDS)->where(['id' => $form->getFieldByHandle('when')->definitionId])->scalar());
}

function legacyDateWriteSettings(Form $form, array $settings): void
{
    Craft::$app->getDb()->createCommand()->update(Table::FORMIE_FIELDS, ['settings' => Json::encode($settings)], ['id' => $form->getFieldByHandle('when')->definitionId])->execute();
}

function legacyDateVariantTypes(array $settings, string $key): array
{
    $types = [];

    foreach ($settings['layouts'][$key] ?? [] as $row) {
        foreach ($row['fields'] ?? [] as $field) {
            $types[$field['handle']] = $field['type'];
        }
    }

    return $types;
}

function legacyDateRendered(Form $form): array
{
    $document = new DOMDocument();
    @$document->loadHTML('<?xml encoding="UTF-8">' . Formie::$plugin->getRendering()->renderField($form, 'when'));
    $inputs = [];

    foreach ((new DOMXPath($document))->query('//input[@name]') as $node) {
        $inputs[$node->getAttribute('name')] = $node->getAttribute('type');
    }

    return $inputs;
}

// Saving from the builder runs the same serializer as the builder's Save and Preview.
function legacyDateBuilderSave(Form $form): Form
{
    $form->getFormLayout()->setPages((new FormSerializer())->hydrateBuilder($form->getFormLayout()->getFormBuilderConfig(), $form));
    expect(Craft::$app->getElements()->saveElement($form))->toBeTrue();

    return legacyDateReload($form);
}

function legacyDateRun(): void
{
    expect((new m261203_000000_legacy_date_subfields())->safeUp())->toBeTrue();
}

it('converts date and time children Formie 3 left as Single-Line Text', function(string $displayType): void {
    $form = formie()->form()->dateField('when', ['displayType' => $displayType])->create();
    $form = legacyDateReload($form);
    $date = $form->getFieldByHandle('when');
    $identities = array_map(fn($child) => [$child->id, $child->definitionId, $child->uid], $date->getFields());
    // Converted fields render as a Date field that was never left with text children.
    $rendered = legacyDateRendered($form);

    // Formie 3 forms created from older data kept these children as Single-Line Text, with no variant map.
    foreach ($date->getFields() as $child) {
        Craft::$app->getDb()->createCommand()->update(Table::FORMIE_FIELDS, ['type' => SingleLineText::class], ['id' => $child->definitionId])->execute();
    }

    $settings = legacyDateSettings($form);
    unset($settings['layouts']);
    legacyDateWriteSettings($form, $settings);
    $form = legacyDateReload($form);

    expect(fn() => legacyDateBuilderSave($form))->toThrow(InvalidConfigException::class, 'This field type is not a child of the selected parent.');

    legacyDateRun();
    legacyDateRun();
    $form = legacyDateReload($form);
    $date = $form->getFieldByHandle('when');

    expect(array_map(fn($child) => $child::class, $date->getFields()))->toBe([DateDate::class, DateTime::class])
        ->and(array_map(fn($child) => [$child->id, $child->definitionId, $child->uid], $date->getFields()))->toBe($identities)
        ->and(legacyDateRendered($form))->toBe($rendered);

    $form = legacyDateBuilderSave($form);

    expect(array_map(fn($child) => $child::class, $form->getFieldByHandle('when')->getFields()))->toBe([DateDate::class, DateTime::class])
        ->and(legacyDateRendered($form))->toBe($rendered);
})->with([
    'simple calendar' => ['calendar'],
    'advanced calendar' => ['datePicker'],
]);

it('converts a stored calendar variant left with Single-Line Text children', function(string $displayType): void {
    $form = formie()->form()->dateField('when', ['displayType' => $displayType])->create();
    $form = legacyDateReload($form);
    $settings = legacyDateSettings($form);
    $active = $settings['layouts'][$displayType];

    // The inactive calendar variant kept the types its children had before Date and Time sub-fields existed.
    $settings['layouts']['calendar'] = [['fields' => [
        ['type' => SingleLineText::class, 'label' => 'Date', 'handle' => 'date'],
        ['type' => SingleLineText::class, 'label' => 'Time', 'handle' => 'time'],
    ]]];
    legacyDateWriteSettings($form, $settings);
    $form = legacyDateReload($form);
    $rendered = legacyDateRendered($form);

    expect(fn() => legacyDateBuilderSave($form))->toThrow(InvalidConfigException::class, 'This field type is not a child of the selected parent.');

    legacyDateRun();
    legacyDateRun();
    $form = legacyDateReload($form);
    $settings = legacyDateSettings($form);

    expect(legacyDateVariantTypes($settings, 'calendar'))->toBe(['date' => DateDate::class, 'time' => DateTime::class])
        ->and($settings['layouts']['calendar'][0]['fields'][0]['label'])->toBe('Date')
        ->and($settings['layouts'][$displayType])->toBe($active);

    $form = legacyDateBuilderSave($form);

    expect(legacyDateRendered($form))->toBe($rendered)
        ->and(legacyDateVariantTypes(legacyDateSettings($form), 'calendar'))->toBe(['date' => DateDate::class, 'time' => DateTime::class]);
})->with([
    'dropdowns' => ['dropdowns'],
    'text inputs' => ['inputs'],
]);

it('leaves Single-Line Text fields outside date fields alone', function(): void {
    $form = formie()->form()
        ->singleLineTextField('date', ['label' => 'Date'])
        ->groupField('details', ['rows' => [['fields' => [['type' => SingleLineText::class, 'label' => 'Time', 'handle' => 'time']]]]])
        ->create();
    $form = legacyDateReload($form);

    legacyDateRun();
    $form = legacyDateReload($form);

    expect($form->getFieldByHandle('date'))->toBeInstanceOf(SingleLineText::class)
        ->and($form->getFieldByHandle('details')->getFieldByHandle('time'))->toBeInstanceOf(SingleLineText::class);
});
