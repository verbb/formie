# Submission Events

## Submission Lifecycle Events

### The `defineSubmissionRules` Event
The event that is triggered to modify or define additional validation rules for submissions.

```php
use verbb\formie\elements\Submission;
use verbb\formie\events\SubmissionRulesEvent;
use yii\base\Event;

Event::on(Submission::class, Submission::EVENT_DEFINE_RULES, function(SubmissionRulesEvent $event) {
    $submission = $event->submission;
    $rules = $event->rules;
    // ...

    // Add a required field for field with handle `emailAddress`
    $event->rules[] = [['field:emailAddress'], 'required'];
});
```

### The `beforeSaveSubmission` Event
The event that is triggered before a submission is saved. For multi-page forms, this event will occur on each page submission, as the submission is saved in its incomplete state.

You can set `$event->isValid` to false to prevent saving.

```php
use craft\events\ModelEvent;
use verbb\formie\elements\Submission;
use yii\base\Event;

Event::on(Submission::class, Submission::EVENT_BEFORE_SAVE, function(ModelEvent $event) {
    $submission = $event->sender;

    $event->isValid = false;
});
```

### The `afterSaveSubmission` Event
The event that is triggered after a submission is saved. For multi-page forms, this event will occur on each page submission, as the submission is saved in its incomplete state.

If you need to run code on a page submit, or only when the form is submitted, use `EVENT_AFTER_PAGE_ADVANCE` and `EVENT_AFTER_COMPLETE` instead. See [Run custom code on page submit or form submit](/guides/submissions-workflows/run-custom-code-on-page-submit-or-form-submit).

```php
use craft\events\ModelEvent;
use verbb\formie\elements\Submission;
use yii\base\Event;

Event::on(Submission::class, Submission::EVENT_AFTER_SAVE, function(ModelEvent $event) {
    $submission = $event->sender;
});
```

### The `afterComplete` Event
The event that is triggered when a submission **becomes complete** — last reachable page submitted (later pages may be hidden by conditions), payment replay that finishes the form, or a control panel mark-complete. It does not fire on intermediate page steps or later edits of an already complete submission.

On a front-end submit this fires after the submission is saved and **before** notifications and integrations. Status changes made on `$event->submission` are saved for you.

```php
use verbb\formie\elements\Submission;
use verbb\formie\events\SubmissionCompleteEvent;
use yii\base\Event;

Event::on(Submission::class, Submission::EVENT_AFTER_COMPLETE, function(SubmissionCompleteEvent $event) {
    $submission = $event->submission;
    $form = $event->form;
    // ...
});
```

### Submission Workflow Events
The submission workflow handles each page request and the final completed submission. Use these events when you need to hook into a specific stage or task in the submission process.

::: tip
For page-submit vs form-submit listeners, see [Run custom code on page submit or form submit](/guides/submissions-workflows/run-custom-code-on-page-submit-or-form-submit). For copy-paste stage/task patterns, see [Using submission workflow events](/guides/submissions-workflows/using-submission-workflow-events). For stage and task names, see [Submission Workflow](/developers/submission-workflow).
:::

### The `afterPageAdvance` Event
The event that is triggered after a successful **page submit** — the current page was accepted and another reachable page will be shown. It does not fire on Back, save-and-continue, single-page forms, or form submit.

```php
use verbb\formie\events\SubmissionPageAdvanceEvent;
use verbb\formie\services\SubmissionWorkflow;
use yii\base\Event;

Event::on(SubmissionWorkflow::class, SubmissionWorkflow::EVENT_AFTER_PAGE_ADVANCE, function(SubmissionPageAdvanceEvent $event) {
    $submission = $event->submission;
    $fromPage = $event->fromPage;
    $toPage = $event->toPage;
    // ...
});
```

### The `beforeStage` Event
The event that is triggered before an applicable submission workflow stage runs. Stage and task events are observation events; use a registered task returning a typed outcome to stop execution.

```php
use verbb\formie\events\SubmissionWorkflowStageEvent;
use verbb\formie\services\SubmissionWorkflow;
use yii\base\Event;

Event::on(SubmissionWorkflow::class, SubmissionWorkflow::EVENT_BEFORE_STAGE, function(SubmissionWorkflowStageEvent $event) {
    $request = $event->command;
    $context = $event->context;
    $stage = $event->stage;

    if ($stage === 'validate') {
        // ...
    }
});
```

