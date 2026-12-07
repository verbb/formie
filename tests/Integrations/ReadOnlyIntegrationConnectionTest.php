<?php

declare(strict_types=1);

use craft\db\Query;
use craft\elements\User;
use craft\helpers\Json;
use craft\web\TemplateResponseFormatter;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Tests\Support\PermissionTestHelper;
use Tests\Support\WebRequestTestHelper;
use verbb\formie\base\Integration;
use verbb\formie\controllers\IntegrationSettingsController;
use verbb\formie\controllers\IntegrationsController;
use verbb\formie\Formie;
use verbb\formie\helpers\Table;
use verbb\formie\integrations\emailmarketing\Mailchimp;
use verbb\formie\services\Permissions;

// The connection status of an API-key integration is stored in the database, not project config, so it has to be
// checked on each environment, including ones where the project integration itself is read-only.

class ReadOnlyConnectionMailchimp extends Mailchimp
{
    public static array $checkedKeys = [];

    // Answer the account lookup locally and note which key each check ran with.
    protected function createDeliveryHttpHandler(): callable
    {
        self::$checkedKeys[] = $this->apiKey;

        return HandlerStack::create(new MockHandler([new Response(200, [], Json::encode(['account_id' => 'account']))]));
    }
}

beforeEach(function(): void {
    Craft::$app->getConfig()->getGeneral()->allowAdminChanges = true;
    ReadOnlyConnectionMailchimp::$checkedKeys = [];
    $this->readOnlyConnectionIntegration = null;
});

afterEach(function(): void {
    Craft::$app->getConfig()->getGeneral()->allowAdminChanges = true;

    if ($this->readOnlyConnectionIntegration) {
        Formie::$plugin->getIntegrations()->deleteIntegration($this->readOnlyConnectionIntegration);
    }
});

function readOnlyConnectionIntegration(string $class): Mailchimp
{
    $integration = new $class(['name' => 'Newsletter', 'handle' => 'readOnlyConnection' . bin2hex(random_bytes(5)), 'scope' => 'project', 'apiKey' => 'saved-key-us1']);
    expect(Formie::$plugin->getIntegrations()->saveIntegration($integration))->toBeTrue();

    return $integration;
}

function readOnlyConnectionCheck(Mailchimp $integration, bool $allowAdminChanges, array $settings): mixed
{
    $suffix = bin2hex(random_bytes(5));
    $actor = new User(['username' => 'readOnlyConnection' . $suffix, 'email' => 'readOnlyConnection' . $suffix . '@example.test']);
    expect(Craft::$app->getElements()->saveElement($actor))->toBeTrue();
    Craft::$app->set('userPermissions', new \craft\services\UserPermissions());
    expect(Craft::$app->getUserPermissions()->saveUserPermissions($actor->id, PermissionTestHelper::withParents([
        'accessCp', 'accessPlugin-formie', Permissions::PERM_ACCESS_INTEGRATIONS,
    ])))->toBeTrue();

    $projectConfig = Craft::$app->getProjectConfig();

    // The request runs in its own application, with its own general config.
    return WebRequestTestHelper::withWebRequestContext(function($request) use ($actor, $integration, $allowAdminChanges, $settings, $projectConfig) {
        Craft::$app->getConfig()->getGeneral()->allowAdminChanges = $allowAdminChanges;
        Craft::$app->set('projectConfig', $projectConfig);
        $request->setIsCpRequest(true);
        Craft::$app->getUser()->setIdentity(User::find()->id($actor->id)->status(null)->one());
        $request->setBodyParams([
            $request->csrfParam => $request->getCsrfToken(),
            'id' => $integration->id, 'name' => $integration->name, 'handle' => $integration->handle,
            'type' => $integration::class, 'enabled' => true,
            'types' => [$integration::class => $settings],
        ]);

        return (new IntegrationsController('integrations', Formie::$plugin))->runAction('check-connection');
    }, ['method' => 'POST', 'requestUri' => '/admin/actions/formie/integrations/check-connection', 'headers' => ['Accept' => 'application/json']]);
}

function readOnlyConnectionStored(Mailchimp $integration): mixed
{
    $cache = (new Query())->select('cache')->from(Table::FORMIE_INTEGRATIONS)->where(['id' => $integration->id])->scalar();

    return Json::decode((string)$cache)['connection'] ?? null;
}

it('shows the connection row on a read-only API-key integration', function(): void {
    $integration = $this->readOnlyConnectionIntegration = readOnlyConnectionIntegration(Mailchimp::class);

    $html = WebRequestTestHelper::withWebRequestContext(function($request) use ($integration): string {
        Craft::$app->getConfig()->getGeneral()->allowAdminChanges = false;
        $request->setIsCpRequest(true);
        Craft::$app->getUser()->setIdentity(User::find()->admin(true)->one());
        Craft::$app->getView()->registerTwigExtension(new \verbb\base\web\twig\Extension());
        $response = (new IntegrationSettingsController('integration-settings', Formie::$plugin))->actionEditEmailMarketing($integration->id);
        (new TemplateResponseFormatter())->format($response);

        return (string)$response->content;
    });

    expect($html)->toContain('This project integration is read-only in the current environment.')
        ->toContain('action="formie/integrations/check-connection"')
        ->toContain('source-id="' . $integration->id . '"');
});

it('checks a read-only integration with its saved settings and stores the status', function(): void {
    $integration = $this->readOnlyConnectionIntegration = readOnlyConnectionIntegration(ReadOnlyConnectionMailchimp::class);

    $response = readOnlyConnectionCheck($integration, false, ['apiKey' => 'posted-key-us1']);

    expect($response->data['success'] ?? null)->toBeTrue()
        ->and(ReadOnlyConnectionMailchimp::$checkedKeys)->toBe(['saved-key-us1'])
        ->and(readOnlyConnectionStored($integration))->toBe(Integration::CONNECT_SUCCESS)
        ->and(Formie::$plugin->getIntegrations()->getIntegrationById($integration->id)->apiKey)->toBe('saved-key-us1');
});

it('still checks unsaved settings on an editable integration', function(): void {
    $integration = $this->readOnlyConnectionIntegration = readOnlyConnectionIntegration(ReadOnlyConnectionMailchimp::class);

    $response = readOnlyConnectionCheck($integration, true, ['apiKey' => 'posted-key-us1']);

    expect($response->data['success'] ?? null)->toBeTrue()
        ->and(ReadOnlyConnectionMailchimp::$checkedKeys)->toBe(['posted-key-us1']);
});
