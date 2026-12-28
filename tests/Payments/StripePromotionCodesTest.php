<?php

declare(strict_types=1);

use Tests\Support\StripeStubClient;
use verbb\formie\Formie;
use verbb\formie\integrations\payments\Stripe;
use verbb\formie\models\PaymentDecision;

function stripePromotionCode(string $code, array $coupon = [], array $promotion = []): array
{
    return array_replace_recursive([
        'id' => 'promo_' . strtolower($code),
        'object' => 'promotion_code',
        'code' => $code,
        'active' => true,
        'customer' => null,
        'expires_at' => null,
        'max_redemptions' => null,
        'restrictions' => ['first_time_transaction' => false, 'minimum_amount' => null, 'minimum_amount_currency' => null],
        'coupon' => array_replace(['id' => 'co_' . strtolower($code), 'object' => 'coupon', 'valid' => true, 'percent_off' => null, 'amount_off' => null, 'currency' => null, 'max_redemptions' => null, 'applies_to' => null], $coupon),
    ], $promotion);
}

// Runs a Stripe payment through processPayment() with the Stripe API stubbed, for a form whose promo code field holds
// the given code.
function stripePromotionFlow(string $code, array $promotionCodes, array $providerSettings = [], array $coupons = []): array
{
    $client = new StripeStubClient();
    $client->promotionCodeFixtures = $promotionCodes;
    $client->couponFixtures = $coupons;
    $integration = new class(['name' => 'Stripe promotions', 'handle' => 'stripePromotions' . bin2hex(random_bytes(6)), 'publishableKey' => 'pk_test_promotions', 'secretKey' => 'sk_test_promotions']) extends Stripe {
        // Static, so the saved integration doesn't store the client as a setting.
        public static ?\Stripe\StripeClient $testClient = null;

        public function getStripe(): \Stripe\StripeClient
        {
            return self::$testClient;
        }
    };
    $integration::$testClient = $client;
    expect(Formie::$plugin->getIntegrations()->saveIntegration($integration, false))->toBeTrue();

    $form = formie()->form(['title' => 'Stripe promotions'])
        ->singleLineTextField('promoCode')
        ->paymentField('payment', ['paymentIntegration' => $integration->handle, 'paymentIntegrationType' => Stripe::class])
        ->create();
    $field = $form->getFieldByHandle('payment');
    $field->providerSettings = [$integration->handle => [
        'type' => 'single', 'amountType' => 'fixed', 'amountFixed' => '25', 'currencyType' => 'fixed', 'currencyFixed' => 'AUD',
        'frequencyType' => 'month', 'frequencyValue' => 1, 'planDescription' => 'Monthly',
        'promotionCodes' => true, 'promotionCodeField' => '{field:' . $form->getFieldByHandle('promoCode')->reference . '}',
        ...$providerSettings,
    ]];
    $integration->setField($field);

    $submission = formie()->submission($form)->with(['promoCode' => $code])->save();
    $decision = $integration->processPayment($submission);

    return [
        'client' => $client,
        'integration' => $integration,
        'submission' => $submission,
        'decision' => $decision,
        'errors' => $submission->getErrors(),
        'payments' => Formie::$plugin->getPayments()->getSubmissionPayments($submission),
    ];
}

it('charges the discounted amount for a promotion code', function(array $coupon, string $currency, string $fixed, int $expected): void {
    $result = stripePromotionFlow(' summer ', [stripePromotionCode('SUMMER', $coupon)], ['currencyFixed' => $currency, 'amountFixed' => $fixed]);
    $intent = $result['client']->created('paymentIntents')[0];

    expect($intent['amount'])->toBe($expected)
        ->and($intent['metadata'])->toMatchArray(['promotionCode' => 'SUMMER', 'promotionCodeId' => 'promo_summer', 'amountBeforeDiscount' => Stripe::fromStripeAmount(Stripe::toStripeAmount($fixed, $currency), $currency)])
        ->and($result['decision']->status)->toBe(PaymentDecision::STATUS_ACTION_REQUIRED)
        ->and($result['decision']->action['payload']['amount'])->toBe($expected)
        ->and($result['payments'][0]->getMoney()->decimal())->toBe(Stripe::fromStripeAmount($expected, $currency))
        ->and($result['errors'])->toBe([]);
})->with([
    '20% off' => [['percent_off' => 20], 'AUD', '25', 2000],
    '12.5% off, rounded' => [['percent_off' => 12.5], 'AUD', '25.10', 2196],
    '5.00 off in the payment currency' => [['amount_off' => 500, 'currency' => 'aud'], 'AUD', '25', 2000],
    '7.00 off as a currency option' => [['amount_off' => 500, 'currency' => 'usd', 'currency_options' => ['aud' => ['amount_off' => 700]]], 'AUD', '25', 1800],
    'zero-decimal currency' => [['percent_off' => 15], 'JPY', '1000', 850],
    'three-decimal currency, in tens' => [['percent_off' => 10], 'KWD', '1.230', 1110],
]);

