<?php
namespace verbb\formie\migrations;

use verbb\formie\Formie;
use verbb\formie\fields;
use verbb\formie\fields\Date;
use verbb\formie\fields\SingleLineText;
use verbb\formie\fields\subfields\DateDate;
use verbb\formie\fields\subfields\DateTime;
use verbb\formie\helpers\Table;
use verbb\formie\models\FieldLayout;

use craft\db\Migration;
use craft\db\Query;
use craft\helpers\Json;

class m251014_000000_date_subfields extends Migration
{
    // Public Methods
    // =========================================================================

    public function safeUp(): bool
    {
        $fields = (new Query())
            ->select(['*'])
            ->from([Table::FORMIE_FIELDS])
            ->all();

        // The rest of Formie reads fields through a table that a later migration adds, so an older site's are updated directly.
        if ($this->db->columnExists(Table::FORMIE_FIELDS, 'layoutId')) {
            foreach ($fields as $field) {
                $settings = $field['type'] === Date::class ? Json::decode($field['settings']) : [];

                if (empty($settings['nestedLayoutId']) || !in_array($settings['displayType'] ?? 'calendar', ['calendar', 'datePicker'], true)) {
                    continue;
                }

                foreach (['date' => DateDate::class, 'time' => DateTime::class] as $handle => $type) {
                    $this->update(Table::FORMIE_FIELDS, ['type' => $type], ['layoutId' => $settings['nestedLayoutId'], 'handle' => $handle, 'type' => SingleLineText::class], [], false);
                }
            }

            return true;
        }

        foreach ($fields as $field) {
            $updatedFields = false;
            $fieldLayout = null;
            $settings = Json::decode($field['settings']);

            if ($field['type'] === Date::class) {
                $displayType = $settings['displayType'] ?? 'calendar';

                if ($displayType == 'calendar' || $displayType == 'datePicker') {
                    // Get the field layout for the field, or if it already exists with fields, skip
                    $fieldLayout = $this->_getFieldLayout($settings);
                    $fields = $fieldLayout->getFields();

                    foreach ($fields as $subField) {
                        if ($subField instanceof SingleLineText) {
                            if ($subField->handle === 'date') {
                                $this->update(Table::FORMIE_FIELDS, ['type' => DateDate::class], ['id' => $subField->id], [], false);
                            }

                            if ($subField->handle === 'time') {
                                $this->update(Table::FORMIE_FIELDS, ['type' => DateTime::class], ['id' => $subField->id], [], false);
                            }
                        }
                    }
                }
            }
        }

        return true;
    }

    public function safeDown(): bool
    {
        echo "m251014_000000_date_subfields cannot be reverted.\n";

        return false;
    }


    // Private Methods
    // =========================================================================

    private function _getFieldLayout(array $settings): FieldLayout
    {
        $fieldLayout = null;
        $nestedLayoutId = $settings['nestedLayoutId'] ?? null;

        if ($nestedLayoutId) {
            $fieldLayout = Formie::$plugin->getFields()->getLayoutById($nestedLayoutId);
        }

        return $fieldLayout ?? new FieldLayout();
    }
}
