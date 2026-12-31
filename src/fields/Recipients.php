<?php
namespace verbb\formie\fields;

use verbb\formie\Formie;
use verbb\formie\base\DisplayTypeFieldInterface;
use verbb\formie\base\Field;
use verbb\formie\base\FieldInterface;
use verbb\formie\base\IntegrationInterface;
use verbb\formie\base\OptionsField;
use verbb\formie\base\PreviewableFieldInterface;
use verbb\formie\elements\Form;
use verbb\formie\elements\Submission;
use verbb\formie\fields\definitions\FieldReferenceValue;
use verbb\formie\fields\definitions\FieldValueType;
use verbb\formie\fields\Hidden as HiddenField;
use verbb\formie\fields\traits\PresentationFieldConfigTrait;
use verbb\formie\fields\traits\SearchableDropdownFieldTrait;
use verbb\formie\fields\values\OptionValue;
use verbb\formie\fields\values\RecipientsFieldValue;
use verbb\formie\gql\types\generators\FieldOptionGenerator;
use verbb\formie\helpers\FieldOptionHelper;
use verbb\formie\helpers\OptionsMode;
use verbb\formie\helpers\RecipientOptionSelectionHelper;
use verbb\formie\helpers\RecipientTokenHelper;
use verbb\formie\helpers\SchemaHelper;
use verbb\formie\models\IntegrationField;
use verbb\formie\models\OptionSource;
use verbb\formie\models\SlotTag;
use verbb\formie\options\IntegrationOptionSourceHelper;
use verbb\formie\options\OptionResolvableInterface;
use verbb\formie\options\OptionSourceConfigHelper;
use verbb\formie\options\OptionSourceContext;
use verbb\formie\options\OptionSourceFieldInterface;
use verbb\formie\options\OptionSourceProviderHelper;
use verbb\formie\positions\Hidden as HiddenPosition;
use verbb\formie\references\ReferenceCondition;
use verbb\formie\references\ReferenceType;
use verbb\formie\theme\context\RenderContext;

use Craft;
use craft\base\ElementInterface;
use craft\errors\GqlException;
use craft\helpers\Json;

use yii\validators\EmailValidator;

use ReflectionClass;
use ReflectionProperty;

use Faker\Generator as FakerFactory;
use GraphQL\Type\Definition\Type;

