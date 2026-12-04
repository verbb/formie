<?php

declare(strict_types=1);

use Tests\Support\WebRequestTestHelper;
use verbb\formie\Formie;
use verbb\formie\elements\Form;
use verbb\formie\fields\SingleLineText;
use verbb\formie\services\Rendering;

function legacyThemeClassesForm(): Form
{
    return formie()
        ->form(['title' => 'Legacy theme classes'])
        ->settings(['displayPageTabs' => true])
        ->multiPage(2)
        ->onPage(1)
        ->singleLineTextField('firstName', ['required' => true, 'cssClasses' => 'custom-class'])
        ->radioField('contactMethod', ['options' => [['label' => 'Email', 'value' => 'email'], ['label' => 'Phone', 'value' => 'phone']]])
        ->checkboxesField('topics', ['options' => [['label' => 'News', 'value' => 'news'], ['label' => 'Events', 'value' => 'events']]])
        ->dropdownField('state', ['options' => [['label' => 'NSW', 'value' => 'nsw'], ['label' => 'VIC', 'value' => 'vic']]])
        ->groupField('details', ['rows' => [['fields' => [['type' => SingleLineText::class, 'handle' => 'homeCity', 'label' => 'Home City']]]]])
        ->onPage(2)
        ->multiLineTextField('comments')
        ->agreeField('terms')
        ->create();
}

function withLegacyThemeClasses(bool $enabled, callable $callback, bool $compatibilityMode = true): mixed
{
    $settings = Formie::$plugin->getSettings();
    $previous = [$settings->legacyThemeClasses, $settings->compatibilityMode];
    $settings->legacyThemeClasses = $enabled;
    $settings->compatibilityMode = $compatibilityMode;

    try {
        return $callback();
    } finally {
        [$settings->legacyThemeClasses, $settings->compatibilityMode] = $previous;
    }
}

function renderLegacyThemeForm(Form $form, bool $enabled, array $renderOptions = [], bool $cpRequest = false, bool $compatibilityMode = true): string
{
    return withLegacyThemeClasses($enabled, fn(): string => WebRequestTestHelper::withWebRequestContext(function($request) use ($form, $renderOptions, $cpRequest): string {
        $request->setIsCpRequest($cpRequest);

        // A fresh element and rendering service per render, so no render state carries over.
        $fresh = Form::find()->id($form->id)->one();

        return withFreshRendering(fn(Rendering $rendering): string => (string)$rendering->renderForm($fresh, $renderOptions));
    }), $compatibilityMode);
}

function withFreshRendering(callable $callback): mixed
{
    $previous = Formie::$plugin->getRendering();
    $rendering = new Rendering();
    Formie::$plugin->set('rendering', $rendering);

    try {
        return $callback($rendering);
    } finally {
        Formie::$plugin->set('rendering', $previous);
    }
}

function normalizeLegacyThemeRender(string $html): string
{
    // Per-render tokens and IDs differ between any two renders.
    return preg_replace([
        '/value="[^"]{40,}"/',
        '/draftContextToken=[^&"]*/',
        // Each render gets the next render number.
        '/(formie-[a-z]+-[0-9a-f]{10})-\d+/',
    ], [
        'value="X"',
        'draftContextToken=X',
        '$1-N',
    ], $html);
}

function stripLegacyThemeAdditions(string $html): string
{
    $html = preg_replace_callback('/ class="([^"]*)"/', static function(array $matches): string {
        $classes = array_filter(explode(' ', $matches[1]), static fn(string $class): bool => !str_starts_with($class, 'fui-'));

        return ' class="' . implode(' ', $classes) . '"';
    }, $html);

    // The browser state class map is serialised into the form's config.
    $html = preg_replace('/,&quot;fui-[a-z-]+&quot;|,\\\\?"fui-[a-z-]+\\\\?"/', '', $html);

    return preg_replace('/ data-(?:field-handle|field-type|fui-field-count)="[^"]*"/', '', $html);
}

function legacyThemeDom(string $html): DOMXPath
{
    $document = new DOMDocument();
    @$document->loadHTML('<?xml encoding="utf-8" ?>' . $html);

    return new DOMXPath($document);
}