it('keeps the discounted amount when the confirmed payment returns', function(): void {
    $result = stripePromotionFlow('SUMMER', [stripePromotionCode('SUMMER', ['percent_off' => 20])]);
    $intent = $result['client']->created('paymentIntents')[0];
    $intentId = $result['payments'][0]->reference;
    $result['client']->paymentIntentStatuses[$intentId] = ['id' => $intentId, 'amount' => $intent['amount'], 'currency' => 'aud', 'status' => 'succeeded', 'metadata' => $intent['metadata']];

    // Stripe no longer offers the code, so the amount comes from the payment already taken with it.
    $result['client']->promotionCodeFixtures = [];
    $submission = $result['submission'];
    $submission->setFieldValue('payment', ['stripePaymentIntentId' => $intentId]);
    $decision = $result['integration']->processPayment($submission);
    $payments = Formie::$plugin->getPayments()->getSubmissionPayments($submission);

    expect($decision->status)->toBe(PaymentDecision::STATUS_SUCCEEDED)
        ->and($payments)->toHaveCount(1)
        ->and($payments[0]->status)->toBe('succeeded')
        ->and($payments[0]->getMoney()->decimal())->toBe('20.00')
        ->and($submission->getErrors())->toBe([]);
});

it('doesn’t charge an earlier discounted amount after the price changes', function(string $status, bool $returns): void {
    $result = stripePromotionFlow('SUMMER', [stripePromotionCode('SUMMER', ['percent_off' => 20])]);
    $intent = $result['client']->created('paymentIntents')[0];
    $intentId = $result['payments'][0]->reference;
    $result['client']->paymentIntentStatuses[$intentId] = ['id' => $intentId, 'amount' => $intent['amount'], 'currency' => 'aud', 'status' => $status, 'metadata' => $intent['metadata']];

    // The same code is sent again, but the order now costs more.
    $field = $result['integration']->getField();
    $settings = $field->providerSettings;
    $settings[$result['integration']->handle]['amountFixed'] = '400';
    $field->providerSettings = $settings;
    $result['integration']->setField($field);
    $submission = $result['submission'];

    if ($returns) {
        $submission->setFieldValue('payment', ['stripePaymentIntentId' => $intentId]);
    }

    $decision = $result['integration']->processPayment($submission);

    expect($result['integration']->getPaymentAmount($submission))->toBe('320.00')
        ->and($decision->status)->toBe(PaymentDecision::STATUS_FAILED);
})->with([
    'not paid yet' => ['requires_payment_method', false],
    'already paid' => ['succeeded', true],
    'held for capture' => ['requires_capture', true],
]);

it('looks up a coupon Stripe gives by its ID', function(): void {
    $promotion = stripePromotionCode('WINTER');
    unset($promotion['coupon']);
    $promotion['promotion'] = ['type' => 'coupon', 'coupon' => 'co_winter'];
    $result = stripePromotionFlow('WINTER', [$promotion], [], ['co_winter' => ['id' => 'co_winter', 'valid' => true, 'percent_off' => 50]]);

    expect($result['client']->created('paymentIntents')[0]['amount'])->toBe(1250);
});

it('charges the full amount without a code', function(string $code, bool $enabled): void {
    $result = stripePromotionFlow($code, [stripePromotionCode('SUMMER', ['percent_off' => 20])], ['promotionCodes' => $enabled]);
    $intent = $result['client']->created('paymentIntents')[0];

    expect($intent['amount'])->toBe(2500)
        ->and($intent['metadata'])->not->toHaveKey('promotionCode')
        ->and(array_column($result['client']->calls, 'resource'))->not->toContain('promotionCodes');
})->with([
    'blank code' => ['  ', true],
    'promotion codes off' => ['SUMMER', false],
]);

it('refuses a code that isn’t valid before anything is created', function(array $promotionCodes): void {
    $result = stripePromotionFlow('SUMMER', $promotionCodes);

    expect($result['client']->created('paymentIntents'))->toBe([])
        ->and($result['client']->created('customers'))->toBe([])
        ->and($result['decision']->status)->toBe(PaymentDecision::STATUS_FAILED)
        ->and(array_merge(...array_values($result['errors'])))->toBe(['The promotion code “SUMMER” isn’t valid.']);
})->with([
    'unknown' => [[stripePromotionCode('AUTUMN', ['percent_off' => 20])]],
    'inactive' => [[stripePromotionCode('SUMMER', ['percent_off' => 20], ['active' => false])]],
    'expired' => [[stripePromotionCode('SUMMER', ['percent_off' => 20], ['expires_at' => time() - 60])]],
    'coupon no longer valid' => [[stripePromotionCode('SUMMER', ['percent_off' => 20, 'valid' => false])]],
]);

