<?php
namespace verbb\formie\services;

use verbb\formie\Formie;
use verbb\formie\elements\SentNotification;
use verbb\formie\elements\Submission;
use verbb\formie\helpers\ElementQueryHelper;
use verbb\formie\helpers\StringHelper;
use verbb\formie\models\Notification;
use verbb\formie\models\Settings;

use Craft;
use craft\helpers\App;
use craft\helpers\Console;
use craft\helpers\Json;
use craft\mail\transportadapters\BaseTransportAdapter;
use craft\mail\transportadapters\Smtp;

use yii\base\Component;

use DateInterval;
use DateTime;
use Throwable;

class SentNotifications extends Component
{
    // Public Methods
    // =========================================================================

    public function saveSentNotification(Submission $submission, Notification $notification, mixed $email, mixed $success = true, mixed $error = null): void
    {
        $sentNotification = new SentNotification();
        $sentNotification->title = $notification->name;
        $sentNotification->formId = $submission->formId;
        $sentNotification->submissionId = $submission->id;
        $sentNotification->notificationId = $notification->id;
        $this->_saveSentNotification($sentNotification, $email, $success, $error);
    }

    public function saveResentNotification(SentNotification $source, mixed $email): void
    {
        // Resends use the saved message even when its original records are gone.
        $sentNotification = new SentNotification();
        $sentNotification->title = $source->title;
        $sentNotification->formId = $source->formId;
        $sentNotification->submissionId = $source->submissionId;
        $sentNotification->notificationId = $source->notificationId;
        $this->_saveSentNotification($sentNotification, $email);
    }

    public function getDeliveryInfo($email): array
    {
        $info = [];

        $request = Craft::$app->getRequest();

        $info['formieVersion'] = 'Formie ' . Formie::$plugin->getVersion();
        $info['craftVersion'] = 'Craft ' . Craft::$app->edition->name . ' ' . Craft::$app->getVersion();

        if ($request->getIsConsoleRequest()) {
            $info['ipAddress'] = 'Console Request';
            $info['userAgent'] = 'Console Request';
        } else {
            $info['ipAddress'] = $request->getUserIP();
            $info['userAgent'] = $request->getUserAgent();
        }

        $emailSettings = App::mailSettings();

        /** @var BaseTransportAdapter $transportType */
        $transportType = new $emailSettings->transportType();

        if ($emailSettings->transportSettings) {
            $transportType->setAttributes($emailSettings->transportSettings, false);
        }

        $info['transportType'] = $transportType::displayName();

        if (get_class($transportType) === Smtp::class) {
            $info['host'] = $transportType->host;
            $info['port'] = $transportType->port;
            $info['username'] = $transportType->username;
        }

        return $info;
    }

    public function pruneSentNotifications(mixed $consoleInstance = null): void
    {
        App::maxPowerCaptain();

        /* @var Settings $settings */
        $settings = Formie::$plugin->getSettings();

        if ($settings->maxSentNotificationsAge <= 0) {
            return;
        }

        $interval = new DateInterval("P{$settings->maxSentNotificationsAge}D");
        $date = new DateTime();
        $date->sub($interval);

        $query = SentNotification::find()
            // Don't use `Db::prepareDateForDb()` because the `dateUpdated` param will already do that
            ->dateUpdated('< ' . $date->format('Y-m-d H:i:s'));

        $count = (int)$query->count();

        if ($consoleInstance && $count > 0) {
            $consoleInstance->stdout('Preparing to prune ' . $count . ' sent notifications.' . PHP_EOL, Console::FG_YELLOW);
        }

        foreach (ElementQueryHelper::eachById($query) as $sentNotification) {
            try {
                Craft::$app->getElements()->deleteElement($sentNotification, true);

                if ($consoleInstance) {
                    $consoleInstance->stdout("Pruned sent notification with ID: #{$sentNotification->id}." . PHP_EOL, Console::FG_GREEN);
                }
            } catch (Throwable $e) {
                Formie::error('Failed to prune sent notification with ID: #' . $sentNotification->id);

                if ($consoleInstance) {
                    $consoleInstance->stdout("Failed to prune sent notification with ID: #{$sentNotification->id}." . PHP_EOL, Console::FG_RED);
                }
            }
        }
    }


    // Private Methods
    // =========================================================================

    private function _saveSentNotification(SentNotification $sentNotification, mixed $email, mixed $success = true, mixed $error = null): void
    {
        /* @var Settings $settings */
        $settings = Formie::$plugin->getSettings();

        if (!$settings->sentNotifications) {
            return;
        }

        $fromEmail = '';
        $fromName = '';
        $replyToEmail = '';
        $replyToName = '';
        $toEmail = '';

        if ($from = $email->getFrom()) {
            $fromEmail = ($result = array_keys($from)) ? $result[0] : '';
            $fromName = ($result = array_values($from)) ? $result[0] : '';
        }

        if ($to = $email->getTo()) {
            $toEmail = implode(',', array_keys($to));
        }

        if ($replyTo = $email->getReplyTo()) {
            $replyToEmail = ($result = array_keys($replyTo)) ? $result[0] : '';
            $replyToName = ($result = array_values($replyTo)) ? $result[0] : '';
        }

        // Make sure to truncate values
        $subject = StringHelper::safeTruncate((string)$email->getSubject(), 255);
        $replyToName = StringHelper::safeTruncate((string)$replyToName, 255);
        $fromName = StringHelper::safeTruncate((string)$fromName, 255);

        $sentNotification->subject = $subject;
        $sentNotification->to = $toEmail;
        $sentNotification->replyTo = $replyToEmail;
        $sentNotification->replyToName = $replyToName;
        $sentNotification->from = $fromEmail;
        $sentNotification->fromName = $fromName;

        // Store state and any errors
        $sentNotification->success = (bool)$success;
        $sentNotification->message = $error;

        if ($cc = $email->getCc()) {
            $sentNotification->cc = implode(',', array_keys($cc));
        }

        if ($bcc = $email->getBcc()) {
            $sentNotification->bcc = implode(',', array_keys($bcc));
        }

        if ($sender = $email->getSender()) {
            if (is_array($sender)) {
                $sentNotification->sender = implode(',', array_keys($sender));
            } else {
                $sentNotification->sender = $sender;
            }
        }

        $sentNotification->htmlBody = $email->getSymfonyEmail()->getHtmlBody();
        $sentNotification->body = $email->getSymfonyEmail()->getTextBody();

        $sentNotification->info = $this->getDeliveryInfo($email);

        if (!Craft::$app->getElements()->saveElement($sentNotification)) {
            $error = Craft::t('formie', 'Unable to save sent notification - {errors}.', [
                'errors' => Json::encode($sentNotification->getErrors()),
            ]);

            Formie::error($error);
        }
    }
}