function legacyThemeClassesOf(DOMXPath $xpath, string $query): array
{
    $node = $xpath->query($query)->item(0);

    expect($node)->not->toBeNull($query);

    return explode(' ', (string)$node->getAttribute('class'));
}

it('leaves markup byte-identical with the setting off', function(): void {
    $form = legacyThemeClassesForm();
    $off = normalizeLegacyThemeRender(renderLegacyThemeForm($form, false));
    $offAgain = normalizeLegacyThemeRender(renderLegacyThemeForm($form, false));
    $on = normalizeLegacyThemeRender(renderLegacyThemeForm($form, true));

    expect($off)->toBe($offAgain)
        ->and($off)->not->toContain('fui-')
        ->and($off)->not->toContain('data-field-handle')
        ->and($off)->not->toContain('formie-fui-variables.css')
        ->and($on)->toContain('fui-field')
        // The setting only adds to the markup. Removing what it adds gives the setting-off render.
        ->and(stripLegacyThemeAdditions($on))->toBe($off);
});

it('adds Formie 3 classes and data attributes with the setting on', function(): void {
    $form = legacyThemeClassesForm();
    $xpath = legacyThemeDom(renderLegacyThemeForm($form, true));
    $field = '//*[@data-field-handle="firstName"]';

    expect(legacyThemeClassesOf($xpath, '//form'))->toContain('formie-form', 'fui-i', 'fui-form', 'fui-labels-above-input')
        ->and(legacyThemeClassesOf($xpath, $field))->toContain('formie-field', 'fui-field', 'fui-type-single-line-text', 'fui-label-above-input', 'fui-page-field', 'fui-field-required', 'custom-class')
        ->and($xpath->query($field)->item(0)->getAttribute('data-field-type'))->toBe('single-line-text')
        ->and(legacyThemeClassesOf($xpath, $field . '//label'))->toContain('fui-label')
        ->and(legacyThemeClassesOf($xpath, $field . '//input'))->toContain('formie-input', 'fui-input')
        ->and(legacyThemeClassesOf($xpath, '//*[@data-field-handle="contactMethod"]//fieldset'))->toContain('fui-fieldset')
        ->and(legacyThemeClassesOf($xpath, '//*[@data-field-handle="contactMethod"]//legend'))->toContain('fui-legend')
        ->and(legacyThemeClassesOf($xpath, '//*[@data-field-handle="contactMethod"]//input[@type="radio"]/..'))->toContain('fui-radio')
        ->and(legacyThemeClassesOf($xpath, '//*[@data-field-handle="topics"]//input[@type="checkbox"]/..'))->toContain('fui-checkbox')
        ->and(legacyThemeClassesOf($xpath, '//*[@data-field-handle="state"]//select'))->toContain('fui-select')
        ->and(legacyThemeClassesOf($xpath, '//*[@data-field-handle="details.homeCity"]'))->toContain('fui-group-home-city')
        ->and(legacyThemeClassesOf($xpath, '//*[contains(@class, "formie-page-tabs")]'))->toContain('fui-tabs')
        ->and(legacyThemeClassesOf($xpath, '//*[contains(@class, "formie-tab-current")]'))->toContain('fui-tab', 'fui-tab-active')
        ->and(legacyThemeClassesOf($xpath, '//button[@type="submit"]'))->toContain('fui-btn', 'fui-submit', 'fui-next');
});

it('drops Formie 3 classes with Formie 4 classes when the theme resets them', function(array $renderOptions, string $slotClass): void {
    $html = renderLegacyThemeForm(legacyThemeClassesForm(), true, $renderOptions);
    preg_match_all('/ class="([^"]*)"/', $html, $matches);
    $classes = array_merge(...array_map(static fn(string $value): array => explode(' ', $value), $matches[1]));

    expect($classes)->not->toContain($slotClass);

    if ($slotClass === 'fui-field') {
        expect(preg_grep('/^fui-/', $classes))->toBe([]);
    }
})->with([
    'reset classes' => [['themeConfig' => ['resetClasses' => true]], 'fui-field'],
    'reset one slot' => [['themeConfig' => ['fieldInput' => ['resetClass' => true]]], 'fui-input'],
]);

