<?php
namespace verbb\formie\controllers;

use verbb\formie\Formie;
use verbb\formie\compatibility\browser\RefreshTokensCompatibility;
use verbb\formie\elements\Form;
use verbb\formie\helpers\ArrayHelper;
use verbb\formie\helpers\BrowserRequestProfile;
use verbb\formie\helpers\HandleHelper;
use verbb\formie\helpers\Plugin;
use verbb\formie\helpers\SiteHelper;
use verbb\formie\helpers\StringHelper;
use verbb\formie\helpers\Table;
use verbb\formie\models\Stencil;
use verbb\formie\models\StencilData;
use verbb\formie\services\Permissions;
use verbb\formie\services\RuntimeConfiguration;
use verbb\formie\services\Stencils;

use Craft;
use craft\db\Query;
use craft\enums\CmsEdition;
use craft\errors\InvalidElementException;
use craft\errors\UnsupportedSiteException;
use craft\helpers\Cp;
use craft\helpers\Html;
use craft\helpers\Json;
use craft\helpers\UrlHelper;
use craft\web\Controller;
use craft\web\CpScreenResponseBehavior;
use craft\web\Response as CraftResponse;

use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\MethodNotAllowedHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

use Throwable;

class FormsController extends Controller
{
    // Traits
    // =========================================================================

    use CrossOriginRequestTrait;


    // Properties
    // =========================================================================

    protected array|bool|int $allowAnonymous = [
        'refresh-tokens' => self::ALLOW_ANONYMOUS_LIVE,
    ];


    // Public Methods
    // =========================================================================

    public function beforeAction($action): bool
    {
        if (in_array($action->id, ['get-existing-fields', 'get-existing-field-configs', 'get-existing-notifications', 'get-form-usage'], true)) {
            $this->requireCpRequest();

            if (!Craft::$app->getUser()->checkPermission('formie-accessStencils')) {
                $this->requirePermission('formie-accessForms');
            }
        }

        if ($action->id === 'refresh-tokens') {
            BrowserRequestProfile::enter(true);
            $this->enableCsrfValidation = false;
        }

        return parent::beforeAction($action);
    }

    public function actionRefreshTokens(): Response
    {
        if ($response = $this->handleCrossOriginRequest(['GET', 'OPTIONS'])) {
            return $response;
        }

        if (!$this->request->getIsGet()) {
            throw new MethodNotAllowedHttpException('GET request required');
        }

        $form = $this->_getClientRequestForm();

        if (!$form) {
            throw new NotFoundHttpException('Form not found');
        }

        $requestToken = (string)$this->request->getQueryParam('requestToken', '');

        if ($requestToken !== '') {
            (new RuntimeConfiguration())->restoreToken($form, $requestToken);
        }

        $renderId = trim((string)$this->request->getParam('renderId', ''));

        if ($renderId !== '') {
            $form->setRenderId($renderId);
        }

        // Saved progress belongs to the page the form is on, not this action URL.
        if ($draftContext = $form->resolveDraftContextToken((string)$this->request->getQueryParam('draftContextToken', ''))) {
            $form->setDraftContext($draftContext);
        }

        $this->response->setNoCacheHeaders();

        return $this->asJson(RefreshTokensCompatibility::applyLegacyPayload(
            Formie::$plugin->getServerRenderPayloadBuilder()->buildRefreshTokensPayload($form)
        ));
    }

    public function actionIndex(): Response
    {
        $this->requirePermission('formie-accessForms');

        $canCreateForms = Craft::$app->getUser()->checkPermission('formie-createForms');
        $editableFormGroups = [];

        if ($canCreateForms) {
            foreach (Formie::$plugin->getFormGroups()->getAllGroups() as $group) {
                $editableFormGroups[] = [
                    'handle' => $group->handle,
                    'id' => (int)$group->id,
                    'name' => $group->name,
                    'uid' => $group->uid,
                ];
            }
        }

        // Until the first form exists, the index is one empty state. Trashed forms keep their row, so they count.
        if (!(new Query())->from(Table::FORMIE_FORMS)->exists()) {
            // The index's header menu only offers groups it lists as sources, which leaves out groups the user or the
            // current site can't use.
            $sourceKeys = array_column(Form::defineSources('index'), 'key');

            return $this->renderTemplate('formie/forms/_first-run', [
                'canCreateForms' => $canCreateForms,
                'editableFormGroups' => array_values(array_filter($editableFormGroups, fn(array $group) => in_array('group:' . $group['uid'], $sourceKeys, true))),
            ]);
        }

        Plugin::registerCpFormsIndexAssets();

        return $this->renderTemplate('formie/forms/index', [
            'canCreateForms' => $canCreateForms,
            'editableFormGroups' => $editableFormGroups,
            'showSiteMenu' => Formie::$plugin->getFormSitePropagation()->isEnabled(),
        ]);
    }

