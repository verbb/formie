<?php
namespace verbb\formie\controllers;

use verbb\formie\Formie;
use verbb\formie\base\Automation;
use verbb\formie\base\FormInterface;
use verbb\formie\base\IntegrationInterface;
use verbb\formie\base\Payment as PaymentIntegration;
use verbb\formie\elements\Form;
use verbb\formie\elements\Submission;
use verbb\formie\helpers\IntegrationSecrets;
use verbb\formie\helpers\IntegrationSettingsPolicy;
use verbb\formie\integrations\elements\User as UserIntegration;
use verbb\formie\models\IntegrationSettingsContext;
use verbb\formie\services\Permissions;

use Craft;
use craft\elements\User;
use craft\helpers\Json;
use craft\web\Controller;

use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\Response;

use Throwable;

use verbb\auth\Auth;
use verbb\auth\helpers\Session;

class IntegrationsController extends Controller
{
    // Properties
    // =========================================================================

    protected array|bool|int $allowAnonymous = ['callback' => self::ALLOW_ANONYMOUS_LIVE];


    // Public Methods
    // =========================================================================

    public function beforeAction($action): bool
    {
        // Don't require CSRF validation for callback requests
        if ($action->id === 'callback') {
            $this->enableCsrfValidation = false;
        }

        if (in_array($action->id, ['save-integration', 'reorder-integrations', 'delete-integration', 'check-connection', 'connect', 'disconnect'], true)) {
            $this->requirePermission(Permissions::PERM_ACCESS_INTEGRATIONS);
        }

        return parent::beforeAction($action);
    }

    public function actionSaveIntegration(): ?Response
    {
        $savedIntegration = null;
        $this->requirePostRequest();

        $integrationsService = Formie::$plugin->getIntegrations();
        $type = $this->request->getParam('type');
        $integrationId = (int)$this->request->getParam('id');

        $settings = $postedSettings = $this->_postedProviderSettings($type);

        if ($integrationId) {
            $savedIntegration = $integrationsService->getIntegrationById($integrationId);

            if (!$savedIntegration) {
                throw new BadRequestHttpException("Invalid integration ID: $integrationId");
            }

            // Be sure to merge with any existing settings
            $settings = array_merge($savedIntegration->settings, $settings);
        }

        $integrationData = [
            'id' => $integrationId,
            'name' => $this->request->getParam('name'),
            'handle' => $this->request->getParam('handle'),
            'type' => $type,
            'sortOrder' => $savedIntegration?->sortOrder,
            'enabled' => (bool)$this->request->getParam('enabled'),
            'settings' => $settings,
            'uid' => $savedIntegration?->uid,
            'scope' => $savedIntegration?->scope ?? $this->request->getParam('scope'),
        ];

        $integration = $integrationsService->createIntegration($integrationData);
        $violation = IntegrationSettingsPolicy::violation($postedSettings, $savedIntegration->settings ?? [], IntegrationSecrets::sensitiveAttributes($integration), providerChanged: $savedIntegration && $savedIntegration::class !== $integration::class);

        if ($violation) {
            $this->setFailFlash($violation);

            Craft::$app->getUrlManager()->setRouteParams([
                'integration' => $integration,
            ]);

            return null;
        }

        if ($integration instanceof UserIntegration) {
            // Nested settings cannot change the identity used for the assignment baseline.
            $integration->id = $savedIntegration?->id;
            $integration->uid = $savedIntegration?->uid;
            $integration->scope = $integrationData['scope'];

            $user = Craft::$app->getUser()->getIdentity();

            if (!$user) {
                throw new ForbiddenHttpException('User is not permitted to configure user groups');
            }

            Formie::$plugin->getForms()->requireGlobalUserGroupAssignmentAccess(
                $integration,
                $savedIntegration instanceof UserIntegration ? $savedIntegration : null,
                $user,
                $settings,
            );
        }

        if (!$integrationsService->saveIntegration($integration)) {
            $this->setFailFlash(Craft::t('formie', 'Couldn’t save integration.'));

            // Send the integration back to the template
            Craft::$app->getUrlManager()->setRouteParams([
                'integration' => $integration,
            ]);

            Formie::error(Json::encode($integration->getErrors()));

            return null;
        }

        $this->setSuccessFlash(Craft::t('formie', 'Integration saved.'));

        return $this->redirectToPostedUrl($integration);
    }

