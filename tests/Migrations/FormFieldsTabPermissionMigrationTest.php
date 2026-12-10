<?php

use craft\db\Query;
use craft\elements\User;
use craft\models\UserGroup;
use craft\services\UserPermissions;
use verbb\formie\helpers\Table;
use verbb\formie\migrations\m261211_000000_form_fields_tab_permission;

it('gives every manage forms grant the fields tab for direct and inherited users', function(array $grants, array $added): void {
    $config = Craft::$app->getProjectConfig();
    $originalGroups = $config->get('users.groups');
    $originalReadOnly = $config->readOnly;
    $permissions = Craft::$app->getUserPermissions();
    $transaction = Craft::$app->getDb()->beginTransaction();

    try {
        $suffix = bin2hex(random_bytes(6));
        $group = new UserGroup(['name' => 'Fields tab ' . $suffix, 'handle' => 'fieldsTab' . $suffix]);
        expect(Craft::$app->getUserGroups()->saveGroup($group))->toBeTrue();
        $direct = new User(['username' => 'fieldsDirect' . $suffix, 'email' => 'fieldsDirect' . $suffix . '@example.test']);
        $inherited = new User(['username' => 'fieldsInherited' . $suffix, 'email' => 'fieldsInherited' . $suffix . '@example.test']);
        expect(Craft::$app->getElements()->saveElement($direct))->toBeTrue();
        expect(Craft::$app->getElements()->saveElement($inherited))->toBeTrue();
        Craft::$app->getUsers()->assignUserToGroups($inherited->id, [$group->id]);
        $original = ['accesscp', 'accessplugin-formie', 'formie-accessforms', ...$grants];
        $path = 'users.groups.' . $group->uid . '.permissions';
        $config->set($path, $original);

        foreach ($original as $name) {
            Craft::$app->getDb()->createCommand()->upsert(Table::USERPERMISSIONS, ['name' => $name], false)->execute();
            $id = (new Query())->select('id')->from(Table::USERPERMISSIONS)->where(['name' => $name])->scalar();
            Craft::$app->getDb()->createCommand()->upsert(Table::USERPERMISSIONS_USERS, ['permissionId' => $id, 'userId' => $direct->id], false)->execute();
            Craft::$app->getDb()->createCommand()->upsert(Table::USERPERMISSIONS_USERGROUPS, ['permissionId' => $id, 'groupId' => $group->id], false)->execute();
        }

        $config->readOnly = true;
        $migration = new m261211_000000_form_fields_tab_permission();
        expect($migration->safeUp())->toBeTrue()->and($migration->safeUp())->toBeTrue();
        expect($config->readOnly)->toBeTrue();

        $expected = array_values(array_unique(array_map('strtolower', [...$original, ...$added])));
        sort($expected);
        $configured = $config->get($path);
        sort($configured);
        expect($configured)->toBe($expected);

        foreach ([Table::USERPERMISSIONS_USERS => ['userId', $direct->id], Table::USERPERMISSIONS_USERGROUPS => ['groupId', $group->id]] as $table => [$column, $ownerId]) {
            $stored = (new Query())->select('up.name')->from(['assignment' => $table])
                ->innerJoin(['up' => Table::USERPERMISSIONS], '[[up.id]] = [[assignment.permissionId]]')
                ->where(['assignment.' . $column => $ownerId])->column();
            sort($stored);
            expect($stored)->toBe($expected);
        }

        Craft::$app->set('userPermissions', new UserPermissions());

        foreach ([$direct, $inherited] as $user) {
            $fresh = User::find()->id($user->id)->status(null)->one();

            foreach ($added as $grant) {
                expect($fresh->can($grant))->toBeTrue();
            }
        }
    } finally {
        $config->readOnly = false;
        $config->set('users.groups', $originalGroups);
        $config->readOnly = $originalReadOnly;
        $transaction->rollBack();
        Craft::$app->set('userPermissions', $permissions);
    }
})->with([
    'all forms' => [['formie-manageforms', 'formie-shownotifications'], ['formie-showformfields']],
    'group forms' => [['formie-manageforms:group:contact'], ['formie-showformfields:group:contact']],
    'ungrouped forms' => [['formie-manageforms:group:ungrouped'], ['formie-showformfields:group:ungrouped']],
    'one form' => [['formie-manageforms:8b0a2f1e-3c4d-4e5f-8a9b-0c1d2e3f4a5b'], ['formie-showformfields:8b0a2f1e-3c4d-4e5f-8a9b-0c1d2e3f4a5b']],
    'several scopes' => [['formie-manageforms:group:contact', 'formie-manageforms:group:ungrouped'], ['formie-showformfields:group:contact', 'formie-showformfields:group:ungrouped']],
    'mixed case config' => [['formie-manageForms:group:Contact'], ['formie-showformfields:group:contact']],
    'view only' => [['formie-viewforms', 'formie-createforms'], []],
]);
