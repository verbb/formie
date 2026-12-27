<?php

declare(strict_types=1);

beforeEach(fn() => \Tests\Support\UploadTestHelper::ensureUploadVolume());

use verbb\formie\fields\FileUpload;
use verbb\formie\Formie;
use verbb\formie\helpers\FieldBuilderPolicy;
use verbb\formie\models\BrowserModule;
use verbb\formie\theme\context\RenderContext;

it('registers the file-upload module for simple display type', function (): void {
    $form = formie()
        ->form(['title' => 'Simple File Upload'])
        ->fileUploadField('attachments', [
            'displayType' => 'fileInput',
        ])
        ->create();

    $modules = Formie::$plugin->getBrowserModuleManifestBuilder()->buildForSurface($form, BrowserModule::SURFACE_SERVER_RENDERED)->toArray()['entries'];
    $moduleIds = array_map(static fn(array $module): string => (string)($module['moduleId'] ?? ''), $modules);

    expect($moduleIds)->toContain('formie:file-upload')
        ->and($moduleIds)->not->toContain('formie:upload-manager');
});

it('registers the upload-manager module for advanced display type', function (): void {
    $form = formie()
        ->form(['title' => 'Advanced File Upload'])
        ->fileUploadField('attachments', [
            'displayType' => 'uploadManager',
        ])
        ->create();

    $modules = Formie::$plugin->getBrowserModuleManifestBuilder()->buildForSurface($form, BrowserModule::SURFACE_SERVER_RENDERED)->toArray()['entries'];
    $uploadManagerModule = current(array_filter($modules, static fn(array $module): bool => ($module['moduleId'] ?? null) === 'formie:upload-manager')) ?: null;

    expect($uploadManagerModule)->not->toBeNull()
        ->and($uploadManagerModule['config']['uploadEndpoint'] ?? null)->toContain('formie/file-upload/upload')
        ->and($uploadManagerModule['config']['deleteEndpoint'] ?? null)->toContain('formie/file-upload/delete')
        ->and($uploadManagerModule['config']['hydrateEndpoint'] ?? null)->toContain('formie/file-upload/hydrate');

    $moduleIds = array_map(static fn(array $module): string => (string)($module['moduleId'] ?? ''), $modules);

    expect($moduleIds)->not->toContain('formie:file-upload');
});

it('defaults email field summary value for new file upload fields', function (): void {
    $field = new FileUpload();

    $expected = FieldBuilderPolicy::allowPublicVolumes()
        ? 'publicUrl'
        : 'cpUrl';

    expect($field->emailFieldSummaryValue)->toBe($expected);
});

it('preserves an explicit email field summary value', function (): void {
    $field = new FileUpload(['emailFieldSummaryValue' => 'cpUrl']);

    expect($field->emailFieldSummaryValue)->toBe('cpUrl');
});

it('defaults file upload fields to the simple display type', function (): void {
    $form = formie()
        ->form(['title' => 'Default File Upload'])
        ->fileUploadField('attachments')
        ->create();

    $field = $form->getFieldByHandle('attachments');

    expect($field->displayType)->toBe('fileInput');
});

it('preserves structural field slot tags for upload manager display type', function (): void {
    $form = formie()
        ->form(['title' => 'Advanced File Upload Slots'])
        ->fileUploadField('attachments', [
            'displayType' => 'uploadManager',
        ])
        ->create();

    $field = $form->getFieldByHandle('attachments');
    $context = RenderContext::from([
        'form' => $form,
        'field' => $field,
    ]);

    $fieldTag = $field->renderSlotTag('field', $context);
    $dropzoneTag = $field->renderSlotTag('fieldDropzone', $context);

    expect($fieldTag?->coreAttributes['data']['formie-field'] ?? null)->toBeTrue()
        ->and($fieldTag?->themeAttributes['class'] ?? [])->toContain('formie-field')
        ->and($dropzoneTag?->coreAttributes['data']['formie-upload-manager'] ?? null)->toBeTrue();
});

