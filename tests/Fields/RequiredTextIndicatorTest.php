<?php

declare(strict_types=1);

use verbb\formie\Formie;

function requiredTextForm(string $indicator)
{
    return formie()
        ->form(['title' => 'Required Text Indicator'])
        ->settings(['requiredIndicator' => $indicator])
        ->singleLineTextField('fullName', ['label' => 'Full name', 'required' => true])
        ->singleLineTextField('nickname', ['label' => 'Nickname', 'required' => false])
        ->agreeField('terms', ['required' => true, 'description' => '<p>I agree to the terms</p>'])
        ->create();
}

function requiredTextLabel(string $html): string
{
    preg_match('/<label[^>]*>[\s\S]*?<\/label>/', $html, $match);

    return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($match[0] ?? ''))));
}

it('offers the required text indicator in the form builder', function(): void {
    $form = formie()->form()->create();
    $options = [];
    $schema = $form->defineFormBuilderAppearanceSchema();

    array_walk_recursive($schema, function($value, $key) use (&$options): void {
        if ($key === 'value' && is_string($value)) {
            $options[] = $value;
        }
    });

    expect($options)->toContain('asterisk', 'optional', 'required');
});

it('shows (required) after required field labels', function(): void {
    $form = requiredTextForm('required');
    $rendering = Formie::$plugin->getRendering();

    $required = (string)$rendering->renderField($form, 'fullName');
    $optional = (string)$rendering->renderField($form, 'nickname');

    expect(requiredTextLabel($required))->toBe("Full name (required)")
        ->and($required)->toContain('data-formie-field-required')
        ->and($required)->toMatch('/<span[^>]*formie-field-required-text[^>]*>\(required\)<\/span>/')
        ->and($required)->not->toMatch('/aria-hidden="true"[^>]*>\(required\)/')
        ->and(requiredTextLabel($optional))->toBe('Nickname')
        ->and($optional)->not->toContain('(optional)');
});

it('shows (required) on the agree option label when the field label is hidden', function(): void {
    $html = (string)Formie::$plugin->getRendering()->renderField(requiredTextForm('required'), 'terms');

    expect($html)->toMatch('/data-formie-agree-option-label[^>]*>[\s\S]*I agree to the terms[\s\S]*\(required\)/');
});

it('keeps the asterisk and optional indicators as they were', function(): void {
    $rendering = Formie::$plugin->getRendering();
    $asterisk = requiredTextForm('asterisk');
    $optional = requiredTextForm('optional');

    expect(requiredTextLabel((string)$rendering->renderField($asterisk, 'fullName')))->toBe("Full name *")
        ->and(requiredTextLabel((string)$rendering->renderField($asterisk, 'nickname')))->toBe('Nickname')
        ->and(requiredTextLabel((string)$rendering->renderField($optional, 'fullName')))->toBe('Full name')
        ->and(requiredTextLabel((string)$rendering->renderField($optional, 'nickname')))->toBe("Nickname (optional)");
});
