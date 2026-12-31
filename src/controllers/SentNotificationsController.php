<?php
namespace verbb\formie\controllers;

use verbb\formie\Formie;
use verbb\formie\elements\SentNotification;
use verbb\formie\models\Settings;

use Craft;
use craft\mail\Message;
use craft\web\Controller;

use yii\validators\EmailValidator;
use yii\web\ForbiddenHttpException;
use yii\web\HttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

class SentNotificationsController extends Controller
{
    // Public Methods
    // =========================================================================

    public function actionIndex(): Response
    {
        Formie::$plugin->registerCpSentNotificationsAssets();

        $this->requirePermission('formie-accessSentNotifications');

        return $this->renderTemplate('formie/sent-notifications/index', []);
    }

    public function actionSettings(): Response
    {
        $user = Craft::$app->getUser()->getIdentity();

        if (!Formie::$plugin->getPermissions()->canAccessSettingsPage($user, 'sent-notifications')) {
            throw new ForbiddenHttpException('User is not permitted to perform this action');
        }

        /* @var Settings $settings */
        $settings = Formie::$plugin->getSettings();

        return $this->renderTemplate('formie/settings/sent-notifications', compact('settings'));
    }

    public function actionEdit(?int $sentNotificationId = null, ?SentNotification $sentNotification = null): Response
    {
        $currentUser = Craft::$app->getUser()->getIdentity();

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

        if (!$variables['sentNotification']->canView($currentUser)) {
            throw new ForbiddenHttpException('User is not permitted to perform this action');
        }

        return $this->renderTemplate('formie/sent-notifications/_edit', $variables);
    }

    public function actionGetResendModalData(): Response
    {
        $this->requireAcceptsJson();
        $this->requirePermission('formie-accessSentNotifications');

        $request = $this->request;
        $currentUser = Craft::$app->getUser()->getIdentity();

        $sentNotification = SentNotification::find()
            ->id($request->getRequiredParam('id'))
            ->one();

        if (!$sentNotification) {
            throw new NotFoundHttpException('Sent Notification not found.');
        }

        if (!$currentUser || !$sentNotification->canView($currentUser)) {
            throw new ForbiddenHttpException('User is not permitted to perform this action');
        }

        return $this->asJson([
            'success' => true,
            'notification' => [
                'id' => (int)$sentNotification->id,
                'to' => (string)$sentNotification->to,
                'cc' => (string)$sentNotification->cc,
                'bcc' => (string)$sentNotification->bcc,
                'subject' => (string)$sentNotification->subject,
                'replyTo' => (string)$sentNotification->replyTo,
                'from' => (string)$sentNotification->from,
                'fromName' => (string)$sentNotification->fromName,
                'sender' => (string)$sentNotification->sender,
                'body' => (string)$sentNotification->body,
                'htmlBody' => (string)$sentNotification->htmlBody,
            ],
        ]);
    }

    public function actionResend(): Response
    {
        $this->requirePostRequest();
        $this->requireAcceptsJson();

        $request = $this->request;
        $currentUser = Craft::$app->getUser()->getIdentity();

        $sentNotification = SentNotification::find()
            ->id($request->getRequiredParam('id'))
            ->one();

        if (!$sentNotification) {
            $error = Craft::t('formie', 'Sent Notification not found.');

            $this->setFailFlash($error);

            return $this->asFailure($error);
        }

        if (!$sentNotification->canResend($currentUser)) {
            throw new ForbiddenHttpException('User is not permitted to perform this action');
        }

        $emails = $request->getRequiredParam('to');

        if (!$emails) {
            $error = Craft::t('formie', 'No recipients provided.');

            $this->setFailFlash($error);

            return $this->asFailure($error);
        }

        $emails = str_replace(';', ',', $emails);
        $emails = preg_split('/[\s,]+/', $emails);
        $emails = array_filter($emails);

        foreach ($emails as $email) {
            $validate = (new EmailValidator())->validate($email);

            if (!(new EmailValidator())->validate($email)) {
                $error = Craft::t('formie', 'Some Recipients are invalid.');

                $this->setFailFlash($error);

                return $this->asFailure($error);
            }
        }

        $newEmail = $this->_prepNewEmail($sentNotification);
        $newEmail->setTo($emails);

        if (!Craft::$app->getMailer()->send($newEmail)) {
            $error = Craft::t('formie', 'Notification email could not be sent.');

            $this->setFailFlash($error);

            return $this->asFailure($error);
        }

        // Log the sent notification - if enabled
        Formie::$plugin->getSentNotifications()->saveResentNotification($sentNotification, $newEmail);

        $message = Craft::t('formie', 'Notification email was resent successfully.');

        $this->setSuccessFlash($message);

        return $this->asJson([
            'success' => true,
        ]);
    }

