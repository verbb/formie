<?php

declare(strict_types=1);

namespace Tests\Support;

use Craft;
use craft\elements\User;
use craft\services\UserPermissions;
use verbb\formie\elements\Form;
use verbb\formie\elements\SentNotification;
use verbb\formie\elements\Submission;
use verbb\formie\factories\FormFactory;
use verbb\formie\Formie;
use verbb\formie\models\FormGroup;
use Mcp\Schema\Request\CallToolRequest;
use Mcp\Server\RequestContext;
use Mcp\Server\Session\InMemorySessionStore;
use Mcp\Server\Session\Session;

final class McpTestHelper
{
    /**
     * Clears the forms submissions and sent notifications cache by ID. Each test reuses the IDs of the last
     * one's forms, so a cached form would carry the previous test's group into permission checks.
     */
    public static function resetFormCaches(): void
    {
        (new \ReflectionProperty(Submission::class, '_formByIdCache'))->setValue(null, []);
        (new \ReflectionProperty(SentNotification::class, '_formByIdCache'))->setValue(null, []);
    }

    /** Runs a callback as this user inside one of Craft's MCP controllers, as a client's tool call would. */
    public static function as(?User $user, callable $callback, bool $stdio = false): mixed
    {
        $previousController = Craft::$app->controller;
        $previousIdentity = Craft::$app->getUser()->getIdentity();
        Craft::$app->controller = $stdio
            ? new \craft\console\controllers\McpController('mcp', Craft::$app)
            : new \craft\controllers\McpController('mcp', Craft::$app);
        Craft::$app->getUser()->setIdentity($user);

        try {
            return $callback();
        } finally {
            Craft::$app->controller = $previousController;
            Craft::$app->getUser()->setIdentity($previousIdentity);
        }
    }

    public static function context(string $tool, array $arguments = []): RequestContext
    {
        return new RequestContext(new Session(new InMemorySessionStore()), new CallToolRequest($tool, $arguments));
    }

    public static function get(string $class): object
    {
        return Craft::$app->get('mcp')->getCapabilityContainer()->get($class);
    }

    /**
     * Creates a form in a group of its own. Formie always registers group permissions, while a form's own
     * permissions only exist for forms that use them, and Craft drops grants it doesn't recognise.
     */
    public static function form(callable $configure, array $config = []): Form
    {
        $suffix = bin2hex(random_bytes(6));
        $group = new FormGroup(['name' => "MCP Group {$suffix}", 'handle' => "mcpGroup{$suffix}"]);
        expect(Formie::$plugin->getFormGroups()->saveGroup($group))->toBeTrue();

        /* @var FormFactory $factory */
        $factory = $configure(formie()->form(['groupId' => $group->id, ...$config]));

        return $factory->create();
    }

    /** A Formie permission scoped to the group of a form made with form(). */
    public static function grant(Form $form, string $permission): string
    {
        $permissions = Formie::$plugin->getPermissions();

        return $permissions->scopedPermission($permission, $permissions->groupScope($permissions->getFormGroupHandle($form)));
    }

    /** A user with control panel access to Formie and the primary site, plus the given permissions. */
    public static function user(array $permissions = []): User
    {
        $username = 'mcp' . bin2hex(random_bytes(6));
        $user = new User(['username' => $username, 'email' => $username . '@example.test']);
        expect(Craft::$app->getElements()->saveElement($user))->toBeTrue();

        // A fresh service drops permissions cached for earlier users with the same ID.
        Craft::$app->set('userPermissions', new UserPermissions());
        expect(Craft::$app->getUserPermissions()->saveUserPermissions($user->id, ['accessCp', 'accessPlugin-formie', 'editSite:' . Craft::$app->getSites()->getPrimarySite()->uid, ...$permissions]))->toBeTrue();

        return User::find()->id($user->id)->status(null)->one();
    }
}
