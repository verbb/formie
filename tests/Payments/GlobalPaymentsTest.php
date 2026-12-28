<?php

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Tests\Support\WebRequestTestHelper;
use verbb\formie\Formie;
use verbb\formie\elements\Submission;
use verbb\formie\helpers\PaymentAccess;
use verbb\formie\helpers\PaymentAttempt;
use verbb\formie\integrations\payments\GlobalPayments;
use verbb\formie\models\Payment;
use verbb\formie\models\PaymentFieldPayload;
use yii\web\ForbiddenHttpException;
use yii\web\TooManyRequestsHttpException;

// Responses follow the GP API's documented shapes. Persisted integrations reload by class name, so this class is named.
class GlobalPaymentsFixture extends GlobalPayments
{
    public static ?Client $fixtureClient = null;
    public static string $tokenId = 'PMT_card';

    protected function defineClient(): Client
    {
        return self::$fixtureClient;
    }

    protected function getPaymentFieldPayload(Submission $submission): PaymentFieldPayload
    {
        return new PaymentFieldPayload($this->handle, 'payment', array_filter(['globalPaymentsTokenId' => self::$tokenId]));
    }
}

function globalPaymentsJson(array $data, int $status = 200): Response
{
    return new Response($status, ['Content-Type' => 'application/json'], json_encode($data));
}

function globalPaymentsToken(): Response
{
    return globalPaymentsJson([
        'token' => 'server-access-token',
        'seconds_to_expire' => 86399,
        'scope' => ['merchant_id' => 'MER_1', 'accounts' => [
            ['id' => 'TKA_1', 'name' => 'tokenization'],
            ['id' => 'TRA_1', 'name' => 'transaction_processing'],
        ]],
    ]);
}

function globalPaymentsSale(array $overrides = []): Response
{
    return globalPaymentsJson(array_replace([
        'id' => 'TRN_' . bin2hex(random_bytes(6)),
        'type' => 'SALE',
        'status' => 'CAPTURED',
        'amount' => '2550',
        'currency' => 'AUD',
        'action' => ['type' => 'AUTHORIZE', 'result_code' => 'SUCCESS'],
        'payment_method' => ['result' => '00', 'message' => 'APPROVED'],
    ], $overrides));
}

/** @return array{GlobalPaymentsFixture, Submission, ArrayObject, \verbb\formie\elements\Form} */
function globalPaymentsFixture(array $responses, array $settings = [], array $fieldSettings = []): array
{
    $history = new ArrayObject();
    $handler = HandlerStack::create(new MockHandler($responses));
    $handler->push(Middleware::history($history));
    GlobalPaymentsFixture::$tokenId = 'PMT_card';
    GlobalPaymentsFixture::$fixtureClient = new Client(['handler' => $handler, 'base_uri' => 'https://example.test/ucp/']);

    $integration = new GlobalPaymentsFixture($settings + [
        'name' => 'Global Payments',
        'handle' => 'globalPayments' . bin2hex(random_bytes(5)),
        'appId' => 'test-app',
        'appKey' => 'test-key',
        'country' => 'AU',
    ]);
    expect(Formie::$plugin->getIntegrations()->saveIntegration($integration, false))->toBeTrue();

    $form = formie()->form()->paymentField('payment', [
        'paymentIntegration' => $integration->handle,
        'paymentIntegrationType' => GlobalPaymentsFixture::class,
        'providerSettings' => [$integration->handle => $fieldSettings + ['currency' => 'AUD', 'amountType' => 'fixed', 'amountFixed' => 25.5]],
    ])->create();
    $submission = formie()->submission($form)->save();
    $integration->setField($form->getFieldByHandle('payment'));

    return [$integration, $submission, $history, $form];
}

function globalPaymentsSales(ArrayObject $history): array
{
    return array_values(array_filter(
        array_map(static fn(array $entry) => $entry['request'], $history->getArrayCopy()),
        static fn($request) => $request->getMethod() === 'POST' && str_ends_with($request->getUri()->getPath(), '/transactions'),
    ));
}

