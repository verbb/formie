<?php

declare(strict_types=1);

use verbb\formie\Formie;
use verbb\formie\fields\Entries;
use verbb\formie\fields\Recipients;
use verbb\formie\fields\Users;
use verbb\formie\models\SlotTag;
use verbb\formie\theme\context\RenderContext;

it('resolves form theme config conditions using the context key alias', function (): void {
    $form = formie()
        ->form(['title' => 'Theme Context Alias'])
        ->singleLineTextField('fullName')
        ->create();

    $page = $form->getPages()[0];
    $page->getPageSettings()->buttonsPosition = 'right-save-left';

    Formie::$plugin->getRendering()->pushRenderFrame($form, ['themeConfig' => [
        'buttonWrapper' => [
            'attributes' => [
                'class' => [
                    'flex -mx-2',
                    [
                        'if' => ['context' => 'page.buttonsPosition', 'equals' => 'right-save-left'],
                        'then' => 'justify-start flex-row-reverse',
                    ],
                ],
            ],
        ],
    ]]);

    try {
        $tag = Formie::$plugin->getThemeConfigService()->applyFormTagConfig(
            $form,
            'buttonWrapper',
            SlotTag::make('div'),
            RenderContext::from([
                'form' => $form,
                'page' => $page,
                'currentPage' => $page,
            ]),
        );
    } finally {
        Formie::$plugin->getRendering()->popRenderFrame();
    }

    expect($tag?->attributes['class'] ?? [])->toContain('flex', '-mx-2', 'justify-start', 'flex-row-reverse');
});

it('resolves field theme config conditions using field layout in context', function (): void {
    $form = formie()
        ->form(['title' => 'Theme Field Layout Context'])
        ->checkboxesField('choices', [
            'layout' => 'horizontal',
            'options' => [
                ['label' => 'One', 'value' => 'one'],
                ['label' => 'Two', 'value' => 'two'],
            ],
        ])
        ->create();

    $field = $form->getFieldByHandle('choices');
    $page = $form->getPages()[0];

    Formie::$plugin->getRendering()->pushRenderFrame($form, ['themeConfig' => [
        'checkboxes' => [
            'fieldOption' => [
                'attributes' => [
                    'class' => [
                        [
                            'if' => ['context' => 'field.layout', 'equals' => 'horizontal'],
                            'then' => 'inline-block mr-4',
                            'else' => 'flex items-start mb-2',
                        ],
                    ],
                ],
            ],
        ],
    ]]);

    try {
        $tag = Formie::$plugin->getThemeConfigService()->applyFieldTagConfig(
            $field,
            $form,
            'fieldOption',
            SlotTag::make('div'),
            RenderContext::from([
                'form' => $form,
                'field' => $field,
                'page' => $page,
                'currentPage' => $page,
            ]),
        );
    } finally {
        Formie::$plugin->getRendering()->popRenderFrame();
    }

    expect($tag?->attributes['class'] ?? [])->toContain('inline-block', 'mr-4')
        ->and($tag?->attributes['class'] ?? [])->not->toContain('items-start', 'mb-2');
});

it('applies a field type key to the input of a field drawn as another field type', function (string $type, string $key, string $displayType, string $inputKey, array $settings = []): void {
    $form = formie()->form(['title' => 'Theme Display Type'])
        ->addField($type, 'choice', ['displayType' => $displayType] + $settings)
        ->create();
    $field = $form->getFieldByHandle('choice')->getDisplayTypeField();
    $apply = function(array $themeConfig) use ($form, $field, $inputKey): array {
        Formie::$plugin->getRendering()->pushRenderFrame($form, ['themeConfig' => $themeConfig]);

        try {
            $tag = Formie::$plugin->getThemeConfigService()->applyFieldTagConfig($field, $form, 'fieldInput', SlotTag::make('input'), RenderContext::from(['form' => $form, 'field' => $field]));

            return $tag?->attributes['class'] ?? [];
        } finally {
            Formie::$plugin->getRendering()->popRenderFrame();
        }
    };

    expect($apply([$key => ['fieldInput' => ['attributes' => ['class' => 'own-class']]]]))->toContain('own-class')
        ->and($apply([$inputKey => ['fieldInput' => ['attributes' => ['class' => 'input-class']]]]))->toContain('input-class')
        ->and($apply([
            $key => ['fieldInput' => ['attributes' => ['class' => 'own-class']]],
            $inputKey => ['fieldInput' => ['attributes' => ['class' => 'input-class']]],
        ]))->toContain('own-class', 'input-class');
})->with([
    'entries dropdown' => [Entries::class, 'entries', 'dropdown', 'dropdown'],
    'users radio buttons' => [Users::class, 'users', 'radio', 'radioButtons'],
    'recipients checkboxes' => [Recipients::class, 'recipients', 'checkboxes', 'checkboxes', ['options' => [['label' => 'One', 'value' => 'one@example.com']]]],
]);
