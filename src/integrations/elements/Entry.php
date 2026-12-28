<?php
namespace verbb\formie\integrations\elements;

use verbb\formie\attributes\FormIntegrationSetting;
use verbb\formie\base\Element;
use verbb\formie\base\FormInterface;
use verbb\formie\base\Integration;
use verbb\formie\elements\Submission;
use verbb\formie\helpers\ArrayHelper;
use verbb\formie\helpers\SchemaHelper;
use verbb\formie\models\IntegrationCollection;
use verbb\formie\models\IntegrationConfig;
use verbb\formie\models\IntegrationField;
use verbb\formie\models\IntegrationResult;

use Craft;
use craft\base\Element as CraftElement;
use craft\elements\Entry as EntryElement;
use craft\elements\User;
use craft\helpers\Json;

use Throwable;

class Entry extends Element
{
    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return Craft::t('formie', 'Entry');
    }


    // Properties
    // =========================================================================

    #[FormIntegrationSetting]
    public ?string $entryTypeSection = null;

    #[FormIntegrationSetting]
    public mixed $defaultAuthorId = null;

    #[FormIntegrationSetting]
    public bool $useSubmissionUserAsAuthor = false;

    #[FormIntegrationSetting]
    public ?bool $createDraft = null;


    // Public Methods
    // =========================================================================

    public function __construct($config = [])
    {
        // Normalize the options
        unset($config['entryTypeId']);
        unset($config['entryTypeUid']);

        parent::__construct($config);
    }

    public function getDescription(): string
    {
        return Craft::t('formie', 'Map content provided by form submissions to create {name} elements.', ['name' => static::displayName()]);
    }

    public function fetchConfig(): IntegrationConfig
    {
        $customFields = [];

        $sections = Craft::$app->getEntries()->getAllSections();

        foreach ($sections as $section) {
            if ($section->type === 'single') {
                continue;
            }

            foreach ($section->getEntryTypes() as $entryType) {
                $fields = $this->getFieldLayoutFields($entryType->getFieldLayout());

                $customFields[$section->name][] = new IntegrationCollection([
                    'id' => $section->uid . ':' . $entryType->uid,
                    'name' => $entryType->name,
                    'fields' => $fields,
                ]);
            }
        }

        return new IntegrationConfig([
            'elements' => $customFields,
            'attributes' => $this->getElementAttributes(),
        ]);
    }

    public function getElementAttributes(): array
    {
        return [
            new IntegrationField([
                'name' => Craft::t('app', 'Title'),
                'handle' => 'title',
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
                'name' => Craft::t('app', 'Author'),
                'handle' => 'author',
                'type' => IntegrationField::TYPE_ARRAY,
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
        ];
    }

    public function getUpdateAttributes(): array
    {
        $attributes = [];

        $sections = Craft::$app->getEntries()->getAllSections();

        foreach ($sections as $section) {
            if ($section->type === 'single') {
                continue;
            }

            foreach ($section->getEntryTypes() as $entryType) {
                $key = $section->uid . ':' . $entryType->uid;

                $attributes[$key] = [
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

                foreach ($entryType->getFieldLayout()->getCustomFields() as $field) {
                    if (!$this->fieldCanBeUniqueId($field)) {
                        continue;
                    }

                    $attributes[$key][] = new IntegrationField([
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

    public function getAuthor($form): array
    {
        $defaultAuthorId = $this->_getDefaultAuthorId();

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
        $entriesService = Craft::$app->getEntries();

        if (!$this->entryTypeSection || !str_contains($this->entryTypeSection, ':')) {
            Integration::error($this, Craft::t('formie', 'Unable to save element integration. No `entryTypeId`.'), true);

            return $this->resultForPayload(false);
        }

        try {
            [$sectionIdentifier, $entryTypeIdentifier] = explode(':', $this->entryTypeSection);

            // Detect UID format (has dashes, standard UID pattern)
            if (str_contains($sectionIdentifier, '-')) {
                $section = $entriesService->getSectionByUid($sectionIdentifier);
                $entryType = $entriesService->getEntryTypeByUid($entryTypeIdentifier);
            } else {
                $section = $entriesService->getSectionById((int)$sectionIdentifier);
                $entryType = $entriesService->getEntryTypeById((int)$entryTypeIdentifier);
            }

            if (!$section || !$entryType) {
                Integration::error($this, Craft::t('formie', 'Unable to save element integration. Missing `section` or `entryType`.'), true);

                return $this->resultForPayload(false);
            }

            $entry = $this->getElementForPayload(EntryElement::class, $this->_getEntryTypeSelection($this->entryTypeSection), $submission, [
                'typeId' => $entryType->id,
                'sectionId' => $section->id,
            ]);

            $entry->siteId = $submission->siteId;
            $entry->typeId = $entryType->id;
            $entry->sectionId = $section->id;

            if ($authorId = $this->_resolveAuthorId($submission)) {
                $entry->authorId = $authorId;
            }

            $attributeValues = $this->getFieldMappingValues($submission, $this->attributeMapping, $this->getElementAttributes());

            // Filter empty values
            if (!$this->overwriteValues) {
                $attributeValues = $this->withoutEmptyMappedValues($attributeValues);
            }

            foreach ($attributeValues as $entryFieldHandle => $fieldValue) {
                if ($entryFieldHandle === 'author') {
                    $fieldValue = $this->_normalizeIds($fieldValue);

                    $entry->setAuthorIds($fieldValue);
                } else {
                    $entry->{$entryFieldHandle} = $fieldValue;
                }
            }

            $fields = $this->_getEntryTypeSettings()->fields ?? [];
            $fieldValues = $this->getFieldMappingValues($submission, $this->fieldMapping, $fields);

            // Filter empty values
            if (!$this->overwriteValues) {
                $fieldValues = $this->withoutEmptyMappedValues($fieldValues);
            }

            $entry->setFieldValues($this->prepareCompoundFieldValues($entry, $fieldValues));
            $entry->updateTitle();

            // If we're not mapping to the status, ensure it's inherited from the section's default
            $statusAttributeMapping = $this->normalizeFieldMappingValue($this->attributeMapping['enabled'] ?? '');

            if ($statusAttributeMapping === '') {
                $siteSettings = ArrayHelper::firstWhere($section->getSiteSettings(), 'siteId', $entry->siteId);
                $enabled = $siteSettings->enabledByDefault;

                if (Craft::$app->getIsMultiSite() && count($entry->getSupportedSites()) > 1) {
                    $entry->enabled = true;
                    $entry->setEnabledForSite($enabled);
                } else {
                    $entry->enabled = $enabled;
                    $entry->setEnabledForSite(true);
                }
            }

            // Although empty, because we pass via reference, we need variables
            $endpoint = '';
            $method = '';

            // Allow events to cancel sending - return as success
            if (!$this->beforeSendPayload($submission, $endpoint, $entry, $method)) {
                return $this->resultForPayload(true);
            }

            // Check if we need to create a new draft
            if ($this->createDraft) {
                $authorId = $entry->authorId ?? Craft::$app->getUser()->getId();

                // Is this a brand-new entry?
                if (!$entry->id) {
                    $entry->setScenario(CraftElement::SCENARIO_ESSENTIALS);

                    if (!Craft::$app->getDrafts()->saveElementAsDraft($entry, $authorId)) {
                        Integration::error($this, Craft::t('formie', 'Unable to save “{type}” draft element integration. Error: {error}.', [
                            'type' => $this->handle,
                            'error' => Json::encode($entry->getErrors()),
                        ]), true);

                        return $this->resultForPayload(false);
                    }

                    $this->afterSendPayload($submission, '', $entry, '', []);
                } else {
                    // Otherwise, create a new draft on the entry
                    $draft = Craft::$app->getDrafts()->createDraft($entry, $authorId);

                    $this->afterSendPayload($submission, '', $entry, '', ['draft' => $draft]);
                }

                $this->recordDispatchElement($entry);

                return $this->resultForPayload(true);
            }

            if (!$entry->validate()) {
                Integration::error($this, Craft::t('formie', 'Unable to validate “{type}” element integration. Error: {error}.', [
                    'type' => $this->handle,
                    'error' => Json::encode($entry->getErrors()),
                ]), true);

                return $this->resultForPayload(false);
            }

            if (!Craft::$app->getElements()->saveElement($entry, true, true, $this->updateSearchIndexes)) {
                Integration::error($this, Craft::t('formie', 'Unable to save “{type}” element integration. Error: {error}.', [
                    'type' => $this->handle,
                    'error' => Json::encode($entry->getErrors()),
                ]), true);

                return $this->resultForPayload(false);
            }

            $this->recordDispatchElement($entry);

            // Allow events to say the response is invalid
            if (!$this->afterSendPayload($submission, '', $entry, '', [])) {
                return $this->resultForPayload(true);
            }

            $this->recordDispatchElement($entry);
        } catch (Throwable $e) {
            $error = Craft::t('formie', 'Element integration failed for submission “{submission}”. Error: {error} {file}:{line}. Trace: “{trace}”.', [
                'error' => Integration::getExceptionLogMessage($e),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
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
        $rules[] = [['createDraft'], 'safe', 'on' => [Integration::SCENARIO_FORM]];

        // Validate the following when saving form settings
        $rules[] = [['entryTypeSection', 'defaultAuthorId'], 'required', 'on' => [Integration::SCENARIO_FORM]];

        // Find the field for the entry type - a little trickier due to nested in sections
        $fields = $this->_getEntryTypeSettings()->fields ?? [];

        $rules[] = [
            ['fieldMapping'], 'validateFieldMapping', 'params' => $fields, 'when' => function($model) {
                return $model->enabled;
            }, 'on' => [Integration::SCENARIO_FORM], 'skipOnEmpty' => false,
        ];

        return $rules;
    }

    protected function defineFormSettingsSchema(FormInterface $form): array
    {
        $schema = parent::defineFormSettingsSchema($form);
        $selectedEntryTypeSection = $this->_getEntryTypeSelection($this->entryTypeSection);

        if ($selectedEntryTypeSection === '') {
            $selectedEntryTypeSection = $this->_getFirstEntryTypeId();
        }

        $schema[] = SchemaHelper::comboboxField([
            'name' => 'entryTypeSection',
            'label' => Craft::t('formie', 'Entry Type'),
            'instructions' => Craft::t('formie', 'Select an entry type to map content to. This will reflect the available fields to map to.'),
            'required' => true,
            'placeholder' => Craft::t('formie', 'Select an option'),
            'options' => $this->_getEntryTypeOptions(),
        ]);
        $schema[] = SchemaHelper::lightswitchField([
            'name' => 'useSubmissionUserAsAuthor',
            'label' => Craft::t('formie', 'Use Submission User as Author'),
            'instructions' => Craft::t('formie', 'Use the user recorded on the submission as the entry author. Requires **Collect User** to be enabled on the form. If no user is recorded, the default author below is used.'),
        ]);
        $schema[] = SchemaHelper::elementSelectField([
            'name' => 'defaultAuthorId',
            'label' => Craft::t('formie', 'Default Entry Author'),
            'instructions' => Craft::t('formie', 'Select a user to be the default author for the created entry. An entry must always have an author. When **Use Submission User as Author** is enabled, this user is used as a fallback when no submission user is available.'),
            'required' => true,
            'selectionLabel' => Craft::t('formie', 'Choose a User'),
            'elementType' => User::class,
            'limit' => 1,
        ]);
        $schema[] = SchemaHelper::integrationFieldMappingField([
            'name' => 'attributeMapping',
            'label' => Craft::t('formie', 'Entry Attribute Mapping'),
            'instructions' => Craft::t('formie', 'Choose how your form fields should map to your {label} attributes.', ['label' => 'Entry']),
            'integrationLabel' => Craft::t('formie', 'Element Field'),
            'showRefreshButton' => false,
            'valueLabel' => Craft::t('formie', 'Form Field / Static Value'),
            'integrationFields' => $this->convertIntegrationFieldsToSchema($this->getElementAttributes()),
        ]);

        $fieldMappingSchema = $this->convertIntegrationFieldsToSchema($this->_getEntryTypeSettings($selectedEntryTypeSection)->fields ?? []);
        $fieldCollections = $this->getElementFieldCollections();

        if (array_filter($fieldCollections)) {
            $schema[] = SchemaHelper::integrationFieldMappingField([
                'name' => 'fieldMapping',
                'label' => Craft::t('formie', 'Entry Field Mapping'),
                'instructions' => Craft::t('formie', 'Choose how your form fields should map to your {label} fields.', ['label' => 'Entry']),
                'integrationLabel' => Craft::t('formie', 'Element Field'),
                'showRefreshButton' => false,
                'valueLabel' => Craft::t('formie', 'Form Field / Static Value'),
                'selectedCollectionField' => 'entryTypeSection',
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
            'name' => 'createDraft',
            'label' => Craft::t('formie', 'Create a New Draft'),
            'instructions' => Craft::t('formie', 'Save each submission as a draft to review before it’s published, added to the existing entry when one is found. Earlier drafts are never matched, so every submission creates a new draft.'),
        ]);
        $schema[] = SchemaHelper::lightswitchField([
            'name' => 'updateElement',
            'label' => Craft::t('formie', 'Update Entries'),
            'instructions' => Craft::t('formie', 'Whether this integration should update an existing entry if found, or always create a new entry.'),
        ]);

        $updateAttributes = $this->getUpdateAttributes();
        $updateMappingSchema = $this->convertIntegrationFieldsToSchema($updateAttributes[$selectedEntryTypeSection] ?? []);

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
                'selectedCollectionField' => 'entryTypeSection',
                'integrationFieldCollections' => $this->convertFieldCollectionsToSchema($updateAttributes),
                'integrationFields' => $updateMappingSchema,
            ]);
        }

        $schema[] = SchemaHelper::lightswitchField([
            'name' => 'updateSearchIndexes',
            'label' => Craft::t('app', 'Update Search Index'),
            'instructions' => Craft::t('formie', 'Whether this integration should update the search indexes to include content for this element.'),
            'defaultValue' => $this->updateSearchIndexes,
        ]);

        return $schema;
    }


    // Private Methods
    // =========================================================================

    private function _getEntryTypeSettings(?string $entryTypeSection = null)
    {
        $entryTypes = $this->getConfigValue('elements');
        $selectedEntryTypeSection = $this->_getEntryTypeSelection($entryTypeSection ?? $this->entryTypeSection);

        if (!is_array($entryTypes)) {
            return [];
        }

        foreach ($entryTypes as $entryType) {
            if (!is_array($entryType)) {
                continue;
            }

            if ($collection = ArrayHelper::firstWhere($entryType, 'id', $selectedEntryTypeSection)) {
                return $collection;
            }
        }

        return [];
    }

    /**
     * Metadata and update attributes are keyed by UIDs. A selection made before those existed, or restored from an old
     * export or submission, can still name the same section and entry type by ID.
     */
    private function _getEntryTypeSelection(?string $selection): string
    {
        $selection = (string)$selection;

        if (!preg_match('/^(\d+):(\d+)$/D', $selection, $matches)) {
            return $selection;
        }

        $entriesService = Craft::$app->getEntries();
        $section = $entriesService->getSectionById((int)$matches[1]);
        $entryType = $entriesService->getEntryTypeById((int)$matches[2]);

        return $section && $entryType ? $section->uid . ':' . $entryType->uid : $selection;
    }

    private function _getEntryTypeOptions(): array
    {
        $options = [];
        $elements = $this->getConfigValue('elements');

        if (!is_array($elements)) {
            return $options;
        }

        foreach ($elements as $sectionName => $entryTypes) {
            if (!is_array($entryTypes)) {
                continue;
            }

            foreach ($entryTypes as $entryType) {
                $id = $entryType->id ?? $entryType['id'] ?? null;
                $name = $entryType->name ?? $entryType['name'] ?? null;

                if ($id === null || $name === null) {
                    continue;
                }

                $sectionLabel = is_string($sectionName) ? trim($sectionName) : '';
                $label = $sectionLabel ? "{$sectionLabel}: {$name}" : (string)$name;
                $options[] = ['label' => $label, 'value' => (string)$id];
            }
        }

        return $options;
    }

    private function _getFirstEntryTypeId(): string
    {
        $elements = $this->getConfigValue('elements');

        if (!is_array($elements)) {
            return '';
        }

        foreach ($elements as $entryTypes) {
            if (!is_array($entryTypes) || empty($entryTypes)) {
                continue;
            }

            $first = reset($entryTypes);
            $id = $first->id ?? $first['id'] ?? null;

            if ($id !== null) {
                return (string)$id;
            }
        }

        return '';
    }

    private function _resolveAuthorId(Submission $submission): ?int
    {
        if ($this->useSubmissionUserAsAuthor && $submission->userId) {
            return (int)$submission->userId;
        }

        return $this->_getDefaultAuthorId();
    }

    private function _getDefaultAuthorId(): ?int
    {
        // The builder saves `[{id, siteId}]`, while forms from Formie 3 keep a list of IDs such as `["10"]`.
        $value = $this->defaultAuthorId;

        if (is_array($value)) {
            $value = reset($value);

            if (is_array($value)) {
                $value = $value['id'] ?? null;
            }
        }

        return is_numeric($value) ? (int)$value : null;
    }

    private function _normalizeIds($content): array
    {
        if ($content === null || $content === '') {
            return [];
        }

        // If it's already an array, recurse
        if (is_array($content)) {
            $ids = [];

            foreach ($content as $value) {
                $ids = array_merge($ids, $this->_normalizeIds($value));
            }

            return array_values(array_unique($ids));
        }

        // If it's a string, try JSON decode first
        if (is_string($content)) {
            if (Json::isJsonObject($content) || str_starts_with(trim($content), '[')) {
                $decoded = Json::decodeIfJson($content);

                if ($decoded !== null) {
                    return $this->_normalizeIds($decoded);
                }
            }

            // Fallback: comma-separated values in a string
            if (preg_match('/^\[(.*)\]$/', trim($content), $matches)) {
                return array_values(array_unique(
                    array_map('intval', array_map('trim', explode(',', $matches[1])))
                ));
            }

            // Otherwise single value
            return [(int)$content];
        }

        // Numeric scalars
        if (is_numeric($content)) {
            return [(int)$content];
        }

        return [];
    }
}
