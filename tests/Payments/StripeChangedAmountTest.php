<?php

declare(strict_types=1);

use verbb\formie\elements\Submission;
use verbb\formie\Formie;
use verbb\formie\integrations\payments\Stripe;
use verbb\formie\models\Payment;
use verbb\formie\models\PaymentDecision;

// A Stripe client that keeps its PaymentIntents, and enforces the two rules a changed amount depends on. An idempotency
// key only works again with the same parameters, and a PaymentIntent can't be cancelled once it's been paid.
class StripeChangedAmountClient extends \Stripe\StripeClient
{
    public array $intents = [];
    public array $keys = [];

    public function __construct()
    {
        parent::__construct('sk_test_fixture');
    }

    public function __get($name)
    {
        return new class($this, (string)$name) {
            public function __construct(private StripeChangedAmountClient $client, private string $resource)
            {
            }

            public function create($payload, $options = []): object
            {
                if ($this->resource !== 'paymentIntents') {
                    return \Stripe\Customer::constructFrom(['id' => 'cus_fixture']);
                }

                $key = $options['idempotency_key'];

                if (isset($this->client->keys[$key])) {
                    [$id, $previous] = $this->client->keys[$key];

                    if ($previous !== $payload) {
                        throw new RuntimeException('Keys for idempotent requests can only be used with the same parameters.');
                    }

                    return $this->retrieve($id);
                }

                $id = 'pi_changed_' . (count($this->client->intents) + 1);
                $this->client->keys[$key] = [$id, $payload];
                $this->client->intents[$id] = [
                    'id' => $id,
                    'client_secret' => $id . '_secret',
                    'amount' => $payload['amount'],
                    'currency' => strtolower((string)$payload['currency']),
                    'status' => 'requires_payment_method',
                ];

                return $this->retrieve($id);
            }

            public function retrieve($id, $options = []): object
            {
                return $this->resource === 'paymentIntents' ? \Stripe\PaymentIntent::constructFrom($this->client->intents[$id]) : \Stripe\Customer::constructFrom(['id' => $id]);
            }

            public function cancel($id, $params = [], $options = []): object
            {
                if (in_array($this->client->intents[$id]['status'], ['succeeded', 'canceled', 'processing'], true)) {
                    throw new RuntimeException('You cannot cancel this PaymentIntent because of its status.');
                }

                $this->client->intents[$id]['status'] = 'canceled';

                return $this->retrieve($id);
            }
        };
    }
}

// Named, so the submission workflow can load the saved integration again.
class StripeChangedAmountProvider extends Stripe
{
    // Static, so the saved integration doesn't store the client as a setting.
    public static ?\Stripe\StripeClient $testClient = null;

    public function getStripe(): \Stripe\StripeClient
    {
        return self::$testClient;
    }
}

function stripeChangedAmountFixture(): array
{
    $client = new StripeChangedAmountClient();
    $integration = new StripeChangedAmountProvider(['name' => 'Stripe changed', 'handle' => 'stripeChanged' . bin2hex(random_bytes(6)), 'enabled' => true, 'publishableKey' => 'pk_test_changed', 'secretKey' => 'sk_test_changed']);
    $integration::$testClient = $client;
    expect(Formie::$plugin->getIntegrations()->saveIntegration($integration, false))->toBeTrue();

    $form = formie()->form(['title' => 'Stripe changed amount'])
        ->numberField('total')
        ->paymentField('payment', ['paymentIntegration' => $integration->handle, 'paymentIntegrationType' => StripeChangedAmountProvider::class])
        ->settings(['disableCaptchas' => true])
        ->create();
    $field = $form->getFieldByHandle('payment');
    $field->providerSettings = [$integration->handle => [
        'type' => 'single',
        'amountType' => 'dynamic',
        'amountVariable' => '{field:' . $form->getFieldByHandle('total')->reference . '}',
        'currencyType' => 'fixed',
        'currencyFixed' => 'AUD',
    ]];
    expect(Craft::$app->getElements()->saveElement($form, false))->toBeTrue();
    $integration->setField($field);
    $submission = formie()->submission($form)->with(['total' => 25])->save();

    return [$client, $integration, $submission];
}

function stripeChangedAmountPay(Stripe $integration, Submission $submission, int $total): PaymentDecision
{
    $submission->setFieldValue('total', $total);

    return $integration->processPayment($submission);
}

function stripeChangedAmountPayments(Submission $submission): array
{
    return array_map(
        fn(Payment $payment) => [$payment->reference, $payment->getMoney()->decimal(), $payment->status],
        Formie::$plugin->getPayments()->getSubmissionPayments($submission),
    );
}

