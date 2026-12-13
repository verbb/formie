<?php

declare(strict_types=1);

use craft\db\Query;
use craft\helpers\Json;
use verbb\formie\Formie;
use verbb\formie\elements\Form;
use verbb\formie\elements\Submission;
use verbb\formie\fields\Date;
use verbb\formie\helpers\FormSerializer;
use verbb\formie\helpers\Table;
use verbb\formie\migrations\m261213_000000_date_display_types;

function storeUpgradedDateDisplay(Form $form, string $handle = 'date'): array
{
    // Stored like field 6164 on the date2 form: datePicker on the field, Formie 2's parts under it, and the old 100 to 100 year range.
    $field = $form->getFieldByHandle($handle);
    $settings = Json::decode((string)(new Query())->select('settings')->from(Table::FORMIE_FIELDS)->where(['id' => $field->definitionId])->scalar());
    $settings['displayType'] = 'datePicker';
    $db = Craft::$app->getDb();
    $db->createCommand()->update(Table::FORMIE_FIELDS, ['settings' => Json::encode($settings)], ['id' => $field->definitionId])->execute();

    $year = $field->getFieldByHandle('year');

    if ($year instanceof verbb\formie\fields\subfields\DateYearDropdown) {
        $db->createCommand()->update(Table::FORMIE_FIELDS, [
            'settings' => Json::encode(['minYearRange' => 100, 'maxYearRange' => 100] + $year->getSettings()),
        ], ['id' => $year->definitionId])->execute();
    }

    Craft::$app->getElements()->invalidateAllCaches();

    return $settings;
}

function freshDateForm(int $id): Form
{
    Craft::$app->getElements()->invalidateAllCaches();
    Formie::$plugin->getFields()->resetFieldRegistryCache();

    return Form::find()->id($id)->one();
}

function dateInputNames(Form $form, string $handle = 'date'): array
{
    $document = new DOMDocument();
    @$document->loadHTML((string)Formie::$plugin->getRendering()->renderField($form, $handle));

    $names = [];

    foreach ((new DOMXPath($document))->query('//input[@name]|//select[@name]') as $control) {
        if ($control->getAttribute('type') !== 'hidden') {
            $names[] = $control->getAttribute('name');
        }
    }

    return $names;
}

it('restores the display of a Date field that kept its Formie 2 parts', function(string $displayType, array $expected): void {
    $form = formie()->form()->dateField('date', ['displayType' => $displayType])->create();
    storeUpgradedDateDisplay($form);

    expect(dateInputNames(freshDateForm($form->id)))->toHaveCount(1);

    foreach ([1, 2] as $run) {
        expect((new m261213_000000_date_display_types())->safeUp())->toBeTrue();
    }

    $form = freshDateForm($form->id);
    $field = $form->getFieldByHandle('date');

    expect($field->displayType)->toBe($displayType)
        ->and(array_slice(dateInputNames($form), 0, 5))->toBe($expected);
})->with([
    'dropdowns' => ['dropdowns', ['fields[date][year]', 'fields[date][month]', 'fields[date][day]', 'fields[date][hour]', 'fields[date][minute]']],
    'inputs' => ['inputs', ['fields[date][year]', 'fields[date][month]', 'fields[date][day]', 'fields[date][hour]', 'fields[date][minute]']],
]);

it('repairs the year range the earlier repair skipped on these fields', function(): void {
    $form = formie()->form()->dateField('date', ['displayType' => 'dropdowns'])->create();
    storeUpgradedDateDisplay($form);

    expect(count(freshDateForm($form->id)->getFieldByHandle('date')->getFieldByHandle('year')->options()))->toBe(2);

    (new m261213_000000_date_display_types())->safeUp();

    $year = freshDateForm($form->id)->getFieldByHandle('date')->getFieldByHandle('year');

    expect($year->minYearRange)->toBe(-100)
        ->and($year->maxYearRange)->toBe(100)
        ->and(count($year->options()))->toBe(202);
});

