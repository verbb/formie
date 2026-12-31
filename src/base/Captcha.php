<?php
namespace verbb\formie\base;

use verbb\formie\Formie;
use verbb\formie\attributes\FormIntegrationSetting;
use verbb\formie\elements\Form;
use verbb\formie\elements\Submission;
use verbb\formie\events\CaptchaValidateSubmissionEvent;
use verbb\formie\helpers\DeliveryDiagnostics;
use verbb\formie\helpers\SchemaHelper;
use verbb\formie\helpers\StringHelper;
use verbb\formie\models\BrowserModule;
use verbb\formie\models\BrowserModuleContext;
use verbb\formie\models\FieldLayoutPage;

use Craft;
use craft\helpers\UrlHelper;

use Closure;
use Throwable;

abstract class Captcha extends Integration
{
    // Static Methods
    // =========================================================================

    public static function typeName(): string
    {
        return Craft::t('formie', 'Captchas');
    }

    public static function supportsConnection(): bool
    {
        return false;
    }

    public static function supportsPayloadSending(): bool
    {
        return false;
    }


    // Constants
    // =========================================================================

    public const EVENT_BEFORE_VALIDATE_SUBMISSION = 'beforeValidateSubmission';
    public const EVENT_AFTER_VALIDATE_SUBMISSION = 'afterValidateSubmission';


    // Properties
    // =========================================================================

    #[FormIntegrationSetting]
    public bool $showAllPages = false;

    public ?string $spamReason = null;
    public ?bool $saveSpam = null;
    public bool $validationErrored = false;


    // Public Methods
    // =========================================================================

    public function request(string $method, string $uri, array $options = []): mixed
    {
        // CAPTCHA verification uses provider-defined absolute endpoints before a
        // submission exists, rather than a delivery connection's base URI.
        return $this->requestPublicEndpoint($method, $uri, $options);
    }

    public function getType(): string
    {
        return self::TYPE_CAPTCHA;
    }

    public function getCategory(): string
    {
        return self::CATEGORY_CAPTCHAS;
    }

    public function hasStrictValidation(): bool
    {
        return false;
    }

    public function getIconUrl(): string
    {
        $handle = StringHelper::toKebabCase($this->getHandle());

        return Craft::$app->getAssetManager()->getPublishedUrl('@verbb/formie/web/assets/cp/dist/', true, "icons/captchas/{$handle}.svg");
    }

    public function getCpIconPath(): string
    {
        $handle = trim((string)StringHelper::toKebabCase($this->getHandle()));

        return $handle !== '' ? "icons/captchas/{$handle}.svg" : '';
    }

    public function renderHtml(Form $form, ?FieldLayoutPage $page = null): string
    {
        return '';
    }

    public function getBrowserModule(BrowserModuleContext $context): ?BrowserModule
    {
        return null;
    }

    public function getRefreshData(Form $form, ?FieldLayoutPage $page = null): array
    {
        return $this->callLegacyIntegrationMethod('getRefreshJsVariables', Captcha::class, [$form, $page], fn() => $this->defineRefreshData($form, $page), canonicalMethod: 'getRefreshData');
    }

    /** @deprecated Use getRefreshData(). */
    public function getRefreshJsVariables(Form $form, ?FieldLayoutPage $page = null): array
    {
        return $this->callCanonicalIntegrationMethod('getRefreshJsVariables', fn() => $this->getRefreshData($form, $page));
    }

    /** @deprecated Legacy caller API; Formie does not use this hook to build GraphQL mutations. */
    public function getGqlVariables(Form $form, ?FieldLayoutPage $page = null): ?array
    {
        return null;
    }

    public function runValidation(Submission $submission): bool
    {
        $this->validationErrored = false;

        $beforeEvent = new CaptchaValidateSubmissionEvent([
            'submission' => $submission,
            'success' => true,
        ]);
        $this->trigger(self::EVENT_BEFORE_VALIDATE_SUBMISSION, $beforeEvent);

        if ($beforeEvent->isValid === false) {
            return false;
        }

        try {
            $success = $this->validateSubmission($submission);
        } catch (Throwable $e) {
            return $this->handleValidationException($submission, $e);
        }

        $afterEvent = new CaptchaValidateSubmissionEvent([
            'submission' => $submission,
            'success' => $success,
        ]);
        $this->trigger(self::EVENT_AFTER_VALIDATE_SUBMISSION, $afterEvent);

        return $afterEvent->success;
    }

