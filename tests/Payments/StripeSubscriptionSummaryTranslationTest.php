<?php

declare(strict_types=1);

use verbb\formie\enums\SubscriptionStatus;
use verbb\formie\Formie;
use verbb\formie\integrations\payments\Stripe;
use verbb\formie\models\Subscription;
use verbb\formie\models\SubscriptionPlan;

// The submission page shows a Stripe subscription's link to the Stripe dashboard, which should follow the language
// like the rest of its summary.
it('translates the Stripe subscription summary link', function (): void {
    $integration = new Stripe(['name' => 'Summary Stripe', 'handle' => 'summaryStripe' . bin2hex(random_bytes(6))]);
    expect(Formie::$plugin->getIntegrations()->saveIntegration($integration, false))->toBeTrue();

    $form = formie()->form(['title' => 'Stripe subscription summary'])
        ->paymentField('payment', ['paymentIntegration' => $integration->handle, 'paymentIntegrationType' => Stripe::class])
        ->create();
    $submission = formie()->submission($form)->save();
    $field = $form->getFieldByHandle('payment');

    $plan = new SubscriptionPlan([
        'integrationId' => $integration->id,
        'name' => 'Summary Plan',
        'handle' => 'summaryPlan' . bin2hex(random_bytes(6)),
        'reference' => 'price_' . bin2hex(random_bytes(6)),
        'enabled' => true,
        'isArchived' => false,
        'amountMinor' => '1000',
        'currency' => 'EUR',
        'interval' => 'month',
        'intervalCount' => 1,
        'planData' => ['amount' => 1000, 'currency' => 'EUR'],
    ]);
    expect(Formie::$plugin->getPlans()->savePlan($plan, false))->toBeTrue();

    $subscription = new Subscription([
        'integrationId' => $integration->id,
        'submissionId' => $submission->id,
        'fieldId' => $field->id,
        'planId' => $plan->id,
        'reference' => 'sub_' . bin2hex(random_bytes(6)),
        'status' => SubscriptionStatus::ACTIVE,
    ]);
    expect(Formie::$plugin->getSubscriptions()->saveSubscription($subscription, false))->toBeTrue();

    // Craft builds its formatter and locale from the language the first time they're used, so build them now, or later
    // tests format numbers and dates in Dutch.
    Craft::$app->getFormatter();
    Craft::$app->getLocale();
    $language = Craft::$app->language;
    Craft::$app->language = 'nl';

    try {
        $html = (string)$integration->getSubmissionSummaryHtml($submission, $field);
    } finally {
        Craft::$app->language = $language;
    }

    expect($html)->toContain('Abonnement')->toContain('Bekijken in Stripe')->not->toContain('View in Stripe');
});
