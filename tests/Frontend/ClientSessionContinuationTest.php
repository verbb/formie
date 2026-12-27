<?php

use verbb\formie\elements\Form;
use verbb\formie\elements\Submission;
use verbb\formie\Formie;
use verbb\formie\models\FormSubmitRequest;
use verbb\formie\models\FormSubmitResult;
use verbb\formie\models\PageTransitionRequest;
use verbb\formie\models\SessionRefreshRequest;

// A client-rendered form carries each response's session into its next request. With Restore In-Progress Submissions
// Automatically off, that session is all that continues its submission, so refused requests and refreshes must keep it (#3209).

function clientSessionForm(bool $restore): Form
{
    return formie()->form()->settings(['automaticSubmissionState' => $restore, 'disableCaptchas' => true])
        ->multiPage(3)->onPage(1)->singleLineTextField('name', ['required' => true])
        ->onPage(2)->singleLineTextField('second', ['required' => true])
        ->onPage(3)->singleLineTextField('third', ['required' => true])->create();
}

function clientSessionSubmit(Form $form, array $session, array $values, string $action = 'submit'): FormSubmitResult
{
    return runClientSubmission(new FormSubmitRequest(['handle' => $form->handle, 'action' => $action, 'session' => $session, 'values' => $values]));
}

function clientSessionRefresh(Form $form, array $session): array
{
    return Formie::$plugin->getFormSessions()->refreshSession(new SessionRefreshRequest(['handle' => $form->handle, 'session' => $session]))->toArrayRecursive();
}

function clientSessionStart(Form $form): array
{
    return Formie::$plugin->getFormSessions()->issueInitialSession(Form::find()->id($form->id)->one())->toArrayRecursive();
}

function clientSessionSubmissions(Form $form): array
{
    return Submission::find()->formId($form->id)->isIncomplete(true)->isSpam(null)->orderBy('elements.id')->all();
}

$restore = ['restore off' => false, 'restore on' => true];

it('continues the submission after a page fails validation', function(bool $restore): void {
    $form = clientSessionForm($restore);

    withSubmissionGuardsPostContext(function() use ($form): void {
        $first = clientSessionSubmit($form, clientSessionStart($form), ['name' => 'Ben']);
        $invalid = clientSessionSubmit($form, $first->session->toArrayRecursive(), []);
        $fixed = clientSessionSubmit($form, $invalid->session->toArrayRecursive(), ['second' => 'Two']);

        expect($invalid->outcome)->toBe('validationFailed')
            ->and($invalid->session->continuation['progressId'] ?? null)->toBe($first->session->continuation['progressId'])
            ->and($fixed->outcome)->toBe('pageChanged')
            ->and($fixed->submissionUid)->toBe($first->submissionUid)
            ->and(clientSessionSubmissions($form))->toHaveCount(1);
    });
})->with($restore);

it('returns the current version and page after a conflict, so a retry continues the submission', function(bool $restore): void {
    $form = clientSessionForm($restore);

    withSubmissionGuardsPostContext(function() use ($form): void {
        $first = clientSessionSubmit($form, clientSessionStart($form), ['name' => 'Ben']);
        $session = $first->session->toArrayRecursive();
        $second = clientSessionSubmit($form, $session, ['second' => 'Two']);
        // Another window still holds the session from page 1.
        $session['tokens'] = clientSessionStart($form)['tokens'];
        $stale = clientSessionSubmit($form, $session, ['second' => 'Old window']);
        $retry = clientSessionSubmit($form, $stale->session->toArrayRecursive(), ['third' => 'Three']);

        expect($stale->outcome)->toBe('stateConflict')
            ->and($stale->session->version)->toBe($second->version)
            ->and($stale->session->currentPageId)->toBe((string)$form->getPages()[2]->id)
            ->and($retry->outcome)->toBe('completed')
            ->and($retry->submissionUid)->toBe($first->submissionUid)
            ->and(clientSessionSubmissions($form))->toBe([]);
    });
})->with($restore);

