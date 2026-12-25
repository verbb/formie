# Create Email Notifications Just Using Twig

Formie exposes its services to Twig like any Craft plugin. You can create notifications programmatically — useful for front-end admin areas or one-off setup templates.

## Prerequisites

- [Email Notifications](/forms/email-notifications)
- A form handle you can load in Twig

## Example: Create a Notification in Twig

```twig
{% set form = craft.formie.forms.handle('contactForm').one() %}

{% if not form %}
    {% exit 404 %}
{% endif %}

{% set notification = create({
    class: 'verbb\\formie\\models\\Notification',
    formId: form.id,
    name: 'User Notification',
    handle: 'userNotification',
    enabled: true,
    subject: 'Thanks for your enquiry',
    to: '{field.emailAddress}',
    recipients: 'email',
    content: create('verbb\\formie\\models\\RichText', ['<p><variable-tag value="{allFields}" label="All Fields"></variable-tag></p>']).toJson(),
}) %}

{% do craft.formie.getPlugin().getNotifications().saveNotification(notification) %}
```

## How It Works

`create()` instantiates a PHP class from Twig. Pass the class namespace and constructor properties.

For notifications:

- **`handle`** is required, and no other notification on the form can use the same one
- **`enabled`** must be `true` for Formie to send the notification
- **`to`** supports variable tokens such as `{field.emailAddress}` (use your field handle)
- **`content`** must be stored in the ProseMirror JSON format the notification editor expects

The `RichText` model converts HTML (including `variable-tag` elements) into that schema.

Saving goes through `craft.formie.getPlugin().getNotifications().saveNotification()`. It returns `false` when the notification isn't valid, and `notification.getErrors()` then tells you why.

## Be Careful with Re-Runs

Each handle can only be used once on a form, so rendering this template a second time doesn't add another copy. The notification fails validation and isn't saved. Changes to the example don't update the saved notification either, so run the template once during setup and remove it, or edit the notification in the form builder afterwards.
