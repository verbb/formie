<?php

declare(strict_types=1);

use verbb\formie\models\RichText;

beforeEach(function (): void {
    \verbb\formie\Formie::$plugin->getSettings()->allowHtmlFieldTwig = true;
    \verbb\formie\Formie::$plugin->getSettings()->requireHtmlPurification = false;
});

it('renders rich text content field output on the front end', function (): void {
    $form = formie()
        ->form(['title' => 'Rich Text Content Field'])
        ->contentField('intro', [
            'content' => RichText::from('<p><strong>Hello</strong> world</p>'),
        ])
        ->create();

    $field = $form->getFieldByHandle('intro');
    $html = $field?->getRenderedContentBlock($form, null, null);

    expect($html)->toBeString()
        ->toContain('<strong>Hello</strong>')
        ->toContain('world')
        ->not->toContain('<script');
})->group('fields');

it('does not parse twig in html fields when allow twig is disabled', function (): void {
    $form = formie()
        ->form(['title' => 'HTML Field Twig Toggle'])
        ->htmlField('notice', [
            'htmlContent' => '{% set x = 1 %}<p>Static</p>',
            'allowTwig' => false,
            'purifyContent' => false,
        ])
        ->create();

    $field = $form->getFieldByHandle('notice');
    $html = $field?->getRenderedHtmlBlock($form, null, null);

    expect($html)->toBeString()
        ->toContain('{% set x = 1 %}')
        ->toContain('<p>Static</p>');
})->group('fields');

it('parses twig in html fields when allow twig is enabled', function (): void {
    $form = formie()
        ->form(['title' => 'HTML Field Twig Enabled'])
        ->htmlField('notice', [
            'htmlContent' => '<p>{{ "Hello"|t }}</p>',
            'allowTwig' => true,
            'purifyContent' => false,
        ])
        ->create();

    $field = $form->getFieldByHandle('notice');
    $html = $field?->getRenderedHtmlBlock($form, null, null);

    expect($html)->toBeString()
        ->toContain('<p>Hello</p>');
})->group('fields');

it('returns html editor config defaults and merges project config overrides', function (): void {
    $defaults = verbb\formie\helpers\HtmlHelper::getHtmlEditorConfig('fields.html');

    expect($defaults)->toMatchArray([
        'rows' => 12,
        'tabSize' => 4,
        'lineNumbers' => true,
        'language' => 'html',
    ]);
})->group('fields');

it('returns rich text config defaults for content fields', function (): void {
    $defaults = verbb\formie\helpers\RichTextHelper::getRichTextConfig('fields.content');

    expect($defaults)->toMatchArray([
        'rows' => 8,
    ])
        ->and($defaults['buttons'])->toContain(
            'bold',
            'italic',
            'link',
            'unordered-list',
            'ordered-list',
            'h2',
            'h3',
        )
        ->and($defaults['buttons'])->not->toContain('ulist', 'olist', 'heading2', 'heading3');
})->group('fields');

function renderHtmlFieldOverrideTwig(string $template, array $variables): string
{
    return Tests\Support\WebRequestTestHelper::withWebRequestContext(function() use ($template, $variables): string {
        $view = Craft::$app->getView();
        $oldTemplateMode = $view->getTemplateMode();
        $view->setTemplateMode(craft\web\View::TEMPLATE_MODE_SITE);

        try {
            return $view->renderString($template, $variables);
        } finally {
            $view->setTemplateMode($oldTemplateMode);
        }
    });
}

it('lets templates override html field content with setFieldSettings', function (): void {
    $form = formie()
        ->form(['title' => 'HTML Field Content Override'])
        ->htmlField('notice', [
            'htmlContent' => '<p class="saved">Saved content</p>',
            'purifyContent' => false,
        ])
        ->create();

    $html = renderHtmlFieldOverrideTwig(<<<'TWIG'
        {% do form.setFieldSettings('notice', { htmlContent: '<p class="override">Override content</p>' }) %}
        {{ craft.formie.renderForm(form) }}
        TWIG, ['form' => $form]);

    $saved = verbb\formie\elements\Form::find()->id($form->id)->one()?->getFieldByHandle('notice');

    expect($html)->toContain('<p class="override">Override content</p>')
        ->not->toContain('Saved content')
        ->and($saved?->htmlContent)->toBe('<p class="saved">Saved content</p>');
})->group('fields');

it('still purifies and gates twig in overridden html field content', function (): void {
    $form = formie()
        ->form(['title' => 'HTML Field Override Policy'])
        ->htmlField('notice', [
            'htmlContent' => '<p>Saved</p>',
            'allowTwig' => false,
            'purifyContent' => true,
        ])
        ->create();

    $html = renderHtmlFieldOverrideTwig(<<<'TWIG'
        {% do form.setFieldSettings('notice', { htmlContent: htmlContent }) %}
        {{ craft.formie.renderForm(form) }}
        TWIG, ['form' => $form, 'htmlContent' => '<p>Override {{ 7 * 7 }}</p><img src=x onerror=alert(1)><script>alert(2)</script>']);

    expect($html)->toContain('Override {{ 7 * 7 }}')
        ->not->toContain('Override 49')
        ->not->toContain('onerror=alert(1)')
        ->not->toContain('<script>alert(2)</script>');

    expect(fn() => $form->setFieldSettings('notice', ['allowTwig' => true]))->toThrow(Twig\Error\RuntimeError::class)
        ->and(fn() => $form->setFieldSettings('notice', ['purifyContent' => false]))->toThrow(Twig\Error\RuntimeError::class);
})->group('fields');
