# GraphQL Form Reference

Use this reference to look up form query arguments, field properties and generated settings types. Start with [Query Forms](/graphql/query-forms) to fetch a form, or [the submission walkthrough](/guides/frontend-headless/graphql-submission-flow-end-to-end) to build a working client. The available fields depend on the form layout and installed field providers.

## Form Queries

The `formieForms`, `formieForm` and `formieFormCount` queries accept Craft’s standard element query arguments, along with Formie’s `handle` argument.

Argument | Type | Description
--- | --- | ---
`handle` | `[String]` | Narrows results by form handle.
`id` | `[QueryArgument]` | Narrows results by element ID.
`uid` | `[String]` | Narrows results by UID.
`title` | `[String]` | Narrows results by title.
`search` | `String` | Narrows results by a search query.
`dateCreated` | `[String]` | Narrows results by creation date.
`dateUpdated` | `[String]` | Narrows results by last-updated date.
`offset` | `Int` | Sets the offset for paginated results.
`limit` | `Int` | Sets the result limit.
`orderBy` | `String` | Sets the sort order.
`fixedOrder` | `Boolean` | Returns results in the order provided by the `id` argument.
`inReverse` | `Boolean` | Reverses the result order.
`archived` | `Boolean` | Narrows results to archived elements.
`trashed` | `Boolean` | Narrows results to soft-deleted elements.
`unique` | `Boolean` | Returns only elements with unique IDs.

## Form Fields

Every form implements `FormInterface`.

Field | Type | Description
--- | --- | ---
`handle` | `String` | The form handle.
`pages` | `[PageInterface]` | The form’s pages.
`rows(includeDisabled: Boolean)` | `[RowInterface]` | The form’s rows.
`formFields(includeDisabled: Boolean)` | `[FieldInterface]` | The form’s fields.
`settings` | `FormSettingsType` | The form’s settings.
`isAvailable` | `Boolean` | Whether the form is available according to scheduling, user checks and other restrictions.

Use `rows` when you need the form’s layout structure. Use `formFields` when you just need the fields, without their row and page positions. Disabled fields are omitted by default; pass `includeDisabled: true` when you need them.

```graphql
{
    formieForm(handle: "contactForm") {
        formFields(includeDisabled: true) {
            label
            handle
            visibility
        }
    }
}
```

Use `formieHtmlForm` for server-rendered HTML or `formieClientForm` for a client-rendered definition and session. [Rendering Forms](/graphql/rendering-forms) explains how to load the markup, tokens and submission details for each approach.

## Form Settings

The `settings` field exposes the form-level settings that commonly affect rendering and submission behaviour.

Field | Type | Description
--- | --- | ---
`displayFormTitle` | `Boolean` | Whether to show the form title.
`displayCurrentPageTitle` | `Boolean` | Whether to show the current page title.
`displayPageTabs` | `Boolean` | Whether to show page tabs.
`displayPageProgress` | `Boolean` | Whether to show page progress.
`progressPosition` | `String` | The progress bar position.
`progressValuePosition` | `String` | The progress value position.
`scrollToTop` | `Boolean` | Whether the form should scroll to the top after submission.
`defaultLabelPosition` | `String` | The default field label position.
`defaultInstructionsPosition` | `String` | The default field instructions position.
`defaultErrorMessagePosition` | `String` | The default position of each field’s validation messages, as a `verbb\formie\positions` class name.
`requiredIndicator` | `String` | How required or optional fields are marked: `asterisk`, `optional` or `required`.
`submitMethod` | `String` | The submit method, such as `page-reload` or `ajax`.
`completionBehavior` | `String` | The completion behavior: `message`, `redirect`, `reload` or `reset`.
`completionRedirectSource` | `String` | The redirect source: `url` or `entry`.
`redirectTarget` | `String` | Whether redirects open in the same tab or a new tab.
`hideFormAfterSubmit` | `Boolean` | Whether to hide the form after success.
`automaticSubmissionState` | `Boolean` | Whether Formie should automatically restore an in-progress submission when the visitor returns.
`successMessageHtml` | `String` | The success message HTML.
`successMessageJson` | `Json` | The success message as stored rich-text JSON (`type: doc`). Variable tags are not resolved.
`successMessageTimeout` | `Int` | The success message timeout, in seconds.
`successMessagePosition` | `String` | The success message position.
`loadingIndicator` | `String` | The loading indicator type.
`loadingIndicatorText` | `String` | The loading indicator text.
`validationOnSubmit` | `Boolean` | Whether to validate on submit.
`validationOnFocus` | `Boolean` | Whether to validate on focus.
`disableSubmitButtonUntilValid` | `Boolean` | Whether the submit button stays disabled until the current page passes validation.
`errorMessageHtml` | `String` | The submit error message HTML.
`errorMessageJson` | `Json` | The submit error message as stored rich-text JSON (`type: doc`).
`errorMessagePosition` | `String` | The error message position.
`redirectUrl` | `String` | The resolved redirect URL.
`redirectEntry` | `EntryInterface` | The redirect entry, when the form redirects to an entry.
`integrations` | `[FormIntegrationsType]` | Enabled integrations for the form.

