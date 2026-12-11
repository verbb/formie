<?php
namespace verbb\formie\integrations\emailmarketing;

use verbb\formie\attributes\FormIntegrationSetting;
use verbb\formie\attributes\Sensitive;
use verbb\formie\base\EmailMarketing;
use verbb\formie\base\FormInterface;
use verbb\formie\base\Integration;
use verbb\formie\elements\Submission;
use verbb\formie\helpers\ArrayHelper;
use verbb\formie\helpers\SchemaHelper;
use verbb\formie\models\IntegrationCollection;
use verbb\formie\models\IntegrationConfig;
use verbb\formie\models\IntegrationField;
use verbb\formie\models\IntegrationResult;

use Craft;
use craft\helpers\App;
use craft\helpers\Json;

use Throwable;

use GuzzleHttp\Client;

class Flodesk extends EmailMarketing
{
    // Constants
    // =========================================================================

    // Flodesk's custom fields share the mapping with its standard fields, so they're kept apart by this prefix.
    private const CUSTOM_FIELD_PREFIX = 'custom:';


    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return 'Flodesk';
    }


    // Properties
    // =========================================================================

    #[Sensitive]
    public ?string $apiKey = null;

    #[FormIntegrationSetting]
    public bool $useDoubleOptIn = false;


    // Public Methods
    // =========================================================================

    public function getDescription(): string
    {
        return Craft::t('formie', 'Sign up users to your {name} lists to grow your audience for campaigns.', ['name' => static::displayName()]);
    }

    public function fetchConfig(): IntegrationConfig
    {
        $settings = [];

        try {
            $segments = $this->_getSegments();
            $customFields = $this->request('GET', 'custom-fields/all');
            $fields = $this->_getFields(is_array($customFields) ? $customFields : []);

            foreach ($segments as $segment) {
                $settings['lists'][] = new IntegrationCollection([
                    'id' => (string)$segment['id'],
                    'name' => (string)($segment['name'] ?? $segment['id']),
                    'fields' => $fields,
                ]);
            }
        } catch (Throwable $e) {
            Integration::apiError($this, $e);
        }

        return new IntegrationConfig($settings);
    }

    public function fetchConnection(): bool
    {
        try {
            // Flodesk has no account endpoint for API keys, so the cheapest authenticated read stands in for one.
            $this->request('GET', 'segments', ['query' => ['per_page' => 1]]);
        } catch (Throwable $e) {
            Integration::apiError($this, $e);

            return false;
        }

        return true;
    }


    // Protected Methods
    // =========================================================================

    protected function executePayload(Submission $submission): IntegrationResult
    {
        $this->beginPayloadDelivery($submission);

        try {
            $fieldValues = $this->getFieldMappingValues($submission, $this->fieldMapping);

            $payload = [
                'email' => ArrayHelper::remove($fieldValues, 'email'),
                'segment_ids' => [(string)$this->listId],
            ];

            foreach (['first_name', 'last_name'] as $handle) {
                $value = ArrayHelper::remove($fieldValues, $handle);

                if ($value !== null && $value !== '') {
                    $payload[$handle] = $value;
                }
            }

            $customFields = [];

            foreach ($fieldValues as $handle => $value) {
                if (str_starts_with((string)$handle, self::CUSTOM_FIELD_PREFIX)) {
                    $customFields[substr((string)$handle, strlen(self::CUSTOM_FIELD_PREFIX))] = $value;
                }
            }

            if ($customFields) {
                $payload['custom_fields'] = $customFields;
            }

            // Flodesk only applies double opt-in when it creates the subscriber.
            if ($this->useDoubleOptIn) {
                $payload['double_optin'] = true;
            }

            $response = $this->deliverPayload($submission, 'subscribers', $payload);

            if ($response === false) {
                return $this->resultForPayload(true);
            }

            $subscriberId = $response['id'] ?? '';

            if (!$subscriberId) {
                Integration::error($this, Craft::t('formie', 'API error: “{response}”. Sent payload {payload}', [
                    'response' => Json::encode($response),
                    'payload' => Json::encode($payload),
                ]), true);

                return $this->resultForPayload(false);
            }
        } catch (Throwable $e) {
            Integration::apiError($this, $e);

            return $this->resultForPayload(false);
        }

        return $this->resultForPayload(true);
    }

    protected function defineRules(): array
    {
        $rules = parent::defineRules();

        $rules[] = [['apiKey'], 'required'];

        return $rules;
    }

    protected function defineClient(): Client
    {
        return Craft::createGuzzleClient([
            'base_uri' => 'https://api.flodesk.com/v1/',
            'auth' => [App::parseEnv($this->apiKey), ''],
            'headers' => [
                'User-Agent' => 'Formie for Craft CMS',
            ],
        ]);
    }

    protected function defineFormSettingsSchema(FormInterface $form): array
    {
        $schema = parent::defineFormSettingsSchema($form);

        $schema[] = SchemaHelper::lightswitchField([
            'label' => Craft::t('formie', 'Use Double Opt in'),
            'instructions' => Craft::t('formie', 'Whether to use double opt-in, which will send the user a confirmation email before they‘re added to the list.'),
            'name' => 'useDoubleOptIn',
        ]);

        return $schema;
    }


    // Private Methods
    // =========================================================================

    private function _getSegments(): array
    {
        $segments = [];
        $page = 1;

        // Segments are paged, at most 100 at a time.
        do {
            $response = $this->request('GET', 'segments', ['query' => ['page' => $page, 'per_page' => 100]]);
            $segments = array_merge($segments, $response['data'] ?? []);
            $totalPages = (int)($response['meta']['total_pages'] ?? 1);
            $page++;
        } while ($page <= $totalPages && $page <= 50);

        return $segments;
    }

    private function _getFields(array $customFields): array
    {
        $fields = [
            new IntegrationField([
                'handle' => 'email',
                'name' => Craft::t('formie', 'Email'),
                'required' => true,
            ]),
            new IntegrationField([
                'handle' => 'first_name',
                'name' => Craft::t('formie', 'First Name'),
            ]),
            new IntegrationField([
                'handle' => 'last_name',
                'name' => Craft::t('formie', 'Last Name'),
            ]),
        ];

        foreach ($customFields as $field) {
            if (!is_array($field) || !isset($field['key'])) {
                continue;
            }

            $fields[] = new IntegrationField([
                'handle' => self::CUSTOM_FIELD_PREFIX . $field['key'],
                'name' => (string)($field['label'] ?? $field['key']),
                'type' => IntegrationField::TYPE_STRING,
            ]);
        }

        return $fields;
    }
}
