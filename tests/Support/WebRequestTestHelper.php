<?php

declare(strict_types=1);

namespace Tests\Support;

use Craft;
use craft\console\Application as ConsoleApplication;
use craft\errors\GqlException;
use craft\i18n\PhpMessageSource;
use craft\helpers\ArrayHelper;
use craft\services\Config;
use craft\web\Application;
use verbb\formie\Formie;
use verbb\formie\web\twig\Extension as FormieTwigExtension;

final class WebRequestTestHelper
{
    public static function withWebRequestContext(callable $callback, array $options = []): mixed
    {
        $originalApp = Craft::$app;
        $originalPlugin = Formie::$plugin ?? null;
        $originalRequestMethod = $_SERVER['REQUEST_METHOD'] ?? null;
        $originalServerName = $_SERVER['SERVER_NAME'] ?? null;
        $originalHttpHost = $_SERVER['HTTP_HOST'] ?? null;
        $originalHttps = $_SERVER['HTTPS'] ?? null;
        $originalRequestUri = $_SERVER['REQUEST_URI'] ?? null;
        $originalRemoteAddr = $_SERVER['REMOTE_ADDR'] ?? null;
        $originalCookies = $_COOKIE;
        // Craft's application listeners capture each simulated app. Restore the
        // process-wide registry so completed requests do not stay alive all suite.
        $eventProperties = [
            new \ReflectionProperty(\yii\base\Event::class, '_events'),
            new \ReflectionProperty(\yii\base\Event::class, '_eventWildcards'),
        ];
        $originalEvents = array_map(static fn(\ReflectionProperty $property) => $property->getValue(), $eventProperties);
        $gcRan = false;
        \yii\base\Event::on(\craft\services\Gc::class, \craft\services\Gc::EVENT_RUN, static function() use (&$gcRan): void {
            $gcRan = true;
        });

        $_SERVER['REQUEST_METHOD'] = strtoupper((string)($options['method'] ?? 'GET'));
        $_SERVER['SERVER_NAME'] = (string)($options['serverName'] ?? 'craft.example.test');
        $_SERVER['HTTP_HOST'] = (string)($options['httpHost'] ?? $_SERVER['SERVER_NAME']);
        $_SERVER['HTTPS'] = (string)($options['https'] ?? 'on');
        $_SERVER['REQUEST_URI'] = (string)($options['requestUri'] ?? '/actions/formie');
        $_SERVER['REMOTE_ADDR'] = (string)($options['remoteAddr'] ?? '127.0.0.1');

        try {
            // Finish console writes while their owning mutex is still current.
            // Shared ProjectConfig instances resolve their lock through Craft::$app.
            $originalApp->getProjectConfig()->flush();
            // flush() only releases the lock when changes are pending. A shared instance
            // would otherwise release it through the web app's mutex, which does not own
            // it, and strand the console mutex for every later project config write.
            (new \ReflectionMethod(\craft\services\ProjectConfig::class, '_releaseLock'))->invoke($originalApp->getProjectConfig());
            /** @var Application $app */
            $app = self::createWebApplication($originalApp);
            $app->edition = $originalApp->edition;
            self::mirrorFormiePluginState($originalApp, $app);
            Formie::$plugin = $originalPlugin;
            self::registerFormieTranslations($app, $originalPlugin?->getBasePath());
            // Mirrored plugin state skips Formie::init(), so Twig tags like fieldtag
            // are missing on the fresh web View until we register them explicitly.
            $app->getView()->registerTwigExtension(new FormieTwigExtension());

            $request = $app->getRequest();
            $request->setIsConsoleRequest(false);
            $response = $app->getResponse();
            $session = $app->getSession();

            $request->setQueryParams((array)($options['queryParams'] ?? []));
            $request->setBodyParams((array)($options['bodyParams'] ?? []));
            $request->setHostInfo((string)($options['hostInfo'] ?? 'https://craft.example.test'));

            foreach ((array)($options['headers'] ?? []) as $name => $value) {
                $request->getHeaders()->set((string)$name, (string)$value);
            }

            // `session => false` is a visitor who sends no session cookie, so nothing opens one unless the code does.
            if (($options['session'] ?? true) === false) {
                unset($_COOKIE[$session->getName()]);
            } else {
                $session->open();
            }

            \craft\helpers\Session::reset();

            $originalCraftApp = Craft::$app;
            Craft::$app = $app;

            try {
                return $callback($request, $response, $session);
            } finally {
                try {
                    // Simulated requests do not dispatch Craft's after-request event.
                    // Flush before changing apps or closing request-owned DB locks,
                    // including when an assertion or controller throws.
                    $app->getProjectConfig()->flush();
                } finally {
                    Craft::$app = $originalCraftApp;
                }
            }
        } finally {
            if (isset($session) && $session->getIsActive()) {
                $session->destroy();
                $session->close();
            }

            if (isset($app)) {
                // Some controller tests reuse the console app's project config and
                // listeners. Keep its cached version in step with that shared state.
                if ($app->getProjectConfig() === $originalApp->getProjectConfig()) {
                    $originalApp->getInfo()->configVersion = $app->getInfo()->configVersion;
                }

                $app->getErrorHandler()->unregister();
                // Craft holds lock releases until the shared connection's transaction
                // ends or the request finishes. Simulated requests never finish, so a
                // later rollback reopened db2 to release them, and each request's
                // connection stayed open until shutdown.
                $mutex = $app->getComponents(false)['mutex'] ?? null;
                if ($mutex instanceof \craft\mutex\Mutex && $mutex !== ($originalApp->getComponents(false)['mutex'] ?? null)) {
                    $mutex->releaseQueuedLocks();
                }

                // Craft uses db2 for database locks. Retained web application
                // listeners must not keep either request-owned connection open.
                $originalComponents = $originalApp->getComponents(false);
                foreach ($app->getComponents(false) as $id => $component) {
                    if ($component instanceof \yii\db\Connection && $component !== ($originalComponents[$id] ?? null)) {
                        $component->close();
                    }
                }
            }

            Craft::$app = $originalApp;

            if (isset($app) && $app->has('gql', true) && $originalApp->has('gql', true)) {
                self::resetGraphqlTypes($originalApp);
            }

            // GC in the simulated app can delete empty folders still cached by
            // the original app, which survives across the remaining test cases.
            if ($gcRan && $originalApp->has('assets', true)) {
                UploadTestHelper::resetAssetFolderCaches();
            }

            foreach ($eventProperties as $index => $property) {
                $property->setValue(null, $originalEvents[$index]);
            }
            \craft\helpers\Session::reset();
            $_COOKIE = $originalCookies;
            Formie::$plugin = $originalPlugin;
            $originalApp->getErrorHandler()->register();

            if ($originalRequestMethod === null) {
                unset($_SERVER['REQUEST_METHOD']);
            } else {
                $_SERVER['REQUEST_METHOD'] = $originalRequestMethod;
            }

            if ($originalServerName === null) {
                unset($_SERVER['SERVER_NAME']);
            } else {
                $_SERVER['SERVER_NAME'] = $originalServerName;
            }

            if ($originalHttpHost === null) {
                unset($_SERVER['HTTP_HOST']);
            } else {
                $_SERVER['HTTP_HOST'] = $originalHttpHost;
            }

            if ($originalHttps === null) {
                unset($_SERVER['HTTPS']);
            } else {
                $_SERVER['HTTPS'] = $originalHttps;
            }

            if ($originalRequestUri === null) {
                unset($_SERVER['REQUEST_URI']);
            } else {
                $_SERVER['REQUEST_URI'] = $originalRequestUri;
            }

            if ($originalRemoteAddr === null) {
                unset($_SERVER['REMOTE_ADDR']);
            } else {
                $_SERVER['REMOTE_ADDR'] = $originalRemoteAddr;
            }
        }
    }

