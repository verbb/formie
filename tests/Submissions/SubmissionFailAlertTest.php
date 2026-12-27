<?php

declare(strict_types=1);

use craft\events\ModelEvent;
use Tests\Support\WebRequestTestHelper;
use verbb\formie\Formie;
use verbb\formie\elements\Submission;
use verbb\formie\models\HtmlSubmissionRequest;
use yii\base\Event;
use yii\mail\BaseMailer;
use yii\web\ForbiddenHttpException;

// A submission that fails because of the server, rather than the visitor's input, can email an alert to whoever
// looks after the site's forms.

function failAlertSubmit($form, callable $failure, bool $enabled = true, string $event = Submission::EVENT_BEFORE_SAVE): array
{
    $sent = [];
    $thrown = null;
    $fail = static function(ModelEvent $event) use ($failure, $form): void {
        if ((int)$event->sender->formId === (int)$form->id) {
            $failure($event);
        }
    };

    Event::on(Submission::class, $event, $fail);

    try {
        // The simulated request has its own app, so its mailer and Formie settings are set up inside it.
        WebRequestTestHelper::withWebRequestContext(function() use ($form, $enabled, &$sent, &$thrown): void {
            $settings = Formie::$plugin->getSettings();
            $original = [$settings->sendSubmissionAlerts, $settings->submissionAlertEmails, $settings->submissionAlertEmailsUserGroup];
            $settings->sendSubmissionAlerts = $enabled;
            $settings->submissionAlertEmails = [['email' => 'forms-team@example.test']];
            $settings->submissionAlertEmailsUserGroup = null;
            $capture = static function($event) use (&$sent) {
                $email = $event->message->getSymfonyEmail();
                $sent[] = [
                    'to' => array_keys($event->message->getTo()),
                    'subject' => (string)$event->message->getSubject(),
                    'text' => (string)$email->getTextBody(),
                    'html' => (string)$email->getHtmlBody(),
                ];
                $event->isValid = false;
            };
            $mailer = Craft::$app->getMailer();
            $mailer->on(BaseMailer::EVENT_BEFORE_SEND, $capture);

            try {
                runHtmlSubmission(new HtmlSubmissionRequest([
                    'handle' => $form->handle,
                    'siteId' => (int)$form->siteId,
                    'submitAction' => 'submit',
                    'fieldParamNamespace' => 'fields',
                ]));
            } catch (Throwable $e) {
                $thrown = $e;
            } finally {
                $mailer->off(BaseMailer::EVENT_BEFORE_SEND, $capture);
                [$settings->sendSubmissionAlerts, $settings->submissionAlertEmails, $settings->submissionAlertEmailsUserGroup] = $original;
            }
        }, ['method' => 'POST', 'bodyParams' => ['fields' => ['fullName' => 'Visitor secret value']]]);
    } finally {
        Event::off(Submission::class, $event, $fail);
    }

    return [$sent, $thrown];
}

function failAlertForm()
{
    return formie()->form(['title' => 'Alert <b>Form</b>'])->settings(['disableCaptchas' => true])->singleLineTextField('fullName')->create();
}

it('emails an alert when a submission fails because of the server', function(): void {
    $form = failAlertForm();

    [$sent, $thrown] = failAlertSubmit($form, static function(ModelEvent $event): void {
        throw new yii\db\Exception("SQLSTATE[HY000]: General error: 2006 MySQL server has gone away\nThe SQL being executed was: INSERT INTO `formie_submissions` VALUES ('Visitor secret value')");
    });

    // The visitor still gets the error, as before.
    expect($thrown)->toBeInstanceOf(yii\db\Exception::class)
        ->and($sent)->toHaveCount(1)
        ->and($sent[0]['to'])->toBe(['forms-team@example.test'])
        ->and($sent[0]['subject'])->toContain('Alert <b>Form</b>')
        ->and($sent[0]['text'])->toContain('MySQL server has gone away', 'yii\db\Exception', 'Alert <b>Form</b>')
        ->and($sent[0]['text'])->not->toContain('Visitor secret value')
        ->and($sent[0]['text'])->not->toContain('INSERT INTO')
        ->and($sent[0]['html'])->not->toContain('<b>Form</b>');
});

it('emails an alert when the submission can’t be saved for no reason the visitor can fix', function(): void {
    $form = failAlertForm();

    [$sent, $thrown] = failAlertSubmit($form, static function(ModelEvent $event): void {
        $event->isValid = false;
    });

    expect($thrown)->toBeInstanceOf(RuntimeException::class)
        ->and($sent)->toHaveCount(1)
        ->and($sent[0]['text'])->toContain('Unable to persist the accepted submission.');
});

it('doesn’t link to a submission whose save was rolled back', function(): void {
    $form = failAlertForm();

    // Failing after the insert leaves the new submission's ID on the element, though the row was rolled back.
    [$sent, $thrown] = failAlertSubmit($form, static function(ModelEvent $event): void {
        throw new RuntimeException('Disk full');
    }, true, Submission::EVENT_AFTER_SAVE);

    expect($thrown)->toBeInstanceOf(RuntimeException::class)
        ->and($sent)->toHaveCount(1)
        ->and($sent[0]['text'])->toContain('Disk full')
        ->and($sent[0]['text'])->not->toContain('/submissions/');
});

it('sends at most one alert per form in the alert interval', function(): void {
    $form = failAlertForm();
    $other = failAlertForm();
    $failure = static function(ModelEvent $event): void {
        throw new RuntimeException('Disk full');
    };

    expect(failAlertSubmit($form, $failure)[0])->toHaveCount(1);

    [$sent, $thrown] = failAlertSubmit($form, $failure);
    expect($thrown)->toBeInstanceOf(RuntimeException::class)
        ->and($sent)->toHaveCount(0);

    expect(failAlertSubmit($other, $failure)[0])->toHaveCount(1);
});

it('sends no alert when alerts are off or the request was refused', function(): void {
    $form = failAlertForm();
    [$sent, $thrown] = failAlertSubmit($form, static function(ModelEvent $event): void {
        throw new RuntimeException('Disk full');
    }, false);

    expect($thrown)->toBeInstanceOf(RuntimeException::class)
        ->and($sent)->toHaveCount(0);

    $form = failAlertForm();
    [$sent, $thrown] = failAlertSubmit($form, static function(ModelEvent $event): void {
        throw new ForbiddenHttpException('Submission is unavailable.');
    });

    expect($thrown)->toBeInstanceOf(ForbiddenHttpException::class)
        ->and($sent)->toHaveCount(0);
});