    public function actionReorderIntegrations(): Response
    {
        $this->requirePostRequest();
        $this->requireAcceptsJson();

        $integrationIds = Json::decode($this->request->getRequiredParam('ids'));
        Formie::$plugin->getIntegrations()->reorderIntegrations($integrationIds);

        return $this->asJson(['success' => true]);
    }

    public function actionDeleteIntegration(): Response
    {
        $this->requirePostRequest();

        $request = $this->request;
        $integrationId = $request->getRequiredParam('id');
        $integration = Formie::$plugin->getIntegrations()->getIntegrationById((int)$integrationId);

        if (!$integration || !Formie::$plugin->getIntegrations()->deleteIntegration($integration)) {
            $errors = $integration?->getFirstErrors() ?? [];
            $message = reset($errors) ?: Craft::t('formie', 'Unable to delete integration.');

            if ($request->getAcceptsJson()) {
                return $this->asJson(['success' => false, 'error' => $message]);
            }

            $this->setFailFlash($message);

            return $this->redirectToPostedUrl();
        }

        if ($request->getAcceptsJson()) {
            return $this->asJson([
                'success' => true,
            ]);
        }

        $this->setSuccessFlash(Craft::t('formie', 'Integration deleted.'));

        return $this->redirectToPostedUrl();
    }

    public function actionFormSettings(): Response
    {
        $integration = $this->_getFormSettingsIntegration();

        return $this->asJson($integration->refreshConfig()->all());
    }

    public function actionSendTestPayload(): Response
    {
        $integration = $this->_getFormSettingsIntegration();

        if (!$integration instanceof Automation) {
            throw new BadRequestHttpException('This integration does not support test payloads.');
        }

        $form = Formie::$plugin->getForms()->getFormById((int)$this->request->getParam('formId'));

        if (!$form) {
            throw new BadRequestHttpException('Save the form before sending a test payload.');
        }

        $submission = new Submission();
        $submission->setForm($form);
        Formie::$plugin->getSubmissions()->populateFakeSubmission($submission);
        $result = $integration->sendTestPayload($submission);

        // Return the semantic outcome, never the raw provider response or cached metadata.
        return $this->asJson([
            'success' => $result->isSuccessful(),
            'status' => $result->status->value,
            'message' => $result->isSuccessful() ? '' : Craft::t('formie', 'The test data was not delivered.'),
            'code' => $result->code,
        ]);
    }

    public function actionGetIntegrationFormSettingsConfig(): Response
    {
        $this->requireAcceptsJson();
        $this->requireCpRequest();

        try {
            $handle = (string)($this->request->getBodyParam('handle') ?? $this->request->getQueryParam('handle') ?? '');
            $formId = (int)($this->request->getBodyParam('formId') ?? $this->request->getQueryParam('formId') ?? 0);

            $handle = trim($handle);

            if ($handle === '') {
                throw new BadRequestHttpException('Missing required param: handle.');
            }

            if ($formId <= 0) {
                throw new BadRequestHttpException('Missing or invalid param: formId.');
            }

            $this->_requireIntegrationFormPermission($formId);

            $form = Craft::$app->getElements()->getElementById($formId, Form::class);

            if (!$form) {
                $form = Formie::$plugin->getStencils()->getStencilById($formId);
            }

            if (!($form instanceof FormInterface)) {
                throw new BadRequestHttpException('Form or stencil not found.');
            }

            $config = Formie::$plugin->getIntegrations()->getIntegrationFormSettingsConfig($handle, $form);

            if ($config === null) {
                return $this->asJson([
                    'success' => false,
                    'message' => Craft::t('formie', 'Unknown integration: “{handle}”.', ['handle' => $handle]),
                ]);
            }

            return $this->asJson($config);
        } catch (Throwable $e) {
            throw $e;
        }
    }

