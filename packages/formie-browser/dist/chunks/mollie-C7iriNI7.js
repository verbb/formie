import { t } from "./api-vjYG0W0h.js";
import { s as e } from "./event-names-so_z5rHR.js";
// src/js/modules/payments/mollie.ts
var n = e("mollie", "redirect"), r = t({
	moduleId: "formie:mollie",
	defaultRequiredInputSuffixes: [],
	load: async () => null,
	setup: async ({ services: t, root: e }) => {
		let r = (e) => {
			let n = e.detail?.data;
			n?.checkoutUrl ? window.location.href = n.checkoutUrl : t.addError("Missing Mollie checkout URL.");
		};
		return e.addEventListener(n, r), { destroy: () => {
			e.removeEventListener(n, r);
		} };
	}
});
export { r as mollieModule };
