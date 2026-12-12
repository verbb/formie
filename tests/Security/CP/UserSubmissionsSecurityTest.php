<?php

declare(strict_types=1);

use Tests\Support\WebRequestTestHelper;
use verbb\formie\controllers\UserSubmissionsController;
use verbb\formie\elements\deletionblockers\UserSubmissionsBlocker;
use verbb\formie\Formie;
use verbb\formie\helpers\Table;

use craft\db\Query;
use craft\elements\ElementCollection;
use craft\elements\User;

use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\HttpException;

// Moving or detaching a user's submissions only serves the CP user deletion flow.

function userSubmissionsTestUser(string $prefix): User
{
    $user = new User(['username' => $prefix . bin2hex(random_bytes(4)), 'email' => bin2hex(random_bytes(4)) . '@example.test']);
    expect(Craft::$app->getElements()->saveElement($user, false))->toBeTrue();

    return $user;
}

function userSubmissionsRun(User $actor, string $action, array $params, bool $cp): mixed
{
    return WebRequestTestHelper::withWebRequestContext(function ($request) use ($actor, $action, $params, $cp) {
        Craft::$app->getUser()->setIdentity($actor);
        $request->setIsCpRequest($cp);
        $request->setBodyParams($params + [$request->csrfParam => $request->getCsrfToken()]);

        try {
            return (new UserSubmissionsController('user-submissions', Formie::$plugin))->runAction($action);
        } catch (HttpException $e) {
            return $e;
        }
    }, ['method' => 'POST', 'headers' => ['Accept' => 'application/json']]);
}

it('refuses to move or detach submissions outside the CP', function (string $action): void {
    $owner = userSubmissionsTestUser('owner');
    Craft::$app->getUserPermissions()->saveUserPermissions($owner->id, ['accessCp']);
    $other = userSubmissionsTestUser('other');
    $form = formie()->form()->singleLineTextField('name')->create();
    $submission = formie()->submission($form)->with(['name' => 'entry'])->save();
    Craft::$app->getDb()->createCommand()->update(Table::FORMIE_SUBMISSIONS, ['userId' => $owner->id], ['id' => $submission->id])->execute();
    $ownerId = fn() => (int)(new Query())->select('userId')->from(Table::FORMIE_SUBMISSIONS)->where(['id' => $submission->id])->scalar();

    try {
        $params = ['elementIds' => [$owner->id], 'newUserId' => $other->id];

        expect(userSubmissionsRun($owner, $action, $params, false))->toBeInstanceOf(BadRequestHttpException::class)
            ->and($ownerId())->toBe((int)$owner->id);

        // Someone deleting their own account can still detach their submissions in the CP.
        expect(userSubmissionsRun($owner, 'detach', $params, true))->not->toBeInstanceOf(HttpException::class)
            ->and($ownerId())->toBe(0);
    } finally {
        Craft::$app->getElements()->deleteElement($owner, true);
        Craft::$app->getElements()->deleteElement($other, true);
    }
})->with(['reassign', 'detach', 'reassign-modal'])->group('security');

it('needs the Delete users permission to give submissions to another user', function(): void {
    $owner = userSubmissionsTestUser('owner');
    $manager = userSubmissionsTestUser('manager');
    $other = userSubmissionsTestUser('other');
    Craft::$app->getUserPermissions()->saveUserPermissions($owner->id, ['accessCp']);
    Craft::$app->getUserPermissions()->saveUserPermissions($manager->id, ['accessCp', 'viewUsers', 'editUsers', 'deleteUsers']);
    $form = formie()->form()->singleLineTextField('name')->create();
    $submission = formie()->submission($form)->with(['name' => 'entry'])->save();
    Craft::$app->getDb()->createCommand()->update(Table::FORMIE_SUBMISSIONS, ['userId' => $owner->id], ['id' => $submission->id])->execute();
    $ownerId = fn() => (int)(new Query())->select('userId')->from(Table::FORMIE_SUBMISSIONS)->where(['id' => $submission->id])->scalar();
    $icons = function(User $actor) use ($owner): array {
        Craft::$app->getUser()->setIdentity($actor);

        return array_column((new UserSubmissionsBlocker(ElementCollection::make([$owner]), false))->getActions(), 'icon');
    };
    $identity = Craft::$app->getUser()->getIdentity();

    try {
        $params = ['elementIds' => [$owner->id], 'newUserId' => $other->id];

        expect(userSubmissionsRun($owner, 'reassign', $params, true))->toBeInstanceOf(ForbiddenHttpException::class)
            ->and(userSubmissionsRun($owner, 'reassign-modal', $params, true))->toBeInstanceOf(ForbiddenHttpException::class)
            ->and($ownerId())->toBe((int)$owner->id)
            ->and(userSubmissionsRun($manager, 'reassign', $params, true))->not->toBeInstanceOf(HttpException::class)
            ->and($ownerId())->toBe((int)$other->id);

        // The deletion dialog only offers what the user can do.
        expect($icons($owner))->toBe(['user-minus', 'trash'])
            ->and($icons($manager))->toBe(['user-plus', 'user-minus', 'trash']);
    } finally {
        Craft::$app->getUser()->setIdentity($identity);

        foreach ([$owner, $manager, $other] as $user) {
            Craft::$app->getElements()->deleteElement($user, true);
        }
    }
})->group('security');
