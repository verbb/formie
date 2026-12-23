<?php

declare(strict_types=1);

use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use verbb\formie\elements\Submission;
use verbb\formie\Formie;
use verbb\formie\integrations\payments\PayPal;
use verbb\formie\models\Payment;
use verbb\formie\models\PaymentDecision;
use verbb\formie\models\PaymentFieldPayload;

// A PayPal account that keeps its authorizations and captures. Each attempt has its own authorization, as the visitor
// approves another order in the browser after a failure.
class PayPalRetryFixture extends PayPal
{
    public array $authorizations = [];
    public array $voided = [];
    public array $statuses = [];
    public array $lost = [];
    public array $orders = [];
    public array $captures = [];
    public string $authorizationId = '';
    public string $orderId = '';

    public function approve(string $id, string $amount): void
    {
        $this->authorizations[$id] = ['value' => $amount, 'currency_code' => 'GBP'];
        $this->authorizationId = $id;
    }

    public function request(string $method, string $uri, array $options = []): mixed
    {
        if ($uri === 'v1/oauth2/token') {
            return ['access_token' => 'mock-token', 'expires_in' => 3600];
        }

        $id = explode('/', $uri)[3];

        if (str_starts_with($uri, 'v2/payments/captures/')) {
            return $this->captures[$id];
        }

        if (str_starts_with($uri, 'v2/checkout/orders/')) {
            if ($method === 'POST') {
                $this->orders[$id]['payments'] = ['authorizations' => [['id' => $this->orders[$id]['authorizationId']]]];
            }

            return ['id' => $id, 'purchase_units' => [$this->orders[$id]]];
        }

        if ($method === 'GET') {
            return ['id' => $id, 'status' => 'CREATED', 'amount' => $this->authorizations[$id]];
        }

        if (in_array($id, $this->voided, true)) {
            throw new ClientException('AUTHORIZATION_VOIDED', new Request($method, $uri), new Response(422));
        }

        $this->captures['CAPTURE-' . $id] = [
            'id' => 'CAPTURE-' . $id,
            'status' => $this->statuses[$id] ?? 'COMPLETED',
            'amount' => $options['json']['amount'],
            'invoice_id' => $options['json']['invoice_id'],
        ];

        if (in_array($id, $this->lost, true)) {
            throw new ConnectException('Response lost', new Request($method, $uri));
        }

        return $this->captures['CAPTURE-' . $id];
    }

    protected function getPaymentFieldPayload(Submission $submission): PaymentFieldPayload
    {
        return new PaymentFieldPayload($this->handle, 'payment', ['paypalAuthId' => $this->authorizationId, 'paypalOrderId' => $this->orderId]);
    }
}

function paypalRetryFixture(): array
{
    $integration = new PayPalRetryFixture(['name' => 'PayPal retry', 'handle' => 'paypalRetry' . bin2hex(random_bytes(6)), 'enabled' => true, 'clientId' => 'client-' . uniqid(), 'clientSecret' => 'mock-secret']);
    expect(Formie::$plugin->getIntegrations()->saveIntegration($integration, false))->toBeTrue();

    $form = formie()->form(['title' => 'PayPal retry'])
        ->numberField('total')
        ->paymentField('payment', ['paymentIntegration' => $integration->handle, 'paymentIntegrationType' => PayPal::class])
        ->create();
    $field = $form->getFieldByHandle('payment');
    $field->providerSettings = [$integration->handle => [
        'currency' => 'GBP',
        'amountType' => 'dynamic',
        'amountVariable' => '{field:' . $form->getFieldByHandle('total')->reference . '}',
    ]];
    expect(Craft::$app->getElements()->saveElement($form, false))->toBeTrue();
    $integration->setField($field);
    $submission = formie()->submission($form)->with(['total' => 300])->save();

    return [$integration, $submission];
}

function paypalRetryPay(PayPalRetryFixture $integration, Submission $submission, string $authorizationId, int $total): PaymentDecision
{
    $integration->approve($authorizationId, $total . '.00');
    $submission->setFieldValue('total', $total);

    return $integration->processPayment($submission);
}

function paypalRetryPayments(Submission $submission): array
{
    $payments = Formie::$plugin->getPayments()->getSubmissionPayments($submission);
    usort($payments, fn(Payment $a, Payment $b) => $a->id <=> $b->id);

    return array_map(fn(Payment $payment) => [$payment->getMoney()->decimal(), $payment->status, $payment->reference], $payments);
}

it('records the capture on the new payment after a failed one', function(int $retryTotal): void {
    [$integration, $submission] = paypalRetryFixture();
    $integration->voided = ['AUTH-1'];

    expect(paypalRetryPay($integration, $submission, 'AUTH-1', 300)->status)->toBe(PaymentDecision::STATUS_FAILED);

    $decision = paypalRetryPay($integration, $submission, 'AUTH-2', $retryTotal);

    expect($decision->status)->toBe(PaymentDecision::STATUS_SUCCEEDED)
        ->and(array_keys($integration->captures))->toBe(['CAPTURE-AUTH-2'])
        ->and(paypalRetryPayments($submission))->toBe([
            ['300.00', Payment::STATUS_FAILED, null],
            [$retryTotal . '.00', Payment::STATUS_SUCCEEDED, 'CAPTURE-AUTH-2'],
        ]);
})->with(['another amount' => 1, 'the same amount' => 300]);

