<?php

use verbb\formie\Formie;
use verbb\formie\elements\Submission;
use verbb\formie\helpers\References;
use verbb\formie\models\Notification;

use craft\helpers\FileHelper;

use Symfony\Component\Mailer\Envelope;
use yii\base\Event;
use yii\mail\BaseMailer;
use yii\mail\MailEvent;

// Recipient Emails alongside conditional recipients: always, only when no condition matches, or ignored for
// notifications saved before the setting existed.
function recipientModesNotification(?string $toMode, ?string $to, string $choice, array $extra = []): array
{
    $form = formie()->form()->dropdownField('team', [
        'options' => [
            ['label' => 'Bronte', 'value' => 'bronte'],
            ['label' => 'Angie', 'value' => 'angie'],
            ['label' => 'Other', 'value' => 'other'],
        ],
    ])->create();
    $team = References::field($form->getFieldByHandle('team')->reference);
    $notifications = Formie::$plugin->getNotifications();
    $notification = new Notification(array_merge([
        'formId' => $form->id,
        'name' => 'Recipient modes',
        'handle' => 'recipientModes',
        'enabled' => true,
        'from' => 'sender@example.test',
        'subject' => 'Recipient modes',
        'content' => 'Submission received.',
        'recipients' => Notification::RECIPIENTS_CONDITIONS,
        'toMode' => $toMode,
        'to' => $to,
        'toConditions' => [
            ['email' => 'bronte@example.test', 'field' => $team, 'condition' => '=', 'value' => 'bronte'],
            ['email' => 'conveyancing@example.test', 'field' => $team, 'condition' => '=', 'value' => 'bronte'],
            ['email' => 'angie@example.test', 'field' => $team, 'condition' => '=', 'value' => 'angie'],
        ],
    ], $extra));
    expect($notifications->saveNotification($notification))->toBeTrue();
    $saved = formie()->submission($form)->with(['team' => $choice])->save();

    return [
        $notifications->getNotificationById($notification->id),
        Submission::find()->id($saved->id)->status(null)->one(),
    ];
}

it('chooses recipients by mode', function (?string $toMode, string $choice, array $expected): void {
    [$notification, $submission] = recipientModesNotification($toMode, 'office@example.test, bronte@example.test', $choice);
    $result = Formie::$plugin->getEmails()->renderEmail($notification, $submission);

    if ($expected) {
        expect($result)->not->toHaveKey('error')
            ->and(array_keys($result['email']->getTo()))->toBe($expected);
    } else {
        expect($result['error'])->toBe('Notification email error. No recipient email address found.');
    }
})->with([
    'always, matched' => ['always', 'bronte', ['office@example.test', 'bronte@example.test', 'conveyancing@example.test']],
    'always, unmatched' => ['always', 'other', ['office@example.test', 'bronte@example.test']],
    'fallback, matched' => ['fallback', 'bronte', ['bronte@example.test', 'conveyancing@example.test']],
    'fallback, unmatched' => ['fallback', 'other', ['office@example.test', 'bronte@example.test']],
]);

it('keeps ignoring Recipient Emails on conditional notifications saved without a mode', function (): void {
    [$notification, $submission] = recipientModesNotification(null, 'stale@example.test', 'bronte');

    // Saving clears the unused emails, as before this setting existed.
    expect($notification->toMode)->toBeNull()
        ->and($notification->to)->toBeNull();

    // A stencil or PHP-built notification can still carry them; they stay unused.
    $notification->to = 'stale@example.test';
    $result = Formie::$plugin->getEmails()->renderEmail($notification, $submission);
    expect(array_keys($result['email']->getTo()))->toBe(['bronte@example.test', 'conveyancing@example.test']);

    [$notification, $submission] = recipientModesNotification(null, 'stale@example.test', 'other');
    $notification->to = 'stale@example.test';
    expect(Formie::$plugin->getEmails()->renderEmail($notification, $submission)['error'])
        ->toBe('Notification email error. No recipient email address found.');
});

it('saves the mode and Recipient Emails only alongside conditions', function (): void {
    [$notification] = recipientModesNotification('fallback', 'office@example.test', 'bronte');
    expect($notification->toMode)->toBe('fallback')
        ->and($notification->to)->toBe('office@example.test');

    [$notification] = recipientModesNotification('always', 'office@example.test', 'bronte', [
        'recipients' => Notification::RECIPIENTS_EMAIL,
    ]);
    expect($notification->recipients)->toBe(Notification::RECIPIENTS_EMAIL)
        ->and($notification->toMode)->toBeNull()
        ->and($notification->toConditions)->toBeNull()
        ->and($notification->to)->toBe('office@example.test');
});

it('requires Recipient Emails for the fallback mode only', function (?string $toMode, string $recipients, bool $valid): void {
    $notification = new Notification([
        'name' => 'Validation',
        'handle' => 'validation' . bin2hex(random_bytes(4)),
        'subject' => 'Validation',
        'recipients' => $recipients,
        'toMode' => $toMode,
        'to' => '',
        'toConditions' => [],
    ]);

    expect($notification->validate())->toBe($valid);

    if (!$valid) {
        expect($notification->getErrors('to'))->not->toBeEmpty();
    }
})->with([
    'fallback without emails' => ['fallback', Notification::RECIPIENTS_CONDITIONS, false],
    'always without emails' => ['always', Notification::RECIPIENTS_CONDITIONS, true],
    'legacy without emails' => [null, Notification::RECIPIENTS_CONDITIONS, true],
    'email mode without emails' => [null, Notification::RECIPIENTS_EMAIL, false],
]);

it('rejects an unknown mode', function (): void {
    $notification = new Notification([
        'name' => 'Validation',
        'handle' => 'validationMode',
        'subject' => 'Validation',
        'recipients' => Notification::RECIPIENTS_CONDITIONS,
        'toMode' => 'sometimes',
    ]);

    expect($notification->validate())->toBeFalse()
        ->and($notification->getErrors('toMode'))->not->toBeEmpty();
});

it('sends an address in both Recipient Emails and a matched condition once', function (): void {
    [$notification, $submission] = recipientModesNotification('always', 'conveyancing@example.test', 'bronte');
    $mailer = Craft::$app->getMailer();
    $originalTransport = $mailer->useFileTransport;
    $originalPath = $mailer->fileTransportPath;
    $mailer->useFileTransport = true;
    $mailer->fileTransportPath = sys_get_temp_dir() . '/formie-recipient-modes-' . bin2hex(random_bytes(8));
    $envelopes = [];
    $capture = function(MailEvent $event) use (&$envelopes): void {
        $envelopes[] = array_map(fn($address) => $address->getAddress(), Envelope::create($event->message->getSymfonyEmail())->getRecipients());
    };
    Event::on(BaseMailer::class, BaseMailer::EVENT_AFTER_SEND, $capture);

    try {
        Formie::$plugin->getNotifications()->sendNotification($notification, $submission, false);
    } finally {
        Event::off(BaseMailer::class, BaseMailer::EVENT_AFTER_SEND, $capture);
        FileHelper::removeDirectory($mailer->fileTransportPath);
        $mailer->useFileTransport = $originalTransport;
        $mailer->fileTransportPath = $originalPath;
    }

    expect($envelopes)->toBe([['conveyancing@example.test', 'bronte@example.test']]);
});