    /**
     * GraphQL types are registered for the whole process, but each app keeps its own definitions built from them.
     * A request that flushes the types leaves the original app mixing its old definitions with new types.
     */
    private static function resetGraphqlTypes(ConsoleApplication $app): void
    {
        $gql = $app->getGql();

        try {
            $schema = $gql->getActiveSchema();
        } catch (GqlException) {
            $schema = null;
        }

        $gql->flushCaches();
        $gql->setActiveSchema($schema);
    }

    private static function createWebApplication(ConsoleApplication $originalApp): Application
    {
        $originalConfig = $originalApp->getConfig();
        $configService = new Config();
        $configService->appType = 'web';
        $configService->env = $originalConfig->env;
        $configService->configDir = $originalConfig->configDir;
        $configService->appDefaultsDir = $originalConfig->appDefaultsDir;

        $config = ArrayHelper::merge(
            [
                'vendorPath' => CRAFT_VENDOR_PATH,
                'env' => $configService->env,
                'components' => [
                    'config' => $configService,
                ],
            ],
            require CRAFT_VENDOR_PATH . '/craftcms/cms/src/config/app.php',
            require CRAFT_VENDOR_PATH . '/craftcms/cms/src/config/app.web.php',
        );

        $localConfig = ArrayHelper::merge(
            $configService->getConfigFromFile('app'),
            $configService->getConfigFromFile('app.web'),
        );

        $config = ArrayHelper::merge($config, $localConfig);

        if (function_exists('craft_modify_app_config')) {
            craft_modify_app_config($config, 'web');
        }

        // Simulated requests belong to the same isolated test application. Reuse
        // its connection instead of retaining one PDO connection per web app.
        $config['components']['db'] = $originalApp->getDb();
        // Application initialization can load plugins before state is mirrored below.
        // Reuse their initialized registry so global listeners are not registered again.
        $config['components']['plugins'] = clone $originalApp->getPlugins();
        // Mirrored plugins skip initialization. Their translations must already
        // exist when startup listeners and garbage collection load plugin models.
        $config['components']['i18n'] = clone $originalApp->getI18n();
        foreach ($originalApp->getPlugins()->getAllPlugins() as $handle => $plugin) {
            $config['modules'][$handle] = $plugin;
            $config['loadedModules'][get_class($plugin)] = $plugin;
        }

        return Craft::createObject($config);
    }

