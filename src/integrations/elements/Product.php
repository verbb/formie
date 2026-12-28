<?php
namespace verbb\formie\integrations\elements;

use verbb\formie\attributes\FormIntegrationSetting;
use verbb\formie\base\Element;
use verbb\formie\base\FormInterface;
use verbb\formie\base\Integration;
use verbb\formie\elements\Form;
use verbb\formie\elements\Submission;
use verbb\formie\helpers\ArrayHelper;
use verbb\formie\helpers\SchemaHelper;
use verbb\formie\models\IntegrationCollection;
use verbb\formie\models\IntegrationConfig;
use verbb\formie\models\IntegrationField;
use verbb\formie\models\IntegrationResult;

use Craft;
use craft\elements\User;
use craft\helpers\Json;

use Throwable;

use craft\commerce\elements\Product as ProductElement;
use craft\commerce\elements\Variant;
use craft\commerce\Plugin as Commerce;

class Product extends Element
{
    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return Craft::t('formie', 'Product');
    }

    public static function getRequiredPlugins(): array
    {
        return ['commerce'];
    }


    // Properties
    // =========================================================================

    #[FormIntegrationSetting]
    public ?int $productTypeId = null;

    #[FormIntegrationSetting]
    public mixed $defaultAuthorId = null;


    // Public Methods
    // =========================================================================

    public function getDescription(): string
    {
        return Craft::t('formie', 'Map content provided by form submissions to create {name} elements.', ['name' => static::displayName()]);
    }

    public function fetchConfig(): IntegrationConfig
    {
        $customFields = [];

        $productTypes = Commerce::getInstance()->getProductTypes()->getAllProductTypes();

        foreach ($productTypes as $productType) {
            $fields = $this->getFieldLayoutFields($productType->getFieldLayout());

            $customFields[] = new IntegrationCollection([
                'id' => $productType->id,
                'name' => $productType->name,
                'fields' => $fields,
            ]);
        }

        return new IntegrationConfig([
            'elements' => $customFields,
            'attributes' => $this->getElementAttributes(),
        ]);
    }

    public function getElementAttributes()
    {
        return [
            new IntegrationField([
                'name' => Craft::t('app', 'Title'),
                'handle' => 'title',
                'required' => true,
            ]),
            new IntegrationField([
                'name' => Craft::t('app', 'Site ID'),
                'handle' => 'siteId',
            ]),
            new IntegrationField([
                'name' => Craft::t('app', 'Slug'),
                'handle' => 'slug',
            ]),
            new IntegrationField([
                'name' => Craft::t('app', 'Post Date'),
                'handle' => 'postDate',
                'type' => IntegrationField::TYPE_DATECLASS,
            ]),
            new IntegrationField([
                'name' => Craft::t('app', 'Expiry Date'),
                'handle' => 'expiryDate',
                'type' => IntegrationField::TYPE_DATECLASS,
            ]),
            new IntegrationField([
                'name' => Craft::t('app', 'Enabled'),
                'handle' => 'enabled',
                'type' => IntegrationField::TYPE_BOOLEAN,
            ]),
            new IntegrationField([
                'name' => Craft::t('app', 'Date Created'),
                'handle' => 'dateCreated',
                'type' => IntegrationField::TYPE_DATECLASS,
            ]),
            new IntegrationField([
                'name' => Craft::t('app', 'Date Updated'),
                'handle' => 'dateUpdated',
                'type' => IntegrationField::TYPE_DATECLASS,
            ]),

            // Support just the default variant for now
            new IntegrationField([
                'name' => Craft::t('commerce', 'SKU'),
                'handle' => 'variants.new1.sku',
                'required' => true,
            ]),
            new IntegrationField([
                'name' => Craft::t('commerce', 'Price'),
                'handle' => 'variants.new1.price',
                'required' => true,
            ]),
            new IntegrationField([
                'name' => Craft::t('commerce', 'Stock'),
                'handle' => 'variants.new1.stock',
            ]),
            new IntegrationField([
                'name' => Craft::t('commerce', 'Unlimited Stock'),
                'handle' => 'variants.new1.hasUnlimitedStock',
            ]),
            new IntegrationField([
                'name' => Craft::t('commerce', 'Minimum allowed quantity'),
                'handle' => 'variants.new1.minQty',
            ]),
            new IntegrationField([
                'name' => Craft::t('commerce', 'Maximum allowed quantity'),
                'handle' => 'variants.new1.maxQty',
            ]),
            new IntegrationField([
                'name' => Craft::t('commerce', 'Length'),
                'handle' => 'variants.new1.length',
            ]),
            new IntegrationField([
                'name' => Craft::t('commerce', 'Width'),
                'handle' => 'variants.new1.width',
            ]),
            new IntegrationField([
                'name' => Craft::t('commerce', 'Height'),
                'handle' => 'variants.new1.height',
            ]),
            new IntegrationField([
                'name' => Craft::t('commerce', 'Weight'),
                'handle' => 'variants.new1.weight',
            ]),
        ];
    }

    public function getUpdateAttributes()
    {
        $attributes = [];

        $productTypes = Commerce::getInstance()->getProductTypes()->getAllProductTypes();

        foreach ($productTypes as $productType) {
            $attributes[$productType->id] = [
                new IntegrationField([
                    'name' => Craft::t('app', 'ID'),
                    'handle' => 'id',
                ]),
                new IntegrationField([
                    'name' => Craft::t('app', 'Title'),
                    'handle' => 'title',
                ]),
                new IntegrationField([
                    'name' => Craft::t('app', 'Slug'),
                    'handle' => 'slug',
                ]),
                new IntegrationField([
                    'name' => Craft::t('app', 'Site'),
                    'handle' => 'site',
                ]),
            ];

            if ($fieldLayout = $productType->getFieldLayout()) {
                foreach ($fieldLayout->getCustomFields() as $field) {
                    if (!$this->fieldCanBeUniqueId($field)) {
                        continue;
                    }

                    $attributes[$productType->id][] = new IntegrationField([
                        'handle' => $field->handle,
                        'name' => $field->name,
                        'type' => $this->getFieldTypeForField(get_class($field)),
                        'sourceType' => get_class($field),
                    ]);
                }
            }
        }

        return $attributes;
    }

    public function getAuthor($form)
    {
        $defaultAuthorId = $this->defaultAuthorId;

        if ($defaultAuthorId) {
            return User::find()->id($defaultAuthorId)->all();
        }

        return [Craft::$app->getUser()->getIdentity()];
    }


    // Protected Methods
    // =========================================================================

    protected function executePayload(Submission $submission): IntegrationResult
    {
        $this->beginPayloadDelivery($submission);

        if (!$this->productTypeId) {
            Integration::error($this, Craft::t('formie', 'Unable to save element integration. No `productTypeId`.'), true);

            return $this->resultForPayload(false);
        }

        try {
            $productType = Commerce::getInstance()->getProductTypes()->getProductTypeById($this->productTypeId);

            $product = $this->getElementForPayload(ProductElement::class, $this->productTypeId, $submission, [
                'typeId' => $productType->id,
            ]);

            $product->siteId = $submission->siteId;
            $product->typeId = $productType->id;

            $attributeValues = $this->getFieldMappingValues($submission, $this->attributeMapping, $this->getElementAttributes());

            // Filter empty values
            if (!$this->overwriteValues) {
                $attributeValues = $this->withoutEmptyMappedValues($attributeValues);
            }

            // Populate variant values, even if null, as Commerce expects at least a value
            $attributeValues['variants.new1.minQty'] = $attributeValues['variants.new1.minQty'] ?? null;
            $attributeValues['variants.new1.maxQty'] = $attributeValues['variants.new1.maxQty'] ?? null;

            // Commerce saves what a variant costs as its base price, and works out `price` from
            // that. Saved mappings keep using the `price` handle.
            if (array_key_exists('variants.new1.price', $attributeValues)) {
                $attributeValues['variants.new1.basePrice'] = $attributeValues['variants.new1.price'];
            }

            // Stock is held as an inventory level, which can only be set once the variant exists. Needs Commerce 5.3.
            $stock = $attributeValues['variants.new1.stock'] ?? null;
            unset($attributeValues['variants.new1.stock']);

            $inventory = Commerce::getInstance()->getInventory();
            $updateStock = is_numeric($stock)
                && empty($attributeValues['variants.new1.hasUnlimitedStock'])
                && method_exists($inventory, 'updatePurchasableInventoryLevel');

            if ($updateStock) {
                $attributeValues['variants.new1.inventoryTracked'] = true;
            }

            // Products have no author. Saved mappings can still have one.
            unset($attributeValues['author']);

            foreach (ArrayHelper::expand($attributeValues) as $productFieldHandle => $fieldValue) {
                $product->{$productFieldHandle} = $fieldValue;
            }

            // Commerce only saves a product's variants when they're marked as changed.
            $product->setDirtyAttributes(['variants']);

            $fields = $this->_getProductTypeSettings()->fields ?? [];
            $fieldValues = $this->getFieldMappingValues($submission, $this->fieldMapping, $fields);

            // Filter empty values
            if (!$this->overwriteValues) {
                $fieldValues = $this->withoutEmptyMappedValues($fieldValues);
            }

            $product->setFieldValues($this->prepareCompoundFieldValues($product, $fieldValues));

            // Although empty, because we pass via reference, we need variables
            $endpoint = '';
            $method = '';

            // Allow events to cancel sending - return as success
            if (!$this->beforeSendPayload($submission, $endpoint, $product, $method)) {
                return $this->resultForPayload(true);
            }

            if (!$product->validate()) {
                Integration::error($this, Craft::t('formie', 'Unable to validate “{type}” element integration. Error: {error}.', [
                    'type' => $this->handle,
                    'error' => Json::encode($product->getErrors()),
                ]), true);

                return $this->resultForPayload(false);
            }

            if (!Craft::$app->getElements()->saveElement($product)) {
                Integration::error($this, Craft::t('formie', 'Unable to save “{type}” element integration. Error: {error}.', [
                    'type' => $this->handle,
                    'error' => Json::encode($product->getErrors()),
                ]), true);

                return $this->resultForPayload(false);
            }

            if ($updateStock && ($variant = $product->getDefaultVariant(true))) {
                $inventory->updatePurchasableInventoryLevel($variant, (int)$stock);
            }

            $this->recordDispatchElement($product);

            // Allow events to say the response is invalid
            if (!$this->afterSendPayload($submission, '', $product, '', [])) {
                return $this->resultForPayload(true);
            }
        } catch (Throwable $e) {
            $error = Craft::t('formie', 'Element integration failed for submission “{submission}”. Error: {error} {file}:{line}', [
                'error' => Integration::getExceptionLogMessage($e),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'submission' => $submission->id,
            ]);

            Integration::error($this, $error);

            return $this->resultForPayload(IntegrationResult::fromException($e));
        }

        return $this->resultForPayload(true);
    }

    protected function defineRules(): array
    {
        $rules = parent::defineRules();

        // Validate the following when saving form settings
        $rules[] = [['productTypeId'], 'required', 'on' => [Integration::SCENARIO_FORM]];
        $rules[] = [['defaultAuthorId'], 'safe', 'on' => [Integration::SCENARIO_FORM]];

        $fields = $this->_getProductTypeSettings()->fields ?? [];

        $rules[] = [['fieldMapping'], 'validateFieldMapping', 'params' => $fields, 'when' => function($model) {
            return $model->enabled;
        }, 'on' => [Integration::SCENARIO_FORM]];

        return $rules;
    }

    protected function defineFormSettingsSchema(FormInterface $form): array
    {
        $schema = parent::defineFormSettingsSchema($form);
        $selectedProductTypeId = (string)($this->productTypeId ?? '');

        if ($selectedProductTypeId === '') {
            $selectedProductTypeId = $this->_getFirstProductTypeId();
        }

        $schema[] = SchemaHelper::comboboxField([
            'name' => 'productTypeId',
            'label' => Craft::t('formie', 'Product Type'),
            'instructions' => Craft::t('formie', 'Select a product type to map content to. This will reflect the available fields to map to.'),
            'required' => true,
            'placeholder' => Craft::t('formie', 'Select an option'),
            'options' => $this->_getProductTypeOptions(),
        ]);
        $schema[] = SchemaHelper::integrationFieldMappingField([
            'name' => 'attributeMapping',
            'label' => Craft::t('formie', 'Attribute Mapping'),
            'instructions' => Craft::t('formie', 'Choose how your form fields should map to your {label} attributes.', ['label' => 'Product']),
            'integrationLabel' => Craft::t('formie', 'Element Field'),
            'showRefreshButton' => false,
            'valueLabel' => Craft::t('formie', 'Form Field / Static Value'),
            'integrationFields' => $this->convertIntegrationFieldsToSchema($this->getElementAttributes()),
        ]);

        $productTypeSettings = $this->_getProductTypeSettings();
        $fieldMappingSchema = $this->convertIntegrationFieldsToSchema(is_object($productTypeSettings) ? ($productTypeSettings->fields ?? []) : []);
        $fieldCollections = $this->getElementFieldCollections();

        if (array_filter($fieldCollections)) {
            $schema[] = SchemaHelper::integrationFieldMappingField([
                'name' => 'fieldMapping',
                'label' => Craft::t('formie', 'Field Mapping'),
                'instructions' => Craft::t('formie', 'Choose how your form fields should map to your {label} fields.', ['label' => 'Product']),
                'integrationLabel' => Craft::t('formie', 'Element Field'),
                'showRefreshButton' => false,
                'valueLabel' => Craft::t('formie', 'Form Field / Static Value'),
                'selectedCollectionField' => 'productTypeId',
                'integrationFieldCollections' => $this->convertFieldCollectionsToSchema($fieldCollections),
                'integrationFields' => $fieldMappingSchema,
            ]);
        }

        $schema[] = SchemaHelper::lightswitchField([
            'name' => 'overwriteValues',
            'label' => Craft::t('formie', 'Overwrite Content'),
            'instructions' => Craft::t('formie', 'Whether to overwrite existing content, even if empty values are provided.'),
        ]);
        $schema[] = SchemaHelper::lightswitchField([
            'name' => 'updateElement',
            'label' => Craft::t('formie', 'Update Products'),
            'instructions' => Craft::t('formie', 'Whether this integration should update an existing product if found, or always create a new product.'),
        ]);

        $updateAttributes = $this->getUpdateAttributes();
        $updateMappingSchema = $this->convertIntegrationFieldsToSchema($updateAttributes[$selectedProductTypeId] ?? []);

        if ($updateAttributes) {
            $schema[] = SchemaHelper::integrationFieldMappingField([
                'name' => 'updateElementMapping',
                'label' => Craft::t('formie', 'Update Element Mapping'),
                'instructions' => Craft::t('formie', 'Select the fields you want to use to check for existing elements. Formie will look for existing elements with the attributes chosen and the values provided in the submission.'),
                'if' => 'updateElement',
                'integrationLabel' => Craft::t('formie', 'Element Field'),
                'showRefreshButton' => false,
                'showUnavailableFields' => true,
                'valueLabel' => Craft::t('formie', 'Form Field / Static Value'),
                'selectedCollectionField' => 'productTypeId',
                'integrationFieldCollections' => $this->convertFieldCollectionsToSchema($updateAttributes),
                'integrationFields' => $updateMappingSchema,
            ]);
        }

        return $schema;
    }


    // Private Methods
    // =========================================================================

    private function _getProductTypeSettings()
    {
        $productTypes = $this->getConfigValue('elements');

        return ArrayHelper::firstWhere($productTypes, 'id', $this->productTypeId);
    }

    private function _getProductTypeOptions(): array
    {
        $options = [];
        $elements = $this->getConfigValue('elements');

        if (is_array($elements)) {
            foreach ($elements as $item) {
                $id = $item->id ?? $item['id'] ?? null;
                $name = $item->name ?? $item['name'] ?? null;

                if ($id !== null && $name !== null) {
                    $options[] = ['label' => (string)$name, 'value' => (string)$id];
                }
            }
        }

        return $options;
    }

    private function _getFirstProductTypeId(): string
    {
        $elements = $this->getConfigValue('elements');

        if (is_array($elements) && !empty($elements)) {
            $first = reset($elements);
            $id = $first->id ?? $first['id'] ?? null;

            return $id !== null ? (string)$id : '';
        }

        return '';
    }
}
