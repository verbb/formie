# Mapbox

Mapbox is an address provider module that suggests addresses from Mapbox’s Search Box API under the Address field’s auto-complete input, and fills the sub-fields from the address the visitor picks.

## Events

#### The `formie:address:mapbox:before-init` Event

Triggered before the Mapbox provider starts listening to the auto-complete input. `event.detail.options` holds the query options sent with each search, which you can change.

```js
document.addEventListener('formie:address:mapbox:before-init', (event) => {
  // Prefer addresses near Melbourne.
  event.detail.options.proximity = '144.96,-37.81';
});
```

#### The `formie:address:mapbox:populate` Event

Triggered when Mapbox writes the picked address into the field sub-fields. `event.detail.addressComponents` is the Mapbox feature for the address.

```js
document.addEventListener('formie:address:mapbox:populate', (event) => {
  // Inspect the selected address and react after the field has been populated.
  console.log('Mapbox populated address:', event.detail);
});
```

## Related Pages

- [Address field](/browser/ui-reference/fields/address)
- [Overview](/browser/modules/)
- [JavaScript events](/browser/behavior/javascript-events)