    public function actionBulkResend(): Response
    {
        $this->requirePostRequest();
        $this->requireAcceptsJson();

        $request = $this->request;
        $currentUser = Craft::$app->getUser()->getIdentity();

        $ids = $request->getRequiredParam('ids');
        $recipientsType = $request->getRequiredParam('recipientsType');

        if (!$ids) {
            $error = Craft::t('formie', 'No Notifications selected.');

            $this->setFailFlash($error);

            return $this->asFailure($error);
        }

        $sentNotifications = SentNotification::find()
            ->id($ids)
            ->all();

        if (!$sentNotifications) {
            $error = Craft::t('formie', 'Sent Notification not found.');

            $this->setFailFlash($error);

            return $this->asFailure($error);
        }

        foreach ($sentNotifications as $sentNotification) {
            if (!$sentNotification->canResend($currentUser)) {
                $error = Craft::t('formie', 'User is not permitted to perform this action.');

                $this->setFailFlash($error);

                return $this->asFailure($error);
            }

            if ($recipientsType === 'original') {
                $emails = $sentNotification->to;
            } else {
                $emails = $request->getRequiredParam('to');

                if (!$emails) {
                    $error = Craft::t('formie', 'No recipients provided.');

                    $this->setFailFlash($error);

                    return $this->asFailure($error);
                }

                $emails = str_replace(';', ',', $emails);
                $emails = preg_split('/[\s,]+/', $emails);
                $emails = array_filter($emails);

                foreach ($emails as $email) {
                    $validate = (new EmailValidator())->validate($email);

                    if (!(new EmailValidator())->validate($email)) {
                        $error = Craft::t('formie', 'Some Recipients are invalid.');

                        $this->setFailFlash($error);

                        return $this->asFailure($error);
                    }
                }
            }

            $newEmail = $this->_prepNewEmail($sentNotification);
            $newEmail->setTo($emails);

            if (!Craft::$app->getMailer()->send($newEmail)) {
                $error = Craft::t('formie', 'Notification email {id} could not be sent.', ['id' => $sentNotification->id]);

                $this->setFailFlash($error);

                return $this->asFailure($error);
            }

            // Log the sent notification - if enabled
            Formie::$plugin->getSentNotifications()->saveResentNotification($sentNotification, $newEmail);
        }

        $message = Craft::t('formie', '{count} notification emails resent successfully.', ['count' => count($ids)]);

        $this->setSuccessFlash($message);

        return $this->asJson([
            'success' => true,
        ]);
    }

    public function actionDelete(): ?Response
    {
        $this->requirePostRequest();

        $request = $this->request;
        $currentUser = Craft::$app->getUser()->getIdentity();
        $sentNotificationId = $request->getRequiredBodyParam('sentNotificationId');

        $sentNotification = SentNotification::find()
            ->id($sentNotificationId)
            ->one();

        if (!$sentNotification) {
            throw new NotFoundHttpException('Sent Notification not found');
        }

        if (!$sentNotification->canDelete($currentUser)) {
            throw new ForbiddenHttpException('User is not permitted to perform this action');
        }

        if (!Craft::$app->getElements()->deleteElement($sentNotification)) {
            if ($request->getAcceptsJson()) {
                return $this->asJson(['success' => false]);
            }

            $this->setFailFlash(Craft::t('app', 'Couldn’t delete sent notification.'));

            Craft::$app->getUrlManager()->setRouteParams([
                'sentNotification' => $sentNotification,
            ]);

            return null;
        }

        if ($request->getAcceptsJson()) {
            return $this->asJson(['success' => true]);
        }

        $this->setSuccessFlash(Craft::t('app', 'Sent Notification deleted.'));

        return $this->redirectToPostedUrl($sentNotification);
    }


    // Private Methods
    // =========================================================================

    private function _prepNewEmail(SentNotification $sentNotification): Message
    {
        $newEmail = new Message();
        $newEmail->setSubject($sentNotification->subject);
        $newEmail->setFrom([$sentNotification->from => $sentNotification->fromName]);
        $newEmail->setTextBody($sentNotification->body);
        $newEmail->setHtmlBody($sentNotification->htmlBody);

        if ($sentNotification->replyTo) {
            $newEmail->setReplyTo([$sentNotification->replyTo => $sentNotification->replyToName ?? '']);
        }

        // Sender may be blank, which is not allowed
        if ($sentNotification->sender) {
            $newEmail->setSender($sentNotification->sender);
        }

        return $newEmail;
    }
}
