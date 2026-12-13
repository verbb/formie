<?php

declare(strict_types=1);

use Tests\Support\StripeStubClient;
use verbb\formie\Formie;
use verbb\formie\integrations\payments\Stripe;
use verbb\formie\models\BrowserModuleContext;

// Runs a Stripe payment through processPayment() with the Stripe API stubbed, to see what Stripe is asked for.
function stripeMethodTypesFlow(array $providerSettings): array
{
    $client = new StripeStubClient();
    $integration = new class(['name' => 'Stripe methods', 'handle' => 'stripeMethods' . bin2hex(random_bytes(6)), 'publishableKey' => 'pk_test_methods', 'secretKey' => 'sk_test_methods']) extends Stripe {
        // Static, so the saved integration doesn't store the client as a setting.
        public static ?\Stripe\StripeClient $testClient = null;

        public function getStripe(): \Stripe\StripeClient
        {
            return self::$testClient;
        }
    };
    $integration::$testClient = $client;
    expect(Formie::$plugin->getIntegrations()->saveIntegration($integration, false))->toBeTrue();

    $form = formie()->form(['title' => 'Stripe methods'])
        ->paymentField('payment', ['paymentIntegration' => $integration->handle, 'paymentIntegrationType' => Stripe::class])
        ->create();
    $field = $form->getFieldByHandle('payment');
    $field->providerSettings = [$integration->handle => [
        'type' => 'single', 'amountType' => 'fixed', 'amountFixed' => '25', 'currencyType' => 'fixed', 'currencyFixed' => 'AUD',
        'frequencyType' => 'month', 'frequencyValue' => 1, 'planDescription' => 'Monthly',
        ...$providerSettings,
    ]];
    $integration->setField($field);

    $integration->processPayment(formie()->submission($form)->save());

    return [$client, $integration, $field];
}

it('lets Stripe choose the payment methods when none are selected', function(mixed $types): void {
    [$client] = stripeMethodTypesFlow(['paymentMethodTypes' => $types]);
    $intent = $client->created('paymentIntents')[0];

    expect($intent['automatic_payment_methods'])->toBe(['enabled' => true])
        ->and($intent)->not->toHaveKey('payment_method_types');
})->with([
    'not set' => [null],
    'none selected' => [[]],
    'only unknown types' => [['bitcoin', '']],
]);

it('limits a single payment to the selected payment methods', function(): void {
    [$client] = stripeMethodTypesFlow(['paymentMethodTypes' => ['klarna', 'not_a_method', 'card', 'card']]);
    $intent = $client->created('paymentIntents')[0];

    expect($intent['payment_method_types'])->toBe(['card', 'klarna'])
        ->and($intent)->not->toHaveKey('automatic_payment_methods')
        ->and($intent['amount'])->toBe(2500);
});

it('limits a subscription to the selected payment methods', function(?array $types, array $expected): void {
    [$client] = stripeMethodTypesFlow(['type' => 'subscription', 'paymentMethodTypes' => $types]);
    $subscription = $client->created('subscriptions')[0];

    expect($subscription['payment_settings'])->toBe($expected);
})->with([
    'selected' => [['sepa_debit', 'card'], ['save_default_payment_method' => 'on_subscription', 'payment_method_types' => ['card', 'sepa_debit']]],
    'none selected' => [null, ['save_default_payment_method' => 'on_subscription']],
]);

it('gives the browser the same payment methods and what to hide', function(): void {
    [, $integration, $field] = stripeMethodTypesFlow(['paymentMethodTypes' => ['card', 'link', 'unknown'], 'hideLink' => true, 'hideWallets' => '1']);
    $config = $integration->getBrowserModule(new BrowserModuleContext(['field' => $field]))->config;

    expect($config['paymentMethodTypes'])->toBe(['card', 'link'])
        ->and($config['hideLink'])->toBeTrue()
        ->and($config['hideWallets'])->toBeTrue();
});

it('offers every payment method type in the field settings', function(): void {
    $schema = (new Stripe(['name' => 'Stripe', 'handle' => 'stripeSchema']))->defineFormBuilderAppearanceSchema();
    $methods = array_values(array_filter($schema, fn($item) => ($item['name'] ?? null) === 'paymentMethodTypes'))[0];

    expect(array_column($methods['options'], 'value'))->toContain('card', 'link', 'us_bank_account', 'sepa_debit', 'klarna')
        ->and($methods['options'][0])->toBe(['label' => 'Cards', 'value' => 'card'])
        ->and(array_column($schema, 'name'))->toContain('hideLink', 'hideWallets');
});

it('only tells the browser to hide the postal code when a billing address can supply it', function(array $settings, bool $expected): void {
    [, $integration, $field] = stripeMethodTypesFlow($settings);
    $config = $integration->getBrowserModule(new BrowserModuleContext(['field' => $field]))->config;

    expect($config['hidePostalCode'])->toBe($expected)
        ->and($config)->not->toHaveKey('hideIcon');
})->with([
    'with an address' => [['hidePostalCode' => '1', 'hideIcon' => '1', 'billingDetails' => ['billingAddress' => '{field:address}']], true],
    'without an address' => [['hidePostalCode' => '1', 'billingDetails' => ['billingAddress' => '']], false],
    'no billing details' => [['hidePostalCode' => '1'], false],
    'turned off' => [['billingDetails' => ['billingAddress' => '{field:address}']], false],
]);

it('no longer offers a setting for the card icon', function(): void {
    $schema = (new Stripe(['name' => 'Stripe', 'handle' => 'stripeSchema', 'hideIcon' => true]))->defineFormBuilderAppearanceSchema();

    expect(array_column($schema, 'name'))->toContain('hidePostalCode')->not->toContain('hideIcon');
});
