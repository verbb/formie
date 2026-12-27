# Editing Submissions on the Front End

Formie can render a saved submission back into the form so someone can update it from the front end — account areas, application review flows, or any case where data may change after first submit.

## Prerequisites

- [Editing Submissions reference](/templates/editing-submissions)
- A route or template that loads the submission securely

## The Basic Pattern

1. Fetch the submission.
2. Confirm the current visitor may edit it.
3. Set the submission on the form.
4. Render the form.

```twig
{% set submission = craft.formie.submissions.id(craft.app.request.getSegment(3)).one() %}

{% if not submission %}
    {% exit 404 %}
{% endif %}

{# Your access check here — see Security below #}

{% do submission.form.setSubmission(submission) %}

{{ craft.formie.renderForm(submission.form) }}
```

On POST, Formie updates the existing submission instead of creating a new one.

## Security

Calling `setSubmission()` is an **access decision**. Only set a submission after your template, route, controller, or module confirms the visitor may edit it.

When an edit form renders, Formie includes an **edit capability token** in the form. The token is required on POST — a visitor cannot edit a submission by guessing or changing only `submissionId`.

The token is bearer access for that rendered edit form. Unauthenticated edit flows are supported, but treat the page URL as private — anyone with the link can edit until the token expires or the submission is deleted.

### Example: Logged-in Author Only

```twig
{% requireLogin %}

{% set submission = craft.formie.submissions()
    .user(currentUser)
    .id(craft.app.request.getParam('id'))
    .one() %}

{% if not submission %}
    {% exit 404 %}
{% endif %}

{% do submission.form.setSubmission(submission) %}
{{ craft.formie.renderForm(submission.form) }}
```

Querying by `user(currentUser)` ensures the submission belongs to the logged-in account. Keep `{% requireLogin %}` above the query, because `currentUser` is `null` for a visitor who isn’t logged in, and `user(null)` doesn’t filter the results at all.

### Example: Signed URL from a Module

For email links without login, generate a time-limited signed URL in a controller that verifies the signature before rendering the edit template.

## What Happens on Save

Saving changes to a completed submission runs the submission workflow with the `SubmissionOperation::REVISE` operation:

- Field validation runs.
- The submission element is saved.
- Notifications and spam screening are **skipped** (same as CP edits).
- Integrations may re-run depending on **Integrations → Settings → When integrations re-run** and per-integration settings.

If you need notifications on front-end edits, send them from a module when the workflow’s `persist` stage finishes. The checks below skip new submissions, control panel edits and edits that failed to save:

```php
use verbb\formie\enums\SubmissionOperation;
use verbb\formie\enums\workflow\Stage;
use verbb\formie\events\SubmissionWorkflowStageEvent;
use verbb\formie\services\SubmissionWorkflow;
use yii\base\Event;

Event::on(SubmissionWorkflow::class, SubmissionWorkflow::EVENT_AFTER_STAGE, function(SubmissionWorkflowStageEvent $event) {
    if ($event->stage !== Stage::PERSIST->value || $event->result->outcome) {
        return;
    }

    if ($event->command->operation !== SubmissionOperation::REVISE || !$event->command->isInteractive()) {
        return;
    }

    $submission = $event->command->submission;

    // Send your notification here.
});
```

## Multi-Page Forms

When someone edits a completed submission on a multi-page form, they can move between its pages before saving. The buttons on each page, **Back** and the page tabs change page in the browser without saving anything, and each page's answers are checked before moving forward. The submit button on the last page saves the submission once, with the answers from every page. If the save finds a problem with an answer on another page, the form shows that page with its error.

Editing an incomplete submission continues it page by page instead, following the same draft rules as new submissions. [Save and continue later](/guides/submissions-workflows/save-and-continue-later) explains those rules.

## Pre-Populating vs Editing

`setSubmission()` is for editing an **existing** record. For pre-populating a **new** submission from defaults or query params, use field default values or `setFieldSettings()` — not `setSubmission()`.

## Styling and Success Behaviour

Editing an already completed submission returns a revision result. It doesn't rerun **After Completion**, which is for new submissions, so a thank-you message or redirect isn't repeated after every edit. The form shows “Submission saved.” instead, which you can translate in the `formie` translation category.

To send people somewhere after they save their changes, set a redirect on the edit form before rendering it:

```twig
{% do submission.form.setSubmission(submission) %}
{% do submission.form.setRedirectUrl('/account/registrations') %}
{{ craft.formie.renderForm(submission.form) }}
```

The redirect applies to that edit form only. Redirect rules and the form’s own **After Completion** redirect don’t run for edits.
