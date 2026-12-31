<?php
namespace verbb\formie\fields;

use verbb\formie\Formie;
use verbb\formie\base\AddressProvider;
use verbb\formie\base\Field;
use verbb\formie\base\FixedParentField;
use verbb\formie\base\ReportSubfieldsInterface;
use verbb\formie\base\IntegrationInterface;
use verbb\formie\base\PreviewableFieldInterface;
use verbb\formie\compatibility\fields\FieldConfigNormalizer;
use verbb\formie\conditions\ConditionVisibility;
use verbb\formie\content\FieldStorageCodec;
use verbb\formie\elements\Submission;
use verbb\formie\fields\definitions\FieldReferenceValue;
use verbb\formie\fields\definitions\FieldValueType;
use verbb\formie\fields\subfields\Address1;
use verbb\formie\fields\subfields\Address2;
use verbb\formie\fields\subfields\Address3;
use verbb\formie\fields\subfields\AddressAutoComplete;
use verbb\formie\fields\subfields\AddressCity;
use verbb\formie\fields\subfields\AddressCountry;
use verbb\formie\fields\subfields\AddressState;
use verbb\formie\fields\subfields\AddressZip;
use verbb\formie\fields\values\AddressFieldValue;
use verbb\formie\fields\values\SingleOptionFieldValue;
use verbb\formie\gql\types\AddressType;
use verbb\formie\gql\types\input\AddressInputType;
use verbb\formie\helpers\SchemaHelper;
use verbb\formie\helpers\StringHelper;
use verbb\formie\helpers\Table;
use verbb\formie\helpers\UrlHelper as FormieUrlHelper;
use verbb\formie\helpers\ValidationHelper;
use verbb\formie\integrations\addressproviders\Google;
use verbb\formie\models\BrowserModule;
use verbb\formie\models\BrowserModuleContext;
use verbb\formie\models\SlotTag;
use verbb\formie\positions\AboveInput;
use verbb\formie\positions\Hidden as HiddenPosition;
use verbb\formie\theme\context\RenderContext;

use Craft;
use craft\base\ElementInterface;
use craft\db\Query;
use craft\helpers\App;
use craft\helpers\Html;
use craft\helpers\Json;
use craft\helpers\Template;
use craft\helpers\UrlHelper;

use yii\db\Schema;

use Faker\Generator as FakerFactory;
use GraphQL\Type\Definition\Type;