    public function actionCheckConnection(): Response
    {
        $this->requirePostRequest();

        $request = $this->request;
        $type = (string)$request->getParam('type');
        $integrationId = (int)$request->getParam('id');

        if (!$integrationId) {
            return $this->asFailure(Craft::t('formie', 'Unknown integration: “{id}”', ['id' => $integrationId]));
        }

        $integration = Formie::$plugin->getIntegrations()->getIntegrationById($integrationId);

        if (!$integration) {
            return $this->asFailure(Craft::t('formie', 'Unknown integration: “{id}”', ['id' => $integrationId]));
        }

        // Build a temporary integration instance with the currently posted settings
        // so connection checks reflect unsaved values. A read-only integration can't
        // have unsaved values, so it's checked with the settings it has.
        $settings = $this->_postedProviderSettings($type);

        if ($type && is_array($settings) && $integration->canEdit()) {
            $integrationData = [
                'id' => $integration->id,
                'name' => $request->getParam('name', $integration->name),
                'handle' => $request->getParam('handle', $integration->handle),
                'type' => $type,
                'sortOrder' => $integration->sortOrder,
                'enabled' => (bool)$request->getParam('enabled', $integration->enabled),
                'settings' => array_merge($integration->settings ?? [], $settings),
                'uid' => $integration->uid,
            ];

            $savedIntegration = $integration;
            $integration = Formie::$plugin->getIntegrations()->createIntegration($integrationData);
            $violation = IntegrationSettingsPolicy::violation($settings, $savedIntegration->settings ?? [], IntegrationSecrets::sensitiveAttributes($integration), providerChanged: $savedIntegration::class !== $integration::class);

            if ($violation) {
                return $this->asFailure($violation);
            }
        }

        if (!$integration::supportsConnection()) {
            return $this->asFailure(Craft::t('formie', '“{id}” does not support connection.', ['id' => $integrationId]));
        }

        try {
            // Check to see if it's valid. Exceptions help to provide errors nicely
            return $this->asJson([
                'success' => $integration->checkConnection(false),
            ]);
        } catch (Throwable $e) {
            throw $e;
        }
    }

    // OAuth Methods
    // =========================================================================

