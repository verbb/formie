<?php
namespace verbb\formie\integrations\miscellaneous;

use verbb\formie\attributes\FormIntegrationSetting;
use verbb\formie\attributes\Sensitive;
use verbb\formie\base\FormInterface;
use verbb\formie\base\Integration;
use verbb\formie\base\Miscellaneous;
use verbb\formie\elements\Submission;
use verbb\formie\helpers\ArrayHelper;
use verbb\formie\helpers\SchemaHelper;
use verbb\formie\models\IntegrationConfig;
use verbb\formie\models\IntegrationField;
use verbb\formie\models\IntegrationResult;

use Craft;
use craft\helpers\App;
use craft\helpers\Json;

use Throwable;

use GuzzleHttp\Client;

class Smartsheet extends Miscellaneous
{
    // Constants
    // =========================================================================

    // Refreshing reads each sheet's columns, so stay well inside Smartsheet's 300 requests a minute.
    public const MAX_SHEETS = 250;

    private const API_HOSTS = [
        'us' => 'https://api.smartsheet.com/2.0/',
        'eu' => 'https://api.smartsheet.eu/2.0/',
        'au' => 'https://api.smartsheet.au/2.0/',
    ];

    // Columns Smartsheet fills in itself or that the API can't write to.
    private const READ_ONLY_TYPES = ['ABSTRACT_DATETIME', 'DATETIME', 'DURATION', 'PREDECESSOR'];


    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return 'Smartsheet';
    }


    // Properties
    // =========================================================================

    #[Sensitive]
    public ?string $accessToken = null;

    public ?string $region = 'us';

    #[FormIntegrationSetting]
    public ?string $sheetId = null;

    #[FormIntegrationSetting]
    public ?array $fieldMapping = null;


    // Public Methods
    // =========================================================================

    public function getDescription(): string
    {
        return Craft::t('formie', 'Send your form content to {name}.', ['name' => static::displayName()]);
    }

    public function getApiUrl(): string
    {
        $region = strtolower((string)App::parseEnv($this->region));

        return self::API_HOSTS[$region] ?? self::API_HOSTS['us'];
    }

    public function fetchConfig(): IntegrationConfig
    {
        $settings = [];

        try {
            $response = $this->request('GET', 'sheets', [
                'query' => ['includeAll' => 'true'],
            ]);

            $sheets = [];
            $allSheets = is_array($response['data'] ?? null) ? $response['data'] : [];

            foreach (array_slice($allSheets, 0, self::MAX_SHEETS) as $sheet) {
                $id = $sheet['id'] ?? null;

                if (!is_scalar($id) || (string)$id === '') {
                    continue;
                }

                $columns = $this->request('GET', "sheets/{$id}/columns", [
                    'query' => ['includeAll' => 'true'],
                ]);

                $sheets[] = [
                    'id' => (string)$id,
                    'name' => is_scalar($sheet['name'] ?? null) ? (string)$sheet['name'] : (string)$id,
                    'fields' => $this->_getColumnFields(is_array($columns['data'] ?? null) ? $columns['data'] : []),
                ];
            }

            $settings = [
                'sheets' => $sheets,
            ];
        } catch (Throwable $e) {
            Integration::apiError($this, $e);
        }

        return new IntegrationConfig($settings);
    }

    public function fetchConnection(): bool
    {
        try {
            $this->request('GET', 'users/me');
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
            $sheetId = (string)($this->sheetId ?? '');

            if ($sheetId === '') {
                Integration::error($this, Craft::t('formie', 'Missing mapped “sheetId” {id}', [
                    'id' => $sheetId,
                ]), true);

                return $this->resultForPayload(false);
            }

            // Until the sheet's columns have been fetched, mapped values are sent as they are rather than all being dropped.
            $fields = $this->_getSheetFields($sheetId) ?: null;
            $fieldValues = $this->getFieldMappingValues($submission, $this->fieldMapping, $fields);

            $payload = [
                'toBottom' => true,
                'cells' => $this->_prepCells($fieldValues, $fields ?? []),
            ];

            $response = $this->deliverPayload($submission, "sheets/{$sheetId}/rows", $payload);

            if ($response === false) {
                return $this->resultForPayload(true);
            }

            $rowId = $response['result']['id'] ?? $response['result'][0]['id'] ?? '';

            if (!$rowId) {
                Integration::error($this, Craft::t('formie', 'Missing return “rowId” {response}', [
                    'response' => Json::encode($response),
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

        $rules[] = [['accessToken', 'region'], 'required'];

        $fields = $this->_getSheetFields((string)($this->sheetId ?? ''));

        // Validate the following when saving form settings
        $rules[] = [['sheetId'], 'required', 'on' => [Integration::SCENARIO_FORM]];

        $rules[] = [
            ['fieldMapping'], 'validateFieldMapping', 'params' => $fields, 'when' => function($model) {
                return $model->enabled;
            }, 'on' => [Integration::SCENARIO_FORM],
        ];

        return $rules;
    }

    protected function defineClient(): Client
    {
        return Craft::createGuzzleClient([
            'base_uri' => $this->getApiUrl(),
            'headers' => [
                'Authorization' => 'Bearer ' . App::parseEnv($this->accessToken),
                'Content-Type' => 'application/json',
            ],
        ]);
    }

    protected function defineFormSettingsSchema(FormInterface $form): array
    {
        $schema = parent::defineFormSettingsSchema($form);

        $selectedSheetId = (string)($this->sheetId ?? '');

        if ($selectedSheetId === '') {
            $selectedSheetId = $this->_getSheetOptions()[0]['value'] ?? '';
        }

        $schema[] = SchemaHelper::integrationRefreshComboboxField([
            'name' => 'sheetId',
            'label' => Craft::t('formie', 'Sheet'),
            'instructions' => Craft::t('formie', 'Select which {name} sheet to add rows to.', ['name' => static::displayName()]),
            'required' => true,
            'placeholder' => Craft::t('formie', 'Select an option'),
            'options' => $this->_getSheetOptions(),
        ]);

        $schemaFields = $this->convertIntegrationFieldsToSchema($this->_getSheetFields($selectedSheetId));
        $fieldMappingSchema = array_map(fn(array $f) => SchemaHelper::fieldSelectField([
            'name' => $f['handle'],
            'label' => $f['name'],
            'required' => $f['required'],
            'options' => $f['options'] ?? [],
        ]), $schemaFields);

        if ($fieldMappingSchema) {
            $schema[] = SchemaHelper::groupField([
                'name' => 'fieldMapping',
                'label' => Craft::t('formie', 'Field Mapping'),
                'instructions' => Craft::t('formie', 'Choose how your form fields should map to your {name} columns.', ['name' => static::displayName()]),
                'children' => $fieldMappingSchema,
            ]);
        }

        return $schema;
    }


    // Private Methods
    // =========================================================================

    private function _getColumnFields(array $columns): array
    {
        $fields = [];

        foreach ($columns as $column) {
            if (!is_array($column)) {
                continue;
            }

            $id = $column['id'] ?? null;
            $type = is_scalar($column['type'] ?? null) ? strtoupper((string)$column['type']) : 'TEXT_NUMBER';

            if (!is_scalar($id) || (string)$id === '') {
                continue;
            }

            // System columns (auto-number, created and modified) and formula columns are filled in by Smartsheet.
            if (!empty($column['systemColumnType']) || !empty($column['formula']) || in_array($type, self::READ_ONLY_TYPES, true)) {
                continue;
            }

            $options = [];

            if (in_array($type, ['PICKLIST', 'MULTI_PICKLIST'], true) && is_array($column['options'] ?? null)) {
                foreach ($column['options'] as $option) {
                    if (is_scalar($option)) {
                        $options[] = ['label' => (string)$option, 'value' => (string)$option];
                    }
                }
            }

            $title = is_scalar($column['title'] ?? null) ? (string)$column['title'] : (string)$id;

            $fields[] = new IntegrationField([
                'handle' => (string)$id,
                'name' => $title,
                'type' => $this->_convertColumnType($type),
                'sourceType' => $type,
                'required' => !empty($column['primary']),
                'options' => $options ? ['label' => $title, 'options' => $options] : [],
            ]);
        }

        return $fields;
    }

    private function _convertColumnType(string $type): string
    {
        return match ($type) {
            'CHECKBOX' => IntegrationField::TYPE_BOOLEAN,
            'DATE' => IntegrationField::TYPE_DATE,
            'MULTI_PICKLIST', 'MULTI_CONTACT_LIST' => IntegrationField::TYPE_ARRAY,
            default => IntegrationField::TYPE_STRING,
        };
    }

    private function _prepCells(array $fieldValues, array $fields): array
    {
        $cells = [];

        foreach ($fieldValues as $columnId => $value) {
            if ($value === null || $value === '' || $value === []) {
                continue;
            }

            $field = ArrayHelper::firstWhere($fields, 'handle', (string)$columnId);
            $sourceType = $field instanceof IntegrationField ? $field->sourceType : ($field['sourceType'] ?? null);
            $cell = ['columnId' => is_numeric($columnId) ? (int)$columnId : $columnId];

            if ($sourceType === 'MULTI_PICKLIST') {
                $cell['objectValue'] = [
                    'objectType' => 'MULTI_PICKLIST',
                    'values' => array_values(array_map('strval', (array)$value)),
                ];
            } elseif ($sourceType === 'MULTI_CONTACT_LIST') {
                $cell['objectValue'] = [
                    'objectType' => 'MULTI_CONTACT',
                    'values' => array_values(array_map(fn($email) => ['objectType' => 'CONTACT', 'email' => (string)$email], (array)$value)),
                ];
            } else {
                $cell['value'] = is_array($value) ? implode(', ', $value) : $value;
                $cell['strict'] = false;
            }

            $cells[] = $cell;
        }

        return $cells;
    }

    private function _getSheetOptions(): array
    {
        $options = [];
        $sheets = $this->getConfigValue('sheets');

        if (!is_array($sheets)) {
            return $options;
        }

        foreach ($sheets as $sheet) {
            if (isset($sheet['id'], $sheet['name'])) {
                $options[] = ['label' => (string)$sheet['name'], 'value' => (string)$sheet['id']];
            }
        }

        return $options;
    }

    private function _getSheetFields(string $sheetId): array
    {
        $sheets = $this->getConfigValue('sheets');

        if ($sheetId === '' || !is_array($sheets)) {
            return [];
        }

        $sheet = ArrayHelper::firstWhere($sheets, 'id', $sheetId);
        $fields = $sheet['fields'] ?? [];

        return is_array($fields) ? $fields : [];
    }
}
