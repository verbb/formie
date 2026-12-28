import { n as a } from "./chunks/request-profile-XcvUZy5t.js";
import { a as c, i as l, s as d, v as i } from "./chunks/dist-DVk6DRWd.js";
import { c as e, d as o, l as s, o as t, r as n, t as u, u as r } from "./chunks/event-names-so_z5rHR.js";
import { S as f, _ as p, a as m, b as h, c as g, d as _, f as v, g as ee, h as te, i as y, l as b, m as ne, o as re, p as x, s as ie, t as S, u as ae, v as oe, x as C, y as se } from "./chunks/api-vjYG0W0h.js";
import { i as w, r as ce, t as T } from "./chunks/theme-classes-DrNuVxfN.js";
import { n as E } from "./chunks/skip-CJgMrPxa.js";
import { i as le, t as ue } from "./chunks/csrf-aeHT3Zx0.js";
import { a as D, i as de, n as et, r as tt, t as O } from "./chunks/debug-y7L6bG3V.js";
import { n as k, t as A } from "./chunks/http-BPG54hPb.js";
import { i as nt } from "./chunks/async-ZA9f-l6r.js";
import { a as j, i as M, n as rt, r as it, t as at } from "./chunks/i18n-_3K79jcM.js";
import { n as ot, t as st } from "./chunks/api-CQ0kJjZF.js";
import { t as ct } from "./chunks/api-CZ5ty-td.js";
import { i as lt, n as ut, r as dt, t as en } from "./chunks/field-references.resolver-Hs0Txy2V.js";
import { n as tn, r as nn, t as rn } from "./chunks/field-references.keys-D1Woonva.js";
// src/js/compatibility/event-map.ts
var an = [
	{
		legacyEvent: "onFormieLoaded",
		canonicalEvent: "formie:mount:after",
		disposition: "approximate",
		target: "document"
	},
	{
		legacyEvent: "onFormieInit",
		canonicalEvent: "formie:mount:after",
		disposition: "approximate",
		target: "document"
	},
	{
		legacyEvent: "onFormieReady",
		canonicalEvent: "formie:mount:after",
		disposition: "safe"
	},
	{
		legacyEvent: "onAfterFormieSubmit",
		canonicalEvent: "formie:submit:result",
		disposition: "safe"
	},
	{
		legacyEvent: "onFormieSubmitError",
		canonicalEvent: "formie:submit:result",
		disposition: "safe"
	},
	{
		legacyEvent: "onFormiePageToggle",
		canonicalEvent: "formie:page:navigate:after",
		disposition: "safe"
	},
	{
		legacyEvent: "onBeforeFormieSubmit",
		canonicalEvent: "formie:submit:before",
		disposition: "approximate"
	},
	{
		legacyEvent: "onFormieValidate",
		canonicalEvent: "formie:stage:validate:before",
		disposition: "approximate"
	},
	{
		legacyEvent: "onAfterFormieValidate",
		canonicalEvent: "formie:stage:validate:after",
		disposition: "approximate"
	},
	{
		legacyEvent: "onFormieSubmit",
		canonicalEvent: "formie:submit:after",
		disposition: "approximate"
	}
], on = [
	{
		legacyEvent: "formieValidatorInitialized",
		canonicalEvent: "formie:validator:ready",
		disposition: "safe"
	},
	{
		legacyEvent: "formieValidatorDestroyed",
		canonicalEvent: "formie:validator:destroy",
		disposition: "safe"
	},
	{
		legacyEvent: "formieValidatorShowError",
		canonicalEvent: "formie:validator:show-error",
		disposition: "safe"
	},
	{
		legacyEvent: "formieValidatorClearError",
		canonicalEvent: "formie:validator:clear-error",
		disposition: "safe"
	}
];
function sn(e) {
	if (!e) return {
		enabled: !1,
		legacyDomEvents: !1,
		legacyValidatorEvents: !1
	};
	if (e === !0) return {
		enabled: !0,
		legacyDomEvents: !0,
		legacyValidatorEvents: !0
	};
	let t = e.legacyDomEvents ?? !0, n = e.legacyValidatorEvents ?? !0;
	return {
		enabled: t || n,
		legacyDomEvents: t,
		legacyValidatorEvents: n
	};
}
function cn({ target: e, form: t, instance: n, options: r, unbinds: i }) {
	r.legacyDomEvents && an.forEach((r) => {
		let a = (i) => {
			i instanceof CustomEvent && function(e, t) {
				return e.canonicalEvent === "formie:submit:result" ? e.legacyEvent === "onAfterFormieSubmit" ? !!t?.ok : e.legacyEvent !== "onFormieSubmitError" || t?.ok === !1 : !0;
			}(r, i.detail) && (
			// src/js/compatibility/dom-adapter.ts
			function(e, t, n) {
				e.dispatchEvent(new CustomEvent(t, {
					bubbles: !0,
					detail: n
				}));
			})(r.target === "document" ? document : t, r.legacyEvent, function(e, t, n, r, i) {
				let a = globalThis.Formie || i;
				return e.legacyEvent === "onFormieLoaded" ? { formie: a } : e.legacyEvent === "onFormieInit" ? {
					formie: a,
					form: i,
					$form: r,
					formId: i.id
				} : e.legacyEvent === "onFormieReady" ? {
					...t && typeof t == "object" ? t : {},
					form: r,
					target: n,
					instance: i
				} : e.legacyEvent === "onFormiePageToggle" ? function(e, t) {
					let n = t && typeof t == "object" ? t : {}, r = typeof n.pageId == "string" ? n.pageId : "", i = Array.from(e.querySelectorAll("[data-formie-page-id]"));
					return { data: {
						nextPageId: r,
						nextPageIndex: i.findIndex((e) => e.getAttribute("data-formie-page-id") === r),
						totalPages: i.length
					} };
				}(r, t) : t;
			}(r, i.detail, e, t, n));
		};
		e.addEventListener(o(r.canonicalEvent), a), i.push(() => {
			e.removeEventListener(o(r.canonicalEvent), a);
		});
	});
}
// src/js/compatibility/validator-adapter.ts
function N(e, t, n) {
	e.dispatchEvent(new CustomEvent(t, {
		bubbles: !0,
		detail: n
	}));
}
function ln(e, t) {
	return !!e && typeof e == "object" && e.validator === t;
}
function un({ target: e, form: t, validatorDetail: n, options: r, unbinds: i }) {
	if (!r.legacyValidatorEvents || !n) return;
	let { validator: a, addValidator: o, removeValidator: s } = n, c = {
		...n,
		form: t,
		target: e
	};
	N(document, "formieValidatorInitialized", c);
	let l = (e) => {
		e instanceof CustomEvent && ln(e.detail, a) && N(document, "formieValidatorDestroyed", {
			...c,
			...e.detail
		});
	}, u = (n) => {
		n instanceof CustomEvent && ln(n.detail, a) && n.target instanceof Element && t.contains(n.target) && N(n.target, "formieValidatorShowError", {
			...n.detail,
			addValidator: o,
			removeValidator: s,
			form: t,
			target: e
		});
	}, d = (n) => {
		n instanceof CustomEvent && ln(n.detail, a) && n.target instanceof Element && t.contains(n.target) && N(n.target, "formieValidatorClearError", {
			...n.detail,
			addValidator: o,
			removeValidator: s,
			form: t,
			target: e
		});
	};
	document.addEventListener("formie:validator:destroy", l), document.addEventListener("formie:validator:show-error", u), document.addEventListener("formie:validator:clear-error", d), i.push(() => {
		document.removeEventListener("formie:validator:destroy", l), document.removeEventListener("formie:validator:show-error", u), document.removeEventListener("formie:validator:clear-error", d);
	});
}
// src/js/core/error-aria-live.ts
function P(e) {
	let t = (e.dataset.formieErrorAriaLive || "polite").trim().toLowerCase();
	return t === "assertive" || t === "off" ? t : "polite";
}
function dn(e) {
	return e === "off" ? null : e;
}
function er(e, t) {
	t ? (e.setAttribute("aria-live", t), e.setAttribute("aria-atomic", "true")) : (e.removeAttribute("aria-live"), e.removeAttribute("aria-atomic"));
}
// src/js/core/field-error-aria.ts
function tr(e, t) {
	let n = (e.getAttribute("aria-describedby") || "").trim(), r = n ? n.split(/\s+/) : [];
	r.includes(t) || r.push(t), e.setAttribute("aria-describedby", r.join(" ").trim());
}
function nr(e, t = document) {
	let n = (e.getAttribute("aria-describedby") || "").trim();
	if (!n) return;
	let r = n.split(/\s+/).filter((e) => !!e && !!t.getElementById(e));
	r.length ? e.setAttribute("aria-describedby", r.join(" ")) : e.removeAttribute("aria-describedby");
}
function rr(e, t) {
	e.setAttribute("aria-errormessage", t), tr(e, t);
}
function ir(e, t = []) {
	t.forEach((t) => {
		e.getAttribute("aria-errormessage") === t && e.removeAttribute("aria-errormessage");
	}), !t.length && e.hasAttribute("aria-errormessage") && e.removeAttribute("aria-errormessage"), nr(e);
}
// src/js/core/validation-focus.ts
function ar(e) {
	return Array.from(e.querySelectorAll("[data-formie-field-handle]")).find((e) => e.getAttribute("data-formie-field-has-error") === "true" || e.querySelector("[data-formie-field-error]") !== null) || null;
}
function or(e) {
	if (e instanceof HTMLTextAreaElement) {
		let t = e.richText;
		if (t) return t.content;
	}
	return e;
}
function sr(e) {
	for (let t of e) {
		let e = or(t);
		if (!(e instanceof HTMLInputElement && e.type === "hidden") && e.getClientRects().length > 0) return e;
	}
	return null;
}
function cr(e) {
	return e.querySelector("[data-formie-message-error], [data-formie-error-container], [data-formie-errors]");
}
function lr(e) {
	return !!ar(e) || !!cr(e);
}
function F(e) {
	let t = ar(e);
	if (t) {
		let e = function(e) {
			return sr(Array.from(e.querySelectorAll("[aria-invalid=\"true\"]")).filter((e) => !E(e))) || sr(Array.from(e.querySelectorAll("input:not([type=\"hidden\"]):not([disabled]), select:not([disabled]), textarea:not([disabled])")));
		}(t);
		if (e) {
			if (e.scrollIntoView({
				behavior: "smooth",
				block: "center"
			}), typeof e.focus == "function") try {
				e.focus({ preventScroll: !0 });
			} catch {
				e.focus();
			}
			return !0;
		}
		return t.scrollIntoView({
			behavior: "smooth",
			block: "center"
		}), !0;
	}
	let n = cr(e);
	return n ? (n.scrollIntoView({
		behavior: "smooth",
		block: "center"
	}), !0) : !1;
}
function ur(e, t) {
	let n = e.querySelector("[data-formie-field-errors]");
	if (n) return n;
	let r = e.querySelector("[data-formie-field-content]"), i = e.querySelector("[data-formie-field-control]"), a = (
	// src/js/core/field-error-container.ts
	function(e) {
		return e.querySelector("[data-formie-field-layout]")?.getAttribute("data-formie-error-position")?.trim() === "above" ? "above" : "below";
	})(e), o = document.createElement("div");
	return o.setAttribute("data-formie-field-errors", "true"), t?.(o), r && i ? a === "above" ? r.insertBefore(o, i) : r.appendChild(o) : e.appendChild(o), o;
}
// src/js/theme/message-attributes.ts
function dr(e, t, n, r = !1) {
	let i = t.getAttribute("data-formie-message-attributes"), a;
	if (!i) return;
	try {
		a = JSON.parse(i);
	} catch {
		return;
	}
	if (!a || typeof a != "object" || Array.isArray(a)) return;
	let o = a[n];
	o && typeof o == "object" && !Array.isArray(o) && Object.entries(o).forEach(([t, n]) => {
		t === "class" || !/^[^\s"'<>/=]+$/.test(t) || typeof n != "string" && n !== !0 || (r ? e.removeAttribute(t) : e.setAttribute(t, n === !0 ? "" : n));
	});
}
// src/js/core/submit-result-ui.ts
var I = /* @__PURE__ */ new WeakMap();
function ei(e) {
	return (e.dataset.formieCompletionBehavior || e.dataset.formieSubmitAction || "").trim();
}
function ti(e) {
	return (e.dataset.formieErrorMessagePosition ?? "top-form").trim();
}
function ni(e) {
	return (e.dataset.formieSuccessMessagePosition || e.dataset.formieSubmitActionMessagePosition || "").trim();
}
function ri(e) {
	let t = e.dataset.formieHideFormAfterSubmit ?? e.dataset.formieSubmitActionFormHide;
	if (t === void 0) return !1;
	let n = t.trim().toLowerCase();
	return n === "true" || n === "1" || n === "";
}
function ii(e) {
	return e.querySelector("[data-formie-form-messages-top]") || e;
}
function ai(e) {
	return e.querySelector("[data-formie-form-messages-bottom]") || e;
}
function oi(e) {
	let t = ti(e), n = t === "bottom-form" ? ai(e) : ii(e), r = n.querySelector("[data-formie-error-container], [data-formie-errors]");
	return r || ((r = document.createElement("div")).setAttribute("data-formie-errors", "true"), T(r, e, "errors")), r.setAttribute("data-formie-error-container", "true"), t === "bottom-form" ? n.append(r) : n.prepend(r), r;
}
function si(e, t) {
	let n = t.querySelector("[data-formie-error-message-container], [data-formie-message][data-formie-message-error]");
	return n || ((n = document.createElement("div")).setAttribute("data-formie-error-message-container", "true"), t.appendChild(n)), dr(n, e, "messageError"), n.setAttribute("data-formie-message", "true"), n.setAttribute("data-formie-message-error", "true"), T(n, e, "message", "messageError"), n.setAttribute("role", "alert"), er(n, dn(P(e))), n;
}
function ci(e) {
	e.querySelectorAll("[data-formie-field-handle]").forEach((t) => {
		let n = t.querySelector("[data-formie-field-errors]"), r = Array.from(t.querySelectorAll("[data-formie-field-error]")).map((e) => e.id).filter(Boolean);
		w(t, e, "fieldLayoutError"), t.removeAttribute("data-formie-field-has-error"), t.querySelectorAll("[data-formie-field-error]").forEach((e) => {
			e.remove();
		}), n && !n.querySelector("[data-formie-field-error]") && (n.innerHTML = ""), t.querySelectorAll("input, select, textarea").forEach((t) => {
			t.removeAttribute("aria-invalid"), w(t, e, "fieldControlError"), t.removeAttribute("data-formie-input-has-error"), ir(t, r);
		});
	}), p(e);
}
function li(e) {
	e.querySelectorAll("[data-formie-error-container], [data-formie-errors]").forEach((t) => {
		t.querySelectorAll("[data-formie-error]").forEach((e) => {
			e.remove();
		}), w(t, e, "message", "messageError"), t.removeAttribute("data-formie-message"), t.removeAttribute("data-formie-message-error"), t.removeAttribute("role"), t.removeAttribute("aria-live"), t.removeAttribute("aria-atomic"), t.querySelector("[data-formie-error]") || (t.innerHTML = "");
	});
}
function ui(e) {
	(function(e) {
		let t = I.get(e);
		typeof t == "number" && (window.clearTimeout(t), I.delete(e));
	})(e), e.querySelectorAll("[data-formie-message-success]:not([data-formie-success-container])").forEach((e) => {
		e.remove();
	}), e.querySelectorAll("[data-formie-success-container]").forEach((t) => {
		t.querySelectorAll("[data-formie-success]").forEach((e) => {
			e.remove();
		}), dr(t, e, "messageSuccess", !0), w(t, e, "message", "messageSuccess"), t.removeAttribute("data-formie-message"), t.removeAttribute("data-formie-message-success"), t.removeAttribute("role"), t.removeAttribute("aria-live"), t.removeAttribute("aria-atomic"), t.querySelector("[data-formie-success]") || (t.innerHTML = "");
	}), ei(e) === "message" && ri(e) || b(e, !1);
}
function di(e) {
	e.querySelectorAll("[aria-invalid=\"true\"]").forEach((e) => {
		e.removeAttribute("aria-invalid");
	});
}
function ea(e, t) {
	let n = dn(P(e));
	Object.entries(t).forEach(([t, r]) => {
		let i = `fields[${t.split(".").join("][")}]`, a = e.querySelector(`[name="${CSS.escape(i)}"], [name="${CSS.escape(i + "[]")}"]`)?.closest("[data-formie-field-handle]") || e.querySelector(`[data-formie-field-handle="${CSS.escape(t)}"]`);
		if (!a) return;
		let o = function(e) {
			return ur(e, (t) => {
				T(t, e, "fieldErrors");
			});
		}(a), s = o.id && o.id.trim() ? o.id : `${t}-errors`;
		o.id = s, er(o, n), T(a, e, "fieldLayoutError"), a.setAttribute("data-formie-field-has-error", "true"), r.forEach((t, n) => {
			let r = document.createElement("div");
			r.setAttribute("data-formie-field-error", "true"), r.id = `${s}-${n + 1}`, T(r, e, "fieldError"), r.textContent = t, o.appendChild(r);
		});
		let c = o.querySelector("[data-formie-field-error]")?.id;
		a.querySelectorAll("input, select, textarea").forEach((t) => {
			t.setAttribute("aria-invalid", "true"), T(t, e, "fieldControlError"), t.setAttribute("data-formie-input-has-error", "true"), c && rr(t, c);
			let n = a.querySelector("[data-formie-instructions]");
			n?.id && tr(t, n.id);
		});
	}), p(e);
}
function ta(e, t) {
	if (!ti(e)) return;
	let n = oi(e), r = si(e, n);
	T(n, e, "errors"), t.forEach((t) => {
		let n = document.createElement("div");
		n.setAttribute("data-formie-error", "true"), T(n, e, "error"), n.innerHTML = t, r.appendChild(n);
	});
}
function na(e, t, n = {}) {
	let r = ni(e);
	if (!r) return;
	let i = function(e, t) {
		let n = e.querySelector("[data-formie-success-container]"), r = t === "top-form" ? ii(e) : t === "bottom-form" && !ri(e) ? ai(e) : e;
		return n || ((n = document.createElement("div")).setAttribute("data-formie-success-container", "true"), T(n, e, "successes")), t === "bottom-form" ? r.append(n) : r.prepend(n), n;
	}(e, r);
	dr(i, e, "messageSuccess"), T(i, e, "message", "messageSuccess"), i.setAttribute("data-formie-message", "true"), i.setAttribute("data-formie-message-success", "true"), i.setAttribute("role", "status"), i.setAttribute("aria-live", "polite"), i.setAttribute("aria-atomic", "true");
	let a = document.createElement("div");
	a.setAttribute("data-formie-success", "true"), T(a, e, "success"), a.innerHTML = t, i.appendChild(a), n.hideForm !== !1 && ri(e) && b(e, !0);
	let o = e.dataset.formieScrollToTop?.trim().toLowerCase();
	o !== void 0 && [
		"",
		"true",
		"1"
	].includes(o) && i.scrollIntoView({
		behavior: "smooth",
		block: "start"
	});
	let s = function(e) {
		let t = (e.dataset.formieSuccessMessageTimeout || e.dataset.formieSubmitActionMessageTimeout || "").trim();
		if (!t) return null;
		let n = Number.parseFloat(t);
		return !Number.isFinite(n) || n < 0 ? null : Math.round(n * 1e3);
	}(e);
	if (s !== null) {
		let t = window.setTimeout(() => {
			I.delete(e), ui(e);
		}, s);
		I.set(e, t);
	}
}
function L(e, t) {
	if (ci(e), li(e), ui(e), di(e), t.ok) {
		let n = t.meta?.summaryTokens;
		n && typeof n == "object" && e.querySelectorAll("[data-formie-field-uid]").forEach((e) => {
			let t = n[e.dataset.formieFieldUid || ""];
			typeof t == "string" && t && e.querySelector("[data-formie-summary-container]")?.setAttribute("data-formie-summary-token", t);
		}), function(e, t) {
			return !t.message || t.nextPage || t.redirect ? !1 : t.action === "save" || ei(e) === "message" && ni(e) !== "";
		}(e, t) && na(e, t.message || "", { hideForm: t.action !== "save" });
	} else if (!t.ok) {
		if (function(e) {
			if (e.ok || e.keepSubmitLoading !== !0) return !1;
			let t = e.payment?.status;
			return t === "requiresAction" || t === "pending" || t === "unknown";
		}(t)) {
			let n = String(t.payment?.message || "").trim();
			n && function(e, t) {
				let n = oi(e), r = si(e, n);
				T(n, e, "errors");
				let i = document.createElement("div");
				i.setAttribute("data-formie-notice", "true"), i.setAttribute("role", "status"), T(i, e, "message"), i.textContent = t, r.appendChild(i);
			}(e, n);
			return;
		}
		t.fieldErrors && ea(e, t.fieldErrors), t.formErrors?.length ? ta(e, t.formErrors) : !t.fieldErrors && t.message && ta(e, [t.message]), F(e);
	}
}
// src/js/core/revise-pages.ts
function R(e) {
	return e.hasAttribute("data-formie-revise");
}
function ra(e) {
	return x(e).filter((e) => !e.hasAttribute("data-formie-conditionally-hidden"));
}
function ia(e) {
	return x(e).find((e) => !e.hasAttribute("data-formie-page-hidden")) || null;
}
function aa(e) {
	return !!e.querySelector("[data-formie-field-has-error]");
}
function oa(e, t, n, r) {
	if (!r || !n) return !0;
	let i = n.submit(t, { final: !1 });
	return !i.length || (L(e, {
		ok: !1,
		stage: "validate",
		code: "VALIDATION_FAILED",
		message: n.config.errorMessage || "Validation failed.",
		fieldErrors: n.getFieldErrors(i),
		formErrors: [n.config.errorMessage || "Validation failed."]
	}), F(e), !1);
}
function sa(e, t, n) {
	let r = t.getAttribute("data-formie-page-id");
	r && (V(e), n?.resetLiveState(), m(e, r), g(e), C(e, "formie:page:navigate:after", { pageId: r }));
}
function ca(e) {
	let t = ia(e);
	if (t && aa(t)) return;
	let n = ra(e).find(aa)?.getAttribute("data-formie-page-id");
	n && (m(e, n), F(e));
}
// src/js/transport/forms-api.ts
var z = O("general", "transport");
async function la(e, t, n = {}, r = {}) {
	let i = JSON.stringify({
		handle: t,
		renderOptions: n
	});
	z.log("requestRender start.", {
		endpoint: e,
		handle: t
	});
	let a = await k(e, {
		...r,
		method: "POST",
		body: i,
		headers: { "Content-Type": "application/json" }
	});
	return z.log("requestRender complete.", { hasHtml: !!a.html }), a;
}
async function ua(e, t, n = {}, r = {}) {
	let i = JSON.stringify({
		query: "\nquery FormieHtmlForm($handle: String!, $input: ServerRenderPayloadInput) {\n  formieHtmlForm(handle: $handle, input: $input) {\n    html\n  }\n}",
		variables: {
			handle: t,
			input: function(e) {
				let t = {};
				return [
					"theme",
					"themeConfig",
					"locale",
					"siteId"
				].forEach((n) => {
					e[n] !== void 0 && (t[n] = e[n]);
				}), t;
			}(n)
		}
	});
	z.log("requestGraphqlRender start.", {
		endpoint: e,
		handle: t
	});
	let a = await k(e, {
		...r,
		method: "POST",
		body: i,
		headers: { "Content-Type": "application/json" }
	});
	if (Array.isArray(a.errors) && a.errors.length > 0) throw Error(a.errors.map((e) => e.message || "Unknown GraphQL error").join("; "));
	if (!a.data?.formieHtmlForm) throw Error(`Form not found for handle "${t}".`);
	let o = a.data.formieHtmlForm;
	return z.log("requestGraphqlRender complete.", { hasHtml: !!o.html }), o;
}
async function da(e, t, n, r = {}, i, a, o) {
	let s = new URL(e, window.location.origin);
	s.searchParams.set("handle", t), a !== void 0 && a !== "" && s.searchParams.set("siteId", String(a)), n && s.searchParams.set("renderId", n), i && s.searchParams.set("requestToken", i), o && s.searchParams.set("draftContextToken", o), z.log("requestRefreshTokens start.", {
		endpoint: s.toString(),
		handle: t,
		hasRenderId: !!n
	});
	let c = await k(s.toString(), r);
	return z.log("requestRefreshTokens complete.", { hasRefreshTokens: !!c.refreshTokens }), c.refreshTokens || c;
}
async function eo(e, t, n) {
	let r = new URL(e, window.location.origin), i = new FormData();
	if (n && i.append("pageId", n), t) {
		[
			"handle",
			"siteId",
			"renderId",
			"draftContextToken",
			"draftContext",
			"progressId",
			"submissionUid",
			"requestToken",
			"expectedVersion"
		].forEach((e) => {
			let n = t.querySelector(`input[name="${e}"]`)?.value?.trim();
			n && i.append(e, n);
		}), ue(i, t);
		for (let [e, n] of new FormData(t)) e.startsWith("fields[") && i.append(e, n);
	}
	z.log("requestSetPage start.", {
		requestUrl: r.toString(),
		pageId: n || null
	});
	let a = await (await A(r.toString(), {
		method: "POST",
		body: i,
		profile: t?.dataset.formieRequestProfile
	})).json();
	if (t && a.session) {
		let e = a.session, n = t.querySelector("input[name=\"expectedVersion\"]"), r = t.querySelector("input[name=\"requestToken\"]");
		n && (n.value = String(e.version)), r && e.tokens?.request && (r.value = e.tokens.request);
	}
	return z.log("requestSetPage complete.", a), a;
}
async function to(e, t) {
	let n = (e.getAttribute("method") || "POST").toUpperCase(), r = e.getAttribute("action") || window.location.href, i = e.dataset.formieErrorMessage?.trim() || "Submission failed.";
	z.log("submitForm start.", {
		method: n,
		action: r,
		submitAction: t.get("submitAction")
	});
	let a = await d(r, {
		method: n,
		body: t,
		headers: { Accept: "application/json" }
	}, { profile: e.dataset.formieRequestProfile }), o = a.headers.get("content-type") || "";
	if (!o.includes("application/json")) return a.ok ? (z.log("submitForm non-JSON success response.", {
		status: a.status,
		contentType: o
	}), {
		ok: !0,
		message: "Submission completed."
	}) : (z.warn("submitForm non-JSON HTTP error.", {
		status: a.status,
		contentType: o
	}), {
		ok: !1,
		code: "HTTP_ERROR",
		message: `Request failed (${a.status}).`,
		formErrors: [`Request failed (${a.status}).`]
	});
	let s = function(e, t) {
		let n = e.success === !0, r = e.completion && typeof e.completion == "object" ? e.completion : null, i = e.payment && typeof e.payment == "object" ? e.payment : null, a = [
			"requiresAction",
			"pending",
			"unknown"
		].includes(i?.status || ""), o = e.errors, s = Object.fromEntries(Object.entries(o && typeof o == "object" ? o : {}).map(([e, t]) => [e, Array.isArray(t) ? t.filter((e) => typeof e == "string") : []])), c = s.form || [], l = {};
		Object.entries(s).forEach(([e, t]) => {
			e !== "form" && (l[e] = t);
		});
		let u = !n && c.length === 0 && Object.keys(l).length > 0 ? [t || "Submission failed."] : c, d = !n && a && u.length === 0 && Object.keys(l).length === 0;
		return {
			ok: n,
			outcome: typeof e.outcome == "string" ? e.outcome : void 0,
			version: typeof e.version == "number" ? e.version : null,
			submissionUid: typeof e.submissionUid == "string" ? e.submissionUid : null,
			errors: e.errors,
			session: e.session,
			completion: r,
			action: e.submitAction === "back" || e.submitAction === "save" || e.submitAction === "submit" ? e.submitAction : void 0,
			message: r?.message || e.successMessage || e.submitActionMessage || (n ? "Submission completed." : d ? "" : u[0] || "Submission failed."),
			code: n ? void 0 : String(e.code || "SUBMIT_ERROR"),
			keepSubmitLoading: a,
			payment: i,
			fieldErrors: Object.keys(l).length ? l : void 0,
			formErrors: u.length ? u : void 0,
			nextPage: e.nextPageId ? { id: String(e.nextPageId) } : null,
			redirect: i?.status === "requiresAction" && i.action?.type === "redirect" && i.action.url ? {
				url: i.action.url,
				target: "same-tab"
			} : r?.url ? {
				url: r.url,
				target: r.target
			} : e.redirectUrl ? {
				url: String(e.redirectUrl),
				target: e.redirectTarget === "new-tab" ? "new-tab" : "same-tab"
			} : null,
			submitData: Array.isArray(e.submitData) ? e.submitData : void 0,
			clientEvents: Array.isArray(e.clientEvents) ? e.clientEvents : void 0,
			meta: e
		};
	}(await a.json(), i);
	return z.log("submitForm JSON response normalized.", {
		ok: s.ok,
		code: s.code,
		hasRedirect: !!s.redirect?.url,
		hasSubmitData: Array.isArray(s.submitData) && s.submitData.length > 0
	}), s;
}
// src/js/submit/pipeline.ts
var no = [
	"prepare",
	"validate",
	"challenge",
	"payment",
	"send",
	"result"
], ro = [
	"prepare",
	"validate",
	"challenge",
	"payment"
], B = O("general", "pipeline");
function io(e, t) {
	return {
		ok: !1,
		stage: e,
		code: "ABORTED",
		message: t || "Submission aborted.",
		formErrors: [t || "Submission aborted."]
	};
}
function ao(e) {
	return e instanceof HTMLInputElement || e instanceof HTMLSelectElement || e instanceof HTMLTextAreaElement;
}
function oo(e) {
	return !(!e.name || e.disabled || e instanceof HTMLInputElement && (e.type === "submit" || e.type === "button" || e.type === "reset" || e.type === "image" || (e.type === "checkbox" || e.type === "radio") && !e.checked || e.type === "file" && (!e.files || e.files.length === 0)));
}
function so(e, t) {
	if (t instanceof HTMLInputElement) {
		if (t.type === "file") {
			Array.from(t.files || []).forEach((n) => {
				e.append(t.name, n);
			});
			return;
		}
		e.append(t.name, t.value);
	} else t instanceof HTMLSelectElement && t.multiple ? Array.from(t.selectedOptions).forEach((n) => {
		e.append(t.name, n.value);
	}) : e.append(t.name, t.value);
}
function co(e, t) {
	let n = x(e), r = n.find((e) => !e.hasAttribute("data-formie-page-hidden")) || null;
	if (!n.length || !r) {
		let n = new FormData(e);
		return n.set("submitAction", t), n;
	}
	let i = new FormData();
	{
		let t = i;
		e.querySelectorAll("input, select, textarea").forEach((e) => {
			let n = ao(e) ? e : null;
			n && !n.closest("[data-formie-page]") && oo(n) && so(t, n);
		});
	}
	let a = /* @__PURE__ */ new Set();
	return (R(e) ? n : [r]).forEach((e) => {
		(function(e, t) {
			let n = /* @__PURE__ */ new Set();
			return t.querySelectorAll("input, select, textarea").forEach((t) => {
				let r = ao(t) ? t : null;
				r && r.name && !r.disabled && (r instanceof HTMLInputElement && (r.type === "submit" || r.type === "button" || r.type === "reset" || r.type === "image") || (r.name.startsWith("fields[") && n.add(r.name), oo(r) && so(e, r)));
			}), n;
		})(i, e).forEach((e) => {
			a.add(e);
		});
	}), function(e, t) {
		t.forEach((t) => {
			e.has(t) || e.append(t, "");
		});
	}(i, a), i.set("submitAction", t), i;
}
async function lo(e, t, n, r = {}) {
	B.log("Starting submit pipeline.", {
		action: t,
		preflightOnly: r.preflightOnly === !0
	});
	let i = !1, a, o = null, s = function(e, t) {
		if (t !== "submit") return !1;
		let n = x(e);
		return !n.length || (n.find((e) => !e.hasAttribute("data-formie-page-hidden")) || n[n.length - 1]) === n[n.length - 1];
	}(e, t), c = f(e, {
		form: e,
		action: t,
		formData: co(e, t),
		abort: (e) => {
			i = !0, a = e, B.warn("Pipeline aborted.", { reason: e });
		},
		isAborted: () => i,
		abortReason: () => a
	}), l = (t, r) => n.emitSafe(t, f(e, r)), u = {
		prepare: async (e) => {
			let t = e.form.querySelector("input[name=\"submitAction\"]");
			return t && (t.value = e.action), e.formData.set("submitAction", e.action), null;
		},
		validate: async (e) => {
			if (e.action !== "submit" || r.validateOnSubmit === !1) return null;
			if (r.validator) {
				let { scope: t, final: n } = ne(e.form), i = r.validator.submit(n ? e.form : t, { final: n });
				if (i.length > 0) {
					let e = i[0]?.input;
					if (e) {
						e.scrollIntoView({
							behavior: "smooth",
							block: "center"
						});
						try {
							e.focus({ preventScroll: !0 });
						} catch {
							e.focus();
						}
					}
					return {
						ok: !1,
						stage: "validate",
						code: "VALIDATION_FAILED",
						message: r.validator.config.errorMessage || "Validation failed.",
						fieldErrors: r.validator.getFieldErrors(i),
						formErrors: [r.validator.config.errorMessage || "Validation failed."]
					};
				}
				return null;
			}
			return e.form.checkValidity() ? null : (e.form.querySelector(":invalid")?.focus(), {
				ok: !1,
				stage: "validate",
				code: "VALIDATION_FAILED",
				message: "Validation failed.",
				formErrors: ["Validation failed."]
			});
		},
		challenge: async () => null,
		payment: async () => null,
		send: async (e) => {
			ee(e.form), e.formData = co(e.form, e.action);
			let t = await to(e.form, e.formData);
			return o = t, t;
		},
		result: async (e) => (o && o.ok && o.redirect?.url && (o.redirect.target === "new-tab" ? window.open(o.redirect.url, "_blank", "noopener,noreferrer") : (e.form.setAttribute("data-formie-internal-navigation", "redirect"), window.location.href = o.redirect.url)), null)
	};
	{
		let e = await n.emitSafe("formie:submit:before", c);
		e.failed.length > 0 && B.warn("Submit before listeners failed.", {
			eventName: e.eventName,
			failed: e.failed.length
		});
	}
	if (s) {
		let e = await n.emitSafe("formie:submit:final:before", c);
		e.failed.length > 0 && B.warn("Final submit before listeners failed.", {
			eventName: e.eventName,
			failed: e.failed.length
		});
	}
	let d = r.preflightOnly ? ro : no;
	for (let e of d) {
		if (B.log("Stage start.", {
			stage: e,
			action: t
		}), i) return B.warn("Stage skipped due to abort.", {
			stage: e,
			reason: a
		}), io(e, a);
		{
			let t = await n.emitSafe(`formie:stage:${e}:before`, {
				...c,
				stage: e
			});
			t.failed.length > 0 && B.warn("Stage before listeners failed.", {
				stage: e,
				failed: t.failed.length
			});
		}
		if (i) {
			let t = io(e, a);
			{
				let n = await l("formie:submit:after", t);
				n.failed.length > 0 && B.warn("Submit after listeners failed (abort before stage).", {
					stage: e,
					failed: n.failed.length
				});
			}
			if (s) {
				let n = await l("formie:submit:final:after", t);
				n.failed.length > 0 && B.warn("Final submit after listeners failed (abort before stage).", {
					stage: e,
					failed: n.failed.length
				});
			}
			return B.warn("Aborted after stage before-hooks.", {
				stage: e,
				reason: a
			}), t;
		}
		let r = await u[e](c);
		B.log("Stage runner complete.", {
			stage: e,
			hasResult: !!r,
			ok: r ? r.ok : void 0,
			code: r?.code
		});
		{
			let t = await n.emitSafe(`formie:stage:${e}:after`, {
				...c,
				stage: e,
				result: r
			});
			t.failed.length > 0 && B.warn("Stage after listeners failed.", {
				stage: e,
				failed: t.failed.length
			});
		}
		if (i) {
			let t = io(e, a);
			{
				let n = await l("formie:submit:after", t);
				n.failed.length > 0 && B.warn("Submit after listeners failed (abort after stage).", {
					stage: e,
					failed: n.failed.length
				});
			}
			if (s) {
				let n = await l("formie:submit:final:after", t);
				n.failed.length > 0 && B.warn("Final submit after listeners failed (abort after stage).", {
					stage: e,
					failed: n.failed.length
				});
			}
			return B.warn("Aborted after stage after-hooks.", {
				stage: e,
				reason: a
			}), t;
		}
		if (r && !r.ok) {
			{
				let t = await l("formie:submit:after", r);
				t.failed.length > 0 && B.warn("Submit after listeners failed (failed stage).", {
					stage: e,
					failed: t.failed.length
				});
			}
			if (s) {
				let t = await l("formie:submit:final:after", r);
				t.failed.length > 0 && B.warn("Final submit after listeners failed (failed stage).", {
					stage: e,
					failed: t.failed.length
				});
			}
			return B.warn("Pipeline short-circuited by failed stage.", {
				stage: e,
				code: r.code,
				message: r.message
			}), r;
		}
	}
	let p = o || {
		ok: !0,
		stage: r.preflightOnly ? "payment" : "result",
		code: r.preflightOnly ? "PREFLIGHT_COMPLETE" : void 0,
		message: r.preflightOnly ? "Submission preflight completed." : "Submission completed."
	};
	{
		let e = await l("formie:submit:after", p);
		e.failed.length > 0 && B.warn("Submit after listeners failed (success).", { failed: e.failed.length });
	}
	if (s) {
		let e = await l("formie:submit:final:after", p);
		e.failed.length > 0 && B.warn("Final submit after listeners failed (success).", { failed: e.failed.length });
	}
	return B.log("Pipeline completed.", {
		ok: p.ok,
		stage: p.stage,
		code: p.code
	}), p;
}
// src/js/core/submit-flow.ts
var uo = O("general", "submit-flow");
function es(e) {
	return !(!e.ok && e.stage === "validate");
}
function ts(e) {
	return e ? !!(e.keepSubmitLoading === !0 || e.ok && e.redirect?.url && e.redirect.target !== "new-tab") : !1;
}
function V(e) {
	ci(e), li(e), ui(e), di(e);
}
async function ns(e) {
	let { id: t, target: n, form: r, bus: i, validator: a, validateOnSubmit: o, action: s, submitter: c, waitForSubmitDelay: l, onRefreshTokensAfterSubmit: u, dispatchSubmitResult: d } = e;
	V(r), _(r, c || null);
	let f = {
		ok: !1,
		code: "SUBMIT_ERROR",
		message: "Submission failed.",
		formErrors: ["Submission failed."]
	};
	try {
		await l(r), f = await lo(r, s, i, {
			validator: a,
			validateOnSubmit: o
		}), L(r, f), d(f), re(r, f, s), es(f) && await u(f);
	} catch (e) {
		f = {
			ok: !1,
			code: "SUBMIT_ERROR",
			message: e instanceof Error ? e.message : "Submission failed.",
			formErrors: [e instanceof Error ? e.message : "Submission failed."]
		}, L(r, f), d(f), uo.warn("Submit failed with exception.", {
			id: t,
			action: s,
			target: n,
			error: e instanceof Error ? e.message : e
		});
	} finally {
		ts(f) || ie(r);
	}
	return f;
}
// src/js/events/event-bus.ts
var rs = class {
	listeners = /* @__PURE__ */ new Map();
	on(e, t) {
		return this.listeners.has(e) || this.listeners.set(e, /* @__PURE__ */ new Set()), this.listeners.get(e)?.add(t), () => {
			this.listeners.get(e)?.delete(t);
		};
	}
	async emit(e, t) {
		let n = this.listeners.get(e);
		if (n && n.size !== 0) for (let e of n) await e(t);
	}
	async emitSafe(e, t) {
		let n = this.listeners.get(e), r = {
			eventName: e,
			total: n?.size || 0,
			succeeded: 0,
			failed: []
		};
		if (!n || n.size === 0) return r;
		let i = 0;
		for (let e of n) {
			try {
				await e(t), r.succeeded += 1;
			} catch (e) {
				r.failed.push({
					index: i,
					error: e
				});
			}
			i += 1;
		}
		return r;
	}
	async emitParallelSafe(e, t) {
		let n = this.listeners.get(e), r = {
			eventName: e,
			total: n?.size || 0,
			succeeded: 0,
			failed: []
		};
		return !n || n.size === 0 || (await Promise.allSettled(Array.from(n).map(async (e) => e(t)))).forEach((e, t) => {
			e.status === "fulfilled" ? r.succeeded += 1 : r.failed.push({
				index: t,
				error: e.reason
			});
		}), r;
	}
	clear() {
		this.listeners.clear();
	}
}, 
// src/js/modules/registry.ts
H = class {
	modules = /* @__PURE__ */ new Map();
	register(e, t = {}) {
		if (!/^[a-z][a-z0-9.-]*:[a-z][a-z0-9.-]*$/.test(e.moduleId) || e.version !== 2 || !Array.isArray(e.surfaces) || e.surfaces.length === 0 || e.surfaces.some((e) => ![
			"server-rendered",
			"client-rendered",
			"cp-edit"
		].includes(e)) || ![
			"field",
			"captcha",
			"payment",
			"address",
			"core"
		].includes(e.kind) || typeof e.match != "function" || typeof e.setup != "function") throw Error("Unsupported browser module definition. Register a namespaced moduleId compatible with version 2.");
		let n = this.modules.get(e.moduleId);
		return n === e ? !0 : n && !t.replace ? (console.warn(`[formie] Module "${e.moduleId}" is already registered. Pass { replace: true } to override the existing definition.`), !1) : (this.modules.set(e.moduleId, e), !0);
	}
	unregister(e) {
		this.modules.delete(e);
	}
	get(e) {
		return this.modules.get(e) || null;
	}
	getAll() {
		return Array.from(this.modules.values());
	}
}, is = new H(), 
// src/js/modules/address/index.ts
as = {
	"address-finder": () => import("./chunks/address-finder-DIFxLilN.js").then((e) => e.addressFinderModule),
	"google-address": () => import("./chunks/google-address-DiW0K5yF.js").then((e) => e.googleAddressModule),
	loqate: () => import("./chunks/loqate-CrFQajTV.js").then((e) => e.loqateModule),
	mapbox: () => import("./chunks/mapbox-B19dbl1T.js").then((e) => e.mapboxModule),
	"place-kit": () => import("./chunks/place-kit-DoIkMaWa.js").then((e) => e.placeKitModule)
}, 
// src/js/modules/captchas/index.ts
os = {
	"captcha-eu": () => import("./chunks/captcha-eu-BDzAIQLh.js").then((e) => e.captchaEuModule),
	"friendly-captcha-v1": () => import("./chunks/friendly-captcha-v1-f24TbawJ.js").then((e) => e.friendlyCaptchaV1Module),
	"friendly-captcha-v2": () => import("./chunks/friendly-captcha-v2-CD40_WuT.js").then((e) => e.friendlyCaptchaV2Module),
	hcaptcha: () => import("./chunks/hcaptcha-CbPScWxh.js").then((e) => e.hcaptchaModule),
	"question-captcha": () => import("./chunks/question-DI9vFEBB.js").then((e) => e.questionCaptchaModule),
	"recaptcha-enterprise": () => import("./chunks/recaptcha-enterprise-DFkM0W3C.js").then((e) => e.recaptchaEnterpriseModule),
	"recaptcha-v2-checkbox": () => import("./chunks/recaptcha-v2-checkbox-C28UL-5r.js").then((e) => e.recaptchaV2CheckboxModule),
	"recaptcha-v2-invisible": () => import("./chunks/recaptcha-v2-invisible-BSHhNaed.js").then((e) => e.recaptchaV2InvisibleModule),
	"recaptcha-v3": () => import("./chunks/recaptcha-v3-Dx_tdhvf.js").then((e) => e.recaptchaV3Module),
	snaptcha: () => import("./chunks/snaptcha-CfV6siYR.js").then((e) => e.snaptchaModule),
	turnstile: () => import("./chunks/turnstile-C6bxd0w9.js").then((e) => e.turnstileModule)
}, 
// src/js/modules/fields/index.ts
ss = {
	calculations: () => import("./chunks/calculations-Behp4j8u.js").then((e) => e.calculationsModule),
	"checkbox-radio": () => import("./chunks/checkbox-radio-x1m5F6Av.js").then((e) => e.checkboxRadioModule),
	combobox: () => import("./chunks/combobox-B2ifPqI_.js").then((e) => e.comboboxModule),
	conditions: () => import("./chunks/conditions-D0zgyvtK.js").then((e) => e.conditionsModule),
	"custom-google-maps": () => import("./chunks/custom-google-maps-Pn6uEhRf.js").then((e) => e.customGoogleMapsModule),
	"custom-link": () => import("./chunks/custom-link-CgoPL83q.js").then((e) => e.customLinkModule),
	"custom-maps": () => import("./chunks/custom-maps-CVJ9Carj.js").then((e) => e.customMapsModule),
	"date-picker": () => import("./chunks/date-picker-BFIxraU9.js").then((e) => e.datePickerModule),
	"file-upload": () => import("./chunks/file-upload-Bg3-rDXR.js").then((e) => e.fileUploadModule),
	"upload-manager": () => import("./chunks/upload-manager-_NNFucgh.js").then((e) => e.uploadManagerModule),
	hidden: () => import("./chunks/hidden-DcUfbx-u.js").then((e) => e.hiddenModule),
	"phone-country": () => import("./chunks/phone-country-2JBHzEWX.js").then((e) => e.phoneCountryModule),
	"password-validation": () => import("./chunks/password-validation-DTxX8j7f.js").then((e) => e.passwordValidationModule),
	"address-country": () => import("./chunks/address-country-BdNun14v.js").then((e) => e.addressCountryModule),
	"address-state": () => import("./chunks/address-state-Cgo3_6NQ.js").then((e) => e.addressStateModule),
	repeater: () => import("./chunks/repeater-xvOrczjz.js").then((e) => e.repeaterModule),
	"rich-text": () => import("./chunks/rich-text-CA_Mg9Fr.js").then((e) => e.richTextModule),
	signature: () => import("./chunks/signature-Cz52c8No.js").then((e) => e.signatureModule),
	summary: () => import("./chunks/summary-CKJraKt7.js").then((e) => e.summaryModule),
	"survey-likert": () => import("./chunks/survey-likert-BiuKQXJJ.js").then((e) => e.surveyLikertModule),
	"survey-rank": () => import("./chunks/survey-rank-Cw-KmNHY.js").then((e) => e.surveyRankModule),
	"survey-rating": () => import("./chunks/survey-rating-CCgsA6eu.js").then((e) => e.surveyRatingModule),
	table: () => import("./chunks/table-SPVJz7m-.js").then((e) => e.tableModule),
	"text-limit": () => import("./chunks/text-limit-9SGJuerg.js").then((e) => e.textLimitModule)
}, 
// src/js/modules/payments/index.ts
cs = {
	bpoint: () => import("./chunks/bpoint-BfcjbOTf.js").then((e) => e.bpointModule),
	eway: () => import("./chunks/eway-JJVWQC5b.js").then((e) => e.ewayModule),
	"global-payments": () => import("./chunks/global-payments-DhUgD0Z1.js").then((e) => e.globalPaymentsModule),
	"go-cardless": () => import("./chunks/go-cardless-CIE5Ir_z.js").then((e) => e.goCardlessModule),
	mollie: () => import("./chunks/mollie-C7iriNI7.js").then((e) => e.mollieModule),
	moneris: () => import("./chunks/moneris-CjXm8xfx.js").then((e) => e.monerisModule),
	opayo: () => import("./chunks/opayo-q99_P1rS.js").then((e) => e.opayoModule),
	paddle: () => import("./chunks/paddle-CTuJdcGN.js").then((e) => e.paddleModule),
	paypal: () => import("./chunks/paypal-Dfsfr8Q0.js").then((e) => e.paypalModule),
	payway: () => import("./chunks/payway-DGmctqyP.js").then((e) => e.paywayModule),
	square: () => import("./chunks/square-BAW7VtJs.js").then((e) => e.squareModule),
	stripe: () => import("./chunks/stripe-DXHk_uGz.js").then((e) => e.stripeModule)
}, 
// src/js/modules/loader.ts
ls = {
	...ss,
	...as,
	...os,
	...cs
}, us = /* @__PURE__ */ new Map();
async function ds(e) {
	if (navigator.clipboard?.writeText) {
		await navigator.clipboard.writeText(e);
		return;
	}
	let t = document.createElement("textarea");
	t.value = e, t.setAttribute("readonly", ""), t.style.position = "fixed", t.style.opacity = "0", document.body.appendChild(t), t.select();
	try {
		if (!document.execCommand("copy")) throw Error("The browser did not allow clipboard access.");
	} finally {
		t.remove();
	}
}
async function ec(e, t) {
	let n = t.get(e);
	if (n) return n;
	let r = e.startsWith("formie:") && Object.prototype.hasOwnProperty.call(ls, e.slice(7)) ? ls[e.slice(7)] : void 0;
	if (!r) throw Error(`Browser module ${e} is not registered.`);
	us.has(e) || us.set(e, r().catch((t) => {
		throw us.delete(e), t;
	}));
	let i = await us.get(e);
	if (i.moduleId !== e) throw Error(`Module definition does not match ${e}.`);
	return t.register(i), i;
}
function tc(e, t, n) {
	return [...new Set(e.targets.flatMap((e) => {
		if (e.type === "form") return [n || t];
		let r = e.type === "selector" ? e.selector : e.type === "field" ? `[data-formie-field-uid="${CSS.escape(e.uid)}"]` : e.type === "page" ? `[data-formie-page-id="${CSS.escape(e.id)}"]` : `[data-formie-action="${CSS.escape(e.action)}"]`;
		return [...t.matches(r) ? [t] : [], ...t.querySelectorAll(r)];
	}))].filter((e) => !e.closest("[hidden], [data-formie-hidden=\"true\"], [data-formie-conditionally-hidden], [data-formie-page-hidden]"));
}
async function nc(e, t) {
	i(e);
	let n = e.surface;
	if (t.matchContext.surface !== n || t.setupContext.surface !== n) throw Error(`Browser module manifest surface ${n} cannot mount as ${t.matchContext.surface}.`);
	let { root: r, form: a } = t.setupContext, o = /* @__PURE__ */ new Map(), s = /* @__PURE__ */ new Map(), c = /* @__PURE__ */ new Map(), l = [], u = !1, d = Promise.resolve(), f = !1, p = async (e, r) => {
		let i = {
			key: e.key,
			moduleId: e.moduleId,
			required: e.required,
			surface: n,
			code: "MODULE_UNAVAILABLE",
			message: "A form feature could not start. Reload the page or contact the site administrator."
		};
		s.set(e.key, i), c.set(e.key, function(e) {
			if (e instanceof Error) return {
				name: e.name || "Error",
				message: e.message || "No error message was provided.",
				stack: e.stack
			};
			if (typeof e == "string") return {
				name: "Error",
				message: e
			};
			try {
				return {
					name: "Error",
					message: JSON.stringify(e) || String(e)
				};
			} catch {
				return {
					name: "Error",
					message: String(e)
				};
			}
		}(r)), console.error("[formie] Browser module failure", i, r), await t.setupContext.emit("formie:browser:module:error", i);
	}, m = async (e) => {
		try {
			await e.destroy();
		} catch (r) {
			console.error("[formie] Browser module disposal failed", r), await t.setupContext.emit("formie:browser:module:error", {
				key: e.key,
				moduleId: e.moduleId,
				surface: n,
				code: "MODULE_DISPOSE_FAILED",
				message: "A form feature could not clean up. Reload the page before continuing."
			});
		}
	}, h = () => [...s.values()].some((e) => e.required), g = () => {
		if (!a) return;
		let e = a.querySelector("[data-formie-module-error]");
		if (!e) {
			let t = document.createElement("p");
			t.textContent = n === "cp-edit" ? "Reload the page. If the problem continues, copy the technical details below." : "Reload the page or contact the site administrator.";
			let i = document.createElement("pre");
			if (i.dataset.formieModuleErrorDetails = "true", i.tabIndex = 0, n === "cp-edit") e = document.createElement("pk-alert"), e.className = "formie-module-error", e.setAttribute("variant", "error"), e.setAttribute("announce", "assertive"), e.setAttribute("heading", "A required form feature could not start."), e.setAttribute("details-label", "Details"), e.setAttribute("copy-label", "Copy details"), e.setAttribute("copied-label", "Details copied."), e.setAttribute("copyable", ""), i.slot = "details", e.append(t, i);
			else {
				e = document.createElement("div"), e.className = "formie-module-error formie-module-error--fallback";
				let n = document.createElement("div");
				n.className = "formie-module-error__notice", n.setAttribute("role", "alert");
				let r = document.createElement("span");
				r.className = "formie-module-error__indicator", r.setAttribute("aria-hidden", "true"), r.textContent = "!";
				let a = document.createElement("div");
				a.className = "formie-module-error__content";
				let o = document.createElement("strong");
				o.className = "formie-module-error__title", o.textContent = "A required form feature could not start.", a.append(o, t), n.append(r, a);
				let s = document.createElement("details");
				s.className = "formie-module-error__details";
				let c = document.createElement("summary");
				c.textContent = "Details";
				let l = document.createElement("div");
				l.className = "formie-module-error__actions";
				let u = document.createElement("button");
				u.className = "formie-module-error__copy", u.type = "button", u.textContent = "Copy details";
				let d = document.createElement("span");
				d.className = "formie-module-error__copy-status", d.setAttribute("role", "status"), d.setAttribute("aria-live", "polite"), u.addEventListener("click", async () => {
					try {
						await ds(i.textContent || ""), d.textContent = "Details copied.";
					} catch {
						d.textContent = "Copy failed. Select the details above and copy them manually.";
						let e = document.createRange();
						e.selectNodeContents(i), window.getSelection()?.removeAllRanges(), window.getSelection()?.addRange(e);
					}
				}), l.append(u, d), s.append(c, i, l), e.append(n, s);
			}
			e.dataset.formieModuleError = "true", r !== a && a.contains(r) ? r.before(e) : a.prepend(e);
		}
		let t = e.querySelector("[data-formie-module-error-details]"), i = function(e, t, n) {
			let r = [...t].filter((e) => e.required), i = [
				"Formie browser module diagnostics",
				`Surface: ${e}`,
				`Browser: ${typeof navigator > "u" ? "Unavailable" : navigator.userAgent}`
			];
			return e === "cp-edit" && typeof location < "u" && i.push(`Page: ${location.origin}${location.pathname}`), r.forEach((t, r) => {
				let a = n.get(t.key);
				i.push("", `Failure ${r + 1}`, `Module: ${t.moduleId}`, `Key: ${t.key}`, `Code: ${t.code}`), e === "cp-edit" && a && (i.push(`Error: ${a.name}: ${a.message}`), a.stack && i.push("Stack:", a.stack));
			}), i.join("\n");
		}(n, s.values(), c);
		t && t.textContent !== i && (t.textContent = i);
	}, _ = (e) => {
		h() && (e.preventDefault(), e.stopImmediatePropagation(), g());
	}, v = async () => {
		let i = new Set(e.entries.map((e) => e.key));
		for (let e of s.keys()) i.has(e) || (s.delete(e), c.delete(e));
		let d = [];
		for (let [e, t] of o) i.has(e) || (d.push(...Array.from(t.values(), ({ instance: e }) => e)), o.delete(e), s.delete(e), c.delete(e));
		for (let e of d.reverse()) await m(e), l.splice(l.indexOf(e), 1);
		for (let i of e.entries) {
			if (u) continue;
			let e = s.get(i.key), d;
			e && s.set(i.key, {
				...e,
				required: i.required
			});
			try {
				d = tc(i, r, a);
			} catch (e) {
				s.has(i.key) || await p(i, e);
				continue;
			}
			let f = o.get(i.key) ?? /* @__PURE__ */ new Map(), h;
			o.set(i.key, f);
			for (let [e, t] of Array.from(f.entries()).reverse()) d.includes(e) || (await m(t.instance), f.delete(e), l.splice(l.indexOf(t.instance), 1));
			try {
				h = await ec(i.moduleId, t.registry);
			} catch (e) {
				s.has(i.key) || await p(i, e);
				continue;
			}
			let g = !1, _ = !1;
			for (let e of d) {
				if (u) return;
				let a = JSON.stringify([
					i.moduleId,
					i.config,
					i.required
				]), o = f.get(e);
				if (o?.config === a) continue;
				let c = {
					...t.setupContext,
					target: e,
					entryKey: i.key,
					surface: n,
					scope: i.targets[0]?.type ?? "form",
					options: i.config
				};
				try {
					if (o) {
						if (o.instance.update && o.moduleId === i.moduleId && o.required === i.required) {
							await o.instance.update(c), o.config = a;
							continue;
						}
						await m(o.instance), f.delete(e), l.splice(l.indexOf(o.instance), 1);
					}
					if (h.surfaces && !h.surfaces.includes(n)) throw Error(`Module ${i.moduleId} does not support ${n}.`);
					if (h.kind !== i.kind) throw Error(`Module ${i.moduleId} is registered as ${h.kind}, not ${i.kind}.`);
					if (!h.match({
						...t.matchContext,
						target: e,
						scope: c.scope,
						manifestItem: i
					})) {
						if (h.kind === "field" || h.kind === "core") {
							_ = !0;
							continue;
						}
						throw Error(`Module ${i.moduleId} does not support the rendered target.`);
					}
					let s = await h.setup(c);
					if (!s) throw Error(`Module ${i.moduleId} did not initialize.`);
					if (u || !r.contains(e) && e !== r) {
						await m(s);
						continue;
					}
					s.key = i.key, s.moduleId = i.moduleId, s.kind = i.kind, s.target = e;
					let d = s.assertReady;
					s.assertReady = () => {
						try {
							d?.();
						} catch (e) {
							if (p(i, e), i.required) throw Error("A required form feature could not start.");
						}
					};
					let g = s.beforeSubmit, v = s.afterSubmit;
					s.beforeSubmit = async (e) => {
						try {
							await g?.(e);
						} catch (t) {
							await p(i, t), i.required && e.abort("A required form feature could not complete. Reload the page or contact the site administrator.");
						}
					}, s.afterSubmit = async (e, t) => {
						try {
							await v?.(e, t);
						} catch (e) {
							await p(i, e);
						}
					}, f.set(e, {
						instance: s,
						config: a,
						moduleId: i.moduleId,
						required: i.required
					}), l.push(s), _ = !0, await t.setupContext.emit("formie:browser:module:mount", {
						key: i.key,
						moduleId: i.moduleId,
						target: e
					});
				} catch (e) {
					g = !0, s.has(i.key) || await p(i, e);
				}
			}
			!g && (_ || d.length === 0) && (s.delete(i.key), c.delete(i.key));
		}
		h() ? g() : a?.querySelector("[data-formie-module-error]")?.remove();
	}, ee = new MutationObserver(() => {
		f || u || (f = !0, d = d.then(async () => {
			f = !1, u || await v();
		}), d.catch((e) => console.error("[formie] Module reconciliation failed", e)));
	});
	return a?.addEventListener("submit", _, !0), await v(), ee.observe(r, {
		childList: !0,
		subtree: !0,
		attributes: !0,
		attributeFilter: [
			"hidden",
			"data-formie-hidden",
			"data-formie-conditionally-hidden",
			"data-formie-page-hidden",
			"data-formie-field-uid",
			"data-formie-page-id",
			"data-formie-action"
		]
	}), {
		get instances() {
			return l;
		},
		get failures() {
			return [...s.values()];
		},
		assertReady: () => {
			if (h()) throw Error("A required form feature could not start. Reload the page or contact the site administrator.");
		},
		destroy: async () => {
			u = !0, ee.disconnect(), a?.removeEventListener("submit", _, !0), await d;
			for (let e of Array.from(o.values()).reverse()) for (let { instance: t } of Array.from(e.values()).reverse()) await m(t);
			o.clear(), l.splice(0), s.clear(), c.clear(), a?.querySelector("[data-formie-module-error]")?.remove();
		},
		updateManifest: async (t) => {
			if (i(t), t.surface !== n) throw Error("A mounted browser module runtime cannot change surfaces.");
			e = t, await (d = d.then(v));
		}
	};
}
// src/js/utils/unload-warning.ts
var rc = /* @__PURE__ */ new Set([
	"action",
	"redirect",
	"requestToken",
	"uploadCreateToken",
	"renderId",
	"formStartedAt",
	"formSubmittedAt",
	"submitAction",
	"pageId",
	"draftContextToken",
	"draftContext",
	"progressId",
	"altcha"
]);
function ic(e, t) {
	if (e == null) return String(e);
	if (typeof e == "string") return JSON.stringify(e);
	if (typeof e == "number" || typeof e == "boolean") return String(e);
	if (typeof e == "function") return "[function]";
	if (typeof File < "u" && e instanceof File) return `[file:${e.name}:${e.size}:${e.type}]`;
	if (typeof Blob < "u" && e instanceof Blob) return `[blob:${e.size}:${e.type}]`;
	if (Array.isArray(e)) return `[${e.map((e) => ic(e, t)).join(",")}]`;
	if (typeof e == "object") {
		if (t.has(e)) return "[circular]";
		t.add(e);
		let n = Object.entries(e).sort(([e], [t]) => e.localeCompare(t)).map(([e, n]) => `${JSON.stringify(e)}:${ic(n, t)}`);
		return t.delete(e), `{${n.join(",")}}`;
	}
	return JSON.stringify(String(e));
}
function ac(e, t, n) {
	return function(e) {
		return ic(e, /* @__PURE__ */ new WeakSet());
	}(e.filter(([e]) => !n.has(e) && function(e, t) {
		if (!e) return !1;
		let n = e.endsWith("[]") ? e.slice(0, -2) : e;
		return !le(n, t) && !rc.has(n);
	}(String(e || ""), t)));
}
function oc(e, t = {}) {
	let n = [], r = !1, i = !1, a = null, o = null, s = null, c = () => {
		a !== null && (window.cancelAnimationFrame(a), a = null), o !== null && (window.clearTimeout(o), o = null), s !== null && (window.clearTimeout(s), s = null);
	}, l = () => {
		if (!r) return !1;
		let t = function(e) {
			let t = /* @__PURE__ */ new Set(), n = !0;
			return C(e, "formie:unload-warning:collect-exclusions", {
				form: e,
				exclude: (...e) => {
					n && e.forEach((e) => {
						typeof e == "string" && e !== "" && t.add(e);
					});
				}
			}), n = !1, t;
		}(e);
		return ac(Array.from(new FormData(e).entries()), e, t) !== ac(n, e, t);
	}, u = () => {
		i || (c(), n = Array.from(new FormData(e).entries()), r = !0);
	}, d = () => {
		i || (c(), r = !1, a = window.requestAnimationFrame(() => {
			a = null, s = window.setTimeout(() => {
				s = null, u();
			}, 0);
		}));
	}, f = () => {
		o !== null && window.clearTimeout(o), o = window.setTimeout(() => {
			o = null, l();
		}, 120);
	}, p = (e) => {
		(!t.shouldWarn || t.shouldWarn()) && l() && (e.preventDefault(), e.returnValue = "");
	};
	return e.addEventListener("input", f), e.addEventListener("change", f), window.addEventListener("beforeunload", p), u(), {
		captureBaseline: u,
		scheduleBaselineCapture: d,
		refreshDirtyState: l,
		destroy: () => {
			i = !0, r = !1, n = [], c(), e.removeEventListener("input", f), e.removeEventListener("change", f), window.removeEventListener("beforeunload", p);
		}
	};
}
// src/js/validation/rules/date-parts.ts
var sc = [
	"year",
	"month",
	"day"
];
function cc(e) {
	let t = (e?.closest("[data-formie-field-handle]"))?.parentElement?.closest("[data-formie-field-handle]");
	if (!t) return null;
	let n = function(e) {
		try {
			let t = JSON.parse(e.getAttribute("data-formie-validation") || "[]");
			return Array.isArray(t) ? t.find((e) => e && typeof e == "object" && e.type === "dateParts") ?? null : null;
		} catch {
			return null;
		}
	}(t);
	return n ? {
		field: t,
		rule: n
	} : null;
}
function lc(e, t) {
	return e.querySelector(`input[name$="[${t}]"]:not([disabled]), select[name$="[${t}]"]:not([disabled])`);
}
function uc(e, t) {
	let n = lc(e, t)?.value.trim() ?? "";
	return n === "" ? null : Number.parseInt(n, 10);
}
function dc({ field: e, rule: t }, n) {
	let r = function(e) {
		let [t, n, r] = sc.map((t) => uc(e, t));
		if (t === null || n === null || r === null) return null;
		let i = uc(e, "hour") ?? 0, a = lc(e, "ampm")?.value.toUpperCase();
		a === "AM" && i === 12 ? i = 0 : a === "PM" && i < 12 && (i += 12);
		let o = new Date(t, n - 1, r, i, uc(e, "minute") ?? 0, uc(e, "second") ?? 0);
		return o.getFullYear() !== t || o.getMonth() !== n - 1 || o.getDate() !== r ? null : o;
	}(e);
	if (!r || n.querySelector("input[name=\"submissionId\"]")?.value && Array.from(e.querySelectorAll("input[name], select[name]")).every((e) => e.value === function(e) {
		if (e instanceof HTMLSelectElement) {
			let t = Array.from(e.options);
			return (t.find((e) => e.defaultSelected) ?? t[0])?.value ?? "";
		}
		return e.defaultValue;
	}(e))) return null;
	let i = typeof t.minDate == "string" ? new Date(t.minDate) : null, a = typeof t.maxDate == "string" ? new Date(t.maxDate) : null;
	return i && Number.isFinite(i.getTime()) && r < i ? "dateMin" : a && Number.isFinite(a.getTime()) && r > a ? "dateMax" : null;
}
function el(e) {
	let t = cc(e.input);
	return t && function(e) {
		return sc.map((t) => lc(e, t)).filter((e) => !!e).sort((e, t) => e.compareDocumentPosition(t) & Node.DOCUMENT_POSITION_FOLLOWING ? -1 : 1).pop() ?? null;
	}(t.field) === e.input ? t : null;
}
function tl(e) {
	let t = e.getRule("match");
	if (!t || t === !0 || typeof t != "object" || !e.field) return null;
	let n = typeof t.fieldHandle == "string" ? t.fieldHandle.trim() : "";
	if (!n) return null;
	let r = e.form.querySelector(`[data-formie-field-handle="${n}"]`);
	return r ? Array.from(r.querySelectorAll(e.config.fieldsSelector)).find((e) => (e instanceof HTMLInputElement || e instanceof HTMLSelectElement || e instanceof HTMLTextAreaElement) && !E(e)) ?? null : null;
}
// src/js/validation/rules.ts
var nl = {
	required: {
		rule: ({ input: e, getRule: t }) => {
			if (!t("required") || e.type === "hidden" || e.closest("[data-formie-field-handle]")?.getAttribute("data-formie-field-type") === "table") return !0;
			if (e instanceof HTMLInputElement && e.type === "file") {
				if (e.files?.length) return !0;
				let t = e.closest("[data-formie-field-handle]"), n = e.name.replace(/\[\]$/, "");
				return Array.from(t?.querySelectorAll("input[type=\"hidden\"][data-formie-file-upload-asset-id]") || []).some((e) => !e.disabled && e.name.startsWith(`${n}[`) && Number(e.getAttribute("data-formie-file-upload-asset-id")) > 0);
			}
			if (e.type === "checkbox" || e.type === "radio") {
				let t = e.form?.querySelectorAll(`[name="${e.name}"]:not([type="hidden"]):not([disabled])`) || [];
				return t.length ? Array.from(t).some((e) => e instanceof HTMLInputElement && e.checked) : e instanceof HTMLInputElement ? e.checked : !0;
			}
			return c(e.value, { type: "required" }) === null;
		},
		message: ({ input: e, label: t, t: n }) => e.getAttribute("data-formie-required-message") ?? e.getAttribute("data-required-message") ?? n("{label} cannot be blank.", { label: t })
	},
	email: {
		rule: ({ input: e, getRule: t }) => {
			let n = t("email");
			return !n || c(e.value, {
				...typeof n == "object" ? n : {},
				type: "email"
			}) === null;
		},
		message: ({ input: e, label: t, t: n }) => e.getAttribute("data-formie-validation-email-message") ?? e.getAttribute("data-formie-pattern-email-message") ?? e.getAttribute("data-pattern-email-message") ?? n("{label} is not a valid email address.", { label: t })
	},
	url: {
		rule: ({ input: e, getRule: t }) => {
			let n = t("url");
			return !n || c(e.value, {
				...typeof n == "object" ? n : {},
				type: "url"
			}) === null;
		},
		message: ({ input: e, label: t, t: n }) => e.getAttribute("data-formie-pattern-url-message") ?? e.getAttribute("data-pattern-url-message") ?? n("{label} is not a valid URL.", { label: t })
	},
	number: {
		rule: ({ input: e, getRule: t }) => {
			let n = t("number");
			return !n || c(e.value, {
				...typeof n == "object" ? n : {},
				type: "number"
			}) === null;
		},
		message: ({ input: e, label: t, getRule: n, t: r }) => {
			let i = n("number");
			return c(e.value, {
				...typeof i == "object" ? i : {},
				type: "number"
			}, { label: t }) ?? r("{label} is not a valid number.", { label: t });
		}
	},
	match: {
		rule: (e) => {
			let t = tl(e);
			return !t || c(e.input.value, { type: "match" }, { comparison: t.value }) === null;
		},
		message: (e) => {
			let t = (
			// src/js/validation/rules/shared.ts
			function(e) {
				return e?.querySelector("[data-formie-field-label]")?.childNodes[0]?.textContent?.trim() || "";
			})(tl(e)?.closest("[data-formie-field-handle]"));
			return e.input.getAttribute("data-formie-validation-match-message") ?? e.t("{label} must match {value}.", {
				label: e.label,
				value: t
			});
		}
	},
	dateParts: {
		rule: (e) => {
			let t = el(e);
			return !t || dc(t, e.form) === null;
		},
		message: (e) => {
			let t = el(e), n = t ? dc(t, e.form) : null, r = t?.rule.messages ?? {}, i = n === "dateMax" ? t?.rule.maxDate : t?.rule.minDate;
			return n && r[n] ? r[n] : e.t(n === "dateMax" ? "The date must be on or before {date}." : "The date must be on or after {date}.", { date: typeof i == "string" ? new Date(i).toLocaleDateString() : "" });
		}
	}
}, 
// src/js/validation/validator.ts
rl = {
	email: /^([^\x00-\x20\x22\x28\x29\x2c\x2e\x3a-\x3c\x3e\x40\x5b-\x5d\x7f-\xff]+|\x22([^\x0d\x22\x5c\x80-\xff]|\x5c[\x00-\x7f])*\x22)(\x2e([^\x00-\x20\x22\x28\x29\x2c\x2e\x3a-\x3c\x3e\x40\x5b-\x5d\x7f-\xff]+|\x22([^\x0d\x22\x5c\x80-\xff]|\x5c[\x00-\x7f])*\x22))*\x40([^\x00-\x20\x22\x28\x29\x2c\x2e\x3a-\x3c\x3e\x40\x5b-\x5d\x7f-\xff]+|\x5b([^\x0d\x5b-\x5d\x80-\xff]|\x5c[\x00-\x7f])*\x5d)(\x2e([^\x00-\x20\x22\x28\x29\x2c\x2e\x3a-\x3c\x3e\x40\x5b-\x5d\x7f-\xff]+|\x5b([^\x0d\x5b-\x5d\x80-\xff]|\x5c[\x00-\x7f])*\x5d))*(\.\w{2,})+$/,
	url: /^(?:(?:https?|HTTPS?|ftp|FTP):\/\/)(?:\S+(?::\S*)?@)?(?:(?!(?:10|127)(?:\.\d{1,3}){3})(?!(?:169\.254|192\.168)(?:\.\d{1,3}){2})(?!172\.(?:1[6-9]|2\d|3[0-1])(?:\.\d{1,3}){2})(?:[1-9]\d?|1\d\d|2[01]\d|22[0-3])(?:\.(?:1?\d{1,2}|2[0-4]\d|25[0-5])){2}(?:\.(?:[1-9]\d?|1\d\d|2[0-4]\d|25[0-4]))|(?:(?:[a-zA-Z\u00a1-\uffff0-9]-*)*[a-zA-Z\u00a1-\uffff0-9]+)(?:\.(?:[a-zA-Z\u00a1-\uffff0-9]-*)*[a-zA-Z\u00a1-\uffff0-9]+)*(?:\.(?:[a-zA-Z\u00a1-\uffff]{2,}))\.?)(?::\d{2,5})?(?:[/?#]\S*)?$/,
	number: /^(?:[-+]?[0-9]*[.,]?[0-9]+)$/,
	color: /^#?([a-fA-F0-9]{6}|[a-fA-F0-9]{3})$/,
	date: /(?:19|20)[0-9]{2}-(?:(?:0[1-9]|1[0-2])-(?:0[1-9]|1[0-9]|2[0-9])|(?:(?!02)(?:0[1-9]|1[0-2])-(?:30))|(?:(?:0[13578]|1[02])-31))/,
	time: /^(?:(0[0-9]|1[0-9]|2[0-3])(:[0-5][0-9]))$/,
	month: /^(?:(?:19|20)[0-9]{2}-(?:(?:0[1-9]|1[0-2])))$/
}, U = O("general", "validator");
function W(e) {
	return !!e && (e instanceof HTMLInputElement || e instanceof HTMLSelectElement || e instanceof HTMLTextAreaElement) && (!!e.name || e.hasAttribute("data-formie-date-datepicker-input") || e.hasAttribute("data-formie-upload-manager-status"));
}
function G(e) {
	return !!(e.offsetWidth || e.offsetHeight || e.getClientRects().length);
}
var il = class {
	form;
	errors = [];
	validators = {};
	boundListeners = !1;
	activated = /* @__PURE__ */ new WeakSet();
	submitted = !1;
	initialValues = /* @__PURE__ */ new WeakMap();
	onBlur;
	onChange;
	onInput;
	config;
	constructor(e, t = {}) {
		this.form = e, this.onBlur = this.blurHandler.bind(this), this.onChange = this.changeHandler.bind(this), this.onInput = this.inputHandler.bind(this), this.config = {
			live: !1,
			errorAriaLive: "polite",
			errorMessage: "",
			fieldContainerErrorClass: [],
			inputErrorClass: [],
			messagesClass: [],
			messageClass: [],
			fieldsSelector: "input:not([type=\"hidden\"]):not([type=\"submit\"]):not([type=\"button\"]):not([disabled]), select:not([disabled]), textarea:not([disabled])",
			patterns: rl,
			...t
		}, Object.entries(nl).forEach(([e, t]) => {
			this.addValidator(e, t.rule, t.message);
		}), this.init();
	}
	init() {
		U.log("Initializing validator.", {
			formId: this.form.id || null,
			live: this.config.live
		}), this.form.setAttribute("novalidate", "true"), this.inputs().forEach((e) => {
			this.initialValues.set(e, this.getInputValue(e));
		}), this.config.live && this.addEventListeners(), this.emitEvent(document, s("ready"), { validator: this });
	}
	inputs(e = null) {
		if (W(e)) return E(e) ? [] : [e];
		let t = e || this.form;
		return Array.from(t.querySelectorAll(this.config.fieldsSelector)).filter((e) => W(e) && !E(e));
	}
	getInputValue(e) {
		return e instanceof HTMLInputElement && (e.type === "checkbox" || e.type === "radio") ? e.checked : e instanceof HTMLInputElement && e.type === "file" ? e.files?.length ? Array.from(e.files).map((e) => e.name).join("|") : "" : e.value ?? "";
	}
	isDirty(e) {
		return this.initialValues.has(e) ? this.getInputValue(e) !== this.initialValues.get(e) : (this.initialValues.set(e, this.getInputValue(e)), !1);
	}
	shouldShowError(e) {
		return this.submitted || this.activated.has(e);
	}
	isValid(e = null, t = {}) {
		return this.validate(e, t).length === 0;
	}
	validate(e = null, t = {}) {
		this.errors = [], W(e) && (e = cc(e)?.field ?? e);
		let n = /* @__PURE__ */ new Set();
		return this.inputs(e).forEach((e) => {
			let r = !1, i = t.renderErrors !== !1 && this.shouldShowError(e);
			if (!this.isVisible(e, t)) return;
			let a = e.closest("[data-formie-field-handle]"), o = e instanceof HTMLInputElement && (e.type === "checkbox" || e.type === "radio") ? `${a?.getAttribute("data-formie-field-handle") || ""}:${e.name}` : null;
			if (o) {
				if (n.has(o)) return;
				n.add(o);
			}
			i && this.removeError(e);
			let s = this.getValidatorCallbackOptions(e);
			Object.entries(this.validators).forEach(([t, n]) => {
				if (!n.validate(s)) {
					let a = this.getErrorMessage(e, t, n, s);
					i && !r && this.showError(e, t, a), this.errors.push({
						input: e,
						field: s.field,
						validator: t,
						message: a,
						handle: s.field?.getAttribute("data-formie-field-handle") || null,
						result: !1
					}), r = !0;
				}
			}), !r && i && this.removeError(e);
		}), U.log("Validation pass complete.", {
			errorCount: this.errors.length,
			includeHiddenPages: t.includeHiddenPages === !0
		}), this.errors;
	}
	removeAllErrors() {
		this.inputs().forEach((e) => {
			this.removeError(e);
		});
	}
	removeError(e) {
		let t = e.closest("[data-formie-field-handle]");
		if (!t) {
			e.removeAttribute("aria-invalid");
			return;
		}
		let n = t.querySelector("[data-formie-field-errors]"), r = Array.from(t.querySelectorAll("[data-formie-field-error]")).map((e) => e.id).filter(Boolean);
		t.querySelectorAll("[data-formie-field-error]").forEach((e) => {
			e.remove();
		}), n && (n.innerHTML = ""), t.querySelectorAll("input, select, textarea").forEach((e) => {
			e.removeAttribute("aria-invalid"), this.config.inputErrorClass.length && e.classList.remove(...this.config.inputErrorClass), e.removeAttribute("data-formie-input-has-error"), ir(e, r);
		});
		for (let e = t; e; e = e.parentElement?.closest("[data-formie-field-handle]")) this.config.fieldContainerErrorClass.length && e.classList.remove(...this.config.fieldContainerErrorClass), e.removeAttribute("data-formie-field-has-error");
		this.emitEvent(e, s("clear-error"), { validator: this }), p(this.form);
	}
	showError(e, t, n) {
		let r = e.closest("[data-formie-field-handle]");
		if (!r) return;
		let i = r.querySelector("[data-formie-field-errors]");
		i ||= ur(r, (e) => {
			this.config.messagesClass.length && e.classList.add(...this.config.messagesClass);
		}), this.config.messagesClass.length && i.classList.add(...this.config.messagesClass), i.innerHTML = "";
		let a = r.getAttribute("data-formie-field-handle") || "field";
		i.id = i.id || `${e.id || `${this.form.id}-${a}`}-errors`;
		let o = `${i.id}-1`;
		er(i, function(e, t) {
			return e === "off" ? null : t ? e : "polite";
		}(this.config.errorAriaLive, this.submitted));
		let c = document.createElement("div");
		c.setAttribute("data-formie-field-error", "true"), c.setAttribute(`data-formie-field-error-${t}`, "true"), c.setAttribute("id", o), this.config.messageClass.length && c.classList.add(...this.config.messageClass), c.textContent = n, i.appendChild(c), r.setAttribute("data-formie-field-has-error", "true"), r.querySelectorAll("input, select, textarea").forEach((e) => {
			E(e) || (e.setAttribute("aria-invalid", "true"), this.config.inputErrorClass.length && e.classList.add(...this.config.inputErrorClass), e.setAttribute("data-formie-input-has-error", "true"), rr(e, o));
		});
		for (let e = r; e; e = e.parentElement?.closest("[data-formie-field-handle]")) this.config.fieldContainerErrorClass.length && e.classList.add(...this.config.fieldContainerErrorClass), e.setAttribute("data-formie-field-has-error", "true");
		this.emitEvent(e, s("show-error"), {
			validator: this,
			validatorName: t,
			errorMessage: n
		}), p(this.form);
	}
	getValidatorCallbackOptions(e) {
		let t = e.closest("[data-formie-field-handle]"), n = t?.querySelector("[data-formie-field-label]")?.childNodes[0]?.textContent?.trim() ?? "", r = this.parseValidationRules(t?.getAttribute("data-formie-validation"));
		return {
			t: M,
			input: e,
			label: n,
			field: t,
			form: this.form,
			config: this.config,
			rules: r,
			getRule: (e) => this.getRule(t, e)
		};
	}
	getErrorMessage(e, t, n, r) {
		return (typeof n.errorMessage == "function" ? n.errorMessage(r) : n.errorMessage) ?? M("{label} is invalid.", { label: r.label });
	}
	getErrors() {
		return this.errors;
	}
	getFieldErrors(e = this.errors) {
		let t = {};
		return e.forEach((e) => {
			e.handle && !t[e.handle]?.length && (t[e.handle] = [e.message]);
		}), t;
	}
	getRule(e, t) {
		if (!e) return !1;
		let n = this.parseValidationRules(e.getAttribute("data-formie-validation"));
		return Object.prototype.hasOwnProperty.call(n, t) ? n[t] : !1;
	}
	parseValidationRules(e) {
		let t = {};
		if (!e) return t;
		let n = null;
		try {
			n = JSON.parse(e);
		} catch {
			return U.warn("Invalid validation rules payload.", { formId: this.form.id || null }), t;
		}
		return Array.isArray(n) && n.forEach((e) => {
			if (!e || typeof e != "object" || Array.isArray(e)) return;
			let n = typeof e.type == "string" ? e.type.trim() : "";
			n && (t[n] = e);
		}), t;
	}
	destroy() {
		U.log("Destroying validator.", { formId: this.form.id || null }), this.removeEventListeners(), this.form.removeAttribute("novalidate"), this.emitEvent(document, s("destroy"), { validator: this });
	}
	isVisible(e, t = {}) {
		if (e.disabled || e.hasAttribute("data-formie-conditions-disabled") || e.closest("[data-formie-conditions-disabled]") || e.closest("[data-formie-conditionally-hidden]")) return !1;
		if (e.closest("[data-formie-page-hidden]")) return !!t.includeHiddenPages;
		let n = e.closest("[data-formie-field-handle]"), r = n?.querySelector("[data-formie-rich-text]");
		if (r instanceof HTMLElement) return G(r);
		if (e instanceof HTMLSelectElement && e.hasAttribute("data-formie-combobox-input")) {
			let t = e.nextElementSibling;
			if (t instanceof HTMLElement && t.classList.contains("formie-combobox")) return G(t);
		}
		return e instanceof HTMLSelectElement && n instanceof HTMLElement ? G(e) || G(n) : G(e);
	}
	blurHandler(e) {
		e.target instanceof HTMLElement && W(e.target) && !E(e.target) && e.target.form?.isSameNode(this.form) && (e instanceof CustomEvent || e.target instanceof HTMLInputElement && e.target.type === "file" || e.target instanceof HTMLInputElement && (e.target.type === "checkbox" || e.target.type === "radio") || (this.isDirty(e.target) && this.activated.add(e.target), this.shouldShowError(e.target) && this.validate(e.target)));
	}
	changeHandler(e) {
		e.target instanceof HTMLElement && W(e.target) && !E(e.target) && e.target.form?.isSameNode(this.form) && (e instanceof CustomEvent || (e.target instanceof HTMLSelectElement || e.target instanceof HTMLInputElement && (e.target.type === "file" || e.target.type === "checkbox" || e.target.type === "radio")) && (this.activated.add(e.target), this.validate(e.target)));
	}
	inputHandler(e) {
		e.target instanceof HTMLElement && W(e.target) && !E(e.target) && e.target.form?.isSameNode(this.form) && (e instanceof CustomEvent || e.target instanceof HTMLInputElement && (e.target.type === "checkbox" || e.target.type === "radio") || this.shouldShowError(e.target) && this.validate(e.target));
	}
	submit(e = null, { final: t = !1 } = {}) {
		return this.submitted = !0, U.log("Submit validation requested.", { final: t }), this.boundListeners || this.addEventListeners(), this.removeAllErrors(), this.validate(e, { includeHiddenPages: t });
	}
	resetLiveState() {
		this.submitted = !1, this.activated = /* @__PURE__ */ new WeakSet(), this.errors = [], this.removeAllErrors();
	}
	addEventListeners() {
		this.boundListeners || (this.form.addEventListener("blur", this.onBlur, !0), this.form.addEventListener("change", this.onChange, !1), this.form.addEventListener("input", this.onInput, !1), this.boundListeners = !0, U.log("Event listeners attached."));
	}
	removeEventListeners() {
		this.form.removeEventListener("blur", this.onBlur, !0), this.form.removeEventListener("change", this.onChange, !1), this.form.removeEventListener("input", this.onInput, !1), this.boundListeners = !1, U.log("Event listeners removed.");
	}
	emitEvent(e, t, n = {}) {
		e.dispatchEvent(new CustomEvent(t, {
			bubbles: !0,
			detail: n
		}));
	}
	addValidator(e, t, n) {
		this.validators[e] = {
			validate: t,
			errorMessage: n
		};
	}
	removeValidator(e) {
		delete this.validators[e];
	}
}, 
// src/js/core/create-formie-client.ts
K = "[data-formie]:not([data-formie-init=\"false\"]), [data-formie-form]:not([data-formie-init=\"false\"])", al = 300, ol = "/actions/formie/server/forms/render", sl = "/api", cl = "/actions/formie/server/forms/refresh-tokens", ll = "/actions/formie/server/submissions/submit", ul = "/actions/formie/server/submissions/set-page", dl = "/actions/formie/server/submissions/clear-submission", eu = "/actions/formie/file-upload/hydrate", tu = "/actions/formie/fields/get-summary-html", q = O("general", "client"), nu = /* @__PURE__ */ new Set();
function J(e, t) {
	if (e == null || e === "") return t;
	let n = e.toLowerCase();
	return n !== "false" && n !== "0" && n !== "off";
}
function ru(e) {
	return e.formieRefreshTokens == null ? e.formieStaticCache != null && J(e.formieStaticCache, !0) : J(e.formieRefreshTokens, !0);
}
function Y(e) {
	let t = e instanceof HTMLElement ? e.dataset : {};
	return {
		mode: "server-rendered",
		transport: t.formieTransport || "rest",
		profile: t.formieRequestProfile,
		formHandle: t.formieHandle,
		endpoint: t.formieEndpoint,
		staticCache: ru(t),
		autoVisible: J(t.formieAutoVisible, !0),
		compatibility: J(t.formieCompatibility, !1)
	};
}
function iu(e) {
	if (e && e !== "server-rendered") throw Error("@verbb/formie-browser enhances server-rendered HTML only. Use @verbb/formie-core for client-rendered forms.");
	return "server-rendered";
}
function au(e) {
	return e || "rest";
}
function ou(e) {
	return e instanceof HTMLFormElement ? e : e.querySelector("form");
}
function X(e, t) {
	if (!e) return e;
	try {
		return new URL(e).toString();
	} catch {}
	if (!t) return e;
	try {
		return new URL(e, t).toString();
	} catch {
		return e;
	}
}
function Z(e, t) {
	let n = (e || "").trim();
	if (!n) return t;
	if (n.includes(t)) return n;
	let r = t.replace(/^\/actions/, "");
	try {
		let e = new URL(n, window.location.origin);
		if (e.pathname.endsWith(r) || Array.from(e.searchParams.values()).some((e) => e.endsWith(r))) return n;
	} catch {}
	return X(t, n);
}
function su(e, t) {
	let n = t.dataset.formieRefreshTokensEndpoint || ou(t)?.dataset.formieRefreshTokensEndpoint;
	return n ? X(n, e.endpoint || t.dataset.formieEndpoint) : Z(e.endpoint || t.dataset.formieEndpoint, cl);
}
function cu(e) {
	if (e == null) return !1;
	let t = e.trim().toLowerCase();
	return t === "true" || t === "1" || t === "";
}
function lu(e, t) {
	e.setAttribute("data-formie-internal-navigation", t);
}
function uu(e) {
	e.removeAttribute("data-formie-internal-navigation");
}
function du(e) {
	return e.getAttribute("data-formie-internal-navigation") !== null;
}
function ed(e, t) {
	if (!e) return !1;
	try {
		return new URL(e, window.location.origin).searchParams.has(t);
	} catch {
		return !1;
	}
}
function td(e, t = 0) {
	if (!e) return t;
	let n = Number.parseInt(e, 10);
	return Number.isFinite(n) ? n : t;
}
function Q(e) {
	return cu(e.dataset.formieValidationOnSubmit);
}
async function nd(e) {
	let t = function(e) {
		return Math.max(0, td(e.dataset.formieSubmitDelay, al));
	}(e);
	await new Promise((e) => {
		window.setTimeout(e, t);
	});
}
function rd(e, t) {
	let n = e?.getAttribute(t)?.trim();
	if (!n) return null;
	try {
		return JSON.parse(n);
	} catch (e) {
		if (t === "data-formie-modules") throw Error("Invalid browser-module manifest JSON. Update Formie and its browser packages together.");
		return console.error(`[formie] Failed to parse ${t}.`, e), null;
	}
}
function id(e, t) {
	let n = t || (e instanceof HTMLFormElement ? e : null);
	if (!n) return null;
	let r = rd(n, "data-formie-modules"), i = rd(n, "data-formie-theme-classes") || rd(n, "data-formie-theme");
	return !r && !i ? null : {
		modules: r || void 0,
		theme: i || void 0
	};
}
function $(e) {
	let t = e.id ? `#${e.id}` : "", n = e.dataset?.formieHandle ? `[handle="${e.dataset.formieHandle}"]` : "";
	return `${e.tagName ? e.tagName.toLowerCase() : "element"}${t}${n}`;
}
function ad(e, t) {
	if (t) {
		if (t.csrf?.param && t.csrf?.token) {
			let n = e.querySelector(`input[name="${t.csrf.param}"]`);
			n ? n.value = t.csrf.token : (n = document.createElement("input"), n.type = "hidden", n.name = t.csrf.param, n.value = t.csrf.token, n.setAttribute("autocomplete", "off"), n.setAttribute("data-formie-csrf", ""), e.prepend(n));
		}
		if (t.requestToken) {
			let n = e.querySelector("input[name=\"requestToken\"]");
			n && (n.value = t.requestToken);
		}
		if (t.renderId) {
			let n = e.querySelector("input[name=\"renderId\"]");
			n && (n.value = t.renderId);
		}
		if (t.uploadCreateToken) {
			let n = e.querySelector("input[name=\"uploadCreateToken\"]");
			n || (n = document.createElement("input"), n.type = "hidden", n.name = "uploadCreateToken", e.append(n)), n.value = t.uploadCreateToken;
		}
		t.captchas && typeof t.captchas == "object" && Object.values(t.captchas).forEach((t) => {
			if (!t || typeof t != "object" || !t.sessionKey) return;
			let n = e.querySelector(`input[name="${t.sessionKey}"]`);
			n && typeof t.value == "string" && (n.value = t.value);
		});
	}
}
async function od(e, t) {
	let n = iu(t.mode), r = au(t.transport);
	if (n !== "server-rendered") return null;
	if (t.payload) return t.payload.html && (e.innerHTML = t.payload.html), t.payload;
	let i = !!ou(e), a = t.formHandle || e.dataset.formieHandle;
	if (i || !a) return null;
	let o = {
		mode: n,
		endpoint: t.endpoint,
		locale: t.locale,
		siteId: t.siteId,
		theme: t.theme,
		themeConfig: t.themeConfig
	}, s = r === "graphql" ? function(e, t) {
		let n = (e.endpoint || t.dataset.formieEndpoint || "").trim();
		return n ? n.includes("/graphql") || n.endsWith("/api") || n.includes("/actions/graphql/") ? n : X(sl, n) : sl;
	}(t, e) : Z(t.endpoint || e.dataset.formieEndpoint, ol), c = r === "graphql" ? await ua(s, a, o, t) : await la(s, a, {
		...o,
		endpoint: s
	}, t);
	return c?.html && (e.innerHTML = c.html), c;
}
async function sd(e, t, n) {
	if (t.refreshTokens === !1) return;
	let r = t.formHandle || e.dataset.formieHandle;
	if (!r) return;
	let i = await da(su(t, e), r, n.querySelector("input[name=\"renderId\"]")?.value || void 0, t, n.querySelector("input[name=\"requestToken\"]")?.value, n.querySelector("input[name=\"siteId\"]")?.value || t.siteId);
	ad(n, i), C(e, "formie:refresh-tokens:refreshed", i);
}
async function cd(e, t, n) {
	if (t.refreshTokens === !1 || !t.staticCache) return;
	let r = t.formHandle || e.dataset.formieHandle;
	r && await ld(e, t, n, r);
}
async function ld(e, t, n, r) {
	let i = await da(su(t, e), r, n?.querySelector("input[name=\"renderId\"]")?.value || void 0, t, n?.querySelector("input[name=\"requestToken\"]")?.value, n?.querySelector("input[name=\"siteId\"]")?.value || t.siteId, n?.querySelector("input[name=\"draftContextToken\"]")?.value);
	i && n && (ad(n, i), function(e, t) {
		if (typeof t?.version != "number" || e.querySelector("input[name=\"submissionUid\"], input[name=\"submissionEditToken\"]")) return;
		let n = e.querySelector("input[name=\"expectedVersion\"]");
		n && (n.value = String(t.version));
	}(n, i), C(e, "formie:refresh-tokens:after", i));
}
function ud() {
	let e = /* @__PURE__ */ new Map(), t = new H(), n = /* @__PURE__ */ new Map(), r = /* @__PURE__ */ new Map(), o = [
		"prepare",
		"normalize",
		"validate",
		"challenge",
		"payment",
		"send",
		"result"
	], s = async (t) => {
		let i = r.get(t);
		if (i) {
			await i;
			return;
		}
		let a = (async () => {
			q.log("Unmount requested.", { target: $(t) });
			let r = n.get(t);
			r && (r(), n.delete(t));
			let i = e.get(t);
			i ? (C(t, "formie:unmount:before", { id: i.instance.id }), i.unbinds.forEach((e) => {
				e();
			}), i.unbinds = [], i.validator?.destroy(), i.validator = null, await i.modules.destroy(), i.bus.clear(), e.delete(t), C(t, "formie:unmount:after", { id: i.instance.id }), i.unbindEventContext(), q.log("Unmount complete.", {
				id: i.instance.id,
				target: $(t)
			})) : q.log("Unmount skipped (no mounted state).", { target: $(t) });
		})().finally(() => {
			r.delete(t);
		});
		r.set(t, a), await a;
	}, c = async (r, c) => {
		q.log("Mount requested.", {
			target: $(r),
			mode: c.mode,
			autoVisible: c.autoVisible
		});
		let l = n.get(r);
		l && (l(), n.delete(r));
		let u = e.get(r);
		if (u) return q.log("Mount skipped (already mounted).", {
			id: u.instance.id,
			target: $(r)
		}), u.instance;
		let f = new rs(), y = [], b = r?.id || `formie-${e.size + 1}`, re = Y(r), x = {
			...re,
			...c,
			mode: iu(c.mode ?? re.mode),
			transport: au(c.transport ?? re.transport)
		}, S = await od(r, x), w = ou(r);
		c.compatibility === void 0 && w?.hasAttribute("data-formie-compatibility") && (x.compatibility = Y(w).compatibility);
		let le = sn(x.compatibility), D;
		w && a(w, x), x.staticCache = c.staticCache ?? ru(w ? w.dataset : r.dataset);
		try {
			D = id(r, w), S?.modules && i(S.modules), D?.modules && i(D.modules);
		} catch (e) {
			if (w) {
				w.addEventListener("submit", (e) => {
					e.preventDefault(), e.stopImmediatePropagation();
				}, !0);
				let e = document.createElement("div");
				e.setAttribute("role", "alert"), e.textContent = "This form requires a compatible Formie browser package. Update Formie and its browser packages together.", w.prepend(e);
			}
			throw e;
		}
		let de = S || D ? {
			...S || {},
			...D || {}
		} : null, et = de?.theme, tt = {}, O = de?.modules ?? {
			contractVersion: 2,
			surface: "server-rendered",
			entries: []
		};
		i(O), q.log("Resolved mount payload.", {
			target: $(r),
			hasRenderPayload: !!S,
			hasEmbeddedPayload: !!D,
			moduleCount: O.entries.length
		});
		let k = ce(r, et, w), A = w ? new il(w, {
			live: cu(w.dataset.formieValidationOnFocus),
			errorAriaLive: P(w),
			errorMessage: w.dataset.formieErrorMessage || "",
			fieldContainerErrorClass: k.fieldLayoutError || [],
			inputErrorClass: k.fieldControlError || [],
			messagesClass: k.fieldErrors || [],
			messageClass: k.fieldError || []
		}) : null;
		if (w && A) {
			let e = w;
			e.formieValidation = A, tt.validation = A;
			let t = {
				validator: A,
				addValidator: A.addValidator.bind(A),
				removeValidator: A.removeValidator.bind(A)
			};
			C(w, "formie:validator:ready", t), C(r, "formie:validator:ready", t);
		}
		w && (te(w), (S || x.endpoint || r.dataset.formieEndpoint) && function(e, t, n) {
			let r = n.endpoint || e.dataset.formieEndpoint, i = t.getAttribute("action") || t.dataset.formieSubmitEndpoint;
			t.setAttribute("action", i ? X(i, r) : Z(r, ll)), t.querySelectorAll("[data-formie-tab-link]").forEach((e) => {
				let t = e.getAttribute("href");
				e.setAttribute("href", t ? X(t, r) : Z(r, ul));
			}), t.querySelectorAll("[data-formie-file-upload-hydrate-endpoint]").forEach((e) => {
				e.setAttribute("data-formie-file-upload-hydrate-endpoint", X(e.getAttribute("data-formie-file-upload-hydrate-endpoint") || eu, r));
			});
			let a = t.getAttribute("data-formie-summary-endpoint");
			(a || r && function(e) {
				try {
					return new URL(e, window.location.href).origin !== window.location.origin;
				} catch {
					return !0;
				}
			}(r)) && t.setAttribute("data-formie-summary-endpoint", a ? X(a, r) : Z(r, tu));
		}(r, w, x), x.mode === "server-rendered" && lr(w) && (function(e) {
			e.querySelectorAll("[data-formie-field-handle]").forEach((t) => {
				let n = t, r = Array.from(n.querySelectorAll("[data-formie-field-error]")), i = r.some((e) => e.closest("[data-formie-field-handle]") === n), a = n.getAttribute("data-formie-field-has-error") === "true" && r.length === 0;
				if (!i && !a) return;
				n.setAttribute("data-formie-field-has-error", "true"), T(n, e, "fieldLayoutError");
				let o = n.querySelector("[data-formie-field-error]")?.id || "";
				n.querySelectorAll("input, select, textarea").forEach((t) => {
					if (E(t)) return;
					t.setAttribute("aria-invalid", "true"), T(t, e, "fieldControlError"), t.setAttribute("data-formie-input-has-error", "true"), o && rr(t, o);
					let r = n.querySelector("[data-formie-instructions]");
					r?.id && tr(t, r.id);
				});
			});
		}(w), F(w)), p(w)), Object.keys(k).length && C(r, "formie:theme:applied", { hasClasses: !0 }), w?.querySelector("craft-csrf-input") && await nt("craft-csrf-input", w);
		let j = await nc(O, {
			registry: t,
			matchContext: {
				root: r,
				form: w,
				surface: O.surface
			},
			setupContext: {
				formId: b,
				root: r,
				form: w,
				target: r,
				scope: "form",
				surface: O.surface,
				state: tt,
				on: (e, t) => f.on(e, t),
				emit: (e, t) => (C(r, e, t), f.emitSafe(e, t).then((t) => {
					t.failed.length > 0 && q.warn("Lifecycle listeners failed.", {
						eventName: e,
						failed: t.failed.length
					});
				}))
			}
		});
		q.log("Module setup complete.", {
			target: $(r),
			moduleInstances: j.instances.length
		});
		let M = {
			id: b,
			root: r,
			submit: async (e = "submit") => {
				if (q.log("Submit requested.", {
					id: b,
					target: $(r),
					action: e
				}), !w) return {
					ok: !1,
					code: "FORM_NOT_FOUND",
					message: "No form element found for mount target.",
					formErrors: ["No form element found for mount target."]
				};
				let t = w.querySelector("input[name=\"submitAction\"]");
				if (t && (t.value = e), w.getAttribute("data-formie-loading") === "true") return {
					ok: !1,
					code: "SUBMIT_IN_PROGRESS",
					message: "Submission already in progress.",
					formErrors: []
				};
				let n = w.querySelector(`[data-formie-action="${e}"]`), i = await ns({
					id: b,
					target: r,
					form: w,
					bus: f,
					validator: A,
					validateOnSubmit: Q(w),
					action: e,
					submitter: n,
					waitForSubmitDelay: nd,
					onRefreshTokensAfterSubmit: async () => {
						await sd(r, x, w);
					},
					dispatchSubmitResult: (e) => {
						C(r, "formie:submit:result", e);
					}
				});
				return q.log("Submit completed.", {
					id: b,
					action: e,
					ok: i.ok,
					code: i.code,
					message: i.message
				}), i;
			},
			destroy: async () => {
				await s(r);
			},
			on: (e, t) => f.on(e, t)
		}, rt = h(r, w, M);
		if (w && (un({
			target: r,
			form: w,
			validatorDetail: A ? {
				validator: A,
				addValidator: A.addValidator.bind(A),
				removeValidator: A.removeValidator.bind(A)
			} : null,
			options: le,
			unbinds: y
		}), cn({
			target: r,
			form: w,
			instance: M,
			options: le,
			unbinds: y
		})), w) {
			(function(e, t, n, r, i, a) {
				t.dataset.formieRequestProfile = n.profile ?? "same-origin-browser", n.profile === "cross-origin-public" && (t.dataset.formieSubmitMethod = "ajax");
				let o = String(t.dataset.formieSubmitMethod || "").trim().toLowerCase(), s = t.dataset.formieClearSubmissionEndpoint ? X(t.dataset.formieClearSubmissionEndpoint, n.endpoint || e.dataset.formieEndpoint) : Z(n.endpoint || e.dataset.formieEndpoint, dl), c = !1, l = t.querySelectorAll("[data-formie-action]"), u = (e) => {
					e ? t.setAttribute("data-formie-pending-action", e) : t.removeAttribute("data-formie-pending-action");
				};
				if (function(e) {
					return cu(e.dataset.formieUnloadWarning);
				}(t)) {
					let n = oc(t, { shouldWarn: () => !du(t) }), r = (e) => {
						if (!(e instanceof CustomEvent)) return;
						let t = e.detail;
						t?.ok && (t.action === "save" || t.outcome === "revised") && n.scheduleBaselineCapture();
					}, i = () => {
						n.scheduleBaselineCapture();
					};
					e.addEventListener("formie:submit:result", r), t.addEventListener("formie:state:reset", i), a.push(() => {
						e.removeEventListener("formie:submit:result", r), t.removeEventListener("formie:state:reset", i), n.destroy();
					});
				}
				if (l.forEach((e) => {
					let n = (e) => {
						let n = e.currentTarget.getAttribute("data-formie-action"), r = t.querySelector("input[name=\"submitAction\"]");
						u(n), n && r && (r.value = n);
					};
					e.addEventListener("click", n), a.push(() => {
						e.removeEventListener("click", n);
					});
				}), t.querySelectorAll("[data-formie-tab-link]").forEach((n) => {
					let r = async (n) => {
						n.preventDefault();
						let r = n.currentTarget, a = r?.getAttribute("data-formie-page-id"), o = r?.getAttribute("href");
						if (a && o) {
							if (C(e, "formie:page:navigate", {
								pageId: a,
								href: o
							}), R(t)) {
								let e = t, n = a, r = i, o = Q(t), s = ra(e), c = ia(e), l = s.find((e) => e.getAttribute("data-formie-page-id") === n);
								l && l !== c && (c && s.indexOf(l) > s.indexOf(c) && !oa(e, c, r, o) || sa(e, l, r));
							} else try {
								let n = await eo(o, t, a);
								if (n.pageId && m(t, String(n.pageId)), !n.success) {
									let { form: e = [], ...r } = n.errors ?? {};
									V(t), ea(t, r), ta(t, e), F(t);
									return;
								}
								n.submissionUid && ae(t, "submissionUid", n.submissionUid), V(t), g(t), C(e, "formie:page:navigate:after", {
									pageId: a,
									href: o,
									response: n
								});
							} catch (t) {
								console.error("[formie] Failed to persist page navigation state.", t), C(e, "formie:page:navigate:error", {
									pageId: a,
									href: o,
									error: t
								});
							}
						}
					};
					n.addEventListener("click", r), a.push(() => {
						n.removeEventListener("click", r);
					});
				}), !function(e) {
					return J(e.dataset.formieAutomaticSubmissionState, !0);
				}(t)) {
					let e = !1, n = () => {
						e || du(t) || function(e) {
							return ed(window.location.href, "resumeToken") || ed(e.getAttribute("action"), "resumeToken");
						}(t) || (e = !0, function(e, t) {
							let n = new URL(e, window.location.origin), r = new FormData();
							[
								"handle",
								"renderId",
								"draftContextToken",
								"draftContext"
							].forEach((e) => {
								let n = t.querySelector(`input[name="${e}"]`)?.value?.trim();
								n && r.append(e, n);
							}), ue(r, t), z.log("clearSubmissionOnUnload start.", { requestUrl: n.toString() });
							try {
								if (t.dataset.formieRequestProfile !== "cross-origin-public" && typeof navigator.sendBeacon == "function" && navigator.sendBeacon(n.toString(), r)) return;
							} catch {}
							d(n.toString(), {
								method: "POST",
								body: r,
								keepalive: !0,
								headers: { Accept: "application/json" }
							}, { profile: t.dataset.formieRequestProfile });
						}(s, t));
					};
					window.addEventListener("pagehide", n), window.addEventListener("beforeunload", n), a.push(() => {
						window.removeEventListener("pagehide", n), window.removeEventListener("beforeunload", n);
					});
				}
				let f = async (a) => {
					if (c) return;
					let s = o === "ajax";
					if (a.preventDefault(), t.getAttribute("data-formie-loading") === "true") {
						if (t.getAttribute("data-formie-internal-resubmit") !== "true") return;
						t.removeAttribute("data-formie-internal-resubmit");
					} else t.removeAttribute("data-formie-internal-resubmit");
					let l = a.submitter, d = l?.getAttribute("data-formie-action"), f = t.getAttribute("data-formie-pending-action"), p = t.querySelector("input[name=\"submitAction\"]"), m = d || f || p?.value || "submit";
					if (R(t) && function(e, t, n, r) {
						if (t !== "submit" && t !== "back") return !1;
						let i = ra(e), a = ia(e), o = a ? i.indexOf(a) : -1;
						if (!a || o === -1) return !1;
						if (t === "back") return o > 0 && sa(e, i[o - 1], n), !0;
						let s = i[o + 1];
						return s ? (oa(e, a, n, r) && (oe(e, t), sa(e, s, n)), !0) : !1;
					}(t, m, i, Q(t))) {
						u(null);
						return;
					}
					let h = null, g = !1;
					try {
						if (s) h = await ns({
							target: e,
							form: t,
							bus: r,
							validator: i,
							validateOnSubmit: Q(t),
							action: m,
							submitter: l,
							waitForSubmitDelay: nd,
							onRefreshTokensAfterSubmit: async () => {
								await sd(e, n, t);
							},
							dispatchSubmitResult: (t) => {
								C(e, "formie:submit:result", t);
							}
						}), R(t) && !h.ok && ca(t);
						else {
							if (V(t), _(t, l), await nd(t), (h = await lo(t, m, r, {
								validator: i,
								validateOnSubmit: Q(t),
								preflightOnly: !0
							})).ok) {
								oe(t, m), c = !0, lu(t, "submit"), u(null);
								let e = !1, n = () => {
									if (e = !0, c = !1, uu(t), ie(t), i && Q(t)) {
										let { scope: e, final: n } = ne(t), r = i.submit(n ? t : e, { final: n });
										r.length > 0 && L(t, {
											ok: !1,
											stage: "validate",
											code: "VALIDATION_FAILED",
											message: i.config.errorMessage || "Validation failed.",
											fieldErrors: i.getFieldErrors(r),
											formErrors: [i.config.errorMessage || "Validation failed."]
										});
									}
								};
								if (ee(t), typeof t.requestSubmit == "function") {
									t.addEventListener("invalid", n, !0);
									try {
										t.requestSubmit();
									} finally {
										t.removeEventListener("invalid", n, !0);
									}
								} else t.submit();
								if (e) return;
								g = !0;
								return;
							}
							L(t, h), R(t) && ca(t), C(e, "formie:submit:result", h), uu(t);
						}
					} catch (n) {
						c = !1, h = {
							ok: !1,
							code: "SUBMIT_ERROR",
							message: n instanceof Error ? n.message : "Submission failed.",
							formErrors: [n instanceof Error ? n.message : "Submission failed."]
						}, L(t, h), C(e, "formie:submit:result", h), uu(t);
					} finally {
						u(null), s || g || ts(h) || ie(t);
					}
				};
				t.addEventListener("submit", f), a.push(() => {
					t.removeEventListener("submit", f);
				}), R(t) && ca(t);
			})(r, w, x, f, A, y), A && (y.push(v(w, A, r)), y.push(function(e) {
				let t = (t) => {
					var n;
					if (t.key !== "Enter" || t.defaultPrevented) return;
					let r = t.target;
					(r instanceof HTMLInputElement || r instanceof HTMLSelectElement) && (r instanceof HTMLInputElement && (r.type === "button" || r.type === "submit" || r.type === "reset" || r.type === "file") || (n = e, !function(e, t) {
						let n = e.querySelectorAll(`[data-formie-action="${t}"]`);
						return Array.from(n).some((e) => !(e.hasAttribute("data-formie-conditionally-hidden") || e.closest("[data-formie-conditionally-hidden]") || e.hasAttribute("data-formie-page-hidden") || e.closest("[data-formie-page-hidden]")));
					}(n, function(e) {
						let { final: t } = ne(e);
						return "submit";
					}(n)) && t.preventDefault()));
				};
				return e.addEventListener("keydown", t, !0), () => {
					e.removeEventListener("keydown", t, !0);
				};
			}(w)));
			try {
				await cd(r, x, w);
			} catch (e) {
				throw rt(), e;
			}
		}
		o.forEach((e) => {
			let t = f.on(`formie:stage:${e}:before`, async (t) => {
				C(r, `formie:stage:${e}:before`, t);
			}), n = f.on(`formie:stage:${e}:before`, async (t) => {
				let n = {
					core: "prepare",
					field: "prepare",
					address: "prepare",
					captcha: "challenge",
					payment: "payment"
				};
				if (e === "prepare") try {
					j.assertReady();
				} catch {
					t.abort("A required form feature could not start. Reload the page or contact the site administrator.");
					return;
				}
				for (let r of j.instances) if (r.beforeSubmit && n[r.kind ?? "core"] === e) {
					let { form: e, action: n, formData: i, abort: a, isAborted: o, abortReason: s } = t;
					await r.beforeSubmit({
						form: e,
						action: n,
						formData: i,
						abort: a,
						isAborted: o,
						abortReason: s
					});
				}
			}), i = f.on(`formie:stage:${e}:after`, async (t) => {
				C(r, `formie:stage:${e}:after`, t);
			});
			y.push(t, n, i);
		});
		let it = f.on("formie:submit:before", async (e) => {
			C(r, "formie:submit:before", e);
		}), at = f.on("formie:submit:after", async (e) => {
			if (C(r, "formie:submit:after", e), !w || e.code === "PREFLIGHT_COMPLETE") return;
			let t = {
				form: w,
				action: e.action ?? "submit",
				formData: new FormData(w)
			};
			for (let n of j.instances) await n.afterSubmit?.(t, e);
		}), ot = f.on("formie:submit:final:before", async (e) => {
			C(r, "formie:submit:final:before", e);
		}), st = f.on("formie:submit:final:after", async (e) => {
			C(r, "formie:submit:final:after", e);
		});
		return y.push(it, at, ot, st), e.set(r, {
			options: x,
			bus: f,
			form: w,
			validator: A,
			modules: j,
			unbinds: y,
			instance: M,
			unbindEventContext: rt
		}), w instanceof HTMLFormElement && x.mode === "server-rendered" && lr(w) && function(e) {
			let t = document.activeElement;
			t && t !== document.body && t.getClientRects().length !== 0 || F(e);
		}(w), C(r, "formie:mount:after", {
			id: b,
			mode: x.mode,
			instance: M
		}), w instanceof HTMLFormElement && se(w), q.log("Mount complete.", {
			id: b,
			target: $(r),
			mode: x.mode
		}), M;
	}, l = (t, r) => {
		if (!r.autoVisible || function(e) {
			if (!(e instanceof HTMLElement)) return !0;
			if (!e.isConnected || e.hidden || e.closest("[hidden]")) return !1;
			let t = window.getComputedStyle(e);
			return t.display === "none" || t.visibility === "hidden" ? !1 : e.getClientRects().length > 0;
		}(t) || typeof IntersectionObserver > "u") return c(t, r);
		if (e.has(t)) return Promise.resolve(e.get(t)?.instance || null);
		if (n.has(t)) return q.log("Mount deferred (already waiting visibility).", { target: $(t) }), Promise.resolve(null);
		let i = new IntersectionObserver((e) => {
			e.some((e) => e.target === t && e.isIntersecting) && (i.disconnect(), n.delete(t), q.log("Visibility reached, proceeding mount.", { target: $(t) }), c(t, {
				...r,
				autoVisible: !1
			}));
		}, { threshold: .01 });
		return i.observe(t), n.set(t, () => {
			i.disconnect();
		}), q.log("Mount deferred until visible.", { target: $(t) }), Promise.resolve(null);
	};
	return {
		mount: c,
		unmount: s,
		update: async (t, n) => {
			let r = e.get(t);
			if (!r) return c(t, {
				...Y(t),
				...n,
				mode: n.mode || "server-rendered"
			});
			r.options = {
				...r.options,
				...n
			};
			let i = n.payload?.theme || r.options.payload?.theme || id(t, r.form)?.theme, a = ce(t, i, r.form);
			return r.validator && (r.validator.config.fieldContainerErrorClass = a.fieldLayoutError || [], r.validator.config.inputErrorClass = a.fieldControlError || [], r.validator.config.messagesClass = a.fieldErrors || [], r.validator.config.messageClass = a.fieldError || []), Object.keys(a).length && C(t, "formie:theme:applied", {
				hasClasses: !0,
				reason: "update"
			}), r.instance;
		},
		getInstance: (t) => e.get(t)?.instance || null,
		refreshForCache: async (t) => {
			{
				let e = "refreshForCache";
				nu.has(e) || (nu.add(e), q.warn("Global `Formie.refreshForCache()` has been deprecated. Use built-in static-cache token refresh handling instead."));
			}
			let n = null;
			if (!(n = typeof t == "string" ? document.getElementById(t) || document.querySelector(`[data-formie-form-id="${t}"]`) : t)) {
				q.warn("refreshForCache target not found.", { targetOrId: t });
				return;
			}
			let r = e.get(n), i = ou(n), a = r?.options || Y(n);
			if (!i) {
				q.warn("refreshForCache found no form element for target.", { target: $(n) });
				return;
			}
			let o = a.formHandle || n.dataset.formieHandle || i.dataset.formieHandle;
			o ? await ld(n, a, i, o) : q.warn("refreshForCache found no form handle for target.", { target: $(n) });
		},
		registerModule: (e, n) => t.register(e, n),
		unregisterModule: (e) => {
			t.unregister(e);
		},
		getRegisteredModules: () => t.getAll(),
		scan: async (e) => {
			let t = e || document, n = Array.from(t.querySelectorAll(K));
			q.log("Scan started.", {
				scope: t === document ? "document" : t,
				targetCount: n.length
			});
			let r = (await Promise.all(n.map((e) => {
				let t = Y(e);
				return l(e, t);
			}))).filter((e) => !!e);
			return q.log("Scan finished.", {
				mountedCount: r.length,
				deferredCount: n.length - r.length
			}), r;
		},
		observe: (t) => {
			if (typeof MutationObserver > "u") return () => {};
			let r = t || document;
			q.log("Observer started.", { scope: r === document ? "document" : r });
			let i = new MutationObserver((t) => {
				t.forEach((t) => {
					t.addedNodes.forEach((e) => {
						e instanceof Element && (e.matches(K) && (q.log("Observer detected new root.", { target: $(e) }), l(e, Y(e))), e.querySelectorAll(K).forEach((e) => {
							q.log("Observer detected new nested root.", { target: $(e) }), l(e, Y(e));
						}));
					}), t.removedNodes.forEach((t) => {
						t instanceof Element && (e.has(t) && (q.log("Observer detected removed root.", { target: $(t) }), s(t)), t.querySelectorAll(K).forEach((t) => {
							e.has(t) && (q.log("Observer detected removed nested root.", { target: $(t) }), s(t));
						}));
					});
				});
			});
			return i.observe(r, {
				childList: !0,
				subtree: !0
			}), () => {
				i.disconnect(), q.log("Observer stopped."), n.forEach((e, t) => {
					(function(e, t) {
						return t === document ? !0 : t instanceof Element ? t === e || t.contains(e) : !0;
					})(t, r) && (e(), n.delete(t));
				});
				let t = [];
				r instanceof Element && r.matches(K) && t.push(r), r.querySelectorAll(K).forEach((e) => {
					t.push(e);
				}), t.forEach((t) => {
					e.has(t) && s(t);
				});
			};
		}
	};
}
// src/js/core/hydrate-modules.ts
var dd = O("general", "module-hydrator");
async function ef(e) {
	let t = e.root, n = e.form ?? (t instanceof HTMLFormElement ? t : t.closest("form") ?? t.querySelector("form")), r = e.surface ?? "cp-edit", i = e.modules ?? {
		contractVersion: 2,
		surface: r,
		entries: []
	}, a = e.registry ?? new H(), o = new rs(), s = await nc(i, {
		registry: a,
		setupContext: {
			formId: n?.id || t.id || "formie-modules",
			root: t,
			form: n,
			target: t,
			scope: "form",
			surface: r,
			state: {},
			options: {},
			on: (e, t) => o.on(e, t),
			emit: async (e, n) => {
				t.dispatchEvent(new CustomEvent(e, {
					detail: n,
					bubbles: !0
				})), await o.emit(e, n);
			}
		},
		matchContext: {
			root: t,
			form: n,
			surface: r
		}
	});
	return dd.log("Hydrated module manifest.", {
		moduleCount: i.entries.length,
		instanceCount: s.instances.length,
		surface: r
	}), {
		get instances() {
			return s.instances;
		},
		get failures() {
			return s.failures;
		},
		prepare: async (e) => {
			if (!n) throw Error("Browser modules require a mounted form element.");
			s.assertReady(), s.instances.forEach((e) => e.assertReady?.());
			let t, r = {
				form: n,
				action: e === "back" || e === "save" ? e : "submit",
				formData: new FormData(n),
				abort: (e) => {
					t = e || "A form feature could not complete.";
				},
				isAborted: () => !!t,
				abortReason: () => t
			}, i = {
				core: 0,
				field: 0,
				address: 0,
				captcha: 1,
				payment: 2
			};
			for (let e of [...s.instances].sort((e, t) => i[e.kind ?? "core"] - i[t.kind ?? "core"])) if (await e.beforeSubmit?.(r), t) throw Error(t);
			return Object.fromEntries(Array.from(n.querySelectorAll("input[type=\"hidden\"][name]")).map((e) => [e.name, e.value]));
		},
		result: async (e) => {
			if (!n) return;
			let t = {
				form: n,
				action: e.action ?? "submit",
				formData: new FormData(n)
			};
			await o.emit("formie:submit:result", e);
			for (let n of s.instances) await n.afterSubmit?.(t, e);
			n.dispatchEvent(new CustomEvent("formie:submit:result", {
				detail: e,
				bubbles: !0
			}));
		},
		update: (e) => s.updateManifest(e),
		assertReady: () => {
			s.assertReady(), s.instances.forEach((e) => e.assertReady?.());
		},
		destroy: async () => {
			await s.destroy(), o.clear();
		},
		on: (e, t) => o.on(e, t),
		emit: async (e, t) => {
			await o.emit(e, t);
		},
		registerModule: (e, t = {}) => a.register(e, t),
		unregisterModule: (e) => {
			a.unregister(e);
		},
		getRegisteredModules: () => a.getAll()
	};
}
// src/js/core/formie.ts
function tf(e) {
	return e instanceof Element;
}
function nf(e) {
	return e.ok;
}
function rf(e) {
	return typeof e == "string" ? Array.from(document.querySelectorAll(e)) : tf(e) ? [e] : function(e) {
		let t = /* @__PURE__ */ new Set(), n = [];
		for (let r of e) tf(r) && !t.has(r) && (t.add(r), n.push(r));
		return n;
	}(e);
}
async function af(e) {
	let t = rf(e);
	return t.length > 0 || typeof e != "string" ? t : (await (document.readyState === "loading" ? new Promise((e) => {
		document.addEventListener("DOMContentLoaded", () => e(), { once: !0 });
	}) : Promise.resolve()), rf(e));
}
async function of(e, t, n, r) {
	let i = [], a = function(e) {
		let { element: t, observe: n, allowEmpty: r, client: i, onReady: a, onResult: o, onSuccess: s, onError: c, onEvent: l, ...u } = e;
		return {
			mode: "server-rendered",
			...u
		};
	}(e);
	for (let o of r) {
		let r = n.get(o);
		if (r) {
			i.push(r.instance);
			continue;
		}
		let s = await t.mount(o, a), c = [];
		if (e.onReady?.(s), c.push(s.on("formie:submit:result", (t) => {
			e.onResult?.(t, s), nf(t) ? e.onSuccess?.(t, s) : e.onError?.(t, s);
		})), e.onEvent) for (let t of u) c.push(s.on(t, (n) => {
			e.onEvent?.({
				name: t,
				payload: n
			}, s);
		}));
		n.set(o, {
			instance: s,
			unsubs: c
		}), i.push(s);
	}
	return i;
}
async function sf(e) {
	var t, n;
	let r = e.client ?? ud(), i = /* @__PURE__ */ new Map(), a = await af(e.element);
	if (a.length === 0 && !e.allowEmpty) throw Error(`Formie could not find any elements for ${typeof (t = e.element) == "string" ? `selector "${t}"` : tf(t) ? `element "${t.tagName.toLowerCase()}"` : "provided element collection"}.`);
	await of(e, r, i, a);
	let o = e.observe ? r.observe(typeof (n = e.element) == "string" ? document : tf(n) ? n.getRootNode() : document) : null;
	return {
		client: r,
		get instances() {
			return Array.from(i.values()).map(({ instance: e }) => e);
		},
		get(e) {
			let t = typeof e == "string" ? document.querySelector(e) : e;
			return t ? i.get(t)?.instance ?? r.getInstance(t) : null;
		},
		async rescan() {
			let t = rf(e.element);
			return t.length === 0 ? Array.from(i.values()).map(({ instance: e }) => e) : of(e, r, i, t);
		},
		async destroy() {
			o?.();
			let e = Array.from(i.entries());
			for (let [t, n] of e) n.unsubs.forEach((e) => e()), await r.unmount(t), i.delete(t);
		}
	};
}
// src/js/core/craft-forms.ts
var cf = "form[data-formie-craft-form]:not([data-formie-init=\"false\"])", lf = /* @__PURE__ */ new WeakMap();
function uf(e) {
	let t = lf.get(e);
	if (t) return t;
	let n = JSON.parse(e.dataset.formieThemeClasses || "{}"), r = ce(e, n), i = e.getAttribute("novalidate"), a = new il(e, {
		live: e.dataset.formieValidationOnFocus === "true",
		errorAriaLive: P(e),
		fieldContainerErrorClass: r.fieldLayoutError || [],
		inputErrorClass: r.fieldControlError || [],
		messagesClass: r.fieldErrors || [],
		messageClass: r.fieldError || []
	}), o = (t) => {
		let n = t.submitter;
		t.defaultPrevented || i !== null || e.dataset.formieValidationOnSubmit === "false" || n?.hasAttribute("formnovalidate") || a.submit().length && (t.preventDefault(), F(e));
	}, s = (t) => {
		queueMicrotask(() => {
			!t.defaultPrevented && lf.has(e) && a.resetLiveState();
		});
	};
	e.addEventListener("submit", o), e.addEventListener("reset", s);
	let c = {
		validator: a,
		owners: /* @__PURE__ */ new Set(),
		destroy: () => {
			e.removeEventListener("submit", o), e.removeEventListener("reset", s), a.removeEventListeners(), a.resetLiveState(), i === null ? e.removeAttribute("novalidate") : e.setAttribute("novalidate", i), lf.delete(e);
		}
	};
	return lf.set(e, c), e.dispatchEvent(new CustomEvent("formie:validator:ready", {
		bubbles: !0,
		detail: {
			validator: a,
			addValidator: a.addValidator.bind(a),
			removeValidator: a.removeValidator.bind(a)
		}
	})), c;
}
function df({ root: e = document, observe: t = !1 } = {}) {
	let n = Symbol("craftForms"), r = /* @__PURE__ */ new Map(), i = !1, a = (e, t) => {
		t.owners.delete(n), t.owners.size || t.destroy(), r.delete(e);
	}, o = () => {
		if (i) return;
		let t = new Set(e.querySelectorAll(cf));
		e instanceof HTMLFormElement && e.matches(cf) && t.add(e);
		for (let [e, n] of r) t.has(e) || a(e, n);
		for (let e of t) if (!r.has(e)) try {
			let t = uf(e);
			t.owners.add(n), r.set(e, t);
		} catch (e) {
			console.warn("Formie could not initialize Craft form validation.", e);
		}
	};
	o();
	let s = t ? new MutationObserver(o) : null;
	return s?.observe(e, {
		childList: !0,
		subtree: !0,
		attributes: !0,
		attributeFilter: ["data-formie-craft-form", "data-formie-init"]
	}), {
		get: (e) => r.get(e)?.validator || null,
		rescan: o,
		destroy: () => {
			i = !0, s?.disconnect();
			for (let [e, t] of r) a(e, t);
		}
	};
}
// src/js/core/client-rendered-modules.ts
var ep = {
	conditions: {
		kind: "core",
		reason: "Core evaluates structured conditions and the adapter renders visibility."
	},
	repeater: {
		kind: "field",
		reason: "The adapter owns row markup and core owns row values."
	},
	signature: {
		kind: "field",
		reason: "The adapter owns its signature control and cleanup."
	},
	"file-upload": {
		kind: "field",
		reason: "The shared transport stages selected files and submits attachment capabilities."
	},
	"checkbox-radio": {
		kind: "field",
		reason: "Framework controls own checked state."
	},
	"text-limit": {
		kind: "field",
		reason: "Core checks the limits and adapters show the counter."
	},
	calculations: {
		kind: "field",
		reason: "Core works out calculated answers from the form values."
	},
	table: {
		kind: "field",
		reason: "The adapter owns table rows and core owns row values."
	}
};
async function tp(e, t, n = is) {
	for (let [e, t] of Object.entries(ep)) {
		let r = `formie:${e}`;
		n.get(r) || n.register({
			moduleId: r,
			version: 2,
			surfaces: ["client-rendered"],
			kind: t.kind,
			match: () => !0,
			setup: async (e) => (await e.emit("formie:browser:module:delegated", {
				moduleId: r,
				reason: t.reason,
				target: e.target
			}), { destroy: () => void 0 })
		});
	}
	let r = e instanceof HTMLFormElement ? e : e.querySelector("form"), i = () => {
		if (!r) return;
		let e = t.getState();
		a(r, t.getBrowserRequestOptions()), r.action = e.definition.submission.endpoint, e.session.tokens.csrf && r.setAttribute("data-formie-csrf-param", e.session.tokens.csrf.name);
		let n = e.session.tokens, i = e.session.continuation ?? {}, o = Object.fromEntries(Object.entries({
			renderId: n.render,
			uploadCreateToken: n.uploadCreate,
			draftContext: i.draftContext,
			draftContextToken: i.draftContextToken
		}).filter((e) => typeof e[1] == "string" && e[1] !== ""));
		for (let [t, n] of Object.entries({
			handle: e.definition.handle,
			...o,
			...e.session.tokens.csrf ? { [e.session.tokens.csrf.name]: e.session.tokens.csrf.value } : {}
		})) {
			let e = r.querySelector(`input[type="hidden"][name="${CSS.escape(t)}"]`);
			e || (e = document.createElement("input"), e.type = "hidden", e.name = t, r.append(e)), e.value = n;
		}
	};
	i();
	let o = t.subscribe(i), s = {
		read: (e) => l(t.getState(), e),
		subscribe: (e) => t.subscribe(() => e())
	}, c = [e, r].filter((e) => !!e);
	c.forEach((e) => y(e, s));
	let u = await ef({
		root: e,
		modules: t.getState().definition.modules,
		surface: "client-rendered",
		registry: n
	});
	t.setBrowserModuleGuard(u.assertReady), t.setBrowserModulePreparation(u.prepare);
	let d = t.on("formie:submit:result", (e) => {
		let n = e, i = n.completion;
		n.success && i && (i.behavior === "redirect" && typeof i.url == "string" ? i.target === "new-tab" ? window.open(i.url, "_blank", "noopener,noreferrer") : window.location.assign(i.url) : i.behavior === "reload" ? window.location.reload() : i.behavior === "reset" && t.reset()), u.result({
			ok: n.success,
			outcome: n.outcome,
			version: n.version,
			submissionUid: n.submissionUid,
			errors: n.errors,
			session: n.session,
			completion: n.completion,
			meta: n
		}).then(() => {
			let e = typeof n.payment?.action?.event == "string" ? n.payment.action.event : "";
			r && e && r.dispatchEvent(new CustomEvent(e, {
				bubbles: !0,
				detail: { data: n.payment?.action?.payload }
			}));
			let t = n.payment?.action?.type === "redirect" && typeof n.payment.action.url == "string" ? n.payment.action.url : null, i = !n.success && !e.startsWith("formie:payment:") ? t ?? n.redirect?.url ?? null : null;
			i && (n.redirect?.target === "new-tab" ? window.open(i, "_blank", "noopener,noreferrer") : window.location.assign(i));
		});
	});
	return {
		...u,
		get instances() {
			return u.instances;
		},
		get failures() {
			return u.failures;
		},
		destroy: async () => {
			d(), o(), c.forEach((e) => y(e, null)), await u.destroy();
		}
	};
}
export { u as FORMIE_HTML_EVENT_NAMES, il as FormieValidator, an as LEGACY_FORMIE_DOM_EVENT_BRIDGES, on as LEGACY_FORMIE_VALIDATOR_EVENT_BRIDGES, H as ModuleRegistry, cn as bindLegacyDomEventCompatibility, un as bindLegacyValidatorCompatibility, dt as buildFieldValueRegistry, is as clientRenderedModuleRegistry, df as craftForms, O as createDebug, ud as createFormieClient, et as debugLog, tt as debugWarn, ct as defineAddressModule, st as defineCaptchaModule, ot as definePassiveCaptchaModule, S as definePaymentModule, rn as fieldKeyToInputName, sf as formie, n as getFieldModuleEventName, at as getFormieTranslations, t as getGlobalModuleLifecycleEventName, e as getScopedModuleLifecycleEventName, ef as hydrateFormieModules, tn as inputNameToFieldKey, de as isFormieDebugEnabled, rt as mergeFormieTranslations, tp as mountClientRenderedModules, nn as normalizeFieldKey, r as normalizeFormieEventName, lt as parseFieldReference, en as resolveFieldReferenceFromFormData, ut as resolveFieldReferenceLive, sn as resolveLegacyCompatibilityOptions, D as setFormieDebugEnabled, it as setFormieTranslations, M as t, o as toDomEventName, j as translate };