    public function actionNew(?Form $form = null): Response
    {
        $this->requirePermission('formie-createForms');

        $form = $form ?? new Form();

        // Craft Team requires specific permissions
        if (Craft::$app->edition === CmsEdition::Team && !Craft::$app->getUser()->checkPermission('formie-manageForms')) {
            return $this->renderTemplate('formie/forms/_team');
        }

        Plugin::registerCpNewFormAssets();

        $stencilOptions = array_merge([
            [
                'value' => '',
                'label' => Craft::t('formie', 'Blank Form'),
            ],
        ], array_map(static function(array $option): array {
            $option['value'] = (string)($option['value'] ?? '');

            return $option;
        }, Formie::$plugin->getStencils()->getStencilArray()));

        $groupId = $this->_resolveGroupIdFromRequest();

        if ($groupId) {
            $this->_requireGroupAvailableForActiveSite($groupId);
            $form->groupId = $groupId;
        }

        $settings = [
            'formId' => 'fui-new-form-form',
            'name' => $form->title,
            'handle' => $form->handle,
            'groupId' => $groupId,
            'siteId' => Formie::$plugin->getFormSitePropagation()->isEnabled()
                ? $this->_getActiveSiteId()
                : null,
            'applyStencilId' => (string)$this->request->getParam('applyStencilId', ''),
            'stencilOptions' => $stencilOptions,
            'formHandles' => ArrayHelper::getColumn(Form::find()->all(), 'handle'),
            'reservedHandles' => Formie::$plugin->getFields()->getReservedHandles(),
            'maxFormHandleLength' => HandleHelper::getMaxFormHandle(),
            'nameErrors' => $form->getErrors('title'),
            'handleErrors' => $form->getErrors('handle'),
            'cancelUrl' => UrlHelper::cpUrl('formie/forms'),
        ];

        $this->view->registerJs('new Craft.Formie.NewForm(' . Json::encode($settings) . ');');

        return $this->renderTemplate('formie/forms/_new');
    }

    public function actionEdit(mixed $segments = null, ?Form $form = null): Response
    {
        $formId = explode('/', $segments)[0] ?? null;

        if (!$formId) {
            throw new NotFoundHttpException('Form not found');
        }

        $form = $this->_getCpFormById((int)$formId);

        if (!$form) {
            throw new NotFoundHttpException('Form not found');
        }

        $currentUser = Craft::$app->getUser()->getIdentity();

        if (!$currentUser || !Formie::$plugin->getPermissions()->canManageForm($currentUser, $form)) {
            throw new ForbiddenHttpException('User is not permitted to perform this action');
        }

        Plugin::registerCpFormBuilderAssets();

        $variables = Formie::$plugin->getForms()->getFormBuilderVariables($form);

        $encodedVariables = Json::encode($variables);

        $this->view->registerJs('new Craft.Formie.FormBuilder(' . $encodedVariables . ');');

        return $this->renderTemplate('formie/forms/_edit', [
            'form' => $form,
            'builderSiteCrumb' => Formie::$plugin->getFormSiteOverrides()->getBuilderSiteCrumbConfig($form),
        ]);
    }

    public function actionTemplateFieldsSlideout(): Response
    {
        $this->requireCpRequest();

        $formId = $this->request->getParam('formId');
        $templateId = $this->request->getParam('templateId');

        $form = $formId ? $this->_getCpFormById((int)$formId) : null;

        if (!$form) {
            throw new NotFoundHttpException('Form not found');
        }

        $this->_requireFormManageAccess($form);

        $template = $templateId ? Formie::$plugin->getFormTemplates()->getTemplateById((int)$templateId) : null;

        if (!$template && $form->templateId) {
            $template = Formie::$plugin->getFormTemplates()->getTemplateById((int)$form->templateId);
        }

        $form->setTemplate($template);

        return $this->asCpScreen()
            ->docTitle(Craft::t('formie', 'Template Fields'))
            ->title(Craft::t('formie', 'Template Fields'))
            ->action('formie/forms/template-fields-slideout-save')
            ->prepareScreen(function(CraftResponse $response) use ($form, $template) {
                $fieldLayout = $form->getFieldLayout();
                $formContent = $fieldLayout->createForm($form);

                $components = [];
                $components[] = Html::hiddenInput('formId', (string)$form->id);
                $components[] = Html::hiddenInput('templateId', (string)$template->id);
                $components[] = Html::hiddenInput('siteId', (string)$form->siteId);
                $components[] = $formContent->render();
                $contentHtml = implode("\n", $components);

                $response
                    ->tabs($formContent->getTabMenu())
                    ->contentHtml($contentHtml);
            });
    }

    public function actionPreparePreview(): Response
    {
        $this->requireCpRequest();
        $this->requirePostRequest();
        $this->requirePermission('formie-accessForms');

        $bodyParams = $this->request->getBodyParams();

        if (!$bodyParams) {
            return $this->asJson([
                'error' => Craft::t('formie', 'Missing form preview data.'),
            ]);
        }

        try {
            $token = Formie::$plugin->getFormPreview()->createSession($bodyParams);

            return $this->asJson([
                'token' => $token,
            ]);
        } catch (Throwable $e) {
            Formie::error('Could not prepare form preview: {message}', [
                'message' => $e->getMessage(),
            ]);

            return $this->asJson([
                'error' => Craft::t('formie', 'Could not prepare form preview.'),
            ]);
        }
    }

