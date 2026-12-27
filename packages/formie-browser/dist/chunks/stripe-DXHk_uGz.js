import { r as e, t } from "./api-vjYG0W0h.js";
import { t as n } from "./styles-C-gvCOA-.js";
import { i as r, t as o } from "./theme-classes-DrNuVxfN.js";
import { s as a } from "./event-names-so_z5rHR.js";
import { i } from "./scripts-BIizDW33.js";
// src/js/modules/payments/stripe.ts
n("stripe", ["@layer formie-theme{.formie-stripe-placeholder{justify-content:center;align-items:center;gap:var(--formie-space-2);width:100%;min-height:12rem;padding:var(--formie-space-4);border:var(--formie-border-width) solid var(--formie-color-border-control);border-radius:var(--formie-radius-sm);background:var(--formie-color-surface);color:var(--formie-color-text-muted);text-align:center;box-sizing:border-box;flex-direction:column;display:flex}.formie-stripe-placeholder[hidden]{display:none}}"]);
var s = "FORMIE_STRIPE_SCRIPT", c = a("stripe", "confirm"), l = "[data-formie-stripe-elements-placeholder]", u = (e) => !!(e.hidePostalCode && e.billingDetails?.billingAddress), d = (e) => ({ fields: { billingDetails: { address: { postalCode: e } } } }), f = /* @__PURE__ */ new Set([
	"BIF",
	"CLP",
	"DJF",
	"GNF",
	"JPY",
	"KMF",
	"KRW",
	"MGA",
	"PYG",
	"RWF",
	"VND",
	"VUV",
	"XAF",
	"XOF",
	"XPF"
]), p = /* @__PURE__ */ new Set([
	"BHD",
	"JOD",
	"KWD",
	"OMR",
	"TND"
]);
function m(e, t) {
	e && (r(e, t, "fieldErrors", "fieldError"), e.querySelectorAll("[data-payment-placeholder-error]").forEach((e) => {
		r(e, t, "fieldError");
	}));
}
function h(e, t, n = "Loading payment options...") {
	if (!e) return;
	m(e, t), e.removeAttribute("hidden"), e.innerHTML = "";
	let r = document.createElement("div");
	o(r, t, "loading");
	let a = document.createElement("div");
	a.textContent = n, e.append(r, a);
}
function g(e, t, n) {
	if (!e) return;
	m(e, t), e.removeAttribute("hidden"), o(e, t, "fieldErrors"), e.innerHTML = "";
	let r = document.createElement("div");
	r.setAttribute("data-payment-placeholder-error", ""), r.textContent = n, o(r, t, "fieldError"), e.appendChild(r);
}
var _ = t({
	moduleId: "formie:stripe",
	defaultRequiredInputSuffixes: ["stripePaymentIntentId"],
	load: async (e) => {
		let { provider: t } = e.options, n = t.publishableKey;
		return n?.trim() ? (await i("Stripe", {
			id: s,
			src: "https://js.stripe.com/v3"
		}))(n) : (console.error("[formie] Missing publishableKey for Stripe."), null);
	},
	mount: async (e) => {
		let { api: t, field: n, services: r, provider: o } = e, a = n.querySelector("[data-formie-stripe-elements]"), i = n.querySelector(l), s = n, c = r.form || r.root;
		if (!a || !t) return null;
		let _ = o.initialPaymentInformation || {}, v = Array.isArray(o.paymentMethodTypes) ? o.paymentMethodTypes.filter((e) => typeof e == "string" && e !== "") : [], y = [_.amount, _.currency].map((e) => String(e ?? "").trim()).filter((e, t) => (t === 0 ? o.amountType : o.currencyType) === "dynamic" && e !== ""), b = () => {
			let e = r.resolveAmount({
				type: o.amountType,
				value: _.amount
			});
			if (!e.ok) return {
				ok: !1,
				error: "error" in e ? e.error : "Provide a payment amount to proceed."
			};
			let t = r.resolveCurrency({
				type: o.currencyType,
				value: _.currency
			});
			if (!t.ok) return {
				ok: !1,
				error: "error" in t ? t.error : "Provide a payment currency to proceed."
			};
			let n = t.value.toLowerCase(), a = o.amountType === "dynamic" || o.currencyType === "dynamic" ? function(e, t) {
				return f.has(t.toUpperCase()) ? Math.ceil(e) : p.has(t.toUpperCase()) ? Math.round((e + 2 ** -52) * 100) * 10 : Math.round((e + 2 ** -52) * 100);
			}(e.value, n) : e.value;
			return {
				ok: !0,
				value: {
					..._,
					capture_method: "automatic",
					mode: o.paymentType === "subscription" ? "subscription" : "payment",
					appearance: {},
					amount: a,
					currency: n,
					...v.length > 0 ? { paymentMethodTypes: v } : {}
				}
			};
		}, x = () => {
			let e = {};
			return o.hideWallets && (e.applePay = "never", e.googlePay = "never"), o.hideLink && (e.link = "never"), {
				...Object.keys(e).length > 0 ? { wallets: e } : {},
				...u(o) ? d("never") : {}
			};
		}, S = () => {
			try {
				s.__formieStripeWidget?.paymentElement?.destroy?.();
			} catch {}
			s.__formieStripeWidget = null, s.__formieStripeElements = void 0, a.innerHTML = "";
		}, C = () => {
			let e = b();
			if (!e.ok) S(), g(i, c, "error" in e ? e.error : "Unable to resolve payment details.");
			else try {
				if (s.__formieStripeAmount = e.value.amount, s.__formieStripeWidget && s.__formieStripeElements) {
					s.__formieStripeElements.update(e.value), m(i, c), i?.setAttribute("hidden", "hidden");
					return;
				}
				h(i, c);
				let n = t.elements(e.value), r = n.create("payment", x());
				s.__formieStripePostalCodeHidden = u(o), s.__formieStripePostalCode = "", r.mount(a), r.on?.("loaderror", (e) => {
					let t = e?.error?.message || "Unable to load payment options.";
					S(), g(i, c, t);
				}), r.on?.("ready", () => {
					m(i, c), i?.setAttribute("hidden", "hidden");
				}), s.__formieStripeElements = n, s.__formieStripeInstance = t, s.__formieStripeWidget = {
					elements: n,
					paymentElement: r
				}, r.on || (m(i, c), i?.setAttribute("hidden", "hidden"));
			} catch (e) {
				S(), g(i, c, e instanceof Error ? e.message : "Unable to initialize Stripe payment element.");
			}
		};
		return s.__formieStripeEvaluateAndRender = C, s.__formieStripeDynamicUnbind?.(), y.length > 0 && (s.__formieStripeDynamicUnbind = r.watchFieldValueChanges(y, () => {
			C();
		}, 600)), C(), s.__formieStripeWidget || null;
	},
	unmount: async (e) => {
		let t = e.field;
		t.__formieStripeWidget?.paymentElement?.destroy(), t.__formieStripeWidget = null, t.__formieStripeElements = void 0, t.__formieStripeInstance = null, t.__formieStripeLastClientSecret = void 0, t.__formieStripeEvaluateAndRender = null, t.__formieStripeDynamicUnbind?.(), t.__formieStripeDynamicUnbind = null;
	},
	onBeforePayment: async (e) => {
		let { widget: t, services: n, field: r, provider: o } = e, a = r, i = t;
		if (i?.elements || (a.__formieStripeEvaluateAndRender?.(), i = a.__formieStripeWidget || null), !i?.elements) return !1;
		a.__formieStripePostalCodeHidden && (a.__formieStripePostalCode = n.getBillingData({ billingAddress: o.billingDetails?.billingAddress }).billing_details?.address?.postal_code || "", a.__formieStripePostalCode || (i.paymentElement.update?.(d("auto")), a.__formieStripePostalCodeHidden = !1));
		let s = await i.elements.submit();
		return !s?.error || (n.addError(s.error.message), !1);
	},
	setup: async (t) => {
		let { services: n, options: r } = t, o = r.provider, a = t.target;
		return a.__formieStripeConfirmUnbind?.(), a.__formieStripeConfirmUnbind = n.events.onForm(c, async (t) => {
			try {
				let r = t.detail?.data;
				if (!r?.clientSecret || !e(a) || a.__formieStripeConfirming || a.__formieStripeLastClientSecret === r.clientSecret) return;
				let i = a.__formieStripeElements;
				if (!i) {
					n.addError("Stripe elements not ready for 3DS.");
					return;
				}
				let s = a.__formieStripeInstance, c = o.publishableKey;
				if (!s || !c) {
					n.addError("Stripe is not initialized.");
					return;
				}
				if (a.__formieStripeConfirming = !0, r.type !== "setup" && typeof r.amount == "number" && r.amount !== a.__formieStripeAmount) {
					i.update({ amount: r.amount }), a.__formieStripeAmount = r.amount;
					let e = await i.submit();
					if (e?.error) {
						n.releaseSubmitLoading(), n.addError(e.error.message);
						return;
					}
				}
				let l = new URL(r.returnUrl || window.location.href);
				l.searchParams.set("origin", window.location.href);
				let u = await (r.type === "setup" ? s.confirmSetup : s.confirmPayment)({
					elements: i,
					clientSecret: r.clientSecret,
					redirect: "if_required",
					confirmParams: {
						return_url: l.toString(),
						...a.__formieStripePostalCodeHidden ? { payment_method_data: { billing_details: { address: { postal_code: a.__formieStripePostalCode || "" } } } } : {}
					}
				});
				if (u?.error) {
					n.releaseSubmitLoading(), n.addError(u.error.message);
					return;
				}
				r.subscriptionId && n.updateInputs("stripeSubscriptionId", r.subscriptionId);
				let d = u && "paymentIntent" in u ? u.paymentIntent : null, f = u && "setupIntent" in u ? u.setupIntent : null;
				if (d?.id) n.updateInputs("stripePaymentIntentId", d.id);
				else if (f?.id) n.updateInputs("stripePaymentIntentId", f.id);
				else {
					n.releaseSubmitLoading(), n.addError("Stripe confirmation did not return an intent ID.");
					return;
				}
				a.__formieStripeLastClientSecret = r.clientSecret, n.triggerSubmit();
			} catch (e) {
				n.releaseSubmitLoading(), n.addError(e instanceof Error ? e.message : "Unable to confirm Stripe payment.");
			} finally {
				a.__formieStripeConfirming = !1;
			}
		}), { destroy: () => {
			a.__formieStripeConfirmUnbind?.(), a.__formieStripeConfirmUnbind = null;
		} };
	},
	onAfterSubmit: async (e) => {
		let t = e.field;
		e.result?.ok && !e.result?.nextPage && (t.__formieStripeWidget?.paymentElement?.destroy?.(), t.__formieStripeWidget = null, t.__formieStripeElements = void 0, e.services.updateInputs(["stripePaymentIntentId", "stripeSubscriptionId"], ""), t.__formieStripeLastClientSecret = void 0);
	}
});
export { _ as stripeModule };
