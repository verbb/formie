<?php

// System email messages registered in Formie::_registerEmailMessages().
//
// Kept separate from extracted strings because Formie registers these by message ID,
// not by English source text — the extractor cannot recover the copy.
// Merged on translation regen via plugin-translator.
return [
    'formie_failed_notification_heading' => 'When an email notification fails to send:',
    'formie_failed_notification_subject' => 'Email notification failed to send for form "{{ form.title }}" on {{ siteName }}.',
    'formie_failed_notification_body' => "An email notification for the form “{{ form.title }}” has failed to send.\n\n" .
        "The error response was recorded: {{ emailResponseJson }}.\n\n" .
        "To review it please log into your control panel.\n\n" .
        '{{ submission.cpEditUrl }}',
    'formie_failed_integration_heading' => 'When an integration fails to send:',
    'formie_failed_integration_subject' => 'Integration failed for form "{{ form.title }}" on {{ siteName }}.',
    'formie_failed_integration_body' => "The “{{ integrationName }}” integration for the form “{{ form.title }}” has failed.\n\n" .
        "The error was: {{ errorMessage }}\n\n" .
        "{% if integrationResponse %}The response was recorded: {{ integrationResponseJson }}.\n\n{% endif %}" .
        "{% if queueJobId %}Queue job ID: {{ queueJobId }}\n\n{% endif %}" .
        "To review it please log into your control panel.\n\n" .
        '{{ submission.cpEditUrl }}',
    'formie_failed_submission_heading' => 'When a submission fails because of an error on the server:',
    'formie_failed_submission_subject' => 'A submission failed for form "{{ form.title }}" on {{ siteName }}.',
    'formie_failed_submission_body' => "A submission to the form “{{ form.title }}” failed because of an error on the server, not because of what the visitor entered. They were shown an error, and their submission may not have been saved.\n\n" .
        "The error was: {{ errorType }}: {{ errorMessage }}\n\n" .
        "It happened in {{ errorLocation }}{% if requestUrl %}, when submitting to {{ requestUrl }}{% endif %}. Craft’s logs have the full error.\n\n" .
        "{% if submissionUrl %}{{ submissionUrl }}\n\n{% endif %}" .
        'Formie sends this alert at most once every 15 minutes for each form, so any more failures in that time are only in the logs.',
];
