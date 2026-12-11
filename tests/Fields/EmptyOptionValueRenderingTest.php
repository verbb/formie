<?php

declare(strict_types=1);

use verbb\formie\elements\Form;
use verbb\formie\fields\Checkboxes;
use verbb\formie\fields\Radio;
use verbb\formie\Formie;
use verbb\formie\models\FieldLayout;

// An option saved with an empty value must still render `value=""`. Without the attribute a browser posts "on" for
// the checked input, which isn't one of the field's options.

function emptyOptionValueInputs(Radio|Checkboxes $field): array
{
    $form = new Form(['title' => 'Empty Option Value', 'handle' => 'emptyOptionValue']);
    $form->setFormLayout(new FieldLayout([
        'pages' => [['rows' => [['fields' => [$field]]]]],
    ]));

    $html = (string)Formie::$plugin->getRendering()->renderField($form, $field->handle);
    $document = new DOMDocument();
    @$document->loadHTML($html);
    $inputs = [];

    foreach ((new DOMXPath($document))->query('//input[@type="radio" or @type="checkbox"]') as $input) {
        $inputs[] = $input->hasAttribute('value') ? $input->getAttribute('value') : null;
    }

    return $inputs;
}

it('renders an empty value attribute for an option with an empty value', function(string $class): void {
    $field = new $class(['handle' => 'choice', 'options' => [
        ['label' => 'None', 'value' => ''],
        ['label' => 'First', 'value' => 'first'],
    ]]);

    expect(emptyOptionValueInputs($field))->toBe(['', 'first']);
})->with([
    'radio' => [Radio::class],
    'checkboxes' => [Checkboxes::class],
]);