it('refuses a code that can’t apply to a single payment', function(array $coupon, array $promotion, array $settings = []): void {
    $result = stripePromotionFlow('SUMMER', [stripePromotionCode('SUMMER', $coupon, $promotion)], $settings);

    expect($result['client']->created('paymentIntents'))->toBe([])
        ->and($result['decision']->status)->toBe(PaymentDecision::STATUS_FAILED)
        ->and(array_merge(...array_values($result['errors'])))->toBe(['The promotion code “SUMMER” can’t be used for this payment.']);
})->with([
    'for one customer' => [['percent_off' => 20], ['customer' => 'cus_someone']],
    'first-time customers only' => [['percent_off' => 20], ['restrictions' => ['first_time_transaction' => true]]],
    'limited uses of the code' => [['percent_off' => 20], ['max_redemptions' => 5]],
    'limited uses of the coupon' => [['percent_off' => 20, 'max_redemptions' => 5], []],
    'for products' => [['percent_off' => 20, 'applies_to' => ['products' => ['prod_1']]], []],
    'under the minimum' => [['percent_off' => 20], ['restrictions' => ['minimum_amount' => 3000, 'minimum_amount_currency' => 'aud']]],
    'minimum in another currency' => [['percent_off' => 20], ['restrictions' => ['minimum_amount' => 1000, 'minimum_amount_currency' => 'usd']]],
    'amount off in another currency' => [['amount_off' => 500, 'currency' => 'usd'], []],
    'nothing left to pay' => [['percent_off' => 100], []],
    'more off than the amount' => [['amount_off' => 3000, 'currency' => 'aud'], []],
]);

it('applies a code that meets its minimum', function(): void {
    $result = stripePromotionFlow('SUMMER', [stripePromotionCode('SUMMER', ['percent_off' => 20], ['restrictions' => ['minimum_amount' => 2500, 'minimum_amount_currency' => 'aud']])]);

    expect($result['client']->created('paymentIntents')[0]['amount'])->toBe(2000);
});

it('gives a subscription the promotion code for Stripe to apply', function(array $promotion): void {
    $result = stripePromotionFlow('summer', [stripePromotionCode('SUMMER', ['percent_off' => 20, 'duration' => 'repeating'], $promotion)], ['type' => 'subscription']);
    $subscription = $result['client']->created('subscriptions')[0];

    expect($subscription['discounts'])->toBe([['promotion_code' => 'promo_summer']])
        ->and($subscription['metadata']['promotionCode'])->toBe('SUMMER')
        ->and($result['client']->created('plans')[0]['amount'])->toBe(2500)
        ->and($result['errors'])->toBe([]);
})->with([
    'no restrictions' => [[]],
    'first-time customers only, which Stripe checks' => [['restrictions' => ['first_time_transaction' => true]]],
    'limited uses, which Stripe counts' => [['max_redemptions' => 5]],
]);

it('refuses a subscription code that isn’t valid or is for one customer before anything is created', function(array $promotion, string $error): void {
    $result = stripePromotionFlow('SUMMER', [stripePromotionCode('SUMMER', ['percent_off' => 20], $promotion)], ['type' => 'subscription']);

    expect($result['client']->calls)->toHaveCount(1)
        ->and($result['client']->calls[0]['resource'])->toBe('promotionCodes')
        ->and($result['decision']->status)->toBe(PaymentDecision::STATUS_FAILED)
        ->and(array_merge(...array_values($result['errors'])))->toBe([$error]);
})->with([
    'inactive' => [['active' => false], 'The promotion code “SUMMER” isn’t valid.'],
    'for one customer' => [['customer' => 'cus_someone'], 'The promotion code “SUMMER” can’t be used for this payment.'],
]);

it('carries a subscription’s promotion code into its payment limit schedule', function(): void {
    $build = new ReflectionMethod(Stripe::class, '_buildSubscriptionSchedulePayload');
    $payload = $build->invoke(new Stripe(['name' => 'Stripe', 'handle' => 'stripeSchedule']), [
        'customer' => 'cus_test',
        'discounts' => [['promotion_code' => 'promo_summer']],
    ], 'plan_test', 3);

    expect($payload['phases'][0]['discounts'])->toBe([['promotion_code' => 'promo_summer']]);
});

it('offers the promotion code settings', function(): void {
    $schema = (new Stripe(['name' => 'Stripe', 'handle' => 'stripeSchema']))->defineFormBuilderSettingsSchema();
    $settings = array_column($schema, null, 'name');

    expect($settings['promotionCodes']['label'])->toBe('Promotion Codes')
        ->and($settings['promotionCodeField']['if'])->toBe('promotionCodes')
        ->and($settings['promotionCodeField']['fieldTypes'])->toContain(verbb\formie\fields\SingleLineText::class);
});
