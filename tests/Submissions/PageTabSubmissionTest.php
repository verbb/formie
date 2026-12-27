<?php

use Tests\Support\WebRequestTestHelper;
use verbb\formie\Formie;
use verbb\formie\controllers\SubmissionsController as LegacySubmissionsController;
use verbb\formie\controllers\server\SubmissionsController;
use verbb\formie\elements\Form;
use verbb\formie\elements\Submission;
use verbb\formie\models\HtmlSubmissionRequest;
use verbb\formie\services\Forms;

// With Restore In-Progress Submissions Automatically off, saved progress alone never continues a submission.
// A page tab has to name the one its form is filling in, as the Next button does (#3209).

function pageTabForm(bool $restore = false): Form
{
    return formie()->form()
        ->settings(['automaticSubmissionState' => $restore, 'disableCaptchas' => true, 'submitMethod' => 'ajax', 'displayPageTabs' => true])
        ->multiPage(4)->onPage(1)->singleLineTextField('name')->onPage(2)->singleLineTextField('second')->onPage(3)->singleLineTextField('third')->onPage(4)->singleLineTextField('fourth')
        ->create();
}

function pageTabNext(Form $form, int $page, array $fields, array $params = []): array
{
    Craft::$app->getRequest()->setBodyParams(['fields' => $fields]);
    $result = runHtmlSubmission(new HtmlSubmissionRequest($params + [
        'handle' => $form->handle, 'siteId' => $form->siteId, 'submitAction' => 'submit', 'expectedVersion' => 0,
        'pageId' => (int)$form->getPages()[$page - 1]->id, 'draftContextToken' => pageTabDraftToken($form),
    ]));

    return ['success' => $result->response->success, 'uid' => $result->response->submission->uid, 'version' => $result->response->outcome->version];
}

function pageTabClick(string $controller, Form $form, int $page, array $fields, array $params = []): array
{
    // Each click is its own request in a browser, so don't reuse the form the last one looked up.
    (new ReflectionProperty(Forms::class, '_formLookupCaches'))->setValue(Formie::$plugin->getForms(), []);
    Craft::$app->getResponse()->setStatusCode(200);
    Craft::$app->getRequest()->setBodyParams($params + [
        'handle' => $form->handle, 'siteId' => (string)$form->siteId, 'pageId' => (string)$form->getPages()[$page - 1]->id, 'fields' => $fields,
        'requestToken' => Formie::$plugin->getSubmissionGuards()->issueRequestToken($form), 'draftContextToken' => pageTabDraftToken($form),
        'formStartedAt' => (string)((int)(microtime(true) * 1000) - 60000), 'formieHoneypot' => '',
    ]);
    $instance = $controller === 'server' ? new SubmissionsController('server/submissions', Formie::$plugin) : new LegacySubmissionsController('submissions', Formie::$plugin);

    return $instance->actionSetPage()->data;
}

// The form on its page's URL rather than the action URL.
function pageTabPageForm(Form $form): Form
{
    $pageForm = Form::find()->id($form->id)->siteId($form->siteId)->one();
    $pageForm->setDraftContext('url:' . $form->siteId . ':contact');

    return $pageForm;
}

function pageTabDraftToken(Form $form): string
{
    $sites = Craft::$app->getSites();
    $currentSite = $sites->getCurrentSite();
    // The page runs on the form's site, whichever site its action URLs run on.
    $sites->setCurrentSite($form->siteId);

    try {
        return pageTabPageForm($form)->getDraftContextToken();
    } finally {
        $sites->setCurrentSite($currentSite);
    }
}

function pageTabSubmissions(Form $form): array
{
    return Submission::find()->formId($form->id)->siteId($form->siteId)->isIncomplete(true)->isSpam(null)->orderBy('elements.id')->all();
}

function withPageTabRequest(callable $callback): void
{
    WebRequestTestHelper::withWebRequestContext($callback, ['method' => 'POST', 'headers' => ['Accept' => 'application/json']]);
}

it('continues the same submission when a page tab is clicked after saving a page', function(string $controller, bool $restore): void {
    $form = pageTabForm($restore);

    withPageTabRequest(function() use ($form, $controller): void {
        $saved = pageTabNext($form, 1, ['name' => 'Ben']);
        $back = pageTabClick($controller, $form, 1, ['second' => 'Two'], ['submissionUid' => $saved['uid'], 'expectedVersion' => (string)$saved['version']]);
        $forward = pageTabClick($controller, $form, 2, ['name' => 'Ben Updated'], ['submissionUid' => $saved['uid'], 'expectedVersion' => (string)($back['session']['version'] ?? 0)]);
        $submissions = pageTabSubmissions($form);

        expect($back['success'])->toBeTrue()
            ->and($back['session']['version'])->toBe($saved['version'] + 1)
            ->and($forward['success'])->toBeTrue()
            ->and($forward['submissionUid'] ?? null)->toBe($saved['uid'])
            ->and($submissions)->toHaveCount(1)
            ->and((string)$submissions[0]->getFieldValue('name'))->toBe('Ben Updated')
            ->and((string)$submissions[0]->getFieldValue('second'))->toBe('Two');
    });
})->with(['server', 'legacy'])->with(['restore off' => false, 'restore on' => true]);

