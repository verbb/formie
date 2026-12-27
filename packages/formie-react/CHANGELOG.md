# Changelog

## Unreleased

## 4.7.0 - 2026-12-27

### Changed
- Released alongside Formie 4.7.0 with no changes to this package.

## 4.6.2 - 2026-12-24

### Changed
- Released alongside Formie 4.6.2 with no changes to this package.

## 4.6.1 - 2026-12-22

### Changed
- Released alongside Formie 4.6.1 with no changes to this package.

## 4.6.0 - 2026-12-18

### Changed
- Released alongside Formie 4.6.0 with no changes to this package.

## 4.5.0 - 2026-12-11

### Changed
- Released alongside Formie 4.5.0 with no changes to this package.

## 4.4.0 - 2026-12-04

### Changed
- Released alongside Formie 4.4.0 with no changes to this package.

## 4.3.0 - 2026-12-02

### Changed
- Released alongside Formie 4.3.0 with no changes to this package.

## 4.2.1 - 2026-11-30

### Changed
- Released alongside Formie 4.2.1 with no changes to this package.

## 4.2.0 - 2026-11-28

### Fixed
- Fixed forms failing to draw in development builds, such as the Vite and Next.js dev servers, with “Calling `require` for "react"” or “dynamic usage of require is not supported”. The package now imports `react/jsx-runtime` from your project instead of bundling its own copy.

## 4.1.0 - 2026-11-24

### Changed
- Released alongside Formie 4.1.0 with no changes to this package.

## 4.0.11 - 2026-11-21