Integration settings include only values a browser needs to render the form, such as CAPTCHA site keys and display options. Server-side credentials, webhook URLs and other integration destinations are not returned.

## Pages and Rows

Pages expose their label, rows, fields and page settings.

Field | Type | Description
--- | --- | ---
`label` | `String` | The page label.
`rows` | `[RowInterface]` | The page’s rows.
`pageFields(includeDisabled: Boolean)` | `[FieldInterface]` | The page’s fields.
`settings` | `PageSettingsInterface` | Page and button settings.

Rows expose `rowFields(includeDisabled: Boolean)`, which is the list of fields in that row.

```graphql
{
    formieForm(handle: "contactForm") {
        pages {
            label
            pageFields {
                handle
                label
            }
        }
    }
}
```

Page settings include page button labels, conditions, save buttons and client event data.

Field | Type | Description
--- | --- | ---
`submitButtonLabel` | `String` | The submit or next button label.
`backButtonLabel` | `String` | The back button label.
`showBackButton` | `Boolean` | Whether the back button is shown.
`saveButtonLabel` | `String` | The save button label.
`showSaveButton` | `Boolean` | Whether the save button is shown.
`buttonsPosition` | `String` | The page button position.
`submitButtonPlacement` | `String` | Where the submit button appears: `page-footer` or `end-of-last-row`.
`cssClasses` | `String` | CSS classes for the page buttons.
`containerAttributes` | `[FieldAttribute]` | Button container attributes.
`inputAttributes` | `[FieldAttribute]` | Button input attributes.
`enablePageConditions` | `Boolean` | Whether page conditions are enabled.
`pageConditions` | `Json` | Page conditions.
`enableNextButtonConditions` | `Boolean` | Whether next button conditions are enabled.
`nextButtonConditions` | `Json` | Next button conditions.
`enableClientEvents` | `Boolean` | Whether client event payloads are enabled for the page submit.
`clientEvents` | `Json` | The analytics events set up for the page.

## Field Interface

Every field implements `FieldInterface`. Field-specific settings are available with GraphQL inline fragments.

Field | Type | Description
--- | --- | ---
`label` | `String` | The field label.
`handle` | `String` | The field handle.
`reference` | `String` | The field reference that conditions, calculations and other settings use to name the field in `{field:…}` tokens.
`instructions` | `String` | The field instructions.
`instructionsHtml` | `String` | The field instructions as HTML.
`instructionsJson` | `Json` | The field instructions as stored rich-text JSON (`type: doc`).
`required` | `Boolean` | Whether the field is required.
`enabled` | `Boolean` | Whether the field is enabled.
`type` | `String` | The field’s PHP class.
`displayName` | `String` | The field class name without the namespace.
`typeName` | `String` | The field’s GraphQL type name.
`inputTypeName` | `String` | The GraphQL input type to use when creating submissions.
`matchField` | `String` | The handle of another field this value should match.
`placeholder` | `String` | The field placeholder.
`defaultValue` | `String` | The field’s default value, when it can be represented as a string.
`emailFieldSummaryValue` | `String` | The value format used in email field summaries.
`prefillQueryParam` | `String` | The query-string parameter used to prefill the field’s initial value.
`errorMessage` | `String` | The field’s error message.
`labelPosition` | `String` | The label position.
`instructionsPosition` | `String` | The instructions position.
`errorMessagePosition` | `String` | The position of the field’s validation messages, as a `verbb\formie\positions` class name.
`cssClasses` | `String` | Field CSS classes.
`containerAttributes` | `[FieldAttribute]` | Field container attributes.
`inputAttributes` | `[FieldAttribute]` | Field input attributes.
`includeInEmailFieldSummaries` | `Boolean` | Whether the field is included in email field summaries.
`enableConditions` | `Boolean` | Whether field conditions are enabled.
`conditions` | `Json` | Field conditions.
`enableContentEncryption` | `Boolean` | Whether content encryption is enabled for this field.
`visibility` | `String` | The field visibility.

