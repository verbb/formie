# Headless Payments

Headless and GraphQL front-ends handle payment UI with the provider’s own SDK (Stripe.js, PayPal Buttons, and so on). Formie handles submission workflow, server-side charging, webhooks, and continuation on the **same submission session**.

This is a **bring-your-own (BYO) payment UI** model:

- **You** render provider UI, collect tokens or intent IDs, and run 3DS or redirect flows in your app.
- **Formie** exposes form/session config via GraphQL, accepts provider references on submit, and returns structured payment follow-up metadata.

For turnkey browser-managed forms (Twig, `formieHtmlForm`, or `@verbb/formie-browser`), use the standard [Stripe integration docs](/integrations/payments/stripe) instead. That path is separate from headless BYO.

## Recommended GraphQL Flow

Use the client form API rather than raw `save_<handle>_Submission` mutations. Payments depend on session continuity, replay protection, and follow-up submits on the same submission.

```mermaid
sequenceDiagram
    participant App as Your front-end
    participant GQL as Formie GraphQL
    participant Provider as Payment provider

    App->>GQL: formieClientForm
    GQL-->>App: definition + session + payment module config
    App->>Provider: Initialize provider UI (BYO)
    Provider-->>App: Provider reference (token, intent ID, etc.)
    App->>GQL: submitFormieClientForm (values + session)
    alt Payment complete
        GQL-->>App: success + submissionUid
    else Action required (3DS, redirect)
        GQL-->>App: payment.status + payment.action
        App->>Provider: Complete follow-up (BYO)
        App->>GQL: submitFormieClientForm (same session + references)
        GQL-->>App: success
    end
```

### 1. Load the Form

```graphql
query FormieClientForm($handle: String!, $siteId: Int) {
    formieClientForm(handle: $handle, siteId: $siteId) {
        definition
        session {
            id
            version
            currentPageId
            tokens
            continuation
        }
    }
}
```

Read payment configuration from the Payment field module in `definition`. Each enabled provider exposes:

- `publishableKey`, `clientId`, or equivalent public config
- `initialPaymentInformation` (amount/currency hints for dynamic pricing)
- `requiredInputSuffixes` — keys your front-end must send back to Formie on submit

### 2. Submit with Provider References

```graphql
mutation SubmitFormieClientForm($input: FormieClientSubmitInput!) {
    submitFormieClientForm(input: $input) {
        success
        submissionUid
        session {
            id
            version
            currentPageId
            tokens
            continuation
        }
        payment
        errors
        messages
    }
}
```

Pass payment values in `input.values` using the Payment field’s handle as the key. For Stripe:

```json
{
    "input": {
        "handle": "checkoutForm",
        "action": "submit",
        "session": { "...": "..." },
        "values": {
            "payment": {
                "stripePaymentIntentId": "pi_3Example",
                "stripePaymentId": "pm_1Example"
            }
        }
    }
}
```

Send the `session` from the latest response with every follow-up submit. Its `version` changes each time the submission is saved, and Formie rejects an old one with a `staleVersion` conflict.

Use `submitFormieClientForm` for the headless payment workflow. A `save_<handle>_Submission` mutation can't carry the session a payment's follow-up steps depend on.

### 3. Handle Payment Follow-Up

When Formie needs more work from the provider, the submit result includes `payment`. GraphQL returns it as a JSON string, so decode it before reading its properties:

```js
const payment = result.payment ? JSON.parse(result.payment) : null;
```

The decoded object contains:

Field | Description
--- | ---
`payment.status` | `requiresAction`, `pending`, `failed`, `succeeded`, or `notRequired`
`payment.message` | User-facing message (show as a notice, not a validation error)
`payment.action` | Structured action for your app (`type`, `payload`, `resume`, etc.)
`payment.action.url` | Off-site redirect URL when applicable
`payment.provider`, `payment.reference` | Provider and saved resource reference; never authority for another operation

**Important:** Resubmit with the **same `session` payload** (and the same provider references where needed). Formie resumes the existing submission instead of creating a duplicate.

`success` may be `false` when `payment.status` is `requiresAction` or `pending`. That is expected — check `payment.status`, not only `success`.

## Payment Input Types

In `submitFormieClientForm`, a payment value is an object inside `input.values`, as shown above. In a form-specific `save_<handle>_Submission` mutation, the Payment field’s argument is a `String`, so encode the same object as JSON:

