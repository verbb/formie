import { t as e } from "./api-_zNZ2OqT.js";
import { r } from "./async-ZA9f-l6r.js";
import { i } from "./scripts-BIizDW33.js";
// src/js/modules/payments/eway.ts
var t = [{
	id: "FORMIE_EWAY_SCRIPT_MIN",
	src: "https://secure.ewaypayments.com/scripts/eCrypt.min.js"
}, {
	id: "FORMIE_EWAY_SCRIPT",
	src: "https://secure.ewaypayments.com/scripts/eCrypt.js"
}];
async function n() {
	let e = null;
	for (let n of t) {
		try {
			return await i("eCrypt", {
				id: n.id,
				src: n.src,
				timeoutMs: 1e4
			}), await r(() => {
				let e = window.eCrypt;
				return e && typeof e.encryptValue == "function" ? e : null;
			}, {
				timeoutMs: 1e4,
				intervalMs: 50
			});
		} catch (r) {
			e = r instanceof Error ? r : /* @__PURE__ */ Error("Unknown eWay script load error.");
		}
		t.forEach(({ id: e }) => {
			document.getElementById(e)?.remove();
		});
	}
	throw e || /* @__PURE__ */ Error("Eway encryption script failed to load.");
}
var a = e({
	moduleId: "formie:eway",
	defaultRequiredInputSuffixes: ["ewayTokenData"],
	load: async (e) => {
		let { provider: r } = e.options;
		return r.cseKey?.trim() ? n() : (console.error("[formie] Missing cseKey for Eway."), null);
	},
	onBeforePayment: async (e) => {
		let { field: r, services: i, provider: t, api: a } = e, o = t.cseKey;
		if (!o?.trim()) return i.addError("Missing cseKey for Eway."), !1;
		let s = a;
		if (!s?.encryptValue) try {
			s = await n();
		} catch (e) {
			return i.addError(e instanceof Error ? e.message : "Eway encryption script failed to load."), !1;
		}
		let c = r.querySelector("[data-eway-card=\"cardholder-name\"]")?.value ?? "", l = r.querySelector("[data-eway-card=\"card-number\"]")?.value ?? "", u = r.querySelector("[data-eway-card=\"expiry-date\"]")?.value ?? "", d = r.querySelector("[data-eway-card=\"security-code\"]")?.value ?? "";
		try {
			let e = {
				cardholderName: c,
				cardNumber: s.encryptValue(l, o),
				expiryDate: u,
				securityCode: s.encryptValue(d, o)
			};
			return i.updateInputs("ewayTokenData", JSON.stringify(e)), !0;
		} catch (e) {
			return i.addError(e instanceof Error ? e.message : "Failed to encrypt card details."), !1;
		}
	},
	onAfterSubmit: async ({ services: e }) => {
		e.updateInputs("ewayTokenData", "");
	}
});
export { a as ewayModule };