```graphql
{
    formieForm(handle: "contactForm") {
        formFields {
            label
            handle

            ... on Field_Dropdown {
                options {
                    label
                    value
                    isDefault
                }
            }

            ... on Field_Group {
                nestedRows {
                    rowFields {
                        label
                        handle
                    }
                }
            }
        }
    }
}
```

### Matching Conditions to Fields

A field’s `conditions` name the field they depend on with a `{field:…}` token that holds that field’s `reference`, such as `{field:93b12f9a-725f-4986-a115-ad90520555d8}`. The reference isn’t the field’s `uid` or `handle`, so query `reference` on every field, including nested fields in Groups and Repeaters, and match the token against it.

```graphql
{
    formieForm(handle: "contactForm") {
        formFields {
            handle
            reference
            enableConditions
            conditions

            ... on Field_Group {
                fields {
                    handle
                    reference
                }
            }
        }
    }
}
```

The `formieClientForm` query returns each condition already resolved, with the handle of the field it depends on. See [Rendering Forms](/graphql/rendering-forms).

## Field-Specific Settings

These fields are available through inline fragments in addition to the shared `FieldInterface` fields. The generated GraphQL schema remains the source of truth for a project, because element queries and third-party field types can change based on the installed plugins and the form’s field layout.

### Address

Address inherits the nested field settings used by sub-field types.

Field | Type | Description
--- | --- | ---
`nestedRows` | `[RowInterface]` | The field’s nested rows.
`fields` | `[FieldInterface]` | The field’s nested fields.
`subFieldLabelPosition` | `String` | The label position for the sub-fields.

### Agree

Field | Type | Description
--- | --- | ---
`checkedValue` | `String` | The label used in emails, exports, and other string output when the checkbox is checked.
`uncheckedValue` | `String` | The label used in emails, exports, and other string output when the checkbox is unchecked.
`defaultValue` | `String` | The default value as a string.
`defaultState` | `Boolean` | Whether the field is checked by default.
`descriptionHtml` | `String` | The field description HTML.
`descriptionJson` | `Json` | The field description as stored rich-text JSON (`type: doc`).

### Content

Field | Type | Description
--- | --- | ---
`contentHtml` | `String` | The field content as HTML.
`contentJson` | `Json` | The field content as stored rich-text JSON (`type: doc`).

### Calculations

Field | Type | Description
--- | --- | ---
`formula` | `String` | The calculated formula as a JSON string.
`formatting` | `String` | The output formatting mode.
`prefix` | `String` | Text shown before the calculated value.
`suffix` | `String` | Text shown after the calculated value.
`decimals` | `Int` | The number of decimal places.

### Categories

Categories inherits element field settings.

Field | Type | Description
--- | --- | ---
`sources` | `String` | The selected sources as a JSON string.
`source` | `String` | The selected source.
`optionLimit` | `String` | The selectable item limit.
`displayType` | `String` | The front-end display type.
`useSearchable` | `Boolean` | Whether the front-end dropdown is filterable when `displayType` is `dropdown`.
`searchableOptionLimit` | `Int` | How many matching options a filterable dropdown shows at once. `null` shows them all.
`labelSource` | `String` | Where option labels should come from.
`orderBy` | `String` | The element query sort order.
`multi` | `Boolean` | Whether multiple values can be selected.
`layout` | `String` | The option layout.
`defaultValue` | `String` | The default value as a string.
`defaultCategory` | `CategoryInterface` | The default category element.
`categories` | `[CategoryInterface]` | The selectable category elements.
`rootCategory` | `CategoryInterface` | The root category element.

### Checkboxes

Checkboxes inherits option field settings.

Field | Type | Description
--- | --- | ---
`multi` | `Boolean` | Whether multiple values can be selected.
`layout` | `String` | The option layout.
`options` | `[FieldOption]` | The field options.
`limitOptions` | `Boolean` | Whether selected options are limited.
`min` | `Int` | The minimum number of selected options.
`max` | `Int` | The maximum number of selected options.
`toggleCheckbox` | `String` | Whether a select-all checkbox is shown.
`toggleCheckboxLabel` | `String` | The select-all checkbox label.

### Date/Time

