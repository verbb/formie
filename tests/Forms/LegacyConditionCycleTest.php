<?php

use verbb\formie\conditions\ConditionGraph;
use verbb\formie\conditions\ConditionVisibility;
use verbb\formie\elements\Submission;

// Formie 3 evaluated each field's conditions against the submitted values, so two fields could show each other.
// Upgraded rules keep `legacyForward`, and those forms must still save and accept submissions.
function legacyCycleCondition(array $rules): array
{
    return ['version' => 1, 'showRule' => 'show', 'conditionRule' => 'any', 'conditions' => array_map(fn($rule) => [
        'field' => $rule[0], 'condition' => '=', 'value' => $rule[1], 'legacyForward' => true,
    ], $rules)];
}

function legacyCycleForm()
{
    // The shape of the upgraded corpus form 4851: text1 and text3 each show when the other has a given value.
    return formie()->form()
        ->singleLineTextField('trigger')
        ->singleLineTextField('text1', ['enableConditions' => true, 'conditions' => legacyCycleCondition([['trigger', 'test'], ['text3', 'test']])])
        ->singleLineTextField('text3', ['enableConditions' => true, 'conditions' => legacyCycleCondition([['trigger', 'wooo'], ['text1', 'wooo']])])
        ->create();
}

function legacyCycleSubmit($form, array $values): Submission
{
    $submission = new Submission(['title' => 'Legacy cycle']);
    $submission->setForm($form);
    $submission->setFieldValues($values);
    (new ConditionVisibility())->clear($submission);

    return $submission;
}

it('orders Formie 3 fields that show each other instead of refusing the form', function () {
    $form = legacyCycleForm();
    $order = array_map(fn($field) => $field->handle, (new ConditionGraph())->orderedFields($form));

    expect($order)->toEqualCanonicalizing(['trigger', 'text1', 'text3'])
        ->and(array_search('trigger', $order))->toBeLessThan(array_search('text1', $order))
        // The rule pointing back keeps Formie 4's order; the forward rule that would close the loop gives way.
        ->and(array_search('text1', $order))->toBeLessThan(array_search('text3', $order))
        ->and($form->validate())->toBeTrue(json_encode($form->getErrors()));
});

it('accepts submissions to Formie 3 fields that show each other, as Formie 3 did', function () {
    $form = legacyCycleForm();

    $both = legacyCycleSubmit($form, ['trigger' => '', 'text1' => 'wooo', 'text3' => 'test']);
    expect($both->getFieldValue('text1'))->toBe('wooo')
        ->and($both->getFieldValue('text3'))->toBe('test')
        ->and($both->validate())->toBeTrue(json_encode($both->getErrors()));

    $neither = legacyCycleSubmit($form, ['trigger' => '', 'text1' => 'posted', 'text3' => 'posted']);
    expect($neither->getFieldValue('text1'))->toBe('')
        ->and($neither->getFieldValue('text3'))->toBe('');

    $chain = legacyCycleSubmit($form, ['trigger' => 'test', 'text1' => 'wooo', 'text3' => 'kept']);
    expect($chain->getFieldValue('text1'))->toBe('wooo')
        ->and($chain->getFieldValue('text3'))->toBe('kept');
});
