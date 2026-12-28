# Changelog

## Unreleased

### Added
- Added the `formie:global-payments` payment module, which mounts Global Payments’ hosted card form with an access token from Formie. Visitors confirm their card with the form’s own button before submitting. ([#2722](https://github.com/verbb/formie/issues/2722))
- Added an `amount` to the `formie:payment:stripe:confirm` event data. When it differs from the form’s amount, such as after a promotion code, the `formie:stripe` module updates the Payment Element to the PaymentIntent’s amount and submits it again before confirming. ([#2808](https://github.com/verbb/formie/issues/2808))
- Added `paymentMethodTypes`, `hideLink` and `hideWallets` options to the `formie:stripe` module. The Payment Element is limited to the payment methods the server limits the PaymentIntent or subscription to, and Link and the Apple Pay and Google Pay buttons can be hidden. ([#2887](https://github.com/verbb/formie/issues/2887))
- Added the `formie:mapbox` address provider module, which lists Mapbox Search Box suggestions under the Address field’s auto-complete input as an accessible combobox and fills the sub-fields from the picked address, with `formie:address:mapbox:before-init` and `formie:address:mapbox:populate` events. ([#1671](https://github.com/verbb/formie/issues/1671))

### Fixed
- Fixed the `formie:stripe` module ignoring its `hidePostalCode` option. Stripe’s postal code field is now hidden when `billingDetails.billingAddress` can supply the value, which is passed to Stripe when confirming the payment. The unused `hideIcon` option is no longer sent.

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

### Fixed
- Fixed the upload manager module’s files chosen together on a visitor’s first visit being refused on submit, because each upload started a session of its own. Uploads now wait for the first to start the session. This needs the matching `@verbb/formie-core` release. ([#3197](https://github.com/verbb/formie/issues/3197))
- Fixed the upload manager module adding none of the files in a selection or drop that took the field over its file limit. Each file is now checked against the places left, so the ones that fit are added and the field’s message names the rest. ([#3198](https://github.com/verbb/formie/issues/3198))
- Fixed the upload manager module showing Uppy’s English message for a file that’s already in the list. It now goes through Formie’s translations as `“{file}” has already been added.` ([#3200](https://github.com/verbb/formie/issues/3200))
- Fixed the upload manager module losing focus when a file was removed or sorted with the keyboard. Focus now moves to the next file’s remove button, the previous one or the browse button, and stays on a sorted file’s buttons. On a field at its file limit, the browse button gets `aria-disabled="true"` and shows the limit message instead of opening the file chooser, and the dropzone gets `formie-upload-manager-dropzone-full`. Remove and sort buttons are named after their file through the new `Remove {name}`, `Move {name} up` and `Move {name} down` translations. ([#3199](https://github.com/verbb/formie/issues/3199))
- Fixed the conditions module leaving a page’s buttons disabled when its conditions changed during an Ajax submission. It treated the disabled state every button has while submitting as the button’s own. ([#3207](https://github.com/verbb/formie/issues/3207))
- Fixed page tabs not continuing the form’s submission when automatic restore is off, or on a site whose URL has a path. A tab click now sends the form’s `submissionUid` and `siteId`, and keeps the `submissionUid` Formie returns, so a submission started by a tab is continued too. This needs the matching Formie release. ([#3209](https://github.com/verbb/formie/issues/3209))
- Fixed `refreshForCache()` not sending the form’s `draftContextToken` or applying the returned `version`, as the token refresh on load does, so a returning visitor’s first submit on a cached form was refused as a state conflict.

## 4.5.0 - 2026-12-11

### Fixed
- Fixed someone returning to a multi-page form on a statically cached page, after already moving past the first page, having their first submit refused as a state conflict. The token refresh on load now sends the form’s `draftContextToken` and copies the `version` Formie returns into `expectedVersion`. This needs the matching Formie release. ([#3184](https://github.com/verbb/formie/issues/3184))

## 4.4.0 - 2026-12-04

### Fixed
- Fixed the upload manager module binding each new Repeater row’s Upload Manager again from every other Upload Manager on the form, with that field’s settings, so a dropped file was added once per binding. Each row’s field is now bound only by its own module instance. ([#3175](https://github.com/verbb/formie/issues/3175))
- Fixed the upload manager module’s progress labels, remove and sort buttons, fallback upload error and file limit message, and the Uppy restriction and upload failure messages it shows, skipping Formie’s browser translations, so they were always in English. ([#3180](https://github.com/verbb/formie/issues/3180))

## 4.3.0 - 2026-12-02

### Changed
- Released alongside Formie 4.3.0 with no changes to this package.

## 4.2.1 - 2026-11-30

### Changed
- Released alongside Formie 4.2.1 with no changes to this package.

## 4.2.0 - 2026-11-28

### Changed
- The combobox module now styles option group names as headings, with their options indented beneath them, instead of like options.
- The combobox module now marks the chosen option of a single dropdown in the list with a check mark, and keeps Tom Select’s `selected` class on the right option when the list is reopened without leaving the control.
- The combobox module now shows a single dropdown’s clear button beside the dropdown arrow instead of straight after the chosen value. A search now takes the place of the chosen value while it’s typed, and the wrapper has the `formie-combobox-searching` class for as long as the search input has text.

### Fixed
- Fixed AJAX forms set to reset after submission keeping Table rows the visitor added, and Repeater rows and signatures on earlier pages, which were then saved with the next visitor’s submission.
- Fixed Signature fields growing taller for several seconds after they appeared, and a signature started during that time, or while the window was resized, leaving the pad unable to draw until the page was reloaded. The pad is back to its **Signature canvas height** (`--formie-signature-height`, 8rem by default).
- Fixed single dropdowns in the combobox module growing taller after an option was picked, until the visitor clicked elsewhere, when the option’s label left too little room beside it for the search input. The search input now shares the value’s line instead of wrapping below it.
- Fixed multi-select pills in the combobox module sitting slightly higher than the search text beside them, and the control growing taller once it had a pill. Pills are now spaced by the control’s `gap` instead of their own margins.
- Fixed the options in the combobox module’s list using the form’s body text size instead of the control’s (`--formie-control-font-size`).
- Fixed Summary fields staying empty on server-rendered forms mounted from another allowed origin, such as with the React, Vue or Web Components packages.
- Fixed the `dateParts` rule that Date/Time fields put on server-rendered forms being ignored, so their **Min Date** and **Max Date** were only checked once the form was sent. The new `dateParts` validator checks the date once its year, month and day are filled in, shows `messages.dateMin` or `messages.dateMax` under the last date part, and checks the whole date again when any part changes.

## 4.1.0 - 2026-11-24

### Fixed
- Fixed the Stripe and PayPal modules reading a dynamic amount or currency from the field’s ID instead of the field’s value, and reading a field handle that looks like a number or currency code, such as `amount2` or `cur`, as the value itself. ([#3156](https://github.com/verbb/formie/issues/3156))
- Fixed the Stripe and PayPal modules not reading a dynamic amount or currency in client-rendered forms, which have no named inputs to read. Client-rendered forms now give modules the visitor’s answers from the form instance. ([#3156](https://github.com/verbb/formie/issues/3156))
- Fixed the Stripe module giving the Payment Element a tenth of the amount for three-decimal currencies, such as KWD, when the amount or currency is dynamic.
- Fixed the Upload Manager letting a form submit without a file that failed to upload. A failed file now sets `data-formie-upload-manager-failed` on the field’s status input, and the new `uploadManagerFailed` validator asks for it to be removed.
- Fixed client-rendered forms submitting while an Upload Manager file had failed or was still uploading, because they have no browser validator. The module’s `beforeSubmit` hook now stops the submit with the same messages.

## 4.0.11 - 2026-11-21

### Changed
- Client-rendered forms now run the Upload Manager module instead of leaving it to the framework adapter, and add the form’s render ID, upload token and draft context as hidden inputs for modules that talk to Formie. The Upload Manager reads a nested field’s path from `data-formie-upload-field-handle` when the adapter provides it. ([#3146](https://github.com/verbb/formie/issues/3146))
- Client-rendered forms now run the date picker module instead of leaving Date fields to the framework adapter. ([#3146](https://github.com/verbb/formie/issues/3146))
- The Phone country picker now dispatches `formie:field:phone-country:change` from its country input, with the country in `detail.country`, when the country changes. ([#3146](https://github.com/verbb/formie/issues/3146))
- Client-rendered forms now leave Calculations and Table fields to the form state and the framework adapter, instead of running the server-rendered modules on markup they don’t produce.

### Fixed
- Fixed every Stripe module on a form responding to `formie:payment:stripe:confirm`, including Payment fields hidden by conditions. Only a visible Payment field now confirms the payment. ([#3153](https://github.com/verbb/formie/issues/3153))
- Fixed the payment host’s `updateInputs()`, `hasToken()` and `waitForToken()`, and the token check before submitting, using the first matching input in the form rather than the Payment field’s own. With two Payment fields, the second one’s payment ID went to the first field’s input. ([#3153](https://github.com/verbb/formie/issues/3153))
- Fixed the Stripe module destroying its Payment Element a second time when torn down after a completed payment, which logged “Browser module disposal failed”. ([#3153](https://github.com/verbb/formie/issues/3153))
- Fixed Loqate address auto-complete not attaching in client-rendered forms, whose inputs have no names. It now finds an input by id when no input has the namespaced name. ([#3146](https://github.com/verbb/formie/issues/3146))
- Fixed Summary fields in client-rendered forms requesting their content from the current page, which fails when the form is on another site. They now use the action URL in the module config and the form’s request profile. ([#3146](https://github.com/verbb/formie/issues/3146))
- Fixed client-rendered forms ignoring the server’s payment decision, so payments that needed confirmation, such as 3D Secure, or a redirect to the provider’s checkout never continued. The payment provider’s action event is now dispatched after modules finish their own after-submit work, as in server-rendered forms. ([#3146](https://github.com/verbb/formie/issues/3146))
- Fixed the Friendly Captcha v1 and v2 modules treating the widget’s state value, such as `.UNSTARTED`, as a solution, which let the form submit before the challenge was solved. They now start the challenge on submit and wait up to two minutes for the solution. ([#3151](https://github.com/verbb/formie/issues/3151))
- Fixed the Google Places address module keeping the previous `address1` value when a selected place has no street, such as a postcode.
- Fixed Calculations fields in Repeater rows always showing 0 when their formula used another field from the same Repeater, such as `{field:items.qty}`. Each row now reads its own row, and row scopes such as `scope:all` still read every row.
- Fixed Upload Manager file size errors showing a smaller size than the field’s limit, such as 4.8 MB for a 5 MB limit. ([#3143](https://github.com/verbb/formie/issues/3143))
- Fixed searchable dropdowns showing “No results found” and the **Remove** and clear button titles in English instead of the site’s language. ([#3135](https://github.com/verbb/formie/issues/3135))
- Fixed conditions on an element field’s **Title** or **Public URL** never matching, as they compared the selected element’s ID. ([#3133](https://github.com/verbb/formie/issues/3133))

### Added
- Added the `formie:question-captcha` module, which shows the Question captcha’s question and answer input in client-rendered forms and sends the answer with the submission. ([#3146](https://github.com/verbb/formie/issues/3146))

## 4.0.10 - 2026-11-17

### Fixed
- Fixed the progress value sitting on its own line when shown to the left or right of the progress bar.
- Fixed fields without a label, such as headings, being squeezed into the label column when labels are left or right of the input.
- Fixed page tabs on page-reload forms following a link the server rejects, and earlier tab errors staying visible after a successful page change.
- Fixed **Scroll To Top** not returning to the top of the form when moving to another page on AJAX forms.
- Fixed editing a completed multi-page submission saving it from the first page. Forms marked with `data-formie-revise` now change page in the browser, check each page before moving forward, and send every page’s answers with the last page’s save. ([#3126](https://github.com/verbb/formie/issues/3126))

## 4.0.9 - 2026-11-13

### Added
- Added `craftForms()` to initialize inline validation on Craft action forms while preserving native submission.

### Changed
- Upload Manager fields now stop the form from submitting while files are still uploading and ask the visitor to wait, so a submission no longer interrupts an upload. With Disable Submit Button Until Valid, the button stays disabled until uploads finish. ([#3121](https://github.com/verbb/formie/issues/3121))

### Fixed
- Fixed styles that Formie’s JavaScript adds for fields such as Phone being blocked by a Content Security Policy. They now use the nonce from a `csp-nonce` meta tag or the `scriptAttributes` render option. ([#3117](https://github.com/verbb/formie/issues/3117))
- Fixed Dropdown fields hidden by conditions showing a blank selection instead of their placeholder once revealed. ([#3120](https://github.com/verbb/formie/issues/3120))
- Fixed fields hidden by conditions when the page loads losing their default values, so they appeared empty when shown. Hidden fields still count as empty for other fields’ conditions, matching the server. ([#3120](https://github.com/verbb/formie/issues/3120))
- Fixed client-side validation skipping File Upload fields that use the Upload Manager, so a required field could be submitted without a file and Disable Submit Button Until Valid enabled the button before any file was uploaded. Their error messages now also clear once a file finishes uploading. ([#3121](https://github.com/verbb/formie/issues/3121))

## 4.0.8 - 2026-11-09

### Changed
- Released alongside Formie 4.0.8 with no changes to this package.

## 4.0.7 - 2026-11-05

### Changed
- Changed the `@verbb/formie-*` package versions to match the Formie plugin, so Formie 4.0.7 pairs with version 4.0.7 of each package. The jump from 1.x has no breaking changes, but version ranges such as `^1.0.16` need updating once. ([#3081](https://github.com/verbb/formie/issues/3081))

### Fixed
- Fixed base reset selectors overriding the default theme when styles are compiled without CSS layers.
- Fixed File Upload fields retaining completed attachments after AJAX form resets, and duplicate advanced upload rows after Back navigation. ([#3097](https://github.com/verbb/formie/issues/3097))
- Fixed TypeScript errors in projects using NodeNext module resolution.
- Fixed a server-rendered error on a field inside a Group or Repeater marking every other field around it as invalid.
- Fixed focus not moving to Checkboxes, Agree, searchable Dropdown and Rich Text fields after a validation error.
- Fixed searchable dropdown selections being cleared during AJAX page navigation. ([#3088](https://github.com/verbb/formie/issues/3088))
- Fixed required field and core modules blocking submission when there’s nothing rendered for them to enhance yet, such as conditions inside a Repeater with no rows.
- Fixed browser requests failing when Craft uses a custom action trigger, including token refresh after AJAX submissions. ([#3068](https://github.com/verbb/formie/issues/3068))
- Fixed upload manager file order and move button states becoming inconsistent after reordering files. ([#3070](https://github.com/verbb/formie/issues/3070))
- Fixed searchable dropdown placeholders not appearing until a form field is focused. ([#3072](https://github.com/verbb/formie/issues/3072))
- Fixed Date pickers displaying calendar labels in English on non-English sites. ([#3076](https://github.com/verbb/formie/issues/3076))
- Fixed required advanced Date pickers being skipped by client-side validation. ([#3077](https://github.com/verbb/formie/issues/3077))
- Fixed Phone country dropdowns selecting the first allowed country when the default is None, and not restoring None when forms reset. ([#3071](https://github.com/verbb/formie/issues/3071))
- Fixed invisible hCaptcha challenges timing out before they could be completed, requiring a second submit click. ([#3067](https://github.com/verbb/formie/issues/3067))
- Fixed token refreshes losing the form's site on multisite installations with path-based URLs. ([#3064](https://github.com/verbb/formie/issues/3064))
- Fixed theme attributes not being applied to AJAX success and error messages. ([#3061](https://github.com/verbb/formie/issues/3061))
- Fixed nested alert roles in form error messages that could cause duplicate screen reader announcements. ([#3062](https://github.com/verbb/formie/issues/3062))
- Fixed AJAX submissions showing the form error message when Error Message Position is set to None.
- Fixed Opayo re-tokenizing cards and requesting unnecessary merchant sessions after completing a 3D Secure challenge. ([#3048](https://github.com/verbb/formie/issues/3048))

## 1.0.16 - 2026-10-28

### Added
- Added configurable display limits for searchable dropdowns, defaulting to 100 while searching all options. ([#3059](https://github.com/verbb/formie/issues/3059))
- Add a keyboard-accessible clear button for single searchable Dropdown fields with placeholders. ([#3058](https://github.com/verbb/formie/issues/3058))
- Add the `formie:unload-warning:collect-exclusions` event for integrations to exclude automatically updated transport fields from unsaved-changes checks.

### Changed
- Updated the package build toolchain to Vite 8.3.4.

### Fixed
- Fixed concurrent payment widget mounts when fields become visible, including duplicate Opayo Drop-in sessions, unhandled mount errors and incomplete teardown during initialization. ([#3048](https://github.com/verbb/formie/issues/3048))
- Fixed required dropdowns enhanced with third-party libraries such as Choices.js failing validation when options are selected, and preserved custom required messages. ([#3046](https://github.com/verbb/formie/issues/3046))
- Fixed page-reload submissions stalling when the submit delay is zero.
- Fixed mounted form lifecycle events omitting the form instance, including submission, page navigation, token refresh and teardown hooks. ([#3032](https://github.com/verbb/formie/issues/3032))
- Fixed “Scroll To Top” having no effect after successful AJAX submissions. ([#3023](https://github.com/verbb/formie/issues/3023))
- Fixed summary fields remaining blank after AJAX page navigation.
- Fixed summary fields repeatedly retrying failed requests.
- Fixed text counters and phone countries not returning to their initial values when forms reset.
- Fixed rich-text validation errors failing to focus and describe the editable control.
- Fixed required table fields incorrectly requiring every cell to have a value.
- Fixed dependent calculations using number prefixes or suffixes returning incorrect results.
- Fixed fresh visits and completed submissions retaining an earlier spam-protection timer.
- Fixed forms freezing when live validation and disabling the submit button until valid are both enabled.
- Fixed native file input metadata requests omitting CSRF tokens and form context after navigating between pages.
- Fixed reCAPTCHA loading the wrong SDK or readiness queue when standard and Enterprise APIs share a page, and v3 failing when an existing script has not loaded the configured site key.
- Fixed reCAPTCHA v3 inline badges rendering outside the form. ([#3016](https://github.com/verbb/formie/issues/3016))
- Fixed CAPTCHA token updates triggering unsaved-changes warnings on untouched forms, including custom or changing token field names. ([#3008](https://github.com/verbb/formie/issues/3008))
- Fixed initial conditional field visibility triggering an unsaved-changes warning after native submissions.
- Fixed edits made immediately after mounting a form being treated as saved.
- Fixed CAPTCHA teardown leaving widgets or callbacks active after failed setup, pending mounts or provider cleanup errors.
- Fixed CAPTCHA widgets with a numeric zero handle failing to challenge or reset.

## 1.0.15 - 2026-10-15

### Changed
- Rename field module settings to `allowedCountryCodes`, `maxFiles`, `minFileSize` and `maxFileSize` to match the PHP field API.
- Remove the unused legacy frontend-theme attribute from mounted forms.

### Fixed
- Fixed adding or removing repeater rows with the mouse automatically focusing fields in the submission editor, and keyboard focus targeting field wrappers instead of controls.
- Fixed hiding an unused state field triggering an unsaved-changes warning when opening a submission.
- Fixed PlaceKit autocomplete clearing the selected state when using a dynamic State / Province dropdown.
- Fixed dynamic state dropdowns using control-panel markup, including country changes and preservation of historical saved values.
- Fixed browser event compatibility not inheriting the setting from forms loaded into a wrapper through REST or GraphQL.
- Fixed resetting forms leaving added repeater rows or failing to restore removed rows and dynamic address state values.
- Fixed dynamic address state fields failing to reappear after selecting a country that uses states.
- Fixed dynamic address state fields remaining visible before a country was selected.
- Fixed required searchable dropdowns rejecting selected values during browser validation.
- Fixed address state fields becoming unresponsive when changing countries after selecting a state.
- Fixed date pickers displaying prefilled dates and date ranges one day early in time zones west of UTC.
- Fixed live validation error descriptions referencing another form when multiple forms used the same field handles.
- Fixed keyboard focus skipping newly added repeater rows and being lost when removing the focused row.
- Fixed correcting a spam-rejected submission causing a stale-session error and clearing entered values.
- Fixed payment checkout redirects showing an unsaved-changes warning and leaving forms disabled when cancelled.
- Fixed completed forms with conditional fields showing an unsaved-changes warning when leaving the page.
- Fixed required simple upload fields rejecting retained files when returning to an earlier page.
- Fixed simple file uploads losing attachment capabilities after a failed submission.
- Fixed Upload Manager silently rejecting files that exceed file type, size, or count restrictions.
- Fixed failed uploads continuing to display an active processing status.
- Fixed saving progress hiding unfinished forms when Hide Form was enabled for completion.
- Fixed matching page conditions revealing inactive pages in multi-page forms.

## 1.0.14 - 2026-10-08

### Added
- Add a `formie:field:clear` event for custom controls to clear their values when conditions hide a field or page.
- Add one generated browser-theme state manifest and canonical state classes for browser-created controls.
- Add `data-formie-validation-skip` so helper controls (such as the Upload Manager browse input) can opt out of client-side validation.

### Changed
- Use Tailwind's Rose palette for the default danger theme colors.
- Use Tailwind's Emerald palette for the default success theme colors.
- Add themeable borders to success and error form messages.
- Consume canonical payment actions and domain status independently from completion redirects, retaining the Formie 3 response facade.
- Expose mounted instances and current failures as a structured hydration report, separately from runtime lifecycle controls.
- Consume canonical completion data attributes and response fields while retaining Formie 3 markup and response fallbacks.
- Resolve surface-specific browser-module manifests by exact occurrence key, pass the exact rendering surface to match and setup hooks, and expose stable `beforeSubmit` and `afterSubmit` lifecycle hooks instead of internal pipeline stages.
- Read the bounded `data-formie-theme-classes` contract, stop posting executable theme config during Summary refreshes, and keep client-rendered forms responsible for their own markup.
- Split required `formie-base.css` behaviour from optional `formie-theme.css` visuals while retaining combined `formie.css`.
- Share versioned tri-state conditions and plain-text validation rules across PHP and browser consumers; enforce recursive hidden-value clearing and server-authoritative navigation.
- Preserve exact nested submission error paths, return typed page-transition results, and distinguish skipped side effects from invalid condition configuration.
- Consume the shared completion outcome and preserve the server-owned configuration and query-prefill boundary.
- Resolve trusted versioned browser modules, reconcile occurrence lifecycles and failures, and restrict full form mounts to server-rendered HTML.
- Share reference parsing with the Variable Picker and diagnose unavailable browser references.
- Initialize Opayo through its CSRF-protected payment-session endpoint and display unknown payment outcomes as awaiting reconciliation.
- Use browser-bound creation plus separate view, delete and attach capabilities for Upload Manager assets, and submit staged files as structured upload references instead of authoritative asset IDs.
- Carry expected submission versions and signed request tokens through submit and page-state requests.

### Fixed
- Fixed successful front-end submission edits showing an unsaved-changes warning when leaving the page.
- Fixed saved uploads being cleared when opening a submission for editing or resuming.
- Fixed conditional Date/Time fields failing to initialize when shown again.
- Fixed conditionally hidden date and signature fields retaining their previous values.
- Fixed browser module errors repeatedly updating the page and making forms unresponsive.
- Fixed unchecked checkbox groups being treated as nonempty by browser conditions.
- Fixed empty searchable multi-select fields being treated as filled by conditions.
- Fixed date pickers retaining a submitted date after their visible input reset.
- Fixed signatures carrying over into a new submission after a form reset.
- Fixed searchable Dropdown fields showing a stale selection after a form reset.
- Fixed checkbox, radio, rich-text, rating, and rank fields retaining stale values or display state after a form reset.
- Fixed “Disable Submit Button Until Valid” being ignored on server-rendered forms and repeatedly updating disabled buttons.
- Fixed successful AJAX redirects triggering an unsaved-changes warning.
- Fixed refreshed upload tokens triggering an unsaved-changes warning after a successful form submission.
- Fix TypeScript declaration imports when the npm packages are installed outside the Formie workspace.
- Present required browser-module failures as accessible alerts with collapsed, copyable technical details, while keeping raw exception details restricted to Craft's authenticated submission editor.
- Let the persistent field error region own announcements without reserving empty layout space or overriding its configured priority with nested assertive alerts. ([#2954](https://github.com/verbb/formie/issues/2954))
- Keep Stripe checkout amounts aligned with server rounding and UGX currency conversion.
- Open Paddle checkout using the transaction created by the server.
- Refresh cached form tokens when Twig emits the static-cache attribute without a value.
- Fix required File Upload fields using Upload Manager never passing client-side validation after a successful upload. ([#2924](https://github.com/verbb/formie/issues/2924))
- Fix Advanced Upload Manager and form transport helpers hard-coding `CRAFT_CSRF_TOKEN`, so uploads and related XHR requests work when Craft’s `csrfTokenName` is customised.

## 1.0.13 - 2026-07-09

### Fixed
- Fix Signature field canvas height preserving the stored PNG aspect ratio when restoring values or resizing, so signatures are not vertically stretched.
- Fix Date/Time calendar fields not using an existing input value as the Flatpickr default date on init.
- Fix false unload warnings after front-end form init by resetting dirty state once captcha/token hydration and field modules have settled.

## 1.0.12 - 2026-07-02

### Added
- Add Opayo **Drop-in Checkout** support to the `opayo` payment module via `sagepayCheckout`, including iframe mount on field init, `tokenise()` on authorize, and merchant session key refresh on tokenisation failure. **Own Form** mode continues to use `sagepayOwnForm`.

### Fixed
- Hide PayPal buttons after successful authorization so users are not prompted to pay again before submitting the form. Buttons are restored automatically when authorization is cleared after a failed submit.

## 1.0.11 - 2026-06-26

### Added
- Add Radio field **Other** choice support with free-text input, show/hide behaviour, and client-side validation when the Other option is selected. ([#1875](https://github.com/verbb/formie/issues/1875))
- Add the `password-validation` field module for Password fields, enforcing minimum length and uppercase, lowercase, and special character requirements on the front-end. ([#1880](https://github.com/verbb/formie/issues/1880))

### Changed
- Insert CSRF hidden inputs during token refresh when cached or statically rendered forms omit them via the `csrfInput: false` render option. ([#2121](https://github.com/verbb/formie/discussions/2121))

## 1.0.10 - 2026-06-26

### Changed
- Align client-side validation message copy for checkbox/radio option limits, match, number, and min/max rules with server-side Formie validation messages, including `data-formie-validation-match-message` override support on match fields. ([#2907](https://github.com/verbb/formie/issues/2907))

## 1.0.9 - 2026-06-25

### Changed
- Improve default theme color contrast for WCAG 2.2 AA — darker error text, muted helper text, and border-only control styling with split border tokens. ([#2475](https://github.com/verbb/formie/issues/2475))
- Add Ajax-safe tab link state theme keys `tabLinkCurrent` and `tabLinkInactive`, with aliases for `pageTabLinkActive`, `pageTabLinkInactive`, and `pageInactive`. ([#1279](https://github.com/verbb/formie/issues/1279))
- Dispatch `formie:submit:result` before payment follow-up state handling so captcha modules can refresh one-time tokens before internal resubmits.

### Fixed
- Fix payment amount parsing for locale-formatted dynamic values (for example `1,234.56`, `1.750,00`, and `£750.00`) in browser payment modules. ([#2334](https://github.com/verbb/formie/issues/2334))
- Fix payment follow-up states (such as 3D Secure authentication) showing as red validation errors. Action-required and pending payment responses now render as neutral form notices via `paymentStatus` and `paymentMessage` metadata. ([#2660](https://github.com/verbb/formie/issues/2660))
- Fix Stripe and other payment follow-up submits failing when one-time captcha tokens are revalidated on the second Ajax POST by refreshing captcha tokens before follow-up handlers run. ([#2465](https://github.com/verbb/formie/issues/2465))

## 1.0.8 - 2026-06-24

### Added
- Add `survey-likert`, `survey-rank`, and `survey-rating` field modules for Survey fields, including Likert layout styling, drag-and-drop rank ordering with submitted order preserved on validation re-render, and interactive star rating controls. ([#605](https://github.com/verbb/formie/issues/605), [#798](https://github.com/verbb/formie/issues/798), [#2282](https://github.com/verbb/formie/issues/2282))
- Dispatch server-resolved `clientEvents` from Ajax submit responses to `dataLayer` and the `formie:client-event` DOM event, with support for multiple named events per page and pending client events on mount. ([#888](https://github.com/verbb/formie/issues/888))

### Changed
- Persist `themeConfig` and `frontendTheme` on the form element during client mount so Ajax field modules can round-trip render-time theme settings.

### Fixed
- Fix Summary field Ajax refreshes ignoring custom `themeConfig` classes by round-tripping render-time theme config through the summary HTML endpoint. ([#1721](https://github.com/verbb/formie/issues/1721))

## 1.0.7 - 2026-06-18

### Added
- Add configurable `aria-live` behaviour for field and form validation errors via the plugin `errorAriaLive` setting (`polite`, `assertive`, or `off`). Live validation while typing always uses polite announcements. ([#2505](https://github.com/verbb/formie/issues/2505))

### Fixed
- Skip validation for fields disabled by conditional logic, and disable conditionally hidden submit/next buttons so Enter no longer triggers hidden actions. ([#2727](https://github.com/verbb/formie/issues/2727), [#1136](https://github.com/verbb/formie/issues/1136), [Discussion #1628](https://github.com/verbb/formie/discussions/1628))
- Initialise captcha placeholders immediately when multipage forms change page via tabs or Ajax **Next**, so providers mount on the visible page before submit. ([#1893](https://github.com/verbb/formie/issues/1893))
- Tear down Cloudflare Turnstile widgets with `remove()` during remounts and apply CSP nonces to dynamically loaded captcha scripts where available. ([#2535](https://github.com/verbb/formie/issues/2535))
- Wait for reCAPTCHA Enterprise readiness before executing score/policy challenges on multipage navigation. ([#2224](https://github.com/verbb/formie/issues/2224))

## 1.0.6 - 2026-06-14

### Added

- Add the `upload-manager` field module for File Upload **Upload Manager (Advanced)** fields, powered by Uppy (`@uppy/core` + `@uppy/xhr-upload`). Supports drag-and-drop, async staged uploads to Formie upload endpoints, transfer progress with server-processing feedback, remove, hidden asset ID sync, hydration for saved submissions and drafts, up/down reorder controls, and repeater row binding.

### Changed

- Run stale pending File Upload cleanup during Craft garbage collection.

### Fixed

- Fix Signature field initialization on multi-page forms, conditional fields, and late layout by retrying canvas sizing, watching visibility changes, and surfacing accurate status messages when canvas support or init fails. ([#2708](https://github.com/verbb/formie/issues/2708))

## 1.0.5 - 2026-06-12

### Added

- Add the `combobox` field module for searchable dropdown fields, powered by Tom Select. Supports single and multi-select filtering, placeholder handling, and Formie theme styling.
- Add the `address-state` field module for country-dependent Address state/province inputs, including subdivision fetching, loading UX, searchable dropdown enhancement, and password-manager autofill reconciliation.
- Add the `address-country` field module for IP-based country preselect on Address fields, plus shared `fetchCountryFromIp()` / `createGeoIpLookup()` utilities used by Phone country preselect.
- Add Date Range collection to the `date-picker` module for Calendar (Advanced) fields, using Flatpickr range mode for start and end date/time values.
- Export `initFormieCombobox()` from the combobox module for reuse by other field modules.
- Add table column reference resolution to the `calculations` module for Calculations field expressions.

### Changed

- Normalise Address sub-field selectors to `data-formie-address-*`, with `ADDRESS_LEGACY_SELECTORS` fallbacks for older markup.
- Honour the `includeFlatpickrCss` plugin setting so projects providing their own Flatpickr stylesheet can skip Formie's bundled CSS.

### Fixed

- Fix page-reload single-line and multi-line text limit validation rerenders so field error styling, form-level error messages, and scroll/focus behaviour match Ajax submissions.

## 1.0.4 - 2026-06-07

### Added

- Add client-side validation message overrides via `data-formie-validation-*-message` attributes, wired through the validator for required, email, number, pattern, match, and min/max rules.
- Add validation message parity for file upload and checkbox/radio options-limit rules.
- Add per-field validation error position support (`Above Input` / `Below Input`) via `field-error-container`.
- Extend `t()` to resolve Craft-style `{param, plural, …}` and `{param, number}` message syntax for translated validation copy.

### Changed

- Replace text-limit counter translation strings with Craft plural syntax and show context-aware counter copy for empty, under-limit, and over-limit states.
- Update checkbox-radio, file-upload, text-limit, and submit-result modules for validation message and error-position handling.

## 1.0.3 - 2026-06-06

### Added

- Add `submit-readiness` validation module to disable the submit button until the current page passes validation when the form setting is enabled.
- Add default country preselect support to the Google Places address auto-complete module.
- Add form CSS for placing the submit button at the end of the last field row.

### Changed

- Rework file-upload module persistence for Ajax and multi-page forms, including nested Repeater and Group fields.
- Update conditions module effects for control panel submission field condition behaviour.

### Fixed

- Fix File Upload fields inside Repeater or Group fields not initializing upload persistence for nested inputs.
- Fix Ajax and multi-page File Upload fields losing their uploaded-file summary after step navigation or when editing existing submissions.

## 1.0.2 - 2026-06-03

### Fixed

- Fix front-end JS/CSS build output, restoring TypeScript declaration files and correcting bundled module chunk references.

### Changed

- Rebuild browser distribution after build pipeline fixes.

## 1.0.1 - 2026-06-02

### Changed

- Update package homepage and documentation URLs.

## 1.0.0 - 2026-06-02

### Added

- Initial public release of the Formie browser runtime, including field modules, validation, conditions, payments, captcha integrations, and the `createFormieClient()` API.
