# Configuration

You can customise Formie’s settings using a PHP configuration file. This is optional: each setting has a default, so you only need to include the values you want to change.

To override a setting, create `formie.php` in your Craft project’s `/config` directory and return an array of setting names and values. For example, the following will keep incomplete submissions for 60 days:

```php
<?php

return [
    'maxIncompleteSubmissionAge' => 60,
];
```

All other settings keep their defaults. Add any further settings you want to change to the same array. The options below explain the available settings and their defaults. You can also manage many of these settings in the control panel under **Formie → Settings**.

## Configuration Options

::: reference
### `integrationApiErrorHandling`

**Type:** `array` · **Default:** `[]` (uses the category defaults below)

Sets the fallback [API error policies](/guides/integrations/integration-dispatch-and-policies#api-error-handling) for Mailchimp and Campaign Monitor connections without their own saved choices. Configure each connection under **Formie → Integrations → Email Marketing → Provider → Advanced → API Error Handling**. Connection choices take precedence over this setting, including values in `config/formie.php`. Without an override, known subscriber rejections use `logWarning`, and API rate limits and other errors use `failQueue`.

Each row contains a `severity` (`rejected`, `rate_limited` or `failure`) and an `action` (`failQueue`, `logWarning`, `logInfo` or `ignore`). A category omitted from a non-empty array uses `failQueue`.

For connections without saved choices, this fallback skips known subscriber rejections with an informational log while keeping other errors as failures:

```php
'integrationApiErrorHandling' => [
    ['severity' => 'rejected', 'action' => 'logInfo'],
    ['severity' => 'rate_limited', 'action' => 'failQueue'],
    ['severity' => 'failure', 'action' => 'failQueue'],
],
```

The skip actions continue processing without marking the delivery successful. Completed jobs disappear from the queue, so choose `logWarning` or `logInfo` if you need a record. `ignore` omits the policy log entry; normal integration logging is unchanged.
:::


::: reference
### `completionQueryAllowlist`

**Type:** `array` · **Default:** `['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content']`

Lists URL query parameters to copy from the page where the form first loads to the completion redirect. Parameters already in the destination URL take priority. Set `[]` to disable forwarding. Only simple values are copied; nested data and security tokens are excluded.
:::


::: reference
### `referenceEnvironmentAllowlist`

**Type:** `array` · **Default:** `[]`

Lists environment variables that editors may use in reference tokens and `$NAME` notification settings, for example `['PUBLIC_CONTACT_EMAIL']`. Only include variables whose values are safe to display in the intended output. The Variable Picker shows their names, not their values. Visitors cannot read environment variables by submitting `$NAME` as an answer. See [Reference Tokens](/developers/reference-tokens).
:::


::: reference
### `encryptionKey`

**Type:** `string|null` · **Default:** `null`

Provides the dedicated key used only for encrypted submission field content. Prefer the `FORMIE_ENCRYPTION_KEY` environment variable so the key is not committed with project files. Generate and save a key to the project’s configured `.env` file with `php craft formie/encryption/generate-key`, or add `--stdout` when an external deployment or secrets system owns the environment. Keep a recoverable copy and use the same key in every environment that must read copied production submissions. See [Content Encryption](/submissions/content-encryption) for setup and environment guidance.
:::


::: reference
### `encryptionPreviousKeys`

**Type:** `array` · **Default:** `[]`

Provides read-only rescue keys while encrypted submission content is moved to the current key. Prefer `FORMIE_ENCRYPTION_PREVIOUS_KEYS`, supplied as a comma-separated list or JSON array. Remove old keys only after `php craft formie/encryption/reencrypt` reports that every readable value uses the current key. See [Content Encryption](/submissions/content-encryption#rotate-the-key) for the rotation sequence.
:::


::: reference
### `pluginName`

**Type:** `string` · **Default:** `'Formie'`

Sets a custom name for the plugin.
:::


::: reference
### `defaultPage`

**Type:** `string` · **Default:** `'forms'`

Sets the default Formie control panel page when clicking Formie in the main navigation.
:::


::: reference
### `compatibilityMode`

**Type:** `bool` · **Default:** `true`

For sites upgrading from Formie 3, keeps older APIs and browser events working while you update custom code, as explained in [Before Disabling Compatibility Mode](/get-started/upgrading-from-v3#before-disabling-compatibility-mode).
:::


::: reference
### `legacyThemeClasses`

**Type:** `bool` · **Default:** `false`

For sites upgrading from Formie 3, keeps styles written for Formie 3’s `.fui-` classes and `--fui-` CSS variables working on front-end forms while you update them, as explained in [Keeping Formie 3 Styles While You Update](/get-started/upgrading-from-v3#keeping-formie-3-styles-while-you-update).
:::


::: reference
### `staticCacheRefreshOnLoad`

**Type:** `bool` · **Default:** `false`

Allows rendered forms to refresh request-specific values when initialised on statically cached pages. Formie also treats this as enabled when Blitz is installed and enabled.
:::


::: reference
### `allowedSubmitMethods`

**Type:** `string` · **Default:** `self::ALLOWED_SUBMIT_METHODS_BOTH`

Restricts which submission methods are available in the form builder: `both` (default), `ajax`, or `page-reload`. Payment integrations that require Ajax still force Ajax when applicable.
:::


### Forms

::: reference
#### `validateCustomTemplates`

**Type:** `bool` · **Default:** `true`

Checks that custom form template paths exist before they are saved.
:::


::: reference
#### `defaultFormTemplate`

**Type:** `string` · **Default:** `''`

Sets the default form template handle used for new forms.
:::


::: reference
#### `defaultFormStencil`

**Type:** `string` · **Default:** `''`

Sets a stencil handle to apply automatically when new forms are created without an explicit stencil.
:::


::: reference
#### `defaultEmailTemplate`

**Type:** `string` · **Default:** `''`

Sets the default email template handle used for new email notifications.
:::


::: reference
#### `formDefaults`

**Type:** `array` · **Default:** `[]`

Sets structured defaults applied to new forms and stencils, including default submission status, submission title format, privacy settings, submission method, data retention, file-upload deletion behaviour, and appearance settings. Leave a value empty or `null` to inherit Formie’s built-in behaviour.
:::


::: reference
#### `notificationDefaults`

**Type:** `array` · **Default:** `[]`

Sets defaults applied when a new email notification is created. Leave a value empty or `null` to inherit Formie’s built-in behaviour.
:::


::: reference
#### `integrationDefaults`

**Type:** `array` · **Default:** `[]`

Controls default captcha integration states for new forms and stencils. Use `captchas[handle]` with `null` to inherit each integration’s global enabled state, or `true`/`false` to force enable or disable.
:::


::: reference
#### `validationMessageDefaults`

**Type:** `array` · **Default:** `[]`

Sets the default text of validation messages, keyed by message type, such as `['required' => 'Please fill in {label}.']`. A message set on a field takes priority.
:::


::: reference
#### `enableUnloadWarning`

**Type:** `bool` · **Default:** `true`

Shows an unload warning when a user changes a front-end form and tries to leave without submitting.
:::


::: reference
#### `errorAriaLive`

**Type:** `string` · **Default:** `self::ERROR_ARIA_LIVE_POLITE`

Controls how front-end validation and submit errors are announced to screen readers. Use `polite` (default), `assertive`, or `off` for visual-only errors. Live validation while typing always uses polite announcements; submit-time errors use this setting.
:::


::: reference
#### `enableBackSubmission`

**Type:** `bool` · **Default:** `true`

Submits the current page content when a user clicks the Back button on a multi-page form.
:::


::: reference
#### `enableMultiPageForms`

**Type:** `bool` · **Default:** `true`

Controls whether forms can contain multiple pages in the form builder. When disabled, authors cannot add pages and forms with more than one page cannot be saved.
:::


::: reference
#### `ajaxTimeout`

**Type:** `int` · **Default:** `10`

This setting has no effect. Formie’s front-end JavaScript doesn’t set a timeout for its requests, so they follow the browser’s own limits.
:::


::: reference
#### `filterIntegrationMapping`

**Type:** `bool` · **Default:** `true`

This setting has no effect. Integration mappings always offer the same field options.
:::


::: reference
#### `includeDraftElementUsage`

**Type:** `bool` · **Default:** `false`

Includes draft elements when Formie checks where a form is used.
:::


::: reference
#### `includeRevisionElementUsage`

**Type:** `bool` · **Default:** `false`

Includes revision elements when Formie checks where a form is used.
:::


::: reference
#### `outputConsoleMessages`

**Type:** `bool` · **Default:** `true`

This setting has no effect. Formie’s front-end JavaScript logs warnings and errors to the browser console whatever its value.
:::

::: reference
#### `logSubmissionValues`

**Type:** `bool` · **Default:** `true`

Controls whether Formie’s log files include what people enter into your forms. Formie logs each submission with its request details, and integration errors with the data that was sent. Those values often explain why a submission failed, so they are logged by default, in production as well as development.

Set this to `false` for sites that handle sensitive information, such as health or financial details. Every log entry is still written, but each value is replaced with a description of it, so `person@example.com` appears as `<string:18>`. Support can still see which fields arrived and which were empty, but not what was entered. Plain-text error messages from providers and exceptions are not changed, and can repeat a submitted value.

Fields with [content encryption](/submissions/content-encryption) enabled are always left out of the request details, whatever this setting says. Integration data is masked in the same way for any form that has an encrypted field.

Log files sit outside your submissions, so a form’s data retention settings do not apply to them. Craft keeps the five most recent log files by default.

This setting only covers Formie’s logs. Craft’s own logs also record request details when a warning or error occurs. To remove request details from both, add this to `config/app.php`:

```php
'components' => [
    'log' => [
        'monologTargetConfig' => [
            'logContext' => false,
        ],
    ],
],
```
:::


### General Fields

::: reference
#### `disabledFields`

**Type:** `array` · **Default:** `[]`

Sets which field types the form builder leaves out of its field list, as an array of field class names. It only applies until the site has a saved field palette, such as after saving **Settings → Field Types and Restrictions**, which then controls the list instead. Turning a field type off only stops the builder offering it, including under **Add existing fields**, where Groups and Repeaters that contain that type are left out too. Forms that already use it keep their fields, and those fields can still be edited, saved and submitted.
:::


::: reference
#### `defaultLabelPosition`

**Type:** `string` · **Default:** `AboveInput::class`

Sets the default label position for new forms and fields.
:::


::: reference
#### `defaultInstructionsPosition`

**Type:** `string` · **Default:** `AboveInput::class`

Sets the default instruction position for new forms and fields.
:::


::: reference
#### `defaultErrorMessagePosition`

**Type:** `string` · **Default:** `BelowInput::class`

Sets where each field’s validation messages appear for new forms, as a `verbb\formie\positions` class name.
:::


### Fields

::: reference
#### `fieldDefaults`

**Type:** `array` · **Default:** `[]`

Sets per-field-type defaults applied when new fields are added to a form. Keys are field class names; values are arrays of setting handles and values. Field types opt in via `supportedDefaults()`. Leave a value empty or `null` to inherit Formie’s built-in behaviour. For example, set File Upload, Date, Phone, Agree, Email, Number, element field, and other supported field defaults with their field class names as keys. Custom field types can opt in via [Field Defaults](/developers/custom-field/field-defaults).
:::


::: reference
#### `allowPublicVolumes`

**Type:** `bool` · **Default:** `true`

Whether File Upload fields can choose asset volumes with public URLs, and whether “Public URL” is available as an email summary value. Turning it off doesn’t change fields that already use a public volume. Configure in **Settings → Field Types and Restrictions**.
:::


::: reference
#### `allowMultiSelectDropdowns`

**Type:** `bool` · **Default:** `true`

Controls whether form editors can enable “Allow Multiple” on Dropdown and element fields using a dropdown display type. When disabled, the setting is hidden in the form builder and existing values are forced off. Configure in **Settings → Field Types and Restrictions**.
:::


::: reference
#### `allowPhoneCountrySelector`

**Type:** `bool` · **Default:** `true`

Controls whether form editors can enable the country code selector on Phone Number fields. When disabled, the setting is hidden in the form builder and existing values are forced off. For default-off behaviour on new phone fields without hiding the setting, use [Field Defaults](/developers/custom-field/field-defaults) (`countryEnabled: false`). Configure in **Settings → Field Types and Restrictions**.
:::


::: reference
#### `allowHiddenFieldTemplates`

**Type:** `bool` · **Default:** `false`

Allows form editors to select **Template** as a Hidden field’s default value source. Configure in **Settings → Field Types and Restrictions**. When disabled, stored Template fields return an empty value and continue to ignore posted input. Their template source is retained. Choose another source before saving an affected form, or re-enable the capability. **Custom Value** and references remain available.
:::

::: reference
#### `allowHtmlFieldTwig`

**Type:** `bool` · **Default:** `false`

Allows form editors to enable **Allow Twig** on HTML fields. Each field must also opt in. When disabled, HTML fields already configured for Twig produce no output, and new fields cannot opt in. Stored content is retained. Existing fields can turn off **Allow Twig** before saving, or an administrator can restore the capability. Configure in **Settings → Field Types and Restrictions**.
:::

::: reference
#### `allowHtmlFieldTemplateIncludes`

**Type:** `bool` · **Default:** `false`

Allows sandboxed site-template includes in HTML fields. Requires `allowHtmlFieldTwig` and the field’s **Allow Twig** setting. When disabled, includes fail with a Twig sandbox error; ordinary permitted Twig expressions still work. This setting does not enable includes in Hidden fields, PDF filenames or other inline templates. Configure in **Settings → Field Types and Restrictions**.
:::

::: reference
#### `requireHtmlPurification`

**Type:** `bool` · **Default:** `true`

Always purifies HTML field output, including output from Twig and included templates, and hides the field’s **Purify Content** control. Existing per-field preferences are retained but cannot bypass this requirement. When `false`, each field’s **Purify Content** setting applies; new HTML fields still default to purification enabled. Configure in **Settings → Field Types and Restrictions**.
:::

These four controls are site-wide policies, not defaults for new fields. Sites upgrading from Formie 3 start with different values, as explained in [Field Templates and HTML Purification](/get-started/upgrading-from-v3#field-templates-and-html-purification). They apply to existing fields, imports, duplicated forms, previews and runtime overrides. Administrators can change them when Craft’s `allowAdminChanges` is enabled, or developers can set them in `config/formie.php`. Form groups and field defaults cannot loosen these policies. Review existing Hidden Template fields and HTML fields using Twig, includes or unpurified markup before tightening them, then clear any application or CDN caches containing previously rendered forms. Settings changes do not rewrite already-cached HTML.

::: reference
#### `enableLargeFieldStorage`

**Type:** `bool` · **Default:** `false`

This setting has no effect. Formie stores each submission’s content in a single JSON column whatever its value.
:::


::: reference
#### `includeFlatpickrCss`

**Type:** `bool` · **Default:** `true`

Controls whether Formie injects Flatpickr styles for Calendar (Advanced) date fields. Set to `false` when your project already provides its own Flatpickr stylesheet.
:::


::: reference
#### `plainTextHtmlSanitizationMode`

**Type:** `string` · **Default:** `self::PLAIN_TEXT_HTML_SANITIZATION_MODE_PRESERVE`

Controls how plain-text input values are handled when HTML is submitted. Use `preserve` or `sanitize`.
:::


### File Uploads

::: reference
#### `maxStagedUploadFiles`

**Type:** `int` · **Default:** `50`

Limits the number of files awaiting completion for one browser/form instance across all its upload fields. Bound files on incomplete submissions and expired files still waiting for physical cleanup count towards the limit. Successfully finalized uploads no longer count. Use a positive value; increase it for forms that legitimately collect many files.
:::

::: reference
#### `maxStagedUploadBytes`

**Type:** `int` · **Default:** `67108864` (64 MiB)

Limits the combined bytes awaiting completion within the same browser/form instance. This applies alongside the file-count limit, Craft's maximum per-file size and each field's own limits. Removing unused files or completing the submission releases the corresponding budget. Expiry alone does not release storage until cleanup succeeds. Staged capabilities expire within 30 days, or the shorter positive `maxIncompleteSubmissionAge`, even when incomplete-submission retention is unlimited. This is a per-instance budget, not a server-wide storage quota.
:::

### Submissions

::: reference
#### `maxIncompleteSubmissionAge`

**Type:** `int` · **Default:** `30`

Sets the maximum age of incomplete submissions in days before they are deleted by scheduled cleanup. Set to `0` to disable automatic deletion.
:::


::: reference
#### `allowLegacySignatureImageUrls`

**Type:** `bool` · **Default:** `true`

For sites upgrading from Formie 2 or 3, keeps Signature images in emails sent before the upgrade loading, as explained in [Signature Image URLs](/get-started/upgrading-from-v3#signature-image-urls).
:::


::: reference
#### `enableCsrfValidationForGuests`

**Type:** `bool` · **Default:** `true`

Enables Craft’s CSRF validation checks for anonymous form submissions. Keep it enabled unless you have a specific headless integration that cannot submit CSRF tokens. Client REST transports should send the CSRF token from `session.tokens.csrf` in the JSON request body when this setting is enabled.
:::


::: reference
#### `useQueueForNotifications`

**Type:** `bool` · **Default:** `true`

Sends email notifications through Craft’s queue. This is recommended for production sites so form submissions are not slowed down by email delivery.
:::


::: reference
#### `useQueueForIntegrations`

**Type:** `bool` · **Default:** `true`

Sends integrations through Craft’s queue. This is recommended for production sites so form submissions are not slowed down by third-party APIs.
:::


::: reference
#### `allowedPrivateIntegrationHosts`

**Type:** `array` · **Default:** `[]`

Allows outbound integration requests to trusted private services, such as a self-hosted CRM. Set this in `config/formie.php`; values saved through the control panel do not grant private-network access. Entries can be exact hostnames (case-insensitive), individual IPv4 or IPv6 addresses, or CIDR ranges. Wildcards, URLs and port numbers are not supported.

```php
<?php

use craft\helpers\App;

return [
    'allowedPrivateIntegrationHosts' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string)App::env('FORMIE_ALLOWED_PRIVATE_HOSTS')),
    ))),
];
```

For example, set `FORMIE_ALLOWED_PRIVATE_HOSTS=crm.internal.example,10.20.30.40,fd12:3456::/48` in your environment. Prefer an exact host or address over a broad range. This permission applies to all outbound integrations, including Web Request URLs that use submitted field values.

Only private IPv4 networks (`10.0.0.0/8`, `172.16.0.0/12`, `192.168.0.0/16`) and IPv6 unique-local addresses (`fc00::/7`) can be allowed. Loopback, link-local, unspecified, multicast, reserved and IPv4 transition addresses remain blocked, even when listed, as does the AWS service range `fd00:ec2::/32`. Every DNS answer must be public or explicitly allowed. Requests retain DNS pinning, TLS certificate verification, HTTP/HTTPS on ports 80/443, and disabled redirects and proxies. Public endpoints remain allowed without configuration.
:::


::: reference
#### `queuePriority`

**Type:** `int|null` · **Default:** `null`

Sets the Craft queue priority for notification and integration jobs.
:::


::: reference
#### `deliveryEvidenceRetentionDays`

**Type:** `int` · **Default:** `30`

Retains encrypted diagnostic evidence for completed notification and integration deliveries for this many days. Must be at least `1`. Cleanup keeps operation identities so a retry doesn't repeat completed steps. Pending, running and failed deliveries retain their evidence so they can be retried. Diagnostic views report omitted evidence explicitly when a size or checkpoint limit is reached. Downloading a support bundle requires acknowledgement that it can contain personal submission data.
:::


::: reference
#### `redirectUri`

**Type:** `string|null` · **Default:** `null`

Overrides the OAuth redirect URI for integration connections. When omitted, Formie uses an action URL (`actions/formie/integrations/callback`). Environment variables are supported.
:::


::: reference
#### `paymentWebhookProxyUrl`

**Type:** `string|null` · **Default:** `null`

Controls the dev-mode proxy for the URLs that Mollie and GoCardless send visitors back to after paying. While Craft’s `devMode` is on, Formie sends these through `https://proxy.verbb.io?return=...`, which redirects the visitor’s browser to the URL in `return`. Set this to an empty string to use your site’s own URLs, or to the base URL of another service that redirects the same way. A tunnel such as ngrok won’t work here, because it forwards the request to your site’s homepage instead of redirecting. To use a tunnel, set your site’s base URL to the tunnel’s URL and set this to an empty string. This setting is ignored when `devMode` is off, and environment variables are supported.

Payment webhook URLs never use the proxy, because a redirect can’t carry a provider’s webhook. A provider can only reach your site’s webhook URL when your site is publicly reachable, such as through a tunnel. Mollie rejects a payment whose webhook URL it can’t reach, so on a local site, such as `localhost` or a `.test` or `.local` domain, Formie leaves Mollie’s webhook URL out and checks the payment with Mollie when the visitor returns.
:::


::: reference
#### `setOnlyCurrentPagePayload`

**Type:** `bool` · **Default:** `false`

Limits multi-page form payloads to the current page when processing a page request.
:::


::: reference
#### `submissionsBehaviour`

**Type:** `string|array` · **Default:** `'all'`

Sets which submissions the submissions index shows by default. Use `all`, `complete`, `incomplete` or `spam`. It doesn’t affect which submissions are saved.
:::


::: reference
#### `defaultCpSubmissionFieldConditions`

**Type:** `string` · **Default:** `'follow'`

Sets how the control panel shows fields that a submission’s conditions hide. Use `follow` to hide them, `muted` to show them collapsed, or `show-all` to show every field. Each form can choose its own.
:::


::: reference
#### `submissionStateRetentionDays`

**Type:** `int` · **Default:** `30`

Sets how long incomplete submission state can be kept for save-and-resume and front-end submission state.
:::


::: reference
#### `saveResumeTokenTtlDays`

**Type:** `int` · **Default:** `14`

Sets how many days a Save & Continue link remains valid. The link also stops working if the incomplete submission is removed by its retention settings.
:::


::: reference
#### `allowedOrigins`

**Type:** `array` · **Default:** `[]`

The origins allowed to send requests to Formie from another domain, including GraphQL submissions from a browser, such as `['https://www.example.com']`. A request from any other origin is refused, and the error names this setting. Origins must match exactly, so list only the origins your own front-end uses.
:::


::: reference
#### `anonymousFormBootstrapRateLimit`

**Type:** `int` · **Default:** `30`

Limits anonymous form bootstrap requests within the configured rate window. Set to `0` to disable the limit.
:::


::: reference
#### `anonymousFormRefreshRateLimit`

**Type:** `int` · **Default:** `120`

Limits anonymous token-refresh requests and submissions, including GraphQL submissions through a public schema, within the configured rate window. Set to `0` to disable the limit.
:::


::: reference
#### `anonymousFormRateWindowSeconds`

**Type:** `int` · **Default:** `60`

Sets the rate-limit window used by anonymous client bootstrap and token-refresh requests.
:::


::: reference
#### `sendSubmissionAlerts`

**Type:** `bool` · **Default:** `false`

Sends an alert email when a submission fails because of an error on the server, such as a database error, rather than because of what the visitor entered. Formie sends at most one alert for each form every 15 minutes, so an outage doesn’t send an email for every failed submission. The alert names the error but not what the visitor entered. Submissions saved in the control panel don’t send alerts.
:::


::: reference
#### `submissionAlertEmails`

**Type:** `array|null` · **Default:** `null`

Sets additional email addresses that should receive failed submission alerts. Each entry should be an array with an `email` key. Environment variables are supported.
:::


::: reference
#### `submissionAlertEmailsUserGroup`

**Type:** `string|null` · **Default:** `null`

Optionally sends failed submission alerts to every user in a Craft user group, by its UID. Additional `submissionAlertEmails` are still sent when configured. At least one of `submissionAlertEmails` or `submissionAlertEmailsUserGroup` is required when `sendSubmissionAlerts` is enabled.
:::


### Integrations

::: reference
#### `sendIntegrationAlerts`

**Type:** `bool` · **Default:** `false`

Sends an alert email when an integration fails to run.
:::


::: reference
#### `integrationAlertEmails`

**Type:** `array|null` · **Default:** `null`

Sets additional email addresses that should receive failed integration alerts. Each entry should be an array with an `email` key. Environment variables are supported.
:::


::: reference
#### `integrationAlertEmailsUserGroup`

**Type:** `string|null` · **Default:** `null`

Optionally sends failed integration alerts to every user in a Craft user group, by its UID. Additional `integrationAlertEmails` are still sent when configured. At least one of `integrationAlertEmails` or `integrationAlertEmailsUserGroup` is required when `sendIntegrationAlerts` is enabled.
:::


### Sent Notifications

::: reference
#### `sentNotifications`

**Type:** `bool` · **Default:** `true`

Enables Sent Notifications.
:::


::: reference
#### `maxSentNotificationsAge`

**Type:** `int` · **Default:** `30`

Sets the number of days to keep sent notifications before they are deleted by scheduled cleanup. Set to `0` to disable automatic deletion.
:::


### Spam

Manage spam rules under **Formie → Spam Protection → Spam Rules** on each installation, not in `config/formie.php`. For sites upgrading from Formie 3, Formie reads the `saveSpam`, `spamLimit`, `spamEmailNotifications`, `spamBehaviour`, `spamKeywords` and `spamBehaviourMessage` settings once to seed those rules, as explained in [Local Spam Protection Settings](/get-started/upgrading-from-v3#local-spam-protection-settings).


### Email Notifications

::: reference
#### `sendEmailAlerts`

**Type:** `bool` · **Default:** `false`

Sends an alert email when an email notification fails to send.
:::


::: reference
#### `alertEmails`

**Type:** `array|null` · **Default:** `null`

Sets additional email addresses that should receive alert emails. Each entry should be an array with an `email` key. Environment variables are supported.
:::


::: reference
#### `alertEmailsUserGroup`

**Type:** `string|null` · **Default:** `null`

Optionally sends alert emails to every user in a Craft user group. Additional `alertEmails` are still sent when configured. At least one of `alertEmails` or `alertEmailsUserGroup` is required when `sendEmailAlerts` is enabled.
:::


::: reference
#### `maxEmailAttachmentSizeMb`

**Type:** `float` · **Default:** `15`

Sets the largest file, in megabytes, that Formie attaches to an email. A scheduled report over the limit is sent as a download link instead. Use a decimal for less than 1 MB, such as `0.5` for 512 KB, or set to `0` for no limit.
:::


::: reference
#### `emptyValuePlaceholder`

**Type:** `string` · **Default:** `'No response.'`

Sets the placeholder used when a field has no submitted value in email output.
:::


### PDFs

::: reference
#### `pdfPaperSize`

**Type:** `string` · **Default:** `'letter'`

Sets the paper size for generated PDFs.
:::


::: reference
#### `pdfPaperOrientation`

**Type:** `string` · **Default:** `'portrait'`

Sets the paper orientation for generated PDFs.
:::


::: reference
#### `pdfTrustedRemoteHosts`

**Type:** `array` · **Default:** `[]`

Allows generated PDFs to load images and other resources from the listed private or reserved hosts. Public HTTP and HTTPS resources work without configuration. Add only hosts you control and intend PDF templates or rich-text fields to access, using hostnames or IP addresses without a scheme or path.

```php [config/formie.php]
return [
    'pdfTrustedRemoteHosts' => [
        'assets.internal.example',
    ],
];
```
:::


### Theme

::: reference
#### `themeConfig`

**Type:** `array` · **Default:** `[]`

Sets the default theme configuration used when rendering forms and fields.
:::


::: reference
#### `useCssLayers`

**Type:** `bool` · **Default:** `false`

Controls whether Formie’s front-end styles use CSS cascade layers, including styles loaded dynamically for fields and integrations. The default is unlayered CSS, so layered resets such as Tailwind’s Preflight do not override Formie’s default theme.

Set this to `true` to use the `formie-base`, `formie-theme-base` and `formie-theme` layers. Your site controls their order relative to its own styles. For Tailwind, place this declaration at the start of your page’s `<head>`, before any stylesheets or other style blocks:

```html
<style>
    @layer theme, base, formie-base, formie-theme-base, formie-theme, components, utilities;
</style>
```

This lets Tailwind components and utilities override Formie’s layered styles. With `useCssLayers` set to `false`, normal unlayered Formie declarations take precedence over normal layered utilities; use unlayered custom CSS or opt into layers when you want utility classes to override the default theme.
:::


### Captchas

::: reference
#### `captchas`

**Type:** `array` · **Default:** `[]`

For sites upgrading from Formie 3, Formie reads this setting once to move CAPTCHA providers into **Formie → Spam Protection → CAPTCHAs**, as explained in [Local Spam Protection Settings](/get-started/upgrading-from-v3#local-spam-protection-settings).
:::


### Export

::: reference
#### `defaultExportFolder`

**Type:** `string` · **Default:** `'@storage/formie-export'`

Sets the default folder used by form export console commands.
:::


::: reference
#### `reportAsyncExportRowThreshold`

**Type:** `int` · **Default:** `1000`

Sets how many rows a report export can have before Formie creates it in the queue instead of straight away.
:::


::: reference
#### `reportInteractiveExportExpiryHours`

**Type:** `int` · **Default:** `72`

Sets how many hours an export created from a report in the control panel can be downloaded for.
:::


::: reference
#### `reportScheduledExportExpiryHours`

**Type:** `int` · **Default:** `48`

Sets how many hours the download link in a scheduled report email works for.
:::


::: reference
#### `reportExportSingleUseDownload`

**Type:** `bool` · **Default:** `true`

Makes each emailed download link work only once. Downloads from the control panel aren’t affected.
:::

## Alerts Configuration
Supply additional email addresses to receive alert notifications, and optionally set `alertEmailsUserGroup` to a Craft user group UID to send alerts to every user in that group.

```php
'alertEmails' => [
    ['email' => 'admin@site.com'],
    ['email' => '$FORMIE_ALERT_EMAIL'],
],
'alertEmailsUserGroup' => 'a1b2c3d4-e5f6-7890-abcd-ef1234567890',
```

## Theme Configuration
Supply a nested array for the configuration forms and fields should use when rendering.

```php
'themeConfig' => [
    'form' => [
        'attributes' => [
            'class' => 'contact-form',
        ],
    ],
    'field' => [
        'attributes' => [
            'class' => 'contact-form-field',
        ],
    ],
],
```

Continue reading [Theme Config](/theming/theme-config) for more.

## Rich Text Configuration

Formie uses rich-text fields for several form, notification, and field settings. You can control the toolbar buttons and visible rows for those fields by adding a `rich-text.json` file to a `formie` folder in your `/config` directory.

```json
{
    "forms": {
        "errorMessage": {
            "buttons": ["bold"],
            "rows": 3
        }
    }
}
```

This changes the `forms.errorMessage` rich-text field so it only shows the Bold button and uses three rows.

The default rich-text config is:

```json
{
    "forms": {
        "successMessage": {
            "buttons": ["bold", "italic", "variableTag"],
            "rows": 3
        },
        "errorMessage": {
            "buttons": ["bold", "italic"],
            "rows": 3
        },
        "requireUserMessage": {
            "buttons": ["bold", "italic"],
            "rows": 3
        },
        "scheduleFormPendingMessage": {
            "buttons": ["bold", "italic"],
            "rows": 3
        },
        "scheduleFormExpiredMessage": {
            "buttons": ["bold", "italic"],
            "rows": 3
        },
        "limitSubmissionsMessage": {
            "buttons": ["bold", "italic"],
            "rows": 3
        },
        "limitSubmissionsIpAddressMessage": {
            "buttons": ["bold", "italic"],
            "rows": 3
        }
    },
    "fields": {
        "agree": {
            "buttons": ["bold", "italic", "link"],
            "rows": 3
        },
        "instructions": {
            "buttons": ["bold", "italic", "link"],
            "rows": 4
        },
        "builderNote": {
            "buttons": ["bold", "italic", "link"],
            "rows": 3
        },
        "question": {
            "buttons": ["bold", "italic", "link", "unordered-list", "ordered-list"],
            "rows": 4
        },
        "content": {
            "buttons": ["bold", "italic", "underline", "link", "unordered-list", "ordered-list", "h2", "h3", "paragraph"],
            "rows": 8
        },
        "calculations": {
            "buttons": ["variableTag"],
            "rows": 3
        }
    },
    "notifications": {
        "content": {
            "buttons": ["bold", "italic", "variableTag"]
        }
    }
}
```

### Available Buttons

As shown above, your config can provide an array of button names to include in the rich-text field interface.

Button | Description
--- | ---
`bold` | Allows text to be bold.
`italic` | Allows text to be italic.
`underline` | Allows text to be underlined.
`strikethrough` | Allows text to have a strikethrough.
`h1`–`h6` | Applies the corresponding heading level.
`paragraph` | Allows Paragraph formatting.
`blockquote` | Allows blockquote formatting.
`ordered-list` | Allows ordered lists.
`unordered-list` | Allows unordered lists.
`code` | Allows inline code formatting.
`code-block` | Allows code-block formatting.
`subscript` | Applies subscript formatting.
`superscript` | Applies superscript formatting.
`small-caps` | Applies small caps through TipTap's TextStyle mark.
`highlight` | Highlights text.
`hr` | Inserts a horizontal rule.
`line-break` | Inserts a hard line break.
`link` | Allows links.
`table` | Inserts a table.
`align-left` | Allows left alignment.
`align-center` | Allows center alignment.
`align-right` | Allows right alignment.
`align-justify` | Allows justified alignment.
`clear-format` | Clears formatting.
`undo` | Undoes the latest change.
`redo` | Redoes the latest undone change.
`font-family` | Opens the font-family TextStyle menu.
`font-size` | Opens the font-size TextStyle menu.
`text-color` | Opens text and background color TextStyle menus.
`line-height` | Opens the line-height TextStyle menu.
`variableTag` | Allows variable tags where the field supports them.

```json
{
    "buttons": ["bold", "italic", "link", "variableTag"],
    "rows": 4
}
```

The `fields.content` key controls the **Rich Text** cosmetic field toolbar and height.

The `fields.builderNote` key controls the **Editor Note** rich-text field on the field editor **Advanced** tab.

### Text Styles

Font family, font size, text color, background color, line height, and small caps are built into Formie's rich-text schema. They are opt-in toolbar controls, so adding them does not change existing Formie toolbars:

```json
{
    "fields": {
        "content": {
            "buttons": [
                "font-family",
                "font-size",
                "bold",
                "italic",
                "small-caps",
                "text-color",
                "line-height",
                "link"
            ],
            "textStyleOptions": {
                "fontFamilies": [
                    { "label": "Default font", "value": null },
                    { "label": "Brand Sans", "value": "Brand Sans, sans-serif" },
                    { "label": "Georgia", "value": "Georgia, serif" }
                ],
                "fontSizes": [
                    { "label": "Default", "value": null },
                    { "label": "Small", "value": "14px" },
                    { "label": "Body", "value": "16px" },
                    { "label": "Large", "value": "24px" }
                ]
            }
        }
    }
}
```

Omit `textStyleOptions` to use Plugin Kit's default choices. Any option family you provide replaces that family of defaults for the configured Formie field.

### Extending the Rich-text Editor

Formie does not register project-specific TipTap nodes, marks, or extensions by default, but modules and plugins can register them before the form builder mounts. For a complete Formie example—including matching PHP and JavaScript extensions, a toolbar control, and asset loading—see [TipTap Extensions](/developers/tiptap-extensions).

## HTML Editor Configuration

HTML cosmetic fields use a syntax-highlighted code editor in the form builder. You can control editor height and behaviour by adding an `html.json` file to a `formie` folder in your `/config` directory.

```json
{
    "fields": {
        "html": {
            "rows": 16,
            "tabSize": 4,
            "lineNumbers": true,
            "language": "html"
        }
    }
}
```

### Available Settings

Setting | Description
--- | ---
`rows` | Minimum visible editor rows.
`tabSize` | Number of spaces inserted when pressing Tab.
`lineNumbers` | Whether to show a line number gutter.
`language` | Code editor language mode. Currently supports `html` or `text`.
