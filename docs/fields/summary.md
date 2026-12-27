# Summary

Use Summary when the form should show a review of entered values before final submission.

Summary is a cosmetic field, not a normal input field. It is most useful near the end of a multi-page form where someone should confirm their answers before finishing.

## Review Answers Before Sending

On a multi-page form, place a Summary field on the final review page. Enter test answers on earlier pages, then check the summary before submitting. Go back, change an answer and return to confirm it updates. The summary displays answers; the final submit still needs to validate and save the form.

## Key Settings

- **Description** - Add text above the answers, such as a reminder to check them before sending.
- **Page placement** - Place the summary near the end of a multi-page form when the user can still go back and edit values.

## Submitted Value

Summary is cosmetic and does not save a normal submitted value. It reflects other field values using Formie’s normal value formatting.

## Theme Config

The Summary field can be targeted with the `summary` theme config key.

See [Summary Field theme config](/reference/theme-tag-reference#summary-field) for the full list of field-specific theme tags.

```twig
{{ craft.formie.renderForm('contactForm', {
    themeConfig: {
        summary: {
            fieldSummaryContainer: {
                attributes: {
                    class: 'my-summary-container',
                },
            },
            fieldSummaryBlock: {
                attributes: {
                    class: 'my-summary-block',
                },
            },
        },
    },
}) }}
```

`fieldSummaryContainer` wraps the whole summary, and `fieldSummaryBlock` wraps each answer with its label. Use theme config for class and attribute changes. Use a template override only when the summary layout needs to change.

For full Tailwind, Bootstrap and other framework examples, see [Formie theme configs](https://github.com/verbb/formie-theme-configs).

## Front-End Reference

Summary output should stay in sync with the current submission state. If you customise rendering, keep Formie’s front-end JavaScript available so dynamic values can refresh correctly.

- [Summary](https://docs.verbb.io/formie/browser/ui-reference/fields/summary)

## Related Fields

- Use [Calculations](/fields/calculations) when the form needs a derived value, not a review block.
