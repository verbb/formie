<?php
namespace verbb\formie\migrations;

use verbb\formie\fields\Date;
use verbb\formie\fields\subfields\DateDate;
use verbb\formie\fields\subfields\DateTime;
use verbb\formie\fields\subfields\DateYearDropdown;
use verbb\formie\fields\subfields\DateYearNumber;
use verbb\formie\helpers\MigrationHelper;
use verbb\formie\helpers\Table;

use craft\db\Migration;
use craft\db\Query;
use craft\helpers\Json;

class m261213_000000_date_display_types extends Migration
{
    // Public Methods
    // =========================================================================

    public function safeUp(): bool
    {
        MigrationHelper::ensureFieldDefinitions($this->db);

        $fields = (new Query())
            ->select(['id', 'settings'])
            ->from([Table::FORMIE_FIELDS])
            ->where(['type' => Date::class])
            ->all();

        foreach ($fields as $field) {
            $settings = Json::decode($field['settings']) ?? [];
            $layoutId = $settings['nestedLayoutId'] ?? null;

            if (!$layoutId || ($settings['displayType'] ?? null) !== 'datePicker') {
                continue;
            }

            // Formie 2 kept its date picker setting on for Dropdowns and Inputs, which Formie 3 read as the Date Picker display.
            // The fields kept their parts, so the first of them rendered alone.
            $displayType = match ($this->_getYearType((int)$layoutId)) {
                DateYearDropdown::class => 'dropdowns',
                DateYearNumber::class => 'inputs',
                default => null,
            };

            if (!$displayType) {
                continue;
            }

            $this->_removeCalendarSubFields((int)$layoutId);

            $settings['displayType'] = $displayType;
            (new m260828_000000_date_subfields_order(['db' => $this->db]))->repairSubFields($settings);

            $this->update(Table::FORMIE_FIELDS, ['settings' => Json::encode($settings)], ['id' => $field['id']], [], false);
        }

        return true;
    }

    public function safeDown(): bool
    {
        echo "m261213_000000_date_display_types cannot be reverted.\n";

        return false;
    }


    // Private Methods
    // =========================================================================

    private function _getYearType(int $layoutId): ?string
    {
        return (new Query())
            ->select(['f.type'])
            ->from(['ff' => Table::FORMIE_FORM_FIELDS])
            ->innerJoin(['f' => Table::FORMIE_FIELDS], '[[f.id]] = [[ff.fieldId]]')
            ->where(['ff.layoutId' => $layoutId, 'f.type' => [DateYearDropdown::class, DateYearNumber::class]])
            ->scalar($this->db) ?: null;
    }

    private function _removeCalendarSubFields(int $layoutId): void
    {
        $subFields = (new Query())
            ->select(['ff.id', 'ff.fieldId', 'ff.rowId'])
            ->from(['ff' => Table::FORMIE_FORM_FIELDS])
            ->innerJoin(['f' => Table::FORMIE_FIELDS], '[[f.id]] = [[ff.fieldId]]')
            ->where(['ff.layoutId' => $layoutId, 'f.type' => [DateDate::class, DateTime::class]])
            ->all($this->db);

        foreach ($subFields as $subField) {
            $this->delete(Table::FORMIE_FORM_FIELDS, ['id' => $subField['id']]);

            if (!(new Query())->from(Table::FORMIE_FORM_FIELDS)->where(['fieldId' => $subField['fieldId']])->exists($this->db)) {
                $this->delete(Table::FORMIE_FIELDS, ['id' => $subField['fieldId']]);
            }

            if (!(new Query())->from(Table::FORMIE_FORM_FIELDS)->where(['rowId' => $subField['rowId']])->exists($this->db)) {
                $this->delete(Table::FORMIE_FIELD_LAYOUT_ROWS, ['id' => $subField['rowId']]);
            }
        }
    }
}