### Added
- Added `data-formie-field-required="true"` to the wrapper of a required field and `aria-required="true"` to its control (the radio group for Radio fields), so themes can style required fields and screen readers announce them. ([#3139](https://github.com/verbb/formie/issues/3139))
- Added `field` to the props passed to slot components, so a custom label can show its own required marker. ([#3139](https://github.com/verbb/formie/issues/3139))
- Added `inputId`, `labelId` and `instructionsId` to custom `Field` components and field components, so a custom label can point at the field’s control. ([#3140](https://github.com/verbb/formie/issues/3140))
- Added Address Country, Date dropdown parts, Group, Table, Recipients and Section fields, and Entries, Categories and other element fields, which showed “Unsupported field type”. Fields without a control of their own use the `dropdown`, `radio` or `checkboxes` renderer, so a component registered for one of those renders them too. Element fields send a list of IDs from all three.
- Added `role="alert"` to the form error summary and error message, and `role="status"` to the completion message. Focus moves to the first invalid field, then to these messages, and to the new page after a page change.
- Added the page title (`.formie-react-page-title`) for forms that turn on **Display Current Page Title**, and the progress bar (`.formie-react-progress`, with `role="progressbar"` and `data-formie-progress-state`) for multi-page forms that turn on **Display Page Progress**, placed and worked out as in server-rendered forms. The page is named by its title. A custom `Page` component renders its own title, using `showsClientPageTitle()` from `@verbb/formie-core`.
- Added `autocomplete` to inputs that have an autocomplete hint, and kept labels in the **Hidden** position in the page, visually hidden, so they still name their control.
- Added the limit counter (`.formie-react-limit`, with `data-formie-limit-text`) under text fields with a maximum, which shows how many characters or words are left, as in server-rendered forms. Text limits are now checked before the form submits. ([#3146](https://github.com/verbb/formie/issues/3146))
- Added the chosen country’s subdivisions to **State / Province** in Address fields with **Input Mode** set to **Dropdown when available**. It takes the name the country uses for them, such as Prefecture, and hides for countries that don’t use them. ([#3146](https://github.com/verbb/formie/issues/3146))

### Changed
- Field labels now point at their control with `for` instead of the control repeating the label in `aria-label`, and field instructions describe the control with `aria-describedby`. Controls rendered inside a custom `Field` component keep their `aria-label`. ([#3140](https://github.com/verbb/formie/issues/3140))
- Radio options are now grouped with `role="radiogroup"` and Checkboxes options with `role="group"`, each named by the field label. The Agree checkbox is wrapped in `.formie-react-agree` named by the field label, and keeps its description as its own label. ([#3140](https://github.com/verbb/formie/issues/3140))
- Name, Address, Date, Group, Repeater and Table fields now group their controls with `role="group"`, named by the field label.
- The file list of a File Upload field now uses `formie-react-file-list` instead of the field errors class.
- Repeater and Table **Remove** buttons are now named “Remove row 1”, “Remove row 2” and so on, and Repeater, Table and Signature buttons use the text the server translates for the site.
- A field’s label, instructions and errors now go where its **Label Position**, **Instructions Position** and **Error Message Position** put them, as in server-rendered forms. The field wrapper has `data-formie-label-position`, `data-formie-instructions-position` and `data-formie-error-position`, and a label on the left or right sits beside `.formie-react-field-content`, which holds the rest. ([#3146](https://github.com/verbb/formie/issues/3146))

### Fixed
- Fixed Address fields with an auto-complete provider stopping the form from being submitted. Each part now carries the `data-formie-address-*` marker providers look for, the auto-complete input renders in `.formie-react-address-autocomplete` with **Use my location** when it’s turned on, and the address the provider fills is saved. ([#3146](https://github.com/verbb/formie/issues/3146))
- Fixed File Upload fields with the **Upload Manager (Advanced)** display type showing a plain file input. They now show the Upload Manager in `.formie-react-upload-manager`, which uploads each file as soon as it’s chosen and submits the finished uploads. ([#3146](https://github.com/verbb/formie/issues/3146))
- Fixed Dropdown, Recipients and element fields with **Use Searchable Dropdown** showing a plain select. They now render the select the searchable dropdown attaches to, in `.formie-react-combobox`. ([#3146](https://github.com/verbb/formie/issues/3146))
- Fixed Date fields with the **Calendar (Advanced)** display type showing separate date and time inputs. They now render the input the date picker attaches to in `.formie-react-date-picker`, or the start, end and picker inputs in `.formie-react-date-range-picker` for date ranges, and the field label names the picker. ([#3146](https://github.com/verbb/formie/issues/3146))
- Fixed Multi-line Text fields with **Use Rich Text Field** showing a plain textarea. They now render the editor container and hidden textarea the rich text editor attaches to, in `.formie-react-rich-text`, and save its HTML. ([#3146](https://github.com/verbb/formie/issues/3146))
- Fixed Checkboxes fields not showing their “Select all” checkbox (`.formie-react-checkbox-toggle`). It chooses or clears every option that isn’t disabled, and shows as checked once they’re all chosen. ([#3146](https://github.com/verbb/formie/issues/3146))
- Fixed Summary fields showing “Unsupported field type”. They now show the answers saved so far in `.formie-react-summary` once a page is submitted. ([#3146](https://github.com/verbb/formie/issues/3146))
- Fixed Survey fields with the Likert, Rank, Rating, Dropdown, Single-line Text or Multi-line Text display types showing “Unsupported field type”. Likert renders as a table of radios (`.formie-react-likert`), Rank as a list reordered by dragging or with **Move up** and **Move down** buttons (`.formie-react-rank`), and Rating as a radio group of stars that clears when the chosen star is clicked again (`.formie-react-rating`). ([#3146](https://github.com/verbb/formie/issues/3146))
- Fixed Payment fields showing “Unsupported field type”. They now show the provider’s own payment form in `.formie-react-payment`, where the provider’s browser module mounts, for every payment integration. ([#3146](https://github.com/verbb/formie/issues/3146))
- Fixed Phone fields with **Country Enabled** showing a plain input with no country picker. The number input and a hidden country input are now wrapped in `.formie-react-phone`, where the Phone country picker attaches, and the chosen country is sent with the number. Typing a number in any Phone field also replaced the answer with the number alone instead of keeping `{ number, country }`. ([#3146](https://github.com/verbb/formie/issues/3146))
- Fixed Calculations fields never showing their answer, and accepting typing, including in Groups and Repeater rows.
- Fixed Dropdown fields showing their first option while sending no answer, and multi-select Dropdown fields not showing their default options as selected.
- Fixed Radio options having no shared `name`, so arrow keys didn’t move between them in some browsers.
- Fixed Repeater errors showing twice.
- Fixed the Signature pad having no accessible name.
- Fixed `fieldComponents` being called as plain functions, so a component using hooks caused React errors when a condition showed or hid its field. They’re now rendered as React components, so define them outside the component that renders the form, or React remounts them on every render.
- Fixed number values, such as a calculated answer, showing as an empty input.
- Fixed focus moving to the error message on every keystroke after a submit that failed validation, so only the first character typed was kept. Focus now moves once for each submit result.
- Fixed Custom fields wrapping a Craft Link field, or a Maps or Google Maps field, showing a single text input. They now show the same controls as server-rendered forms, including the map, and save the same answer. ([#3146](https://github.com/verbb/formie/issues/3146))

## 4.0.10 - 2026-11-17

### Changed
- Released alongside Formie 4.0.10 with no changes to this package.

## 4.0.9 - 2026-11-13

### Fixed
- Fixed Rich Text, HTML and Heading fields showing an “Unsupported field type” message instead of their content. Rich Text and HTML labels are now hidden unless the field shows them. ([#3116](https://github.com/verbb/formie/issues/3116))

## 4.0.8 - 2026-11-09

### Changed
- Released alongside Formie 4.0.8 with no changes to this package.

## 4.0.7 - 2026-11-05

### Changed
- Changed the `@verbb/formie-*` package versions to match the Formie plugin, so Formie 4.0.7 pairs with version 4.0.7 of each package. The jump from 1.x has no breaking changes, but version ranges such as `^1.0.16` need updating once. ([#3081](https://github.com/verbb/formie/issues/3081))

### Fixed
- Fixed TypeScript errors in projects using NodeNext module resolution.

## 1.0.16 - 2026-10-28

### Changed
- Updated the package build toolchain to Vite 8.3.4.

## 1.0.15 - 2026-10-15

### Changed
- Use `addRowLabel` for repeater button labels in client-rendered field contracts.

## 1.0.14 - 2026-10-08

### Changed
- Report browser-module instances and failures through the shared hydration contract.
- Resolve field browser modules through exact manifest entry references rather than inferred capabilities.
- Clarify that client-rendered forms own their markup and that browser-supplied server-rendered theme config is bounded declarative data.
- Share versioned tri-state conditions and plain-text validation rules across PHP and browser consumers; enforce recursive hidden-value clearing and server-authoritative navigation.
- Preserve exact nested submission error paths, return typed page-transition results, and distinguish skipped side effects from invalid condition configuration.
- Consume the shared completion outcome and preserve the server-owned configuration and query-prefill boundary.
- Consume the canonical versioned client-rendered bootstrap and shared browser-module host with explicit request profiles and staged uploads.

### Fixed
- Render Formie-sanitized rich completion messages as HTML instead of showing their markup as text.
- Keep field error regions mounted without reserving empty layout space, respect Formie's announcement preference, and associate invalid controls with their messages. ([#2954](https://github.com/verbb/formie/issues/2954))
- Give default text controls accessible names and focus the first invalid input after submission.

## 1.0.13 - 2026-07-09

### Changed
- Released alongside the other `@verbb/formie-*` packages to keep versions aligned (@verbb/formie-react).

## 1.0.12 - 2026-07-02

### Changed
- Released alongside the other `@verbb/formie-*` packages to keep versions aligned (@verbb/formie-react).

## 1.0.11 - 2026-06-26

### Changed
- Released alongside the other `@verbb/formie-*` packages to keep versions aligned (@verbb/formie-react).

## 1.0.10 - 2026-06-26

### Changed
- Released alongside `@verbb/formie-browser` and `@verbb/formie-core` to keep package versions aligned, including validation message copy parity updates from the browser and core runtimes.

## 1.0.9 - 2026-06-25

### Changed
- Released alongside `@verbb/formie-browser` and `@verbb/formie-core` to keep package versions aligned, including WCAG 2.2 AA theme contrast updates, Ajax-safe tab link theme keys, payment follow-up handling, locale-formatted payment amount parsing, and headless GraphQL payment follow-up fields.

## 1.0.8 - 2026-06-24

### Changed
- Released alongside `@verbb/formie-browser` to keep package versions aligned, including Survey field modules, client event dispatch updates, and Summary theme config fixes from the browser runtime.

## 1.0.7 - 2026-06-18

### Changed
- Released alongside the other `@verbb/formie-*` packages to keep versions aligned (@verbb/formie-react).

## 1.0.6 - 2026-06-14

### Changed
- Released alongside the other `@verbb/formie-*` packages to keep versions aligned (@verbb/formie-react).

## 1.0.5 - 2026-06-12

### Changed

- Update definition form rendering for Dropdown, Radio, and Checkboxes option availability states (`visible`, `hidden`, `disabled`).
- Update definition form rendering for table column reference support in Calculations fields.

## 1.0.4 - 2026-06-07

### Changed

- Released alongside `@verbb/formie-browser` 1.0.4 to keep package versions aligned, including validation message override and error-position updates from the browser runtime.

## 1.0.3 - 2026-06-06

### Changed

- Released alongside `@verbb/formie-browser` 1.0.3 to keep package versions aligned, including file-upload persistence and submit-readiness updates from the browser runtime.

## 1.0.2 - 2026-06-03

### Changed

- Released alongside `@verbb/formie-browser` 1.0.2 to keep package versions aligned.

## 1.0.1 - 2026-06-02

### Changed

- Update package homepage and documentation URLs.

## 1.0.0 - 2026-06-02

### Added

- Initial public release of React bindings for Formie, including `FormieProvider`, `FormieForm`, and definition-driven field rendering components.
