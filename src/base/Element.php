<?php
namespace verbb\formie\base;

use verbb\formie\Formie;
use verbb\formie\attributes\FormIntegrationSetting;
use verbb\formie\elements\Submission;
use verbb\formie\errors\IntegrationStepException;
use verbb\formie\events\ModifyElementFieldsEvent;
use verbb\formie\events\ModifyElementMatchEvent;
use verbb\formie\events\ModifyFieldIntegrationValueEvent;
use verbb\formie\fields\CustomField;
use verbb\formie\fields\Date;
use verbb\formie\fields\MultiLineText;
use verbb\formie\fields\SingleLineText;
use verbb\formie\fields\subfields\AddressCountry;
use verbb\formie\fields\Table;
use verbb\formie\fields\values\CustomLinkFieldValue;
use verbb\formie\fields\values\MultiOptionFieldValue;
use verbb\formie\fields\values\SingleOptionFieldValue;
use verbb\formie\helpers\StringHelper;
use verbb\formie\models\IntegrationField;
use verbb\formie\models\IntegrationResult;

use Craft;
use craft\base\ElementInterface;
use craft\base\FieldInterface as CraftFieldInterface;
use craft\db\QueryParam;
use craft\elements\Address as AddressElement;
use craft\fields\Addresses;
use craft\fields\Assets;
use craft\fields\BaseOptionsField;
use craft\fields\BaseRelationField;
use craft\fields\Categories;
use craft\fields\Checkboxes;
use craft\fields\Color;
use craft\fields\Country;
use craft\fields\Date as CraftDate;
use craft\fields\Dropdown;
use craft\fields\Email;
use craft\fields\Entries;
use craft\fields\Lightswitch;
use craft\fields\Link as CraftLink;
use craft\fields\MultiSelect;
use craft\fields\Number;
use craft\fields\PlainText;
use craft\fields\RadioButtons;
use craft\fields\Table as CraftTable;
use craft\fields\Tags;
use craft\fields\Time;
use craft\fields\Url;
use craft\fields\Users;
use craft\helpers\Db;
use craft\helpers\Html;
use craft\helpers\Json;
use craft\helpers\UrlHelper;
use craft\models\FieldLayout;


use DateTime;
use DateTimeInterface;
use DateTimeZone;

use CommerceGuys\Addressing\Country\CountryRepository;

abstract class Element extends Integration implements DispatchableIntegrationInterface
{
    // Constants
    // =========================================================================

    // Separates a compound field's handle from its part, such as `address__locality`.
    public const COMPOUND_FIELD_SEPARATOR = '__';

    // The Google Maps plugin's Address field, which may not be installed.
    private const GOOGLE_MAPS_ADDRESS_FIELD = 'doublesecretagency\\googlemaps\\fields\\AddressField';


    // Static Methods
    // =========================================================================

    public static function typeName(): string
    {
        return Craft::t('formie', 'Elements');
    }

    public static function supportsConnection(): bool
    {
        return false;
    }


    // Constants
    // =========================================================================

    public const EVENT_MODIFY_ELEMENT_FIELDS = 'modifyElementFields';
    public const EVENT_MODIFY_ELEMENT_MATCH = 'modifyElementMatch';


    // Traits
    // =========================================================================

    use DispatchableIntegrationTrait;


    // Properties
    // =========================================================================

    #[FormIntegrationSetting]
    public array $attributeMapping = [];

    #[FormIntegrationSetting]
    public array $fieldMapping = [];

    #[FormIntegrationSetting]
    public bool $updateElement = false;

    #[FormIntegrationSetting]
    public array $updateElementMapping = [];

    #[FormIntegrationSetting]
    public bool $updateSearchIndexes = true;

    #[FormIntegrationSetting]
    public bool $overwriteValues = false;


    // Public Methods
    // =========================================================================

    public function getType(): string
    {
        return self::TYPE_ELEMENT;
    }

    public function getCategory(): string
    {
        return self::CATEGORY_ELEMENTS;
    }

    public function getCpEditUrl(): ?string
    {
        return UrlHelper::cpUrl('formie/integrations/elements/edit/' . $this->id);
    }