class Address extends FixedParentField implements ReportSubfieldsInterface, PreviewableFieldInterface
{
    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return Craft::t('formie', 'Address');
    }

    public static function getSvgIconPath(): string
    {
        return 'formie/_formfields/address/icon.svg';
    }

    public static function dbType(): string
    {
        return Schema::TYPE_JSON;
    }

    public static function supportsGqlConfigProvider(): bool
    {
        return true;
    }

    public static function gqlContentTypeFromConfig(array $config): Type|array
    {
        return AddressType::getType();
    }

    public static function gqlContentMutationArgumentTypeFromConfig(array $config): Type|array
    {
        return AddressInputType::getTypeFromConfig($config);
    }


    // Properties
    // =========================================================================

    public array $allowedCountryCodes = [];
    /** @deprecated Use allowedCountryCodes. Retained for reference-based array edits. */
    public array $countryAllowed = [];
    public bool $countryPreselectFromIp = false;


    // Public Methods
    // =========================================================================

    public function getReportSubfields(): array
    {
        return $this->getEnabledFields();
    }

    public function serializeValueForClientInput(mixed $value, ?ElementInterface $element = null): mixed
    {
        $value = $this->normalizeValue($value, $element);
        $input = parent::serializeValueForClientInput($value?->toArray() ?? [], $element);
        $autoComplete = $value?->toArray()['autoComplete'] ?? null;

        // Editing a single part rebuilds the value from this, so text with no sub-field has to stay with it.
        if ($autoComplete && !$this->getFieldByHandle('autoComplete')) {
            $input['autoComplete'] = $autoComplete;
        }

        return $input;
    }

    public function __construct(array $config = [])
    {
        $config = FieldConfigNormalizer::normalizeSettingAliases($config, static::class);
        unset(
            $config['autocompleteIntegration'],
            $config['autocompleteEnabled'],
            $config['autocompleteCollapsed'],
            $config['autocompleteLabel'],
            $config['autocompletePlaceholder'],
            $config['autocompleteDefaultValue'],
            $config['autocompletePrePopulate'],
            $config['autocompleteRequired'],
            $config['autocompleteErrorMessage'],
            $config['autocompleteCurrentLocation'],

            $config['address1Enabled'],
            $config['address1Collapsed'],
            $config['address1Label'],
            $config['address1Placeholder'],
            $config['address1DefaultValue'],
            $config['address1PrePopulate'],
            $config['address1Required'],
            $config['address1ErrorMessage'],
            $config['address1Hidden'],

            $config['address2Enabled'],
            $config['address2Collapsed'],
            $config['address2Label'],
            $config['address2Placeholder'],
            $config['address2DefaultValue'],
            $config['address2PrePopulate'],
            $config['address2Required'],
            $config['address2ErrorMessage'],
            $config['address2Hidden'],

            $config['address3Enabled'],
            $config['address3Collapsed'],
            $config['address3Label'],
            $config['address3Placeholder'],
            $config['address3DefaultValue'],
            $config['address3PrePopulate'],
            $config['address3Required'],
            $config['address3ErrorMessage'],
            $config['address3Hidden'],

            $config['cityEnabled'],
            $config['cityCollapsed'],
            $config['cityLabel'],
            $config['cityPlaceholder'],
            $config['cityDefaultValue'],
            $config['cityPrePopulate'],
            $config['cityRequired'],
            $config['cityErrorMessage'],
            $config['cityHidden'],

            $config['stateEnabled'],
            $config['stateCollapsed'],
            $config['stateLabel'],
            $config['statePlaceholder'],
            $config['stateDefaultValue'],
            $config['statePrePopulate'],
            $config['stateRequired'],
            $config['stateErrorMessage'],
            $config['stateHidden'],

            $config['zipEnabled'],
            $config['zipCollapsed'],
            $config['zipLabel'],
            $config['zipPlaceholder'],
            $config['zipDefaultValue'],
            $config['zipPrePopulate'],
            $config['zipRequired'],
            $config['zipErrorMessage'],
            $config['zipHidden'],

            $config['countryEnabled'],
            $config['countryCollapsed'],
            $config['countryLabel'],
            $config['countryPlaceholder'],
            $config['countryDefaultValue'],
            $config['countryPrePopulate'],
            $config['countryRequired'],
            $config['countryErrorMessage'],
            $config['countryHidden'],
            $config['countryOptionLabel'],
            $config['countryOptionValue'],
        );

        // An explicit empty position inherits the form default.
        if (!array_key_exists('instructionsPosition', $config)) {
            $config['instructionsPosition'] = AboveInput::class;
        }

        parent::__construct($config);
    }

    public function fieldKind(): string
    {
        return self::KIND_ADDRESS;
    }

    public function normalizeValueFromRequest(mixed $value, ?ElementInterface $element): mixed
    {
        if ($value instanceof AddressFieldValue) {
            return $value;
        }

        $address = parent::normalizeValueFromRequest($value, $element);

        // Without the sub-field, no request can carry this text, so editing a submission keeps what's stored.
        if ($element instanceof Submission && $element->id && !$this->getFieldByHandle('autoComplete')) {
            $previous = $element->getFieldValue($this->valueKey());
            $autoComplete = $previous instanceof AddressFieldValue ? $previous->toArray()['autoComplete'] : null;

            if ($autoComplete) {
                return new AddressFieldValue(array_merge($address?->toArray() ?? [], ['autoComplete' => $autoComplete]));
            }
        }

        return $address;
    }

    public function decodeValueFromStorage(mixed $value): mixed
    {
        $stored = FieldStorageCodec::decode($value);
        $stored = is_array($stored) ? $stored : Json::decodeIfJson($stored);
        $decoded = parent::decodeValueFromStorage($stored);
        $autoComplete = is_array($stored) ? $this->_storedAutoComplete($stored) : null;

        // Decoding keeps sub-field values only, which would drop text with no sub-field or under its older key.
        if ($autoComplete !== null && is_array($decoded) && !($decoded['autoComplete'] ?? null)) {
            $decoded['autoComplete'] = $autoComplete;
        }

        return $decoded;
    }

    public function normalizeValue(mixed $value, ?ElementInterface $element): mixed
    {
        if ($value instanceof AddressFieldValue) {
            return $value;
        }

        $value = Json::decodeIfJson($value);
        $autoComplete = is_array($value) ? $this->_storedAutoComplete($value) : null;
        $value = parent::normalizeValue($value, $element);

        foreach ($value as $key => $part) {
            if ($part instanceof SingleOptionFieldValue) {
                $part = $part->value;
            }

            $value[$key] = $part === null ? null : trim((string)$part);
        }

        if ($autoComplete !== null && !($value['autoComplete'] ?? null)) {
            $value['autoComplete'] = trim($autoComplete);
        }

        $address = new AddressFieldValue($value);

        return $address->isEmpty() ? null : $address;
    }

    public function validateBlocks(ElementInterface $element): void
    {
        $countryField = $this->getFieldByHandle('country');
        $country = $countryField ? (string)$element->getFieldValue($countryField->valueKey()) : '';
        $countries = Formie::$plugin->getCountries();
        $countryCode = $countries->resolveCountryCode($country);

        foreach ($this->getFields() as $field) {
            if (ConditionVisibility::unavailable($field, $element) || $field->getIsDisabled()) {
                continue;
            }

            // Match the dynamic state control: countries without an administrative
            // area hide this field, so visitors cannot supply a required value.
            if ($field instanceof AddressState && $field->inputMode === AddressState::INPUT_MODE_DROPDOWN_WHEN_AVAILABLE && $field->hideWhenUnused) {
                if ($country === '' || ($countryCode && !$countries->getAddressFormatMetadata($countryCode)['administrativeAreaUsed'])) {
                    continue;
                }
            }

            $value = $element->getFieldValue($field->valueKey());
            ValidationHelper::validateField($element, $field, $value, ValidationHelper::fieldValidationAttribute($field));
        }
    }

    public function defineFormBuilderPreviewSchema(): array
    {
        return [
            SchemaHelper::previewContainerParent(),
        ];
    }

    public function hasOnlyAutoCompleteValue(mixed $value, ?ElementInterface $element): bool
    {
        return $this->_onlyAutoComplete($value, $element) !== null;
    }

    public function resolveCountryPath(mixed $value, string $path): mixed
    {
        // A Repeater's Row count gives a number rather than an address, which passes through as it does for Country.
        if ($value !== null && !$value instanceof AddressFieldValue) {
            return $value;
        }

        $country = $value?->getPathValue('country');

        if ($path !== 'country.label' || $country === null || $country === '') {
            return $country;
        }

        // Country labels depend on the sub-field's option settings, not on the stored value.
        $countryField = $this->getFieldByHandle('country');

        return $countryField instanceof AddressCountry ? $countryField->getLabelForValue($country) : $country;
    }

    public function getAddressProviderIntegration(): ?IntegrationInterface
    {
        $autoComplete = $this->getFieldByHandle('autoComplete');

        if (!$autoComplete || !$autoComplete->enabled || !$autoComplete->integrationHandle) {
            return null;
        }

        return Formie::$plugin->getIntegrations()->getIntegrationByHandle($autoComplete->integrationHandle);
    }

    public function supportsCurrentLocation(): bool
    {
        $integration = $this->getAddressProviderIntegration();

        return $integration && $integration::supportsCurrentLocation();
    }

    public function hasCurrentLocation(): bool
    {
        $autoCompleteCurrentLocation = $this->getFieldByHandle('autoComplete')?->currentLocation ?? false;

        return $this->supportsCurrentLocation() && $autoCompleteCurrentLocation;
    }

    public function createLocationLinkSlotTag(RenderContext $context): SlotTag
    {
        // "Use my location" control for the auto-complete sub-field label (not resolved on the parent Address field itself).
        return SlotTag::make('a')
            ->core([
                'href' => 'javascript:;',
                'text' => Craft::t('formie', 'Use my location'),
                'data-formie-address-location' => true,
            ])
            ->theme([
                'class' => [
                    'formie-address-location',
                ],
            ]);
    }

    public function getContentGqlType(): Type|array
    {
        return AddressType::getType();
    }

    public function getCountryOptions(): array
    {
        return Formie::$plugin->getCountries()->getAddressCountries($this);
    }

    public function defineFormBuilderGeneralSchema(): array
    {
        return [
            SchemaHelper::labelField(),
            SchemaHelper::nestedFieldsConfigurationField([
                'label' => Craft::t('formie', 'Sub-Field Configuration'),
                'instructions' => Craft::t('formie', 'Configure the sub-fields for this field. Move to rearrange columns and rows, and click to edit sub-field settings.'),
                'children' => [
                    [
                        '$cmp' => 'NestedLayout',
                        'props' => [
                            'parentType' => static::class,
                            'layoutKey' => 'rows',
                        ],
                    ],
                ],
            ]),
            SchemaHelper::comboboxField([
                'label' => Craft::t('formie', 'Allowed Countries'),
                'instructions' => Craft::t('formie', 'Select which countries should be available to pick from. By default, all countries are available.'),
                'name' => 'allowedCountryCodes',
                'placeholder' => Craft::t('formie', 'Select an option'),
                'options' => $this->getCountryOptions(),
                'multiple' => true,
                'width' => 'full',
            ]),
            SchemaHelper::lightswitchField([
                'label' => Craft::t('formie', 'Preselect Country from IP'),
                'instructions' => Craft::t('formie', 'When enabled, the country sub-field will be pre-filled based on the visitor’s IP address, when no default value is set.'),
                'name' => 'countryPreselectFromIp',
            ]),
        ];
    }

    public function defineFormBuilderSettingsSchema(): array
    {
        return [
            SchemaHelper::includeInEmailFieldSummariesField(),
        ];
    }

    public function defineFormBuilderAppearanceSchema(): array
    {
        return [
            SchemaHelper::visibility(),
            SchemaHelper::labelPosition($this),
            SchemaHelper::subFieldLabelPosition(),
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

    public function getContentGqlMutationArgumentType(): Type|array
    {
        return AddressInputType::getType($this);
    }


    // Protected Methods
    // =========================================================================

    protected function defineValueType(): FieldValueType
    {
        return FieldValueType::object(AddressFieldValue::class);
    }

    protected function defineValueAsData(mixed $value, ?ElementInterface $element = null): mixed
    {
        return $value?->toArray();
    }

    protected function defineValueForDb(mixed $value, ?ElementInterface $element): mixed
    {
        $value = $this->normalizeValue($value, $element);
        $stored = parent::defineValueForDb($value?->toArray() ?? [], $element);
        $autoComplete = $value?->toArray()['autoComplete'] ?? null;

        // Only sub-fields are serialized, so answers from before auto-complete was a sub-field are kept here.
        if ($autoComplete && !$this->getFieldByHandle('autoComplete')) {
            $stored['autoComplete'] = $autoComplete;
        }

        return $stored;
    }

    protected function defineValueAsString(mixed $value, ?ElementInterface $element = null): string
    {
        return $this->_onlyAutoComplete($value, $element) ?? parent::defineValueAsString($value, $element);
    }

    protected function defineValueForReport(mixed $value, ?ElementInterface $element = null, bool $useOptionLabels = true): mixed
    {
        return $this->_onlyAutoComplete($value, $element) ?? parent::defineValueForReport($value, $element, $useOptionLabels);
    }

    protected function defineValueForExport(mixed $value, ?ElementInterface $element = null): mixed
    {
        $values = parent::defineValueForExport($value, $element);
        $autoComplete = $this->_onlyAutoComplete($value, $element);

        if ($autoComplete !== null) {
            $values[$this->getExportLabel($element) . ': ' . $this->_autoCompleteLabel()] = $autoComplete;
        }

        return $values;
    }

    protected function defineValueForSummary(mixed $value, ?ElementInterface $element = null): mixed
    {
        $autoComplete = $this->_onlyAutoComplete($value, $element);

        if ($autoComplete !== null) {
            return Template::raw(Html::tag('strong', StringHelper::cleanString($this->_autoCompleteLabel())) . ' ' . Html::encode($autoComplete) . Html::tag('br'));
        }

        return parent::defineValueForSummary($value, $element);
    }

    protected function nestedValueParts(mixed $value): array
    {
        return $value instanceof AddressFieldValue ? $value->toArray() : parent::nestedValueParts($value);
    }

    protected function defineSlotTag(string $key, RenderContext $context): ?SlotTag
    {
        $form = $context->form;

        $id = $this->getHtmlId($form);

        if ($key === 'fieldLayout') {
            return SlotTag::make('fieldset')
                ->core([
                    'data-formie-field-layout' => true,
                    'data-formie-address-field-layout' => true,
                    'aria-describedby' => $this->hasInstructions() ? "{$id}-instructions" : null,
                ])
                ->theme([
                    'class' => [
                        'formie-field-layout',
                        'formie-address-field-layout',
                    ],
                ]);
        }

        if ($key === 'fieldLabel') {
            $labelPosition = $context->get('labelPosition');

            return SlotTag::make('legend')
                ->core([
                    'data-formie-label' => true,
                    'data-formie-field-label' => true,
                    'data-formie-address-field-label' => true,
                    'data-formie-sr-only' => $labelPosition instanceof HiddenPosition ? true : false,
                ])
                ->theme([
                    'class' => [
                        'formie-label',
                        'formie-field-label',
                        'formie-address-field-label',
                        $labelPosition instanceof HiddenPosition ? 'formie-sr-only' : false,
                    ],
                ]);
        }

        return parent::defineSlotTag($key, $context);
    }

    protected function defineSubFields(): array
    {
        $addressProviderOptions = $this->_getAddressProviderOptions();

        $fields = [
            [
                'fields' => [
                    [
                        'type' => Address1::class,
                        'label' => Craft::t('formie', 'Address 1'),
                        'handle' => 'address1',
                        'labelPosition' => $this->subFieldLabelPosition,
                        'inputAttributes' => [
                            [
                                'label' => 'autocomplete',
                                'value' => 'address-line1',
                            ],
                            [
                                'label' => 'data-formie-address-line1-input',
                                'value' => true,
                            ],
                        ],
                    ],
                ],
            ],
            [
                'fields' => [
                    [
                        'type' => Address2::class,
                        'label' => Craft::t('formie', 'Address 2'),
                        'handle' => 'address2',
                        'enabled' => false,
                        'labelPosition' => $this->subFieldLabelPosition,
                        'inputAttributes' => [
                            [
                                'label' => 'autocomplete',
                                'value' => 'address-line2',
                            ],
                            [
                                'label' => 'data-formie-address-line2-input',
                                'value' => true,
                            ],
                        ],
                    ],
                ],
            ],
            [
                'fields' => [
                    [
                        'type' => Address3::class,
                        'label' => Craft::t('formie', 'Address 3'),
                        'handle' => 'address3',
                        'enabled' => false,
                        'labelPosition' => $this->subFieldLabelPosition,
                        'inputAttributes' => [
                            [
                                'label' => 'autocomplete',
                                'value' => 'address-line3',
                            ],
                            [
                                'label' => 'data-formie-address-line3-input',
                                'value' => true,
                            ],
                        ],
                    ],
                ],
            ],
            [
                'fields' => [
                    [
                        'type' => AddressCity::class,
                        'label' =>  Craft::t('formie', 'City'),
                        'handle' => 'city',
                        'enabled' => true,
                        'labelPosition' => $this->subFieldLabelPosition,
                        'inputAttributes' => [
                            [
                                'label' => 'autocomplete',
                                'value' => 'address-level2',
                            ],
                            [
                                'label' => 'data-formie-address-city-input',
                                'value' => true,
                            ],
                        ],
                    ],
                    [
                        'type' => AddressZip::class,
                        'label' => Craft::t('formie', 'ZIP / Postal Code'),
                        'handle' => 'zip',
                        'enabled' => true,
                        'labelPosition' => $this->subFieldLabelPosition,
                        'inputAttributes' => [
                            [
                                'label' => 'autocomplete',
                                'value' => 'postal-code',
                            ],
                            [
                                'label' => 'data-formie-address-zip-input',
                                'value' => true,
                            ],
                        ],
                    ],
                ],
            ],
            [
                'fields' => [
                    [
                        'type' => AddressCountry::class,
                        'label' => Craft::t('formie', 'Country'),
                        'handle' => 'country',
                        'enabled' => true,
                        'placeholder' => Craft::t('formie', 'Select an option'),
                        'labelPosition' => $this->subFieldLabelPosition,
                        'inputAttributes' => [
                            [
                                'label' => 'autocomplete',
                                'value' => 'country',
                            ],
                            [
                                'label' => 'data-formie-address-country-input',
                                'value' => true,
                            ],
                        ],
                    ],
                    [
                        'type' => AddressState::class,
                        'label' => Craft::t('formie', 'State / Province'),
                        'handle' => 'state',
                        'enabled' => true,
                        'labelPosition' => $this->subFieldLabelPosition,
                        'inputAttributes' => [
                            [
                                'label' => 'autocomplete',
                                'value' => 'address-level1',
                            ],
                            [
                                'label' => 'data-formie-address-state-input',
                                'value' => true,
                            ],
                        ],
                    ],
                ],
            ],
        ];

        if ($addressProviderOptions) {
            array_unshift($fields, [
                'fields' => [
                    [
                        'type' => AddressAutoComplete::class,
                        'label' => Craft::t('formie', 'Auto-Complete'),
                        'handle' => 'autoComplete',
                        'enabled' => false,
                        'labelPosition' => $this->subFieldLabelPosition,
                        'inputAttributes' => [
                            [
                                'label' => 'autocomplete',
                                'value' => 'autocomplete',
                            ],
                            [
                                'label' => 'data-autocomplete',
                                'value' => true,
                            ],
                            [
                                'label' => 'type',
                                'value' => 'search',
                            ],
                            [
                                'label' => 'aria-autocomplete',
                                'value' => 'list',
                            ],
                        ],
                    ],
                ],
            ]);
        }

        return $fields;
    }

    protected function defineSubmissionHtml(mixed $value, ?ElementInterface $element, bool $inline): string
    {
        return Craft::$app->getView()->renderTemplate('formie/_formfields/address/input', [
            'name' => $this->handle,
            'value' => $value,
            'field' => $this,
            'element' => $element,
        ]);
    }

    protected function defineValueForEmailPreview(FakerFactory $faker): mixed
    {
        return new AddressFieldValue([
            'address1' => $faker->streetAddress,
            'address2' => $faker->buildingNumber,
            'address3' => $faker->streetSuffix,
            'city' => $faker->city,
            'zip' => $faker->postcode,
            'state' => $faker->state,
            'country' => AddressFieldValue::nameToCode($faker->country),
        ]);
    }

    protected function defineReferenceValues(): array
    {
        return [
            FieldReferenceValue::primary(Craft::t('formie', 'Formatted Address')),
            FieldReferenceValue::selector('address1', Craft::t('formie', 'Address 1')),
            FieldReferenceValue::selector('address2', Craft::t('formie', 'Address 2')),
            FieldReferenceValue::selector('address3', Craft::t('formie', 'Address 3')),
            FieldReferenceValue::selector('city', Craft::t('formie', 'City')),
            FieldReferenceValue::selector('state', Craft::t('formie', 'State / Province')),
            FieldReferenceValue::selector('zip', Craft::t('formie', 'ZIP / Postal Code')),
            FieldReferenceValue::selector('country', Craft::t('formie', 'Country')),
            FieldReferenceValue::selector('country.label', Craft::t('formie', 'Country (Label)'), supportsBrowser: false),
            FieldReferenceValue::selector('country.value', Craft::t('formie', 'Country (Value)'), supportsBrowser: false),
        ];
    }

    protected function defineBrowserModules(): array
    {
        $modules = parent::defineBrowserModules();

        $countrySubfield = $this->getFieldByHandle('country');

        if ($countrySubfield instanceof AddressCountry && $countrySubfield->enabled && $this->countryPreselectFromIp) {
            $modules[] = new BrowserModule([
                'moduleId' => 'formie:address-country',
                'surfaces' => [BrowserModule::SURFACE_SERVER_RENDERED, BrowserModule::SURFACE_CLIENT_RENDERED, BrowserModule::SURFACE_CP_EDIT],
                'config' => [
                    'countryPreselectFromIp' => true,
                    'allowedCountryCodes' => $this->allowedCountryCodes,
                    'countryOptionValue' => $countrySubfield->optionValue ?? 'short',
                    'countryFromIpAction' => FormieUrlHelper::onRequestedSiteOrigin(UrlHelper::actionUrl('formie/address/country-from-ip')),
                ],
            ]);
        }

        return $modules;
    }

    protected function defineContextualBrowserModules(BrowserModuleContext $context): array
    {
        $modules = parent::defineContextualBrowserModules($context);
        $integration = $this->getAddressProviderIntegration();

        if (!$integration) {
            return $modules;
        }

        $browserModule = $integration->getBrowserModule(new BrowserModuleContext([
            'form' => $context->form,
            'field' => $this,
            'integration' => $integration,
            'surface' => $context->surface,
        ]));

        if (!$browserModule) {
            return $modules;
        }

        if ($integration instanceof Google) {
            $autoComplete = $this->getFieldByHandle('autoComplete');
            $countryDefaultValue = $autoComplete->countryDefaultValue ?? null;

            if ($countryDefaultValue) {
                $browserModule = $browserModule->withConfig([
                    ...$browserModule->config,
                    'countryDefaultValue' => $countryDefaultValue,
                ]);
            }
        }

        $modules[] = $browserModule->withProjectionDefaults('address', $context->getTargets());

        return $modules;
    }


    // Private Methods
    // =========================================================================

    private function _storedAutoComplete(array $stored): ?string
    {
        // Formie 2 stored this text under a lowercase key, which upgrades carry across as-is.
        $autoComplete = $stored['autoComplete'] ?? $stored['autocomplete'] ?? null;

        return is_string($autoComplete) && trim($autoComplete) !== '' ? $autoComplete : null;
    }

    /**
     * Answers can hold nothing but auto-complete text, while the field no longer has that sub-field enabled.
     * Output is built from enabled sub-fields, so that text would otherwise look like an empty answer.
     */
    private function _onlyAutoComplete(mixed $value, ?ElementInterface $element): ?string
    {
        if (!$value instanceof AddressFieldValue) {
            return null;
        }

        $parts = $value->toArray();
        $autoComplete = $parts['autoComplete'];
        $subField = $this->getFieldByHandle('autoComplete');

        if (!$autoComplete || ($subField && !$subField->getIsDisabled())) {
            return null;
        }

        return parent::defineValueAsString($value, $element) === '' ? $autoComplete : null;
    }

    private function _autoCompleteLabel(): string
    {
        return $this->getFieldByHandle('autoComplete')->label ?? Craft::t('formie', 'Auto-Complete');
    }

    private function _getAddressProviderOptions(): array
    {
        $addressProviderOptions = [];
        $integrationRows = (new Query())
            ->select(['handle', 'name', 'type', 'enabled'])
            ->from(Table::FORMIE_INTEGRATIONS)
            ->where(['dateDeleted' => null])
            ->all();

        foreach ($integrationRows as $integrationRow) {
            $integrationType = $integrationRow['type'] ?? null;
            $handle = $integrationRow['handle'] ?? null;
            $name = $integrationRow['name'] ?? null;

            if (!$integrationType || !is_subclass_of($integrationType, AddressProvider::class)) {
                continue;
            }

            // `enabled` is a string that can reference an environment variable, so match
            // `Integration::getEnabled()` rather than comparing it to a boolean in SQL.
            if (!App::parseBooleanEnv($integrationRow['enabled'] ?? null)) {
                continue;
            }

            if (!$handle || !$name) {
                continue;
            }

            $addressProviderOptions[] = ['label' => $name, 'value' => $handle];
        }

        return $addressProviderOptions;
    }
}
