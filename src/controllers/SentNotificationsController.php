<?php
namespace verbb\formie\controllers;

use verbb\formie\Formie;
use verbb\formie\elements\SentNotification;
use verbb\formie\models\Settings;
use verbb\formie\web\assets\cp\CpAsset;

use Craft;
use craft\mail\Message;
use craft\web\Controller;

use yii\validators\EmailValidator;
use yii\web\HttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

class SentNotificationsController extends Controller
{
    // Public Methods
    // =========================================================================

    /**
     * @inheritdoc
     */
    public function beforeAction($action)
    {
        // Sent notifications hold submission content, so every action needs the CP permission to view them
        if ($action->id === 'settings') {
            $this->requireAdmin(false);
        } else {
            $this->requirePermission('formie-viewSentNotifications');
        }

        return parent::beforeAction($action);
    }

    /**
     * @inheritDoc
     */
    public function actionIndex(): Response
    {
        $this->getView()->registerAssetBundle(CpAsset::class);

        return $this->renderTemplate('formie/sent-notifications/index', []);
    }

    /**
     * @inheritDoc
     */
    public function actionSettings(): Response
    {
        $settings = Formie::$plugin->getSettings();

        return $this->renderTemplate('formie/settings/sent-notifications', compact('settings'));
    }

    /**
     * @inheritDoc
     */
    public function actionEdit(int $sentNotificationId = null, SentNotification $sentNotification = null): Response
    {
        $variables = compact('sentNotificationId', 'sentNotification');

        if (!$variables['sentNotification']) {
            if ($variables['sentNotificationId']) {
                $variables['sentNotification'] = SentNotification::find()
                    ->id($variables['sentNotificationId'])
                    ->one();

                if (!$variables['sentNotification']) {
                    throw new HttpException(404);
                }
            } else {
                throw new HttpException(404);
            }
        }

        $variables['title'] = $variables['sentNotification']->title;

        return $this->renderTemplate('formie/sent-notifications/_edit', $variables);
    }

    /**
     * @inheritDoc
     */
    public function actionGetResendModalContent()
    {
        $this->requireAcceptsJson();

        $request = Craft::$app->getRequest();
        $view = $this->getView();

        $sentNotification = SentNotification::find()
            ->id($request->getParam('id'))
            ->one();

        $modalHtml = $view->renderTemplate('formie/sent-notifications/_includes/resend-modal', [
            'sentNotification' => $sentNotification,
        ]);

        return $this->asJson([
            'success' => true,
            'modalHtml' => $modalHtml,
            'headHtml' => $view->getHeadHtml(),
            'footHtml' => $view->getBodyHtml(),
        ]);
    }