    public function getIconUrl(): string
    {
        $handle = $this->getClassHandle();

        return Craft::$app->getAssetManager()->getPublishedUrl('@verbb/formie/web/assets/cp/dist/', true, "icons/elements/{$handle}.svg");
    }

    public function getSettingsHtml(): ?string
    {
        $handle = $this->getClassHandle();
        $variables = $this->getSettingsHtmlVariables();

        return Craft::$app->getView()->renderTemplate("formie/integrations/elements/{$handle}/_plugin-settings", $variables);
    }

    public function recordDispatchElement(ElementInterface $element, array $resourceMetadata = []): void
    {
        if (!$element->id) {
            return;
        }

        $this->_deliveryState->outputs = [
            'elementType' => get_class($element),
            'elementId' => (int)$element->id,
            'url' => method_exists($element, 'getUrl') ? (string)$element->getUrl() : null,
        ];

        if ($uid = $this->getDeliveryAttemptUid()) {
            Formie::$plugin->getDeliveryAttempts()->recordResource($uid, $this->_deliveryState->outputs + $resourceMetadata);
        }
    }


    // Protected Methods
    // =========================================================================

    protected function shouldCacheConfig(): bool
    {
        // Craft field layouts are local and must reflect current configuration on every read.
        return false;
    }

    protected function recordDeliveryRequestEvidence(Submission $submission, string $endpoint, mixed $payload, string $method, string $contentType): void
    {
        if (!$this->getDeliveryAttemptUid()) {
            return;
        }

        $fields = [];

        // Add in custom fields with a bit more context
        if ($fieldLayout = $payload->getFieldLayout()) {
            foreach ($fieldLayout->getCustomFields() as $field) {
                $fields[] = [
                    'type' => get_class($field),
                    'handle' => $field->handle,
                    'value' => $payload->getFieldValue($field->handle),
                ];
            }
        }

        // Keep prepared element evidence on the attempt; queue jobs only carry its UID.
        parent::recordDeliveryRequestEvidence($submission, $endpoint, [
            'elementType' => get_class($payload),
            'attributes' => $payload->getAttributes(),
            'fields' => $fields,
        ], $method, $contentType);
    }

