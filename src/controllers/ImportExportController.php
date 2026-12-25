<?php
namespace verbb\formie\controllers;

use verbb\formie\Formie;
use verbb\formie\elements\Form;
use verbb\formie\helpers\ImportExportHelper;
use verbb\formie\helpers\StringHelper;
use verbb\formie\models\Settings;
use verbb\formie\services\FormImportFiles;
use verbb\formie\services\Permissions;

use Craft;
use craft\helpers\Console;
use craft\helpers\Html;
use craft\helpers\HtmlPurifier;
use craft\helpers\Json;
use craft\helpers\UrlHelper;
use craft\web\UploadedFile;

use yii\base\InvalidArgumentException as YiiInvalidArgumentException;
use yii\base\InvalidConfigException;
use yii\helpers\Markdown;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\HttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

use InvalidArgumentException;
use stdClass;
use Throwable;

class ImportExportController extends SettingsAccessController
{
    // Properties
    // =========================================================================

    protected ?string $settingsPage = 'import-export';


    // Public Methods
    // =========================================================================

    public function beforeAction($action): bool
    {
        if (!parent::beforeAction($action)) {
            return false;
        }

        match ($action->id) {
            'import', 'import-configure', 'import-complete', 'import-completed' => $this->requirePermission(Permissions::PERM_IMPORT_FORMS),
            'export' => $this->requirePermission(Permissions::PERM_EXPORT_FORMS),
            default => null,
        };

        return true;
    }

    public function actionIndex(?string $importError = null, ?string $exportError = null): ?Response
    {
        /* @var Settings $settings */
        $settings = Formie::$plugin->getSettings();

        return $this->renderTemplate('formie/settings/import-export', compact('settings', 'importError', 'exportError'));
    }

    public function actionImport(): ?Response
    {
        $this->requirePostRequest();

        $request = $this->request;
        $uploadedFile = UploadedFile::getInstanceByName('file');

        if (!$uploadedFile) {
            $this->setFailFlash(Craft::t('formie', 'An error occurred.'));

            Craft::$app->getUrlManager()->setRouteParams([
                'importError' => Craft::t('formie', 'You must upload a file.'),
            ]);

            return null;
        }

        $stream = fopen($uploadedFile->tempName, 'rb');

        if ($stream === false) {
            throw new HttpException(500, Craft::t('formie', 'Unable to read the uploaded form import file.'));
        }

        try {
            $filename = $this->_getImportFiles()->store($stream, $this->_getCurrentUserId());
        } finally {
            fclose($stream);
        }

        $object = new stdClass();
        $object->filename = $filename;

        return $this->redirectToPostedUrl($object);
    }

    public function actionImportConfigure(string $filename): ?Response
    {
        $request = $this->request;

        $json = $this->_getFormImportData($filename);

        if ($json === null) {
            return $this->_invalidFormImportResponse();
        }

        // Find an existing form with the same handle
        $existingForm = null;
        $formHandle = $json['handle'] ?? null;

        if ($formHandle) {
            $existingForm = Formie::$plugin->getForms()->getFormByHandle($formHandle);
        }

        $plan = ImportExportHelper::planImport($json, $existingForm, Craft::$app->getUser()->getIdentity());

        ob_start();
        $title = Html::encode($json['title'] ?? '');
        $handle = Html::encode($json['handle'] ?? '');
        $this->_stdout("Form: Preparing to import form “{$title}”.");
        $this->_stdout("    > Form title is “{$title}”.", Console::FG_GREEN);
        $this->_stdout("    > Form handle is “{$handle}”.", ($existingForm ? Console::FG_RED : Console::FG_GREEN));

        $pageCount = Craft::t('app', '{num, number} {num, plural, =1{page} other{pages}}', ['num' => count($json['pages'])]);
        $this->_stdout("    > Form contains {$pageCount}.", Console::FG_GREEN);

        $formFields = [];

        $pages = $json['pages'] ?? [];

        foreach ($pages as $page) {
            $rows = $page['rows'] ?? [];

            foreach ($rows as $row) {
                $fields = $row['fields'] ?? [];

                foreach ($fields as $field) {
                    $formFields[] = $field;
                }
            }
        }

        $fieldCount = Craft::t('app', '{num, number} {num, plural, =1{field} other{fields}}', ['num' => count($formFields)]);
        $this->_stdout("    > Form contains {$fieldCount}.", Console::FG_GREEN);

        foreach ($formFields as $field) {
            $type = explode('\\', $field['type']);
            $type = Html::encode(array_pop($type));

            // Handle Formie v2 exports
            $label = Html::encode($field['label'] ?? $field['settings']['label'] ?? '');
            $handle = Html::encode($field['handle'] ?? $field['settings']['handle'] ?? '');

            $synced = $plan['syncedFields'][strtolower((string)($field['syncedDefinitionUid'] ?? ''))] ?? null;
            $problem = $synced && (!$synced['canReuse'] || in_array($synced['status'], ['conflict', 'incompatible'], true));
            $note = $synced ? ' ' . $this->_syncedFieldNote($synced) : '';

            $this->_stdout("        > {$type}: “{$label}” `({$handle})`.{$note}", $problem ? Console::FG_RED : Console::FG_GREEN);
        }

        $notificationCount = Craft::t('app', '{num, number} {num, plural, =1{notification} other{notifications}}', ['num' => count($json['notifications'])]);

        if (count($json['notifications'])) {
            $this->_stdout("Notifications: Preparing to import {$notificationCount}.");

            foreach ($json['notifications'] as $notification) {
                $name = Html::encode($notification['name'] ?? '');
                $this->_stdout("    > “{$name}”.", Console::FG_GREEN);
            }
        }

        foreach ($plan['warnings'] as $warning) {
            $this->_stdout(Html::encode($warning), Console::FG_YELLOW);
        }

        foreach ($plan['dependencies'] as $dependency) {
            if ($dependency['action'] === 'create') {
                $kind = ImportExportHelper::RESOURCE_LABELS[$dependency['kind']];
                $this->_stdout(Html::encode("    > Will create the {$kind} “{$dependency['handle']}”."), Console::FG_GREEN);
            }
        }

        $summary = ob_get_clean();

        $variables = compact('filename', 'summary', 'json', 'existingForm', 'plan');
        $variables = array_merge($variables, Craft::$app->getUrlManager()->getRouteParams());

        return $this->renderTemplate('formie/settings/import-export/_import-configure', $variables);
    }

