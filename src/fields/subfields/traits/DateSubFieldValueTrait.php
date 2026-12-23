<?php
namespace verbb\formie\fields\subfields\traits;

use verbb\formie\elements\Submission;
use verbb\formie\fields\Date;
use verbb\formie\fields\values\DateFieldValue;
use verbb\formie\web\FieldRenderCallContext;

use craft\base\ElementInterface;

use GraphQL\Type\Definition\Type;

trait DateSubFieldValueTrait
{
    // Public Methods
    // =========================================================================

    public function getElementValue(?ElementInterface $element = null): mixed
    {
        if ($element instanceof Submission) {
            $parent = $this->getParentField();

            if ($parent instanceof Date) {
                $parentValue = $element->getFieldValue($parent->valueKey());

                if (!$this->_isMissingDateSubFieldValue($parentValue)) {
                    $partValue = $this->_resolveDateSubFieldDisplayValue($parent, $parentValue);

                    if (!$this->_isMissingDateSubFieldValue($partValue)) {
                        return $partValue;
                    }
                }
            }

            $value = $element->getFieldValue($this->valueKey());

            if (!$this->_isMissingDateSubFieldValue($value)) {
                return $value;
            }
        }

        return $this->getInitialValue($element);
    }

    public function getInitialValue(?ElementInterface $element = null): mixed
    {
        $prefillValue = $this->getPrefillValue($element, $found);

        if ($found) {
            $parent = $this->getParentField();

            if ($parent instanceof Date) {
                return $this->_resolveDateSubFieldDisplayValue($parent, $prefillValue) ?? '';
            }

            return $prefillValue;
        }

        $parent = $this->getParentField();

        if ($parent instanceof Date) {
            $defaultValue = $parent->getInitialValue($element);

            return $this->_resolveDateSubFieldDisplayValue($parent, $defaultValue) ?? '';
        }

        $defaultValue = $this->getDefaultValue();

        return $defaultValue ?? '';
    }

    public function getSettingGqlTypes(): array
    {
        return array_merge(parent::getSettingGqlTypes(), [
            'defaultValue' => [
                'name' => 'defaultValue',
                'type' => Type::string(),
                'resolve' => fn(self $field): ?string => $field->_getGqlDefaultValue(),
            ],
        ]);
    }


    // Private Methods
    // =========================================================================

    /**
     * The default belongs to the Date field. The value saved with a sub-field is only the builder's copy from when its
     * row was made, so it's missing for "today" and out of date once the Date field's default changes.
     */
    private function _getGqlDefaultValue(): ?string
    {
        $parent = $this->getParentField();
        $value = $parent instanceof Date ? $parent->getDefaultValue() : $this->defaultValue;

        if ($this->_isMissingDateSubFieldValue($value)) {
            return null;
        }

        if ($parent instanceof Date) {
            $value = $parent->getSubFieldPartValue($value, $this->handle);
        }

        return is_scalar($value) && $value !== '' ? (string)$value : null;
    }

    private function _resolveDateSubFieldDisplayValue(Date $parent, mixed $value): mixed
    {
        if ($this->_isMissingDateSubFieldValue($value)) {
            return null;
        }

        // Native controls require machine-readable values, even when picker formats are retained.
        if ($parent->getDisplayType() === 'calendar' && in_array($this->handle, ['date', 'time'], true)) {
            $date = $value instanceof DateFieldValue ? $value : new DateFieldValue($value);

            if ($date->getRawInput() === null) {
                return $this->handle === 'date'
                    ? DateFieldValue::formatDateWithSettings($date->getParts(), 'Y-m-d')
                    : DateFieldValue::formatTimeWithSettings($date->getParts(), str_contains($parent->getTimeFormat() ?? '', 's') ? 'H:i:s' : 'H:i');
            }
        }

        // The date picker posts the combined parent value in a single `datetime` input, which it reads as a machine value.
        // A value in the Date Format, such as `d-m-Y`, would be read month-first.
        if (FieldRenderCallContext::get('inputName') === 'datetime' && $parent->getDisplayType() === 'datePicker') {
            $date = $value instanceof DateFieldValue ? $value : new DateFieldValue($value);

            if ($date->getRawInput() === null) {
                return $parent->getDatePickerInputValue($date);
            }

            if ($parent->getIsDateTime()) {
                return $parent->getValueAsString($value, null);
            }
        }

        return $parent->getSubFieldPartValue($value, $this->handle);
    }

    private function _isMissingDateSubFieldValue(mixed $value): bool
    {
        if ($value === null || $value === '') {
            return true;
        }

        if ($value instanceof DateFieldValue) {
            return $value->isEmpty();
        }

        return false;
    }
}
