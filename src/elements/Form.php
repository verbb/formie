<?php
namespace verbb\formie\elements;

use verbb\formie\Formie;
use verbb\formie\content\ContentEncryption;
use verbb\formie\base\FieldInterface;
use verbb\formie\base\FormDefaultableTrait;
use verbb\formie\base\FormInterface;
use verbb\formie\base\OptionsField;
use verbb\formie\base\ParentFieldInterface;
use verbb\formie\base\QuestionnaireFieldInterface;
use verbb\formie\client\bootstrap\models\FormDefinition;
use verbb\formie\client\models\LoadContext;
use verbb\formie\compatibility\theme\LegacyThemeClasses;
use verbb\formie\conditions\ConditionGraph;
use verbb\formie\deprecations\FormDeprecations;
use verbb\formie\elements\actions\DuplicateForm;
use verbb\formie\elements\actions\MoveFormToGroup;
use verbb\formie\elements\actions\SetFormStatus;
use verbb\formie\elements\conditions\FormCondition;
use verbb\formie\elements\db\FormQuery;
use verbb\formie\elements\db\SubmissionQuery;
use verbb\formie\enums\CompletionBehavior;
use verbb\formie\events\ModifyFormSlotTagEvent;
use verbb\formie\fields\Group;
use verbb\formie\fields\Quiz;
use verbb\formie\fields\Survey;
use verbb\formie\helpers\ArrayHelper;
use verbb\formie\helpers\ConditionsHelper;
use verbb\formie\helpers\CpSubmissionFieldConditions;
use verbb\formie\helpers\FieldAttributesHelper;
use verbb\formie\helpers\FormSerializer;
use verbb\formie\helpers\HandleHelper;
use verbb\formie\helpers\Html;
use verbb\formie\helpers\IntegrationSecrets;
use verbb\formie\helpers\References;
use verbb\formie\helpers\RichTextHelper;
use verbb\formie\helpers\RuntimeConfigurationMigration;
use verbb\formie\helpers\SchemaHelper;
use verbb\formie\helpers\SpamProtectionEditor;
use verbb\formie\helpers\StringHelper;
use verbb\formie\helpers\SubmissionLimitHelper;
use verbb\formie\helpers\Table;
use verbb\formie\helpers\UrlHelper;
use verbb\formie\helpers\ValidationHelper;
use verbb\formie\helpers\Variables;
use verbb\formie\models\BrowserModule;
use verbb\formie\models\BrowserModuleManifest;
use verbb\formie\models\FieldLayout as FormLayout;
use verbb\formie\models\FieldLayoutPage;
use verbb\formie\models\FieldLayoutPageSettings;
use verbb\formie\models\FormGroup;
use verbb\formie\models\FormInstanceConfig;
use verbb\formie\models\FormSettings;
use verbb\formie\models\FormStatus;
use verbb\formie\models\FormTemplate;
use verbb\formie\models\LayoutSaveContext;
use verbb\formie\models\Notification;
use verbb\formie\models\ResolvedTheme;
use verbb\formie\models\SlotTag;
use verbb\formie\models\StencilData;
use verbb\formie\models\SubmissionConfig;
use verbb\formie\models\SubmissionStatus;
use verbb\formie\records\Form as FormRecord;
use verbb\formie\references\ReferenceMigration;
use verbb\formie\services\CompletionResolver;
use verbb\formie\services\Permissions;
use verbb\formie\services\RuntimeConfiguration;
use verbb\formie\services\SubmissionGrants;
use verbb\formie\services\SubmissionStatuses;
use verbb\formie\theme\context\RenderContext;

use Craft;
use craft\base\Element;
use craft\db\Query;
use craft\elements\actions\Delete;
use craft\elements\actions\Edit;
use craft\elements\actions\Restore;
use craft\elements\conditions\ElementConditionInterface;
use craft\elements\Entry;
use craft\elements\User;
use craft\enums\CmsEdition;
use craft\errors\InvalidPluginException;
use craft\events\DefineElementHtmlEvent;
use craft\helpers\Cp;
use craft\helpers\DateTimeHelper;
use craft\helpers\Db;
use craft\helpers\Json;
use craft\helpers\Session;
use craft\i18n\Locale;
use craft\models\FieldLayout;
use craft\validators\HandleValidator;
use craft\web\View;

use yii\base\Exception;
use yii\base\InvalidConfigException;
use yii\validators\Validator;
use yii\web\BadRequestHttpException;
use yii\web\View as YiiView;

use Generator;
use DateTime;
use DateTimeZone;
use RuntimeException;
use Throwable;

use Twig\Error\RuntimeError;

