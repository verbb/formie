<?php

declare(strict_types=1);

use Tests\Support\WebRequestTestHelper;
use verbb\formie\events\ModifyBrowserJsTranslationsEvent;
use verbb\formie\Formie;
use verbb\formie\services\Rendering;

it('renders shared browser assets without resolving a form', function (): void {
    $assets = WebRequestTestHelper::withWebRequestContext(static fn(): string => (string)Formie::$plugin->getRendering()->browserAssets([
        'inline' => true,
    ]));

    expect($assets)
        ->toContain('formie-base.css')
        ->toContain('formie-theme.css')
        ->toContain('data-formie-translations')
        ->toContain('formie.js');
});

it('retains Formie 3 shared asset helpers through the browser asset boundary', function (): void {
    [$css, $js] = WebRequestTestHelper::withWebRequestContext(static function (): array {
        $rendering = Formie::$plugin->getRendering();

        return [
            (string)$rendering->renderCss(true),
            (string)$rendering->renderJs(true),
        ];
    });

    expect($css)
        ->toContain('formie-base.css')
        ->toContain('formie-theme.css')
        ->and($js)
        ->toContain('data-formie-translations')
        ->toContain('formie.js');
});

it('allows extensions to add browser JavaScript translation strings', function (): void {
    $rendering = new Rendering();
    $eventHandled = false;
    $handler = static function(ModifyBrowserJsTranslationsEvent $event) use (&$eventHandled): void {
        $eventHandled = true;
        $event->strings[] = 'Custom browser message.';
    };
    $rendering->on(Rendering::EVENT_MODIFY_BROWSER_JS_TRANSLATIONS, $handler);

    try {
        $translations = $rendering->getBrowserJsTranslations();
    } finally {
        $rendering->off(Rendering::EVENT_MODIFY_BROWSER_JS_TRANSLATIONS, $handler);
    }

    expect($eventHandled)->toBeTrue()
        ->and($translations)->toHaveKey('Custom browser message.');
});

it('translates the searchable dropdown strings for the browser', function (): void {
    $language = Craft::$app->language;
    Craft::$app->language = 'de';

    try {
        $translations = (new Rendering())->getBrowserJsTranslations();
    } finally {
        Craft::$app->language = $language;
    }

    expect($translations)
        ->toHaveKey('No results found', 'Keine Ergebnisse gefunden')
        ->toHaveKey('Remove', 'Entfernen')
        ->toHaveKey('Clear selection', 'Auswahl löschen');
});

it('translates the Upload Manager strings for the browser', function (): void {
    $language = Craft::$app->language;
    Craft::$app->language = 'nl';

    try {
        $translations = (new Rendering())->getBrowserJsTranslations();
    } finally {
        Craft::$app->language = $language;
    }

    expect($translations)
        ->toHaveKey('Preparing…', 'Voorbereiden…')
        ->toHaveKey('Uploading…', 'Uploaden…')
        ->toHaveKey('Uploading… {percent}%', 'Uploaden… {percent}%')
        ->toHaveKey('Processing…', 'Verwerken…')
        ->toHaveKey('Retrying…', 'Opnieuw proberen…')
        ->toHaveKey('Complete', 'Voltooid')
        ->toHaveKey('Upload failed', 'Uploaden mislukt')
        ->toHaveKey('Upload failed.', 'Uploaden mislukt.')
        ->toHaveKey('Remove file', 'Bestand verwijderen')
        ->toHaveKey('Remove', 'Verwijderen')
        ->toHaveKey('Move file up', 'Bestand omhoog verplaatsen')
        ->toHaveKey('Move file down', 'Bestand omlaag verplaatsen')
        ->toHaveKey('File limit reached.', 'Maximaal aantal bestanden bereikt.')
        ->toHaveKey('Failed to upload {file}', 'Uploaden van {file} mislukt')
        ->toHaveKey('You can only upload {count, plural, one{# file} other{# files}}', 'U kunt maximaal {count, plural, one{# bestand} other{# bestanden}} uploaden')
        ->toHaveKey('You can only upload: {types}', 'U kunt alleen deze bestandstypen uploaden: {types}')
        ->toHaveKey('{file} exceeds maximum allowed size of {size} MB', '{file} is groter dan de maximale grootte van {size} MB')
        ->toHaveKey('This file is smaller than the allowed size of {size} MB', 'Dit bestand is kleiner dan de minimale grootte van {size} MB')
        ->toHaveKey('“{file}” has already been added.', '“{file}” is al toegevoegd.');
});
