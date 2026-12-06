<?php

use Tests\Support\WebRequestTestHelper;
use verbb\formie\Formie;
use verbb\formie\controllers\FormsController as LegacyFormsController;
use verbb\formie\controllers\server\FormsController;
use verbb\formie\elements\Form;
use verbb\formie\elements\Submission;
use verbb\formie\services\Forms;

// A statically cached page always carries page 1 and version 0, whoever views it (#3184).
// Refreshing its tokens gives a returning visitor the version their saved progress is at, and a render that
// restores a visitor's progress is never stored by a full-page cache.

// Blitz stores pages whatever their headers say, so Formie turns caching off through Blitz's own options.
if (!class_exists('putyourlightson\blitz\Blitz')) {
    eval('namespace putyourlightson\blitz; class Blitz { public static $plugin = null; }');
}

function staticCacheProgressForm(): Form
{
    return formie()->form()
        ->settings(['automaticSubmissionState' => true, 'disableCaptchas' => true, 'submitMethod' => 'ajax'])
        ->multiPage(2)->onPage(1)->singleLineTextField('name')->onPage(2)->singleLineTextField('second')
        ->create();
}

function staticCacheIncompleteSubmission(Form $form): Submission
{
    $submission = formie()->submission($form)->with(['name' => 'Private Name'])->save();
    $submission->isIncomplete = true;
    expect(Craft::$app->getElements()->saveElement($submission))->toBeTrue();

    return $submission;
}

// The form as the page renders it, on its own URL rather than the action URL.
function staticCachePageForm(Form $form): Form
{
    $pageForm = Form::find()->id($form->id)->one();
    $pageForm->setDraftContext('url:' . $form->siteId . ':contact');

    return $pageForm;
}

it('gives a returning visitor their saved version when a cached form refreshes its tokens', function(string $controller): void {
    $form = staticCacheProgressForm();
    $submission = staticCacheIncompleteSubmission($form);

    WebRequestTestHelper::withWebRequestContext(function($request) use ($form, $submission, $controller): void {
        $pageForm = staticCachePageForm($form);
        Formie::$plugin->getSubmissionProgress()->upsertProgressState($pageForm, $submission, (int)$pageForm->getPages()[1]->id);
        $refresh = static function(array $params) use ($request, $form, $controller): array {
            $request->setQueryParams(['handle' => $form->handle, 'siteId' => $form->siteId] + $params);
            // Each refresh is its own request in a browser, so don't reuse the form the last call looked up.
            (new ReflectionProperty(Forms::class, '_formLookupCaches'))->setValue(Formie::$plugin->getForms(), []);
            $instance = $controller === 'server' ? new FormsController('server/forms', Formie::$plugin) : new LegacyFormsController('forms', Formie::$plugin);

            return $instance->runAction('refresh-tokens')->data;
        };

        // Without the page's draft context, the action URL's own context has no progress.
        expect($refresh([]))->not->toHaveKey('version')
            ->and($submission->stateVersion)->toBeGreaterThan(0)
            ->and($refresh(['draftContextToken' => $pageForm->getDraftContextToken()])['version'] ?? null)->toBe($submission->stateVersion);
    }, ['method' => 'GET', 'headers' => ['Accept' => 'application/json']]);
})->with(['server', 'legacy']);

it('leaves the version out for a new visitor without starting a session', function(): void {
    $form = staticCacheProgressForm();

    WebRequestTestHelper::withWebRequestContext(function($request, $response, $session) use ($form): void {
        $request->setQueryParams(['handle' => $form->handle, 'siteId' => $form->siteId, 'draftContextToken' => staticCachePageForm($form)->getDraftContextToken()]);
        $result = (new FormsController('server/forms', Formie::$plugin))->runAction('refresh-tokens');

        expect($result->data)->not->toHaveKey('version')
            ->and($session->getIsActive())->toBeFalse();
    }, ['session' => false, 'method' => 'GET', 'headers' => ['Accept' => 'application/json']]);
});

it('keeps a render that restores a visitor\'s progress out of full-page caches', function(): void {
    $form = staticCacheProgressForm();
    $submission = staticCacheIncompleteSubmission($form);
    $blitz = (object)['generateCache' => (object)['options' => (object)['cachingEnabled' => true]]];
    $blitzClass = 'putyourlightson\blitz\Blitz';
    $blitzClass::$plugin = $blitz;

    try {
        WebRequestTestHelper::withWebRequestContext(function($request, $response) use ($form, $submission, $blitz): void {
            $view = Craft::$app->getView();
            $view->setTemplateMode($view::TEMPLATE_MODE_SITE);

            // Cached pages render CSRF asynchronously or not at all, since Craft's synchronous input sends no-cache headers itself.
            // A visitor with no saved progress gets the neutral render, which stays cacheable.
            $html = (string)Formie::$plugin->getRendering()->renderForm(staticCachePageForm($form), ['csrfInput' => false]);

            expect($html)->not->toContain('Private Name')
                ->and($blitz->generateCache->options->cachingEnabled)->toBeTrue()
                ->and((string)$response->getHeaders()->get('Cache-Control'))->not->toContain('no-store');

            Formie::$plugin->getSubmissionProgress()->upsertProgressState(staticCachePageForm($form), $submission, (int)$form->getPages()[1]->id);
            $html = (string)Formie::$plugin->getRendering()->renderForm(staticCachePageForm($form), ['csrfInput' => false]);

            expect($html)->toContain('Private Name')
                ->and($html)->toContain('name="expectedVersion" value="' . $submission->stateVersion . '"')
                ->and($blitz->generateCache->options->cachingEnabled)->toBeFalse()
                ->and((string)$response->getHeaders()->get('Cache-Control'))->toContain('private, no-store');
        });
    } finally {
        $blitzClass::$plugin = null;
    }
});
