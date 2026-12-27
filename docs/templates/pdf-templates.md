# PDF Templates

PDF templates are used when a notification should attach a generated PDF.

The control-panel choice to attach a PDF belongs with [Email Notifications](/forms/email-notifications). PDF templates cover the Twig template that produces the PDF itself.

## Creating a PDF Template

Start by creating a Twig template for the PDF output. For example, you might create `templates/_pdf/index.html` with:

```twig
<h1>Thanks for your email enquiry. The below email was sent from {{ siteName }}.</h1>

{{ contentHtml }}
```

Then go to `Formie → Settings → PDF Templates` and create a new PDF template. Point its `HTML Template` setting at the folder or template path you want Formie to use.

Once that is saved, edit the email notification that should attach the PDF. In the notification's template settings, enable `Attach PDF Template` and choose the PDF template you want to use.

When the notification is sent, Formie will render the Twig template and attach the resulting PDF to the email.

## Available Variables

Your PDF template has access to the following variables:

| Variable | Description |
| --- | --- |
| `notification` | The current [Notification](/reference/notification) object. |
| `submission` | The current [Submission](/reference/submission) object. |
| `form` | The current [Form](/reference/form) object. |
| `contentHtml` | The HTML generated from the notification's email content. |

This gives you two common approaches:

- build the PDF entirely from your own Twig template
- use `contentHtml` as the base and wrap it with your own heading, footer, or layout

## Example Template

```twig
<h1>{{ form.title }}</h1>

<p>Submitted on {{ submission.dateCreated|date('j M Y, g:ia') }}</p>

{% if notification.subject %}
    <p><strong>Notification:</strong> {{ notification.subject }}</p>
{% endif %}

<hr>

{% for field in submission.getFields() %}
    {% set value = submission.getFieldValueAsString(field.handle) %}

    {% if value %}
        <p><strong>{{ field.label }}:</strong> {{ value }}</p>
    {% endif %}
{% endfor %}
```

## Linking to a Submission’s PDF

Use `craft.formie.getSubmissionPdfDownloadUrl()` to output a download link for a saved submission’s PDF, such as on a page where staff review applications:

```twig
{% set pdfUrl = craft.formie.getSubmissionPdfDownloadUrl(submission) %}

{% if pdfUrl %}
    <a href="{{ pdfUrl }}">Download PDF</a>
{% endif %}
```

It returns `null` when the submission hasn’t been saved or its form has no PDF template to use. The link only works for logged-in users who have the **Access submissions** permission and can view that submission.

Use `craft.formie.generateSubmissionPdf()` when you need the PDF itself. It returns the file’s contents as a string, for example to pass to your own module. It throws an exception when there’s no PDF template to use.

```twig
{% set pdfContents = craft.formie.generateSubmissionPdf(submission) %}
```

Both functions use the PDF template of the form’s first notification with **Attach PDF Template** turned on. Without one, they use the first notification that has a PDF template selected. To choose a different one, pass a PDF template ID as the second argument, a notification ID as the third, or both.