### The `afterStage` Event
The event that is triggered after a submission workflow stage runs.

```php
use verbb\formie\events\SubmissionWorkflowStageEvent;
use verbb\formie\services\SubmissionWorkflow;
use yii\base\Event;

Event::on(SubmissionWorkflow::class, SubmissionWorkflow::EVENT_AFTER_STAGE, function(SubmissionWorkflowStageEvent $event) {
    $request = $event->command;
    $context = $event->context;
    $stage = $event->stage;
    $result = $event->result;
    // ...
});
```

### The `beforeTask` Event
The event that is triggered before a task runs inside a submission workflow stage.

```php
use verbb\formie\events\SubmissionWorkflowTaskEvent;
use verbb\formie\services\SubmissionWorkflow;
use yii\base\Event;

Event::on(SubmissionWorkflow::class, SubmissionWorkflow::EVENT_BEFORE_TASK, function(SubmissionWorkflowTaskEvent $event) {
    $stage = $event->stage;
    $task = $event->task;

    if ($stage === 'dispatch' && $task === 'dispatch.sendNotifications') {
        // ...
    }
});
```

### The `afterTask` Event
The event that is triggered after a task runs inside a submission workflow stage.

```php
use verbb\formie\events\SubmissionWorkflowTaskEvent;
use verbb\formie\services\SubmissionWorkflow;
use yii\base\Event;

Event::on(SubmissionWorkflow::class, SubmissionWorkflow::EVENT_AFTER_TASK, function(SubmissionWorkflowTaskEvent $event) {
    $stage = $event->stage;
    $task = $event->task;
    $result = $event->result;
    // ...
});
```

### The `registerStageTasks` Event
The event that is triggered when Formie registers the tasks for a submission workflow stage.

```php
use verbb\formie\events\RegisterStageTasksEvent;
use verbb\formie\services\SubmissionWorkflow;
use yii\base\Event;

Event::on(SubmissionWorkflow::class, SubmissionWorkflow::EVENT_REGISTER_STAGE_TASKS, function(RegisterStageTasksEvent $event) {
    $stage = $event->stage;
    $tasks = $event->registry->all();
    // ...
});
```

### The `beforeDeleteSubmission` Event
The event that is triggered before a submission is deleted.

The `isValid` event property can be set to `false` to prevent the deletion from proceeding.

```php
use verbb\formie\elements\Submission;
use yii\base\Event;

Event::on(Submission::class, Submission::EVENT_BEFORE_DELETE, function(Event $event) {
    $submission = $event->sender;
    $event->isValid = false;
});
```

### The `afterDeleteSubmission` Event
The event that is triggered after a submission is deleted.

```php
use verbb\formie\elements\Submission;
use yii\base\Event;

Event::on(Submission::class, Submission::EVENT_AFTER_DELETE, function(Event $event) {
    $submission = $event->sender;
});
```

### The `afterPruneSubmission` Event
The event that is triggered after a submission is pruned (permanently deleted) according to the data retention rules for the form.

```php
use verbb\formie\events\PruneSubmissionEvent;
use verbb\formie\services\Submissions;
use yii\base\Event;

Event::on(Submissions::class, Submissions::EVENT_AFTER_PRUNE_SUBMISSION, function(PruneSubmissionEvent $event) {
    $submission = $event->submission;
});
```

### The `beforeSendNotification` Event
The event that is triggered before an email notification is sent.

The `isValid` event property can be set to `false` to prevent the notification from proceeding.

```php
use verbb\formie\events\SendNotificationEvent;
use verbb\formie\services\Notifications;
use yii\base\Event;

Event::on(Notifications::class, Notifications::EVENT_BEFORE_SEND_NOTIFICATION, function(SendNotificationEvent $event) {
    $submission = $event->submission;
    $notification = $event->notification;
    // ...
});
```

### The `beforeTriggerIntegration` Event
The event that is triggered before an integration is triggered.

The `isValid` event property can be set to `false` to prevent the integration from proceeding.

```php
use verbb\formie\events\TriggerIntegrationEvent;
use verbb\formie\services\Integrations;
use yii\base\Event;

Event::on(Integrations::class, Integrations::EVENT_BEFORE_TRIGGER_INTEGRATION, function(TriggerIntegrationEvent $event) {
    $submission = $event->submission;
    $integration = $event->integration;
    $type = $event->type;
    // ...
});
```