it('returns the submission a page tab starts, so the next click and Next continue it', function(string $controller): void {
    $form = pageTabForm();

    withPageTabRequest(function() use ($form, $controller): void {
        $first = pageTabClick($controller, $form, 2, ['name' => 'Ben'], ['expectedVersion' => '0']);

        expect($first['success'])->toBeTrue()
            ->and($first['submissionUid'] ?? null)->toBe(pageTabSubmissions($form)[0]->uid);

        $back = pageTabClick($controller, $form, 1, [], ['submissionUid' => $first['submissionUid'], 'expectedVersion' => (string)$first['session']['version']]);
        $next = pageTabNext($form, 1, ['name' => 'Ben'], ['submissionUid' => $first['submissionUid'], 'expectedVersion' => $back['session']['version']]);

        expect($back['success'])->toBeTrue()
            ->and($next['success'])->toBeTrue()
            ->and($next['uid'])->toBe($first['submissionUid'])
            ->and(pageTabSubmissions($form))->toHaveCount(1);
    });
})->with(['server', 'legacy']);

it('changes the submission the form shows rather than the one last saved in the browser', function(bool $restore): void {
    $form = pageTabForm($restore);

    withPageTabRequest(function() use ($form): void {
        // A visitor can have more than one, such as with form.setSubmission().
        $older = pageTabNext($form, 1, ['name' => 'Older']);
        $pageForm = pageTabPageForm($form);
        $grants = Formie::$plugin->getSubmissionGrants();
        Formie::$plugin->getSubmissionProgress()->clearProgressState($pageForm);
        $grants->exchange($grants->issue(Submission::find()->uid($older['uid'])->isIncomplete(true)->one(), $grants::CONTINUE)->token, $grants::CONTINUE, $pageForm);
        // The browser's latest saved progress is the newer one's.
        $newer = pageTabNext($form, 1, ['name' => 'Newer']);
        expect(Formie::$plugin->getSubmissionProgress()->getProgressState($pageForm)?->submissionId)->toBe(Submission::find()->uid($newer['uid'])->isIncomplete(true)->one()->id);

        $result = pageTabClick('server', $form, 2, ['name' => 'Older Updated'], ['submissionUid' => $older['uid'], 'expectedVersion' => (string)$older['version']]);
        $names = array_map(fn(Submission $submission) => (string)$submission->getFieldValue('name'), pageTabSubmissions($form));

        expect($result['success'])->toBeTrue()->and($names)->toBe(['Older Updated', 'Newer']);
    });
})->with(['restore off' => false, 'restore on' => true]);

it('keeps the submission\'s version when a page tab is refused, so it isn\'t copied', function(string $controller): void {
    $form = pageTabForm();

    withPageTabRequest(function() use ($form, $controller): void {
        $saved = pageTabNext($form, 1, ['name' => 'Ben']);
        $identity = ['submissionUid' => $saved['uid']];
        // Page 4 isn't reachable yet, then a second window's click carries an old version.
        $ahead = pageTabClick($controller, $form, 4, ['name' => 'Ben'], $identity + ['expectedVersion' => (string)$saved['version']]);
        $stale = pageTabClick($controller, $form, 2, ['name' => 'Stale'], $identity + ['expectedVersion' => '0']);

        expect($ahead['success'])->toBeFalse()
            ->and($ahead['session']['version'])->toBe($saved['version'])
            ->and($stale['success'])->toBeFalse()
            ->and($stale['session']['version'])->toBe($saved['version'])
            ->and(pageTabSubmissions($form))->toHaveCount(1);
    });
})->with(['server', 'legacy']);

it('refuses a page tab naming a submission the browser has no access to', function(string $controller, bool $restore): void {
    $form = pageTabForm($restore);
    $other = formie()->submission($form)->with(['name' => 'Someone Else'])->save();
    $other->isIncomplete = true;
    expect(Craft::$app->getElements()->saveElement($other))->toBeTrue();

    withPageTabRequest(function() use ($form, $controller, $other): void {
        $result = pageTabClick($controller, $form, 2, ['name' => 'Changed'], ['submissionUid' => $other->uid, 'expectedVersion' => (string)$other->stateVersion]);
        $submissions = pageTabSubmissions($form);

        expect($result['success'])->toBeFalse()
            ->and($result['submissionUid'] ?? null)->toBeNull()
            ->and($submissions)->toHaveCount(1)
            ->and((string)$submissions[0]->getFieldValue('name'))->toBe('Someone Else');
    });
})->with(['server', 'legacy'])->with(['restore off' => false, 'restore on' => true]);

it('starts a new submission for a page tab on a new visit when automatic restore is off', function(): void {
    $form = pageTabForm();

    withPageTabRequest(function() use ($form): void {
        pageTabNext($form, 1, ['name' => 'Earlier']);
        $result = pageTabClick('server', $form, 2, ['name' => 'New visit'], ['expectedVersion' => '0']);
        $names = array_map(fn(Submission $submission) => (string)$submission->getFieldValue('name'), pageTabSubmissions($form));

        expect($result['success'])->toBeTrue()->and($names)->toBe(['Earlier', 'New visit']);
    });
});

it('continues a submission on the site the page posts when its action URLs run on the primary site', function(string $controller, bool $restore): void {
    $siteId = (int)(Craft::$app->getSites()->getAllSiteIds()[1] ?? 0);

    if (!$siteId) {
        $this->markTestSkipped('Requires the default multisite runtime.');
    }

    $form = Form::find()->id(pageTabForm($restore)->id)->siteId($siteId)->one();

    withPageTabRequest(function() use ($form, $controller, $siteId): void {
        expect((int)Craft::$app->getSites()->getCurrentSite()->id)->not->toBe($siteId);

        $saved = pageTabNext($form, 1, ['name' => 'Ben']);
        $back = pageTabClick($controller, $form, 1, [], ['submissionUid' => $saved['uid'], 'expectedVersion' => (string)$saved['version']]);

        expect($back['success'])->toBeTrue()
            ->and($back['submissionUid'])->toBe($saved['uid'])
            ->and(pageTabSubmissions($form))->toHaveCount(1);
    });
})->with(['server', 'legacy'])->with(['restore off' => false, 'restore on' => true]);
