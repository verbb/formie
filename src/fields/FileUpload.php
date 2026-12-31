<?php
namespace verbb\formie\fields;

use verbb\formie\Formie;
use verbb\formie\base\Element;
use verbb\formie\base\ElementField;
use verbb\formie\base\IntegrationInterface;
use verbb\formie\compatibility\fields\FieldConfigNormalizer;
use verbb\formie\elements\Form;
use verbb\formie\elements\Submission;
use verbb\formie\enums\SubmissionUploadStatus;
use verbb\formie\fields\definitions\FieldReferenceValue;
use verbb\formie\fields\definitions\FieldValueType;
use verbb\formie\gql\types\input\FileUploadInputType;
use verbb\formie\helpers\ArrayHelper;
use verbb\formie\helpers\FieldBuilderPolicy;
use verbb\formie\helpers\References;
use verbb\formie\helpers\SchemaHelper;
use verbb\formie\helpers\UploadAccess;
use verbb\formie\helpers\UrlHelper;
use verbb\formie\helpers\ValidationMessagesHelper;
use verbb\formie\helpers\Variables;
use verbb\formie\models\BrowserModule;
use verbb\formie\models\EmailPreviewAsset;
use verbb\formie\models\IntegrationField;
use verbb\formie\models\Settings;
use verbb\formie\models\SlotTag;
use verbb\formie\records\Submission as SubmissionRecord;
use verbb\formie\references\ReferenceContext;
use verbb\formie\references\ReferenceException;
use verbb\formie\references\ReferenceType;
use verbb\formie\theme\context\RenderContext;
use verbb\formie\workflow\WorkflowContext;

use Craft;
use craft\base\ElementInterface;
use craft\elements\Asset;
use craft\elements\db\AssetQuery;
use craft\elements\db\ElementQueryInterface;
use craft\elements\ElementCollection;
use craft\errors\InvalidFsException;
use craft\errors\InvalidSubpathException;
use craft\gql\arguments\elements\Asset as AssetArguments;
use craft\gql\interfaces\elements\Asset as AssetInterface;
use craft\gql\resolvers\elements\Asset as AssetResolver;
use craft\helpers\Assets;
use craft\helpers\FileHelper;
use craft\helpers\Gql as GqlHelper;
use craft\helpers\Html;
use craft\helpers\Json;
use craft\helpers\Template;
use craft\models\Volume;
use craft\models\VolumeFolder;
use craft\services\ElementSources;
use craft\services\Gql as GqlService;
use craft\web\UploadedFile;

use yii\base\Event;
use yii\base\InvalidConfigException;
use yii\web\ForbiddenHttpException;

use WeakMap;

use Faker\Generator as FakerFactory;
use GraphQL\Type\Definition\Type;

class FileUpload extends ElementField
{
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

    public static function elementType(): string
    {
        return Asset::class;
    }

    /** @deprecated Use valueType() for the normalized runtime contract. */
    public static function phpType(): string
    {
        return sprintf('\\%s|\\%s<\\%s>', AssetQuery::class, ElementCollection::class, Asset::class);
    }

    public static function supportsGqlConfigProvider(): bool
    {
        return true;
    }

    public static function gqlContentTypeFromConfig(array $config): Type|array
    {
        return self::gqlElementContentTypeDefinitionFromConfig(
            $config,
            AssetInterface::getType(),
            AssetArguments::getArguments(),
            AssetResolver::class,
        );
    }

    public static function gqlContentMutationArgumentTypeFromConfig(array $config): Type|array
    {
        return FileUploadInputType::getType(null);
    }

    public static function clearStagedUploads(ElementInterface $element): void
    {
        if (isset(self::$_stagedElements[$element])) {
            unset(self::$_stagedElements[$element]);
        }
    }


    // Constants
    // =========================================================================

    private const UNUSABLE_SUBPATH_VALUE = 1;


    // Properties
    // =========================================================================

    public bool $allowMultipleSources = false;
    public string $displayType = 'fileInput';
    public ?string $maxFileSize = null;
    public ?string $minFileSize = null;
    public ?string $maxFiles = null;
    public bool $restrictFiles = true;
    public ?array $allowedKinds = ['image', 'pdf'];
    public ?string $uploadLocationSource = null;
    public ?string $uploadLocationSubpath = null;
    public mixed $filenameFormat = null;
    public string $assetDataRetention = 'forever';
    public ?string $assetDataRetentionValue = null;

    protected ?string $cpInputJsClass = 'Craft.AssetSelectInput';
    protected string $cpInputTemplate = '_components/fieldtypes/Assets/input';

    private array $_assetsToDelete = [];
    private array $_uploadedDataFiles = [];
    private static ?WeakMap $_stagedElements = null;


    // Public Methods
    // =========================================================================

    public function __construct($config = [])
    {
        $config = FieldConfigNormalizer::normalizeSettingAliases($config, static::class);

        // Normalize the options
        if (array_key_exists('restrictLocation', $config)) {
            unset($config['restrictLocation']);
        }

        if (!array_key_exists('emailFieldSummaryValue', $config)) {
            $config['emailFieldSummaryValue'] = FieldBuilderPolicy::allowPublicVolumes()
                ? 'publicUrl'
                : 'cpUrl';
        }

        parent::__construct($config);
    }

    public function fieldKind(): string
    {
        return self::KIND_FILE;
    }

    /**
     * Capability token for hydrate/delete of a rendered asset. Bound to this field's form + uid.
     */
    public function getUploadCapabilityToken(Asset|int $asset): ?string
    {
        $assetId = $asset instanceof Asset ? (int)$asset->id : (int)$asset;
        $form = $this->getForm();
        $formId = (int)($form->id ?? 0);
        $fieldUid = trim((string)($this->uid ?? ''));

        if ($assetId <= 0 || $formId <= 0 || $fieldUid === '') {
            return null;
        }

        return UploadAccess::issueToken($assetId, $formId, $fieldUid);
    }

    public function getSubmissionUploadReference(Asset|int $asset, ?Submission $submission = null): array
    {
        $assetId = $asset instanceof Asset ? (int)$asset->id : (int)$asset;
        $form = $this->getForm();
        $formId = (int)($form->id ?? 0);
        $fieldUid = trim((string)($this->uid ?? ''));
        $viewToken = $this->getUploadCapabilityToken($assetId);
        $reference = [
            'assetId' => $assetId,
            'uploadUid' => null,
            'attachToken' => null,
            'viewToken' => $viewToken,
        ];

        if (!$form || !$submission || $assetId <= 0 || $formId <= 0 || $fieldUid === '') {
            return $reference;
        }

        $upload = Formie::$plugin->getFileUploads()->getTrackedUploadByAssetId($assetId, $formId, $fieldUid);
        $contentKey = $this->_submissionContentKey($submission);
        $submissionId = $submission->id ? (int)$submission->id : null;
        $uploadSubmissionId = $upload && $upload['submissionId'] !== null ? (int)$upload['submissionId'] : null;
        $availableState = $upload && (
            $upload['state'] === SubmissionUploadStatus::STAGED->value
            || ($upload['state'] === SubmissionUploadStatus::BOUND->value
                && $submissionId
                && $uploadSubmissionId === $submissionId)
        );

        if ($upload
            && $availableState
            && (int)$upload['siteId'] === (int)$form->siteId
            && $upload['contentKey'] === $contentKey
            && $uploadSubmissionId === $submissionId
            && hash_equals((string)$upload['browserHash'], Formie::$plugin->getSubmissionGrants()->browserHash($form))
        ) {
            $reference['uploadUid'] = (string)$upload['uid'];
            $reference['attachToken'] = UploadAccess::issueToken($assetId, $formId, $fieldUid, purpose: 'attach');
        }

        return $reference;
    }

    public function getUploadFolderForSubmission(Submission $submission): VolumeFolder
    {
        return $this->_uploadFolder($submission);
    }

    public function isUploadSubpathValueUnusable(Submission $submission): bool
    {
        try {
            $this->_findFolder($submission);
        } catch (InvalidSubpathException $e) {
            return $e->getCode() === self::UNUSABLE_SUBPATH_VALUE;
        }

        return false;
    }

    public function getInstanceSettings(): array
    {
        // The subfolder path and filename format can take values from other fields in this form,
        // so each placement keeps its own.
        return array_merge(parent::getInstanceSettings(), [
            'uploadLocationSubpath' => $this->uploadLocationSubpath,
            'filenameFormat' => $this->filenameFormat,
        ]);
    }

