import { s as e } from "./dist-DVk6DRWd.js";
import { t } from "./request-profile-XcvUZy5t.js";
import { n } from "./constants-LplWqxHI.js";
import { t as r } from "./combobox-B2ifPqI_.js";
import { a as i, r as a } from "./shared-x8Hp4G3Z.js";
import { a as o, n as s } from "./theme-classes-DrNuVxfN.js";
import { t as c } from "./debug-y7L6bG3V.js";
// src/js/modules/fields/address-state.ts
var l = "[data-formie-address-state-dynamic]", u = "[data-formie-address-state-input]", d = "[data-formie-address-state-autofill-anchor]", f = "formie-address-autofill-start", p = n.country, m = "formie/address/subdivisions", h = ["formie-select", "formie-dropdown-input"], g = [
	0,
	100,
	300
], _ = c("fields", "address-state"), v = /* @__PURE__ */ new Map(), y = /* @__PURE__ */ new Map();
function b(e) {
	let t = e.querySelector(p);
	return t instanceof HTMLInputElement || t instanceof HTMLSelectElement ? t : null;
}
function x(e) {
	return e.querySelector("[data-formie-field-label]") || (e.querySelector("[data-formie-address-state-cp]") ? e.querySelector(":scope > .heading > label") : null);
}
function S(e, t) {
	let n = e.value;
	e.value = t, function(e, t) {
		if (!(e instanceof HTMLSelectElement)) return;
		let n = e._formieTomSelect;
		n && n.getValue() !== t && n.setValue(t, !0);
	}(e, e.value), e.value !== n && function(e) {
		e.dispatchEvent(new Event("input", { bubbles: !0 })), e.dispatchEvent(new Event("change", { bubbles: !0 }));
	}(e);
}
function C(e, t) {
	e.autofillAnchor && (e.autofillAnchor.value = t);
}
function w(e) {
	let t = e.autofillAnchor?.value?.trim() || "", n = e.stateControl.value?.trim() || "", r = t || n;
	r && (e.pendingStateValue = r);
}
function T(e) {
	return e.pendingStateValue?.trim() || e.autofillAnchor?.value?.trim() || e.stateControl.value?.trim() || "";
}
function E(e) {
	w(e);
	let t = T(e);
	if (!t) return;
	let n = e.lastSubdivisions, r = e.stateControl instanceof HTMLSelectElement ? A(t, n) || "" : t;
	C(e, r), e.pendingStateValue = r, S(e.stateControl, r);
}
function D(e, t, n, r) {
	let i = new URL(/^https?:\/\//.test(e) || e.startsWith("/") ? e : `/actions/${e}`, window.location.origin);
	return i.searchParams.set("country", t), i.searchParams.set("optionLabel", n), i.searchParams.set("optionValue", r), i.toString();
}
function O(e, t, n, r) {
	return [
		e,
		t,
		n,
		r
	].join("|");
}
async function k(t, n, r, i, a) {
	let o = O(t, n, r, i);
	return v.has(o) ? v.get(o) || null : (y.has(o) || y.set(o, (async () => {
		try {
			let s = await e(D(i, t, n, r), { headers: { Accept: "application/json" } }, a);
			if (!s.ok) return v.set(o, null), null;
			let c = await s.json();
			return v.set(o, c), c;
		} catch (e) {
			return _.warn("Failed fetching subdivisions.", {
				country: t,
				error: e
			}), v.set(o, null), null;
		} finally {
			y.delete(o);
		}
	})()), y.get(o) || null);
}
function A(e, t) {
	let n = e.trim().toLowerCase();
	if (!n) return null;
	for (let e of t) if (e.value.toLowerCase() === n || (e.name || "").toLowerCase() === n || (e.short || "").toLowerCase() === n || e.label.toLowerCase() === n) return e.value;
	return null;
}
function j(e, t) {
	[
		"id",
		"name",
		"required",
		"disabled",
		"placeholder",
		"aria-describedby",
		"data-formie-input-id",
		"data-formie-input-type",
		"data-formie-input-error-state",
		"data-formie-address-state-dynamic",
		"data-formie-address-state-cp",
		"data-formie-address-state-hide-when-unused",
		"data-formie-address-state-use-searchable",
		"data-formie-address-state-use-datalist",
		"data-formie-address-state-option-label",
		"data-formie-address-state-option-value"
	].forEach((n) => {
		let r = e.getAttribute(n);
		r === null ? t.removeAttribute(n) : t.setAttribute(n, r);
	});
}
function M(e, t) {
	let n = [...h];
	s(e, "fieldControlError").forEach((t) => {
		e.classList.contains(t) && n.push(t);
	}), t.className = n.join(" ");
}
function N(e, t) {
	return e.parentNode?.replaceChild(t, e), t;
}
function P(e, t) {
	let n = document.createElement("input");
	return n.type = "text", j(e, n), function(e, t) {
		t.className = e.hasAttribute("data-formie-address-state-cp") ? "text fullwidth" : e.className;
	}(e, n), n.setAttribute("data-formie-input-type", "text"), n.setAttribute("data-formie-address-state-input", "true"), n.setAttribute("data-formie-single-line-text-input", "true"), n.setAttribute("autocomplete", "off"), n.removeAttribute("data-formie-combobox-input"), n.value = t, n;
}
function F(e, t, n, r = "") {
	e.innerHTML = "";
	let i = document.createElement("option");
	i.value = "", i.textContent = n || "", e.appendChild(i), t.forEach((t) => {
		let n = document.createElement("option");
		n.value = t.value, n.textContent = t.label, e.appendChild(n);
	}), e.value = A(r, t) || r;
}
function I(e, t) {
	let { stateField: n, stateControl: r, required: i } = e;
	o(n, n, "conditionalHidden", !t), n.toggleAttribute("data-formie-address-state-hidden", !t), t ? (r.disabled = !1, r.required = i) : (r.required = !1, r.disabled = !e.isCpEdit);
}
function L(e) {
	e.addressRoot.removeAttribute("data-formie-address-state-fetching"), e.countryControl?.removeAttribute("aria-busy"), e.stateControl.removeAttribute("aria-hidden"), e.stateControl.removeAttribute("tabindex"), e.stateField.removeAttribute("data-formie-address-state-skeleton-active"), e.skeletonEl?.setAttribute("hidden", "hidden"), e.fetchingAnnouncementEl && (e.fetchingAnnouncementEl.textContent = "");
}
function R(e, t) {
	let n = x(e);
	if (!n) return;
	let r = n.querySelector("[data-formie-field-required], .required");
	n.textContent = t, r && n.appendChild(r);
}
async function z(e, n) {
	let { hideWhenUnused: i = !0, useSearchable: s = !0, useDatalist: c = !0, optionLabel: l = "name", optionValue: u = "name", placeholder: d = null, subdivisionsAction: f = m } = n, p = e.countryControl?.value?.trim() || "";
	w(e);
	let h = T(e), g = e.isCpEdit && !!h && p === e.initialCountry && h === e.initialValue, _ = ++e.fetchGeneration;
	if (e.comboboxCleanup?.(), e.comboboxCleanup = null, !p) {
		if (R(e.stateField, e.stateField.dataset.formieAddressStateDefaultLabel || "State / Province"), L(e), i && !g) {
			I(e, !1), S(e.stateControl, ""), C(e, ""), e.pendingStateValue = "", e.lastSubdivisions = [];
			return;
		}
		if (I(e, !0), e.stateControl instanceof HTMLSelectElement) {
			let t = P(e.stateControl, h);
			e.stateControl = N(e.stateControl, t);
		} else e.stateControl.disabled = !e.isCpEdit && !g, e.stateControl.placeholder = d || e.stateControl.placeholder;
		e.lastSubdivisions = [];
		return;
	}
	(function(e) {
		return v.has(e);
	})(O(p, l, u, f)) || function(e) {
		e.addressRoot.setAttribute("data-formie-address-state-fetching", "true"), e.countryControl?.setAttribute("aria-busy", "true"), e.stateControl.setAttribute("aria-hidden", "true"), e.stateControl.setAttribute("tabindex", "-1"), o(e.stateField, e.stateField, "conditionalHidden", !1), e.stateField.removeAttribute("data-formie-address-state-hidden"), e.stateField.setAttribute("data-formie-address-state-skeleton-active", "true");
		let t = e.stateField.querySelector("[data-formie-field-control]");
		t instanceof HTMLElement && (e.skeletonEl || (e.skeletonEl = function() {
			let e = document.createElement("div");
			e.className = "formie-address-state-skeleton", e.setAttribute("data-formie-address-state-skeleton", "true"), e.setAttribute("aria-hidden", "true");
			let t = document.createElement("div");
			return t.className = "formie-address-state-skeleton-input", e.appendChild(t), e;
		}(), t.appendChild(e.skeletonEl)), e.skeletonEl.removeAttribute("hidden")), function(e) {
			if (e.fetchingAnnouncementEl) return e.fetchingAnnouncementEl;
			let t = document.createElement("div");
			return t.className = e.isCpEdit ? "visually-hidden" : "formie-sr-only", t.setAttribute("data-formie-address-state-fetching-announce", "true"), t.setAttribute("aria-live", "polite"), t.setAttribute("aria-atomic", "true"), e.addressRoot.appendChild(t), e.fetchingAnnouncementEl = t, t;
		}(e).textContent = "Loading state or province options for the selected country.";
	}(e);
	let y = await k(p, l, u, f, t(e.addressRoot.closest("form")));
	if (_ !== e.fetchGeneration) return;
	let b = [...y?.subdivisions || []];
	g && b.length && !A(h, b) && b.push({
		label: h,
		value: h
	});
	let x = y?.administrativeAreaUsed ?? !0, D = y?.administrativeAreaLabel || "State / Province";
	if (e.lastSubdivisions = b, L(e), i && !x && !g) {
		I(e, !1), S(e.stateControl, ""), C(e, ""), e.pendingStateValue = "";
		return;
	}
	if (I(e, !0), R(e.stateField, D), b.length > 0) {
		let t = e.stateControl instanceof HTMLSelectElement ? e.stateControl : function(e, t, n, r) {
			let i = document.createElement("select");
			return j(e, i), M(e, i), i.setAttribute("data-formie-input-type", "select"), i.setAttribute("data-formie-address-state-input", "true"), i.setAttribute("data-formie-select", "true"), i.setAttribute("data-formie-dropdown-input", "true"), i.removeAttribute("data-formie-single-line-text-input"), i.setAttribute("autocomplete", "off"), F(i, n, r, t), i;
		}(e.stateControl, h, b, d);
		e.stateControl === t ? (M(e.stateControl, t), F(t, b, d, t.value)) : e.stateControl = N(e.stateControl, t), s ? e.comboboxCleanup = function(e, t, n) {
			e.setAttribute("data-formie-combobox-input", "true"), a(e, "combobox", "before-init", {
				select: e,
				options: {
					placeholder: t,
					maxOptions: n
				}
			});
			let i = r(e, {
				placeholder: t,
				maxOptions: n
			});
			return a(e, "combobox", "after-init", {
				combobox: e._formieTomSelect,
				options: {
					placeholder: t,
					maxOptions: n
				}
			}), i;
		}(t, d, n.searchableOptionLimit) : t.removeAttribute("data-formie-combobox-input"), S(t, A(h, b) || h), E(e);
		return;
	}
	let z = e.stateControl instanceof HTMLInputElement ? e.stateControl : P(e.stateControl, h);
	e.stateControl !== z && (e.stateControl = N(e.stateControl, z)), z.disabled = !1, function(e, t, n, r) {
		let i = e.list;
		if (!r || n.length === 0) {
			e.removeAttribute("list"), i && i.remove();
			return;
		}
		let a = e.ownerDocument.getElementById(t);
		a || (a = e.ownerDocument.createElement("datalist"), a.id = t, e.insertAdjacentElement("afterend", a)), a.innerHTML = "", n.forEach((t) => {
			let n = e.ownerDocument.createElement("option");
			n.value = t.label, a?.appendChild(n);
		}), e.setAttribute("list", t);
	}(z, e.datalistId, b, c), S(z, h), E(e);
}
function B(e) {
	e.countryChangeTimer !== null && (window.clearTimeout(e.countryChangeTimer), e.countryChangeTimer = null), e.autofillSweepTimers.forEach((e) => {
		window.clearTimeout(e);
	}), e.autofillSweepTimers = [];
}
var V = {
	moduleId: "formie:address-state",
	version: 2,
	surfaces: [
		"server-rendered",
		"client-rendered",
		"cp-edit"
	],
	kind: "field",
	match: (e) => !!e.target.querySelector(l),
	setup: async (e) => {
		let t = e.options || {}, n = i(e), r = n.map((e) => function(e, t) {
			let n = e.closest("[data-formie-field-type=\"address\"]") || e.closest("[data-formie-address-field-layout]")?.closest("[data-formie-field]") || e.closest("[data-formie-field]");
			if (!n) return _.warn("Address root not found; skipping field."), () => {};
			let r = function(e) {
				let t = e.querySelector(l);
				return t instanceof HTMLInputElement || t instanceof HTMLSelectElement ? t : null;
			}(e);
			if (!r) return _.warn("Dynamic state control not found; skipping field."), () => {};
			let i = x(e);
			i && !e.dataset.formieAddressStateDefaultLabel && (e.dataset.formieAddressStateDefaultLabel = i.textContent?.trim() || "State / Province");
			let a = {
				addressRoot: n,
				isCpEdit: r.hasAttribute("data-formie-address-state-cp"),
				initialCountry: b(n)?.value?.trim() || "",
				initialValue: r.value?.trim() || "",
				stateField: e,
				stateControl: r,
				countryControl: b(n),
				autofillAnchor: null,
				pendingStateValue: r.value?.trim() || "",
				datalistId: `formie-address-state-datalist-${r.getAttribute("data-formie-input-id") || Math.random().toString(36).slice(2)}`,
				comboboxCleanup: null,
				skeletonEl: null,
				fetchingAnnouncementEl: null,
				autofillSweepTimers: [],
				countryChangeTimer: null,
				lastCountry: "",
				fetchGeneration: 0,
				required: r.required,
				lastSubdivisions: []
			}, o = r.value, s = e.closest("form"), c = !1, p = null;
			(function(e) {
				if (e.autofillAnchor) return e.autofillAnchor;
				let t = e.addressRoot.querySelector(d);
				if (t instanceof HTMLInputElement) e.autofillAnchor = t;
				else {
					let t = document.createElement("input");
					t.type = "text", t.setAttribute("data-formie-address-state-autofill-anchor", "true"), t.setAttribute("autocomplete", "address-level1"), t.setAttribute("tabindex", "-1"), t.setAttribute("aria-hidden", "true"), t.className = "formie-sr-only", t.hidden = e.isCpEdit, e.addressRoot.appendChild(t), e.autofillAnchor = t;
				}
				return e.stateControl.setAttribute("autocomplete", "off"), e.stateControl.value && !e.autofillAnchor.value && (e.autofillAnchor.value = e.stateControl.value), e.autofillAnchor;
			})(a);
			let m = (e = !1) => {
				let n = a.countryControl?.value?.trim() || "";
				if (!e && n === a.lastCountry) return;
				let r = a.lastCountry, i = T(a);
				a.lastCountry = n, z(a, t).then(() => {
					E(a), r && n && r !== n && !A(i, a.lastSubdivisions) && !T(a) && (S(a.stateControl, ""), C(a, ""));
				});
			}, h = () => {
				a.countryChangeTimer !== null && window.clearTimeout(a.countryChangeTimer), a.countryChangeTimer = window.setTimeout(() => {
					a.countryChangeTimer = null, w(a), m(!0);
				}, 50);
			}, v = (e) => {
				let n = e.target;
				if (!(n instanceof HTMLInputElement || n instanceof HTMLSelectElement)) return;
				let r = n === a.autofillAnchor, i = n.matches(l) || n.matches(u);
				(r || i) && (i && !r && (C(a, n.value), a.pendingStateValue = n.value), w(a), a.countryControl?.value?.trim() && (a.lastSubdivisions.length > 0 ? E(a) : (a.lastCountry = "", z(a, t).then(() => {
					E(a);
				}))));
			}, y = (e) => {
				if (e.animationName !== f) return;
				let r = e.target;
				(r instanceof HTMLInputElement || r instanceof HTMLSelectElement) && n.contains(r) && (w(a), a.countryControl?.value?.trim() && (a.lastCountry = "", z(a, t).then(() => {
					E(a);
				})));
			}, D = (e) => {
				let n = e.detail?.state?.trim();
				n ? (a.pendingStateValue = n, C(a, n), z(a, t).then(() => {
					E(a), a.lastCountry = a.countryControl?.value?.trim() || "";
				})) : m();
			}, O = (e) => {
				p !== null && window.clearTimeout(p), p = window.setTimeout(() => {
					p = null, e.defaultPrevented || c || (B(a), a.stateControl.value = "", a.pendingStateValue = o, C(a, o), m(!0));
				}, 0);
			};
			return s?.addEventListener("reset", O), a.countryControl?.addEventListener("change", h), a.countryControl?.addEventListener("input", h), n.addEventListener("input", v), n.addEventListener("change", v), n.addEventListener("animationstart", y), n.addEventListener("formie:address:google:populate", D), n.addEventListener("formie:address:address-finder:populate", D), n.addEventListener("formie:address:loqate:populate", D), n.addEventListener("formie:address:mapbox:populate", D), n.addEventListener("formie:address:place-kit:populate", D), m(!0), function(e, t) {
				let n = () => {
					w(e), e.countryControl?.value?.trim() && (e.lastCountry = "", z(e, t).then(() => {
						E(e);
					}));
				};
				g.forEach((t) => {
					let r = window.setTimeout(n, t);
					e.autofillSweepTimers.push(r);
				});
			}(a, t), () => {
				c = !0, p !== null && window.clearTimeout(p), a.fetchGeneration++, s?.removeEventListener("reset", O), B(a), L(a), a.skeletonEl?.remove(), a.fetchingAnnouncementEl?.remove(), a.autofillAnchor?.remove(), a.comboboxCleanup?.(), a.countryControl?.removeEventListener("change", h), a.countryControl?.removeEventListener("input", h), n.removeEventListener("input", v), n.removeEventListener("change", v), n.removeEventListener("animationstart", y), n.removeEventListener("formie:address:google:populate", D), n.removeEventListener("formie:address:address-finder:populate", D), n.removeEventListener("formie:address:loqate:populate", D), n.removeEventListener("formie:address:mapbox:populate", D), n.removeEventListener("formie:address:place-kit:populate", D);
			};
		}(e, t));
		return _.log("Module setup.", { fieldCount: n.length }), { destroy: () => {
			r.forEach((e) => e()), _.log("Module destroy.", { fieldCount: n.length });
		} };
	}
};
export { V as addressStateModule };
