<?php
namespace verbb\formie\base;

use verbb\formie\Formie;
use verbb\formie\base\Integration;
use verbb\formie\elements\Submission;
use verbb\formie\fields\Calculations;
use verbb\formie\events\ModifyPaymentCurrencyOptionsEvent;
use verbb\formie\events\PaymentIntegrationProcessEvent;
use verbb\formie\events\PaymentCallbackEvent;
use verbb\formie\events\PaymentWebhookEvent;
use verbb\formie\fields\Payment as PaymentField;
use verbb\formie\helpers\ArrayHelper;
use verbb\formie\helpers\Html;
use verbb\formie\helpers\StringHelper;
use verbb\formie\helpers\Variables;
use verbb\formie\models\HtmlTag;
use verbb\formie\models\IntegrationField;
use verbb\formie\models\Notification;
use verbb\formie\models\Payment as PaymentModel;

use Craft;
use craft\helpers\Json;
use craft\helpers\Template;
use craft\helpers\UrlHelper;

use yii\base\Event;
use yii\web\BadRequestHttpException;
use yii\web\Response;

use Throwable;

use Twig\Markup;

use Money\Currencies\ISOCurrencies;

abstract class Payment extends Integration
{
    // Constants
    // =========================================================================

    public const EVENT_BEFORE_PROCESS_PAYMENT = 'beforeProcessPayment';
    public const EVENT_AFTER_PROCESS_PAYMENT = 'afterProcessPayment';
    public const EVENT_BEFORE_PROCESS_WEBHOOK = 'beforeProcessWebhook';
    public const EVENT_AFTER_PROCESS_WEBHOOK = 'afterProcessWebhook';
    public const EVENT_BEFORE_PROCESS_CALLBACK = 'beforeProcessCallback';
    public const EVENT_AFTER_PROCESS_CALLBACK = 'afterProcessCallback';
    public const EVENT_MODIFY_CURRENCY_OPTIONS = 'modifyCurrencyOptions';

    public const PAYMENT_TYPE_SINGLE = 'single';
    public const PAYMENT_TYPE_SUBSCRIPTION = 'subscription';

    public const VALUE_TYPE_FIXED = 'fixed';
    public const VALUE_TYPE_DYNAMIC = 'dynamic';

    // Currency symbols stripped from dynamic amounts
    private const CURRENCY_SYMBOLS = ['$', '€', '£', '¥', '₣', '₹', '₻', '₽', '₾', '₺', '₼', '₸', '฿', '원', '₫', '₱', '₳', '₵'];


    // Static Methods
    // =========================================================================

    public static function typeName(): string
    {
        return Craft::t('formie', 'Payments');
    }

    public static function supportsPayloadSending(): bool
    {
        return false;
    }

    public static function hasFormSettings(): bool
    {
        return false;
    }

    public function supportsWebhooks(): bool
    {
        return false;
    }

    public function supportsCallbacks(): bool
    {
        return false;
    }

    public static function getCurrencyOptions(): array
    {
        $currencies = [];

        foreach (new ISOCurrencies() as $currency) {
            $currencies[] = ['label' => $currency->getCode(), 'value' => $currency->getCode()];
        }

        usort($currencies, function($a, $b) {
            return $a['label'] <=> $b['label'];
        });

        // Raise a `modifyCurrencyOptions` event
        $event = new ModifyPaymentCurrencyOptionsEvent([
            'currencies' => $currencies,
        ]);
        Event::trigger(static::class, self::EVENT_MODIFY_CURRENCY_OPTIONS, $event);

        return $event->currencies;
    }


    // Properties
    // =========================================================================

    public ?bool $throwApiError = false;

    private ?PaymentField $_field = null;


    // Public Methods
    // =========================================================================

    public function getType(): string
    {
        return self::TYPE_PAYMENT;
    }

    public function getCategory(): string
    {
        return self::CATEGORY_PAYMENTS;
    }

    public function getCpEditUrl(): ?string
    {
        return UrlHelper::cpUrl('formie/settings/payments/edit/' . $this->id);
    }

    public function getIconUrl(): string
    {
        $handle = $this->getIntegrationHandle();

        return Craft::$app->getAssetManager()->getPublishedUrl('@verbb/formie/web/assets/cp/dist/', true, "img/payments/{$handle}.svg");
    }

    public function getSettingsHtml(): ?string
    {
        $handle = $this->getIntegrationHandle();
        $variables = $this->getSettingsHtmlVariables();

        return Craft::$app->getView()->renderTemplate("formie/integrations/payments/{$handle}/_plugin-settings", $variables);
    }

