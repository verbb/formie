import { a as _, d as i, t as e, u } from "./event-names-so_z5rHR.js";
import { t } from "./debug-y7L6bG3V.js";
import { a, i as o, t as s } from "./theme-classes-DrNuVxfN.js";
import { n as c, t as l } from "./submit-lock-BMTGn0ZJ.js";
import { n as T, t as ee } from "./async-ZA9f-l6r.js";
import { i as d, n as f, r as p } from "./field-references.resolver-Hs0Txy2V.js";
import { r as te, t as ne } from "./field-references.keys-D1Woonva.js";
import { i as m } from "./i18n-_3K79jcM.js";
// src/js/core/dom-events.ts
var h = /* @__PURE__ */ new WeakMap(), g = /* @__PURE__ */ new Set([...e, "formie:state:reset"]);
function n(e, t, n) {
	let r = new Set(t ? [e, t] : [e]);
	return r.forEach((e) => h.set(e, n)), () => {
		r.forEach((e) => {
			h.get(e) === n && h.delete(e);
		});
	};
}
function v(e, t) {
	let n = h.get(e);
	return n ? Object.assign(t, { instance: n }) : t;
}
function y(e, t, n) {
	(g.has(t) || t.startsWith("formie:stage:")) && (n ??= h.has(e) ? {} : n) && typeof n == "object" && !Array.isArray(n) && (n = v(e, n)), e.dispatchEvent(new CustomEvent(i(t), {
		bubbles: !0,
		detail: n
	}));
}
// src/js/core/page-client-event.ts
var b = t("general", "page-client-event"), x = "data-formie-client-event", S = "data-formie-pending-client-events";
function C(e) {
	return Array.isArray(e) ? e.map((e) => {
		if (!e || typeof e != "object") return null;
		let t = typeof e.event == "string" ? e.event.trim() : "", n = e.payload && typeof e.payload == "object" ? e.payload : null;
		return !t || !n ? null : {
			event: t,
			payload: n
		};
	}).filter((e) => e !== null) : [];
}
function w(e, t) {
	if (!t.length) return;
	let n = window;
	n.dataLayer = n.dataLayer || [], t.forEach((t) => {
		n.dataLayer.push(t.payload), y(e, "formie:client-event", {
			event: t.event,
			payload: t.payload
		});
	}), b.log("Dispatched resolved client events.", {
		count: t.length,
		events: t.map((e) => e.event)
	});
}
function r(e) {
	let t = e.getAttribute(S);
	if (t?.trim()) try {
		let n = C(JSON.parse(t));
		n.length && w(e, n);
	} catch {
		b.warn("Invalid pending client events JSON on form element.");
	} finally {
		e.removeAttribute(S);
	}
}
function E(e, t) {
	if (t !== "submit") return;
	let n = e.querySelector("input[name=\"pageId\"]")?.value?.trim() || e.querySelector("[data-formie-page]:not([data-formie-page-hidden])")?.getAttribute("data-formie-page-id")?.trim() || e.querySelector("[data-formie-page]")?.getAttribute("data-formie-page-id")?.trim() || null;
	if (!n) {
		b.log("No submitted page id; skipping client event.");
		return;
	}
	let r = e.querySelector(`[data-formie-page][data-formie-page-id="${typeof window < "u" && window.CSS?.escape ? window.CSS.escape(n) : n.replace(/\\/g, "\\\\").replace(/"/g, "\\\"")}"]`);
	if (!r) {
		b.log("No page section for id; skipping client event.", { pageId: n });
		return;
	}
	let i = r.getAttribute(x);
	if (i === null) return;
	let a = function(e) {
		if (!e?.trim()) return null;
		try {
			let t = JSON.parse(e);
			return t && typeof t == "object" ? t : null;
		} catch {
			return b.warn("Invalid data-formie-client-event JSON.", { rawPreview: e.slice(0, 80) }), null;
		}
	}(i);
	if (!a || !Array.isArray(a.fields)) return;
	let o = function(e) {
		let t = {};
		return e.forEach((e) => {
			let n = typeof e.label == "string" ? e.label.trim() : "";
			n && (t[n] = typeof e.value == "string" ? e.value : "");
		}), t;
	}(a.fields);
	w(e, [{
		event: typeof o.event == "string" && o.event !== "" ? o.event : "formPageSubmission",
		payload: o
	}]);
}
function D(e) {
	let t = /* @__PURE__ */ new Set();
	e.querySelectorAll("[data-formie-page]").forEach((e) => {
		let n = e.getAttribute("data-formie-page-id");
		n && e.querySelector("[data-formie-field-has-error]") && t.add(n);
	}), e.querySelectorAll("[data-formie-tab]").forEach((e) => {
		let n = e.getAttribute("data-formie-page-id");
		{
			let r = !!n && t.has(n);
			a(e, e, "tabError", r), r ? e.setAttribute("data-formie-tab-error", "true") : e.removeAttribute("data-formie-tab-error");
		}
	});
}
// src/js/utils/form-started-at.ts
var re = "formie:formStartedAt:";
function ie(e) {
	let t = e.querySelector("input[name=\"formStartedAt\"]");
	if (!t) return;
	let n = e.querySelector("input[name=\"renderId\"]")?.value?.trim() ?? "", r = n ? `${re}${n}` : null, i = ["submissionUid", "progressId"].some((t) => e.querySelector(`input[name="${t}"]`)?.value.trim()), a = t.value || (i && r ? sessionStorage.getItem(r) : null);
	a ||= String(Date.now()), r && sessionStorage.setItem(r, a), t.value = a;
}
function ae(e) {
	let t = e.querySelector("input[name=\"formStartedAt\"]");
	if (!t) return;
	let n = e.querySelector("input[name=\"formSubmittedAt\"]");
	n || (n = document.createElement("input"), n.type = "hidden", n.name = "formSubmittedAt", t.after(n)), n.value = String(Date.now());
}
// src/js/validation/scope.ts
function oe(e) {
	return Array.from(e.querySelectorAll("[data-formie-page]"));
}
function se(e) {
	let t = oe(e);
	if (!t.length) return {
		scope: e,
		final: !0
	};
	let n = t.find((e) => !e.hasAttribute("data-formie-page-hidden")) || t[t.length - 1];
	return {
		scope: n,
		final: n === t[t.length - 1]
	};
}
// src/js/validation/submit-readiness.ts
var O = "data-formie-submit-validation-disabled", k = "data-formie-preserve-disabled", ce = "data-formie-submit-ready";
function le(e) {
	let t = e.dataset.formieDisableSubmitUntilValid?.trim().toLowerCase();
	return t === "" || t === "true" || t === "1";
}
function A(e, t) {
	if (!le(e) || e.getAttribute("data-formie-loading") === "true") return;
	let { scope: n, final: r } = se(e), i = t.isValid(n, {
		includeHiddenPages: r,
		renderErrors: !1
	});
	e.setAttribute(ce, i ? "true" : "false"), function(e) {
		return Array.from(e.querySelectorAll("button[data-formie-action=\"submit\"]")).filter((e) => e instanceof HTMLButtonElement);
	}(e).forEach((e) => {
		if (!e.hasAttribute("data-formie-conditionally-hidden") && !e.closest("[data-formie-conditionally-hidden]")) {
			if (i) {
				if (!e.hasAttribute(O)) return;
				e.hasAttribute(k) ? (e.disabled = !0, e.removeAttribute(k)) : e.disabled = !1, e.removeAttribute(O);
			} else e.hasAttribute(O) || (e.disabled && e.setAttribute(k, "true"), e.setAttribute(O, "true")), e.disabled ||= !0;
		}
	});
}
function ue(e, t, n) {
	if (!le(e)) return () => {};
	let r = !1, i = () => {
		r || (r = !0, queueMicrotask(() => {
			r = !1, A(e, t);
		}));
	};
	i();
	let a = () => {
		i();
	};
	e.addEventListener("input", a, !0), e.addEventListener("change", a, !0);
	let o = () => {
		window.setTimeout(() => {
			i();
		}, 0);
	};
	e.addEventListener("reset", o);
	let s = () => {
		i();
	};
	n.addEventListener("formie:conditions:evaluated", s);
	let c = new MutationObserver((e) => {
		e.some((e) => {
			if (e.type === "attributes") {
				let t = e.attributeName || "";
				return t === "data-formie-page-hidden" || t === "data-formie-conditionally-hidden" || t === "data-formie-loading" || t === "disabled";
			}
			return e.type === "childList";
		}) && i();
	});
	return c.observe(e, {
		childList: !0,
		subtree: !0,
		attributes: !0,
		attributeFilter: [
			"data-formie-page-hidden",
			"data-formie-conditionally-hidden",
			"data-formie-loading",
			"disabled"
		]
	}), () => {
		e.removeEventListener("input", a, !0), e.removeEventListener("change", a, !0), e.removeEventListener("reset", o), n.removeEventListener("formie:conditions:evaluated", s), c.disconnect();
	};
}
// src/js/core/submit-result-state.ts
var de = "STALE_SUBMISSION_STATE", j = /* @__PURE__ */ new WeakMap(), M = /* @__PURE__ */ new WeakMap(), N = t("general", "submit-result");
function P(e, t, n) {
	let r = e.querySelector(`input[name="${t}"]`);
	r || (r = document.createElement("input"), r.type = "hidden", r.name = t, e.appendChild(r)), r.value = n;
}
function F(e, t) {
	e.setAttribute("data-formie-internal-navigation", t);
}
function I(e, t) {
	e.querySelector(`input[name="${t}"]`)?.remove();
}
function L(e) {
	return Array.from(e.querySelectorAll("[data-formie-page]"));
}
function R(e, t) {
	return t.completion ? String(t.completion.behavior) : (e.dataset.formieCompletionBehavior || e.dataset.formieSubmitAction || "").trim();
}
function z(e) {
	let t = e.dataset.formieHideFormAfterSubmit ?? e.dataset.formieSubmitActionFormHide;
	if (t === void 0) return !1;
	let n = t.trim().toLowerCase();
	return n === "true" || n === "1" || n === "";
}
function B(e, t) {
	e.toggleAttribute("data-formie-form-hidden", t), [
		"[data-formie-form-header]",
		"[data-formie-form-navigation]",
		"[data-formie-form-body]",
		"[data-formie-form-footer]"
	].forEach((n) => {
		e.querySelectorAll(n).forEach((e) => {
			let n = e;
			n.hidden = !!t;
		});
	});
}
function V(e) {
	let t = j.get(e);
	typeof t == "number" && (window.clearTimeout(t), j.delete(e));
}
function H(e) {
	let t = M.get(e);
	t !== void 0 && (e.innerHTML = t, M.delete(e));
}
function U(e) {
	return Array.from(e.querySelectorAll(l));
}
function et(e, t) {
	e.getAttribute("data-formie-loading") !== "true" && (e.setAttribute("data-formie-loading", "true"), U(e).forEach((e) => {
		"disabled" in e && (e.disabled ? e.setAttribute(c, "true") : e.removeAttribute(c), e.disabled = !0);
	}), t && (t.setAttribute("data-formie-loading", "true"), function(e, t) {
		if (!t) return;
		let n = (e.dataset.formieLoadingIndicator || "").trim();
		if (n) {
			if (t.setAttribute("data-formie-loading-indicator", n), n === "spinner") a(t, e, "loading", !0), H(t), t.removeAttribute("data-formie-loading-text");
			else if (n === "text") {
				let n = (e.dataset.formieLoadingIndicatorText || "").trim(), r = t.textContent?.trim() || "", i = n || r;
				t.setAttribute("data-formie-loading-text", i), function(e, t) {
					M.has(e) || M.set(e, e.innerHTML), e.textContent = t;
				}(t, i);
			} else H(t), t.removeAttribute("data-formie-loading-text");
		}
	}(e, t)));
}
function W(e) {
	e.removeAttribute("data-formie-loading"), U(e).forEach((t) => {
		"disabled" in t && (t.disabled = t.getAttribute(c) === "true"), H(t), t.removeAttribute(c), t.removeAttribute("data-formie-loading"), a(t, e, "loading", !1), t.removeAttribute("data-formie-loading-indicator"), t.removeAttribute("data-formie-loading-text");
	}), e.formieValidation && A(e, e.formieValidation);
}
function tt(e) {
	let t = e.dataset.formieScrollToTop?.trim().toLowerCase();
	t !== void 0 && [
		"",
		"true",
		"1"
	].includes(t) && e.scrollIntoView({
		behavior: "smooth",
		block: "start"
	});
}
function G(e, t) {
	let n = L(e), r = function(e) {
		return Array.from(e.querySelectorAll("[data-formie-tab]"));
	}(e), i = n.findIndex((e) => e.getAttribute("data-formie-page-id") === t);
	n.forEach((n) => {
		n.getAttribute("data-formie-page-id") === t ? (n.removeAttribute("data-formie-page-hidden"), o(n, e, "pageHidden")) : (n.setAttribute("data-formie-page-hidden", "true"), s(n, e, "pageHidden"));
	}), r.forEach((n, r) => {
		let c = n.getAttribute("data-formie-page-id") === t, l = i > -1 && r < i;
		a(n, e, "tabCurrent", c), a(n, e, "tabComplete", l);
		let T = n.querySelector("[data-formie-tab-link]");
		T && (a(T, e, "tabLinkCurrent", c), c ? o(T, e, "tabLinkInactive") : s(T, e, "tabLinkInactive")), c ? n.setAttribute("aria-current", "page") : n.removeAttribute("aria-current"), l ? n.setAttribute("data-formie-tab-complete", "true") : n.removeAttribute("data-formie-tab-complete");
	}), i > -1 && n.length > 0 && function(e, t) {
		let n = e.querySelector("[data-formie-progress-bar]"), r = e.querySelector("[data-formie-progress-value]");
		n && (n.style.width = `${t}%`, n.setAttribute("aria-valuenow", `${t}`), n.setAttribute("data-formie-progress-state", t <= 0 ? "start" : t >= 100 ? "end" : "middle"), r && (r.textContent = `${t}%`, r.setAttribute("data-formie-progress-value", `${t}`)));
	}(e, function(e, t, n) {
		return t < 0 || n < 1 ? 0 : (e.dataset.formieProgressCalculation === "page-position" ? "page-position" : "completion") == "page-position" ? Math.round((t + 1) / n * 100) : Math.round(t / n * 100);
	}(e, i, n.length)), P(e, "pageId", t), D(e), e.formieValidation && A(e, e.formieValidation);
}
function nt(e) {
	let t = e.getAttribute("action");
	t && e.setAttribute("action", function(e, t) {
		try {
			let n = new URL(e, window.location.href);
			return n.searchParams.delete(t), n.toString();
		} catch {
			return e;
		}
	}(t, "resumeToken"));
	try {
		let e = new URL(window.location.href);
		if (!e.searchParams.has("resumeToken")) return;
		e.searchParams.delete("resumeToken"), window.history.replaceState({}, document.title, `${e.pathname}${e.search}${e.hash}`);
	} catch {}
}
function K(e, t = {}) {
	let n = e.formieValidation, r = L(e)[0]?.getAttribute("data-formie-page-id");
	V(e), e.reset(), e.querySelectorAll("[data-formie-summary-token]").forEach((e) => {
		e instanceof HTMLInputElement ? e.remove() : e.removeAttribute("data-formie-summary-token");
	}), e.querySelectorAll("[data-formie-summary-blocks]").forEach((e) => e.replaceChildren()), e.querySelectorAll("[data-formie-file-upload-entry]").forEach((e) => e.remove()), e.querySelectorAll("[data-formie-file-summary], [data-formie-upload-manager-list]").forEach((e) => e.replaceChildren()), e.querySelectorAll("[data-formie-upload-manager-status]").forEach((e) => {
		e.value = "";
	}), t.preserveHiddenState || B(e, !1), I(e, "submissionId"), P(e, "expectedVersion", "0"), I(e, "submissionUid"), I(e, "progressId"), I(e, "pageId"), nt(e), function(e) {
		let t = e.querySelector("input[name=\"formStartedAt\"]");
		t && (t.value = String(Date.now()), ie(e));
	}(e), n?.resetLiveState(), r ? G(e, r) : D(e), y(e, _("reset"), void 0);
}
function rt(e, t, n) {
	if (N.log("Applying submit result state.", {
		ok: t.ok,
		action: n,
		code: t.code,
		hasRedirect: !!t.redirect?.url,
		hasSubmitData: Array.isArray(t.submitData) && t.submitData.length > 0
	}), t.code === de || t.meta?.resetState === !0) {
		K(e), N.log("Resetting state due to stale/reset marker.");
		return;
	}
	t.payment?.action?.type === "redirect" && t.payment.action.url && F(e, "payment-redirect");
	let r = function(e, t) {
		let n = t.submitData, r = /* @__PURE__ */ new Set(), i = !1;
		if (Array.isArray(n) && n.length > 0) {
			let t = n.filter((e) => typeof e == "object" && !!e && "event" in e && typeof e.event == "string");
			for (let n of t) {
				let t = u(n.event);
				r.add(t), N.log("Dispatching submitData event.", { eventName: t }), t.startsWith("formie:payment:") && (i = !0), e.dispatchEvent(new CustomEvent(t, {
					bubbles: !0,
					detail: { data: n.data }
				}));
			}
		}
		let a = t.payment?.action, o = a ? String(a.event || "") : "", s = a ? a.payload : void 0, c = u(o);
		return c && !r.has(c) && (c.startsWith("formie:payment:") && (i = !0), e.dispatchEvent(new CustomEvent(c, {
			bubbles: !0,
			detail: { data: s }
		})), N.log("Dispatching fallback payment action event.", { eventName: c })), { hasPaymentFollowUpEvent: i };
	}(e, t);
	if (!t.ok && t.redirect?.url && !r.hasPaymentFollowUpEvent) N.log("Applying redirect fallback for failed result.", {
		url: t.redirect.url,
		target: t.redirect.target
	}), V(e), t.redirect.target === "new-tab" ? window.open(t.redirect.url, "_blank", "noopener,noreferrer") : (F(e, "redirect"), window.location.href = t.redirect.url);
	else if (function(e, t) {
		if (t.meta?.resetSubmissionIdentity === !0) {
			I(e, "submissionId"), I(e, "submissionUid"), I(e, "progressId"), P(e, "expectedVersion", "0"), nt(e);
			return;
		}
		let n = t.meta?.session?.version ?? t.meta?.version;
		typeof n == "number" && P(e, "expectedVersion", String(n));
		let r = t.meta?.submissionUid;
		typeof r == "string" && r.trim() !== "" && P(e, "submissionUid", r);
		let i = (t.meta?.session)?.continuation?.progressId;
		typeof i == "string" && i.trim() !== "" ? P(e, "progressId", i) : I(e, "progressId");
	}(e, t), !t.ok) N.log("Non-redirect failure; keeping current form state."), V(e);
	else if (Array.isArray(t.clientEvents) && t.clientEvents.length > 0 ? w(e, t.clientEvents) : E(e, n), t.nextPage?.id) V(e), e.formieValidation?.resetLiveState(), G(e, t.nextPage.id), tt(e), y(e, "formie:page:navigate:after", { pageId: t.nextPage.id }), N.log("Advanced to next page.", { nextPageId: t.nextPage.id });
	else if (n === "save") V(e), function(e, t) {
		let n = t.meta?.resumeUrl;
		if (typeof n != "string" || n.trim() === "") return;
		let r = n.trim();
		if (function(e) {
			try {
				return new URL(e, window.location.href).origin === window.location.origin;
			} catch {
				return !1;
			}
		}(r)) {
			e.getAttribute("action") && e.setAttribute("action", r);
			try {
				let e = new URL(r, window.location.href);
				window.history.replaceState({}, document.title, `${e.pathname}${e.search}${e.hash}`);
			} catch {}
		}
	}(e, t), N.log("Applied save/resume token state.");
	else if (t.completion && n === "submit" && !t.redirect?.url) {
		let n = R(e, t), r = n === "message" && z(e);
		if (n === "reload") {
			V(e), F(e, "reload"), window.location.reload();
			return;
		}
		if (n === "reset") {
			K(e);
			return;
		}
		V(e), K(e, { preserveHiddenState: r });
	} else if (n === "submit" && t.redirect?.url && t.redirect.target === "new-tab") {
		let n = R(e, t) === "message" && z(e);
		V(e), K(e, { preserveHiddenState: n });
	} else V(e);
}
var it = {
	bpoint: ["bpointToken"],
	stripe: ["stripePaymentIntentId"],
	paypal: ["paypalOrderId", "paypalAuthId"],
	payway: ["paywayTokenId"],
	opayo: ["opayoTokenId"],
	eway: ["ewayTokenData"],
	"global-payments": ["globalPaymentsTokenId"],
	"go-cardless": ["goCardlessRedirectId"],
	mollie: ["molliePaymentId"],
	moneris: ["monerisTokenId"],
	paddle: ["paddleTransactionId"],
	square: ["squarePaymentId"]
};
function at(e, t) {
	let n = function(e, t) {
		let n = function(e) {
			return `fields[${e.replace("{field:", "").replace("{", "").replace("}", "").replace("]", "").split("[").join("][")}]`;
		}(t), r = Array.from(e.querySelectorAll(`[name="${n}"]`)), i = Array.from(e.querySelectorAll(`[name="${n}[]"]`));
		return (i.length ? i : r).filter((e) => e instanceof HTMLElement);
	}(e, t);
	for (let e of n) {
		let t = e.closest("[data-formie-field-handle]")?.querySelector("[data-formie-field-label]")?.childNodes[0]?.textContent?.trim();
		if (t) return t;
	}
	return "";
}
function q(e) {
	let t = e.replace(/[^\d.,-]/g, ""), n = t.includes(","), r = t.includes(".");
	if (n && r) t = t.lastIndexOf(",") > t.lastIndexOf(".") ? t.replace(/\./g, "").replace(",", ".") : t.replace(/,/g, "");
	else if (n && !r) {
		let e = t.split(",");
		t = e.length === 2 && e[1].length === 3 && /^\d+$/.test(e[0]) && /^\d+$/.test(e[1]) ? e[0] + e[1] : t.replace(",", ".");
	} else t = t.replace(/,/g, "");
	return parseFloat(t);
}
// src/js/utils/client-values.ts
var J = /* @__PURE__ */ new WeakMap();
function ot(e, t) {
	t ? J.set(e, t) : J.delete(e);
}
function st(...e) {
	for (let t of e) {
		let e = t ? J.get(t) : void 0;
		if (e) return e;
	}
	return null;
}
// src/js/modules/payments/utils.ts
function Y(e) {
	return !e.closest("[data-formie-conditionally-hidden]") && !e.closest("[data-formie-row-hidden]") && !e.closest("[data-formie-page-hidden]") && !e.closest("[hidden]");
}
function X(e, t) {
	let n = t.replace(/"/g, "\\\"");
	return e.querySelector(`input[name$="[${n}]"]`) || e.querySelector(`input[name$="${n}"]`);
}
function Z(e, t, n) {
	let r = t.find((t) => {
		let r = function(e, t, n) {
			return (e ? X(e, n) : null) ?? X(t, n);
		}(n, e, t);
		return !r || String(r.value || "").trim() === "";
	});
	return {
		ok: !r,
		missingSuffix: r
	};
}
async function Q(e, t, n, r) {
	let i = Z(e, t, r);
	if (i.ok) return i;
	let a = Date.now() + Math.max(n, 0);
	for (; Date.now() < a;) {
		await T(120);
		let n = Z(e, t, r);
		if (n.ok) return n;
	}
	return Z(e, t, r);
}
// src/js/modules/payments/host.ts
var ct = /* @__PURE__ */ new Set([
	"handle",
	"requiredInputSuffixes",
	"waitForValueMs",
	"errorMessage"
]), lt = "[data-payment-success]", ut = "[data-payment-error]";
function dt(e, t, n) {
	return e.addEventListener(t, n), () => {
		e.removeEventListener(t, n);
	};
}
// src/js/modules/payments/factories.ts
var $ = t("payments"), 
// src/js/modules/payments/api.ts
en = function(e) {
	let t = e.defaultRequiredInputSuffixes ?? it[e.moduleId.split(":")[1]] ?? [];
	return {
		moduleId: e.moduleId,
		version: 2,
		surfaces: ["server-rendered", "client-rendered"],
		kind: "payment",
		match: (e) => !!(e.target.querySelector("[data-formie-field-type=\"payment\"]") || e.target.closest("[data-formie-field-type=\"payment\"]") || e.target.getAttribute?.("data-formie-field-type") === "payment"),
		setup: async (n) => {
			let r = n.target, i = r.__formiePaymentModuleRegistry || {};
			r.__formiePaymentModuleRegistry = i;
			let a = n.entryKey ?? e.moduleId, o = i[a];
			if (o?.destroy) {
				$.warn("Found stale payment module instance; destroying previous.", { moduleId: e.moduleId });
				try {
					await o.destroy();
				} catch {}
			}
			let c = function(e, t, n) {
				let r = t || {}, i = Object.entries(r).reduce((e, [t, n]) => (ct.has(t) || (e[t] = n), e), {}), a = Array.isArray(r.requiredInputSuffixes) ? r.requiredInputSuffixes.map(String).filter(Boolean) : n.defaultRequiredInputSuffixes || [], o = Number(r.waitForValueMs ?? n.defaultWaitForValueMs ?? 2500), s = typeof r.errorMessage == "string" && r.errorMessage.trim() !== "" ? r.errorMessage.trim() : "Payment authorization is incomplete.";
				return {
					handle: (typeof r.handle == "string" && r.handle.trim() !== "" ? r.handle.trim() : "") || e,
					transport: {
						requiredInputSuffixes: a,
						waitForValueMs: Number.isFinite(o) ? o : 2500,
						errorMessage: s
					},
					provider: i
				};
			}(e.moduleId.split(":")[1], n.options || {}, { defaultRequiredInputSuffixes: t }), l = function(e, t) {
				let n = e.target, r = e.form, i = e.root, a = r || i, o = t.transport.requiredInputSuffixes, c = () => p(r || i), l = st(r, i), T = (e) => {
					let t = f(e, c());
					if (t.found || !l) return t;
					let n = d(e);
					return !n.isValid || !n.key ? t : l.read(n.selector ? `${n.key}.${n.selector.replace(/:/g, ".")}` : n.key);
				}, h = (e) => {
					let t = T(e).value;
					return Array.isArray(t) ? t[0] || "" : String(t || "");
				}, g = (e) => {
					let t = T(e);
					return t.found ? String((Array.isArray(t.value) ? t.value[0] : t.value) || "") : null;
				};
				return {
					root: i,
					form: r,
					field: n,
					updateInputs: (e, t) => {
						let r = Array.isArray(e) ? e : [e];
						for (let e of r) {
							let r = X(n, e) ?? n.querySelector(`input[name*="${e}"]`) ?? X(a, e);
							r && (r.value = t);
						}
					},
					addError: (e) => {
						let t = n.querySelector("[data-formie-field-type] > div, [data-field-type] > div") || n, a = t.querySelector(ut);
						a && a.remove();
						let o = document.createElement("div");
						o.setAttribute("data-payment-error", ""), o.textContent = e, s(o, r || i, "fieldError"), t.appendChild(o);
					},
					removeError: () => {
						n.querySelector(ut)?.remove();
					},
					addSuccess: (e) => {
						let t = n.querySelector("[data-formie-field-type] > div, [data-field-type] > div") || n, a = t.querySelector(lt);
						a && a.remove();
						let o = document.createElement("div");
						o.setAttribute("data-payment-success", ""), o.textContent = e, s(o, r || i, "successMessage"), t.appendChild(o);
					},
					removeSuccess: () => {
						n.querySelector(lt)?.remove();
					},
					hasToken: () => Z(a, o, n).ok,
					waitForToken: (e = t.transport.waitForValueMs) => Q(a, o, e, n).then((e) => e.ok),
					getFieldValue: (e, t = "string") => {
						let n = h(e);
						return t === "float" || t === "int" || t === "number" ? q(n) : n;
					},
					resolveAmount: (e) => {
						let t = r || i, n = String(e.type || "").toLowerCase(), a = n === "dynamic" && typeof e.variable == "string" && e.variable.trim() !== "", o = e.value ?? (a ? e.variable : e.fixed), s = String(o ?? "").trim(), c = n === "dynamic" && s !== "" ? g(s) : null, l = c === null ? typeof o == "number" ? o : q(s) : NaN;
						if (Number.isFinite(l) && l > 0) return {
							ok: !0,
							value: l
						};
						if (s !== "") {
							let e = c ?? h(s), n = q(e);
							if (Number.isFinite(n) && n > 0) return {
								ok: !0,
								value: n
							};
							let r = at(t, s);
							if (!e) return {
								ok: !1,
								error: r ? m("Provide a value for \"{label}\" to proceed.", { label: r }) : m("Provide a payment amount to proceed.")
							};
						}
						return {
							ok: !1,
							error: m("Payment amount must be greater than 0.")
						};
					},
					resolveCurrency: (e) => {
						let t = r || i, n = String(e.type || "").toLowerCase(), a = n === "dynamic" && typeof e.variable == "string" && e.variable.trim() !== "", o = e.value ?? (a ? e.variable : e.fixed ?? e.defaultCurrency ?? ""), s = String(o ?? "").trim(), c = n === "dynamic" && s !== "" ? g(s) : null, l = s.toUpperCase();
						if (/^[A-Z]{3}$/.test(l) && !a && c === null) return {
							ok: !0,
							value: l
						};
						if (s !== "") {
							let e = String(c ?? h(s) ?? "").trim(), n = e.toUpperCase();
							if (/^[A-Z]{3}$/.test(n)) return {
								ok: !0,
								value: n
							};
							let r = at(t, s);
							if (!e) return {
								ok: !1,
								error: r ? m("Provide a value for \"{label}\" to proceed.", { label: r }) : m("Provide a payment currency to proceed.")
							};
						}
						return {
							ok: !1,
							error: m("Payment currency must be a valid 3-letter code.")
						};
					},
					watchFieldValueChanges: (e, t, n = 600) => {
						let a = r || i, o = e.map((e) => String(e || "").trim()).filter(Boolean);
						if (o.length === 0) return () => {};
						let s = c(), T = /* @__PURE__ */ new Set();
						o.forEach((e) => {
							let t = te(e), n = s.get(t);
							if (n?.names?.length) {
								n.names.forEach((e) => {
									T.add(e);
								});
								return;
							}
							let r = ne(t);
							r && (T.add(r), T.add(`${r}[]`));
						});
						let d = ee(() => {
							t();
						}, n), f = (e) => {
							let t = e.target?.name || "";
							t && T.has(t) && d();
						};
						a.addEventListener("input", f), a.addEventListener("change", f);
						let p = () => JSON.stringify(o.map((e) => h(e))), m = l ? p() : "", g = l?.subscribe(() => {
							let e = p();
							e !== m && (m = e, d());
						});
						return () => {
							a.removeEventListener("input", f), a.removeEventListener("change", f), g?.();
						};
					},
					triggerSubmit: () => {
						r && r.setAttribute("data-formie-internal-resubmit", "true"), r && typeof r.requestSubmit == "function" ? r.requestSubmit() : r && r.submit();
					},
					releaseSubmitLoading: () => {
						r && (r.removeAttribute("data-formie-internal-resubmit"), W(r));
					},
					getBillingData: (e) => {
						let t = {};
						if (!e || typeof e != "object") return { billing_details: t };
						if (e.billingName) {
							let n = h(e.billingName);
							n && (t.name = n);
						}
						if (e.billingEmail) {
							let n = h(e.billingEmail);
							n && (t.email = n);
						}
						if (e.billingAddress) {
							let n = e.billingAddress, r = {}, i = h(`${n}.address1`), a = h(`${n}.address2`), o = h(`${n}.address3`), s = h(`${n}.city`), c = h(`${n}.zip`), l = h(`${n}.state`), T = h(`${n}.country`);
							i && (r.line1 = i), a && (r.line2 = a), o && (r.line3 = o), s && (r.city = s), c && (r.postal_code = c), l && (r.state = l), T && (r.country = T), Object.keys(r).length && (t.address = r);
						}
						return { billing_details: t };
					},
					events: {
						onForm: (e, t) => r ? dt(r, e, t) : () => {},
						onRoot: (e, t) => dt(i, e, t)
					}
				};
			}(n, c), T = {
				...n,
				options: c,
				services: l
			}, h = [], g = null, _ = null, v = null, y = null, b = !1, x = null, S = null, C = async () => g ||= ($.log("Loading payment provider API.", { moduleId: e.moduleId }), e.load(T)), w = async () => {
				let t = e.mount;
				if (!b && t && !_ && Y(n.target)) return v ||= (async () => {
					try {
						let r = await C();
						if (b || !Y(n.target)) return;
						l.removeError(), _ = await t({
							api: r,
							field: n.target,
							services: l,
							options: c,
							provider: c.provider
						}), $.log("Payment widget mounted.", {
							moduleId: e.moduleId,
							handle: c.handle
						});
					} catch (t) {
						throw $.warn("Payment widget mount failed.", {
							moduleId: e.moduleId,
							handle: c.handle
						}), t;
					}
				})().finally(() => {
					v = null;
				});
			}, u = () => {
				w().catch(() => {
					!b && Y(n.target) && l.addError(c.transport.errorMessage);
				});
			};
			if (h.push(n.on("formie:submit:before", () => {
				l.removeError(), l.removeSuccess();
			})), e.setup) {
				let t = n.root || n.form || n.target;
				(x = await e.setup({
					...T,
					root: t
				})).destroy && h.push(x.destroy);
			}
			e.mount && Y(n.target) && await w(), ["formie:page:navigate:after", "formie:submit:result"].forEach((e) => {
				n.root.addEventListener(e, u), h.push(() => {
					n.root.removeEventListener(e, u);
				});
			}), h.push(n.on("formie:conditions:evaluated", u));
			let E = () => y ||= (b = !0, (async () => {
				$.log("Destroying payment module.", {
					moduleId: e.moduleId,
					handle: c.handle
				}), h.forEach((e) => e()), await v?.catch(() => {});
				let t = _;
				_ = null;
				try {
					if (t && e.unmount) {
						let r = await C();
						await e.unmount({
							api: r,
							widget: t,
							field: n.target,
							services: l,
							options: c,
							provider: c.provider
						});
					}
				} finally {
					i[a]?.destroy === E && delete i[a];
				}
				$.log("Payment module destroy complete.", {
					moduleId: e.moduleId,
					handle: c.handle
				});
			})());
			return i[a] = { destroy: E }, {
				destroy: E,
				beforeSubmit: async (t) => {
					if (x?.beforeSubmit) {
						await x.beforeSubmit(t);
						return;
					}
					if (t.action !== "submit" || !Y(n.target)) return;
					await w();
					let r = await C();
					if (e.onBeforePayment) {
						S ||= (async () => e.onBeforePayment({
							api: r,
							widget: _,
							field: n.target,
							services: l,
							options: c,
							provider: c.provider,
							stageCtx: t
						}))().finally(() => {
							S = null;
						});
						let i = await S;
						$.log("onBeforePayment resolved.", {
							moduleId: e.moduleId,
							handle: c.handle,
							ok: i
						}), i || t.abort(c.transport.errorMessage);
						return;
					}
					if (c.transport.requiredInputSuffixes.length === 0) return;
					let i = await Q(n.form || n.root, c.transport.requiredInputSuffixes, c.transport.waitForValueMs, n.target);
					i.ok || ($.warn("Required payment input(s) missing.", {
						moduleId: e.moduleId,
						handle: c.handle,
						missingSuffix: i.missingSuffix
					}), t.abort(c.transport.errorMessage));
				},
				afterSubmit: async (t, r) => {
					if (e.onAfterSubmit && (await e.onAfterSubmit({
						field: n.target,
						services: l,
						options: c,
						provider: c.provider,
						result: r
					}))?.remount && e.mount) {
						if (_ && e.unmount) {
							let t = await C();
							await e.unmount({
								api: t,
								widget: _,
								field: n.target,
								services: l,
								options: c,
								provider: c.provider
							});
						}
						_ = null, await w();
					}
				}
			};
		}
	};
};
export { v as S, D as _, G as a, n as b, tt as c, et as d, ue as f, ae as g, ie as h, ot as i, B as l, se as m, X as n, rt as o, oe as p, Y as r, W as s, en as t, P as u, E as v, y as x, r as y };