    public function applyInstanceSettings(array|string|null $settings): void
    {
        parent::applyInstanceSettings($settings);

        $settings = is_string($settings) ? Json::decodeIfJson($settings) : $settings;

        if (!is_array($settings)) {
            return;
        }

        if (array_key_exists('uploadLocationSubpath', $settings)) {
            $this->uploadLocationSubpath = is_string($settings['uploadLocationSubpath']) ? $settings['uploadLocationSubpath'] : null;
        }

        if (array_key_exists('filenameFormat', $settings)) {
            $this->filenameFormat = $settings['filenameFormat'];
        }
    }

    public function getFieldTypeConfigData(): array
    {
        $options = $this->getSourceOptions();

        return [
            'warning' => count($options) === 1 ? Craft::t('formie', 'No asset volumes available. View [asset volume settings]({link}).', ['link' => UrlHelper::cpUrl('settings/assets/volumes')]) : false,
        ];
    }

    public function defineFormBuilderPreviewSchema(): array
    {
        return [
            SchemaHelper::previewFileUpload(),
        ];
    }

    public function getInputSources(?ElementInterface $element = null): array|string|null
    {
        // The asset picker on the control panel submission screen browses the field's upload volume.
        return $this->uploadLocationSource ? [$this->uploadLocationSource] : [];
    }

    public function getSourceOptions(): array
    {
        // Match Craft's Assets field settings: real volumes only. Temporary Uploads (`temp`)
        // is a staging location with no volume and must not be used as a submission destination.
        $options = [];

        foreach (Asset::sources(ElementSources::CONTEXT_SETTINGS) as $source) {
            if (isset($source['heading'])) {
                continue;
            }

            // Fields already using a public volume keep uploading to it. This only stops one being chosen.
            if (!FieldBuilderPolicy::allowPublicVolumes() && $source['key'] !== $this->uploadLocationSource && $this->_isPublicSource($source['key'])) {
                continue;
            }

            $options[] = [
                'label' => $source['label'],
                'value' => $source['key'],
            ];
        }

        ArrayHelper::multisort($options, 'label', SORT_ASC, SORT_NATURAL | SORT_FLAG_CASE);

        return array_merge([['label' => Craft::t('formie', 'Select an option'), 'value' => '']], $options);
    }

    public function normalizeValueFromRequest(mixed $value, ?ElementInterface $element): mixed
    {
        $uploadedDataFiles = &$this->_getUploadedDataFiles($element);

        // Replacing a submitted value also replaces its staged bytes. Internal partial-page
        // merges only rehydrate persisted IDs, so they preserve the pending upload payload.
        if ($element instanceof Submission && !$element->getContentState()->isMergingPartialPayload
            && (is_array($value) || $value === null || $value === '')) {
            if (($paramName = $this->requestParamName($element)) !== null) {
                unset($uploadedDataFiles[$paramName]);
            }
        }

        // Stored files are posted with numbered keys, and removing one in the browser can leave a gap.
        if (is_array($value) && !isset($value['mutationData']) && !array_filter(array_keys($value), 'is_string')) {
            foreach ($value as $item) {
                if (is_array($item) && (isset($item['assetId']) || isset($item['fileData']) || isset($item['uploadUid']) || isset($item['attachToken']))) {
                    // Client envelopes and GraphQL share one decoder and retained-ID contract.
                    $value = FileUploadInputType::normalizeValue(array_map(
                        fn($entry) => is_numeric($entry) ? ['assetId' => (int)$entry] : $entry,
                        $value,
                    ));

                    break;
                }
            }
        }

        if (is_array($value) && isset($value['uploadReferences'])) {
            $references = is_array($value['uploadReferences']) ? $value['uploadReferences'] : [];
            unset($value['uploadReferences']);

            if (!$element instanceof Submission) {
                throw new InvalidConfigException('Staged upload references require a submission context.');
            }

            $contentKey = $this->_submissionContentKey($element);
            $assetIds = Formie::$plugin->getFileUploads()->authorizeSubmissionUploadReferences($element, $this, $contentKey, $references);
            $orderedValues = [];

            foreach ($value as $key => $assetId) {
                if (is_int($key) && is_numeric($assetId)) {
                    $orderedValues[$key] = (int)$assetId;
                }
            }

            foreach ($references as $index => $reference) {
                $position = is_array($reference) && is_int($reference['position'] ?? null) ? $reference['position'] : count($orderedValues);

                if (isset($orderedValues[$position]) || !isset($assetIds[$index])) {
                    throw new ForbiddenHttpException('Invalid staged upload ordering.');
                }

                $orderedValues[$position] = $assetIds[$index];
            }

            ksort($orderedValues, SORT_NUMERIC);
            $value = array_merge(array_values($orderedValues), array_intersect_key($value, array_flip(['mutationData'])));
        }

        // For GQL mutations, we need a little extra handling here, because the Assets field doesn't support multiple data-encoded items
        // and there's issues when using Repeater > File fields (https://github.com/verbb/formie/issues/1419) we handle things ourselves.
        if (is_array($value) && isset($value['mutationData'])) {
            if ($paramName = $this->requestParamName($element)) {
                // Save for later, in the format `fields.repeater.rows.new2.fields.file`.
                $uploadedDataFiles[$paramName] = $this->_filterRequestDataFiles($value['mutationData']);
            }

            unset($value['mutationData']);
        }

        return parent::normalizeValue($value, $element);
    }

    public function normalizeValue(mixed $value, ?ElementInterface $element): mixed
    {
        if (is_array($value)) {
            unset($value['mutationData']);
        }

        return parent::normalizeValue($value, $element);
    }

    public function isValueEmpty(mixed $value, ?ElementInterface $element): bool
    {
        return parent::isValueEmpty($value, $element) && empty($this->_getUploadedFiles($element));
    }

    public function getElementValidationRules(): array
    {
        $rules = parent::getElementValidationRules();

        $rules[] = [$this->handle, 'validateFileType'];

        if ($this->maxFiles) {
            $rules[] = [$this->handle, 'validateFileLimit'];
        }

        if ($this->minFileSize) {
            $rules[] = [$this->handle, 'validateMinFileSize'];
        }

        if ($this->maxFileSize) {
            $rules[] = [$this->handle, 'validateMaxFileSize'];
        }

        $rules[] = [$this->handle, 'validateUploadLocation'];

        return $rules;
    }

    public function validateUploadLocation(ElementInterface $element): void
    {
        if ($this->isValueEmpty($element->getFieldValue($this->valueKey()), $element)) {
            return;
        }

        if ($message = $this->_getUploadLocationError($element)) {
            $element->addError($this->valueKey(), $message);
        }
    }

    public function validateFileType(ElementInterface $element): void
    {
        // Get all the value's assets' filenames
        $value = $element->getFieldValue($this->valueKey());

        foreach ((clone $value)->all() as $asset) {
            foreach ($this->getUploadTypeValidationErrors($asset->getFilename()) as $message) {
                $element->addError($this->valueKey(), $message);
            }
        }

        // Get any uploaded filenames
        $uploadedFiles = $this->_getUploadedFiles($element);

        foreach ($uploadedFiles as $file) {
            foreach ($this->getUploadTypeValidationErrors(
                (string)($file['filename'] ?? ''),
                $file['path'] ?? null,
                $file['mimeType'] ?? null,
                $file['data'] ?? null,
            ) as $message) {
                $element->addError($this->valueKey(), $message);
            }
        }
    }

    public function validateFileLimit(ElementInterface $element): void
    {
        $fileLimit = (int)($this->maxFiles ?? 1);

        // Get any uploaded filenames
        $uploadedFiles = $this->_getUploadedFiles($element);
        $value = $element->getFieldValue($this->valueKey());
        $existingCount = ($value && method_exists($value, 'ids')) ? count($value->ids()) : 0;
        $totalCount = $existingCount + count($uploadedFiles);

        if ($totalCount > $fileLimit) {
            $element->addError($this->valueKey(), $this->getValidationMessage(ValidationMessagesHelper::KEY_MAX_FILES, [
                'files' => $fileLimit,
            ]));
        }
    }

    public function validateMinFileSize(ElementInterface $element): void
    {
        $filenames = [];

        // Get any uploaded filenames
        $uploadedFiles = $this->_getUploadedFiles($element);

        $minFileSize = $this->minFileSize * 1000 * 1000;

        foreach ($uploadedFiles as $file) {
            $size = $this->_getUploadedFileSize($file);

            if ($size !== null && $size < $minFileSize) {
                $filenames[] = $file['filename'];
            }
        }

        if ($filenames) {
            $element->addError($this->valueKey(), $this->getValidationMessage(ValidationMessagesHelper::KEY_MIN_FILE_SIZE, [
                'filesize' => $this->minFileSize,
            ]));
        }
    }

