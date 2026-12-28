<?php
namespace verbb\formie\integrations\payments;

use verbb\formie\Formie;
use verbb\formie\attributes\Sensitive;
use verbb\formie\base\Integration;
use verbb\formie\base\Payment;
use verbb\formie\elements\Submission;
use verbb\formie\events\ModifyPaymentPayloadEvent;
use verbb\formie\fields\Calculations;
use verbb\formie\fields\Dropdown;
use verbb\formie\fields\Hidden;
use verbb\formie\fields\Number;
use verbb\formie\fields\Radio;
use verbb\formie\fields\SingleLineText;
use verbb\formie\helpers\PaymentAccess;
use verbb\formie\helpers\PaymentAttempt;
use verbb\formie\helpers\SchemaHelper;
use verbb\formie\helpers\StringHelper;
use verbb\formie\helpers\Table;
use verbb\formie\helpers\UrlHelper;
use verbb\formie\models\BrowserModule;
use verbb\formie\models\BrowserModuleContext;
use verbb\formie\models\Payment as PaymentModel;
use verbb\formie\models\PaymentDecision;
use verbb\formie\models\PaymentMoney;
use verbb\formie\models\payments\PaymentSessionCommand;

use Craft;
use craft\db\Query;
use craft\helpers\App;
use craft\helpers\Json;
use craft\web\Response;

use Exception;
use Throwable;

use GuzzleHttp\Client;
use Psr\Http\Message\ResponseInterface;