it('charges the new amount when an unpaid submission is sent again with a different amount', function(): void {
    [$client, $integration, $submission] = stripeChangedAmountFixture();

    expect(stripeChangedAmountPay($integration, $submission, 25)->status)->toBe(PaymentDecision::STATUS_ACTION_REQUIRED);

    // The card is declined in the browser, then the visitor changes the amount and submits again.
    $decision = stripeChangedAmountPay($integration, $submission, 40);

    expect($decision->status)->toBe(PaymentDecision::STATUS_ACTION_REQUIRED)
        ->and(array_column($client->intents, 'amount'))->toBe([2500, 4000])
        ->and(array_column($client->intents, 'status'))->toBe(['canceled', 'requires_payment_method'])
        ->and(stripeChangedAmountPayments($submission))->toBe([
            ['pi_changed_1', '25.00', Payment::STATUS_CANCELLED],
            ['pi_changed_2', '40.00', Payment::STATUS_REQUIRES_ACTION],
        ]);

    // Sending it again without another change keeps the same PaymentIntent.
    expect(stripeChangedAmountPay($integration, $submission, 40)->status)->toBe(PaymentDecision::STATUS_ACTION_REQUIRED)
        ->and($client->intents)->toHaveCount(2);

    // Going back to the first amount doesn't bring back the cancelled PaymentIntent.
    expect(stripeChangedAmountPay($integration, $submission, 25)->status)->toBe(PaymentDecision::STATUS_ACTION_REQUIRED)
        ->and(array_column($client->intents, 'amount'))->toBe([2500, 4000, 2500])
        ->and(array_column($client->intents, 'status'))->toBe(['canceled', 'canceled', 'requires_payment_method']);
});

it('continues when Stripe had already cancelled the first payment', function(): void {
    [$client, $integration, $submission] = stripeChangedAmountFixture();
    stripeChangedAmountPay($integration, $submission, 25);
    $client->intents['pi_changed_1']['status'] = 'canceled';

    expect(stripeChangedAmountPay($integration, $submission, 40)->status)->toBe(PaymentDecision::STATUS_ACTION_REQUIRED)
        ->and(array_column($client->intents, 'amount'))->toBe([2500, 4000]);
});

it('never charges again when the first amount was already paid or is being processed', function(string $status): void {
    [$client, $integration, $submission] = stripeChangedAmountFixture();
    stripeChangedAmountPay($integration, $submission, 25);
    $client->intents['pi_changed_1']['status'] = $status;

    $decision = stripeChangedAmountPay($integration, $submission, 40);

    expect($decision->status)->toBe(PaymentDecision::STATUS_FAILED)
        ->and($client->intents)->toHaveCount(1)
        ->and($client->intents['pi_changed_1']['status'])->toBe($status)
        ->and(stripeChangedAmountPayments($submission))->toHaveCount(1);
})->with(['succeeded', 'processing', 'requires_capture']);

it('keeps the first payment when Stripe cannot cancel it', function(): void {
    [$client, $integration, $submission] = stripeChangedAmountFixture();
    stripeChangedAmountPay($integration, $submission, 25);

    // Paid between the check and the cancellation.
    $integration::$testClient = new class($client) extends StripeChangedAmountClient {
        public function __construct(private StripeChangedAmountClient $paid)
        {
            parent::__construct();
        }

        public function __get($name)
        {
            return new class($this->paid) {
                public function __construct(private StripeChangedAmountClient $paid)
                {
                }

                public function retrieve($id, $options = []): object
                {
                    return \Stripe\PaymentIntent::constructFrom($this->paid->intents[$id]);
                }

                public function cancel($id, $params = [], $options = []): object
                {
                    $this->paid->intents[$id]['status'] = 'succeeded';

                    throw new RuntimeException('You cannot cancel this PaymentIntent because it has a status of succeeded.');
                }
            };
        }
    };

    expect(stripeChangedAmountPay($integration, $submission, 40)->status)->toBe(PaymentDecision::STATUS_FAILED)
        ->and($client->intents)->toHaveCount(1)
        ->and(stripeChangedAmountPayments($submission))->toBe([['pi_changed_1', '25.00', Payment::STATUS_REQUIRES_ACTION]]);
});

it('completes a submission that was first declined at another amount', function(): void {
    [$client, $integration, $fixture] = stripeChangedAmountFixture();
    $form = $fixture->getForm();
    $submission = new Submission();
    $submission->setForm($form);
    $submit = function(int $total, ?string $paymentIntentId = null) use ($form, &$submission) {
        $submission->setFieldValue('total', $total);

        if ($paymentIntentId) {
            $submission->setFieldValue('payment', ['stripePaymentIntentId' => $paymentIntentId]);
        }

        $response = runSubmissionCommand(submissionCommand(['form' => $form, 'submission' => $submission]));
        $submission = Submission::find()->id($response->submission->id)->status(null)->isIncomplete(null)->one();

        return $response;
    };

    $response = $submit(25);

    expect($response->payment)->toMatchArray(['status' => 'requiresAction'])
        ->and($submit(40)->payment['status'])->toBe('requiresAction')
        ->and($submission->isIncomplete)->toBeTrue();

    // The browser confirms the second PaymentIntent, then submits its ID.
    $client->intents['pi_changed_2']['status'] = 'succeeded';
    $response = $submit(40, 'pi_changed_2');

    expect($response->success)->toBeTrue()
        ->and($submission->isIncomplete)->toBeFalse()
        ->and(stripeChangedAmountPayments($submission))->toBe([
            ['pi_changed_1', '25.00', Payment::STATUS_CANCELLED],
            ['pi_changed_2', '40.00', Payment::STATUS_SUCCEEDED],
        ]);
});