it('uses the newest payment after several failures', function(): void {
    [$integration, $submission] = paypalRetryFixture();
    $integration->voided = ['AUTH-1', 'AUTH-2'];

    paypalRetryPay($integration, $submission, 'AUTH-1', 300);
    paypalRetryPay($integration, $submission, 'AUTH-2', 20);

    expect(paypalRetryPay($integration, $submission, 'AUTH-3', 1)->status)->toBe(PaymentDecision::STATUS_SUCCEEDED)
        ->and(paypalRetryPayments($submission))->toBe([
            ['300.00', Payment::STATUS_FAILED, null],
            ['20.00', Payment::STATUS_FAILED, null],
            ['1.00', Payment::STATUS_SUCCEEDED, 'CAPTURE-AUTH-3'],
        ]);
});

it('allows another payment after PayPal declines a capture', function(string $status, int $retryTotal): void {
    [$integration, $submission] = paypalRetryFixture();
    $integration->statuses = ['AUTH-1' => $status, 'AUTH-2' => $status];

    expect(paypalRetryPay($integration, $submission, 'AUTH-1', 300)->status)->toBe(PaymentDecision::STATUS_FAILED)
        ->and(paypalRetryPay($integration, $submission, 'AUTH-2', $retryTotal)->status)->toBe(PaymentDecision::STATUS_FAILED)
        ->and(paypalRetryPay($integration, $submission, 'AUTH-3', $retryTotal)->status)->toBe(PaymentDecision::STATUS_SUCCEEDED)
        ->and(paypalRetryPayments($submission))->toBe([
            ['300.00', Payment::STATUS_FAILED, 'CAPTURE-AUTH-1'],
            [$retryTotal . '.00', Payment::STATUS_FAILED, 'CAPTURE-AUTH-2'],
            [$retryTotal . '.00', Payment::STATUS_SUCCEEDED, 'CAPTURE-AUTH-3'],
        ]);
})->with(['DECLINED', 'FAILED'])->with(['another amount' => 1, 'the same amount' => 300]);

it('allows another payment when a pending capture is declined later', function(): void {
    [$integration, $submission] = paypalRetryFixture();
    $integration->statuses = ['AUTH-1' => 'PENDING'];

    expect(paypalRetryPay($integration, $submission, 'AUTH-1', 300)->status)->toBe(PaymentDecision::STATUS_PENDING);

    $integration->captures['CAPTURE-AUTH-1']['status'] = 'DECLINED';
    $integration->refreshPayment(Formie::$plugin->getPayments()->getSubmissionPayments($submission)[0]);

    expect(paypalRetryPay($integration, $submission, 'AUTH-2', 300)->status)->toBe(PaymentDecision::STATUS_SUCCEEDED)
        ->and(array_keys($integration->captures))->toBe(['CAPTURE-AUTH-1', 'CAPTURE-AUTH-2']);
});

it('allows another order after a declined capture when the order is authorized on the server', function(): void {
    [$integration, $submission] = paypalRetryFixture();
    $integration->statuses = ['AUTH-1' => 'DECLINED'];

    foreach (['AUTH-1' => PaymentDecision::STATUS_FAILED, 'AUTH-2' => PaymentDecision::STATUS_SUCCEEDED] as $authorizationId => $status) {
        $integration->approve($authorizationId, '300.00');
        $integration->authorizationId = '';
        $integration->orderId = 'ORDER-' . $authorizationId;
        $integration->orders[$integration->orderId] = ['authorizationId' => $authorizationId, 'amount' => $integration->authorizations[$authorizationId]];

        expect($integration->processPayment($submission)->status)->toBe($status);
    }
});

it('never captures again while an earlier capture is unconfirmed', function(array $declined, string $lost): void {
    [$integration, $submission] = paypalRetryFixture();
    $integration->statuses = array_fill_keys($declined, 'DECLINED');
    $integration->lost = [$lost];

    foreach ([...$declined, $lost] as $authorizationId) {
        paypalRetryPay($integration, $submission, $authorizationId, 300);
    }

    $captures = array_keys($integration->captures);

    // The first retry marks the unconfirmed payment as failed, so the ones after it start from a new payment.
    foreach (['AUTH-7', 'AUTH-8', 'AUTH-9'] as $authorizationId) {
        expect(paypalRetryPay($integration, $submission, $authorizationId, 300)->status)->not->toBe(PaymentDecision::STATUS_SUCCEEDED);
    }

    expect($captures)->toHaveCount(count($declined) + 1)
        ->and(array_keys($integration->captures))->toBe($captures);
})->with([
    'the first capture' => [[], 'AUTH-1'],
    'a capture after a decline' => [['AUTH-1'], 'AUTH-2'],
    'a capture after two declines' => [['AUTH-1', 'AUTH-2'], 'AUTH-3'],
]);

it('never captures again after a refund', function(string $status): void {
    [$integration, $submission] = paypalRetryFixture();
    $integration->statuses = ['AUTH-1' => $status];
    paypalRetryPay($integration, $submission, 'AUTH-1', 300);

    expect(paypalRetryPay($integration, $submission, 'AUTH-2', 300)->status)->toBe(PaymentDecision::STATUS_FAILED)
        ->and(array_keys($integration->captures))->toBe(['CAPTURE-AUTH-1']);
})->with(['REFUNDED', 'PARTIALLY_REFUNDED']);
