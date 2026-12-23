<?php

declare(strict_types=1);

use GuzzleHttp\Exception\ClientException;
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
    public array $captures = [];
    public string $authorizationId = '';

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

        if ($method === 'GET') {
            return ['id' => $id, 'status' => 'CREATED', 'amount' => $this->authorizations[$id]];
        }

        if (in_array($id, $this->voided, true)) {
            throw new ClientException('AUTHORIZATION_VOIDED', new Request($method, $uri), new Response(422));
        }

        return $this->captures['CAPTURE-' . $id] = [
            'id' => 'CAPTURE-' . $id,
            'status' => 'COMPLETED',
            'amount' => $options['json']['amount'],
            'invoice_id' => $options['json']['invoice_id'],
        ];
    }

    protected function getPaymentFieldPayload(Submission $submission): PaymentFieldPayload
    {
        return new PaymentFieldPayload($this->handle, 'payment', ['paypalAuthId' => $this->authorizationId]);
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
