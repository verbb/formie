<?php

declare(strict_types=1);

use craft\web\View;
use verbb\formie\helpers\Plugin;

// The control panel scripts translate with Craft.t('formie', …), which only finds messages registered on the page.

function cpScriptMessages(): array
{
    return json_decode((string)file_get_contents(Craft::getAlias('@verbb/formie/web/assets/cp/dist/messages.json')), true);
}

function cpScriptTranslationsJs(string $language, int $registrations = 1): string
{
    $app = Craft::$app;
    $originalLanguage = $app->language;
    $originalView = $app->getView();
    $view = Craft::createObject(View::class);
    $app->set('view', $view);
    $app->language = $language;

    try {
        for ($i = 0; $i < $registrations; $i++) {
            Plugin::registerCpDefaultsAssets();
        }

        return implode("\n", $view->js[View::POS_BEGIN] ?? []);
    } finally {
        $app->language = $originalLanguage;
        $app->set('view', $originalView);
    }
}

it('lists the messages the control panel scripts translate', function(): void {
    $messages = cpScriptMessages();

    // Written into a Craft.t() call, passed through a component's own t() helper, and missing from the English file
    // but still translatable by a project.
    expect($messages)->toContain('Add existing fields', 'Add a condition', 'Search variables')
        ->and($messages)->not->toContain('formie-field-preview-likert-inputs--alt', '', '#4299E1');
});

it('registers the scripts’ messages in the control panel’s language', function(): void {
    $js = cpScriptTranslationsJs('de');

    expect($js)->toContain('Craft.translations["formie"]["Add existing fields"] = "Vorhandene Felder hinzuf')
        ->and($js)->toContain('Craft.translations["formie"]["Add a condition"] = "Eine Bedingung hinzuf')
        ->and(substr_count($js, '["Add existing fields"]'))->toBe(1);
});

it('registers the messages once per page', function(): void {
    expect(substr_count(cpScriptTranslationsJs('de', 3), '["Add existing fields"]'))->toBe(1);
});

it('registers nothing when the control panel is in English', function(): void {
    expect(cpScriptTranslationsJs('en-US'))->not->toContain('Craft.translations["formie"]');
});
