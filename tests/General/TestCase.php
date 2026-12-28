<?php

declare(strict_types=1);

namespace Tests\General;

use Craft;
use craft\elements\User;
use craft\services\Sites;
use PHPUnit\Framework\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    private string $templateModeBeforeTest;
    private array $serverBeforeTest;
    private array $generalConfigBeforeTest = [];
    private array $pluginSettingsBeforeTest = [];
    private ?User $identityBeforeTest = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensureCraftBootstrapped();
        $this->templateModeBeforeTest = Craft::$app->getView()->getTemplateMode();
        $this->serverBeforeTest = $_SERVER;
        $this->generalConfigBeforeTest = get_object_vars(Craft::$app->getConfig()->getGeneral());
        $this->pluginSettingsBeforeTest = \verbb\formie\Formie::$plugin->getSettings()->getAttributes();
        $this->identityBeforeTest = Craft::$app->getUser()->getIdentity();
    }

    protected function tearDown(): void
    {
        try {
            $_SERVER = $this->serverBeforeTest;
            Craft::$app->getView()->setTemplateMode($this->templateModeBeforeTest);
            Craft::configure(Craft::$app->getConfig()->getGeneral(), $this->generalConfigBeforeTest);
            \verbb\formie\Formie::$plugin->getSettings()->setAttributes($this->pluginSettingsBeforeTest, false);
            \verbb\formie\Formie::$plugin->getIntegrations()->resetCaptchaCaches();
            \verbb\formie\Formie::$plugin->getRenderCache()->reset();
            Craft::$app->getUser()->setIdentity($this->identityBeforeTest);
            // The sites service keeps the first user's editable sites, which then apply to every later test.
            if (property_exists(Sites::class, '_editableSiteIds')) {
                (new \ReflectionProperty(Sites::class, '_editableSiteIds'))->setValue(Craft::$app->getSites(), null);
            }
            // Craft keeps the first requested site for the whole process, and with it every later CP URL gets `site=`.
            if (property_exists(\craft\helpers\Cp::class, '_requestedSite')) {
                (new \ReflectionProperty(\craft\helpers\Cp::class, '_requestedSite'))->setValue(null, null);
            }
        } finally {
            parent::tearDown();
        }
    }

    protected function ensureCraftBootstrapped(): void
    {
        if (!class_exists(Craft::class) || !Craft::$app) {
            throw new RuntimeException('Craft application must be bootstrapped before running integration tests.');
        }
    }
}