    public function validateMaxFileSize(ElementInterface $element): void
    {
        $filenames = [];

        // Get any uploaded filenames
        $uploadedFiles = $this->_getUploadedFiles($element);

        $maxFileSize = $this->maxFileSize * 1000 * 1000;

        foreach ($uploadedFiles as $file) {
            $size = $this->_getUploadedFileSize($file);

            if ($size !== null && $size > $maxFileSize) {
                $filenames[] = $file['filename'];
            }
        }

        if ($filenames) {
            $element->addError($this->valueKey(), $this->getValidationMessage(ValidationMessagesHelper::KEY_MAX_FILE_SIZE, [
                'filesize' => $this->maxFileSize,
            ]));
        }
    }

    public function getAccept(): ?string
    {
        if (!$this->restrictFiles) {
            return null;
        }

        $extensions = array_map(static fn(string $extension) => ".$extension", $this->_getPermittedExtensions());

        return implode(', ', $extensions);
    }

    public function sanitizeUploadedFilename(string $filename): string
    {
        $filename = basename(trim($filename));
        $generalConfig = Craft::$app->getConfig()->getGeneral();

        return FileHelper::sanitizeFilename($filename, [
            'asciiOnly' => $generalConfig->convertFilenamesToAscii,
        ]);
    }

    public function getAllowedExtensions(): array
    {
        return $this->_getAllowedExtensions();
    }

    public function exceedsMaxUploadSize(int $size): bool
    {
        if (!$this->maxFileSize) {
            return false;
        }

        return $size > ((float)$this->maxFileSize * 1000 * 1000);
    }

    /**
     * Craft's configured extensions and the field's selected kinds define upload policy.
     * Keep the optional content arguments for compatibility; file kinds do not define MIME constraints.
     */
    public function getUploadTypeValidationErrors(string $filename, ?string $path = null, ?string $mimeType = null, ?string $data = null): array
    {
        $filename = $this->sanitizeUploadedFilename($filename);

        if ($filename === '') {
            return [Craft::t('formie', 'Invalid upload filename.')];
        }

        $extension = mb_strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $errors = [];

        if ($extension === '') {
            $errors[] = Craft::t('app', '“{filename}” is not allowed in this field.', [
                'filename' => $filename,
            ]);
        }

        if ($extension !== '' && !in_array($extension, Craft::$app->getConfig()->getGeneral()->allowedFileExtensions, true)) {
            $errors[] = Craft::t('app', '“{filename}” is not allowed in this field.', [
                'filename' => $filename,
            ]);
        }

        if ($this->restrictFiles && !in_array($extension, $this->_getAllowedExtensions(), true)) {
            $errors[] = Craft::t('app', '“{filename}” is not allowed in this field.', [
                'filename' => $filename,
            ]);
        }

        return array_values(array_unique($errors));
    }

    public function getVolumeOptions(): array
    {
        return array_values(array_filter(
            $this->getSourceOptions(),
            fn(array $option) => ($option['value'] ?? '') !== '',
        ));
    }

    public function getFileKindOptions(): array
    {
        $fileKindOptions = [];

        foreach (Assets::getAllowedFileKinds() as $value => $kind) {
            $fileKindOptions[] = ['value' => $value, 'label' => $kind['label']];
        }

        return $fileKindOptions;
    }

    public function defineFormBuilderGeneralSchema(): array
    {
        return [
            SchemaHelper::labelField(),
            SchemaHelper::selectField([
                'label' => Craft::t('formie', 'Display Type'),
                'instructions' => Craft::t('formie', 'Set different display layouts for this field.'),
                'name' => 'displayType',
                'options' => [
                    ['label' => Craft::t('formie', 'File Input (Simple)'), 'value' => 'fileInput'],
                    ['label' => Craft::t('formie', 'Upload Manager (Advanced)'), 'value' => 'uploadManager'],
                ],
            ]),
            SchemaHelper::selectField([
                'label' => Craft::t('formie', 'Upload Location'),
                'instructions' => Craft::t('formie', 'Choose where uploaded files should be saved.'),
                'name' => 'uploadLocationSource',
                'options' => $this->getSourceOptions(),
                'validation' => 'required',
                'required' => true,
            ]),
            SchemaHelper::variableTextField([
                'label' => Craft::t('formie', 'Subfolder Path'),
                'instructions' => Craft::t('formie', 'Optionally save files in a subfolder. Use the variable picker to include form or submission details.'),
                'name' => 'uploadLocationSubpath',
                'if' => 'uploadLocationSource',
                'variableConfig' => [
                    'excludeSelf' => true,
                    'shapes' => ['inline'],
                    'types' => [Variables::TYPE_TEXT],
                    'groups' => [Variables::STATIC_FIELDS, Variables::STATIC_FORM, Variables::STATIC_GENERAL, Variables::STATIC_SITE],
                ],
                'placeholder' => Craft::t('formie', 'Optional subfolder'),
            ]),
        ];
    }

    public function defineFormBuilderSettingsSchema(): array
    {
        $allowPublicVolumes = FieldBuilderPolicy::allowPublicVolumes();

        return [
            SchemaHelper::includeInEmailFieldSummariesField(),
            SchemaHelper::emailFieldSummaryValue([
                'options' => array_values(array_filter([
                    $allowPublicVolumes ? ['label' => Craft::t('formie', 'Public URL'), 'value' => 'publicUrl'] : null,
                    ['label' => Craft::t('formie', 'Control Panel URL'), 'value' => 'cpUrl'],
                ])),
            ]),
            SchemaHelper::variableTextField([
                'label' => Craft::t('formie', 'Filename Format'),
                'instructions' => Craft::t('formie', 'Enter the format for uploaded files to be renamed as. Do not include the extension.'),
                'name' => 'filenameFormat',
                'variableConfig' => [
                    'excludeSelf' => true,
                    'shapes' => ['inline'],
                    'types' => [Variables::TYPE_TEXT],
                    'groups' => [
                        Variables::STATIC_FIELDS,
                        Variables::STATIC_FORM,
                        Variables::STATIC_GENERAL,
                        Variables::STATIC_SITE,
                    ],
                ],
            ]),
            SchemaHelper::lightswitchField([
                'label' => Craft::t('formie', 'Restrict File Types'),
                'instructions' => Craft::t('formie', 'Limit this field to selected file types. When disabled, any extension allowed by Craft can be uploaded.'),
                'name' => 'restrictFiles',
            ]),
            SchemaHelper::checkboxSelectField([
                'label' => Craft::t('formie', 'Allowed File Types'),
                'instructions' => Craft::t('formie', 'Select the file types this field accepts. Craft’s allowed extensions still apply.'),
                'name' => 'allowedKinds',
                'options' => $this->getFileKindOptions(),
                'if' => 'restrictFiles',
            ]),
            $this->_getFileTypeSummarySchema(),
            SchemaHelper::separator(),
            [
                '$el' => 'h3',
                'children' => Craft::t('formie', 'Asset Retention'),
                'attrs' => [
                    'class' => 'form-builder-h3',
                ],
            ],
            SchemaHelper::selectField([
                'label' => Craft::t('formie', 'Asset Data Retention'),
                'instructions' => Craft::t('formie', 'How long to retain uploaded assets for this field. The submission record is kept; only the uploaded files are removed.'),
                'name' => 'assetDataRetention',
                'options' => [
                    [
                        'value' => 'forever',
                        'label' => Craft::t('formie', 'Forever'),
                    ],
                    [
                        'value' => 'minutes',
                        'label' => Craft::t('formie', 'Number of minutes'),
                    ],
                    [
                        'value' => 'hours',
                        'label' => Craft::t('formie', 'Number of hours'),
                    ],
                    [
                        'value' => 'days',
                        'label' => Craft::t('formie', 'Number of days'),
                    ],
                    [
                        'value' => 'weeks',
                        'label' => Craft::t('formie', 'Number of weeks'),
                    ],
                    [
                        'value' => 'months',
                        'label' => Craft::t('formie', 'Number of months'),
                    ],
                    [
                        'value' => 'years',
                        'label' => Craft::t('formie', 'Number of years'),
                    ],
                ],
            ]),
            SchemaHelper::numberField([
                'label' => Craft::t('formie', 'Asset Data Retention Duration'),
                'instructions' => Craft::t('formie', 'After this duration has been met, uploaded assets for this field are deleted while the submission is kept.'),
                'name' => 'assetDataRetentionValue',
                'if' => 'assetDataRetention != "forever"',
                'warning' => Craft::t('formie', 'Uploaded assets are removed by the `formie/cron/run` console command. Schedule it on cron for production sites. Without a schedule, Craft garbage collection provides a best-effort fallback and cleanup may be delayed.'),
            ]),
        ];
    }

