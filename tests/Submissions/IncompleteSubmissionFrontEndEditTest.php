<?php

declare(strict_types=1);

use Tests\Support\WebRequestTestHelper;
use verbb\formie\Formie;
use verbb\formie\elements\Form;
use verbb\formie\elements\Submission;
use verbb\formie\enums\SubmissionOperation;
use verbb\formie\models\HtmlSubmissionRequest;
use verbb\formie\services\Forms;
use verbb\formie\services\SubmissionGrants;

use yii\web\ForbiddenHttpException;

// A visitor starts a multi-page form on one page, then continues the incomplete submission on another page that
// shows it with setSubmission() (#3214). Saved progress belongs to the first page, so only the edit render's token
// lets the second one continue it.

function incompleteEditForm(): Form
{
    return formie()->form()
        ->settings(['automaticSubmissionState' => false, 'disableCaptchas' => true, 'submitMethod' => 'ajax'])
        ->multiPage(2)->onPage(1)->singleLineTextField('firstAnswer')->onPage(2)->singleLineTextField('secondAnswer')
        ->create();
}

// The form as rendered on a page of the site, which is what its saved progress is tied to.
function incompleteEditPageForm(Form $form, string $path): Form
{
    (new ReflectionProperty(Forms::class, '_formLookupCaches'))->setValue(Formie::$plugin->getForms(), []);
    $pageForm = Form::find()->id($form->id)->siteId($form->siteId)->one();
    $pageForm->setDraftContext('url:' . $form->siteId . ':' . $path);

    return $pageForm;
}

function incompleteEditPageSave(Form $pageForm, int $page, array $fields, array $params = []): mixed
{
    (new ReflectionProperty(Forms::class, '_formLookupCaches'))->setValue(Formie::$plugin->getForms(), []);
    Craft::$app->getRequest()->setBodyParams(['fields' => $fields]);

    return runHtmlSubmission(new HtmlSubmissionRequest($params + [
        'handle' => $pageForm->handle, 'siteId' => $pageForm->siteId, 'operation' => SubmissionOperation::SUBMIT,
        'submitAction' => 'submit', 'fieldParamNamespace' => 'fields', 'expectedVersion' => 0,
        'pageId' => (int)$pageForm->getPages()[$page - 1]->id, 'draftContextToken' => $pageForm->getDraftContextToken(),
    ]))->response;
}

function incompleteEditStart(Form $form, string $answer = 'One'): Submission
{
    $started = incompleteEditPageSave(incompleteEditPageForm($form, 'contact'), 1, ['firstAnswer' => $answer]);

    expect($started->success)->toBeTrue()
        ->and($started->submission->isIncomplete)->toBeTrue();

    return Submission::find()->id($started->submission->id)->isIncomplete(true)->status(null)->one();
}

// Each page of the edit page posts the hidden inputs its render gave it.
function incompleteEditSave(Form $editForm, Submission $submission, int $page, array $fields, ?string $editToken): mixed
{
    $submission = Submission::find()->id($submission->id)->isIncomplete(true)->status(null)->one();

    return incompleteEditPageSave($editForm, $page, $fields, [
        'submissionUid' => $submission->uid, 'submissionEditToken' => $editToken, 'expectedVersion' => $submission->stateVersion,
    ]);
}

it('continues an incomplete submission page by page on a page that shows it with setSubmission()', function(): void {
    $form = incompleteEditForm();

    WebRequestTestHelper::withWebRequestContext(function() use ($form): void {
        $submission = incompleteEditStart($form);

        $editForm = incompleteEditPageForm($form, 'edit-submission');
        $editForm->setSubmission($submission);
        $editToken = $editForm->getSubmissionEditToken();

        $first = incompleteEditSave($editForm, $submission, 1, ['firstAnswer' => 'One edited'], $editToken);
        $afterFirst = Submission::find()->id($submission->id)->isIncomplete(null)->status(null)->one();

        expect($first->success)->toBeTrue()
            ->and($first->nextPage?->id)->toBe($form->getPages()[1]->id)
            ->and($afterFirst->isIncomplete)->toBeTrue()
            ->and($afterFirst->getFieldValue('firstAnswer'))->toBe('One edited');

        $last = incompleteEditSave($editForm, $submission, 2, ['secondAnswer' => 'Two'], $editToken);
        $completed = Submission::find()->id($submission->id)->isIncomplete(null)->status(null)->one();

        expect($last->success)->toBeTrue()
            ->and($completed->isIncomplete)->toBeFalse()
            ->and($completed->getFieldValue('firstAnswer'))->toBe('One edited')
            ->and($completed->getFieldValue('secondAnswer'))->toBe('Two')
            ->and(Submission::find()->formId((int)$form->id)->isIncomplete(null)->status(null)->ids())->toBe([$submission->id]);
    });
});

it('still refuses an edit page save of an incomplete submission without its edit token', function(?string $token): void {
    $form = incompleteEditForm();

    WebRequestTestHelper::withWebRequestContext(function() use ($form, $token): void {
        $submission = incompleteEditStart($form);

        if ($token === 'other') {
            // A real edit token, but for another incomplete submission of the same form.
            $other = Submission::find()->id(incompleteEditStart($form, 'Other')->id)->isIncomplete(true)->status(null)->one();
            $token = Formie::$plugin->getSubmissionGrants()->issue($other, SubmissionGrants::CONTINUE)->token;
        }

        $editForm = incompleteEditPageForm($form, 'edit-submission');
        $editForm->setSubmission($submission);

        expect(fn() => incompleteEditSave($editForm, $submission, 1, ['firstAnswer' => 'Changed'], $token))->toThrow(ForbiddenHttpException::class)
            ->and(Submission::find()->id($submission->id)->isIncomplete(null)->status(null)->one()->getFieldValue('firstAnswer'))->toBe('One');
    });
})->with([null, 'not-a-real-token', 'other']);