    public function actionPreviewSlideout(): Response
    {
        $this->requireCpRequest();
        $this->requirePermission('formie-accessForms');

        $previewKey = (string)$this->request->getParam('previewKey');

        if ($previewKey === '') {
            throw new NotFoundHttpException('Form preview not found.');
        }

        Formie::$plugin->getFormPreview()->registerSlideoutCss();

        $response = $this->asCpScreen()
            ->docTitle(Craft::t('formie', 'Form Preview'))
            ->title(Craft::t('formie', 'Form Preview'))
            ->contentHtml(Formie::$plugin->getFormPreview()->getSlideoutContentHtml($previewKey))
            ->prepareScreen(function(CraftResponse $response, string $containerId): void {
                Formie::$plugin->getFormPreview()->registerSlideoutPaneHeader($containerId);
            });

        $screen = $response->getBehavior(CpScreenResponseBehavior::NAME);

        if ($screen instanceof CpScreenResponseBehavior) {
            $notice = Formie::$plugin->getFormPreview()->getSlideoutToolbarHtml();

            if (method_exists($screen, 'toolbarHtml')) {
                $screen->toolbarHtml($notice);
            } else {
                // Before Craft 5.7, keep the preview notice above the iframe in the body.
                $screen->contentHtml($notice . Formie::$plugin->getFormPreview()->getSlideoutContentHtml($previewKey));
            }

            $screen->slideoutBodyClass = 'so-full-details formie-form-preview-slideout';
        }

        return $response;
    }

    public function actionPreviewFrame(): Response
    {
        $this->requireCpRequest();
        $this->requirePermission('formie-accessForms');

        $previewKey = (string)$this->request->getParam('previewKey');

        if ($previewKey === '') {
            throw new NotFoundHttpException('Form preview not found.');
        }

        try {
            $preview = Formie::$plugin->getFormPreview()->renderPreviewFrame($previewKey);
        } catch (NotFoundHttpException $e) {
            throw $e;
        } catch (Throwable $e) {
            Formie::error('Could not render form preview: {message}', [
                'message' => $e->getMessage(),
            ]);

            throw new NotFoundHttpException('Form preview could not be rendered.');
        }

        $html = Craft::$app->getView()->renderTemplate('formie/forms/_preview-frame', [
            'formHtml' => $preview['html'],
            'themeCss' => $preview['themeCss'] ?? '',
        ]);

        return $this->asRaw($html);
    }

    public function actionPreviewSubmit(): ?Response
    {
        $this->requirePostRequest();

        $token = (string)$this->request->getParam('previewToken');

        if ($token === '') {
            throw new NotFoundHttpException('Form preview not found.');
        }

        $this->requirePermission('formie-accessForms');

        Formie::$plugin->getFormPreview()->setPreviewSubmittedFlash($token);

        return $this->redirect(Formie::$plugin->getFormPreview()->getPreviewFrameUrl($token));
    }

    public function actionTemplateFieldsSlideoutSave(): ?Response
    {
        $this->requireCpRequest();
        $this->requirePostRequest();

        $formId = $this->request->getParam('formId');
        $templateId = $this->request->getParam('templateId');

        $form = $formId ? $this->_getCpFormById((int)$formId) : null;

        if (!$form) {
            throw new NotFoundHttpException('Form not found');
        }

        $this->_requireFormManageAccess($form);

        $template = $templateId ? Formie::$plugin->getFormTemplates()->getTemplateById((int)$templateId) : null;

        if (!$template) {
            throw new NotFoundHttpException('Template not found');
        }

        $form->setTemplate($template);
        $form->setFieldValuesFromRequest('fields');

        if (!Craft::$app->getElements()->saveElement($form)) {
            Formie::error('Couldn\'t save form - {e}.', ['e' => Json::encode($form->getErrors())]);

            if ($this->request->getAcceptsJson()) {
                return $this->asJson([
                    'errors' => $form->getErrors(),
                ]);
            }

            $this->setFailFlash(Craft::t('formie', 'Couldn\'t save form.'));

            Craft::$app->getUrlManager()->setRouteParams([
                'form' => $form,
            ]);

            return null;
        }

        return $this->asSuccess(Craft::t('formie', 'Template fields saved.'));
    }