class Recipients extends Field implements DisplayTypeFieldInterface, PreviewableFieldInterface, OptionResolvableInterface, OptionSourceFieldInterface
{
    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return Craft::t('formie', 'Recipients');
    }

    public static function getSvgIconPath(): string
    {
        return 'formie/_formfields/recipients/icon.svg';
    }

    public static function supportsGqlConfigProvider(): bool
    {
        return true;
    }

    public static function gqlContentMutationArgumentTypeFromConfig(array $config): Type|array
    {
        $settings = Formie::$plugin->getFields()->getFieldConfigSettings($config);

        return ($settings['displayType'] ?? null) === 'checkboxes'
            ? Type::listOf(Type::string())
            : Type::string();
    }

    public static function gqlContentTypeFromConfig(array $config): Type|array
    {
        return self::_gqlContentType($config['handle'] ?? '', static fn(): FieldInterface => Formie::$plugin->getFields()->hydrateField($config));
    }


    // Traits
    // =========================================================================

    use PresentationFieldConfigTrait;
    use SearchableDropdownFieldTrait;


    // Properties
    // =========================================================================

    /**
     * When true, static recipient options may keep legacy Formie 2 values where the
     * label and value were the same non-email string (e.g. enquiry routing labels).
     */
    public static bool $relaxLegacyOptionValidation = false;
    public ?string $emailFieldSummaryValue = 'value';
    public string $displayType = 'hidden';
    public ?string $layout = 'vertical';
    public array $options = [];
    public string $optionsMode = OptionsMode::STATIC;
    public ?array $optionSource = null;


    // Public Methods
    // =========================================================================

    public function __construct(array $config = [])
    {
        // An explicit empty position inherits the form default.
        if (!array_key_exists('labelPosition', $config)) {
            $config['labelPosition'] = HiddenPosition::class;
        }

        $config['optionsMode'] = OptionsMode::normalize($config['optionsMode'] ?? null);
        $config['optionSource'] = OptionSourceConfigHelper::normalizeOptionSource(
            $config['optionSource'] ?? null,
            $config['optionsMode'],
            OptionSourceConfigHelper::allowedTypesForFieldClass(static::class),
        );

        if ($config['optionsMode'] === OptionsMode::DYNAMIC && $config['optionSource'] === null) {
            $config['optionsMode'] = OptionsMode::STATIC;
        }

        if (isset($config['options']) && is_array($config['options'])) {
            $config['options'] = FieldOptionHelper::sanitizeRecipientPlaceholderOptions($config['options']);
        }

        if (
            $config['optionsMode'] === OptionsMode::DYNAMIC
            && ($config['optionSource']['type'] ?? null) === 'integration'
            && !IntegrationOptionSourceHelper::providerSupportsUsage(
                (string)($config['optionSource']['provider'] ?? ''),
                IntegrationOptionSourceHelper::USAGE_RECIPIENTS,
            )
        ) {
            $config['optionSource'] = null;
            $config['optionsMode'] = OptionsMode::STATIC;
        }

        if (
            $config['optionsMode'] === OptionsMode::DYNAMIC
            && ($config['optionSource']['type'] ?? null) === 'provider'
            && !OptionSourceProviderHelper::providerSupportsUsage(
                (string)($config['optionSource']['provider'] ?? ''),
                OptionSourceProviderHelper::USAGE_RECIPIENTS,
            )
        ) {
            $config['optionSource'] = null;
            $config['optionsMode'] = OptionsMode::STATIC;
        }

        parent::__construct($config);
    }

    public function fieldKind(): string
    {
        return match ($this->displayType) {
            'dropdown' => self::KIND_SELECT,
            'checkboxes' => self::KIND_CHECKBOX_GROUP,
            'radio' => self::KIND_RADIO_GROUP,
            default => self::KIND_HIDDEN,
        };
    }

    public function getIsHidden(): bool
    {
        return $this->displayType === 'hidden';
    }

    public function normalizeValueFromRequest(mixed $value, ?ElementInterface $element): mixed
    {
        if ($this->displayType === 'hidden') {
            $value = $this->_hiddenRequestValue($value, $element);
        }

        return parent::normalizeValueFromRequest($value, $element);
    }

    public function normalizeValue(mixed $value, ?ElementInterface $element): mixed
    {
        $value = $this->_resolveRecipientInput($value);
        $value = parent::normalizeValue($value, $element);

        if ($value instanceof RecipientsFieldValue) {
            return $value;
        }

        // For fields that store their content as JSON for arrays (checkboxes), convert it
        if (is_string($value) && ($value === '' || Json::isJsonObject($value))) {
            $value = Json::decodeIfJson($value);
        }

        // For non-hidden fields, ensure we cast to option field data
        if ($this->displayType !== 'hidden') {
            $selectedRecipients = RecipientOptionSelectionHelper::normalizeSelections($value);

            $options = [];
            $optionsById = [];
            $optionsByValue = [];

            foreach ($this->_getResolvedRecipientOptionRows() as $option) {
                $selected = RecipientOptionSelectionHelper::isOptionSelected($option, $selectedRecipients);
                $options[] = new OptionValue($option['label'], $option['value'], $selected, true);
                $optionsById[$option['id']] = $option;

                if (!array_key_exists($option['value'], $optionsByValue)) {
                    $optionsByValue[$option['value']] = $option;
                }
            }

            if (in_array($this->displayType, ['dropdown', 'radio'])) {
                $selection = reset($selectedRecipients) ?: null;
                $option = RecipientOptionSelectionHelper::resolveSelectionOption($selection, $optionsById, $optionsByValue);
                $selection = RecipientOptionSelectionHelper::canonicalSelection($selection, $option);
                $selectedValue = $selection['value'] ?? null;
                // An empty answer isn't an invalid recipient. Required fields are enforced by their own rule.
                $valid = $selection === null || $option !== null;
                $label = $selection['label'] ?? ($option['label'] ?? null);
                $value = new RecipientsFieldValue($selectedValue, $label, $valid, [], $options);
            } elseif ($this->displayType === 'checkboxes') {
                $selectedOptions = [];

                foreach ($selectedRecipients as $selection) {
                    $option = RecipientOptionSelectionHelper::resolveSelectionOption($selection, $optionsById, $optionsByValue);
                    $selection = RecipientOptionSelectionHelper::canonicalSelection($selection, $option);
                    $valid = $option !== null;
                    $label = $selection['label'] ?? ($option['label'] ?? null);
                    $selectedOptions[] = new OptionValue($label, $selection['value'], true, $valid);
                }

                $value = new RecipientsFieldValue(null, null, true, $selectedOptions, $options, multiple: true);
            }
        } elseif ($value !== null) {
            // Ensure we're always dealing with real values. Fake values are used on front-end render.
            // Fake values will exist here if validation for the element fails.
            $value = $this->_resolveRecipientInput($value);
            $value = new RecipientsFieldValue($value);
        }

        return $value;
    }

    public function serializeValueForClientInput(mixed $value, ?ElementInterface $element = null): mixed
    {
        if ($value === null) {
            return null;
        }

        if ($this->displayType === 'hidden') {
            return RecipientTokenHelper::encodeHidden($value->value);
        }

        $tokens = [];
        $selections = $this->displayType === 'checkboxes'
            ? array_map(static fn($option) => ['value' => $option->value, 'label' => $option->label], $value->all())
            : [['value' => $value->value, 'label' => $value->label]];

        foreach ($selections as $selection) {
            if ($selection['value'] === null || $selection['value'] === '') {
                continue;
            }

            $token = $selection['value'];

            foreach ($this->_getResolvedRecipientOptionRows() as $option) {
                if ($option['value'] === $selection['value'] && ($selection['label'] === null || $option['label'] === $selection['label'])) {
                    $token = RecipientTokenHelper::encodeOption($option);

                    break;
                }
            }

            $tokens[] = $token;
        }

        return $this->displayType === 'checkboxes' ? $tokens : ($tokens[0] ?? null);
    }

    public function defineFormBuilderPreviewSchema(): array
    {
        return [
            SchemaHelper::previewRecipients(),
        ];
    }

    public function getMulti(): bool
    {
        return $this->displayType === 'checkboxes';
    }

    /** @deprecated Selection cardinality is determined by displayType. */
    public function getMultiple(): bool
    {
        return $this->displayType === 'checkboxes';
    }

    /** @deprecated Retained for legacy configuration; displayType determines cardinality. */
    public function setMultiple(?bool $value): void
    {
        Craft::$app->getDeprecator()->log(__METHOD__, 'Recipients selection cardinality is determined by displayType.');
    }

    public function options(): array
    {
        return $this->options;
    }

    public function getResolvedOptions(): array
    {
        if ($this->getOptionsMode() !== OptionsMode::DYNAMIC) {
            return $this->options();
        }

        if (!Formie::$plugin) {
            return $this->options();
        }

        return Formie::$plugin->getOptionSources()->resolveRows($this, new OptionSourceContext(
            scope: Craft::$app->getRequest()->getIsCpRequest()
                ? OptionSourceContext::SCOPE_BUILDER
                : OptionSourceContext::SCOPE_RENDER,
        ));
    }

    public function getOptionsMode(): string
    {
        return OptionsMode::normalize($this->optionsMode);
    }

    public function getOptionSource(): ?OptionSource
    {
        return OptionSource::fromConfig($this->optionSource);
    }

    public function settingsAttributes(): array
    {
        $attributes = parent::settingsAttributes();
        $attributes[] = 'displayType';
        $attributes[] = 'layout';
        $attributes[] = 'options';
        $attributes[] = 'optionsMode';
        $attributes[] = 'optionSource';
        $attributes[] = 'useSearchable';
        $attributes[] = 'searchableOptionLimit';

        return $attributes;
    }

    public function getFieldOptions(): array
    {
        // Do not expose email addresses in front-end HTML. Tokens are encrypted
        // typed payloads rather than row indexes so dynamic source ordering can change safely.
        $options = [];

        foreach ($this->_getResolvedRecipientOptionRows() as $key => $value) {
            $options[$key] = $value;

            if ($options[$key]['value']) {
                $options[$key]['value'] = RecipientTokenHelper::encodeOption($value, $key);
            }
        }

        return $options;
    }

    /**
     * Saved rules name a choice by its address, as the builder offers it, or by the `id:N` option index that Formie 2 and 3
     * stored. Submitted values project to signed tokens, so a rule is compared through the option's current token. This only
     * reads rules an admin saved: a submitted `id:N` is still not a selection.
     */
    public function getConditionComparisonValue(mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map(fn(mixed $item): mixed => $this->getConditionComparisonValue($item), $value);
        }

        if (!is_string($value) || $value === '' || $this->displayType === 'hidden') {
            return $value;
        }

        if (preg_match('/^id:(\d+)$/D', $value, $matches)) {
            $option = $this->getOptionsMode() === OptionsMode::STATIC ? ($this->options()[(int)$matches[1]] ?? null) : null;

            if (!is_array($option) || isset($option['optgroup'])) {
                return $value;
            }

            // The placeholder has no token, and matches when nothing is selected.
            return (string)($option['value'] ?? '') === '' ? '' : RecipientTokenHelper::encodeOption(RecipientOptionSelectionHelper::optionRows([$option])[0]);
        }

        foreach ($this->_getResolvedRecipientOptionRows() as $option) {
            if ($option['value'] === $value) {
                return RecipientTokenHelper::encodeOption($option);
            }
        }

        return $value;
    }

    public function getFormBuilderSettings(): array
    {
        $settings = parent::getFormBuilderSettings();

        if ($this->getOptionsMode() !== OptionsMode::STATIC) {
            // Builder preview rows are preview-only; recipients must use obfuscated
            // values here just like the front-end render path.
            $previewOptions = $this->getFieldOptions();

            if ($previewOptions) {
                $settings['_previewOptions'] = $previewOptions;
            }
        }

        return $settings;
    }

    public function getCpEditConfig(): array
    {
        $config = parent::getCpEditConfig();

        if ($this->getOptionsMode() !== OptionsMode::STATIC) {
            // CP submission editing consumes the CP edit config rather than
            // the full front-end payload, so expose resolved dynamic rows there too.
            $options = $this->getFieldOptions();
            $config['options'] = $options;
            $config['settings']['options'] = $options;
        }

        return $config;
    }

    public function getInputTemplateVariables(Form $form, mixed $value): array
    {
        $inputOptions = parent::getInputTemplateVariables($form, $value);

        // When rendering the value **always** swap out the real values with obscured ones
        $inputOptions['value'] = $this->serializeValueForClientInput($this->normalizeValue($value, null));

        return $inputOptions;
    }

    public function getDisplayTypeFieldConfig(): array
    {
        $config = [
            'options' => $this->getFieldOptions(),
            'layout' => $this->layout,
            'useSearchable' => $this->useSearchable,
            'searchableOptionLimit' => $this->searchableOptionLimit,
        ];

        // Carry across the existing nested-field context, but preserve the namespace already applied to this field clone.
        if ($this->getParentField()) {
            // Note the order here is important for repeaters and other nested fields.
            $config['parentField'] = $this->getParentField();
        }

        $config['namespace'] = $this->getNamespace();

        $class = new ReflectionClass($this);

        foreach ($class->getProperties(ReflectionProperty::IS_PUBLIC) as $property) {
            if (!$property->isStatic() && $property->class === Field::class) {
                $config[$property->getName()] = $this->{$property->getName()};
            }
        }

        return $config;
    }

    public function getPresentationDisplayType(): string
    {
        return $this->displayType;
    }

    public function getDisplayTypeField(): ?FieldInterface
    {
        return $this->resolvePresentationField(
            $this->getPresentationDisplayType(),
            $this->getDisplayTypeFieldConfig(),
        );
    }

    public function getDefaultValue(): mixed
    {
        $value = parent::getDefaultValue() ?? $this->defaultValue;

        // If the default value from the parent field (query params, etc.) is empty, use the default values
        // set in the field option settings.
        if (!$this->getIsHidden() && $value === '') {
            $value = [];

            foreach ($this->getResolvedOptions() as $option) {
                if (FieldOptionHelper::isOptionDefault($option)) {
                    $value[] = $option['value'];
                }
            }

            if ($this->displayType !== 'checkboxes') {
                $value = $value[0] ?? '';
            }
        }

        return $value;
    }

    public function getElementValidationRules(): array
    {
        $rules = parent::getElementValidationRules();

        if (!$this->getIsHidden()) {
            $rules[] = [$this->handle, 'validateVisibleRecipientOptions', 'skipOnEmpty' => false];
        }

        return $rules;
    }

    public function validateVisibleRecipientOptions(ElementInterface $element): void
    {
        $value = $element->getFieldValue($this->valueKey());

        if (!$value instanceof RecipientsFieldValue) {
            return;
        }

        if (in_array($this->displayType, ['dropdown', 'radio'], true) && !$value->valid) {
            $element->addError($this->valueKey(), Craft::t('formie', 'Select a valid recipient.'));

            return;
        }

        if ($this->displayType !== 'checkboxes') {
            return;
        }

        foreach ($value->all() as $option) {
            if ($option instanceof OptionValue && !$option->valid) {
                $element->addError($this->valueKey(), Craft::t('formie', 'Select only valid recipients.'));

                return;
            }
        }
    }

    /** @deprecated Use normalizeFieldValue() and the normalized value's value/values() accessors. */
    public function getRealValue($value)
    {
        Craft::$app->getDeprecator()->log(__METHOD__, 'Use normalizeFieldValue() and its value/values() accessors.');
        $resolved = $this->_resolveRecipientInput($value);

        if (is_array($resolved) && array_key_exists('value', $resolved)) {
            return $resolved['value'];
        }

        return $resolved;
    }

    /** @deprecated Use serializeValueForClientInput() with a normalized value. */
    public function getFakeValue($value)
    {
        Craft::$app->getDeprecator()->log(__METHOD__, 'Use serializeValueForClientInput() with a normalized value.');
        $normalized = $this->normalizeValue($value, null);

        if ($normalized instanceof RecipientsFieldValue) {
            return $this->serializeValueForClientInput($normalized);
        }

        return $value;
    }

    public function getPreviewHtml(mixed $value, ElementInterface $element): string
    {
        if ($value instanceof RecipientsFieldValue) {
            return $this->renderPreviewText(implode(', ', $value->labels()));
        }

        return parent::getPreviewHtml($value, $element);
    }

    public function getSettingGqlTypes(): array
    {
        return array_merge(parent::getSettingGqlTypes(), $this->defineSearchableDropdownLimitGqlType(), [
            'displayType' => [
                'name' => 'displayType',
                'type' => Type::string(),
            ],
            'multiple' => [
                'name' => 'multiple',
                'type' => Type::boolean(),
                'deprecationReason' => 'Selection cardinality is determined by displayType.',
                'resolve' => static fn(self $field): bool => $field->displayType === 'checkboxes',
            ],
            'useSearchable' => [
                'name' => 'useSearchable',
                'type' => Type::boolean(),
            ],
            'options' => [
                'name' => 'options',
                'type' => Type::listOf(FieldOptionGenerator::generateType()),
                // A public schema is read by the browser, so it gets the same tokens as the rendered form.
                'resolve' => static fn(self $field): array => self::_isPublicGqlSchema() ? $field->getFieldOptions() : $field->options,
            ],
            'defaultValue' => [
                'name' => 'defaultValue',
                'type' => Type::string(),
                'description' => 'The field’s default value as a string. Some fields have different fields for their default value.',
                'resolve' => static fn(self $field): mixed => self::_isPublicGqlSchema() ? $field->_getPublicGqlValue($field->defaultValue) : $field->defaultValue,
            ],
        ]);
    }

    public function getContentGqlType(): Type|array
    {
        return self::_gqlContentType($this->handle, fn(): FieldInterface => $this);
    }

    public function getContentGqlMutationArgumentType(): Type|array
    {
        if ($this->displayType === 'checkboxes') {
            return Type::listOf(Type::string());
        }

        return Type::string();
    }

    public function defineFormBuilderGeneralSchema(): array
    {
        return [
            SchemaHelper::labelField(),
            SchemaHelper::selectField([
                'label' => Craft::t('formie', 'Display Type'),
                'instructions' => Craft::t('formie', 'Set different display layouts for this field.'),
                'name' => 'displayType',
                'options' => [
                    ['label' => Craft::t('formie', 'Hidden'), 'value' => 'hidden'],
                    ['label' => Craft::t('formie', 'Dropdown'), 'value' => 'dropdown'],
                    ['label' => Craft::t('formie', 'Checkboxes'), 'value' => 'checkboxes'],
                    ['label' => Craft::t('formie', 'Radio Buttons'), 'value' => 'radio'],
                ],
            ]),
            $this->defineSearchableDropdownSettingSchema([
                'if' => 'displayType == "dropdown"',
            ]),
            $this->defineSearchableDropdownLimitSettingSchema([
                'if' => 'displayType == "dropdown" && useSearchable',
            ]),
            SchemaHelper::optionDynamicSettingsField([
                'fieldType' => static::class,
                'sourceTypes' => ['static', 'provider', 'integration'],
                'sourceUsage' => OptionSourceProviderHelper::USAGE_RECIPIENTS,
                'label' => Craft::t('formie', 'Options'),
                'instructions' => Craft::t('formie', 'Define the available options for users to select from.'),
                'resolveAction' => 'formie/fields/resolve-option-source',
                'detachAction' => 'formie/fields/detach-option-source',
                'hasRegisteredOptionSources' => Formie::$plugin->getOptionSources()->hasRegisteredOptionSources(OptionSourceProviderHelper::USAGE_RECIPIENTS),
                'registeredConfigAction' => 'formie/fields/get-registered-option-source-config',
                'hasIntegrationOptionSources' => Formie::$plugin->getOptionSources()->hasIntegrationOptionSources(IntegrationOptionSourceHelper::USAGE_RECIPIENTS),
                'integrationConfigAction' => 'formie/fields/get-integration-option-source-config',
                'if' => 'displayType != "hidden"',
            ]),
            SchemaHelper::tableField([
                'label' => Craft::t('formie', 'Static Options'),
                'instructions' => Craft::t('formie', 'Add, remove, or reorder option rows manually.'),
                'name' => 'options',
                'validation' => 'required|uniqueTableCellLabel|requiredTableCellLabel|requiredTableCellValue',
                'if' => 'displayType != "hidden" && optionsMode == "static"',
                'newRowDefaults' => [
                    'default' => false,
                ],
                'columns' => [
                    [
                        'type' => 'text',
                        'name' => 'label',
                        'label' => Craft::t('formie', 'Option Label'),
                        'required' => true,
                    ],
                    [
                        'type' => 'value',
                        'name' => 'value',
                        'label' => Craft::t('formie', 'Email'),
                        'source' => 'label',
                    ],
                    [
                        'type' => 'radio',
                        'name' => 'default',
                        'label' => Craft::t('formie', 'Default'),
                        'allowUnselect' => true,
                    ],
                ],
            ]),
        ];
    }

    public function defineFormBuilderSettingsSchema(): array
    {
        return [
            SchemaHelper::prefillQueryParam(),
            SchemaHelper::includeInEmailFieldSummariesField(),
            SchemaHelper::emailFieldSummaryValue([
                'if' => 'displayType != "hidden"',
                'options' => [
                    ['label' => Craft::t('formie', 'Label'), 'value' => 'label'],
                    ['label' => Craft::t('formie', 'Value'), 'value' => 'value'],
                ],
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
            SchemaHelper::enableContentEncryptionField(),
        ];
    }

    public function defineFormBuilderConditionsSchema(): array
    {
        return [
            SchemaHelper::enableConditionsField(),
            SchemaHelper::conditionsField(),
        ];
    }

    public function validateOptions(): void
    {
        if ($this->getIsHidden() || $this->getOptionsMode() !== OptionsMode::STATIC) {
            return;
        }

        $labels = [];
        $hasDuplicateLabels = false;
        $emailValidator = new EmailValidator();

        foreach ($this->options as &$option) {
            if (OptionsField::isOptionHidden($option)) {
                continue;
            }

            $label = (string)($option['label'] ?? '');
            $value = (string)($option['value'] ?? '');

            if ($value === '') {
                continue;
            }

            if (isset($labels[$label])) {
                $option['label'] = [
                    'value' => $label,
                    'hasErrors' => true,
                ];

                $hasDuplicateLabels = true;
            }

            $labels[$label] = true;

            foreach ($this->_parseRecipientEmails($value) as $email) {
                if ($emailValidator->validate($email)) {
                    continue;
                }

                // Formie 2 and 3 forms route enquiries with options whose value is their own label, and notification
                // conditions decide who is sent the email. Keep accepting those, but not a mistyped address.
                if ($value === $label && (static::$relaxLegacyOptionValidation || !str_contains($value, '@'))) {
                    continue 2;
                }

                $option['value'] = [
                    'value' => $value,
                    'hasErrors' => true,
                ];
                $this->addError('options', Craft::t('formie', '“{email}” is not a valid email address.', [
                    'email' => $email,
                ]));

                break;
            }
        }

        unset($option);

        if ($hasDuplicateLabels) {
            $this->addError('options', Craft::t('app', 'All option labels must be unique.'));
        }
    }


    // Protected Methods
    // =========================================================================

    protected function definePresentationFieldClassMap(): array
    {
        $config = $this->defaultPresentationFieldClassMap();
        $config['hidden'] = HiddenField::class;

        return $config;
    }

    protected function defineValueType(): FieldValueType
    {
        return FieldValueType::object(RecipientsFieldValue::class);
    }

    protected function defineValueForCondition(mixed $value, Submission $submission): mixed
    {
        return $this->serializeValueForClientInput($value, $submission);
    }

    protected function defineValueAsData(mixed $value, ?ElementInterface $element = null): mixed
    {
        return $value?->multiple ? $value->values() : ($value?->value ?? ($this->displayType === 'checkboxes' ? [] : null));
    }

    protected function defineValueForDb(mixed $value, ?ElementInterface $element): mixed
    {
        if ($value instanceof RecipientsFieldValue) {
            $value = match ($this->displayType) {
                'checkboxes' => array_map(static fn(OptionValue $option): array => [
                    'value' => $option->value,
                    'label' => $option->getDisplayLabel(),
                ], $value->all()),
                'hidden' => is_array($value->value) ? Json::encode($value->value) : $value->value,
                default => ($value->value === null || $value->value === '')
                    ? $value->value
                    : [
                        'value' => $value->value,
                        'label' => $value->label,
                    ],
            };
        }

        return parent::defineValueForDb($value, $element);
    }

    protected function defineSlotTag(string $key, RenderContext $context): ?SlotTag
    {
        $form = $context->form;
        $id = $this->getHtmlId($form);
        $labelPosition = is_object($this->labelPosition) ? get_class($this->labelPosition) : (string)$this->labelPosition;
        $labelPosition = strtolower($labelPosition);
        $resolvedLabelPosition = str_contains($labelPosition, 'left') ? 'left' : (str_contains($labelPosition, 'right') ? 'right' : (str_contains($labelPosition, 'hidden') ? 'hidden' : 'above'));
        $isHiddenLabel = $context->get('labelPosition') instanceof HiddenPosition || $resolvedLabelPosition === 'hidden';

        if (in_array($this->displayType, ['checkboxes', 'radio'])) {
            if ($key === 'fieldLayout') {
                return SlotTag::make('fieldset')
                    ->core([
                        'data-formie-field-layout' => true,
                        'data-formie-recipients-field-layout' => true,
                        'data-formie-layout' => $this->layout ?? 'vertical',
                        'data-formie-label-position' => $resolvedLabelPosition,
                        'aria-describedby' => $this->hasInstructions() ? "{$id}-instructions" : null,
                    ])
                    ->theme([
                        'class' => [
                            'formie-field-layout',
                            'formie-recipients-field-layout',
                            'formie-layout-' . ($this->layout ?? 'vertical'),
                            "formie-field-layout-label-{$resolvedLabelPosition}",
                        ],
                    ]);
            }

            if ($key === 'fieldLabel') {
                return SlotTag::make('legend')
                    ->core([
                        'data-formie-label' => true,
                        'data-formie-field-label' => true,
                        'data-formie-recipients-field-label' => true,
                        'data-formie-label-position' => $resolvedLabelPosition,
                        'data-formie-sr-only' => $isHiddenLabel ? true : false,
                    ])
                    ->theme([
                        'class' => [
                            'formie-label',
                            'formie-field-label',
                            'formie-recipients-field-label',
                            $isHiddenLabel ? 'formie-sr-only' : false,
                        ],
                    ]);
            }
        }

        return parent::defineSlotTag($key, $context);
    }

    protected function defineSubmissionHtml(mixed $value, ?ElementInterface $element, bool $inline): string
    {
        // CP field partials expect plain scalars/arrays: Craft's `select` and `text` macros cast `value` to string;
        // `checkboxGroup` expects an iterable list of selected option values (not a field value object).
        $templateValue = $value;

        if ($value instanceof RecipientsFieldValue) {
            $templateValue = match ($this->displayType) {
                'checkboxes' => $value->values(),
                'hidden' => is_array($value->value)
                    ? Json::encode($value->value)
                    : (string)($value->value ?? ''),
                default => $value->value ?? '',
            };
        }

        return Craft::$app->getView()->renderTemplate('formie/_formfields/recipients/input', [
            'name' => $this->handle,
            'value' => $templateValue,
            'field' => $this,
            'options' => $this->getResolvedOptions(),
        ]);
    }

    protected function defineValueAsString(mixed $value, ?ElementInterface $element = null): string
    {
        if ($value instanceof RecipientsFieldValue) {
            return (string)$value;
        }

        if (is_array($value)) {
            return implode(', ', $value);
        }

        return (string)$value;
    }

    protected function defineValueForIntegration(mixed $value, IntegrationField $integrationField, IntegrationInterface $integration, ?ElementInterface $element = null, string $fieldKey = ''): mixed
    {
        if ($integrationField->getType() === IntegrationField::TYPE_ARRAY) {
            if ($value instanceof RecipientsFieldValue) {
                return $value->values();
            }

            // For hidden fields can have a plain array
            if (is_array($value)) {
                return $value;
            }

            if (is_string($value)) {
                return [$value];
            }

            return [(string)$value];
        }

        // Fetch the default handling
        return parent::defineValueForIntegration($value, $integrationField, $integration, $element);
    }

    protected function defineValueForReport(mixed $value, ?ElementInterface $element = null, bool $useOptionLabels = true): mixed
    {
        return $useOptionLabels
            ? $this->defineValueForSummary($value, $element)
            : $this->defineValueAsString($value, $element);
    }

    protected function defineValueForSummary(mixed $value, ?ElementInterface $element = null): string
    {
        if ($value instanceof RecipientsFieldValue) {
            return implode(', ', $value->labels());
        }

        // For hidden fields can have a plain array
        if (is_array($value)) {
            return implode(', ', $value);
        }

        return '';
    }

    protected function defineValueForEmailPreview(FakerFactory $faker): mixed
    {
        if ($this->displayType === 'checkboxes') {
            $values = $faker->randomElement($this->options)['value'] ?? '';

            return [$values];
        } elseif ($this->displayType === 'dropdown' || $this->displayType === 'radio') {
            return $faker->randomElement($this->options)['value'] ?? '';
        } elseif ($this->displayType === 'hidden') {
            return $faker->email;
        }
    }

    protected function defineReferenceValues(): array
    {
        return [
            FieldReferenceValue::primary(types: $this->displayType === 'checkboxes'
                ? [ReferenceType::Email, ReferenceType::List, ReferenceType::Boolean]
                : [ReferenceType::Email]),
            FieldReferenceValue::selector('label', Craft::t('formie', 'Label'), when: ReferenceCondition::notEquals('displayType', 'checkboxes'), supportsFieldSelect: false, supportsBrowser: false),
            FieldReferenceValue::selector('value', Craft::t('formie', 'Value'), [ReferenceType::Email], when: ReferenceCondition::notEquals('displayType', 'checkboxes'), supportsFieldSelect: false, supportsBrowser: false),
        ];
    }

    protected function defineClientRenderedInput(): array
    {
        $clientInput = parent::defineClientRenderedInput();
        $clientInput['obfuscated'] = true;
        $clientInput['multiple'] = $this->displayType === 'checkboxes';

        if ($this->displayType === 'dropdown') {
            $clientInput['options'] = $this->getFieldOptions();
            $clientInput['useSearchable'] = $this->useSearchable;
            $clientInput['searchableOptionLimit'] = $this->searchableOptionLimit;
        }

        if (in_array($this->displayType, ['checkboxes', 'radio'], true)) {
            $clientInput['options'] = $this->getFieldOptions();
            $clientInput['layout'] = $this->layout ?? 'vertical';
        }

        if ($this->displayType === 'checkboxes') {
            $clientInput['multiple'] = true;
        }

        if ($this->displayType === 'hidden') {
            $clientInput['privateValues'] = true;
            $clientInput['inputType'] = 'hidden';
        }

        return $clientInput;
    }

    protected function defineRules(): array
    {
        $rules = parent::defineRules();
        $rules[] = ['options', 'validateOptions'];
        $rules = array_merge($rules, $this->defineSearchableDropdownRules());

        return $rules;
    }

    protected function defineBrowserModules(): array
    {
        $modules = parent::defineBrowserModules();

        foreach ($this->defineSearchableDropdownBrowserModules() as $module) {
            $modules[] = $module;
        }

        return $modules;
    }

    protected function setPrePopulatedValue(mixed $value): mixed
    {
        // Allow populating via label to keep things private
        if (is_string($value)) {
            foreach ($this->getResolvedOptions() as $key => $option) {
                if ((string)$option['label'] === (string)$value) {
                    $value = $option['value'];
                }
            }
        }

        return parent::setPrePopulatedValue($value);
    }


    // Private Methods
    // =========================================================================

    private static function _gqlContentType(string $handle, callable $getField): array
    {
        return [
            'name' => $handle,
            'type' => Type::string(),
            'resolve' => static function(mixed $source) use ($handle, $getField): mixed {
                // Nested fields resolve from a model of their parent's values, not an element.
                $element = $source instanceof ElementInterface ? $source : null;
                $value = $element ? $element->getFieldValue($handle) : ($source[$handle] ?? null);

                return self::_isPublicGqlSchema() ? $getField()->_getPublicGqlValue($value, $element) : $value;
            },
        ];
    }

    private static function _isPublicGqlSchema(): bool
    {
        try {
            return Craft::$app->getGql()->getActiveSchema()->isPublic;
        } catch (GqlException) {
            return false;
        }
    }

    private function _getPublicGqlValue(mixed $value, ?ElementInterface $element = null): ?string
    {
        if ($value !== null && !$value instanceof RecipientsFieldValue) {
            $value = $this->normalizeValue($value, $element);
        }

        if (!$value instanceof RecipientsFieldValue || $value->isEmpty()) {
            return $value === null ? null : '';
        }

        // Return the tokens the client bootstrap uses, which a mutation accepts in place of the address.
        $tokens = $this->serializeValueForClientInput($value, $element);

        return is_array($tokens) ? implode(',', $tokens) : $tokens;
    }

    private function _resolveRecipientInput($value)
    {
        if (is_array($value)) {
            return array_map(fn($item) => $this->_resolveRecipientInput($item), $value);
        }

        if (!is_string($value)) {
            return $value;
        }

        foreach ($this->_getResolvedRecipientOptionRows() as $option) {
            if (RecipientTokenHelper::matchesOption($value, $option)) {
                return ['id' => $option['id'], 'label' => $option['label'], 'value' => $option['value']];
            }
        }

        if ($this->displayType === 'hidden' && RecipientTokenHelper::matchesHidden($value, $this->defaultValue)) {
            return $this->defaultValue;
        }

        return $value;
    }

    private function _hiddenRequestValue(mixed $value, ?ElementInterface $element): mixed
    {
        // Hidden fields post a token of their default, so the addresses stay private and fixed.
        if (is_string($value) && RecipientTokenHelper::matchesHidden($value, $this->defaultValue)) {
            return $value;
        }

        // Values from `populateFormValues()` render a token of the populated recipients instead.
        $initial = $element instanceof Submission ? ($element->getForm()?->getInstanceConfig()->initial ?? []) : [];

        if (is_string($value) && array_key_exists($this->uid, $initial) && RecipientTokenHelper::matchesHidden($value, $initial[$this->uid])) {
            return $initial[$this->uid];
        }

        if ($value === $this->defaultValue || (in_array($value, [null, ''], true) && in_array($this->defaultValue, [null, ''], true))) {
            return $value;
        }

        // Formie 3 templates could post raw addresses. Compatibility mode keeps that working until the next major.
        if (Formie::$plugin->getCompatibility()->isCompatibilityModeEnabled()) {
            Craft::$app->getDeprecator()->log(self::class . '::hiddenAddresses', 'Posting email addresses to a hidden Recipients field has been deprecated. Post the field’s rendered value instead.');

            return $value;
        }

        return $this->defaultValue;
    }

    private function _getResolvedRecipientOptionRows(): array
    {
        return RecipientOptionSelectionHelper::optionRows($this->getResolvedOptions());
    }

    private function _parseRecipientEmails(string $value): array
    {
        return array_values(array_filter(
            array_map('trim', explode(',', $value)),
            static fn(string $email): bool => $email !== '',
        ));
    }
}
