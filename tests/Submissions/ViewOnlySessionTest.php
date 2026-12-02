<?php

use Tests\Support\UploadTestHelper;
use Tests\Support\WebRequestTestHelper;
use verbb\formie\Formie;
use verbb\formie\controllers\server\FormsController;
use verbb\formie\helpers\UploadAccess;

// Viewing a form, or refreshing its tokens on a statically cached page, must not start a PHP session (#3173).
// A new session sends a CraftSessionId cookie and `Cache-Control: no-store`, so cached pages stop being cacheable.
function viewOnlySessionForm(string $variant): verbb\formie\elements\Form
{
    $factory = formie()->form()->settings(['automaticSubmissionState' => true, 'disableCaptchas' => true, 'submitMethod' => 'page-reload']);

    return match ($variant) {
        'upload' => $factory->singleLineTextField('name')->fileUploadField('photo', ['restrictFiles' => false, 'uploadLocationSource' => 'folder:' . UploadTestHelper::ensureUploadVolume()->uid])->create(),
        'multipage' => $factory->multiPage(2)->onPage(1)->singleLineTextField('name')->onPage(2)->singleLineTextField('second')->create(),
        default => $factory->singleLineTextField('name')->create(),
    };
}

it('does not open a session when a guest views a form or refreshes its tokens', function(string $variant): void {
    $form = viewOnlySessionForm($variant);

    WebRequestTestHelper::withWebRequestContext(function($request, $response, $session) use ($form): void {
        $view = Craft::$app->getView();
        $view->setTemplateMode($view::TEMPLATE_MODE_SITE);
        $html = (string)Formie::$plugin->getRendering()->renderForm($form);

        expect($html)->toContain('name="requestToken"')
            ->and($session->getIsActive())->toBeFalse();

        $result = (new FormsController('server/forms', Formie::$plugin))->runAction('refresh-tokens');

        expect($result->data['requestToken'] ?? null)->toBeString()
            ->and($result->data['csrf']['token'] ?? null)->toBeString()
            ->and($result->data)->not->toHaveKey('uploadCreateToken')
            ->and($session->getIsActive())->toBeFalse();
    }, ['session' => false, 'method' => 'GET', 'queryParams' => ['handle' => $form->handle, 'siteId' => $form->siteId], 'headers' => ['Accept' => 'application/json']]);
})->with(['plain', 'upload', 'multipage']);

it('opens the session when progress is first saved and finds it again', function(): void {
    $form = viewOnlySessionForm('multipage');
    $submission = formie()->submission($form)->with(['name' => 'Started'])->save();
    $submission->isIncomplete = true;
    expect(Craft::$app->getElements()->saveElement($submission))->toBeTrue();
    $secondPage = $form->getPages()[1];

    WebRequestTestHelper::withWebRequestContext(function($request, $response, $session) use ($form, $submission, $secondPage): void {
        $progress = Formie::$plugin->getSubmissionProgress();

        expect($progress->getProgressState($form))->toBeNull()
            ->and($session->getIsActive())->toBeFalse();

        $progress->upsertProgressState($form, $submission, $secondPage->id);

        expect($session->getIsActive())->toBeTrue()
            ->and($progress->getProgressState($form)?->currentPageId)->toBe((int)$secondPage->id);
    }, ['session' => false]);
});

it('starts the session before naming a guest upload staging folder', function(): void {
    UploadTestHelper::ensureUploadVolume();

    WebRequestTestHelper::withWebRequestContext(function($request, $response, $session): void {
        // Craft names a guest's temporary upload folder after the session ID, so the first upload must start it.
        $folder = Formie::$plugin->getFileUploads()->getStagingFolder();

        expect($session->getIsActive())->toBeTrue()
            ->and($session->getId())->not->toBe('')
            ->and($folder->path)->toBe('user_' . sha1($session->getId()) . '/');
    }, ['session' => false, 'method' => 'POST']);
});

it('still issues a working upload creation token to a visitor with a session', function(): void {
    $form = viewOnlySessionForm('upload');

    WebRequestTestHelper::withWebRequestContext(function($request, $response, $session) use ($form): void {
        $payload = Formie::$plugin->getFormSessions()->buildTokenPayload($form);

        expect($payload['uploadCreateToken'] ?? null)->toBeString()
            ->and(UploadAccess::validateCreateToken($form, $payload['uploadCreateToken']))->toBeTrue();
    });
});
