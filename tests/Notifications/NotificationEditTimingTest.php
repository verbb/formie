<?php

declare(strict_types=1);

use Tests\Support\WebRequestTestHelper;
use verbb\formie\base\Integration;
use verbb\formie\elements\actions\SetSubmissionStatus;
use verbb\formie\elements\Form;
use verbb\formie\elements\Submission;
use verbb\formie\enums\IntegrationStatus;
use verbb\formie\enums\SubmissionAuthorityType;
use verbb\formie\enums\SubmissionOperation;
use verbb\formie\events\ModifyFormIntegrationsEvent;
use verbb\formie\Formie;
use verbb\formie\helpers\IntegrationRerunPolicies;
use verbb\formie\models\IntegrationConfig;
use verbb\formie\models\IntegrationResult;
use verbb\formie\models\Notification;
use verbb\formie\models\SubmissionAuthority;
use verbb\formie\models\SubmissionStatus;
use verbb\formie\services\DeliveryAttempts;
use verbb\formie\services\Emails;
use verbb\formie\services\IntegrationDispatcher;
use verbb\formie\services\Integrations;

use craft\db\Query;
use craft\elements\User;

use yii\base\Event;

class NotificationEditTimingProvider extends Integration
{
    public static int $calls = 0;
    public static IntegrationStatus $status = IntegrationStatus::Succeeded;

    public static function displayName(): string
    {
        return 'Edit timing fixture';
    }

    public function fetchConfig(): IntegrationConfig
    {
        return new IntegrationConfig();
    }

    public function sendPayload(Submission $submission): IntegrationResult
    {
        self::$calls++;

        return new IntegrationResult(self::$status);
    }
}

function notificationEditTimingForm(string $execution): Form
{
    $form = formie()->form(['title' => 'Edit timing ' . uniqid()])->singleLineTextField('message')->create();
    $form->settings->integrationDispatch = ['enabled' => true, 'steps' => [['handle' => 'remote', 'execution' => $execution]]];
    $form->settings->integrations['remote']['trigger'] = ['policy' => IntegrationRerunPolicies::POLICY_ON_EDIT];

    expect(Craft::$app->getElements()->saveElement($form, false))->toBeTrue();

    foreach ([Notification::DISPATCH_TIMING_BEFORE, Notification::DISPATCH_TIMING_SYNCHRONOUS, Notification::DISPATCH_TIMING_AFTER] as $timing) {
        $notification = new Notification(['name' => $timing, 'handle' => $timing, 'enabled' => true, 'subject' => 'Subject', 'to' => 'team@example.test', 'dispatchTiming' => $timing]);
        $notification->formId = $form->id;

        expect(Formie::$plugin->getNotifications()->saveNotification($notification, false))->toBeTrue();
    }

    return Form::find()->id($form->id)->one();
}

function notificationEditTimingRun(Form $form, Submission $submission, SubmissionOperation $operation, SubmissionAuthorityType $authority): void
{
    $admin = User::find()->status(null)->admin(true)->one();
    $isCp = $authority === SubmissionAuthorityType::CONTROL_PANEL;

    WebRequestTestHelper::withWebRequestContext(function () use ($form, $submission, $operation, $authority, $admin, $isCp): void {
        Craft::$app->getRequest()->setIsCpRequest($isCp);

        if ($isCp) {
            Craft::$app->getUser()->setIdentity($admin);
        }

        expect(runSubmissionCommand(submissionCommand([
            'form' => $form,
            'submission' => $submission,
            'operation' => $operation,
            'authority' => new SubmissionAuthority($authority, (int)$form->id, $submission->id, 'edit-timing-test', $isCp ? (int)$admin->id : null),
            'requestToken' => $operation === SubmissionOperation::SUBMIT ? $form->getRequestToken() : null,
            'operationId' => $isCp ? \verbb\formie\helpers\StringHelper::UUID() : null,
        ]))->success)->toBeTrue();
    }, [
        'method' => 'POST',
        'hostInfo' => 'https://craft.example.test',
        'httpHost' => 'craft.example.test',
        'bodyParams' => ['formStartedAt' => (string)((int)(microtime(true) * 1000) - 60000), 'formieHoneypot' => ''],
    ]);
}

// Runs this submission's queued deliveries only, since the queue can hold jobs other tests left behind.
function notificationEditTimingRunQueued(Submission $submission): void
{
    $uids = (new Query())->select('uid')->from(DeliveryAttempts::TABLE)->where(['submissionId' => $submission->id, 'step' => 'dispatch', 'status' => 'pending'])->column();

    foreach ($uids as $uid) {
        Formie::$plugin->getIntegrationRunner()->runQueuedAttempt($uid);
    }
}

