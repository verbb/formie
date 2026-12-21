# Buttons

Buttons let visitors submit a form, move between pages or save their progress.

Use this page to inspect default button styles, alignment behaviour, and loading-state hooks.

## Preview

<FormiePreview src="../examples/buttons.preview.ts" />

## Button Variants

<FormiePreview src="../examples/buttons-variants.preview.ts" />

The shipped theme includes these common button variants:

| Class | Purpose |
| --- | --- |
| `formie-button` | Base button styling |
| `formie-button-primary` | Primary action treatment |
| `formie-button-secondary` | Secondary action treatment |
| `formie-button-ghost` | Low-emphasis action treatment |
| `formie-button-icon` | Icon-only button treatment |

Action-role classes also exist for default ordering and layout:

- `formie-button-back`
- `formie-button-submit`
- `formie-button-save`

Submit, back and save buttons wrap their text in a `formie-button-label` element, so you can style the label separately from the button. In server-rendered forms, change or remove it with the `buttonLabel` [theme tag](https://verbb.io/craft-plugins/formie/docs/v4/reference/theme-tag-reference).

## Browser Attributes

Useful button-level hooks include:

| Attribute | Purpose |
| --- | --- |
| `data-formie-action="submit"` | Submit action button |
| `data-formie-action="back"` | Back action button |
| `data-formie-action="save"` | Save action button |
| `data-formie-button-label` | Label inside a submit, back or save button |
| `data-formie-loading="true"` | Loading state marker |
| `data-formie-loading-indicator` | Loading indicator style metadata |
| `data-formie-loading-text` | Loading text metadata |

Group-level alignment uses:

| Attribute | Purpose |
| --- | --- |
| `data-formie-page-buttons` | Page button wrapper |
| `data-formie-buttons-position` | Alignment and split-layout contract |

Common position values include `left`, `right`, `center`, `left-right`, `save-right`, and `save-left`.

## Button Positions

<FormiePreview src="../examples/buttons-positions.preview.ts" />

Button groups use `data-formie-buttons-position` to control alignment and save-button placement.

## Loading State

<FormiePreview src="../examples/buttons-loading.preview.ts" />

During an active submit cycle, Formie sets loading state on the active form and submitter. Keep those attributes intact if you replace button markup.

## Accessibility Notes

- Buttons use `:focus-visible` styling from the theme token set.
- Loading buttons remain visually active but should continue to communicate action state clearly.
- Disabled buttons rely on reduced opacity plus disabled semantics.
