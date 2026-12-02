<?php

use verbb\formie\Formie;
use verbb\formie\elements\Submission;
use verbb\formie\events\MailEvent as FormieMailEvent;
use verbb\formie\helpers\References;
use verbb\formie\models\Notification;
use verbb\formie\services\Emails;

use craft\helpers\FileHelper;

use Symfony\Component\Mailer\Envelope;
use yii\base\Event;
use yii\mail\BaseMailer;
use yii\mail\MailEvent;

/**
 * Sends the notification through the direct send path with file transport and
 * returns what Symfony Mailer handed to the transport for each message.
 */
function duplicateRecipientsSend(Notification $notification, Submission $submission, ?callable $beforeSend = null): array
{
    $mailer = Craft::$app->getMailer();
    $originalTransport = $mailer->useFileTransport;
    $originalPath = $mailer->fileTransportPath;
    $mailPath = sys_get_temp_dir() . '/formie-duplicate-recipients-' . bin2hex(random_bytes(8));
    $mailer->useFileTransport = true;
    $mailer->fileTransportPath = $mailPath;
    $captured = [];
    $list = fn(array $addresses): array => array_map(fn($address) => $address->getAddress(), $addresses);
    $capture = function(MailEvent $event) use (&$captured, $list): void {
        $email = $event->message->getSymfonyEmail();
        $captured[] = [
            'to' => $list($email->getTo()),
            'cc' => $list($email->getCc()),
            'bcc' => $list($email->getBcc()),
            'envelope' => $list(Envelope::create($email)->getRecipients()),
        ];
    };
    Event::on(BaseMailer::class, BaseMailer::EVENT_AFTER_SEND, $capture);

    if ($beforeSend) {
        Event::on(Emails::class, Emails::EVENT_BEFORE_SEND_MAIL, $beforeSend);
    }

    try {
        Formie::$plugin->getNotifications()->sendNotification($notification, $submission, false);
    } finally {
        Event::off(BaseMailer::class, BaseMailer::EVENT_AFTER_SEND, $capture);

        if ($beforeSend) {
            Event::off(Emails::class, Emails::EVENT_BEFORE_SEND_MAIL, $beforeSend);
        }

        $mailer->useFileTransport = $originalTransport;
        $mailer->fileTransportPath = $originalPath;
        FileHelper::removeDirectory($mailPath);
    }

    return $captured;
}

function duplicateRecipientsNotification(callable $config): array
{
    $form = formie()->form()->singleLineTextField('team')->create();
    $notifications = Formie::$plugin->getNotifications();
    $notification = new Notification(array_merge([
        'formId' => $form->id,
        'name' => 'Duplicate recipients',
        'handle' => 'duplicateRecipients',
        'enabled' => true,
        'from' => 'sender@example.test',
        'subject' => 'Duplicate recipients',
        'content' => 'Submission received.',
    ], $config($form)));
    expect($notifications->saveNotification($notification))->toBeTrue();
    $saved = formie()->submission($form)->with(['team' => 'Bronte'])->save();

    return [
        $notifications->getNotificationById($notification->id),
        Submission::find()->id($saved->id)->status(null)->one(),
    ];
}

it('sends each recipient once when conditional recipients repeat in Cc and Bcc', function (): void {
    [$notification, $submission] = duplicateRecipientsNotification(function($form): array {
        $team = References::field($form->getFieldByHandle('team')->reference);

        return [
            'recipients' => Notification::RECIPIENTS_CONDITIONS,
            'toConditions' => [
                ['email' => 'bronte@example.test', 'field' => $team, 'condition' => '=', 'value' => 'Bronte'],
                ['email' => 'conveyancing@example.test', 'field' => $team, 'condition' => '=', 'value' => 'Bronte'],
                ['email' => 'angie@example.test', 'field' => $team, 'condition' => '=', 'value' => 'Angie'],
            ],
            'cc' => 'Bronte@example.test, office@example.test',
            'bcc' => 'office@example.test, conveyancing@example.test, audit@example.test',
        ];
    });

    $messages = duplicateRecipientsSend($notification, $submission);

    expect($messages)->toHaveCount(1)
        ->and($messages[0]['to'])->toBe(['bronte@example.test', 'conveyancing@example.test'])
        ->and($messages[0]['cc'])->toBe(['office@example.test'])
        ->and($messages[0]['bcc'])->toBe(['audit@example.test'])
        ->and($messages[0]['envelope'])->toBe(['bronte@example.test', 'conveyancing@example.test', 'office@example.test', 'audit@example.test']);
});

it('sends each recipient once when static recipients repeat', function (): void {
    [$notification, $submission] = duplicateRecipientsNotification(fn(): array => [
        'to' => 'bronte@example.test, BRONTE@example.test, office@example.test',
        'cc' => 'office@example.test',
        'bcc' => 'bronte@example.test',
    ]);

    $messages = duplicateRecipientsSend($notification, $submission);

    expect($messages)->toHaveCount(1)
        ->and($messages[0]['to'])->toBe(['bronte@example.test', 'office@example.test'])
        ->and($messages[0]['cc'])->toBe([])
        ->and($messages[0]['bcc'])->toBe([])
        ->and($messages[0]['envelope'])->toBe(['bronte@example.test', 'office@example.test']);
});

it('removes repeats that a beforeSendEmail handler adds', function (): void {
    [$notification, $submission] = duplicateRecipientsNotification(fn(): array => [
        'to' => 'bronte@example.test',
    ]);

    $messages = duplicateRecipientsSend($notification, $submission, function(FormieMailEvent $event): void {
        $event->email->setCc(['Bronte@Example.test' => 'Bronte', 'manager@example.test' => 'Manager']);
    });

    expect($messages)->toHaveCount(1)
        ->and($messages[0]['to'])->toBe(['bronte@example.test'])
        ->and($messages[0]['cc'])->toBe(['manager@example.test'])
        ->and($messages[0]['envelope'])->toBe(['bronte@example.test', 'manager@example.test']);
});