it('removes calendar parts left beside the dropdown parts', function(): void {
    // dateTypes.calendar1 and calendar2 hold both sets, one row each for Date and Time after the parts.
    $form = formie()->form()->dateField('date', ['displayType' => 'dropdowns'])->create();
    $field = $form->getFieldByHandle('date');
    $layoutId = $field->getFieldByHandle('year')->layoutId;
    $db = Craft::$app->getDb();
    $rowsBefore = (new Query())->from(Table::FORMIE_FIELD_LAYOUT_ROWS)->where(['layoutId' => $layoutId])->count();
    $pageId = (new Query())->select('pageId')->from(Table::FORMIE_FIELD_LAYOUT_ROWS)->where(['layoutId' => $layoutId])->scalar();

    foreach ([verbb\formie\fields\subfields\DateTime::class => 'time', verbb\formie\fields\subfields\DateDate::class => 'date'] as $type => $handle) {
        $db->createCommand()->insert(Table::FORMIE_FIELD_LAYOUT_ROWS, ['layoutId' => $layoutId, 'pageId' => $pageId, 'sortOrder' => 9, 'dateCreated' => '2026-01-01', 'dateUpdated' => '2026-01-01', 'uid' => craft\helpers\StringHelper::UUID()])->execute();
        $rowId = (int)$db->getLastInsertID();
        $db->createCommand()->insert(Table::FORMIE_FIELDS, ['type' => $type, 'label' => $handle, 'handle' => $handle, 'settings' => '{}', 'dateCreated' => '2026-01-01', 'dateUpdated' => '2026-01-01', 'uid' => craft\helpers\StringHelper::UUID()])->execute();
        $definitionId = (int)$db->getLastInsertID();
        $db->createCommand()->insert(Table::FORMIE_FORM_FIELDS, ['fieldId' => $definitionId, 'layoutId' => $layoutId, 'pageId' => $pageId, 'rowId' => $rowId, 'sortOrder' => 0, 'settings' => '{}', 'reference' => craft\helpers\StringHelper::UUID(), 'dateCreated' => '2026-01-01', 'dateUpdated' => '2026-01-01', 'uid' => craft\helpers\StringHelper::UUID()])->execute();
    }

    storeUpgradedDateDisplay($form);

    (new m261213_000000_date_display_types())->safeUp();

    $handles = array_map(static fn($subField) => $subField->handle, freshDateForm($form->id)->getFieldByHandle('date')->getFields());

    expect($handles)->toBe(['year', 'month', 'day', 'hour', 'minute', 'second', 'ampm'])
        ->and((new Query())->from(Table::FORMIE_FIELD_LAYOUT_ROWS)->where(['layoutId' => $layoutId])->count())->toBe($rowsBefore);
});

it('leaves real date pickers and their calendar parts alone', function(): void {
    $form = formie()->form()->dateField('date', ['displayType' => 'datePicker'])->dateField('calendar', ['displayType' => 'calendar'])->create();

    (new m261213_000000_date_display_types())->safeUp();

    $form = freshDateForm($form->id);

    expect($form->getFieldByHandle('date')->displayType)->toBe('datePicker')
        ->and(array_map(static fn($subField) => $subField->handle, $form->getFieldByHandle('date')->getFields()))->toBe(['date', 'time'])
        ->and($form->getFieldByHandle('calendar')->displayType)->toBe('calendar');
});

it('saves a submission with every part once repaired', function(): void {
    $form = formie()->form()->dateField('date', ['displayType' => 'dropdowns'])->create();
    storeUpgradedDateDisplay($form);
    (new m261213_000000_date_display_types())->safeUp();

    $form = freshDateForm($form->id);
    $submission = formie()->submission($form)->with(['date' => ['year' => '2026', 'month' => '2', 'day' => '3', 'hour' => '10', 'minute' => '30']])->save();
    $value = Craft::$app->getElements()->getElementById($submission->id, Submission::class)->getFieldValue('date');

    expect($submission->getErrors())->toBe([])
        ->and($value->getParts())->toMatchArray(['year' => 2026, 'month' => 2, 'day' => 3, 'hour' => 10, 'minute' => 30]);
});

it('keeps the sub-fields a notification refers to when the repaired form is saved in the form builder', function(string $displayType): void {
    // Form 16832's notifications print the Day, Month and Year of its Preferred Date. Saving it replaced those sub-fields with a calendar's.
    $form = formie()->form()->dateField('date', ['displayType' => $displayType])->create();
    storeUpgradedDateDisplay($form);
    (new m261213_000000_date_display_types())->safeUp();

    $form = freshDateForm($form->id);
    $identities = static fn(Form $form): array => array_map(static fn($subField) => [$subField->handle, $subField->id, $subField->reference], $form->getFieldByHandle('date')->getFields());
    $before = $identities($form);

    $form->getFormLayout()->setPages((new FormSerializer())->hydrateBuilder($form->getFormLayout()->getFormBuilderConfig(), $form));
    expect(Craft::$app->getElements()->saveElement($form))->toBeTrue();

    $form = freshDateForm($form->id);

    expect($form->getFieldByHandle('date')->displayType)->toBe($displayType)
        ->and($identities($form))->toBe($before);
})->with(['dropdowns', 'inputs']);

it('only reads the Formie 2 date picker setting for calendar fields', function(string $displayType, string $expected): void {
    // Formie 2 left the setting on when a field was switched to Dropdowns or Inputs, where it did nothing.
    $field = new Date(['handle' => 'date', 'displayType' => $displayType, 'useDatePicker' => true]);

    expect($field->displayType)->toBe($expected);
})->with([
    'dropdowns' => ['dropdowns', 'dropdowns'],
    'inputs' => ['inputs', 'inputs'],
    'calendar' => ['calendar', 'datePicker'],
]);