class Form extends Element implements FormInterface
{
    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        // Craft’s own jobs, such as a queued resave, use this in their names, where an error would stop the rest of the queue.
        // Formie’s translations aren’t available while it’s disabled.
        return Formie::$plugin ? Craft::t('formie', 'Form') : 'Form';
    }

    public static function refHandle(): ?string
    {
        // Craft doesn’t load the Forms field or form links while Formie is disabled, so its waiting “Replacing form relations” jobs
        // would finish without replacing anything. Craft asks for this in each one, so they fail here instead and can be retried.
        if (!Formie::$plugin) {
            throw new InvalidPluginException('formie', 'Form relations can’t be replaced while Formie is disabled.');
        }

        return 'form';
    }

    public static function trackChanges(): bool
    {
        return true;
    }

    public static function hasTitles(): bool
    {
        return true;
    }

    public static function hasStatuses(): bool
    {
        return Formie::$plugin->getFormStatuses()->hasConfiguredStatuses();
    }

    public static function statuses(): array
    {
        if (!static::hasStatuses()) {
            return [];
        }

        return Formie::$plugin->getFormStatuses()->getStatusesArray();
    }

    public static function isLocalized(): bool
    {
        return false;
    }

    public static function translatableRootProperties(): array
    {
        return ['title'];
    }

    public static function find(): FormQuery
    {
        return new FormQuery(static::class);
    }

    public static function createCondition(): ElementConditionInterface
    {
        return Craft::createObject(FormCondition::class, [static::class]);
    }

    public static function gqlTypeNameByContext(mixed $context): string
    {
        return $context->handle . '_Form';
    }

    public static function gqlScopesByContext(mixed $context): array
    {
        return ['formieForms.' . $context->uid];
    }

    public static function defineSources(?string $context = null): array
    {
        $currentUser = Craft::$app->getUser()->getIdentity();
        $permissions = Formie::$plugin->getPermissions();
        $canAccessAllForms = $permissions->hasGlobalFormAccess($currentUser);

        $sources = [];

        if ($canAccessAllForms) {
            $sources[] = [
                'key' => '*',
                'label' => Craft::t('formie', 'All Forms'),
                'defaultSort' => ['title', 'desc'],
            ];
        }

        $groups = Formie::$plugin->getFormGroups()->getAllGroups();
        $visibleGroups = [];
        $propagation = Formie::$plugin->getFormSitePropagation();
        $activeSiteId = null;

        if ($propagation->isEnabled()) {
            $requestedSite = Cp::requestedSite();
            $activeSiteId = (int)($requestedSite?->id ?? Craft::$app->getSites()->getCurrentSite()->id);
        }

        foreach ($groups as $group) {
            if ($canAccessAllForms
                || ($currentUser && (
                    $currentUser->can($permissions->scopedPermission(Permissions::PERM_MANAGE_FORMS, $permissions->groupScope($group->handle)))
                    || $currentUser->can($permissions->scopedPermission(Permissions::PERM_VIEW_FORMS, $permissions->groupScope($group->handle)))
                ))
            ) {
                if ($activeSiteId && !$propagation->isGroupAvailableForSite($group, $activeSiteId)) {
                    continue;
                }

                $visibleGroups[] = $group;
            }
        }

        if ($visibleGroups) {
            $sources[] = ['heading' => Craft::t('formie', 'Groups')];
        }

        foreach ($visibleGroups as $group) {
            $sources[] = [
                'key' => "group:{$group->uid}",
                'label' => $group->name,
                'data' => [
                    'handle' => $group->handle,
                    'group-id' => $group->id,
                ],
                'criteria' => ['groupId' => $group->id],
            ];
        }

        $canAccessUngrouped = $canAccessAllForms || ($currentUser && (
            $currentUser->can($permissions->scopedPermission(Permissions::PERM_MANAGE_FORMS, $permissions->groupScope(Permissions::GROUP_UNGROUPED)))
            || $currentUser->can($permissions->scopedPermission(Permissions::PERM_VIEW_FORMS, $permissions->groupScope(Permissions::GROUP_UNGROUPED)))
        ));

        if ($canAccessUngrouped && $visibleGroups) {
            $sources[] = [
                'key' => 'ungrouped',
                'label' => Craft::t('formie', 'Ungrouped'),
                'data' => ['handle' => 'ungrouped'],
                'criteria' => ['groupId' => ':empty:'],
            ];
        }

        // Legacy per-form UID grants (or dedicated per-form permissions) may not map to a group source.
        if (!$sources && $currentUser) {
            $accessibleFormIds = $permissions->getAccessibleFormIds($currentUser);

            if ($accessibleFormIds) {
                $sources[] = [
                    'key' => 'accessible',
                    'label' => Craft::t('formie', 'My forms'),
                    'defaultSort' => ['title', 'desc'],
                ];
            }
        }

        return self::filterSidebarSources($sources);
    }

    public static function filterSidebarSources(array $sources): array
    {
        return array_values(array_filter(
            $sources,
            fn(array $source) => !self::_isFormStatusSidebarSource($source),
        ));
    }

    public static function defineElementChipHtml(DefineElementHtmlEvent $event): void
    {
        $element = $event->element;

        if (!($element instanceof self)) {
            return;
        }

        // Remove the quik-edit ability
        $event->html = str_replace(['data-editable'], [''], $event->html);
    }

    protected static function defineActions(?string $source = null): array
    {
        $actions = [];

        $canDeleteForms = Craft::$app->getUser()->checkPermission('formie-deleteForms');

        $actions[] = DuplicateForm::class;

        // Only offer moving forms when the user can manage at least one destination.
        if (Formie::$plugin->getFormGroups()->getAllGroups() && MoveFormToGroup::getTargetOptions()) {
            $actions[] = MoveFormToGroup::class;
        }

        if (Formie::$plugin->getFormStatuses()->getAllStatuses()) {
            $actions[] = SetFormStatus::class;
        }

        if ($canDeleteForms) {
            $actions[] = [
                'type' => Delete::class,
                'confirmationMessage' => Craft::t('formie', 'Are you sure you want to delete the selected forms?'),
                'successMessage' => Craft::t('formie', 'Forms deleted.'),
            ];
        }

        $actions[] = [
            'type' => Restore::class,
            'successMessage' => Craft::t('formie', 'Forms restored.'),
            'partialSuccessMessage' => Craft::t('formie', 'Some forms restored.'),
            'failMessage' => Craft::t('formie', 'Forms not restored.'),
        ];

        return $actions;
    }

    protected static function defineTableAttributes(): array
    {
        $attributes = [
            'title' => ['label' => Craft::t('app', 'Name')],
            'id' => ['label' => Craft::t('app', 'ID')],
            'handle' => ['label' => Craft::t('app', 'Handle')],
        ];

        if (Craft::$app->getIsMultiSite()) {
            $attributes['sites'] = ['label' => Craft::t('app', 'Sites')];
        }

        if (static::hasStatuses()) {
            $attributes['status'] = ['label' => Craft::t('formie', 'Form Status')];
        }

        return $attributes + [
            'template' => ['label' => Craft::t('app', 'Template')],
            'pageCount' => ['label' => Craft::t('formie', 'Page Count')],
            'usageCount' => ['label' => Craft::t('formie', 'Usage Count')],
            'dateCreated' => ['label' => Craft::t('app', 'Date Created')],
            'dateUpdated' => ['label' => Craft::t('app', 'Date Updated')],
            'createdBy' => ['label' => Craft::t('formie', 'Created By')],
            'updatedBy' => ['label' => Craft::t('formie', 'Updated By')],
        ];
    }

    protected static function defineDefaultTableAttributes(string $source): array
    {
        $attributes = ['title'];

        if (static::hasStatuses()) {
            $attributes[] = 'status';
        }

        return array_merge($attributes, [
            'handle',
            'template',
            'dateCreated',
            'dateUpdated',
        ]);
    }

    protected static function defineSearchableAttributes(): array
    {
        return ['title', 'handle'];
    }

    protected static function defineSortOptions(): array
    {
        return [
            'title' => Craft::t('app', 'Name'),
            'handle' => Craft::t('app', 'Handle'),
            [
                'label' => Craft::t('app', 'Page Count'),
                'orderBy' => 'pageCount',
                'attribute' => 'pageCount',
            ],
            [
                'label' => Craft::t('app', 'Date Created'),
                'orderBy' => 'elements.dateCreated',
                'attribute' => 'dateCreated',
            ],
            [
                'label' => Craft::t('app', 'Date Updated'),
                'orderBy' => 'elements.dateUpdated',
                'attribute' => 'dateUpdated',
            ],
            [
                'label' => Craft::t('app', 'ID'),
                'orderBy' => 'elements.id',
                'attribute' => 'id',
            ],
        ];
    }

    private static function _isFormStatusSidebarSource(array $source): bool
    {
        if (str_starts_with($source['key'] ?? '', 'formStatus:')) {
            return true;
        }

        if (array_key_exists('heading', $source) && ($source['heading'] ?? '') === Craft::t('formie', 'Form Statuses')) {
            return true;
        }

        return isset($source['criteria']['formStatusId']);
    }


    // Constants
    // =========================================================================

    public const BUILDER_ENTITY_TYPE_FORM = 'form';
    public const BUILDER_ENTITY_TYPE_STENCIL = 'stencil';

    public const EVENT_MODIFY_SLOT_TAG = 'modifySlotTag';
    public const EVENT_MODIFY_HTML_TAG = 'modifyHtmlTag';

    private const RELATIONS_TOKEN_VERSION = 1;
    private const RELATIONS_TOKEN_PURPOSE = 'form-relations';


    // Traits
    // =========================================================================

    use FormDefaultableTrait;
    use FormDeprecations;


    // Properties
    // =========================================================================

    //  Properties
    // =========================================================================

    public ?string $handle = null;
    public ?int $layoutId = null;
    public ?int $templateId = null;
    public ?int $groupId = null;
    public ?int $formStatusId = null;
    public ?int $sourceSiteId = null;
    public ?int $redirectEntryId = null;
    public ?int $redirectEntrySiteId = null;
    public ?int $defaultStatusId = null;
    public string $dataRetention = 'forever';
    public ?string $dataRetentionValue = null;
    public string $userDeletedAction = 'retain';
    public string $fileUploadsAction = 'retain';
    public ?int $createdById = null;
    public ?int $updatedById = null;
    public ?FormSettings $settings = null;
    public string $builderEntityType = self::BUILDER_ENTITY_TYPE_FORM;
    public ?int $pageCount = null;
    public ?LayoutSaveContext $layoutSaveContext = null;

    private ?FormInstanceConfig $_instanceConfig = null;
    private bool $_instanceEstablished = false;
    private ?string $_revisionRedirectUrl = null;
    private ?FieldLayout $_fieldLayout = null;
    private ?FormLayout $_formLayout = null;
    private ?FormTemplate $_template = null;
    private ?FormGroup $_group = null;
    private ?FormStatus $_formStatus = null;
    private ?SubmissionStatus $_defaultStatus = null;
    private ?Entry $_redirectEntry = null;
    private ?array $_notifications = null;
    private ?FieldLayoutPage $_currentPage = null;
    private ?Submission $_currentSubmission = null;
    private ?Submission $_editingSubmission = null;
    private ?string $_formId = null;
    private ?int $_renderSequence = null;
    private array $_relations = [];
    private ?string $_actionUrl = null;
    private ?string $_draftContext = null;
    private ?string $_requestToken = null;
    private ?string $_submissionEditToken = null;
    private bool $_resumeTokenHydrated = false;
    private bool $_routeContextHydrated = false;
    private bool $_submissionStorageHydrated = false;
    private array $_submitData = [];
    private array $_pendingSubmissionMetadata = [];
    private array $_previousGroupFieldUids = [];
    private array $_pendingStencilTranslations = [];
    private array $_submissionsToDelete = [];
    private array $_submissionIdsToDelete = [];
    private array $_uploadsToDelete = [];
    private array $_chosenAssetsToDelete = [];
    private ?string $_sessionKey = null;
    private static array $_renderSequenceCounters = [];


    // Public Methods
    // =========================================================================

    public function __construct($config = [])
    {
        // Config normalization
        if (array_key_exists('settings', $config)) {
            if (is_string($config['settings'])) {
                $config['settings'] = new FormSettings(Json::decodeIfJson($config['settings']));
            }

            if (!($config['settings'] instanceof FormSettings)) {
                $config['settings'] = new FormSettings();
            }
        } else {
            $config['settings'] = new FormSettings();
        }

        parent::__construct($config);
    }

    public function __toString(): string
    {
        return (string)$this->title;
    }

    public function init(): void
    {
        parent::init();

        if ($this->settings instanceof FormSettings) {
            $this->settings->setForm($this);
        }
    }

    public function getScenario()
    {
        // Only set to "live" after creating the form. Otherwise Form Template fields validate.
        if ($this->id) {
            $newLayoutId = $this->templateId;
            $savedLayoutId = (new Query())
                ->select(['templateId'])
                ->from(['{{%formie_forms}}'])
                ->where(['id' => $this->id])
                ->scalar();

            // To make things more complicated, we need to check if we're applying a new template, and not validate
            // immediately, only on next save. This is because the UI needs to catch up once the form template has changed.
            if (!$savedLayoutId || (!$newLayoutId && $savedLayoutId)) {
                return self::SCENARIO_ESSENTIALS;
            }

            return self::SCENARIO_LIVE;
        }

        return parent::getScenario();
    }

    public function canSave(User $user): bool
    {
        if (parent::canSave($user)) {
            return true;
        }

        return Formie::$plugin->getPermissions()->canManageForm($user, $this);
    }

    public function safeAttributes(): array
    {
        // The form builder checks permissions for these itself, which Craft's own actions don't.
        return array_values(array_diff(parent::safeAttributes(), [
            'templateId',
            'groupId',
            'formStatusId',
            'sourceSiteId',
            'redirectEntryId',
            'redirectEntrySiteId',
            'defaultStatusId',
            'formLayout',
            'settings',
            'notifications',
        ]));
    }

    public function canView(User $user): bool
    {
        if (parent::canView($user)) {
            return true;
        }

        return Formie::$plugin->getPermissions()->canViewForm($user, $this);
    }

    public function canDelete(User $user): bool
    {
        if (parent::canDelete($user)) {
            return true;
        }

        return Formie::$plugin->getPermissions()->canDeleteForm($user, $this);
    }

    public function canDuplicate(User $user): bool
    {
        if (parent::canDuplicate($user)) {
            return true;
        }

        return Formie::$plugin->getPermissions()->canDuplicateForm($user, $this);
    }

    public function getActionMenuItems(): array
    {
        $actions = parent::getActionMenuItems();

        // Remove some actions Craft adds by default
        foreach ($actions as $key => $action) {
            if (str_starts_with($action['id'] ?? '', 'action-edit-')) {
                unset($actions[$key]);
            }
        }

        return array_values($actions);
    }

    public function getSettings(): ?FormSettings
    {
        return $this->settings;
    }

    public function getHandle(): ?string
    {
        return $this->handle;
    }

    public function validateFormSettings(): void
    {
        $settings = $this->getSettings();

        if ($settings && !$settings->validate()) {
            foreach ($settings->getErrors() as $key => $error) {
                $this->addError('settings.' . $key, $error[0]);
            }
        }
    }

    public function getFormLayout(): FormLayout
    {
        if ($this->_formLayout) {
            return $this->_formLayout;
        }

        if (!$this->layoutId) {
            return $this->_formLayout = new FormLayout();
        }

        return $this->_formLayout = (Formie::$plugin->getFields()->getLayoutById($this->layoutId) ?? new FormLayout());
    }

    public function setFormLayout(FormLayout $formLayout): void
    {
        $this->_formLayout = $formLayout;
    }

    public function validateFormLayout(): void
    {
        $formLayout = $this->getFormLayout();

        try {
            (new ConditionGraph())->orderedFields($this);
        } catch (RuntimeException $exception) {
            $this->addError('formLayout', $exception->getMessage());
        }

        if (!$formLayout->validate()) {
            ValidationHelper::addPrefixedErrors($this, $formLayout->getErrors());
        } else {
            $this->layoutSaveContext?->markGraphValidated();
        }
    }

    public function getFieldLayout(): ?FieldLayout
    {
        if ($this->_fieldLayout !== null) {
            return $this->_fieldLayout;
        }

        try {
            $template = $this->getTemplate();
        } catch (InvalidConfigException) {
            // The entry type was probably deleted
            return null;
        }

        if (!$template) {
            return null;
        }

        return $this->_fieldLayout = $template->getFieldLayout();
    }

    public function getTemplate(): ?FormTemplate
    {
        if (!$this->_template) {
            if ($this->templateId) {
                $this->_template = Formie::$plugin->getFormTemplates()->getTemplateById($this->templateId);
            } else {
                return null;
            }
        }

        return $this->_template;
    }

    public function setTemplate(?FormTemplate $template): void
    {
        if ($template) {
            $this->_template = $template;
            $this->templateId = $template->id;
        } else {
            $this->_template = $this->templateId = null;
        }
    }

    public function getGroup(): ?FormGroup
    {
        if (!$this->_group) {
            if ($this->groupId) {
                $this->_group = Formie::$plugin->getFormGroups()->getGroupById($this->groupId);
            } else {
                return null;
            }
        }

        return $this->_group;
    }

    public function setGroup(?FormGroup $group): void
    {
        if ($group) {
            $this->_group = $group;
            $this->groupId = $group->id;
        } else {
            $this->_group = $this->groupId = null;
        }
    }

    public function getFormStatusModel(): ?FormStatus
    {
        if (!$this->_formStatus) {
            $this->_formStatus = Formie::$plugin->getFormStatuses()->resolveStatus($this->formStatusId);
        }

        return $this->_formStatus;
    }

    public function setFormStatus(?FormStatus $formStatus): void
    {
        if ($formStatus) {
            $this->_formStatus = $formStatus;
            $this->formStatusId = $formStatus->id;
        } else {
            $this->_formStatus = $this->formStatusId = null;
        }
    }

    public function getFormStatusId(): ?int
    {
        return $this->formStatusId;
    }

    public function getStatus(): ?string
    {
        if (!static::hasStatuses()) {
            return parent::getStatus();
        }

        $handle = $this->getFormStatusModel()?->handle;

        if (is_string($handle) && $handle !== '') {
            return $handle;
        }

        $firstHandle = array_key_first(static::statuses());

        if (is_string($firstHandle) && $firstHandle !== '') {
            return $firstHandle;
        }

        return parent::getStatus();
    }

    public function getDefaultStatus(): ?SubmissionStatus
    {
        if (!$this->_defaultStatus) {
            if ($this->defaultStatusId) {
                $this->_defaultStatus = Formie::$plugin->getSubmissionStatuses()->getStatusById($this->defaultStatusId);
            } else {
                $this->_defaultStatus = Formie::$plugin->getSubmissionStatuses()->getDefaultStatusOrFirst();
            }
        }

        // Check if for whatever reason there isn't a default status - create it
        if ($this->_defaultStatus === null) {
            // But check for admin changes, as it's a project config setting change to make.
            if (Craft::$app->getConfig()->getGeneral()->allowAdminChanges) {
                $projectConfig = Craft::$app->getProjectConfig();

                // Maybe the project config didn't get applied? Check for existing values
                // This can likely be removed later, as this fix is already in place when installing Formie
                $statuses = $projectConfig->get(SubmissionStatuses::CONFIG_SUBMISSION_STATUSES_KEY, true) ?? [];

                foreach ($statuses as $statusUid => $statusData) {
                    $projectConfig->processConfigChanges(SubmissionStatuses::CONFIG_SUBMISSION_STATUSES_KEY . '.' . $statusUid, true);
                }

                // If there's _still_ not a status, just go ahead and create it...
                $this->_defaultStatus = Formie::$plugin->getSubmissionStatuses()->getDefaultStatusOrFirst();

                if ($this->_defaultStatus === null) {
                    $this->_defaultStatus = new SubmissionStatus([
                        'name' => 'New',
                        'handle' => 'new',
                        'color' => 'turquoise',
                        'sortOrder' => 1,
                        'isDefault' => 1,
                    ]);

                    Formie::$plugin->getSubmissionStatuses()->saveStatus($this->_defaultStatus);
                }
            }
        }

        $this->_ensureDefaultStatusAllowed();

        return $this->_defaultStatus;
    }

    public function setDefaultStatus(?SubmissionStatus $status): void
    {
        if ($status) {
            $this->_defaultStatus = $status;
            $this->defaultStatusId = $status->id;
        } else {
            $this->_defaultStatus = $this->defaultStatusId = null;
        }
    }

    public function getCreatedBy(): ?User
    {
        if (!$this->createdById) {
            return null;
        }

        return Craft::$app->getUsers()->getUserById($this->createdById);
    }

    public function getUpdatedBy(): ?User
    {
        if (!$this->updatedById) {
            return null;
        }

        return Craft::$app->getUsers()->getUserById($this->updatedById);
    }

    public function getCreatedByLabel(): string
    {
        return $this->_getFormUserLabel($this->getCreatedBy());
    }

    public function getUpdatedByLabel(): string
    {
        return $this->_getFormUserLabel($this->getUpdatedBy());
    }

    public function getFormMetaDetails(): ?array
    {
        if (!$this->id) {
            return null;
        }

        $formatter = Craft::$app->getFormatter();

        return [
            'createdBy' => $this->_getFormUserMeta($this->getCreatedBy()),
            'updatedBy' => $this->_getFormUserMeta($this->getUpdatedBy()),
            'dateCreated' => $formatter->asDatetime($this->dateCreated, Locale::LENGTH_SHORT),
            'dateUpdated' => $formatter->asDatetime($this->dateUpdated, Locale::LENGTH_SHORT),
        ];
    }

    public function getDefaultSubmissionTitle(?Submission $submission = null): string
    {
        $format = trim((string)($this->settings->submissionTitleFormat ?? ''));

        if ($submission !== null && $format !== '') {
            $parsed = trim(References::parseContent($format, $submission));

            if ($parsed !== '') {
                return $parsed;
            }
        }

        $timeZone = Craft::$app->getTimeZone();
        $now = new DateTime('now', new DateTimeZone($timeZone));

        return $now->format('Y-m-d H:i');
    }

    public function getDirtyAttributes(): array
    {
        // This is here to prompt Blitz that a change has been made on the form when it saves
        // because the form settings don't use delta updates, which Blitz relies on. Keep an eye on
        // what potential issues this might bring up...
        $this->setDirtyAttributes(['title']);

        return parent::getDirtyAttributes();
    }

    public function getFormBuilderConfig(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'handle' => $this->handle,
            'errors' => $this->getErrors(),
            'templateId' => $this->templateId,
            'groupId' => $this->groupId,
            'formStatusId' => $this->getFormStatusModel()?->id,
            'defaultStatusId' => $this->defaultStatusId,
            'pages' => $this->getFormLayout()->getFormBuilderConfig(),
            'settings' => $this->getSettings()->getFormBuilderConfig(),
        ];
    }

    public function getNotificationsConfig(): array
    {
        return Formie::$plugin->getNotifications()->getNotificationsConfig($this->getNotifications());
    }

    public function getCpEditConfig(): array
    {
        $moduleManifest = Formie::$plugin->getBrowserModuleManifestBuilder()->buildForSurface($this, BrowserModule::SURFACE_CP_EDIT);

        return [
            'formId' => (string)$this->id,
            'handle' => $this->handle,
            'pages' => array_map(static function(FieldLayoutPage $page) {
                return $page->getCpEditConfig();
            }, $this->getPages()),
            'settings' => [
                'currentPageId' => (string)($this->getCurrentPage()?->id ?? ''),
                'errorMessage' => $this->getFrontendErrorMessage(),
                'loadingIndicator' => (string)($this->settings->loadingIndicator ?? ''),
                'loadingIndicatorText' => (string)($this->settings->loadingIndicatorText ?? ''),
                'progressCalculation' => (string)$this->settings->progressCalculation,
                'scrollToTop' => (bool)$this->settings->scrollToTop,
                'submitMethod' => (string)$this->settings->submitMethod,
                'validationOnFocus' => (bool)$this->settings->validationOnFocus,
                'validationOnSubmit' => (bool)$this->settings->validationOnSubmit,
                'disableSubmitButtonUntilValid' => (bool)$this->settings->disableSubmitButtonUntilValid,
            ],
            'modules' => $moduleManifest->toArray(),
        ];
    }

    public function getClientRenderedDefinition(LoadContext $context): FormDefinition
    {
        $moduleManifest = Formie::$plugin->getBrowserModuleManifestBuilder()->buildForSurface($this, BrowserModule::SURFACE_CLIENT_RENDERED);
        $pages = array_map(function(FieldLayoutPage $page, int $index) {
            return $page->getClientRenderedDefinition($this, $index);
        }, $this->getPages(), array_keys($this->getPages()));
        $pages = $this->_applyBrowserModuleReferences($pages, $moduleManifest);

        return new FormDefinition([
            'id' => (string)$this->id,
            'handle' => (string)$this->handle,
            'title' => $this->title,
            'locale' => $context->locale,
            'siteId' => $context->siteId,
            'settings' => [
                'initialPageId' => (string)($this->getPages()[0]->id ?? ''),
                'submitMethod' => 'ajax',
                'validation' => [
                    'onBlur' => (bool)$this->settings->validationOnFocus,
                    'onSubmit' => (bool)$this->settings->validationOnSubmit,
                    'disableSubmitUntilValid' => (bool)$this->settings->disableSubmitButtonUntilValid,
                    'formErrorMessage' => $this->getFrontendErrorMessage(),
                    'errorAriaLive' => Formie::$plugin->getSettings()->errorAriaLive,
                ],
                'progress' => [
                    'enabled' => $this->hasMultiplePages(),
                    'calculation' => (string)$this->settings->progressCalculation,
                    // Whether the form shows its progress bar, and where, as server-rendered forms do.
                    'display' => $this->hasMultiplePages() && (bool)$this->settings->displayPageProgress,
                    'position' => (string)$this->settings->progressPosition,
                    'valuePosition' => (string)$this->settings->progressValuePosition,
                ],
                'displayCurrentPageTitle' => (bool)$this->settings->displayCurrentPageTitle,
                // Client-rendered forms have no templates, so they use these for their own buttons.
                'strings' => [
                    'addRow' => Craft::t('formie', 'Add another row'),
                    'remove' => Craft::t('formie', 'Remove'),
                    'removeRow' => Craft::t('formie', 'Remove row'),
                    'clear' => Craft::t('formie', 'Clear'),
                    'clearSignature' => Craft::t('formie', 'Clear signature'),
                    'progress' => Craft::t('formie', 'Progress'),
                    'moveUp' => Craft::t('formie', 'Move up'),
                    'moveDown' => Craft::t('formie', 'Move down'),
                    // Text limit counters, as ICU plural messages the client formats with the count.
                    'textLimitCharactersAllowed' => Craft::t('formie', '{count, plural, one{character allowed} other{characters allowed}}'),
                    'textLimitCharactersLeft' => Craft::t('formie', '{count, plural, one{character left} other{characters left}}'),
                    'textLimitCharactersOver' => Craft::t('formie', '{count, plural, one{character over limit} other{characters over limit}}'),
                    'textLimitWordsAllowed' => Craft::t('formie', '{count, plural, one{word allowed} other{words allowed}}'),
                    'textLimitWordsLeft' => Craft::t('formie', '{count, plural, one{word left} other{words left}}'),
                    'textLimitWordsOver' => Craft::t('formie', '{count, plural, one{word over limit} other{words over limit}}'),
                ],
            ],
            'pages' => $pages,
            'modules' => $moduleManifest->toArray(),
            'submission' => [
                'endpoint' => UrlHelper::frontEndActionUrl('formie/client/submissions/submit'),
                'method' => 'POST',
                'encoding' => 'application/json',
                'uploadEndpoint' => UrlHelper::frontEndActionUrl('formie/file-upload/upload'),
                'actions' => ['back', 'save', 'submit'],
                'response' => [
                    'successMessageMode' => 'inline',
                    'redirectMode' => 'same-tab',
                ],
            ],
        ]);
    }

    public function getFrontendErrorMessage(): string
    {
        $message = $this->settings->errorMessage;

        if ($message->isEmpty()) {
            return '';
        }

        return $message->toHtml(null, true);
    }

    public function getPages(): array
    {
        return $this->getFormLayout()->getPages();
    }

    public function getEnabledRows(): array
    {
        return $this->getFormLayout()?->getEnabledRows() ?? [];
    }

    public function getEnabledFields(): array
    {
        return $this->getFormLayout()?->getEnabledFields() ?? [];
    }

    public function getFieldsRecursively(): array
    {
        return $this->getFormLayout()?->getFieldsRecursively() ?? [];
    }

    public function getRows(): array
    {
        return $this->getFormLayout()->getRows();
    }

    public function getFields(): array
    {
        return $this->getFormLayout()->getFields();
    }

    public function getFieldByHandle(string $handle): ?FieldInterface
    {
        return $this->getFormLayout()->getFieldByHandle($handle);
    }

    public function getFieldById(int $id): ?FieldInterface
    {
        return $this->getFormLayout()->getFieldById($id);
    }

    public function hasFieldConditions(): bool
    {
        // Conditions switched on with no rules render nothing for the browser to attach to.
        foreach ($this->getFields() as $field) {
            if ($field->enableConditions && $field->conditions()->rules) {
                return true;
            }

            if ($field instanceof ParentFieldInterface) {
                foreach ($field->getFields() as $nestedField) {
                    if ($nestedField->enableConditions && $nestedField->conditions()->rules) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    public function hasButtonConditions(): bool
    {
        foreach ($this->getPages() as $page) {
            if ($page->getPageSettings()->enableNextButtonConditions) {
                return true;
            }
        }

        return false;
    }

    public function hasPageConditions(): bool
    {
        foreach ($this->getPages() as $page) {
            if ($page->getPageSettings()->enablePageConditions) {
                return true;
            }
        }

        return false;
    }

    public function hasConditions(): bool
    {
        return $this->hasFieldConditions() || $this->hasButtonConditions() || $this->hasPageConditions();
    }

    public function getCpSubmissionFieldConditions(): string
    {
        $pluginDefault = Formie::$plugin->getSettings()->defaultCpSubmissionFieldConditions;

        return CpSubmissionFieldConditions::normalize($this->settings->cpSubmissionFieldConditions, $pluginDefault);
    }

    public function cpSubmissionFollowsFieldConditions(): bool
    {
        return $this->getCpSubmissionFieldConditions() !== CpSubmissionFieldConditions::SHOW_ALL;
    }

    public function cpSubmissionUsesMutedFieldConditions(): bool
    {
        return $this->getCpSubmissionFieldConditions() === CpSubmissionFieldConditions::MUTED;
    }

    public function hasMultiplePages(): bool
    {
        return count($this->getPages()) > 1;
    }

    public function getCurrentPage(): ?FieldLayoutPage
    {
        $this->_hydrateCurrentSubmissionFromRouteContext();
        $this->_hydrateCurrentSubmissionFromStorage();

        if ($this->_currentPage) {
            return $this->_currentPage;
        }

        $pages = $this->getPages();

        if (!$pages) {
            return null;
        }

        return $pages[0];
    }

    public function getPreviousPage(?FieldLayoutPage $currentPage = null, ?Submission $submission = null, bool $defaultToFirst = false): ?FieldLayoutPage
    {
        $pages = $this->getPages();

        if (!$currentPage) {
            $currentPage = $this->getCurrentPage();
        }

        $currentKey = end($pages);

        if ($currentPage) {
            while ($currentKey && !$this->_isSamePage($currentKey, $currentPage)) {
                prev($pages);
                $currentKey = current($pages);
            }
        }

        $prev = prev($pages);

        // Handle if the next page should be conditionally skipped
        if ($prev && $submission && $prev->isConditionallyHidden($submission)) {
            // Call again to get the next non-hidden page.
            $prev = $this->getPreviousPage($prev, $submission, $defaultToFirst);
        }

        // Check to see if we've gone past the first page
        if (!$prev && $defaultToFirst) {
            return $pages[0] ?? null;
        }

        return $prev ?: null;
    }

    public function getNextPage(?FieldLayoutPage $currentPage = null, ?Submission $submission = null): ?FieldLayoutPage
    {
        $pages = $this->getPages();

        if (!$currentPage) {
            $currentPage = $this->getCurrentPage();
        }

        $currentKey = reset($pages);

        if ($currentPage) {
            while ($currentKey && !$this->_isSamePage($currentKey, $currentPage)) {
                next($pages);
                $currentKey = current($pages);
            }
        }

        $next = next($pages);

        // Handle if the next page should be conditionally skipped
        if ($next && $submission && $next->isConditionallyHidden($submission)) {
            // Call again to get the next non-hidden page.
            $next = $this->getNextPage($next, $submission);
        }

        return $next ?: null;
    }

    public function getCurrentPageIndex(?FieldLayoutPage $currentPage = null): int
    {
        $pages = $this->getPages();

        if (!$currentPage) {
            $currentPage = $this->getCurrentPage();
        }

        // Return the index of the current page, in all our pages. Just for convenience
        if ($currentPage) {
            $index = array_search($currentPage->id, ArrayHelper::getColumn($pages, 'id'), true);

            if ($index) {
                return $index;
            }
        }

        return 0;
    }

    public function getPageProgressPercent(?FieldLayoutPage $page = null): int
    {
        $pages = $this->getPages();
        $totalPages = count($pages);

        if ($totalPages < 1) {
            return 0;
        }

        $pageIndex = $this->getCurrentPageIndex($page);
        $mode = $this->settings->progressCalculation === 'page-position' ? 'page-position' : 'completion';

        if ($mode === 'page-position') {
            return (int)round((($pageIndex + 1) / $totalPages) * 100);
        }

        return (int)round(($pageIndex / $totalPages) * 100);
    }

    public function getPageIndex(?FieldLayoutPage $page = null): ?int
    {
        $pages = $this->getPages();

        // Return the index of the page, in all our pages. Just for convenience
        if ($page) {
            return array_search($page->id, ArrayHelper::getColumn($pages, 'id'), true);
        }

        return null;
    }

    public function setCurrentPage(?FieldLayoutPage $page = null): void
    {
        $this->_currentPage = $page;
    }

    public function resetCurrentPage(): void
    {
        $this->_currentPage = null;
    }

    /**
     * Whether `$currentPage` is the last *reachable* page in the flow.
     *
     * Pass `$submission` whenever conditions matter: `getNextPage()` only skips
     * conditionally hidden pages when a submission is provided. Without it, a
     * structurally later (but hidden) page still counts as “next”, so callers
     * that decide final submit / full validation can wrongly treat a last
     * *visible* page as mid-flow (#2927).
     */
    public function isLastPage(?FieldLayoutPage $currentPage = null, ?Submission $submission = null): bool
    {
        return !((bool)$this->getNextPage($currentPage, $submission));
    }

    /**
     * Whether `$currentPage` is the first *reachable* page in the flow.
     *
     * Same submission contract as {@see isLastPage()} / {@see getPreviousPage()}.
     */
    public function isFirstPage(?FieldLayoutPage $currentPage = null, ?Submission $submission = null): bool
    {
        return !((bool)$this->getPreviousPage($currentPage, $submission));
    }

    public function getCurrentSubmission(): ?Submission
    {
        $this->_hydrateCurrentSubmissionFromRouteContext();
        $this->_hydrateCurrentSubmissionFromStorage();

        // If we have a current submission in the session, use that
        if ($this->_currentSubmission) {
            return $this->_currentSubmission;
        }

        // Or, if we're editing a submission
        if ($this->_editingSubmission) {
            return $this->_currentSubmission = $this->_editingSubmission;
        }

        $this->_hydrateCurrentSubmissionFromSubmissionGrant();

        if ($this->_currentSubmission) {
            return $this->_currentSubmission;
        }

        return null;
    }

    public function setCurrentSubmission(?Submission $submission): void
    {
        $this->_currentSubmission = $submission;
        $this->_submissionStorageHydrated = $submission !== null;
    }

    public function setDraftContext(mixed $context): void
    {
        if ($context === null) {
            $this->_draftContext = null;

            return;
        }

        $value = trim((string)$context);
        $this->_draftContext = $value !== '' ? $value : null;
    }

    public function getDraftContext(): ?string
    {
        if ($this->_draftContext !== null) {
            return $this->_draftContext;
        }

        $request = Craft::$app->getRequest();

        if ($request->getIsConsoleRequest()) {
            return null;
        }

        $siteId = (int)Craft::$app->getSites()->getCurrentSite()->id;
        $path = trim((string)$request->getPathInfo(), '/');
        $path = $path !== '' ? $path : '__home__';

        return "url:{$siteId}:{$path}";
    }

    public function getDraftContextToken(): ?string
    {
        $context = $this->getDraftContext();

        if ($context === null) {
            return null;
        }

        $payload = Json::encode([
            'context' => $context,
            'formId' => (int)$this->id,
            'siteId' => (int)Craft::$app->getSites()->getCurrentSite()->id,
        ]);

        $key = Craft::$app->getConfig()->getGeneral()->securityKey;
        $encrypted = Craft::$app->getSecurity()->encryptByKey($payload, $key);

        if (!is_string($encrypted) || $encrypted === '') {
            return null;
        }

        return base64_encode($encrypted);
    }

    public function resolveDraftContextToken(?string $token): ?string
    {
        if (!is_string($token) || trim($token) === '') {
            return null;
        }

        $decoded = base64_decode($token, true);

        if (!is_string($decoded) || $decoded === '') {
            return null;
        }

        $decrypted = false;

        foreach ([Craft::$app->getConfig()->getGeneral()->securityKey, ...ContentEncryption::legacyKeys()] as $key) {
            $decrypted = Craft::$app->getSecurity()->decryptByKey($decoded, $key);

            if (is_string($decrypted)) {
                break;
            }
        }

        if (!is_string($decrypted) || $decrypted === '') {
            return null;
        }

        $payload = Json::decodeIfJson($decrypted);

        if (!is_array($payload)) {
            return null;
        }

        $context = isset($payload['context']) && is_string($payload['context']) ? trim($payload['context']) : null;
        $formId = isset($payload['formId']) ? (int)$payload['formId'] : null;
        $siteId = isset($payload['siteId']) ? (int)$payload['siteId'] : null;
        $currentSiteId = (int)Craft::$app->getSites()->getCurrentSite()->id;

        if ($context === null || $context === '') {
            return null;
        }

        if ($formId !== null && (int)$this->id !== 0 && $formId !== (int)$this->id) {
            return null;
        }

        // Action URLs have no site path, so on a site with a path prefix they run on the primary site. The form is still
        // looked up on the site the page posted, so a token from that page matches the form's site instead.
        if ($siteId !== null && $siteId !== $currentSiteId && $siteId !== (int)$this->siteId) {
            return null;
        }

        return $context;
    }

    public function getSubmitStateIdentity(): string
    {
        $context = $this->getDraftContext();
        $handle = $this->handle ?: 'form';

        if (!$context) {
            return $handle;
        }

        return "{$handle}:ctx:" . hash('sha256', $context);
    }

    public function getSubmitStateKey(): string
    {
        $key = $this->getSubmitStateIdentity();

        if ($this->_formId) {
            $key .= ':rid:' . hash('sha256', $this->_formId);
        }

        return $key;
    }

    public function getSubmitData(): array
    {
        return $this->_submitData;
    }

    public function addSubmitData(array $value): void
    {
        $this->_submitData[] = $value;
    }

    public function getFlashNamespace(): string
    {
        return 'flash:' . hash('sha256', $this->getSubmitStateKey());
    }

    public function resetCurrentSubmission(): void
    {
        $this->resetCurrentPage();

        $this->_currentSubmission = null;
        $this->_submissionStorageHydrated = false;
    }

    public function setSubmission(?Submission $submission): void
    {
        $this->_editingSubmission = $submission;
        $this->_submissionEditToken = null;
    }

    public function isEditingSubmission(): bool
    {
        return (bool)$this->_editingSubmission;
    }

    public function getSubmissionEditToken(): ?string
    {
        if (!$this->_editingSubmission?->id || !$this->_editingSubmission->uid) {
            return null;
        }

        if ($this->_submissionEditToken === null) {
            $this->_submissionEditToken = Formie::$plugin->getSubmissionGrants()->issue($this->_editingSubmission, ($this->_editingSubmission->isIncomplete ? SubmissionGrants::CONTINUE : SubmissionGrants::REVISE))?->token;
        }

        return $this->_submissionEditToken;
    }

    public function getActionUrl(): string
    {
        // In case people want to use `setSubmission()` but not change the endpoint so integrations will fire.
        if ($this->_actionUrl) {
            return $this->_actionUrl;
        }

        // If editing a submission, assume we're saving, not submitting. Unless this is an incomplete submission
        if ($this->isEditingSubmission() && !$this->_editingSubmission->isIncomplete) {
            return 'formie/submissions/save-submission';
        }

        return 'formie/submissions/submit';
    }

    public function setActionUrl(string $url): void
    {
        // In case people want to use `setSubmission()` but not change the endpoint so integrations will fire.
        $this->_actionUrl = $url;
    }

    public function getRelations(): string
    {
        if ($values = $this->_relations) {
            $cipher = Craft::$app->getSecurity()->encryptByKey(Json::encode([
                'version' => self::RELATIONS_TOKEN_VERSION,
                'purpose' => self::RELATIONS_TOKEN_PURPOSE,
                'formUid' => $this->uid,
                'siteUid' => Craft::$app->getSites()->getCurrentSite()->uid,
                'relations' => $values,
            ]), Craft::$app->getConfig()->getGeneral()->securityKey);

            return 'base64:' . base64_encode('crypt:' . $cipher);
        }

        return '';
    }

    public function setRelations(array $elements = []): void
    {
        foreach ($elements as $element) {
            $this->_relations[] = [
                'id' => $element['id'],
                'siteId' => $element['siteId'],
                'type' => $element::class,
            ];
        }
    }

    public function getRelationsFromRequest()
    {
        if (Craft::$app->getRequest()->getIsConsoleRequest()) {
            return null;
        }

        $value = (string)Craft::$app->getRequest()->getBodyParam('relations', '');

        if ($value === '') {
            return null;
        }

        $decoded = str_starts_with($value, 'base64:') ? base64_decode(substr($value, 7), true) : false;

        if (!is_string($decoded) || !str_starts_with($decoded, 'crypt:')) {
            throw new BadRequestHttpException('Invalid form relations token.');
        }

        foreach ([Craft::$app->getConfig()->getGeneral()->securityKey, ...ContentEncryption::legacyKeys()] as $key) {
            $plain = Craft::$app->getSecurity()->decryptByKey(substr($decoded, 6), $key);

            if (is_string($plain)) {
                return $this->_decodeRelationsToken($plain);
            }
        }

        throw new BadRequestHttpException('This form has expired. Please reload the page.');
    }

    public function getNotifications(): ?array
    {
        if ($this->_notifications === null) {
            $this->_notifications = Formie::$plugin->getNotifications()->getFormNotifications($this);
        }

        return $this->_notifications;
    }

    public function setNotifications(array $notifications): void
    {
        $this->_notifications = $notifications;
    }

    public function getEnabledNotifications(): array
    {
        return ArrayHelper::where($this->getNotifications(), 'enabled', true);
    }

    public function validateNotifications(): void
    {
        foreach ($this->getNotifications() as $notificationIndex => $notification) {
            if (!$notification->validate()) {
                foreach ($notification->getErrors() as $key => $error) {
                    $this->addError("notifications.$notificationIndex.$key", $error[0]);
                }
            }
        }
    }

    public function setRedirectUrl(string $value): void
    {
        $this->setSettings(['redirectUrl' => $value]);
        $this->replaceInstanceConfig($this->getInstanceConfig()->withCompletionRedirectOverride($value));
    }

    public function getCompletionRedirectOverride(): ?string
    {
        return $this->getInstanceConfig()->completionRedirectOverride;
    }

    /**
     * The redirect the template set on this render, which a front-end edit of a completed submission uses.
     * Edits restore the instance config saved with the submission, so this is kept apart from it.
     *
     * @internal
     */
    public function getRevisionRedirectUrl(): ?string
    {
        return $this->_revisionRedirectUrl;
    }

    /**
     * @internal
     */
    public function setRevisionRedirectUrl(?string $value): void
    {
        $this->_revisionRedirectUrl = $value !== '' ? $value : null;
    }

    /** @deprecated Use redirectEntryId. */
    public function getSubmitActionEntryId(): ?int
    {
        return $this->redirectEntryId;
    }

    /** @deprecated Use redirectEntryId. */
    public function setSubmitActionEntryId(?int $value): void
    {
        $this->redirectEntryId = $value;
    }

    /** @deprecated Use redirectEntrySiteId. */
    public function getSubmitActionEntrySiteId(): ?int
    {
        return $this->redirectEntrySiteId;
    }

    /** @deprecated Use redirectEntrySiteId. */
    public function setSubmitActionEntrySiteId(?int $value): void
    {
        $this->redirectEntrySiteId = $value;
    }

    public function getRedirectUrl(bool $checkLastPage = true, bool $includeQueryString = true): string
    {
        $submission = $this->getCurrentSubmission();

        if (!$submission) {
            $submission = new Submission();
            $submission->setForm(clone $this);
        }

        // Preserve the Formie 3 template contract without making the terminal
        // completion resolver responsible for visitor page navigation.
        if ($checkLastPage && $this->settings->submitMethod === 'page-reload' && !$this->isLastPage(null, $submission)) {
            return '';
        }

        return (new CompletionResolver())
            ->resolve($this, $submission, false, $includeQueryString)
            ->url ?? '';
    }

    public function getRedirectEntry(): ?Entry
    {
        if (!$this->redirectEntryId) {
            return null;
        }

        if (!$this->_redirectEntry) {
            $siteId = $this->redirectEntrySiteId ?: '*';

            $this->_redirectEntry = Craft::$app->getEntries()->getEntryById($this->redirectEntryId, $siteId);
        }

        return $this->_redirectEntry;
    }

    public function setRedirectEntry(Entry $entry): void
    {
        $this->_redirectEntry = $entry;
    }

    public function getGqlTypeName(): string
    {
        return static::gqlTypeNameByContext($this);
    }

    public function getPageFieldErrors(Submission $submission): array
    {
        $errors = [];

        foreach ($this->getPages() as $page) {
            $errors[$page->id] = $page->getFieldErrors($submission);
        }

        return array_filter($errors);
    }

    public function renderTemplate(array|string $components, array $variables = []): string
    {
        $view = Craft::$app->getView();

        // Normalise the components to allow for a single component
        if (!is_array($components)) {
            $components = [$components];
        }

        // Check for form templates, and a custom set of templates
        if (($template = $this->getTemplate()) && $template->useCustomTemplates && $template->template) {
            // Find the first available, resolved template in potential multiple components
            foreach ($components as $component) {
                $path = $template->template . DIRECTORY_SEPARATOR . $component;

                // Ensure that the path exists in site templates
                if ($view->doesTemplateExist($path, View::TEMPLATE_MODE_SITE)) {
                    return $view->renderTemplate($path, $variables, View::TEMPLATE_MODE_SITE);
                }
            }
        }

        // Otherwise, fall back on the default Formie templates.
        // Find the first available, resolved template in potential multiple components
        foreach ($components as $component) {
            $templatePath = 'formie/_special/form-template' . DIRECTORY_SEPARATOR . $component;

            // Note we need to include `.html` for default templates, because of users potentially setting `defaultTemplateExtensions`
            // which would be unable to find our templates if they disallow `.html`.
            // Check for `form.html` or `form/index.html` because we have to try resolving on our own...
            $paths = [
                $templatePath . '.html',
                $templatePath . DIRECTORY_SEPARATOR . 'index.html',

                // Also include searching the component path itself, for custom fields that don't resolve to Formie
                $component,
            ];

            foreach ($paths as $path) {
                if ($view->doesTemplateExist($path, View::TEMPLATE_MODE_CP)) {
                    return $view->renderTemplate($path, $variables, View::TEMPLATE_MODE_CP);
                }
            }
        }

        return '';
    }

    public function getRenderId(bool $useCache = true): string
    {
        if ($this->_formId && $useCache) {
            return $this->_formId;
        }

        // Keep render identity deterministic per render-slot instance (state identity + sequence),
        // so it stays stable across redirect reloads while avoiding collisions for duplicates.
        $handle = $this->handle ?: 'form';
        $stateHash = substr(hash('sha256', $this->getSubmitStateIdentity()), 0, 10);
        $this->_renderSequence = $this->_nextRenderSequence();

        return $this->_formId = "formie-{$handle}-{$stateHash}-{$this->_renderSequence}";
    }

    public function setRenderId(string $value): void
    {
        $this->_formId = $value;
        $this->_renderSequence = null;
    }

    public function renderSlotTag(string $key, RenderContext $context): ?SlotTag
    {
        $tag = $this->defineSlotTag($key, $context);
        LegacyThemeClasses::apply($tag, $key, $context);
        $tag = Formie::$plugin->getThemeConfigService()->applyFormTagConfig($this, $key, $tag, $context);
        $beforeAttributes = $tag?->attributes ?? [];

        $event = new ModifyFormSlotTagEvent([
            'form' => $this,
            'tag' => $tag,
            'key' => $key,
            'context' => $context->toArray(),
        ]);

        $this->trigger(static::EVENT_MODIFY_SLOT_TAG, $event);
        $this->triggerDeprecatedHtmlTagEvent($event);

        $event->tag?->captureTrustedEventResult($beforeAttributes);

        return $event->tag;
    }

    public function getThemeConfig(): array
    {
        return $this->_getResolvedTheme()->config;
    }

    public function getThemeConfigItem(string $key): array|bool|null
    {
        return $this->_getResolvedTheme()->getConfigItem($key);
    }

    public function getBrowserThemeClassMap(): array
    {
        return $this->_getResolvedTheme()->browserClassMap;
    }

    public function getFrontendTemplateOption(string $option): bool
    {
        $output = true;

        if ($template = $this->getTemplate()) {
            $output = (bool)$template->$option;
        }

        return $output;
    }

    public function getFrontendTemplateLocation(string $location)
    {
        $output = null;

        if ($location === 'outputCssLocation') {
            $output = FormTemplate::PAGE_HEADER;
        }

        if ($location === 'outputJsLocation') {
            $output = FormTemplate::PAGE_FOOTER;
        }

        if ($template = $this->getTemplate()) {
            $output = $template->$location;
        }

        return $output;
    }

    public function getSessionKey(): ?string
    {
        return $this->_sessionKey;
    }

    public function setSessionKey(?string $value): void
    {
        if ($this->_sessionKey !== $value) {
            $this->_submissionStorageHydrated = false;
        }

        $this->_sessionKey = $value;
    }

    public function __clone()
    {
        parent::__clone();
        $this->_requestToken = null;
        (new RuntimeConfiguration())->isolate($this);
    }

    public function getInstanceConfig(): FormInstanceConfig
    {
        return $this->_instanceConfig ??= new FormInstanceConfig();
    }

    public function isInstanceEstablished(): bool
    {
        return $this->_instanceEstablished;
    }

    public function markInstanceEstablished(): void
    {
        $this->_instanceEstablished = true;
    }

    public function replaceInstanceConfig(FormInstanceConfig $config): void
    {
        $this->_requestToken = null;
        $this->_instanceConfig = $config;
        (new RuntimeConfiguration())->apply($this, $config);
    }

    public function setSettings(array $settings): void
    {
        $runtime = new RuntimeConfiguration();
        $settings = RuntimeConfigurationMigration::migrate($settings);
        $settings = $runtime->validateSettings($this->settings, $settings, $runtime::FORM_SETTINGS, 'form');

        if (isset($settings['completionBehavior'])) {
            CompletionBehavior::from($settings['completionBehavior']);
        }

        if (isset($settings['integrations'])) {
            $filtered = Formie::$plugin->getIntegrations()->filterAllIntegrationFormSettings($settings['integrations'], false);

            foreach ($settings['integrations'] as $handle => $values) {
                if (!isset($filtered[$handle]) || array_diff_key($values, $filtered[$handle])) {
                    throw new RuntimeError('Unknown integration or forbidden runtime settings: ' . $handle);
                }
            }

            foreach ($filtered as $handle => $values) {
                $filtered[$handle] = $runtime->validateIntegrationSettings($handle, $values);
            }

            $settings['integrations'] = $filtered;
        }

        $config = $this->getInstanceConfig()->with('form', $settings);

        // A template setting `redirectUrl` alone means "redirect here", as it did in Formie 3, whatever the form's After Completion setting.
        if (array_key_exists('redirectUrl', $settings) && !array_key_exists('completionBehavior', $settings)) {
            $redirectUrl = (string)$settings['redirectUrl'];
            $config = $config->withCompletionRedirectOverride($redirectUrl !== '' ? $redirectUrl : null);
            $this->setRevisionRedirectUrl($redirectUrl);
        }

        $this->replaceInstanceConfig($config);
    }

    public function setPageSettings(int|string $handleOrIndex, array $settings): void
    {
        $target = null;

        foreach ($this->getPages() as $index => $page) {
            if ($index === $handleOrIndex || $page->handle === $handleOrIndex || $page->uid === $handleOrIndex) {
                $target = $page;

                break;
            }
        }

        if (!$target) {
            throw new RuntimeError('Unknown runtime page target: ' . $handleOrIndex);
        }

        $runtime = new RuntimeConfiguration();
        $settings = $runtime->validateSettings($target->getPageSettings(), $settings, $runtime::PAGE_SETTINGS, 'page ' . $handleOrIndex);
        $this->replaceInstanceConfig($this->getInstanceConfig()->with('pages', [$target->uid => $settings]));
    }

    public function setFieldSettings(string $handle, array $settings): void
    {
        $runtime = new RuntimeConfiguration();
        $field = $runtime->findField($this, $handle);
        $settings = RuntimeConfigurationMigration::migrate($settings, get_class($field));
        $settings = FieldAttributesHelper::applyToFieldSettings($settings, $field->containerAttributes, $field->inputAttributes);
        $settings = $runtime->validateSettings($field, $settings, $field->runtimeOverridableSettings(), 'field ' . $handle);

        if ($field instanceof OptionsField) {
            $settings = OptionsField::normalizeSnapshotFieldSettings($settings);
        }

        $this->replaceInstanceConfig($this->getInstanceConfig()->with('fields', [$field->uid => $settings]));
    }

    public function setIntegrationSettings(string $handle, array $settings): void
    {
        $filtered = Formie::$plugin->getIntegrations()->filterAllIntegrationFormSettings([$handle => $settings], false);

        if (!isset($filtered[$handle]) || array_diff_key($settings, $filtered[$handle])) {
            throw new RuntimeError('Unknown integration or forbidden runtime settings: ' . $handle);
        }

        $filtered[$handle] = (new RuntimeConfiguration())->validateIntegrationSettings($handle, $filtered[$handle]);
        $this->replaceInstanceConfig($this->getInstanceConfig()->with('form', ['integrations' => $filtered]));
    }

    public function getSnapshotData(?string $key = null): array
    {
        $data = SubmissionConfig::capture($this->getInstanceConfig());

        return $key === null ? $data : ($data[$key] ?? []);
    }

    public function setSubmissionMetadata(array $data): void
    {
        if (Craft::$app->getRequest()->getIsConsoleRequest() || !$data) {
            return;
        }

        $this->_pendingSubmissionMetadata = ArrayHelper::merge($this->_pendingSubmissionMetadata, $data);
    }

    public function pullPendingSubmissionMetadata(): array
    {
        $pending = $this->_pendingSubmissionMetadata;
        $this->_pendingSubmissionMetadata = [];

        return $pending;
    }

    public function resetSnapshotData(): void
    {
        // Compatibility accessor: instance configuration never lives in PHP session.
    }

    public function getRequestToken(): string
    {
        if (is_string($this->_requestToken) && trim($this->_requestToken) !== '') {
            return $this->_requestToken;
        }

        $requestToken = Formie::$plugin->getSubmissionGuards()->issueRequestToken($this);
        $this->_requestToken = $requestToken;

        return $requestToken;
    }

    public function setRequestToken(?string $requestToken): void
    {
        if (!is_string($requestToken)) {
            return;
        }

        $requestToken = trim($requestToken);

        if ($requestToken === '') {
            return;
        }

        $this->_requestToken = $requestToken;
    }

    public function resetRequestToken(): void
    {
        $this->_requestToken = null;
    }

    public function isAvailable(): bool
    {
        if ($this->settings->requireUser) {
            if (!Craft::$app->getUser()->getIdentity()) {
                return false;
            }
        }

        if ($this->settings->scheduleForm) {
            if (!$this->isScheduleActive()) {
                return false;
            }
        }

        if (SubmissionLimitHelper::shouldCloseFormByLimit($this)) {
            return false;
        }

        return true;
    }

    public function isScheduleActive(): bool
    {
        return !$this->isBeforeSchedule() && !$this->isAfterSchedule();
    }

    public function isBeforeSchedule(): bool
    {
        if ($this->settings->scheduleForm && $this->settings->scheduleFormStart) {
            return !DateTimeHelper::isInThePast($this->settings->scheduleFormStart);
        }

        return false;
    }

    public function isAfterSchedule(): bool
    {
        if ($this->settings->scheduleForm && $this->settings->scheduleFormEnd) {
            return DateTimeHelper::isInThePast($this->settings->scheduleFormEnd);
        }

        return false;
    }

    public function isWithinSubmissionsLimit(?Submission $submission = null): bool
    {
        return !SubmissionLimitHelper::hasReachedLimit($this, $submission);
    }

    public function isClosedBySubmissionLimit(): bool
    {
        return SubmissionLimitHelper::shouldCloseFormByLimit($this);
    }

    public function getDuplicateAttributes(): array
    {
        // Generate a new handle, nicely
        $formHandles = (new Query())
            ->select(['handle'])
            ->from(Table::FORMIE_FORMS)
            ->column();

        $siteOverrides = Formie::$plugin->getFormSiteOverrides();
        $title = $this->title;

        // A form loaded for another site carries that site's title, which stays a translation.
        if ($this->id && $siteOverrides->isEnabled() && (int)$this->siteId !== $siteOverrides->getSourceSiteId($this)) {
            $title = $siteOverrides->resolveCanonicalFormTitle($this);
        }

        $serializer = new FormSerializer();
        $data = $serializer->prepareCopy([
            'pages' => $serializer->serializeLayout($this->getFormLayout()),
            'settings' => $this->settings->toStorageArray(),
            'notifications' => StencilData::getSerializedNotifications($this->getNotifications()),
            // Site overrides are keyed by layout identities, so they're remapped with the copied layout.
            'translations' => Formie::$plugin->getStencils()->getCopyTranslationBundles($this),
        ], 'duplicate');
        $formLayout = new FormLayout(['pages' => $data['pages']]);
        $formSettings = new FormSettings($data['settings']);
        $notifications = array_map(fn($config) => new Notification($config), $data['notifications']);
        $layoutSaveContext = new LayoutSaveContext('duplicate');
        $layoutSaveContext->remaps = $serializer->remaps;

        // Prepare new data for the duplicated form
        return [
            'handle' => HandleHelper::getUniqueHandle($formHandles, $this->handle, maxLength: HandleHelper::getMaxFormHandle()),
            'title' => Craft::t('formie', '{title} Copy', ['title' => $title]),
            'formLayout' => $formLayout,
            'notifications' => $notifications,
            'settings' => $formSettings,
            'layoutSaveContext' => $layoutSaveContext,
            'pendingStencilTranslations' => $data['translations'],
        ];
    }

    public function beforeSave(bool $isNew): bool
    {
        $settings = Formie::$plugin->getSettings();
        $fieldsService = Craft::$app->getFields();
        $userId = Craft::$app->getUser()->getId();

        if ($isNew && Craft::$app->getIsMultiSite()) {
            $creationSiteId = Formie::$plugin->getFormSitePropagation()->resolveCreationSiteIdForForm($this);

            if ($creationSiteId) {
                $this->siteId = $creationSiteId;
            }

            if (!$this->sourceSiteId) {
                $this->sourceSiteId = $creationSiteId
                    ?? (int)($this->siteId ?: Craft::$app->getSites()->getCurrentSite()->id);
            }
        }

        if ($userId) {
            if ($isNew) {
                $this->createdById = $userId;
            }

            $this->updatedById = $userId;
        }

        // Set the default template from settings, if not already set - for new forms
        if ($isNew && !$this->templateId) {
            $this->templateId = $settings->getDefaultFormTemplateId();
        }

        // Set the default status, if not set
        if (!$this->defaultStatusId) {
            $this->defaultStatusId = $this->getDefaultStatus()?->id;
        }

        if (!$this->formStatusId) {
            $this->formStatusId = Formie::$plugin->getFormStatuses()->getDefaultStatus()?->id;
        }

        // Ensure any parent validations run first
        if (!parent::beforeSave($isNew)) {
            return false;
        }

        // If a new form, apply captcha integration defaults - but not if applying a stencil
        if ($isNew && $this->layoutSaveContext?->operation !== 'stencil') {
            Formie::$plugin->getFormDefaults()->applyCaptchaDefaultsToNewForm($this);
        }

        $this->settings->integrations = ReferenceMigration::withoutDeletedFieldMappings(ReferenceMigration::integrationSlots($this->settings->integrations), $this);

        // Form-scoped data must never persist global integration credentials or endpoints.
        $integrationSettings = $this->settings->integrations ?? [];
        $this->settings->setAttributes([
            'integrations' => Formie::$plugin->getIntegrations()->filterAllIntegrationFormSettings($integrationSettings, true),
        ], false);

        // Retain old containers before saving the layout deletes removed Group fields.
        $previousFields = $isNew ? [] : (new Query())
            ->select(['ff.uid', 'f.type'])
            ->from(['ff' => Table::FORMIE_FORM_FIELDS])
            ->innerJoin(['f' => Table::FORMIE_FIELDS], '[[f.id]] = [[ff.fieldId]]')
            ->where(['ff.layoutId' => $this->layoutId])
            ->all();
        $this->_previousGroupFieldUids = array_column(array_filter(
            $previousFields,
            fn(array $field) => is_a($field['type'], Group::class, true),
        ), 'uid');

        // Re-establish persisted ownership before Craft validates the form. The same
        // context then owns validation and persistence inside Craft's transaction.
        $requestedContext = $this->layoutSaveContext;
        $context = LayoutSaveContext::forForm($this, $requestedContext?->operation ?? 'save');
        $context->trusted = $requestedContext?->trusted ?? true;
        $context->syncedFieldImport = $requestedContext?->syncedFieldImport;
        $context->syncedFieldImport?->includeLayouts($context);
        $context->remaps = $requestedContext?->remaps ?? [];
        $context->updateDefinitions = $requestedContext?->updateDefinitions ?? true;
        $context->prepareValidationGraph($this->getFormLayout());
        $this->layoutSaveContext = $context;

        return true;
    }

    public function afterSave(bool $isNew): void
    {
        $context = $this->layoutSaveContext ?? LayoutSaveContext::forForm($this);

        if (!Formie::$plugin->getFields()->saveLayout($this->getFormLayout(), $context)) {
            $this->addErrors($this->getFormLayout()->getErrors());

            throw new InvalidConfigException('Unable to save the form field layout.');
        }

        // Get the form record
        if (!$isNew) {
            $record = FormRecord::findOne($this->id);

            if (!$record) {
                throw new Exception("Invalid form ID: $this->id");
            }
        } else {
            $record = new FormRecord();
            $record->id = $this->id;
        }

        $record->handle = $this->handle;
        $storedSettings = $this->getSettings()->toStorageArray();
        $record->settings = $storedSettings;
        $record->layoutId = $this->getFormLayout()->id;
        $record->templateId = $this->templateId;
        $record->groupId = $this->groupId ?: null;
        $record->formStatusId = $this->formStatusId ?: null;
        $record->sourceSiteId = $this->sourceSiteId ?: null;
        $record->redirectEntryId = $this->redirectEntryId;
        $record->redirectEntrySiteId = $this->redirectEntrySiteId;
        $record->defaultStatusId = $this->defaultStatusId;
        $record->dataRetention = $this->dataRetention;
        $record->dataRetentionValue = $this->dataRetentionValue;
        $record->fileUploadsAction = $this->fileUploadsAction;
        $record->userDeletedAction = $this->userDeletedAction;
        $record->createdById = $this->createdById;
        $record->updatedById = $this->updatedById;

        $record->save(false);

        $this->layoutId = (int)$record->layoutId;

        // Handle notifications
        $notificationsService = Formie::$plugin->getNotifications();
        $notifications = $this->getNotifications();

        foreach ($notifications as $notification) {
            $notification->formId = $this->id;
            $notificationsService->saveNotification($notification);
        }

        // Prune deleted notifications
        if (!$isNew) {
            foreach ($notificationsService->getFormNotifications($this) as $notification) {
                if (!ArrayHelper::contains($notifications, 'id', $notification->id)) {
                    $notificationsService->deleteNotificationById($notification->id);
                }
            }
        }

        // Check if we need to update any submission content due to field changes
        Formie::$plugin->getSubmissions()->updateSubmissionContent($this, $this->_previousGroupFieldUids);

        parent::afterSave($isNew);
    }

    public function afterPropagate(bool $isNew): void
    {
        // Site rows are managed by Craft during propagation/duplication. Sync enabled sites
        // and titles once the element exists across sites to avoid duplicate inserts.
        if (Craft::$app->getIsMultiSite()) {
            Formie::$plugin->getFormSitePropagation()->syncFormSites($this);
        }

        if ($isNew && $this->_pendingStencilTranslations !== []) {
            // Stencil and copied form references can only be resolved to field definition IDs after the layout has persisted.
            Formie::$plugin->getStencils()->materializeTranslationsForForm($this);
        }

        parent::afterPropagate($isNew);
    }

    public function beforeDelete(): bool
    {
        if (!parent::beforeDelete()) {
            return false;
        }

        $this->_submissionsToDelete = [];
        $this->_submissionIdsToDelete = [];

        if ($this->hardDelete) {
            // A permanent form deletion cascades its submission records before afterDelete(). They aren't sorted, because MySQL
            // can't sort a submission wider than its sort buffer, and a form with one couldn't be deleted.
            $this->_submissionsToDelete = $this->_createCascadeSubmissionQuery()->trashed(null)->all();

            foreach ($this->_submissionsToDelete as $submission) {
                $submission->setForm($this);
            }
        } else {
            // A soft delete keeps the submission rows, so capture the set now and load it in batches afterwards
            // rather than holding every submission in memory for the whole cascade.
            $this->_submissionIdsToDelete = $this->_createCascadeSubmissionQuery()->trashed(false)->ids();
        }

        $this->_uploadsToDelete = [];
        $this->_chosenAssetsToDelete = [];

        if ($this->hardDelete && $this->fileUploadsAction === 'delete') {
            $this->_uploadsToDelete = Formie::$plugin->getFileUploads()->getUploadsForFormDeletion(
                (int)$this->id,
                array_map(static fn(Submission $submission): int => (int)$submission->id, $this->_submissionsToDelete),
            );

            foreach ($this->_submissionsToDelete as $submission) {
                array_push($this->_chosenAssetsToDelete, ...Formie::$plugin->getFileUploads()->getChosenAssetIdsForSubmissionDeletion($submission));
            }
        }

        return true;
    }

    public function afterDelete(): void
    {
        $elementsService = Craft::$app->getElements();
        $submissions = $this->_submissionsToDelete ?: $this->_eachCascadeSubmission($this->_submissionIdsToDelete, fn(SubmissionQuery $query) => $query->trashed(false));

        foreach ($submissions as $submission) {
            if (!$this->_submissionsToDelete) {
                $submission->setForm($this);
            }

            $submission->deletedWithOwner = true;

            if (!$elementsService->deleteElement($submission, $this->hardDelete)) {
                // Abort Craft's enclosing transaction rather than leave a partial cascade.
                throw new RuntimeException("Unable to delete submission ”{$submission->id}” for form ”{$this->id}”: " . Json::encode($submission->getErrors()) . ".");
            }
        }

        Formie::$plugin->getFileUploads()->deleteSubmissionUploads($this->_uploadsToDelete);
        Formie::$plugin->getFileUploads()->deleteChosenAssets($this->_chosenAssetsToDelete);

        $this->_submissionsToDelete = [];
        $this->_submissionIdsToDelete = [];
        $this->_uploadsToDelete = [];
        $this->_chosenAssetsToDelete = [];

        if ($this->hardDelete && $this->layoutId) {
            Formie::$plugin->getFields()->deleteLayoutById($this->layoutId);
        }

        parent::afterDelete();
    }

    public function beforeRestore(): bool
    {
        if (!parent::beforeRestore()) {
            return false;
        }

        $i = 0;
        $handle = $this->handle;

        while (Form::find()->withoutCpIndexScope()->handle($handle)->site('*')->unique()->status(null)->exists()) {
            $i++;
            $handle = $this->handle . $i;
        }

        // Ensure that when restoring the handle is still valid and unique
        Db::update(Table::FORMIE_FORMS, ['handle' => $handle], ['id' => $this->id]);

        $this->handle = $handle;

        return true;
    }

    public function afterRestore(): void
    {
        // Restore only submissions that were trashed with this form, loading them in batches.
        $criteria = fn(SubmissionQuery $query) => $query->trashed(true)->andWhere(['elements.deletedWithOwner' => true]);
        $submissionIds = $criteria($this->_createCascadeSubmissionQuery())->ids();
        $elementsService = Craft::$app->getElements();

        foreach ($this->_eachCascadeSubmission($submissionIds, $criteria) as $submission) {
            if (!$elementsService->restoreElement($submission)) {
                // Restore the form and its owned submissions together or roll back.
                throw new RuntimeException("Unable to restore submission ”{$submission->id}” for form ”{$this->id}”: " . Json::encode($submission->getErrors()) . ".");
            }
        }

        parent::afterRestore();
    }

    private function _createCascadeSubmissionQuery(): SubmissionQuery
    {
        // Cascade queries aren't sorted, because MySQL can't sort a submission wider than its sort buffer, and a form
        // with one couldn't be deleted, trashed or restored.
        return Submission::find()
            ->withoutCpIndexScope()
            ->formId($this->id)
            ->site('*')->unique()
            ->status(null)
            ->orderBy(null);
    }

    private function _eachCascadeSubmission(array $submissionIds, callable $criteria): Generator
    {
        // Load the IDs captured up front in batches, so the set stays the same even as earlier batches change trashed
        // state inside the same transaction. Each batch is put back in the captured order here rather than in SQL.
        foreach (array_chunk($submissionIds, 100) as $batchIds) {
            $submissions = [];

            foreach ($criteria($this->_createCascadeSubmissionQuery())->id($batchIds)->all() as $submission) {
                $submissions[$submission->id] = $submission;
            }

            foreach ($batchIds as $submissionId) {
                if (isset($submissions[$submissionId])) {
                    yield $submissions[$submissionId];
                }
            }
        }
    }

    public function defineFieldsSchema(): array
    {
        return SchemaHelper::schemaNode([
            [
                '$cmp' => 'FieldBuilder',
            ],
        ]);
    }

    public function getQuestionnaireFields(): array
    {
        $questions = [];

        foreach ($this->getFormLayout()->getFields() as $field) {
            if ($field instanceof QuestionnaireFieldInterface && $field->supportsQuestionnaireResults()) {
                $questions[] = $field;
            }

            if ($field instanceof Group) {
                foreach ($field->getFields() as $child) {
                    if ($child instanceof Survey && $child->supportsQuestionnaireResults()) {
                        $questions[] = $child;
                    }
                }
            }
        }

        return $questions;
    }

    public function hasQuestionnaireFields(): bool
    {
        return $this->getQuestionnaireFields() !== [];
    }

    public function hasQuizFields(): bool
    {
        foreach ($this->getFormLayout()->getFields() as $field) {
            if ($field instanceof Quiz) {
                return true;
            }
        }

        return false;
    }

    public function showsQuestionnaireResultsTab(): bool
    {
        return $this->hasQuestionnaireFields();
    }

    public function defineResultsSchema(): array
    {
        return SchemaHelper::schemaNode([
            [
                '$cmp' => 'QuestionnaireResults',
            ],
        ]);
    }

    public function defineFormBuilderAppearanceSchema(): array
    {
        return SchemaHelper::schemaNode([
            [
                '$el' => 'h3',
                'children' => Craft::t('formie', 'Form Appearance'),
                'attrs' => [
                    'class' => 'form-builder-h3',
                ],
            ],
            SchemaHelper::lightswitchField([
                'label' => Craft::t('formie', 'Display Form Title'),
                'instructions' => Craft::t('formie', 'Whether the title of this form should be included on the page when rendering the form.'),
                'name' => 'settings.displayFormTitle',
            ]),
            SchemaHelper::lightswitchField([
                'label' => Craft::t('formie', 'Display Current Page Title'),
                'instructions' => Craft::t('formie', 'Whether the title of the current page should be included when rendering the form.'),
                'name' => 'settings.displayCurrentPageTitle',
            ]),
            SchemaHelper::lightswitchField([
                'label' => Craft::t('formie', 'Display Page Tabs'),
                'instructions' => Craft::t('formie', 'Whether tabs of all pages should be included on the page when rendering the form. This is only applicable for forms with more than one page..'),
                'name' => 'settings.displayPageTabs',
            ]),
            SchemaHelper::lightswitchField([
                'label' => Craft::t('formie', 'Display Page Progress'),
                'instructions' => Craft::t('formie', 'Whether to show a progress bar of the page completion. This is only applicable for forms with more than one page.'),
                'name' => 'settings.displayPageProgress',
            ]),
            SchemaHelper::selectField([
                'label' => Craft::t('formie', 'Page Progress Calculation'),
                'instructions' => Craft::t('formie', 'Choose whether the progress bar should reflect completed progress or current page position.'),
                'name' => 'settings.progressCalculation',
                'options' => [
                    [
                        'value' => 'completion',
                        'label' => Craft::t('formie', 'Completion'),
                    ],
                    [
                        'value' => 'page-position',
                        'label' => Craft::t('formie', 'Page position'),
                    ],
                ],
                'if' => 'settings.displayPageProgress',
            ]),
            SchemaHelper::selectField([
                'label' => Craft::t('formie', 'Page Progress Position'),
                'instructions' => Craft::t('formie', 'Select the position of the page progress indicator in the form.'),
                'name' => 'settings.progressPosition',
                'options' => [
                    [
                        'value' => 'start',
                        'label' => Craft::t('formie', 'Start of form'),
                    ],
                    [
                        'value' => 'end',
                        'label' => Craft::t('formie', 'End of form'),
                    ],
                ],
                'if' => 'settings.displayPageProgress',
            ]),
            SchemaHelper::lightswitchField([
                'label' => Craft::t('formie', 'Scroll To Top'),
                'instructions' => Craft::t('formie', 'Whether for multi-page forms, the page should automatically scroll to the top of the next page after submission.'),
                'name' => 'settings.scrollToTop',
            ]),
            SchemaHelper::selectField([
                'label' => Craft::t('formie', 'Form Templates'),
                'instructions' => Craft::t('formie', 'Select the templates this form should use.'),
                'name' => 'templateId',
                'options' => array_merge([
                    [
                        'value' => '',
                        'label' => Craft::t('formie', 'Default Formie Template'),
                    ],
                ], array_map(function($template) {
                    return [
                        'value' => $template->id,
                        'label' => $template->name,
                    ];
                }, Formie::$plugin->getFormTemplates()->getAllTemplates())),
            ]),
            SchemaHelper::selectField([
                'label' => Craft::t('formie', 'Default Label Position'),
                'instructions' => Craft::t('formie', 'Fields will by default have their label position set to this option.'),
                'name' => 'settings.defaultLabelPosition',
                'options' => Formie::$plugin->getFields()->getLabelPositionsOptions(),
            ]),
            SchemaHelper::selectField([
                'label' => Craft::t('formie', 'Default Instructions Position'),
                'instructions' => Craft::t('formie', 'Fields will by default have their instructions position set to this option.'),
                'name' => 'settings.defaultInstructionsPosition',
                'options' => Formie::$plugin->getFields()->getInstructionsPositionsOptions(),
            ]),
            SchemaHelper::selectField([
                'label' => Craft::t('formie', 'Default Field Error Position'),
                'instructions' => Craft::t('formie', 'Fields will by default have their validation error position set to this option.'),
                'name' => 'settings.defaultErrorMessagePosition',
                'options' => Formie::$plugin->getFields()->getErrorMessagePositionsOptions(),
            ]),
            SchemaHelper::selectField([
                'label' => Craft::t('formie', 'Required Field Indicator'),
                'instructions' => Craft::t('formie', 'Select how to show required fields.'),
                'name' => 'settings.requiredIndicator',
                'options' => [
                    [
                        'value' => 'asterisk',
                        'label' => Craft::t('formie', 'Asterisk for required fields'),
                    ],
                    [
                        'value' => 'optional',
                        'label' => Craft::t('formie', 'Optional indicator for non-required fields'),
                    ],
                    [
                        'value' => 'required',
                        'label' => Craft::t('formie', 'Text indicator for required fields'),
                    ],
                ],
            ]),
        ]);
    }

    public function defineBehaviourSchema(): array
    {
        return SchemaHelper::applyTranslatableToSchema(
            SchemaHelper::schemaNode([
            [
                '$el' => 'h3',
                'children' => Craft::t('formie', 'Form Behaviour'),
                'attrs' => [
                    'class' => 'form-builder-h3',
                ],
            ],
            SchemaHelper::selectField([
                'label' => Craft::t('formie', 'Submission Method'),
                'instructions' => Craft::t('formie', 'Whether to reload the page when this form is submitted, or use Ajax to send this form without reloading the page.'),
                'name' => 'settings.submitMethod',
                'options' => [
                    [
                        'label' => Craft::t('formie', 'Page Reload (Server-side)'),
                        'value' => 'page-reload',
                    ],
                    [
                        'label' => Craft::t('formie', 'Ajax (Client-side)'),
                        'value' => 'ajax',
                    ],
                ],
                'if' => '!formBuilder.ajaxSubmissionForced && formBuilder.allowedSubmitMethods == "both"',
            ]),
            SchemaHelper::selectField([
                'label' => Craft::t('formie', 'Submission Method'),
                'instructions' => Craft::t('formie', 'Whether to reload the page when this form is submitted, or use Ajax to send this form without reloading the page.'),
                'name' => 'settings.submitMethod',
                'options' => [
                    [
                        'label' => Craft::t('formie', 'Page Reload (Server-side)'),
                        'value' => 'page-reload',
                    ],
                ],
                'if' => '!formBuilder.ajaxSubmissionForced && formBuilder.allowedSubmitMethods == "page-reload"',
            ]),
            SchemaHelper::selectField([
                'label' => Craft::t('formie', 'Submission Method'),
                'instructions' => Craft::t('formie', 'Whether to reload the page when this form is submitted, or use Ajax to send this form without reloading the page.'),
                'name' => 'settings.submitMethod',
                'options' => [
                    [
                        'label' => Craft::t('formie', 'Ajax (Client-side)'),
                        'value' => 'ajax',
                    ],
                ],
                'warning' => Craft::t('formie', 'You must use Ajax submissions when using some payment integrations in your form.'),
                'if' => 'formBuilder.ajaxSubmissionForced || formBuilder.allowedSubmitMethods == "ajax"',
            ]),
            SchemaHelper::separator(),
            [
                '$el' => 'h3',
                'children' => Craft::t('formie', 'Quiz Scoring'),
                'attrs' => [
                    'class' => 'form-builder-h3',
                ],
                'if' => 'formBuilder.hasQuizFields',
            ],
            SchemaHelper::lightswitchField([
                'label' => Craft::t('formie', 'Enable Scoring'),
                'instructions' => Craft::t('formie', 'Calculate quiz scores from correct answers and optional weighted points when submissions are completed.'),
                'name' => 'settings.scoringEnabled',
                'if' => 'formBuilder.hasQuizFields',
            ]),
            SchemaHelper::numberField([
                'label' => Craft::t('formie', 'Pass Percentage'),
                'instructions' => Craft::t('formie', 'The minimum percentage required to pass the quiz.'),
                'name' => 'settings.quizPassPercentage',
                'if' => 'formBuilder.hasQuizFields && settings.scoringEnabled',
                'min' => 0,
                'max' => 100,
            ]),
            SchemaHelper::lightswitchField([
                'label' => Craft::t('formie', 'Allow Retakes'),
                'instructions' => Craft::t('formie', 'Whether the same user or IP address can submit the quiz more than once.'),
                'name' => 'settings.quizAllowRetakes',
                'if' => 'formBuilder.hasQuizFields && settings.scoringEnabled',
            ]),
            SchemaHelper::lightswitchField([
                'label' => Craft::t('formie', 'Show Score After Submit'),
                'instructions' => Craft::t('formie', 'Include the quiz score and per-question results in the submission response after a successful submit.'),
                'name' => 'settings.quizShowScoreAfterSubmit',
                'if' => 'formBuilder.hasQuizFields && settings.scoringEnabled',
            ]),
            SchemaHelper::separator([
                'if' => 'formBuilder.hasQuizFields',
            ]),
            [
                '$el' => 'h3',
                'children' => Craft::t('formie', 'After Completion'),
                'attrs' => [
                    'class' => 'form-builder-h3',
                ],
            ],
            SchemaHelper::selectField([
                'name' => 'settings.completionBehavior',
                'label' => Craft::t('formie', 'Completion Behaviour'),
                'instructions' => Craft::t('formie', 'When this form is completed, I want to:'),
                'options' => [
                    [
                        'label' => Craft::t('formie', 'Display a message'),
                        'value' => 'message',
                    ],
                    [
                        'label' => Craft::t('formie', 'Redirect'),
                        'value' => 'redirect',
                    ],
                    [
                        'label' => Craft::t('formie', 'Reload the page'),
                        'value' => 'reload',
                    ],
                    [
                        'label' => Craft::t('formie', 'Reset form values'),
                        'value' => 'reset',
                    ],
                ],
            ]),
            SchemaHelper::selectField([
                'name' => 'settings.completionRedirectSource',
                'label' => Craft::t('formie', 'Redirect Source'),
                'instructions' => Craft::t('formie', 'Choose URL to enter a destination address, or Entry to select an entry on your site.'),
                'if' => 'settings.completionBehavior == "redirect"',
                'options' => [
                    ['label' => Craft::t('formie', 'URL'), 'value' => 'url'],
                    ['label' => Craft::t('formie', 'Entry'), 'value' => 'entry'],
                ],
            ]),
            [
                '$el' => 'div',
                'attrs' => [
                    'class' => 'form-builder-group',
                ],
                'if' => 'settings.completionBehavior == "message"',
                'children' => [
                    SchemaHelper::lightswitchField([
                        'label' => Craft::t('formie', 'Hide Form'),
                        'instructions' => Craft::t('formie', 'Whether to hide the form and only show the success message.'),
                        'name' => 'settings.hideFormAfterSubmit',
                    ]),
                    SchemaHelper::richTextField(array_merge([
                        'label' => Craft::t('formie', 'Submission Message'),
                        'instructions' => Craft::t('formie', 'This text will be shown after submission, as a success message. Leave blank to use “{message}”, translated to each site’s language.', ['message' => Craft::t('formie', 'Submission saved.')]),
                        'name' => 'settings.successMessage',
                    ], RichTextHelper::getRichTextConfig('forms.successMessage'))),
                    SchemaHelper::numberField([
                        'label' => Craft::t('formie', 'Submission Message Timeout'),
                        'instructions' => Craft::t('formie', 'The number of seconds to automatically hide the message. Leave empty to disable hiding.'),
                        'name' => 'settings.successMessageTimeout',
                    ]),
                    SchemaHelper::selectField([
                        'label' => Craft::t('formie', 'Submission Message Position'),
                        'instructions' => Craft::t('formie', 'Where to position the success message in the form, when shown.'),
                        'name' => 'settings.successMessagePosition',
                        'options' => [
                            ['label' => Craft::t('formie', 'None'), 'value' => ''],
                            ['label' => Craft::t('formie', 'Top of Form'), 'value' => 'top-form'],
                            ['label' => Craft::t('formie', 'Bottom of Form'), 'value' => 'bottom-form'],
                        ],
                    ]),
                ],
            ],
            [
                '$el' => 'div',
                'attrs' => [
                    'class' => 'form-builder-group',
                ],
                'if' => 'settings.completionBehavior == "redirect" && settings.completionRedirectSource == "entry"',
                'children' => [
                    SchemaHelper::elementSelectField([
                        'label' => Craft::t('formie', 'Redirect Entry'),
                        'instructions' => Craft::t('formie', 'Select an entry for the user to be redirected to.'),
                        'name' => 'redirectEntry',
                        'limit' => 1,
                        'elementType' => 'craft\\elements\\Entry',
                        'showSiteMenu' => true,
                    ]),
                    SchemaHelper::selectField([
                        'label' => Craft::t('formie', 'Redirect Option'),
                        'instructions' => Craft::t('formie', 'How to redirect the user after submission, whether in the same tab, or a new tab.'),
                        'name' => 'settings.redirectTarget',
                        'options' => [
                            ['label' => Craft::t('formie', 'Redirect on the same tab'), 'value' => 'same-tab'],
                            ['label' => Craft::t('formie', 'Redirect on a new tab'), 'value' => 'new-tab'],
                        ],
                    ]),
                ],
            ],
            [
                '$el' => 'div',
                'attrs' => [
                    'class' => 'form-builder-group',
                ],
                'if' => 'settings.completionBehavior == "redirect" && settings.completionRedirectSource == "url"',
                'children' => [
                    [
                        '$field' => 'redirectUrl',
                        'label' => Craft::t('formie', 'Redirect URL'),
                        'instructions' => Craft::t('formie', 'Enter the full URL that the user to be redirected to.'),
                        'name' => 'settings.redirectUrl',
                    ],
                    SchemaHelper::selectField([
                        'label' => Craft::t('formie', 'Redirect Option'),
                        'instructions' => Craft::t('formie', 'How to redirect the user after submission, whether in the same tab, or a new tab.'),
                        'name' => 'settings.redirectTarget',
                        'options' => [
                            ['label' => Craft::t('formie', 'Redirect on the same tab'), 'value' => 'same-tab'],
                            ['label' => Craft::t('formie', 'Redirect on a new tab'), 'value' => 'new-tab'],
                        ],
                    ]),
                ],
            ],
            [
                '$el' => 'div',
                'attrs' => [
                    'class' => 'form-builder-group',
                ],
                'if' => 'settings.completionBehavior == "reload"',
                'children' => Craft::t('formie', 'This will reload the page, clearing the form of values, and showing no success message.'),
            ],
            [
                '$el' => 'div',
                'attrs' => [
                    'class' => 'form-builder-group',
                ],
                'if' => 'settings.completionBehavior == "reset"',
                'children' => Craft::t('formie', 'This will clear the form of values, and showing no success message.'),
            ],
            SchemaHelper::lightswitchField([
                'label' => Craft::t('formie', 'Enable Redirect Rules'),
                'instructions' => Craft::t('formie', 'Override the action on submit when matching redirect rules apply. Rules are evaluated in order; the first match wins.'),
                'name' => 'settings.enableRedirectRules',
            ]),
            [
                '$field' => 'redirectRules',
                'name' => 'settings.redirectRules',
                'if' => 'settings.enableRedirectRules',
                'label' => Craft::t('formie', 'Redirect Rules'),
                'instructions' => Craft::t('formie', 'Configure redirect targets to apply when conditions match.'),
                'fieldOptions' => ConditionsHelper::getConditionFieldOptions([
                    'includeSubmissionDate' => true,
                    'form' => $this,
                ]),
                'conditionOptions' => ConditionsHelper::getConditionOptions(),
            ],
            SchemaHelper::selectField([
                'label' => Craft::t('formie', 'Redirect Option'),
                'instructions' => Craft::t('formie', 'How to redirect the user when a redirect rule matches, whether in the same tab, or a new tab.'),
                'name' => 'settings.redirectTarget',
                'if' => 'settings.enableRedirectRules && settings.completionBehavior != "redirect"',
                'options' => [
                    ['label' => Craft::t('formie', 'Redirect on the same tab'), 'value' => 'same-tab'],
                    ['label' => Craft::t('formie', 'Redirect on a new tab'), 'value' => 'new-tab'],
                ],
            ]),
            SchemaHelper::selectField([
                'label' => Craft::t('formie', 'Loading Indicator'),
                'instructions' => Craft::t('formie', 'Whether to show a loading indicator when submitting the form. This will be shown on the submit button.'),
                'name' => 'settings.loadingIndicator',
                'options' => [
                    ['label' => Craft::t('formie', 'None'), 'value' => ''],
                    ['label' => Craft::t('formie', 'Spinner'), 'value' => 'spinner'],
                    ['label' => Craft::t('formie', 'Text'), 'value' => 'text'],
                ],
            ]),
            SchemaHelper::textField([
                'label' => Craft::t('formie', 'Loading Indicator Text'),
                'instructions' => Craft::t('formie', 'Text shown over the submit button, when in the loading state.'),
                'name' => 'settings.loadingIndicatorText',
                'if' => 'settings.loadingIndicator == "text"',
            ]),
            SchemaHelper::separator(),
            [
                '$el' => 'h3',
                'children' => Craft::t('formie', 'Validation'),
                'attrs' => [
                    'class' => 'form-builder-h3',
                ],
            ],
            SchemaHelper::lightswitchField([
                'label' => Craft::t('formie', 'Validate Form on Submit'),
                'instructions' => Craft::t('formie', 'Whether to validate the form client-side, when the user submits the form. This will show errors as soon as the submit button is pressed. Forms will also always be validated server-side.'),
                'name' => 'settings.validationOnSubmit',
            ]),
            SchemaHelper::lightswitchField([
                'label' => Craft::t('formie', 'Validate When Typing'),
                'instructions' => Craft::t('formie', 'Whether to validate each field as the user types, so that errors will appear immediately.'),
                'name' => 'settings.validationOnFocus',
            ]),
            SchemaHelper::lightswitchField([
                'label' => Craft::t('formie', 'Disable Submit Button Until Valid'),
                'instructions' => Craft::t('formie', 'Whether to disable the submit button until the current page passes validation. This can help users identify missing required fields before submitting.'),
                'name' => 'settings.disableSubmitButtonUntilValid',
            ]),
            SchemaHelper::richTextField(array_merge([
                'label' => Craft::t('formie', 'Error Message'),
                'instructions' => Craft::t('formie', 'This text will be shown when an error on the submission occurs. Leave blank to use “{message}”, translated to each site’s language.', ['message' => Craft::t('formie', 'Couldn’t save submission due to errors.')]),
                'name' => 'settings.errorMessage',
            ], RichTextHelper::getRichTextConfig('forms.errorMessage'))),
            SchemaHelper::selectField([
                'label' => Craft::t('formie', 'Error Message Position'),
                'instructions' => Craft::t('formie', 'Where to position the error message in the form, when shown.'),
                'name' => 'settings.errorMessagePosition',
                'options' => [
                    ['label' => Craft::t('formie', 'None'), 'value' => ''],
                    ['label' => Craft::t('formie', 'Top of Form'), 'value' => 'top-form'],
                    ['label' => Craft::t('formie', 'Bottom of Form'), 'value' => 'bottom-form'],
                ],
            ]),
            SchemaHelper::separator(),
            [
                '$el' => 'h3',
                'children' => Craft::t('formie', 'Availability'),
                'attrs' => [
                    'class' => 'form-builder-h3',
                ],
            ],
            SchemaHelper::lightswitchField([
                'label' => Craft::t('formie', 'Require Logged-in User'),
                'instructions' => Craft::t('formie', 'Whether this form can be viewed only by logged-in users.'),
                'name' => 'settings.requireUser',
            ]),
            SchemaHelper::richTextField(array_merge([
                'label' => Craft::t('formie', 'Message'),
                'instructions' => Craft::t('formie', 'The message displayed to users who are not logged in.'),
                'name' => 'settings.requireUserMessage',
                'if' => 'settings.requireUser',
            ], RichTextHelper::getRichTextConfig('forms.requireUserMessage'))),
            SchemaHelper::lightswitchField([
                'label' => Craft::t('formie', 'Schedule Form'),
                'instructions' => Craft::t('formie', 'Whether this form should only be available on a schedule.'),
                'name' => 'settings.scheduleForm',
            ]),
            [
                '$el' => 'div',
                'attrs' => [
                    'class' => 'form-builder-group',
                ],
                'if' => 'settings.scheduleForm',
                'children' => [
                    SchemaHelper::dateField([
                        'label' => Craft::t('formie', 'Schedule Start Date'),
                        'instructions' => Craft::t('formie', 'Set when the form should be available from.'),
                        'name' => 'settings.scheduleFormStart',
                    ]),
                    SchemaHelper::dateField([
                        'label' => Craft::t('formie', 'Schedule End Date'),
                        'instructions' => Craft::t('formie', 'Set when the form should be available until.'),
                        'name' => 'settings.scheduleFormEnd',
                    ]),
                    SchemaHelper::richTextField(array_merge([
                        'label' => Craft::t('formie', 'Pending Message'),
                        'instructions' => Craft::t('formie', 'The message displayed when the current time is before the scheduled start date.'),
                        'name' => 'settings.scheduleFormPendingMessage',
                    ], RichTextHelper::getRichTextConfig('forms.scheduleFormPendingMessage'))),
                    SchemaHelper::richTextField(array_merge([
                        'label' => Craft::t('formie', 'Expired Message'),
                        'instructions' => Craft::t('formie', 'The message displayed when the current time is after the scheduled end date.'),
                        'name' => 'settings.scheduleFormExpiredMessage',
                    ], RichTextHelper::getRichTextConfig('forms.scheduleFormExpiredMessage'))),
                ],
            ],
            SchemaHelper::separator(),
            [
                '$el' => 'h3',
                'children' => Craft::t('formie', 'Submission Limits'),
                'attrs' => [
                    'class' => 'form-builder-h3',
                ],
            ],
            SchemaHelper::lightswitchField([
                'label' => Craft::t('formie', 'Limit Submissions'),
                'instructions' => Craft::t('formie', 'Limit how many submissions are allowed.'),
                'name' => 'settings.limitSubmissions',
            ]),
            [
                '$el' => 'div',
                'attrs' => [
                    'class' => 'form-builder-group',
                ],
                'if' => 'settings.limitSubmissions',
                'children' => [
                    SchemaHelper::selectField([
                        'label' => Craft::t('formie', 'Apply Limit To'),
                        'instructions' => Craft::t('formie', 'Choose whether the limit applies to all submissions for this form, each IP address, or each logged-in user. When limiting all submissions, the form closes once the limit is reached.'),
                        'name' => 'settings.limitSubmissionsScope',
                        'options' => [
                            ['label' => Craft::t('formie', 'All submissions for this form'), 'value' => 'form'],
                            ['label' => Craft::t('formie', 'Per IP address'), 'value' => 'ipAddress'],
                            ['label' => Craft::t('formie', 'Per logged-in user'), 'value' => 'user'],
                        ],
                    ]),
                    SchemaHelper::groupField([
                        'warning' => Craft::t('formie', 'Enable **Collect IP Addresses** in Settings → Privacy when limiting by IP address.'),
                        'if' => 'settings.limitSubmissionsScope == "ipAddress"',
                    ]),
                    SchemaHelper::groupField([
                        'warning' => Craft::t('formie', 'Enable **Collect User** in Settings → Privacy when limiting by user.'),
                        'if' => 'settings.limitSubmissionsScope == "user"',
                    ]),
                    SchemaHelper::fieldWrap([
                        'label' => Craft::t('formie', 'Allow'),
                        'instructions' => Craft::t('formie', 'The number of submissions to allow for the selected scope.'),
                        'children' => [
                            SchemaHelper::numberField([
                                'name' => 'settings.limitSubmissionsNumber',
                            ]),
                            SchemaHelper::selectField([
                                'name' => 'settings.limitSubmissionsType',
                                'options' => [
                                    ['label' => Craft::t('formie', 'all time'), 'value' => 'total'],
                                    ['label' => Craft::t('formie', 'per day'), 'value' => 'day'],
                                    ['label' => Craft::t('formie', 'per week'), 'value' => 'week'],
                                    ['label' => Craft::t('formie', 'per month'), 'value' => 'month'],
                                    ['label' => Craft::t('formie', 'per year'), 'value' => 'year'],
                                ],
                            ]),
                        ],
                    ]),
                    SchemaHelper::richTextField(array_merge([
                        'label' => Craft::t('formie', 'Message'),
                        'instructions' => Craft::t('formie', 'The message displayed when the submission limit has been reached.'),
                        'name' => 'settings.limitSubmissionsMessage',
                    ], RichTextHelper::getRichTextConfig('forms.limitSubmissionsMessage'))),
                ],
            ],
            SchemaHelper::separator(),
            [
                '$el' => 'h3',
                'children' => Craft::t('formie', 'Advanced'),
                'attrs' => [
                    'class' => 'form-builder-h3',
                ],
            ],
            SchemaHelper::lightswitchField([
                'label' => Craft::t('formie', 'Restore In-Progress Submissions Automatically'),
                'instructions' => Craft::t('formie', 'When enabled, visitors who return to this form can continue their in-progress submission automatically. Disable this to start fresh unless they use a resume link.'),
                'name' => 'settings.automaticSubmissionState',
            ]),
        ]),
            FormSettings::translatableProperties(),
        );
    }

    public function defineNotificationsSchema(): array
    {
        $notificationsSchema = Formie::$plugin->getNotifications()->getNotificationsSchema($this);
        $compiledSchema = (is_array($notificationsSchema) && isset($notificationsSchema['schema']) && isset($notificationsSchema['fieldEntries']))
            ? $notificationsSchema
            : SchemaHelper::compileSchema($notificationsSchema);

        return SchemaHelper::schemaNode([
            '$cmp' => 'Notifications',
            // Nested under `props` so SchemaFormEngine does not strip `schema` as bookkeeping
            // (top-level `schema` is reserved for nested SchemaRenderer trees).
            'props' => [
                'schema' => $compiledSchema['schema'],
                'schemaIndex' => $compiledSchema,
            ],
            'schemaChildPrefix' => 'notifications.*.',
        ]);
    }

    public function defineIntegrationsSchema(): array
    {
        return SchemaHelper::schemaNode([
            ...SpamProtectionEditor::formWarnings($this),
            [
                '$cmp' => 'Integrations',
            ],
        ]);
    }

    public function defineUsageSchema(): array
    {
        return SchemaHelper::schemaNode([
            [
                '$el' => 'h3',
                'children' => Craft::t('formie', 'Form Usage'),
                'attrs' => [
                    'class' => 'form-builder-h3',
                ],
            ],
            [
                '$cmp' => 'FormUsage',
            ],
        ]);
    }

    public function defineFormBuilderSettingsSchema(): array
    {
        $maxFormHandleLength = HandleHelper::getMaxFormHandle();
        $reservedFormHandles = $this->getBuilderReservedHandles();
        $builderEntityLabel = $this->_getBuilderEntityLabel();
        $builderEntityTitle = $this->_getBuilderEntityLabel(true);

        return SchemaHelper::schemaNode([
            [
                '$el' => 'h3',
                'children' => Craft::t('formie', '{entity} Settings', ['entity' => $builderEntityTitle]),
                'attrs' => [
                    'class' => 'form-builder-h3',
                ],
            ],
            SchemaHelper::textField([
                'label' => Craft::t('formie', 'Name'),
                'instructions' => Craft::t('formie', 'What this {entity} will be called in the control panel.', ['entity' => $builderEntityLabel]),
                'name' => 'title',
                'required' => true,
                'translatable' => Craft::$app->getIsMultiSite() && $this->getBuilderEntityType() === self::BUILDER_ENTITY_TYPE_FORM,
            ]),
            ...($formStatusField = $this->_formStatusSelectSchemaField()) ? [$formStatusField] : [],
            ...($formGroupField = $this->_formGroupSelectSchemaField()) ? [$formGroupField] : [],
            SchemaHelper::separator(),
            [
                '$el' => 'h3',
                'children' => Craft::t('formie', 'Submissions'),
                'attrs' => [
                    'class' => 'form-builder-h3',
                ],
            ],
            SchemaHelper::selectField([
                'label' => Craft::t('formie', 'Default Submission Status'),
                'instructions' => Craft::t('formie', 'The default status to be assigned to new submissions.'),
                'name' => 'defaultStatusId',
                'options' => Formie::$plugin->getFormGroupPolicy()->getSubmissionStatusSelectOptions($this),
            ]),
            SchemaHelper::lightswitchField([
                'label' => Craft::t('formie', 'Enable Submission Status Rules'),
                'instructions' => Craft::t('formie', 'Automatically change the submission status based on configured rules. Rules are evaluated in order; the first match wins.'),
                'name' => 'settings.enableStatusRules',
            ]),
            [
                '$field' => 'statusRules',
                'name' => 'settings.statusRules',
                'if' => 'settings.enableStatusRules',
                'label' => Craft::t('formie', 'Submission Status Rules'),
                'instructions' => Craft::t('formie', 'Configure which status to apply for each rule. Optionally enable conditions to limit when a rule applies.'),
                'statusOptions' => Formie::$plugin->getFormGroupPolicy()->getSubmissionStatusSelectOptions($this),
                'triggerOptions' => [
                    ['label' => Craft::t('formie', 'Final submit'), 'value' => 'finalSubmit'],
                    ['label' => Craft::t('formie', 'Every page'), 'value' => 'everyPage'],
                ],
                'fieldOptions' => ConditionsHelper::getConditionFieldOptions([
                    'includeSubmissionDate' => true,
                    'form' => $this,
                ]),
                'conditionOptions' => ConditionsHelper::getConditionOptions(),
            ],
            SchemaHelper::variableTextField([
                'label' => Craft::t('formie', 'Submission Title Format'),
                'instructions' => Craft::t('formie', 'Enter the format of the auto-generated submission titles. If left blank, the date/time of submission will be used.'),
                'name' => 'settings.submissionTitleFormat',
                'variableConfig' => [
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
            SchemaHelper::selectField([
                'label' => Craft::t('formie', 'Control Panel Field Conditions'),
                'instructions' => Craft::t('formie', 'How field conditions should behave when viewing or editing submissions in the control panel.'),
                'name' => 'settings.cpSubmissionFieldConditions',
                'options' => CpSubmissionFieldConditions::formOptions(),
            ]),
            SchemaHelper::separator(),
            [
                '$el' => 'h3',
                'children' => Craft::t('formie', 'Client Event Defaults'),
                'attrs' => [
                    'class' => 'form-builder-h3',
                ],
            ],
            SchemaHelper::lightswitchField([
                'label' => Craft::t('formie', 'Enable Default Client Events'),
                'instructions' => Craft::t('formie', 'Provide default analytics events for every page. Individual pages can override these in the Tracking tab when editing page buttons.'),
                'name' => 'settings.enableDefaultClientEvents',
            ]),
            [
                '$field' => 'clientEvents',
                'name' => 'settings.defaultClientEvents',
                'if' => 'settings.enableDefaultClientEvents',
                'label' => Craft::t('formie', 'Default Client Events'),
                'instructions' => Craft::t('formie', 'These events are used on any page that enables client events but does not define its own events.'),
                'mode' => 'formDefaults',
                'variableConfig' => [
                    'shapes' => ['inline'],
                    'types' => [Variables::TYPE_TEXT],
                    'groups' => [
                        Variables::STATIC_FIELDS,
                        Variables::STATIC_FORM,
                        Variables::STATIC_GENERAL,
                        Variables::STATIC_SITE,
                    ],
                ],
                'fieldOptions' => ConditionsHelper::getConditionFieldOptions([
                    'includeSubmissionDate' => true,
                    'form' => $this,
                ]),
                'conditionOptions' => ConditionsHelper::getConditionOptions(),
            ],
            SchemaHelper::separator(),
            [
                '$el' => 'h3',
                'children' => Craft::t('formie', 'Privacy'),
                'attrs' => [
                    'class' => 'form-builder-h3',
                ],
            ],
            SchemaHelper::lightswitchField([
                'label' => Craft::t('formie', 'Collect IP Addresses'),
                'instructions' => Craft::t('formie', 'Whether this form should collect the users‘ IP address.'),
                'name' => 'settings.collectIp',
            ]),
            SchemaHelper::lightswitchField([
                'label' => Craft::t('formie', 'Collect User'),
                'instructions' => Craft::t('formie', 'Whether this form should keep a record of the logged-in user.'),
                'name' => 'settings.collectUser',
            ]),
            SchemaHelper::selectField([
                'label' => Craft::t('formie', 'Data Retention'),
                'instructions' => Craft::t('formie', 'How long to retain form submission data for.'),
                'name' => 'dataRetention',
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
                'label' => Craft::t('formie', 'Data Retention Duration'),
                'instructions' => Craft::t('formie', 'After this duration has been met, submissions will be deleted.'),
                'name' => 'dataRetentionValue',
                'if' => 'dataRetention != "forever"',
                'warning' => Craft::t('formie', 'Expired submissions are removed by the `formie/cron/run` console command. Schedule it on cron for production sites. Without a schedule, Craft garbage collection provides a best-effort fallback and cleanup may be delayed.'),
            ]),
            SchemaHelper::selectField([
                'label' => Craft::t('formie', 'File Uploads'),
                'instructions' => Craft::t('formie', 'Select how to handle file uploads when a submission is permanently deleted.'),
                'name' => 'fileUploadsAction',
                'options' => [
                    [
                        'value' => 'retain',
                        'label' => Craft::t('formie', 'Retain files'),
                    ],
                    [
                        'value' => 'delete',
                        'label' => Craft::t('formie', 'Delete files'),
                    ],
                ],
            ]),
            SchemaHelper::separator([
                'if' => Craft::$app->edition !== CmsEdition::Solo,
            ]),
            [
                '$el' => 'h3',
                'children' => Craft::t('formie', 'Permissions'),
                'attrs' => [
                    'class' => 'form-builder-h3',
                ],
                'if' => Craft::$app->edition !== CmsEdition::Solo,
            ],
            SchemaHelper::lightswitchField([
                'label' => Craft::t('formie', 'Use Dedicated Permissions'),
                'instructions' => Craft::t('formie', 'When enabled, this form appears as its own permission in user group settings. When disabled, access is controlled by global permissions or the form‘s group.'),
                'name' => 'settings.usePerFormPermissions',
                'if' => Craft::$app->edition !== CmsEdition::Solo,
            ]),
            SchemaHelper::separator(),
            [
                '$el' => 'h3',
                'children' => Craft::t('formie', 'Advanced'),
                'attrs' => [
                    'class' => 'form-builder-h3',
                ],
            ],
            SchemaHelper::handleField([
                'instructions' => Craft::t('formie', 'How you‘ll refer to this {entity} in your templates. Use the refresh icon to re-generate this from your {entity} name.', ['entity' => $builderEntityLabel]),
                'name' => 'handle',
                'required' => true,
                'source' => 'title',
                'syncFromSource' => false,
                'maxLength' => $maxFormHandleLength,
                'reservedHandles' => $reservedFormHandles,
                'warning' => Craft::t('formie', 'Changing this may result in your {entity} not working as expected.', ['entity' => $builderEntityLabel]),
            ]),
            SchemaHelper::separator([
                'if' => 'id',
            ]),
            [
                '$cmp' => 'FormMetaDetails',
            ],
        ]);
    }

    public function getBuilderEntityType(): string
    {
        return $this->builderEntityType === self::BUILDER_ENTITY_TYPE_STENCIL
            ? self::BUILDER_ENTITY_TYPE_STENCIL
            : self::BUILDER_ENTITY_TYPE_FORM;
    }

    public function getPendingStencilTranslations(): array
    {
        return $this->_pendingStencilTranslations;
    }

    public function setPendingStencilTranslations(array $translations): void
    {
        $this->_pendingStencilTranslations = $translations;
    }

    public function getBuilderHandleNames(): array
    {
        $query = (new Query())
            ->select(['handle'])
            ->from($this->getBuilderEntityType() === self::BUILDER_ENTITY_TYPE_STENCIL ? Table::FORMIE_STENCILS : Table::FORMIE_FORMS);

        if ($this->id) {
            $query->where(['not', ['id' => $this->id]]);
        }

        $currentHandle = strtolower((string)$this->handle);

        return array_values(array_filter($query->column(), static function($handle) use ($currentHandle) {
            return $handle && strtolower((string)$handle) !== $currentHandle;
        }));
    }

    public function getBuilderReservedHandles(): array
    {
        return array_values(array_unique(array_merge($this->getBuilderHandleNames(), [
            'id',
            'dateCreated',
            'dateUpdated',
            'uid',
            'title',
        ])));
    }

    public function definePageSettingsSchema(): array
    {
        $schema = [
            [
                '$field' => 'list',
                'name' => 'pages',
                'showGroupedErrors' => false,
                'schemaChildPrefix' => 'pages.*.',
                'schema' => [
                    [
                        '$el' => 'div',
                        'if' => 'activePage == $item._handle',
                        'hideOnIf' => true,
                        'attrs' => [
                            'class' => 'space-y-4',
                        ],
                        'children' => [
                            SchemaHelper::textField([
                                'label' => Craft::t('formie', 'Page Label'),
                                'instructions' => Craft::t('formie', 'The label for the page.'),
                                'name' => 'label',
                                'required' => true,
                            ]),
                            SchemaHelper::lightswitchField([
                                'label' => Craft::t('formie', 'Enable Conditions'),
                                'instructions' => Craft::t('formie', 'Whether to enable conditional logic to control how this page is shown.'),
                                'name' => 'settings.enablePageConditions',
                            ]),
                            [
                                '$field' => 'pageConditions',
                                'name' => 'settings.pageConditions',
                                'if' => '$item.settings.enablePageConditions',
                                'fieldOptions' => ConditionsHelper::getConditionFieldOptions([
                                    'includeSubmissionDate' => true,
                                    'form' => $this,
                                ]),
                                'conditionOptions' => ConditionsHelper::getConditionOptions(),
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $compiled = SchemaHelper::compileSchema($schema);
        $compiled['schema'] = SchemaHelper::applyTranslatableToSchema($compiled['schema'], FieldLayoutPage::translatableProperties());

        return $compiled;
    }

    public function definePageButtonSettingsSchema(): array
    {
        $conditionOptions = ConditionsHelper::getConditionOptions();

        $fieldOptions = ConditionsHelper::getConditionFieldOptions([
            'includeSubmissionDate' => true,
            'form' => $this,
        ]);

        $tabs = [
            [
                'handle' => 'general',
                'label' => Craft::t('formie', 'General'),
                'content' => [
                    SchemaHelper::textField([
                        'label' => Craft::t('formie', 'Button Label'),
                        'instructions' => Craft::t('formie', 'The label for the submit button.'),
                        'name' => 'settings.submitButtonLabel',
                        'required' => true,
                    ]),
                    SchemaHelper::lightswitchField([
                        'label' => Craft::t('formie', 'Show Save Button'),
                        'instructions' => Craft::t('formie', 'Whether to show the save button, allowing users to save progress on a submission to return later.'),
                        'name' => 'settings.showSaveButton',
                    ]),
                    SchemaHelper::textField([
                        'label' => Craft::t('formie', 'Save Button Label'),
                        'instructions' => Craft::t('formie', 'The label for the save submit button.'),
                        'name' => 'settings.saveButtonLabel',
                        'if' => '$item.settings.showSaveButton',
                        'required' => true,
                    ]),
                    SchemaHelper::lightswitchField([
                        'label' => Craft::t('formie', 'Show Back Button'),
                        'instructions' => Craft::t('formie', 'Whether to show the back button, to go back to a previous page.'),
                        'name' => 'settings.showBackButton',
                        'if' => '$key > 0',
                    ]),
                    SchemaHelper::textField([
                        'label' => Craft::t('formie', 'Back Button Label'),
                        'instructions' => Craft::t('formie', 'The label for the back submit button.'),
                        'name' => 'settings.backButtonLabel',
                        'if' => '$key > 0 && $item.settings.showBackButton',
                        'required' => true,
                    ]),
                ],
            ],
            [
                'handle' => 'appearance',
                'label' => Craft::t('formie', 'Appearance'),
                'content' => [
                    SchemaHelper::selectField([
                        'label' => Craft::t('formie', 'Form Buttons Position'),
                        'instructions' => Craft::t('formie', 'How the form buttons should be positioned.'),
                        'name' => 'settings.buttonsPosition',
                        'options' => [
                            ['label' => Craft::t('formie', 'Left'), 'value' => 'left'],
                            ['label' => Craft::t('formie', 'Right'), 'value' => 'right'],
                            ['label' => Craft::t('formie', 'Center'), 'value' => 'center'],
                            ['label' => Craft::t('formie', 'Left & Right'), 'value' => 'left-right'],
                            ['label' => Craft::t('formie', 'Right (Save on Left)'), 'value' => 'right-save-left'],
                            ['label' => Craft::t('formie', 'Center (Save on Left)'), 'value' => 'center-save-left'],
                            ['label' => Craft::t('formie', 'Center (Save on Right)'), 'value' => 'center-save-right'],
                            ['label' => Craft::t('formie', 'Save on Right'), 'value' => 'save-right'],
                            ['label' => Craft::t('formie', 'Save on Left'), 'value' => 'save-left'],
                        ],
                    ]),
                    SchemaHelper::selectField([
                        'label' => Craft::t('formie', 'Submit Button Placement'),
                        'instructions' => Craft::t('formie', 'Where the submit button should appear on the page.'),
                        'name' => 'settings.submitButtonPlacement',
                        'options' => [
                            ['label' => Craft::t('formie', 'Page Footer'), 'value' => 'page-footer'],
                            ['label' => Craft::t('formie', 'End of Last Row'), 'value' => 'end-of-last-row'],
                        ],
                    ]),
                    SchemaHelper::selectField([
                        'label' => Craft::t('formie', 'Save Button Style'),
                        'instructions' => Craft::t('formie', 'Select the style for the save button.'),
                        'name' => 'settings.saveButtonStyle',
                        'if' => '$item.settings.showSaveButton',
                        'options' => [
                            ['label' => Craft::t('formie', 'Link'), 'value' => 'link'],
                            ['label' => Craft::t('formie', 'Button'), 'value' => 'button'],
                        ],
                    ]),
                    SchemaHelper::textField([
                        'label' => Craft::t('formie', 'CSS Classes'),
                        'instructions' => Craft::t('formie', 'Add classes that will be output on the form buttons container.'),
                        'name' => 'settings.cssClasses',
                    ]),
                    SchemaHelper::tableField([
                        'label' => Craft::t('formie', 'Container Attributes'),
                        'instructions' => Craft::t('formie', 'Add attributes to be output on the form buttons container.'),
                        'name' => 'settings.containerAttributes',
                        'schemaChildPrefix' => 'settings.containerAttributes.*.',
                        'columns' => [
                            [
                                'type' => 'text',
                                'name' => 'label',
                                'label' => Craft::t('formie', 'Name'),
                                'required' => true,
                            ],
                            [
                                'type' => 'value',
                                'name' => 'value',
                                'label' => Craft::t('formie', 'Value'),
                                'source' => 'label',
                            ],
                        ],
                    ]),
                    SchemaHelper::tableField([
                        'label' => Craft::t('formie', 'Input Attributes'),
                        'instructions' => Craft::t('formie', 'Add attributes to be output on the form buttons `input` elements.'),
                        'name' => 'settings.inputAttributes',
                        'schemaChildPrefix' => 'settings.inputAttributes.*.',
                        'columns' => [
                            [
                                'type' => 'text',
                                'name' => 'label',
                                'label' => Craft::t('formie', 'Name'),
                                'required' => true,
                            ],
                            [
                                'type' => 'value',
                                'name' => 'value',
                                'label' => Craft::t('formie', 'Value'),
                                'source' => 'label',
                            ],
                        ],
                    ]),
                ],
            ],
            [
                'handle' => 'conditions',
                'label' => Craft::t('formie', 'Conditions'),
                'content' => [
                    SchemaHelper::lightswitchField([
                        'labelPosition' => 'before',
                        'label' => Craft::t('formie', 'Enable Conditions'),
                        'instructions' => Craft::t('formie', 'Whether to enable conditional logic to control how the next button is shown.'),
                        'name' => 'settings.enableNextButtonConditions',
                    ]),
                    [
                        '$field' => 'nextButtonConditions',
                        'name' => 'settings.nextButtonConditions',
                        'if' => '$item.settings.enableNextButtonConditions',
                        'fieldOptions' => $fieldOptions,
                        'conditionOptions' => $conditionOptions,
                    ],
                ],
            ],
            [
                'handle' => 'tracking',
                'label' => Craft::t('formie', 'Tracking'),
                'content' => [
                    SchemaHelper::lightswitchField([
                        'labelPosition' => 'before',
                        'label' => Craft::t('formie', 'Enable Client Events'),
                        'instructions' => Craft::t('formie', 'Send analytics events in the browser after this page is submitted successfully.'),
                        'name' => 'settings.enableClientEvents',
                    ]),
                    [
                        '$field' => 'clientEvents',
                        'name' => 'settings.clientEvents',
                        'if' => '$item.settings.enableClientEvents',
                        'label' => Craft::t('formie', 'Client Events'),
                        'instructions' => Craft::t('formie', 'Configure one or more analytics events to push after a successful page submit. Values support field references and other Formie variables.'),
                        'mode' => 'page',
                        'variableConfig' => [
                            'shapes' => ['inline'],
                            'types' => [Variables::TYPE_TEXT],
                            'groups' => [
                                Variables::STATIC_FIELDS,
                                Variables::STATIC_FORM,
                                Variables::STATIC_GENERAL,
                                Variables::STATIC_SITE,
                            ],
                        ],
                        'fieldOptions' => $fieldOptions,
                        'conditionOptions' => $conditionOptions,
                    ],
                ],
            ],
        ];

        $schema = [
            [
                '$field' => 'list',
                'name' => 'pages',
                // Inline field errors only — same as page settings. Otherwise ListField
                // also surfaces getGroupedErrorsForPath('pages') ("pages: Button Label…").
                'showGroupedErrors' => false,
                'className' => 'flex h-full min-h-0 flex-1 flex-col',
                'schemaChildPrefix' => 'pages.*.',
                'schema' => [
                    [
                        '$el' => 'div',
                        'if' => 'activePage == $item._handle',
                        'hideOnIf' => true,
                        'attrs' => [
                            'className' => 'flex h-full min-h-0 flex-1 flex-col',
                        ],
                        'children' => [
                            SchemaHelper::modalTabs($tabs),
                        ],
                    ],
                ],
            ],
        ];

        $compiled = SchemaHelper::compileSchema($schema);
        $compiled['schema'] = SchemaHelper::applyTranslatableToSchema($compiled['schema'], FieldLayoutPageSettings::translatableProperties());

        return $compiled;
    }

    public function getSupportedSites(): array
    {
        if (!Craft::$app->getIsMultiSite()) {
            return parent::getSupportedSites();
        }

        return Formie::$plugin->getFormSitePropagation()->resolveSiteIdsForForm($this);
    }

    public function showStatusIndicator(): bool
    {
        return false;
    }


    // Protected Methods
    // =========================================================================

    protected function defineSlotTag(string $key, RenderContext $context): ?SlotTag
    {
        return Formie::$plugin->getFormSlotRegistry()->resolve($key, $context);
    }

    protected function defineRules(): array
    {
        $rules = parent::defineRules();

        $rules[] = [['title', 'handle'], 'required'];
        $rules[] = [['title'], 'string', 'max' => 255];
        $rules[] = [['templateId', 'groupId', 'formStatusId', 'sourceSiteId', 'redirectEntryId', 'redirectEntrySiteId', 'defaultStatusId'], 'number', 'integerOnly' => true];
        $rules[] = [['formLayout'], 'validateFormLayout'];
        $rules[] = [['settings'], 'validateFormSettings'];
        $rules[] = [['notifications'], 'validateNotifications'];

        // Make sure the column name is under the database’s maximum allowed column length
        $rules[] = [['handle'], 'string', 'max' => HandleHelper::getMaxFormHandle()];

        $rules[] = [
            ['handle'],
            HandleValidator::class,
            'reservedWords' => ['id', 'dateCreated', 'dateUpdated', 'uid', 'title'],
        ];

        $rules[] = [
            'handle', function($attribute, $params, Validator $validator): void {
                $query = static::find()->withoutCpIndexScope()->handle($this->$attribute)->site('*')->unique()->status(null);

                if ($this->id) {
                    $query = $query->id("not {$this->id}");
                }

                if ($query->exists()) {
                    $error = Craft::t('formie', '{label} "{value}" has already been taken.', [
                        'label' => $this->getAttributeLabel($attribute),
                        'value' => $this->$attribute,
                    ]);

                    $validator->addError($this, $attribute, $error);
                }
            },
        ];

        return $rules;
    }

    protected function attributeHtml(string $attribute): string
    {
        return match ($attribute) {
            'status' => $this->_formStatusAttributeHtml(),
            'sites' => $this->_sitesAttributeHtml(),
            'usageCount' => count(Formie::$plugin->getForms()->getFormUsage($this)),
            'pageCount' => count($this->getPages()),
            'createdBy' => ($user = $this->getCreatedBy()) ? Cp::elementChipHtml($user) : '',
            'updatedBy' => ($user = $this->getUpdatedBy()) ? Cp::elementChipHtml($user) : '',
            default => parent::attributeHtml($attribute),
        };
    }

    protected function cpEditUrl(): ?string
    {
        $user = Craft::$app->getUser()->getIdentity();

        if ($user && !Formie::$plugin->getPermissions()->canManageForm($user, $this)) {
            return null;
        }

        $params = [];

        if (Formie::$plugin->getFormSitePropagation()->isEnabled()) {
            $requestedSite = Cp::requestedSite();

            if ($requestedSite) {
                $params['site'] = $requestedSite->handle;
            }
        }

        return UrlHelper::cpUrl("formie/forms/edit/{$this->id}", $params);
    }


    // Private Methods
    // =========================================================================

    private function _isSamePage(FieldLayoutPage $page, FieldLayoutPage $otherPage): bool
    {
        // A form without a saved layout has a fallback page without an ID, which can only match itself.
        if ($page === $otherPage) {
            return true;
        }

        return $page->id && (int)$page->id === (int)$otherPage->id;
    }

    private function _decodeRelationsToken(string $plain): array
    {
        try {
            $payload = Json::decode($plain);
        } catch (Throwable) {
            throw new BadRequestHttpException('Invalid form relations token.');
        }

        if (!is_array($payload)) {
            throw new BadRequestHttpException('Invalid form relations token.');
        }

        // Formie 3 and previously rendered Formie 4 forms contain an authenticated bare relation list.
        if (array_is_list($payload)) {
            return $this->_normalizeRelationsTokenRows($payload);
        }

        if (
            ($payload['version'] ?? null) !== self::RELATIONS_TOKEN_VERSION ||
            ($payload['purpose'] ?? null) !== self::RELATIONS_TOKEN_PURPOSE ||
            ($payload['formUid'] ?? null) !== $this->uid ||
            ($payload['siteUid'] ?? null) !== $this->getSite()->uid ||
            !isset($payload['relations']) ||
            !is_array($payload['relations'])
        ) {
            throw new BadRequestHttpException('Invalid form relations token.');
        }

        return $this->_normalizeRelationsTokenRows($payload['relations']);
    }

    private function _normalizeRelationsTokenRows(array $relations): array
    {
        if (!array_is_list($relations)) {
            throw new BadRequestHttpException('Invalid form relations token.');
        }

        $normalized = [];

        foreach ($relations as $relation) {
            if (
                !is_array($relation) ||
                !array_key_exists('id', $relation) ||
                !array_key_exists('siteId', $relation) ||
                !array_key_exists('type', $relation) ||
                !is_int($relation['id']) ||
                $relation['id'] <= 0 ||
                ($relation['siteId'] !== null && (!is_int($relation['siteId']) || $relation['siteId'] <= 0)) ||
                !is_string($relation['type']) ||
                $relation['type'] === '' ||
                strlen($relation['type']) > 255
            ) {
                throw new BadRequestHttpException('Invalid form relations token.');
            }

            $normalized[] = [
                'id' => $relation['id'],
                'siteId' => $relation['siteId'],
                'type' => $relation['type'],
            ];
        }

        return $normalized;
    }

    private function _applyBrowserModuleReferences(array $definition, BrowserModuleManifest $manifest): array
    {
        if (array_key_exists('moduleRefs', $definition) && isset($definition['uid'])) {
            $definition['moduleRefs'] = $manifest->getFieldEntryKeys((string)$definition['uid']);
        }

        foreach ($definition as $key => $value) {
            if (is_array($value)) {
                $definition[$key] = $this->_applyBrowserModuleReferences($value, $manifest);
            }
        }

        return $definition;
    }

    private function _getFormUserMeta(?User $user): ?array
    {
        if (!$user) {
            return null;
        }

        return [
            'name' => $user->getName(),
            'url' => $user->getCpEditUrl(),
        ];
    }

    private function _getFormUserLabel(?User $user): string
    {
        if (!$user) {
            return Craft::t('app', 'Unknown');
        }

        return $user->getName();
    }

    private function _getSessionKey(string $key, bool $useSubmissionId = true): string
    {
        $keys = ['formie', $this->id, $this->_sessionKey];

        // Return a different session namespace when editing a submission
        if ($useSubmissionId && $this->_editingSubmission && $this->_editingSubmission->id) {
            $keys[] = $this->_editingSubmission->id;
        }

        $keys[] = $key;

        return implode(':', array_filter($keys));
    }

    private function _hydrateCurrentSubmissionFromStorage(): void
    {
        if ($this->_currentSubmission || $this->_submissionStorageHydrated) {
            return;
        }

        $this->_submissionStorageHydrated = true;

        if (Craft::$app->getRequest()->getIsConsoleRequest()) {
            return;
        }

        // An explicit resume link selects its booking before automatic browser
        // restoration, for both page-first and submission-first rendering.
        $this->_hydrateCurrentSubmissionFromSubmissionGrant();

        if ($this->_currentSubmission) {
            return;
        }

        // Disabled "Restore In-Progress Submissions Automatically" means a normal
        // revisit starts blank. Resume links hydrate via resumeToken separately;
        // in-session multi-page continuity uses progress state on submit, not render.
        if (!$this->settings->automaticSubmissionState) {
            return;
        }

        $submissionProgress = Formie::$plugin->getSubmissionProgress();
        $draftState = $submissionProgress->getProgressState($this);

        if (!$draftState) {
            return;
        }

        // The render now shows this visitor's own page and answers, which a full-page cache would serve to everyone.
        $this->_preventFullPageCaching();

        if ($draftState->currentPageId) {
            foreach ($this->getPages() as $page) {
                if ((int)$page->id === (int)$draftState->currentPageId) {
                    $this->setCurrentPage($page);

                    break;
                }
            }
        }

        if (!$draftState->submissionId) {
            return;
        }

        // Match submit-time continuation lookups: do not call status(null) after
        // isIncomplete(true) — SubmissionQuery::status(null) clears isIncomplete.
        $submission = Submission::find()
            ->id((int)$draftState->submissionId)
            ->isIncomplete(true)
            ->isSpam(null)
            ->one();

        if (!$submission || (int)$submission->formId !== (int)$this->id) {
            return;
        }

        $this->_currentSubmission = $submission;
    }

    private function _hydrateCurrentSubmissionFromRouteContext(): void
    {
        if ($this->_routeContextHydrated) {
            return;
        }

        $this->_routeContextHydrated = true;
        $request = Craft::$app->getRequest();

        if ($request->getIsConsoleRequest()) {
            return;
        }

        $params = Craft::$app->getUrlManager()->getRouteParams();
        $routeForm = $params['form'] ?? null;
        $routeSubmission = $params['submission'] ?? null;
        $routeRenderId = isset($params['renderId']) && is_string($params['renderId']) ? trim($params['renderId']) : '';
        $currentRenderId = $this->_formId ?: $this->getRenderId(false);

        $matchesRouteForm = $routeForm instanceof self && (int)$routeForm->id === (int)$this->id;
        $matchesRouteSubmission = $routeSubmission instanceof Submission && (int)$routeSubmission->formId === (int)$this->id;

        if (!$matchesRouteForm && !$matchesRouteSubmission) {
            return;
        }

        // On pages with duplicate form renders, only hydrate the submitted render instance.
        if ($routeRenderId !== '') {
            if ($currentRenderId !== $routeRenderId) {
                return;
            }
        }

        if ($matchesRouteForm && $routeForm !== $this) {
            if ($routeCurrentPage = $routeForm->getCurrentPage()) {
                $this->setCurrentPage($routeCurrentPage);
            }

            $this->setRequestToken($routeForm->getRequestToken());

            $routeDraftContext = $routeForm->getDraftContext();

            if (is_string($routeDraftContext) && trim($routeDraftContext) !== '') {
                $this->setDraftContext($routeDraftContext);
            }
        }

        $routePageId = $params['pageId'] ?? null;

        if (is_numeric($routePageId)) {
            $routePageId = (int)$routePageId;

            foreach ($this->getPages() as $page) {
                if ((int)$page->id === $routePageId) {
                    $this->setCurrentPage($page);

                    break;
                }
            }
        }

        if ($matchesRouteSubmission) {
            $this->_currentSubmission = $routeSubmission;
        }
    }

    private function _hydrateCurrentSubmissionFromSubmissionGrant(): void
    {
        if ($this->_resumeTokenHydrated) {
            return;
        }

        $this->_resumeTokenHydrated = true;

        $request = Craft::$app->getRequest();

        if ($request->getIsConsoleRequest()) {
            return;
        }

        $resumeToken = trim((string)$request->getParam('resumeToken', ''));

        if ($resumeToken !== '') {
            $this->_markStatefulResponseNoCache();
        }

        if ($resumeToken === '') {
            return;
        }

        $grant = Formie::$plugin->getSubmissionGrants()->exchange($resumeToken, SubmissionGrants::CONTINUE, $this);

        if (!$grant) {
            return;
        }

        $submission = Submission::find()->id($grant->submissionId)->siteId($grant->siteId)->isIncomplete(true)->status(null)->one();

        if (!$submission) {
            return;
        }

        $progress = Formie::$plugin->getSubmissionGrants()->resolveProgress($grant);

        if ($progress?->currentPageId) {
            foreach ($this->getPages() as $page) {
                if ((int)$page->id === $progress->currentPageId) {
                    $this->setCurrentPage($page);

                    break;
                }
            }
        }

        // The exchanged credential must not remain in address bars or referrers.
        Craft::$app->getView()->registerJs("const u = new URL(window.location.href); u.searchParams.delete('resumeToken'); history.replaceState(history.state, '', u);", YiiView::POS_END);
        $this->_currentSubmission = $submission;
    }

    private function _markStatefulResponseNoCache(): void
    {
        $this->_preventFullPageCaching();

        // Keep resume capabilities out of referrers without making native POST origins opaque.
        Craft::$app->getResponse()->getHeaders()->set('Referrer-Policy', 'strict-origin');
    }

    private function _preventFullPageCaching(): void
    {
        $headers = Craft::$app->getResponse()->getHeaders();

        $headers->set('Cache-Control', 'private, no-store, no-cache, must-revalidate, max-age=0');
        $headers->set('Pragma', 'no-cache');
        $headers->set('Expires', '0');

        // Blitz stores pages whatever their headers say, so it has to be told directly.
        $blitz = 'putyourlightson\blitz\Blitz';

        if (class_exists($blitz) && $blitz::$plugin) {
            $blitz::$plugin->generateCache->options->cachingEnabled = false;
        }
    }

    private function _nextRenderSequence(): int
    {
        $counterKey = hash('sha256', $this->getSubmitStateIdentity());
        $current = self::$_renderSequenceCounters[$counterKey] ?? 0;
        $next = $current + 1;
        self::$_renderSequenceCounters[$counterKey] = $next;

        return $next;
    }

    private function _findErrors($array, &$errors = [])
    {
        foreach ($array as $key => $value) {
            if (is_array($value)) {
                $this->_findErrors($value, $errors);
            }

            if ($key === 'errors') {
                $errors[] = $value;
            }
        }

        return $errors;
    }

    /**
     * Ensures the cached default status is allowed for this form's status policy.
     */
    private function _ensureDefaultStatusAllowed(): void
    {
        if (!$this->_defaultStatus) {
            return;
        }

        $allowedStatuses = Formie::$plugin->getFormGroupPolicy()->getSubmissionStatusesForForm($this);

        if ($allowedStatuses === []) {
            return;
        }

        foreach ($allowedStatuses as $status) {
            if ((int)$status->id === (int)$this->_defaultStatus->id) {
                return;
            }
        }

        $this->_defaultStatus = $allowedStatuses[0];
        $this->defaultStatusId = $this->_defaultStatus->id;
    }

    private function _getBuilderEntityLabel(bool $titleCase = false): string
    {
        $label = $this->getBuilderEntityType() === self::BUILDER_ENTITY_TYPE_STENCIL
            ? Craft::t('formie', 'stencil')
            : Craft::t('formie', 'form');

        return $titleCase ? ucfirst($label) : $label;
    }

    private function _getResolvedTheme(): ResolvedTheme
    {
        $frame = Formie::$plugin->getRendering()->getActiveRenderFrame();

        if ($frame && $frame->getForm() === $this) {
            return $frame->getResolvedTheme();
        }

        return Formie::$plugin->getThemeConfigService()->resolve($this);
    }

    private function _formStatusSelectSchemaField(): ?array
    {
        if ($this->getBuilderEntityType() !== self::BUILDER_ENTITY_TYPE_FORM) {
            return null;
        }

        $statuses = Formie::$plugin->getFormStatuses()->getAllStatuses();

        if (!$statuses) {
            return null;
        }

        return SchemaHelper::selectField([
            'label' => Craft::t('formie', 'Form Status'),
            'instructions' => Craft::t('formie', 'Choose a status to help organise this form in the forms list.'),
            'name' => 'formStatusId',
            'options' => Formie::$plugin->getFormStatuses()->getFormStatusSelectOptions(),
        ]);
    }

    private function _formGroupSelectSchemaField(): ?array
    {
        if ($this->getBuilderEntityType() !== self::BUILDER_ENTITY_TYPE_FORM) {
            return null;
        }

        $groups = Formie::$plugin->getFormGroups()->getAllGroups();

        if (!$groups) {
            return null;
        }

        return SchemaHelper::selectField([
            'label' => Craft::t('formie', 'Form Group'),
            'instructions' => Craft::t('formie', 'Organise this form in the control panel forms list.'),
            'name' => 'groupId',
            'options' => array_merge([
                [
                    'value' => '',
                    'label' => Craft::t('formie', 'Ungrouped'),
                ],
            ], array_map(function(FormGroup $group) {
                return [
                    'value' => $group->id,
                    'label' => $group->name,
                ];
            }, $groups)),
        ]);
    }

    private function _sitesAttributeHtml(): string
    {
        $sitesService = Craft::$app->getSites();
        $siteIds = Formie::$plugin->getFormSitePropagation()->resolveSiteIdsForForm($this);

        if (!array_diff($sitesService->getAllSiteIds(), $siteIds)) {
            return Html::encode(Craft::t('formie', 'All sites'));
        }

        $names = [];

        foreach ($siteIds as $siteId) {
            if ($site = $sitesService->getSiteById($siteId, true)) {
                $names[] = Html::encode($site->getName());
            }
        }

        return implode(', ', $names);
    }

    private function _formStatusAttributeHtml(): string
    {
        try {
            if (!static::hasStatuses()) {
                return '';
            }

            return Cp::componentStatusLabelHtml($this) ?? '';
        } catch (Throwable) {
            $label = $this->getFormStatusModel()?->name ?? $this->getStatus();

            return $label ? Html::encode($label) : '';
        }
    }
}
