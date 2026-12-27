import { s } from "./dist-DVk6DRWd.js";
import { t } from "./api-vjYG0W0h.js";
import { t as n } from "./csrf-aeHT3Zx0.js";
import { t as r } from "./debug-y7L6bG3V.js";
import { i } from "./i18n-_3K79jcM.js";
import { t as a } from "./request-profile-XcvUZy5t.js";
import { i as o } from "./scripts-BIizDW33.js";
// src/js/modules/payments/global-payments.ts
var e = "FORMIE_GLOBAL_PAYMENTS_SCRIPT", c = "https://js.globalpay.com/4.1.21/globalpayments.js", l = "2021-03-22", u = "[data-formie-global-payments-card]", d = "globalPaymentsTokenId", f = r("payments", "global-payments"), p = 0;
async function m(t, r, i) {
	let o = new FormData();
	n(o, t), o.set("action", "formie/payment-sessions/initialize"), o.append("handle", r), o.append("sessionToken", i.sessionToken || "");
	try {
		let n = await s(i.sessionEndpoint || t.action, {
			method: "POST",
			body: o
		}, a(t));
		if (n.status < 200 || n.status >= 300) return f.warn("Session request failed.", {
			status: n.status,
			statusText: n.statusText
		}), null;
		let r = await n.json();
		return r.accessToken ? {
			accessToken: String(r.accessToken),
			expiresIn: Number(r.expiresIn) || 0
		} : (f.warn("accessToken missing in session response."), null);
	} catch {
		return f.warn("Network error requesting a session."), null;
	}
}
var h = t({
	moduleId: "formie:global-payments",
	defaultRequiredInputSuffixes: [d],
	load: async () => (await o("GlobalPayments", {
		id: e,
		src: c
	}), window.GlobalPayments),
	mount: async (s) => {
		let { api: t, field: n, services: r, options: a, provider: o } = s, e = n.querySelector(u);
		if (!e || !t || !r.form) return null;
		let c = await m(r.form, a.handle, o);
		if (!c) return r.addError(i("Unable to initialize payment session.")), null;
		let f = c.expiresIn ? Date.now() + c.expiresIn * 1e3 : 1e400;
		t.configure({
			accessToken: c.accessToken,
			apiVersion: l,
			env: o.useSandbox ? "sandbox" : "production",
			...o.accountName ? { accountName: o.accountName } : {}
		}), e.innerHTML = "";
		let h = document.createElement("div");
		e.appendChild(h);
		let g = t.creditCard.form(h, {
			style: "gp-default",
			prefix: document.querySelector(".secure-payment-form .credit-card-card-number-target") ? (p += 1, `credit-card-${p + 1}-`) : "credit-card-"
		});
		return g.ready((s) => {
			s.submit?.setText(i("Confirm Card")), s.submit?.setLabel(i("Confirm Card"));
		}), g.on("token-success", (s) => {
			let t = String(s?.paymentReference || "").trim();
			r.removeError(), r.removeSuccess(), r.updateInputs(d, t), t ? r.addSuccess(i("Card confirmed. Submit the form to complete payment.")) : r.addError(i("Unable to authorize payment. Please try again."));
		}), g.on("token-error", (s) => {
			r.removeSuccess(), r.updateInputs(d, ""), r.addError(Date.now() >= f ? i("The card form has expired. Refresh the page and try again.") : s?.reasons?.[0]?.message || i("Unable to authorize payment. Please try again."));
		}), g;
	},
	unmount: async ({ field: s, widget: t, services: n }) => {
		t?.dispose?.(), n.updateInputs(d, ""), n.removeSuccess();
		let r = s.querySelector(u);
		r && (r.innerHTML = "");
	},
	onBeforePayment: async ({ services: s, widget: t }) => s.hasToken() ? !0 : (s.addError(i(t ? "Enter your card details and select “Confirm Card” before submitting." : "Unable to initialize payment session.")), !1),
	onAfterSubmit: async ({ services: s }) => {
		s.updateInputs(d, ""), s.removeSuccess();
	}
});
export { h as globalPaymentsModule };