it('charges a confirmed card with the documented sale request', function (): void {
    [$integration, $submission, $history] = globalPaymentsFixture([globalPaymentsToken(), globalPaymentsSale(['id' => 'TRN_approved'])]);

    $decision = $integration->processPayment($submission);
    expect($decision->status->value)->toBe('succeeded', (string)$decision->message);

    $signIn = json_decode((string)$history[0]['request']->getBody(), true);
    expect($history[0]['request']->getUri()->getPath())->toBe('/ucp/accesstoken')
        ->and($signIn['app_id'])->toBe('test-app')
        ->and($signIn['grant_type'])->toBe('client_credentials')
        ->and($signIn['secret'])->toBe(hash('sha512', $signIn['nonce'] . 'test-key'))
        ->and($signIn)->not->toHaveKey('permissions');

    $payment = Formie::$plugin->getPayments()->getSubmissionPayments($submission)[0];
    $sale = globalPaymentsSales($history)[0];
    expect($sale->getHeaderLine('Authorization'))->toBe('Bearer server-access-token')
        ->and(strlen($sale->getHeaderLine('X-GP-Idempotency')))->toBeGreaterThan(20)->toBeLessThanOrEqual(50)
        ->and(json_decode((string)$sale->getBody(), true))->toBe([
            'account_name' => 'transaction_processing',
            'channel' => 'CNP',
            'type' => 'SALE',
            'capture_mode' => 'AUTO',
            'amount' => '2550',
            'currency' => 'AUD',
            'reference' => (new PaymentAttempt($payment))->merchantReference(),
            'country' => 'AU',
            'payment_method' => ['entry_mode' => 'ECOM', 'id' => 'PMT_card'],
        ]);

    expect($payment->status)->toBe(Payment::STATUS_SUCCEEDED)
        ->and($payment->reference)->toBe('TRN_approved')
        ->and((float)$payment->amount)->toBe(25.5);

    // Submitting again uses the saved payment.
    expect($integration->processPayment($submission)->status->value)->toBe('succeeded')
        ->and(globalPaymentsSales($history))->toHaveCount(1);
});

it('sends amounts in the smallest unit of the currency', function (string $currency, float $amount, string $expected): void {
    [$integration, $submission, $history] = globalPaymentsFixture(
        [globalPaymentsToken(), globalPaymentsSale(['amount' => $expected, 'currency' => $currency])],
        fieldSettings: ['currency' => $currency, 'amountFixed' => $amount],
    );

    expect($integration->processPayment($submission)->status->value)->toBe('succeeded')
        ->and(json_decode((string)globalPaymentsSales($history)[0]->getBody(), true)['amount'])->toBe($expected);
})->with([['USD', 19.99, '1999'], ['JPY', 500, '500']]);

it('uses the account name from the settings', function (): void {
    [$integration, $submission, $history] = globalPaymentsFixture([globalPaymentsToken(), globalPaymentsSale()], ['accountName' => 'online_sales']);

    expect($integration->processPayment($submission)->status->value)->toBe('succeeded')
        ->and(json_decode((string)globalPaymentsSales($history)[0]->getBody(), true)['account_name'])->toBe('online_sales');
});