    protected function modifyFieldMappingValue(ModifyFieldIntegrationValueEvent $event): void
    {
        $fieldClass = $event->integrationField->sourceType;

        // When mapping to an array field (e.g. Submission ID to Formie Submission field), ensure value is an array
        if ($event->integrationField->getType() === IntegrationField::TYPE_ARRAY && !is_array($event->value)) {
            $event->value = [$event->value];
        }

        // For rich-text enabled fields, retain the HTML (safely)
        if ($event->field instanceof MultiLineText || $event->field instanceof SingleLineText) {
            if (is_string($event->value)) {
                $event->value = StringHelper::htmlDecode($event->value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401);
            }
        }

        // For options-based fields, we might be using the label, which is valid for mapping to text fields or other values
        // but if mapping to a Craft options field with the same label/value pair - it needs to be the value.
        if ($event->field instanceof OptionsFieldInterface) {
            if (is_a($fieldClass, BaseOptionsField::class, true) || is_subclass_of($fieldClass, BaseOptionsField::class, true)) {
                // Check for some cases where it's options data
                if ($event->rawValue instanceof SingleOptionFieldValue) {
                    $event->value = $event->rawValue->value;
                } elseif ($event->rawValue instanceof MultiOptionFieldValue) {
                    $event->value = $event->rawValue->values();
                } else {
                    $event->value = $event->rawValue;
                }
            }
        }

        // For Date fields as a destination, convert to UTC from system time
        if ($event->integrationField->getType() === IntegrationField::TYPE_DATECLASS) {
            if ($event->value instanceof DateTime) {
                $timezone = new DateTimeZone(Craft::$app->getTimeZone());

                $event->value = DateTime::createFromFormat('Y-m-d H:i:s', $event->value->format('Y-m-d H:i:s'), $timezone);
            }
        }

        // If mapping from Formie Date/Time to Craft Time
        if (is_a($fieldClass, Time::class, true) && $event->field instanceof Date) {
            if (!($event->value instanceof DateTime)) {
                $timezone = new DateTimeZone(Craft::$app->getTimeZone());

                $event->value = new DateTime($event->value, $timezone);
            }
        }

        // Check if we're mapping to a Craft relations field
        if (is_a($fieldClass, BaseRelationField::class, true) || is_subclass_of($fieldClass, BaseRelationField::class, true)) {

            if (is_string($event->rawValue) && Json::isJsonObject($event->rawValue)) {
                $event->value = Json::decode($event->rawValue);
            }
        }

        // A Craft Table only takes rows. Text, such as a Custom Value, or a single column's cells can't become one,
        // and Craft fails the whole save on them, so leave them out and keep the rest of the element.
        if (is_a($fieldClass, CraftTable::class, true)) {
            $values = is_array($event->value) ? $event->value : [$event->value];
            $rows = array_filter($values, fn(mixed $row): bool => is_array($row));

            if (array_filter($values, fn(mixed $row): bool => !is_array($row) && $row !== null && $row !== '')) {
                Integration::warning($this, Craft::t('formie', 'The “{handle}” Table field needs a whole Table mapped, so its other values were left out.', [
                    'handle' => $event->integrationField->handle,
                ]));
            }

            $event->value = $rows;
        }

        // For Table fields with Date/Time destination columns, convert to UTC from system time
        if ($event->field instanceof Table && is_array($event->value)) {
            $timezone = new DateTimeZone(Craft::$app->getTimeZone());

            foreach ($event->value as $rowKey => $row) {
                // A mapped column resolves to its cell values rather than whole rows.
                if (!is_array($row)) {
                    continue;
                }

                foreach ($row as $colKey => $column) {
                    if (is_array($column) && isset($column['date'])) {
                        $event->value[$rowKey][$colKey] = (new DateTime($column['date'], $timezone));
                    }
                }
            }

            if (is_a($fieldClass, CraftTable::class, true)) {
                $event->value = $this->_prepareTableRows($event->field, $event->value, $event->rawValue);
            }
        }

        // A Craft Link field reads the link type, label and advanced settings from an array, but only the link from a URL.
        if (is_a($fieldClass, CraftLink::class, true) && $event->field instanceof CustomField) {
            $link = $event->field->getAdapter()->normalizeValue($event->rawValue, $event->field, null);

            if ($link instanceof CustomLinkFieldValue) {
                $event->value = $link->serialize();
            }
        }

        // Check for Formie Address Country to Craft Country fields
        if (is_a($fieldClass, Country::class, true) && $event->field instanceof AddressCountry) {
            // Field requires prefix as a value, so override
            if (is_string($event->value) && strlen($event->value) > 3) {
                $countryRepository = new CountryRepository();

                foreach ($countryRepository->getAll() as $country) {
                    if ($country->getName() === $event->value) {
                        $event->value = $country->getCountryCode();
                    }
                }
            }
        }
    }

    /** With Overwrite Content off, a mapped value with no answer leaves existing content alone. */
    protected function withoutEmptyMappedValues(array $values): array
    {
        return array_filter($values, static fn(mixed $value): bool => $value !== null && $value !== '' && $value !== []);
    }

    protected function defineFormSettingsSchema(FormInterface $form): array
    {
        $schema = parent::defineFormSettingsSchema($form);
        $schema[] = $this->getOptInFieldSchema();

        return $schema;
    }

    protected function getFieldTypeForField(string $fieldClass): string
    {
        // Provide a map of all native Craft fields to the data we expect
        $fieldTypeMap = [
            Assets::class => IntegrationField::TYPE_ARRAY,
            Categories::class => IntegrationField::TYPE_ARRAY,
            Checkboxes::class => IntegrationField::TYPE_ARRAY,
            CraftDate::class => IntegrationField::TYPE_DATECLASS,
            Entries::class => IntegrationField::TYPE_ARRAY,
            Lightswitch::class => IntegrationField::TYPE_BOOLEAN,
            MultiSelect::class => IntegrationField::TYPE_ARRAY,
            Number::class => IntegrationField::TYPE_FLOAT,
            CraftTable::class => IntegrationField::TYPE_ARRAY,
            Tags::class => IntegrationField::TYPE_ARRAY,
            Users::class => IntegrationField::TYPE_ARRAY,
        ];

        if (is_a($fieldClass, BaseRelationField::class, true) || is_subclass_of($fieldClass, BaseRelationField::class, true)) {
            return IntegrationField::TYPE_ARRAY;
        }

        return $fieldTypeMap[$fieldClass] ?? IntegrationField::TYPE_STRING;
    }

