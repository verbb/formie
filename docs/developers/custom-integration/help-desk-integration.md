# Help Desk Integration
Help desk integrations extend `HelpDesk`. They usually create tickets, conversations or contacts from submission data.

Help desk providers vary a lot in their object model, so these integrations tend to look closer to CRM integrations than email marketing integrations: fetch the destination fields, define mapping schema for the form builder, then send mapped values in `executePayload()`.

## Form Settings
The `HelpDesk` base class includes the common integration form settings and opt-in handling. Add provider-specific fields with `defineFormSettingsSchema()`.

This example expects `fetchConfig()` to return a `mailboxes` list, where each mailbox has an `id` and `name`.

```php
use Craft;
use verbb\formie\base\FormInterface;
use verbb\formie\helpers\SchemaHelper;

protected function defineFormSettingsSchema(FormInterface $form): array
{
    $schema = parent::defineFormSettingsSchema($form);

    $mailboxOptions = [];

    foreach ((array)$this->getConfigValue('mailboxes') as $mailbox) {
        $mailboxOptions[] = [
            'label' => $mailbox['name'],
            'value' => (string)$mailbox['id'],
        ];
    }

    $schema[] = SchemaHelper::selectField([
        'label' => Craft::t('formie', 'Mailbox'),
        'instructions' => Craft::t('formie', 'Select the mailbox where new conversations should be created.'),
        'name' => 'mailboxId',
        'required' => true,
        'options' => $mailboxOptions,
    ]);

    $schema[] = $this->createFieldMappingField([
        'name' => 'fieldMapping',
        'dataLabel' => 'Ticket',
        'dataKey' => 'ticket',
    ]);

    return $schema;
}
```

## Payloads
Use `getFieldMappingValues()` to resolve the form’s configured field mapping, then send the provider payload through `deliverPayload()`.

```php
use verbb\formie\base\Integration;
use verbb\formie\elements\Submission;
use Throwable;

protected function executePayload(Submission $submission): \verbb\formie\models\IntegrationResult
{
    $this->beginPayloadDelivery($submission);
    try {
        $fieldValues = $this->getFieldMappingValues($submission, $this->fieldMapping, 'ticket');

        $response = $this->deliverPayload($submission, 'tickets', [
            'mailboxId' => $this->mailboxId,
            'ticket' => $fieldValues,
        ]);

        return $this->resultForPayload($response !== false);
    } catch (Throwable $e) {
        Integration::apiError($this, $e);

        return $this->resultForPayload(false);
    }
}
```

If the provider has separate contact and ticket objects, treat them as separate collections in `IntegrationConfig` and expose separate field mappings in the schema.