    public function actionSave(): ?Response
    {
        $this->requirePostRequest();

        $request = Craft::$app->getRequest();
        $formId = (int)$request->getParam('id');
        $siteOverrides = Formie::$plugin->getFormSiteOverrides();
        $siteId = (int)($request->getParam('siteId') ?: Craft::$app->getSites()->getCurrentSite()->id);
        $currentUser = Craft::$app->getUser()->getIdentity();
        $site = Craft::$app->getSites()->getSiteById($siteId);
        $canTranslateNotifications = false;
        $canTranslateFields = true;

        if (!$site) {
            throw new NotFoundHttpException('Site not found');
        }

        if (Craft::$app->getIsMultiSite()) {
            $this->requirePermission('editSite:' . $site->uid);
        }

        if ($formId) {
            // Authorize the saved layout before translations or posted settings can change it.
            $persistedForm = Craft::$app->getElements()->getElementById($formId, Form::class, $siteId);

            if (!$persistedForm) {
                throw new NotFoundHttpException('Form not found');
            }

            if (!$currentUser || !Formie::$plugin->getPermissions()->canManageForm($currentUser, $persistedForm)) {
                throw new ForbiddenHttpException('User is not permitted to perform this action');
            }

            $canTranslateNotifications = Formie::$plugin->getPermissions()->canShowFormBuilderTab($currentUser, $persistedForm, 'formie-showNotifications');
            $canTranslateFields = Formie::$plugin->getPermissions()->canShowFormBuilderTab($currentUser, $persistedForm, Permissions::PERM_SHOW_FORM_FIELDS);
            $translations = $request->getBodyParam('translations');

            if (is_string($translations)) {
                $translations = Json::decodeIfJson($translations);
            }

            if ($siteOverrides->isEnabled() && $siteId !== $siteOverrides->getSourceSiteId($persistedForm) && is_array($translations)) {
                $fieldOverrides = $translations['fieldOverrides'] ?? [];

                if (!is_array($fieldOverrides)) {
                    throw new BadRequestHttpException('Invalid field translations.');
                }

                $fieldSiteOverrides = Formie::$plugin->getFieldSiteOverrides();
                $allowedIds = $fieldSiteOverrides->collectFieldDefinitionIds($persistedForm);
                $outsideIds = array_diff_key($fieldOverrides, array_fill_keys($allowedIds, true));

                // A synced field added in this save can be translated with the selection that adds it.
                if ($outsideIds !== []) {
                    $pages = Json::decodeIfJson($request->getBodyParam('pages', []));
                    $syncedIds = is_array($pages) ? $fieldSiteOverrides->collectSyncedDefinitionIdsFromBuilderPages($pages, $formId) : [];
                    $outsideIds = array_diff_key($outsideIds, array_fill_keys($syncedIds, true));
                }

                if ($outsideIds !== []) {
                    throw new ForbiddenHttpException('Field translations are outside this form.');
                }
            }
        }

        $form = Formie::$plugin->getForms()->buildFormFromPost();
        $isNewForm = !$form->id;
        $sourceSiteId = $siteOverrides->getSourceSiteId($form);

        $saveAsNew = (bool)$request->getParam('saveAsNew');

        // If the user has create permissions, but not edit permissions, we can run into issues...
        if (!$form->uid) {
            $this->requirePermission('formie-createForms');
        } else {
            if (!$currentUser || !Formie::$plugin->getPermissions()->canManageForm($currentUser, $form)) {
                throw new ForbiddenHttpException('User is not permitted to perform this action');
            }

            // A form's own manage grant doesn't extend to other groups, so moving it needs permission on the new group.
            if ($formId && !$saveAsNew && (int)$persistedForm->groupId !== (int)$form->groupId && !Formie::$plugin->getPermissions()->canManageFormInGroup($currentUser, $form->getGroup())) {
                throw new ForbiddenHttpException('User is not permitted to perform this action');
            }
        }

        if ($sitePolicyError = $this->_validateFormGroupSitePolicy($form)) {
            $form->addError('groupId', $sitePolicyError);

            if ($this->request->getAcceptsJson()) {
                return $this->asJson([
                    'errors' => $form->getErrors(),
                ]);
            }

            $this->setFailFlash($sitePolicyError);

            Craft::$app->getUrlManager()->setRouteParams([
                'form' => $form,
            ]);

            return null;
        }

        if ($siteAvailabilityError = Formie::$plugin->getFormSitePropagation()->validateFormSiteAvailability($form)) {
            $form->addError('groupId', $siteAvailabilityError);

            if ($this->request->getAcceptsJson()) {
                return $this->asJson([
                    'errors' => $form->getErrors(),
                ]);
            }

            $this->setFailFlash($siteAvailabilityError);

            Craft::$app->getUrlManager()->setRouteParams([
                'form' => $form,
            ]);

            return null;
        }

        if ($saveAsNew) {
            $this->requirePermission('formie-createForms');

            $transaction = Craft::$app->getDb()->beginTransaction();

            try {
                $duplicatedForm = Craft::$app->getElements()->duplicateElement($form, $form->getDuplicateAttributes());
                $translations = $request->getBodyParam('translations');

                if (is_string($translations)) {
                    $translations = Json::decodeIfJson($translations);
                }

                // The copy keeps this site's unsaved translations, as saving the form would.
                if ($formId && $siteOverrides->isEnabled() && $siteId !== $sourceSiteId && is_array($translations)) {
                    if (!$canTranslateNotifications) {
                        unset($translations['notifications']);
                    }

                    if (!$canTranslateFields) {
                        $translations = $this->_withoutFieldTranslations($translations);
                    }

                    Formie::$plugin->getStencils()->materializeTranslationsForCopy($form, $duplicatedForm, $siteId, $translations);
                }

                $transaction->commit();
            } catch (InvalidElementException $e) {
                $transaction->rollBack();
                $errors = $e->element->getErrors();

                Formie::error('Couldn\'t save form as new - {e}.', ['e' => Json::encode($errors)]);

                if ($this->request->getAcceptsJson()) {
                    return $this->asJson([
                        'errors' => $errors,
                    ]);
                }

                $this->setFailFlash(Craft::t('formie', 'Couldn\'t save form as new.'));

                Craft::$app->getUrlManager()->setRouteParams([
                    'form' => $form,
                ]);

                return null;
            } catch (Throwable $e) {
                $transaction->rollBack();

                Formie::error('Couldn\'t save form as new - {message}', [
                    'message' => $e->getMessage(),
                ]);

                $errors = ['form' => [Craft::t('formie', 'Couldn\'t save form as new.')]];

                if ($this->request->getAcceptsJson()) {
                    return $this->asJson([
                        'errors' => $errors,
                    ]);
                }

                $this->setFailFlash(Craft::t('formie', 'Couldn\'t save form as new.'));

                Craft::$app->getUrlManager()->setRouteParams([
                    'form' => $form,
                ]);

                return null;
            }


            if (!$duplicatedForm) {
                Formie::error('Couldn\'t save form as new - {e}.', ['e' => Json::encode($form->getErrors())]);

                if ($this->request->getAcceptsJson()) {
                    return $this->asJson([
                        'errors' => $form->getErrors(),
                    ]);
                }

                $this->setFailFlash(Craft::t('formie', 'Couldn\'t save form as new.'));

                Craft::$app->getUrlManager()->setRouteParams([
                    'form' => $form,
                ]);

                return null;
            }

            if ($currentUser = Craft::$app->getUser()->getIdentity()) {
                Formie::$plugin->getPermissions()->grantCreatorPermissions($currentUser, $duplicatedForm);
            }

            $variables = Formie::$plugin->getForms()->getFormBuilderVariables($duplicatedForm);
            $variables['redirect'] = $duplicatedForm->getCpEditUrl();

            if ($this->request->getAcceptsJson()) {
                return $this->asJson($variables);
            }

            $this->setSuccessFlash(Craft::t('formie', 'Form saved.'));

            return $this->redirectToPostedUrl($duplicatedForm);
        }

        try {
            $saved = Craft::$app->getElements()->saveElement($form);
        } catch (UnsupportedSiteException) {
            // The group's policy can still leave out the site the form is being saved in. Craft throws this before writing anything.
            $form->addError('groupId', Craft::t('formie', 'This form can’t be enabled on the selected site under the group’s propagation policy.'));
            $saved = false;
        }

        if (!$saved) {
            Formie::error('Couldn\'t save form - {e}.', ['e' => Json::encode($form->getErrors())]);

            if ($this->request->getAcceptsJson()) {
                return $this->asJson([
                    'errors' => $form->getErrors(),
                ]);
            }

            $this->setFailFlash(Craft::t('formie', 'Couldn\'t save form.'));

            Craft::$app->getUrlManager()->setRouteParams([
                'form' => $form,
            ]);

            return null;
        }

        // If this was a new form, redirect to the edit page
        if ($isNewForm) {
            if ($currentUser = Craft::$app->getUser()->getIdentity()) {
                Formie::$plugin->getPermissions()->grantCreatorPermissions($currentUser, $form);
            }

            $this->setSuccessFlash(Craft::t('formie', 'Form created.'));

            if ($this->request->getAcceptsJson()) {
                return $this->asJson([
                    'success' => true,
                    'redirect' => $form->getCpEditUrl(),
                ]);
            }

            return $this->redirectToPostedUrl($form);
        }

        $savedForm = $form;

        // Grant the creator scoped access when they can create but not manage globally.
        if ($currentUser = Craft::$app->getUser()->getIdentity()) {
            Formie::$plugin->getPermissions()->grantCreatorPermissions($currentUser, $savedForm);
        }

        $translations = $request->getBodyParam('translations');

        if (is_string($translations)) {
            $translations = Json::decodeIfJson($translations);
        }

        if (
            !$isNewForm
            && $siteOverrides->isEnabled()
            && $siteId !== $sourceSiteId
            && is_array($translations)
        ) {
            // Omitted notification, page and field overrides retain their stored values during the merge.
            if (!$canTranslateNotifications) {
                unset($translations['notifications']);
            }

            if (!$canTranslateFields) {
                $translations = $this->_withoutFieldTranslations($translations);
            }

            $siteOverrides->saveTranslationBundle((int)$savedForm->id, $siteId, $translations);
        }

        $variables = Formie::$plugin->getForms()->getFormBuilderVariables($savedForm, $siteId);
        $variables['redirect'] = null;

        if (
            !$isNewForm
            && $siteOverrides->isEnabled()
            && $siteId !== $sourceSiteId
            && is_array($variables['canonicalData'] ?? null)
        ) {
            $variables['data'] = $siteOverrides->applyToBuilderData(
                $variables['canonicalData'],
                $siteId,
            );

            if (is_array($variables['multiSite'] ?? null)) {
                $variables['multiSite']['overrides'] = $siteOverrides->getAllOverrides((int)$savedForm->id);
            }
        }

        if ($this->request->getAcceptsJson()) {
            return $this->asJson($variables);
        }

        $this->setSuccessFlash(Craft::t('formie', 'Form saved.'));

        return $this->redirectToPostedUrl($savedForm);
    }

