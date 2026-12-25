<?php
namespace verbb\formie\fields;

use verbb\formie\Formie;
use verbb\formie\base\ElementField;
use verbb\formie\fields\definitions\FieldReferenceValue;
use verbb\formie\helpers\SchemaHelper;
use verbb\formie\references\ReferenceType;

use Craft;
use craft\base\ElementInterface;
use craft\helpers\UrlHelper;

use craft\commerce\elements\Product;
use craft\commerce\fields\Products as CommerceProducts;
use craft\commerce\gql\arguments\elements\Product as ProductArguments;
use craft\commerce\gql\interfaces\elements\Product as ProductInterface;
use craft\commerce\Plugin as Commerce;
use GraphQL\Type\Definition\Type;

// Prevent a fatal error if the Commerce class doesn't exist. This is because fields are used
// at very low-level Craft calls, which can mess things up when encountered.
if (!class_exists(CommerceProducts::class)) {
    return;
}

class Products extends ElementField
{
    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return Craft::t('formie', 'Products');
    }

    public static function getSvgIconPath(): string
    {
        return 'formie/_formfields/products/icon.svg';
    }

    public static function elementType(): string
    {
        return Product::class;
    }

    public static function getRequiredPlugins(): array
    {
        return [
            ['handle' => 'commerce', 'version' => '4.0.0'],
        ];
    }


    // Public Methods
    // =========================================================================

    public function __construct(array $config = [])
    {
        // Setuo defaults for some values which can't in in the property definition
        $config['placeholder'] = $config['placeholder'] ?? Craft::t('formie', 'Select a product');

        parent::__construct($config);
    }

    public function init(): void
    {
        // Enforce any required plugin before creating the field, but not before Craft is ready
        Craft::$app->onInit(function() {
            Formie::$plugin->getFields()->checkRequiredPlugin($this);
        });

        parent::init();
    }

    public function getFieldTypeConfigData(): array
    {
        $options = $this->getSourceOptions();

        return [
            'warning' => count($options) === 0 ? Craft::t('formie', 'No product types available. View [product type settings]({link}).', ['link' => UrlHelper::cpUrl('commerce/settings/producttypes')]) : false,
        ];
    }

    public function defineFormBuilderPreviewSchema(): array
    {
        return [
            SchemaHelper::previewElementField(),
        ];
    }

    public function defineLabelSourceOptions(): array
    {
        $options = [
            ['value' => 'title', 'label' => Craft::t('app', 'Title')],
            ['value' => 'defaultSku', 'label' => Craft::t('app', 'SKU')],
            ['value' => 'defaultPrice', 'label' => Craft::t('app', 'Price')],
            ['value' => 'defaultHeight', 'label' => Craft::t('app', 'Height')],
            ['value' => 'defaultLength', 'label' => Craft::t('app', 'Length')],
            ['value' => 'defaultWidth', 'label' => Craft::t('app', 'Width')],
            ['value' => 'defaultWeight', 'label' => Craft::t('app', 'Weight')],
            ['value' => 'postDate', 'label' => Craft::t('app', 'Post Date')],
            ['value' => 'expiryDate', 'label' => Craft::t('app', 'Expiry Date')],
        ];

        $extraOptions = [];

        foreach ($this->availableSources() as $source) {
            if (!isset($source['heading'])) {
                $typeId = $source['criteria']['typeId'] ?? null;

                if ($typeId && !is_array($typeId)) {
                    $productType = Commerce::getInstance()->getProductTypes()->getProductTypeById($typeId);

                    $fields = $this->getStringCustomFieldOptions($productType->getCustomFields());

                    $extraOptions[] = $fields;
                }
            }
        }

        return array_merge($options, ...$extraOptions);
    }

    public function getSettingGqlTypes(): array
    {
        return array_merge(parent::getSettingGqlTypes(), [
            'defaultProduct' => [
                'name' => 'defaultProduct',
                'type' => ProductInterface::getType(),
                'args' => ProductArguments::getArguments(),
                'resolve' => function($class) {
                    return $class->getDefaultValueQuery() ? $class->getDefaultValueQuery()->one() : null;
                },
            ],
            'products' => [
                'name' => 'products',
                'type' => Type::listOf(ProductInterface::getType()),
                'args' => ProductArguments::getArguments(),
                'resolve' => function($class) {
                    return $class->getElementsQuery()->all();
                },
            ],
        ]);
    }

    public function defineFormBuilderGeneralSchema(): array
    {
        $options = $this->getSourceOptions();

        return [
            SchemaHelper::labelField(),
            SchemaHelper::textField([
                'label' => Craft::t('formie', 'Placeholder'),
                'instructions' => Craft::t('formie', 'The option shown initially, when no option is selected.'),
                'name' => 'placeholder',
                'validation' => 'required',
                'required' => true,
                'if' => 'displayType == "dropdown"',
            ]),
            SchemaHelper::checkboxSelectField([
                'label' => Craft::t('formie', 'Sources'),
                'instructions' => Craft::t('formie', 'Which sources do you want to select products from?'),
                'name' => 'sources',
                'showAllOption' => true,
                'options' => $options,
                'validation' => 'required',
                'required' => true,
                'element-class' => count($options) < 2 ? 'hidden' : false,
                'warning' => count($options) < 2 ? Craft::t('formie', 'No product types available. View [product type settings]({link}).', ['link' => UrlHelper::cpUrl('commerce/settings/producttypes')]) : false,
            ]),
            SchemaHelper::elementSelectField([
                'label' => Craft::t('formie', 'Default Value'),
                'instructions' => Craft::t('formie', 'Select a default product to be selected.'),
                'name' => 'defaultValue',
                'selectionLabel' => Craft::t('formie', 'Choose'),
                'config' => [
                    'jsClass' => $this->cpInputJsClass,
                    'elementType' => static::elementType(),
                ],
            ]),
        ];
    }

    public function defineFormBuilderSettingsSchema(): array
    {
        return [
            SchemaHelper::prefillQueryParam(),
            SchemaHelper::includeInEmailFieldSummariesField(),
            SchemaHelper::emailFieldSummaryValue(),
            SchemaHelper::numberField([
                'label' => Craft::t('formie', 'Limit'),
                'instructions' => Craft::t('formie', 'Limit the number of selectable products.'),
                'name' => 'limit',
            ]),
            SchemaHelper::numberField([
                'label' => Craft::t('formie', 'Limit Options'),
                'instructions' => Craft::t('formie', 'Limit the number of available products.'),
                'name' => 'optionLimit',
            ]),
            SchemaHelper::selectField([
                'label' => Craft::t('formie', 'Label Source'),
                'instructions' => Craft::t('formie', 'Select what to use as the label for each product.'),
                'name' => 'labelSource',
                'options' => $this->getLabelSourceOptions(),
            ]),
            SchemaHelper::selectField([
                'label' => Craft::t('formie', 'Options Order'),
                'instructions' => Craft::t('formie', 'Select what order to show products by.'),
                'name' => 'orderBy',
                'options' => $this->getOrderByOptions(),
            ]),
        ];
    }

    public function defineFormBuilderValidationSchema(): array
    {
        return [
            SchemaHelper::requiredField(),
            SchemaHelper::requiredValidationMessage(),
        ];
    }

    public function defineFormBuilderAppearanceSchema(): array
    {
        return [
            SchemaHelper::visibility(),
            SchemaHelper::selectField([
                'label' => Craft::t('formie', 'Display Type'),
                'instructions' => Craft::t('formie', 'Set different display layouts for this field.'),
                'name' => 'displayType',
                'options' => [
                    ['label' => Craft::t('formie', 'Dropdown'), 'value' => 'dropdown'],
                    ['label' => Craft::t('formie', 'Checkboxes'), 'value' => 'checkboxes'],
                    ['label' => Craft::t('formie', 'Radio Buttons'), 'value' => 'radio'],
                ],
            ]),
            ...$this->defineElementFieldMultiSelectAppearanceSchema(),
            ...$this->defineElementFieldSearchableDropdownAppearanceSchema(),
            SchemaHelper::labelPosition($this),
            SchemaHelper::instructions(),
            SchemaHelper::instructionsPosition($this),
            SchemaHelper::errorMessagePosition($this),
        ];
    }

    public function defineFormBuilderAdvancedSchema(): array
    {
        return [
            SchemaHelper::handleField(),
            SchemaHelper::cssClasses(),
            SchemaHelper::containerAttributesField(),
            SchemaHelper::inputAttributesField(),
        ];
    }

    public function defineFormBuilderConditionsSchema(): array
    {
        return [
            SchemaHelper::enableConditionsField(),
            SchemaHelper::conditionsField(),
        ];
    }

    public function resolveElementProperty(ElementInterface $element, string $property): mixed
    {
        $value = parent::resolveElementProperty($element, $property);

        if ($value !== null || !$element instanceof Product) {
            return $value;
        }

        // A product has no price or SKU of its own, so use its default variant's.
        return match (trim($property)) {
            'price' => $element->defaultPrice,
            'sku' => $element->defaultSku ?: $element->getDefaultVariant(true)?->getSku(),
            default => null,
        };
    }


    // Protected Methods
    // =========================================================================

    protected function definePrimaryOptionReferenceTypes(): array
    {
        return [
            ReferenceType::Text,
            ReferenceType::Number,
        ];
    }

    protected function defineReferenceValues(): array
    {
        return [
            ...parent::defineReferenceValues(),
            FieldReferenceValue::selector('price', Craft::t('formie', 'Price'), [ReferenceType::Number, ReferenceType::Text], supportsFieldSelect: false),
            FieldReferenceValue::selector('sku', Craft::t('formie', 'SKU'), supportsFieldSelect: false),
            // A product has no quantity to give. This stays so that saved references keep resolving to nothing.
            FieldReferenceValue::selector('quantity', Craft::t('formie', 'Quantity'), [ReferenceType::Number, ReferenceType::Text], supportsFieldSelect: false, supportsVariablePicker: false),
        ];
    }
}