    public function actionImportComplete(): ?Response
    {
        $this->requirePostRequest();

        $request = $this->request;
        $filename = $request->getParam('filename');
        $formAction = $request->getParam('formAction');

        $json = $this->_getFormImportData($filename);

        if ($json === null) {
            return $this->_invalidFormImportResponse();
        }

        $handle = (string)($json['handle'] ?? '');

        if ($handle !== '' && !in_array($formAction, ['create', 'update'], true) && Formie::$plugin->getForms()->getFormByHandle($handle)) {
            Craft::$app->getUrlManager()->setRouteParams(['errors' => [Craft::t('formie', 'Choose how to handle the existing form.')]]);

            return $this->actionImportConfigure($filename);
        }

        // Locate the update target before applying its manage permission. CP index
        // visibility must not turn an inaccessible existing form into a new import.
        $existingForm = $formAction === 'update' && $handle !== ''
            ? Form::find()->withoutCpIndexScope()->handle($handle)->site('*')->unique()->status(null)->one()
            : null;

        if ($existingForm) {
            $user = Craft::$app->getUser()->getIdentity();

            if (!$user || !Formie::$plugin->getPermissions()->canManageForm($user, $existingForm)) {
                throw new ForbiddenHttpException('User is not permitted to update this form');
            }
        }

        $user = Craft::$app->getUser()->getIdentity();

        if (!$user) {
            throw new ForbiddenHttpException('User is not permitted to import forms');
        }

        $syncedFields = $request->getBodyParam('syncedFields', []);

        if (!is_array($syncedFields)) {
            throw new BadRequestHttpException('Invalid synced field import options.');
        }

        try {
            $form = ImportExportHelper::importForUser($json, $existingForm, $user, $syncedFields)->form;
        } catch (InvalidConfigException $e) {
            Craft::$app->getUrlManager()->setRouteParams(['errors' => [$e->getMessage()]]);

            return $this->actionImportConfigure($filename);
        }

        // check for errors
        if ($form->getErrors()) {
            $this->setFailFlash(Craft::t('formie', 'Unable to import form.'));

            Craft::$app->getUrlManager()->setRouteParams([
                'form' => $form,
                'errors' => $form->getErrors(),
            ]);

            return null;
        }

        try {
            $this->_getImportFiles()->delete($filename, $this->_getCurrentUserId());
        } catch (Throwable $e) {
            // The form is already imported, so failed temporary-file cleanup is non-fatal.
            Formie::warning('Unable to delete completed form import file: {message}', [
                'message' => $e->getMessage(),
            ]);
        }

        $this->setSuccessFlash(Craft::t('formie', 'Form imported.'));

        // Import permission does not grant access to the form-specific completion page.
        if (!Formie::$plugin->getPermissions()->canViewForm($user, $form)) {
            return $this->redirect(UrlHelper::cpUrl('formie/settings/import-export'));
        }

        return $this->redirectToPostedUrl($form);
    }

