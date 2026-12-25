<?php

declare(strict_types=1);

use craft\web\View;
use verbb\formie\Formie;

it('only renders templates that print their variables from their controller', function(string $template): void {
    $view = Craft::$app->getView();
    $path = dirname($template) . '/_' . basename($template);

    // Craft opens a template straight from its path unless a segment starts with an underscore. Check that first, as it
    // is in a request, because Craft remembers the paths it has already found.
    expect($view->doesTemplateExist($template, View::TEMPLATE_MODE_CP, true))->toBeFalse()
        ->and($view->doesTemplateExist($path, View::TEMPLATE_MODE_CP, true))->toBeFalse()
        ->and($view->doesTemplateExist($path, View::TEMPLATE_MODE_CP))->toBeTrue();
})->with([
    'formie/spam-protection/captchas',
    'formie/spam-protection/rules',
    'formie/settings/import-export/import-configure',
])->group('security');

it('doesn’t let a page choose its own layout', function(): void {
    $layout = file_get_contents(Formie::$plugin->getBasePath() . '/templates/_layouts/index.html');

    expect($layout)->toStartWith("{% extends '_layouts/cp' %}");
})->group('security');
