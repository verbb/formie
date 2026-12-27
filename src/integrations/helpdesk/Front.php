<?php
namespace verbb\formie\integrations\helpdesk;

use verbb\formie\attributes\FormIntegrationSetting;
use verbb\formie\base\FormInterface;
use verbb\formie\base\HelpDesk;
use verbb\formie\base\Integration;
use verbb\formie\elements\Submission;
use verbb\formie\helpers\RichTextHelper;
use verbb\formie\helpers\SchemaHelper;
use verbb\formie\models\IntegrationConfig;
use verbb\formie\models\IntegrationField;
use verbb\formie\models\IntegrationResult;

use Craft;
use craft\helpers\ArrayHelper;
use craft\helpers\Json;
use craft\helpers\StringHelper;

use Throwable;

use League\HTMLToMarkdown\HtmlConverter;
use verbb\auth\base\OAuthProviderInterface;
use verbb\auth\providers\Front as FrontProvider;

class Front extends HelpDesk implements OAuthProviderInterface
{
    // Static Methods
    // =========================================================================

    public static function supportsOAuthConnection(): bool
    {
        return true;
    }

    public static function getOAuthProviderClass(): string
    {
        return FrontProvider::class;
    }

    public static function displayName(): string
    {
        return 'Front';
    }


    // Properties
    // =========================================================================

    #[FormIntegrationSetting]
    public ?string $message = null;

    #[FormIntegrationSetting]
    public bool $mapToMessage = false;

    #[FormIntegrationSetting]
    public ?array $messageFieldMapping = null;


    // Public Methods
    // =========================================================================

    public function getDescription(): string
    {
        return Craft::t('formie', 'Send your form content to Front.');
    }

    public function fetchConfig(): IntegrationConfig
    {
        $settings = [];

        try {
            if ($this->mapToMessage && $this->settingsContext->dataKey === 'message') {
                $response = $this->request('GET', 'channels');
                $channels = $response['_results'] ?? [];

                $channelOptions = [];

                foreach ($channels as $channel) {
                    $channelOptions[] = [
                        'label' => $channel['name'],
                        'value' => $channel['id'],
                    ];
                }

                $messageFields = [
                    new IntegrationField([
                        'handle' => 'channelId',
                        'name' => Craft::t('formie', 'Channel'),
                        'required' => true,
                        'options' => [
                            'label' => Craft::t('formie', 'Channel'),
                            'options' => $channelOptions,
                        ],
                    ]),
                    new IntegrationField([
                        'handle' => 'subject',
                        'name' => Craft::t('formie', 'Subject'),
                        'required' => true,
                    ]),
                    new IntegrationField([
                        'handle' => 'email',
                        'name' => Craft::t('formie', 'Sender Email'),
                        'required' => true,
                    ]),
                    new IntegrationField([
                        'handle' => 'name',
                        'name' => Craft::t('formie', 'Sender Name'),
                    ]),
                ];

                $settings['message'] = $messageFields;
            }
        } catch (Throwable $e) {
            Integration::apiError($this, $e);
        }

        return new IntegrationConfig($settings);
    }


    // Protected Methods
    // =========================================================================

    protected function executePayload(Submission $submission): IntegrationResult
    {
        $this->beginPayloadDelivery($submission);

        try {
            if ($this->mapToMessage) {
                $messageValues = $this->getFieldMappingValues($submission, $this->messageFieldMapping, 'message');

                $payload = $messageValues;

                $channelId = ArrayHelper::remove($payload, 'channelId');
                $email = ArrayHelper::remove($payload, 'email');
                $name = ArrayHelper::remove($payload, 'name');

                $payload['sender'] = [
                    'handle' => $email,
                    'name' => $name,
                ];

                $payload['body'] = $this->_renderMessage($submission);

                $response = $this->deliverPayload($submission, "channels/{$channelId}/incoming_messages", $payload);

                if ($response === false) {
                    return $this->resultForPayload(true);
                }

                $messageId = $response['message_uid'] ?? '';

                if (!$messageId) {
                    Integration::error($this, Craft::t('formie', 'Missing return “messageId” {response}. Sent payload {payload}', [
                        'response' => Json::encode($response),
                        'payload' => Json::encode($payload),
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

        // Validate the following when saving form settings
        $rules[] = [['message'], 'required', 'on' => [Integration::SCENARIO_FORM]];

        return $rules;
    }

    protected function defineFormSettingsSchema(FormInterface $form): array
    {
        $schema = parent::defineFormSettingsSchema($form);
        $schema[] = SchemaHelper::lightswitchField([
            'name' => 'mapToMessage',
            'label' => Craft::t('formie', 'Map to {name}', ['name' => 'Message']),
            'instructions' => Craft::t('formie', 'Whether to map form data to {name} {label}.', ['name' => $this->displayName(), 'label' => 'Messages']),
        ]);
        $schema[] = $this->createFieldMappingField([
            'name' => 'messageFieldMapping',
            'if' => 'mapToMessage',
            'dataLabel' => 'Message',
            'dataKey' => 'message',
        ]);
        $schema[] = SchemaHelper::richTextField([
            'label' => Craft::t('formie', 'Message'),
            'instructions' => Craft::t('formie', 'This text will be sent to {name}.', ['name' => $this->displayName()]),
            'name' => 'message',
            'required' => true,
        ]);

        return $schema;
    }


    // Private Methods
    // =========================================================================

    private function _convertFieldType(string $fieldType): string
    {
        $fieldTypes = [
            'boolean' => IntegrationField::TYPE_BOOLEAN,
            'datetime' => IntegrationField::TYPE_DATETIME,
            'number' => IntegrationField::TYPE_NUMBER,
        ];

        return $fieldTypes[$fieldType] ?? IntegrationField::TYPE_STRING;
    }

    private function _getCustomFields(array $fields): array
    {
        $customFields = [];

        foreach ($fields as $field) {
            $customFields[] = new IntegrationField([
                'handle' => 'custom:' . $field['id'],
                'name' => $field['name'],
                'type' => $this->_convertFieldType($field['type']),
                'sourceType' => $field['type'],
            ]);
        }

        return $customFields;
    }

    private function _prepCustomFields(array $fields): array
    {
        $payload = $fields;

        foreach ($payload as $key => $value) {
            if (StringHelper::startsWith($key, 'custom:')) {
                ArrayHelper::remove($payload, $key);

                $payload['custom_fields'][] = [
                    'id' => str_replace('custom:', '', $key),
                    'value' => $value,
                ];
            }
        }

        return $payload;
    }

    private function _renderMessage($submission): array|string
    {
        $html = RichTextHelper::getHtmlContent($this->message, $submission, false);

        $converter = new HtmlConverter(['strip_tags' => true]);
        $markdown = $converter->convert($html);

        return $markdown;
    }
}