    private static function mirrorFormiePluginState(ConsoleApplication $sourceApp, Application $targetApp): void
    {
        $sourcePlugins = $sourceApp->getPlugins();

        if (!$sourcePlugins->isPluginEnabled('formie') || !$sourcePlugins->getPlugin('formie')) {
            return;
        }

        $targetPlugins = $targetApp->getPlugins();
        $sourceReflection = new \ReflectionClass($sourcePlugins);
        $targetReflection = new \ReflectionClass($targetPlugins);

        foreach (['_plugins', '_storedPluginInfo'] as $propertyName) {
            if (!$sourceReflection->hasProperty($propertyName) || !$targetReflection->hasProperty($propertyName)) {
                continue;
            }

            $sourceProperty = $sourceReflection->getProperty($propertyName);
            $sourceProperty->setAccessible(true);
            $value = $sourceProperty->getValue($sourcePlugins);

            $targetProperty = $targetReflection->getProperty($propertyName);
            $targetProperty->setAccessible(true);
            $targetProperty->setValue($targetPlugins, $value);
        }

        foreach (['_pluginsLoaded' => true, '_loadingPlugins' => false] as $propertyName => $value) {
            if (!$targetReflection->hasProperty($propertyName)) {
                continue;
            }

            $targetProperty = $targetReflection->getProperty($propertyName);
            $targetProperty->setAccessible(true);
            $targetProperty->setValue($targetPlugins, $value);
        }
    }

    private static function registerFormieTranslations(Application $app, ?string $pluginBasePath): void
    {
        if (!$pluginBasePath) {
            return;
        }

        $app->getI18n()->translations['formie'] = [
            'class' => PhpMessageSource::class,
            'sourceLanguage' => 'en-US',
            'basePath' => $pluginBasePath . DIRECTORY_SEPARATOR . 'translations',
            'forceTranslation' => true,
            'allowOverrides' => true,
        ];
    }
}