    public function getEmailHtml(Submission $submission, Notification $notification, mixed $value, PaymentField $field, ?array $renderOptions = null): Markup
    {
        $handle = $this->getIntegrationHandle();

        $inputOptions = array_merge($field->getEmailOptions($submission, $notification, $value, $renderOptions), [
            'field' => $field,
            'integration' => $this,
        ]);

        return Template::raw($notification->renderTemplate("integrations/payments/{$handle}/field", $inputOptions));
    }

    public function getSubmissionSummaryHtml(Submission $submission, ?PaymentField $field = null): ?string
    {
        $handle = $this->getIntegrationHandle();

        // Only show if there's payments for a submission
        $payments = $submission->getPayments();
        $subscriptions = $submission->getSubscriptions();

        if ($field) {
            $payments = array_values(array_filter($payments, fn($payment) => (int)$payment->fieldId === (int)$field->id));
            $subscriptions = array_values(array_filter($subscriptions, fn($subscription) => (int)$subscription->fieldId === (int)$field->id));
        }

        if (!$payments && !$subscriptions) {
            return null;
        }

        $user = Craft::$app->getUser()->getIdentity();
        $canManagePayments = Craft::$app->getRequest()->getIsCpRequest()
            && $user
            && Craft::$app->getElements()->canSave($submission, $user);

        return $submission->getForm()->renderTemplate("integrations/payments/{$handle}/submission-summary", [
            'integration' => $this,
            'form' => $submission,
            'payments' => $payments,
            'subscriptions' => $subscriptions,
            'canManagePayments' => $canManagePayments,
        ]);
    }

    public function getFrontEndHtml(FieldInterface $field, array $renderOptions = []): string
    {
        $handle = $this->getIntegrationHandle();
        $variables = $this->getFrontEndHtmlVariables();

        if (!$this->hasValidSettings()) {
            return '';
        }

        $this->setField($field);

        $variables['field'] = $field;
        $variables['renderOptions'] = $renderOptions;

        return $field->getForm()->renderTemplate("integrations/payments/{$handle}/field", $variables);
    }

    public function getFrontEndHtmlVariables(): array
    {
        return [];
    }

    public function getRedirectUri(): string
    {
        if (Craft::$app->getConfig()->getGeneral()->headlessMode) {
            $url = UrlHelper::actionUrl('formie/payment-webhooks/process-webhook', ['handle' => $this->handle]);
        } else {
            $url = UrlHelper::siteUrl('formie/payment-webhooks/process-webhook', ['handle' => $this->handle]);
        }

        // Never use the dev proxy here. It can only redirect, and providers either don't follow a redirect or drop
        // the signed POST body when they do, so a proxied webhook never arrives.
        return $url;
    }

    public function getGqlHandle(): string
    {
        return StringHelper::toCamelCase($this->handle . 'Payment');
    }

    public function getAmount(Submission $submission): float
    {
        $amount = 0;
        $amountType = $this->getFieldSetting('amountType');
        $amountFixed = $this->getFieldSetting('amountFixed');
        $amountVariable = $this->getFieldSetting('amountVariable');

        if ($amountType === Payment::VALUE_TYPE_FIXED) {
            $amount = $amountFixed;
        } elseif ($amountType === Payment::VALUE_TYPE_DYNAMIC) {
            if ($calculationsField = $this->_getAmountCalculationsField($submission)) {
                // A Calculations field is worked out in the browser, so charge the server's answer, not the posted one
                return $this->_getVerifiedCalculatedAmount($submission, $calculationsField)
                    ?? $this->_getNumericAmount($calculationsField->getServerValue($submission), $calculationsField)
                    ?? 0.0;
            }

            // Payment calculations should always use the submitted/raw field value, not the
            // formatted variable output (which can be an option label for choice fields).
            $amount = Variables::getParsedValue($amountVariable, $submission, $submission->getForm(), null, false, true);

            // Just in case there's a currency symbol in the value
            $amount = str_replace(self::CURRENCY_SYMBOLS, '', $amount);
        }

        return (float)$amount;
    }

    /**
     * Checks a Calculations field used for the amount against the server's answer, so a changed total is refused.
     */
    public function verifyCalculatedAmount(Submission $submission): bool
    {
        $calculationsField = $this->_getAmountCalculationsField($submission);

        if (!$calculationsField) {
            return true;
        }

        if ($this->_getVerifiedCalculatedAmount($submission, $calculationsField) === null) {
            Integration::error($this, 'Payment amount for “' . $this->_getAmountFieldPath() . '” does not match the calculated total.');

            $this->addFieldError($submission, Craft::t('formie', 'The payment amount doesn’t match the calculated total.'));

            return false;
        }

        return true;
    }