### The `modifyExportData` Event
The event that is triggered when preparing submission(s) to be exported.

Modify the `exportData` event property to change the export data.

```php
use verbb\formie\elements\exporters\SubmissionExport;
use verbb\formie\events\ModifySubmissionExportDataEvent;
use yii\base\Event;

Event::on(SubmissionExport::class, SubmissionExport::EVENT_MODIFY_EXPORT_DATA, function(ModifySubmissionExportDataEvent $event) {
    $exportData = $event->exportData;
    $query = $event->query;
});
```

## Spam Events

### The `beforeMarkedAsSpam` Event
The event that is triggered before a submission from the front end is saved, when it has been flagged as spam.

The `isValid` event property starts as `false`. Set it to `true` to save the submission even when **Save Spam Submissions** is turned off. The submission stays flagged as spam either way.

```php
use verbb\formie\elements\Submission;
use verbb\formie\events\SubmissionMarkedAsSpamEvent;
use yii\base\Event;

Event::on(Submission::class, Submission::EVENT_BEFORE_MARKED_AS_SPAM, function(SubmissionMarkedAsSpamEvent $event) {
    $submission = $event->submission;
    $isNew = $event->isNew;

    // Save this submission, even when spam isn't saved.
    // $event->isValid = true;
});
```

## Submission Status Events

### The `beforeSaveStatus` Event
The event that is triggered before a submission status is saved.

```php
use verbb\formie\events\SubmissionStatusEvent;
use verbb\formie\services\SubmissionStatuses;
use yii\base\Event;

Event::on(SubmissionStatuses::class, SubmissionStatuses::EVENT_BEFORE_SAVE_STATUS, function(SubmissionStatusEvent $event) {
    $status = $event->status;
    $isNew = $event->isNew;
    // ...
});
```

### The `afterSaveStatus` Event
The event that is triggered after a submission status is saved.

```php
use verbb\formie\events\SubmissionStatusEvent;
use verbb\formie\services\SubmissionStatuses;
use yii\base\Event;

Event::on(SubmissionStatuses::class, SubmissionStatuses::EVENT_AFTER_SAVE_STATUS, function(SubmissionStatusEvent $event) {
    $status = $event->status;
    $isNew = $event->isNew;
    // ...
});
```

### The `beforeDeleteStatus` Event
The event that is triggered before a submission status is deleted.

```php
use verbb\formie\events\SubmissionStatusEvent;
use verbb\formie\services\SubmissionStatuses;
use yii\base\Event;

Event::on(SubmissionStatuses::class, SubmissionStatuses::EVENT_BEFORE_DELETE_STATUS, function(SubmissionStatusEvent $event) {
    $status = $event->status;
    // ...
});
```

### The `beforeApplyStatusDelete` Event
The event that is triggered before a submission status is deleted.

```php
use verbb\formie\events\SubmissionStatusEvent;
use verbb\formie\services\SubmissionStatuses;
use yii\base\Event;

Event::on(SubmissionStatuses::class, SubmissionStatuses::EVENT_BEFORE_APPLY_STATUS_DELETE, function(SubmissionStatusEvent $event) {
    $status = $event->status;
    // ...
});
```

### The `afterDeleteStatus` Event
The event that is triggered after a submission status is deleted.

```php
use verbb\formie\events\SubmissionStatusEvent;
use verbb\formie\services\SubmissionStatuses;
use yii\base\Event;

Event::on(SubmissionStatuses::class, SubmissionStatuses::EVENT_AFTER_DELETE_STATUS, function(SubmissionStatusEvent $event) {
    $status = $event->status;
    // ...
});
```

## Report Events

### The `beforeSaveReport` Event
The event that is triggered before a report is saved.

```php
use verbb\formie\events\ReportEvent;
use verbb\formie\services\Reports;
use yii\base\Event;

Event::on(Reports::class, Reports::EVENT_BEFORE_SAVE_REPORT, function(ReportEvent $event) {
    $report = $event->report;
    $isNew = $event->isNew;
    // ...
});
```

### The `afterSaveReport` Event
The event that is triggered after a report is saved.

```php
use verbb\formie\events\ReportEvent;
use verbb\formie\services\Reports;
use yii\base\Event;

Event::on(Reports::class, Reports::EVENT_AFTER_SAVE_REPORT, function(ReportEvent $event) {
    $report = $event->report;
    $isNew = $event->isNew;
    // ...
});
```