Field | Type | Description
--- | --- | ---
`defaultValue` | `String` | The default value as a string.
`displayType` | `String` | The date/time display type.
`collectMode` | `String` | Whether the field collects a single value (`single`) or a date range (`range`). Date range is only available when `displayType` is `datePicker`.
`defaultDate` | `DateTime` | The default date value.
`minDate` | `DateTime` | The minimum allowed date.
`maxDate` | `DateTime` | The maximum allowed date.
`availableDaysOfWeek` | `[String]` | The days a visitor can choose, as day names in the current language.
`datePickerOptions` | `[FieldAttribute]` | Date picker options.

Date range fields expose a form-specific GraphQL content type with `start` and `end` datetime values. Query `inputTypeName` on the field to discover the generated type name.

### Dropdown

Dropdown inherits option field settings.

Field | Type | Description
--- | --- | ---
`multi` | `Boolean` | Whether multiple values can be selected.
`layout` | `String` | The option layout.
`useSearchable` | `Boolean` | Whether the front-end dropdown is filterable.
`searchableOptionLimit` | `Int` | How many matching options a filterable dropdown shows at once. `null` shows them all.
`options` | `[FieldOption]` | The field options.

### Email Address

Field | Type | Description
--- | --- | ---
`blockedDomains` | `[String]` | Domains that cannot be submitted.
`uniqueUserEmail` | `Boolean` | Whether the email address must not belong to an existing user account.

### Entries

Entries inherits element field settings.

Field | Type | Description
--- | --- | ---
`sources` | `String` | The selected sources as a JSON string.
`source` | `String` | The selected source.
`optionLimit` | `String` | The selectable item limit.
`displayType` | `String` | The front-end display type.
`useSearchable` | `Boolean` | Whether the front-end dropdown is filterable when `displayType` is `dropdown`.
`searchableOptionLimit` | `Int` | How many matching options a filterable dropdown shows at once. `null` shows them all.
`labelSource` | `String` | Where option labels should come from.
`orderBy` | `String` | The element query sort order.
`multi` | `Boolean` | Whether multiple values can be selected.
`layout` | `String` | The option layout.
`defaultValue` | `String` | The default value as a string.
`defaultEntry` | `EntryInterface` | The default entry element.
`entries` | `[EntryInterface]` | The selectable entry elements.

### File Upload

File Upload inherits element field settings, except `optionLimit` and `multi`.

Field | Type | Description
--- | --- | ---
`sources` | `String` | The selected sources as a JSON string.
`source` | `String` | The selected source.
`displayType` | `String` | The front-end display type.
`labelSource` | `String` | Where option labels should come from.
`orderBy` | `String` | The element query sort order.
`layout` | `String` | The option layout.
`defaultValue` | `String` | The default value as a string.
`maxFileSize` | `String` | The maximum file size.
`minFileSize` | `String` | The minimum file size.
`maxFiles` | `String` | The file count limit.
`allowedKinds` | `[String]` | Allowed file kinds.
`volumeHandle` | `String` | The upload volume handle.

### Group

Field | Type | Description
--- | --- | ---
`nestedRows` | `[RowInterface]` | The field’s nested rows.
`fields` | `[FieldInterface]` | The field’s nested fields.

### Heading

Field | Type | Description
--- | --- | ---
`headingSize` | `String` | The heading tag size.

### Hidden

Field | Type | Description
--- | --- | ---
`valueSource` | `String` | Where the default value comes from, such as `custom`, `query` or `cookie`.
`queryParameter` | `String` | The query-string parameter to read from.
`cookieName` | `String` | The cookie name to read from.

### HTML

Field | Type | Description
--- | --- | ---
`htmlContent` | `String` | The HTML or Twig content rendered for the field.

### Multi-Line Text

Field | Type | Description
--- | --- | ---
`limit` | `Boolean` | Whether content length limits are enabled.
`min` | `Int` | The minimum length.
`minType` | `String` | Whether the minimum is counted as characters or words.
`max` | `Int` | The maximum length.
`maxType` | `String` | Whether the maximum is counted as characters or words.
`useRichText` | `Boolean` | Whether the field uses rich text.
`richTextButtons` | `[String]` | The enabled rich text buttons.
`uniqueValue` | `Boolean` | Whether the value must be unique.
`autocomplete` | `String` | The input’s HTML `autocomplete` value.

### Name

Field | Type | Description
--- | --- | ---
`nestedRows` | `[RowInterface]` | The field’s nested rows.
`fields` | `[FieldInterface]` | The field’s nested fields.
`subFieldLabelPosition` | `String` | The label position for the sub-fields.
`useMultipleFields` | `Boolean` | Whether the Name field uses multiple sub-fields.

