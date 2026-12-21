<?php

declare(strict_types=1);

use craft\web\View;
use verbb\formie\Formie;

function buttonLabelHtml(array $renderOptions = []): string
{
    $form = formie()
        ->form(['title' => 'Button Label Tag'])
        ->multiPage(2)
        ->onPage(1)->singleLineTextField('first')
        ->onPage(2)->singleLineTextField('second')
        ->create();

    $page = $form->getPages()[1];
    $page->setPageSettings(array_merge($page->getPageSettings()->toArray(), [
        'submitButtonLabel' => 'Send <now>',
        'showBackButton' => true,
        'backButtonLabel' => 'Go back',
        'showSaveButton' => true,
        'saveButtonLabel' => 'Save for later',
    ]));

    $rendering = Formie::$plugin->getRendering();
    $view = Craft::$app->getView();
    $oldTemplateMode = $view->getTemplateMode();
    $view->setTemplateMode(View::TEMPLATE_MODE_CP);
    $rendering->pushRenderFrame($form, $renderOptions);

    try {
        return $view->renderTemplate('formie/_special/form-template/page/buttons', [
            'form' => $form,
            'page' => $page,
            'renderOptions' => $renderOptions,
        ]);
    } finally {
        $rendering->popRenderFrame();
        $view->setTemplateMode($oldTemplateMode);
    }
}

it('wraps each button label in its own tag', function (string $action, string $label): void {
    expect(buttonLabelHtml())->toMatch(
        '/<button[^>]*data-formie-action="' . $action . '"[^>]*>\s*<span[^>]*class="formie-button-label"[^>]*>' . preg_quote($label, '/') . '<\/span>\s*<\/button>/'
    );
})->with([
    'submit' => ['submit', 'Send &lt;now&gt;'],
    'back' => ['back', 'Go back'],
    'save' => ['save', 'Save for later'],
]);

it('customizes the button label through theme config', function (): void {
    $html = buttonLabelHtml(['themeConfig' => [
        'buttonLabel' => ['tag' => 'strong', 'attributes' => ['class' => 'my-label']],
    ]]);

    expect($html)->toMatch('/<strong[^>]*class="formie-button-label my-label"[^>]*>Save for later<\/strong>/');
});

it('keeps the label text when theme config removes the tag', function (): void {
    $html = buttonLabelHtml(['themeConfig' => ['buttonLabel' => false]]);

    expect($html)->not->toContain('formie-button-label')
        ->and($html)->toMatch('/<button[^>]*data-formie-action="save"[^>]*>\s*Save for later\s*<\/button>/');
});