    protected function fieldCanBeUniqueId(CraftFieldInterface $field): bool
    {
        $type = $field::class;

        $supportedFields = [
            Checkboxes::class,
            Color::class,
            CraftDate::class,
            Dropdown::class,
            Email::class,
            Lightswitch::class,
            MultiSelect::class,
            Number::class,
            PlainText::class,
            RadioButtons::class,
            Url::class,
        ];

        if (in_array($type, $supportedFields, true)) {
            return true;
        }

        // Include any field types that extend one of the above
        foreach ($supportedFields as $supportedField) {
            if (is_a($type, $supportedField, true)) {
                return true;
            }
        }

        return false;
    }

    protected function getFieldLayoutFields(?FieldLayout $fieldLayout): array
    {
        $fields = [];

        if ($fieldLayout) {
            $handles = array_flip(array_map(fn($field) => $field->handle, $fieldLayout->getCustomFields()));

            foreach ($fieldLayout->getCustomFields() as $field) {
                $fieldClass = get_class($field);

                $fields[] = new IntegrationField([
                    'handle' => $field->handle,
                    'name' => $field->name,
                    'type' => $this->getFieldTypeForField($fieldClass),
                    'sourceType' => $fieldClass,
                    'required' => (bool)$field->required,
                ]);

                // A compound field, such as an address, also gets a row for each of its parts.
                foreach ($this->getCompoundFieldParts($fieldClass) ?? [] as $part => $partSettings) {
                    $partHandle = $field->handle . self::COMPOUND_FIELD_SEPARATOR . $part;

                    // A field's own handle can contain the separator too, and that field wins.
                    if (isset($handles[$partHandle])) {
                        continue;
                    }

                    $fields[] = new IntegrationField([
                        'handle' => $partHandle,
                        'name' => Craft::t('formie', '{addressLabel}: {label}', [
                            'addressLabel' => $field->name,
                            'label' => $partSettings['label'],
                        ]),
                        'type' => $partSettings['type'] ?? IntegrationField::TYPE_STRING,
                        'sourceType' => $partSettings['sourceType'] ?? PlainText::class,
                    ]);
                }
            }
        }

        // Fire a 'modifyElementFields' event
        $event = new ModifyElementFieldsEvent([
            'fieldLayout' => $fieldLayout,
            'fields' => $fields,
        ]);
        $this->trigger(self::EVENT_MODIFY_ELEMENT_FIELDS, $event);

        return $event->fields;
    }

    /**
     * The parts of a compound destination field that can each be mapped, keyed by the part's handle.
     */
    protected function getCompoundFieldParts(string $fieldClass): ?array
    {
        if (is_a($fieldClass, Addresses::class, true)) {
            return [
                'title' => ['label' => Craft::t('app', 'Label')],
                'fullName' => ['label' => Craft::t('app', 'Full Name')],
                'firstName' => ['label' => Craft::t('app', 'First Name')],
                'lastName' => ['label' => Craft::t('app', 'Last Name')],
                'organization' => ['label' => Craft::t('app', 'Organization')],
                'addressLine1' => ['label' => Craft::t('app', 'Address Line 1')],
                'addressLine2' => ['label' => Craft::t('app', 'Address Line 2')],
                'addressLine3' => ['label' => Craft::t('app', 'Address Line 3')],
                'locality' => ['label' => Craft::t('app', 'Locality')],
                'dependentLocality' => ['label' => Craft::t('app', 'Dependent Locality')],
                'administrativeArea' => ['label' => Craft::t('app', 'Administrative Area')],
                'postalCode' => ['label' => Craft::t('app', 'Postal Code')],
                'sortingCode' => ['label' => Craft::t('app', 'Sorting Code')],
                'countryCode' => ['label' => Craft::t('app', 'Country'), 'sourceType' => Country::class],
                'latitude' => ['label' => Craft::t('app', 'Latitude')],
                'longitude' => ['label' => Craft::t('app', 'Longitude')],
            ];
        }

        if (is_a($fieldClass, self::GOOGLE_MAPS_ADDRESS_FIELD, true)) {
            return [
                'name' => ['label' => Craft::t('app', 'Name')],
                'street1' => ['label' => Craft::t('app', 'Address Line 1')],
                'street2' => ['label' => Craft::t('app', 'Address Line 2')],
                'city' => ['label' => Craft::t('app', 'City')],
                'state' => ['label' => Craft::t('app', 'State')],
                'zip' => ['label' => Craft::t('app', 'Zip Code')],
                'neighborhood' => ['label' => Craft::t('app', 'Neighborhood')],
                'county' => ['label' => Craft::t('app', 'County')],
                'country' => ['label' => Craft::t('app', 'Country')],
                'countryCode' => ['label' => Craft::t('formie', 'Country Code'), 'sourceType' => Country::class],
                'lat' => ['label' => Craft::t('app', 'Latitude'), 'type' => IntegrationField::TYPE_FLOAT, 'sourceType' => Number::class],
                'lng' => ['label' => Craft::t('app', 'Longitude'), 'type' => IntegrationField::TYPE_FLOAT, 'sourceType' => Number::class],
                'formatted' => ['label' => Craft::t('formie', 'Formatted Address')],
            ];
        }

        return null;
    }

