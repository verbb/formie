<?php

declare(strict_types=1);

use craft\elements\User;
use craft\helpers\Json;
use Tests\Support\PermissionTestHelper;
use Tests\Support\WebRequestTestHelper;
use verbb\formie\controllers\FormsController;
use verbb\formie\elements\Form;
use verbb\formie\Formie;
use verbb\formie\models\FormGroup;
use verbb\formie\models\Notification;
use verbb\formie\services\Permissions;
use yii\web\ForbiddenHttpException;

function fieldsTabForm(array $attributes = []): Form
{
    $form = formie()->form(['title' => 'Fields tab form'] + $attributes)
        ->singleLineTextField('yourName', ['label' => 'Your Name'])
        ->emailField('yourEmail', ['label' => 'Your Email'])
        ->create();
    $form->setNotifications([new Notification([
        'name' => 'Office',
        'handle' => 'office',
        'enabled' => true,
        'subject' => 'New enquiry',
        'to' => 'office@example.test',
    ])]);

    expect(Craft::$app->getElements()->saveElement($form))->toBeTrue();

    return $form;
}

function fieldsTabUser(array $grants): User
{
    $name = 'fieldsTab' . bin2hex(random_bytes(6));
    $user = new User(['username' => $name, 'email' => $name . '@example.test']);

    expect(Craft::$app->getElements()->saveElement($user))->toBeTrue();

    $permissions = [
        'accessCp',
        'accessPlugin-formie',
        Permissions::PERM_ACCESS_FORMS,
        ...$grants,
        ...array_map(fn($site) => 'editSite:' . $site->uid, Craft::$app->getSites()->getAllSites()),
    ];

    Craft::$app->set('userPermissions', new \craft\services\UserPermissions());

    expect(Craft::$app->getUserPermissions()->saveUserPermissions($user->id, PermissionTestHelper::withParents($permissions)))->toBeTrue();

    return User::find()->id($user->id)->status(null)->one();
}

function fieldsTabRelabelledPages(Form $form, string $label): array
{
    $relabel = function(array $node) use (&$relabel, $label): array {
        if (($node['handle'] ?? null) === 'yourName' && array_key_exists('label', $node)) {
            $node['label'] = $label;
        }

        foreach ($node as $key => $value) {
            if (is_array($value)) {
                $node[$key] = $relabel($value);
            }
        }

        return $node;
    };

    return $relabel($form->getFormLayout()->getFormBuilderConfig());
}

function fieldsTabSave(User $user, Form $form, array $body): mixed
{
    return WebRequestTestHelper::withWebRequestContext(function($request) use ($user, $form, $body): mixed {
        $request->setIsCpRequest(true);
        Craft::$app->getUser()->setIdentity($user);
        $request->setBodyParams(array_merge([
            $request->csrfParam => $request->getCsrfToken(),
            'id' => $form->id,
            'siteId' => Craft::$app->getSites()->getCurrentSite()->id,
        ], $body));

        return (new FormsController('forms', Formie::$plugin))->runAction('save')?->data;
    }, ['method' => 'POST', 'headers' => ['Accept' => 'application/json']]);
}

function fieldsTabReload(Form $form): array
{
    Formie::$plugin->getFields()->resetFieldRegistryCache();
    $fresh = Form::find()->id($form->id)->status(null)->one();

    return [
        'title' => $fresh->title,
        'labels' => array_map(fn($field) => $field->label, $fresh->getFields()),
        'recipients' => array_map(fn($notification) => $notification->to, Formie::$plugin->getNotifications()->getFormNotifications($fresh)),
    ];
}

it('registers the fields tab under every manage forms grant', function(): void {
    $group = new FormGroup(['name' => 'Fields Tab Group', 'handle' => 'fieldsTabGroup' . bin2hex(random_bytes(6))]);

    expect(Formie::$plugin->getFormGroups()->saveGroup($group))->toBeTrue();

    $form = fieldsTabForm();
    $form->settings->usePerFormPermissions = true;

    expect(Craft::$app->getElements()->saveElement($form))->toBeTrue();

    $definitions = Formie::$plugin->getPermissions()->getFormPermissionDefinitions();
    $scopes = ['', ':group:' . $group->handle, ':group:ungrouped'];

    if (Craft::$app->edition === \craft\enums\CmsEdition::Pro) {
        $scopes[] = ':' . $form->uid;
    }

    foreach ($scopes as $suffix) {
        $nested = $definitions['formie-manageForms' . $suffix]['nested'];

        expect(array_key_first($nested))->toBe('formie-showFormFields' . $suffix)
            ->and($nested['formie-showFormFields' . $suffix]['label'])->toBe('Access form fields tab');
    }
});