    public function getCurrency(Submission $submission): ?string
    {
        $currencyType = $this->getFieldSetting('currencyType');
        $currencyFixed = $this->getFieldSetting('currencyFixed');
        $currencyVariable = $this->getFieldSetting('currencyVariable');

        if ($currencyType === Payment::VALUE_TYPE_FIXED) {
            return (string)$currencyFixed;
        } elseif ($currencyType === Payment::VALUE_TYPE_DYNAMIC) {
            return (string)Variables::getParsedValue($currencyVariable, $submission, $submission->getForm(), null, false, true);
        }

        return null;
    }

    public function processWebhooks(): Response
    {
        $response = null;

        // Fire a 'beforeProcessWebhook' event
        if ($this->hasEventHandlers(self::EVENT_BEFORE_PROCESS_WEBHOOK)) {
            $this->trigger(self::EVENT_BEFORE_PROCESS_WEBHOOK, new PaymentWebhookEvent([
                'integration' => $this,
            ]));
        }

        try {
            if ($this->supportsWebhooks()) {
                $response = $this->processWebhook();
            } else {
                throw new BadRequestHttpException('Integration does not support webhooks.');
            }
        } catch (Throwable $e) {
            Integration::error($this, Craft::t('formie', 'Exception while processing webhook: “{message}” {file}:{line}. Trace: “{trace}”.', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]));

            $response = Craft::$app->getResponse();
            $response->setStatusCodeByException($e);
        }

        // Fire a 'afterProcessWebhook' event
        if ($this->hasEventHandlers(self::EVENT_AFTER_PROCESS_WEBHOOK)) {
            $this->trigger(self::EVENT_AFTER_PROCESS_WEBHOOK, new PaymentWebhookEvent([
                'integration' => $this,
                'response' => $response,
            ]));
        }

