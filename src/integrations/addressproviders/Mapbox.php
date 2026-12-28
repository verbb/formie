<?php
namespace verbb\formie\integrations\addressproviders;

use verbb\formie\attributes\Sensitive;
use verbb\formie\base\AddressProvider;
use verbb\formie\models\BrowserModule;
use verbb\formie\models\BrowserModuleContext;

use Craft;
use craft\helpers\App;

class Mapbox extends AddressProvider
{
    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return 'Mapbox';
    }


    // Properties
    // =========================================================================

    #[Sensitive]
    public ?string $accessToken = null;

    public ?string $countries = null;
    public ?string $language = null;


    // Public Methods
    // =========================================================================

    public function getDescription(): string
    {
        return Craft::t('formie', 'Use {link} to suggest addresses for Address fields as visitors type.', ['link' => '[Mapbox](https://www.mapbox.com/search-service)']);
    }

    public function getBrowserModule(BrowserModuleContext $context): ?BrowserModule
    {
        if (!$this->hasValidSettings()) {
            return null;
        }

        return new BrowserModule([
            'moduleId' => 'formie:mapbox',
            'surfaces' => [BrowserModule::SURFACE_SERVER_RENDERED, BrowserModule::SURFACE_CLIENT_RENDERED, BrowserModule::SURFACE_CP_EDIT],
            'config' => array_filter([
                'accessToken' => $this->_getAccessToken(),
                'country' => $this->_getCountries(),
                'language' => strtolower(trim((string)App::parseEnv($this->language))),
            ]),
        ]);
    }

    public function hasValidSettings(): bool
    {
        return $this->_isPublicToken($this->_getAccessToken());
    }

    public function validateAccessToken(string $attribute): void
    {
        $token = $this->_getAccessToken();

        // The token is sent to visitors' browsers, so a secret token would give them its scopes.
        if ($token !== '' && !$this->_isPublicToken($token)) {
            $this->addError($attribute, Craft::t('formie', 'Only a public {name} access token, starting with {prefix}, can be used.', [
                'name' => static::displayName(),
                'prefix' => '`pk.`',
            ]));
        }
    }


    // Protected Methods
    // =========================================================================

    protected function defineRules(): array
    {
        $rules = parent::defineRules();

        $rules[] = [['accessToken'], 'required'];
        $rules[] = [['accessToken'], 'validateAccessToken'];

        return $rules;
    }


    // Private Methods
    // =========================================================================

    private function _getAccessToken(): string
    {
        return trim((string)App::parseEnv($this->accessToken));
    }

    private function _isPublicToken(string $token): bool
    {
        return str_starts_with($token, 'pk.');
    }

    private function _getCountries(): string
    {
        $countries = preg_split('/[\s,]+/', strtolower((string)App::parseEnv($this->countries)), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        // Mapbox takes ISO 3166 alpha-2 codes.
        return implode(',', array_filter($countries, fn($code) => preg_match('/^[a-z]{2}$/', $code)));
    }
}