it('opts the upload manager browse input out of client validation', function (): void {
    $form = formie()
        ->form(['title' => 'Upload Manager Validation Skip'])
        ->create();

    $field = new FileUpload([
        'displayType' => 'uploadManager',
        'handle' => 'attachments',
    ]);
    $context = RenderContext::from([
        'form' => $form,
        'field' => $field,
    ]);
    $browseInputTag = $field->renderSlotTag('fieldBrowseInput', $context);

    expect($browseInputTag?->coreAttributes['data']['formie-upload-manager-input'] ?? null)->toBeTrue()
        ->and($browseInputTag?->coreAttributes['data']['formie-validation-skip'] ?? null)->toBeTrue();
});

// Issue 3199: the dropzone was an unnamed tab stop ahead of Browse, which now carries the field's instructions.
it('makes Browse the upload manager keyboard control, described by the instructions', function (): void {
    $form = formie()
        ->form(['title' => 'Upload Manager Keyboard'])
        ->fileUploadField('attachments', [
            'displayType' => 'uploadManager',
            'instructions' => 'Up to three files.',
        ])
        ->create();

    $document = new DOMDocument();
    @$document->loadHTML((string)Formie::$plugin->getRendering()->renderField($form, 'attachments'));
    $xpath = new DOMXPath($document);
    $dropzone = $xpath->query('//div[@data-formie-upload-manager]')->item(0);
    $browse = $xpath->query('//button[@data-formie-upload-manager-browse]')->item(0);
    $describedBy = $browse?->getAttribute('aria-describedby') ?? '';

    expect($dropzone)->not->toBeNull()
        ->and($dropzone->hasAttribute('tabindex'))->toBeFalse()
        ->and($dropzone->hasAttribute('aria-describedby'))->toBeFalse()
        ->and($describedBy)->not->toBe('')
        ->and(trim($xpath->query("//*[@id='{$describedBy}']")->item(0)?->textContent ?? ''))->toBe('Up to three files.');
});

it('renders the file input without a value attribute', function (): void {
    $form = formie()
        ->form(['title' => 'File Input Value'])
        ->singleLineTextField('name', ['defaultValue' => 'Jane'])
        ->fileUploadField('attachments', [
            'displayType' => 'fileInput',
        ])
        ->create();

    $html = (string)Formie::$plugin->getRendering()->renderField($form, 'attachments')
        . Formie::$plugin->getRendering()->renderField($form, 'name');
    $document = new DOMDocument();
    @$document->loadHTML($html);
    $xpath = new DOMXPath($document);
    $fileInput = $xpath->query('//input[@type="file"][@data-formie-file-input]')->item(0);
    $textInput = $xpath->query('//input[@name="fields[name]"]')->item(0);

    expect($fileInput)->not->toBeNull()
        ->and($fileInput->hasAttribute('value'))->toBeFalse()
        ->and($textInput?->getAttribute('value'))->toBe('Jane');
});

it('leaves public volumes out of the upload locations when they are not allowed', function (): void {
    $volume = \Tests\Support\UploadTestHelper::ensureUploadVolume();
    $settings = Formie::$plugin->getSettings();
    $original = $settings->allowPublicVolumes;
    $sources = static fn(): array => array_column((new FileUpload())->getSourceOptions(), 'value');
    $fs = $volume->getFs();
    $hasUrls = $fs->hasUrls;

    try {
        $fs->hasUrls = true;
        $settings->allowPublicVolumes = true;
        expect($sources())->toContain('volume:' . $volume->uid);

        $settings->allowPublicVolumes = false;
        $default = Formie::$plugin->getFormDefaults()->resolveFieldTypeDefaults(FileUpload::class)['uploadLocationSource'] ?? null;
        expect($default)->not->toBeNull();
        expect((new FileUpload(['uploadLocationSource' => 'volume:other']))->getSourceOptions())->not->toContain(['label' => $volume->name, 'value' => 'volume:' . $volume->uid]);

        $fs->hasUrls = false;
        expect((new FileUpload(['uploadLocationSource' => 'volume:other']))->getSourceOptions())->toContain(['label' => $volume->name, 'value' => 'volume:' . $volume->uid]);
    } finally {
        $fs->hasUrls = $hasUrls;
        $settings->allowPublicVolumes = $original;
    }
});