    /**
     * @inheritDoc
     */
    public function actionResend()
    {
        $this->requirePostRequest();
        $this->requireAcceptsJson();

        $request = Craft::$app->getRequest();

        $sentNotification = SentNotification::find()
            ->id($request->getRequiredParam('id'))
            ->one();

        if (!$sentNotification) {
            $error = Craft::t('formie', 'Sent Notification not found.');

            Craft::$app->getSession()->setError($error);

            return $this->asErrorJson($error);
        }

        $emails = $request->getRequiredParam('to');

        if (!$emails) {
            $error = Craft::t('formie', 'No recipients provided.');

            Craft::$app->getSession()->setError($error);

            return $this->asErrorJson($error);
        }

        $emails = str_replace(';', ',', $emails);
        $emails = preg_split('/[\s,]+/', $emails);
        $emails = array_filter($emails);

        foreach ($emails as $email) {
            $validate = (new EmailValidator())->validate($email);

            if (!(new EmailValidator())->validate($email)) {
                $error = Craft::t('formie', 'Some Recipients are invalid.');

                Craft::$app->getSession()->setError($error);

                return $this->asErrorJson($error);
            }
        }

        $newEmail = $this->_prepNewEmail($sentNotification);
        $newEmail->setTo($emails);

        if (!Craft::$app->getMailer()->send($newEmail)) {
            $error = Craft::t('formie', 'Notification email could not be sent.');

            Craft::$app->getSession()->setError($error);

            return $this->asErrorJson($error);
        }

        // Log the sent notification - if enabled
        Formie::$plugin->getSentNotifications()->saveSentNotification($sentNotification->submission, $sentNotification->notification, $newEmail);

        $message = Craft::t('formie', 'Notification email was resent successfully.');

        Craft::$app->getSession()->setNotice($message);

        return $this->asJson([
            'success' => true,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function actionBulkResend()
    {
        $this->requirePostRequest();
        $this->requireAcceptsJson();

        $request = Craft::$app->getRequest();

        $ids = $request->getRequiredParam('ids');
        $recipientsType = $request->getRequiredParam('recipientsType');

        if (!$ids) {
            $error = Craft::t('formie', 'No Notifications selected.');

            Craft::$app->getSession()->setError($error);

            return $this->asErrorJson($error);
        }

        $sentNotifications = SentNotification::find()
            ->id($ids)
            ->all();

        if (!$sentNotifications) {
            $error = Craft::t('formie', 'Sent Notification not found.');

            Craft::$app->getSession()->setError($error);

            return $this->asErrorJson($error);
        }

        foreach ($sentNotifications as $sentNotification) {
            if ($recipientsType === 'original') {
                $emails = $sentNotification->to;
            } else {
                $emails = $request->getRequiredParam('to');

                if (!$emails) {
                    $error = Craft::t('formie', 'No recipients provided.');

                    Craft::$app->getSession()->setError($error);

                    return $this->asErrorJson($error);
                }

                $emails = str_replace(';', ',', $emails);
                $emails = preg_split('/[\s,]+/', $emails);
                $emails = array_filter($emails);

                foreach ($emails as $email) {
                    $validate = (new EmailValidator())->validate($email);

                    if (!(new EmailValidator())->validate($email)) {
                        $error = Craft::t('formie', 'Some Recipients are invalid.');

                        Craft::$app->getSession()->setError($error);

                        return $this->asErrorJson($error);
                    }
                }
            }

            $newEmail = $this->_prepNewEmail($sentNotification);
            $newEmail->setTo($emails);

            if (!Craft::$app->getMailer()->send($newEmail)) {
                $error = Craft::t('formie', 'Notification email {id} could not be sent.', ['id' => $sentNotification->id]);

                Craft::$app->getSession()->setError($error);

                return $this->asErrorJson($error);
            }

            // Log the sent notification - if enabled
            Formie::$plugin->getSentNotifications()->saveSentNotification($sentNotification->submission, $sentNotification->notification, $newEmail);
        }

        $message = Craft::t('formie', '{count} notification emails resent successfully.', ['count' => count($ids)]);

        Craft::$app->getSession()->setNotice($message);

        return $this->asJson([
            'success' => true,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function actionDelete()
    {
        $this->requirePostRequest();

        $request = Craft::$app->getRequest();
        $sentNotificationId = $request->getRequiredBodyParam('sentNotificationId');

        $sentNotification = SentNotification::find()
            ->id($sentNotificationId)
            ->one();

        if (!$sentNotification) {
            throw new NotFoundHttpException('Sent Notification not found');
        }

        if (!Craft::$app->getElements()->deleteElement($sentNotification)) {
            if ($request->getAcceptsJson()) {
                return $this->asJson(['success' => false]);
            }

            Craft::$app->getSession()->setError(Craft::t('app', 'Couldn’t delete sent notification.'));

            Craft::$app->getUrlManager()->setRouteParams([
                'sentNotification' => $sentNotification,
            ]);

            return null;
        }

        if ($request->getAcceptsJson()) {
            return $this->asJson(['success' => true]);
        }

        Craft::$app->getSession()->setNotice(Craft::t('app', 'Sent Notification deleted.'));

        return $this->redirectToPostedUrl($sentNotification);
    }


    // Private Methods
    // =========================================================================

    /**
     * @inheritDoc
     */
    private function _prepNewEmail($sentNotification)
    {
        $newEmail = new Message();
        $newEmail->setSubject($sentNotification->subject);
        $newEmail->setFrom([$sentNotification->from => $sentNotification->fromName]);
        $newEmail->setTextBody($sentNotification->body);
        $newEmail->setHtmlBody($sentNotification->htmlBody);

        return $newEmail;
    }

}
