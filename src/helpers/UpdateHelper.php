<?php
namespace verbb\formie\helpers;

use craft\events\UpdateReleaseEvent;
use craft\models\UpdateRelease;

/**
 * Craft offers Formie 4 releases as updates to Formie 3 installs, and flags the site with a critical update when any of
 * them is marked critical. Formie 3 gets the same security fixes, so this unflags a Formie 4 release once the installed
 * Formie 3 version already has its fix.
 */
class UpdateHelper
{
    // Static Methods
    // =========================================================================

    public static function handleIsCriticalRelease(UpdateReleaseEvent $event, string $installedVersion): void
    {
        if ($event->update->packageName !== 'verbb/formie') {
            return;
        }

        $release = $event->sender;

        if ($release instanceof UpdateRelease && self::hasBackportedFix($release->version, $installedVersion)) {
            $event->handled = true;
        }
    }

    public static function hasBackportedFix(string $releaseVersion, string $installedVersion): bool
    {
        $backportVersion = self::BACKPORTED_CRITICAL_RELEASES[$releaseVersion] ?? null;

        // A critical release missing from the list stays critical, so forgetting to add one never hides a warning.
        if ($backportVersion === null) {
            return false;
        }

        return version_compare($installedVersion, $backportVersion, '>=');
    }


    // Constants
    // =========================================================================

    // Each Formie 4 release marked `[CRITICAL]`, with the Formie 3 release that has the same fix. Add new ones here when
    // a Formie 4 critical fix is backported.
    private const BACKPORTED_CRITICAL_RELEASES = [
        '4.2.0' => '3.2.0',
    ];
}
