<?php
namespace verbb\formie\fields\formfields;

use verbb\formie\Formie;
use verbb\formie\base\Element;
use verbb\formie\base\FormFieldInterface;
use verbb\formie\base\FormFieldTrait;
use verbb\formie\base\RelationFieldTrait;
use verbb\formie\elements\Form;
use verbb\formie\elements\NestedFieldRow;
use verbb\formie\elements\Submission;
use verbb\formie\fields\formfields\Repeater;
use verbb\formie\gql\types\input\FileUploadInputType;
use verbb\formie\helpers\ArrayHelper;
use verbb\formie\helpers\SchemaHelper;
use verbb\formie\helpers\Variables;
use verbb\formie\models\HtmlTag;
use verbb\formie\models\IntegrationField;
use verbb\formie\models\Settings;

use Craft;
use craft\base\ElementInterface;
use craft\elements\Asset;
use craft\elements\db\ElementQueryInterface;
use craft\events\LocateUploadedFilesEvent;
use craft\fields\Assets as CraftAssets;
use craft\helpers\Assets;
use craft\helpers\FileHelper;
use craft\helpers\Html;
use craft\helpers\Template;
use craft\models\Volume;
use craft\web\UploadedFile;

use yii\base\Event;

use GraphQL\Type\Definition\Type;
use Twig\Error\Error as TwigError;

class FileUpload extends CraftAssets implements FormFieldInterface
{
    // Traits
    // =========================================================================