    public function actionSaveAsStencil(): ?Response
    {
        $this->requirePostRequest();
        $this->requirePermission('formie-accessStencils');

        // Authorize the persisted source before posted settings can change its group.
        if ($sourceId = $this->request->getParam('id')) {
            $source = Craft::$app->getElements()->getElementById(
                $sourceId,
                Form::class,
                $this->request->getParam('siteId'),
            );

            if (!$source) {
                throw new NotFoundHttpException('Form not found');
            }

            $this->_requireFormManageAccess($source);
        }

        $stencils = Formie::$plugin->getStencils()->getAllStencils();
        $stencilHandles = ArrayHelper::getColumn($stencils, 'handle');
        $handle = $this->request->getParam('handle');

        // Instance stencils by default. A project stencil must be asked for, and saveStencil() refuses it when admin changes are disabled.
        $stencil = new Stencil([
            'scope' => $this->request->getParam('scope') === Stencils::SCOPE_PROJECT ? Stencils::SCOPE_PROJECT : Stencils::SCOPE_SITE,
        ]);
        $stencil->name = $this->request->getParam('title');

        // Resolve the handle, in case it already exists
        $stencil->handle = HandleHelper::getUniqueHandle($stencilHandles, $handle, maxLength: 255);

        if ($templateId = $this->request->getParam('templateId')) {
            $template = Formie::$plugin->getFormTemplates()->getTemplateById($templateId);
            $stencil->setTemplate($template);
        }

        if ($statusId = $this->request->getParam('defaultStatusId')) {
            $status = Formie::$plugin->getSubmissionStatuses()->getStatusById($statusId);
            $stencil->setDefaultStatus($status);
        }

        // Set form data.
        $stencil->data = new StencilData();
        $stencil->data->userDeletedAction = $this->request->getParam('userDeletedAction', $stencil->data->userDeletedAction);
        $stencil->data->fileUploadsAction = $this->request->getParam('fileUploadsAction', $stencil->data->fileUploadsAction);
        $stencil->data->dataRetention = $this->request->getParam('dataRetention', $stencil->data->dataRetention);
        $stencil->data->dataRetentionValue = $this->request->getParam('dataRetentionValue', $stencil->data->dataRetentionValue);

        // Build temp form for validation.
        $form = Formie::$plugin->getForms()->buildFormFromPost(allowNotificationChanges: true);

        $user = Craft::$app->getUser()->getIdentity();

        if (!$user) {
            throw new ForbiddenHttpException('User is not permitted to copy user group assignments');
        }

        Formie::$plugin->getForms()->requireUserGroupCopyAccess($form, $user);

        // Populate the stencil data with data prepped for the form
        $stencil->data->populateFormData($form);
        Formie::$plugin->getStencils()->populateTranslationBundlesFromForm($stencil, $form);

        $siteId = (int)$this->request->getParam('siteId');
        $site = $siteId ? Craft::$app->getSites()->getSiteById($siteId) : null;
        $translations = $this->request->getBodyParam('translations');

        if (is_string($translations)) {
            $translations = Json::decodeIfJson($translations);
        }

        // A secondary site's builder posts source content and that site's translations separately.
        if ($site && $sourceId && is_array($translations) && $user->can('editSite:' . $site->uid)) {
            Formie::$plugin->getStencils()->populateTranslationBundleFromBuilder($stencil, $form, $siteId, $translations);
        }

        // The redirect entry is stored outside the stencil data.
        $stencil->redirectEntryId = $form->redirectEntryId;
        $stencil->redirectEntrySiteId = $form->redirectEntrySiteId;

        // Don't validate the handle.
        $form->handle .= random_int(0, mt_getrandmax());

        $form->validate();

        $formErrors = $form->getErrors();

        if ($formErrors || !Formie::$plugin->getStencils()->saveStencil($stencil)) {
            if ($this->request->getAcceptsJson()) {
                return $this->asJson([
                    'success' => false,
                    'config' => $stencil->getFormBuilderConfig(),
                    'notifications' => $stencil->getNotificationsConfig(),
                ]);
            }

            $this->setFailFlash(Craft::t('formie', 'Couldn\'t save stencil.'));

            Craft::$app->getUrlManager()->setRouteParams([
                'form' => $stencil,
                'stencil' => $stencil,
            ]);

            return null;
        }

        if ($this->request->getAcceptsJson()) {
            return $this->asJson([
                'success' => true,
                'config' => $stencil->getFormBuilderConfig(),
                'notifications' => $stencil->getNotificationsConfig(),
                'redirect' => $stencil->getCpEditUrl(),
                'redirectMessage' => Craft::t('formie', 'Stencil saved.'),
            ]);
        }

        $this->setSuccessFlash(Craft::t('formie', 'Stencil saved.'));

        return $this->redirectToPostedUrl($stencil);
    }