    public function actionImportCompleted(?int $formId): Response
    {
        $form = Form::find()
            ->withoutCpIndexScope()
            ->id($formId)
            ->one();

        if (!$form) {
            throw new NotFoundHttpException('Form not found');
        }

        $currentUser = Craft::$app->getUser()->getIdentity();

        if (!Formie::$plugin->getPermissions()->canViewForm($currentUser, $form)) {
            throw new ForbiddenHttpException('User is not permitted to perform this action');
        }

        return $this->renderTemplate('formie/settings/import-export/import-completed', compact('form'));
    }

    public function actionExport(): void
    {
        $request = $this->request;
        $formId = $request->getRequiredParam('formId');

        if (!$formId) {
            $this->setFailFlash(Craft::t('formie', 'An error occurred.'));

            Craft::$app->getUrlManager()->setRouteParams([
                'exportError' => Craft::t('formie', 'You must select a form.'),
            ]);

            return;
        }

        // Look the form up unscoped, so a form the user can't view returns a 403 on any request type.
        $formElement = Form::find()
            ->withoutCpIndexScope()
            ->id((int)$formId)
            ->site('*')
            ->unique()
            ->one();

        if (!$formElement) {
            throw new NotFoundHttpException('Form not found');
        }

        $currentUser = Craft::$app->getUser()->getIdentity();

        if (!Formie::$plugin->getPermissions()->canViewForm($currentUser, $formElement)) {
            throw new ForbiddenHttpException('User is not permitted to perform this action');
        }

        $data = ImportExportHelper::generateFormExport($formElement);
        $json = Json::encode($data, JSON_PRETTY_PRINT);

        Craft::$app->getResponse()->sendContentAsFile($json, 'formie-' . $formElement->handle . '-' . StringHelper::UUID() . '.json');

        Craft::$app->end();
    }


    // Private Methods
    // =========================================================================

    private function _getFormImportData(mixed $filename): ?array
    {
        try {
            $json = $this->_readImport($filename);
        } catch (InvalidArgumentException|YiiInvalidArgumentException) {
            return null;
        }

        // Multiple-form exports are reviewed and imported one form at a time.
        if (is_array($json) && isset($json[0])) {
            $json = $json[0];
        }

        if (!is_array($json) ||
            !is_string($json['handle'] ?? null) ||
            !is_array($json['pages'] ?? null) ||
            !is_array($json['notifications'] ?? null)
        ) {
            return null;
        }

        return $json;
    }

    private function _invalidFormImportResponse(): Response
    {
        $this->setFailFlash(Craft::t('formie', 'This file is not a valid Formie form export.'));

        return $this->redirect(UrlHelper::cpUrl('formie/settings/import-export'));
    }

    private function _syncedFieldNote(array $field): string
    {
        return Craft::t('formie', match (true) {
            !$field['canReuse'] => 'Synced field, you can’t manage every form using it.',
            $field['status'] === 'incompatible' => 'Synced field, different field type on this site.',
            $field['status'] === 'conflict' => 'Synced field, settings differ on this site.',
            $field['status'] === 'create' => 'Synced field, will be created.',
            default => 'Synced field, already on this site.',
        });
    }

    private function _stdout(string $string, string $color = ''): void
    {
        $class = '';

        if ($color) {
            $class = 'color-' . $color;
        }

        $html = HtmlPurifier::process(Markdown::processParagraph($string), [
            'HTML.Allowed' => 'p,blockquote,code,strong,em',
        ]);

        echo '<div class="log-label ' . $class . '">' . $html . '</div>';
    }

    private function _getImportFiles(): FormImportFiles
    {
        return new FormImportFiles(Craft::$app->getAssets()->getTempAssetUploadFs());
    }

    private function _getCurrentUserId(): int
    {
        return (int)Craft::$app->getUser()->getId();
    }

    private function _readImport(mixed $filename): mixed
    {
        try {
            $contents = $this->_getImportFiles()->read($filename, $this->_getCurrentUserId());
        } catch (InvalidArgumentException) {
            throw new BadRequestHttpException('Invalid import filename.');
        }

        if ($contents === null) {
            throw new HttpException(404, Craft::t('formie', 'This form import has expired or is no longer available. Upload the JSON file again.'));
        }

        return Json::decode($contents);
    }
}
