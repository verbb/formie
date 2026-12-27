import { t } from "./api-_zNZ2OqT.js";
import { i } from "./scripts-BIizDW33.js";
// src/js/modules/payments/square.ts
var n = "FORMIE_SQUARE_SCRIPT", r = t({
	moduleId: "formie:square",
	defaultRequiredInputSuffixes: ["squarePaymentId"],
	load: async (t) => {
		let { provider: r } = t.options, e = r.applicationId, a = r.locationId;
		if (!e?.trim() || !a?.trim()) return console.error("[formie] Missing applicationId or locationId for Square."), null;
		let o = r.environment === "sandbox" ? "https://sandbox.web.squarecdn.com/v1/square.js" : "https://web.squarecdn.com/v1/square.js";
		return await i("Square", {
			id: n,
			src: o
		}), window.Square;
	},
	mount: async (t) => {
		let { api: i, field: n, services: r, options: e } = t, a = e.provider, o = n.querySelector("[data-formie-square-button]");
		if (!o || !i) return null;
		try {
			let t = await i.payments(a.applicationId || "", a.locationId || "").card();
			return await t.attach(o), t;
		} catch (t) {
			return r.addError(t instanceof Error ? t.message : "Unable to initialize payment."), null;
		}
	},
	unmount: async () => {},
	onBeforePayment: async (t) => {
		let { widget: i, services: n } = t;
		if (!i) return n.addError("Square card is not ready."), !1;
		try {
			let t = await i.tokenize();
			return t.status === "OK" && t.token ? (n.updateInputs("squarePaymentId", t.token), !0) : (n.addError(t.errors?.[0]?.message || "Tokenization failed."), !1);
		} catch {
			return n.addError("Payment tokenization failed. Please try again."), !1;
		}
	},
	onAfterSubmit: async ({ services: t }) => {
		t.updateInputs("squarePaymentId", "");
	}
});
export { r as squareModule };
