<?php

declare(strict_types=1);

use verbb\formie\Formie;
use verbb\formie\integrations\miscellaneous\Trello;
use verbb\formie\models\Notification;

it('sends failure alerts with the Twig sandbox enabled', function (): void {
    $form = formie()->form()->singleLineTextField('fullName')->create();
    $submission = formie()->submission($form)->with(['fullName' => 'Alert'])->save();
    $notification = new Notification(['formId' => $form->id, 'name' => 'Admin email', 'handle' => 'adminEmail']);
    $integration = new Trello(['name' => 'Order board', 'handle' => 'orderBoard']);

    $general = Craft::$app->getConfig()->getGeneral();
    $settings = Formie::$plugin->getSettings();
    $original = [$general->enableTwigSandbox, $settings->sendEmailAlerts, $settings->alertEmails, $settings->sendIntegrationAlerts, $settings->integrationAlertEmails];
    $general->enableTwigSandbox = true;
    $settings->sendEmailAlerts = true;
    $settings->alertEmails = [['Admin', 'alerts@example.test']];
    $settings->sendIntegrationAlerts = true;
    $settings->integrationAlertEmails = [['Admin', 'alerts@example.test']];

    $sent = [];
    $capture = static function ($event) use (&$sent) {
        $sent[] = $event->message->getSubject() . "\n" . $event->message->getSymfonyEmail()->getTextBody();
        $event->isValid = false;
    };
    $mailer = Craft::$app->getMailer();
    $mailer->on(\yii\mail\BaseMailer::EVENT_BEFORE_SEND, $capture);

    try {
        Formie::$plugin->getEmails()->sendFailAlertEmail($notification, $submission, ['error' => 'Mailbox full'], 'sandbox-alert');
        Formie::$plugin->getIntegrations()->sendFailAlertEmail($integration, $submission, new RuntimeException('Bad gateway'), ['status' => 502]);
    } finally {
        $mailer->off(\yii\mail\BaseMailer::EVENT_BEFORE_SEND, $capture);
        [$general->enableTwigSandbox, $settings->sendEmailAlerts, $settings->alertEmails, $settings->sendIntegrationAlerts, $settings->integrationAlertEmails] = $original;
    }

    expect($sent)->toHaveCount(2);
    expect($sent[0])->toContain('{"error":"Mailbox full"}');
    expect($sent[1])->toContain('Order board', 'Bad gateway', '{"status":502}');
});

it('escapes an integration error and responses once in the failure alerts’ HTML', function (): void {
    // Craft renders a system message's body as plain text and then as escaped HTML. Before Twig 3.31.1
    // (Craft 5.12.4) the HTML render reused the plain-text compile, so these values reached it unescaped.
    $form = formie()->form()->singleLineTextField('fullName')->create();
    $submission = formie()->submission($form)->with(['fullName' => 'Alert'])->save();
    $notification = new Notification(['formId' => $form->id, 'name' => 'Admin email', 'handle' => 'adminEmail']);
    $integration = new Trello(['name' => 'Order board', 'handle' => 'orderBoard']);

    $settings = Formie::$plugin->getSettings();
    $original = [$settings->sendEmailAlerts, $settings->alertEmails, $settings->sendIntegrationAlerts, $settings->integrationAlertEmails];
    $settings->sendEmailAlerts = true;
    $settings->alertEmails = [['Admin', 'alerts@example.test']];
    $settings->sendIntegrationAlerts = true;
    $settings->integrationAlertEmails = [['Admin', 'alerts@example.test']];

    $sent = [];
    $capture = static function ($event) use (&$sent) {
        $sent[] = ['html' => (string)$event->message->getSymfonyEmail()->getHtmlBody(), 'text' => (string)$event->message->getSymfonyEmail()->getTextBody()];
        $event->isValid = false;
    };
    $mailer = Craft::$app->getMailer();
    $mailer->on(\yii\mail\BaseMailer::EVENT_BEFORE_SEND, $capture);

    try {
        Formie::$plugin->getEmails()->sendFailAlertEmail($notification, $submission, ['error' => '<b>Mailbox</b> full'], 'escaping-alert');
        Formie::$plugin->getIntegrations()->sendFailAlertEmail($integration, $submission, new RuntimeException('Rejected <b>Bold</b> & co'), ['status' => '<i>502</i>']);
    } finally {
        $mailer->off(\yii\mail\BaseMailer::EVENT_BEFORE_SEND, $capture);
        [$settings->sendEmailAlerts, $settings->alertEmails, $settings->sendIntegrationAlerts, $settings->integrationAlertEmails] = $original;
    }

    expect($sent)->toHaveCount(2);
    // The JSON responses write `</b>` as `<\/b>`, so only opening tags are checked there.
    expect($sent[0]['html'])->not->toContain('<b>Mailbox')->toContain('&lt;b&gt;Mailbox')->not->toContain('&amp;lt;');
    expect($sent[1]['html'])->not->toContain('<b>Bold')->not->toContain('<i>502')
        ->toContain('Rejected &lt;b&gt;Bold&lt;/b&gt;')->toContain('&lt;i&gt;502')->not->toContain('&amp;lt;');
});

it('says why a notification failed in its failure alert', function (): void {
    $form = formie()->form()->singleLineTextField('fullName')->create();
    $submission = formie()->submission($form)->with(['fullName' => 'Alert'])->save();
    $notification = new Notification(['formId' => $form->id, 'name' => 'Admin email', 'handle' => 'adminEmail', 'to' => 'staff@example.test', 'from' => 'sender@example.test', 'subject' => 'Enquiry', 'content' => 'Hello', 'enabled' => true]);
    expect(Formie::$plugin->getNotifications()->saveNotification($notification))->toBeTrue();
    $notification->to = '';

    $settings = Formie::$plugin->getSettings();
    $original = [$settings->sendEmailAlerts, $settings->alertEmails];
    $settings->sendEmailAlerts = true;
    $settings->alertEmails = [['Admin', 'alerts@example.test']];

    $sent = [];
    $capture = static function ($event) use (&$sent) {
        $sent[] = $event->message->getSymfonyEmail()->getTextBody();
        $event->isValid = false;
    };
    $mailer = Craft::$app->getMailer();
    $mailer->on(\yii\mail\BaseMailer::EVENT_BEFORE_SEND, $capture);

    try {
        Formie::$plugin->getNotifications()->sendNotificationEmail($notification, $submission);
    } finally {
        $mailer->off(\yii\mail\BaseMailer::EVENT_BEFORE_SEND, $capture);
        [$settings->sendEmailAlerts, $settings->alertEmails] = $original;
    }

    expect($sent)->toHaveCount(1)
        ->and($sent[0])->toContain('No recipient email address found');
});
