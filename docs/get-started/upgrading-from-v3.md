# Upgrading from v3

Formie 4 enables compatibility mode by default. Work through this guide in three stages:

1. [Breaking Changes](#breaking-changes): fix affected code or configuration before upgrading, even with compatibility mode enabled.
2. [Before Disabling Compatibility Mode](#before-disabling-compatibility-mode): keep compatibility mode enabled until you have replaced these usages.
3. [Deprecated Changes](#deprecated-changes): these APIs and configuration aliases still work with compatibility mode off. Update them as you maintain your project.

The [Behaviour Changes](#behaviour-changes) section covers automatic migrations and other differences to be aware of.

## Breaking Changes

These changes are required **only if your project uses the affected API or depends on the old behaviour**. Compatibility mode does not restore that behaviour. Most sections concern custom templates, modules, integrations or submission clients; they are not a checklist of edits for every site.

- **Custom fields and integrations:** update [field UI/templates](#custom-fields), [parent fields](#custom-parent-fields), [field traversal](#field-and-row-traversal), [integration settings](#custom-integrations) and [browser modules](#browser-module-declarations).
- **Custom frontend code:** review [JavaScript event behaviour](#javascript-event-behaviour), [validators](#custom-front-end-validation), [GraphQL queries](#graphql), [submission clients and uploads](#continuity-and-upload-upgrade-actions), and [CSS selectors](#default-theme-classes).
- **Templates and configuration:** review [removed template hooks](#template-hooks), [draft contexts replacing `sessionKey`](#scoping-in-progress-submissions), [field values](#field-value-contracts), [references](#references-and-variable-picker), [Twig in saved settings](#twig-expressions-in-references), [redirects and overrides](#completion-and-setting-overrides), [plugin translations](#translation-strings) and [form content translations](#form-content-translations).
- **Custom PHP and SQL:** update [submission hooks](#submission-workflow), [payment providers](#payment-and-subscription-boundary) and [literal status-table references](#submission-status-database-table).
- **Spam protection and conditions:** configure [spam protection per installation](#local-spam-protection-settings), replace references to [removed captcha types](#removed-legacy-captchas) and test [conditions and validation](#conditions-and-validation) that depend on changed comparisons.

### Custom Fields

#### Field Preview

Custom field previews must use schema instead of an HTML template.

::: code-group
```php [Formie 3]
public function getPreviewInputHtml(): string
{
    return Craft::$app->getView()->renderTemplate('my-module/my-field/preview', [
        'field' => $this,
    ]);
}
```

```php [Formie 4]
use verbb\formie\helpers\SchemaHelper;

public function defineFormBuilderPreviewSchema(): array
{
    return [
        SchemaHelper::previewInput(),
    ];
}
```
:::

#### Custom Input Rendering

Formie 4 no longer calls `getFrontEndInputHtml()`. Replace the override with a template path and template variables:

::: code-group
```php [Formie 3]
use craft\helpers\Template;
use verbb\formie\elements\Form;
use Twig\Markup;

public function getFrontEndInputHtml(Form $form, mixed $value, array $renderOptions = []): Markup
{
    $variables = $this->getFrontEndInputOptions($form, $value, $renderOptions);
    $variables['placeholder'] = $this->placeholder;

    return Template::raw($form->renderTemplate('my-module/my-field/input', $variables));
}
```

```php [Formie 4]
use verbb\formie\elements\Form;

public static function getInputTemplatePath(): string
{
    return 'my-module/my-field/input';
}

public function getInputTemplateVariables(Form $form, mixed $value): array
{
    $variables = parent::getInputTemplateVariables($form, $value);
    $variables['placeholder'] = $this->placeholder;

    return $variables;
}
```
:::

For rendering that cannot use a template, override `renderInput(Form $form, mixed $value)`; see [Custom Field Templates](/developers/custom-field/overview#templates). Existing template-path aliases can be updated [later](#field-templates).

#### Custom Field Tags

If your custom field overrides `defineHtmlTag()` for a tag already supplied by its base field, move that override to `defineSlotTag()`. The new tag takes precedence even with compatibility mode enabled. Also replace any `parent::defineHtmlTag()` calls: that parent method no longer exists.

The [compatibility fallback](#theme-config) only supports legacy tags for which the new renderer returns no tag. Use the following pattern when updating an override:

::: code-group
```php [Formie 3]
public function defineHtmlTag(string $key, array $context = []): ?HtmlTag
{
    if ($key === 'fieldInput') {
        return new HtmlTag('input', [
            'class' => ['fui-input'],
        ]);
    }

    return parent::defineHtmlTag($key, $context);
}
```

```php [Formie 4]
use verbb\formie\models\SlotTag;
use verbb\formie\theme\context\RenderContext;

protected function defineSlotTag(string $key, RenderContext $context): ?SlotTag
{
    if ($key === 'fieldInput') {
        return SlotTag::make('input')
            ->core([
                'type' => 'text',
                'name' => $this->getHtmlName(),
                'data-formie-input' => true,
            ])
            ->theme([
                'class' => ['formie-input'],
            ]);
    }

    return parent::defineSlotTag($key, $context);
}
```
:::

#### Field Value Hooks

`EVENT_MODIFY_VALUE_FOR_VARIABLE` and `EVENT_MODIFY_VALUE_FOR_VARIABLE_RAW` have been removed. For values inserted into text, such as a notification subject:

::: code-group
```php [Formie 3]
use verbb\formie\base\Field;
use verbb\formie\events\ModifyFieldEmailValueEvent;
use yii\base\Event;

Event::on(Field::class, Field::EVENT_MODIFY_VALUE_FOR_VARIABLE_RAW, function(ModifyFieldEmailValueEvent $event) {
    if ($event->field->handle === 'referenceCode') {
        $event->value = strtoupper((string)$event->value);
    }
});
```

```php [Formie 4]
use verbb\formie\base\Field;
use verbb\formie\events\ModifyFieldValueEvent;
use yii\base\Event;

Event::on(Field::class, Field::EVENT_MODIFY_VALUE_FOR_REFERENCE, function(ModifyFieldValueEvent $event) {
    if ($event->field->handle === 'referenceCode') {
        $event->value = strtoupper((string)$event->value);
    }
});
```
:::

For a field's value in an all-fields notification summary, use `EVENT_MODIFY_VALUE_FOR_REFERENCE_BLOCK` with `ModifyFieldEmailValueEvent` instead. See [Field Events](/developers/events/field-events) for the event reference.

If your `EVENT_MODIFY_VALUE_AS_STRING` listener also changed variable output, move that part to the reference event above; variable output no longer triggers the string event.

Replace hard-coded event names with the current constants:

Formie 3 | Formie 4
--- | ---
`'modifyValueAsJson'` | `Field::EVENT_MODIFY_VALUE_AS_DATA`
`'modifyValueForEmail'` | `Field::EVENT_MODIFY_VALUE_FOR_REFERENCE_BLOCK`

Before disabling compatibility mode, update any old [field schema methods](#field-schema-methods). Other [field template](#field-templates) and [value method](#field-values) renames can wait until later.

### Custom Parent Fields

Update custom nested field bases to the Formie 4 classes:

| Formie 3 | Formie 4 |
| --- | --- |
| `NestedField` | `ParentField` (shared parent behaviour) |
| `SingleNestedField` with editable child fields | `ContainerParentField` |
| `SubField` with intrinsic parts, such as Name | `FixedParentField` |
| `MultiNestedField` | `RepeatableParentField` |

See [Custom Field](/developers/custom-field/overview) for child definitions, storage and rendering.

<span id="field-extensions-and-portable-forms"></span>

### Field and Row Traversal

Update templates that pass boolean traversal flags:

Formie 3 | Formie 4
--- | ---
`row.getFields(false)` | `row.getEnabledFields()`
`page.getRows(false)` | `page.getEnabledRows()`

Use `getFieldsRecursively()` for recursive traversal and `field.getFields(rowKey)` for a repeater row.

### Custom Integrations

#### Form Integration Settings

Custom integrations that add controls to a form's **Integrations** tab must replace their Twig/Vue/HTML settings UI with `defineFormSettingsSchema()`.

::: code-group
```php [Formie 3]
public function getFormSettingsHtml($form): string
{
    $variables = $this->getFormSettingsHtmlVariables($form);

    return Craft::$app->getView()->renderTemplate('my-module/integration/form-settings', $variables);
}
```

```php [Formie 4]
use verbb\formie\attributes\FormIntegrationSetting;
use verbb\formie\base\FormInterface;
use verbb\formie\helpers\SchemaHelper;

#[FormIntegrationSetting]
public ?string $endpointUrl = null;

protected function defineFormSettingsSchema(FormInterface $form): array
{
    $schema = parent::defineFormSettingsSchema($form);

    $schema[] = SchemaHelper::textField([
        'label' => Craft::t('formie', 'Endpoint URL'),
        'instructions' => Craft::t('formie', 'Enter the URL this integration should send submissions to.'),
        'name' => 'endpointUrl',
        'required' => true,
    ]);

    return $schema;
}
```
:::

Always start with `parent::defineFormSettingsSchema($form)` unless you have a specific reason not to. The parent schema includes the standard Enabled setting.

Formie 4 only saves and populates form-level integration attributes annotated with `#[FormIntegrationSetting]`. Annotate every existing property used by your form schema. Unannotated properties will not be saved as form settings; keep credentials and other global settings on the integration.

#### Custom Integration Endpoints

If your integration sends submissions to a URL configured on each form, update its delivery call. These examples use the `endpointUrl` setting above and your existing `$submission` and `$payload` variables.

::: code-group
```php [Formie 3]
$response = $this->deliverPayload($submission, $this->endpointUrl, $payload);
```

```php [Formie 4]
$response = $this->deliverPayloadToPublicEndpoint($submission, $this->endpointUrl, $payload);
```
:::

If your integration uses `request()` directly, change that call instead:

::: code-group
```php [Formie 3]
$response = $this->request('POST', $this->endpointUrl, [
    'json' => $payload,
]);
```

```php [Formie 4]
$response = $this->requestPublicEndpoint('POST', $this->endpointUrl, [
    'json' => $payload,
]);
```
:::

Keep using `request()` and `deliverPayload()` for the integration provider's fixed API endpoints. See [Custom Integrations](/developers/custom-integration/overview#form-settings-schema) for form-configured URL requirements.

#### Captchas and Address Providers

Custom captchas and address providers must replace `getFrontEndJsVariables()` with `getBrowserModule()` and register their JavaScript in the application bundle.

::: code-group
```php [Formie 3]
public function getFrontEndJsVariables(Form $form, $page = null)
{
    return [
        'src' => $src,
        'onload' => 'new MyCaptcha();',
    ];
}
```

```php [Formie 4]
use verbb\formie\models\BrowserModule;
use verbb\formie\models\BrowserModuleContext;

public function getBrowserModule(BrowserModuleContext $context): ?BrowserModule
{
    return new BrowserModule([
        'moduleId' => 'example:my-captcha',
        'surfaces' => [BrowserModule::SURFACE_SERVER_RENDERED],
        'config' => [
            'siteKey' => $this->siteKey,
        ],
    ]);
}
```
:::

See [Captcha Integration](/developers/custom-integration/captcha-integration) and [Address Provider Integration](/developers/custom-integration/address-provider-integration) for the fuller flow.

#### Captcha GraphQL Data

GraphQL no longer invokes `getGqlVariables()`. Update custom captchas to the [Captcha Integration](/developers/custom-integration/captcha-integration) contract.

The [integration config](#integration-config) and [method-name](#integration-method-names) aliases remain available with compatibility mode off; update those when maintaining your integration.

### Browser Module Declarations

Formie 4 no longer loads JavaScript from the `src` URL returned by `getFrontEndJsModules()`. Adapt your JavaScript to the browser module API and register it in your application bundle before mounting the form.

You can keep the existing PHP declaration during this step. For example, a field returning `'module' => 'MyRating'` from `getFrontEndJsModules()` needs JavaScript registered as `legacy:my-rating`.

In your Twig template, disable automatic initialisation so your bundle can register the module first:

```twig
{{ craft.formie.renderForm(form, { initJs: false }) }}
```

In your application bundle, register the field's behaviour before mounting the form. This example assumes your custom field template contains a range input and an `<output>` element inside Formie's standard field wrapper:

```js
import { createFormieClient, formie } from '@verbb/formie-browser';

const client = createFormieClient();

client.registerModule({
  moduleId: 'legacy:my-rating',
  version: 2,
  surfaces: ['server-rendered'],
  kind: 'field',
  match: ({ target }) => Boolean(target.querySelector('input[type="range"]')),
  async setup({ target }) {
    const input = target.querySelector('input[type="range"]');
    const output = target.querySelector('output');
    const update = () => { output.textContent = input.value; };

    input.addEventListener('input', update);
    update();

    return { destroy: () => input.removeEventListener('input', update) };
  },
});

await formie({ element: '[data-formie-form]', client });
```

You can update the [PHP declaration](#browser-module-php-declarations) later. See [Build a Custom Module](https://docs.verbb.io/formie/browser/modules/build-a-custom-module) for more on field markup, configuration and module registration.

### JavaScript Event Behaviour

Most existing event listeners continue to work with compatibility mode enabled. See [Front-End JavaScript Events](#front-end-javascript-events) below for the full before-and-after examples and event-name mappings. Only these exceptions need attention before upgrading:

- `onFormieLoaded` and `onFormieInit` now fire when each form mounts. Update code that assumes a single page-wide initialisation event or relies on the old JavaScript instance API.
- Legacy submission and validation events do not forward `preventDefault()` to the new workflow. Update listeners that use these events to stop processing.
- `onFormieThemeReady` no longer fires. Use `formie:validator:ready`; see the [custom validation example](#custom-front-end-validation) below.

Other supported event names can be updated later, before disabling compatibility mode.

### Custom Front-End Validation

Update custom validators registered through `onFormieThemeReady` to use `formie:validator:ready`. The browser bridge does not restore `onFormieThemeReady`. Test both valid and invalid input after updating.

::: code-group
```js [Formie 3]
const form = document.querySelector('#formie-form');

form.addEventListener('onFormieThemeReady', (event) => {
  event.detail.addValidator('businessEmail', ({ input }) => {
    return !input.value.endsWith('@example.com');
  }, () => {
    return 'Please use your business email address.';
  });
});
```

```js [Formie 4]
const form = document.querySelector('#formie-form');

form?.addEventListener('formie:validator:ready', (event) => {
  const { validator } = event.detail;

  validator.addValidator(
    'businessEmail',
    ({ input }) => !input.value.endsWith('@example.com'),
    () => 'Please use your business email address.'
  );
});
```
:::

Learn more in [Frontend Assets](/frontend/frontend-assets).

### GraphQL

#### Loading Form HTML

If you were loading rendered HTML over GraphQL, switch from the old form query to the dedicated HTML query.

::: code-group
```graphql [Formie 3]
query FormHtml($handle: String!) {
  formieForm(handle: $handle) {
    templateHtml
  }
}
```

```graphql [Formie 4]
query FormHtml($handle: String!, $input: ServerRenderPayloadInput) {
  formieHtmlForm(handle: $handle, input: $input) {
    html
  }
}
```
:::

#### Decimal Query Variables

Number fields and numeric Table cells now use `FormieDecimal` and return decimal strings. Update declared variables and send decimal values as strings to preserve precision.

Formie 3 | Formie 4
--- | ---
`$amount: Number` | `$amount: FormieDecimal`

#### Field Conditions in GraphQL

Formie 3 conditions named the field they depend on by its handle, such as `{field:optionsRadio}`. Formie 4 uses the field’s reference, such as `{field:93b12f9a-725f-4986-a115-ad90520555d8}`, which is neither its `uid` nor its `handle`. Query `reference` on each field and match condition tokens against it. See [Matching Conditions to Fields](/graphql/graphql-form-reference#matching-conditions-to-fields).

#### Integration Settings in GraphQL

Form integration settings returned through GraphQL contain only values needed by the browser. Make, n8n and Web Request destination URLs are server-side settings and are not returned. Custom clients should keep those destinations on the server rather than reading them from form queries.

#### Custom GraphQL Submission Clients

Custom submission clients must also update their [tokens and version handling](#continuity-and-upload-upgrade-actions). See [Rendering Forms](/graphql/rendering-forms) and [Create Submissions](/graphql/create-submissions) for complete requests. The [page-setting renames](#graphql-page-settings) remain covered by compatibility mode.

`save_<handle>_Submission` and `saveSubmission` still submit a form as they did in Formie 3, and `isNewSubmission` is accepted but ignored, because editing a completed submission no longer sends notifications again. Check these if you use them:

- **Editing:** send the submission's current `stateVersion` as `expectedVersion`.
- **Captchas:** a form with a captcha, including a multi-page form, needs its token in the mutation.
- **Browser requests from another domain:** add the origin to [`allowedOrigins`](/get-started/configuration#allowedorigins).
- **Public schemas:** these can only create completed submissions. Editing by ID and saving drafts need a private schema with an access token, and a form with a Payment field needs [`submitFormieClientForm`](/graphql/headless-payments). See [Public Schemas](/graphql/create-submissions#public-schemas).
- **IP settings:** with a private token, Formie doesn't record an IP or apply per-IP limits, because the request comes from your server.

### Submission Workflow

If your module uses `onBeforeSubmission()`, `onAfterSubmission()` or the old before/after submission events, update it before upgrading. Formie 4 no longer calls these hooks, and compatibility mode does not restore them. Choose the replacement according to what your code does.

#### Checking or Changing Values Before Saving

For checks previously run in `beforeSubmission` or `beforeIncompleteSubmission`, move the check into a **workflow task**: a PHP class whose `execute()` method lets processing continue or stops it with an error.

For example, this task checks an order reference and shows a validation error when it is invalid:

```php
use verbb\formie\enums\SubmissionOutcomeType;
use verbb\formie\workflow\WorkflowContext;
use verbb\formie\workflow\tasks\TaskInterface;
use verbb\formie\workflow\tasks\TaskResult;

class CheckOrderTask implements TaskInterface
{
    public function execute(WorkflowContext $context): TaskResult
    {
        if ($context->command->form->handle !== 'orders') {
            return TaskResult::continue();
        }

        $submission = $context->command->submission;
        $reference = (string)$submission->getFieldValue('orderReference');

        if ($reference !== '' && !str_starts_with($reference, 'ORD-')) {
            $submission->addError('field:orderReference', 'Enter a reference beginning with ORD-.');

            return TaskResult::stop($context->result(SubmissionOutcomeType::VALIDATION_FAILED));
        }

        return TaskResult::continue();
    }
}
```

Replace the form handle, field handle and check with your own. Register the task in your Craft module using the [task registration example](/guides/submissions-workflows/adding-a-custom-workflow-task-from-scratch#register-the-task). That places it after Formie's field validation and before saving, so a failed check cannot save the submission or send notifications.

If your old hook changed field values, place that task **before** field validation so Formie validates the changed values. The same guide shows [how to choose a position](/guides/submissions-workflows/adding-a-custom-workflow-task-from-scratch#choose-a-position).

#### Running Code After a Page or Form Submit

If you used `afterSubmission` or `afterIncompleteSubmission`, choose when your code should run:

- **When the form becomes complete:** use `Submission::EVENT_AFTER_COMPLETE`. This does not fire for intermediate pages or later edits to an already complete submission.
- **After a successful Next-page submission:** use `SubmissionWorkflow::EVENT_AFTER_PAGE_ADVANCE`. This does not fire for Back navigation, saved drafts or final completion.

For example, replace a listener that runs after a successful final submission with:

```php
use verbb\formie\elements\Submission;
use verbb\formie\events\SubmissionCompleteEvent;
use yii\base\Event;

Event::on(Submission::class, Submission::EVENT_AFTER_COMPLETE, function(SubmissionCompleteEvent $event) {
    $submission = $event->submission;

    // Move your successful-submit code here.
});
```

These events run after saving and before notifications and integrations. They do not report failed attempts. See [Run Custom Code on Page Submit or Form Submit](/guides/submissions-workflows/run-custom-code-on-page-submit-or-form-submit) for both listener examples, or [workflow events](/developers/events/submission-events#submission-workflow-events) if your code observes another point in processing.

<span id="spam-checks-and-direct-saves"></span>

#### Custom Spam Checks

Move custom checks from `spamChecks()`, `beforeSpamCheck` or `afterSpamCheck` into a task in the Screen stage, before or after Formie's `screen.evaluateSpam` task. Use the same [task registration pattern](/guides/submissions-workflows/adding-a-custom-workflow-task-from-scratch#choose-a-position); [Screen stage](/developers/submission-workflow#screen) explains where custom spam checks belong. Test custom checks with invalid input, page changes and a completed submission.

#### Programmatic Submissions

Direct element saves persist data but do not run the submission workflow or automatically dispatch notifications and integrations. Code that submits a form programmatically must use [SubmissionProcessor](/developers/submission-workflow). Existing notification and integration forwarding methods are covered under [Custom Integration Dispatch](#custom-integration-dispatch).

Next, review the [notification and integration event changes](#php-events) before disabling compatibility mode.

### Local Spam Protection Settings

Spam settings and provider credentials migrate automatically into local database storage. The upgrade preserves each installation’s effective values, enabled state and credential references, including settings previously managed through project config. Authorised clients can edit them directly in **Spam Protection** with admin changes disabled. The old **Settings → Spam** and **Settings → Captchas** URLs redirect there.

Spam rules and provider credentials are not exported to or updated by project config. Configure each installation separately; a database copy still carries these settings. Existing `formie.captchaProviders` and `formie.spamSettings` entries are ignored. The upgrade also reads the `saveSpam`, `spamLimit`, `spamEmailNotifications`, `spamBehaviour`, `spamKeywords`, `spamBehaviourMessage` and `captchas` settings from `config/formie.php` to seed this storage. After that, these settings have no effect, so remove them from your config file. Rebuilding project config removes those obsolete entries. Upgrade all installations before deploying that removal, because older versions can interpret it as an instruction to clear settings. See [Setting Up Production](/forms/spam-protection#setting-up-production).

### Removed Legacy Captchas

Remove references to these captcha types or handles from custom PHP and GraphQL requests. Their replacements are built-in [submission guards](/forms/spam-protection#submission-guards):

Formie 3 | Formie 4
--- | ---
**Honeypot** captcha | **Honeypot** submission guard
**JavaScript** captcha | **Minimum submit time** submission guard
**Duplicate** captcha | **Replay protection** submission guard

Built-in configuration is [migrated automatically](#spam-protection). Use [Submission Workflow](/developers/submission-workflow#screen) for custom server-side checks. Custom clients must still follow the [submission token and version requirements](#continuity-and-upload-upgrade-actions).

### Removed Integration Providers

Formie 4 no longer includes **Sendinblue**, **Klaviyo (Legacy)**, **HubSpot (Legacy)**, **Autopilot** or **Algolia Places**. An integration using one of these, or a provider from a custom module that hasn't been updated, shows as **Missing Integration**. If a form still has it turned on, Formie writes a warning to `storage/logs/formie-*.log` for each submission, and nothing is sent to that provider. Set up the current provider instead, such as **Brevo**, **Klaviyo**, **HubSpot** or **Ortto**, and map the form again, or turn the integration off on the form.

### Translation Strings

Update custom text-limit counter translations and browser translation event listeners before upgrading. These are separate from [form content translations](#form-content-translations).

Supported [validation-message keys](#validation-message-translations) can wait until compatibility mode is disabled. One exception is `{attribute} must select between {min} and {max}.`: if you overrode that combined key, replace it with the separate [minimum and maximum option messages](#front-end-validation-placeholders).

#### Text Limit Counter Copy

Text-limit counters no longer use `{startTag}` / `{endTag}` HTML placeholders in translation strings. The count is rendered in markup; the translation covers the suffix only.

Remove overrides for these **removed** source keys:

- `{startTag}{num}{endTag} character left`
- `{startTag}{num}{endTag} characters left`
- `{startTag}{num}{endTag} word left`
- `{startTag}{num}{endTag} words left`
- `{num} characters left` (legacy)
- `{num} words left` (legacy)

Replace them with Craft plural syntax. Counters use three states depending on field content:

State | When | Example suffix
--- | --- | ---
Allowed | Field is empty | `100 characters allowed`
Left | Under the limit | `42 characters left`
Over | Over the limit | `5 characters over limit`

Use these six source keys in your translation file. For example, in `translations/de/formie.php`:

```php
// translations/de/formie.php
return [
    '{count, plural, one{character allowed} other{characters allowed}}' => '{count, plural, one{Zeichen erlaubt} other{Zeichen erlaubt}}',
    '{count, plural, one{character left} other{characters left}}' => '{count, plural, one{Zeichen übrig} other{Zeichen übrig}}',
    '{count, plural, one{character over limit} other{characters over limit}}' => '{count, plural, one{Zeichen über dem Limit} other{Zeichen über dem Limit}}',
    '{count, plural, one{word allowed} other{words allowed}}' => '{count, plural, one{Wort erlaubt} other{Wörter erlaubt}}',
    '{count, plural, one{word left} other{words left}}' => '{count, plural, one{Wort übrig} other{Wörter übrig}}',
    '{count, plural, one{word over limit} other{words over limit}}' => '{count, plural, one{Wort über dem Limit} other{Wörter über dem Limit}}',
];
```

On the front end, pass `{ count }` when translating these strings. Formie’s browser `t()` helper resolves Craft-style plural branches when the form renders.

#### Browser Translation Event

Update custom browser translation listeners:

Formie 3 | Formie 4
--- | ---
`Rendering::EVENT_MODIFY_FRONT_END_JS_TRANSLATIONS` | `Rendering::EVENT_MODIFY_BROWSER_JS_TRANSLATIONS`

### Form Content Translations

Formie no longer passes user-authored form copy through the `formie` translation category at render time. Labels, placeholders, messages, and option labels come from the database (with [site overrides](/forms/multi-site#content-translation) on multi-site projects).

#### Audit Your Translation Files

Review `translations/*/formie.php` and remove keys that match **form builder content**, for example:

```php
// Remove — migrate to CP site overrides or edit the form directly
'Your name' => 'Votre nom',
'Contact us' => 'Contactez-nous',
'Please enter your email' => 'Veuillez saisir votre e-mail',
```

Keep keys that match **Formie-owned English source strings**, for example:

```php
// Keep
'{label} cannot be blank.' => '…',
'(optional)' => '…',
'Drop files here or browse to upload.' => '…',
```

The same applies to user field labels stored in `translations/*/site.php`. Prefer editing the form or using CP site overrides instead.

#### Migration Paths

For labels, placeholders and messages previously translated through locale files, select the destination site in the form builder and enter its site overrides. This also supports two sites with the same language but different copy.

Keep plugin validation translations in `formie.php`. For a message specific to one field, use its **Validation** tab (`validationMessages.*`). See [Content Translation](/forms/multi-site#content-translation) for the site-override controls.

#### Single-Site Projects

Edit the form in the control panel. You do not need translation file entries for field labels.

Learn more in [Static Translations](/forms/static-translations).

<span id="theme-attributes"></span>

### Default Theme Classes

Formie 4’s default theme uses the `formie` CSS class prefix, `--formie-` CSS variables and new markup. If your site styles Formie 3’s `.fui-` classes or sets its `--fui-` variables, update those selectors and variables before deploying. Compatibility mode doesn’t change front-end markup, classes or CSS variables by itself, so styles written for Formie 3 no longer apply to a Formie 4 form. To keep most of them working while you update them, turn on the [`legacyThemeClasses`](#keeping-formie-3-styles-while-you-update) setting.

How much you need to change depends on how you styled Formie 3. If you load Formie’s CSS and only changed a few variables, such as the primary colour, rename them using the [CSS variable mapping](#css-variables). If you wrote your own stylesheet against Formie’s markup, read [Form Markup](#form-markup) and [Field Markup](#field-markup) to see how the structure has changed, then update your selectors with the [class mapping](#class-mapping). In either case, check each form with validation errors showing, on every page, and with any Group, Repeater and Table fields it uses.

The [`useCssLayers`](/get-started/configuration#usecsslayers) setting defaults to `false`, preserving unlayered styling when upgrading. Early Formie 4 releases always used layers regardless of this setting. If you customised a site around that behaviour, explicitly set `useCssLayers` to `true` to retain it. This setting also applies to dynamically loaded field styles.

If you use the Formie 3 [Tailwind](https://github.com/verbb/formie-theme-configs/blob/formie-3/tailwind/index.html) or [Bootstrap](https://github.com/verbb/formie-theme-configs/blob/formie-3/bootstrap/index.html) theme examples, use the corresponding Formie 4 [Tailwind](https://github.com/verbb/formie-theme-configs/blob/formie-4/tailwind/index.html) or [Bootstrap](https://github.com/verbb/formie-theme-configs/blob/formie-4/bootstrap/index.html) example as your starting point and carry over your customisations. These examples include the theme configuration changes below, as well as the updated classes.

#### Keeping Formie 3 Styles While You Update

If you have several sites to upgrade, or a large stylesheet written against Formie 3’s markup, turn on the `legacyThemeClasses` setting to keep most of those styles working while you update them. It only takes effect while `compatibilityMode` is on. Clear any cached form HTML after changing it.

```php
// config/formie.php
return [
    'legacyThemeClasses' => true,
];
```

With the setting on, front-end forms carry Formie 3’s classes next to Formie 4’s, following the [class mapping](#class-mapping). A Single-Line Text field’s wrapper has `fui-field fui-type-single-line-text fui-label-above-input` as well as `formie-field`, its input has `fui-input` as well as `formie-input`, and the submit button has `fui-btn fui-submit`. Fields also get Formie 3’s `data-field-handle` and `data-field-type` attributes, and rows get `data-fui-field-count`. Formie’s JavaScript adds Formie 3’s state classes along with its own, so `fui-error`, `fui-error-message`, `fui-tab-active`, `fui-page-hidden` and `fui-alert-error` still appear after validation or a page change.

Formie also loads a stylesheet after its theme stylesheet that maps Formie 3’s `--fui-` variables onto Formie 4’s, following the [CSS variable mapping](#css-variables). Overrides such as `:root { --fui-primary-color: #0f766e; }` or `.fui-submit { --fui-submit-btn-bg-color: #dc3545; }` keep working. A component’s variable only changes that component, so `--fui-input-border-radius` rounds inputs without changing buttons. With no `--fui-` variables set, the stylesheet doesn’t change how a form looks.

The classes follow your theme configuration. `resetClass` removes them along with Formie 4’s classes, and the `none` theme leaves out the classes, the attributes and the stylesheet. They’re never added in the control panel.

Some Formie 3 styles still need updating with the setting on:

- Child (`>`) and sibling (`+`, `~`) selectors that rely on Formie 3’s nesting, such as `.fui-field > .fui-errors`, `.fui-btn-wrapper > .fui-btn` or `.fui-input-wrapper > .fui-checkbox`. Formie 4 has extra wrappers between these elements. Selectors with a space between classes, such as `.fui-field .fui-errors`, still match.
- Variables with no Formie 4 equivalent in the [CSS variable mapping](#css-variables), and variables that hold several values, such as `--fui-btn-padding: 0.5rem 1.25rem`. These are `--fui-btn-padding`, `--fui-btn-margin`, `--fui-btn-container-margin`, `--fui-btn-container-padding`, `--fui-input-padding`, `--fui-input-border`, `--fui-tab-padding` and `--fui-check-label-border`.
- Attributes that Formie 3’s JavaScript toggled, such as `data-fui-page-hidden` and `data-conditionally-hidden`, and the markup inside JavaScript widgets, such as the phone country list and the date picker.
- Formie 3’s own design. Formie 4’s theme stylesheet still loads, so a site that relied on Formie 3’s theme gets Formie 4’s design with its own overrides on top.

While the setting is on, set Formie 4 variables on `.formie-form` or on the element itself. A Formie 4 variable set on a wrapper in between, such as `--formie-button-font-size` on `.formie-page-buttons`, doesn’t reach the component, because the stylesheet sets it again there.

The extra classes and attributes add to the size of each form’s HTML. Once your styles use Formie 4’s classes and variables, turn the setting off.

#### Form Markup

Formie 3 wrapped the form in a `.fui-i` element and placed a `.fui-form-container` inside the `<form>`. Formie 4 has no outer wrapper, so `<form class="formie-form">` is the outermost element Formie renders. Inside it, the form is divided into regions for its header, messages, navigation, pages and footer, and each page has its own header, body and footer.

This two-page form has a title, a progress bar and page tabs. Both versions are shortened to show the structure:

::: code-group
```html [Formie 3]
<div class="fui-i">
    <form class="fui-form fui-labels-above-input fui-progress-start" data-fui-form="…">
        <div class="fui-form-container">
            <h2 class="fui-title">Enrolment Form</h2>

            <div class="fui-progress-container">
                <div class="fui-progress">
                    <div class="fui-progress-bar">
                        <span class="fui-progress-value">50%</span>
                    </div>
                </div>
            </div>

            <div class="fui-tabs">
                <div class="fui-tab fui-tab-active"><a href="…">Child Details</a></div>
                <div class="fui-tab"><a href="…">Parent Details</a></div>
            </div>

            <div class="fui-page" data-fui-page>
                <div class="fui-page-container">
                    <div class="fui-row fui-page-row" data-fui-field-count="1">
                        <div class="fui-field …">…</div>
                    </div>
                </div>

                <div class="fui-btn-wrapper fui-btn-right">
                    <button class="fui-btn fui-submit fui-next">Next Page</button>
                </div>
            </div>

            <div class="fui-page" data-fui-page data-fui-page-hidden>…</div>
        </div>
    </form>
</div>
```

```html [Formie 4]
<form class="formie-form" data-formie-form …>
    <div class="formie-form-header">
        <h2 class="formie-form-title">Enrolment Form</h2>
    </div>

    <div class="formie-form-messages" data-formie-form-messages-top></div>

    <div class="formie-form-navigation">
        <div class="formie-progress-wrapper" data-formie-progress-position="start">
            <div class="formie-progress">
                <div class="formie-progress-bar">
                    <span class="formie-progress-value">50%</span>
                </div>
            </div>
        </div>

        <div class="formie-page-tabs">
            <div class="formie-tab formie-tab-current"><a class="formie-tab-link" href="…">Child Details</a></div>
            <div class="formie-tab"><a class="formie-tab-link" href="…">Parent Details</a></div>
        </div>
    </div>

    <div class="formie-form-body">
        <div class="formie-pages">
            <section class="formie-page">
                <div class="formie-page-container">
                    <div class="formie-page-header"></div>

                    <div class="formie-page-body">
                        <div class="formie-rows">
                            <div class="formie-row" data-formie-field-count="1">
                                <div class="formie-field" …>…</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="formie-page-footer">
                    <div class="formie-page-buttons" data-formie-buttons-position="right">
                        <div class="formie-button-container">
                            <button class="formie-button formie-button-submit formie-button-primary">Next Page</button>
                        </div>
                    </div>
                </div>
            </section>

            <section class="formie-page formie-page-hidden">…</section>
        </div>
    </div>

    <div class="formie-form-footer"></div>
    <div class="formie-form-messages" data-formie-form-messages-bottom></div>
</form>
```
:::

Formie 4 always renders the `.formie-form-header`, `.formie-form-messages`, `.formie-form-navigation`, `.formie-form-footer` and `.formie-page-header` wrappers, even when they’re empty. Formie’s JavaScript places success and error messages into the message wrappers, so they need to be there before anything is submitted. The default theme sets no gap between these regions, so empty wrappers take up no space. If your own stylesheet spaces the form’s children with `gap`, `margin` or `space-y` utilities, each empty wrapper adds a gap, which shows up as extra space above the form or between pages and their buttons. Hide them when they’re empty:

```css
.formie-form-header:empty,
.formie-form-messages:empty,
.formie-form-navigation:empty,
.formie-form-footer:empty,
.formie-page-header:empty {
    display: none;
}
```

Formie 3 also added form settings as classes on the `<form>` element, such as `.fui-labels-above-input` and `.fui-progress-start`. Formie 4 puts these on the elements they affect instead. Label positions are on each field’s layout element, and the progress position and button positions are data attributes on their wrappers, as the [class mapping](#class-mapping) shows.

#### Field Markup

Each Formie 4 field has three nested wrappers. `.formie-field` is the outer element and carries the field’s handle and type as `data-formie-field-handle` and `data-formie-field-type`. Inside it, `.formie-field-layout` holds the label and the field content and carries the label, instructions and error positions as classes. `.formie-field-content` holds the instructions, the `.formie-field-control` element containing the input, and the error messages.

Here is a Single-Line Text field with instructions below the input:

::: code-group
```html [Formie 3]
<div class="fui-field fui-type-single-line-text fui-label-above-input fui-instructions-below-input fui-page-field" data-field-handle="firstName" data-field-type="single-line-text">
    <div class="fui-field-container">
        <label class="fui-label" for="…">First Name</label>

        <div class="fui-input-wrapper">
            <input type="text" class="fui-input" …>
        </div>

        <div class="fui-instructions">Your given name.</div>
    </div>

    <div class="fui-errors"></div>
</div>
```

```html [Formie 4]
<div class="formie-field" data-formie-field data-formie-field-handle="firstName" data-formie-field-type="single-line-text" …>
    <div class="formie-field-layout formie-field-layout-label-above formie-field-layout-instructions-below formie-field-layout-errors-below">
        <label class="formie-label formie-field-label" for="…">First Name</label>

        <div class="formie-field-content">
            <div class="formie-field-control">
                <input type="text" class="formie-input formie-single-line-text-input" …>
            </div>

            <div class="formie-instructions">Your given name.</div>
            <div class="formie-field-errors"></div>
        </div>
    </div>
</div>
```
:::

Fields with several inputs, such as Checkboxes, Radio Buttons, Agree, Address, Group, Repeater and Table, use a `<fieldset>` for `.formie-field-layout` and a `<legend class="formie-label formie-field-label">` for the label, as Formie 3 did with `.fui-fieldset` and `.fui-legend`. Checkbox and radio options are now wrapped in `.formie-field-options`, and each option is a `.formie-field-option`:

::: code-group
```html [Formie 3]
<fieldset class="fui-fieldset fui-layout-vertical">
    <legend class="fui-legend">Interests</legend>

    <div class="fui-input-wrapper">
        <div class="fui-layout-wrap">
            <div class="fui-checkbox">
                <input type="checkbox" class="fui-input fui-checkbox-input" …>
                <label class="fui-checkbox-label" for="…">News</label>
            </div>
        </div>
    </div>
</fieldset>
```

```html [Formie 4]
<fieldset class="formie-field-layout formie-checkboxes-field-layout formie-layout-vertical formie-field-layout-label-above">
    <legend class="formie-label formie-field-label formie-checkboxes-field-label">Interests</legend>

    <div class="formie-field-content">
        <div class="formie-field-control">
            <div class="formie-field-options formie-checkboxes-options formie-layout-vertical">
                <div class="formie-field-option formie-checkbox-option">
                    <input type="checkbox" class="formie-input formie-checkbox-input" …>
                    <label class="formie-field-option-label formie-checkbox-option-label" for="…">News</label>
                </div>
            </div>
        </div>

        <div class="formie-field-errors"></div>
    </div>
</fieldset>
```
:::

These changes are the ones most often missed when updating selectors:

- Formie 3 gave every text control `.fui-input`. Formie 4 uses `.formie-input` for `<input>` elements, `.formie-textarea` for Multi-Line Text and `.formie-select` for dropdowns. Each control also has a class for its field type, such as `.formie-single-line-text-input`, `.formie-multi-line-text-input` and `.formie-dropdown-input`.
- The field wrapper no longer has a type class such as `.fui-type-email`. Select fields by type with `[data-formie-field-type="email"]` instead. The type names are the same as Formie 3’s, including sub-fields such as `name-first` and `address-city`.
- The field wrapper no longer has `.fui-field-required`. Select required fields with `.formie-field:has(.formie-field-required)`.
- Formie 3’s `data-field-handle`, `data-field-type` and `data-fui-*` attributes are now `data-formie-field-handle`, `data-formie-field-type` and `data-formie-*`.

#### Class Mapping

These tables list each Formie 3 class from the default templates with its Formie 4 replacement. Where there’s no class, the table gives the selector to use instead.

##### Form, Pages and Navigation

Formie 3 | Formie 4
--- | ---
`.fui-i` | No wrapper. Use `.formie-form`.
`.fui-form` | `.formie-form`
`.fui-form-container` | No wrapper. The form’s regions are `.formie-form-header`, `.formie-form-messages`, `.formie-form-navigation`, `.formie-form-body` and `.formie-form-footer`.
`.fui-labels-above-input` and other `.fui-labels-*` classes on the form | `.formie-field-layout-label-above` and the other label position classes on each field
`.fui-validate-on-focus` | `[data-formie-validation-on-focus]` on `.formie-form`
`.fui-title` | `.formie-form-title`
`.fui-progress-start`, `.fui-progress-end` | `.formie-progress-wrapper[data-formie-progress-position="start"]` or `"end"`
`.fui-progress-container` | `.formie-progress-wrapper`
`.fui-progress` | `.formie-progress`
`.fui-progress-bar` | `.formie-progress-bar`
`.fui-progress-value` | `.formie-progress-value`
`.fui-tabs` | `.formie-page-tabs`
`.fui-tab` | `.formie-tab`
`.fui-tab a` | `.formie-tab-link`
`.fui-tab-active` | `.formie-tab-current`
`.fui-tab-complete` | `.formie-tab-complete`
`.fui-tab-error` | `.formie-tab-error`
`.fui-page` | `.formie-page`, inside `.formie-pages`
`.fui-page-hidden` | `.formie-page-hidden`
`.fui-page-container` | `.formie-page-container`
`.fui-page-title` | `.formie-page-title`, inside `.formie-page-header`
`.fui-row`, `.fui-page-row` | `.formie-row`, inside `.formie-rows`
`.fui-row-empty` | `.formie-row-hidden`
`.fui-captcha` | `.formie-captcha-container`, inside `.formie-page-captchas`

##### Buttons

Formie 3 | Formie 4
--- | ---
`.fui-btn-wrapper` | `.formie-page-buttons`, inside `.formie-page-footer`
`.fui-btn-left`, `.fui-btn-right` and other `.fui-btn-*` position classes | `.formie-page-buttons[data-formie-buttons-position="left"]`, using the same position names
`.fui-btn-container` | `.formie-button-container`
`.fui-btn` | `.formie-button`
`.fui-submit` | `.formie-button-submit`. The default theme also adds `.formie-button-primary`.
`.fui-next` | No class. Next page buttons are `.formie-button-submit` on every page but the last.
`.fui-prev` | `.formie-button-back`
`.fui-save` | `.formie-button-save`
`.fui-btn-link` | `.formie-button-save.formie-button-ghost`. A save button using the button style has `.formie-button-secondary`.
`.fui-loading` | `.formie-loading`

##### Fields

Formie 3 | Formie 4
--- | ---
`.fui-field` | `.formie-field`
`.fui-type-{type}` | `[data-formie-field-type="{type}"]` on `.formie-field`
`.fui-page-field` | No class. Use `.formie-page-body .formie-field`.
`.fui-field-required` | No class. Use `.formie-field:has(.formie-field-required)`.
`.fui-hidden` | `.formie-row-hidden` on the field’s row
`.fui-field-container` | `.formie-field-layout`
`.fui-fieldset` | `fieldset.formie-field-layout`
`.fui-label-above-input` | `.formie-field-layout-label-above`
`.fui-label-below-input` | `.formie-field-layout-label-below`
`.fui-label-left-input` | `.formie-field-layout-label-left`
`.fui-label-right-input` | `.formie-field-layout-label-right`
`.fui-label-hidden` | `.formie-field-layout-label-hidden`
`.fui-subfield-label-above-input` and other `.fui-subfield-label-*` classes | The label position classes on each sub-field’s own `.formie-field-layout`
`.fui-instructions-above-input` | `.formie-field-layout-instructions-above`
`.fui-instructions-below-input` | `.formie-field-layout-instructions-below`
`.fui-label` | `.formie-label` (also `.formie-field-label`)
`.fui-legend` | `legend.formie-label` (also `.formie-field-label`)
`.fui-required` | `.formie-field-required`
`.fui-optional` | `.formie-field-optional`
`.fui-instructions` | `.formie-instructions`
`.fui-input-wrapper` | `.formie-field-content`, with the input inside `.formie-field-control`
`.fui-input` on `<input>` | `.formie-input`
`.fui-input` on `<textarea>` | `.formie-textarea`
`.fui-select` | `.formie-select`
`.fui-sr-only` | `.formie-sr-only`
`.fui-heading` | `.formie-heading`
`.fui-heading-h3` and other heading sizes | `.formie-heading-h3`
`.fui-hr` | `.formie-section`
`.fui-limit-text` | `.formie-limit-text`
`.fui-limit-number-error` | `.formie-limit-number-error`

##### Checkboxes, Radio Buttons and Agree

Formie 3 | Formie 4
--- | ---
`.fui-layout-vertical`, `.fui-layout-horizontal` | `.formie-layout-vertical`, `.formie-layout-horizontal`
`.fui-layout-wrap` | `.formie-field-options` (also `.formie-checkboxes-options`, `.formie-radio-options` or `.formie-agree-options`)
`.fui-checkbox` | `.formie-field-option.formie-checkbox-option`
`.fui-radio` | `.formie-field-option.formie-radio-option`
`.fui-checkbox-input` | `.formie-checkbox-input`
`.fui-radio-input` | `.formie-radio-input`
`.fui-checkbox-label` | `.formie-field-option-label.formie-checkbox-option-label`
`.fui-radio-label` | `.formie-field-option-label.formie-radio-option-label`

Agree fields use the checkbox classes, plus `.formie-agree-option`, `.formie-agree-input` and `.formie-agree-option-label`.

##### Group, Repeater, Table and Sub-Fields

Formie 3 | Formie 4
--- | ---
`.fui-group` | `.formie-nested-field-container.formie-group-container`
`.fui-field-rows` in a Group or Repeater | `.formie-nested-field-rows`
`.fui-row` in a Group or Repeater | `.formie-nested-field-row`
`.fui-field-rows` in an Address, Name, Date or Phone field | `.formie-subfield-rows`
`.fui-row` in an Address, Name, Date or Phone field | `.formie-subfield-row`
`.fui-address-city`, `.fui-name-first-name` and other sub-field classes | `[data-formie-field-type="address-city"]`, `[data-formie-field-type="name-first"]` and so on, using the sub-field’s type
`.fui-repeater-rows` | `.formie-nested-field-container.formie-repeater-container`
`.fui-repeater-row` | `.formie-repeater-item`, with its fields in `.formie-repeater-item-wrapper`
`.fui-repeater-add-btn` | `.formie-repeater-add-button`
`.fui-repeater-remove-btn` | `.formie-repeater-remove-button`
`.fui-table` | `.formie-table`, inside `.formie-table-wrapper`
`.fui-table-rows` | `.formie-table-body`
`.fui-table-add-btn` | `.formie-table-add-button`
`.fui-table-remove-btn` | `.formie-table-remove-button`
`.fui-signature-clear-btn` | `.formie-signature-remove-button`
`.fui-summary-blocks` | `.formie-summary-blocks`, inside `.formie-summary-container`

##### Errors and Messages

Formie 3 | Formie 4
--- | ---
`.fui-error` on a field | `.formie-field-has-error` on `.formie-field`
`.fui-error` on an input | `.formie-input-error`, added in the browser. Use `.formie-field-has-error .formie-input` to also match errors returned after a page reload.
`.fui-errors` in a field | `.formie-field-errors`
`.fui-error-message` | `.formie-field-error`
`.fui-alert` | `.formie-message`
`.fui-alert-error` | `.formie-message-error`, inside `.formie-errors`
`.fui-alert-success` | `.formie-message-success`
`.fui-alert-top-form`, `.fui-alert-bottom-form` | `.formie-form-messages[data-formie-form-messages-top]` or `[data-formie-form-messages-bottom]`, which contain the message
`.fui-success` | `.formie-success`

For classes that Formie adds and removes in the browser, such as the error and current tab classes, you can also change the class names with the [browser theme state keys](/reference/browser-theme-state).

#### CSS Variables

Formie 4’s theme is configured with `--formie-` variables, which it sets on `.formie-form`. Formie 3 set its variables on `:root`, so move your overrides to `.formie-form` as well. A variable set on `:root` doesn’t reach the form, because `.formie-form` sets its own value. Formie 3 had a variable for almost every property of each component. Formie 4 has fewer component variables and more shared ones, such as colours, spacing and radius, so one Formie 4 variable sometimes replaces several Formie 3 variables. Where there’s no equivalent, style the element with its class instead. The [CSS variables reference](https://docs.verbb.io/formie/browser/ui-reference/css-variables) lists every variable with its default.

For example, a site that changed its primary colour and submit button would update its overrides like this:

::: code-group
```css [Formie 3]
:root {
    --fui-primary-color: #0f766e;
    --fui-primary-color-hover: #115e59;
    --fui-submit-btn-color: #ffffff;
    --fui-input-border-radius: 0;
}
```

```css [Formie 4]
.formie-form {
    --formie-color-primary: #0f766e;
    --formie-color-primary-hover: #115e59;
    --formie-button-primary-text-color: #ffffff;
    --formie-radius-sm: 0;
}
```
:::

`--formie-radius-sm` applies to more than inputs, so the Formie 4 example also squares the corners of buttons, messages and other elements that use the small radius. When a shared variable changes more than you want, set the property on the element’s class instead, such as `border-radius` on `.formie-input`.

##### Colours and Typography

Formie 3 | Formie 4
--- | ---
`--fui-font` | `--formie-font-family`
`--fui-font-size` | `--formie-body-size`
`--fui-color` | `--formie-color-text`
`--fui-primary-color` | `--formie-color-primary`
`--fui-primary-color-hover` | `--formie-color-primary-hover`
`--fui-error` | `--formie-color-danger`
`--fui-success` | `--formie-color-success`
`--fui-gray-100` to `--fui-gray-900` | `--formie-neutral-100` to `--formie-neutral-900`
`--fui-border` | No equivalent. Formie 4 doesn’t reset the border of every element in the form.
`--fui-border-color` | `--formie-color-border`. Inputs, selects, checkboxes and radios use `--formie-color-border-control`.
`--fui-border-radius` | `--formie-radius-sm`
`--fui-focus-border-color` | `--formie-color-focus-ring`
`--fui-focus-shadow` | `--formie-shadow-focus`
`--fui-link-color`, `--fui-link-color-hover`, `--fui-link-text-decoration`, `--fui-link-transition-*` | No equivalent. Style links with `.formie-form a`.

##### Layout

Formie 3 | Formie 4
--- | ---
`--fui-field-gutter` | `--formie-gap-row` between fields in a row, and `--formie-gap-rows` between rows
`--fui-field-min-width-2col` to `--fui-field-min-width-5col` | No equivalent. Rows of two fields become columns from 40rem wide, and rows of three to five from 56rem. Style `.formie-row[data-formie-field-count="2"]` and so on to change this.

##### Labels, Instructions and Errors

Formie 3 | Formie 4
--- | ---
`--fui-label-font-size` | `--formie-label-size`
`--fui-label-color` | `--formie-color-heading`, which also colours titles and legends
`--fui-label-font-weight` | No equivalent. Labels use `--formie-font-weight-medium`, which other elements share.
`--fui-label-line-height` | No equivalent
`--fui-label-margin` | `--formie-gap-field-layout`, the gap between the label and the field content
`--fui-label-error-color` | `--formie-color-danger-dark`
`--fui-label-error-border-color` | No equivalent
`--fui-required-color` | No equivalent. The required marker uses `--formie-color-danger`.
`--fui-instructions-font-size` | `--formie-meta-size`, shared with error messages
`--fui-instructions-color` | `--formie-color-text-muted`
`--fui-instructions-line-height` | No equivalent
`--fui-instructions-margin` | `--formie-gap-field-content`, the gap between the instructions, input and errors
`--fui-error-font-size` | `--formie-meta-size`, shared with instructions
`--fui-error-color` | `--formie-color-danger`
`--fui-error-margin-top` | `--formie-gap-field-content`
`--fui-success-color` | `--formie-color-success`

##### Inputs and Selects

Formie 3 | Formie 4
--- | ---
`--fui-input-font-size` | `--formie-control-font-size`
`--fui-input-padding` | `--formie-control-padding-y` and `--formie-control-padding-x`
`--fui-input-background-color` | `--formie-color-surface`
`--fui-input-border` | `--formie-border-width` and `--formie-color-border-control`
`--fui-input-border-radius` | `--formie-radius-sm`
`--fui-input-border-color-focus` | `--formie-color-focus-ring`
`--fui-input-box-shadow-focus` | `--formie-shadow-focus`
`--fui-input-error-border-color` | `--formie-color-danger`
`--fui-input-error-box-shadow-focus` | `--formie-shadow-danger-focus`
`--fui-input-line-height`, `--fui-input-width`, `--fui-input-placeholder-color`, `--fui-input-error-color`, `--fui-input-transition-*` | No equivalent. Style `.formie-input`, `.formie-textarea` and `.formie-select`.
`--fui-select-bg-size` | `--formie-select-indicator-size`
`--fui-select-bg-image`, `--fui-select-bg-position`, `--fui-select-padding-right`, `--fui-select-option-padding` | No equivalent. Style `.formie-select`.

##### Messages

Formie 3 | Formie 4
--- | ---
`--fui-alert-padding` | `--formie-message-padding`
`--fui-alert-font-size` | `--formie-message-size`
`--fui-alert-line-height` | `--formie-message-line-height`
`--fui-alert-margin-bottom` | `--formie-message-margin-bottom`
`--fui-alert-border-radius` | `--formie-radius-sm`
`--fui-alert-error-bg-color` | `--formie-color-danger-soft`
`--fui-alert-error-color` | `--formie-color-danger-dark`
`--fui-alert-success-bg-color` | `--formie-color-success-soft`
`--fui-alert-success-color` | `--formie-color-success-dark`
`--fui-alert-font-weight` | No equivalent

##### Buttons

Formie 3 | Formie 4
--- | ---
`--fui-btn-font-size` | `--formie-button-font-size`
`--fui-btn-font-weight` | `--formie-button-font-weight`
`--fui-btn-line-height` | `--formie-button-line-height`
`--fui-btn-padding` | `--formie-button-padding-y` and `--formie-button-padding-x`
`--fui-btn-border` | `--formie-button-border`
`--fui-btn-border-radius` | `--formie-button-border-radius`
`--fui-btn-bg-color` | `--formie-button-background`
`--fui-btn-bg-color-hover` | `--formie-button-background-hover`
`--fui-btn-opacity-disabled` | `--formie-button-opacity-disabled`
`--fui-btn-container-padding` | `--formie-gap-page`, the gap between a page’s fields and its buttons
`--fui-btn-margin`, `--fui-btn-container-margin` | `--formie-gap-field`, the gap between buttons
`--fui-btn-display`, `--fui-btn-text-align`, `--fui-btn-white-space`, `--fui-btn-vertical-align`, `--fui-btn-border-style`, `--fui-btn-text-decoration`, `--fui-btn-transition-*` | No equivalent. Style `.formie-button`.
`--fui-submit-btn-bg-color` | `--formie-button-primary-background`
`--fui-submit-btn-bg-color-hover` | `--formie-button-primary-background-hover`
`--fui-submit-btn-color` | `--formie-button-primary-text-color`
`--fui-submit-btn-border-color` | `--formie-button-primary-border`, which sets the whole border
`--fui-submit-btn-border-color-hover` | `--formie-button-primary-border-hover`, which sets the whole border
`--fui-submit-btn-box-shadow-focus` | `--formie-button-primary-shadow-focus`
`--fui-submit-btn-color-hover` | No equivalent
`--fui-submit-btn-spinner-color` | No equivalent. The loading spinner on a button uses the button’s text colour.

##### Titles, Tabs and Progress

Formie 3 | Formie 4
--- | ---
`--fui-title-font-size` | `--formie-title-form-size`
`--fui-page-title-font-size` | `--formie-title-page-size`
`--fui-title-margin`, `--fui-title-font-weight`, `--fui-page-title-margin`, `--fui-page-title-font-weight` | No equivalent. Style `.formie-form-title` and `.formie-page-title`.
`--fui-tabs-font-size` | `--formie-tab-font-size`
`--fui-tabs-margin-bottom` | `--formie-gap-tabs`
`--fui-tab-padding` | `--formie-tab-padding-y` and `--formie-tab-padding-x`
`--fui-tab-color` | `--formie-color-text-muted`
`--fui-tab-active-color` | `--formie-color-heading`
`--fui-tab-active-bg-color` | `--formie-color-surface`
`--fui-tab-error-color` | `--formie-color-danger`
`--fui-tabs-border-bottom`, `--fui-tab-border`, `--fui-tab-margin-bottom`, `--fui-tab-active-font-weight`, `--fui-tab-active-border-color`, `--fui-tab-active-border-bottom-color`, `--fui-tab-active-border-radius` | No equivalent. Style `.formie-page-tabs`, `.formie-tab` and `.formie-tab-current`.
`--fui-progress-height` | `--formie-progress-height`
`--fui-progress-font-size` | `--formie-progress-size`
`--fui-progress-color` | `--formie-color-button-text`
`--fui-progress-bg-color` | `--formie-color-surface-muted`
`--fui-progress-bar-bg-color` | `--formie-color-primary`
`--fui-progress-border-radius` | `--formie-radius-full`
`--fui-progress-font-weight`, `--fui-progress-bar-transition` | No equivalent. Style `.formie-progress-bar`.

##### Checkboxes and Radio Buttons

Formie 3 | Formie 4
--- | ---
`--fui-check-font-size` | `--formie-check-font-size`
`--fui-check-line-height` | `--formie-check-line-height`
`--fui-check-margin-bottom` | `--formie-check-margin-bottom`
`--fui-check-margin-right` | `--formie-check-margin-right`
`--fui-check-bg-color` | `--formie-check-background-color`
`--fui-check-bg-color-checked`, `--fui-check-border-color-checked` | `--formie-color-primary`
`--fui-check-border-color-focus` | `--formie-color-focus-ring`
`--fui-check-box-shadow-focus` | `--formie-shadow-focus`
`--fui-check-label-padding-left` | `--formie-check-label-padding-left`
`--fui-check-label-line-height` | `--formie-check-label-line-height`
`--fui-check-label-top` | `--formie-check-label-top`
`--fui-check-label-transition` | `--formie-check-label-transition`
`--fui-check-label-width`, `--fui-check-label-height` | `--formie-check-size`
`--fui-check-label-bg-color` | `--formie-check-label-background-color`
`--fui-check-label-border` | `--formie-border-width` and `--formie-color-border-control`
`--fui-check-check-border-radius` | `--formie-check-check-border-radius`
`--fui-check-check-bg-image` | `--formie-check-check-background-image`
`--fui-check-check-bg-size` | `--formie-check-check-background-size`
`--fui-check-radio-border-radius` | `--formie-check-radio-border-radius`
`--fui-check-radio-bg-image` | `--formie-check-radio-background-image`
`--fui-check-radio-bg-size` | `--formie-check-radio-background-size`

##### Loading Spinner

Formie 3 | Formie 4
--- | ---
`--fui-loading-width`, `--fui-loading-height` | `--formie-loading-size`
`--fui-loading-border-color` | `--formie-loading-color`
`--fui-loading-border-width` | `--formie-loading-border-width`
`--fui-loading-margin-top` | `--formie-loading-margin-top`
`--fui-loading-margin-left` | `--formie-loading-margin-left`
`--fui-loading-top` | `--formie-loading-top`
`--fui-loading-left` | `--formie-loading-left`
`--fui-loading-z-index` | `--formie-loading-z-index`
`--fui-loading-animation` | `--formie-loading-animation`
`--fui-loading-min-height` | No equivalent

##### Group, Repeater, Table, Signature and Summary

Formie 3 | Formie 4
--- | ---
`--fui-group-padding` | `--formie-group-padding`
`--fui-group-border` | `--formie-group-border`
`--fui-group-border-radius` | `--formie-group-border-radius`
`--fui-repeater-row-padding`, `--fui-repeater-row-margin-bottom`, `--fui-repeater-row-border`, `--fui-repeater-row-border-radius` | No equivalent. Style `.formie-repeater-item-wrapper`.
`--fui-repeater-add-btn-padding-left` | `--formie-repeater-add-button-padding-left`
`--fui-repeater-add-btn-left` | `--formie-repeater-add-button-left`
`--fui-repeater-add-btn-width` | `--formie-repeater-add-button-width`
`--fui-repeater-add-btn-height` | `--formie-repeater-add-button-height`
`--fui-repeater-add-btn-bg-image` | `--formie-repeater-add-button-icon-mask`, which takes a mask image rather than a background image
`--fui-repeater-add-btn-top` | No equivalent
`--fui-repeater-remove-btn-top` | `--formie-repeater-remove-button-top`
`--fui-repeater-remove-btn-right` | `--formie-repeater-remove-button-right`
`--fui-repeater-remove-btn-transform` | `--formie-repeater-remove-button-transform`
Other `--fui-repeater-remove-btn-*` variables | No equivalent. Remove buttons use the icon button variables, such as `--formie-button-icon-button-size` and `--formie-icon-mask-close`.
`--fui-table-width` | `--formie-table-width`
`--fui-table-margin-bottom` | `--formie-table-margin-bottom`
`--fui-table-border-collapse` | `--formie-table-border-collapse`
`--fui-table-row-padding` | `--formie-table-row-padding`
`--fui-table-th-text-align` | `--formie-table-th-text-align`
`--fui-table-th-font-size` | `--formie-table-th-font-size`
`--fui-table-th-font-weight` | `--formie-table-th-font-weight`
`--fui-table-th-color` | `--formie-table-th-color`
`--fui-table-add-btn-padding-left` | `--formie-table-add-button-padding-left`
`--fui-table-add-btn-left` | `--formie-table-add-button-left`
`--fui-table-add-btn-width` | `--formie-table-add-button-width`
`--fui-table-add-btn-height` | `--formie-table-add-button-height`
`--fui-table-add-btn-bg-image` | `--formie-table-add-button-icon-mask`, which takes a mask image rather than a background image
`--fui-table-add-btn-top` | No equivalent
`--fui-table-remove-btn-top` | `--formie-table-remove-button-top`
`--fui-table-remove-btn-transform` | `--formie-table-remove-button-transform`
Other `--fui-table-remove-btn-*` variables | No equivalent. The remove button sits at `--formie-table-remove-button-right` and uses the icon button variables.
`--fui-signature-width` | `--formie-signature-width`
`--fui-signature-height` | `--formie-signature-height`
`--fui-signature-bg` | `--formie-signature-background`
`--fui-signature-border` | `--formie-signature-border`
`--fui-signature-border-radius` | `--formie-signature-border-radius`
`--fui-signature-remove-btn-top` | `--formie-signature-remove-button-top`
`--fui-signature-remove-btn-right` | `--formie-signature-remove-button-right`
`--fui-signature-remove-btn-transform` | `--formie-signature-remove-button-transform`
Other `--fui-signature-remove-btn-*` variables | No equivalent. The remove button uses the icon button variables.
`--fui-summary-padding` | `--formie-summary-padding`
`--fui-summary-border`, `--fui-summary-border-radius` | No equivalent. Style `.formie-summary-container`.

#### Theme Configuration Keys

You can still pass `themeConfig` to `craft.formie.renderForm()`. Static framework classes such as Bootstrap’s `form-control` and `btn` remain valid, but some keys identifying the parts of the form have changed. Update these keys in your Twig or PHP theme configuration:

Formie 3 | Formie 4
--- | ---
`alertError` | `messageError`
`alertSuccess` | `messageSuccess`
`buttonWrapper` | `pageButtons`

Theme configuration can no longer remove required functional or accessibility attributes. Update customisations that depended on removing them; trusted `EVENT_MODIFY_SLOT_TAG` listeners remain available for deliberate overrides.

Review other customisations against the [Theme Tag Reference](/reference/theme-tag-reference), particularly those targeting wrappers whose markup has changed. Compatibility mode does not restore the old default markup or these keys.

#### Conditional Classes

Formie 3 theme examples contain strings with embedded Twig expressions. Formie 4 rejects these expressions, including method calls, even with compatibility mode enabled. Replace them with structured `if`, `then`, and optional `else` values. This affects expressions stored inside configuration strings; you can still use Twig to build the configuration before passing it to Formie.

For example, replace this `checkboxes` entry inside your `themeConfig` to add Bootstrap’s inline class when the field uses a horizontal layout:

::: code-group
```twig [Formie 3]
checkboxes: {
    fieldOption: {
        attributes: {
            class: [
                'form-check',
                "{{ field.layout == 'horizontal' ? 'form-check-inline' : '' }}",
            ],
        },
    },
},
```

```twig [Formie 4]
checkboxes: {
    fieldOption: {
        attributes: {
            class: [
                'form-check',
                {
                    if: { context: 'field.layout', equals: 'horizontal' },
                    then: 'form-check-inline',
                },
            ],
        },
    },
},
```
:::

For states that change in the browser, use the top-level [browser theme state keys](/reference/browser-theme-state) instead of render-time conditions. For example, move Bootstrap’s `active` class from a conditional `pageTabLink` class to `tabLinkCurrent.attributes.class`, `d-none` for hidden pages to `pageHidden.attributes.class`, and `border-danger` for invalid inputs to `fieldControlError.attributes.class`. This lets Formie update the classes during Ajax validation and page changes. The Formie 4 framework examples include these state configurations.

Inspect each styled form, including validation errors, page navigation and nested fields, after rebuilding your site assets. See [Theme Config](/theming/theme-config) for the current theming approach. Update the [legacy custom tag fallback](#theme-config) before disabling compatibility mode.

### Template Hooks

Formie 4’s form templates no longer include Formie 3’s template hooks, so content added with `Craft::$app->getView()->hook('formie.buttons.start', …)` or any other `formie.form.*`, `formie.page.*`, `formie.buttons.*` or `formie.field.*` hook doesn’t appear. Compatibility mode doesn’t restore them. The `formie.cp.*` control panel hooks still work.

To add content where a hook used to be, use [`prepend` and `append`](/theming/theme-config#prepend-and-append) in your theme config on the matching theme tag. They accept text, or markup through `html` when set from Twig or PHP.

Formie 3 hook | Formie 4 theme tag
--- | ---
`formie.form.start`, `formie.form.end` | `form`
`formie.page.start`, `formie.page.end` | `page`
`formie.buttons.before`, `formie.buttons.after` | `pageFooter`, which also contains the captchas
`formie.buttons.start`, `formie.buttons.end` | `pageButtons`
`formie.buttons.submit-start`, `formie.buttons.submit-end` | `submitButton`
`formie.buttons.prev-start`, `formie.buttons.prev-end` | `backButton`
`formie.buttons.draft-start`, `formie.buttons.draft-end` | `saveButton`
`formie.field.field-start`, `formie.field.field-end` | `field`
`formie.field.input-before`, `formie.field.input-after` | `fieldLayout`
`formie.field.input-start`, `formie.field.input-end` | `fieldControl`
`formie.field.field-before`, `formie.field.field-after` | None. Override `field.html` instead.

For example, this adds an icon after the submit button’s label:

```twig
{{ craft.formie.renderForm('contactForm', {
    themeConfig: {
        submitButton: {
            append: {
                tag: 'span',
                attributes: { class: 'my-button-icon', 'aria-hidden': 'true' },
                text: '→',
            },
        },
    },
}) }}
```

To wrap or change what’s already there, such as putting a `<span>` around a button’s label, override the template with a [custom form template](/theming/template-overrides). The submit button is in `page/submit-button.html`:

```twig
{% formtag 'submitButton' %}
    <span>{{ page.settings.submitButtonLabel }}</span>
{% endformtag %}
```

The back and save buttons are in `page/buttons.html`. You only need to add the files you change, and Formie uses its own templates for the rest.

If you copied a Formie 3 custom form that outputs its captchas with `{% hook 'formie.buttons.before' %}`, use [`craft.formie.renderCaptchas()`](/theming/custom-rendering#captchas) instead.

### Submission Status Database Table

Custom SQL that queries `formie_statuses` must use `formie_submission_statuses`. The migration renames the table automatically, but compatibility aliases cannot rewrite SQL.

Formie 3 | Formie 4
--- | ---
`formie_statuses` | `formie_submission_statuses`

PHP/Twig status aliases remain available as described under [Submission and Form Statuses](#submission-and-form-statuses).

### Field Value Contracts

<span id="name-and-date-output"></span>

#### Name Field Output

Name fields now return `NameFieldValue`, including single-name mode. Ordinary Twig output still displays the name. When your code requires a string, use `getFieldValueAsString()`:

```twig
{{ submission.getFieldValueAsString('fullName') }}
```

#### Date Display Formatting

For a Date field's configured display format instead of its raw date/time string, use `getFieldValueAsString()`:

```twig
{{ submission.getFieldValueAsString('appointmentDate') }}
```

Replace these example handles with your own. See [Reading Submission Values](/developers/submission-content#reading-submission-values) for the output helpers.

#### Changing a Field Value

Name, Address and option values are now immutable: assigning to a property on the existing value no longer works. Create a replacement value and assign it to the submission. For example, to change the first name in a multi-part Name field while keeping its other parts:

```php
use verbb\formie\fields\values\NameFieldValue;

$name = $submission->getFieldValue('fullName');
$parts = $name->toArray();
$parts['firstName'] = 'Ada';

$submission->setFieldValue('fullName', new NameFieldValue($parts));
```

Save the submission through your existing save or submission workflow after assigning the replacement. Apply the same replacement approach to Address properties and selected options.

<span id="numbers-and-phone-values"></span>

#### Number Values

GraphQL returns Number values as decimal strings. Update client types and the [GraphQL query type](#decimal-query-variables). For a Number field named `amount`:

::: code-group
```ts [Formie 3]
type SubmissionValues = { amount: number | null };
```

```ts [Formie 4]
type SubmissionValues = { amount: string | null };
```
:::

#### Phone Values

Replace `hasCountryCode` checks with a check for the value's country. For a Phone field named `phone`:

::: code-group
```php [Formie 3]
$hasCountry = $submission->getFieldValue('phone')->hasCountryCode;
```

```php [Formie 4]
$hasCountry = $submission->getFieldValue('phone')->country !== null;
```
:::

To check whether the field enables country selection, use `$submission->getFieldByHandle('phone')->countryEnabled`. String output uses a valid E.164 number, or preserves invalid entered text.

#### Empty Agree Values

Missing Agree input normalises to `false`. For an Agree field named `agree`, update empty-value checks:

::: code-group
```php [Formie 3]
$isUnchecked = $submission->getFieldValue('agree') === null;
```

```php [Formie 4]
$isUnchecked = $submission->getFieldValue('agree') === false;
```
:::

#### Payment Records

If your template reads payment records from a Payment field's value, switch to `submission.getPayments()` or `submission.getSubscriptions()`. The field value now contains only submitted input.

Working method aliases are listed under [Field Values](#field-values). Encryption has its own [activation and conversion process](#encrypted-submission-fields).

<span id="reference-runtime-and-variable-picker"></span>

### References and Variable Picker

#### Parsing Values in Custom Code

Replace `craft.formie.getParsedValue()` or PHP’s `Variables::getParsedValue()` according to the result you need: `parseContent()` returns text with tokens replaced; `parseValue()` returns the value of one token without converting it to display text.

::: code-group
```twig [Twig]
{{ craft.formie.parseContent('Reference: {submission:uid}', submission) }}
{% set submissionId = craft.formie.parseValue('{submission:id}', submission) %}
```

```php [PHP]
use verbb\formie\helpers\References;

$text = References::parseContent('Reference: {submission:uid}', $submission);
$submissionId = References::parseValue('{submission:id}', $submission);
```
:::

Code needing explicit output encoding or a custom context can use `References::interpolateText()` or `References::resolveValue()`. See [Exact Values and Text](/developers/reference-tokens#exact-values-and-text) for that example.

#### Custom Variable Sources

If your module added picker variables through `RegisterVariablesEvent::$variables` or `ParseVariablesEvent::$variables`, replace that registration with `ReferenceCatalogue::EVENT_REGISTER`. Each `ReferenceSource` supplies a label, its value type (`FieldValueType`) and a callback that returns the value.

Follow the [Custom Variable Sources example](/developers/custom-variable-sources), then update your custom tokens to the registered ID. For example, a source registered as `acme/campaign` uses `{custom:acme/campaign}`. Formie cannot infer replacements for third-party variable names.

<span id="environment-variables-and-twig-expressions"></span>

#### Environment Variable Access

If notifications or other references read an environment variable, add its name to `referenceEnvironmentAllowlist` in `config/formie.php`:

```php
return [
    'referenceEnvironmentAllowlist' => ['CAMPAIGN_CODE'],
];
```

This also applies to authored notification `$NAME` aliases. A `FORMIE_` prefix does not allow access automatically.

#### Twig Expressions in References

Formie 3 passed many variable-aware settings through Craft's object-template renderer, which also allowed sandboxed Twig expressions and filters. Formie 4 resolves [reference tokens](/developers/reference-tokens) in these settings instead. Review any saved settings containing Twig output, Twig tags, filters or object-property expressions. Compatibility mode does not restore Twig evaluation in reference-only settings.

The settings to review include:

| Setting | Formie 4 Behaviour |
| --- | --- |
| File Upload **Upload Location** subpath and **Filename Format** | Resolve references and supported transforms. Uploaded asset filenames have the same reference-only behaviour as subpaths. |
| Hidden **Custom Value** defaults | Resolve references in the authored default. Use the separate **Template** source if the field needs sandboxed Twig. |
| Form **Submission Title Format** | Resolve references and supported transforms. |
| Notification subject, sender and recipient settings, and authored **Email Content** | Resolve references. Twig in the notification's content setting is not evaluated. |
| Variable-aware form messages and completion redirect URLs | Resolve references. A redirect URL containing Twig output or tags is rejected. |
| Automation URLs, reference-aware integration mappings and payment settings | Use references for dynamic values; custom text does not become a Twig template. |

Replace straightforward values and filters with the tokens inserted by the Variable Picker. For example:

| Setting | Formie 3 | Formie 4 |
| --- | --- | --- |
| Upload subpath using a submission ID | `uploads/{id}` | `uploads/{submission:id}` |
| Upload subpath using the submitting user | `{user.fullName\|kebab}-{user.id}` | `{user:fullName;transform=kebab}-{user:id}` |
| Upload subpath using a form field | `uploads/{myFieldHandle}` | `uploads/{field:a1b2c3}` |
| Uploaded filename using a form handle and submission ID | `{form.handle}-{id}` | `{form:handle}-{submission:id}` |
| Hidden Custom Value using an uppercase form handle | `{form.handle\|upper}` | `{form:handle;transform=upper}` |
| Submission title using the current date | <code v-pre>{{ "now"\|date("Y-m-d") }}</code> | `{timestamp;transform=format;preset=isoDate}` |
| Notification subject using an uppercase form name | `{formName\|upper}` | `{form:name;transform=upper}` |

`a1b2c3` represents the field's stable reference, not its handle. Insert that token with the Variable Picker; do not copy the placeholder or type `{field:myFieldHandle}`. For the user-based subpath, enable **Collect User** and require the person submitting to be logged in. A user named Ada Lovelace with ID 123 produces `ada-lovelace-123`.

The upgrade converts field handles for you in upload subpaths and filenames, submission title formats, success messages, redirect URLs, Hidden field defaults, payment settings and integration messages, including `{myFieldHandle}`, `{field.myFieldHandle}` and `{myGroup[child]}`. It also converts simple filters in upload subpaths and filenames: `{formName\|camel}` becomes `{form:name;transform=camel}`, and `{postDate\|date("Ymd")}` becomes `{submission:date;transform=format;preset=custom;pattern=Ymd}`. Anything else stays as it was and needs replacing by hand.

Transforms use `;transform=...`, such as `;transform=kebab` or `;transform=upper`. A pipe in a reference token introduces an empty-value fallback, not a Twig filter: `{user:fullName|Anonymous}` returns `Anonymous` when the full name is empty. Use the picker to configure the available transforms and their parameters.

Twig conditionals, method calls, custom user properties and filters without a built-in transform need a [custom variable source](/developers/custom-variable-sources). Move that calculation into the source's PHP resolver, register it, then select it in the Variable Picker. Replace expressions manually where no equivalent reference or transform exists.

Upgrading converts plain tokens in notification settings automatically when they exactly match a field on that form, such as `{email}` or `{group.field}`, along with `{id}`, `{uid}` and `{title}`. Tokens with filters or Twig, and handles that don't match a field, stay as written and need converting by hand.

##### Settings That Still Support Twig

Hidden fields using **Template**, HTML fields with **Allow Twig** enabled and PDF template **Filename Format** retain sandboxed Twig support. Hidden and HTML template availability is controlled in **Settings → Field Types and Restrictions**; see [Field Templates and HTML Purification](#field-templates-and-html-purification). Changing a Hidden field from **Custom Value** to **Template** also changes its submitted-value behaviour: Formie re-resolves the value on the server and ignores posted input. See [Hidden fields](/fields/hidden#custom-value-vs-template) before switching sources.

PDF attachment filenames are separate from uploaded asset filenames: a PDF filename template can still use sandboxed Twig, while a File Upload field's filename format cannot. Your own Twig template files, including form, email and PDF templates, also remain Twig templates.

After updating the affected settings, render and submit the form. Check the saved submission title, messages and redirect, send a test notification, and check any affected integration values. For File Upload fields, upload a test file and verify both its final asset folder and filename.

<span id="missing-and-repeated-fields"></span>

#### Missing Field References

Test references in notifications, redirects and integration mappings. Missing or ambiguous fields now produce diagnostics instead of silently returning an empty value; correct the field reference when this happens.

#### Repeater Field References

For a repeater child outside the current row, select which rows to read in the Variable Picker. Custom tokens need an explicit selector such as `scope=first`, `last`, `index`, `all`, `count` or `rows`; see [Reference Tokens](/developers/reference-tokens#transforms-and-metadata).

<span id="completion-and-runtime-configuration"></span>

### Completion and Setting Overrides

The [completion setting renames](#completion-setting-names) are handled automatically. Review the following only if your site uses external redirects, custom query parameters or setting overrides in Twig or PHP.

<span id="redirect-destinations-and-query-parameters"></span>

#### Redirect Query Parameters

Only five UTM query parameters are forwarded by default. Add other parameters your destination needs to `completionQueryAllowlist`. For example, this adds `affiliate` to the default campaign parameters:

```php
return [
    'completionQueryAllowlist' => ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'affiliate'],
];
```

Set `completionQueryAllowlist` to `[]` to disable query forwarding. See [Completion and Redirects](/templates/completion-and-redirects) for examples.

<span id="runtime-setting-overrides"></span>

#### Overriding Form Settings

Remove attempts to override form or field identities, provider credentials or global integration settings at render time. Configure credentials and global settings on the integration instead. If a custom field needs an additional setting to be overridden, declare it through `runtimeOverridableSettings()`; see [Configuration Lifetime](/templates/overriding-settings#configuration-lifetime).

#### Settings Snapshot Argument

Remove named `updateSnapshot:` arguments from `setSettings()`, `setFieldSettings()` and `setIntegrationSettings()`. If your code passed `false` to keep an override out of the saved configuration, revise that assumption: Formie now retains settings needed to continue the form automatically. Apply overrides before rendering, as shown in [Overriding Settings](/templates/overriding-settings).

#### Prefilled and Empty Values

An explicitly empty posted value now stays empty, including Hidden fields. Query input is captured when a new form instance starts. Test prefilled values and resumed forms if your code previously relied on restoring defaults after a value was cleared or rereading query parameters on later pages.

### Conditions and Validation

Update conditions or custom validation code that depends on these changed behaviours:

- Text compares alphabetically (`10` comes before `2`); Number fields compare numerically.
- Option comparisons match complete values, not parts of an option.
- Invalid conditions block actions. Correct unknown rules and dependency cycles.
- Date/time rules need complete values and a timezone offset for ambiguous local times.
- Hidden and disabled values are cleared before validation, including nested and repeater values.
- New visibility rules can only select preceding fields, previous pages or preceding siblings. Existing forward references keep working and are ordered by dependency.

Test conditional visibility, required fields and page navigation.

#### Custom AJAX Validation Responses

Validation errors are plain text. Custom AJAX clients should inspect validation results, not rely on HTTP status alone: the Formie 3 transport can still return HTTP 200 for errors.

See [Conditions](/developers/conditions) for condition evaluation and [Validation](/developers/validation) for request and validation details.

### Scoping In-Progress Submissions

If you used `sessionKey` to keep unfinished submissions separate when reusing a form across entries, replace it with `form.setDraftContext()`. Formie 4 still accepts the `sessionKey` render option, but it does not scope the current progress lookup. `form.applyRenderOptions()` is no longer available. Compatibility mode does not restore this behaviour.

Formie 4’s default draft context separates a visitor’s progress by form, site and URL path. Query parameters are not included: `/booking?trip=3333` and `/booking?trip=4444` share a default context. Use the entry ID as an explicit context when those URLs represent separate bookings.

In your Twig template, set the context immediately after fetching the form, before calling `populateFormValues()` or rendering. Population can load an existing submission, so setting the context afterwards is too late. These examples assume `target` is an entry already loaded by the template and the `booking` form has a Single-Line Text field named `tripTitle`:

::: code-group
```twig [Formie 3]
{% set form = craft.formie.forms.handle('booking').one() %}
{% set renderOptions = {
    sessionKey: 'booking_' ~ target.id,
} %}

{% do form.applyRenderOptions(renderOptions) %}
{% do craft.formie.populateFormValues(form, {
    tripTitle: target.title,
}, true) %}

{{ craft.formie.renderForm(form, renderOptions) }}
```

```twig [Formie 4]
{% set form = craft.formie.forms.handle('booking').one() %}

{% do form.setDraftContext('booking_' ~ target.id) %}
{% do craft.formie.populateFormValues(form, {
    tripTitle: target.title,
}, true) %}

{{ craft.formie.renderForm(form) }}
```
:::

Remove `sessionKey` from your render options. Continue passing other options, such as `themeConfig`, to `renderForm()` as usual. Use a stable context for each entry; no manual encoding is needed. The final `true` still forces the populated value across pages and resumed submissions; omit it for an editable starting value. Changing populated values alone does not isolate drafts.

#### Automatic Restoration

The form builder’s **Behaviour → Advanced → Restore In-Progress Submissions Automatically** setting (`automaticSubmissionState`) is enabled by default. Keep it enabled to resume the visitor’s unfinished submission for the selected draft context. Disable it when each normal revisit should start fresh. Disabling restoration still allows multi-page progression during the current attempt, saves incomplete submissions, and permits explicit resume links.

With restoration enabled, test two entries using the same form: enter different answers and advance a page for each, then revisit both and confirm that each restores its own answers and page. With restoration disabled, confirm a normal revisit starts fresh and an explicit resume link still restores the saved draft. See [Draft Contexts](/templates/render-options#draft-contexts) and [Save and Continue Later](/forms/save-continue-later) for the current behaviour.

### Continuity and Upload Upgrade Actions

Standard Formie rendering supplies the current tokens and version inputs automatically. The changes below apply to overridden templates, custom submission clients and existing edit links. Rebuild custom client assets alongside the PHP upgrade.

#### Overridden Hidden Inputs

If you copied or overrode `form/hidden-inputs.html`, update it from the Formie 4 template. Keep its `expectedVersion`, upload credentials and `formStartedAt` inputs, and keep Formie's JavaScript enabled so it populates the submission guard inputs.

#### Custom Submission Requests

When continuing or editing a submission, send the current version returned by Formie so an older request cannot overwrite newer changes:

- **Custom HTML/AJAX requests:** include the issued hidden inputs and `expectedVersion`. A new submission starts at version `0`.
- **Custom client-rendered requests:** send the issued session tokens and current `version`.
- **GraphQL edits:** read the record's `stateVersion` and send it as `expectedVersion`.

Keep the issued tokens alongside the version; logging in does not bypass visitor submission checks. See [Submission Workflow](/developers/submission-workflow#progress-grants-and-uploads) and [GraphQL Submission Examples](/graphql/create-submissions) for request formats.

#### Existing Edit Links

Previously generated edit tokens must be replaced. Check ownership before calling `form.setSubmission(submission)`, then render the authorised edit form again to issue a fresh token.

#### Completion After Editing

Saving an edit to a completed submission no longer runs **After Completion**, so the form’s success message and redirect are for new submissions only. Edits show “Submission saved.” instead. If your edit pages relied on a redirect, set it on the edit form with `form.setRedirectUrl()` before rendering. See [Editing submissions on the front end](/guides/submissions-workflows/editing-submissions-on-the-front-end#styling-and-success-behaviour).

#### Uploads and Asset IDs

Custom clients can no longer attach an arbitrary asset by posting its ID. Upload the file first and send the returned `{ uploadUid, attachToken }`, or reference an asset already owned by the authorised submission and field.

Legacy asset IDs remain accepted when Formie can verify them against the current browser's staged upload or the submission's existing field value. See [GraphQL File Uploads](/graphql/create-submissions#file-upload-fields) for an example and [upload request contracts](/developers/submission-workflow#progress-grants-and-uploads) for REST clients.

Test page changes, draft resume in another browser, completed-submission editing and uploads. When two clients submit changes against the same version, only the first should succeed.

### Payment and Subscription Boundary

#### Preparing a Payment Site

Finish active checkout sessions before deployment. Afterwards, regenerate payment and subscription cancellation links; cancellation links must show confirmation on GET and cancel through a CSRF-protected POST. Keep the Formie security key needed to read historical delivery and webhook evidence.

Check the providers your site uses:

- **GoCardless:** configure the **Webhook Secret Key** and enable billing request, payment and subscription events using [GoCardless Setup](/integrations/payments/gocardless#step-3-configure-webhooks). Unsigned webhooks are rejected.
- **Stripe:** keep the existing signing secret configured.
- **Mollie:** reconcile outstanding Formie 3 payments before cutover. Their old callback URLs lack the payment-specific credentials required by Formie 4.

Existing handle-based webhook URLs remain routable with compatibility mode enabled, subject to provider verification. Updating them to integration-UID URLs can wait until [disabling compatibility mode](#payment-webhooks).

#### Custom Payment Providers

If your provider overrides `processPayment(): bool`, move its payment request code into protected `executePayment()` and return a `PaymentDecision`. This result tells Formie whether payment succeeded, failed, needs customer action or is still pending. Inherit `processPayment()` from the base class. The [PHP Integration example](/developers/custom-integration/payment-integration#php-integration) shows the method signature and result construction.

Update code that requires payment amounts to be PHP floats to accept decimal strings. Use `PaymentMoney` for calculations that must preserve currency precision; see [Money and Outcomes](/developers/custom-integration/payment-integration#money-and-outcomes).

If your provider used generic public callbacks, separate them by purpose: customer return, status lookup, session initialisation or provider challenge. Follow the [Endpoint Contracts](/developers/custom-integration/payment-integration#endpoint-contracts) for the matching routes and credentials.

#### Subscription Records

Stored subscription statuses migrate automatically. Update custom code that compares the old status strings:

Formie 3 | Formie 4
--- | ---
`suspended` | `pastDue` or `paused`, according to provider state.
`cancelling` | `active` with `cancelAt`.
`expired` | `failed` for incomplete setup, otherwise `completed`.

The `hasStarted`, `isSuspended`, `isCanceled` and `isExpired` flags remain readable, but cannot be assigned. Update code that writes those flags to use `status`; custom providers should apply state through the [subscription snapshot API](/developers/custom-integration/payment-integration#subscriptions).

If your code reads the full provider response from `Subscription.subscriptionData`, update it to use the selected identifiers and flags in `providerData`. The compatibility getter no longer returns the full response.

Test a payment, provider return, webhook and cancellation before deployment. Working aliases and provider adapters are listed under [Payment Compatibility](#payment-compatibility).

## Before Disabling Compatibility Mode

<span id="compatibility-mode"></span>

This section can wait until after the initial upgrade. Leave `compatibilityMode` enabled while updating the usages below, then test with it disabled on staging:

```php
// config/formie.php
return [
    'compatibilityMode' => false,
];
```

Purge cached form HTML after changing the setting. Deprecation logs help locate old code, but the aliases under [Deprecated Changes](#deprecated-changes) work with compatibility mode off; those warnings do not prevent you from disabling it.

### Formie 3 Classes and Variables

If you turned on [`legacyThemeClasses`](#keeping-formie-3-styles-while-you-update), it stops working when compatibility mode is off, so Formie 3’s classes, state classes and `--fui-` variables no longer apply. Update the styles that still use them first.

### Front-End JavaScript Events

With `compatibilityMode` enabled (the default), Formie automatically enables supported Formie 3 events on rendered forms, including HTML loaded through REST or GraphQL. Existing listeners do not need a custom JavaScript bundle or manual mounting. Update to the namespaced events before disabling compatibility mode.

::: code-group
```js [Formie 3]
const form = document.querySelector('#formie-form');

form.addEventListener('onAfterFormieSubmit', (event) => {
  console.log(event.detail);
});
```

```js [Formie 4]
const form = document.querySelector('#formie-form');

form.addEventListener('formie:submit:result', (event) => {
  console.log(event.detail);
});
```
:::

Common event changes are:

Formie 3 | Formie 4
--- | ---
`onFormieLoaded` | `formie:mount:after`
`onFormieInit` | `formie:mount:after`
`onFormieReady` | `formie:mount:after`
`onBeforeFormieSubmit` | `formie:submit:before`
`onFormieSubmit` | `formie:submit:after`
`onAfterFormieSubmit` | `formie:submit:result`
`onFormieSubmitError` | `formie:submit:result`
`onFormiePageToggle` | `formie:page:navigate:after`
`onFormieValidate` | `formie:stage:validate:before`
`onAfterFormieValidate` | `formie:stage:validate:after`

Some mappings are approximate because the submission flow has changed. Use the event that matches the point in the form lifecycle you need.

These validator event names also remain available while compatibility mode is enabled:

Formie 3 | Formie 4
--- | ---
`formieValidatorInitialized` | `formie:validator:ready`
`formieValidatorDestroyed` | `formie:validator:destroy`
`formieValidatorShowError` | `formie:validator:show-error`
`formieValidatorClearError` | `formie:validator:clear-error`

If you mount Formie yourself, the browser inherits the setting from the rendered form. An explicit `compatibility` mount option overrides it. For standalone HTML without Formie's rendered attributes, use `compatibility: true` or `data-formie-compatibility="true"`. See [Frontend Assets](/frontend/frontend-assets) for custom setups.

### Other PHP Class Names

Replace these older class names before disabling compatibility mode:

Formie 3 | Formie 4
--- | ---
`verbb\formie\base\FormField` | `verbb\formie\base\Field`
`verbb\formie\base\FormFieldInterface` | `verbb\formie\base\FieldInterface`
`verbb\formie\services\PredefinedOptions` | `verbb\formie\services\OptionSources`
`verbb\formie\services\Phone` | `verbb\formie\services\Countries`
`verbb\formie\options\Countries` and other predefined option classes directly in `options` | The matching class in `verbb\formie\options\predefined`

Register predefined-option event listeners on `OptionSources` instead of `PredefinedOptions`. Access the service through `getOptionSources()` instead of the old `predefinedOptions` component. The deprecated `getPredefinedOptions()` method remains callable with compatibility mode off.

### Submission and Form Statuses

Formie 3 submission statuses are now named **Submission Statuses** to distinguish them from the new **Form Statuses**. The old PHP class names and handlers registered on the old service class work while `compatibilityMode` is enabled.

Formie 3 | Formie 4
--- | ---
`verbb\formie\services\Statuses` | `verbb\formie\services\SubmissionStatuses`
`verbb\formie\models\Status` | `verbb\formie\models\SubmissionStatus`
`verbb\formie\records\Status` | `verbb\formie\records\SubmissionStatus`
`verbb\formie\events\StatusEvent` | `verbb\formie\events\SubmissionStatusEvent`
`verbb\formie\controllers\StatusesController` | `verbb\formie\controllers\SubmissionStatusesController`

If your project listens for submission status events, register handlers on `SubmissionStatuses` and type-hint `SubmissionStatusEvent`:

::: code-group
```php [Formie 3]
use verbb\formie\events\StatusEvent;
use verbb\formie\services\Statuses;
use yii\base\Event;

Event::on(Statuses::class, Statuses::EVENT_BEFORE_SAVE_STATUS, function(StatusEvent $event) {
    $status = $event->status;
    // ...
});
```

```php [Formie 4]
use verbb\formie\events\SubmissionStatusEvent;
use verbb\formie\services\SubmissionStatuses;
use yii\base\Event;

Event::on(SubmissionStatuses::class, SubmissionStatuses::EVENT_BEFORE_SAVE_STATUS, function(SubmissionStatusEvent $event) {
    $status = $event->status;
    // ...
});
```
:::

The [status getter and constant renames](#submission-status-methods) can wait until later.

### GraphQL Page Settings

These page-setting names remain available with `compatibilityMode` enabled. Update queries before disabling it.

Formie 3 | Formie 4
--- | ---
`enableJsEvents` | `enableClientEvents`
`jsGtmEventOptions` | `clientEventFields`

### Field Schema Methods

Form builder settings use `defineFormBuilder*Schema()` methods.

::: code-group
```php [Formie 3]
public function defineGeneralSchema(): array
{
    return [
        SchemaHelper::textField([
            'label' => Craft::t('formie', 'Placeholder'),
            'help' => Craft::t('formie', 'The text that will be shown if the field does not have a value.'),
            'name' => 'placeholder',
        ]),
    ];
}
```

```php [Formie 4]
public function defineFormBuilderGeneralSchema(): array
{
    return [
        SchemaHelper::textField([
            'label' => Craft::t('formie', 'Placeholder'),
            'instructions' => Craft::t('formie', 'The text that will be shown if the field does not have a value.'),
            'name' => 'placeholder',
        ]),
    ];
}
```
:::

Schema method changes:

Formie 3 | Formie 4
--- | ---
`defineGeneralSchema()` | `defineFormBuilderGeneralSchema()`
`defineSettingsSchema()` | `defineFormBuilderSettingsSchema()`
`defineAppearanceSchema()` | `defineFormBuilderAppearanceSchema()`
`defineAdvancedSchema()` | `defineFormBuilderAdvancedSchema()`
`defineConditionsSchema()` | `defineFormBuilderConditionsSchema()`

If you built schema arrays manually, update FormKit-style nodes such as `$formkit` to the current `$field` format.

::: code-group
```php [Formie 3]
[
    '$formkit' => 'text',
    'label' => Craft::t('formie', 'Placeholder'),
    'help' => Craft::t('formie', 'Shown when the field has no value.'),
    'name' => 'placeholder',
]
```

```php [Formie 4]
[
    '$field' => 'text',
    'label' => Craft::t('formie', 'Placeholder'),
    'instructions' => Craft::t('formie', 'Shown when the field has no value.'),
    'name' => 'placeholder',
]
```
:::

Even when using `SchemaHelper`, check these schema changes:

- `help` is now `instructions`
- old `if` expressions such as `$get(required).value` should be updated to the current expression format

See [UI Schemas](/developers/ui-schemas) for the current schema syntax. The remaining [field authoring helpers](#field-authoring-helpers) and [value method renames](#field-values) can be updated later, with compatibility mode off.

### Theme Config

With compatibility mode enabled, a public `defineHtmlTag()` override can still supply a tag when the new `defineSlotTag()` implementation returns `null`. Update these remaining custom tags to `defineSlotTag()` before disabling compatibility mode; see [Custom Field Theme Config](/developers/custom-field/overview#theme-config) for the implementation.

This fallback does not replace tags already supplied by a base field or restore `parent::defineHtmlTag()`. The [tag event renames](#field-and-form-slot-tag-events) can wait until later.

### PHP Events

Update listeners for the events that moved to these services:

#### Notifications

`beforeSendNotification` now belongs on the `Notifications` service.

::: code-group
```php [Formie 3]
use verbb\formie\events\SendNotificationEvent;
use verbb\formie\services\Submissions;
use yii\base\Event;

Event::on(Submissions::class, Submissions::EVENT_BEFORE_SEND_NOTIFICATION, function(SendNotificationEvent $event) {
    // ...
});
```

```php [Formie 4]
use verbb\formie\events\SendNotificationEvent;
use verbb\formie\services\Notifications;
use yii\base\Event;

Event::on(Notifications::class, Notifications::EVENT_BEFORE_SEND_NOTIFICATION, function(SendNotificationEvent $event) {
    // ...
});
```
:::

#### Integrations

`beforeTriggerIntegration` now belongs on the `Integrations` service.

::: code-group
```php [Formie 3]
use verbb\formie\events\TriggerIntegrationEvent;
use verbb\formie\services\Submissions;
use yii\base\Event;

Event::on(Submissions::class, Submissions::EVENT_BEFORE_TRIGGER_INTEGRATION, function(TriggerIntegrationEvent $event) {
    // ...
});
```

```php [Formie 4]
use verbb\formie\events\TriggerIntegrationEvent;
use verbb\formie\services\Integrations;
use yii\base\Event;

Event::on(Integrations::class, Integrations::EVENT_BEFORE_TRIGGER_INTEGRATION, function(TriggerIntegrationEvent $event) {
    // ...
});
```
:::

After updating these event listeners, the [submission dispatch helpers](#custom-integration-dispatch) and [field/form tag events](#field-and-form-slot-tag-events) can be updated later; both still work with compatibility mode off.

### Validation Message Translations

With compatibility mode enabled, Formie falls back to supported Formie 3 validation-message keys in `translations/*/formie.php`. Update those keys before disabling the setting; otherwise custom translations can fall back to the default copy.

This fallback only covers the supported plugin validation-message keys below.

#### Front-End Validation Placeholders

Formie-owned validation messages now use `{label}` for the field label placeholder instead of `{attribute}`.

Before disabling compatibility mode, update overrides that target the old `{attribute}` source keys and use `{label}` in translated values. Common source-key changes are:

Formie 3 | Formie 4
--- | ---
`{attribute} cannot be blank.` | `{label} cannot be blank.`
`{attribute} is not a valid email address.` | `{label} is not a valid email address.`
`{attribute} is not a valid URL.` | `{label} is not a valid URL.`
`{attribute} is not a valid number.` | `{label} is not a valid number.`
`{attribute} is not a valid format.` | `{label} is not a valid format.`
`{attribute} must match {value}.` | `{label} must match {value}.`
`{attribute} must be no less than {min}.` | `{label} must be no less than {min}.`
`{attribute} must be no greater than {max}.` | `{label} must be no greater than {max}.`
`{attribute} has an invalid value.` | `{label} has an invalid value.`
`{attribute} must select no less than {min}.` | `{label} should contain at least {min, number} {min, plural, one{option} other{options}}.`
`{attribute} must select no greater than {max}.` | `{label} should contain at most {max, number} {max, plural, one{option} other{options}}.`

If you overrode `{attribute} must be between {min} and {max}.`, provide separate translations for the minimum and maximum number messages above. Compatibility mode uses the old combined translation for both until you replace it.

These strings are included in Formie’s browser translation seed via `Rendering::getBrowserJsTranslations()`. If you append custom strings through the [`modifyBrowserJsTranslations`](/developers/events/form-events#the-modifybrowserjstranslations-event) event, use the new `{label}` placeholders in both the source key and your translated value.

Custom per-field validation overrides in the form builder now live under **Validation** as `validationMessages.{key}` (for example `validationMessages.required` and `validationMessages.unique`). Legacy field `errorMessage` values are migrated to `validationMessages.required` automatically.

If a saved override still contains `{name}` or `{attribute}`, Formie still maps those to `{label}` automatically, but new overrides should use `{label}` directly.

#### Server-Side Unique-Value Messages

The default unique-value validation message source key is now:

```php
'“{label}” must be unique.'
```

If you previously overrode a field-specific unique message via translation files alone, consider using the **Unique Error Message** field on the Validation tab instead (`validationMessages.unique`), which supports `{label}` and other allowed placeholders without requiring a global translation override.

### Payment Webhooks

Existing `processWebhook()` provider overrides and handle-based webhook URLs require compatibility mode. Update them before disabling it.

When updating a `processWebhook()` override, split it into `verifyWebhook()` to authenticate the request and `handleWebhook()` to process the verified event. The old method runs synchronously through the compatibility adapter while compatibility mode is enabled. See [Webhook Evidence](/developers/custom-integration/payment-integration#webhook-evidence) for the implementation contract.

Existing `process-webhook?handle=…` URLs remain routable while `compatibilityMode` is enabled; provider authentication still applies. Change registered endpoints to the integration-UID URL shown by Formie before disabling compatibility mode.

The webhook adapter does not provide the durable receipt handling of the new API. See [Payment Integration](/developers/custom-integration/payment-integration) when updating it. Other [payment method and property renames](#payment-compatibility), including the cancellation adapter, can wait until later.

### Hidden Recipients Values

A hidden Recipients field renders a token of its default recipients, so the email addresses stay out of the page and visitors can't change who receives the notification. Formie 3 templates and submission clients could post email addresses for a hidden Recipients field instead. Formie still accepts them while compatibility mode is enabled, and logs a deprecation warning. With compatibility mode disabled, a hidden Recipients field ignores posted addresses and uses its default.

To set a hidden field's recipients from a template, [populate the field](/templates/populating-forms#recipients) before rendering the form, so the rendered token carries the addresses:

```twig
{% do craft.formie.populateFormValues(form, {
    recipients: entry.contactEmail,
}) %}

{{ craft.formie.renderForm(form) }}
```

## Deprecated Changes

<span id="replacement-reference"></span>

These aliases and automatic conversions work even with `compatibilityMode` disabled. They do not block the initial upgrade or prevent you from turning compatibility mode off. Use the current names when updating custom code and templates.

### Integration Config

Provider metadata (lists, fields, pipelines and channels) is now called `IntegrationConfig`, separate from the settings saved on each form.

Formie 3 | Formie 4
--- | ---
`IntegrationFormSettings` | `IntegrationConfig`
`fetchFormSettings()` | `fetchConfig()`
`getFormSettings()` | `getConfig()`
`getFormSettings(false)` | `refreshConfig()`
`getFormSettingValue($key)` | `getConfigValue($key)`
`EVENT_BEFORE_FETCH_FORM_SETTINGS` | `EVENT_BEFORE_FETCH_CONFIG`
`EVENT_AFTER_FETCH_FORM_SETTINGS` | `EVENT_AFTER_FETCH_CONFIG`
`IntegrationFormSettingsEvent` / `$event->settings` | `IntegrationConfigEvent` / `$event->config`

When updating a provider, return `IntegrationConfig` from `fetchConfig()` and implement `supportsConfigRefresh()` if it supports manual refresh. See [Custom Integrations](/developers/custom-integration/overview) for the current API.

### Integration Method Names

Update method calls using these replacements:

Formie 3 | Formie 4
--- | ---
`populateQueueJobContext()` | `recordDeliveryRequest()`
`getTransaction()` | `refreshPayment()`
`getRefreshJsVariables()` | `getRefreshData()`
Stripe `getReturnUrl($submission)` | `createPaymentReturnUrl($submission)`
`getGraphqlPaymentInputFieldKeys()` | `getGqlPaymentInputFieldKeys()`
`getOptionalGraphqlPaymentInputFieldKeys()` | `getOptionalGqlPaymentInputFieldKeys()`
`OAuthRequest()` | `request()`

When updating a custom provider's **overrides**, use the implementation hooks:

- Replace `populateQueueJobContext()` customisation with `recordDeliveryRequestEvidence()` to supply prepared request evidence; see [Results and Retries](/developers/custom-integration/overview#results-and-retries).
- Replace `getTransaction()` customisation with `refreshPaymentState()` to fetch and save verified provider state. Payment field schema hooks and `getPaymentSubFields()` still accept older untyped return signatures. See [Refresh and Builder Hooks](/developers/custom-integration/payment-integration#refresh-and-builder-hooks). Existing `getTransactionStatus()` calls retain provider-specific handling; use `refreshPayment()` when new code needs to refresh a payment.
- Replace `getRefreshJsVariables()` customisation with `defineRefreshData()` to return refreshed captcha data. Existing `getRefreshJsVariables()` overrides still work, including parent calls. See [Captcha Browser Behaviour](/developers/custom-integration/captcha-integration#browser-behaviour).
- Replace `getConfigRefreshParams()` overrides with `getOptionSourceRefreshParams(string $provider)`, which returns parameters for one option source. See [Refresh Parameters](/developers/custom-integration/integration-option-sources#refresh-parameters). Existing overrides still work through the base fallback.

#### Integration Service Methods

Update service calls and overrides together. The deprecated entry points remain callable, and canonical calls honour older overrides, including parent calls. A canonical override declared on the same or a more-derived class takes precedence. Do not override both spellings for the same operation.

Formie 3 | Formie 4
--- | ---
`getAllIntegrationsForForm()` | `getGroupedBuilderIntegrations()`
`getAllEnabledIntegrationsForForm($form)` | `getEnabledIntegrationRuntimes($form)`
`populateIntegrationFromFormSettings()` | `createIntegrationRuntime()`
`createIntegrationConfig()` | `createProjectConfig()`

Builder choices are different from a form's `FormIntegration` bindings. Runtime creation returns a clone, and `createProjectConfig()` serialises configured connection settings rather than returning fetched `IntegrationConfig` metadata. See [Connections, Bindings and Runtimes](/developers/custom-integration/overview#connections-bindings-and-runtimes).

Provider metadata overrides of `fetchFormSettings()` may continue to call their parent; acquisition returns the compatible `IntegrationFormSettings` model. This also applies to subclasses of native providers. Refresh events run once around acquisition, including for element integrations. When migrating the override, implement `fetchConfig()` and return `IntegrationConfig`.

Existing `sendPayload(): bool` overrides may still return or check their parent result; the deprecated facade preserves boolean behavior while the canonical execution path retains its detailed result. Metadata compatibility also includes `getFormSettings()` and `getFormSettingValue()` read overrides, not only acquisition. A cancelled metadata read still returns `false` through `getFormSettings(false)`, while `getConfig()` and `refreshConfig()` return the previous metadata.

Keep the original `populateContext(): void`, `enforceOptInField(Submission $submission): bool` and `getMappedFieldValue(string $mappedFieldValue, Submission $submission, IntegrationField $integrationField): mixed` signatures in old providers, including subclasses of native providers. The inherited `getFormSettingValue(string $key)` intentionally has no return declaration. Call `populateSubmissionContext($submission)` to prepare submission metadata through an existing context override. Keep the string parameter and its original name in `getMappedFieldValue(string $mappedFieldValue, ...)`; use `resolveMappedFieldValue()` for structured reference slots. Older overrides participate in both single-value and bulk mappings.

For provider implementations, migrate `sendPayload()` overrides to `executePayload()`. For application callers, use the [execution entry point matching the action](/developers/custom-integration/overview#calling-integrations); replacing a direct send with `execute()` does not apply the runner's complete dispatch policy. Web calls to the manual trigger service require permission to save submissions for the submission's form, including through the deprecated method. Custom controllers remain responsible for POST and CSRF requirements.

Custom providers must extend `Integration` or a category base. Registration, connection creation and form binding reject classes that only implement `IntegrationInterface` or `DispatchableIntegrationInterface`, because the execution lifecycle requires the base implementation.

#### Payment Amount Helpers

The base `getAmount()` adapter honours `getPaymentAmount()` overrides and preserves older overrides that call their parent. Stripe and Opayo distinguish API units from displayed currency amounts. Use `getProviderAmount()` for provider API requests and `getPaymentAmount()` for major currency units when replacing `getAmount()` calls.

#### Integration Class Names

Replace `className()` with `getShortClassName()` for a short class name, or use `::class` for a fully qualified class name. Replace `kebabClassName()` with `getClassHandle()` for an implementation handle. See [Method Contracts](/developers/custom-integration/overview#method-contracts) for signatures.

#### Webhook Class Names

Webhook integrations are called Automation integrations. The old names below still work, so an existing custom class keeps running while you update it:

Formie 3 | Formie 4
--- | ---
`verbb\formie\base\Webhook` | `verbb\formie\base\Automation`
`verbb\formie\events\ModifyWebhookPayloadEvent` | `verbb\formie\events\ModifyAutomationPayloadEvent`
`EVENT_MODIFY_WEBHOOK_PAYLOAD` | `EVENT_MODIFY_AUTOMATION_PAYLOAD`
`getWebhookUrl()` | `getEndpointUrl()`
`$event->webhooks` on `RegisterIntegrationsEvent` | `$event->automations`

### Render Options

The `sessionKey` replacement is a [required draft-context update](#scoping-in-progress-submissions). The asset option aliases below remain supported.

Update render options to these names:

Formie 3 | Formie 4
--- | ---
`renderCss` | `includeCss`
`renderJs` | `includeJs`
`outputCssLayout` / `outputCssTheme` | `outputCss`
`outputJsBase` / `outputJsTheme` | `outputJs`

Use `outputCssLocation` and `outputJsLocation` to choose `page-header`, `page-footer`, `inside-form`, or `manual`. See [Render Options](/templates/render-options) for examples.

### Form Templates

Update asset flags in custom Form Templates:

Formie 3 | Formie 4
--- | ---
`outputCssLayout` / `outputCssTheme` | `outputCss`
`outputJsBase` / `outputJsTheme` | `outputJs`

Review [Template Overrides](/theming/template-overrides) when updating custom templates.

### Text Limits

Update custom text-limit configuration for Single-Line Text and Multi-Line Text fields:

Formie 3 | Formie 4
--- | ---
`limitType` | `maxType`
`limitAmount` | `max`

### Sub-Field Label Position

Use the updated casing in custom field configuration:

Formie 3 | Formie 4
--- | ---
`subfieldLabelPosition` | `subFieldLabelPosition`

### Instruction Positions

Update custom configuration to the current instruction-position classes:

Formie 3 | Formie 4
--- | ---
`verbb\formie\positions\FieldsetStart` | `verbb\formie\positions\AboveInput`
`verbb\formie\positions\FieldsetEnd` | `verbb\formie\positions\BelowInput`

### Form Rendering and Assets

Replace asset helpers in templates as shown below. The same method names apply on the PHP Rendering service.

Formie 3 | Formie 4
--- | ---
`craft.formie.renderFormAssets(form)` | `craft.formie.formAssets(form)`
`craft.formie.renderFormCss(form)` | `craft.formie.formAssets(form, { includeJs: false })`
`craft.formie.renderFormJs(form)` | `craft.formie.formAssets(form, { includeCss: false })`
`craft.formie.renderCss()` | `craft.formie.browserAssets({ includeJs: false })`
`craft.formie.renderJs()` | `craft.formie.browserAssets({ includeCss: false })`

See [Frontend Assets](/frontend/frontend-assets) for asset loading examples.

#### Custom Form Tags

`form.configJson` and `data-fui-form` are no longer used. For custom forms that submit to Formie, use the explicit `data-formie-*` attributes and hidden inputs in [Custom Rendering](/theming/custom-rendering).

For forms that post directly to Craft actions such as `users/login`, use the Craft form helper to retain browser validation and inline errors:

::: code-group
```twig [Formie 3]
{{ craft.formie.renderFormAssets(form) }}
<form method="post" data-fui-form="{{ form.configJson }}">
    {{ actionInput('users/login') }}
    {{ csrfInput() }}
    {{ craft.formie.renderPage(form, null, { fieldNamespace: '' }) }}
</form>
```

```twig [Formie 4]
{{ craft.formie.formAssets(form) }}
<form method="post" accept-charset="UTF-8" {{ attr(craft.formie.craftFormAttributes(form)) }}>
    {{ actionInput('users/login') }}
    {{ csrfInput() }}
    {{ craft.formie.renderPage(form, null, { fieldNamespace: '' }) }}
</form>
```
:::

Both fragments assume `form` is your single-page login form. Disable Formie captchas on it and use ordinary HTML inputs. Check that the browser posts `loginName` and `password` at the root of the request. Formie validates the fields in the browser, and Craft handles the submission and server-side errors. Formie’s server-side field validation, captchas, notifications and integrations do not run. Existing CSS-only forms can retain `includeJs: false` and omit the helper to keep native browser validation. See [Craft Forms](/templates/craft-forms) for the full setup and server-side captcha requirements.

### Form Render IDs

Formie 3 | Formie 4
--- | ---
`form.getFormId()` | `form.getRenderId()`
`form.setFormId(id)` | `form.setRenderId(id)`

See [Rendering Forms](/templates/rendering-forms) when rendering multiple instances of a form.

### Submission Values

Formie 3 | Formie 4
--- | ---
`submission.getValueAsString(handle)` | `submission.getFieldValueAsString(handle)`
`submission.getValueAsJson(handle)` | `submission.getFieldValueAsData(handle)`
`submission.getValueForExport(handle)` | `submission.getFieldValueForExport(handle)`
`submission.getValueForSummary(handle)` | `submission.getFieldValueForSummary(handle)`
`submission.getValuesAsJson()` | `submission.getValuesAsData()`

These mappings also apply in PHP. See [Submission Content](/developers/submission-content) for the available output formats.

### Field Templates

Replace `getFrontEndInputTemplatePath()` overrides with `getInputTemplatePath()`:

::: code-group
```php [Formie 3]
public static function getFrontEndInputTemplatePath(): string
{
    return 'my-module/my-field/input';
}
```

```php [Formie 4]
public static function getInputTemplatePath(): string
{
    return 'my-module/my-field/input';
}
```
:::

For additional template variables, use `getInputTemplateVariables()` as shown in [Custom Input Rendering](#custom-input-rendering).

### Field Setting Names

Field configuration accepts the names below and saves their canonical equivalents. If both names are supplied, the canonical key wins. The same mappings apply to subclasses, `setAttributes()` and PHP property access; legacy PHP property access is deprecated. Existing GraphQL setting names remain available as deprecated aliases where those settings are exposed.

| Formie 3 | Formie 4 |
| --- | --- |
| Element fields `limitOptions` | `optionLimit` |
| File Upload `sizeLimit` | `maxFileSize` |
| File Upload `sizeMinLimit` | `minFileSize` |
| File Upload `limitFiles` | `maxFiles` |
| Phone / Address `countryAllowed` | `allowedCountryCodes` |
| Repeater `addLabel` | `addRowLabel` |

The `limitOptions` rename applies only to Element fields; do not rename the selection-count toggle on choice fields.

When updating a subclass, rename its property declarations as well as reads and writes. Legacy declarations remain supported, including defaults and array mutations. A canonical declaration on the same or a more-derived class takes precedence over a legacy default; explicit configuration takes precedence over either. `getSettings()` emits canonical names.

Phone and Address keep `countryAllowed` linked to `allowedCountryCodes`, so existing array operations still work. Saved Repeater `addLabel` translations also remain supported; an explicit `addRowLabel` translation takes precedence.

#### Recipients Display Settings

Recipients accepts its old `multi` / `multiple` configuration during upgrading, but cardinality is determined by `displayType`. It is not emitted as a separate saved setting. Read `displayType` to determine the field's presentation.

### Field Authoring Helpers

#### Field Class Names

Replace `className()` with `getShortClassName()` for a short class name. Use `::class` for the fully qualified field class.

Existing `className()` overrides and parent calls remain supported, including their effect on class helpers, template paths and the Theme Config key. For example, returning `SharedWidget` keeps the default template path `fields/shared-widget`.

Rename the override and its parent call together. A `getShortClassName()` override on the same or a more-derived class takes precedence when Formie resolves the name; direct calls to an old override still run that implementation.

#### Browser Condition Data

Use `getBrowserConditionsJson()` instead of `getConditionsJson()`.

#### Field Template Helpers

Replace `getFrontEndInputTemplatePath()` and `getEmailTemplatePath()` overrides with `getInputTemplatePath()` and `getReferenceBlockTemplatePath()`. Existing overrides also work on native field subclasses, including subfields, and can call their parent implementation. A canonical override on the same class or a more-derived class takes precedence.

#### Field Reference-Block Rendering

Update these public rendering overrides and calls together:

| Formie 3 | Formie 4 |
| --- | --- |
| `getEmailHtml()` | `getReferenceBlockHtml()` |
| `getEmailOptions()` | `getReferenceBlockOptions()` |
| `hasEmailLabel()` | `hasReferenceBlockLabel()` |
| `hasEmailPlaceholder()` | `hasReferenceBlockPlaceholder()` |

The HTML and options methods retain their `(Submission $submission, Notification $notification, mixed $value, array $renderOptions = [])` arguments. Existing overrides and parent calls remain supported on native field subclasses. A canonical override on the same or a more-derived class takes precedence.

#### Browser Module Configuration

`getConfigJson()` only exposes legacy module declarations for old templates; use registered browser modules and the rendering API for new templates.

#### Field Value Type Declarations

Declare value types with protected `defineValueType()` rather than `phpType()` or `defineValueClass()`.

#### Recipients Value Helpers

Replace Recipients `getFakeValue()` and `getRealValue()` calls with `normalizeFieldValue()` and the normalised value's accessors. Use `serializeValueForClientInput()` when you need browser tokens.

### Field Values

Formie 3 | Formie 4
--- | ---
`defineValueAsJson()` | `defineValueAsData()`
`getValueAsJson()` | `getValueAsData()`
`defineValueForVariable()` / `defineValueForVariableRaw()` | `defineValueForReference()`
`getValueForVariable()` / `getValueForVariableRaw()` | `getValueForReference()`
`defineValueForEmail()` | `defineValueForReferenceBlock()`
`getValueForEmail()` | `getValueForReferenceBlock()`
`EVENT_MODIFY_VALUE_AS_JSON` | `EVENT_MODIFY_VALUE_AS_DATA`
`EVENT_MODIFY_VALUE_FOR_EMAIL` | `EVENT_MODIFY_VALUE_FOR_REFERENCE_BLOCK`

Choose the new hook according to where the value appears:

- **Reference text:** implement `defineValueForReference($value, $element = null)` for values inserted into text, such as subject lines. Old variable overrides are not called outside notification contexts, so implement this hook if the same custom output is needed there.
- **Notification blocks:** implement `defineValueForReferenceBlock($value, $notification, $element = null)` and a [reference-block template](#field-reference-block-templates) for richer field output. Callers needing the rendered HTML use `getReferenceBlockHtml($submission, $notification, $value)`.

See [Custom Field Values](/developers/custom-field/overview#normalised-values-and-projections) for the value hooks and their arguments. When a projection reuses the data representation, protected `resolveValueAsData($value, $element = null)` preserves old `defineValueAsJson()` overrides without firing an additional data event. Dedicated projections, such as text conditions, continue to use their own shape.

For a `serializeValue()` override, move the storage conversion into `defineValueForDb()` when updating your field. Code requesting the stored representation calls `serializeValueForDb()`.

`verbb\formie\base\FieldValueInterface` remains as an empty marker so Formie 3 value classes still load. Implement `verbb\formie\fields\values\FieldValueInterface` or extend `BaseFieldValue` when updating them; see [Custom Field Values](/developers/custom-field/overview#normalised-values-and-projections).

### Additional Deprecated Names

Formie 3 | Formie 4
--- | ---
GraphQL `emailValue` | `emailFieldSummaryValue`
GraphQL `includeInEmail` | `includeInEmailFieldSummaries`
`includeInEmailField()` | `includeInEmailFieldSummariesField()`
`emailNotificationValue()` | `emailFieldSummaryValue()`

For field/form `modifyHtmlTag` event replacements, see [Field and Form Slot Tag Events](#field-and-form-slot-tag-events).

### Field Paths

Several field path helpers have clearer names.

Formie 3 | Formie 4
--- | ---
`getFieldKey()` | `valueKey()`
`getErrorKey()` | `errorKey()`
`getFullHandle()` | `handlePath()`
`getFullNamespace()` | `namespacePath()`
`getReservedHandles()` | `Formie::$plugin->getFields()->getReservedHandles()`

::: code-group
```php [Formie 3]
$key = $field->getFieldKey();
$errors = $submission->getErrors($field->getErrorKey());
```

```php [Formie 4]
$key = $field->valueKey();
$errors = $submission->getErrors($field->errorKey());
```
:::

### Field Reference-Block Templates

Reference-block templates replace the old field-level email template hook.

:::: code-group
```php [Formie 3]
public static function getEmailTemplatePath(): string
{
    return 'my-module/my-field/email';
}
```

```php [Formie 4]
public static function getReferenceBlockTemplatePath(): string
{
    return 'my-module/my-field/email';
}
```
::::

### Completion Setting Names

Use these names when updating completion settings:

| Formie 3 | Formie 4 |
| --- | --- |
| `prePopulate` | `prefillQueryParam` |
| Hidden `defaultOption` | `valueSource` |
| `submitActionTab` | `redirectTarget` |
| `submitActionUrl` | `redirectUrl` |
| `submitActionEntry` | `redirectEntry` |
| `submitActionFormHide` | `hideFormAfterSubmit` |
| `submitActionMessage` | `successMessage` |
| `submitActionMessageTimeout` | `successMessageTimeout` |
| `submitActionMessagePosition` | `successMessagePosition` |

When replacing `submitAction: entry` or `submitAction: url`, set `completionBehavior: redirect` and set `completionRedirectSource` to `entry` or `url` respectively.

The GraphQL `submitAction` form setting remains available as an alias. Query `completionBehavior` and `completionRedirectSource` instead.

### Populating Submission Values

Review calls to `craft.formie.populateFormValues()` with `force = true`: forced population applies across pages and resume.

### Settings Method Arguments

Remove the obsolete trailing positional `true` argument from `setSettings()`, `setFieldSettings()` and `setIntegrationSettings()` when updating code; PHP ignores that extra argument.

### Payment Compatibility

Replace direct `Submissions::processPayments()` calls with the submission workflow when processing form submissions.

When updating `getAmount()` and `getPaymentAmount()` calculations, use decimal strings to avoid precision loss.

Formie 3 | Formie 4
--- | ---
`verbb\formie\models\Plan` | `SubscriptionPlan`
`getRedirectUri()` | `getWebhookUrl()`
`nextPaymentDate` | `nextPaymentAt`
`dateSuspended` | `pausedAt`
`dateCanceled` | `cancelledAt`
`dateExpired` | `endedAt`

Replace `cancelSubscription()` provider overrides with `cancelSubscriptionSnapshot()` and return a `SubscriptionSnapshot` describing the provider's resulting state; see [Subscriptions](/developers/custom-integration/payment-integration#subscriptions).

`getPaymentByReference()` and `getSubscriptionByReference()` accept an integration ID to scope lookups. Pass it in updated providers. Payment identifiers alone do not authorise public requests.

### Browser Module PHP Declarations

Existing `getFrontEndJsModules()` declarations are adapted even with compatibility mode off. Replace them with `defineBrowserModules()` when updating your field:

::: code-group
```php [Formie 3]
public function getFrontEndJsModules(): ?array
{
    return [
        'src' => '/assets/my-rating.js',
        'module' => 'MyRating',
        'settings' => ['max' => 10],
    ];
}
```

```php [Formie 4]
use verbb\formie\models\BrowserModule;

protected function defineBrowserModules(): array
{
    return [new BrowserModule([
        'moduleId' => 'my-site:rating',
        'config' => ['max' => 10],
    ])];
}
```
:::

When making this change, update the JavaScript registration's `moduleId` from `legacy:my-rating` to `my-site:rating` too. Both declarations must use the same ID. Choose your own prefix, such as your plugin or site name, before the colon.

See [Build a Custom Module](https://docs.verbb.io/formie/browser/modules/build-a-custom-module) for configuration and supported form types.

### Submission Status Methods

Formie 3 | Formie 4
--- | ---
`Formie::$plugin->getStatuses()` | `Formie::$plugin->getSubmissionStatuses()`
`craft.formie.getStatuses()` | `craft.formie.getSubmissionStatuses()`
`SubmissionStatuses::CONFIG_STATUSES_KEY` | `SubmissionStatuses::CONFIG_SUBMISSION_STATUSES_KEY` (`formie.statuses`)
`Table::FORMIE_STATUSES` | `Table::FORMIE_SUBMISSION_STATUSES`

### Custom Integration Dispatch

Notification sends move to the Notifications service:

Formie 3 | Formie 4
--- | ---
`getSubmissions()->sendNotifications($submission)` | `getNotifications()->sendNotifications($submission)`
`getSubmissions()->sendNotification($notification, $submission)` | `getNotifications()->sendNotification($notification, $submission)`
`getSubmissions()->sendNotificationEmail($notification, $submission)` | `getNotifications()->sendNotificationEmail($notification, $submission)`

For `triggerIntegrations()` and `sendIntegrationPayload()`, choose the replacement according to why the integration is running:

- **Automatic delivery after a submission change:** use `getIntegrationTriggers()->dispatch()` with an `IntegrationTriggerRequest`, as shown below. Workflow extensions can use `dispatchFromWorkflow()`; see [Integration Dispatch and Policies](/guides/integrations/integration-dispatch-and-policies).
- **A deliberate run of one integration:** use `runManualIntegration($integration, $submission)`.
The provider-send service is internal runner plumbing. For application code, choose automatic dispatch or a manual trigger; provider implementations send their HTTP payload through `deliverPayload()` inside `executePayload()`. The deprecated `getSubmissions()->sendIntegrationPayload()` entry point retains its boolean/`IntegrationResponse` return shape, including acknowledged event cancellation.

Do not trigger integrations from a general `Submission::EVENT_AFTER_SAVE` listener: that also catches saves outside the visitor workflow and can bypass re-run rules or duplicate delivery. To customise an integration before it runs, use `Integrations::EVENT_BEFORE_TRIGGER_INTEGRATION` instead. Status-change notifications are already handled by `NotificationTriggers` when their `{submission:status}` condition matches.

The examples below show separate alternatives; choose the call your custom code needs.

::: code-group
```php [Formie 3]
use verbb\formie\Formie;
use verbb\formie\elements\Submission;

$submission = Submission::find()->id(123)->one();

Formie::$plugin->getSubmissions()->triggerIntegrations($submission);

Formie::$plugin->getSubmissions()->sendIntegrationPayload($integration, $submission);
```

```php [Formie 4]
use verbb\formie\Formie;
use verbb\formie\elements\Submission;
use verbb\formie\enums\SubmissionOperation;
use verbb\formie\helpers\IntegrationTriggerEvents;
use verbb\formie\models\IntegrationTriggerRequest;

$submission = Submission::find()->id(123)->one();

// Automatic dispatch (respects re-run policies and orchestration)
Formie::$plugin->getIntegrationTriggers()->dispatch(new IntegrationTriggerRequest([
    'submission' => $submission,
    'operation' => SubmissionOperation::REVISE,
    'triggerEvent' => IntegrationTriggerEvents::CP_SAVE,
]));

// Operator-initiated single integration run
Formie::$plugin->getIntegrationTriggers()->runManualIntegration($integration, $submission);

```
:::

Learn more in [Submission Workflow](/developers/submission-workflow) and [Integration Events](/developers/events/integration-events).

### Field and Form Slot Tag Events

If your project listens for field or form tag-mutation events, switch from the old `htmlTag` names to the canonical `slotTag` names.

Formie 3 | Formie 4
--- | ---
`Field::EVENT_MODIFY_HTML_TAG` | `Field::EVENT_MODIFY_SLOT_TAG`
`ModifyFieldHtmlTagEvent` | `ModifyFieldSlotTagEvent`
`Form::EVENT_MODIFY_HTML_TAG` | `Form::EVENT_MODIFY_SLOT_TAG`
`ModifyFormHtmlTagEvent` | `ModifyFormSlotTagEvent`

:::: code-group
```php [Formie 3]
use verbb\formie\base\Field;
use verbb\formie\elements\Form;
use verbb\formie\events\ModifyFieldHtmlTagEvent;
use verbb\formie\events\ModifyFormHtmlTagEvent;
use yii\base\Event;

Event::on(Field::class, Field::EVENT_MODIFY_HTML_TAG, function(ModifyFieldHtmlTagEvent $event) {
    // ...
});

Event::on(Form::class, Form::EVENT_MODIFY_HTML_TAG, function(ModifyFormHtmlTagEvent $event) {
    // ...
});
```

```php [Formie 4]
use verbb\formie\base\Field;
use verbb\formie\elements\Form;
use verbb\formie\events\ModifyFieldSlotTagEvent;
use verbb\formie\events\ModifyFormSlotTagEvent;
use yii\base\Event;

Event::on(Field::class, Field::EVENT_MODIFY_SLOT_TAG, function(ModifyFieldSlotTagEvent $event) {
    // ...
});

Event::on(Form::class, Form::EVENT_MODIFY_SLOT_TAG, function(ModifyFormSlotTagEvent $event) {
    // ...
});
```
::::

See [Field Events](/developers/events/field-events) and [Form Events](/developers/events/form-events) for the current event reference.

## Behaviour Changes

### Field Templates and HTML Purification

Upgrading explicitly enables **Allow Hidden Field Templates**, **Allow Twig in HTML Fields** and **Allow Template Includes in HTML Fields**, and leaves **Require HTML Purification** off. This preserves existing field behavior, including each HTML field’s Purify Content choice. Previously configured values and `config/formie.php` overrides are respected. New installs use the opposite defaults.

Review these controls in **Settings → Field Types and Restrictions** before tightening them. Disabling Hidden templates makes their computed values empty while still ignoring posted input; disabling HTML Twig suppresses output from fields configured for Twig. Stored source is retained, but affected forms must switch away from disabled modes before they can be saved. Disabling includes rejects those Twig calls. Requiring purification can remove markup that existing fields previously allowed. Clear rendered-form caches after changing the policy. PDF filename templates remain unchanged.

### Changes at a Glance

Stored form settings and content are migrated automatically unless a section above calls for a manual edit. You do not need to recreate forms or resave every submission.

Formie 3 | Formie 4
--- | ---
**Settings → Spam** and **Settings → Captchas** | **Spam Protection**
**Settings → Statuses** | **Settings → Submission Statuses**; form statuses are a separate feature.
Session-based form progress | Database-backed progress and separate links for resuming drafts and editing completed submissions.
Integration field-mapping tokens | Migrated reference values; existing notification and form tokens retain compatibility parsing.

Custom frontends should review [Frontend Assets](/frontend/frontend-assets) when adopting the browser packages.

### Dropdown Placeholders

Dropdown fields have a **Show Placeholder** setting. Existing Dropdown fields keep their option rows and selections, and the setting stays off unless the field already had a placeholder configured. If you turn it on for a field that already has an empty option, remove that row if you only want one prompt. See [Dropdown](/fields/dropdown).

### Address Auto-Complete

Answers saved in an Address field's auto-complete input are kept, and still appear in exports and emails. The field's **Auto-Complete** sub-field only appears in its settings when an address provider is enabled. To use it again, enable a provider, open the Address field, turn on **Auto-Complete**, choose the provider and re-enter its label and placeholder. Until then, the saved answer doesn't appear on the control panel edit screen.

### Files on Deleted Submissions

On forms set to delete file uploads, Formie 3 deleted files as soon as a submission was deleted. Formie 4 keeps them while the submission is in the trash, so restoring it brings its files back. They're deleted when the submission is deleted permanently, or when Craft's garbage collection purges it from the trash.

### Categories Sources

Categories fields use their saved **Sources** again, including **All** and several groups. A field that offered one group in Formie 3 keeps that group. Tick more sources, or **All**, to widen it.

### Spam Protection

The [removed captcha types](#removed-legacy-captchas) are replaced automatically by Honeypot, Minimum submit time and Replay protection guards. All three are enabled by default, with a three-second minimum submit time. They apply to every form, and standard rendering supplies the required inputs.

Requests a guard rejects are no longer saved as spam submissions, even with **Save Spam Submissions** on. In Formie 3, a filled-in Honeypot field created a submission marked as spam that you could review in the control panel. Formie 4 rejects the request before any submission exists and writes the reason to the Formie log (`storage/logs/formie-*.log`). If you checked spam submissions for honeypot catches, check the log instead. **Save Spam Submissions** still applies to spam rules and captcha providers.

Review **Formie → Spam Protection → Spam Rules → Submission Guards** after upgrading, and follow [Local Spam Protection Settings](#local-spam-protection-settings) when deploying to other installations.

### Encrypted Submission Fields

You can activate the dedicated Formie field-content key after upgrading; existing encrypted fields use their previous format until you activate the new key.

Before enabling encryption on another field, generate `FORMIE_ENCRYPTION_KEY` with `php craft formie/encryption/generate-key`. The command saves the key to the project’s configured `.env` file; use `--stdout` if another system manages the environment. Store the same key in every environment that must read copied submissions. Deploy and restart all web and queue processes before running `php craft formie/encryption/activate`. Make a verified database backup, then follow the [submission content encryption commands](/developers/console-commands#submission-content-encryption) to convert existing values. See [Content Encryption](/submissions/content-encryption) for key management.

Keep `FORMIE_SECURITY_KEY` and the previous Craft security key available until conversion is complete if the site has used both. You can supply old keys temporarily through `FORMIE_ENCRYPTION_PREVIOUS_KEYS`. Formie preserves and locks any value it cannot decrypt instead of displaying it as blank or overwriting it during a resave.

### Signature Image URLs

Signature images in new emails use signed URLs. Emails sent by Formie 2 or 3 contain unsigned Signature image URLs, and the upgrade marks those submissions so their images keep loading while `allowLegacySignatureImageUrls` is enabled, which is the default. Set it to `false` once those older emails no longer need to show their Signature images:

```php
// config/formie.php
return [
    'allowLegacySignatureImageUrls' => false,
];
```

### Production Settings Permissions

Settings permissions cover tools available with admin changes disabled, including import/export, support, encryption status, synced field usage and viewing scheduled reports. Project configuration, such as form groups, defaults, statuses and templates, requires a Craft administrator in an environment with admin changes enabled.

Upgrade migrations remove the retired configuration grants. Existing blanket settings grants become explicit production-page permissions and separate spam-rule and CAPTCHA management permissions. Existing scheduled-report management grants become **View scheduled reports** and **Send scheduled report test emails**. Direct user assignments, group assignments and their project-config entries are migrated; existing import and export grants remain independent.

### Reports and Submission Export

The submissions index **Export…** button now opens a dialog filled in from your current view, instead of Craft’s exporter menu. Adjust the settings if needed and export in any report format; you don’t need a saved report. Craft’s Raw and Expanded exporters no longer apply to submissions. Saved filters, charts and scheduled delivery are under **Formie → Reports**. See [Export Submission Data](/submissions/submissions#export-submission-data) and [Reports](/reports/reports).

Report access is separate from submission management. Update editor permissions under **Settings → Users → {group} → Formie**:

| Permission | Purpose |
| --- | --- |
| **Access reports** | Open **Formie → Reports** and run saved reports |
| **Export submissions** under **Access submissions** | Export from the submissions index without Reports access |
| **Export submissions** under **Access reports** | Export from reports and the submissions index (without full manage access) |
| **Manage reports** | Create, edit, delete reports; includes export |
| **View scheduled reports** | Inspect saved deliveries under **Settings → Scheduled Reports** |
| **Send scheduled report test emails** | Send a saved scheduled report to your own email address |

Reports and scheduled reports are stored in each installation’s database rather than project config, so **Manage reports** users can create and change reports on production. Only administrators can change a report with scheduled deliveries, and only administrators can edit schedules.

If you installed an earlier Formie 4 release, your reports and schedules move into the database automatically when you upgrade, keeping their last sent dates. There’s nothing to run or deploy. After that, each environment keeps its own copies, and project config no longer deploys them. The old `formie.reports` and `formie.scheduledReports` entries stay in your project config files, but nothing reads them.

Reports deployed through project config saved their forms as database IDs, which can differ between environments. A report that points at a missing form shows a warning, but an ID that matches a different form can’t be detected, so check the forms selected on any deployed reports, especially those with scheduled deliveries.

### Static Caches

Static-cache handling has changed. Formie can refresh request-specific tokens for statically cached forms when the `staticCacheRefreshOnLoad` plugin setting is enabled, and it assumes static-cache handling is needed when Blitz is installed and enabled.

```php
// config/formie.php
return [
    'staticCacheRefreshOnLoad' => true,
];
```

You no longer need to include a JavaScript snippet to refresh the tokens.

See [Cached Forms](/frontend/cached-forms) and [Configuration](/get-started/configuration).

Purge cached form HTML on deployment so recipients, Summary fields and editing flows receive current tokens. Custom Summary refresh requests must send the issued token; Summary tokens expire after seven days, so refresh cached forms within that period. Regenerate saved Summary and Signature links by rendering the form or requesting a fresh URL. Multiple web servers must share the database and Formie security key.

### Save and Continue Later

Save & Continue links now resume database-backed drafts across browsers. Automatic page saving remembers the visitor’s browser without creating a shareable link. Draft-resume links and completed-submission edit links are separate.

Review [Save & Continue Later](/forms/save-continue-later) if you customise save buttons, draft handling or retention.

Related settings include:

Setting | Use
--- | ---
`submissionStateRetentionDays` | How long stored submission state is retained.
`saveResumeTokenTtlDays` | How long resume links remain valid.

Custom clients and edit templates also need the [continuity and upload changes](#continuity-and-upload-upgrade-actions).

### Portable Forms and Synced Fields

Review the import preview and verify shared-field links afterwards. If a stencil’s synced field cannot be found, Formie creates an independent copy of the field. Unknown or unregistered field types retain their settings as Missing Fields; restore and register the owning extension before recovery.

Keep instance IDs/UIDs and handle-based input names; do not replace them with shared definition IDs. See [Shared and Per-Form Settings](/developers/custom-field/overview#shared-and-per-form-settings) when adapting custom field settings or translations.

Replace the deprecated `syncId` PHP/config property with `definitionId` and `isSynced`; portable links use `syncedDefinitionUid`. Custom export tools should preserve `schemaVersion`, `formieVersion` and field references.

### Automation Test Payloads

Move sample sends out of `fetchFormSettings()` or `fetchConfig()` into `sendTestPayload()` when updating the integration, so metadata refresh does not send an unwanted request. The builder's test action now invokes `sendTestPayload()` separately through the integration's normal execution hook.

### Integration API Error Policies

Review **API Error Handling** under **Advanced** on the **Provider** tab of each Mailchimp or Campaign Monitor connection under **Formie → Integrations → Email Marketing**. Error-handling choices now belong to each connection. Existing global choices and `integrationApiErrorHandling` config values remain fallbacks until the connection saves its own choices. Stored action identifiers, including `logInfo`, are unchanged. Without an override, API rate limits fail delivery and known subscriber rejections log a warning and skip delivery.

The `rejected` category is limited to recognised subscriber rejections. Campaign Monitor's repeated-subscription response belongs here even when its error code is `429`; actual API request limits use `rate_limited`. Mapping and other unrecognised validation errors belong to `failure`. If you previously used a broad skip policy for validation errors, review those categories before relying on the same behaviour.

Policy-approved skips are recorded as `skipped`, including custom or stored results that used `failQueue: false` with a failed, rejected or unknown status. They allow the queue job to complete but do not satisfy conditions requiring a successful delivery. Completed jobs disappear from the queue; warning and informational policy logs include the form, submission, action and provider error for troubleshooting.

### Integration Delivery Storage

Existing providers returning `bool` or `IntegrationResponse` still work through a compatibility adapter. Update to `IntegrationResult` when you want detailed delivery results. A legacy `false` result is a failure, and clicking **Retry** runs it again.

After upgrading, check **Diagnostics** on failed jobs in **Utilities → Queue Manager**, fix the cause if needed, and click **Retry**. See [Custom Integrations](/developers/custom-integration/overview#results-and-retries) for the provider API.

### Integration Scope

Existing integrations remain project integrations after upgrading, so their configuration continues to deploy through Craft’s project config. In the integration list, these connections display **Project** in the **Scope** column.

For new connections, **New Integration** creates an instance-level integration. Choose **New project integration** from the arrow beside the button to continue managing new connections through project config. See [Integrations and Project Integrations](/integrations/overview#integrations-and-project-integrations) for permissions, deployment and credential handling.

### Integration Connection Checks

`checkConnection()` now returns `false` when the connection status is `fail`.

### Payment History

Reconcile legacy payments that migrate to `unknown` because their outcome could not be determined. Contradictory subscription flags also become `unknown`, with the original flags retained in history.

Formie 3 subscription payment rows remain monetary history because they cannot reliably be separated into setup attempts and charges. Stripe automatic collection owns invoice charging; Formie observes the result rather than issuing an additional payment request for `invoice.created`.

Existing `deleteSubscription()` and `deleteSubscriptionById()` calls now archive the subscription and preserve its financial history. Review custom code that depended on physical deletion.

Payments and subscriptions saved before the upgrade may have no verifiable merchant account. Status lookups and cancellation stay blocked for them until you check the original resource in the merchant account and run `formie/payments/verify-account`.

Use the [payment console commands](/developers/console-commands) to inspect and reconcile unresolved outcomes and verify accounts before retrying.

### New and Renamed Settings

If your project keeps a full `config/formie.php`, review these settings and the [save/resume settings](#save-and-continue-later):

Setting | Use
--- | ---
`compatibilityMode` | Enables Formie 3 compatibility shims, including supported browser events. Defaults to `true`.
`allowLegacySignatureImageUrls` | Keeps unsigned Signature images in emails sent by Formie 2 or 3 loading. Defaults to `true`. See [Signature Image URLs](#signature-image-urls).
`staticCacheRefreshOnLoad` | Enables token refresh support for static-cache setups that are not auto-detected.
`setOnlyCurrentPagePayload` | Limits front-end page payload behaviour to the current page.
`anonymousFormBootstrapRateLimit` | Rate limit for anonymous form bootstrap requests.
`anonymousFormRefreshRateLimit` | Rate limit for anonymous token refresh requests.
`anonymousFormRateWindowSeconds` | Rate-limit window used by the anonymous request limits.
`useCssLayers` | Outputs Formie's CSS using CSS layers when enabled.

Remove `enableGatsbyCompatibility` from your config when convenient; Formie ignores this obsolete setting.

See [Configuration](/get-started/configuration) for the current config shape.