it('lets the visitor try again only when the card is known not to have been charged', function (string $outcome, bool $retries): void {
    $first = match ($outcome) {
        'declined' => globalPaymentsSale(['status' => 'DECLINED', 'action' => ['result_code' => 'DECLINED'], 'payment_method' => ['result' => '51', 'message' => 'DECLINED']]),
        'used token' => globalPaymentsJson(['error_code' => 'INVALID_REQUEST_DATA', 'detailed_error_code' => '40213', 'detailed_error_description' => 'payment_method.id is invalid'], 400),
        'review' => globalPaymentsSale(['status' => 'PENDING_REVIEW']),
        'other amount' => globalPaymentsSale(['amount' => '100']),
        'duplicate' => globalPaymentsJson(['error_code' => 'DUPLICATE_ACTION', 'detailed_error_code' => '40039'], 409),
        'gateway error' => globalPaymentsJson(['error_code' => 'SYSTEM_ERROR_DOWNSTREAM'], 502),
        'lost response' => new ConnectException('Response lost', new Request('POST', 'https://example.test')),
    };
    [$integration, $submission, $history] = globalPaymentsFixture([globalPaymentsToken(), $first, globalPaymentsToken(), globalPaymentsSale()]);

    expect($integration->processPayment($submission)->status->value)->toBe($retries ? 'failed' : 'unknown');
    expect(Formie::$plugin->getPayments()->getSubmissionPayments($submission)[0]->status)->toBe($retries ? Payment::STATUS_FAILED : Payment::STATUS_UNKNOWN);

    GlobalPaymentsFixture::$tokenId = 'PMT_second';
    expect($integration->processPayment($submission)->status->value === 'succeeded')->toBe($retries)
        ->and(globalPaymentsSales($history))->toHaveCount($retries ? 2 : 1);
})->with([
    ['declined', true], ['used token', true],
    ['review', false], ['other amount', false], ['duplicate', false], ['gateway error', false], ['lost response', false],
]);

it('fails without starting a payment when there is no card token or sign in fails', function (string $case): void {
    $signIn = match ($case) {
        'wrong key' => globalPaymentsJson(['error_code' => 'ACTION_NOT_AUTHORIZED', 'detailed_error_description' => 'Credentials not recognized'], 403),
        'no account' => globalPaymentsJson(['token' => 'server-access-token', 'scope' => ['accounts' => [['id' => 'TKA_1', 'name' => 'tokenization']]]]),
        default => globalPaymentsToken(),
    };
    [$integration, $submission, $history] = globalPaymentsFixture([$signIn, globalPaymentsToken(), globalPaymentsSale()]);
    GlobalPaymentsFixture::$tokenId = $case === 'no token' ? '' : 'PMT_card';

    expect($integration->processPayment($submission)->status->value)->toBe('failed')
        ->and(globalPaymentsSales($history))->toHaveCount(0);
})->with(['no token', 'wrong key', 'no account']);

it('confirms a lost payment from the matching transaction at Global Payments', function (array $overrides, bool $confirmed): void {
    [$integration, $submission] = globalPaymentsFixture([globalPaymentsToken(), new ConnectException('Response lost', new Request('POST', 'https://example.test'))]);
    expect($integration->processPayment($submission)->status->value)->toBe('unknown');

    $payment = Formie::$plugin->getPayments()->getSubmissionPayments($submission)[0];
    $transaction = array_replace([
        'id' => 'TRN_found',
        'type' => 'SALE',
        'status' => 'CAPTURED',
        'amount' => '2550',
        'currency' => 'AUD',
        'reference' => (new PaymentAttempt($payment))->merchantReference(),
    ], $overrides);
    $history = [];
    $handler = HandlerStack::create(new MockHandler([globalPaymentsToken(), globalPaymentsJson(['transactions' => [$transaction]])]));
    $handler->push(Middleware::history($history));
    GlobalPaymentsFixture::$fixtureClient = new Client(['handler' => $handler, 'base_uri' => 'https://example.test/ucp/']);
    $lookup = Formie::$plugin->getIntegrations()->getIntegrationByHandle($integration->handle);
    (new ReflectionProperty(\verbb\formie\base\Integration::class, '_client'))->setValue($lookup, null);

    if ($confirmed) {
        $lookup->refreshPayment($payment);
    } else {
        expect(fn() => $lookup->refreshPayment($payment))->toThrow(Exception::class);
    }

    expect($history[1]['request']->getMethod())->toBe('GET')
        ->and($history[1]['request']->getUri()->getQuery())->toBe('reference=' . (new PaymentAttempt($payment))->merchantReference());

    $saved = Formie::$plugin->getPayments()->getPaymentById($payment->id);
    expect($saved->status)->toBe($confirmed ? Payment::STATUS_SUCCEEDED : Payment::STATUS_UNKNOWN)
        ->and($saved->reference)->toBe($confirmed ? 'TRN_found' : null);
})->with([
    'captured' => [[], true],
    'other reference' => [['reference' => 'someone-else'], false],
    'other amount' => [['amount' => '100'], false],
    'declined' => [['status' => 'DECLINED'], false],
]);

