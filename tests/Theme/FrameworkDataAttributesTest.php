<?php

declare(strict_types=1);

use Tests\Support\WebRequestTestHelper;
use verbb\formie\Formie;
use verbb\formie\helpers\Html;
use verbb\formie\models\SlotTag;

// Craft groups `data-hx-*` and `data-ng-*` attributes when it normalizes them, and grouping them twice used to lose them.

it('renders htmx and Angular data attributes on fields and page buttons', function(): void {
    $rows = [
        ['label' => 'data-hx-get', 'value' => '/search'],
        ['label' => 'data-ng-if', 'value' => 'visible'],
        ['label' => 'data-other', 'value' => 'kept'],
    ];

    $form = formie()->form(['title' => 'Framework data attributes'])
        ->singleLineTextField('name', ['containerAttributes' => $rows, 'inputAttributes' => $rows])
        ->create();
    $settings = $form->getPages()[0]->getPageSettings();
    $settings->containerAttributes = $rows;
    $settings->inputAttributes = $rows;

    $html = WebRequestTestHelper::withWebRequestContext(function() use ($form): string {
        return (string)Formie::$plugin->getRendering()->renderForm($form);
    });

    $document = new DOMDocument();
    @$document->loadHTML('<?xml encoding="utf-8" ?>' . $html);

    // The field, its input, the buttons container and the submit button.
    expect((new DOMXPath($document))->query('//*[@data-hx-get="/search" and @data-ng-if="visible" and @data-other="kept"]')->length)->toBe(4);
});

it('merges htmx data attributes from each layer by name', function(): void {
    $tag = SlotTag::make('div')
        ->core(['data-id' => '1', 'data-hx-swap' => 'core'])
        ->theme(['data-hx' => ['get' => '/theme', 'target' => '#theme'], 'data-hx-swap' => 'theme'])
        ->instanceAttributes(['data-hx-get' => '/instance', 'data-hx-vals' => ['a' => 1]]);

    $html = Html::tag('div', '', $tag->attributesForRender(['data-hx-target' => '#render', 'data-hx-boost' => false]));

    expect($html)->toContain('data-hx-get="/instance"')
        ->toContain('data-hx-target="#render"')
        ->toContain('data-hx-swap="core"')
        ->toContain('data-hx-vals=\'{"a":1}\'')
        ->toContain('data-id="1"')
        ->not->toContain('data-hx-boost')
        ->not->toContain('data-hx=');
});