    public function actionDeleteForm(): ?Response
    {
        $this->requirePostRequest();

        $this->requirePermission('formie-deleteForms');

        $formId = $this->request->getRequiredBodyParam('formId');

        $form = $this->_getCpFormById((int)$formId);

        if (!$form) {
            throw new NotFoundHttpException('Form not found');
        }

        $currentUser = Craft::$app->getUser()->getIdentity();

        if (!Formie::$plugin->getPermissions()->canDeleteForm($currentUser, $form)) {
            throw new ForbiddenHttpException('User is not permitted to perform this action');
        }

        if (!Craft::$app->getElements()->deleteElement($form)) {
            if ($this->request->getAcceptsJson()) {
                return $this->asJson(['success' => false]);
            }

            $this->setFailFlash(Craft::t('app', 'Couldn\'t delete form.'));

            Craft::$app->getUrlManager()->setRouteParams([
                'form' => $form,
            ]);

            return null;
        }

        $this->setSuccessFlash(Craft::t('app', 'Form deleted.'));

        if ($this->request->getAcceptsJson()) {
            return $this->asJson([
                'success' => true,
                'redirect' => UrlHelper::cpUrl('formie/forms'),
            ]);
        }

        return $this->redirectToPostedUrl($form);
    }

    public function actionGetExistingFields(): Response
    {
        $this->requirePostRequest();

        $compact = (bool)$this->request->getParam('compact', false);
        $includeFields = (bool)$this->request->getParam('includeFields', true);
        $formKey = $this->request->getParam('formKey');
        $search = trim((string)$this->request->getParam('search', ''));

        $target = $this->_getExistingResourceTarget();
        $form = $target instanceof Form ? $target : null;

        if ($compact) {
            if (!$includeFields) {
                return $this->asJson(Formie::$plugin->getFields()->getExistingFieldFormOptions($form));
            }

            return $this->asJson(Formie::$plugin->getFields()->getExistingFieldSummaries($form, $formKey, $search));
        }

        $existingFields = Formie::$plugin->getFields()->getExistingFields($form);

        return $this->asJson($existingFields);
    }