    public function defineFormBuilderValidationSchema(): array
    {
        $configLimit = Craft::$app->getConfig()->getGeneral()->maxUploadFileSize;
        $phpLimit = (max((int)ini_get('post_max_size'), (int)ini_get('upload_max_filesize'))) * 1048576;
        $maxUpload = $this->_humanFilesize(max($phpLimit, $configLimit));

        return [
            SchemaHelper::requiredField(),
            SchemaHelper::requiredValidationMessage(),
            SchemaHelper::numberField([
                'label' => Craft::t('formie', 'Limit Number of Files'),
                'instructions' => Craft::t('formie', 'Limit the number of files a user can upload.'),
                'name' => 'maxFiles',
            ]),
            SchemaHelper::textField([
                'label' => Craft::t('formie', 'Maximum Files Error Message'),
                'instructions' => ValidationMessagesHelper::tokenInstructions(['files']),
                'name' => 'validationMessages.maxFiles',
                'if' => 'maxFiles',
            ]),
            SchemaHelper::fieldWrap([
                'label' => Craft::t('formie', 'Min File Size'),
                'instructions' => Craft::t('formie', 'Set the minimum size of the files a user can upload.'),
                'children' => [
                    SchemaHelper::numberField([
                        'name' => 'minFileSize',
                    ]),
                    [
                        '$el' => 'span',
                        'attrs' => ['class' => 'text-sm text-gray-300'],
                        'children' => Craft::t('formie', 'MB'),
                    ],
                ],
            ]),
            SchemaHelper::textField([
                'label' => Craft::t('formie', 'Minimum File Size Error Message'),
                'instructions' => ValidationMessagesHelper::tokenInstructions(['filesize']),
                'name' => 'validationMessages.minFileSize',
                'if' => 'minFileSize',
            ]),
            SchemaHelper::fieldWrap([
                'label' => Craft::t('formie', 'Max File Size'),
                'instructions' => Craft::t('formie', 'Set the maximum size of the files a user can upload.'),
                'warning' => Craft::t('formie', 'Maximum allowed upload size is {size}.', ['size' => $maxUpload]),
                'children' => [
                    SchemaHelper::numberField([
                        'name' => 'maxFileSize',
                    ]),
                    [
                        '$el' => 'span',
                        'attrs' => ['class' => 'text-sm text-gray-300'],
                        'children' => Craft::t('formie', 'MB'),
                    ],
                ],
            ]),
            SchemaHelper::textField([
                'label' => Craft::t('formie', 'Maximum File Size Error Message'),
                'instructions' => ValidationMessagesHelper::tokenInstructions(['filesize']),
                'name' => 'validationMessages.maxFileSize',
                'if' => 'maxFileSize',
            ]),
        ];
    }

    public function defineFormBuilderAppearanceSchema(): array
    {
        return [
            SchemaHelper::visibility(),
            SchemaHelper::labelPosition($this),
            SchemaHelper::instructions(),
            SchemaHelper::instructionsPosition($this),
            SchemaHelper::errorMessagePosition($this),
        ];
    }

    public function defineFormBuilderAdvancedSchema(): array
    {
        return [
            SchemaHelper::handleField(),
            SchemaHelper::cssClasses(),
            SchemaHelper::containerAttributesField(),
            SchemaHelper::inputAttributesField(),
        ];
    }

    public function defineFormBuilderConditionsSchema(): array
    {
        return [
            SchemaHelper::enableConditionsField(),
            SchemaHelper::conditionsField(),
        ];
    }

    public function beforeElementSave(ElementInterface $element, bool $isNew): bool
    {
        $uploadedDataFiles = &$this->_getUploadedDataFiles($element);

        // Draft and back-navigation commands still enforce file policy before provider writes.
        $this->validateFileType($element);

        if ($this->maxFiles) {
            $this->validateFileLimit($element);
        }

        if ($this->maxFileSize) {
            $this->validateMaxFileSize($element);
        }

        if ($this->minFileSize) {
            $this->validateMinFileSize($element);
        }

        if ($element->hasErrors($this->valueKey())) {
            return false;
        }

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
        $this->_assetsToDelete = [];

        if ($uploadedFiles) {
            // Get any already saved assets to delete later
            $value = $element->getFieldValue($this->valueKey());

            // GraphQL supplies the IDs to retain alongside its new mutation data.
            // Those IDs are not replacement candidates, unlike ordinary file inputs.
            $paramName = $this->requestParamName($element);

            if ($paramName === null || !isset($uploadedDataFiles[$paramName])) {
                $this->_assetsToDelete = $value->ids();
            }
        }

        // Check if there are any invalid assets, likely done by bots. This is where the POST
        // data has come in as ['JrFVNoLBCicUTAOn'] instead of a empty value (for new assets) or an ID.
        // This is only usually done by malicious actors manipulating POST data.
        // Note that this is set on the AssetQuery itself.
        $assetIds = $element->getFieldValue($this->valueKey())->id ?? false;

        if ($assetIds && is_array($assetIds)) {
            foreach ($assetIds as $assetId) {
                if (!(int)$assetId) {
                    return false;
                }
            }
        }

        return true;
    }

    public function stageUploads(ElementInterface $element): void
    {
        $this->_processAssets($element, true);
        self::$_stagedElements ??= new WeakMap();
        $keys = self::$_stagedElements[$element] ?? [];
        $keys[$this->valueKey()] = true;
        self::$_stagedElements[$element] = $keys;
    }

    public function afterElementSave(ElementInterface $element, bool $isNew): void
    {
        // Process any uploads and turn into assets
        $this->_processAssets($element);

        parent::afterElementSave($element, $isNew);

        // A workflow may save again after promotion or payment. Native uploaded
        // files belong to that command, not to each individual element save.
        if (!WorkflowContext::current() && isset(self::$_stagedElements[$element])) {
            $keys = self::$_stagedElements[$element];
            unset($keys[$this->valueKey()]);
            self::$_stagedElements[$element] = $keys;
        }
    }

    public function getContentGqlMutationArgumentType(): Type|array
    {
        return FileUploadInputType::getType($this);
    }

    public function getContentGqlType(): Type|array
    {
        return [
            'name' => $this->handle,
            'type' => Type::nonNull(Type::listOf(AssetInterface::getType())),
            'args' => AssetArguments::getArguments(),
            'resolve' => AssetResolver::class . '::resolve',
            'complexity' => GqlHelper::relatedArgumentComplexity(GqlService::GRAPHQL_COMPLEXITY_EAGER_LOAD),
        ];
    }

    public function getSettingGqlTypes(): array
    {
        $types = parent::getSettingGqlTypes();

        // Remove some inherited types that don't make sense here
        unset($types['optionLimit'], $types['multi']);

        return array_merge($types, [
            'displayType' => [
                'name' => 'displayType',
                'type' => Type::string(),
            ],
            'maxFileSize' => [
                'name' => 'maxFileSize',
                'type' => Type::string(),
            ],
            'minFileSize' => [
                'name' => 'minFileSize',
                'type' => Type::string(),
            ],
            'maxFiles' => [
                'name' => 'maxFiles',
                'type' => Type::string(),
            ],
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
            'assetDataRetention' => [
                'name' => 'assetDataRetention',
                'type' => Type::string(),
            ],
            'assetDataRetentionValue' => [
                'name' => 'assetDataRetentionValue',
                'type' => Type::string(),
            ],
        ]);
    }

    public function validateUploadLocationSource(string $attribute): void
    {
        if (static::$relaxLegacyUpgradeValidation) {
            return;
        }

        if ($message = $this->_getUploadLocationError(null)) {
            // Prefer a builder-specific message for Temporary Uploads when configuring the field.
            if ($this->_getEffectiveUploadLocationSource() === 'temp') {
                $this->addError($attribute, Craft::t('formie', 'Temporary Uploads cannot be used as a form upload location. Choose an asset volume instead.'));

                return;
            }

            $this->addError($attribute, $message);
        }
    }


    // Protected Methods
    // =========================================================================

    protected function defineValueType(): FieldValueType
    {
        return FieldValueType::relationQuery(static::elementType());
    }

