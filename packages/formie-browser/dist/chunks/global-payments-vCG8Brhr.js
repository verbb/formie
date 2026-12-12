import { t as e } from "./request-profile-DhwkeCpS.js";
import { t } from "./dist-qbOmGR5G.js";
import { t as n } from "./api-Bsm8CNse.js";
import { t as r } from "./debug-rhzqP1j2.js";
import { t as i } from "./csrf-DxHg_ZYt.js";
import { i as a } from "./i18n-BY1ds1BL.js";
import { i as o } from "./scripts-Br6ohEoT.js";
//#region src/js/modules/payments/global-payments.ts
var s = "FORMIE_GLOBAL_PAYMENTS_SCRIPT", c = "https://js.globalpay.com/4.1.21/globalpayments.js", l = "2021-03-22", u = "[data-formie-global-payments-card]", d = "globalPaymentsTokenId", f = r("payments", "global-payments"), p = 0;
function m() {
	return document.querySelector(".secure-payment-form .credit-card-card-number-target") ? (p += 1, `credit-card-${p + 1}-`) : "credit-card-";
}
async function h(n, r, a) {
	let o = new FormData();
	i(o, n), o.set("action", "formie/payment-sessions/initialize"), o.append("handle", r), o.append("sessionToken", a.sessionToken || "");
	try {
		let r = await t(a.sessionEndpoint || n.action, {
			method: "POST",
			body: o
		}, e(n));
		if (r.status < 200 || r.status >= 300) return f.warn("Session request failed.", {
			status: r.status,
			statusText: r.statusText
		}), null;
		let i = await r.json();
		return i.accessToken ? {
			accessToken: String(i.accessToken),
			expiresIn: Number(i.expiresIn) || 0
		} : (f.warn("accessToken missing in session response."), null);
	} catch {
		return f.warn("Network error requesting a session."), null;
	}
}
var g = n({
	moduleId: "formie:global-payments",
	defaultRequiredInputSuffixes: [d],
	load: async () => (await o("GlobalPayments", {
		id: s,
		src: c
	}), window.GlobalPayments),
	mount: async (e) => {
		let { api: t, field: n, services: r, options: i, provider: o } = e, s = n.querySelector(u);
		if (!s || !t || !r.form) return null;
		let c = await h(r.form, i.handle, o);
		if (!c) return r.addError(a("Unable to initialize payment session.")), null;
		let f = c.expiresIn ? Date.now() + c.expiresIn * 1e3 : Infinity;
		t.configure({
			accessToken: c.accessToken,
			apiVersion: l,
			env: o.useSandbox ? "sandbox" : "production",
			...o.accountName ? { accountName: o.accountName } : {}
		}), s.innerHTML = "";
		let p = document.createElement("div");
		s.appendChild(p);
		let g = t.creditCard.form(p, {
			style: "gp-default",
			prefix: m()
		});
		return g.ready((e) => {
			e.submit?.setText(a("Confirm Card")), e.submit?.setLabel(a("Confirm Card"));
		}), g.on("token-success", (e) => {
			let t = String(e?.paymentReference || "").trim();
			r.removeError(), r.removeSuccess(), r.updateInputs(d, t), t ? r.addSuccess(a("Card confirmed. Submit the form to complete payment.")) : r.addError(a("Unable to authorize payment. Please try again."));
		}), g.on("token-error", (e) => {
			r.removeSuccess(), r.updateInputs(d, ""), r.addError(Date.now() >= f ? a("The card form has expired. Refresh the page and try again.") : e?.reasons?.[0]?.message || a("Unable to authorize payment. Please try again."));
		}), g;
	},
	unmount: async ({ field: e, widget: t, services: n }) => {
		t?.dispose?.(), n.updateInputs(d, ""), n.removeSuccess();
		let r = e.querySelector(u);
		r && (r.innerHTML = "");
	},
	onBeforePayment: async ({ services: e, widget: t }) => e.hasToken() ? !0 : (e.addError(a(t ? "Enter your card details and select “Confirm Card” before submitting." : "Unable to initialize payment session.")), !1),
	onAfterSubmit: async ({ services: e }) => {
		e.updateInputs(d, ""), e.removeSuccess();
	}
});
//#endregion
export { g as globalPaymentsModule };
