# Stripe (Headless)

This page covers Stripe payments in **headless / GraphQL** front-ends where you bring your own Stripe.js UI. For Twig or browser-managed forms, see [Stripe](/integrations/payments/stripe).

For the request sequence shared by payment providers, follow [Headless Payments](/graphql/headless-payments) alongside this Stripe-specific setup.

## Overview

1. Load form config and session with `formieClientForm`.
2. Initialise Stripe.js with the `publishableKey` from the payment field module config.
3. Create or confirm a PaymentIntent (or SetupIntent for subscriptions) using Stripe’s APIs.
4. Submit to Formie via `submitFormieClientForm` with `stripePaymentIntentId`.
5. If Formie returns `payment.status: requiresAction`, run Stripe’s confirm step and **resubmit with the same session**.

Formie never replaces Stripe.js — it handles charging on the server, saves the submission, and tells your app when follow-up is required.

## 1. Read Payment Config

Query the client form definition:

```graphql
query FormieClientForm($handle: String!) {
    formieClientForm(handle: $handle) {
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

Find the Payment field under `definition.pages[].rows[].fields[]`, then match its `moduleRefs` to the `key` of an entry in `definition.modules.entries`. That entry’s `config` includes:

- `publishableKey` — pass to `loadStripe()`
- `paymentType` — `single` or `subscription`
- `amountType` / `currencyType` — fixed or dynamic; use `initialPaymentInformation` as a starting amount
- `initialPaymentInformation` — `amount` and `currency`. A fixed amount with a fixed currency is in Stripe's smallest currency unit, such as `1050` for $10.50. A dynamic amount or currency is the key of the field to read it from, such as `donation`, and with a dynamic currency a fixed amount is a decimal, such as `10.50`, for you to convert once the currency is known.
- `requiredInputSuffixes` — `["stripePaymentIntentId"]`
- `billingDetails` — field references for pre-filling Stripe billing details

## 2. Collect Payment with Stripe.Js

Use [Stripe.js](https://stripe.com/docs/js) directly in your front-end. A minimal once-off flow:

```javascript
import { loadStripe } from '@stripe/stripe-js';

const stripe = await loadStripe(publishableKey);
const elements = stripe.elements({ clientSecret });
const paymentElement = elements.create('payment');
paymentElement.mount('#payment-element');

// After the customer submits your form UI:
const { error, paymentIntent } = await stripe.confirmPayment({
    elements,
    redirect: 'if_required',
});

if (error) {
    // Show error in your UI
    return;
}
```

Create the PaymentIntent client-side or server-side in your own API if you prefer — Formie only needs the intent ID (and optional payment method ID) on submit.

## 3. Submit to Formie

```graphql
mutation SubmitFormieClientForm($input: FormieClientSubmitInput!) {
    submitFormieClientForm(input: $input) {
        success
        submissionUid
        payment
        session {
            id
            version
            currentPageId
            tokens
            continuation
        }
        messages
        errors
    }
}
```

Example variables (use the Payment field’s handle as the value key):

```json
{
    "input": {
        "handle": "checkoutForm",
        "action": "submit",
        "session": {
            "id": "formie-checkoutForm-abc123",
            "version": 0,
            "currentPageId": "page-final",
            "tokens": { "...": "..." }
        },
        "values": {
            "payment": {
                "stripePaymentIntentId": "pi_3Example",
                "stripePaymentId": "pm_1Example"
            }
        }
    }
}
```

## 4. Handle 3DS / Action Required

When additional authentication is needed, Formie responds with a `payment` that asks for it. GraphQL returns `payment` as a JSON string, so pass it to `JSON.parse()` first. Decoded, the result looks like this:

```json
{
    "success": false,
    "payment": {
        "status": "requiresAction",
        "message": "Additional payment confirmation is required to continue.",
        "action": {
            "type": "confirm",
            "provider": "stripe",
            "payload": {
                "clientSecret": "pi_3Example_secret_..."
            }
        }
    }
}
```

In your app:

1. Show `payment.message` as a neutral notice (not a form validation error).
2. Call `stripe.confirmPayment()` with the `clientSecret` from `payment.action.payload`.
3. Resubmit with the `session` returned in this response, including its `version`, and the same (or updated) `stripePaymentIntentId`. Formie rejects an old `version` with a `staleVersion` conflict.

Formie uses `paymentReplay` internally so the second submit continues the original submission instead of creating a duplicate.

## 5. Subscriptions

For subscription payment fields, also pass `stripeSubscriptionId` when available. Formie uses it to link the Craft submission to the Stripe subscription record.

Subscription setup fees and payment limits configured in the form builder are applied server-side — no extra GraphQL fields are required.

## Form-Specific Mutations

In a form-specific mutation, the Payment field’s argument is a `String` that holds the payment values as JSON:

```graphql
mutation SaveCheckout($payment: String) {
    save_checkoutForm_Submission(payment: $payment) {
        id
    }
}
```

```json
{
    "payment": "{\"stripePaymentIntentId\":\"pi_3Example\",\"stripePaymentId\":\"pm_1Example\"}"
}
```

Prefer `submitFormieClientForm` for headless apps so the session and any instructions for completing payment arrive in the same response.

## Troubleshooting

**Duplicate submissions after 3DS** — Always pass the `session` object from the previous `submitFormieClientForm` response. Do not start a fresh `formieClientForm` query between follow-up submits unless you intend to abandon the in-progress submission.

**Generic form error on 3DS** — Check `payment.status` and `payment.message`. Action-required responses clear form-level validation errors by design.

**Amount mismatch** — Dynamic amounts must match what Stripe expects. Use field values Formie can read when creating the intent, or align your Stripe amount with the form’s configured amount/currency settings.