### Note

Notes are only shown to people editing the form.

Field | Type | Description
--- | --- | ---
`noteText` | `String` | The note’s text.
`noteStyle` | `String` | The note’s style: `tip`, `warning`, `info` or `error`.

### Number

Field | Type | Description
--- | --- | ---
`limit` | `Boolean` | Whether numeric limits are enabled.
`min` | `Int` | The minimum value cast to an integer.
`max` | `Int` | The maximum value cast to an integer.
`minValue` | `Float` | The minimum value.
`maxValue` | `Float` | The maximum value.
`decimals` | `Int` | The number of decimal places.

### Payment

Field | Type | Description
--- | --- | ---
`paymentIntegration` | `String` | The payment integration handle.
`paymentIntegrationType` | `String` | The payment integration class.
`providerSettings` | `String` | Provider settings as a JSON string.

### Phone

Field | Type | Description
--- | --- | ---
`countryOptions` | `[CountryOption]` | The available country options.
`countryEnabled` | `Boolean` | Whether the country sub-field is enabled.
`countryDefaultValue` | `String` | The default country value.
`allowedCountryCodes` | `String` | Allowed countries as a JSON string.

### Products

Products inherits element field settings.

Field | Type | Description
--- | --- | ---
`sources` | `String` | The selected sources as a JSON string.
`source` | `String` | The selected source.
`optionLimit` | `String` | The selectable item limit.
`displayType` | `String` | The front-end display type.
`useSearchable` | `Boolean` | Whether the front-end dropdown is filterable when `displayType` is `dropdown`.
`searchableOptionLimit` | `Int` | How many matching options a filterable dropdown shows at once. `null` shows them all.
`labelSource` | `String` | Where option labels should come from.
`orderBy` | `String` | The element query sort order.
`multi` | `Boolean` | Whether multiple values can be selected.
`layout` | `String` | The option layout.
`defaultValue` | `String` | The default value as a string.
`defaultProduct` | `ProductInterface` | The default product element.
`products` | `[ProductInterface]` | The selectable product elements.

### Radio

Radio inherits option field settings.

Field | Type | Description
--- | --- | ---
`multi` | `Boolean` | Whether multiple values can be selected.
`layout` | `String` | The option layout.
`options` | `[FieldOption]` | The field options.
`enableOtherOption` | `Boolean` | Whether visitors can enter their own answer with an “Other” option.
`otherOptionLabel` | `String` | The label of the “Other” option.

### Recipients

Field | Type | Description
--- | --- | ---
`displayType` | `String` | The front-end display type.
`useSearchable` | `Boolean` | Whether the front-end dropdown is filterable when `displayType` is `dropdown`.
`searchableOptionLimit` | `Int` | How many matching options a filterable dropdown shows at once. `null` shows them all.
`options` | `[FieldOption]` | The recipient options.

Through a public schema, the `value` of each option and the field’s `defaultValue` are recipient tokens instead of email addresses, the same as the rendered form uses. Submission values for the field are returned as tokens too, with several selections separated by commas. A private schema with an access token returns the email addresses.

### Repeater

Field | Type | Description
--- | --- | ---
`nestedRows` | `[RowInterface]` | The field’s nested rows.
`fields` | `[FieldInterface]` | The field’s nested fields.
`minRows` | `Int` | The minimum number of rows.
`maxRows` | `Int` | The maximum number of rows.
`addRowLabel` | `String` | The add-row button label.

### Section

Field | Type | Description
--- | --- | ---
`borderStyle` | `String` | The section border style.
`borderWidth` | `Int` | The section border width.
`borderColor` | `String` | The section border colour.

### Signature

Field | Type | Description
--- | --- | ---
`backgroundColor` | `String` | The signature pad background colour.
`penColor` | `String` | The signature pen colour.
`penWeight` | `String` | The signature pen weight.

### Single-Line Text

Field | Type | Description
--- | --- | ---
`limit` | `Boolean` | Whether content length limits are enabled.
`min` | `Int` | The minimum length.
`minType` | `String` | Whether the minimum is counted as characters or words.
`max` | `Int` | The maximum length.
`maxType` | `String` | Whether the maximum is counted as characters or words.
`uniqueValue` | `Boolean` | Whether the value must be unique.
`autocomplete` | `String` | The input’s HTML `autocomplete` value.

### Summary