beforeEach(function (): void {
    $this->previousEmails = Formie::$plugin->getEmails();
    $settings = Formie::$plugin->getSettings();
    $this->previousQueues = [$settings->useQueueForNotifications, $settings->useQueueForIntegrations];
    $settings->useQueueForNotifications = false;
    $settings->useQueueForIntegrations = true;
    NotificationEditTimingProvider::$calls = 0;
    NotificationEditTimingProvider::$status = IntegrationStatus::Succeeded;

    $this->emails = new class extends Emails {
        public int $formId = 0;
        public array $sent = [];

        public function sendEmail(Notification $notification, Submission $submission, mixed $queueJob = null, bool $createSentNotification = true): array
        {
            if ((int)$notification->formId === $this->formId) {
                $this->sent[] = $notification->name;
            }

            return ['success' => true];
        }
    };
    Formie::$plugin->set('emails', $this->emails);

    $this->integrationListener = function (ModifyFormIntegrationsEvent $event): void {
        if ((int)$event->form?->id === $this->emails->formId) {
            $event->integrations[] = new NotificationEditTimingProvider(['name' => 'Remote', 'handle' => 'remote', 'enabled' => true]);
        }
    };
    Event::on(Integrations::class, Integrations::EVENT_MODIFY_FORM_INTEGRATIONS, $this->integrationListener);

    $this->submitted = function (string $execution): Submission {
        $form = notificationEditTimingForm($execution);
        $this->emails->formId = (int)$form->id;
        (new ReflectionMethod(Integrations::class, '_resetIntegrationCaches'))->invoke(Formie::$plugin->getIntegrations());

        $submission = new Submission();
        $submission->setForm($form);
        $submission->setFieldValue('message', 'First');
        notificationEditTimingRun($form, $submission, SubmissionOperation::SUBMIT, SubmissionAuthorityType::TRUSTED_INTERNAL);
        notificationEditTimingRunQueued($submission);

        // The submission itself still sends every notification, whatever its timing.
        expect($this->emails->sent)->toEqualCanonicalizing([Notification::DISPATCH_TIMING_BEFORE, Notification::DISPATCH_TIMING_SYNCHRONOUS, Notification::DISPATCH_TIMING_AFTER])
            ->and(NotificationEditTimingProvider::$calls)->toBe(1);

        $this->emails->sent = [];

        return Submission::find()->id($submission->id)->status(null)->one();
    };
});

afterEach(function (): void {
    Event::off(Integrations::class, Integrations::EVENT_MODIFY_FORM_INTEGRATIONS, $this->integrationListener);
    (new ReflectionMethod(Integrations::class, '_resetIntegrationCaches'))->invoke(Formie::$plugin->getIntegrations());
    Formie::$plugin->set('emails', $this->previousEmails);
    [Formie::$plugin->getSettings()->useQueueForNotifications, Formie::$plugin->getSettings()->useQueueForIntegrations] = $this->previousQueues;
});

it('runs integrations without sending notifications again when a submission is edited', function (string $execution, SubmissionAuthorityType $authority): void {
    $submission = ($this->submitted)($execution);
    $finalized = 0;
    $listener = static function () use (&$finalized): void {
        $finalized++;
    };
    Event::on(IntegrationDispatcher::class, IntegrationDispatcher::EVENT_FINALIZED, $listener);

    try {
        $submission->setFieldValue('message', 'Changed');
        notificationEditTimingRun($submission->getForm(), $submission, SubmissionOperation::REVISE, $authority);
        notificationEditTimingRunQueued($submission);
    } finally {
        Event::off(IntegrationDispatcher::class, IntegrationDispatcher::EVENT_FINALIZED, $listener);
    }

    expect(NotificationEditTimingProvider::$calls)->toBe(2)
        ->and($finalized)->toBe(1)
        ->and($this->emails->sent)->toBe([]);
})->with(['synchronous', 'queued'])->with([
    'control panel save' => [SubmissionAuthorityType::CONTROL_PANEL],
    'other edit' => [SubmissionAuthorityType::TRUSTED_INTERNAL],
]);

it('sends no notifications again when the Set status action runs integrations', function (string $execution): void {
    $submission = ($this->submitted)($execution);
    $status = new SubmissionStatus(['name' => 'Approved', 'handle' => 'approved' . uniqid(), 'color' => 'green']);
    expect(Formie::$plugin->getSubmissionStatuses()->saveStatus($status))->toBeTrue();

    WebRequestTestHelper::withWebRequestContext(function () use ($submission, $status): void {
        Craft::$app->getRequest()->setIsCpRequest(true);
        Craft::$app->getUser()->setIdentity(User::find()->status(null)->admin(true)->one());
        $action = new SetSubmissionStatus();
        $action->statusId = (int)$status->id;

        expect($action->performAction(Submission::find()->id($submission->id)->status(null)))->toBeTrue();
    }, ['method' => 'POST', 'hostInfo' => 'https://craft.example.test', 'httpHost' => 'craft.example.test']);

    notificationEditTimingRunQueued($submission);

    expect(NotificationEditTimingProvider::$calls)->toBe(2)
        ->and($this->emails->sent)->toBe([]);
})->with(['synchronous', 'queued']);

it('sends no notifications when a failed integration from an edit is retried', function (): void {
    $submission = ($this->submitted)('synchronous');
    NotificationEditTimingProvider::$status = IntegrationStatus::Failed;
    $submission->setFieldValue('message', 'Changed');
    notificationEditTimingRun($submission->getForm(), $submission, SubmissionOperation::REVISE, SubmissionAuthorityType::CONTROL_PANEL);

    $failed = (new Query())->select('uid')->from(DeliveryAttempts::TABLE)->where(['submissionId' => $submission->id, 'step' => 'integration', 'status' => 'failed'])->scalar();
    expect($failed)->toBeString();

    NotificationEditTimingProvider::$status = IntegrationStatus::Succeeded;
    Formie::$plugin->getIntegrationRunner()->runQueuedAttempt($failed);

    expect(NotificationEditTimingProvider::$calls)->toBe(3)
        ->and($this->emails->sent)->toBe([]);
});