class GlobalPayments extends Payment
{
    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return 'Global Payments';
    }


    // Constants
    // =========================================================================

    public const EVENT_MODIFY_PAYLOAD = 'modifyPayload';

    private const API_VERSION = '2021-03-22';


    // Properties
    // =========================================================================

    public ?string $appId = null;

    #[Sensitive]
    public ?string $appKey = null;

    public ?string $accountName = null;
    public ?string $country = null;
    public bool|string $useSandbox = false;


    // Public Methods
    // =========================================================================

    public function getDescription(): string
    {
        return Craft::t('formie', 'Provide payment capabilities for your forms with {name}.', ['name' => static::displayName()]);
    }

    public function hasValidSettings(): bool
    {
        return App::parseEnv($this->appId) && App::parseEnv($this->appKey) && App::parseEnv($this->country);
    }

    public function validateCountry(string $attribute): void
    {
        if (!preg_match('/^[A-Z]{2}$/', $this->_getCountry())) {
            $this->addError($attribute, Craft::t('formie', 'Enter a two-letter country code, such as US.'));
        }
    }

    public function getBrowserModule(BrowserModuleContext $context): ?BrowserModule
    {
        if (!$this->hasValidSettings()) {
            return null;
        }

        $this->setField($context->field);

        return new BrowserModule([
            'moduleId' => 'formie:global-payments',
            'surfaces' => [BrowserModule::SURFACE_SERVER_RENDERED, BrowserModule::SURFACE_CLIENT_RENDERED],
            'config' => [
                'handle' => $this->handle,
                'useSandbox' => App::parseBooleanEnv($this->useSandbox),
                'accountName' => App::parseEnv($this->accountName) ?: null,
                // The session request checks the form for the visitor, which the control panel route hides from guests.
                'sessionEndpoint' => UrlHelper::frontEndActionUrl('formie/payment-sessions/initialize'),
                'sessionToken' => PaymentAccess::issueProviderSessionToken('global-payments', (int)$this->id, (string)$this->handle, formId: $context->form?->id, fieldId: $context->field?->id, siteId: $context->form?->siteId),
                'requiredInputSuffixes' => ['globalPaymentsTokenId'],
            ],
        ]);
    }

    /** Gives the browser an access token that can only turn card details into a single-use payment token. */
    public function initializeSession(?PaymentSessionCommand $command = null): Response
    {
        $response = Craft::$app->getResponse();
        $response->format = Response::FORMAT_JSON;
        $command ??= new PaymentSessionCommand((string)Craft::$app->getRequest()->getParam('sessionToken'), $this->id);
        $command->authorize('global-payments');

        PaymentAccess::enforceProviderSessionRateLimit('global-payments', $command->token);

        try {
            $token = $this->_requestAccessToken([
                'restricted_token' => 'YES',
                'permissions' => ['PMT_POST_Create_Single'],
                'interval_to_expire' => '1_HOUR',
            ]);

            $response->data = [
                'accessToken' => $token['token'],
                'expiresIn' => (int)($token['seconds_to_expire'] ?? 0),
            ];
        } catch (Throwable $e) {
            Integration::apiError($this, $e, false);

            $response->data = [
                'error' => Craft::t('formie', 'Unable to initialize payment session.'),
            ];
        }

        return $response;
    }

    public function fetchConnection(): bool
    {
        try {
            $this->_getAccountName($this->_requestAccessToken());

            return true;
        } catch (Throwable $e) {
            Integration::apiError($this, $e);

            return false;
        }
    }

    public function defineFormBuilderGeneralSchema(): array
    {
        return [
            SchemaHelper::comboboxField([
                'label' => Craft::t('formie', 'Payment Currency'),
                'instructions' => Craft::t('formie', 'Provide the currency to be used for the transaction.'),
                'name' => 'currency',
                'required' => true,
                'placeholder' => Craft::t('formie', 'Select an option'),
                'options' => static::getCurrencyOptions(),
            ]),
            SchemaHelper::fieldWrap([
                'label' => Craft::t('formie', 'Payment Amount'),
                'instructions' => Craft::t('formie', 'Provide an amount for the transaction. This can be either a fixed value, or derived from a field.'),
                'required' => true,
                'children' => [
                    SchemaHelper::selectField([
                        'name' => 'amountType',
                        'required' => true,
                        'options' => [
                            ['label' => Craft::t('formie', 'Fixed Value'), 'value' => Payment::VALUE_TYPE_FIXED],
                            ['label' => Craft::t('formie', 'Dynamic Value'), 'value' => Payment::VALUE_TYPE_DYNAMIC],
                        ],
                    ]),
                    SchemaHelper::numberField([
                        'name' => 'amountFixed',
                        'required' => true,
                        'size' => 6,
                        'if' => 'amountType == "' . Payment::VALUE_TYPE_FIXED . '"',
                    ]),
                    SchemaHelper::fieldSelectField([
                        'name' => 'amountVariable',
                        'referenceContext' => 'client',
                        'includeSelectors' => false,
                        'topLevelOnly' => true,
                        'required' => true,
                        'fieldTypes' => [
                            Calculations::class,
                            Dropdown::class,
                            Hidden::class,
                            Number::class,
                            Radio::class,
                            SingleLineText::class,
                        ],
                        'if' => 'amountType == "' . Payment::VALUE_TYPE_DYNAMIC . '"',
                    ]),
                ],
            ]),
        ];
    }


    // Protected Methods
    // =========================================================================

    protected function executePayment(Submission $submission): PaymentDecision
    {
        return PaymentAttempt::run(
            $this,
            $submission,
            $this->getPaymentAmount($submission),
            $this->getFieldSetting('currency'),
            $this->_getAccount(),
            fn(PaymentModel $payment, PaymentAttempt $attempt) => $this->_processPayment($submission, $payment, $attempt),
        );
    }

    protected function refreshPaymentState(PaymentModel $payment): void
    {
        $mutex = Craft::$app->getMutex();
        $lock = PaymentAttempt::lockName((int)$payment->submissionId, (int)$payment->integrationId, (int)$payment->fieldId);

        if (!$mutex->acquire($lock, 10)) {
            throw new Exception('This payment is already being processed.');
        }

        try {
            $row = Craft::$app->getDb()->useMaster(fn() => (new Query())->from(Table::FORMIE_PAYMENTS)->where(['id' => $payment->id, 'integrationId' => $this->id])->one());

            if (!$row) {
                throw new Exception('Global Payments payment not found.');
            }

            $current = new PaymentModel($row);

            if ($current->status === PaymentModel::STATUS_SUCCEEDED) {
                $payment->status = $current->status;

                return;
            }

            PaymentAttempt::verifyAccount($this, $current, $this->_getAccount());

            $merchantReference = (new PaymentAttempt($current))->merchantReference();
            $headers = ['Authorization' => 'Bearer ' . $this->_requestAccessToken()['token']];

            if ($current->reference) {
                $transaction = $this->_decode($this->getClient()->request('GET', 'transactions/' . rawurlencode($current->reference), ['headers' => $headers]));
            } else {
                $response = $this->_decode($this->getClient()->request('GET', 'transactions', [
                    'headers' => $headers,
                    'query' => ['reference' => $merchantReference],
                ]));
                $transactions = $response['transactions'] ?? [];
                $transaction = count($transactions) === 1 ? reset($transactions) : [];
            }

            // The details have to match this payment, so a lookup can't confirm it with someone else's transaction.
            if (empty($transaction['id'])
                || ($transaction['reference'] ?? null) !== $merchantReference
                || ($current->reference && $transaction['id'] !== $current->reference)
                || ($transaction['type'] ?? null) !== 'SALE'
                || (string)($transaction['amount'] ?? '') !== PaymentMoney::fromDecimal((string)$current->amount, (string)$current->currency)->minor
                || ($transaction['currency'] ?? null) !== $current->currency) {
                throw new Exception('The Global Payments transaction owner, amount or currency could not be verified.');
            }

            if (!in_array($transaction['status'] ?? null, ['CAPTURED', 'FUNDED'], true)) {
                throw new Exception('Global Payments has not confirmed a captured payment.');
            }

            $current->reference = (string)$transaction['id'];
            $current->response = $transaction;
            $current->status = PaymentModel::STATUS_SUCCEEDED;
            $current->message = null;

            if (!Formie::$plugin->getPayments()->savePayment($current)) {
                throw new Exception('Unable to save the verified Global Payments payment.');
            }

            $payment->reference = $current->reference;
            $payment->response = $current->response;
            $payment->status = $current->status;
        } finally {
            $mutex->release($lock);
        }
    }

    protected function getPaymentAccountIdentity(): ?string
    {
        return App::parseEnv($this->appId) ?: null;
    }

    protected function defineRules(): array
    {
        $rules = parent::defineRules();

        $rules[] = [['appId', 'appKey', 'country'], 'required'];
        $rules[] = [['country'], 'validateCountry'];

        return $rules;
    }

    protected function defineClient(): Client
    {
        $useSandbox = App::parseBooleanEnv($this->useSandbox);

        return Craft::createGuzzleClient([
            'base_uri' => $useSandbox ? 'https://apis.sandbox.globalpay.com/ucp/' : 'https://apis.globalpay.com/ucp/',
            'headers' => [
                'Accept' => 'application/json',
                'X-GP-Version' => self::API_VERSION,
            ],
        ]);
    }

    protected function definePaymentFieldSettingsDefaults(): array
    {
        return [
            'amountType' => self::VALUE_TYPE_FIXED,
        ];
    }


    // Private Methods
    // =========================================================================

    private function _processPayment(Submission $submission, PaymentModel $payment, PaymentAttempt $attempt): PaymentDecision
    {
        $tokenId = $this->getPaymentFieldPayload($submission)->string('globalPaymentsTokenId') ?? '';
        $accessToken = '';
        $accountName = '';

        if (!$attempt->hasReceipt()) {
            if (!$tokenId) {
                throw new Exception('Missing `globalPaymentsTokenId` from payload.');
            }

            // Sign in before the payment starts, so a failure here is known not to have charged the card.
            $token = $this->_requestAccessToken();
            $accessToken = $token['token'];
            $accountName = $this->_getAccountName($token);
        }

        $minorAmount = PaymentMoney::fromDecimal((string)$payment->amount, (string)$payment->currency)->minor;

        // Raise a `modifyPayload` event
        $event = new ModifyPaymentPayloadEvent([
            'integration' => $this,
            'submission' => $submission,
            'payload' => [
                'account_name' => $accountName,
                'channel' => 'CNP',
                'type' => 'SALE',
                'capture_mode' => 'AUTO',
                'amount' => $minorAmount,
                'currency' => $payment->currency,
                'reference' => $attempt->merchantReference(),
                'country' => $this->_getCountry(),
                'payment_method' => [
                    'entry_mode' => 'ECOM',
                    'id' => $tokenId,
                ],
            ],
        ]);
        $this->trigger(self::EVENT_MODIFY_PAYLOAD, $event);

        $transaction = $attempt->request($event->payload, function(string $key) use ($event, $accessToken): array {
            $response = $this->getClient()->request('POST', 'transactions', [
                'http_errors' => false,
                'headers' => [
                    'Authorization' => 'Bearer ' . $accessToken,
                    'X-GP-Idempotency' => $key,
                ],
                'json' => $event->payload,
            ]);
            $statusCode = $response->getStatusCode();

            // Other errors, such as a timeout or a duplicate request, don't say whether the card was charged.
            if ($statusCode >= 500 || in_array($statusCode, [408, 409, 429], true)) {
                throw new Exception("Global Payments returned a {$statusCode} response.");
            }

            return $this->_decode($response);
        }, static fn(array $transaction) => $transaction['id'] ?? null);

        if (!empty($transaction['error_code'])) {
            $attempt->reject('Transaction failed: ' . ($transaction['detailed_error_description'] ?? $transaction['error_code']));
        }

        $resultCode = $transaction['action']['result_code'] ?? null;

        if ($resultCode === 'DECLINED') {
            $attempt->reject('Transaction declined: ' . ($transaction['payment_method']['message'] ?? 'Unknown'));
        }

        if ($resultCode !== 'SUCCESS'
            || ($transaction['status'] ?? null) !== 'CAPTURED'
            || empty($transaction['id'])
            || (isset($transaction['amount']) && (string)$transaction['amount'] !== (string)($event->payload['amount'] ?? ''))
            || (isset($transaction['currency']) && $transaction['currency'] !== $payment->currency)) {
            throw new Exception('Global Payments has not confirmed the payment.');
        }

        $payment->reference = (string)$transaction['id'];
        $payment->status = PaymentModel::STATUS_SUCCEEDED;
        $payment->response = $transaction;

        $attempt->save();

        return PaymentDecision::succeeded($this->handle, $payment->reference);
    }

    private function _requestAccessToken(array $params = []): array
    {
        $nonce = StringHelper::UUID();

        $token = $this->_decode($this->getClient()->request('POST', 'accesstoken', [
            'json' => $params + [
                'app_id' => App::parseEnv($this->appId),
                'nonce' => $nonce,
                'secret' => hash('sha512', $nonce . App::parseEnv($this->appKey)),
                'grant_type' => 'client_credentials',
            ],
        ]));

        if (empty($token['token'])) {
            throw new Exception('Global Payments did not return an access token.');
        }

        return $token;
    }

    private function _getAccountName(array $token): string
    {
        if ($accountName = App::parseEnv($this->accountName)) {
            return $accountName;
        }

        // Apps can have accounts for other things, such as tokenizing cards. Only these take payments.
        foreach ($token['scope']['accounts'] ?? [] as $account) {
            if (str_starts_with((string)($account['id'] ?? ''), 'TRA_') && !empty($account['name'])) {
                return $account['name'];
            }
        }

        throw new Exception('No transaction processing account was found for this Global Payments app.');
    }

    private function _getAccount(): array
    {
        return [
            'appId' => $this->appId,
            'appKey' => $this->appKey,
            'useSandbox' => $this->useSandbox,
        ];
    }

    private function _getCountry(): string
    {
        return strtoupper(trim((string)App::parseEnv($this->country)));
    }

    private function _decode(ResponseInterface $response): array
    {
        $data = Json::decodeIfJson((string)$response->getBody());

        return is_array($data) ? $data : [];
    }
}
