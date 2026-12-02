<?php

declare(strict_types=1);

use verbb\formie\Formie;
use verbb\formie\elements\Form;

it('opens a preview slideout with its frame and unsaved-submission notice', function (): void {
    \Tests\Support\WebRequestTestHelper::withWebRequestContext(function ($request): void {
        $request->setIsCpRequest(true);
        Craft::$app->getUser()->setIdentity(\craft\elements\User::find()->admin(true)->one());
        $token = Formie::$plugin->getFormPreview()->createSession(['title' => 'Preview', 'handle' => 'preview', 'pages' => []]);
        $request->setQueryParams(['previewKey' => $token]);
        $controller = new \verbb\formie\controllers\FormsController('forms', Formie::$plugin);
        $screen = $controller->actionPreviewSlideout()->getBehavior(\craft\web\CpScreenResponseBehavior::NAME);
        expect($screen->contentHtml)->toContain('<iframe')
            ->and(implode("\n", Craft::$app->getView()->css))->toContain('.formie-form-preview-iframe');
        $notice = property_exists($screen, 'toolbarHtml') ? $screen->toolbarHtml : $screen->contentHtml;
        expect($notice)->toContain('Submissions are not saved.');
    });
});

it('stores and retrieves preview sessions for the current user', function (): void {
    \Tests\Support\WebRequestTestHelper::withWebRequestContext(function (): void {
        $admin = \craft\elements\User::find()->admin(true)->one();
        expect($admin)->not->toBeNull();
        Craft::$app->getUser()->setIdentity($admin);
        $service = Formie::$plugin->getFormPreview();
        $token = $service->createSession([
            'title' => 'Preview Session',
            'handle' => 'previewSession' . uniqid(),
            'pages' => [],
        ]);

        expect($token)->not->toBeEmpty()
            ->and($service->getSessionBodyParams($token)['title'])->toBe('Preview Session');
    });
});

it('prepares preview forms without custom templates or availability gates', function (): void {
    \Tests\Support\WebRequestTestHelper::withWebRequestContext(function (): void {
        $admin = \craft\elements\User::find()->admin(true)->one();
        expect($admin)->not->toBeNull();
        Craft::$app->getUser()->setIdentity($admin);
        $form = formie()
            ->form(['title' => 'Preview Availability'])
            ->singleLineTextField('fullName')
            ->create();

        $form->templateId = 999;
        $form->getSettings()->requireUser = true;
        $form->getSettings()->scheduleForm = true;
        $form->getSettings()->limitSubmissions = true;

        $prepared = Formie::$plugin->getFormPreview()->prepareFormForPreview($form);

        expect($prepared->templateId)->toBeNull()
            ->and($prepared->getTemplate())->toBeNull()
            ->and($prepared->getSettings()->requireUser)->toBeFalse()
            ->and($prepared->getSettings()->scheduleForm)->toBeFalse()
            ->and($prepared->getSettings()->limitSubmissions)->toBeFalse();
    });
});

it('renders stock preview HTML for a simple form', function (): void {
    \Tests\Support\WebRequestTestHelper::withWebRequestContext(function (): void {
        $admin = \craft\elements\User::find()->admin(true)->one();
        expect($admin)->not->toBeNull();
        Craft::$app->getUser()->setIdentity($admin);
        $form = formie()
            ->form(['title' => 'Preview Render'])
            ->singleLineTextField('fullName')
            ->create();

        $token = Formie::$plugin->getFormPreview()->createSession([
            'id' => $form->id,
            'title' => $form->title,
            'handle' => $form->handle,
            'pages' => $form->getFormLayout()->getFormBuilderConfig(),
            'settings' => $form->getSettings()->toArray(),
        ]);

        $preview = Formie::$plugin->getFormPreview()->renderPreviewFrame($token);

        expect($preview['html'])->toContain('data-formie-form')
            ->and($preview['html'])->toContain('fullName')
            ->and(str_contains($preview['themeCss'] ?? '', '@layer formie-base'))->toBe(Formie::$plugin->getSettings()->useCssLayers)
            ->and($preview['themeCss'] ?? '')->toContain('.formie-form');
    });
});

it('uses stock template paths when useStockTemplates is enabled', function (): void {
    \Tests\Support\WebRequestTestHelper::withWebRequestContext(function (): void {
        $admin = \craft\elements\User::find()->admin(true)->one();
        expect($admin)->not->toBeNull();
        Craft::$app->getUser()->setIdentity($admin);
        $form = formie()
            ->form(['title' => 'Preview Stock Templates'])
            ->singleLineTextField('fullName')
            ->create();

        Formie::$plugin->getRendering()->pushRenderFrame($form, [
            'useStockTemplates' => true,
        ]);

        $path = Formie::$plugin->getRendering()->getFormComponentTemplatePath($form, 'form');

        Formie::$plugin->getRendering()->popRenderFrame();

        expect($path)->toContain(Craft::getAlias('@verbb/formie/templates/_special/form-template'));
    });
});
