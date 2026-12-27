<?php
namespace verbb\formie\integrations\elements;

use verbb\formie\attributes\FormIntegrationSetting;
use verbb\formie\base\Element;
use verbb\formie\base\FormInterface;
use verbb\formie\base\Integration;
use verbb\formie\elements\Form;
use verbb\formie\elements\Submission;
use verbb\formie\events\ModifyFieldIntegrationValueEvent;
use verbb\formie\fields\values\DateFieldValue;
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

use Carbon\Carbon;
use Solspace\Calendar\Calendar;
use Solspace\Calendar\Elements\Event as EventElement;

class CalendarEvent extends Element
{
    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return Craft::t('formie', 'Calendar Event');
    }

    public static function getRequiredPlugins(): array
    {
        return ['calendar'];
    }


    // Properties
    // =========================================================================

    #[FormIntegrationSetting]
    public ?int $calendarId = null;

    #[FormIntegrationSetting]
    public int|array|null $defaultAuthorId = null;


    // Public Methods
    // =========================================================================

    public function getDescription(): string
    {
        return Craft::t('formie', 'Map content provided by form submissions to create {name} elements.', ['name' => static::displayName()]);
    }

    public function fetchConfig(): IntegrationConfig
    {
        $customFields = [];

        if (class_exists(Calendar::class)) {
            $calendars = Calendar::getInstance()->calendars->getAllAllowedCalendars();

            foreach ($calendars as $calendar) {
                $fields = $this->getFieldLayoutFields($calendar->getFieldLayout());

                $customFields[] = new IntegrationCollection([
                    'id' => $calendar->id,
                    'name' => $calendar->name,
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
                'name' => Craft::t('app', 'Start Date'),
                'handle' => 'startDate',
                'type' => IntegrationField::TYPE_DATECLASS,
            ]),
            new IntegrationField([
                'name' => Craft::t('app', 'End Date'),
                'handle' => 'endDate',
                'type' => IntegrationField::TYPE_DATECLASS,
            ]),
            new IntegrationField([
                'name' => Craft::t('app', 'All Day'),
                'handle' => 'allDay',
                'type' => IntegrationField::TYPE_BOOLEAN,
            ]),
            new IntegrationField([
                'name' => Craft::t('app', 'Enabled'),
                'handle' => 'enabled',
                'type' => IntegrationField::TYPE_BOOLEAN,
            ]),
            new IntegrationField([
                'name' => Craft::t('app', 'Repeat Rule'),
                'handle' => 'rrule',
            ]),
            new IntegrationField([
                'name' => Craft::t('app', 'Repeat Interval'),
                'handle' => 'interval',
            ]),
            new IntegrationField([
                'name' => Craft::t('app', 'Repeat Frequency'),
                'handle' => 'freq',
            ]),
            new IntegrationField([
                'name' => Craft::t('app', 'Repeat Count'),
                'handle' => 'count',
            ]),
            new IntegrationField([
                'name' => Craft::t('app', 'Repeat Until'),
                'handle' => 'until',
                'type' => IntegrationField::TYPE_DATECLASS,
            ]),
            new IntegrationField([
                'name' => Craft::t('app', 'Repeat By Month'),
                'handle' => 'byMonth',
            ]),
            new IntegrationField([
                'name' => Craft::t('app', 'Repeat Year Day'),
                'handle' => 'byYearDay',
            ]),
            new IntegrationField([
                'name' => Craft::t('app', 'Repeat By Month Day'),
                'handle' => 'byMonthDay',
            ]),
            new IntegrationField([
                'name' => Craft::t('app', 'Repeat By Day'),
                'handle' => 'byDay',
            ]),
            new IntegrationField([
                'name' => Craft::t('app', 'Select Dates'),
                'handle' => 'selectDates',
            ]),
        ];
    }

    public function getUpdateAttributes(): array
    {
        $attributes = [];

        if (class_exists(Calendar::class)) {
            $calendars = Calendar::getInstance()->calendars->getAllAllowedCalendars();

            foreach ($calendars as $calendar) {
                $attributes[$calendar->id] = [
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

                if ($fieldLayout = $calendar->getFieldLayout()) {
                    foreach ($fieldLayout->getCustomFields() as $field) {
                        if (!$this->fieldCanBeUniqueId($field)) {
                            continue;
                        }

                        $attributes[$calendar->id][] = new IntegrationField([
                            'handle' => $field->handle,
                            'name' => $field->name,
                            'type' => $this->getFieldTypeForField(get_class($field)),
                            'sourceType' => get_class($field),
                        ]);
                    }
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


    protected function modifyFieldMappingValue(ModifyFieldIntegrationValueEvent $event): void
    {
        if (in_array($event->integrationField->handle, ['startDate', 'endDate', 'until'])) {
            $event->value = $this->_toCalendarDate($event->value);
        }

        parent::modifyFieldMappingValue($event);
    }

    protected function executePayload(Submission $submission): IntegrationResult
    {
        $this->beginPayloadDelivery($submission);

        if (!$this->calendarId) {
            Integration::error($this, Craft::t('formie', 'Unable to save element integration. No `calendarId`.'), true);

            return $this->resultForPayload(false);
        }

        try {
            $calendar = Calendar::getInstance()->calendars->getCalendarById($this->calendarId);

            $event = $this->getElementForPayload(EventElement::class, $this->calendarId, $submission, [
                'calendarId' => $calendar->id,
            ]);

            $event->siteId = $submission->siteId;
            $event->calendarId = $calendar->id;

            // An existing event keeps its author, unless one is mapped.
            if (!$event->id && ($defaultAuthorId = $this->_getDefaultAuthorId())) {
                $event->authorId = $defaultAuthorId;
            }

            $attributeValues = $this->getFieldMappingValues($submission, $this->attributeMapping, $this->getElementAttributes());

            // Filter empty values
            if (!$this->overwriteValues) {
                $attributeValues = $this->withoutEmptyMappedValues($attributeValues);
            }

            foreach ($attributeValues as $eventFieldHandle => $fieldValue) {
                if ($eventFieldHandle === 'author') {
                    if (isset($fieldValue[0])) {
                        $event->authorId = $fieldValue[0] ?? null;
                    }
                } elseif (in_array($eventFieldHandle, ['startDate', 'endDate', 'until'])) {
                    $event->{$eventFieldHandle} = $this->_toCalendarDate($fieldValue);
                } else {
                    $event->{$eventFieldHandle} = $fieldValue;
                }
            }

            $fields = $this->_getCalendarSettings()->fields ?? [];
            $fieldValues = $this->getFieldMappingValues($submission, $this->fieldMapping, $fields);

            // Filter empty values
            if (!$this->overwriteValues) {
                $fieldValues = $this->withoutEmptyMappedValues($fieldValues);
            }

            $event->setFieldValues($this->prepareCompoundFieldValues($event, $fieldValues));

            // Although empty, because we pass via reference, we need variables
            $endpoint = '';
            $method = '';

            // Allow events to cancel sending - return as success
            if (!$this->beforeSendPayload($submission, $endpoint, $event, $method)) {
                return $this->resultForPayload(true);
            }

            if (!$event->validate()) {
                Integration::error($this, Craft::t('formie', 'Unable to validate “{type}” element integration. Error: {error}.', [
                    'type' => $this->handle,
                    'error' => Json::encode($event->getErrors()),
                ]), true);

                return $this->resultForPayload(false);
            }

            if (!Craft::$app->getElements()->saveElement($event)) {
                Integration::error($this, Craft::t('formie', 'Unable to save “{type}” element integration. Error: {error}.', [
                    'type' => $this->handle,
                    'error' => Json::encode($event->getErrors()),
                ]), true);

                return $this->resultForPayload(false);
            }

            $this->recordDispatchElement($event);

            // Allow events to say the response is invalid
            if (!$this->afterSendPayload($submission, '', $event, '', [])) {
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
        $rules[] = [['calendarId', 'defaultAuthorId'], 'required', 'on' => [Integration::SCENARIO_FORM]];

        $fields = $this->_getCalendarSettings()->fields ?? [];

        $rules[] = [['fieldMapping'], 'validateFieldMapping', 'params' => $fields, 'when' => function($model) {
            return $model->enabled;
        }, 'on' => [Integration::SCENARIO_FORM], 'skipOnEmpty' => false];

        return $rules;
    }

    protected function defineFormSettingsSchema(FormInterface $form): array
    {
        $schema = parent::defineFormSettingsSchema($form);
        $selectedCalendarId = (string)($this->calendarId ?? '');

        if ($selectedCalendarId === '') {
            $selectedCalendarId = $this->_getFirstCalendarId();
        }

        $schema[] = SchemaHelper::comboboxField([
            'name' => 'calendarId',
            'label' => Craft::t('formie', 'Calendar'),
            'instructions' => Craft::t('formie', 'Select a calendar to map content to. This will reflect the available fields to map to.'),
            'required' => true,
            'placeholder' => Craft::t('formie', 'Select an option'),
            'options' => $this->_getCalendarOptions(),
        ]);
        $schema[] = SchemaHelper::elementSelectField([
            'name' => 'defaultAuthorId',
            'label' => Craft::t('formie', 'Default Event Author'),
            'instructions' => Craft::t('formie', 'Select a user to be the default author for the created event. An event must always have an author.'),
            'required' => true,
            'selectionLabel' => Craft::t('formie', 'Choose a User'),
            'config' => [
                'jsClass' => 'Craft.ElementSelectInput',
                'elementType' => User::class,
                'limit' => 1,
            ],
        ]);
        $schema[] = SchemaHelper::integrationFieldMappingField([
            'name' => 'attributeMapping',
            'label' => Craft::t('formie', 'Event Attribute Mapping'),
            'instructions' => Craft::t('formie', 'Choose how your form fields should map to your {label} attributes.', ['label' => 'Event']),
            'integrationLabel' => Craft::t('formie', 'Element Field'),
            'showRefreshButton' => false,
            'valueLabel' => Craft::t('formie', 'Form Field / Static Value'),
            'integrationFields' => $this->convertIntegrationFieldsToSchema($this->getElementAttributes()),
        ]);

        $fieldMappingSchema = $this->convertIntegrationFieldsToSchema($this->_getCalendarSettings($selectedCalendarId)->fields ?? []);
        $fieldCollections = $this->getElementFieldCollections();

        if (array_filter($fieldCollections)) {
            $schema[] = SchemaHelper::integrationFieldMappingField([
                'name' => 'fieldMapping',
                'label' => Craft::t('formie', 'Event Field Mapping'),
                'instructions' => Craft::t('formie', 'Choose how your form fields should map to your {label} fields.', ['label' => 'Event']),
                'integrationLabel' => Craft::t('formie', 'Element Field'),
                'showRefreshButton' => false,
                'valueLabel' => Craft::t('formie', 'Form Field / Static Value'),
                'selectedCollectionField' => 'calendarId',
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
            'label' => Craft::t('formie', 'Update Events'),
            'instructions' => Craft::t('formie', 'Whether this integration should update an existing event if found, or always create a new event.'),
        ]);

        $updateAttributes = $this->getUpdateAttributes();
        $updateMappingSchema = $this->convertIntegrationFieldsToSchema($updateAttributes[$selectedCalendarId] ?? []);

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
                'selectedCollectionField' => 'calendarId',
                'integrationFieldCollections' => $this->convertFieldCollectionsToSchema($updateAttributes),
                'integrationFields' => $updateMappingSchema,
            ]);
        }

        return $schema;
    }


    // Private Methods
    // =========================================================================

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

    /**
     * Calendar expects dates as Carbon objects, not DateTime. A blank optional date stays null, so it's left out of
     * the event in the same way as a date that isn't mapped.
     */
    private function _toCalendarDate(mixed $value): ?Carbon
    {
        $date = DateFieldValue::toDateTime($value);

        return $date ? new Carbon($date->format('Y-m-d H:i:s'), 'utc') : null;
    }

    private function _getCalendarSettings(?string $calendarId = null)
    {
        $calendars = $this->getConfigValue('elements');

        return ArrayHelper::firstWhere($calendars, 'id', $calendarId ?? $this->calendarId);
    }

    private function _getCalendarOptions(): array
    {
        $options = [];

        foreach ($this->getConfigValue('elements') as $calendar) {
            $options[] = ['label' => (string)$calendar->name, 'value' => (string)$calendar->id];
        }

        return $options;
    }

    private function _getFirstCalendarId(): string
    {
        return $this->_getCalendarOptions()[0]['value'] ?? '';
    }
}