    protected function defineSlotTag(string $key, RenderContext $context): ?SlotTag
    {
        $form = $context->form;
        $errors = $context->errors;

        $id = $this->getHtmlId($form);
        $dataId = $this->getHtmlDataId($form);

        $sizeMaxLimit = $this->maxFileSize ?? 0;
        $minFileSize = $this->minFileSize ?? 0;
        $maxFiles = $this->maxFiles ?? 0;

        if ($this->displayType === 'uploadManager') {
            $uploadManagerTag = $this->_defineUploadManagerFieldSlotTag($key, $context, $id, $dataId, $errors, $sizeMaxLimit, $minFileSize, $maxFiles);

            if ($uploadManagerTag !== null) {
                return $uploadManagerTag;
            }
        }

        if ($key === 'fieldInput') {
            return SlotTag::make('input')
                ->core(array_merge([
                    'type' => 'file',
                    'id' => $id,
                    'name' => $this->getHtmlName('[]'),
                    'multiple' => $maxFiles != 1,
                    'accept' => $this->getAccept(),
                    'data-formie-input' => true,
                    'data-formie-file-input' => true,
                    'data-formie-input-id' => $dataId,
                    'data-formie-input-type' => 'file',
                    'data-formie-file-upload-key' => $id,
                    'data-formie-input-error-state' => $errors ? true : false,
                    'data-formie-size-min-limit' => $minFileSize,
                    'data-formie-size-max-limit' => $sizeMaxLimit,
                    'data-formie-file-limit' => $maxFiles,
                    'data-formie-file-upload-hydrate-endpoint' => UrlHelper::frontEndActionUrl('formie/file-upload/hydrate'),
                    'aria-describedby' => $this->hasInstructions() ? "{$id}-instructions" : null,
                ], ValidationMessagesHelper::fileUploadValidationBrowserAttributes(
                    $this,
                    (int)$maxFiles,
                    (float)$minFileSize,
                    (float)$sizeMaxLimit,
                )))
                ->theme([
                    'class' => [
                        'formie-input',
                        'formie-file-input',
                        $errors ? 'formie-input-error' : false,
                    ],
                ])
                ->instanceAttributes($this->getInputAttributes());
        }

        if ($key === 'fieldSummary') {
            return SlotTag::make('div')
                ->core([
                    'data-formie-file-summary' => true,
                ])
                ->theme([
                    'class' => [
                        'formie-field-note',
                        'formie-file-summary',
                    ],
                ]);
        }

        if ($key === 'fieldSummaryContainer') {
            return SlotTag::make('ul')
                ->core([
                    'data-formie-file-summary-container' => true,
                ])
                ->theme([
                    'class' => [
                        'formie-file-summary-container',
                    ],
                ]);
        }

        if ($key === 'fieldSummaryItem') {
            return SlotTag::make('li')
                ->core([
                    'data-formie-file-summary-item' => true,
                ])
                ->theme([
                    'class' => [
                        'formie-file-summary-item',
                    ],
                ]);
        }

        return parent::defineSlotTag($key, $context);
    }

    protected function cpInputTemplateVariables(array|ElementQueryInterface|null $value = null, ?ElementInterface $element = null): array
    {
        $variables = parent::cpInputTemplateVariables($value, $element);

        $uploadVolume = $this->_getVolume();
        $uploadFs = $uploadVolume?->getFs();

        $variables['fsType'] = $uploadFs ? get_class($uploadFs) : null;
        $variables['showFolders'] = true;
        $variables['defaultFieldLayoutId'] = $uploadVolume->fieldLayoutId ?? null;
        $variables['limit'] = $this->maxFiles;
        $variables['showSourcePath'] = false;

        // Craft's input uses this to show a file once it has uploaded.
        $variables['criteria']['siteId'] = $element->siteId ?? Craft::$app->getSites()->getCurrentSite()->id;

        $variables['canUpload'] = false;

        if ($uploadVolume && Craft::$app->getUser()->checkPermission('saveAssets:' . $uploadVolume->uid)) {
            // Craft's Upload button finds its folder from a true Assets field, so post straight to this one.
            $variables['canUpload'] = true;
            $variables['jsClass'] = '(Craft.AssetSelectInput.extend({_attachUploader:function(){this.base();this.uploader.setParams({folderId:' . (int)$this->_getCpUploadFolderId($element, $uploadVolume) . '});}}))';
        }

        return $variables;
    }

    protected function availableSources(): array
    {
        // Outside the settings context, Craft adds a Temporary Uploads source and creates that folder for the
        // current visitor, so every front-end render would leave one behind. Upload fields only use volumes.
        return ArrayHelper::where(
            Craft::$app->getElementSources()->getSources(Asset::class, ElementSources::CONTEXT_SETTINGS),
            fn($s) => $s['type'] !== ElementSources::TYPE_HEADING
        );
    }

    protected function supportedDefaults(): array
    {
        return ['uploadLocationSource', 'displayType', 'assetDataRetention', 'assetDataRetentionValue'];
    }

    protected function defineValueAsString(mixed $value, ?ElementInterface $element = null): string
    {
        return implode(', ', array_map(function($item) {
            // Handle when volumes don't have a public URL
            return $item->url ?? $item->filename;
        }, (clone $value)->all()));
    }

    protected function defineValueAsData(mixed $value, ?ElementInterface $element = null): mixed
    {
        return array_map(static fn($asset) => [
            'id' => (int)$asset->id,
            'title' => (string)$asset->title,
            'filename' => $asset->filename,
            'url' => $asset->getUrl(),
        ], (clone $value)->all());
    }

    protected function defineValueForIntegration(mixed $value, IntegrationField $integrationField, IntegrationInterface $integration, ?ElementInterface $element = null, string $fieldKey = ''): mixed
    {
        if ($integrationField->getType() === IntegrationField::TYPE_ARRAY) {
            // For any element integrations, always return IDs (default behaviour)
            if ($integration instanceof Element) {
                return (clone $value)->ids();
            }

            $value = $this->resolveValueAsData($value, $element);

            return array_map(function($item) {
                // Handle when volumes don't have a public URL
                return $item['url'] ?? $item['filename'];
            }, $value);
        }

        // Fetch the default handling
        return parent::defineValueForIntegration($value, $integrationField, $integration, $element);
    }

    protected function defineValueForSummary(mixed $value, ?ElementInterface $element = null): mixed
    {
        $html = '';

        foreach ((clone $value)->all() as $asset) {
            $url = $this->getSafeElementUrl($asset, $this->emailFieldSummaryValue === 'cpUrl');

            if ($url) {
                $html .= Html::tag('a', $asset->filename, ['href' => $url]);
            } else {
                $html .= Html::tag('p', $asset->filename);
            }
        }

        return Template::raw($html);
    }

    protected function defineValueForEmailPreview(FakerFactory $faker): mixed
    {
        // Keep the usual query contract without falling back to stored assets if its cache is cleared.
        $query = Asset::find()->id(false);
        $query->setCachedResult([new EmailPreviewAsset()]);

        return $query;
    }

    protected function defineClientRenderedInput(): array
    {
        return array_merge(parent::defineClientRenderedInput(), [
            'displayType' => $this->displayType,
            'multiple' => (int)($this->maxFiles ?? 0) !== 1,
            'maxFiles' => $this->maxFiles !== null ? (int)$this->maxFiles : null,
            'allowedKinds' => array_values($this->allowedKinds ?? []),
            'restrictFiles' => (bool)$this->restrictFiles,
            'minFileSize' => $this->minFileSize !== null ? (float)$this->minFileSize : null,
            'maxFileSize' => $this->maxFileSize !== null ? (float)$this->maxFileSize : null,
            // The Upload Manager's own markup, which its browser module drives, as in server-rendered forms.
            'html' => $this->_getClientUploadManagerHtml(),
        ]);
    }

    private function _getClientUploadManagerHtml(): ?string
    {
        if ($this->displayType !== 'uploadManager' || !($form = $this->getForm())) {
            return null;
        }

        // The same template as server-rendered forms, without the element query their input variables prepare, so a
        // client definition never queries assets. A new client-rendered form has no uploads to show.
        return $form->renderTemplate($this->defineInputTemplatePath(), [
            'form' => $form,
            'name' => $this->handle,
            'value' => null,
            'field' => $this,
            'errors' => [],
            'submission' => null,
            'includeScriptsInline' => false,
            'templateVars' => [],
            'inputName' => null,
            'fieldLabelPrefix' => null,
            'fieldLabelSuffix' => null,
        ]);
    }

    protected function providesClientRenderedOptions(): bool
    {
        return false;
    }

    protected function defineBrowserModules(): array
    {
        $modules = parent::defineBrowserModules();

        if ($this->displayType === 'uploadManager') {
            $modules[] = new BrowserModule([
                'moduleId' => 'formie:upload-manager',
                'surfaces' => [BrowserModule::SURFACE_SERVER_RENDERED, BrowserModule::SURFACE_CLIENT_RENDERED],
                'config' => [
                    'uploadEndpoint' => UrlHelper::frontEndActionUrl('formie/file-upload/upload'),
                    'deleteEndpoint' => UrlHelper::frontEndActionUrl('formie/file-upload/delete'),
                    'hydrateEndpoint' => UrlHelper::frontEndActionUrl('formie/file-upload/hydrate'),
                    'maxFiles' => $this->maxFiles !== null ? (int)$this->maxFiles : null,
                    'minFileSize' => $this->minFileSize !== null ? (float)$this->minFileSize : null,
                    'maxFileSize' => $this->maxFileSize !== null ? (float)$this->maxFileSize : null,
                    'accept' => $this->getAccept(),
                    'restrictFiles' => (bool)$this->restrictFiles,
                ],
            ]);
        } else {
            $modules[] = new BrowserModule([
                'moduleId' => 'formie:file-upload',
                'surfaces' => [BrowserModule::SURFACE_SERVER_RENDERED, BrowserModule::SURFACE_CLIENT_RENDERED],
            ]);
        }

        return $modules;
    }

