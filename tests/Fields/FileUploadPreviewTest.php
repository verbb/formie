<?php

use craft\base\FsInterface;
use craft\fs\Local;
use craft\fs\Temp;
use craft\models\VolumeFolder;
use Tests\Support\UploadTestHelper;
use Tests\Support\WebRequestTestHelper;
use verbb\formie\controllers\FileUploadController;
use verbb\formie\Formie;
use verbb\formie\helpers\Table;
use verbb\formie\helpers\UploadAccess;
use yii\web\NotFoundHttpException;

it('serves upload bytes through a purpose-bound private preview response', function (string $filename, string $contents): void {
    WebRequestTestHelper::withWebRequestContext(function ($request) use ($filename, $contents): void {
        Craft::$app->getConfig()->getGeneral()->extraAllowedFileExtensions(['html', 'svg', 'xml']);
        UploadTestHelper::ensureUploadVolume();
        $form = formie()->form()->fileUploadField('document', ['restrictFiles' => false])->create();
        $asset = UploadTestHelper::seedAsset($filename, $contents);
        $storedContents = file_get_contents($asset->getCopyOfFile());
        $uploads = Formie::$plugin->getFileUploads();
        $uploads->trackSubmissionAsset($asset, (int)$form->id, null, $form->getFieldByHandle('document')->uid, $form, 'document');
        $token = UploadAccess::issueToken((int)$asset->id, (int)$form->id, $form->getFieldByHandle('document')->uid);
        $url = UploadAccess::viewUrl($token);
        parse_str(parse_url($url, PHP_URL_QUERY), $query);
        expect($url)->toContain('formie/file-upload/view')->and($query['uploadToken'])->toBe($token);
        $request->setQueryParams($query);
        $response = (new FileUploadController('file-upload', Craft::$app))->actionView();
        [$stream] = $response->stream;
        try {
            rewind($stream);
            expect(stream_get_contents($stream))->toBe($storedContents)
                ->and($response->headers->get('Cache-Control'))->toBe('private, no-store, max-age=0')
                ->and($response->headers->get('Referrer-Policy'))->toBe('no-referrer')
                ->and($response->headers->get('X-Content-Type-Options'))->toBe('nosniff')
                ->and($response->headers->get('Content-Security-Policy'))->toBe("default-src 'none'; sandbox")
                ->and($response->headers->get('Content-Type'))->toBe('application/octet-stream')
                ->and($response->headers->get('Content-Disposition'))->toStartWith('attachment;');
        } finally {
            fclose($stream);
            $response->stream = null;
        }
    });
})->with([
    ['private-preview.txt', 'private preview bytes'],
    ['private-preview.html', '<!DOCTYPE html><title>Private upload</title>'],
    ['private-preview.svg', '<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"></svg>'],
    ['private-preview.xml', '<?xml version="1.0"?><document/>'],
]);

it('requires a currently valid view capability to preview a file', function (string $purpose, bool $expired): void {
    WebRequestTestHelper::withWebRequestContext(function ($request) use ($purpose, $expired): void {
        UploadTestHelper::ensureUploadVolume();
        $form = formie()->form()->fileUploadField('document')->create();
        $asset = UploadTestHelper::seedAsset('preview-capability.txt', 'preview');
        Formie::$plugin->getFileUploads()->trackSubmissionAsset($asset, (int)$form->id, null, $form->getFieldByHandle('document')->uid, $form, 'document');
        $token = UploadAccess::issueToken((int)$asset->id, (int)$form->id, $form->getFieldByHandle('document')->uid, $purpose);
        if ($expired) {
            Craft::$app->getDb()->createCommand()->update(Table::FORMIE_PENDING_UPLOADS, ['expiresAt' => time() - 1], ['assetId' => $asset->id])->execute();
        }
        $request->setQueryParams(['uploadToken' => $token]);
        expect(fn() => (new FileUploadController('file-upload', Craft::$app))->actionView())->toThrow(NotFoundHttpException::class);
    });
})->with([['attach', false], ['delete', false], ['view', true]]);

it('refuses to stage files in a temporary filesystem that exposes public URLs', function (): void {
    $assets = Craft::$app->getAssets();
    Craft::$app->set('assets', new class extends \craft\services\Assets {
        public function getTempAssetUploadFs(): FsInterface
        {
            return new Local(['hasUrls' => true, 'url' => 'https://assets.example.test/', 'path' => '/unused']);
        }
    });
    try {
        expect(fn() => Formie::$plugin->getFileUploads()->getStagingFolder())
            ->toThrow(RuntimeException::class, 'private temporary asset filesystem');
    } finally {
        Craft::$app->set('assets', $assets);
    }
});

it('stages files in a private temporary filesystem that still reports a root URL', function (): void {
    // Craft Cloud's temporary filesystem leaves `hasUrls` off, but its getRootUrl() always returns a CDN URL.
    WebRequestTestHelper::withWebRequestContext(function (): void {
        $assets = Craft::$app->getAssets();
        Craft::$app->set('assets', new class extends \craft\services\Assets {
            private ?FsInterface $tempFs = null;

            public function getTempAssetUploadFs(): FsInterface
            {
                return $this->tempFs ??= new class extends Temp {
                    public function getRootUrl(): ?string
                    {
                        return 'https://cdn.example.test/tmp/';
                    }
                };
            }
        });
        try {
            $folder = Formie::$plugin->getFileUploads()->getStagingFolder();
            expect($folder)->toBeInstanceOf(VolumeFolder::class)
                ->and($folder->volumeId)->toBeNull();
        } finally {
            Craft::$app->set('assets', $assets);
        }
    });
});

it('returns a capability URL when hydrating a staged upload', function (): void {
    WebRequestTestHelper::withWebRequestContext(function ($request): void {
        UploadTestHelper::ensureUploadVolume();
        $form = formie()->form()->fileUploadField('document')->create();
        $asset = UploadTestHelper::seedAsset('preview-hydration.txt', 'preview');
        $field = $form->getFieldByHandle('document');
        Formie::$plugin->getFileUploads()->trackSubmissionAsset($asset, (int)$form->id, null, $field->uid, $form, 'document');
        $token = UploadAccess::issueToken((int)$asset->id, (int)$form->id, $field->uid);
        $request->setBodyParams(['handle' => $form->handle, 'fieldHandle' => 'document', 'assetIds' => [$asset->id], 'uploadTokens' => [$asset->id => $token]]);
        $response = (new FileUploadController('file-upload', Craft::$app))->actionHydrate();
        expect($response->data['assets'][0]['url'])->toBe(UploadAccess::viewUrl($token));
    }, ['method' => 'POST', 'headers' => ['Accept' => 'application/json']]);
});
