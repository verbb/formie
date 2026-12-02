<?php
namespace verbb\formie\migrations;

use verbb\formie\fields\Date;
use verbb\formie\fields\SingleLineText;
use verbb\formie\fields\subfields\DateDate;
use verbb\formie\fields\subfields\DateTime;
use verbb\formie\helpers\MigrationHelper;
use verbb\formie\helpers\Table;

use craft\db\Migration;
use craft\db\Query;
use craft\helpers\Json;

class m261203_000000_legacy_date_subfields extends Migration
{
    // Constants
    // =========================================================================

    private const TYPES = [
        'date' => DateDate::class,
        'startDate' => DateDate::class,
        'endDate' => DateDate::class,
        'time' => DateTime::class,
        'startTime' => DateTime::class,
        'endTime' => DateTime::class,
    ];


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
            $settings = Json::decode($field['settings'] ?? '') ?? [];
            $nestedLayoutId = $settings['nestedLayoutId'] ?? null;

            // Formie 3 could still create Single-Line Text date and time children after m251014_000000_date_subfields
            // converted the existing ones. The builder can't save or preview a Date field with them.
            if ($nestedLayoutId) {
                $children = (new Query())
                    ->select(['id' => 'f.id', 'handle' => 'f.handle'])
                    ->from(['ff' => Table::FORMIE_FORM_FIELDS])
                    ->innerJoin(['f' => Table::FORMIE_FIELDS], '[[f.id]] = [[ff.fieldId]]')
                    ->where(['ff.layoutId' => (int)$nestedLayoutId, 'f.type' => SingleLineText::class])
                    ->all();

                foreach ($children as $child) {
                    if (isset(self::TYPES[$child['handle']])) {
                        $this->update(Table::FORMIE_FIELDS, ['type' => self::TYPES[$child['handle']]], ['id' => $child['id']], [], false);
                    }
                }
            }

            // Stored display variants keep the types their children had when they were saved.
            $updated = false;

            foreach (['calendar', 'calendarRange'] as $layoutKey) {
                $rows = $settings['layouts'][$layoutKey] ?? null;

                if (!is_array($rows)) {
                    continue;
                }

                foreach ($rows as $rowKey => $row) {
                    foreach ((is_array($row['fields'] ?? null) ? $row['fields'] : []) as $fieldKey => $subField) {
                        $handle = $subField['handle'] ?? $subField['settings']['handle'] ?? null;

                        if (($subField['type'] ?? null) === SingleLineText::class && is_string($handle) && isset(self::TYPES[$handle])) {
                            $settings['layouts'][$layoutKey][$rowKey]['fields'][$fieldKey]['type'] = self::TYPES[$handle];
                            $updated = true;
                        }
                    }
                }
            }

            if ($updated) {
                $this->update(Table::FORMIE_FIELDS, ['settings' => Json::encode($settings)], ['id' => $field['id']], [], false);
            }
        }

        return true;
    }

    public function safeDown(): bool
    {
        echo "m261203_000000_legacy_date_subfields cannot be reverted.\n";

        return false;
    }
}