    public function actionGetExistingFieldConfigs(): Response
    {
        $this->requirePostRequest();

        $fieldIds = $this->request->getParam('fieldIds', []);

        $target = $this->_getExistingResourceTarget();
        $form = $target instanceof Form ? $target : null;
        $existingFieldConfigs = Formie::$plugin->getFields()->getExistingFieldConfigs($fieldIds, $form);

        return $this->asJson($existingFieldConfigs);
    }

    public function actionGetExistingNotifications(): Response
    {
        $this->requirePostRequest();

        $compact = (bool)$this->request->getParam('compact', false);
        $includeNotifications = (bool)$this->request->getParam('includeNotifications', true);
        $formKey = $this->request->getParam('formKey');
        $search = trim((string)$this->request->getParam('search', ''));

        $form = $this->_getExistingResourceTarget(true);

        if ($compact) {
            if (!$includeNotifications) {
                return $this->asJson(Formie::$plugin->getNotifications()->getExistingNotificationFormOptions($form));
            }

            return $this->asJson(Formie::$plugin->getNotifications()->getExistingNotificationSummaries($form, $formKey, $search));
        }

        $existingNotifications = Formie::$plugin->getNotifications()->getExistingNotifications($form);

        return $this->asJson($existingNotifications);
    }

    public function actionGetQuestionnaireResults(): Response
    {
        $formId = (int)$this->request->getRequiredParam('formId');

        $form = $this->_getCpFormById((int)$formId);

        if (!$form) {
            throw new NotFoundHttpException('Form not found');
        }

        if (!$form->showsQuestionnaireResultsTab()) {
            throw new NotFoundHttpException('Questionnaire not found');
        }

        $user = Craft::$app->getUser()->getIdentity();

        if (!$user || !Formie::$plugin->getPermissions()->canViewSubmissions($user, $form)) {
            throw new ForbiddenHttpException('User is not permitted to perform this action');
        }

        $results = Formie::$plugin->getQuestionnaireResults()->getResults($form);

        if ($results === null) {
            throw new NotFoundHttpException('Questionnaire not found');
        }

        return $this->asJson($results);
    }

    public function actionGetFormUsage(): Response
    {
        $formId = (int)$this->request->getRequiredParam('formId');
        $isStencil = filter_var($this->request->getRequiredParam('isStencil'), FILTER_VALIDATE_BOOLEAN);

        if ($isStencil) {
            $this->requirePermission('formie-accessStencils');

            if (!Formie::$plugin->getStencils()->getStencilById($formId)) {
                throw new NotFoundHttpException('Stencil not found.');
            }

            return $this->asJson([]);
        }

        $form = $this->_getCpFormById((int)$formId);

        if (!$form) {
            throw new NotFoundHttpException('Form not found.');
        }

        $this->_requireFormManageAccess($form);

        $user = Craft::$app->getUser()->getIdentity();

        if (!Formie::$plugin->getPermissions()->canShowFormBuilderTab($user, $form, 'formie-showFormUsage')) {
            throw new ForbiddenHttpException('User is not permitted to perform this action');
        }

        $formUsage = Formie::$plugin->getForms()->getFormUsage($form);

        return $this->asJson($formUsage);
    }


