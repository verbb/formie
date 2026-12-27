<?php

declare(strict_types=1);

use verbb\formie\Formie;
use verbb\formie\integrations\payments\Mollie;
use verbb\formie\integrations\payments\PayPal;
use verbb\formie\models\Payment;

// The submission page links each payment to the provider's dashboard, and that link should follow the language like the
// rest of the payment summary.
it('translates the provider dashboard link in the payment summary', function (string $class, string $expected, string $english): void {
    $integration = new $class(['name' => 'Summary link', 'handle' => 'summaryLink' . bin2hex(random_bytes(6))]);
    expect(Formie::$plugin->getIntegrations()->saveIntegration($integration, false))->toBeTrue();

    $form = formie()->form(['title' => 'Payment summary link'])
        ->paymentField('payment', ['paymentIntegration' => $integration->handle, 'paymentIntegrationType' => $class])
        ->create();
    $submission = formie()->submission($form)->save();
    $field = $form->getFieldByHandle('payment');

    $payment = new Payment([
        'integrationId' => $integration->id,
        'submissionId' => $submission->id,
        'fieldId' => $field->id,
        'amount' => 10,
        'currency' => 'EUR',
        'status' => Payment::STATUS_SUCCEEDED,
        'reference' => 'local-' . bin2hex(random_bytes(6)),
    ]);
    expect(Formie::$plugin->getPayments()->savePayment($payment))->toBeTrue();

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

    expect($html)->toContain('Bedrag')->toContain($expected)->not->toContain($english);
})->with([
    'PayPal' => [PayPal::class, 'Bekijken in PayPal', 'View in PayPal'],
    'Mollie' => [Mollie::class, 'Bekijken in Mollie', 'View in Mollie'],
]);
