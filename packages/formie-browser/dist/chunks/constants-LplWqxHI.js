// src/js/modules/address/constants.ts
var e = "[data-formie-address-autocomplete-input]", t = "[data-formie-address-location]", n = {
	autoComplete: "[data-formie-address-autocomplete-input]",
	address1: "[data-formie-address-line1-input]",
	address2: "[data-formie-address-line2-input]",
	address3: "[data-formie-address-line3-input]",
	city: "[data-formie-address-city-input]",
	state: "[data-formie-address-state-input]",
	zip: "[data-formie-address-zip-input]",
	country: "[data-formie-address-country-input]"
}, r = {
	autoComplete: [n.autoComplete, "[data-formie-address-autocomplete-input]"],
	address1: [n.address1, "[data-address1]"],
	address2: [n.address2, "[data-address2]"],
	address3: [n.address3, "[data-address3]"],
	city: [n.city, "[data-city]"],
	state: [n.state, "[data-state]"],
	zip: [n.zip, "[data-zip]"],
	country: [n.country, "[data-country]"]
};
function i(e, t) {
	for (let n of r[t]) {
		let t = e.querySelector(n);
		if (t instanceof HTMLInputElement || t instanceof HTMLSelectElement) return t;
	}
	return null;
}
export { i, n, e as r, t };