    // Private Methods
    // =========================================================================

    private function _withoutFieldTranslations(array $translations): array
    {
        // Page names and field labels belong to the fields tab, so users without it keep the stored ones.
        unset($translations['pages'], $translations['fields'], $translations['fieldOverrides'], $translations['fieldInstanceOverrides']);

        return $translations;
    }

    private function _getCpFormById(int $formId): ?Form
    {
        // Control panel operations must also resolve disabled forms. Each action
        // checks its own permissions before exposing or modifying the form.
        return Form::find()->id($formId)->status(null)->one();
    }

    private function _requireFormManageAccess(Form $form): void
    {
        $user = Craft::$app->getUser()->getIdentity();

        if (!Formie::$plugin->getPermissions()->canManageForm($user, $form)) {
            throw new ForbiddenHttpException('User is not permitted to perform this action');
        }
    }

    private function _getExistingResourceTarget(bool $requireNotificationAccess = false): Form|Stencil|null
    {
        $formId = (int)$this->request->getParam('formId', 0);
        $isStencil = filter_var($this->request->getParam('isStencil', false), FILTER_VALIDATE_BOOLEAN);

        if ($isStencil) {
            $this->requirePermission('formie-accessStencils');

            if (!$formId) {
                return null;
            }

            $stencil = Formie::$plugin->getStencils()->getStencilById($formId);

            if (!$stencil) {
                throw new NotFoundHttpException('Stencil not found.');
            }

            return $stencil;
        }

        if (!$formId) {
            $this->requirePermission('formie-createForms');

            if ($requireNotificationAccess) {
                $this->requirePermission('formie-createNotifications');
            }

            return null;
        }

        $form = $this->_getCpFormById((int)$formId);

        if (!$form) {
            throw new NotFoundHttpException('Form not found.');
        }

        $user = Craft::$app->getUser()->getIdentity();
        $permissions = Formie::$plugin->getPermissions();

        if (!$permissions->canManageForm($user, $form)) {
            throw new ForbiddenHttpException('User is not permitted to perform this action');
        }

        if ($requireNotificationAccess && !$permissions->canShowFormBuilderTab($user, $form, 'formie-showNotifications')) {
            throw new ForbiddenHttpException('User is not permitted to perform this action');
        }

        return $form;
    }

    private function _getClientRequestForm(): ?Form
    {
        $formHandle = RefreshTokensCompatibility::resolveRequestedHandle($this->request);

        if ($formHandle === '') {
            return null;
        }

        $query = Form::find()->handle($formHandle);
        $siteId = SiteHelper::resolveRequestSiteId(
            $this->request->getParam('siteId'),
            $this->request->getParam('siteHandle'),
        );
        $query->siteId($siteId);

        return $query->one();
    }

    private function _getFormHandles(int $formId): array
    {
        return (new Query())
            ->select(['handle'])
            ->from([Table::FORMIE_FORMS])
            ->where(['not', ['id' => $formId]])
            ->column();
    }

    private function _resolveGroupIdFromRequest(): ?int
    {
        $groupId = StringHelper::toId($this->request->getParam('groupId'));

        if ($groupId) {
            return $groupId;
        }

        $source = $this->request->getParam('source');

        if (is_string($source) && str_starts_with($source, 'group:')) {
            $group = Formie::$plugin->getFormGroups()->getGroupByUid(substr($source, 6));

            return $group?->id;
        }

        return null;
    }

    private function _getActiveSiteId(): int
    {
        $siteId = Craft::$app->getRequest()->getParam('siteId');

        if ($siteId) {
            return (int)$siteId;
        }

        $requestedSite = Cp::requestedSite();

        return (int)($requestedSite?->id ?? Craft::$app->getSites()->getCurrentSite()->id);
    }

    private function _requireGroupAvailableForActiveSite(int $groupId): void
    {
        $propagation = Formie::$plugin->getFormSitePropagation();

        if (!$propagation->isEnabled()) {
            return;
        }

        $group = Formie::$plugin->getFormGroups()->getGroupById($groupId);

        if ($group && !$propagation->isGroupAvailableForSite($group, $this->_getActiveSiteId())) {
            throw new ForbiddenHttpException(Craft::t('formie', 'This form group is not available for the selected site.'));
        }
    }

    private function _validateFormGroupSitePolicy(Form $form): ?string
    {
        $propagation = Formie::$plugin->getFormSitePropagation();

        if (!$propagation->isEnabled()) {
            return null;
        }

        $group = $form->getGroup();

        if ($propagation->isGroupAvailableForSite($group, $this->_getActiveSiteId())) {
            return null;
        }

        return Craft::t('formie', 'This form group is not available for the selected site.');
    }
}
