<?php

declare(strict_types=1);

use verbb\formie\elements\Form;
use verbb\formie\fields\Date;
use verbb\formie\Formie;
use verbb\formie\models\FieldLayout;

// Formie 3 could store a Calendar (Advanced) Date field that still held its Dropdowns sub-fields (year, month, day in one
// row, hour and minute in another). The form builder replaced them with the picker's Date and Time sub-fields, one per row.

function datePickerLegacyRowsForm(Date $field): Form
{
    $form = new Form(['title' => 'Legacy Picker', 'handle' => 'legacyPicker']);
    $form->setFormLayout(new FieldLayout([
        'pages' => [['rows' => [['fields' => [$field]]]]],
    ]));

    return $form;
}

it('renders one picker input when the date and time sub-fields are in separate rows', function(): void {
    $field = new Date(['handle' => 'eventDate', 'displayType' => 'datePicker']);
    $calendarRows = (new Date(['displayType' => 'datePicker']))->getSubFields();
    $calendarFields = $calendarRows[0]['fields'];
    $field->setRows([
        ['fields' => [$calendarFields[0]]],
        ['fields' => [$calendarFields[1]]],
    ]);

    $html = (string)Formie::$plugin->getRendering()->renderField(datePickerLegacyRowsForm($field), 'eventDate');
    $document = new DOMDocument();
    @$document->loadHTML($html);
    $inputs = (new DOMXPath($document))->query('//input[contains(@name, "[datetime]")]');
    $visible = (new DOMXPath($document))->query('//input[@data-formie-input]');

    expect($inputs->length)->toBe(1)
        ->and($visible->length)->toBe(1)
        ->and($visible->item(0)->hasAttribute('data-formie-date-datepicker-input'))->toBeTrue();
});

it('keeps the picker date and time sub-fields in one row when replacing Dropdowns sub-fields', function(string $legacyType): void {
    $field = new Date(['handle' => 'eventDate', 'displayType' => $legacyType]);
    $field->setRows((new Date(['displayType' => $legacyType]))->getSubFields());
    $field->displayType = 'datePicker';

    $rows = $field->getFormBuilderSettings()['layouts']['calendar'];
    $handles = array_map(fn(array $row): array => array_map(fn(array $subField): string => $subField['handle'] ?? $subField['settings']['handle'], $row['fields']), $rows);

    expect($handles)->toBe([['date', 'time']]);
})->with(['dropdowns', 'inputs']);
