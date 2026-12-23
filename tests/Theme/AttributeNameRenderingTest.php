<?php

declare(strict_types=1);

use Tests\Support\WebRequestTestHelper;
use verbb\formie\elements\Form;
use verbb\formie\Formie;

// Yii 2.0.56 throws when it renders an attribute with a blank or invalid name, which older versions printed as is.
// Forms can already have such rows saved, so they have to be left out when the form renders.
function attributeNameForm(array $fieldAttributes, array $pageAttributes): DOMXPath
{
    $form = formie()->form(['title' => 'Attribute names'])
        ->singleLineTextField('name', [
            'containerAttributes' => $fieldAttributes,
            'inputAttributes' => $fieldAttributes,
        ])
        ->create();

    $page = $form->getPages()[0];
    $settings = $page->getPageSettings();
    $settings->containerAttributes = $pageAttributes;
    $settings->inputAttributes = $pageAttributes;
    Craft::$app->getElements()->saveElement($form) || throw new RuntimeException(json_encode($form->getErrors()));

    $form = Form::find()->id($form->id)->one();
    $html = WebRequestTestHelper::withWebRequestContext(function() use ($form): string {
        return (string)Formie::$plugin->getRendering()->renderForm($form);
    });

    $document = new DOMDocument();
    @$document->loadHTML('<?xml encoding="utf-8" ?>' . $html);

    return new DOMXPath($document);
}

it('renders a form with an attribute row that has no usable name', function(string $label): void {
    $rows = [
        ['label' => $label, 'value' => 'left-out'],
        ['label' => 'data-kept', 'value' => 'kept'],
    ];

    $xpath = attributeNameForm($rows, $rows);

    // The field, its input, the buttons container and the submit button.
    expect($xpath->query('//*[@data-kept="kept"]')->length)->toBe(4)
        ->and($xpath->query('//@*[.="left-out"]')->length)->toBe(0);
})->with([
    'blank' => '',
    'only a space' => ' ',
    'space' => 'data bad',
    'double quote' => 'data"bad',
    'single quote' => "data'bad",
    'less than' => 'data<bad',
    'greater than' => 'data>bad',
    'slash' => 'data/bad',
    'equals' => 'data=bad',
    'control character' => "data\x7Fbad",
    'unfinished data attribute' => 'data-',
    'unfinished aria attribute' => 'aria-',
]);

it('keeps attribute names used by front-end frameworks', function(): void {
    $rows = [
        ['label' => '@click', 'value' => 'open()'],
        ['label' => ':class', 'value' => 'state'],
        ['label' => 'x-on:click.prevent', 'value' => 'go()'],
        ['label' => 'data-id', 'value' => '0'],
        ['label' => ' data-trimmed ', 'value' => 'yes'],
    ];

    $form = formie()->form(['title' => 'Attribute names'])
        ->singleLineTextField('name', ['inputAttributes' => $rows])
        ->create();
    $settings = $form->getPages()[0]->getPageSettings();
    $settings->inputAttributes = $rows;

    $expected = ['@click' => 'open()', ':class' => 'state', 'x-on:click.prevent' => 'go()', 'data-id' => '0', 'data-trimmed' => 'yes'];

    expect($form->getFieldByHandle('name')->getInputAttributes())->toBe($expected)
        ->and($settings->getInputAttributes())->toBe($expected);
});
