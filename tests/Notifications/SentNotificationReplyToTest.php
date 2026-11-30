<?php

declare(strict_types=1);

use craft\elements\User;
use craft\helpers\FileHelper;
use Tests\Support\WebRequestTestHelper;
use verbb\formie\controllers\SentNotificationsController;
use verbb\formie\elements\SentNotification;
use verbb\formie\Formie;

it('preserves the stored reply destination when resending a notification', function (string $mode, ?string $reply, ?string $name): void {
    $form = formie()->form()->singleLineTextField('answer')->create();
    $source = new SentNotification([
        'title' => 'Stored reply destination', 'formId' => (string)$form->id,
        'subject' => 'Stored subject', 'to' => 'original@example.test',
        'from' => 'sender@example.test', 'fromName' => 'Sender',
        'replyTo' => $reply, 'replyToName' => $name,
        'body' => 'Stored content', 'htmlBody' => '<p>Stored content</p>', 'success' => true,
    ]);
    expect(Craft::$app->getElements()->saveElement($source))->toBeTrue();
    $settings = Formie::$plugin->getSettings();
    $previous = $settings->sentNotifications;
    $settings->sentNotifications = true;
    $directory = Craft::getAlias('@runtime') . '/reply-to-regression';
    FileHelper::createDirectory($directory);
    $filename = bin2hex(random_bytes(8)) . '.eml';

    try {
        WebRequestTestHelper::withWebRequestContext(function () use ($mode, $directory, $filename): void {
            Craft::$app->getUser()->setIdentity(User::find()->admin(true)->one());
            $mailer = Craft::$app->getMailer();
            $mailer->useFileTransport = true;
            $mailer->fileTransportPath = $directory;
            $mailer->fileTransportCallback = static fn() => $filename;
            $controller = new SentNotificationsController('sent-notifications', Formie::$plugin);
            $response = $mode === 'single' ? $controller->actionResend() : $controller->actionBulkResend();
            expect($response->data['success'])->toBeTrue();
        }, [
            'method' => 'POST', 'headers' => ['Accept' => 'application/json'],
            'bodyParams' => [
                'id' => $source->id, 'ids' => [$source->id],
                'to' => 'replacement@example.test',
                'recipientsType' => $mode === 'bulk original' ? 'original' : 'custom',
            ],
        ]);

        $resent = SentNotification::find()->formId($form->id)->orderBy(['id' => SORT_DESC])->one();
        expect($resent->id)->not->toBe($source->id)
            ->and($resent->to)->toBe($mode === 'bulk original' ? 'original@example.test' : 'replacement@example.test')
            ->and($resent->replyTo)->toBe($reply)
            ->and($resent->replyToName ?: null)->toBe($name ?: null)
            ->and($resent->from)->toBe('sender@example.test')
            ->and($resent->subject)->toBe('Stored subject');

        $mime = file_get_contents($directory . '/' . $filename);
        $hasHeader = (bool)preg_match('/^Reply-To: (.+)$/mi', $mime, $match);
        expect($hasHeader)->toBe($reply !== null);

        if ($reply !== null) {
            expect($match[1])->toContain($reply);

            if ($name !== null) {
                expect($match[1])->toContain($name);
            }
        }
    } finally {
        $settings->sentNotifications = $previous;

        if (is_file($directory . '/' . $filename)) {
            unlink($directory . '/' . $filename);
        }
    }
})->with(['single', 'bulk original', 'bulk custom'])->with([
    'absent' => [null, null],
    'address only' => ['reply@example.test', null],
    'named address' => ['reply@example.test', 'Reply Person'],
]);
