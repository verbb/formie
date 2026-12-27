# Element Integration
Element integrations extend `Element` and create or update Craft elements from submissions. They are useful when a submission should become an entry, user, product or another element type.

## Field Layouts
Element integrations often expose a destination element type or field layout in the form builder, then use that choice to build field mapping rows. Formie’s `Element` base class includes helpers for turning Craft field layouts into `IntegrationField` objects.

Method | Use
--- | ---
`getElementAttributes()` | Returns destination element attributes that can be mapped.
`getFieldLayoutFields()` | Builds `IntegrationField` objects from a Craft field layout.
`getElementForPayload()` | Gets or creates the destination element for the payload.
`executePayload()` | Creates or updates the destination element.

## Form Settings
Use schema to expose the destination element choices and field mapping. For example, an Entry integration might expose an entry type, default author, attribute mapping and field mapping.

This example expects `fetchConfig()` to return an `elements` list of `IntegrationCollection` models, with one for each entry type.

```php
use Craft;
use verbb\formie\base\FormInterface;
use verbb\formie\helpers\SchemaHelper;

protected function defineFormSettingsSchema(FormInterface $form): array
{
    $schema = parent::defineFormSettingsSchema($form);

    $entryTypeOptions = [];

    foreach ((array)$this->getConfigValue('elements') as $entryType) {
        $entryTypeOptions[] = [
            'label' => $entryType->name,
            'value' => $entryType->id,
        ];
    }

    $schema[] = SchemaHelper::selectField([
        'name' => 'entryTypeSection',
        'label' => Craft::t('formie', 'Entry Type'),
        'instructions' => Craft::t('formie', 'Select an entry type to map content to.'),
        'required' => true,
        'options' => $entryTypeOptions,
    ]);

    $schema[] = SchemaHelper::integrationFieldMappingField([
        'name' => 'attributeMapping',
        'label' => Craft::t('formie', 'Entry Attribute Mapping'),
        'instructions' => Craft::t('formie', 'Choose how your form fields should map to entry attributes.'),
        'integrationLabel' => Craft::t('formie', 'Element Field'),
        'showRefreshButton' => false,
        'valueLabel' => Craft::t('formie', 'Form Field / Static Value'),
        'integrationFields' => $this->convertIntegrationFieldsToSchema($this->getElementAttributes()),
    ]);

    return $schema;
}
```

Element metadata uses `fetchConfig()` like other providers. Formie reads current Craft field layouts on every `getConfig()` call and does not persist that metadata cache. `refreshConfig()` runs the same before/after configuration events and honours cancellation. Supply metadata through the acquisition hook instead of overriding the public cache or refresh lifecycle.

## Sending Payloads
In `executePayload()`, resolve the attribute mapping, resolve the field mapping, set those values on the element, then save it.

```php
use Craft;
use craft\helpers\ArrayHelper;
use verbb\formie\elements\Submission;

protected function executePayload(Submission $submission): \verbb\formie\models\IntegrationResult
{
    $this->beginPayloadDelivery($submission);
    $element = new YourElement();

    $attributeValues = $this->getFieldMappingValues($submission, $this->attributeMapping, $this->getElementAttributes());

    foreach ($attributeValues as $attribute => $value) {
        $element->{$attribute} = $value;
    }

    $entryType = ArrayHelper::firstWhere((array)$this->getConfigValue('elements'), 'id', $this->entryTypeSection);
    $fields = $entryType->fields ?? [];
    $fieldValues = $this->getFieldMappingValues($submission, $this->fieldMapping, $fields);

    $element->setFieldValues($fieldValues);

    return $this->resultForPayload(Craft::$app->getElements()->saveElement($element));
}
```

The custom fields come from the collection selected on the form, which is an entry type here. Only fields in that collection are mapped. If your integration only has one collection, use `$this->getConfigValue('elements')[0]->fields ?? []` instead.

The base class handles several value conversions for Craft field types, including relation fields, date fields, option fields and table fields. If your destination element needs special conversion, listen for the element integration events or adjust the value before saving.

## Updating Elements
Element integrations can support update behaviour with settings such as `updateElement`, `updateElementMapping`, `overwriteValues` and `updateSearchIndexes`. Use these when the integration should find an existing element and update it instead of always creating a new element.

When a submission is edited (`SubmissionOperation::REVISE`), integrations only re-run if configured in **Integrations → Settings → When integrations re-run**. Use **Also when submission is edited** for Entry integrations that should update linked elements on front-end or control panel saves.
