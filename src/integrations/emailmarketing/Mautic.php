<?php
namespace verbb\formie\integrations\emailmarketing;

use verbb\formie\attributes\Sensitive;
use verbb\formie\base\EmailMarketing;
use verbb\formie\base\Integration;
use verbb\formie\elements\Submission;
use verbb\formie\models\IntegrationCollection;
use verbb\formie\models\IntegrationConfig;
use verbb\formie\models\IntegrationField;
use verbb\formie\models\IntegrationResult;

use Craft;
use craft\helpers\App;
use craft\helpers\Json;

use Throwable;

use GuzzleHttp\Client;

class Mautic extends EmailMarketing
{
    // Constants
    // =========================================================================

    // Mautic pages its field and segment lists, 30 at a time unless asked for more.
    private const PAGE_SIZE = 100;
    private const MAX_PAGES = 50;


    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return 'Mautic';
    }


    // Properties
    // =========================================================================

    public ?string $baseUrl = null;
    public ?string $username = null;

    #[Sensitive]
    public ?string $password = null;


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
            $fields = $this->_getFields($this->_getPaged('fields/contact', 'fields'));

            foreach ($this->_getPaged('segments', 'lists') as $segment) {
                $id = $segment['id'] ?? null;

                if (!is_scalar($id) || (string)$id === '') {
                    continue;
                }

                $settings['lists'][] = new IntegrationCollection([
                    'id' => (string)$id,
                    'name' => is_scalar($segment['name'] ?? null) ? (string)$segment['name'] : (string)$id,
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
            $this->request('GET', 'users/self');
        } catch (Throwable $e) {
            Integration::apiError($this, $e);

            return false;
        }

        return true;
    }

    public function validateBaseUrl(string $attribute): void
    {
        // The username and password are sent to this URL, so it must be an HTTPS address.
        $url = $this->_getBaseUrl();
        $parts = parse_url($url);

        if (!$parts || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host']) || isset($parts['query']) || isset($parts['fragment']) || isset($parts['user'])) {
            $this->addError($attribute, Craft::t('formie', 'Enter the address of your {name} site, starting with {example}.', [
                'name' => static::displayName(),
                'example' => 'https://',
            ]));
        }
    }


    // Protected Methods
    // =========================================================================

    protected function executePayload(Submission $submission): IntegrationResult
    {
        $this->beginPayloadDelivery($submission);

        try {
            $fieldValues = $this->getFieldMappingValues($submission, $this->fieldMapping);

            // Blank values are left out so they don't clear what an existing contact already has.
            $payload = array_filter($fieldValues, fn($value) => $value !== null && $value !== '' && $value !== []);

            // Mautic merges this into an existing contact with the same email address, its default unique identifier.
            $response = $this->deliverPayload($submission, 'contacts/new', $payload);

            if ($response === false) {
                return $this->resultForPayload(true);
            }

            $contactId = $response['contact']['id'] ?? '';

            if (!$contactId) {
                Integration::error($this, Craft::t('formie', 'API error: “{response}”. Sent payload {payload}', [
                    'response' => Json::encode($response),
                    'payload' => Json::encode($payload),
                ]), true);

                return $this->resultForPayload(false);
            }

            $segmentId = rawurlencode((string)$this->listId);
            $response = $this->deliverPayload($submission, "segments/{$segmentId}/contact/{$contactId}/add", []);

            if ($response === false) {
                return $this->resultForPayload(true);
            }

            if (empty($response['success'])) {
                Integration::error($this, Craft::t('formie', 'API error: “{response}”. Sent payload {payload}', [
                    'response' => Json::encode($response),
                    'payload' => Json::encode(['segment' => $this->listId, 'contact' => $contactId]),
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

        $rules[] = [['baseUrl', 'username', 'password'], 'required'];
        $rules[] = [['baseUrl'], 'validateBaseUrl'];

        return $rules;
    }

    protected function defineClient(): Client
    {
        return Craft::createGuzzleClient([
            'base_uri' => $this->_getBaseUrl() . '/api/',
            'auth' => [App::parseEnv($this->username), App::parseEnv($this->password)],
        ]);
    }


    // Private Methods
    // =========================================================================

    private function _getBaseUrl(): string
    {
        $url = trim((string)App::parseEnv($this->baseUrl));

        // Accept the address of the Mautic site or of its API.
        $url = rtrim($url, '/');

        if (str_ends_with(strtolower($url), '/api')) {
            $url = substr($url, 0, -4);
        }

        return $url;
    }

    private function _getPaged(string $endpoint, string $key): array
    {
        $items = [];
        $start = 0;
        $page = 0;

        do {
            $response = $this->request('GET', $endpoint, ['query' => ['start' => $start, 'limit' => self::PAGE_SIZE]]);
            $batch = is_array($response[$key] ?? null) ? array_values($response[$key]) : [];
            $total = is_numeric($response['total'] ?? null) ? (int)$response['total'] : 0;

            foreach ($batch as $item) {
                if (is_array($item)) {
                    $items[] = $item;
                }
            }

            $start += self::PAGE_SIZE;
            $page++;
        } while ($batch && $start < $total && $page < self::MAX_PAGES);

        return $items;
    }

    private function _getFields(array $fields): array
    {
        $integrationFields = [];

        foreach ($fields as $field) {
            $alias = $field['alias'] ?? null;

            if (!is_scalar($alias) || (string)$alias === '' || ($field['isPublished'] ?? true) === false) {
                continue;
            }

            $type = is_scalar($field['type'] ?? null) ? (string)$field['type'] : 'text';
            $label = is_scalar($field['label'] ?? null) ? (string)$field['label'] : (string)$alias;

            $integrationFields[] = new IntegrationField([
                'handle' => (string)$alias,
                'name' => $label,
                'type' => $this->_convertFieldType($type),
                'sourceType' => $type,
                'required' => (string)$alias === 'email' || !empty($field['isRequired']),
                'options' => $this->_getFieldOptions($field, $label),
            ]);
        }

        // Email comes first, as Mautic matches contacts on it.
        usort($integrationFields, fn(IntegrationField $a, IntegrationField $b) => ($b->handle === 'email') <=> ($a->handle === 'email'));

        return $integrationFields;
    }

    private function _getFieldOptions(array $field, string $label): array
    {
        $list = $field['properties']['list'] ?? null;
        $options = [];

        // Older Mautic versions store choices as `label|value` lines rather than pairs.
        if (is_string($list)) {
            $list = array_map(fn($line) => ['label' => $line, 'value' => $line], array_filter(array_map('trim', explode('|', $list))));
        }

        if (!is_array($list)) {
            return [];
        }

        foreach ($list as $option) {
            $value = is_array($option) ? ($option['value'] ?? null) : null;
            $text = is_array($option) ? ($option['label'] ?? $value) : null;

            if (is_scalar($value) && is_scalar($text)) {
                $options[] = ['label' => (string)$text, 'value' => (string)$value];
            }
        }

        return $options ? ['label' => $label, 'options' => $options] : [];
    }

    private function _convertFieldType(string $type): string
    {
        return match ($type) {
            'number' => IntegrationField::TYPE_FLOAT,
            'boolean' => IntegrationField::TYPE_BOOLEAN,
            'date' => IntegrationField::TYPE_DATE,
            'datetime' => IntegrationField::TYPE_DATETIME,
            'multiselect' => IntegrationField::TYPE_ARRAY,
            default => IntegrationField::TYPE_STRING,
        };
    }
}