    public function actionConnect(): ?Response
    {
        $this->requirePostRequest();

        $integrationHandle = $this->request->getRequiredParam('integration');

        try {
            if (!($integration = Formie::$plugin->getIntegrations()->getIntegrationByHandle($integrationHandle))) {
                return $this->asFailure(Craft::t('formie', 'Unable to find integration “{integration}”.', ['integration' => $integrationHandle]));
            }

            return Auth::getInstance()->getOAuth()->connect('formie', $integration, $integration->id, [
                'integrationHandle' => $integrationHandle,
            ]);
        } catch (Throwable $e) {
            $error = Craft::t('formie', 'Unable to authorize connect “{integration}”: “{message}” {file}:{line}', [
                'integration' => $integrationHandle,
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            // Log the full error
            Formie::error($error);

            // Show an error when connecting to OAuth, instead of just in logs
            Craft::$app->getSession()->setFlash('formie-error', $error);

            return $this->asFailure(Craft::t('formie', 'Unable to authorize connect “{integration}”.', ['integration' => $integrationHandle]));
        }
    }

    public function actionCallback(): ?Response
    {
        $oauth = Auth::getInstance()->getOAuth();

        if ($response = $oauth->prepareCallback('formie')) {
            return $response;
        }

        $oauth->claimAuthorizedCallback('formie', fn(User $user): bool => $user->can(Permissions::PERM_ACCESS_INTEGRATIONS));

        // Get both the origin (failure) and redirect (success) URLs
        $origin = Session::get('origin');
        $redirect = Session::get('redirect');

        // Get the integration we're current authorizing
        if (!($integrationHandle = Session::get('integrationHandle'))) {
            Session::setError('formie', Craft::t('formie', 'Unable to find integration.'), true);

            return $this->redirect($origin);
        }

        if (!($integration = Formie::$plugin->getIntegrations()->getIntegrationByHandle($integrationHandle))) {
            Session::setError('formie', Craft::t('formie', 'Unable to find integration “{integration}”.', ['integration' => $integrationHandle]), true);

            return $this->redirect($origin);
        }

        try {
            // Fetch the access token from the integration and create a Token for us to use
            $token = $oauth->callback('formie', $integration, $integration->id);

            if (!$token) {
                Session::setError('formie', Craft::t('formie', 'Unable to fetch token.'), true);

                return $this->redirect($origin);
            }

            // Save the token to the Auth plugin, with a reference to this integration
            $token->reference = $integration->id;
            Auth::getInstance()->getTokens()->upsertToken($token);
        } catch (Throwable $e) {
            // Check if there are any meaningful errors returned from providers
            $message = implode(', ', array_filter([$e->getMessage(), $this->request->getParam('error'), $this->request->getParam('error_description')]));

            $error = Craft::t('formie', 'Unable to process callback for “{integration}”: “{message}” {file}:{line}', [
                'integration' => $integrationHandle,
                'message' => $message,
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            Formie::error($error);

            // Show the error detail in the CP
            Craft::$app->getSession()->setFlash('formie-error', $error);

            return $this->redirect($origin);
        }

        Session::setNotice('formie', Craft::t('formie', '{name} connected.', ['name' => $integration->name]), true);

        return $this->redirect($redirect);
    }

    public function actionDisconnect(): ?Response
    {
        $this->requirePostRequest();

        $integrationHandle = $this->request->getRequiredParam('integration');

        if (!($integration = Formie::$plugin->getIntegrations()->getIntegrationByHandle($integrationHandle))) {
            return $this->asFailure(Craft::t('formie', 'Unable to find integration “{integration}”.', ['integration' => $integrationHandle]));
        }

        if ($integration instanceof PaymentIntegration && $integration->id
            && Formie::$plugin->getSubscriptions()->hasManageableSubscriptionsForIntegration($integration->id)) {
            $integration->addError('id', Craft::t('formie', 'Cancel or complete active subscriptions before disconnecting this payment integration.'));

            return $this->asModelFailure($integration, Craft::t('formie', 'Unable to disconnect {name}.', ['name' => $integration->name]), 'integration');
        }

        // Delete all tokens for this integration
        Auth::getInstance()->getTokens()->deleteTokenByOwnerReference('formie', $integration->id);

        return $this->asModelSuccess($integration, Craft::t('formie', '{name} disconnected.', ['name' => $integration->name]), 'integration');
    }


    // Private Methods
    // =========================================================================

    private function _postedProviderSettings(string $type): array
    {
        $settings = $this->request->getParam('types.' . $type, []);

        if (!is_array($settings)) {
            return [];
        }

        // These belong to the saved integration, not its provider settings. Settings are merged over
        // the integration's own attributes, so posting them would retarget or unlock the record.
        foreach (['id', 'uid', 'scope', 'type', 'sortOrder', 'cache'] as $key) {
            unset($settings[$key]);
        }

        return $settings;
    }

    private function _getFormSettingsIntegration(): IntegrationInterface
    {
        $this->requirePostRequest();
        $this->requireCpRequest();

        $request = $this->request;
        $handle = (string)$request->getParam('integration');
        $formId = (int)$request->getParam('formId');
        $this->_requireIntegrationFormPermission($formId);
        $integration = Formie::$plugin->getIntegrations()->getIntegrationByHandle($handle);

        if (!$integration) {
            throw new BadRequestHttpException(Craft::t('formie', 'Unknown integration: “{handle}”', ['handle' => $handle]));
        }

        $integration = clone $integration;
        $settings = $request->getParam('settings');

        if (is_array($settings)) {
            $integration = Formie::$plugin->getIntegrations()->createIntegrationRuntime($integration, $settings);
        }

        $integration->settingsContext = new IntegrationSettingsContext([
            'dataKey' => $request->getParam('dataKey'),
        ]);

        return $integration;
    }

    private function _requireIntegrationFormPermission(int $formId): void
    {
        $user = Craft::$app->getUser()->getIdentity();

        if (!$formId) {
            throw new BadRequestHttpException('Missing form ID.');
        }

        $form = Craft::$app->getElements()->getElementById($formId, Form::class);

        if (!$form) {
            $form = Formie::$plugin->getStencils()->getStencilById($formId);
        }

        if (!($form instanceof FormInterface)) {
            throw new BadRequestHttpException('Invalid form ID.');
        }

        if ($form instanceof Form) {
            if (!Formie::$plugin->getPermissions()->canShowFormBuilderTab($user, $form, 'formie-showFormIntegrations')) {
                throw new ForbiddenHttpException('User is not permitted to perform this action');
            }

            return;
        }

        // Stencils do not have per-form integration scopes; require the global tab permission.
        if (!$user || !$user->can('formie-showFormIntegrations')) {
            throw new ForbiddenHttpException('User is not permitted to perform this action');
        }
    }
}
