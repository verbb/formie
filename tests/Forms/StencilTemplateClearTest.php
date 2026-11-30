<?php

declare(strict_types=1);

use craft\db\Query;
use craft\elements\User;
use Tests\Support\WebRequestTestHelper;
use verbb\formie\controllers\StencilsController;
use verbb\formie\elements\Form;
use verbb\formie\Formie;
use verbb\formie\helpers\Table;
use verbb\formie\models\FormTemplate;
use verbb\formie\models\Stencil;
use verbb\formie\models\StencilData;
use verbb\formie\services\Stencils;

function templateClearFixture(string $scope): array
{
    $suffix = bin2hex(random_bytes(5));
    $template = new FormTemplate(['name' => 'Custom template', 'handle' => 'custom' . $suffix, 'outputCss' => false]);
    expect(Formie::$plugin->getFormTemplates()->saveTemplate($template))->toBeTrue();
    $form = formie()->form()->singleLineTextField('answer')->create();
    $stencil = new Stencil(['name' => 'Template stencil', 'handle' => 'templateStencil' . $suffix, 'scope' => $scope]);
    $stencil->data = new StencilData();
    $stencil->data->populateFormData($form);
    $stencil->setTemplate($template);
    expect(Formie::$plugin->getStencils()->saveStencil($stencil))->toBeTrue();

    return [$stencil, $template];
}

it('clears the default form template through stencil saves', function (string $scope, string $selection): void {
    [$stencil, $template] = templateClearFixture($scope);
    $projectConfig = Craft::$app->getProjectConfig();
    $mutex = Craft::$app->getMutex();

    WebRequestTestHelper::withWebRequestContext(function ($request) use ($stencil, $template, $selection, $projectConfig, $mutex): void {
        Craft::$app->set('projectConfig', $projectConfig);
        Craft::$app->set('mutex', $mutex);
        Craft::$app->getUser()->setIdentity(User::find()->admin(true)->one());
        $request->setIsCpRequest(true);
        $form = new Form();
        $stencil->applyStencilToForm($form);
        $body = [
            $request->csrfParam => $request->getCsrfToken(),
            'stencilId' => $stencil->id, 'title' => $stencil->name, 'handle' => $stencil->handle,
            'pages' => $form->getFormLayout()->getFormBuilderConfig(),
            'settings' => $form->getSettings()->getFormBuilderConfig(), 'notifications' => [],
        ];

        if ($selection !== 'omitted') {
            $body['templateId'] = $selection === 'default' ? '' : $template->id;
        }

        $request->setBodyParams($body);
        $response = (new StencilsController('stencils', Formie::$plugin))->runAction('save');
        expect($response->data['success'] ?? null)->toBeTrue();
    }, ['method' => 'POST', 'headers' => ['Accept' => 'application/json']]);

    $stored = (new Query())->select('templateId')->from(Table::FORMIE_STENCILS)->where(['id' => $stencil->id])->scalar();
    $expected = $selection === 'default' ? null : $template->id;
    expect($stored === null ? null : (int)$stored)->toBe($expected);
    $loaded = Formie::$plugin->getStencils()->getStencilById($stencil->id);
    expect($loaded->templateId)->toBe($expected);
    $created = Formie::$plugin->getStencils()->createFromStencil($loaded, ['title' => 'Created form', 'handle' => 'created' . bin2hex(random_bytes(5))]);
    expect($created->templateId)->toBe($expected);

    if ($scope === Stencils::SCOPE_PROJECT) {
        expect(Craft::$app->getProjectConfig()->get(Stencils::CONFIG_STENCILS_KEY . '.' . $stencil->uid . '.template'))
            ->toBe($selection === 'default' ? null : $template->uid);
    }
})->with([Stencils::SCOPE_SITE, Stencils::SCOPE_PROJECT])->with(['default', 'custom', 'omitted']);

it('materialises a cleared project stencil template from project config', function (): void {
    [$stencil] = templateClearFixture(Stencils::SCOPE_PROJECT);
    $projectConfig = Craft::$app->getProjectConfig();
    $path = Stencils::CONFIG_STENCILS_KEY . '.' . $stencil->uid;
    $config = $projectConfig->get($path, true);
    $config['template'] = null;
    $projectConfig->set($path, $config);
    $stored = (new Query())->select('templateId')->from(Table::FORMIE_STENCILS)->where(['id' => $stencil->id])->scalar();
    expect($stored)->toBeNull()
        ->and(Formie::$plugin->getStencils()->getStencilById($stencil->id)->templateId)->toBeNull();
});
