<?php

declare(strict_types=1);

use craft\controllers\ElementsController;
use craft\db\Query;
use craft\db\Table as CraftTable;
use craft\elements\User;
use craft\services\UserPermissions;
use Tests\Support\PermissionTestHelper;
use Tests\Support\WebRequestTestHelper;
use verbb\formie\elements\Form;
use verbb\formie\elements\Submission;
use verbb\formie\Formie;
use verbb\formie\helpers\Table;
use verbb\formie\models\FormGroup;
use verbb\formie\services\Permissions;

function requestAttributesUser(array $grants): User
{
    $name = 'limited' . bin2hex(random_bytes(6));
    $user = new User(['username' => $name, 'email' => $name . '@example.test', 'active' => true]);
    expect(Craft::$app->getElements()->saveElement($user))->toBeTrue();
    $grants = ['accessCp', 'accessPlugin-formie', Permissions::PERM_ACCESS_SUBMISSIONS, Permissions::PERM_ACCESS_FORMS, ...$grants];

    foreach (Craft::$app->getSites()->getAllSites() as $site) {
        $grants[] = 'editSite:' . $site->uid;
    }

    // These lists were made before this test's forms.
    Formie::$plugin->getForms()->invalidateFormCaches();
    Craft::$app->set('userPermissions', new UserPermissions());
    expect(Craft::$app->getUserPermissions()->saveUserPermissions($user->id, PermissionTestHelper::withParents($grants)))->toBeTrue();

    return User::find()->id($user->id)->status(null)->one();
}

function requestAttributesRow(string $type, int $id): array
{
    $table = $type === Form::class ? Table::FORMIE_FORMS : Table::FORMIE_SUBMISSIONS;
    $row = [];

    foreach ([$table => 'id', '{{%elements}}' => 'id', '{{%elements_sites}}' => 'elementId'] as $from => $column) {
        $row += (new Query())->from($from)->where([$column => $id])->one();
    }

    // Any save changes these.
    return array_diff_key($row, array_flip(['dateUpdated', 'updatedById', 'stateVersion', 'uploadReferenceVersion']));
}

/**
 * Saves through Craft's own `elements/save` as someone who can only manage one form and its submissions.
 */
function requestAttributesSave(string $type, string $name, mixed $value): array
{
    $form = formie()->form(['title' => 'Allowed'])->settings(['usePerFormPermissions' => true])->singleLineTextField('message')->create();
    $other = formie()->form(['title' => 'Other'])->singleLineTextField('message')->create();
    $group = new FormGroup(['name' => 'Other group', 'handle' => 'otherGroup' . bin2hex(random_bytes(5))]);
    // Earlier simulated requests may have saved project config with their own application
    Craft::$app->getInfo()->configVersion = (new Query())->select(['configVersion'])->from(CraftTable::INFO)->scalar();
    expect(Formie::$plugin->getFormGroups()->saveGroup($group))->toBeTrue();

    $submission = new Submission(['title' => 'Old title', 'ipAddress' => '127.0.0.1']);
    $submission->setForm($form);
    $submission->setFieldValue('message', 'Old message');
    expect(Craft::$app->getElements()->saveElement($submission))->toBeTrue(json_encode($submission->getErrors()));

    $permissions = Formie::$plugin->getPermissions();
    $user = requestAttributesUser(array_map(fn(string $permission): string => $permissions->scopedPermission($permission, $permissions->formScope($form)), [
        Permissions::PERM_VIEW_SUBMISSIONS,
        Permissions::PERM_SAVE_SUBMISSIONS,
        Permissions::PERM_MANAGE_FORMS,
    ]));
    expect($permissions->canSaveSubmissions($user, $form))->toBeTrue()
        ->and($permissions->canSaveSubmissions($user, $other))->toBeFalse();

    $value = match ($value) {
        'other form' => $other->id,
        'other group' => $group->id,
        'other user' => User::find()->status(null)->id("not $user->id")->one()->id,
        default => $value,
    };
    $element = $type === Form::class ? $form : $submission;
    $before = requestAttributesRow($type, $element->id);

    $statusCode = WebRequestTestHelper::withWebRequestContext(function($request) use ($type, $element, $user, $name, $value): int {
        $request->setIsCpRequest(true);
        Craft::$app->getUser()->setIdentity($user);
        $request->setBodyParams([
            $request->csrfParam => $request->getCsrfToken(),
            'elementType' => $type,
            'elementId' => $element->id,
            'siteId' => $element->siteId,
            $name => $value,
        ]);

        return (new ElementsController('elements', Craft::$app))->runAction('save')->getStatusCode();
    }, ['method' => 'POST', 'headers' => ['Accept' => 'application/json']]);
    expect($statusCode)->toBe(200);

    return [$before, requestAttributesRow($type, $element->id)];
}

it('ignores attributes of a submission that its own page never lets a limited user change', function(string $name, mixed $value): void {
    [$before, $after] = requestAttributesSave(Submission::class, $name, $value);

    expect($after)->toBe($before);
})->with([
    'form' => ['formId', 'other form'],
    'user' => ['userId', 'other user'],
    'IP address' => ['ipAddress', '203.0.113.9'],
    'spam' => ['isSpam', 1],
    'incomplete' => ['isIncomplete', 1],
])->group('security');

it('ignores attributes of a form that only the form builder checks permissions for', function(string $name, mixed $value): void {
    [$before, $after] = requestAttributesSave(Form::class, $name, $value);

    expect($after)->toBe($before);
})->with([
    'group' => ['groupId', 'other group'],
    'creator' => ['createdById', 'other user'],
    'template' => ['templateId', 5],
    'settings' => ['settings', ['submitMethod' => 'ajax']],
    'data retention' => ['dataRetention', 'days'],
])->group('security');

it('still saves what a slideout offers', function(string $type, string $name, mixed $value, string $column): void {
    [$before, $after] = requestAttributesSave($type, $name, $value);

    expect($after[$column])->not->toBe($before[$column])->toContain('Posted');
})->with([
    'submission title' => [Submission::class, 'title', 'Posted title', 'title'],
    'submission fields' => [Submission::class, 'fields', ['message' => 'Posted message'], 'content'],
    'form title' => [Form::class, 'title', 'Posted title', 'title'],
    'form handle' => [Form::class, 'handle', 'handlePosted', 'handle'],
])->group('security');
