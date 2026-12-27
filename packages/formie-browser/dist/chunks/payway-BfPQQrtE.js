import { t } from "./api-_zNZ2OqT.js";
import { t as e } from "./styles-C-gvCOA-.js";
import { i } from "./scripts-BIizDW33.js";
// src/js/modules/payments/payway.ts
e("payway", ["@layer formie-theme{.formie-payway-button{border:var(--formie-border-width) solid var(--formie-color-border-control);border-radius:var(--formie-radius-sm);background:var(--formie-color-surface);box-sizing:border-box;min-height:var(--formie-control-height);padding:var(--formie-space-2)}}"]);
var r = "FORMIE_PAYWAY_SCRIPT", n = t({
	moduleId: "formie:payway",
	defaultRequiredInputSuffixes: ["paywayTokenId"],
	load: async (t) => {
		let { provider: e } = t.options;
		return e.publishableKey?.trim() ? await i("payway", {
			id: r,
			src: "https://api.payway.com.au/rest/v1/payway.js"
		}) : console.error("[formie] Missing publishableKey for PayWay."), null;
	},
	mount: async (t) => {
		let { field: e, services: i, options: r } = t, n = r.provider;
		if (!e.querySelector("[data-formie-payway-button]")) return null;
		let a = window.payway;
		return a ? new Promise((t) => {
			a.createCreditCardFrame({
				layout: "wide",
				publishableApiKey: n.publishableKey || "",
				tokenMode: "callback"
			}, (e, r) => {
				e || !r ? (i.addError(e?.message || "PayWay frame failed to load."), t(null)) : t(r);
			});
		}) : null;
	},
	unmount: async (t) => {
		t.widget?.destroy();
	},
	onBeforePayment: async (t) => {
		let { widget: e, services: i } = t;
		return e ? new Promise((t) => {
			e.getToken((e, r) => {
				e ? (i.addError(e.message), t(!1)) : r?.singleUseTokenId ? (i.updateInputs("paywayTokenId", r.singleUseTokenId), t(!0)) : (i.addError("Tokenization failed."), t(!1));
			});
		}) : (i.addError("PayWay card frame is not ready."), !1);
	},
	onAfterSubmit: async ({ services: t }) => {
		t.updateInputs("paywayTokenId", "");
	}
});
export { n as paywayModule };
