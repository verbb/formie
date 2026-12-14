import { f as e, h as t, u as n, v as r } from "./dist-CCDxPM25.js";
import { a as i } from "./event-names-BCI2FLD8.js";
import { t as a } from "./debug-rhzqP1j2.js";
import { n as o } from "./theme-classes-DAQuEqdP.js";
import { n as s, r as c } from "./submit-lock-CYznfmhc.js";
import { t as l } from "./field-references.keys-58ZSTrCW.js";
import { i as u } from "./shared-wVxxLWwM.js";
//#region src/js/modules/fields/conditions/config.ts
var d = "[data-formie-conditions]";
function f(e) {
	if (!e || typeof e != "object") return null;
	let t = e, n = t.transformerParams, r = t.elementValues;
	return {
		raw: typeof t.raw == "string" ? t.raw : "",
		target: typeof t.target == "string" ? t.target : "",
		handle: typeof t.domHandle == "string" ? t.domHandle : typeof t.handle == "string" ? t.handle : "",
		selector: typeof t.selector == "string" ? t.selector : "",
		defaultValue: typeof t.defaultValue == "string" ? t.defaultValue : "",
		transformerId: typeof t.transformerId == "string" ? t.transformerId : "",
		transformerParams: n && typeof n == "object" ? Object.fromEntries(Object.entries(n).map(([e, t]) => [e, String(t ?? "")])) : {},
		isValid: t.isValid !== !1,
		...r && typeof r == "object" ? { elementValues: Object.fromEntries(Object.entries(r).map(([e, t]) => [e, String(t ?? "")])) } : {}
	};
}
function p(e) {
	let t = Array.from(e.querySelectorAll(d));
	return e.matches("[data-formie-conditions]") ? [e, ...t] : t;
}
function m(e) {
	let t = e.getAttribute("data-formie-conditions");
	if (!t) return null;
	try {
		let e = JSON.parse(t), n = String(e.effect ?? e.showRule ?? "show"), r = (e.version == null || e.version === 1) && ["all", "any"].includes(String(e.mode ?? e.conditionRule ?? "all")) && [
			"show",
			"hide",
			"enable",
			"disable"
		].includes(n) ? e.rules ?? e.conditions : [null], i = Array.isArray(r) ? r.map((e) => {
			let t = e && typeof e == "object" ? e : {};
			return {
				field: typeof t.field == "string" ? t.field : "",
				source: f(t.source),
				condition: String(t.operator ?? t.condition ?? ""),
				valueType: t.valueType,
				browserSafe: t.browserSafe !== !1,
				value: t.value
			};
		}) : [{
			field: "",
			condition: "",
			value: null,
			browserSafe: !1
		}];
		return {
			showRule: [
				"hide",
				"enable",
				"disable"
			].includes(n) ? n : "show",
			conditionRule: (e.mode ?? e.conditionRule) === "any" ? "any" : "all",
			clearOnHide: e.clearOnHide !== !1,
			isNested: !!e.isNested,
			conditions: i
		};
	} catch {
		return console.error("[formie] Invalid condition JSON."), {
			showRule: "show",
			conditionRule: "all",
			clearOnHide: !0,
			isNested: !1,
			conditions: [{
				field: "",
				condition: "",
				browserSafe: !1
			}]
		};
	}
}
//#endregion
//#region src/js/modules/fields/conditions/effects.ts
var h = "data-formie-conditions-disabled", g = "data-formie-preserve-disabled", _ = "data-formie-conditionally-hidden", v = "data-formie-page-hidden", y = "fui-cp-muted-conditional-field", b = "fui-cp-muted-conditional-field--expanded", x = "data-formie-cp-muted", S = "data-formie-row-hidden", C = "data-formie-field-count", w = "[data-formie-row], [data-formie-subfield-row], [data-formie-nested-field-row]", ee = ":scope > [data-formie-field]";
function T(e) {
	e.querySelectorAll("input, select, textarea").forEach((e) => {
		(e instanceof HTMLInputElement || e instanceof HTMLSelectElement || e instanceof HTMLTextAreaElement) && (e instanceof HTMLInputElement && (e.type === "checkbox" || e.type === "radio" ? e.checked = !1 : e.type !== "hidden" && (e.value = "")), e instanceof HTMLSelectElement && (e.multiple ? Array.from(e.options).forEach((e) => {
			e.selected = !1;
		}) : e.value = ""), e instanceof HTMLTextAreaElement && (e.value = ""));
	}), e.dispatchEvent(new CustomEvent("formie:field:clear", { bubbles: !0 }));
}
function te(e, t) {
	let n = _, r = o(e, "conditionalHidden"), i = e.hasAttribute(n);
	return t ? (i || e.setAttribute(n, "true"), e.classList.add(...r)) : (i && e.removeAttribute(n), e.classList.remove(...r)), i !== t;
}
var E = "button[type=\"submit\"], button[data-formie-action], input[type=\"submit\"]";
function D(e, t) {
	if (!(e instanceof HTMLButtonElement || e instanceof HTMLInputElement)) return;
	let n = c(e) ? s : "disabled";
	t ? (e.hasAttribute(h) || (e.hasAttribute(n) && e.setAttribute(g, "true"), e.setAttribute(h, "true")), e.setAttribute(n, "true")) : e.hasAttribute(h) && (e.hasAttribute(g) ? (e.setAttribute(n, "true"), e.removeAttribute(g)) : e.removeAttribute(n), e.removeAttribute(h));
}
function O(e, t) {
	e.matches(E) && D(e, t), e.querySelectorAll(E).forEach((e) => {
		D(e, t);
	}), e.querySelectorAll("input, textarea, select").forEach((e) => {
		t ? (e.hasAttribute(h) || (e.hasAttribute("disabled") && e.setAttribute(g, "true"), e.setAttribute(h, "true")), e.setAttribute("disabled", "true")) : e.hasAttribute(h) && (e.hasAttribute(g) ? (e.setAttribute("disabled", "true"), e.removeAttribute(g)) : e.removeAttribute("disabled"), e.removeAttribute(h));
	});
}
function k(e) {
	return !e.hasAttribute(_) && !e.hasAttribute(v) && !e.hasAttribute(S) && !e.hasAttribute("hidden");
}
function A(e) {
	let t = o(e, "rowHidden"), n = Array.from(e.querySelectorAll(ee)).filter((e) => k(e)).length;
	if (n > 0) {
		let r = String(n);
		e.getAttribute(C) !== r && e.setAttribute(C, r), e.hasAttribute(S) && e.removeAttribute(S), e.classList.remove(...t);
	} else e.hasAttribute(C) && e.removeAttribute(C), e.hasAttribute(S) || e.setAttribute(S, "true"), e.classList.add(...t);
}
function j(e) {
	e.removeAttribute(x), e.classList.remove(y), e.classList.remove(b);
}
function M(e) {
	e.removeAttribute(_), e.classList.remove(...o(e, "conditionalHidden"));
}
function N(e) {
	let t = e.closest(w);
	for (; t;) A(t), t = t.parentElement?.closest(w) || null;
}
function P(e, t, n, r = {}) {
	if (r.disabledOnly) {
		let r = e.hasAttribute("data-formie-conditionally-disabled") !== t;
		return e.toggleAttribute("data-formie-conditionally-disabled", t), O(e, t), t && n && r && T(e), r;
	}
	if (r.displayMode === "muted") return F(e, t);
	let i = !1;
	return (e.hasAttribute(x) || e.classList.contains(y) || e.classList.contains(b)) && (j(e), i = !0), i = te(e, t) || i, O(e, t), N(e), t && n && i && T(e), i;
}
function F(e, t) {
	let n = !1;
	return t ? ((e.hasAttribute(_) || e.hasAttribute(v)) && (M(e), n = !0), e.hasAttribute(x) || (e.setAttribute(x, "true"), n = !0), e.classList.contains(y) || (e.classList.add(y), n = !0)) : ((e.hasAttribute(x) || e.classList.contains(y) || e.classList.contains(b)) && (j(e), n = !0), (e.hasAttribute(_) || e.hasAttribute(v)) && (M(e), n = !0)), N(e), n;
}
//#endregion
//#region src/js/modules/fields/conditions/references.ts
var I = "input, select, textarea", L = "[data-formie-repeater-item], [data-formie-table-row]";
function R(e) {
	return e instanceof HTMLInputElement || e instanceof HTMLSelectElement || e instanceof HTMLTextAreaElement;
}
function ne(e) {
	let t = e.querySelector(I);
	if (!t) return null;
	let n = t.getAttribute("name") || "", r = Array.from(n.matchAll(/\[(\d+)\]/g));
	return r.length && r[r.length - 1]?.[1] || null;
}
function z(e) {
	return e.closest(L);
}
function re(e) {
	return Array.from(e.querySelectorAll(I)).filter((e) => R(e) && !!e.name);
}
function ie(e) {
	let t = e.getAttribute("name") || "";
	return Array.from(t.matchAll(/\[([^\]]+)\]/g)).map((e) => e[1] || "").filter(Boolean);
}
function ae(e, t) {
	if (!t) return !0;
	let n = t.split(/[.:]/).filter(Boolean);
	if (!n.length) return !0;
	let r = ie(e);
	return r.length < n.length ? !1 : n.every((e, t) => r[r.length - n.length + t] === e);
}
function B(e, t) {
	if (!t) return e;
	let n = e.filter((e) => ae(e, t));
	return n.length ? n : e;
}
function V(e, t) {
	let n = z(e);
	if (!n) return t;
	let r = t.filter((e) => z(e) === n);
	return r.length ? r : t;
}
function H(e) {
	return !e.source?.target || !e.source.handle ? null : e.source.target === "field" || e.source.target === "submission" ? e.source : null;
}
function U(e, t, n) {
	let r = H(n);
	if (!r || r.target !== "field" || !r.handle) return [];
	let i = u(r.handle), a = !!r.transformerParams.scope, o = Array.from(e.querySelectorAll(`[data-formie-field-handle="${i}"]`));
	if (o.length) return (a ? o : V(t, o)).flatMap((e) => B(re(e), r.selector));
	let s = l(r.handle), c = u(s), d = Array.from(e.querySelectorAll(`[name="${c}"]`)).filter((e) => R(e)), f = Array.from(e.querySelectorAll(`[name="${c}[]"]`)).filter((e) => R(e));
	if (d.length || f.length) return a ? [...d, ...f] : V(t, [...d, ...f]);
	if (!r.handle.includes("__ROW__")) return [];
	let p = ne(t);
	if (p && !a) {
		let t = l(r.handle.replace(/__ROW__/g, p)), n = u(t), i = Array.from(e.querySelectorAll(`[name="${n}"]`)).filter((e) => R(e)), a = Array.from(e.querySelectorAll(`[name="${n}[]"]`)).filter((e) => R(e));
		if (i.length || a.length) return [...i, ...a];
	}
	if (!a) return [];
	let m = l(r.handle).replace(/[.*+?^${}()|[\]\\]/g, "\\$&").replace(/__ROW__/g, "\\d+"), h = new RegExp(m);
	return Array.from(e.querySelectorAll("[name]")).filter((e) => R(e) && h.test(e.getAttribute("name") || ""));
}
//#endregion
//#region src/js/modules/fields/conditions/submission-context.ts
var W = "data-formie-submission", G = "formie:submission-context-change";
function K(e) {
	return !!e && typeof e == "object" && !Array.isArray(e);
}
function q(e, t = e) {
	return t.closest(`[${W}]`) || (e instanceof Element && e.hasAttribute("data-formie-submission") ? e : e.querySelector(`[${W}]`));
}
function oe(e, t = e) {
	let n = q(e, t)?.getAttribute(W);
	if (!n) return {};
	try {
		let e = JSON.parse(n);
		return K(e) ? Object.fromEntries(Object.entries(e).map(([e, t]) => [e, t == null ? "" : String(t)])) : {};
	} catch (e) {
		return console.error("[formie] Invalid submission context JSON.", e), {};
	}
}
function se(e, t, n = e) {
	let r = oe(e, n), i = String(t.handle || "").trim(), a = "";
	return i !== "" && (a = Object.prototype.hasOwnProperty.call(r, i) ? r[i] ?? "" : r[`submission${i.charAt(0).toUpperCase()}${i.slice(1)}`] ?? ""), a === "" && t.defaultValue && (a = t.defaultValue), [a];
}
//#endregion
//#region src/js/modules/fields/conditions/values.ts
function ce(e, t) {
	return e.name || `__condition_input_${t}`;
}
function le(e) {
	return (e.id ? e.ownerDocument.querySelector(`label[for="${e.id}"]`)?.textContent?.trim() : "") || e.closest("label")?.textContent?.trim() || "";
}
function ue(e, t = "") {
	let n = e[0];
	if (!n) return [];
	if (n instanceof HTMLInputElement) {
		if (n.type === "checkbox" || n.type === "radio") {
			let n = e.filter((e) => e instanceof HTMLInputElement && e.checked);
			return t === "label" ? n.map((e) => le(e)).filter(Boolean) : n.map((e) => e.value);
		}
		if (n.type === "file") return Array.from(n.files || []).map((e) => e.name);
	}
	return n instanceof HTMLSelectElement && n.multiple ? t === "label" ? Array.from(n.selectedOptions).map((e) => e.label || e.text) : Array.from(n.selectedOptions).map((e) => e.value) : n instanceof HTMLSelectElement && t === "label" ? Array.from(n.selectedOptions).map((e) => e.label || e.text) : e.map((e) => e.value);
}
function J(e) {
	return ["input", "change"];
}
function Y(e, t = null) {
	let n = /* @__PURE__ */ new Map();
	e.forEach((e, t) => {
		let r = ce(e, t), i = n.get(r) || [];
		i.push(e), n.set(r, i);
	});
	let r = Array.from(n.values()).flatMap((e) => ue(e, t?.selector || ""));
	return (r.length === 0 || r.every((e) => e === "")) && t?.defaultValue ? [t.defaultValue] : r;
}
function X(t, n, r, i) {
	if (n?.transformerParams.scope) {
		let a = /* @__PURE__ */ new Map();
		for (let e of t) {
			let t = e.name.match(/\[([0-9]+)\]/)?.[1];
			t != null && a.set(t, [...a.get(t) ?? [], e]);
		}
		let o = [...a.values()].map((e) => X(e, {
			...n,
			transformerParams: {}
		}, r === "collection" ? e.length > 1 ? "collection" : "text" : r)), s = e(o, n.transformerParams, i);
		return s.diagnostic ? { conditionDiagnostic: s.diagnostic } : n.transformerParams.scope === "rows" && !Array.isArray(s.value) ? [s.value] : s.value;
	}
	if (r === "boolean") {
		let e = t.find((e) => e instanceof HTMLInputElement && e.type === "checkbox");
		if (e) return e.checked;
	}
	if ([
		"date",
		"time",
		"datetime"
	].includes(r)) {
		let e = {};
		for (let n of t) {
			let t = n.name.match(/\[(year|month|day|hour|minute|second|ampm|timezone)\]$/)?.[1];
			t && n.value !== "" && (e[t] = n.value);
		}
		if (Object.keys(e).length) return e;
	}
	let a = Y(t, n);
	return r === "collection" ? a.filter((e) => e !== "") : a[0] ?? null;
}
//#endregion
//#region src/js/modules/fields/conditions/evaluator.ts
var de = "[data-formie-conditionally-hidden], [data-formie-conditionally-disabled], [data-formie-conditions-disabled]";
function Z(e) {
	return !e.closest(de);
}
function fe(e, i, a = {}) {
	let o = a.root, s = a.from || o, c = e.conditions.map((e) => {
		let r = i(e), a = r.filter(Z), c = H(e), l = c?.target === "submission" && o && s ? se(o, c, s) : Y(a, c);
		if (e.browserSafe === !1 || c?.transformerId || c?.isValid === !1 || !r.length && c?.target !== "submission") return {
			value: null,
			diagnostics: [{ code: "unresolvedReference" }]
		};
		if (c?.elementValues) {
			let r = t(l, c.elementValues) ?? (c.defaultValue || null);
			return n(e.condition, r, e.value, Array.isArray(r) ? "collection" : e.valueType ?? "text");
		}
		let u = e.valueType ?? (l.length > 1 ? "collection" : "text"), d = c?.target === "submission" ? u === "collection" ? l : l[0] ?? null : X(a, c, u, Number(s?.querySelector("input,select,textarea")?.getAttribute("name")?.match(/\[([0-9]+)\]/)?.[1]));
		return d && typeof d == "object" && "conditionDiagnostic" in d ? {
			value: null,
			diagnostics: [{ code: String(d.conditionDiagnostic) }]
		} : n(e.condition, d, e.value, u);
	});
	return r(e, c);
}
//#endregion
//#region src/js/modules/fields/conditions.ts
var Q = a("conditions");
function $(e) {
	let t = /* @__PURE__ */ new Set();
	return e.filter((e) => !t.has(e) && (t.add(e), !0));
}
var pe = {
	moduleId: "formie:conditions",
	version: 2,
	surfaces: [
		"server-rendered",
		"client-rendered",
		"cp-edit"
	],
	kind: "core",
	match: (e) => e.target instanceof HTMLElement && (e.target.matches("[data-formie-conditions]") || !!e.target.querySelector("[data-formie-conditions]")),
	setup: async (e) => {
		let t = e.target instanceof HTMLElement ? e.target : e.root;
		if (!p(t).length) {
			Q.log("No condition nodes in scope.");
			return;
		}
		let n = [], r = [], a = /* @__PURE__ */ new Set(), o = !1, s = !1, c = () => {
			n.forEach((e) => {
				e();
			}), n.length = 0;
		}, l = () => p(t).flatMap((e) => {
			let n = m(e);
			return n ? [{
				node: e,
				settings: n,
				sourceInputs: $(n.conditions.flatMap((n) => U(t, e, n)))
			}] : [];
		}), u = (e) => {
			let t = new Map(e.map((e) => [e.node, e])), n = /* @__PURE__ */ new Set(), r = [], i = [];
			a = /* @__PURE__ */ new Set();
			let o = (e) => {
				if (n.has(e.node)) return;
				let s = r.indexOf(e.node);
				if (s >= 0) {
					r.slice(s).forEach((e) => a.add(e));
					return;
				}
				r.push(e.node);
				let c = (e) => {
					for (let n = e?.closest(d); n; n = n.parentElement?.closest(d)) {
						let e = t.get(n);
						e && o(e);
					}
				};
				c(e.node.parentElement), e.sourceInputs.forEach((e) => c(e)), r.pop(), n.add(e.node), i.push(e);
			};
			return e.forEach(o), a.size && Q.warn("Condition dependency cycle.", { count: a.size }), i;
		}, f = e.options?.cpDisplayMode === "muted" ? "muted" : "hide", h = !1, g = /* @__PURE__ */ new WeakSet(), _ = () => {
			let n = !1;
			return r.forEach((r) => {
				let i = a.has(r.node) ? {
					finalResult: !1,
					shouldHide: ["show", "enable"].includes(r.settings.showRule),
					diagnostics: [{ code: "dependencyCycle" }]
				} : fe(r.settings, (e) => U(t, r.node, e), {
					root: t,
					from: r.node
				}), o = r.node.hasAttribute("data-formie-page") ? "hide" : f, s = !g.has(r.node);
				g.add(r.node);
				let c = P(r.node, i.shouldHide, r.settings.clearOnHide && !s, {
					displayMode: o,
					disabledOnly: ["enable", "disable"].includes(r.settings.showRule)
				});
				n ||= c, Q.log("Condition evaluated.", {
					shouldHide: i.shouldHide,
					finalResult: i.finalResult,
					stateChanged: c
				}), e.emit("formie:conditions:evaluated", {
					node: r.node,
					shouldHide: i.shouldHide,
					finalResult: i.finalResult,
					clearOnHide: r.settings.clearOnHide,
					diagnostics: a.has(r.node) ? [{ code: "dependencyCycle" }] : []
				});
			}), n;
		}, v = () => {
			if (!h) {
				h = !0;
				try {
					_();
				} finally {
					h = !1;
				}
			}
		}, y = () => {
			h || o || (o = !0, requestAnimationFrame(() => {
				o = !1, !h && v();
			}));
		}, b = () => {
			if ($(r.flatMap((e) => e.sourceInputs)).forEach((e) => {
				let t = () => {
					y();
				};
				J(e).forEach((n) => {
					e.addEventListener(n, t);
				}), n.push(() => {
					J(e).forEach((n) => {
						e.removeEventListener(n, t);
					});
				});
			}), e.form) {
				let t = () => {
					window.setTimeout(() => {
						y();
					}, 0);
				};
				e.form.addEventListener("reset", t);
				let r = i("reset");
				e.form.addEventListener(r, v), n.push(() => {
					e.form?.removeEventListener("reset", t), e.form?.removeEventListener(r, v);
				});
				let a = () => {
					y();
				};
				e.form.addEventListener(G, a), n.push(() => {
					e.form?.removeEventListener(G, a);
				});
			}
		}, x = () => {
			c(), r = u(l()), b(), Q.log("Rebuilt condition graph.", { entryCount: r.length }), y();
		}, S = () => {
			h || s || (s = !0, requestAnimationFrame(() => {
				s = !1, !h && x();
			}));
		}, C = new MutationObserver((e) => {
			if (h) return;
			let t = e.some((e) => e.type === "childList" && (e.addedNodes.length > 0 || e.removedNodes.length > 0)), n = e.some((e) => e.type === "attributes");
			t ? S() : n && y();
		});
		return C.observe(t, {
			childList: !0,
			subtree: !0,
			attributes: !0,
			attributeFilter: [
				"hidden",
				"aria-hidden",
				"data-formie-conditionally-hidden",
				"data-formie-page-hidden",
				"data-formie-row-hidden",
				W
			]
		}), x(), v(), await e.emit("formie:module:conditions:init", { count: r.length }), Q.log("Module setup complete.", { entryCount: r.length }), { destroy: () => {
			c(), C.disconnect(), Q.log("Module destroy."), e.emit("formie:module:conditions:destroy", {});
		} };
	}
};
//#endregion
export { pe as conditionsModule };
