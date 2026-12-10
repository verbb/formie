<?php
namespace verbb\formie\migrations;

use verbb\formie\helpers\Table;

use Craft;
use craft\db\Migration;
use craft\db\Query;

class m261211_000000_form_fields_tab_permission extends Migration
{
    // Public Methods
    // =========================================================================

    public function safeUp(): bool
    {
        // The fields tab came with every manage forms grant before it had its own permission.
        // Give each existing grant the matching fields tab grant, so nobody loses access.
        $managePermissions = (new Query())
            ->select(['id', 'name'])
            ->from(Table::USERPERMISSIONS)
            ->where(['or', ['name' => 'formie-manageforms'], ['like', 'name', 'formie-manageforms:%', false]])
            ->pairs($this->db);

        foreach ($managePermissions as $sourceId => $source) {
            $target = $this->_getFieldsPermission($source);
            $this->db->createCommand()->upsert(Table::USERPERMISSIONS, ['name' => $target], false)->execute();
            $targetId = (new Query())->select('id')->from(Table::USERPERMISSIONS)->where(['name' => $target])->scalar($this->db);

            foreach ([Table::USERPERMISSIONS_USERS => 'userId', Table::USERPERMISSIONS_USERGROUPS => 'groupId'] as $table => $column) {
                $ownerIds = (new Query())->select($column)->from($table)->where(['permissionId' => $sourceId])->distinct()->column($this->db);

                foreach ($ownerIds as $ownerId) {
                    $this->db->createCommand()->upsert($table, ['permissionId' => $targetId, $column => $ownerId], false)->execute();
                }
            }
        }

        // Group permissions are deployed through project config, so applying it later must keep the new grants.
        $projectConfig = Craft::$app->getProjectConfig();
        $readOnly = $projectConfig->readOnly;
        $projectConfig->readOnly = false;

        try {
            foreach ($projectConfig->get('users.groups') ?? [] as $uid => $group) {
                $original = array_map('strtolower', array_filter($group['permissions'] ?? [], 'is_string'));
                $permissions = $original;

                foreach ($original as $name) {
                    if ($name === 'formie-manageforms' || str_starts_with($name, 'formie-manageforms:')) {
                        $permissions[] = $this->_getFieldsPermission($name);
                    }
                }

                $permissions = array_values(array_unique($permissions));

                if (count($permissions) !== count(array_unique($original))) {
                    $projectConfig->set('users.groups.' . $uid . '.permissions', $permissions, 'Add the Formie form fields tab permission');
                }
            }
        } finally {
            $projectConfig->readOnly = $readOnly;
        }

        if (method_exists(Craft::$app->getUserPermissions(), 'reset')) {
            Craft::$app->getUserPermissions()->reset();
        }

        return true;
    }

    public function safeDown(): bool
    {
        return false;
    }


    // Private Methods
    // =========================================================================

    private function _getFieldsPermission(string $managePermission): string
    {
        return 'formie-showformfields' . substr(strtolower($managePermission), strlen('formie-manageforms'));
    }
}
