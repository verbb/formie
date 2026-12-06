# Cached Forms

Cached forms work well, but they need fresh request-specific values.

When a page is served from static cache, the HTML may be older than the current request. That matters for things like CSRF tokens, request tokens, and render IDs. If those are stale, a form can fail in ways that look random, especially on cached pages using [Blitz](https://putyourlightson.com/plugins/blitz) or another full-page caching layer.

## Automatic Refresh

Formie can handle this for you. When static-cache support is enabled, Formie marks the form as cache-aware and refreshes the tokens it needs when the form is initialised. It also refreshes them again after submit attempts, so retries, page changes, and repeated submissions keep using fresh values.

Static-cache support is enabled automatically when Blitz is installed and enabled. For other static-cache setups, enable the `staticCacheRefreshOnLoad` plugin setting in your [Formie config](/get-started/configuration).

In most cases, Formie can support cached forms without extra JavaScript on the site.

## Cached Form Lifetime

Per-render configuration, such as settings overridden in your templates or a Hidden field’s default value, is carried in the form’s encrypted request token, so cached form HTML keeps working for as long as it’s cached. Configuration too large for the token, such as long populated values or replaced option lists, is saved in the database for seven days instead. Re-render cached pages that use it within seven days.

The same applies to Summary fields. Summary refresh requests use an expiring access token to restore the original theme, and expired tokens or missing theme state cause the refresh to be rejected. Automatic request-token refresh does not re-render the cached page.

If the site runs on multiple web servers, they must share the database and Craft security key so each server can read the saved configuration.

## Multi-Page Forms and In-Progress Submissions

A cached page is the same for everyone, so a multi-page form on it always opens on the first page with no answers filled in. When **Restore In-Progress Submissions Automatically** is enabled, someone who has already moved past the first page and comes back to the cached page still has their in-progress submission. The token refresh gives the form that submission's version, so pressing **Next** saves the first page to their submission and moves them on, rather than being refused because the cached page was out of date.

When a page isn't cached yet, the first person to view it is served a fresh render. If that person has an in-progress submission, the render shows their current page and their answers, and Formie keeps that response out of the cache. Blitz is told not to cache it, and the response sends `Cache-Control: private, no-store`. The page is cached on the next view by someone without an in-progress submission. If you use another full-page cache, make sure it respects `Cache-Control` headers, so it never stores one person's answers and shows them to everyone else.

## Craft Cloud and Async CSRF

On Craft Cloud and other full-page caches, a synchronous CSRF token in the rendered HTML can prevent the page from being cache-eligible in the first place — even if Formie refreshes tokens on initialisation.

Craft supports async CSRF inputs globally via `asyncCsrfInputs` in `config/general.php` (or `CRAFT_ASYNC_CSRF_INPUTS=true`). Formie calls Craft's `csrfInput()` helper, so that global setting applies automatically.

When you need per-form control instead of a global setting, pass async CSRF through [render options](/templates/render-options):

```twig
{{ craft.formie.renderForm('contactForm', {
    csrfInput: { async: true },
}) }}
```

You can also omit the CSRF input entirely and let Formie inject it during token refresh:

```twig
{{ craft.formie.renderForm('contactForm', {
    csrfInput: false,
}) }}
```

Use `csrfInput: false` only when static-cache token refresh is enabled. Formie creates the hidden input on refresh if one is not already present.

## When You Might Need More Control

If you are taking over Formie's browser assets yourself, or you are mounting forms through your own browser bundle, make sure token refresh stays enabled. The browser package can receive `staticCache` and `refreshTokens` options, but you would normally only set those yourself when you are deliberately replacing Formie's automatic asset output.

If you need to control that setup yourself, see:

- [Frontend Assets](/frontend/frontend-assets)
- [Render Options](/templates/render-options)
- [Assets](/templates/assets)

## How It Works

On load, Formie can send a request to the refresh tokens endpoint and update the form with fresh values before the user submits anything.

After submit attempts, it can refresh them again so the form is ready for the next page submit, retry, or repeated interaction.

The refresh payload can look like this:

```json
{
  "csrf": {
    "param": "CRAFT_CSRF_TOKEN",
    "token": "3YV0bKqQx..."
  },
  "requestToken": "m1f8A2pQ...",
  "renderId": "formie-contact-form-abc123"
}
```

Formie applies those values back onto the existing form, so the cached HTML can keep working without needing a full re-render. If the CSRF input was omitted at render time (`csrfInput: false`), Formie creates it during refresh.

The refresh request also sends the form's `draftContextToken`, which identifies the page the form is on. When the person viewing it has an in-progress submission for that page, the payload includes a `version`, which Formie copies into the form's `expectedVersion` input.