Summary only exposes the shared `FieldInterface` fields.

### Table

Field | Type | Description
--- | --- | ---
`columns` | `[TableColumn]` | The table columns.

### Tags

Tags inherits element field settings.

Field | Type | Description
--- | --- | ---
`sources` | `String` | The selected sources as a JSON string.
`source` | `String` | The selected source.
`optionLimit` | `String` | The selectable item limit.
`displayType` | `String` | The front-end display type.
`useSearchable` | `Boolean` | Whether the front-end dropdown is filterable when `displayType` is `dropdown`.
`searchableOptionLimit` | `Int` | How many matching options a filterable dropdown shows at once. `null` shows them all.
`labelSource` | `String` | Where option labels should come from.
`orderBy` | `String` | The element query sort order.
`multi` | `Boolean` | Whether multiple values can be selected.
`layout` | `String` | The option layout.
`defaultValue` | `String` | The default value as a string.
`defaultTag` | `TagInterface` | The default tag element.
`tags` | `[TagInterface]` | The selectable tag elements.

### Users

Users inherits element field settings.

Field | Type | Description
--- | --- | ---
`sources` | `String` | The selected sources as a JSON string.
`source` | `String` | The selected source.
`optionLimit` | `String` | The selectable item limit.
`displayType` | `String` | The front-end display type.
`useSearchable` | `Boolean` | Whether the front-end dropdown is filterable when `displayType` is `dropdown`.
`searchableOptionLimit` | `Int` | How many matching options a filterable dropdown shows at once. `null` shows them all.
`labelSource` | `String` | Where option labels should come from.
`orderBy` | `String` | The element query sort order.
`multi` | `Boolean` | Whether multiple values can be selected.
`layout` | `String` | The option layout.
`defaultValue` | `String` | The default value as a string.
`defaultUser` | `UserInterface` | The default user element.
`users` | `[UserInterface]` | The selectable user elements.

### Variants

Variants inherits element field settings.

Field | Type | Description
--- | --- | ---
`sources` | `String` | The selected sources as a JSON string.
`source` | `String` | The selected source.
`optionLimit` | `String` | The selectable item limit.
`displayType` | `String` | The front-end display type.
`useSearchable` | `Boolean` | Whether the front-end dropdown is filterable when `displayType` is `dropdown`.
`searchableOptionLimit` | `Int` | How many matching options a filterable dropdown shows at once. `null` shows them all.
`labelSource` | `String` | Where option labels should come from.
`orderBy` | `String` | The element query sort order.
`multi` | `Boolean` | Whether multiple values can be selected.
`layout` | `String` | The option layout.
`defaultValue` | `String` | The default value as a string.
`defaultVariant` | `VariantInterface` | The default variant element.
`variants` | `[VariantInterface]` | The selectable variant elements.

## Supporting Types

These small object types are reused by field settings throughout the form schema.

### FieldAttribute

`FieldAttribute` is used for custom attributes on fields and page buttons, such as `containerAttributes`, `inputAttributes` and `datePickerOptions`.

Field | Type | Description
--- | --- | ---
`label` | `String` | The attribute name.
`value` | `String` | The attribute value.

### FieldOption

`FieldOption` is used by option-based fields such as Dropdown, Checkboxes, Radio and Recipients.

Field | Type | Description
--- | --- | ---
`label` | `String` | The option label. For optgroups, this is resolved from the optgroup label.
`value` | `String` | The option value. Optgroups return an empty string.
`isOptgroup` | `Boolean` | Whether the row is an optgroup.
`isDefault` | `Boolean` | Whether the option is selected by default.
`disabled` | `Boolean` | Whether the option is disabled.

### CountryOption

`CountryOption` is used by Phone fields for country-code options.

Field | Type | Description
--- | --- | ---
`label` | `String` | The country label.
`value` | `String` | The country value.
`code` | `String` | The country calling code.

### Table Columns

Table field settings expose `columns`, where each column is generated as a `KeyValueType` with these fields.

Field | Type | Description
--- | --- | ---
`heading` | `String` | The column heading.
`handle` | `String` | The column handle.
`width` | `String` | The column width.
`type` | `String` | The table column type.

Table field content also generates a form-specific table row type. The row fields come from the table’s column handles, and the value type depends on the column type.

Column type | GraphQL value type
--- | ---
`date` | `DateTime`
`time` | `DateTime`
`number` | `FormieDecimal`, a decimal number returned as text
`lightswitch` | `Boolean`
Other column types | `String`
