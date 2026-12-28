<?php
namespace verbb\formie\integrations\crm;

use verbb\formie\attributes\FormIntegrationSetting;
use verbb\formie\attributes\Sensitive;
use verbb\formie\base\Crm;
use verbb\formie\base\FormInterface;
use verbb\formie\base\Integration;
use verbb\formie\elements\Submission;
use verbb\formie\helpers\SchemaHelper;
use verbb\formie\models\IntegrationConfig;
use verbb\formie\models\IntegrationField;
use verbb\formie\models\IntegrationResult;

use Craft;
use craft\helpers\App;
use craft\helpers\Json;

use Throwable;

use GuzzleHttp\Client;

class LeadSquared extends Crm
{
    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return 'LeadSquared';
    }


    // Properties
    // =========================================================================

    #[Sensitive]
    public ?string $accessKey = null;

    #[Sensitive]
    public ?string $secretKey = null;

    public ?string $apiHost = null;

    #[FormIntegrationSetting]
    public bool $mapToLead = false;

    #[FormIntegrationSetting]
    public ?array $leadFieldMapping = null;


    // Public Methods
    // =========================================================================

    public function getDescription(): string
    {
        return Craft::t('formie', 'Manage your {name} customers by providing important information on their conversion on your site.', ['name' => static::displayName()]);
    }

    public function fetchConfig(): IntegrationConfig
    {
        $settings = [];

        try {
            if ($this->mapToLead && $this->settingsContext->dataKey === 'lead') {
                $fields = $this->request('GET', 'LeadManagement.svc/LeadsMetaData.Get');

                $settings['lead'] = $this->_getCustomFields(is_array($fields) ? $fields : []);
            }
        } catch (Throwable $e) {
            Integration::apiError($this, $e);
        }

        return new IntegrationConfig($settings);
    }

    public function fetchConnection(): bool
    {
        try {
            // LeadSquared has no account endpoint, so the lead fields without their options stand in for one.
            $this->request('GET', 'LeadManagement.svc/LeadsMetaData.Get', ['query' => ['excludeOptionSets' => 1]]);
        } catch (Throwable $e) {
            Integration::apiError($this, $e);

            return false;
        }

        return true;
    }

    public function validateApiHost(string $attribute): void
    {
        // The access and secret keys are sent to this host, so it must be one of LeadSquared's own API hosts.
        $url = $this->_getApiBaseUrl();
        $host = parse_url($url, PHP_URL_HOST);

        if (parse_url($url, PHP_URL_SCHEME) !== 'https' || !is_string($host) || !preg_match('/^api(-[a-z0-9]+)?\.leadsquared\.com$/', $host)) {
            $this->addError($attribute, Craft::t('formie', 'Enter the API host from {name}, such as {example}.', [
                'name' => static::displayName(),
                'example' => 'https://api-us11.leadsquared.com',
            ]));
        }
    }


    // Protected Methods
    // =========================================================================

    protected function executePayload(Submission $submission): IntegrationResult
    {
        $this->beginPayloadDelivery($submission);

        try {
            if ($this->mapToLead) {
                $leadValues = $this->getFieldMappingValues($submission, $this->leadFieldMapping, 'lead');
                $leadPayload = $this->_prepLeadPayload($leadValues);

                $response = $this->deliverPayload($submission, 'LeadManagement.svc/Lead.CreateOrUpdate', $leadPayload);

                if ($response === false) {
                    return $this->resultForPayload(true);
                }

                $leadId = $response['Message']['Id'] ?? '';

                if (($response['Status'] ?? '') !== 'Success' || !$leadId) {
                    Integration::error($this, Craft::t('formie', 'Missing return “leadId” {response}. Sent payload {payload}', [
                        'response' => Json::encode($response),
                        'payload' => Json::encode($leadPayload),
                    ]), true);

                    return $this->resultForPayload(false);
                }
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

        $rules[] = [['accessKey', 'secretKey', 'apiHost'], 'required'];
        $rules[] = [['apiHost'], 'validateApiHost'];

        $lead = $this->getConfigValue('lead');

        // Validate the following when saving form settings
        $rules[] = [
            ['leadFieldMapping'], 'validateFieldMapping', 'params' => $lead, 'when' => function($model) {
                return $model->enabled && $model->mapToLead;
            }, 'on' => [Integration::SCENARIO_FORM], 'skipOnEmpty' => false,
        ];

        return $rules;
    }

    protected function defineClient(): Client
    {
        return Craft::createGuzzleClient([
            'base_uri' => $this->_getApiBaseUrl(),
            'headers' => [
                'x-LSQ-AccessKey' => App::parseEnv($this->accessKey),
                'x-LSQ-SecretKey' => App::parseEnv($this->secretKey),
                'Content-Type' => 'application/json',
            ],
        ]);
    }

    protected function defineFormSettingsSchema(FormInterface $form): array
    {
        $schema = parent::defineFormSettingsSchema($form);
        $schema[] = SchemaHelper::lightswitchField([
            'name' => 'mapToLead',
            'label' => Craft::t('formie', 'Map to {name}', ['name' => 'Lead']),
            'instructions' => Craft::t('formie', 'Whether to map form data to {name} {label}.', ['name' => $this->displayName(), 'label' => 'Leads']),
        ]);
        $schema[] = $this->createFieldMappingField([
            'name' => 'leadFieldMapping',
            'if' => 'mapToLead',
            'dataLabel' => 'Lead',
            'dataKey' => 'lead',
        ]);

        return $schema;
    }


    // Private Methods
    // =========================================================================

    private function _getApiBaseUrl(): string
    {
        $host = trim((string)App::parseEnv($this->apiHost));

        if ($host !== '' && !preg_match('~^[a-z]+://~i', $host)) {
            $host = 'https://' . $host;
        }

        // The host shown in LeadSquared may include the API's version path, which requests add themselves.
        $host = preg_replace('~/v2/?$~', '', rtrim($host, '/'));

        return $host . '/v2/';
    }

    private function _prepLeadPayload(array $values): array
    {
        $payload = [];

        foreach ($values as $attribute => $value) {
            if ($value === null || $value === '' || $value === []) {
                continue;
            }

            $payload[] = [
                'Attribute' => (string)$attribute,
                'Value' => is_array($value) ? implode(';', $value) : $value,
            ];
        }

        // Match an existing lead on email, or on phone when no email was sent, rather than creating a duplicate.
        $attributes = array_column($payload, 'Attribute');
        $searchBy = in_array('EmailAddress', $attributes, true) ? 'EmailAddress' : (in_array('Phone', $attributes, true) ? 'Phone' : null);

        if ($searchBy) {
            $payload[] = ['Attribute' => 'SearchBy', 'Value' => $searchBy];
        }

        return $payload;
    }

    private function _convertFieldType(string $fieldType): string
    {
        $fieldTypes = [
            'Number' => IntegrationField::TYPE_NUMBER,
            'Decimal' => IntegrationField::TYPE_FLOAT,
            'Date' => IntegrationField::TYPE_DATE,
            'DateTime' => IntegrationField::TYPE_DATETIME,
            'Boolean' => IntegrationField::TYPE_BOOLEAN,
            'Phone' => IntegrationField::TYPE_PHONE,
            'MultiSelect' => IntegrationField::TYPE_ARRAY,
        ];

        return $fieldTypes[$fieldType] ?? IntegrationField::TYPE_STRING;
    }

    private function _getCustomFields(array $fields): array
    {
        $customFields = [];

        foreach ($fields as $field) {
            $handle = is_array($field) ? ($field['SchemaName'] ?? null) : null;

            if (!is_scalar($handle) || (string)$handle === '') {
                continue;
            }

            // System-managed fields, such as the lead's score or owner timestamps, can't be written.
            if (($field['IsReadOnly'] ?? false) === true) {
                continue;
            }

            $name = is_scalar($field['DisplayName'] ?? null) ? (string)$field['DisplayName'] : (string)$handle;
            $type = is_scalar($field['DataType'] ?? null) ? (string)$field['DataType'] : '';
            $options = [];

            foreach ((is_array($field['Options'] ?? null) ? $field['Options'] : []) as $option) {
                $value = is_array($option) ? ($option['Value'] ?? null) : $option;
                $label = is_array($option) ? ($option['Text'] ?? $value) : $value;

                if (is_scalar($value) && (string)$value !== '') {
                    $options[] = [
                        'label' => is_scalar($label) ? (string)$label : (string)$value,
                        'value' => (string)$value,
                    ];
                }
            }

            $customFields[] = new IntegrationField([
                'handle' => (string)$handle,
                'name' => $name,
                'type' => $this->_convertFieldType($type),
                'sourceType' => $type,
                'required' => (bool)($field['IsMandatory'] ?? false),
                'options' => $options ? [
                    'label' => $name,
                    'options' => $options,
                ] : [],
            ]);
        }

        return $customFields;
    }
}