### The `beforeDeleteReport` Event
The event that is triggered before a report is deleted.

```php
use verbb\formie\events\ReportEvent;
use verbb\formie\services\Reports;
use yii\base\Event;

Event::on(Reports::class, Reports::EVENT_BEFORE_DELETE_REPORT, function(ReportEvent $event) {
    $report = $event->report;
    // ...
});
```

### The `beforeApplyReportDelete` Event
The event that is triggered before the deletion of a report is applied to the database.

```php
use verbb\formie\events\ReportEvent;
use verbb\formie\services\Reports;
use yii\base\Event;

Event::on(Reports::class, Reports::EVENT_BEFORE_APPLY_REPORT_DELETE, function(ReportEvent $event) {
    $report = $event->report;
    // ...
});
```

### The `afterDeleteReport` Event
The event that is triggered after a report is deleted.

```php
use verbb\formie\events\ReportEvent;
use verbb\formie\services\Reports;
use yii\base\Event;

Event::on(Reports::class, Reports::EVENT_AFTER_DELETE_REPORT, function(ReportEvent $event) {
    $report = $event->report;
    // ...
});
```

## Scheduled Report Events

### The `beforeSaveScheduledReport` Event
The event that is triggered before a scheduled report is saved.

```php
use verbb\formie\events\ScheduledReportEvent;
use verbb\formie\services\ScheduledReports;
use yii\base\Event;

Event::on(ScheduledReports::class, ScheduledReports::EVENT_BEFORE_SAVE_SCHEDULED_REPORT, function(ScheduledReportEvent $event) {
    $scheduledReport = $event->scheduledReport;
    $isNew = $event->isNew;
    // ...
});
```

### The `afterSaveScheduledReport` Event
The event that is triggered after a scheduled report is saved.

```php
use verbb\formie\events\ScheduledReportEvent;
use verbb\formie\services\ScheduledReports;
use yii\base\Event;

Event::on(ScheduledReports::class, ScheduledReports::EVENT_AFTER_SAVE_SCHEDULED_REPORT, function(ScheduledReportEvent $event) {
    $scheduledReport = $event->scheduledReport;
    $isNew = $event->isNew;
    // ...
});
```

### The `beforeDeleteScheduledReport` Event
The event that is triggered before a scheduled report is deleted.

```php
use verbb\formie\events\ScheduledReportEvent;
use verbb\formie\services\ScheduledReports;
use yii\base\Event;

Event::on(ScheduledReports::class, ScheduledReports::EVENT_BEFORE_DELETE_SCHEDULED_REPORT, function(ScheduledReportEvent $event) {
    $scheduledReport = $event->scheduledReport;
    // ...
});
```

### The `beforeApplyScheduledReportDelete` Event
The event that is triggered before the deletion of a scheduled report is applied to the database.

```php
use verbb\formie\events\ScheduledReportEvent;
use verbb\formie\services\ScheduledReports;
use yii\base\Event;

Event::on(ScheduledReports::class, ScheduledReports::EVENT_BEFORE_APPLY_SCHEDULED_REPORT_DELETE, function(ScheduledReportEvent $event) {
    $scheduledReport = $event->scheduledReport;
    // ...
});
```

### The `afterDeleteScheduledReport` Event
The event that is triggered after a scheduled report is deleted.

```php
use verbb\formie\events\ScheduledReportEvent;
use verbb\formie\services\ScheduledReports;
use yii\base\Event;

Event::on(ScheduledReports::class, ScheduledReports::EVENT_AFTER_DELETE_SCHEDULED_REPORT, function(ScheduledReportEvent $event) {
    $scheduledReport = $event->scheduledReport;
    // ...
});
```

## Override the completion redirect

The stable `SubmissionsController::EVENT_AFTER_SUBMISSION_REQUEST` PHP event runs at completed submissions across the supported transports. Its `SubmissionEvent` exposes `form`, `submission` and `redirectUrl`. Setting `redirectUrl` feeds the shared completion resolver; the final origin, scheme and control-character policy still applies. Page advance, page back, draft saves and payment continuation do not run this event.

New code may use `CompletionResolver::EVENT_RESOLVE_COMPLETION` with the same event payload. See [Completion and Redirects](/templates/completion-and-redirects) for allowed origins and campaign parameters.
