<?php

declare(strict_types=1);

use craft\elements\User;
use craft\web\Response;
use Tests\Support\WebRequestTestHelper;
use verbb\formie\controllers\FormsController;
use verbb\formie\controllers\StencilsController;
use verbb\formie\elements\Form;
use verbb\formie\Formie;
use verbb\formie\models\Stencil;
use verbb\formie\models\StencilData;
use verbb\formie\services\Stencils;

/**
 * Runs a CP action as an admin with `allowAdminChanges` set for the request.
 */
function stencilProjectCopyRun(string $controller, string $action, array $body, bool $allowAdminChanges = true): Response
{
    $projectConfig = Craft::$app->getProjectConfig();
    $mutex = Craft::$app->getMutex();
    $response = null;

    WebRequestTestHelper::withWebRequestContext(function ($request) use ($controller, $action, $body, $allowAdminChanges, $projectConfig, $mutex, &$response): void {
        Craft::$app->set('projectConfig', $projectConfig);
        Craft::$app->set('mutex', $mutex);
        $general = Craft::$app->getConfig()->getGeneral();
        $original = $general->allowAdminChanges;
        $general->allowAdminChanges = $allowAdminChanges;

        try {
            Craft::$app->getUser()->setIdentity(User::find()->admin(true)->one());
            $request->setIsCpRequest(true);
            $request->setBodyParams([$request->csrfParam => $request->getCsrfToken(), ...$body]);
            $instance = $controller === 'forms'
                ? new FormsController('forms', Formie::$plugin)
                : new StencilsController('stencils', Formie::$plugin);
            $response = $instance->runAction($action);
        } finally {
            $general->allowAdminChanges = $original;
        }
    }, ['method' => 'POST', 'headers' => ['Accept' => 'application/json']]);

    return $response;
}

function stencilProjectCopyConfig(Stencil $stencil): ?array
{
    return Craft::$app->getProjectConfig()->get(Stencils::CONFIG_STENCILS_KEY . '.' . $stencil->uid);
}

function stencilProjectCopySiteStencil(): Stencil
{
    $form = formie()->form(['title' => 'Instance source'])->singleLineTextField('email')->create();
    $stencil = new Stencil([
        'name' => 'Instance stencil',
        'handle' => 'instanceStencil' . bin2hex(random_bytes(5)),
        'scope' => Stencils::SCOPE_SITE,
    ]);
    $stencil->data = new StencilData();
    $stencil->data->populateFormData($form);
    expect(Formie::$plugin->getStencils()->saveStencil($stencil))->toBeTrue()
        ->and(stencilProjectCopyConfig($stencil))->toBeNull();

    return $stencil;
}

function stencilProjectCopyBuilderBody(Stencil $stencil): array
{
    $form = new Form();
    $stencil->applyStencilToForm($form);

    return [
        'stencilId' => $stencil->id,
        'title' => $stencil->name,
        'handle' => $stencil->handle,
        'pages' => $form->getFormLayout()->getFormBuilderConfig(),
        'settings' => $form->getSettings()->getFormBuilderConfig(),
        'notifications' => [],
    ];
}

it('saves a form as a project stencil when the project type is chosen', function (?string $scope): void {
    $form = formie()->form(['title' => 'Project source'])->singleLineTextField('email')->create();
    $handle = 'savedProjectStencil' . bin2hex(random_bytes(5));
    $body = ['id' => $form->id, 'siteId' => $form->siteId, 'title' => 'Saved stencil', 'handle' => $handle];

    if ($scope !== null) {
        $body['scope'] = $scope;
    }

    $response = stencilProjectCopyRun('forms', 'save-as-stencil', $body);
    expect($response->data['success'] ?? null)->toBeTrue();

    $stencil = Formie::$plugin->getStencils()->getStencilByHandle($handle);
    $expectedScope = $scope === Stencils::SCOPE_PROJECT ? Stencils::SCOPE_PROJECT : Stencils::SCOPE_SITE;
    expect($stencil)->not->toBeNull()
        ->and($stencil->scope)->toBe($expectedScope);

    $config = stencilProjectCopyConfig($stencil);

    if ($expectedScope === Stencils::SCOPE_PROJECT) {
        expect($config['handle'] ?? null)->toBe($handle)
            ->and($config['data']['pages'] ?? [])->not->toBeEmpty();
    } else {
        expect($config)->toBeNull();
    }
})->with([
    'project' => [Stencils::SCOPE_PROJECT],
    'instance' => [Stencils::SCOPE_SITE],
    'not given' => [null],
]);

