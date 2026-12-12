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

class CiviCrm extends Crm
{
    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return 'CiviCRM';
    }


    // Properties
    // =========================================================================

    #[Sensitive]
    public ?string $apiKey = null;

    #[Sensitive]
    public ?string $siteKey = null;

    public ?string $apiDomain = null;

    #[FormIntegrationSetting]
    public bool $mapToContact = false;

    #[FormIntegrationSetting]
    public ?array $contactFieldMapping = null;

    #[FormIntegrationSetting]
    public ?array $groupIds = null;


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
            if ($this->mapToContact && $this->settingsContext->dataKey === 'contact') {
                $response = $this->request('GET', 'Contact/getFields');
                $fields = $response['values'] ?? [];

                $settings['contact'] = $this->_getCustomFields($fields);
                $settings['groups'] = $this->_getGroups();
            }
        } catch (Throwable $e) {
            Integration::apiError($this, $e);
        }

        return new IntegrationConfig($settings);
    }

    public function fetchConnection(): bool
    {
        try {
            $response = $this->request('GET', 'Contact/getFields');
        } catch (Throwable $e) {
            Integration::apiError($this, $e);

            return false;
        }

        return true;
    }

    public function request(string $method, string $uri, array $options = []): mixed
    {
        // CiviCRM reads API parameters from a `params` form value holding JSON. Most versions ignore a JSON body, and run
        // the call with no values at all.
        if (array_key_exists('json', $options)) {
            $options['form_params'] = ['params' => Json::encode($options['json'])];
            unset($options['json']);
        }

        return parent::request($method, $uri, $options);
    }


    // Protected Methods
    // =========================================================================

    protected function executePayload(Submission $submission): IntegrationResult
    {
        $this->beginPayloadDelivery($submission);

        try {
            if ($this->mapToContact) {
                $contactValues = $this->getFieldMappingValues($submission, $this->contactFieldMapping, 'contact');

                $payload = [
                    'values' => $contactValues,
                ];

                $response = $this->deliverPayload($submission, 'Contact/create', $payload);

                if ($response === false) {
                    return $this->resultForPayload(true);
                }

                $contactId = $response['values'][0]['id'] ?? '';

                if (!$contactId) {
                    Integration::error($this, Craft::t('formie', 'Missing return “contactId” {response}. Sent payload {payload}', [
                        'response' => Json::encode($response),
                        'payload' => Json::encode($payload),
                    ]), true);

                    return $this->resultForPayload(false);
                }

                foreach ($this->_getSelectedGroupIds() as $groupId) {
                    $groupPayload = [
                        'values' => [
                            'group_id' => $groupId,
                            'contact_id' => (int)$contactId,
                            'status' => 'Added',
                        ],
                    ];

                    $response = $this->deliverPayload($submission, 'GroupContact/create', $groupPayload);

                    if ($response === false) {
                        return $this->resultForPayload(true);
                    }

                    if (empty($response['values'][0]['id'])) {
                        Integration::error($this, Craft::t('formie', 'Missing return “groupContactId” {response}. Sent payload {payload}', [
                            'response' => Json::encode($response),
                            'payload' => Json::encode($groupPayload),
                        ]), true);

                        return $this->resultForPayload(false);
                    }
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

        $rules[] = [['apiKey', 'siteKey', 'apiDomain'], 'required'];

        $contact = $this->getConfigValue('contact');

        // Validate the following when saving form settings
        $rules[] = [
            ['contactFieldMapping'], 'validateFieldMapping', 'params' => $contact, 'when' => function($model) {
                return $model->enabled && $model->mapToContact;
            }, 'on' => [Integration::SCENARIO_FORM], 'skipOnEmpty' => false,
        ];

        return $rules;
    }

    protected function defineClient(): Client
    {
        $url = rtrim(App::parseEnv($this->apiDomain), '/');

        return Craft::createGuzzleClient([
            'base_uri' => "$url/civicrm/ajax/api4/",
            'headers' => [
                'X-Civi-Key' => App::parseEnv($this->siteKey),
                'X-Civi-Auth' => 'Bearer ' . App::parseEnv($this->apiKey),
            ],
        ]);
    }

    protected function defineFormSettingsSchema(FormInterface $form): array
    {
        $schema = parent::defineFormSettingsSchema($form);
        $schema[] = SchemaHelper::lightswitchField([
            'name' => 'mapToContact',
            'label' => Craft::t('formie', 'Map to {name}', ['name' => 'Contact']),
            'instructions' => Craft::t('formie', 'Whether to map form data to {name} {label}.', ['name' => $this->displayName(), 'label' => 'Contacts']),
        ]);
        $schema[] = $this->createFieldMappingField([
            'name' => 'contactFieldMapping',
            'if' => 'mapToContact',
            'dataLabel' => 'Contact',
            'dataKey' => 'contact',
        ]);
        $schema[] = SchemaHelper::checkboxSelectField([
            'name' => 'groupIds',
            'label' => Craft::t('formie', 'Groups'),
            'instructions' => Craft::t('formie', 'Select the {name} groups or mailing lists to add the contact to. Refresh the contact fields to load your groups.', ['name' => static::displayName()]),
            'if' => 'mapToContact',
            'options' => $this->_getGroupOptions(),
        ]);

        return $schema;
    }


    // Private Methods
    // =========================================================================

    private function _convertFieldType(string $fieldType): string
    {
        $fieldTypes = [
            'Date' => IntegrationField::TYPE_DATE,
            'Number' => IntegrationField::TYPE_NUMBER,
        ];

        return $fieldTypes[$fieldType] ?? IntegrationField::TYPE_STRING;
    }

    private function _getGroups(): array
    {
        $response = $this->request('POST', 'Group/get', [
            'json' => [
                'select' => ['id', 'title', 'group_type:label'],
                'where' => [['is_active', '=', true], ['is_hidden', '=', false]],
                'orderBy' => ['title' => 'ASC'],
            ],
        ]);

        $groups = [];

        foreach (is_array($response['values'] ?? null) ? $response['values'] : [] as $group) {
            $id = $group['id'] ?? null;
            $title = $group['title'] ?? null;

            if (!is_scalar($id) || !is_scalar($title)) {
                continue;
            }

            $types = $group['group_type:label'] ?? [];

            $groups[] = [
                'id' => (string)$id,
                'name' => (string)$title,
                'types' => is_array($types) ? array_values(array_filter($types, 'is_scalar')) : [],
            ];
        }

        return $groups;
    }

    private function _getGroupOptions(): array
    {
        $groups = $this->getConfigValue('groups');
        $options = [];

        if (!is_array($groups)) {
            return $options;
        }

        foreach ($groups as $group) {
            if (!isset($group['id'], $group['name'])) {
                continue;
            }

            $types = is_array($group['types'] ?? null) ? $group['types'] : [];
            $label = (string)$group['name'];

            if ($types) {
                $label .= ' (' . implode(', ', $types) . ')';
            }

            $options[] = ['label' => $label, 'value' => (string)$group['id']];
        }

        return $options;
    }

    private function _getSelectedGroupIds(): array
    {
        $groupIds = [];

        foreach ((array)($this->groupIds ?? []) as $groupId) {
            if (is_numeric($groupId) && (int)$groupId > 0) {
                $groupIds[] = (int)$groupId;
            }
        }

        return array_values(array_unique($groupIds));
    }

    private function _getCustomFields(array $fields): array
    {
        $customFields = [];

        foreach ($fields as $key => $field) {
            if (($field['readonly'] ?? false)) {
                continue;
            }

            $type = $field['input_type'] ?? IntegrationField::TYPE_STRING;

            $customFields[] = new IntegrationField([
                'handle' => $field['name'],
                'name' => $field['label'],
                'type' => $this->_convertFieldType($type),
                'sourceType' => $type,
                'required' => $field['required'] ?? false,
            ]);
        }

        return $customFields;
    }
}
