# Building a Headless Contact Form with Formie React

This walkthrough takes you from a Formie contact form in Craft to a working React front end that loads, renders, and submits the form over REST or GraphQL — without Twig templates on the page.

The [React package documentation](https://docs.verbb.io/formie/react/) covers the component options available when adapting this example.

## Prerequisites

- Formie installed on a Craft site with at least one form (for example, handle `contactForm`)
- A React app (Vite, Next.js, or similar)
- [Frontend Assets](/frontend/frontend-assets) — how Formie's browser packages fit together
- [Rendering Forms](/graphql/rendering-forms) and [Create Submissions](/graphql/create-submissions) if you use GraphQL

## Choose Your Rendering Approach

Formie React supports two paths:

| Approach | Component | Best for |
| --- | --- | --- |
| **Server-rendered** | `<FormieForm />` | You want Formie-owned HTML and browser behaviour with minimal React code |
| **Client-rendered** | `<FormieClientForm />` | You own the field markup and styling; Formie provides field settings, layout and submission handling |

Both paths share the same transport options: `rest` or `graphql`. Start with server-rendered if you want the fastest path to a working form; move to client-rendered when you need full design control.

## Step 1 — Install Packages

```bash
npm install @verbb/formie-browser @verbb/formie-core @verbb/formie-react react react-dom
```

Import Formie's CSS once in your app entry:

```tsx
import '@verbb/formie-browser/css/formie.css';
```

## Step 2 — Configure Craft for Headless Access

Your React app needs to reach Craft's Formie endpoints.

1. Enable a public GraphQL schema (or REST route) with the Formie scopes your front end needs — at minimum, form queries and submission mutations for the forms you expose.
2. Keep `enableCsrfValidationForGuests` enabled in `config/formie.php` unless you have a specific reason not to. Client transports send the CSRF token from the session payload.
3. If the React app runs on a different origin, configure Craft’s CORS filter and allow only the origins that need access.

For local development, point your React app at `https://your-craft-site.test` and ensure the dev server can reach Craft.

## Step 3 — Server-Rendered Contact Form (REST)

The quickest headless setup: Formie fetches the form payload, mounts its HTML, and handles validation, conditions, and submission.

```tsx [src/components/ContactForm.tsx]
import { FormieForm } from '@verbb/formie-react';
import '@verbb/formie-browser/css/formie.css';

export function ContactForm() {
    return (
        <FormieForm
            transport="rest"
            endpoint="https://your-craft-site.test"
            formHandle="contactForm"
            theme="formie"
            onSubmitSuccess={(result) => {
                console.log('Submitted:', result);
            }}
        />
    );
}
```

That is enough for a single-page contact form with email validation, captchas, and success messaging configured in the Formie control panel.

### GraphQL Transport

Swap `transport="rest"` for `transport="graphql"` and point `endpoint` at your GraphQL URL (for example `https://your-craft-site.test/api`):

```tsx
<FormieForm
    transport="graphql"
    endpoint="https://your-craft-site.test/api"
    formHandle="contactForm"
/>
```

Formie uses `formieClientForm` and `submitFormieClientForm` under the hood. See [GraphQL submission flow end-to-end](/guides/frontend-headless/graphql-submission-flow-end-to-end) for the full query and mutation sequence.

### Pre-Fetched Payload

If your app already fetched the form payload (for example, during SSR or in a loader), pass it directly:

```tsx
import { FormieForm, type FormEndpointPayload } from '@verbb/formie-react';

export function ContactForm({ payload }: { payload: FormEndpointPayload }) {
    return <FormieForm source={{ payload }} />;
}
```

## Step 4 — Client-Rendered Contact Form

When you need your own field components, use `<FormieClientForm />`. Formie loads the fields, layout and settings as structured data; you render each field.

```tsx
import { FormieClientForm } from '@verbb/formie-react';
import '@verbb/formie-browser/css/formie.css';

export function ContactForm() {
    return (
        <FormieClientForm
            transport="graphql"
            endpoint="https://your-craft-site.test/api"
            formHandle="contactForm"
            components={{
                Field({ field, inputId, children, errors }) {
                    return (
                        <div className="field">
                            <label htmlFor={inputId}>{field.label}</label>
                            {children}
                            {errors.map((error) => (
                                <p key={error} className="error">{error}</p>
                            ))}
                        </div>
                    );
                },
            }}
        />
    );
}
```

`inputId` is the ID Formie gives the field's input, so the label is linked to it. The `components` prop also accepts `Form`, `Page` and `ErrorSummary`. Formie outputs the page buttons itself, using the labels from the form builder, so style them with CSS through the `formie-page-actions` element around them.

Use `useFormie`, `useFormieField`, and `useFormiePage` from `@verbb/formie-react` when you need finer control over layout — for example, a custom multi-column grid or inline validation display.

## Step 5 — Multi-Site and Locale

Pass `siteId` and `locale` when the form should render for a specific Craft site or language:

```tsx
<FormieForm
    transport="graphql"
    endpoint="https://your-craft-site.test/api"
    formHandle="contactForm"
    siteId={2}
    locale="fr-CA"
/>
```

Formie merges [site translation overrides](/forms/multi-site#content-translation) automatically. You do not need separate forms per language for label changes.

## Step 6 — Static Caching

If the React page is served from a static cache (Blitz, Craft Cloud, or a CDN), enable token refresh so CSRF and request tokens stay fresh:

```tsx
<FormieForm
    transport="rest"
    endpoint="https://your-craft-site.test"
    formHandle="contactForm"
    staticCache
    refreshTokens
/>
```

Also enable `staticCacheRefreshOnLoad` in `config/formie.php` when Blitz is not auto-detected. See [Cached forms in production](/guides/frontend-headless/cached-forms-in-production) for Craft Cloud async CSRF and edge-cache details.

## Step 7 — Styling

Three common approaches, from lightest to heaviest:

1. **CSS variables** — add `className="contact-form"` to `<FormieForm />`, then override Formie tokens on the form inside it:

```css
.contact-form .formie-form {
  --formie-color-primary: #0f766e;
  --formie-button-primary-background: var(--formie-color-primary);
}
```

Formie sets these variables on the `.formie-form` element itself, so setting them only on `.contact-form` has no effect.

2. **Theme config** — pass overrides at mount time:

```tsx
<FormieForm
    formHandle="contactForm"
    transport="rest"
    endpoint="https://your-craft-site.test"
    themeConfig={{
        form: { attributes: { class: 'contact-form' } },
    }}
/>
```

3. **Client-rendered components** — full control via `<FormieClientForm />` field and slot components.

## Step 8 — Analytics

If you configured client events in the form builder, `<FormieForm />` pushes them to `window.dataLayer` for you after each successful submit. Pushing them again in a callback would count each conversion twice.

`<FormieClientForm />` leaves this to your app. The resolved events are in the submit response, so push them to your analytics layer in `onSubmitSuccess`:

```tsx
<FormieClientForm
    formHandle="contactForm"
    transport="rest"
    endpoint="https://your-craft-site.test"
    onSubmitSuccess={(result) => {
        result.clientEvents?.forEach(({ payload }) => {
            window.dataLayer?.push(payload);
        });
    }}
/>
```

See [Client events — GTM, GA4, and Meta](/guides/frontend-headless/client-events-gtm-ga4-and-meta) for builder setup and GTM wiring.

## Starter Projects

The [React starter](https://formie-starters.verbb.io/react) and [Next.js starter](https://formie-starters.verbb.io/next) exercise all four combinations: HTML/component rendering × REST/GraphQL transport. Clone one of those repos when you want a working reference app rather than wiring from scratch.

## Troubleshooting

**Form does not load**

- Confirm the form handle, site availability, and that the public schema includes Formie queries.
- Check the browser network tab for 403/CORS errors on bootstrap requests.

**CSRF validation failed**

- Ensure the client transport sends the token from `session.tokens.csrf`.
- After static caching, confirm `refreshTokens` ran before submit.

**Validation errors on submit**

- With GraphQL, look in `data.submitFormieClientForm.errors`, where `success` is `false`. With REST, look in the submit response body. Both list messages for the whole form under `form`, and messages for each field under `fields`, keyed by field handle.
- Only the typed `save_<handle>_Submission` mutations return validation errors in `extensions.errors`, and Formie React doesn't use them.
