<?php
namespace verbb\formie\integrations\captchas;

use verbb\formie\attributes\Sensitive;
use verbb\formie\base\Captcha;
use verbb\formie\base\FormInterface;
use verbb\formie\elements\Form;
use verbb\formie\elements\Submission;
use verbb\formie\models\BrowserModule;
use verbb\formie\models\BrowserModuleContext;
use verbb\formie\models\FieldLayoutPage;

use Craft;
use craft\helpers\App;
use craft\helpers\Html;
use craft\helpers\Json;

class Turnstile extends Captcha
{
    // Properties
    // =========================================================================

    public ?string $handle = 'turnstile';

    #[Sensitive]
    public ?string $secretKey = null;

    public ?string $siteKey = null;
    public string $scriptLoadingMethod = 'asyncDefer';
    public string $theme = 'auto';
    public string $size = 'normal';
    public string $appearance = 'always';
    public string $execution = '';


    // Public Methods
    // =========================================================================

    public function getName(): string
    {
        return 'Cloudflare Turnstile';
    }

    public function getDescription(): string
    {
        return Craft::t('formie', 'Cloudflare Turnstile is a free, privacy-first CAPTCHA alternative that protects your forms from spam and abuse. Find out more via [Cloudflare Turnstile](https://www.cloudflare.com/products/turnstile/).');
    }

    public function getSettingsHtml(): ?string
    {
        $variables = $this->getSettingsHtmlVariables();

        return Craft::$app->getView()->renderTemplate('formie/integrations/captchas/turnstile/_plugin-settings', $variables);
    }

    public function renderHtml(Form $form, ?FieldLayoutPage $page = null): string
    {
        return Html::tag('div', null, [
            'class' => 'formie-captcha formie-turnstile-placeholder',
            'data-turnstile-placeholder' => true,
        ]);
    }

    public function getBrowserModule(BrowserModuleContext $context): ?BrowserModule
    {
        if (!$context->form) {
            return null;
        }

        return new BrowserModule([
            'moduleId' => 'formie:turnstile',
            'surfaces' => [BrowserModule::SURFACE_SERVER_RENDERED, BrowserModule::SURFACE_CLIENT_RENDERED],
            'config' => [
                'handle' => $this->handle,
                'placeholderSelector' => '[data-turnstile-placeholder]',
                'siteKey' => App::parseEnv($this->siteKey),
                'formId' => $context->form->getRenderId(),
                'loadingMethod' => $this->scriptLoadingMethod,
                'theme' => $this->theme,
                'size' => $this->size,
                'appearance' => $this->appearance,
                'execution' => $this->_getExecutionSetting(),
            ],
        ]);
    }

    public function getGqlVariables(Form $form, ?FieldLayoutPage $page = null): array
    {
        return [
            'formId' => $form->getRenderId(),
            'sessionKey' => 'siteKey',
            'value' => App::parseEnv($this->siteKey),
        ];
    }

    public function requiresClientToken(): bool
    {
        return true;
    }

    public function validateSubmission(Submission $submission): bool
    {
        $responseToken = $this->getCaptchaValue($submission, 'cf-turnstile-response');

        if (!$responseToken) {
            return false;
        }

        $response = $this->request('POST', 'https://challenges.cloudflare.com/turnstile/v0/siteverify', [
            'json' => [
                'secret' => App::parseEnv($this->secretKey),
                'response' => $responseToken,
                'remoteip' => Craft::$app->getRequest()->getRemoteIP(),
            ],
        ]);

        $success = $response['success'] ?? false;

        if (!$success) {
            $this->spamReason = Json::encode($response);
        }

        return $success;
    }

    public function hasValidSettings(): bool
    {
        return $this->siteKey && $this->secretKey;
    }

    public function allowedGqlSettings(): array
    {
        return [
            'siteKey' => $this->siteKey,
            'scriptLoadingMethod' => $this->scriptLoadingMethod,
            'theme' => $this->theme,
            'size' => $this->size,
            'appearance' => $this->appearance,
            'execution' => $this->_getExecutionSetting(),
        ];
    }


    // Protected Methods
    // =========================================================================

    protected function defineFormSettingsSchema(FormInterface $form): array
    {
        if (!$this->hasValidSettings()) {
            return [
                $this->getMissingSettingsWarningSchema('Cloudflare Turnstile', 'turnstile'),
            ];
        }

        return parent::defineFormSettingsSchema($form);
    }


    // Private Methods
    // =========================================================================

    private function _getExecutionSetting(): string
    {
        if ($this->execution) {
            return $this->execution;
        }

        return $this->appearance === 'execute' ? 'execute' : 'render';
    }
}