    use FormFieldTrait, RelationFieldTrait {
        getFrontEndInputOptions as traitGetFrontendInputOptions;
        getSettingGqlTypes as traitGetSettingGqlTypes;
        defineHtmlTag as traitDefineHtmlTag;
        RelationFieldTrait::defineValueAsString insteadof FormFieldTrait;
        RelationFieldTrait::defineValueAsJson insteadof FormFieldTrait;
        RelationFieldTrait::defineValueForIntegration insteadof FormFieldTrait;
        RelationFieldTrait::defineValueForIntegration as traitDefineValueForIntegration;
        RelationFieldTrait::populateValue insteadof FormFieldTrait;
    }


    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return Craft::t('formie', 'File Upload');
    }

    public static function getSvgIconPath(): string
    {
        return 'formie/_formfields/file-upload/icon.svg';
    }


    // Properties
    // =========================================================================

    /**
     * @var bool
     */
    public bool $searchable = true;
    public ?string $sizeLimit = null;
    public ?string $sizeMinLimit = null;
    public ?string $limitFiles = null;
    public bool $restrictFiles = false;
    public ?array $allowedKinds = null;
    public ?string $uploadLocationSource = null;
    public ?string $uploadLocationSubpath = null;
    public bool $restrictLocation = true;
    public mixed $filenameFormat = null;
    public bool $allowMultipleSources = false;

    protected string $inputTemplate = 'formie/_includes/element-select-input';

    private array $_assetsToDelete = [];
    private array $_uploadedDataFiles = [];


    // Public Methods
    // =========================================================================

    public function init(): void
    {
        // For Assets field compatibility - we always use a single upload location
        $this->restrictedLocationSource = $this->uploadLocationSource;
        $this->restrictedLocationSubpath = $this->uploadLocationSubpath ?? '';

        // Whenever we have GQL mutation data, handle that processing a little differently
        Event::on(CraftAssets::class, CraftAssets::EVENT_LOCATE_UPLOADED_FILES, function(LocateUploadedFilesEvent $event) {
            // Ensure that we only listen to the event on _this_ field to prevent issues with other fields in the form
            if ($event->sender->handle === $this->handle) {
                if ($paramName = $this->requestParamName($event->element)) {
                    $event->files = $this->_uploadedDataFiles[$paramName] ?? $event->files ?? [];
                }

                // Sanitize filenames to prevent path traversal - user-provided filenames must never
                // be used directly as they can contain ../../../ or other path injection (SEC-001)
                foreach ($event->files as &$file) {
                    if (!empty($file['filename'])) {
                        $file['filename'] = Assets::prepareAssetName($file['filename'], true, true);
                    }
                }
            }
        });
    }

    public function beforeSave(bool $isNew): bool
    {
        // Fix a FormKit issue (more than anything). When the Select input has a value that isn't in the options, the first
        // option is selected, but the value doesn't change. Check in with later FormKit versions which probably have this fixed
        $parts = explode(':', $this->uploadLocationSource, 2);
        $volumeUid = $parts[1] ?? null;

        if ($volumeUid && !Craft::$app->getVolumes()->getVolumeByUid($volumeUid)) {
            $volumeUid = null;
        }

        if (!$volumeUid) {
            $volumeUid = $this->getSourceOptions()[0]['value'] ?? null;

            if ($volumeUid) {
                $this->uploadLocationSource = $volumeUid;
            }
        }

        // For Assets field compatibility - we always use a single upload location
        $this->restrictedLocationSource = $this->uploadLocationSource;
        $this->restrictedLocationSubpath = $this->uploadLocationSubpath ?? '';

        return parent::beforeSave($isNew);
    }

    public function normalizeValue(mixed $value, ?ElementInterface $element = null): mixed
    {
        // For GQL mutations, we need a little extra handling here, because the Assets field doesn't support multiple data-encoded items
        // and there's issues when using Repeater > File fields (https://github.com/verbb/formie/issues/1419) we handle things ourselves.
        if (is_array($value) && isset($value['mutationData'])) {
            if ($paramName = $this->requestParamName($element)) {
                // Save for later, in the format `fields.repeater.rows.new2.fields.file`.
                $this->_uploadedDataFiles[$paramName] = $this->_filterRequestDataFiles($value['mutationData']);
            }

            unset($value['mutationData']);
        }

        return parent::normalizeValue($value, $element);
    }

    public function getValue(ElementInterface $element): mixed
    {
        $values = [];

        foreach ($element->getFieldValue($this->handle)->all() as $asset) {
            /* @var Asset $asset */
            $values[] = $asset->filename;
        }

        return $values;
    }

    public function getExtraBaseFieldConfig(): array
    {
        return [
            'volumes' => $this->getSourceOptions(),
            'fileKindOptions' => $this->getFileKindOptions(),
        ];
    }

    public function resolveDynamicPathToFolderId(?ElementInterface $element = null): int
    {
        return $this->_withSandboxedUploadLocationSubpath($element, fn() => parent::resolveDynamicPathToFolderId($element));
    }

    public function getInputSources(?ElementInterface $element = null): array|string|null
    {
        return $this->_withSandboxedUploadLocationSubpath($element, fn() => parent::getInputSources($element));
    }

    public function getFieldDefaults(): array
    {
        /* @var Settings $settings */
        $settings = Formie::$plugin->getSettings();

        $volume = $settings->defaultFileUploadVolume;
        $volumes = Craft::$app->getVolumes()->getAllVolumes();

        if (!$volume && !empty($volumes)) {
            $volume = 'volume:' . $volumes[0]->uid;
        }

        return [
            'uploadLocationSource' => $volume,
            'uploadLocationSubpath' => '',
            'restrictFiles' => true,
            'allowedKinds' => [
                'image',
                'pdf',
            ],
        ];
    }

    public function getElementValidationRules(): array
    {
        $rules = parent::getElementValidationRules();

        if ($this->limitFiles) {
            $rules[] = 'validateFileLimit';
        }

        if ($this->sizeMinLimit) {
            $rules[] = 'validateMinFileSize';
        }

        if ($this->sizeLimit) {
            $rules[] = 'validateMaxFileSize';
        }

        return $rules;
    }

    /**
     * Validates number of files selected.
     *
     * @param ElementInterface $element
     */
    public function validateFileLimit(ElementInterface $element): void
    {
        $fileLimit = (int)($this->limitFiles ?? 1);

        // Get any uploaded filenames
        $uploadedFiles = $this->_getUploadedFiles($element);

        if (count($uploadedFiles) > $fileLimit) {
            $element->addError($this->handle, Craft::t('formie', 'Choose up to {files} files.', [
                'files' => $fileLimit,
            ]));
        }
    }

    /**
     * Validates the files to make sure they are over the allowed min file size.
     *
     * @param ElementInterface $element
     */
    public function validateMinFileSize(ElementInterface $element): void
    {
        $filenames = [];

        // Get any uploaded filenames
        $uploadedFiles = $this->_getUploadedFiles($element);

        $sizeMinLimit = $this->sizeMinLimit * 1024 * 1024;

        foreach ($uploadedFiles as $file) {
            if (file_exists($file['location']) && (filesize($file['location']) < $sizeMinLimit)) {
                $filenames[] = $file['filename'];
            }
        }

        if ($filenames) {
            $element->addError($this->handle, Craft::t('formie', 'File must be larger than {filesize} MB.', [
                'filesize' => $this->sizeMinLimit,
            ]));
        }
    }

    /**
     * Validates the files to make sure they are under the allowed max file size.
     *
     * @param ElementInterface $element
     */
    public function validateMaxFileSize(ElementInterface $element): void
    {
        $filenames = [];

        // Get any uploaded filenames
        $uploadedFiles = $this->_getUploadedFiles($element);

        $sizeLimit = $this->sizeLimit * 1024 * 1024;

        foreach ($uploadedFiles as $file) {
            if (file_exists($file['location']) && (filesize($file['location']) > $sizeLimit)) {
                $filenames[] = $file['filename'];
            }
        }

        if ($filenames) {
            $element->addError($this->handle, Craft::t('formie', 'File must be smaller than {filesize} MB.', [
                'filesize' => $this->sizeLimit,
            ]));
        }
    }

    public function getPreviewInputHtml(): string
    {
        return Craft::$app->getView()->renderTemplate('formie/_formfields/file-upload/preview', [
            'field' => $this,
        ]);
    }

    /**
     * Returns a comma separated list of allowed file extensions
     * that are allowed to be uploaded.
     *
     * @return string|null
     */
    public function getAccept(): ?string
    {
        if (!$this->restrictFiles) {
            return null;
        }

        $extensions = [];
        $allKinds = Assets::getAllowedFileKinds();

        $allowedFileExtensions = Craft::$app->getConfig()->getGeneral()->allowedFileExtensions;

        foreach ($this->allowedKinds as $allowedKind) {
            $kind = $allKinds[$allowedKind];

            foreach ($kind['extensions'] as $extension) {
                if (in_array($extension, $allowedFileExtensions)) {
                    $extensions[] = ".$extension";
                }
            }
        }

        return implode(', ', $extensions);
    }

    public function getVolumeOptions()
    {
        $volumes = [];

        /* @var Volume $volume */
        foreach (Craft::$app->getVolumes()->getAllVolumes() as $volume) {
            $volumes[] = [
                'label' => $volume->name,
                'value' => 'folder:' . $volume->uid,
            ];
        }

        return $volumes;
    }

    public function getFrontEndJsModules(): ?array
    {
        return [
            'src' => Craft::$app->getAssetManager()->getPublishedUrl('@verbb/formie/web/assets/frontend/dist/', true, 'js/fields/file-upload.js'),
            'module' => 'FormieFileUpload',
        ];
    }

    public function defineGeneralSchema(): array
    {
        $conditions = [];

        foreach ($this->getSourceOptions() as $option) {
            try {
                $parts = explode(':', $option['value']);

                $volume = Craft::$app->getVolumes()->getVolumeByUid($parts[1]);

                if ($volume->getFs()->hasUrls) {
                    $conditions[] = '$get(uploadLocationSource).value == "' . $option['value'] . '"';
                }
            } catch (\Throwable $e) {
            }
        }

        $publicCondition = implode(' || ', $conditions);

        return [
            SchemaHelper::labelField(),
            [
                'label' => Craft::t('formie', 'Upload Location'),
                'help' => Craft::t('formie', 'Note that the subfolder path can contain variables like {myFieldHandle}.'),
                '$formkit' => 'fieldWrap',
                'children' => [
                    [
                        '$el' => 'div',
                        'attrs' => [
                            'class' => 'flex flex-nowrap',
                        ],
                        'children' => [
                            SchemaHelper::selectField([
                                'name' => 'uploadLocationSource',
                                'options' => $this->getSourceOptions(),
                            ]),
                            SchemaHelper::textField([
                                'name' => 'uploadLocationSubpath',
                                'class' => 'text flex-grow fullwidth',
                                'outerClass' => 'flex-grow',
                                'placeholder' => 'path/to/subfolder',
                            ]),
                        ],
                    ],
                    [
                        '$el' => 'div',
                        'attrs' => [
                            'class' => 'warning with-icon',
                            'style' => 'margin-top: 10px;',
                        ],
                        'if' => $publicCondition,
                        'children' => [Craft::t('formie', 'Files uploaded to this volume will have public URLs.')],
                    ],
                ],
            ],
        ];
    }

    public function defineSettingsSchema(): array
    {
        $configLimit = Craft::$app->getConfig()->getGeneral()->maxUploadFileSize;
        $phpLimit = (max((int)ini_get('post_max_size'), (int)ini_get('upload_max_filesize'))) * 1048576;
        $maxUpload = $this->humanFilesize(max($phpLimit, $configLimit));

        return [
            SchemaHelper::lightswitchField([
                'label' => Craft::t('formie', 'Required Field'),
                'help' => Craft::t('formie', 'Whether this field should be required when filling out the form.'),
                'name' => 'required',
            ]),
            SchemaHelper::textField([
                'label' => Craft::t('formie', 'Error Message'),
                'help' => Craft::t('formie', 'When validating the form, show this message if an error occurs. Leave empty to retain the default message.'),
                'name' => 'errorMessage',
                'if' => '$get(required).value',
            ]),
            SchemaHelper::includeInEmailField(),
            SchemaHelper::numberField([
                'label' => Craft::t('formie', 'Limit Number of Files'),
                'help' => Craft::t('formie', 'Limit the number of files a user can upload.'),
                'name' => 'limitFiles',
            ]),
            SchemaHelper::numberField([
                'label' => Craft::t('formie', 'Min File Size'),
                'help' => Craft::t('formie', 'Set the minimum size of the files a user can upload.'),
                'name' => 'sizeMinLimit',
                'sections-schema' => [
                    'suffix' => [
                        '$el' => 'span',
                        'attrs' => ['class' => 'fui-suffix-text'],
                        'children' => Craft::t('formie', 'MB'),
                    ],
                ],
            ]),
            SchemaHelper::numberField([
                'label' => Craft::t('formie', 'Max File Size'),
                'help' => Craft::t('formie', 'Set the maximum size of the files a user can upload.'),
                'name' => 'sizeLimit',
                'warning' => Craft::t('formie', 'Maximum allowed upload size is {size}.', ['size' => $maxUpload]),
                'sections-schema' => [
                    'suffix' => [
                        '$el' => 'span',
                        'attrs' => ['class' => 'fui-suffix-text'],
                        'children' => Craft::t('formie', 'MB'),
                    ],
                ],
            ]),
            SchemaHelper::variableTextField([
                'label' => Craft::t('formie', 'Filename Format'),
                'help' => Craft::t('formie', 'Enter the format for uploaded files to be renamed as. Do not include the extension.'),
                'name' => 'filenameFormat',
                'variables' => 'plainTextVariables',
            ]),
            SchemaHelper::checkboxField([
                'label' => Craft::t('formie', 'Restrict allowed file types?'),
                'name' => 'restrictFiles',
            ]),
            SchemaHelper::checkboxField([
                'name' => 'allowedKinds',
                'options' => $this->getFileKindOptions(),
                'if' => '$get(restrictFiles).value',
            ]),
        ];
    }

    public function defineAppearanceSchema(): array
    {
        return [
            SchemaHelper::visibility(),
            SchemaHelper::labelPosition($this),
            SchemaHelper::instructions(),
            SchemaHelper::instructionsPosition($this),
        ];
    }

    public function defineAdvancedSchema(): array
    {
        return [
            SchemaHelper::handleField(),
            SchemaHelper::cssClasses(),
            SchemaHelper::containerAttributesField(),
            SchemaHelper::inputAttributesField(),
        ];
    }

    public function defineConditionsSchema(): array
    {
        return [
            SchemaHelper::enableConditionsField(),
            SchemaHelper::conditionsField(),
        ];
    }

    public function beforeElementSave(ElementInterface $element, bool $isNew): bool
    {
        // For Assets field compatibility - we always use a single upload location
        $this->restrictedLocationSource = $this->uploadLocationSource;
        $this->restrictedLocationSubpath = $this->uploadLocationSubpath ?? '';

        if (!parent::beforeElementSave($element, $isNew)) {
            return false;
        }

        // If we're going back to a previous page and replacing any assets already uploaded
        // we need to delete them. BUT - we need to check for the existing assets here
        // but wait until `afterElementSave` to delete them, because we must wait for validation
        // to succeed or fail, which happens after this event.

        // First, check if there are any new uploaded files. We're not going to delete anything
        // unless we're replacing things.
        $uploadedFiles = $this->_getUploadedFiles($element);

        if ($uploadedFiles) {
            // Get any already saved assets to delete later. Only assets stored on this submission are
            // replaced, never another asset whose ID was added to the value.
            $value = $element->getFieldValue($this->handle);
            $submission = $element instanceof NestedFieldRow ? $element->getOwner() : $element;
            $savedAssetIds = $submission instanceof Submission ? Formie::$plugin->getSubmissions()->getSavedFileUploadAssetIds($submission) : [];

            $this->_assetsToDelete = array_values(array_intersect(array_map('intval', $value->ids()), $savedAssetIds));
        }

        // Check if there are any invalid assets, likely done by bots. This is where the POST
        // data has come in as ['JrFVNoLBCicUTAOn'] instead of a empty value (for new assets) or an ID.
        // This is only usually done by malicious actors manipulating POST data.
        // Note that this is set on the AssetQuery itself.
        $assetIds = $element->getFieldValue($this->handle)->id ?? false;

        if ($assetIds && is_array($assetIds)) {
            foreach ($assetIds as $assetId) {
                if (!(int)$assetId) {
                    return false;
                }
            }
        }

        return true;
    }

    public function afterElementSave(ElementInterface $element, bool $isNew): void
    {
        $this->_withSandboxedUploadLocationSubpath($element, function() use ($element, $isNew) {
            parent::afterElementSave($element, $isNew);
        });

        $elementService = Craft::$app->getElements();

        // Were any assets marked as to be deleted?
        if ($this->_assetsToDelete) {
            $assets = Asset::find()->id($this->_assetsToDelete)->all();

            foreach ($assets as $asset) {
                $elementService->deleteElement($asset, true);
            }
        }

        $submission = $element;

        // Watch out for Group/Repeater
        if ($element instanceof NestedFieldRow) {
            $submission = $element->getOwner();
        }

        // Rename files, if enabled
        $filenameFormat = Variables::getParsedValue($this->filenameFormat, $submission);

        if ($filenameFormat) {
            $assets = $element->getFieldValue($this->handle)->all();

            foreach ($assets as $key => $asset) {
                $suffix = ($key > 0) ? '_' . $key : '';

                // Introduce an additional suffix for repeaters
                if ($element instanceof NestedFieldRow) {
                    if ($element->getField() instanceof Repeater) {
                        $suffix = '_' . $element->sortOrder . $suffix;
                    }
                }

                // Strip any path components - filenameFormat can contain user input via tokens (SEC-001)
                $baseFilename = basename($filenameFormat . $suffix);
                $filename = $baseFilename . '.' . $asset->getExtension();
                $asset->newFilename = Assets::prepareAssetName($filename);
                $asset->title = Assets::filename2Title($baseFilename);

                $elementService->saveElement($asset);
            }
        }

        // Remove any uploaded files, now they've been dealt with - but only for the param as when included
        // in a Repeater, the uploaded files is for the entire repeater field across each block.
        if ($paramName = $this->requestParamName($element)) {
            ArrayHelper::remove($this->_uploadedDataFiles, $paramName);
        }
    }

    protected function inputTemplateVariables(array|ElementQueryInterface $value = null, ?ElementInterface $element = null): array
    {
        return $this->_withSandboxedUploadLocationSubpath($element, fn() => parent::inputTemplateVariables($value, $element));
    }

    public function getContentGqlMutationArgumentType(): array|Type
    {
        return FileUploadInputType::getType($this);
    }

    public function defineHtmlTag(string $key, array $context = []): ?HtmlTag
    {
        $form = $context['form'] ?? null;
        $errors = $context['errors'] ?? null;

        $id = $this->getHtmlId($form);
        $dataId = $this->getHtmlDataId($form);

        $sizeMaxLimit = $this->sizeLimit ?? 0;
        $sizeMinLimit = $this->sizeMinLimit ?? 0;
        $limitFiles = $this->limitFiles ?? 0;

        if ($key === 'fieldInput') {
            return new HtmlTag('input', [
                'type' => 'file',
                'id' => $id,
                'class' => [
                    'fui-input',
                    $errors ? 'fui-error' : false,
                ],
                'name' => $this->getHtmlName('[]'),
                'multiple' => $limitFiles != 1,
                'accept' => $this->accept,
                'data' => [
                    'fui-id' => $dataId,
                    'size-min-limit' => $sizeMinLimit,
                    'size-max-limit' => $sizeMaxLimit,
                    'file-limit' => $limitFiles,
                    'fui-message' => Craft::t('formie', $this->errorMessage) ?: null,
                ],
                'aria-describedby' => $this->instructions ? "{$id}-instructions" : null,
            ], $this->getInputAttributes());
        }

        if ($key === 'fieldSummary') {
            return new HtmlTag('div', [
                'class' => 'fui-file-summary',
            ]);
        }

        if ($key === 'fieldSummaryContainer') {
            return new HtmlTag('ul');
        }

        if ($key === 'fieldSummaryItem') {
            return new HtmlTag('li');
        }

        return $this->traitDefineHtmlTag($key, $context);
    }


    // Protected Methods
    // =========================================================================

    public function getSettingGqlTypes(): array
    {
        return array_merge($this->traitGetSettingGqlTypes(), [
            'allowedKinds' => [
                'name' => 'allowedKinds',
                'type' => Type::listOf(Type::string()),
            ],
            'volumeHandle' => [
                'name' => 'volumeHandle',
                'type' => Type::string(),
                'resolve' => function($class) {
                    return $class->getVolume()->handle ?? '';
                },
            ],
        ]);
    }

    protected function defineValueAsString($value, ElementInterface $element = null): string
    {
        $value = $this->_all($value, $element)->all();

        return implode(', ', array_map(function($item) {
            // Handle when volumes don't have a public URL
            return $item->url ?? $item->filename;
        }, $value));
    }

    protected function defineValueForIntegration($value, $integrationField, $integration, ElementInterface $element = null, $fieldKey = ''): mixed
    {
        if ($integrationField->getType() === IntegrationField::TYPE_ARRAY) {
            // For any element integrations, always return IDs (default behaviour)
            if ($integration instanceof Element) {
                return $value->ids();
            }

            $value = $this->getValueAsJson($value, $element);

            return array_map(function($item) {
                // Handle when volumes don't have a public URL
                return $item['url'] ?? $item['filename'];
            }, $value);
        }

        // Fetch the default handling
        return $this->traitDefineValueForIntegration($value, $integrationField, $integration, $element);
    }

    protected function defineValueForSummary($value, ElementInterface $element = null): string
    {
        $html = '';
        $value = $this->_all($value, $element)->all();

        foreach ($value as $asset) {
            if ($asset->url) {
                $html .= Html::tag('a', $asset->filename, ['href' => $asset->url]);
            } else {
                $html .= Html::tag('p', $asset->filename);
            }
        }

        return Template::raw($html);
    }


    // Private Methods
    // =========================================================================

    private function _withSandboxedUploadLocationSubpath(?ElementInterface $element, callable $callback): mixed
    {
        $originalSubpath = $this->restrictedLocationSubpath;
        $originalDefaultSubpath = $this->restrictedDefaultUploadSubpath;
        $originalUnrestrictedSubpath = $this->defaultUploadLocationSubpath;

        try {
            $this->restrictedLocationSubpath = $this->_getSandboxedUploadLocationSubpath($this->uploadLocationSubpath, $element);
            $this->restrictedDefaultUploadSubpath = $this->_getSandboxedUploadLocationSubpath($originalDefaultSubpath, $element);
            $this->defaultUploadLocationSubpath = $this->_getSandboxedUploadLocationSubpath($originalUnrestrictedSubpath, $element);

            return $callback();
        } finally {
            $this->restrictedLocationSubpath = $originalSubpath;
            $this->restrictedDefaultUploadSubpath = $originalDefaultSubpath;
            $this->defaultUploadLocationSubpath = $originalUnrestrictedSubpath;
        }
    }

    private function _getSandboxedUploadLocationSubpath(?string $subpath, ?ElementInterface $element): string
    {
        $subpath = trim($subpath ?? '', '/');

        if ($subpath === '' || !preg_match('/\{|\}/', $subpath)) {
            return $subpath;
        }

        if ($element?->duplicateOf) {
            $element = $element->duplicateOf->getCanonical();
        }

        try {
            $renderedSubpath = Formie::$plugin->getSandboxedTemplates()->renderSandboxedObjectTemplate($subpath, $element, autoescape: false);
        } catch (TwigError $e) {
            return '{{ null }}';
        }

        if (
            $renderedSubpath === '' ||
            trim($renderedSubpath, '/') !== $renderedSubpath ||
            str_contains($renderedSubpath, '{') ||
            str_contains($renderedSubpath, '}')
        ) {
            // Preserve Craft's temporary-folder fallback for unresolved paths.
            return '{{ null }}';
        }

        // Force Craft's dynamic-path validation without passing user-controlled Twig to its renderer.
        return $renderedSubpath . '{{ "" }}';
    }

    private function getVolume(): ?Volume
    {
        $sourceKey = $this->uploadLocationSource;

        if ($sourceKey && str_starts_with($sourceKey, 'volume:')) {
            $parts = explode(':', $sourceKey);

            return Craft::$app->getVolumes()->getVolumeByUid($parts[1]);
        }

        return null;
    }

    private function humanFilesize($size, $precision = 2): string
    {
        for ($i = 0; ($size / 1024) > 0.9; $i++, $size /= 1024) {
        }

        return round($size, $precision) . ['B', 'kB', 'MB', 'GB', 'TB', 'PB', 'EB', 'ZB', 'YB'][$i];
    }

    private function _filterRequestDataFiles(mixed $files): array
    {
        // Request values can only carry file contents. Server paths and upload handles come
        // from PHP's own upload handling, never from posted values.
        if (!is_array($files)) {
            return [];
        }

        return array_filter($files, static fn($file) => is_array($file)
            && ($file['type'] ?? null) === 'data'
            && is_string($file['data'] ?? null)
            && is_string($file['filename'] ?? null)
            && $file['filename'] !== '');
    }

    /**
     * Returns any files that were uploaded to the field.
     *
     * @param ElementInterface $element
     * @return array
     */
    private function _getUploadedFiles(ElementInterface $element): array
    {
        $uploadedFiles = [];

        // See if we have uploaded file(s).
        $paramName = $this->requestParamName($element);

        if ($paramName !== null) {
            $files = UploadedFile::getInstancesByName($paramName);

            foreach ($files as $file) {
                $uploadedFiles[] = [
                    'filename' => $file->name,
                    'location' => $file->tempName,
                    'type' => 'upload',
                ];
            }
        }

        return $uploadedFiles;
    }
}
