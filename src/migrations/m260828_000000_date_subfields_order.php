<?php
namespace verbb\formie\migrations;

use verbb\formie\fields\Date;
use verbb\formie\fields\subfields;
use verbb\formie\fields\subfields\DateYearDropdown;
use verbb\formie\helpers\DateTimeHelper;
use verbb\formie\helpers\MigrationHelper;
use verbb\formie\helpers\Table;

use craft\db\Migration;
use craft\db\Query;
use craft\helpers\Json;

class m260828_000000_date_subfields_order extends Migration
{
    // Constants
    // =========================================================================

    public const MIGRATED_ORDER = ['year', 'month', 'day', 'hour', 'minute', 'second', 'ampm'];


    // Public Methods
    // =========================================================================

    public function safeUp(): bool
    {
        MigrationHelper::ensureFieldDefinitions($this->db);

        $fields = (new Query())
            ->select(['*'])
            ->from([Table::FORMIE_FIELDS])
            ->where(['type' => Date::class])
            ->all();

        foreach ($fields as $field) {
            $settings = Json::decode($field['settings']) ?? [];
            $displayType = $settings['displayType'] ?? 'calendar';
            $nestedLayoutId = $settings['nestedLayoutId'] ?? null;

            if (!$nestedLayoutId || ($displayType !== 'dropdowns' && $displayType !== 'inputs')) {
                continue;
            }

            $this->repairSubFields($settings);
        }

        return true;
    }

    public function repairSubFields(array $settings): void
    {
        $subFields = $this->_getSubFieldsForLayout((int)$settings['nestedLayoutId']);

        if (!$subFields) {
            return;
        }

        $this->_applySortOrder($settings, $subFields);
        $this->_applyYearRange($settings, $subFields);
    }

    public function safeDown(): bool
    {
        echo "m260828_000000_date_subfields_order cannot be reverted.\n";

        return false;
    }


    // Private Methods
    // =========================================================================

    /**
     * Formie 4 stores placement (`layoutId` / `sortOrder`) on `formie_form_fields` and
     * the field definition (`handle` / `type` / `settings`) on `formie_fields`. Pre-split
     * installs (F3→F4 mid-upgrade) still keep those columns on `formie_fields`.
     */
    private function _getSubFieldsForLayout(int $nestedLayoutId): array
    {
        if ($this->db->tableExists(Table::FORMIE_FORM_FIELDS) && $this->db->columnExists(Table::FORMIE_FORM_FIELDS, 'layoutId')) {
            return (new Query())
                ->select([
                    'instanceId' => 'ff.id',
                    'fieldId' => 'f.id',
                    'handle' => 'f.handle',
                    'type' => 'f.type',
                    'settings' => 'f.settings',
                    'sortOrder' => 'ff.sortOrder',
                ])
                ->from(['ff' => Table::FORMIE_FORM_FIELDS])
                ->innerJoin(['f' => Table::FORMIE_FIELDS], '[[f.id]] = [[ff.fieldId]]')
                ->where(['ff.layoutId' => $nestedLayoutId])
                ->orderBy(['ff.sortOrder' => SORT_ASC])
                ->all();
        }

        if ($this->db->columnExists(Table::FORMIE_FIELDS, 'layoutId')) {
            $rows = (new Query())
                ->select(['*'])
                ->from([Table::FORMIE_FIELDS])
                ->where(['layoutId' => $nestedLayoutId])
                ->orderBy(['sortOrder' => SORT_ASC])
                ->all();

            foreach ($rows as &$row) {
                // Legacy rows update sortOrder / settings on the same `formie_fields` id.
                $row['instanceId'] = $row['id'];
                $row['fieldId'] = $row['id'];
            }

            unset($row);

            return $rows;
        }

        return [];
    }

    private function _applySortOrder(array $settings, array $subFields): void
    {
        // The order of subfields is defined by the parent field's date/time format, which earlier
        // migrations didn't take into account, always producing `Y m d H i s`.
        $order = DateTimeHelper::getSubfieldOrder($settings);

        if (!$order) {
            return;
        }

        // Only touch layouts still in the order the migration produced, so any manual re-ordering is preserved
        $currentOrder = array_column($subFields, 'handle');

        if ($currentOrder !== self::MIGRATED_ORDER) {
            return;
        }

        $ranks = [];

        foreach ($subFields as $index => $subField) {
            $rank = array_search($subField['handle'], $order, true);

            // Keep any subfields not represented in the format in their existing order, at the end
            $ranks[$subField['instanceId']] = [($rank === false ? count($order) : $rank), $index];
        }

        uasort($ranks, fn(array $a, array $b): int => $a <=> $b);

        $sortOrder = 0;
        $instanceTable = ($this->db->tableExists(Table::FORMIE_FORM_FIELDS) && $this->db->columnExists(Table::FORMIE_FORM_FIELDS, 'layoutId'))
            ? Table::FORMIE_FORM_FIELDS
            : Table::FORMIE_FIELDS;

        foreach (array_keys($ranks) as $instanceId) {
            $this->update($instanceTable, ['sortOrder' => $sortOrder++], ['id' => $instanceId], [], false);
        }
    }

    private function _applyYearRange(array $settings, array $subFields): void
    {
        // The year range was stored on the parent field historically, but lives on the nested Year
        // subfield now — earlier migrations didn't carry it across, leaving an invalid `100` to `100` range.
        foreach ($subFields as $subField) {
            if ($subField['type'] !== DateYearDropdown::class) {
                continue;
            }

            $subFieldSettings = Json::decode($subField['settings']) ?? [];
            $minYearRange = $subFieldSettings['minYearRange'] ?? null;
            $maxYearRange = $subFieldSettings['maxYearRange'] ?? null;

            // Only the old default 100/100 sentinel needs repair. An explicit
            // future range can legitimately start at +100 and must be preserved.
            if ($minYearRange !== null && ((int)$minYearRange !== 100 || (int)($maxYearRange ?? 100) !== 100)) {
                continue;
            }

            $subFieldSettings['minYearRange'] = (int)($settings['minYearRange'] ?? -100);
            $subFieldSettings['maxYearRange'] = (int)($settings['maxYearRange'] ?? ($maxYearRange ?? 100));

            $this->update(Table::FORMIE_FIELDS, [
                'settings' => Json::encode($subFieldSettings),
            ], ['id' => $subField['fieldId']], [], false);
        }
    }
}