it('continues the submission after the session is refreshed', function(bool $restore): void {
    $form = clientSessionForm($restore);

    withSubmissionGuardsPostContext(function() use ($form): void {
        $first = clientSessionSubmit($form, clientSessionStart($form), ['name' => 'Ben']);
        $refreshed = clientSessionRefresh($form, $first->session->toArrayRecursive());
        $second = clientSessionSubmit($form, $refreshed, ['second' => 'Two']);
        $submissions = clientSessionSubmissions($form);

        expect($refreshed['version'])->toBe($first->version)
            ->and($refreshed['currentPageId'])->toBe((string)$form->getPages()[1]->id)
            ->and($refreshed['continuation']['progressId'] ?? null)->toBe($first->session->continuation['progressId'])
            ->and($second->outcome)->toBe('pageChanged')
            ->and($submissions)->toHaveCount(1)
            ->and((string)$submissions[0]->getFieldValue('name'))->toBe('Ben')
            ->and((string)$submissions[0]->getFieldValue('second'))->toBe('Two');
    });
})->with($restore);

it('changes page after a page fails validation', function(bool $restore): void {
    $form = clientSessionForm($restore);

    withSubmissionGuardsPostContext(function() use ($form): void {
        $first = clientSessionSubmit($form, clientSessionStart($form), ['name' => 'Ben']);
        $invalid = clientSessionSubmit($form, $first->session->toArrayRecursive(), []);
        $back = Formie::$plugin->getFormSessions()->persistPageState(new PageTransitionRequest([
            'handle' => $form->handle, 'targetPageId' => (string)$form->getPages()[0]->id, 'session' => $invalid->session->toArrayRecursive(), 'values' => [],
        ]));

        expect($back->success)->toBeTrue()
            ->and($back->submissionUid)->toBe($first->submissionUid)
            ->and(clientSessionSubmissions($form))->toHaveCount(1);
    });
})->with($restore);

it('keeps the version of a saved form opened from a resume link when its session is refreshed', function(bool $restore): void {
    $form = clientSessionForm($restore);

    withSubmissionGuardsPostContext(function() use ($form): void {
        $saved = clientSessionSubmit($form, clientSessionStart($form), ['name' => 'Ben'], 'save');
        $session = clientSessionStart($form);
        $session['continuation'] = ['grantToken' => $saved->resumeToken, 'draftContext' => $session['continuation']['draftContext'] ?? null];
        $refreshed = clientSessionRefresh($form, $session);

        expect($refreshed['version'])->toBe($saved->version)
            ->and($refreshed['continuation']['grantToken'])->toBe($saved->resumeToken);
    });
})->with($restore);

it('doesn\'t continue an earlier visit\'s submission from a new session when automatic restore is off', function(): void {
    $form = clientSessionForm(false);

    withSubmissionGuardsPostContext(function() use ($form): void {
        $earlier = clientSessionSubmit($form, clientSessionStart($form), ['name' => 'Earlier']);
        $refreshed = clientSessionRefresh($form, clientSessionStart($form));
        $invalid = clientSessionSubmit($form, $refreshed, []);
        $next = clientSessionSubmit($form, $invalid->session->toArrayRecursive(), ['name' => 'New visit']);
        // A made-up or someone else's reference isn't enough either.
        $forged = clientSessionStart($form);
        $forged['continuation']['progressId'] = '999999999';

        foreach ([$refreshed, $invalid->session->toArrayRecursive(), clientSessionRefresh($form, $forged)] as $session) {
            expect($session['version'])->toBe(0)->and($session['continuation'])->not->toHaveKey('progressId');
        }

        expect($next->submissionUid)->not->toBe($earlier->submissionUid)
            ->and(array_map(fn(Submission $submission) => (string)$submission->getFieldValue('name'), clientSessionSubmissions($form)))->toBe(['Earlier', 'New visit']);
    });
});
