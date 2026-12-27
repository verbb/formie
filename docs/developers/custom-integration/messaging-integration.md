# Messaging Integration
Messaging integrations extend `Messaging`. They usually post a message to a selected channel, chat, user or webhook.

Messaging integrations are often lighter than CRM or email marketing integrations, but still use the same form builder schema and payload flow.

## Form Settings
Use `fetchConfig()` when the provider has selectable destinations such as channels or users. Use `defineFormSettingsSchema()` to expose destination and message settings.

This example expects `fetchConfig()` to return a `channels` list, where each channel has an `id` and `name`.

```php
use Craft;
use verbb\formie\base\FormInterface;
use verbb\formie\helpers\SchemaHelper;

protected function defineFormSettingsSchema(FormInterface $form): array
{
    $schema = parent::defineFormSettingsSchema($form);

    $channelOptions = [];

    foreach ((array)$this->getConfigValue('channels') as $channel) {
        $channelOptions[] = [
            'label' => $channel['name'],
            'value' => (string)$channel['id'],
        ];
    }

    $schema[] = SchemaHelper::selectField([
        'label' => Craft::t('formie', 'Channel'),
        'instructions' => Craft::t('formie', 'Select the channel where messages should be posted.'),
        'name' => 'channelId',
        'required' => true,
        'options' => $channelOptions,
    ]);

    $schema[] = SchemaHelper::richTextField([
        'label' => Craft::t('formie', 'Message'),
        'instructions' => Craft::t('formie', 'Enter the message to send when a submission is received.'),
        'name' => 'message',
    ]);

    return $schema;
}
```

## Payloads
Resolve message references against the submission before sending the text to the provider.

```php
use verbb\formie\base\Integration;
use verbb\formie\elements\Submission;
use verbb\formie\helpers\References;
use Throwable;

protected function executePayload(Submission $submission): \verbb\formie\models\IntegrationResult
{
    $this->beginPayloadDelivery($submission);
    try {
        $message = References::parseContent($this->message, $submission);

        $response = $this->deliverPayload($submission, 'messages', [
            'channel' => $this->channelId,
            'text' => $message,
        ]);

        return $this->resultForPayload($response !== false);
    } catch (Throwable $e) {
        Integration::apiError($this, $e);

        return $this->resultForPayload(false);
    }
}
```

Some messaging providers use OAuth and some use incoming HTTP endpoints. If the provider uses OAuth, see [OAuth Integration](/developers/custom-integration/oauth-integration). If the provider is mostly a configurable HTTP endpoint, the [Automation Integration](/developers/custom-integration/automation-integration) pattern may be closer.