    public function validateSubmission(Submission $submission): bool
    {
        return true;
    }

    /** Whether a caller must supply a token, unlike providers that only check the submitted content. */
    public function requiresClientToken(): bool
    {
        return false;
    }

    public function getGqlHandle(): string
    {
        return StringHelper::toCamelCase($this->handle . 'Captcha');
    }


    // Protected Methods
    // =========================================================================

    protected function isTrustedPublicEndpoint(string $endpoint): bool
    {
        // Match the complete built-in verification URL, never a configurable
        // origin or host suffix. Custom CAPTCHA endpoints keep the public guard.
        return in_array($endpoint, [
            'https://api.friendlycaptcha.com/api/v1/siteverify',
            'https://global.frcapi.com/api/v2/captcha/siteverify',
            'https://hcaptcha.com/siteverify',
            'https://challenges.cloudflare.com/turnstile/v0/siteverify',
            'https://moderate.cleantalk.org/api2.0',
            'https://api.oopspam.com/v1/spamdetection',
            'https://www.captcha.eu/validate',
        ], true);
    }

    protected function defineRefreshData(Form $form, ?FieldLayoutPage $page = null): array
    {
        return [];
    }

    protected function defineFormSettingsSchema(FormInterface $form): array
    {
        return [
            SchemaHelper::lightswitchField([
                'label' => Craft::t('formie', 'Enabled'),
                'instructions' => Craft::t('formie', 'Whether the integration should be enabled.'),
                'name' => 'enabled',
            ]),
            SchemaHelper::lightswitchField([
                'label' => Craft::t('formie', 'Show on All Pages'),
                'instructions' => Craft::t('formie', 'For multi-page forms, choose whether to show the captcha on all pages of the form, or only on the final page of the form.'),
                'name' => 'showAllPages',
            ]),
        ];
    }

    protected function getMissingSettingsWarningSchema(string $providerName, string $settingsTab): array
    {
        $settingsUrl = UrlHelper::cpUrl("formie/spam-protection/captchas/{$settingsTab}");

        if (!Formie::$plugin->getPermissions()->canManageCaptchas(Craft::$app->getUser()->getIdentity())) {
            return [
                '$el' => 'p',
                'attrs' => ['class' => 'warning with-icon'],
                'children' => Craft::t('formie', 'This CAPTCHA provider is not configured. Ask an administrator to configure {name} in Spam Protection.', ['name' => $providerName]),
            ];
        }

        return [
            '$el' => 'p',
            'attrs' => [
                'class' => 'warning with-icon',
            ],
            'children' => [
                Craft::t('formie', 'Please provide the site and secret keys for {name} in ', ['name' => $providerName]),
                [
                    '$el' => 'a',
                    'attrs' => [
                        'href' => $settingsUrl,
                    ],
                    'children' => Craft::t('formie', 'Settings'),
                ],
                '.',
            ],
        ];
    }

    protected function getOrSet(string $key, Closure $callable)
    {
        if ($value = Craft::$app->getSession()->get($key)) {
            return $value;
        }

        $value = $callable($this);

        Craft::$app->getSession()->set($key, $value);

        return $value;
    }

    protected function getCaptchaValue(Submission $submission, string $name): mixed
    {
        $browserValue = $submission->getCaptchaData($name);

        if (is_array($browserValue)) {
            return $browserValue['value'] ?? null;
        }

        // For GQL requests, we set the data on the submission
        $gqlHandle = $this->getGqlHandle();
        $captchaValue = $submission->getCaptchaData($gqlHandle);

        if (is_array($captchaValue)) {
            return $captchaValue['value'] ?? null;
        }

        // Handle the traditional param, as a POST param
        return Craft::$app->getRequest()->getParam($name);
    }

    protected function getValidationErrorMessage(): string
    {
        return Craft::t('formie', 'We couldn’t verify the form security check. Please try again.');
    }

    protected function handleValidationException(Submission $submission, Throwable $e, ?string $message = null): bool
    {
        $this->validationErrored = true;
        $this->spamReason = $message ?: $this->getValidationErrorMessage();

        Formie::error('Captcha validation failed for {captcha}: {message}', [
            'captcha' => static::displayName(),
            'message' => DeliveryDiagnostics::redact(self::getExceptionLogMessage($e), $this->getDiagnosticSecrets()),
        ]);

        $submission->addError('form', $this->spamReason);

        return false;
    }
}