    /**
     * Combines mapped compound field parts, such as `address__locality`, into the value their field expects.
     */
    protected function prepareCompoundFieldValues(ElementInterface $element, array $fieldValues): array
    {
        $fieldLayout = $element->getFieldLayout();
        $compoundFields = [];

        if (!$fieldLayout) {
            return $fieldValues;
        }

        foreach ($fieldValues as $key => $value) {
            if (!is_string($key) || !str_contains($key, self::COMPOUND_FIELD_SEPARATOR)) {
                continue;
            }

            [$handle, $part] = explode(self::COMPOUND_FIELD_SEPARATOR, $key, 2);
            $field = $fieldLayout->getFieldByHandle($handle);

            // A field's own handle can contain the separator too.
            if (!$field || $fieldLayout->getFieldByHandle($key) || !isset($this->getCompoundFieldParts($field::class)[$part])) {
                continue;
            }

            $compoundFields[$handle]['field'] = $field;
            $compoundFields[$handle]['parts'][$part] = $this->_normalizeCompoundPartValue($value);
            unset($fieldValues[$key]);
        }

        foreach ($compoundFields as $handle => $compoundField) {
            $fieldValues[$handle] = $this->_getCompoundFieldValue($element, $compoundField['field'], $compoundField['parts'], $fieldValues[$handle] ?? null);
        }

        return $fieldValues;
    }

    /**
     * The fields of each type the element can be saved as, so the builder's mapping tables follow the selected type before saving.
     * Entry types are grouped by section.
     */
    protected function getElementFieldCollections(): array
    {
        $collections = [];

        foreach ((array)$this->getConfigValue('elements') as $element) {
            foreach (is_array($element) && !isset($element['id']) ? $element : [$element] as $type) {
                $id = $type->id ?? $type['id'] ?? null;

                if ($id !== null) {
                    $collections[$id] = $type->fields ?? $type['fields'] ?? [];
                }
            }
        }

        return $collections;
    }

    protected function convertFieldCollectionsToSchema(array $collections): array
    {
        return array_map(fn(int|string $id, array $fields): array => [
            'id' => (string)$id,
            'fields' => $this->convertIntegrationFieldsToSchema($fields),
        ], array_keys($collections), $collections);
    }

    protected function getElementForPayload(string $elementType, string $identifier, Submission $submission, array $criteria = []): ElementInterface
    {
        $element = $this->defineElementForPayload($elementType, $identifier, $submission, $criteria);

        // Fire a 'modifyElementMatch' event
        $event = new ModifyElementMatchEvent([
            'elementType' => $elementType,
            'identifier' => $identifier,
            'submission' => $submission,
            'criteria' => $criteria,
            'element' => $element,
        ]);
        $this->trigger(self::EVENT_MODIFY_ELEMENT_MATCH, $event);

        return $event->element;
    }