it('leaves the fields tab out of the builder without the grant', function(array $grants, bool $fields): void {
    $form = fieldsTabForm();
    $user = fieldsTabUser($grants);

    $variables = WebRequestTestHelper::withWebRequestContext(function($request) use ($user, $form): array {
        $request->setIsCpRequest(true);
        Craft::$app->getUser()->setIdentity($user);

        return Formie::$plugin->getForms()->getFormBuilderVariables($form);
    });

    expect(array_key_exists('fields', $variables['tabLabels']))->toBe($fields)
        ->and($variables['activeTab'])->toBe($fields ? 'fields' : 'notifications')
        ->and($variables['canEditFields'])->toBe($fields)
        ->and(Formie::$plugin->getPermissions()->canShowFormBuilderTab($user, $form, Permissions::PERM_SHOW_FORM_FIELDS))->toBe($fields);
})->with([
    'notifications only' => [[Permissions::PERM_MANAGE_FORMS, 'formie-showNotifications'], false],
    'fields and notifications' => [[Permissions::PERM_MANAGE_FORMS, 'formie-showFormFields', 'formie-showNotifications'], true],
    'group scoped fields' => [['formie-manageForms:group:ungrouped', 'formie-showFormFields:group:ungrouped', 'formie-showNotifications:group:ungrouped'], true],
    'group scoped notifications only' => [['formie-manageForms:group:ungrouped', 'formie-showNotifications:group:ungrouped'], false],
]);

it('keeps the saved layout when the user cannot access the fields tab', function(): void {
    $form = fieldsTabForm();
    $user = fieldsTabUser([Permissions::PERM_MANAGE_FORMS, 'formie-showNotifications']);
    $notifications = Formie::$plugin->getNotifications()->getNotificationsConfig(Formie::$plugin->getNotifications()->getFormNotifications($form));
    $notifications[0]['to'] = 'reception@example.test';
    unset($notifications[0]['errors']);

    fieldsTabSave($user, $form, [
        'title' => 'Renamed by client',
        'pages' => Json::encode(fieldsTabRelabelledPages($form, 'Changed by client')),
        'notifications' => Json::encode($notifications),
    ]);

    expect(fieldsTabReload($form))->toBe([
        'title' => 'Renamed by client',
        'labels' => ['Your Name', 'Your Email'],
        'recipients' => ['reception@example.test'],
    ]);
})->group('security');

it('saves layout changes with the fields tab', function(array $grants): void {
    $form = fieldsTabForm();
    $user = fieldsTabUser($grants);

    fieldsTabSave($user, $form, ['pages' => Json::encode(fieldsTabRelabelledPages($form, 'Changed by editor'))]);

    expect(fieldsTabReload($form)['labels'])->toBe(['Changed by editor', 'Your Email']);
})->with([
    'all forms' => [[Permissions::PERM_MANAGE_FORMS, 'formie-showFormFields']],
    'ungrouped forms' => [['formie-manageForms:group:ungrouped', 'formie-showFormFields:group:ungrouped']],
]);

it('refuses applying a stencil to an existing form without the fields tab', function(): void {
    $form = fieldsTabForm();
    $user = fieldsTabUser([Permissions::PERM_MANAGE_FORMS, 'formie-showNotifications']);

    expect(fn() => fieldsTabSave($user, $form, ['applyStencilId' => 1]))
        ->toThrow(ForbiddenHttpException::class, 'User is not permitted to perform this action');
})->group('security');

it('gives form creators the fields tab on their new form', function(): void {
    $user = fieldsTabUser([Permissions::PERM_CREATE_FORMS]);
    $form = fieldsTabForm();

    Formie::$plugin->getPermissions()->grantCreatorPermissions($user, $form);

    $fresh = User::find()->id($user->id)->status(null)->one();

    expect(Formie::$plugin->getPermissions()->canManageForm($fresh, $form))->toBeTrue()
        ->and(Formie::$plugin->getPermissions()->canShowFormBuilderTab($fresh, $form, Permissions::PERM_SHOW_FORM_FIELDS))->toBeTrue();
});
