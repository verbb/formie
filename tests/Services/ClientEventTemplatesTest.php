<?php

declare(strict_types=1);

use verbb\formie\Formie;
use verbb\formie\helpers\ClientEventsHelper;

it('registers built-in client event templates', function (): void {
    $templates = Formie::$plugin->getClientEventTemplates()->getBuilderConfig();

    expect($templates)->not->toBeEmpty();

    $handles = array_column($templates, 'handle');

    expect($handles)->toContain('gtm-page-submit')
        ->and($handles)->toContain('ga4-generate-lead')
        ->and($handles)->toContain('meta-lead')
        ->and($handles)->toContain('blank');
});

it('exposes builder-safe template config', function (): void {
    $template = Formie::$plugin->getClientEventTemplates()->getTemplate('gtm-page-submit');

    expect($template)->not->toBeNull()
        ->and($template['event'])->toBe('formPageSubmission')
        ->and($template['payload'])->not->toBeEmpty();
});

it('adds the GA4 lead event without an email field', function (): void {
    $service = Formie::$plugin->getClientEventTemplates();
    $template = $service->getTemplate('ga4-generate-lead');
    $slots = array_column($template['payload'], null, 'key');

    expect($slots['email']['kind'])->toBe('field')
        ->and($slots['email']['required'])->toBeFalse();

    $form = formie()->form(['title' => 'GA4 Lead'])->emailField('email')->create();
    $submission = formie()->submission($form)->with(['email' => 'jane@example.com'])->save();

    $resolved = ClientEventsHelper::resolveEvents([
        $service->materializeTemplate('ga4-generate-lead'),
    ], $submission);

    expect($resolved)->toHaveCount(1)
        ->and($resolved[0]['payload'])->toBe([
            'event' => 'generate_lead',
            'form_id' => $form->handle,
            'form_name' => 'GA4 Lead',
            'email' => '',
            'value' => '',
            'currency' => 'USD',
        ]);
});