        return $response;
    }

    public function processCallbacks(): Response
    {
        $response = null;

        // Fire a 'beforeProcessCallback' event
        if ($this->hasEventHandlers(self::EVENT_BEFORE_PROCESS_CALLBACK)) {
            $this->trigger(self::EVENT_BEFORE_PROCESS_CALLBACK, new PaymentCallbackEvent([
                'integration' => $this,
            ]));
        }

        try {
            if ($this->supportsCallbacks()) {
                $response = $this->processCallback();
            } else {
                throw new BadRequestHttpException('Integration does not support callbacks.');
            }
        } catch (Throwable $e) {
            Integration::error($this, Craft::t('formie', 'Exception while processing webhook: “{message}” {file}:{line}. Trace: “{trace}”.', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]));

            $response = Craft::$app->getResponse();
            $response->setStatusCodeByException($e);
        }

        // Fire a 'afterProcessCallback' event
        if ($this->hasEventHandlers(self::EVENT_BEFORE_PROCESS_CALLBACK)) {
            $this->trigger(self::EVENT_BEFORE_PROCESS_CALLBACK, new PaymentCallbackEvent([
                'integration' => $this,
                'response' => $response,
            ]));
        }

        return $response;
    }

    public function getTransaction(PaymentModel $payment): void
    {

    }

    public function getTransactionStatus(PaymentModel $payment): void
    {

    }

    public function getField(): ?PaymentField
    {
        return $this->_field;
    }

    public function setField(?PaymentField $value): void
    {
        $this->_field = $value;
    }

    public function getFieldSetting(string $setting, mixed $default = null): mixed
    {
        if ($field = $this->getField()) {
            $providerSettings = $field->providerSettings[$this->handle] ?? [];

            return ArrayHelper::getValue($providerSettings, $setting, $default) ?: $default;
        }

        return $default;
    }

    public function modifyFieldSettings(array $settings): array
    {
        return $settings;
    }

    public function defineHtmlTag(string $key, array $context = []): ?HtmlTag
    {
        return null;
    }


    // Protected Methods
    // =========================================================================

    protected function getIntegrationHandle(): string
    {
        return StringHelper::toKebabCase(static::className());
    }

    protected function getPaymentFieldValue(Submission $submission): array
    {
        if ($field = $this->getField()) {
            // Find the field in the submission. Take note to check for nested fields. The format will be either `fieldHandle` or `group[fieldHandle]
            $fieldHandle = Html::getInputNameAttribute($field->getFullHandle());

            // Lookup the field value, ensuring we return an array with what we need.
            return $this->getMappedFieldValue($fieldHandle, $submission, new IntegrationField([
                'type' => IntegrationField::TYPE_ARRAY,
            ]));
        }

        return [];
    }

    protected function addFieldError(Submission $submission, string $message): void
    {
        if ($field = $this->getField()) {
            $handle = [];

            if ($parentField = $field->getParentField()) {
                $handle[] = $parentField->handle . '[0]';
            }

            $handle[] = $field->handle;

            $submission->addError(implode('.', $handle), $message);
        }
    }

    protected function beforeProcessPayment(Submission $submission): bool
    {
        $event = new PaymentIntegrationProcessEvent([
            'submission' => $submission,
            'integration' => $this,
        ]);
        $this->trigger(self::EVENT_BEFORE_PROCESS_PAYMENT, $event);

        if (!$event->isValid) {
            Integration::info($this, 'Payment processing cancelled by event hook.');
        }

        return $event->isValid;
    }

    protected function afterProcessPayment(Submission $submission, bool $result): bool
    {
        $event = new PaymentIntegrationProcessEvent([
            'submission' => $submission,
            'result' => $result,
            'integration' => $this,
        ]);
        $this->trigger(self::EVENT_AFTER_PROCESS_PAYMENT, $event);

        if (!$event->isValid) {
            Integration::info($this, 'Payment processing marked as invalid by event hook.');
        }

        return $event->isValid;
    }

    // Private Methods
    // =========================================================================

    private function _getAmountFieldPath(): ?string
    {
        $amountVariable = trim((string)$this->getFieldSetting('amountVariable'));

        if (preg_match('/^\{field[:.]([a-zA-Z0-9_.]+)\}$/', $amountVariable, $matches)) {
            return $matches[1];
        }

        return null;
    }

    private function _getAmountCalculationsField(Submission $submission): ?Calculations
    {
        // Sites that change Calculations totals in the browser can turn the server check off
        if ($this->getFieldSetting('amountType') !== self::VALUE_TYPE_DYNAMIC || !Formie::$plugin->getSettings()->verifyCalculatedPaymentAmounts) {
            return null;
        }

        $fieldPath = $this->_getAmountFieldPath();
        $form = $submission->getForm();

        if (!$fieldPath || !$form) {
            return null;
        }

        // Follow nested handles such as `group.total`
        $handles = explode('.', $fieldPath);
        $field = $form->getFieldByHandle(array_shift($handles));

        foreach ($handles as $handle) {
            $field = $field instanceof NestedField ? $field->getFieldByHandle($handle) : null;
        }

        // Formulas the server can't work out the same way as the script keep the browser's answer
        return $field instanceof Calculations && $field->canVerifyServerValue($submission) ? $field : null;
    }

    /**
     * Returns the server's answer that matches the posted total, or null when none does.
     */
    private function _getVerifiedCalculatedAmount(Submission $submission, Calculations $field): ?float
    {
        $posted = $this->_getNumericAmount($submission->getFieldValue($this->_getAmountFieldPath() ?? ''), $field);

        if ($posted === null) {
            return null;
        }

        // A field hidden by conditions is cleared on the server, but the browser still reads what's left in its input.
        // Accept the answer with those fields empty or at their default, as the browser could show either.
        $hiddenFields = [];

        foreach ($field->getFormulaFields($submission) as $fieldPath => $formulaField) {
            if ($formulaField && $formulaField->isConditionallyHidden($submission)) {
                $hiddenFields[$fieldPath] = $formulaField;
            }
        }

        $variants = [[]];

        if ($hiddenFields) {
            $variants[] = array_map(fn() => null, $hiddenFields);
            $variants[] = array_map(fn($hiddenField) => $hiddenField->defaultValue, $hiddenFields);
        }

        // Rounded totals can differ from the browser's by one unit of the last decimal place
        $tolerance = $field->formatting === 'number' ? (10 ** -($field->decimals ?: 0)) + 0.000001 : 0.005;

        foreach ($variants as $overrides) {
            $expected = $this->_getNumericAmount($field->getServerValue($submission, 0, $overrides), $field);

            if ($expected !== null && abs($expected - $posted) <= $tolerance) {
                return $expected;
            }
        }

        return null;
    }

    private function _getNumericAmount(mixed $value, Calculations $field): ?float
    {
        if (!is_scalar($value)) {
            return null;
        }

        $value = trim((string)$value);

        // Formatted totals include the field's prefix and suffix, and may include a currency symbol
        if ($field->prefix !== '' && str_starts_with($value, $field->prefix)) {
            $value = substr($value, strlen($field->prefix));
        }

        if ($field->suffix !== '' && str_ends_with($value, $field->suffix)) {
            $value = substr($value, 0, -strlen($field->suffix));
        }

        $value = trim(str_replace(self::CURRENCY_SYMBOLS, '', $value));

        return is_numeric($value) ? (float)$value : null;
    }
}