    protected function defineInputTemplatePath(): string
    {
        return 'fields/' . static::kebabClassName();
    }

    protected function defineReferenceValues(): array
    {
        return [
            FieldReferenceValue::primary(types: [ReferenceType::Text, ReferenceType::Url, ReferenceType::Boolean, ReferenceType::List]),
            FieldReferenceValue::selector('url', Craft::t('formie', 'URL'), [ReferenceType::Text, ReferenceType::Url]),
            ...$this->elementLinkReferenceValues(),
            FieldReferenceValue::selector('filename', Craft::t('formie', 'Filename')),
            FieldReferenceValue::selector('extension', Craft::t('formie', 'Extension')),
            FieldReferenceValue::selector('size', Craft::t('formie', 'Size'), [ReferenceType::Number, ReferenceType::Text]),
        ];
    }

    protected function defineRules(): array
    {
        $rules = parent::defineRules();

        $rules[] = [
            ['uploadLocationSource'],
            'required',
            'when' => fn() => !static::$relaxLegacyUpgradeValidation && empty(Formie::$plugin->getFormDefaults()->resolveFieldTypeDefaults(self::class)['uploadLocationSource'] ?? null),
            'message' => Craft::t('formie', 'Upload Location must be selected for the {field} field.', ['field' => $this->label]),
        ];

        $rules[] = [
            ['uploadLocationSource'],
            'validateUploadLocationSource',
            'skipOnEmpty' => true,
        ];

        return $rules;
    }


    // Private Methods
    // =========================================================================

    private function _processAssets(ElementInterface $element, bool $staging = false): void
    {
        if (self::$_stagedElements[$element][$this->valueKey()] ?? false) {
            return;
        }

        $uploadedDataFiles = &$this->_getUploadedDataFiles($element);
        $query = $element->getFieldValue($this->valueKey());
        $assetsService = Craft::$app->getAssets();

        $uploadFolderResolved = false;
        $uploadFolderId = null;

        $getUploadFolderId = function() use ($element, &$uploadFolderResolved, &$uploadFolderId): ?int {
            if ($uploadFolderResolved) {
                return $uploadFolderId;
            }

            $uploadFolderResolved = true;

            return $uploadFolderId = $this->_resolveUploadFolderId($element);
        };

        // Were there any uploaded files?
        $uploadedFiles = $this->_getUploadedFiles($element);

        if (!empty($uploadedFiles)) {
            $uploadFolderId = $staging ? Formie::$plugin->getFileUploads()->getStagingFolder()->id : $getUploadFolderId();

            if ($uploadFolderId === null) {
                return;
            }

            // Convert them to assets
            $assetIds = [];

            foreach ($uploadedFiles as $file) {
                $tempPath = Assets::tempFilePath($file['filename']);

                switch ($file['type']) {
                    case 'data':
                        FileHelper::writeToFile($tempPath, $file['data']);

                        break;
                    case 'upload':
                        move_uploaded_file($file['path'], $tempPath);

                        break;
                }

                if (!Formie::$plugin->getFileUploads()->sanitizeSvgUpload($tempPath, $file['filename'])) {
                    FileHelper::unlink($tempPath);

                    $element->addError($this->valueKey(), Craft::t('formie', '“{filename}” isn’t a valid SVG file.', [
                        'filename' => $file['filename'],
                    ]));

                    continue;
                }

                $uploadFolder = $assetsService->getFolderById($uploadFolderId);
                $asset = new Asset();
                $asset->tempFilePath = $tempPath;
                $asset->setFilename($file['filename']);
                $asset->newFolderId = $uploadFolderId;
                $asset->setVolumeId($uploadFolder->volumeId);
                $asset->uploaderId = Craft::$app->getUser()->getId();
                $asset->avoidFilenameConflicts = true;
                $asset->setScenario(Asset::SCENARIO_CREATE);

                try {
                    $saved = $staging
                        ? Formie::$plugin->getFileUploads()->saveStagedAsset($asset, $element->getForm(), $element->id ? (int)$element->id : null, $this->uid, $this->valueKey())
                        : Craft::$app->getElements()->saveElement($asset);
                } finally {
                    // A saved asset has already moved its file, so this only clears up after a rejected upload.
                    if (!$asset->id) {
                        FileHelper::unlink($tempPath);
                    }
                }

                if ($saved) {
                    $assetIds[] = $asset->id;

                    if (!$staging) {
                        Formie::$plugin->getFileUploads()->trackFromFieldAsset($asset, $this, $element);
                    }
                } else {
                    Formie::info('Couldn’t save uploaded asset due to validation errors: ' . implode(', ', $asset->getFirstErrors()));

                    foreach ($asset->getFirstErrors() as $message) {
                        $element->addError($this->valueKey(), (string)$message);
                    }

                    if (!$asset->getFirstErrors()) {
                        $element->addError($this->valueKey(), Craft::t('formie', 'Couldn’t save uploaded file “{filename}”.', [
                            'filename' => $file['filename'],
                        ]));
                    }
                }
            }

            if (!empty($assetIds)) {
                // Add the newly uploaded IDs to the mix.
                if (is_array($query->id) && !$this->_assetsToDelete) {
                    $query = $this->normalizeValue(array_merge($query->id, $assetIds), $element);
                } else {
                    $query = $this->normalizeValue($assetIds, $element);
                }

                $element->setFieldValue($this->valueKey(), $query);

                // Unset the GQL data, but only for this field. If in a repeater, there's more to process
                if ($paramName = $this->requestParamName($element)) {
                    unset($uploadedDataFiles[$paramName]);
                }

                // Tell the ajax frontend which persisted asset ids now belong to
                // this field so it can replace pending file names with real assets.
                $form = $element->getForm();
                $inputName = $this->getHtmlName('[]');
                $inputKey = $this->getHtmlId($form);

                $form->addSubmitData([
                    'event' => 'formie:file-upload:uploaded',
                    'data' => [
                        'fieldHandle' => $this->handle,
                        'inputKey' => $inputKey,
                        'inputName' => $inputName,
                        'assetIds' => $assetIds,
                        'uploadedAssets' => array_map(fn(int $assetId) => $this->getSubmissionUploadReference($assetId, $element), $assetIds),
                    ],
                ]);
            }
        }

        // Are there any related assets?
        $assets = $query->all();

        // Staging runs before the submission ID exists; promotion resolves the final folder after saving.
        if (!empty($assets) && !$staging) {
            $rootRestrictedFolderId = $getUploadFolderId();

            if ($rootRestrictedFolderId === null) {
                return;
            }

            // Workflow promotion runs after the element transaction commits, before Dispatch.
            // This field hook persists accepted asset references only.

            // We now need to update the submission with the IDs of asset for this field, so do a direct record update
            // because this is triggered after the element has been saved, and we don't want to end up in a loop.
            // Using direct queries is also too risky with JSON columns and database engines.
            if ($record = SubmissionRecord::findOne($element->id)) {
                // Re-serializing submission values will include IDs now
                $record->content = $element->serializeFieldValues();

                $record->save(false);
            }
        }
    }

    private function _resolveUploadFolderId(ElementInterface $element): ?int
    {
        try {
            return $this->_uploadFolder($element)->id;
        } catch (InvalidFsException|InvalidSubpathException $e) {
            $element->addError($this->valueKey(), $e->getMessage());

            return null;
        }
    }

    private function _getUploadLocationError(?ElementInterface $element): ?string
    {
        if (!$this->_getEffectiveUploadLocationSource() || !$this->_getVolume()) {
            return $this->_invalidUploadLocationMessage();
        }

        $subpath = trim($this->uploadLocationSubpath ?? '', '/');

        // Static subpaths are validated during folder resolution; dynamic subpaths
        // can fall back to Craft's temp folder for new/incomplete submissions.
        if ($subpath === '' || !preg_match('/\{|\}/', $subpath)) {
            return null;
        }

        if ($element === null || !$element->id || !$element->enabled) {
            return null;
        }

        try {
            $this->_findFolder($element);
        } catch (InvalidSubpathException $e) {
            if ($e->getCode() === self::UNUSABLE_SUBPATH_VALUE) {
                return null;
            }

            return Craft::t('app', 'The {field} field has an invalid subpath (“{subpath}”).', [
                'field' => $this->label,
                'subpath' => $e->subpath,
            ]);
        }

        return null;
    }

