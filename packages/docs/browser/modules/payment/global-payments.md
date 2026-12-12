# Global Payments

Global Payments is a payment provider module used by Formie payment flows. It mounts the hosted card form from Global Payments’ JavaScript library, with an access token requested from Formie.

## Notes

- Only the library’s own **Confirm Card** button can send the card details, so the visitor confirms the card, then submits the form. Submitting without a confirmed card shows an error on the field.
- The payment token is cleared after each submit, because it can only be used once.
- Payment providers also participate in the generic `formie:payment:authorize:*` events documented on the main events page.

## Events

#### The `formie:payment:provider-authorize:before` Event

Triggered before the active payment provider performs its authorisation step.

```js
document.addEventListener('formie:payment:provider-authorize:before', (event) => {
  // Filter provider-level work when you only care about one payment provider.
  if (event.detail.provider?.handle === "globalPayments") {
    console.log('Preparing provider authorization:', event.detail.provider);
  }
});
```

#### The `formie:module:global-payments:init` Event

Triggered after the provider module has initialised and is ready to manage provider-specific UI.

```js
document.addEventListener('formie:module:global-payments:init', (event) => {
  // Useful when you need to know the provider UI has mounted.
  console.log('global-payments module init:', event.detail);
});
```

## Related Pages

- [Payment field](/browser/ui-reference/fields/payment)
- [Overview](/browser/modules/)
- [JavaScript events](/browser/behavior/javascript-events)
