<?php

declare(strict_types=1);

use verbb\formie\conditions\ConditionOperator;
use verbb\formie\elements\Form;
use verbb\formie\elements\Submission;
use verbb\formie\Formie;
use Tests\Support\WebRequestTestHelper;

// Page conditions use answers from previous pages, so the first page has nothing to depend on. Formie 3 always showed it,
// and forms upgraded with conditions left on it, such as ones naming a field that is no longer on the form, must still show.

function firstPageConditionsForm(int $pages, int $pageIndex, string $field, string $value): Form
{
    $builder = formie()
        ->form(['title' => 'First Page Conditions', 'settings' => ['submitMethod' => 'ajax']])
        ->multiPage($pages)
        ->onPage(1)->singleLineTextField('yourName', ['required' => true]);

    if ($pages > 1) {
        $builder = $builder->onPage(2)->singleLineTextField('pageTwoValue');
    }

    $form = $builder->create();
    $pageList = $form->getPages();
    $settings = $pageList[$pageIndex]->getPageSettings();
    $settings->enablePageConditions = true;
    $settings->pageConditions = [
        'showRule' => 'show',
        'conditionRule' => 'any',
        'conditions' => [[
            'field' => '{field:' . $field . '}',
            'condition' => ConditionOperator::EQ,
            'value' => $value,
        ]],
    ];
    $pageList[$pageIndex]->setPageSettings($settings->toArray());

    $layout = $form->getFormLayout();
    $layout->setPages($pageList);
    $form->setFormLayout($layout);
    Craft::$app->getElements()->saveElement($form);

    return $form;
}

it('shows the first page of a form whose page conditions are not met', function(int $pages, string $field): void {
    $form = firstPageConditionsForm($pages, 0, $field, 'Register your interest');
    $page = $form->getPages()[0];
    $submission = new Submission();
    $submission->setForm($form);

    $html = WebRequestTestHelper::withWebRequestContext(fn() => (string)Formie::$plugin->getRendering()->renderForm($form));
    $document = new DOMDocument();
    @$document->loadHTML($html);
    $section = (new DOMXPath($document))->query('//section[@data-formie-page]')->item(0);

    expect($page->isConditionallyHidden($submission))->toBeFalse()
        ->and($form->getFieldByHandle('yourName')->isConditionallyHidden($submission))->toBeFalse()
        ->and($section->hasAttribute('data-formie-conditionally-hidden'))->toBeFalse()
        ->and($section->hasAttribute('data-formie-conditions'))->toBeFalse();
})->with([
    'single page, field not on the form' => [1, 'whatWouldYouLikeToDo'],
    'single page, field on the page' => [1, 'yourName'],
    'first of two pages' => [2, 'pageTwoValue'],
]);

it('still hides a later page whose conditions are not met', function(): void {
    $form = firstPageConditionsForm(2, 1, 'yourName', 'Register your interest');
    $submission = new Submission();
    $submission->setForm($form);
    $submission->setFieldValueFromRequest('yourName', 'Someone');

    expect($form->getPages()[1]->isConditionallyHidden($submission))->toBeTrue()
        ->and($form->getPages()[1]->getConditionsJson())->not->toBeNull();
});