    private function _isPublicSource(string $sourceKey): bool
    {
        [$type, $uid] = array_pad(explode(':', $sourceKey, 2), 2, '');

        return $type === 'volume' && Craft::$app->getVolumes()->getVolumeByUid($uid)?->getFs()->hasUrls;
    }

    private function _invalidUploadLocationMessage(): string
    {
        return Craft::t('app', 'The {field} field is set to an invalid volume.', [
            'field' => $this->label,
        ]);
    }

    private function _getEffectiveUploadLocationSource(): ?string
    {
        if ($this->uploadLocationSource) {
            return $this->uploadLocationSource;
        }

        $default = Formie::$plugin->getFormDefaults()->resolveFieldTypeDefaults(self::class)['uploadLocationSource'] ?? null;

        return $default !== '' && $default !== null ? $default : null;
    }

    private function _getVolume(): ?Volume
    {
        $sourceKey = $this->_getEffectiveUploadLocationSource();

        if ($sourceKey && (str_starts_with($sourceKey, 'volume:') || str_starts_with($sourceKey, 'folder:'))) {
            $parts = explode(':', $sourceKey);

            return Craft::$app->getVolumes()->getVolumeByUid($parts[1]);
        }

        return null;
    }

    private function _humanFilesize(mixed $size, int $precision = 2): string
    {
        for ($i = 0; ($size / 1024) > 0.9; $i++, $size /= 1024) {
        }

        return round($size, $precision) . ['B', 'kB', 'MB', 'GB', 'TB', 'PB', 'EB', 'ZB', 'YB'][$i];
    }

    private function &_getUploadedDataFiles(?ElementInterface $element): array
    {
        // Nested field instances can be rebuilt between normalization and saving.
        // Pending bytes belong to the submission, keyed by the full field path.
        if ($element instanceof Submission) {
            return $element->getContentState()->uploadedDataFiles;
        }

        return $this->_uploadedDataFiles;
    }