```json
{
    "payment": "{\"stripePaymentIntentId\":\"pi_3Example\"}"
}
```

Redirect-only providers (Mollie, GoCardless, Paddle) need no payment value, because no upfront references are required.

## Provider Reference Guide

Use your provider’s SDK to collect the values below, then pass them to Formie on submit. Formie validates and processes payment server-side.

### Stripe

**BYO:** [Stripe.js](https://stripe.com/docs/js) + Payment Element or Card Element.

**Send to Formie:**

Key | Required | Description
--- | --- | ---
`stripePaymentIntentId` | Yes | PaymentIntent ID after creating or confirming client-side
`stripePaymentId` | No | PaymentMethod ID when useful for replay
`stripeSubscriptionId` | Subscriptions | Subscription ID for subscription payments

**Config from `formieClientForm`:** `publishableKey`, `paymentType`, `amountType`, `currencyType`, `initialPaymentInformation`, `billingDetails`.

**Follow-up:** When 3DS is required, Formie returns `payment.status: requiresAction` with `payment.action.type: confirm` and a `payload.clientSecret`. Call `stripe.confirmPayment()` in your app, then resubmit the form with the same session and `stripePaymentIntentId`.

See [Stripe (headless)](/graphql/payments/stripe-headless) for a full walkthrough.

### PayPal

**BYO:** [PayPal JavaScript SDK](https://developer.paypal.com/sdk/js/).

**Send to Formie:**

Key | Required | Description
--- | --- | ---
`paypalOrderId` | Yes | Order ID from the PayPal checkout flow
`paypalAuthId` | No | Authorisation ID when already authorized client-side

### Square

**BYO:** [Square Web Payments SDK](https://developer.squareup.com/docs/web-payments/overview).

**Send to Formie:** `squarePaymentId`

### PayWay

**BYO:** PayWay REST API / hosted fields.

**Send to Formie:** `paywayTokenId`

### Opayo

**BYO:** Opayo.js / hosted fields.

**Send to Formie:**

Key | Description
--- | ---
`opayoTokenId` | Card identifier token
`opayoSessionKey` | Session key from Opayo
`opayo3DSComplete` | Set when 3DS challenge completes

### Moneris

**BYO:** Moneris hosted tokenization.

**Send to Formie:** `monerisTokenId`

### Global Payments

**BYO:** [Global Payments JavaScript library](https://developer.globalpayments.com/), with an access token your server requests.

**Send to Formie:** `globalPaymentsTokenId`, the single-use payment token starting with `PMT_`

### eWAY

**BYO:** eWAY Rapid client-side tokenization.

**Send to Formie:** `ewayTokenData`

### Bpoint

**BYO:** Bpoint hosted payment page / tokenization.

**Send to Formie:** `bpointToken`

### Mollie

**BYO:** Redirect users to Mollie checkout (no upfront field values).

Formie returns `payment.action.url` or `payment.action.type: redirect`. Send the user to the URL, then rely on verified webhook completion or the scoped status/reconciliation URL. Browser return parameters cannot confirm success.

### GoCardless

**BYO:** Redirect to the GoCardless hosted Billing Request Flow (Formie returns `redirectUrl` via payment action).

Formie creates a Billing Request with a Direct Debit mandate request, then redirects the customer to GoCardless. After authorisation, Formie creates a one-off payment or recurring subscription against the mandate. One-off completion is asynchronous — use webhooks and resubmit the same session if needed. Subscriptions finalise once the GoCardless subscription is active.


### Paddle

**BYO:** Paddle.js overlay or checkout.

No upfront payment input keys. Follow Paddle’s checkout flow; Formie processes the result server-side.

## Multi-Page Forms

Collect payment field values on the final page only. Use `setFormieClientPage` to save earlier pages, then submit when the user reaches the payment page.


## Unknown And Cancelled Outcomes

Inspect `payment.status` alongside the submission outcome. `unknown` means the provider may have accepted the request; keep the submission incomplete and use its reconciliation continuation. Do not create another charge or invent a new operation identity to escape uncertainty. `pending` is a known asynchronous provider state. `cancelled` is explicit cancellation and retains its payment-specific status even though the enclosing submission outcome is payment-failed. Redirects remain action-required outcomes with a redirect action.
