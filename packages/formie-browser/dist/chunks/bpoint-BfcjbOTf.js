import { t } from "./api-vjYG0W0h.js";
// src/js/modules/payments/bpoint.ts
var e = t({
	moduleId: "formie:bpoint",
	defaultRequiredInputSuffixes: ["bpointToken"],
	load: async () => null,
	onBeforePayment: async ({ field: t, services: e }) => {
		if ((t.querySelector("input[name$=\"[bpointToken]\"]")?.value || "").trim() !== "") return !0;
		let n = t.querySelector("[data-bpoint-card=\"cardholder-name\"]")?.value?.trim() || "", r = t.querySelector("[data-bpoint-card=\"card-number\"]")?.value?.replace(/\s+/g, "") || "", i = t.querySelector("[data-bpoint-card=\"expiry-date\"]")?.value || "", a = t.querySelector("[data-bpoint-card=\"security-code\"]")?.value?.trim() || "", o = (i.match(/\d/g) || []).join("").slice(0, 4);
		if (!r || o.length !== 4 || !a) return e.addError("Please provide valid card details to continue."), !1;
		let s = {
			cardholderName: n,
			cardNumber: r,
			expiryDate: o,
			cvn: a
		};
		return e.updateInputs("bpointToken", JSON.stringify(s)), !0;
	},
	onAfterSubmit: async ({ services: t }) => {
		t.updateInputs("bpointToken", "");
	}
});
export { e as bpointModule };
