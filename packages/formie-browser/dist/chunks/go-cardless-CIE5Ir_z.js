import { t } from "./api-vjYG0W0h.js";
import { s as e } from "./event-names-so_z5rHR.js";
// src/js/modules/payments/go-cardless.ts
var n = e("go-cardless", "redirect"), r = t({
	moduleId: "formie:go-cardless",
	defaultRequiredInputSuffixes: [],
	load: async () => null,
	setup: async ({ services: t, root: e }) => {
		let r = (e) => {
			let n = e.detail?.data;
			n?.redirectUrl ? window.location.href = n.redirectUrl : t.addError("Missing GoCardless redirect URL.");
		};
		return e.addEventListener(n, r), { destroy: () => {
			e.removeEventListener(n, r);
		} };
	}
});
export { r as goCardlessModule };