it('leaves out all Formie 3 additions when there is no theme', function(): void {
    $html = renderLegacyThemeForm(legacyThemeClassesForm(), true, ['theme' => 'none']);

    expect($html)->not->toContain('fui-')
        ->and($html)->not->toContain('data-field-handle')
        ->and($html)->toContain('data-formie-field-handle="firstName"');
});

it('only applies to front-end renders while compatibility mode is on', function(bool $cpRequest, bool $compatibilityMode): void {
    $html = renderLegacyThemeForm(legacyThemeClassesForm(), true, [], $cpRequest, $compatibilityMode);

    expect($html)->not->toContain('fui-')
        ->and($html)->not->toContain('data-field-handle');
})->with([
    'control panel request' => [true, true],
    'compatibility mode off' => [false, false],
]);

it('adds Formie 3 names to browser state classes', function(): void {
    $form = legacyThemeClassesForm();
    $map = fn(bool $enabled, array $themeConfig = []): array => withLegacyThemeClasses($enabled, function() use ($form, $themeConfig): array {
        Formie::$plugin->getRendering()->pushRenderFrame($form, $themeConfig ? ['themeConfig' => $themeConfig] : []);

        try {
            return Formie::$plugin->getThemeConfigService()->buildBrowserClassMap($form);
        } finally {
            Formie::$plugin->getRendering()->popRenderFrame();
        }
    });

    $off = $map(false);
    $on = $map(true);

    expect(json_encode($off))->not->toContain('fui-')
        ->and($on['fieldLayoutError'])->toBe([...$off['fieldLayoutError'], 'fui-error', 'fui-field-error'])
        ->and($on['fieldControlError'])->toContain('fui-error')
        ->and($on['fieldError'])->toContain('fui-error-message')
        ->and($on['tabCurrent'])->toContain('fui-tab-active')
        ->and($on['pageHidden'])->toContain('fui-page-hidden')
        ->and($on['message'])->toContain('fui-alert')
        ->and($on['messageError'])->toContain('fui-alert-error')
        // Theme config classes replace the defaults, as they do for Formie's own classes.
        ->and($map(true, ['fieldError' => ['attributes' => ['class' => 'my-error']]])['fieldError'])->toBe(['my-error']);
});

it('outputs the Formie 3 variable stylesheet after the theme stylesheet', function(bool $enabled, array $renderOptions, bool $expected): void {
    $form = legacyThemeClassesForm();

    $html = withLegacyThemeClasses($enabled, fn(): string => WebRequestTestHelper::withWebRequestContext(function() use ($form, $renderOptions): string {
        return withFreshRendering(fn(Rendering $rendering): string => (string)$rendering->formAssets($form, ['inline' => true, ...$renderOptions]))
            . withFreshRendering(fn(Rendering $rendering): string => (string)$rendering->browserAssets(['inline' => true, ...$renderOptions]));
    }));

    if (!$expected) {
        expect($html)->not->toContain('formie-fui-variables.css');

        return;
    }

    expect(substr_count($html, 'formie-fui-variables.css'))->toBe(2)
        ->and(strpos($html, 'formie-fui-variables.css'))->toBeGreaterThan(strpos($html, 'formie-theme.css'));
})->with([
    'setting on' => [true, [], true],
    'setting off' => [false, [], false],
    'no theme' => [true, ['theme' => 'none'], false],
]);

it('publishes the Formie 3 variable stylesheet for both CSS modes', function(bool $layered): void {
    $settings = Formie::$plugin->getSettings();
    $previous = $settings->useCssLayers;
    $settings->useCssLayers = $layered;

    try {
        WebRequestTestHelper::withWebRequestContext(function() use ($layered): void {
            $urls = Formie::$plugin->getBrowserAssets()->getPublishedBrowserAssetUrls();
            $bundle = Craft::$app->getAssetManager()->getBundle(\verbb\formie\web\assets\frontend\FrontendAsset::class);
            $file = $bundle->basePath . ($layered ? '/layered' : '') . '/css/formie-fui-variables.css';

            expect($urls['fuiVariableStyles'])->toEndWith(($layered ? '/layered' : '') . '/css/formie-fui-variables.css')
                ->and(is_file($file))->toBeTrue()
                ->and(str_contains((string)file_get_contents($file), '@layer formie-theme'))->toBe($layered);
        });
    } finally {
        $settings->useCssLayers = $previous;
    }
})->with([false, true]);