it('gives the browser an access token that can only create single-use card tokens', function (): void {
    [$integration, , $history, $form] = globalPaymentsFixture([globalPaymentsJson(['token' => 'browser-access-token', 'seconds_to_expire' => 3599])]);
    $sessionToken = PaymentAccess::issueProviderSessionToken('global-payments', (int)$integration->id, (string)$integration->handle, null, $form->id, $form->getFieldByHandle('payment')->id, $form->siteId);

    WebRequestTestHelper::withWebRequestContext(function ($request) use ($integration, $sessionToken): void {
        expect(fn() => $integration->initializeSession())->toThrow(ForbiddenHttpException::class);

        $request->setBodyParams(['sessionToken' => $sessionToken]);
        expect($integration->initializeSession()->data)->toBe(['accessToken' => 'browser-access-token', 'expiresIn' => 3599]);
    }, ['method' => 'POST', 'remoteAddr' => '198.51.100.41']);

    $body = json_decode((string)$history[0]['request']->getBody(), true);
    expect($history)->toHaveCount(1)
        ->and($body['restricted_token'])->toBe('YES')
        ->and($body['permissions'])->toBe(['PMT_POST_Create_Single'])
        ->and($body['interval_to_expire'])->toBe('1_HOUR');
});

it('hides the provider error and limits requests when the browser asks for an access token', function (): void {
    [$integration, , , $form] = globalPaymentsFixture(array_fill(0, 20, globalPaymentsJson(['error_code' => 'ACTION_NOT_AUTHORIZED', 'detailed_error_description' => 'App test-app not recognized'], 403)));
    $sessionToken = PaymentAccess::issueProviderSessionToken('global-payments', (int)$integration->id, (string)$integration->handle, null, $form->id, $form->getFieldByHandle('payment')->id, $form->siteId);

    WebRequestTestHelper::withWebRequestContext(function ($request) use ($integration, $sessionToken): void {
        $request->setBodyParams(['sessionToken' => $sessionToken]);

        for ($i = 0; $i < 20; $i++) {
            expect($integration->initializeSession()->data)->toBe(['error' => 'Unable to initialize payment session.']);
        }

        expect(fn() => $integration->initializeSession())->toThrow(TooManyRequestsHttpException::class);
    }, ['method' => 'POST', 'remoteAddr' => '198.51.100.42']);
});

it('requires a two-letter country and keeps the app key out of the browser', function (): void {
    $integration = new GlobalPayments(['name' => 'Global Payments', 'handle' => 'gp', 'appId' => 'test-app', 'appKey' => 'test-key', 'country' => 'Australia']);
    expect($integration->validate(['country']))->toBeFalse();
    $integration->country = 'au';
    expect($integration->validate(['country']))->toBeTrue();

    [$saved, , , $form] = globalPaymentsFixture([]);
    $module = $saved->getBrowserModule(new \verbb\formie\models\BrowserModuleContext(['form' => $form, 'field' => $form->getFieldByHandle('payment')]));
    expect($module->moduleId)->toBe('formie:global-payments')
        ->and($module->config['sessionToken'])->not->toBeEmpty()
        ->and(json_encode($module->config))->not->toContain('test-key')->not->toContain('test-app');
});
