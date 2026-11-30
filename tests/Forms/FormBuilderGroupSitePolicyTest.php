<?php

declare(strict_types=1);

use craft\elements\User;
use Tests\Support\WebRequestTestHelper;
use verbb\formie\controllers\FormsController;
use verbb\formie\Formie;
use verbb\formie\models\FormGroup;
use yii\web\Response;

it('reports a form that its new group leaves out of the edited site instead of failing the save', function(): void {
    if (!Craft::$app->getIsMultiSite()) {
        $this->markTestSkipped('Multi-site contract.');
    }

    $sites = Craft::$app->getSites()->getAllSiteIds();
    $groups = [];

    foreach (['open' => [], 'limited' => ['sitePolicy' => ['enabledSiteIds' => [$sites[0], $sites[1]], 'propagation' => 'createdSiteOnly']]] as $key => $settings) {
        $groups[$key] = new FormGroup([
            'name' => 'Builder site ' . $key . ' ' . bin2hex(random_bytes(3)),
            'handle' => 'builderSite' . ucfirst($key) . bin2hex(random_bytes(6)),
            'settings' => $settings,
        ]);

        expect(Formie::$plugin->getFormGroups()->saveGroup($groups[$key]))->toBeTrue();
    }

    $form = formie()->form(['title' => 'Builder Site Created Elsewhere', 'groupId' => $groups['open']->id, 'siteId' => $sites[0], 'sourceSiteId' => $sites[0]])
        ->singleLineTextField('fullName')
        ->create();
    $name = 'builderSite' . bin2hex(random_bytes(6));
    $user = new User(['username' => $name, 'email' => $name . '@example.test']);
    $user->admin = true;

    expect(Craft::$app->getElements()->saveElement($user))->toBeTrue();

    // The group is available on the second site, but created-site-only keeps this form on the first site.
    $response = WebRequestTestHelper::withWebRequestContext(function($request) use ($form, $groups, $sites, $user): mixed {
        $request->setIsCpRequest(true);
        Craft::$app->getUser()->setIdentity(User::find()->id($user->id)->status(null)->one());
        $request->setBodyParams([
            $request->csrfParam => $request->getCsrfToken(),
            'id' => $form->id,
            'siteId' => $sites[1],
            'title' => 'Builder Site Created Elsewhere',
            'groupId' => $groups['limited']->id,
        ]);

        return (new FormsController('forms', Formie::$plugin))->runAction('save');
    }, ['method' => 'POST', 'headers' => ['Accept' => 'application/json']]);

    expect($response)->toBeInstanceOf(Response::class)
        ->and($response->data['errors']['groupId'] ?? null)->toBe(['This form can’t be enabled on the selected site under the group’s propagation policy.'])
        ->and((int)Formie::$plugin->getForms()->getFormById((int)$form->id)->groupId)->toBe((int)$groups['open']->id);
});
