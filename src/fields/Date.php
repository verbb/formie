<?php
namespace verbb\formie\fields;

use verbb\formie\Formie;
use verbb\formie\base\Field;
use verbb\formie\base\FixedParentField;
use verbb\formie\base\IntegrationInterface;
use verbb\formie\base\PreviewableFieldInterface;
use verbb\formie\base\SortableFieldInterface;
use verbb\formie\content\FieldStorageCodec;
use verbb\formie\elements\Submission;
use verbb\formie\events\ModifyDateTimeFormatEvent;
use verbb\formie\events\ModifyFieldValueEvent;
use verbb\formie\events\RegisterDateTimeFormatOptionsEvent;
use verbb\formie\fields\definitions\FieldReferenceValue;
use verbb\formie\fields\definitions\FieldValueType;
use verbb\formie\fields\subfields\DateAmPmDropdown;
use verbb\formie\fields\subfields\DateDate;
use verbb\formie\fields\subfields\DateDayDropdown;
use verbb\formie\fields\subfields\DateDayNumber;
use verbb\formie\fields\subfields\DateHourDropdown;
use verbb\formie\fields\subfields\DateHourNumber;
use verbb\formie\fields\subfields\DateMinuteDropdown;
use verbb\formie\fields\subfields\DateMinuteNumber;
use verbb\formie\fields\subfields\DateMonthDropdown;
use verbb\formie\fields\subfields\DateMonthNumber;
use verbb\formie\fields\subfields\DateSecondDropdown;
use verbb\formie\fields\subfields\DateSecondNumber;
use verbb\formie\fields\subfields\DateTime as DateTimeSubfield;
use verbb\formie\fields\subfields\DateYearDropdown;
use verbb\formie\fields\subfields\DateYearNumber;
use verbb\formie\fields\values\DateFieldValue;
use verbb\formie\fields\values\DateRangeFieldValue;
use verbb\formie\fields\values\OptionValue;
use verbb\formie\fields\values\SingleOptionFieldValue;
use verbb\formie\gql\types\generators\FieldAttributeGenerator;
use verbb\formie\helpers\ArrayHelper;
use verbb\formie\helpers\SchemaHelper;
use verbb\formie\helpers\ValidationMessagesHelper;
use verbb\formie\models\BrowserModule;
use verbb\formie\models\FieldLayoutRow;
use verbb\formie\models\IntegrationField;
use verbb\formie\models\SlotTag;
use verbb\formie\positions\Hidden as HiddenPosition;
use verbb\formie\references\ReferenceCondition;
use verbb\formie\references\ReferenceType;
use verbb\formie\theme\context\RenderContext;

use Craft;
use craft\base\ElementInterface;
use craft\gql\GqlEntityRegistry;
use craft\gql\types\DateTime as DateTimeType;
use craft\helpers\DateTimeHelper;
use craft\helpers\Db;
use craft\helpers\Gql;
use craft\helpers\Json;
use craft\i18n\Locale;

use yii\base\Event;
use yii\db\ExpressionInterface;
use yii\db\Schema;

use DateTime;
use DateTimeInterface;
use DateTimeZone;

use Faker\Generator as FakerFactory;
use GraphQL\Type\Definition\InputObjectType;
use GraphQL\Type\Definition\ObjectType;
use GraphQL\Type\Definition\ResolveInfo;
use GraphQL\Type\Definition\Type;

