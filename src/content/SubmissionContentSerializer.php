<?php
namespace verbb\formie\content;

use verbb\formie\base\FieldInterface;
use verbb\formie\base\ParentFieldInterface;
use verbb\formie\base\RepeatableParentFieldInterface;
use verbb\formie\elements\Submission;
use verbb\formie\fields\Table;

class SubmissionContentSerializer
{
    // Public Methods
    // =========================================================================

    public function serializeForDb(Submission $submission): array
    {
        $content = $submission->getContentState()->orphanedValuesByUid;
        $manager = $submission->getContentManager();
        $presentValues = [];
        $rawValues = $submission->getContentState()->rawValuesByUid;

        foreach ($manager->getPersistedFieldUids($submission) as $fieldUid) {
            $field = $manager->getPersistedFieldByUid($submission, $fieldUid);

            if (!$field) {
                continue;
            }

            $serializedValue = $field->serializeValueForDb($manager->getNormalizedValue($submission, $field->handle), $submission);
            $content[$field->uid] = $serializedValue;

            if (array_key_exists($fieldUid, $rawValues)) {
                $presentValues[$fieldUid] = $serializedValue;
            }
        }

        // Strip null/empty branches after serialization so fields control what
        // "meaningfully empty" means during serialization, but the stored payload
        // does not accumulate empty structural noise.
        foreach ($content as $fieldUid => $value) {
            $value = $this->_stripEmptyValues($value, $manager->getPersistedFieldByUid($submission, (string)$fieldUid));

            if ($value === null || $value === []) {
                unset($content[$fieldUid]);
            } else {
                $content[$fieldUid] = $value;
            }
        }

        // A supplied value can serialize to null or an empty branch regardless
        // of its raw type. Keep that clear so historical content cannot return.
        foreach ($presentValues as $fieldUid => $serializedValue) {
            if (!array_key_exists($fieldUid, $content)) {
                $content[$fieldUid] = $serializedValue;
            }
        }

        return $content;
    }


    // Private Methods
    // =========================================================================

    /**
     * Table rows keep their place even when empty, because heading cells and default rows are matched to rows by
     * position. Values of nested fields are matched to their field by UID, inside Group values and each Repeater row.
     */
    private function _stripEmptyValues(mixed $value, ?FieldInterface $field): mixed
    {
        if (!is_array($value)) {
            return $value;
        }

        if ($field instanceof Table && array_is_list($value)) {
            return array_map(fn(mixed $row) => $this->_stripEmptyValues($row, null), $value);
        }

        $children = [];

        if ($field instanceof ParentFieldInterface) {
            foreach ($field->getFields() as $child) {
                $children[$child->uid] = $child;
            }
        }

        foreach ($value as $key => $item) {
            $itemField = $children[$key] ?? (($field instanceof RepeatableParentFieldInterface && is_int($key)) ? $field : null);
            $item = $this->_stripEmptyValues($item, $itemField);

            if ($item === null || $item === []) {
                unset($value[$key]);
            } else {
                $value[$key] = $item;
            }
        }

        return $value;
    }
}
