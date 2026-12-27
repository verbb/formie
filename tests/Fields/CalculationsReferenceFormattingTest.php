<?php

it('includes source number formatting when referencing another calculation', function (): void {
    $form = formie()->form()->calculationsField('subtotal', ['formatting' => 'number', 'prefix' => '$', 'suffix' => ' AUD'])
        ->calculationsField('total')->create();
    $form->getFieldByHandle('total')->formula = \verbb\formie\models\RichText::from('{field:' . $form->getFieldByHandle('subtotal')->reference . '} * 1.1');
    $variables = $form->getFieldByHandle('total')->getFormula()['variables'];

    expect(array_values($variables)[0])->toMatchArray([
        'sourceKey' => 'subtotal',
        'numberFormat' => ['prefix' => '$', 'suffix' => ' AUD'],
    ]);
});

it('treats an empty Number source as zero and preserves empty text', function (): void {
    $form = formie()->form()->numberField('extra')->singleLineTextField('note')->calculationsField('quote')->create();
    $quote = $form->getFieldByHandle('quote');
    $extra = $form->getFieldByHandle('extra')->reference;
    $note = $form->getFieldByHandle('note')->reference;
    $quote->formula = \verbb\formie\models\RichText::from("(15 + {field:$extra} + 2) ~ {field:$note}");
    $config = $quote->getFormula();
    $variables = $config['variables'];

    expect($variables['field_extra']['type'])->toBe(\verbb\formie\fields\Number::class)
        ->and($variables['field_note'])->not->toHaveKey('type')
        ->and(\verbb\formie\helpers\ServerCalculations::evaluateFormula($config['expression'], $variables, ['field_extra' => '', 'field_note' => '']))->toBe('17');
});

it('calculates a blank grouped Number from submission values', function (): void {
    $form = formie()->form()
        ->groupField('measure', ['rows' => [['fields' => [['type' => \verbb\formie\fields\Number::class, 'handle' => 'units', 'label' => 'Units']]]]])
        ->singleLineTextField('suffix')
        ->calculationsField('quote')
        ->create();
    $group = $form->getFieldByHandle('measure')->reference;
    $text = $form->getFieldByHandle('suffix')->reference;
    $quote = $form->getFieldByHandle('quote');
    $quote->formula = \verbb\formie\models\RichText::from("(15 + {field:$group:units} + 2) ~ {field:$text}");

    $submission = new \verbb\formie\elements\Submission();
    $submission->setForm($form);
    $submission->setFieldValues(['measure' => ['units' => null], 'suffix' => 'kg']);
    expect(\verbb\formie\helpers\ServerCalculations::calculate($submission, $quote))->toBe('17kg');

    $submission->setFieldValues(['measure' => ['units' => '3'], 'suffix' => 'kg']);
    expect(\verbb\formie\helpers\ServerCalculations::calculate($submission, $quote))->toBe('20kg');
});