    private function _getUploadedFileSize(array $file): ?int
    {
        // Data uploads have no temporary file until after validation succeeds.
        if (isset($file['data']) && is_string($file['data'])) {
            return strlen($file['data']);
        }

        return isset($file['path']) && is_file($file['path']) ? filesize($file['path']) : null;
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

    private function _getUploadedFiles(ElementInterface $element): array
    {
        if (self::$_stagedElements[$element][$this->valueKey()] ?? false) {
            return [];
        }

        $uploadedDataFiles = &$this->_getUploadedDataFiles($element);
        $files = [];

        // See if we have uploaded file(s).
        $paramName = $this->requestParamName($element);

        if ($element instanceof Submission && isset($element->getContentState()->requestFieldPaths[$this->valueKey()])) {
            $namespace = $element->getFieldParamNamespace();
            $paramName = ($namespace ? $namespace . '.' : '') . $element->getContentState()->requestFieldPaths[$this->valueKey()];
        }

        if ($paramName !== null) {
            $uploadedFiles = UploadedFile::getInstancesByName($paramName);

            // Handle GraphQL
            if (isset($uploadedDataFiles[$paramName])) {
                $files = $uploadedDataFiles[$paramName];
            }

            foreach ($uploadedFiles as $uploadedFile) {
                $files[] = [
                    'filename' => $uploadedFile->name,
                    'path' => $uploadedFile->tempName,
                    'type' => 'upload',
                ];
            }
        }

        return $files;
    }

    private function _findFolder(?ElementInterface $element, bool $createFolder = true): VolumeFolder
    {
        $subpath = $this->uploadLocationSubpath;

        // Make sure the volume and root folder actually exist
        $volume = $this->_getVolume();

        if (!$volume) {
            throw new InvalidFsException('Invalid volume: ' . ($this->_getEffectiveUploadLocationSource() ?? ''));
        }

        $assetsService = Craft::$app->getAssets();
        $rootFolder = $assetsService->getRootFolderByVolumeId($volume->id);

        // Are we looking for the root folder?
        $subpath = trim($subpath ?? '', '/');

        if ($subpath === '') {
            return $rootFolder;
        }

        $isDynamic = preg_match('/\{|\}/', $subpath);

        if ($isDynamic) {
            // Prepare the path by parsing tokens and normalizing slashes.
            try {
                $context = $element instanceof Submission
                    ? ReferenceContext::forSubmission($element)
                    : ReferenceContext::forForm($element instanceof Form ? $element : $this->getForm());
                $renderedSubpath = References::interpolateText($subpath, $context);

                if ($context->diagnostics->hasWarnings()) {
                    throw new InvalidSubpathException($subpath);
                }

                if (preg_match('/[{}]/', $renderedSubpath)) {
                    throw $this->_invalidSubpathException($subpath);
                }
            } catch (InvalidConfigException|ReferenceException $e) {
                throw new InvalidSubpathException($subpath, null, 0, $e);
            }

            // Did any of the tokens return null?
            if ($renderedSubpath === '' || trim($renderedSubpath, '/') != $renderedSubpath || str_contains($renderedSubpath, '//')) {
                throw $this->_invalidSubpathException($subpath);
            }

            $configuredSubpath = $subpath;
            $subpath = $renderedSubpath;
        }

        // Validate before sanitizing so traversal cannot become a different destination.
        $segments = array_filter(explode('/', $subpath), static fn(string $segment): bool => $segment !== ':ignore:');
        $generalConfig = Craft::$app->getConfig()->getGeneral();

        foreach ($segments as &$segment) {
            if (!$this->_isValidSubpathSegment($segment)) {
                throw $this->_invalidSubpathException($configuredSubpath ?? $subpath);
            }

            $segment = FileHelper::sanitizeFilename($segment, ['asciiOnly' => $generalConfig->convertFilenamesToAscii]);

            if ($segment === '' || in_array($segment, ['.', '..'], true)) {
                throw $this->_invalidSubpathException($configuredSubpath ?? $subpath);
            }
        }

        unset($segment);
        $subpath = implode('/', $segments);

        if ($subpath === '') {
            throw new InvalidSubpathException($subpath);
        }

        $folder = $assetsService->findFolder([
            'volumeId' => $volume->id,
            'path' => $subpath . '/',
        ]);

        // Ensure that the folder exists
        if (!$folder) {
            if (!$createFolder) {
                throw new InvalidSubpathException($subpath);
            }

            $folder = $assetsService->ensureFolderByFullPathAndVolume($subpath, $volume);
        }

        return $folder;
    }

    private function _isValidSubpathSegment(string $segment): bool
    {
        return !in_array(trim($segment), ['', '.', '..'], true) && !preg_match('/[\\\\\x00-\x1f\x7f]/', $segment);
    }

    private function _invalidSubpathException(string $configuredSubpath): InvalidSubpathException
    {
        // With its tokens set aside, a path that's still invalid was set up that way. Otherwise the fault
        // is in a value such as a visitor's answer, which has no bearing on whether the field is usable.
        $template = preg_replace('/\{[a-zA-Z][^{}]*\}/', 'value', $configuredSubpath);
        $isValueFault = $template !== $configuredSubpath
            && !preg_match('/[{}]/', $template)
            && array_filter(explode('/', $template), fn(string $segment): bool => !$this->_isValidSubpathSegment($segment)) === [];

        return new InvalidSubpathException($configuredSubpath, null, $isValueFault ? self::UNUSABLE_SUBPATH_VALUE : 0);
    }

    private function _getCpUploadFolderId(?ElementInterface $element, Volume $volume): int
    {
        try {
            // Opening the screen shouldn't create the folder. A file uploaded to the root moves into it on save.
            return (int)$this->_findFolder($element, false)->id;
        } catch (InvalidSubpathException) {
            // A new submission can't resolve a subpath that uses its values yet.
            return (int)Craft::$app->getAssets()->getRootFolderByVolumeId($volume->id)->id;
        }
    }

    private function _uploadFolder(?ElementInterface $element = null): VolumeFolder
    {
        if ($error = $this->_getUploadLocationError($element)) {
            throw new InvalidFsException($error);
        }

        try {
            return $this->_findFolder($element);
        } catch (InvalidSubpathException $e) {
            // If this is a new/disabled element, the subpath probably just contained a token that returned null, like {submission:id}
            // so use the user’s upload folder instead
            if ($element === null || !$element->id || !$element->enabled) {
                return Craft::$app->getAssets()->getUserTemporaryUploadFolder();
            }

            // An answer used in the subpath can be blank, or unable to be a folder, which shouldn't lose the submission.
            if ($e->getCode() === self::UNUSABLE_SUBPATH_VALUE) {
                return Craft::$app->getAssets()->getRootFolderByVolumeId($this->_getVolume()->id);
            }

            // Existing element, so this is just a bad subpath
            throw new InvalidSubpathException($e->subpath, Craft::t('app', 'The {field} field has an invalid subpath (“{subpath}”).', [
                'field' => $this->label,
                'subpath' => $e->subpath,
            ]), 0, $e);
        }
    }

    private function _getFileTypeSummarySchema(): array
    {
        $items = [];
        $conditions = [];

        foreach (Assets::getAllowedFileKinds() as $kind => $config) {
            $extensions = $this->_getPermittedExtensions([$kind]);

            if (!$extensions) {
                continue;
            }

            $condition = Json::encode($kind) . ' in allowedKinds';
            $conditions[] = $condition;
            $items[] = [
                '$el' => 'li',
                'if' => 'allowedKinds && (' . $condition . ')',
                'children' => Craft::t('formie', '{type}: {extensions}', [
                    'type' => $config['label'],
                    'extensions' => implode(', ', array_map(static fn(string $extension) => ".$extension", $extensions)),
                ]),
            ];
        }

        // Conditions use the current editor values, including unsaved changes to the selected kinds.
        $hasExtensions = $conditions ? 'allowedKinds && (' . implode(' || ', $conditions) . ')' : 'false';

        return [
            '$el' => 'div',
            'if' => 'restrictFiles',
            'attrs' => ['aria-live' => 'polite'],
            'children' => [
                [
                    '$el' => 'pk-alert',
                    'if' => $hasExtensions,
                    'attrs' => [
                        'variant' => 'neutral',
                        'size' => 'sm',
                        'announce' => 'off',
                        'heading' => Craft::t('formie', 'Permitted extensions'),
                    ],
                    'children' => [
                        ['$el' => 'ul', 'children' => $items],
                    ],
                ],
                [
                    '$el' => 'pk-alert',
                    'if' => '!(' . $hasExtensions . ')',
                    'attrs' => ['variant' => 'warning', 'size' => 'sm', 'announce' => 'off'],
                    'children' => Craft::t('formie', 'No file extensions are permitted. Select at least one file type allowed by Craft.'),
                ],
            ],
        ];
    }

    private function _getAllowedExtensions(): array
    {
        return $this->_getPermittedExtensions();
    }

    private function _getPermittedExtensions(?array $allowedKinds = null): array
    {
        $allowedKinds ??= $this->allowedKinds;

        if (!is_array($allowedKinds)) {
            return [];
        }

        $extensions = [];
        $allKinds = Assets::getAllowedFileKinds();
        $allowedFileExtensions = Craft::$app->getConfig()->getGeneral()->allowedFileExtensions;

        foreach ($allowedKinds as $allowedKind) {
            if (!isset($allKinds[$allowedKind])) {
                continue;
            }

            foreach ($allKinds[$allowedKind]['extensions'] as $extension) {
                if (in_array($extension, $allowedFileExtensions, true)) {
                    $extensions[] = $extension;
                }
            }
        }

        return array_values(array_unique($extensions));
    }

    private function _submissionContentKey(Submission $submission): string
    {
        $paramName = (string)$this->requestParamName($submission);
        $namespace = trim($submission->getFieldParamNamespace(), '.');

        if ($namespace !== '' && str_starts_with($paramName, $namespace . '.')) {
            return substr($paramName, strlen($namespace) + 1);
        }

        return $paramName;
    }

    private function _defineUploadManagerFieldSlotTag(
        string $key,
        RenderContext $context,
        string $id,
        string $dataId,
        array $errors,
        float|int $sizeMaxLimit,
        float|int $minFileSize,
        float|int|string|null $maxFiles,
    ): ?SlotTag {
        $uploadEndpoint = UrlHelper::frontEndActionUrl('formie/file-upload/upload');
        $deleteEndpoint = UrlHelper::frontEndActionUrl('formie/file-upload/delete');
        $hydrateEndpoint = UrlHelper::frontEndActionUrl('formie/file-upload/hydrate');
        $validationAttributes = ValidationMessagesHelper::fileUploadValidationBrowserAttributes(
            $this,
            (int)$maxFiles,
            (float)$minFileSize,
            (float)$sizeMaxLimit,
        );
        $sharedAttributes = array_merge([
            'data-formie-upload-manager' => true,
            'data-formie-upload-key' => $id,
            'data-formie-input-id' => $dataId,
            'data-formie-input-type' => 'upload-manager',
            'data-formie-size-min-limit' => $minFileSize,
            'data-formie-size-max-limit' => $sizeMaxLimit,
            'data-formie-file-limit' => $maxFiles,
            'data-formie-file-upload-upload-endpoint' => $uploadEndpoint,
            'data-formie-file-upload-delete-endpoint' => $deleteEndpoint,
            'data-formie-file-upload-hydrate-endpoint' => $hydrateEndpoint,
            'data-formie-input-error-state' => $errors ? true : false,
        ], $validationAttributes);

        if ($key === 'fieldDropzone') {
            return SlotTag::make('div')
                // The Browse button is the keyboard control and carries the instructions, so the dropzone isn't a tab stop.
                ->core($sharedAttributes)
                ->theme([
                    'class' => [
                        'formie-upload-manager-dropzone',
                        $errors ? 'formie-input-error' : false,
                    ],
                ]);
        }

        if ($key === 'fieldBrowseButton') {
            return SlotTag::make('button')
                ->core([
                    'type' => 'button',
                    'data-formie-upload-manager-browse' => true,
                    'aria-describedby' => $this->hasInstructions() ? "{$id}-instructions" : null,
                ])
                ->theme([
                    'class' => [
                        'formie-button',
                        'formie-upload-manager-browse-button',
                    ],
                ]);
        }

        if ($key === 'fieldBrowseInput') {
            return SlotTag::make('input')
                ->core([
                    'type' => 'file',
                    'multiple' => $maxFiles != 1,
                    'accept' => $this->getAccept(),
                    'data-formie-upload-manager-input' => true,
                    // Picker only: value is cleared after selection. Required is owned by
                    // the status input + uploadManagerRequired, not this control.
                    'data-formie-validation-skip' => true,
                    'tabindex' => -1,
                ])
                ->theme([
                    'class' => [
                        'formie-sr-only',
                    ],
                ]);
        }

        if ($key === 'fieldValidationStatus') {
            $required = $context->field?->required ?? false;

            return SlotTag::make('input')
                ->core(array_merge([
                    'type' => 'text',
                    'value' => '',
                    'readonly' => true,
                    'tabindex' => -1,
                    'aria-hidden' => true,
                    'data-formie-input' => true,
                    'data-formie-upload-manager-status' => true,
                    'data-formie-validation-required' => $required ? 'true' : null,
                ], $required ? [
                    'required' => true,
                ] : []))
                ->theme([
                    'class' => [
                        'formie-sr-only',
                    ],
                ]);
        }

        if ($key === 'fieldFileList') {
            return SlotTag::make('ul')
                ->core([
                    'data-formie-upload-manager-list' => true,
                ])
                ->theme([
                    'class' => [
                        'formie-upload-manager-list',
                    ],
                ]);
        }

        if ($key === 'fieldFileItem') {
            return SlotTag::make('li')
                ->core([
                    'data-formie-upload-manager-item' => true,
                ])
                ->theme([
                    'class' => [
                        'formie-upload-manager-item',
                    ],
                ]);
        }

        if ($key === 'fieldFileName') {
            return SlotTag::make('span')
                ->core([
                    'data-formie-upload-manager-filename' => true,
                ])
                ->theme([
                    'class' => [
                        'formie-upload-manager-filename',
                    ],
                ]);
        }

        if ($key === 'fieldFileProgress') {
            return SlotTag::make('progress')
                ->core([
                    'data-formie-upload-manager-progress' => true,
                    'max' => 100,
                    'value' => 0,
                ])
                ->theme([
                    'class' => [
                        'formie-upload-manager-progress',
                    ],
                ]);
        }

        if ($key === 'fieldFileRemoveButton') {
            return SlotTag::make('button')
                ->core([
                    'type' => 'button',
                    'data-formie-upload-manager-remove' => true,
                    'aria-label' => Craft::t('formie', 'Remove file'),
                    'title' => Craft::t('formie', 'Remove file'),
                    'data-formie-icon' => 'close',
                ])
                ->theme([
                    'class' => [
                        'formie-button',
                        'formie-button-icon',
                        'formie-upload-manager-remove-button',
                    ],
                ]);
        }

        if ($key === 'fieldFileError') {
            return SlotTag::make('span')
                ->core([
                    'data-formie-upload-manager-error' => true,
                    'role' => 'alert',
                ])
                ->theme([
                    'class' => [
                        'formie-upload-manager-error',
                    ],
                ]);
        }

        return null;
    }
}
