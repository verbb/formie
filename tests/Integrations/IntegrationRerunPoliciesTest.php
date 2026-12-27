<?php

declare(strict_types=1);

use verbb\formie\elements\Form;
use verbb\formie\helpers\IntegrationRerunPolicies;
use verbb\formie\helpers\IntegrationTriggerEvents;
use verbb\formie\integrations\elements\Entry;

it('defaults integrations to submit-only re-run behaviour', function (): void {
    $form = new Form();
    $integration = new Entry(['handle' => 'entry']);

    expect(IntegrationRerunPolicies::getPolicy($form, $integration))->toBe(IntegrationRerunPolicies::POLICY_SUBMIT_ONLY)
        ->and(IntegrationRerunPolicies::getAllowedEvents($form, $integration))->toBe([IntegrationTriggerEvents::SUBMIT]);
});

it('resolves on-edit policy to submit and edit events', function (): void {
    $form = new Form();
$form->settings->integrations['entry']['trigger'] = [
        'policy' => IntegrationRerunPolicies::POLICY_ON_EDIT,
    ];

    $integration = new Entry(['handle' => 'entry']);

    expect(IntegrationRerunPolicies::getAllowedEvents($form, $integration))->toBe([
        IntegrationTriggerEvents::SUBMIT,
        IntegrationTriggerEvents::FRONTEND_EDIT,
        IntegrationTriggerEvents::CP_SAVE,
    ]);
});

it('allows operator unmark actions to run submit-only integrations', function (): void {
    $form = new Form();
    $integration = new Entry(['handle' => 'mailchimp']);

    expect(IntegrationRerunPolicies::isEventAllowed(
        $form,
        $integration,
        IntegrationTriggerEvents::UNMARK_SPAM,
        true,
    ))->toBeTrue()
        ->and(IntegrationRerunPolicies::isEventAllowed(
            $form,
            $integration,
            IntegrationTriggerEvents::UNMARK_SPAM,
        ))->toBeFalse();
});

it('respects custom re-run event selections', function (): void {
    $form = new Form();
$form->settings->integrations['hubspot']['trigger'] = [
        'policy' => IntegrationRerunPolicies::POLICY_CUSTOM,
        'events' => [IntegrationTriggerEvents::SUBMIT, IntegrationTriggerEvents::UNMARK_SPAM],
    ];

    $integration = new Entry(['handle' => 'hubspot']);

    expect(IntegrationRerunPolicies::isEventAllowed(
        $form,
        $integration,
        IntegrationTriggerEvents::UNMARK_SPAM,
    ))->toBeTrue()
        ->and(IntegrationRerunPolicies::isEventAllowed(
            $form,
            $integration,
            IntegrationTriggerEvents::CP_SAVE,
        ))->toBeFalse();
});

it('detects when any enabled integration allows a trigger event', function (): void {
    $form = new Form();
$form->settings->integrations['entry']['trigger'] = [
        'policy' => IntegrationRerunPolicies::POLICY_ON_EDIT,
    ];

    $integration = new Entry(['handle' => 'entry']);

    $handler = function (\verbb\formie\events\ModifyFormIntegrationsEvent $event) use ($integration): void {
        $event->integrations[] = $integration;
    };

    \yii\base\Event::on(
        \verbb\formie\services\Integrations::class,
        \verbb\formie\services\Integrations::EVENT_MODIFY_FORM_INTEGRATIONS,
        $handler,
    );

    try {
        expect(IntegrationRerunPolicies::formHasIntegrationAllowingEvent(
            $form,
            IntegrationTriggerEvents::CP_SAVE,
        ))->toBeTrue()
            ->and(IntegrationRerunPolicies::formHasIntegrationAllowingEvent(
                $form,
                IntegrationTriggerEvents::UNMARK_SPAM,
            ))->toBeFalse();
    } finally {
        \yii\base\Event::off(
            \verbb\formie\services\Integrations::class,
            \verbb\formie\services\Integrations::EVENT_MODIFY_FORM_INTEGRATIONS,
            $handler,
        );
    }
});

it('resolves the manual policy to manual runs only', function (): void {
    $form = new Form();
    $form->settings->integrations['hubspot']['trigger'] = [
        'policy' => IntegrationRerunPolicies::POLICY_MANUAL,
    ];

    $integration = new Entry(['handle' => 'hubspot']);

    expect(IntegrationRerunPolicies::getPolicy($form, $integration))->toBe(IntegrationRerunPolicies::POLICY_MANUAL)
        ->and(IntegrationRerunPolicies::getAllowedEvents($form, $integration))->toBe([IntegrationTriggerEvents::MANUAL])
        ->and(IntegrationRerunPolicies::isEventAllowed($form, $integration, IntegrationTriggerEvents::SUBMIT))->toBeFalse()
        ->and(IntegrationRerunPolicies::isEventAllowed($form, $integration, IntegrationTriggerEvents::FRONTEND_EDIT))->toBeFalse()
        ->and(IntegrationRerunPolicies::isEventAllowed($form, $integration, IntegrationTriggerEvents::CP_SAVE))->toBeFalse()
        ->and(IntegrationRerunPolicies::isEventAllowed($form, $integration, IntegrationTriggerEvents::UNMARK_SPAM, true))->toBeFalse()
        ->and(IntegrationRerunPolicies::isEventAllowed($form, $integration, IntegrationTriggerEvents::MANUAL, true))->toBeTrue()
        ->and(IntegrationRerunPolicies::policyLabels())->toHaveKey(IntegrationRerunPolicies::POLICY_MANUAL);
});

it('accepts the manual policy in a form integration binding', function (): void {
    // The form builder saves the policy as this string.
    $binding = \verbb\formie\models\FormIntegration::fromSettings(new Entry(['handle' => 'entry']), [
        'enabled' => true,
        'trigger' => ['policy' => 'manual'],
    ]);

    expect($binding->trigger)->toBe(['policy' => 'manual']);

    expect(fn() => \verbb\formie\models\FormIntegration::fromSettings(new Entry(['handle' => 'entry']), [
        'enabled' => true,
        'trigger' => ['policy' => 'sometimes'],
    ]))->toThrow(InvalidArgumentException::class, 'Invalid integration trigger policy.');
});
