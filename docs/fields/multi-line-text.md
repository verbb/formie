# Multi-Line Text

Use Multi-Line Text when the answer can run across several lines.

Use it for comments, messages, longer explanations, and notes. If the answer should stay short and fit on one line, use Single-Line Text instead.

## Key Settings

- **Placeholder** - Show example text before the user enters a value.
- **Default value** - Pre-fill the field for new submissions.
- **Character or word limits** - Enforce minimum and maximum response length.
- **Rich text** - Allow formatted content instead of plain text.
- **Paste as Plain Text** - With rich text enabled, remove the formatting from anything a visitor pastes in, such as text copied from Word or a website.
- **Input Attributes** - Add HTML attributes to the textarea. To change its height, add an attribute named `rows` with the number of lines to show, such as `6`.

## Submitted Value

Multi-Line Text stores text content. With rich text disabled, treat the value as plain text. With rich text enabled, expect formatted content and account for that in emails, exports, integrations and template output.

When querying or saving submissions through GraphQL, the field handle is used as the field name. Query the form’s `formFields` and include `inputTypeName` if you need to confirm the generated input type for a specific form.

## Theme Config

The Multi-Line Text field can be targeted with the `multiLineText` theme config key.

See [Multi-Line Text Field theme config](/reference/theme-tag-reference#multi-line-text-field) for the full list of field-specific theme tags.

```twig
{{ craft.formie.renderForm('contactForm', {
    themeConfig: {
        multiLineText: {
            fieldInput: {
                attributes: {
                    class: 'my-textarea',
                },
            },
            fieldLimit: {
                attributes: {
                    class: 'my-text-limit',
                },
            },
        },
    },
}) }}
```

Use theme config for class and attribute changes. Use a template override only when the textarea or rich-text markup needs to change.

For full Tailwind, Bootstrap and other framework examples, see [Formie theme configs](https://github.com/verbb/formie-theme-configs).

## Front-End Reference

- [Multi Line Text](https://docs.verbb.io/formie/browser/ui-reference/fields/multi-line-text)

## Related Fields

- Use [Single-Line Text](/fields/single-line-text) for shorter answers.
- Use [HTML](/fields/html) for cosmetic formatted content inside the form.
