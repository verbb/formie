<?php

declare(strict_types=1);

use craft\web\View;
use verbb\formie\Formie;

function renderFormHtmlForCsrfTests($form, array $renderOptions = []): string
{
    $view = Craft::$app->getView();
    $oldTemplateMode = $view->getTemplateMode();
    $view->setTemplateMode(View::TEMPLATE_MODE_SITE);

    try {
        return (string)Formie::$plugin->getRendering()->renderForm($form, $renderOptions);
    } finally {
        $view->setTemplateMode($oldTemplateMode);
    }
}

function withAsyncCsrfInputs(callable $callback): void
{
    Tests\Support\WebRequestTestHelper::withWebRequestContext(function () use ($callback): void {
        $config = Craft::$app->getConfig()->getGeneral();
        $original = $config->asyncCsrfInputs;
        $config->asyncCsrfInputs = true;

        try {
            $callback('name="' . $config->csrfTokenName . '"');
        } finally {
            $config->asyncCsrfInputs = $original;
        }
    });
}

it('renders the default csrf input when csrfInput is not provided', function (): void {
    Tests\Support\WebRequestTestHelper::withWebRequestContext(function (): void {
        $form = formie()
            ->form(['title' => 'CSRF Default'])
            ->singleLineTextField('message')
            ->create();

        $csrfParam = Craft::$app->getConfig()->getGeneral()->csrfTokenName;
        $html = renderFormHtmlForCsrfTests($form);

        expect($html)->toContain('name="' . $csrfParam . '"')
            ->toContain('data-formie-csrf')
            ->toContain('data-formie-csrf-param="' . $csrfParam . '"');
    });
})->group('security');

it('omits the csrf input when csrfInput is false', function (): void {
    Tests\Support\WebRequestTestHelper::withWebRequestContext(function (): void {
        $form = formie()
            ->form(['title' => 'CSRF Omitted'])
            ->singleLineTextField('message')
            ->create();

        $csrfParam = Craft::$app->getConfig()->getGeneral()->csrfTokenName;
        $html = renderFormHtmlForCsrfTests($form, ['csrfInput' => false]);

        expect($html)->not->toContain('name="' . $csrfParam . '"')
            ->toContain('name="requestToken"');
    });
})->group('security');

it('passes csrfInput options through to Craft csrfInput', function (): void {
    Tests\Support\WebRequestTestHelper::withWebRequestContext(function (): void {
        $form = formie()
            ->form(['title' => 'CSRF Async'])
            ->singleLineTextField('message')
            ->create();

        $html = renderFormHtmlForCsrfTests($form, [
            'csrfInput' => ['async' => true],
        ]);

        // Craft async CSRF renders a custom element (not a classic hidden input).
        expect($html)->toContain('<craft-csrf-input')
            ->and($html)->not->toContain('name="' . Craft::$app->getConfig()->getGeneral()->csrfTokenName . '"');
    });
})->group('security');

it('follows Craft’s asyncCsrfInputs setting unless the render option sets async', function (array $renderOptions, bool $async): void {
    withAsyncCsrfInputs(function (string $tokenInput) use ($renderOptions, $async): void {
        $form = formie()
            ->form(['title' => 'CSRF Global Async'])
            ->singleLineTextField('message')
            ->create();

        $html = renderFormHtmlForCsrfTests($form, $renderOptions);
        $headers = Craft::$app->getResponse()->getHeaders();

        expect(str_contains($html, '<craft-csrf-input'))->toBe($async)
            ->and(str_contains($html, $tokenInput))->toBe(!$async)
            // A full-page cache skips any page sent with these.
            ->and($headers->has('Cache-Control'))->toBe(!$async)
            // Browser code finds the input Craft adds later by this name, as it has no Formie marker.
            ->and($html)->toContain('data-formie-csrf-param="');
    });
})->with([
    'no option' => [[], true],
    'true' => [['csrfInput' => true], true],
    'other attributes only' => [['csrfInput' => ['autocomplete' => 'on']], true],
    'async off' => [['csrfInput' => ['async' => false]], false],
])->group('security');

it('keeps the csrf token in HTML returned without Craft’s async script', function (): void {
    withAsyncCsrfInputs(function (string $tokenInput): void {
        $form = formie()
            ->form(['title' => 'CSRF Payload'])
            ->singleLineTextField('message')
            ->create();

        $view = Craft::$app->getView();
        $view->setTemplateMode(View::TEMPLATE_MODE_SITE);
        $builder = Formie::$plugin->getServerRenderPayloadBuilder();

        expect($builder->buildServerRenderPayload($form)['html'])->toContain($tokenInput)
            ->not->toContain('<craft-csrf-input')
            ->and($builder->buildServerRenderPayload($form, ['csrfInput' => ['async' => true]])['html'])->toContain($tokenInput)
            ->and($builder->buildServerRenderPayload($form, ['csrfInput' => false])['html'])->not->toContain($tokenInput);
    });
})->group('security');
