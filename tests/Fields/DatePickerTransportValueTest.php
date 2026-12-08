<?php

declare(strict_types=1);

use Tests\Support\WebRequestTestHelper;
use verbb\formie\elements\Submission;
use verbb\formie\fields\Date;
use verbb\formie\Formie;

// Flatpickr reads the picker's input as `Y-m-d H:i:S` and shows the Date Format in its own input. A display-format
// value such as `09-12-2026` was read month-first, so the picker opened on and submitted 12 September.
function createDatePickerTransportForm(bool $dateEnabled, bool $timeEnabled): array
{
    $form = formie()->form()->dateField('eventDate', [
        'displayType' => 'datePicker',
        'dateFormat' => 'd-m-Y',
        'timeFormat' => 'h:i A',
        'defaultOption' => 'date',
        'defaultValue' => '2026-12-09 14:30:00',
    ])->create();
    $field = $form->getFieldByHandle('eventDate');
    $field->getFieldByHandle('date')->enabled = $dateEnabled;
    $field->getFieldByHandle('time')->enabled = $timeEnabled;

    return [$form, $field];
}

function datePickerTransportInputs(string $html): DOMNodeList
{
    $document = new DOMDocument();
    @$document->loadHTML($html);

    return (new DOMXPath($document))->query('//input[@data-formie-date-datepicker-input]');
}

it('renders the front-end date picker input in the format the picker reads', function(bool $dateEnabled, bool $timeEnabled, string $expected): void {
    [$form, $field] = createDatePickerTransportForm($dateEnabled, $timeEnabled);

    $inputs = datePickerTransportInputs((string)Formie::$plugin->getRendering()->renderField($form, 'eventDate'));

    expect($inputs->length)->toBe(1)
        ->and($inputs->item(0)->getAttribute('name'))->toEndWith('[datetime]')
        ->and($inputs->item(0)->getAttribute('value'))->toBe($expected);

    $posted = $field->normalizeValue(['datetime' => $expected], null);
    expect($field->getValueAsString($posted, null))->toBe($field->getValueAsString($field->normalizeValue('2026-12-09 14:30:00', null), null));
})->with([
    'date only' => [true, false, '2026-12-09'],
    'time only' => [false, true, '2026-12-09 14:30:00'],
    'date and time' => [true, true, '2026-12-09 14:30:00'],
]);

it('renders the control panel date picker input in the format the picker reads', function(bool $dateEnabled, bool $timeEnabled, string $key, string $expected): void {
    [$form, $field] = createDatePickerTransportForm($dateEnabled, $timeEnabled);
    $value = $field->normalizeValue('2026-12-09 14:30:00', null);

    WebRequestTestHelper::withWebRequestContext(function() use ($form, $field, $value, $key, $expected): void {
        Craft::$app->getRequest()->setIsCpRequest(true);
        $submission = new Submission();
        $submission->setForm($form);

        $inputs = datePickerTransportInputs((string)$field->getSubmissionHtml($value, $submission));

        expect($inputs->length)->toBe(1)
            ->and($inputs->item(0)->getAttribute('name'))->toBe("eventDate[{$key}]")
            ->and($inputs->item(0)->getAttribute('value'))->toBe($expected);

        $posted = $field->normalizeValue([$key => $expected], $submission);
        expect($field->getValueAsString($posted, $submission))->toBe($field->getValueAsString($value, $submission));
    });
})->with([
    'date only' => [true, false, 'date', '2026-12-09'],
    'time only' => [false, true, 'time', '2026-12-09 14:30:00'],
]);

it('keeps the picker input for a submitted value that could not be read', function(): void {
    [$form, $field] = createDatePickerTransportForm(true, false);
    $value = $field->normalizeValue(['datetime' => 'not a date'], null);

    expect(Date::class)->toBe($field::class)
        ->and($value->getRawInput())->not->toBeNull();

    $submission = new Submission();
    $submission->setForm($form);
    $submission->setFieldValue('eventDate', $value);
    $form->setCurrentSubmission($submission);

    $inputs = datePickerTransportInputs((string)Formie::$plugin->getRendering()->renderField($form, 'eventDate'));

    expect($inputs->item(0)->getAttribute('value'))->toBe('not a date');
});