it('refuses a project stencil from a form when admin changes are disabled', function (): void {
    $form = formie()->form(['title' => 'Locked source'])->singleLineTextField('email')->create();
    $handle = 'lockedProjectStencil' . bin2hex(random_bytes(5));

    $response = stencilProjectCopyRun('forms', 'save-as-stencil', [
        'id' => $form->id,
        'siteId' => $form->siteId,
        'title' => 'Locked stencil',
        'handle' => $handle,
        'scope' => Stencils::SCOPE_PROJECT,
    ], allowAdminChanges: false);

    expect($response->data['success'] ?? null)->toBeFalse()
        ->and(Formie::$plugin->getStencils()->getStencilByHandle($handle))->toBeNull();
});

it('copies an instance stencil to a new project stencil', function (): void {
    $source = stencilProjectCopySiteStencil();

    $response = stencilProjectCopyRun('stencils', 'save', [
        ...stencilProjectCopyBuilderBody($source),
        'duplicateStencil' => true,
        'duplicateToProject' => true,
    ]);
    expect($response->data['success'] ?? null)->toBeTrue();

    $copies = array_values(array_filter(
        Formie::$plugin->getStencils()->getAllStencils(),
        fn(Stencil $stencil) => $stencil->id !== $source->id && str_starts_with($stencil->handle, $source->handle),
    ));
    expect($copies)->toHaveCount(1);

    $copy = $copies[0];
    $config = stencilProjectCopyConfig($copy);
    expect($copy->scope)->toBe(Stencils::SCOPE_PROJECT)
        ->and($copy->handle)->not->toBe($source->handle)
        ->and($config['handle'] ?? null)->toBe($copy->handle)
        ->and($config['data']['pages'] ?? [])->not->toBeEmpty()
        ->and($response->data['redirect'] ?? '')->toEndWith('formie/stencils/edit/' . $copy->id);

    $original = Formie::$plugin->getStencils()->getStencilById($source->id);
    expect($original->scope)->toBe(Stencils::SCOPE_SITE)
        ->and($original->handle)->toBe($source->handle)
        ->and(stencilProjectCopyConfig($original))->toBeNull();
});

it('refuses to copy an instance stencil to project config when admin changes are disabled', function (): void {
    $source = stencilProjectCopySiteStencil();
    $before = count(Formie::$plugin->getStencils()->getAllStencils());

    $response = stencilProjectCopyRun('stencils', 'save', [
        ...stencilProjectCopyBuilderBody($source),
        'duplicateStencil' => true,
        'duplicateToProject' => true,
    ], allowAdminChanges: false);

    expect($response->data['success'] ?? null)->not->toBeTrue()
        ->and($response->data['errors'] ?? [])->not->toBeEmpty()
        ->and(Formie::$plugin->getStencils()->getAllStencils())->toHaveCount($before);
});

it('offers the project copy only for instance stencils when admin changes are allowed', function (string $scope, bool $allowAdminChanges, bool $offered): void {
    $stencil = new Stencil([
        'name' => 'Offer stencil',
        'handle' => 'offerStencil' . bin2hex(random_bytes(5)),
        'scope' => $scope,
        'data' => new StencilData(),
    ]);
    expect(Formie::$plugin->getStencils()->saveStencil($stencil))->toBeTrue();

    $general = Craft::$app->getConfig()->getGeneral();
    $original = $general->allowAdminChanges;
    $general->allowAdminChanges = $allowAdminChanges;

    try {
        $method = new ReflectionMethod(StencilsController::class, '_getStencilBuilderVariables');
        $variables = $method->invoke(new StencilsController('stencils', Formie::$plugin), $stencil);
    } finally {
        $general->allowAdminChanges = $original;
    }

    expect($variables['saveProjectCopyRequestData'] ?? null)->toBe($offered ? ['duplicateStencil' => true, 'duplicateToProject' => true] : null);
})->with([
    'instance, admin changes on' => [Stencils::SCOPE_SITE, true, true],
    'instance, admin changes off' => [Stencils::SCOPE_SITE, false, false],
    'project, admin changes on' => [Stencils::SCOPE_PROJECT, true, false],
]);