    protected function defineElementForPayload($elementType, $identifier, $submission, array $criteria = [])
    {
        if ($uid = $this->getDeliveryAttemptUid()) {
            $resource = Formie::$plugin->getDeliveryAttempts()->resource($uid);

            if (($resource['elementType'] ?? null) === $elementType && !empty($resource['elementId'])) {
                $saved = Craft::$app->getElements()->getElementById((int)$resource['elementId'], $elementType, $this->_getDestinationSiteId($elementType, $submission));

                if ($saved) {
                    return $saved;
                }

                throw new IntegrationStepException(IntegrationResult::failed('created_element_unavailable'));
            }
        }

        $element = new $elementType();

        // If we're not wanting to update an element, no need to proceed finding one.
        if (!$this->updateElement) {
            return $element;
        }

        // Pick from the available update attributes, depending on the identifier picked (e.g. `entryTypeId`, etc).
        $updateAttributes = $this->getUpdateAttributes()[$identifier] ?? [];

        // Check if configuring update, and find an existing element, depending on mapping
        $updateElementValues = $this->getFieldMappingValues($submission, $this->updateElementMapping, $updateAttributes);

        // Match values come from submissions, so keep them literal rather than exposing Craft's query syntax.
        // Every configured criterion must also remain present; silently dropping an empty value can broaden a match.
        $updateElementValues = $this->prepareElementMatchValues($updateElementValues, $updateAttributes);

        // Something must be mapped in order to find an element, otherwise it'll just find any element for the criteria
        if ($updateElementValues === null || $updateElementValues === []) {
            return $element;
        }

        // Merge in any extra criteria supplied by the element integration class
        $updateElementValues = array_merge($updateElementValues, $criteria);

        if ($updateElementValues) {
            $query = $elementType::find($updateElementValues);

            // Find elements of any status, like disabled
            $query->status(null);

            // Queued and control panel deliveries run on another site to the one the element is saved to.
            if ($siteId = $this->_getDestinationSiteId($elementType, $submission)) {
                $query->siteId($siteId);
            }

            Craft::configure($query, $updateElementValues);

            if ($foundElement = $query->one()) {
                $element = $foundElement;
            }
        }

        return $element;
    }

    protected function prepareElementMatchValues(array $values, array $fieldSettings): ?array
    {
        $fields = [];

        foreach ($fieldSettings as $field) {
            if ($field instanceof IntegrationField && $field->handle) {
                $fields[$field->handle] = $field;
            }
        }

        // Mapping events may adjust values, but cannot remove an administrator-configured criterion and
        // accidentally turn an AND-style match into a broader query.
        foreach ($this->updateElementMapping as $handle => $mapping) {
            if ($this->normalizeFieldMappingValue($mapping) === '') {
                continue;
            }

            if (!isset($fields[$handle]) || !array_key_exists($handle, $values)) {
                return null;
            }
        }

        $prepared = [];

        foreach ($values as $handle => $value) {
            $field = $fields[$handle] ?? new IntegrationField();
            $preparedValue = $this->prepareElementMatchValue($value, $field);

            if ($preparedValue === null) {
                return null;
            }

            $prepared[$handle] = $preparedValue;
        }

        return $prepared;
    }

    protected function prepareElementMatchValue(mixed $value, IntegrationField $field): mixed
    {
        if ($value === null || $value === '' || $value === [] || (is_string($value) && trim($value) === '')) {
            return null;
        }

        if (is_array($value)) {
            if (!array_is_list($value)) {
                return null;
            }

            $prepared = [QueryParam::OR];

            foreach ($value as $item) {
                if ($item === null || $item === '' || is_array($item) || (is_object($item) && !$item instanceof DateTimeInterface)) {
                    return null;
                }

                if (is_string($item)) {
                    // Multi-option fields use JSON containment rather than Db::parseParam(), so escaping would
                    // change their literal values. An explicit OR prevents the first option becoming an operator.
                    if ($field->getType() === IntegrationField::TYPE_ARRAY) {
                        if (in_array(strtolower($item), [':empty:', ':notempty:', 'not :empty:'], true)) {
                            return null;
                        }
                    } else {
                        if (trim($item) === '') {
                            return null;
                        }

                        $item = Db::escapeParam($item);
                    }
                }

                $prepared[] = $item;
            }

            return $prepared;
        }

        if (is_object($value) && !$value instanceof DateTimeInterface) {
            return null;
        }

        if (is_string($value)) {
            $escaped = Db::escapeParam($value);

            // QueryParam treats these bare strings as array operators. Supplying an explicit trusted operator
            // leaves the submitted word as an ordinary value.
            if (preg_match('/^(and|or|not)(?:\s|$)/i', trim($value))) {
                return [QueryParam::OR, $escaped];
            }

            return $escaped;
        }

        return $value;
    }