class Date extends FixedParentField implements SortableFieldInterface, PreviewableFieldInterface
{
    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return Craft::t('formie', 'Date/Time');
    }

    public static function getSvgIconPath(): string
    {
        return 'formie/_formfields/date/icon.svg';
    }

    public static function supportsGqlConfigProvider(): bool
    {
        return true;
    }

    public static function gqlContentTypeFromConfig(array $config): Type|array
    {
        if (self::_configCollectsRange($config)) {
            return self::_gqlDateRangeTypeFromConfig($config);
        }

        return self::_gqlDateContentType($config['handle'] ?? '');
    }

    public static function gqlContentMutationArgumentTypeFromConfig(array $config): Type|array
    {
        if (self::_configCollectsRange($config)) {
            return [
                'name' => $config['handle'] ?? '',
                'type' => self::_gqlDateRangeInputTypeFromConfig($config),
                'description' => $config['instructions'] ?? null,
            ];
        }

        return [
            'name' => $config['handle'] ?? '',
            'type' => DateTimeType::getType(),
            'description' => $config['instructions'] ?? null,
        ];
    }

    public static function toDateTime($value): DateTime|bool
    {
        // We should never deal with timezones
        return DateTimeHelper::toDateTime($value, false, false);
    }

    /**
     * GraphQL's `DateTime` scalar moves a sent date to the system time zone. Return it as written instead, for values
     * stored as wall-clock dates and times.
     */
    public static function gqlMutationWallClock(DateTimeInterface $value, mixed $sent): DateTime
    {
        // Parse what was sent the way the scalar does, minus the conversion. Only trust it when it names the same
        // moment the scalar parsed, in case the sent value couldn't be matched to this argument.
        $dateTime = is_string($sent) ? self::toDateTime(Json::decodeIfJson($sent)) : false;

        if (!$dateTime || $dateTime->getTimestamp() !== $value->getTimestamp()) {
            // The scalar reads a value without an offset as UTC, so UTC gives back what was written for those.
            $dateTime = DateTime::createFromInterface($value)->setTimezone(new DateTimeZone('UTC'));
        }

        return $dateTime;
    }

    public static function dbType(): string
    {
        return Schema::TYPE_JSON;
    }

    public static function queryCondition(array $instances, mixed $value, array &$params): array|string|ExpressionInterface|false|null
    {
        if (is_array($value) && array_key_exists('value', $value)) {
            $value = $value['value'];
        }

        if (is_array($value) && array_key_exists('datetime', $value)) {
            $value = $value['datetime'];
        }

        if ($value === ':empty:' || $value === ':notempty:') {
            $partKeys = ['year', 'month', 'day', 'hour', 'minute', 'second', 'ampm'];
            $conditions = $value === ':empty:' ? ['and'] : ['or'];

            foreach ($partKeys as $partKey) {
                $partSql = self::_valueSqlForPart($instances, $partKey);

                if ($partSql === null) {
                    continue;
                }

                if ($value === ':empty:') {
                    $conditions[] = ['or', [$partSql => null], [$partSql => '']];
                } else {
                    $conditions[] = ['not', [$partSql => null]];
                }
            }

            return count($conditions) > 1 ? $conditions : false;
        }

        if (is_array($value)) {
            $knownPartKeys = ['year', 'month', 'day', 'hour', 'minute', 'second', 'ampm'];
            $partCriteria = array_intersect_key($value, array_flip($knownPartKeys));

            if (!empty($partCriteria)) {
                $partConditions = ['and'];

                foreach ($partCriteria as $partKey => $partValue) {
                    $partSql = self::_valueSqlForPart($instances, $partKey);

                    if ($partSql === null) {
                        continue;
                    }

                    $columnType = $partKey === 'ampm' ? Schema::TYPE_STRING : Schema::TYPE_INTEGER;
                    $partConditions[] = Db::parseParam($partSql, $partValue, columnType: $columnType);
                }

                return count($partConditions) > 1 ? $partConditions : false;
            }
        }

        $comparableSql = self::_valueSqlForComparable($instances);

        if ($comparableSql === null) {
            return false;
        }

        $normalizedComparableValue = self::_normalizeComparableQueryValue($value);

        if ($normalizedComparableValue === null) {
            return false;
        }

        return Db::parseParam($comparableSql, $normalizedComparableValue, columnType: Schema::TYPE_STRING);
    }

    private static function _valueSqlForPart(array $instances, string $partKey): ?string
    {
        $db = Craft::$app->getDb();
        $qb = $db->getQueryBuilder();
        $sqlByInstance = [];

        foreach ($instances as $instance) {
            if (!$instance instanceof self || !$instance->uid) {
                continue;
            }

            $partSql = $qb->jsonExtract('formie_submissions.content', [$instance->uid, $partKey]);

            if ($partKey === 'ampm') {
                $columnType = 'CHAR(2)';
            } else {
                $columnType = $db->getIsPgsql() ? 'INTEGER' : 'SIGNED';
            }

            $sqlByInstance[] = "CAST($partSql AS $columnType)";
        }

        if (empty($sqlByInstance)) {
            return null;
        }

        if (count($sqlByInstance) === 1) {
            return $sqlByInstance[0];
        }

        return sprintf('COALESCE(%s)', implode(',', $sqlByInstance));
    }

    private static function _valueSqlForComparable(array $instances): ?string
    {
        $db = Craft::$app->getDb();
        $qb = $db->getQueryBuilder();
        $sqlByInstance = [];

        foreach ($instances as $instance) {
            if (!$instance instanceof self || !$instance->uid) {
                continue;
            }

            $year = self::_partSqlAsText($qb, $db, $instance->uid, 'year');
            $month = self::_partSqlAsText($qb, $db, $instance->uid, 'month');
            $day = self::_partSqlAsText($qb, $db, $instance->uid, 'day');
            $hour = self::_partSqlAsText($qb, $db, $instance->uid, 'hour');
            $minute = self::_partSqlAsText($qb, $db, $instance->uid, 'minute');
            $second = self::_partSqlAsText($qb, $db, $instance->uid, 'second');

            $sqlByInstance[] = "CASE WHEN $year IS NOT NULL AND $month IS NOT NULL AND $day IS NOT NULL THEN CONCAT(LPAD($year, 4, '0'), LPAD($month, 2, '0'), LPAD($day, 2, '0'), LPAD(COALESCE($hour, '0'), 2, '0'), LPAD(COALESCE($minute, '0'), 2, '0'), LPAD(COALESCE($second, '0'), 2, '0')) ELSE NULL END";
        }

        if (empty($sqlByInstance)) {
            return null;
        }

        if (count($sqlByInstance) === 1) {
            return $sqlByInstance[0];
        }

        return sprintf('COALESCE(%s)', implode(',', $sqlByInstance));
    }

    private static function _partSqlAsText(object $qb, object $db, string $fieldUid, string $partKey): string
    {
        $partSql = $qb->jsonExtract('formie_submissions.content', [$fieldUid, $partKey]);
        $textSql = "TRIM(BOTH '\"' FROM CAST($partSql AS TEXT))";

        if ($db->getIsMysql()) {
            $textSql = "TRIM(BOTH '\"' FROM CAST($partSql AS CHAR(16)))";
        }

        return "NULLIF($textSql, '')";
    }

    private static function _normalizeComparableQueryValue(mixed $value): mixed
    {
        if (is_array($value)) {
            if (empty($value)) {
                return null;
            }

            $operator = strtolower((string)array_shift($value));

            if ($operator !== 'and' && $operator !== 'or' && $operator !== 'not') {
                return null;
            }

            $normalized = [$operator];

            foreach ($value as $item) {
                $leaf = self::_normalizeComparableQueryValue($item);

                if ($leaf === null) {
                    return null;
                }

                $normalized[] = $leaf;
            }

            return $normalized;
        }

        if (!is_string($value)) {
            return null;
        }

        $value = trim($value);

        if ($value === '') {
            return null;
        }

        if ($value === ':empty:' || $value === ':notempty:') {
            return $value;
        }

        if (!preg_match('/^(?:(>=|<=|<>|!=|>|<|=)\s*)?(.*)$/', $value, $matches)) {
            return null;
        }

        $operator = $matches[1] ?? '';
        $operand = trim($matches[2] ?? '');

        if ($operand === '') {
            return null;
        }

        $comparable = self::_comparableKeyFromOperand($operand);

        if ($comparable === null) {
            return null;
        }

        return trim(($operator ? "$operator " : '') . $comparable);
    }

    private static function _comparableKeyFromOperand(string $operand): ?string
    {
        $parsed = date_parse($operand);

        if (($parsed['error_count'] ?? 0) > 0) {
            return null;
        }

        if (!isset($parsed['year'], $parsed['month'], $parsed['day']) || !$parsed['year'] || !$parsed['month'] || !$parsed['day']) {
            return null;
        }

        $hour = ($parsed['hour'] ?? null) !== null ? (int)$parsed['hour'] : 0;
        $minute = ($parsed['minute'] ?? null) !== null ? (int)$parsed['minute'] : 0;
        $second = ($parsed['second'] ?? null) !== null ? (int)$parsed['second'] : 0;

        return sprintf(
            '%04d%02d%02d%02d%02d%02d',
            (int)$parsed['year'],
            (int)$parsed['month'],
            (int)$parsed['day'],
            $hour,
            $minute,
            $second
        );
    }

    private static function _configCollectsRange(array $config): bool
    {
        $config += Formie::$plugin->getFields()->getFieldConfigSettings($config);

        return ($config['collectMode'] ?? self::COLLECT_SINGLE) === self::COLLECT_RANGE
            && ($config['displayType'] ?? '') === 'datePicker';
    }

    private static function _clearSubFieldDefaultValues(array &$rows): void
    {
        foreach ($rows as &$row) {
            if (!is_array($row)) {
                continue;
            }

            $row['fields'] = is_array($row['fields'] ?? null) ? $row['fields'] : [];

            foreach ($row['fields'] as &$field) {
                if (!is_array($field)) {
                    continue;
                }

                if (array_key_exists('defaultValue', $field)) {
                    $field['defaultValue'] = null;
                }

                if (isset($field['settings']) && is_array($field['settings']) && array_key_exists('defaultValue', $field['settings'])) {
                    $field['settings']['defaultValue'] = null;
                }
            }

            unset($field);
        }

        unset($row);
    }

    private static function _gqlDateContentType(string $handle): array
    {
        return [
            'name' => $handle,
            'type' => DateTimeType::getType(),
            'resolve' => static function(mixed $source, array $arguments, mixed $context, ResolveInfo $resolveInfo) use ($handle): mixed {
                // Nested fields resolve from a model of their parent's values, not an element.
                $value = $source instanceof ElementInterface ? $source->getFieldValue($handle) : ($source[$handle] ?? null);

                return self::_gqlDateValue($source, $value, $resolveInfo);
            },
        ];
    }

    private static function _gqlDateRangeFields(): array
    {
        $fields = [];

        foreach (DateRangeFieldValue::sidePrefixes() as $side) {
            $fields[$side] = [
                'name' => $side,
                'type' => DateTimeType::getType(),
                'resolve' => static function(mixed $source, array $arguments, mixed $context, ResolveInfo $resolveInfo) use ($side): mixed {
                    return self::_gqlDateValue($source, DateRangeFieldValue::fromMixed($source)->$side, $resolveInfo);
                },
            ];
        }

        return $fields;
    }

    private static function _gqlDateValue(mixed $source, mixed $value, ResolveInfo $resolveInfo): mixed
    {
        if ($value instanceof DateFieldValue) {
            $value = $value->isValid() ? DateFieldValue::partsToDateTime($value->getParts()) : null;
        }

        // A field's own resolver bypasses the directive handling of its parent type.
        return Gql::applyDirectives($source, $resolveInfo, $value);
    }

    private static function _gqlDateRangeTypeNameFromConfig(array $config, string $suffix): string
    {
        $formHandle = $config['formHandle'] ?? 'form';
        $fieldHandle = $config['handle'] ?? 'field';

        return "{$formHandle}_{$fieldHandle}_FormieDateRange{$suffix}";
    }

    private static function _gqlDateRangeTypeFromConfig(array $config): Type
    {
        $typeName = self::_gqlDateRangeTypeNameFromConfig($config, '');

        if ($type = GqlEntityRegistry::getEntity($typeName)) {
            return $type;
        }

        return GqlEntityRegistry::createEntity($typeName, new ObjectType([
            'name' => $typeName,
            'fields' => self::_gqlDateRangeFields(),
        ]));
    }

    private static function _gqlDateRangeInputTypeFromConfig(array $config): Type
    {
        $typeName = self::_gqlDateRangeTypeNameFromConfig($config, 'Input');

        if ($type = GqlEntityRegistry::getEntity($typeName)) {
            return $type;
        }

        return GqlEntityRegistry::createEntity($typeName, new InputObjectType([
            'name' => $typeName,
            'fields' => fn() => [
                'start' => Type::nonNull(DateTimeType::getType()),
                'end' => Type::nonNull(DateTimeType::getType()),
            ],
        ]));
    }


    // Constants
    // =========================================================================

    public const EVENT_MODIFY_DATE_FORMAT = 'modifyDateFormat';
    public const EVENT_MODIFY_TIME_FORMAT = 'modifyTimeFormat';
    public const EVENT_REGISTER_DATE_FORMAT_OPTIONS = 'registerDateFormatOptions';
    public const EVENT_REGISTER_TIME_FORMAT_OPTIONS = 'registerTimeFormatOptions';

    public const COLLECT_SINGLE = 'single';
    public const COLLECT_RANGE = 'range';


    // Properties
    // =========================================================================

    public string $dateFormat = 'Y-m-d';
    public string $timeFormat = 'H:i';
    public string $collectMode = self::COLLECT_SINGLE;
    public string $displayType = 'calendar';
    public ?string $defaultOption = null;
    public array $datePickerOptions = [];
    public string $minDateOption = '';
    public DateTime|string|null $minDate = null;
    public string $minDateOffset = 'add';
    public int $minDateOffsetNumber = 0;
    public string $minDateOffsetType = 'days';
    public string $maxDateOption = '';
    public DateTime|string|null $maxDate = null;
    public string $maxDateOffset = 'add';
    public int $maxDateOffsetNumber = 0;
    public string $maxDateOffsetType = 'days';
    public mixed $availableDaysOfWeek = '*';
    public array $layouts = [];


    // Public Methods
    // =========================================================================

    public function __construct($config = [])
    {
        // Normalize date settings to ensure we strip timezones (they're saved without one)
        if (isset($config['minDate'])) {
            if (!($config['minDate'] instanceof DateTime)) {
                $config['minDate'] = DateTimeHelper::toDateTime($config['minDate'], false, false) ?: null;
            }
        }

        if (isset($config['maxDate'])) {
            if (!($config['maxDate'] instanceof DateTime)) {
                $config['maxDate'] = DateTimeHelper::toDateTime($config['maxDate'], false, false) ?: null;
            }
        }

        if (isset($config['defaultOption'])) {
            if (isset($config['defaultValue']) && $config['defaultOption'] === 'date') {
                if (!($config['defaultValue'] instanceof DateTime)) {
                    $config['defaultValue'] = DateTimeHelper::toDateTime($config['defaultValue'], false, false) ?: null;
                }
            } elseif ($config['defaultOption'] === 'today') {
                // Resolved dynamically in getDefaultValue() so "today" reflects the
                // current request and respects whether the field collects time.
                $config['defaultValue'] = null;
            } else {
                $config['defaultValue'] = null;
            }
        } else {
            $config['defaultValue'] = null;
        }

        if (($config['defaultOption'] ?? null) === 'today') {
            // Subfield defaultValue rows are editor scaffolding only; "today" resolves dynamically.
            if (isset($config['rows']) && is_array($config['rows'])) {
                self::_clearSubFieldDefaultValues($config['rows']);
            }

            $config['layouts'] = is_array($config['layouts'] ?? null) ? $config['layouts'] : [];

            foreach ($config['layouts'] as &$layoutRows) {
                if (is_array($layoutRows)) {
                    self::_clearSubFieldDefaultValues($layoutRows);
                }
            }

            unset($layoutRows);
        }

        // Formie 2 left this setting on for Dropdowns and Inputs, where it did nothing.
        if (!empty($config['useDatePicker']) && in_array($config['displayType'] ?? 'calendar', ['', 'calendar'], true)) {
            $config['displayType'] = 'datePicker';
        }

        unset(
            $config['dayLabel'],
            $config['dayPlaceholder'],
            $config['monthLabel'],
            $config['monthPlaceholder'],
            $config['yearLabel'],
            $config['yearPlaceholder'],
            $config['hourLabel'],
            $config['hourPlaceholder'],
            $config['minuteLabel'],
            $config['minutePlaceholder'],
            $config['secondLabel'],
            $config['secondPlaceholder'],
            $config['ampmLabel'],
            $config['ampmPlaceholder'],
            $config['minYearRange'],
            $config['maxYearRange'],
            $config['timeLabel'],
            $config['includeDate'],
            $config['includeTime'],
            $config['useDatePicker'],
        );

        // Prevent a required state set at the top-level field
        $config['required'] = false;

        parent::__construct($config);
    }

    public function fieldKind(): string
    {
        return self::KIND_DATE;
    }

    public function getSortOption(): array
    {
        // Date values are stored as JSON parts; use the comparable key so CP sorting is chronological.
        $comparableSql = self::_valueSqlForComparable([$this]);

        if ($comparableSql === null) {
            return parent::getSortOption();
        }

        return [
            'label' => $this->label,
            'orderBy' => [$comparableSql, 'elements.id'],
            'attribute' => "field:{$this->uid}",
        ];
    }

    public function getCollectsRange(): bool
    {
        return $this->collectMode === self::COLLECT_RANGE && $this->displayType === 'datePicker';
    }

    public function getElementValidationRules(): array
    {
        $rules = parent::getElementValidationRules();

        if ($this->getCollectsRange()) {
            $rules[] = [$this->handle, 'validateCollectRange', 'skipOnEmpty' => false];
        }

        $rules[] = [$this->handle, 'validateDateParts', 'skipOnEmpty' => false];

        return $rules;
    }

    public function validateDateParts(ElementInterface $element): void
    {
        $value = $element->getFieldValue($this->valueKey());
        $dates = $value instanceof DateRangeFieldValue ? [$value->start, $value->end] : [$value];

        foreach ($dates as $date) {
            if ($date instanceof DateFieldValue && !$date->isValid()) {
                $element->addError($this->valueKey(), $this->getValidationMessage(ValidationMessagesHelper::KEY_INVALID));

                return;
            }
        }

        if (!in_array($this->displayType, ['inputs', 'dropdowns'], true)) {
            // Calendar and date picker values arrive whole, so check each side against the limits. A time-only
            // value has no date to compare.
            foreach ($dates as $date) {
                if (!$date instanceof DateFieldValue || !DateFieldValue::hasCompleteDateParts($date->getParts())) {
                    continue;
                }

                // The limits are wall-clock dates, so compare wall-clock parts. A value set from a DateTime keeps its
                // time zone, which would otherwise shift it by that zone's offset.
                $parts = $date->getParts();
                unset($parts['timezone']);

                $dateTime = DateFieldValue::partsToDateTime($parts);

                if ($dateTime instanceof DateTime && $this->_addDateLimitError($element, $dateTime)) {
                    return;
                }
            }

            return;
        }

        $parts = $this->_collectEnabledDatePartsFromElement($element);

        if (!$this->_hasAnyDatePartValue($parts)) {
            return;
        }

        if ($this->getIsDate() || $this->getIsDateTime()) {
            if (!$this->_hasAllEnabledDateParts($parts)) {
                return;
            }

            if (!DateFieldValue::isValidCalendarDate($parts)) {
                $partField = $this->getFieldByHandle('day');

                if ($partField instanceof Field) {
                    $element->addError($partField->valueKey(), $partField->getValidationMessage(ValidationMessagesHelper::KEY_INVALID));
                } else {
                    $element->addError($this->valueKey(), $this->getValidationMessage(ValidationMessagesHelper::KEY_INVALID));
                }

                return;
            }
        }

        $dateTime = DateFieldValue::partsToDateTime($parts);

        if (!$dateTime instanceof DateTime || DateTime::getLastErrors() !== false) {
            return;
        }

        $this->_addDateLimitError($element, $dateTime);
    }

    public function validateCollectRange(ElementInterface $element): void
    {
        $value = $element->getFieldValue($this->valueKey());

        if (!$value instanceof DateRangeFieldValue) {
            return;
        }

        $start = DateFieldValue::partsToDateTime($value->getStartParts());
        $end = DateFieldValue::partsToDateTime($value->getEndParts());

        if (!$start || !$end || $end >= $start) {
            return;
        }

        $element->addError($this->valueKey(), Craft::t('formie', 'The end date must be after the start date.'));
    }

    public function getIsRequired(): ?bool
    {
        // Calendar-based fields might not have their sub-fields visible, but could be required. Best to show a required
        // state on the outer field.
        if (in_array($this->displayType, ['calendar', 'datePicker'])) {
            foreach ($this->getFields() as $field) {
                if ($field->getIsRequired()) {
                    return true;
                }
            }
        }

        // Nested fields themselves can't be required, only their inner fields can
        return parent::getIsRequired();
    }

    public function settingsAttributes(): array
    {
        $attributes = parent::settingsAttributes();
        $attributes[] = 'layouts';

        return array_values(array_unique($attributes));
    }

    public function getFormBuilderSettings(): array
    {
        $settings = parent::getFormBuilderSettings();
        $defaultLayouts = [
            'calendar' => $this->getCalendarSubFields(),
            'calendarRange' => $this->getRangeCalendarSubFields(),
            'dropdowns' => $this->getDropdownSubFields(),
            'inputs' => $this->getInputSubFields(),
        ];
        $persistedLayouts = is_array($this->layouts) ? $this->layouts : [];
        $activeLayoutKey = $this->_getActiveLayoutKey();
        $activeRows = $settings['rows'] ?? [];
        $layouts = [];

        foreach ($defaultLayouts as $layoutKey => $rows) {
            $layoutRows = $persistedLayouts[$layoutKey] ?? null;

            if ($layoutKey === $activeLayoutKey && is_array($activeRows) && $activeRows) {
                $layoutRows = $activeRows;
            }

            $normalizedRows = $this->normalizeSubFieldRows(
                is_array($layoutRows) ? $layoutRows : [],
                $rows,
            );

            $layouts[$layoutKey] = $normalizedRows ?: $rows;
        }

        $settings['layouts'] = $layouts;
        $settings['rows'] = $layouts[$activeLayoutKey] ?? $this->normalizeSubFieldRows(
            is_array($activeRows) ? $activeRows : [],
            $defaultLayouts[$activeLayoutKey] ?? [],
        );

        // Builder rows are flat field configs; normalize sub-field defaults to scalar preview values.
        if (isset($settings['rows']) && is_array($settings['rows'])) {
            $this->_sanitizeSubFieldRowsForBuilder($settings['rows']);
        }

        $settings['layouts'] = is_array($settings['layouts'] ?? null) ? $settings['layouts'] : [];

        foreach ($settings['layouts'] as &$layoutRows) {
            if (is_array($layoutRows)) {
                $this->_sanitizeSubFieldRowsForBuilder($layoutRows);
            }
        }

        unset($layoutRows);

        return $settings;
    }

    public function getDateFormat(): ?string
    {
        // Allow plugins to modify the date format, commonly for specific sites
        $event = new ModifyDateTimeFormatEvent([
            'field' => $this,
            'dateFormat' => $this->dateFormat,
        ]);

        Event::trigger(static::class, self::EVENT_MODIFY_DATE_FORMAT, $event);

        return $event->dateFormat;
    }

    public function getTimeFormat(): ?string
    {
        // Allow plugins to modify the time format, commonly for specific sites
        $event = new ModifyDateTimeFormatEvent([
            'field' => $this,
            'timeFormat' => $this->timeFormat,
        ]);

        Event::trigger(static::class, self::EVENT_MODIFY_TIME_FORMAT, $event);

        return $event->timeFormat;
    }

    public function getEffectivePlaceholder(): ?string
    {
        if (trim((string)$this->placeholder) !== '') {
            return $this->placeholder ?: null;
        }

        if ($this->displayType !== 'datePicker' || $this->getCollectsRange()) {
            return null;
        }

        return $this->_getFormatPlaceholderLabel();
    }

    public function getPreviewHtml(mixed $value, ElementInterface $element): string
    {
        if (!$value) {
            return $this->renderPreviewText('');
        }

        if ($this->getCollectsRange()) {
            return $this->renderPreviewText($this->formatRangeValueForDisplay($value));
        }

        // Render from stored date parts so CP previews stay wall-clock and avoid Craft formatter timezone shifts.
        return $this->renderPreviewText($this->getValueAsString($value, $element));
    }

    public function dateTimeFromValue(mixed $value): ?DateTime
    {
        $parts = $value instanceof DateFieldValue
            ? $value->getParts()
            : DateFieldValue::parseParts($value);

        return DateFieldValue::partsToDateTime($parts);
    }

    public function normalizeValue(mixed $value, ?ElementInterface $element): mixed
    {
        if ($value instanceof DateFieldValue || $value instanceof DateRangeFieldValue) {
            return $value;
        }

        if ($value === null || $value === '' || $value === []) {
            return null;
        }

        $input = $this->_normalizeInputValue($value);
        $normalized = $this->getCollectsRange() ? DateRangeFieldValue::fromMixed($input) : new DateFieldValue($input);

        return $normalized->isEmpty() ? null : $normalized;
    }

    public function normalizeValueFromRequest(mixed $value, ?ElementInterface $element): mixed
    {
        return $this->normalizeValue($value, $element);
    }

    /**
     * Craft's `DateTime` scalar reads a date without an offset as UTC and converts every date to the system time
     * zone. Read the value as sent instead, so a mutation stores the date and time a submission on the site would.
     * Any offset is ignored rather than converted, as stored dates have no time zone and GraphQL returns them
     * with a `+00:00` offset that must round-trip unchanged. Only the parts this field collects are kept.
     */
    public function normalizeGqlMutationValue(mixed $value, mixed $sent): mixed
    {
        if (!is_array($value)) {
            return $this->_gqlMutationWallClockValue($value, $sent);
        }

        foreach (DateRangeFieldValue::sidePrefixes() as $side) {
            if (array_key_exists($side, $value)) {
                $value[$side] = $this->_gqlMutationWallClockValue($value[$side], is_array($sent) ? ($sent[$side] ?? null) : null);
            }
        }

        return $value;
    }

    public function decodeValueFromStorage(mixed $value): mixed
    {
        return FieldStorageCodec::decode($value);
    }

    public function serializeValueForClientInput(mixed $value, ?ElementInterface $element = null): mixed
    {
        if ($value instanceof DateFieldValue && $value->getRawInput() !== null) {
            $raw = $value->getRawInput();

            return is_array($raw) ? $raw : ['date' => $raw];
        }

        return $value?->toArray();
    }

    public function getMinDate()
    {
        if ($this->minDateOption === 'today') {
            $operator = $this->minDateOffset === 'add' ? '+' : '-';
            $interval = "{$operator}{$this->minDateOffsetNumber} {$this->minDateOffsetType}";

            // Today is the site's day. The limit stays a UTC wall-clock value to match how submitted parts are compared.
            $date = new DateTime(DateTimeHelper::now()->modify($interval)->format('Y-m-d'), new DateTimeZone('UTC'));
            $date->setTime(0, 0, 0);

            return $date;
        }

        if ($this->minDateOption === 'date' && $this->minDate) {
            return $this->minDate->setTime(0, 0, 0);
        }

        return null;
    }

    public function getMaxDate()
    {
        if ($this->maxDateOption === 'today') {
            $operator = $this->maxDateOffset === 'add' ? '+' : '-';
            $interval = "{$operator}{$this->maxDateOffsetNumber} {$this->maxDateOffsetType}";

            // Today is the site's day. The limit stays a UTC wall-clock value to match how submitted parts are compared.
            $date = new DateTime(DateTimeHelper::now()->modify($interval)->format('Y-m-d'), new DateTimeZone('UTC'));
            $date->setTime(23, 59, 59);

            return $date;
        }

        if ($this->maxDateOption === 'date' && $this->maxDate) {
            return $this->maxDate->setTime(23, 59, 59);
        }

        return null;
    }

    public function getIsDate(): bool
    {
        if ($this->getCollectsRange()) {
            if ($this->displayType === 'calendar' || $this->displayType === 'datePicker') {
                return $this->getFieldByHandle('startDate')?->enabled
                    && !$this->getFieldByHandle('startTime')?->enabled;
            }

            if ($this->displayType === 'inputs' || $this->displayType === 'dropdowns') {
                return $this->getFieldByHandle('startYear')?->enabled
                    && $this->getFieldByHandle('startMonth')?->enabled
                    && $this->getFieldByHandle('startDay')?->enabled
                    && !$this->getFieldByHandle('startHour')?->enabled
                    && !$this->getFieldByHandle('startMinute')?->enabled;
            }
        }

        if ($this->displayType === 'calendar' || $this->displayType === 'datePicker') {
            if ($this->getFieldByHandle('date')?->enabled && !$this->getFieldByHandle('time')?->enabled) {
                return true;
            }
        }

        if ($this->displayType === 'inputs' || $this->displayType === 'dropdowns') {
            if (
                $this->getFieldByHandle('year')?->enabled &&
                $this->getFieldByHandle('month')?->enabled &&
                $this->getFieldByHandle('day')?->enabled &&
                !$this->getFieldByHandle('hour')?->enabled &&
                !$this->getFieldByHandle('minute')?->enabled
            ) {
                return true;
            }
        }

        return false;
    }

    public function getIsTime(): bool
    {
        if ($this->getCollectsRange()) {
            if ($this->displayType === 'calendar' || $this->displayType === 'datePicker') {
                return !$this->getFieldByHandle('startDate')?->enabled
                    && $this->getFieldByHandle('startTime')?->enabled;
            }

            if ($this->displayType === 'inputs' || $this->displayType === 'dropdowns') {
                return !$this->getFieldByHandle('startYear')?->enabled
                    && !$this->getFieldByHandle('startMonth')?->enabled
                    && !$this->getFieldByHandle('startDay')?->enabled
                    && $this->getFieldByHandle('startHour')?->enabled
                    && $this->getFieldByHandle('startMinute')?->enabled;
            }
        }

        if ($this->displayType === 'calendar' || $this->displayType === 'datePicker') {
            if (!$this->getFieldByHandle('date')?->enabled && $this->getFieldByHandle('time')?->enabled) {
                return true;
            }
        }

        if ($this->displayType === 'inputs' || $this->displayType === 'dropdowns') {
            if (
                !$this->getFieldByHandle('year')?->enabled &&
                !$this->getFieldByHandle('month')?->enabled &&
                !$this->getFieldByHandle('day')?->enabled &&
                $this->getFieldByHandle('hour')?->enabled &&
                $this->getFieldByHandle('minute')?->enabled
            ) {
                return true;
            }
        }

        return false;
    }

    public function getIsDateTime(): bool
    {
        if ($this->getCollectsRange()) {
            if ($this->displayType === 'calendar' || $this->displayType === 'datePicker') {
                return $this->getFieldByHandle('startDate')?->enabled
                    && $this->getFieldByHandle('startTime')?->enabled;
            }

            if ($this->displayType === 'inputs' || $this->displayType === 'dropdowns') {
                return $this->getFieldByHandle('startYear')?->enabled
                    && $this->getFieldByHandle('startMonth')?->enabled
                    && $this->getFieldByHandle('startDay')?->enabled
                    && $this->getFieldByHandle('startHour')?->enabled
                    && $this->getFieldByHandle('startMinute')?->enabled;
            }
        }

        if ($this->displayType === 'calendar' || $this->displayType === 'datePicker') {
            if ($this->getFieldByHandle('date')?->enabled && $this->getFieldByHandle('time')?->enabled) {
                return true;
            }
        }

        if ($this->displayType === 'inputs' || $this->displayType === 'dropdowns') {
            if (
                $this->getFieldByHandle('year')?->enabled &&
                $this->getFieldByHandle('month')?->enabled &&
                $this->getFieldByHandle('day')?->enabled &&
                $this->getFieldByHandle('hour')?->enabled &&
                $this->getFieldByHandle('minute')?->enabled
            ) {
                return true;
            }
        }

        return false;
    }

    public function defineFormBuilderPreviewSchema(): array
    {
        return [
            SchemaHelper::previewContainerParent(),
        ];
    }

    public function getDefaultDate(): ?string
    {
        // An alias for `defaultValue` for GQL, as `defaultValue` returns a date, not string
        $defaultValue = $this->getDefaultValue();

        if ($defaultValue instanceof DateTime) {
            return $defaultValue->format('Y-m-d\TH:i:s');
        }

        if ($defaultValue instanceof DateFieldValue) {
            $dateTime = DateFieldValue::toDateTime($defaultValue);

            return $dateTime?->format('Y-m-d\TH:i:s');
        }

        return is_string($defaultValue) ? $defaultValue : null;
    }

    public function getDefaultValue(): mixed
    {
        if ($this->defaultOption === 'today') {
            $defaultValue = $this->normalizeValue($this->_resolveTodayDefaultDateTime(), null);

            $event = new ModifyFieldValueEvent([
                'value' => $defaultValue,
                'field' => $this,
            ]);

            $this->trigger(static::EVENT_MODIFY_DEFAULT_VALUE, $event);

            return $event->value;
        }

        return parent::getDefaultValue();
    }

    public function getSubFieldPartValue(mixed $value, string $handle): mixed
    {
        if ($value instanceof OptionValue || $value instanceof SingleOptionFieldValue) {
            return $value->value;
        }

        // Input parts use the owning field's display policy, independently of runtime paths.
        if ($this->getCollectsRange() && preg_match('/^(start|end)(Date|Time)?$/', $handle, $match)) {
            $range = DateRangeFieldValue::fromMixed($value);
            $boundary = $range->{$match[1]};

            if ($boundary->getRawInput() !== null) {
                $raw = $boundary->getRawInput();
                $part = strtolower($match[2] ?? 'date');

                return is_array($raw) ? ($raw[$part] ?? $raw['datetime'] ?? '') : (string)$raw;
            }

            $parts = $boundary->getParts();

            return match ($match[2] ?? '') {
                'Date' => $this->formatDatePartForDisplay($parts),
                'Time' => $this->formatTimePartForDisplay($parts),
                default => $this->formatPartsForDisplay($parts),
            };
        }

        if (!$this->getCollectsRange() && in_array($handle, ['date', 'time'], true)) {
            $date = $value instanceof DateFieldValue ? $value : new DateFieldValue($value);

            if ($date->getRawInput() === null) {
                return $handle === 'date' ? $this->formatDatePartForDisplay($date->getParts()) : $this->formatTimePartForDisplay($date->getParts());
            }
        }

        return $this->resolveNormalizedValuePath($value, $handle);
    }

    public function resolveNormalizedValuePath(mixed $value, string $path): mixed
    {
        if ($this->getCollectsRange()) {
            return DateRangeFieldValue::fromMixed($value)->getPathValue($path);
        }

        $date = $value instanceof DateFieldValue ? $value : new DateFieldValue($value);

        if (in_array($path, ['date', 'time'], true) && $date->getRawInput() !== null) {
            $raw = $date->getRawInput();

            return is_array($raw) ? ($raw[$path] ?? $raw['datetime'] ?? '') : (string)$raw;
        }

        return $date->getPathValue($path);
    }

    public function formatPartsForDisplay(array $parts): string
    {
        return DateFieldValue::formatPartsWithSettings($parts, $this->getDateFormat() ?: 'Y-m-d', $this->getTimeFormat() ?: 'H:i', !$this->getIsTime(), !$this->getIsDate());
    }

    public function formatDatePartForDisplay(array $parts): string
    {
        return DateFieldValue::formatDateWithSettings($parts, $this->getDateFormat() ?: 'Y-m-d');
    }

    public function formatTimePartForDisplay(array $parts): string
    {
        return DateFieldValue::formatTimeWithSettings($parts, $this->getTimeFormat() ?: 'H:i');
    }

    public function formatRangeValueForDisplay(mixed $value): string
    {
        $rangeValue = $value instanceof DateRangeFieldValue
            ? $value
            : DateRangeFieldValue::fromMixed($value);


        if ($rangeValue->isEmpty()) {
            return '';
        }

        return implode(' – ', array_filter([$this->formatPartsForDisplay($rangeValue->getStartParts()), $this->formatPartsForDisplay($rangeValue->getEndParts())], static fn($part) => $part !== ''));
    }

    public function getRangeBoundaryInputValue(mixed $value, string $side): string
    {
        if (!$this->getCollectsRange()) {
            return '';
        }

        $rangeValue = $value instanceof DateRangeFieldValue
            ? $value
            : DateRangeFieldValue::fromMixed($value);

        if ($rangeValue->isEmpty()) {
            return '';
        }

        $parts = $side === 'end' ? $rangeValue->getEndParts() : $rangeValue->getStartParts();

        return $this->_formatDatePickerInputValue(DateFieldValue::partsToDateTime($parts));
    }

    public function getDatePickerInputValue(mixed $value): string
    {
        return $this->_formatDatePickerInputValue($this->dateTimeFromValue($value));
    }

    public function getWeekDayNamesOptions(): array
    {
        $options = [];

        foreach (Craft::$app->getLocale()->getWeekDayNames(Locale::LENGTH_FULL) as $key => $value) {
            $options[] = ['label' => $value, 'value' => $key];
        }

        return $options;
    }

    public function beforeSave(bool $isNew): bool
    {
        if ($this->collectMode === self::COLLECT_RANGE && $this->displayType !== 'datePicker') {
            $this->collectMode = self::COLLECT_SINGLE;
        }

        $this->_syncRowsFromActiveLayout();

        // Ensure that dates have timezone information stripped off
        if ($this->defaultValue instanceof DateTime) {
            $this->defaultValue = Db::prepareDateForDb($this->defaultValue);
        }

        if ($this->minDate instanceof DateTime) {
            $this->minDate = Db::prepareDateForDb($this->minDate);
        }

        if ($this->maxDate instanceof DateTime) {
            $this->maxDate = Db::prepareDateForDb($this->maxDate);
        }

        if (!parent::beforeSave($isNew)) {
            return false;
        }

        // Propagation can save this field again before reloading it. Keep the active
        // variant aligned with the child identities assigned by the nested layout save.
        if ($layoutKey = $this->_getActiveLayoutKey()) {
            $this->layouts[$layoutKey] = array_map(function(FieldLayoutRow $row) {
                $config = $row->getFormBuilderConfig();
                unset($config['errors']);

                return $config;
            }, $this->getRows());
        }

        return true;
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
                    ['label' => Craft::t('formie', 'Calendar (Simple)'), 'value' => 'calendar'],
                    ['label' => Craft::t('formie', 'Calendar (Advanced)'), 'value' => 'datePicker'],
                    ['label' => Craft::t('formie', 'Dropdowns'), 'value' => 'dropdowns'],
                    ['label' => Craft::t('formie', 'Text Inputs'), 'value' => 'inputs'],
                ],
            ]),
            SchemaHelper::selectField([
                'label' => Craft::t('formie', 'Value Type'),
                'instructions' => Craft::t('formie', 'Choose whether to collect a single date/time or a start/end range.'),
                'name' => 'collectMode',
                'if' => 'displayType == "datePicker"',
                'options' => [
                    ['label' => Craft::t('formie', 'Single Date/Time'), 'value' => self::COLLECT_SINGLE],
                    ['label' => Craft::t('formie', 'Date Range'), 'value' => self::COLLECT_RANGE],
                ],
            ]),
            SchemaHelper::selectField([
                'label' => Craft::t('formie', 'Default Value'),
                'instructions' => Craft::t('formie', 'Select a default value for this field.'),
                'name' => 'defaultOption',
                'if' => 'displayType != "datePicker" || collectMode == "' . self::COLLECT_SINGLE . '"',
                'options' => [
                    ['label' => Craft::t('formie', 'None'), 'value' => ''],
                    ['label' => Craft::t('formie', 'Today‘s Date/Time'), 'value' => 'today'],
                    ['label' => Craft::t('formie', 'Specific Date/Time'), 'value' => 'date'],
                ],
            ]),
            SchemaHelper::dateField([
                'label' => Craft::t('formie', 'Default Date/Time'),
                'instructions' => Craft::t('formie', 'Set a default value for the field when it doesn’t have a value.'),
                'name' => 'defaultValue',
                'if' => '(displayType != "datePicker" || collectMode == "' . self::COLLECT_SINGLE . '") && defaultOption == "date"',
                'validation' => 'requiredDate',
                'required' => true,
            ]),
            SchemaHelper::nestedFieldsConfigurationField([
                'label' => Craft::t('formie', 'Sub-Field Configuration'),
                'instructions' => Craft::t('formie', 'Configure the sub-fields for this field. Move to rearrange columns and rows, and click to edit sub-field settings.'),
                'children' => [
                    [
                        '$cmp' => 'NestedLayout',
                        'if' => 'displayType == "dropdowns"',
                        'props' => [
                            'parentType' => static::class,
                            'layoutKey' => 'layouts.dropdowns',
                        ],
                    ],
                    [
                        '$cmp' => 'NestedLayout',
                        'if' => 'displayType == "inputs"',
                        'props' => [
                            'parentType' => static::class,
                            'layoutKey' => 'layouts.inputs',
                        ],
                    ],
                    [
                        '$cmp' => 'NestedLayout',
                        'if' => 'displayType == "datePicker" && collectMode == "' . self::COLLECT_RANGE . '"',
                        'props' => [
                            'parentType' => static::class,
                            'layoutKey' => 'layouts.calendarRange',
                        ],
                    ],
                    [
                        '$cmp' => 'NestedLayout',
                        'if' => 'displayType == "calendar" || (displayType == "datePicker" && collectMode != "' . self::COLLECT_RANGE . '")',
                        'props' => [
                            'parentType' => static::class,
                            'layoutKey' => 'layouts.calendar',
                        ],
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
            SchemaHelper::selectField([
                'label' => Craft::t('formie', 'Min Date'),
                'instructions' => Craft::t('formie', 'Set a minimum date for dates to be picked from.'),
                'name' => 'minDateOption',
                'if' => 'displayType == "calendar" || displayType == "datePicker" || displayType == "inputs" || displayType == "dropdowns"',
                'options' => [
                    ['label' => Craft::t('formie', 'None'), 'value' => ''],
                    ['label' => Craft::t('formie', 'Today‘s Date/Time'), 'value' => 'today'],
                    ['label' => Craft::t('formie', 'Specific Date/Time'), 'value' => 'date'],
                ],
            ]),
            SchemaHelper::dateField([
                'label' => Craft::t('formie', 'Min Date'),
                'instructions' => Craft::t('formie', 'Set a minimum date for dates to be picked from.'),
                'name' => 'minDate',
                'if' => 'minDateOption == "date"',
            ]),
            SchemaHelper::fieldWrap([
                'label' => Craft::t('formie', 'Offset'),
                'instructions' => Craft::t('formie', 'Enter an optional offset for today‘s date.'),
                'if' => 'minDateOption == "today"',
                'children' => [
                    SchemaHelper::selectField([
                        'name' => 'minDateOffset',
                        'options' => [
                            ['label' => Craft::t('formie', 'Add'), 'value' => 'add'],
                            ['label' => Craft::t('formie', 'Subtract'), 'value' => 'subtract'],
                        ],
                    ]),
                    SchemaHelper::numberField([
                        'name' => 'minDateOffsetNumber',
                    ]),
                    SchemaHelper::selectField([
                        'name' => 'minDateOffsetType',
                        'options' => [
                            ['label' => Craft::t('formie', 'Days'), 'value' => 'days'],
                            ['label' => Craft::t('formie', 'Weeks'), 'value' => 'weeks'],
                            ['label' => Craft::t('formie', 'Months'), 'value' => 'months'],
                            ['label' => Craft::t('formie', 'Years'), 'value' => 'years'],
                        ],
                    ]),
                ],
            ]),
            SchemaHelper::selectField([
                'label' => Craft::t('formie', 'Max Date'),
                'instructions' => Craft::t('formie', 'Set a maximum date for dates to be picked up to.'),
                'name' => 'maxDateOption',
                'if' => 'displayType == "calendar" || displayType == "datePicker" || displayType == "inputs" || displayType == "dropdowns"',
                'options' => [
                    ['label' => Craft::t('formie', 'None'), 'value' => ''],
                    ['label' => Craft::t('formie', 'Today‘s Date/Time'), 'value' => 'today'],
                    ['label' => Craft::t('formie', 'Specific Date/Time'), 'value' => 'date'],
                ],
            ]),
            SchemaHelper::dateField([
                'label' => Craft::t('formie', 'Max Date'),
                'instructions' => Craft::t('formie', 'Set a maximum date for dates to be picked up to.'),
                'name' => 'maxDate',
                'if' => 'maxDateOption == "date"',
            ]),
            SchemaHelper::fieldWrap([
                'label' => Craft::t('formie', 'Offset'),
                'instructions' => Craft::t('formie', 'Enter an optional offset for today‘s date.'),
                'if' => 'maxDateOption == "today"',
                'children' => [
                    SchemaHelper::selectField([
                        'name' => 'maxDateOffset',
                        'options' => [
                            ['label' => Craft::t('formie', 'Add'), 'value' => 'add'],
                            ['label' => Craft::t('formie', 'Subtract'), 'value' => 'subtract'],
                        ],
                    ]),
                    SchemaHelper::numberField([
                        'name' => 'maxDateOffsetNumber',
                    ]),
                    SchemaHelper::selectField([
                        'name' => 'maxDateOffsetType',
                        'options' => [
                            ['label' => Craft::t('formie', 'Days'), 'value' => 'days'],
                            ['label' => Craft::t('formie', 'Weeks'), 'value' => 'weeks'],
                            ['label' => Craft::t('formie', 'Months'), 'value' => 'months'],
                            ['label' => Craft::t('formie', 'Years'), 'value' => 'years'],
                        ],
                    ]),
                ],
            ]),
            SchemaHelper::checkboxSelectField([
                'label' => Craft::t('formie', 'Available Days'),
                'instructions' => Craft::t('formie', 'Choose which days of the week should be available.'),
                'name' => 'availableDaysOfWeek',
                'if' => 'displayType == "datePicker"',
                'options' => $this->getWeekDayNamesOptions(),
                'showAllOption' => true,
            ]),
            SchemaHelper::tableField([
                'label' => Craft::t('formie', 'Date Picker Options'),
                'instructions' => Craft::t('formie', 'Add any additional options for the date picker to use. For available options, refer to the [Flatpickr.js docs](https://flatpickr.js.org/options/).'),
                'name' => 'datePickerOptions',
                'validation' => 'min:0',
                'if' => 'displayType == "datePicker"',
                'columns' => [
                    [
                        'type' => 'text',
                        'name' => 'label',
                        'label' => Craft::t('formie', 'Option'),
                        'required' => true,
                    ],
                    [
                        'type' => 'value',
                        'name' => 'value',
                        'label' => Craft::t('formie', 'Value'),
                        'source' => 'label',
                    ],
                ],
            ]),
        ];
    }

    public function defineFormBuilderValidationSchema(): array
    {
        // Required state and messages belong to the inner sub-fields; the outer setting is cleared on save.
        return [];
    }

    public function defineFormBuilderAppearanceSchema(): array
    {
        return [
            SchemaHelper::visibility(),
            SchemaHelper::labelPosition($this),
            SchemaHelper::subFieldLabelPosition([
                'if' => 'displayType != "calendar" && displayType != "datePicker"',
            ]),
            SchemaHelper::selectField([
                'label' => Craft::t('formie', 'Date Format'),
                'instructions' => Craft::t('formie', 'Select what format to present dates as.'),
                'name' => 'dateFormat',
                'options' => $this->_getDateFormatOptions(),
            ]),
            SchemaHelper::selectField([
                'label' => Craft::t('formie', 'Time Format'),
                'instructions' => Craft::t('formie', 'Select what format to present dates as.'),
                'name' => 'timeFormat',
                'options' => $this->_getTimeFormatOptions(),
            ]),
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
            SchemaHelper::inputAttributesField([
                'if' => 'displayType == "calendar" || displayType == "datePicker"',
            ]),
        ];
    }

    public function defineFormBuilderConditionsSchema(): array
    {
        return [
            SchemaHelper::enableConditionsField(),
            SchemaHelper::conditionsField(),
        ];
    }

    public function getContentGqlType(): array|Type
    {
        if ($this->getCollectsRange()) {
            return $this->_getDateRangeGqlType();
        }

        return self::_gqlDateContentType($this->handle);
    }

    public function getContentGqlMutationArgumentType(): Type|array
    {
        if ($this->getCollectsRange()) {
            return [
                'name' => $this->handle,
                'type' => $this->_getDateRangeGqlInputType(),
                'description' => $this->instructions->isEmpty() ? null : $this->instructions->toPlainText(),
            ];
        }

        return [
            'name' => $this->handle,
            'type' => DateTimeType::getType(),
            'description' => $this->instructions->isEmpty() ? null : $this->instructions->toPlainText(),
        ];
    }

    public function getSettingGqlTypes(): array
    {
        return array_merge(parent::getSettingGqlTypes(), [
            // We're force to use a string-representation of the default value, due to the parent `defaultValue` definition
            // So cast it properly here as a string, but also provide `defaultDate` as the proper type.
            'defaultValue' => [
                'name' => 'defaultValue',
                'type' => Type::string(),
                'resolve' => function($field) {
                    // Today isn't stored in settings, so resolve it for this request as rendering does
                    if ($field->defaultOption === 'today') {
                        return $field->getDefaultDate();
                    }

                    if ($field->defaultValue instanceof DateTime) {
                        return $field->defaultValue->format('Y-m-d\TH:i:s');
                    }

                    return $field->defaultValue;
                },
            ],
            'displayType' => [
                'name' => 'displayType',
                'type' => Type::string(),
            ],
            'collectMode' => [
                'name' => 'collectMode',
                'type' => Type::string(),
            ],
            'defaultDate' => [
                'name' => 'defaultDate',
                'type' => DateTimeType::getType(),
            ],
            'minDate' => [
                'name' => 'minDate',
                'type' => DateTimeType::getType(),
                'resolve' => function($field) {
                    // The date stays in settings when the option changes, so only a specific date is a limit
                    if ($field->minDateOption !== 'date') {
                        return null;
                    }

                    if ($field->minDate instanceof DateTime) {
                        return $field->minDate->format('Y-m-d\TH:i:s');
                    }

                    return $field->minDate;
                },
            ],
            'maxDate' => [
                'name' => 'maxDate',
                'type' => DateTimeType::getType(),
                'resolve' => function($field) {
                    if ($field->maxDateOption !== 'date') {
                        return null;
                    }

                    if ($field->maxDate instanceof DateTime) {
                        return $field->maxDate->format('Y-m-d\TH:i:s');
                    }

                    return $field->maxDate;
                },
            ],
            'datePickerOptions' => [
                'name' => 'datePickerOptions',
                'type' => Type::listOf(FieldAttributeGenerator::generateType()),
            ],
            'availableDaysOfWeek' => [
                'name' => 'availableDaysOfWeek',
                'type' => Type::listOf(Type::string()),
                'resolve' => function($field) {
                    $values = [];
                    $options = ArrayHelper::index($field->getWeekDayNamesOptions(), 'value');

                    if (is_array($field->availableDaysOfWeek)) {
                        foreach ($field->availableDaysOfWeek as $number) {
                            $values[] = $options[$number]['label'] ?? null;
                        }
                    }

                    if ($field->availableDaysOfWeek === '*') {
                        foreach ($options as $option) {
                            if ($option['value'] != '*') {
                                $values[] = $option['label'];
                            }
                        }
                    }

                    return $values;
                },
            ],
        ]);
    }

    public function themeConfigKey(): string
    {
        return 'dateTime';
    }


    // Protected Methods
    // =========================================================================

    protected function defineValueType(): FieldValueType
    {
        return FieldValueType::object($this->getCollectsRange() ? DateRangeFieldValue::class : DateFieldValue::class);
    }

    protected function defineValueForDb(mixed $value, ?ElementInterface $element): mixed
    {
        return $this->normalizeValue($value, $element)?->toArray();
    }

    protected function nestedValueParts(mixed $value): array
    {
        if ($value instanceof DateFieldValue || $value instanceof DateRangeFieldValue) {
            return $value->toArray();
        }

        return parent::nestedValueParts($value);
    }

    protected function defineSlotTag(string $key, RenderContext $context): ?SlotTag
    {
        $form = $context->form;
        $errors = $context->errors;

        $id = $this->getHtmlId($form);
        $dataId = $this->getHtmlDataId($form);

        // If using multiple fields, switch to fieldset. Basically anything other than a single-input datepicker.
        if ($this->displayType !== 'datePicker' || $this->getCollectsRange()) {
            if ($key === 'fieldLayout') {
                return SlotTag::make('fieldset')
                    ->core([
                        'data-formie-field-layout' => true,
                        'data-formie-date-field-layout' => true,
                        'data-formie-subfield-fieldset' => true,
                    ])
                    ->theme([
                        'class' => [
                            'formie-field-layout',
                            'formie-date-field-layout',
                            'formie-subfield-fieldset',
                        ],
                    ]);
            }

            if ($key === 'fieldLabel') {
                $labelPosition = $context->get('labelPosition');

                return SlotTag::make('legend')
                    ->core([
                        'data-formie-label' => true,
                        'data-formie-field-label' => true,
                        'data-formie-date-field-label' => true,
                        'data-formie-sr-only' => $labelPosition instanceof HiddenPosition ? true : false,
                    ])
                    ->theme([
                        'class' => [
                            'formie-label',
                            'formie-field-label',
                            'formie-date-field-label',
                            $labelPosition instanceof HiddenPosition ? 'formie-sr-only' : false,
                        ],
                    ]);
            }
        }

        if ($key === 'fieldInput' && $this->displayType === 'datePicker' && $this->getCollectsRange()) {
            return SlotTag::make('input')
                ->core(array_merge([
                    'type' => 'text',
                    'id' => $id,
                    'placeholder' => $this->getEffectivePlaceholder(),
                    'required' => $this->required ? true : null,
                    'autocomplete' => 'off',
                    'data-formie-input' => true,
                    'data-formie-date-input' => true,
                    'data-formie-date-datepicker-input' => true,
                    'data-formie-date-range-input' => true,
                    'data-formie-input-id' => $dataId,
                    'data-formie-input-type' => 'date',
                    'data-formie-input-error-state' => $errors ? true : false,
                    'aria-describedby' => $this->hasInstructions() ? "{$id}-instructions" : null,
                ], ValidationMessagesHelper::requiredBrowserAttributes($this)))
                ->theme([
                    'class' => [
                        'formie-input',
                        'formie-date-input',
                        $errors ? 'formie-input-error' : false,
                    ],
                ])
                ->instanceAttributes($this->getInputAttributes());
        }

        if ($key === 'fieldInput' && $this->displayType === 'datePicker' && !$this->getCollectsRange()) {
            return SlotTag::make('input')
                ->core(array_merge([
                    'type' => 'text',
                    'id' => $id,
                    'name' => $this->getHtmlName('datetime'),
                    'placeholder' => $this->getEffectivePlaceholder(),
                    'required' => $this->required ? true : null,
                    'autocomplete' => 'off',
                    'data-formie-input' => true,
                    'data-formie-date-input' => true,
                    'data-formie-input-id' => $dataId,
                    'data-formie-input-type' => 'date',
                    'data-formie-input-error-state' => $errors ? true : false,
                    'aria-describedby' => $this->hasInstructions() ? "{$id}-instructions" : null,
                ], ValidationMessagesHelper::requiredBrowserAttributes($this)))
                ->theme([
                    'class' => [
                        'formie-input',
                        'formie-date-input',
                        $errors ? 'formie-input-error' : false,
                    ],
                ])
                ->instanceAttributes($this->getInputAttributes());
        }

        return parent::defineSlotTag($key, $context);
    }

    protected function supportedDefaults(): array
    {
        return ['displayType', 'collectMode', 'defaultOption', 'defaultValue'];
    }

    protected function getNestedLayoutBuilderLayouts(): array
    {
        return [
            'rows' => $this->getCalendarSubFields(),
            'layouts.dropdowns' => $this->getDropdownSubFields(),
            'layouts.inputs' => $this->getInputSubFields(),
            'layouts.calendar' => $this->getCalendarSubFields(),
            'layouts.calendarRange' => $this->getRangeCalendarSubFields(),
        ];
    }

    protected function defineSubFields(): array
    {
        if ($this->getCollectsRange()) {
            return $this->getRangeCalendarSubFields();
        }

        $fields = [];

        if ($this->displayType == 'datePicker') {
            return $this->getCalendarSubFields();
        }

        if ($this->displayType == 'calendar') {
            return $this->getCalendarSubFields();
        }

        if ($this->displayType == 'dropdowns') {
            return $this->getDropdownSubFields();
        }

        if ($this->displayType == 'inputs') {
            return $this->getInputSubFields();
        }

        return $fields;
    }

    protected function getCalendarSubFields(): array
    {
        $fields = [];

        $fields[0]['fields'][] = [
            'type' => DateDate::class,
            'label' => Craft::t('formie', 'Date'),
            'handle' => 'date',
            'required' => $this->required,
            'placeholder' => $this->placeholder,
            'defaultValue' => $this->_subFieldScaffoldDefaultValue('date'),
            'labelPosition' => HiddenPosition::class,
            'inputAttributes' => array_merge(($this->inputAttributes ?? []), [
                [
                    'label' => 'type',
                    'value' => 'date',
                ],
                [
                    'label' => 'autocomplete',
                    'value' => 'off',
                ],
            ]),
        ];

        $fields[0]['fields'][] = [
            'type' => DateTimeSubfield::class,
            'label' => Craft::t('formie', 'Time'),
            'handle' => 'time',
            'required' => $this->required,
            'placeholder' => $this->placeholder,
            'defaultValue' => $this->_subFieldScaffoldDefaultValue('time'),
            'labelPosition' => HiddenPosition::class,
            'inputAttributes' => [
                [
                    'label' => 'type',
                    'value' => 'time',
                ],
                [
                    'label' => 'autocomplete',
                    'value' => 'off',
                ],
            ],
        ];

        return $fields;
    }

    protected function getInputSubFields(): array
    {
        $fields = [];

        // Persist year bounds from the configured default, without resolving visitor prefills.
        $date = DateFieldValue::toDateTime($this->getDefaultValue()) ?: new DateTime();
        $year = (int)$date->format('Y');
        $minYear = $year - 100;
        $maxYear = $year + 100;

        if ($minDate = $this->getMinDate()) {
            $minYear = max($minYear, (int)$minDate->format('Y'));
        }

        if ($maxDate = $this->getMaxDate()) {
            $maxYear = min($maxYear, (int)$maxDate->format('Y'));
        }

        $fields[0]['fields'] = [
            [
                'type' => DateYearNumber::class,
                'label' => Craft::t('formie', 'Year'),
                'handle' => 'year',
                'enabled' => true,
                'labelPosition' => $this->subFieldLabelPosition,
                'limit' => true,
                'min' => $minYear,
                'max' => $maxYear,
            ],
            [
                'type' => DateMonthNumber::class,
                'label' => Craft::t('formie', 'Month'),
                'handle' => 'month',
                'enabled' => true,
                'labelPosition' => $this->subFieldLabelPosition,
                'limit' => true,
                'min' => 1,
                'max' => 12,
            ],
            [
                'type' => DateDayNumber::class,
                'label' => Craft::t('formie', 'Day'),
                'handle' => 'day',
                'enabled' => true,
                'labelPosition' => $this->subFieldLabelPosition,
                'limit' => true,
                'min' => 1,
                'max' => 31,
            ],
            [
                'type' => DateHourNumber::class,
                'label' => Craft::t('formie', 'Hour'),
                'handle' => 'hour',
                'enabled' => true,
                'labelPosition' => $this->subFieldLabelPosition,
                'limit' => true,
                'min' => 0,
                'max' => 23,
            ],
            [
                'type' => DateMinuteNumber::class,
                'label' => Craft::t('formie', 'Minute'),
                'handle' => 'minute',
                'enabled' => true,
                'labelPosition' => $this->subFieldLabelPosition,
                'limit' => true,
                'min' => 0,
                'max' => 59,
            ],
            [
                'type' => DateSecondNumber::class,
                'label' => Craft::t('formie', 'Second'),
                'handle' => 'second',
                'enabled' => true,
                'labelPosition' => $this->subFieldLabelPosition,
                'limit' => true,
                'min' => 0,
                'max' => 59,
            ],
            [
                'type' => DateAmPmDropdown::class,
                'label' => Craft::t('formie', 'AM/PM'),
                'handle' => 'ampm',
                'enabled' => false,
                'labelPosition' => $this->subFieldLabelPosition,
                'options' => [
                    ['value' => 'AM', 'label' => Craft::t('formie', 'AM')],
                    ['value' => 'PM', 'label' => Craft::t('formie', 'PM')],
                ],
            ],
        ];

        return $fields;
    }

    protected function getDropdownSubFields(): array
    {
        $fields = [];

        $fields[0]['fields'] = [
            [
                'type' => DateYearDropdown::class,
                'label' => Craft::t('formie', 'Year'),
                'handle' => 'year',
                'enabled' => true,
                'labelPosition' => $this->subFieldLabelPosition,
                'options' => [],
            ],
            [
                'type' => DateMonthDropdown::class,
                'label' => Craft::t('formie', 'Month'),
                'handle' => 'month',
                'enabled' => true,
                'labelPosition' => $this->subFieldLabelPosition,
                'options' => $this->_getMonthOptions(),
            ],
            [
                'type' => DateDayDropdown::class,
                'label' => Craft::t('formie', 'Day'),
                'handle' => 'day',
                'enabled' => true,
                'labelPosition' => $this->subFieldLabelPosition,
                'options' => $this->_generateOptions(1, 31),
            ],
            [
                'type' => DateHourDropdown::class,
                'label' => Craft::t('formie', 'Hour'),
                'handle' => 'hour',
                'enabled' => true,
                'labelPosition' => $this->subFieldLabelPosition,
                'options' => $this->_generateOptions(0, 23),
            ],
            [
                'type' => DateMinuteDropdown::class,
                'label' => Craft::t('formie', 'Minute'),
                'handle' => 'minute',
                'enabled' => true,
                'labelPosition' => $this->subFieldLabelPosition,
                'options' => $this->_generateOptions(0, 59),
            ],
            [
                'type' => DateSecondDropdown::class,
                'label' => Craft::t('formie', 'Second'),
                'handle' => 'second',
                'enabled' => true,
                'labelPosition' => $this->subFieldLabelPosition,
                'options' => $this->_generateOptions(0, 59),
            ],
            [
                'type' => DateAmPmDropdown::class,
                'label' => Craft::t('formie', 'AM/PM'),
                'handle' => 'ampm',
                'enabled' => false,
                'labelPosition' => $this->subFieldLabelPosition,
                'options' => [
                    ['value' => 'AM', 'label' => Craft::t('formie', 'AM')],
                    ['value' => 'PM', 'label' => Craft::t('formie', 'PM')],
                ],
            ],
        ];

        return $fields;
    }

    protected function getRangeCalendarSubFields(): array
    {
        $baseFields = $this->getDatePickerSubFields()[0]['fields'] ?? [];

        return [[
            'fields' => array_merge(
                $this->_buildRangeSideSubFields($baseFields, 'start', Craft::t('formie', 'Start')),
                $this->_buildRangeSideSubFields($baseFields, 'end', Craft::t('formie', 'End')),
            ),
        ]];
    }

    protected function getDatePickerSubFields(): array
    {
        $fields = [];
        $inputAttributes = array_merge(($this->inputAttributes ?? []), [
            [
                'label' => 'autocomplete',
                'value' => 'off',
            ],
        ]);

        $fields[0]['fields'][] = [
            'type' => DateDate::class,
            'label' => Craft::t('formie', 'Date'),
            'handle' => 'date',
            'required' => $this->required,
            'placeholder' => $this->placeholder,
            'defaultValue' => $this->_subFieldScaffoldDefaultValue('date'),
            'labelPosition' => HiddenPosition::class,
            'inputAttributes' => $inputAttributes,
        ];

        $fields[0]['fields'][] = [
            'type' => DateTimeSubfield::class,
            'label' => Craft::t('formie', 'Time'),
            'handle' => 'time',
            'required' => $this->required,
            'placeholder' => $this->placeholder,
            'defaultValue' => $this->_subFieldScaffoldDefaultValue('time'),
            'labelPosition' => HiddenPosition::class,
            'inputAttributes' => $inputAttributes,
        ];

        return $fields;
    }

    protected function defineSubmissionHtml(mixed $value, ?ElementInterface $element, bool $inline): string
    {
        return Craft::$app->getView()->renderTemplate('formie/_formfields/date/input', [
            'name' => $this->handle,
            'value' => $value,
            'field' => $this,
            'element' => $element,
        ]);
    }

    protected function defineValueAsString(mixed $value, ?ElementInterface $element = null): string
    {
        $value = $this->normalizeValue($value, $element);

        if ($value instanceof DateRangeFieldValue) {
            return implode(' – ', array_filter([$this->formatPartsForDisplay($value->getStartParts()), $this->formatPartsForDisplay($value->getEndParts())], static fn($part) => $part !== ''));
        }

        return $value ? ($value->isValid() ? $this->formatPartsForDisplay($value->getParts()) : (string)$value) : '';
    }

    protected function defineValueAsData(mixed $value, ?ElementInterface $element = null): mixed
    {
        return $value?->toArray();
    }

    protected function defineValueForCondition(mixed $value, Submission $submission): mixed
    {
        return $value?->toArray();
    }

    protected function defineValueForReport(mixed $value, ?ElementInterface $element = null, bool $useOptionLabels = true): mixed
    {
        return $this->defineValueAsString($value, $element);
    }

    protected function defineValueForExport(mixed $value, ?ElementInterface $element = null): mixed
    {
        if ($this->getCollectsRange()) {
            $rangeValue = $value instanceof DateRangeFieldValue
                ? $value
                : DateRangeFieldValue::fromMixed($value);

            if ($rangeValue->isEmpty()) {
                return [];
            }

            return [
                $this->getExportLabel($element) . ': ' . Craft::t('formie', 'Start') => $this->formatPartsForDisplay($rangeValue->getStartParts()),
                $this->getExportLabel($element) . ': ' . Craft::t('formie', 'End') => $this->formatPartsForDisplay($rangeValue->getEndParts()),
            ];
        }

        return $this->defineValueAsString($value, $element);
    }

    protected function defineValueForSummary(mixed $value, ?ElementInterface $element = null): string
    {
        return $this->defineValueAsString($value, $element);
    }

    protected function defineValueForIntegration(mixed $value, IntegrationField $integrationField, IntegrationInterface $integration, ?ElementInterface $element = null, string $fieldKey = ''): mixed
    {
        if ($value instanceof DateFieldValue) {
            $date = $value->isValid() ? DateFieldValue::partsToDateTime($value->getParts()) : null;

            return match ($integrationField->getType()) {
                IntegrationField::TYPE_STRING => (string)$value,
                IntegrationField::TYPE_DATE => $date?->format('Y-m-d'),
                IntegrationField::TYPE_DATETIME => $date?->format('Y-m-d H:i:s'),
                IntegrationField::TYPE_DATECLASS => $date,
                IntegrationField::TYPE_ARRAY => $value->toArray(),
                default => parent::defineValueForIntegration($value, $integrationField, $integration, $element, $fieldKey),
            };
        }

        return parent::defineValueForIntegration($value, $integrationField, $integration, $element, $fieldKey);
    }

    protected function defineValueForEmailPreview(FakerFactory $faker): mixed
    {
        if ($this->getCollectsRange()) {
            $start = $faker->dateTimeBetween('-1 year', '-1 month');
            $end = $faker->dateTimeBetween($start, (clone $start)->modify('+30 days'));

            return new DateRangeFieldValue([
                'start' => DateRangeFieldValue::parseSideParts($start),
                'end' => DateRangeFieldValue::parseSideParts($end),
            ]);
        }

        return $faker->dateTime();
    }

    protected function defineBrowserValidationRules(): array
    {
        $validators = parent::defineBrowserValidationRules();

        if (!in_array($this->displayType, ['inputs', 'dropdowns'], true)) {
            return $validators;
        }

        $rule = ['type' => 'dateParts'];

        // The browser shows the same messages as the server.
        if ($minDate = $this->getMinDate()) {
            $rule['minDate'] = $minDate->format('Y-m-d\TH:i:s');
            $rule['messages']['dateMin'] = $this->_getDateLimitMessage('min', $minDate);
        }

        if ($maxDate = $this->getMaxDate()) {
            $rule['maxDate'] = $maxDate->format('Y-m-d\TH:i:s');
            $rule['messages']['dateMax'] = $this->_getDateLimitMessage('max', $maxDate);
        }

        $validators[] = $rule;

        return $validators;
    }

    protected function defineClientRenderedInput(): array
    {
        $input = array_merge(parent::defineClientRenderedInput(), [
            'collectMode' => $this->collectMode,
            'dateEnabled' => $this->getIsDate(),
            'timeEnabled' => $this->getIsTime(),
            // A date picker is the `formie:date-picker` browser module, which attaches to one input the adapter renders.
            'displayType' => $this->displayType,
        ]);

        if ($placeholder = $this->getEffectivePlaceholder()) {
            $input['placeholder'] = $placeholder;
        }

        return $input;
    }

    protected function defineBrowserModules(): array
    {
        $modules = parent::defineBrowserModules();

        if ($this->displayType === 'datePicker') {
            $surfaces = [BrowserModule::SURFACE_SERVER_RENDERED, BrowserModule::SURFACE_CLIENT_RENDERED];

            // Single CP date/time values use Craft's paired controls. Ranges
            // render one shared picker with separate start/end transport inputs.
            if ($this->getCollectsRange() || !$this->getIsDateTime()) {
                $surfaces[] = BrowserModule::SURFACE_CP_EDIT;
            }

            $locale = $this->_getDatePickerLocale();

            $minDate = null;
            $maxDate = null;

            if ($this->minDateOption === 'today') {
                $operator = $this->minDateOffset === 'add' ? '+' : '-';
                $minDate = "{$operator}{$this->minDateOffsetNumber} {$this->minDateOffsetType}";
            }

            if ($this->minDateOption === 'date' && $this->minDate) {
                $minDate = $this->minDate->setTime(0, 0, 0)->format('Y-m-d H:i:s');
            }

            if ($this->maxDateOption === 'today') {
                $operator = $this->maxDateOffset === 'add' ? '+' : '-';
                $maxDate = "{$operator}{$this->maxDateOffsetNumber} {$this->maxDateOffsetType}";
            }

            if ($this->maxDateOption === 'date' && $this->maxDate) {
                $maxDate = $this->maxDate->setTime(23, 59, 59)->format('Y-m-d H:i:s');
            }

            $datePickerOptions = $this->datePickerOptions ?? [];

            foreach ($datePickerOptions as $key => $option) {
                $datePickerOptions[$key]['value'] = Json::decodeIfJson($option['value']);
            }

            $modules[] = new BrowserModule([
                'moduleId' => 'formie:date-picker',
                'surfaces' => $surfaces,
                'config' => [
                    'includeFlatpickrCss' => Formie::$plugin->getSettings()->includeFlatpickrCss,
                    'datePickerOptions' => $datePickerOptions,
                    'dateFormat' => $this->getDateFormat(),
                    'timeFormat' => $this->getTimeFormat(),
                    'getIsDate' => $this->getIsDate(),
                    'getIsTime' => $this->getIsTime(),
                    'getIsDateTime' => $this->getIsDateTime(),
                    'locale' => $locale,
                    'minDate' => $minDate,
                    'maxDate' => $maxDate,
                    'availableDaysOfWeek' => $this->availableDaysOfWeek,
                    'collectMode' => $this->collectMode,
                ],
            ]);
        }

        return $modules;
    }

    private function _getDatePickerLocale(?string $localeId = null): string
    {
        $locale = strtolower(str_replace('_', '-', $localeId ?? Craft::$app->getLocale()->id));
        $aliases = [
            'nb' => 'no',
            'ca' => 'cat',
            'el' => 'gr',
            'vi' => 'vn',
            'kk' => 'kz',
            'zh-hant' => 'zh-tw',
            'zh-hk' => 'zh-tw',
            'zh-mo' => 'zh-tw',
            'sr-cyrl' => 'sr-cyr',
            'de-at' => 'at',
        ];
        $supportedLocales = [
            'ar', 'at', 'az', 'be', 'bg', 'bn', 'bs', 'cat', 'ckb', 'cs', 'cy', 'da', 'de',
            'eo', 'es', 'et', 'fa', 'fi', 'fo', 'fr', 'ga', 'gr', 'he', 'hi', 'hr', 'hu',
            'hy', 'id', 'is', 'it', 'ja', 'ka', 'km', 'ko', 'kz', 'lt', 'lv', 'mk', 'mn',
            'ms', 'my', 'nl', 'nn', 'no', 'pa', 'pl', 'pt', 'ro', 'ru', 'si', 'sk', 'sl',
            'sq', 'sr', 'sr-cyr', 'sv', 'th', 'tr', 'uk', 'uz', 'vn', 'zh', 'zh-tw',
        ];

        if (isset($aliases[$locale])) {
            $locale = $aliases[$locale];
        }

        if (in_array($locale, $supportedLocales, true)) {
            return $locale;
        }

        if (preg_match('/^([a-z]{2,3})-([a-z0-9]+)/', $locale, $matches)) {
            $regional = $aliases[$matches[1] . '-' . $matches[2]] ?? $matches[1] . '-' . $matches[2];

            if (in_array($regional, $supportedLocales, true)) {
                return $regional;
            }

            $language = $aliases[$matches[1]] ?? $matches[1];

            if (in_array($language, $supportedLocales, true)) {
                return $language;
            }
        }

        if (preg_match('/^([a-z]{2,3})/', $locale, $matches)) {
            $language = $aliases[$matches[1]] ?? $matches[1];

            if (in_array($language, $supportedLocales, true)) {
                return $language;
            }
        }

        return 'en';
    }

    protected function defineReferenceValues(): array
    {
        $rangeCondition = ReferenceCondition::all(
            ReferenceCondition::equals('collectMode', self::COLLECT_RANGE),
            ReferenceCondition::equals('displayType', 'datePicker'),
        );
        $singleCalendarCondition = ReferenceCondition::any(
            ReferenceCondition::equals('displayType', 'calendar'),
            ReferenceCondition::all(
                ReferenceCondition::equals('displayType', 'datePicker'),
                ReferenceCondition::notEquals('collectMode', self::COLLECT_RANGE),
            ),
        );
        $partsCondition = ReferenceCondition::any(
            ReferenceCondition::equals('displayType', 'dropdowns'),
            ReferenceCondition::equals('displayType', 'inputs'),
        );

        return [
            FieldReferenceValue::primary(Craft::t('formie', 'Formatted Date'), [ReferenceType::Date, ReferenceType::Text]),
            FieldReferenceValue::selector('start', Craft::t('formie', 'Start Date/Time'), [ReferenceType::Date], when: $rangeCondition),
            FieldReferenceValue::selector('end', Craft::t('formie', 'End Date/Time'), [ReferenceType::Date], when: $rangeCondition),
            FieldReferenceValue::selector('startDate', Craft::t('formie', 'Start Date'), [ReferenceType::Date], when: $rangeCondition),
            FieldReferenceValue::selector('startTime', Craft::t('formie', 'Start Time'), when: $rangeCondition),
            FieldReferenceValue::selector('endDate', Craft::t('formie', 'End Date'), [ReferenceType::Date], when: $rangeCondition),
            FieldReferenceValue::selector('endTime', Craft::t('formie', 'End Time'), when: $rangeCondition),
            FieldReferenceValue::selector('date', Craft::t('formie', 'Date'), [ReferenceType::Date], when: $singleCalendarCondition),
            FieldReferenceValue::selector('time', Craft::t('formie', 'Time'), when: $singleCalendarCondition),
            FieldReferenceValue::selector('year', Craft::t('formie', 'Year'), [ReferenceType::Number, ReferenceType::Text], when: $partsCondition),
            FieldReferenceValue::selector('month', Craft::t('formie', 'Month'), [ReferenceType::Number, ReferenceType::Text], when: $partsCondition),
            FieldReferenceValue::selector('day', Craft::t('formie', 'Day'), [ReferenceType::Number, ReferenceType::Text], when: $partsCondition),
            FieldReferenceValue::selector('hour', Craft::t('formie', 'Hour'), [ReferenceType::Number, ReferenceType::Text], when: $partsCondition),
            FieldReferenceValue::selector('minute', Craft::t('formie', 'Minute'), [ReferenceType::Number, ReferenceType::Text], when: $partsCondition),
            FieldReferenceValue::selector('second', Craft::t('formie', 'Second'), [ReferenceType::Number, ReferenceType::Text], when: $partsCondition),
            FieldReferenceValue::selector('ampm', Craft::t('formie', 'AM/PM'), when: $partsCondition),
        ];
    }


    // Private Methods
    // =========================================================================

    private function _formatDatePickerInputValue(?DateTime $dateTime): string
    {
        if (!$dateTime instanceof DateTime) {
            return '';
        }

        // The date picker reads its input in this format whatever the Date Format, which it shows in its own input.
        return $dateTime->format($this->getIsDateTime() || $this->getIsTime() ? 'Y-m-d H:i:s' : 'Y-m-d');
    }

    private function _resolveTodayDefaultDateTime(): DateTime
    {
        // Date-only fields should default to the start of today; date/time and
        // time-only fields should default to the current wall-clock moment.
        $dateTime = $this->getIsDate() ? new DateTime('today') : new DateTime();
        $resolved = DateTimeHelper::toDateTime($dateTime, false, false);

        return $resolved instanceof DateTime ? $resolved : new DateTime();
    }

    private function _gqlMutationWallClockValue(mixed $value, mixed $sent): mixed
    {
        if (!$value instanceof DateTimeInterface) {
            return $value;
        }

        return self::gqlMutationWallClock($value, $sent)->format(match (true) {
            $this->getIsDate() => 'Y-m-d',
            $this->getIsTime() => 'H:i:s',
            default => 'Y-m-d H:i:s',
        });
    }

    private function _generateOptions(int $start, int $end, ?string $placeholder = null): array
    {
        $options = [['value' => '', 'label' => $placeholder, 'disabled' => true]];

        for ($i = $start; $i <= $end; $i++) {
            $options[] = ['label' => $i, 'value' => $i];
        }

        return $options;
    }

    private function _syncRowsFromActiveLayout(): void
    {
        $layoutKey = $this->_getActiveLayoutKey();

        if (!$layoutKey) {
            return;
        }

        $rows = is_array($this->layouts) ? ($this->layouts[$layoutKey] ?? null) : null;

        if (!is_array($rows) || !$rows) {
            $defaultRows = $this->_getRowsForLayoutKey($layoutKey);

            if ($defaultRows === null) {
                return;
            }

            // Older fields have a persisted nested layout but no variant map.
            // Preserve its children unless the display variant requires different types.
            $types = [];

            foreach ($defaultRows as $row) {
                foreach ($row['fields'] as $field) {
                    $types[$field['handle']] = $field['type'];
                }
            }

            $matchesLayout = true;
            $rows = array_map(function(FieldLayoutRow $row) use ($types, &$matchesLayout) {
                $config = $row->getFormBuilderConfig();

                foreach ($config['fields'] as $field) {
                    if (($types[$field['handle']] ?? null) !== $field['type']) {
                        $matchesLayout = false;
                    }
                }

                unset($config['errors']);

                return $config;
            }, $this->getRows());
            $rows = $matchesLayout ? $this->normalizeSubFieldRows($rows, $defaultRows) : $defaultRows;
        }

        if (is_array($rows)) {
            $this->setRows($rows);
        }
    }

    private function _getActiveLayoutKey(): ?string
    {
        return match ($this->displayType) {
            'dropdowns' => 'dropdowns',
            'inputs' => 'inputs',
            'datePicker' => $this->getCollectsRange() ? 'calendarRange' : 'calendar',
            'calendar' => 'calendar',
            default => null,
        };
    }

    private function _getRowsForLayoutKey(string $layoutKey): ?array
    {
        if ($this->getCollectsRange()) {
            return $layoutKey === 'calendarRange' ? $this->getRangeCalendarSubFields() : null;
        }

        return match ($layoutKey) {
            'dropdowns' => $this->getDropdownSubFields(),
            'inputs' => $this->getInputSubFields(),
            'calendar', 'calendarRange' => $this->getCalendarSubFields(),
            default => null,
        };
    }

    /**
     * Normalize incoming request-style date values into canonical part maps
     * without leaking presentation format concerns into DateFieldValue.
     */
    private function _normalizeInputValue(mixed $value): mixed
    {
        if ($value instanceof OptionValue || $value instanceof SingleOptionFieldValue) {
            return $value->value;
        }

        if (!is_array($value)) {
            return $value;
        }

        if (isset($value['_input']) || array_intersect(array_keys($value), ['year', 'month', 'day', 'hour', 'minute', 'second'])) {
            return $value;
        }

        if ($this->getCollectsRange()) {
            return $this->_normalizeRangeInputValue($value);
        }

        if ($this->displayType === 'inputs' || $this->displayType === 'dropdowns') {
            return $this->_normalizeInputPartsArray($value);
        }

        return $this->_normalizeSingleCalendarInputValue($value);
    }

    private function _normalizeInputPartsArray(array $value): array
    {
        $parts = [];
        $keys = ['year', 'month', 'day', 'hour', 'minute', 'second', 'ampm'];

        foreach ($keys as $key) {
            $partValue = $value[$key] ?? null;

            if ($partValue instanceof OptionValue || $partValue instanceof SingleOptionFieldValue) {
                $partValue = $partValue->value;
            }

            $parts[$key] = $partValue;
        }

        $parts = DateFieldValue::normalizeParts($parts);

        return $parts || !array_filter($value, static fn($part) => $part !== null && $part !== '') ? $parts : ['_input' => $value];
    }

    private function _parseDateByConfiguredFormat(string $value): array
    {
        $date = DateTime::createFromFormat($this->getDateFormat(), $value, new DateTimeZone('UTC'));

        if ($date instanceof DateTime && DateTime::getLastErrors() === false) {
            return [
                'year' => $date->format('Y'),
                'month' => $date->format('n'),
                'day' => $date->format('j'),
            ];
        }

        return DateFieldValue::parseParts(['date' => $value]);
    }

    private function _parseTimeByConfiguredFormat(string $value): array
    {
        $time = DateTime::createFromFormat($this->getTimeFormat(), $value, new DateTimeZone('UTC'));

        if ($time instanceof DateTime && DateTime::getLastErrors() === false) {
            return [
                'hour' => $time->format('G'),
                'minute' => $time->format('i'),
                'second' => $time->format('s'),
                'ampm' => strtoupper($time->format('A')),
            ];
        }

        return DateFieldValue::parseParts(['time' => $value]);
    }

    private function _parseDateTimeByConfiguredFormats(string $value): array
    {
        $formats = array_filter([
            trim($this->getDateFormat() . ' ' . $this->getTimeFormat()),
            $this->getDateFormat(),
            $this->getTimeFormat(),
        ]);

        foreach (array_unique($formats) as $format) {
            $dateTime = DateTime::createFromFormat($format, $value, new DateTimeZone('UTC'));

            if (!$dateTime instanceof DateTime || DateTime::getLastErrors() !== false) {
                continue;
            }

            $parts = [];

            if (str_contains($format, 'Y') || str_contains($format, 'y')) {
                $parts['year'] = $dateTime->format('Y');
            }

            if (str_contains($format, 'm') || str_contains($format, 'n')) {
                $parts['month'] = $dateTime->format('n');
            }

            if (str_contains($format, 'd') || str_contains($format, 'j')) {
                $parts['day'] = $dateTime->format('j');
            }

            if (str_contains($format, 'H') || str_contains($format, 'G') || str_contains($format, 'h') || str_contains($format, 'g')) {
                $parts['hour'] = $dateTime->format('G');
            }

            if (str_contains($format, 'i')) {
                $parts['minute'] = $dateTime->format('i');
            }

            if (str_contains($format, 's')) {
                $parts['second'] = $dateTime->format('s');
            }

            if (str_contains($format, 'A') || str_contains($format, 'a')) {
                $parts['ampm'] = strtoupper($dateTime->format('A'));
            }

            if (!empty($parts)) {
                return $parts;
            }
        }

        return DateFieldValue::parseParts($value);
    }

    private function _getMonthOptions(?string $placeholder = null): array
    {
        $options = [['value' => '', 'label' => $placeholder, 'disabled' => true]];

        foreach (Craft::$app->getLocale()->getMonthNames() as $index => $monthName) {
            $options[] = ['value' => $index + 1, 'label' => $monthName];
        }

        return $options;
    }

    private function _getDateFormatOptions(): array
    {
        $options = [
            ['label' => Craft::t('formie', 'YYYY-MM-DD'), 'value' => 'Y-m-d'],
            ['label' => Craft::t('formie', 'MM-DD-YYYY'), 'value' => 'm-d-Y'],
            ['label' => Craft::t('formie', 'DD-MM-YYYY'), 'value' => 'd-m-Y'],
            ['label' => Craft::t('formie', 'YYYY/MM/DD'), 'value' => 'Y/m/d'],
            ['label' => Craft::t('formie', 'MM/DD/YYYY'), 'value' => 'm/d/Y'],
            ['label' => Craft::t('formie', 'DD/MM/YYYY'), 'value' => 'd/m/Y'],
            ['label' => Craft::t('formie', 'YYYY.MM.DD'), 'value' => 'Y.m.d'],
            ['label' => Craft::t('formie', 'MM.DD.YYYY'), 'value' => 'm.d.Y'],
            ['label' => Craft::t('formie', 'DD.MM.YYYY'), 'value' => 'd.m.Y'],
        ];

        $event = new RegisterDateTimeFormatOptionsEvent([
            'field' => $this,
            'options' => $options,
        ]);
        $this->trigger(self::EVENT_REGISTER_DATE_FORMAT_OPTIONS, $event);

        return $event->options;
    }

    private function _getTimeFormatOptions(): array
    {
        $options = [
            ['label' => Craft::t('formie', '23:59:59 (HH:MM:SS)'), 'value' => 'H:i:s'],
            ['label' => Craft::t('formie', '03:59:59 PM (H:MM:SS AM/PM)'), 'value' => 'h:i:s A'],
            ['label' => Craft::t('formie', '23:59 (HH:MM)'), 'value' => 'H:i'],
            ['label' => Craft::t('formie', '03:59 PM (H:MM AM/PM)'), 'value' => 'h:i A'],
            ['label' => Craft::t('formie', '59:59 (MM:SS)'), 'value' => 'i:s'],
        ];

        $event = new RegisterDateTimeFormatOptionsEvent([
            'field' => $this,
            'options' => $options,
        ]);
        $this->trigger(self::EVENT_REGISTER_TIME_FORMAT_OPTIONS, $event);

        return $event->options;
    }

    private function _getFormatPlaceholderLabel(): ?string
    {
        $parts = [];

        if ($this->getIsDate() || $this->getIsDateTime()) {
            $label = $this->_getFormatOptionLabel($this->getDateFormat(), $this->_getDateFormatOptions());

            if ($label) {
                $parts[] = $label;
            }
        }

        if ($this->getIsTime() || $this->getIsDateTime()) {
            $label = $this->_getFormatOptionLabel($this->getTimeFormat(), $this->_getTimeFormatOptions());

            if ($label) {
                $parts[] = $label;
            }
        }

        return $parts ? implode(' ', $parts) : null;
    }

    private function _getFormatOptionLabel(?string $format, array $options): ?string
    {
        foreach ($options as $option) {
            if (($option['value'] ?? null) === $format) {
                return $option['label'] ?? null;
            }
        }

        return null;
    }

    private function _buildRangeSideSubFields(array $fieldDefinitions, string $prefix, string $sideLabel): array
    {
        $fields = [];

        foreach ($fieldDefinitions as $fieldDefinition) {
            $handle = (string)($fieldDefinition['handle'] ?? '');

            if ($handle === '') {
                continue;
            }

            $fieldDefinition['handle'] = $prefix . ucfirst($handle);
            $fieldDefinition['label'] = Craft::t('formie', '{side} {label}', [
                'side' => $sideLabel,
                'label' => $fieldDefinition['label'] ?? ucfirst($handle),
            ]);
            $fieldDefinition['required'] = $this->required;
            $fieldDefinition['labelPosition'] = $this->subFieldLabelPosition ?? ($fieldDefinition['labelPosition'] ?? null);

            $fields[] = $fieldDefinition;
        }

        return $fields;
    }

    private function _normalizeRangeInputValue(array $value): array
    {
        if (isset($value['start']) || isset($value['end'])) {
            return [
                'start' => $this->_normalizeRangeSideInputValue($value['start'] ?? []),
                'end' => $this->_normalizeRangeSideInputValue($value['end'] ?? []),
            ];
        }

        return [
            'start' => $this->_normalizeRangeSideInputValue($value, 'start'),
            'end' => $this->_normalizeRangeSideInputValue($value, 'end'),
        ];
    }

    private function _normalizeRangeSideInputValue(mixed $value, ?string $prefix = null): array
    {
        if (!is_array($value)) {
            return (new DateFieldValue($value))->toArray();
        }

        if ($prefix !== null) {
            if ($this->displayType === 'inputs' || $this->displayType === 'dropdowns') {
                $parts = [];

                foreach (DateRangeFieldValue::partKeys() as $partKey) {
                    $prefixedKey = $prefix . ucfirst($partKey);

                    if (array_key_exists($prefixedKey, $value)) {
                        $partValue = $value[$prefixedKey];

                        if ($partValue instanceof OptionValue || $partValue instanceof SingleOptionFieldValue) {
                            $partValue = $partValue->value;
                        }

                        $parts[$partKey] = $partValue;
                    }
                }

                return DateFieldValue::normalizeParts($parts);
            }

            $sideValue = [
                'date' => $value[$prefix . 'Date'] ?? '',
                'time' => $value[$prefix . 'Time'] ?? '',
                'datetime' => $value[$prefix . 'Datetime'] ?? ($value[$prefix . 'DateTime'] ?? ''),
            ];

            return $this->_normalizeSingleCalendarInputValue($sideValue);
        }

        if ($this->displayType === 'inputs' || $this->displayType === 'dropdowns') {
            return $this->_normalizeInputPartsArray($value);
        }

        return $this->_normalizeSingleCalendarInputValue($value);
    }

    private function _normalizeSingleCalendarInputValue(array $value): mixed
    {
        if (isset($value['_input']) || array_intersect(array_keys($value), DateFieldValue::partKeys())) {
            return $value;
        }

        $parts = [];

        foreach (['datetime', 'date', 'time'] as $key) {
            $input = trim((string)($value[$key] ?? ''));

            if ($input === '') {
                continue;
            }

            $parsed = match ($key) {
                'datetime' => $this->_parseDateTimeByConfiguredFormats($input),
                'date' => $this->_parseDateByConfiguredFormat($input),
                'time' => $this->_parseTimeByConfiguredFormat($input),
            };

            if (!$parsed || !(new DateFieldValue($parsed))->isValid()) {
                return ['_input' => $value];
            }

            $parts = array_merge($parts, $parsed);
        }

        return DateFieldValue::normalizeParts($parts);
    }

    private function _getDateRangeGqlTypeName(string $suffix): string
    {
        $formHandle = $this->getForm()?->handle ?? 'form';

        return "{$formHandle}_{$this->handle}_FormieDateRange{$suffix}";
    }

    private function _getDateRangeGqlType(): Type
    {
        $typeName = $this->_getDateRangeGqlTypeName('');

        if ($type = GqlEntityRegistry::getEntity($typeName)) {
            return $type;
        }

        return GqlEntityRegistry::createEntity($typeName, new ObjectType([
            'name' => $typeName,
            'fields' => self::_gqlDateRangeFields(),
        ]));
    }

    private function _getDateRangeGqlInputType(): Type
    {
        $typeName = $this->_getDateRangeGqlTypeName('Input');

        if ($type = GqlEntityRegistry::getEntity($typeName)) {
            return $type;
        }

        return GqlEntityRegistry::createEntity($typeName, new InputObjectType([
            'name' => $typeName,
            'fields' => fn() => [
                'start' => Type::nonNull(DateTimeType::getType()),
                'end' => Type::nonNull(DateTimeType::getType()),
            ],
        ]));
    }

    private function _collectEnabledDatePartsFromElement(ElementInterface $element): array
    {
        $parts = [];

        foreach (DateFieldValue::partKeys() as $partKey) {
            $field = $this->getFieldByHandle($partKey);

            if (!$field || !($field->enabled ?? true) || $field->getIsDisabled()) {
                continue;
            }

            $value = $element->getFieldValue($field->valueKey());

            if ($value instanceof OptionValue || $value instanceof SingleOptionFieldValue) {
                $value = $value->value;
            }

            $parts[$partKey] = $value;
        }

        return DateFieldValue::normalizeParts($parts);
    }

    private function _hasAnyDatePartValue(array $parts): bool
    {
        foreach ($parts as $value) {
            if ($value !== null && $value !== '') {
                return true;
            }
        }

        return false;
    }

    private function _addDateLimitError(ElementInterface $element, DateTime $dateTime): bool
    {
        $minDate = $this->getMinDate();
        $maxDate = $this->getMaxDate();
        $beforeMin = $minDate instanceof DateTime && $dateTime < $minDate;
        $afterMax = !$beforeMin && $maxDate instanceof DateTime && $dateTime > $maxDate;

        if ((!$beforeMin && !$afterMax) || $this->_isStoredDate($element, $dateTime)) {
            return false;
        }

        $element->addError($this->valueKey(), $beforeMin ? $this->_getDateLimitMessage('min', $minDate) : $this->_getDateLimitMessage('max', $maxDate));

        return true;
    }

    private function _getDateLimitMessage(string $limit, DateTime $date): string
    {
        // The limits hold wall-clock values, so print their own day. A date-only string skips the formatter's time zone
        // conversion, which would otherwise shift the day by the site's UTC offset.
        $params = ['date' => Craft::$app->getFormatter()->asDate($date->format('Y-m-d'))];

        return $limit === 'min'
            ? Craft::t('formie', 'The date must be on or after {date}.', $params)
            : Craft::t('formie', 'The date must be on or before {date}.', $params);
    }

    /**
     * Limits such as "today" move, so a date this submission already has stays valid when it's saved again: a status
     * change, marking it as spam, or a control panel edit that leaves the date alone. New or changed dates are checked.
     */
    private function _isStoredDate(ElementInterface $element, DateTime $dateTime): bool
    {
        if (!$element->id) {
            return false;
        }

        $stored = $element::find()->id($element->id)->siteId($element->siteId)->status(null)->one()?->getFieldValue($this->valueKey());
        $storedDates = $stored instanceof DateRangeFieldValue ? [$stored->start, $stored->end] : [$stored];

        foreach ($storedDates as $storedDate) {
            if (!$storedDate instanceof DateFieldValue) {
                continue;
            }

            $parts = $storedDate->getParts();
            unset($parts['timezone']);

            $storedDateTime = DateFieldValue::partsToDateTime($parts);

            if ($storedDateTime instanceof DateTime && $storedDateTime->format('Y-m-d H:i:s') === $dateTime->format('Y-m-d H:i:s')) {
                return true;
            }
        }

        return false;
    }

    private function _hasAllEnabledDateParts(array $parts): bool
    {
        foreach (['year', 'month', 'day'] as $partKey) {
            $field = $this->getFieldByHandle($partKey);

            if (!$field || !($field->enabled ?? true) || $field->getIsDisabled()) {
                continue;
            }

            if (!isset($parts[$partKey]) || $parts[$partKey] === '') {
                return false;
            }
        }

        return true;
    }

    private function _sanitizeSubFieldRowsForBuilder(array &$rows): void
    {
        foreach ($rows as &$row) {
            if (!is_array($row)) {
                continue;
            }

            $row['fields'] = is_array($row['fields'] ?? null) ? $row['fields'] : [];

            foreach ($row['fields'] as &$field) {
                if (!is_array($field)) {
                    continue;
                }

                $handle = $field['settings']['handle'] ?? $field['handle'] ?? null;
                $handle = is_string($handle) && $handle !== '' ? $handle : null;

                if (array_key_exists('defaultValue', $field)) {
                    $field['defaultValue'] = $this->_normalizeBuilderSubFieldDefaultValue($field['defaultValue'], $handle);
                }

                if (isset($field['settings']) && is_array($field['settings']) && array_key_exists('defaultValue', $field['settings'])) {
                    $field['settings']['defaultValue'] = $this->_normalizeBuilderSubFieldDefaultValue(
                        $field['settings']['defaultValue'],
                        $handle,
                    );
                }
            }

            unset($field);
        }

        unset($row);
    }

    private function _normalizeBuilderSubFieldDefaultValue(mixed $defaultValue, ?string $handle): mixed
    {
        if ($this->defaultOption === 'today') {
            return null;
        }

        if ($defaultValue === null || $defaultValue === '') {
            return null;
        }

        if ($handle !== null) {
            $projected = $this->getSubFieldPartValue($defaultValue, $handle);

            if ($projected === null || $projected === '') {
                return null;
            }

            if (is_string($projected) || is_numeric($projected)) {
                return (string)$projected;
            }

            return null;
        }

        if (is_string($defaultValue) || is_numeric($defaultValue)) {
            return (string)$defaultValue;
        }

        return null;
    }

    /**
     * Subfield row templates should not persist dynamic "today" timestamps in the builder.
     */
    private function _subFieldScaffoldDefaultValue(?string $handle = null): mixed
    {
        if ($this->defaultOption === 'today') {
            return null;
        }

        // These values become stored field settings. Resolving visitor prefills here
        // also loads forms before their schema is ready during historical upgrades.
        return $this->_normalizeBuilderSubFieldDefaultValue($this->getDefaultValue(), $handle);
    }
}
