<?php

declare(strict_types=1);

use craft\helpers\Json;
use Tests\Support\WebRequestTestHelper;
use verbb\formie\Formie;

it('renders Table date and time column defaults outside UTC', function(string $timezone): void {
    $originalTimezone = date_default_timezone_get();

    try {
        WebRequestTestHelper::withWebRequestContext(function() use ($timezone): void {
            Craft::$app->setTimeZone($timezone);

            // The builder saves date and time defaults as plain strings, which the field stores as ISO 8601.
            $form = formie()->form(['title' => 'Table Date Time Defaults'])->tableField('times', [
                'columns' => [
                    'col1' => ['heading' => 'Date', 'handle' => 'date', 'type' => 'date'],
                    'col2' => ['heading' => 'Time', 'handle' => 'time', 'type' => 'time'],
                ],
                'minRows' => 1,
                'defaults' => [['col1' => '2026-12-24', 'col2' => '19:00']],
            ])->create();

            Formie::$plugin->getForms()->invalidateFormCaches();
            $form = Formie::$plugin->getForms()->getFormById($form->id);
            $html = (string)Formie::$plugin->getRendering()->renderForm($form);

            expect($html)->toMatch('/name="fields\[times\]\[0\]\[col1\]\[date\]"[^>]*value="2026-12-24"|value="2026-12-24"[^>]*name="fields\[times\]\[0\]\[col1\]\[date\]"/')
                ->and($html)->toMatch('/name="fields\[times\]\[0\]\[col2\]\[time\]"[^>]*value="19:00"|value="19:00"[^>]*name="fields\[times\]\[0\]\[col2\]\[time\]"/');

            // A new submission that keeps the defaults stores them as entered, like a posted answer.
            $field = $form->getFieldByHandle('times');
            $stored = Json::decodeIfJson($field->serializeValueForDb($field->normalizeValue(null, null)));

            expect($stored[0]['col1'])->toBe('2026-12-24 00:00:00')
                ->and($stored[0]['col2'])->toEndWith(' 19:00:00');
        });
    } finally {
        Craft::$app->setTimeZone($originalTimezone);
    }
})->with(['Australia/Sydney', 'Asia/Kolkata', 'America/New_York', 'UTC']);