    // Private Methods
    // =========================================================================

    /** The site a localized element is saved to, which is the submission's unless the Site ID attribute is mapped. */
    private function _getDestinationSiteId(string $elementType, Submission $submission): ?int
    {
        if (!$elementType::isLocalized()) {
            return null;
        }

        $mapping = $this->attributeMapping['siteId'] ?? '';

        if ($this->normalizeFieldMappingValue($mapping) !== '') {
            $siteId = $this->resolveMappedFieldValue($mapping, $submission, new IntegrationField(['handle' => 'siteId']));

            if (is_numeric($siteId) && (int)$siteId > 0) {
                return (int)$siteId;
            }
        }

        return $submission->siteId ? (int)$submission->siteId : null;
    }

    private function _normalizeCompoundPartValue(mixed $value): mixed
    {
        if (is_array($value)) {
            $value = implode(', ', array_filter(array_map(fn($item) => is_scalar($item) ? trim((string)$item) : '', $value), fn($item) => $item !== ''));
        }

        if (is_string($value)) {
            $value = trim($value);
        }

        // Craft skips null address parts, so an emptied part is cleared with a blank value.
        return $value ?? '';
    }

    private function _getCompoundFieldValue(ElementInterface $element, CraftFieldInterface $field, array $parts, mixed $value): mixed
    {
        if ($field instanceof Addresses) {
            $addresses = [];

            // Update the element's first address, and keep any others it has.
            if ($element->id) {
                $existing = AddressElement::find()
                    ->fieldId($field->id)
                    ->owner($element)
                    ->status(null)
                    ->all();

                foreach ($existing as $address) {
                    $addresses[$address->id] = [];
                }
            }

            $key = array_key_first($addresses);

            // Craft requires a label for each address by default, so a new one is named after its field.
            if ($key === null && ($parts['title'] ?? '') === '') {
                $parts['title'] = $field->name;
            }

            $addresses[$key ?? 'new1'] = $parts;

            return $addresses;
        }

        // Start from the element's current value, so parts that aren't mapped are kept.
        if (!is_array($value)) {
            $current = $element->id ? $element->getFieldValue($field->handle) : null;
            $value = is_object($current) && method_exists($current, 'toArray') ? $current->toArray() : [];
        }

        $keep = array_flip([...array_keys($this->getCompoundFieldParts($field::class) ?? []), 'placeId', 'zoom', 'raw']);

        return array_merge(array_intersect_key($value, $keep), $parts);
    }

    /**
     * A Craft Table reads a cell by its column's ID or handle, so offer both. Formie stores a date as a calendar day and a time
     * as the clock time entered, and each needs the site's timezone so the entry shows what was submitted.
     */
    private function _prepareTableRows(Table $field, array $rows, mixed $rawRows): array
    {
        $rawRows = is_array($rawRows) ? array_values($rawRows) : [];
        $timezone = new DateTimeZone(Craft::$app->getTimeZone());

        foreach ($rows as $rowKey => $row) {
            if (!is_array($row)) {
                continue;
            }

            foreach ($field->columns as $colId => $column) {
                $handle = $column['handle'] ?? $colId;
                $cell = $rawRows[$rowKey][$colId] ?? null;

                if ($cell instanceof DateTimeInterface) {
                    $row[$handle] = new DateTime($cell->format(($column['type'] ?? '') === 'date' ? 'Y-m-d' : 'Y-m-d H:i:s'), $timezone);
                }

                $row[$colId] = $row[$handle] ?? null;
            }

            $rows[$rowKey] = $row;
        }

        return $rows;
    }
}
