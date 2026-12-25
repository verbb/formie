# Miscellaneous Integration
Miscellaneous integrations extend `Miscellaneous`. Use this base class when the provider does not fit a more specific type, or when a single provider combines multiple patterns.

For example, a provider might behave partly like a messaging integration and partly like an automation integration. In that case, `Miscellaneous` gives you the common integration lifecycle without forcing the integration into a more specific base class.

## Form Settings
Miscellaneous integrations define form settings with schema, just like other integrations.

```php
use verbb\formie\base\FormInterface;
use verbb\formie\helpers\SchemaHelper;

protected function defineFormSettingsSchema(FormInterface $form): array
{
    $schema = parent::defineFormSettingsSchema($form);

    $schema[] = SchemaHelper::textField([
        'label' => Craft::t('formie', 'Endpoint'),
        'instructions' => Craft::t('formie', 'Enter the provider endpoint to send submissions to.'),
        'name' => 'endpoint',
        'required' => true,
    ]);

    return $schema;
}
```

## Payloads
`Miscellaneous` includes `generatePayloadValues()`, which builds Formie’s standard submission payload and triggers the miscellaneous payload event.

```php
use verbb\formie\elements\Submission;

protected function executePayload(Submission $submission): \verbb\formie\models\IntegrationResult
{
    $this->beginPayloadDelivery($submission);
    $payload = $this->generatePayloadValues($submission);
    $response = $this->deliverPayloadToPublicEndpoint($submission, $this->endpoint, $payload);

    return $this->resultForPayload($response !== false);
}
```

Use `deliverPayloadToPublicEndpoint()` when the URL comes from a form setting, as it does here. `deliverPayload()` only sends to the host set as the `base_uri` in `defineClient()`, so use it for the provider’s own API.

If the provider has a clearer shape, prefer the more specific base class. Use `Miscellaneous` when a provider really does not fit CRM, email marketing, messaging, help desk, element, automation or another defined integration type.

