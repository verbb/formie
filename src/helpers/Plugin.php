<?php
namespace verbb\formie\helpers;

use verbb\formie\Formie;
use verbb\formie\web\assets\cp\CpReactAsset;
use verbb\formie\web\assets\cp\DefaultsAsset;
use verbb\formie\web\assets\cp\FieldPaletteAsset;
use verbb\formie\web\assets\cp\FormGroupSettingsAsset;
use verbb\formie\web\assets\cp\FormsIndexAsset;
use verbb\formie\web\assets\cp\PluginSettingsAsset;
use verbb\formie\web\assets\cp\ReportsAsset;
use verbb\formie\web\assets\cp\SentNotificationsAsset;
use verbb\formie\web\assets\cp\WidgetsAsset;
use verbb\formie\web\assets\cp\WidgetsVendorAsset;

use Craft;
use craft\helpers\Json;
use craft\web\View;

use verbb\base\helpers\Plugin as BasePlugin;

class Plugin extends BasePlugin
{
    // Static Properties
    // =========================================================================

    private static ?View $_translationsView = null;


    // Static Methods
    // =========================================================================

    public static function registerCpFormBuilderAssets(): void
    {
        self::registerCpAsset('src/form-builder/formie-form-builder.js');
    }

    public static function registerCpNewFormAssets(): void
    {
        self::registerCpAsset('src/new-form/formie-new-form.js');
    }

    public static function registerCpDefaultsAssets(): void
    {
        self::registerCpAsset('src/defaults/formie-defaults.js', CpReactAsset::class, DefaultsAsset::class);
    }

    public static function registerCpFieldPaletteAssets(): void
    {
        self::registerCpAsset('src/field-palette/formie-field-palette.js', CpReactAsset::class, FieldPaletteAsset::class);
    }

    public static function registerCpFormGroupSettingsAssets(): void
    {
        self::registerCpAsset('src/form-group-settings/formie-form-group-settings.js', CpReactAsset::class, FormGroupSettingsAsset::class);
    }

    public static function registerCpStencilNewAssets(): void
    {
        self::registerCpNewFormAssets();
    }

    public static function registerCpStencilEditAssets(): void
    {
        self::registerCpFormBuilderAssets();
    }

    public static function registerCpIntegrationConnectAssets(): void
    {
        self::registerCpAsset('src/integration-connect/formie-integration-connect.js');
    }

    public static function registerCpPluginSettingsAssets(): void
    {
        self::registerCpAsset('src/plugin-settings/js/formie-plugin-settings.js', CpReactAsset::class, PluginSettingsAsset::class);
    }

    public static function registerCpFormsIndexAssets(): void
    {
        self::registerCpAsset('src/forms/js/formie-forms-index.js', CpReactAsset::class, FormsIndexAsset::class);
    }

    public static function registerCpSubmissionsAssets(): void
    {
        // The manifest includes shared Plugin Kit CSS extracted from this entry.
        // The fixed-path bundle only registers the submissions stylesheet.
        self::registerCpAsset('src/submissions/js/formie-submissions.js');
    }

    public static function registerCpReportsAssets(): void
    {
        self::registerCpAsset('src/reports/formie-reports.js', CpReactAsset::class, ReportsAsset::class);
    }

    public static function registerCpSentNotificationsAssets(): void
    {
        self::registerCpAsset('src/sent-notifications/js/formie-sent-notifications.js', CpReactAsset::class, SentNotificationsAsset::class);
    }

    public static function registerCpWidgetsAssets(): void
    {
        self::registerCpAsset('src/widgets/js/formie-widgets.js', WidgetsVendorAsset::class, WidgetsAsset::class);
    }

    public static function registerCpEmptyStatesAssets(): void
    {
        // Like Submissions, this loads from the manifest so the shared Plugin Kit chunk and its CSS come with it.
        self::registerCpAsset('src/empty-states/formie-empty-states.js');
    }

    // The control panel scripts translate with Craft.t('formie', …), which only finds messages registered on the page.
    // The CP build lists the messages the scripts use in dist/messages.json. Craft only outputs those that the
    // control panel's language translates.
    public static function registerCpTranslations(): void
    {
        $view = Craft::$app->getView();

        if (self::$_translationsView === $view) {
            return;
        }

        self::$_translationsView = $view;
        $file = Craft::getAlias('@verbb/formie/web/assets/cp/dist/messages.json');
        $messages = is_file($file) ? Json::decodeIfJson((string)file_get_contents($file)) : null;

        if (is_array($messages)) {
            $view->registerTranslations('formie', array_values(array_filter($messages, 'is_string')));
        }
    }

    public static function registerCpAsset(string $path, string|array $devDepends = CpReactAsset::class, ?string $productionBundleClass = null): void
    {
        self::registerCpTranslations();

        $viteService = Formie::$plugin->getCpAssets();

        if (!$viteService->devServerRunning() && $productionBundleClass) {
            Craft::$app->getView()->registerAssetBundle($productionBundleClass);

            return;
        }

        $depends = is_array($devDepends) ? $devDepends : [$devDepends];

        $scriptOptions = [
            'depends' => $depends,
            'onload' => '',
        ];

        $styleOptions = [
            'depends' => $depends,
        ];

        // React app entry — importing components registers kit custom elements.
        $viteService->register($path, false, $scriptOptions, $styleOptions);

        // Provide nice build errors - only in dev
        if ($viteService->devServerRunning()) {
            $viteService->register('@vite/client', false);
        }
    }
}
