<?php

declare(strict_types=1);
namespace Tests\Support;

use Craft;
use craft\elements\Asset;
use craft\fs\Local;
use craft\helpers\Assets;
use craft\models\Volume;
use ReflectionProperty;
use RuntimeException;
use verbb\formie\Formie;

final class UploadTestHelper
{
    public static function resetAssetFolderCaches(): void
    {
        $assets = Craft::$app->getAssets();

        // Simulated requests can delete folders cached by the original app.
        // Craft has no public reset for these request-local folder caches.
        foreach (['_foldersById', '_foldersByUid', '_rootFolders', '_userTempFolders'] as $property) {
            (new ReflectionProperty(\craft\services\Assets::class, $property))->setValue($assets, []);
        }
    }

    public static function ensureUploadVolume(string $handle = 'formieTestUploads', string $name = 'Formie Test Uploads'): Volume
    {
        $fs = self::ensureLocalFilesystem();
        $volumes = Craft::$app->getVolumes();
        $volume = $volumes->getVolumeByHandle($handle);

        if ($volume) {
            if ($volume->fsHandle !== $fs->handle || self::_propagateToAllSites($volume)) {
                $volume->fsHandle = $fs->handle;

                if (!$volumes->saveVolume($volume)) {
                    throw new RuntimeException('Unable to update upload test volume: ' . json_encode($volume->getErrors()));
                }

                $volume = $volumes->getVolumeByHandle($handle) ?? $volume;
            }

            self::setDefaultUploadVolume($volume);

            return $volume;
        }

        $volume = new Volume([
            'handle' => $handle,
            'name' => $name,
            'fsHandle' => $fs->handle,
            'sortOrder' => 1,
        ]);
        self::_propagateToAllSites($volume);

        if (!$volumes->saveVolume($volume)) {
            throw new RuntimeException('Unable to create upload test volume: ' . json_encode($volume->getErrors()));
        }

        $volume = $volumes->getVolumeByHandle($handle) ?? $volume;
        self::setDefaultUploadVolume($volume);

        return $volume;
    }

    /**
     * Craft 5.12 gives a new volume per-site propagation, so an asset saved there only exists in one site. Formie's uploads
     * are staged in Craft's temporary volume, which propagates to every site, so they end up in every site. Seed assets the
     * same way, as volumes upgraded from earlier Craft versions also do.
     */
    private static function _propagateToAllSites(Volume $volume): bool
    {
        if (!enum_exists(\craft\enums\PropagationMethod::class) || !property_exists($volume, 'propagationMethod')
            || $volume->propagationMethod === \craft\enums\PropagationMethod::All) {
            return false;
        }

        $volume->propagationMethod = \craft\enums\PropagationMethod::All;

        return true;
    }

    public static function seedAsset(string $filename, string $contents, ?Volume $volume = null): Asset
    {
        $volume ??= self::ensureUploadVolume();
        $folder = Craft::$app->getAssets()->getRootFolderByVolumeId($volume->id);

        if (!$folder) {
            throw new RuntimeException("Unable to resolve root folder for upload test volume `{$volume->handle}`.");
        }

        $tempPath = Assets::tempFilePath($filename);
        file_put_contents($tempPath, $contents);

        $asset = new Asset();
        $asset->tempFilePath = $tempPath;
        $asset->filename = $filename;
        $asset->newFolderId = $folder->id;
        $asset->setVolumeId($volume->id);
        $asset->avoidFilenameConflicts = true;

        if (!Craft::$app->getElements()->saveElement($asset)) {
            throw new RuntimeException("Unable to create seeded asset `{$filename}`: " . json_encode($asset->getErrors()));
        }

        return $asset;
    }

    public static function seedStagedAsset(\verbb\formie\elements\Form $form, string $fieldUid, string $contentKey, string $filename, string $contents, ?int $submissionId = null): Asset
    {
        $uploads = Formie::$plugin->getFileUploads();
        $folder = $uploads->getStagingFolder();
        $tempPath = Assets::tempFilePath($filename);
        file_put_contents($tempPath, $contents);

        $asset = new Asset();
        $asset->tempFilePath = $tempPath;
        $asset->filename = $filename;
        $asset->newFolderId = $folder->id;
        $asset->setVolumeId($folder->volumeId);
        $asset->avoidFilenameConflicts = true;
        $asset->setScenario(Asset::SCENARIO_CREATE);

        if (!$uploads->saveStagedAsset($asset, $form, $submissionId, $fieldUid, $contentKey)) {
            throw new RuntimeException("Unable to create staged test asset `{$filename}`: " . json_encode($asset->getErrors()));
        }

        return $asset;
    }

    private static function ensureLocalFilesystem(string $handle = 'formieTestUploadsFs', string $name = 'Formie Test Uploads FS'): Local
    {
        $fsService = Craft::$app->getFs();
        $filesystem = $fsService->getFilesystemByHandle($handle);

        if ($filesystem instanceof Local) {
            return $filesystem;
        }

        $basePath = defined('CRAFT_BASE_PATH') ? CRAFT_BASE_PATH : getcwd();
        $uploadsPath = rtrim((string)dirname((string)$basePath), DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR . 'formie-plugin-test-uploads';

        if (!is_dir($uploadsPath) && !mkdir($uploadsPath, 0775, true) && !is_dir($uploadsPath)) {
            throw new RuntimeException("Failed creating uploads directory `{$uploadsPath}`.");
        }

        $filesystem = new Local([
            'name' => $name,
            'handle' => $handle,
            'path' => $uploadsPath,
        ]);

        if (!$fsService->saveFilesystem($filesystem)) {
            throw new RuntimeException('Unable to create upload test filesystem: ' . json_encode($filesystem->getErrors()));
        }

        $saved = $fsService->getFilesystemByHandle($handle);

        if (!$saved instanceof Local) {
            throw new RuntimeException("Upload test filesystem `{$handle}` was created but could not be reloaded.");
        }

        return $saved;
    }

    private static function setDefaultUploadVolume(Volume $volume): void
    {
        Formie::$plugin->getSettings()->fieldDefaults = [
            \verbb\formie\fields\FileUpload::class => [
                'uploadLocationSource' => 'folder:' . $volume->uid,
            ],
        ];
    }
}
