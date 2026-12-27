import { n as l } from "./theme-classes-DrNuVxfN.js";
import { n as ne, r as n } from "./submit-lock-BMTGn0ZJ.js";
import { d as r, n as i, p as a, r as o } from "./dist-DVk6DRWd.js";
import { i as s } from "./shared-x8Hp4G3Z.js";
import { t as c } from "./field-references.keys-D1Woonva.js";
import { t as e } from "./debug-y7L6bG3V.js";
import { a as u } from "./event-names-so_z5rHR.js";
// src/js/modules/fields/conditions/config.ts
var d = "[data-formie-conditions]";
function f(e) {
	if (!e || typeof e != "object") return null;
	let t = e.transformerParams, n = e.elementValues;
	return {
		raw: typeof e.raw == "string" ? e.raw : "",
		target: typeof e.target == "string" ? e.target : "",
		handle: typeof e.domHandle == "string" ? e.domHandle : typeof e.handle == "string" ? e.handle : "",
		selector: typeof e.selector == "string" ? e.selector : "",
		defaultValue: typeof e.defaultValue == "string" ? e.defaultValue : "",
		transformerId: typeof e.transformerId == "string" ? e.transformerId : "",
		transformerParams: t && typeof t == "object" ? Object.fromEntries(Object.entries(t).map(([e, t]) => [e, String(t ?? "")])) : {},
		isValid: e.isValid !== !1,
		...n && typeof n == "object" ? { elementValues: Object.fromEntries(Object.entries(n).map(([e, t]) => [e, String(t ?? "")])) } : {}
	};
}
function p(e) {
	let t = Array.from(e.querySelectorAll(d));
	return e.matches("[data-formie-conditions]") ? [e, ...t] : t;
}
// src/js/modules/fields/conditions/effects.ts
var m = "data-formie-conditions-disabled", h = "data-formie-preserve-disabled", g = "data-formie-conditionally-hidden", _ = "data-formie-page-hidden", v = "fui-cp-muted-conditional-field", y = "fui-cp-muted-conditional-field--expanded", b = "data-formie-cp-muted", x = "data-formie-row-hidden", S = "data-formie-field-count", C = "[data-formie-row], [data-formie-subfield-row], [data-formie-nested-field-row]", w = ":scope > [data-formie-field]";
function T(e) {
	e.querySelectorAll("input, select, textarea").forEach((e) => {
		(e instanceof HTMLInputElement || e instanceof HTMLSelectElement || e instanceof HTMLTextAreaElement) && (e instanceof HTMLInputElement && (e.type === "checkbox" || e.type === "radio" ? e.checked = !1 : e.type !== "hidden" && (e.value = "")), e instanceof HTMLSelectElement && (e.multiple ? Array.from(e.options).forEach((e) => {
			e.selected = !1;
		}) : e.value = ""), e instanceof HTMLTextAreaElement && (e.value = ""));
	}), e.dispatchEvent(new CustomEvent("formie:field:clear", { bubbles: !0 }));
}
var E = "button[type=\"submit\"], button[data-formie-action], input[type=\"submit\"]";
function D(e, t) {
	if (!(e instanceof HTMLButtonElement || e instanceof HTMLInputElement)) return;
	let r = n(e) ? ne : "disabled";
	t ? (e.hasAttribute(m) || (e.hasAttribute(r) && e.setAttribute(h, "true"), e.setAttribute(m, "true")), e.setAttribute(r, "true")) : e.hasAttribute(m) && (e.hasAttribute(h) ? (e.setAttribute(r, "true"), e.removeAttribute(h)) : e.removeAttribute(r), e.removeAttribute(m));
}
function O(e, t) {
	e.matches(E) && D(e, t), e.querySelectorAll(E).forEach((e) => {
		D(e, t);
	}), e.querySelectorAll("input, textarea, select").forEach((e) => {
		t ? (e.hasAttribute(m) || (e.hasAttribute("disabled") && e.setAttribute(h, "true"), e.setAttribute(m, "true")), e.setAttribute("disabled", "true")) : e.hasAttribute(m) && (e.hasAttribute(h) ? (e.setAttribute("disabled", "true"), e.removeAttribute(h)) : e.removeAttribute("disabled"), e.removeAttribute(m));
	});
}
function k(e) {
	let t = l(e, "rowHidden"), n = Array.from(e.querySelectorAll(w)).filter((e) => !e.hasAttribute(g) && !e.hasAttribute(_) && !e.hasAttribute(x) && !e.hasAttribute("hidden")).length;
	if (n > 0) {
		let r = String(n);
		e.getAttribute(S) !== r && e.setAttribute(S, r), e.hasAttribute(x) && e.removeAttribute(x), e.classList.remove(...t);
	} else e.hasAttribute(S) && e.removeAttribute(S), e.hasAttribute(x) || e.setAttribute(x, "true"), e.classList.add(...t);
}
function A(e) {
	e.removeAttribute(b), e.classList.remove(v), e.classList.remove(y);
}
function j(e) {
	e.removeAttribute(g), e.classList.remove(...l(e, "conditionalHidden"));
}
function M(e) {
	let t = e.closest(C);
	for (; t;) k(t), t = t.parentElement?.closest(C) || null;
}
function N(e, t, n, r = {}) {
	if (r.disabledOnly) {
		let r = e.hasAttribute("data-formie-conditionally-disabled") !== t;
		return e.toggleAttribute("data-formie-conditionally-disabled", t), O(e, t), t && n && r && T(e), r;
	}
	if (r.displayMode === "muted") return function(e, t) {
		let n = !1;
		return t ? ((e.hasAttribute(g) || e.hasAttribute(_)) && (j(e), n = !0), e.hasAttribute(b) || (e.setAttribute(b, "true"), n = !0), e.classList.contains(v) || (e.classList.add(v), n = !0)) : ((e.hasAttribute(b) || e.classList.contains(v) || e.classList.contains(y)) && (A(e), n = !0), (e.hasAttribute(g) || e.hasAttribute(_)) && (j(e), n = !0)), M(e), n;
	}(e, t);
	let i = !1;
	return (e.hasAttribute(b) || e.classList.contains(v) || e.classList.contains(y)) && (A(e), i = !0), i = function(e, t) {
		let n = g, r = l(e, "conditionalHidden"), i = e.hasAttribute(n);
		return t ? (i || e.setAttribute(n, "true"), e.classList.add(...r)) : (i && e.removeAttribute(n), e.classList.remove(...r)), i !== t;
	}(e, t) || i, O(e, t), M(e), t && n && i && T(e), i;
}
// src/js/modules/fields/conditions/references.ts
var P = "input, select, textarea", F = "[data-formie-repeater-item], [data-formie-table-row]";
function I(e) {
	return e instanceof HTMLInputElement || e instanceof HTMLSelectElement || e instanceof HTMLTextAreaElement;
}
function L(e) {
	return e.closest(F);
}
function R(e, t) {
	let n = L(e);
	if (!n) return t;
	let r = t.filter((e) => L(e) === n);
	return r.length ? r : t;
}
function z(e) {
	return !e.source?.target || !e.source.handle ? null : e.source.target === "field" || e.source.target === "submission" ? e.source : null;
}
function B(e, t, n) {
	let r = z(n);
	if (!r || r.target !== "field" || !r.handle) return [];
	let i = s(r.handle), a = !!r.transformerParams.scope, o = Array.from(e.querySelectorAll(`[data-formie-field-handle="${i}"]`));
	if (o.length) return (a ? o : R(t, o)).flatMap((e) => function(e, t) {
		if (!t) return e;
		let n = e.filter((e) => function(e, t) {
			if (!t) return !0;
			let n = t.split(/[.:]/).filter(Boolean);
			if (!n.length) return !0;
			let r = function(e) {
				let t = e.getAttribute("name") || "";
				return Array.from(t.matchAll(/\[([^\]]+)\]/g)).map((e) => e[1] || "").filter(Boolean);
			}(e);
			return r.length < n.length ? !1 : n.every((e, t) => r[r.length - n.length + t] === e);
		}(e, t));
		return n.length ? n : e;
	}(function(e) {
		return Array.from(e.querySelectorAll(P)).filter((e) => I(e) && !!e.name);
	}(e), r.selector));
	let l = c(r.handle), u = s(l), d = Array.from(e.querySelectorAll(`[name="${u}"]`)).filter((e) => I(e)), f = Array.from(e.querySelectorAll(`[name="${u}[]"]`)).filter((e) => I(e));
	if (d.length || f.length) return a ? [...d, ...f] : R(t, [...d, ...f]);
	if (!r.handle.includes("__ROW__")) return [];
	let p = function(e) {
		let t = e.querySelector(P);
		if (!t) return null;
		let n = t.getAttribute("name") || "", r = Array.from(n.matchAll(/\[(\d+)\]/g));
		return r.length && r[r.length - 1]?.[1] || null;
	}(t);
	if (p && !a) {
		let t = c(r.handle.replace(/__ROW__/g, p)), n = s(t), i = Array.from(e.querySelectorAll(`[name="${n}"]`)).filter((e) => I(e)), a = Array.from(e.querySelectorAll(`[name="${n}[]"]`)).filter((e) => I(e));
		if (i.length || a.length) return [...i, ...a];
	}
	if (!a) return [];
	let m = c(r.handle).replace(/[.*+?^${}()|[\]\\]/g, "\\$&").replace(/__ROW__/g, "\\d+"), h = new RegExp(m);
	return Array.from(e.querySelectorAll("[name]")).filter((e) => I(e) && h.test(e.getAttribute("name") || ""));
}
// src/js/modules/fields/conditions/submission-context.ts
var V = "data-formie-submission", H = "formie:submission-context-change";
function U(e) {
	return !!e && typeof e == "object" && !Array.isArray(e);
}
function W(e, t = e) {
	return t.closest(`[${V}]`) || (e instanceof Element && e.hasAttribute("data-formie-submission") ? e : e.querySelector(`[${V}]`));
}
function G(e, t = e) {
	let n = W(e, t)?.getAttribute(V);
	if (!n) return {};
	try {
		let e = JSON.parse(n);
		return U(e) ? Object.fromEntries(Object.entries(e).map(([e, t]) => [e, t == null ? "" : String(t)])) : {};
	} catch (e) {
		return console.error("[formie] Invalid submission context JSON.", e), {};
	}
}
function K(e, t, n = e) {
	let r = G(e, n), i = String(t.handle || "").trim(), a = "";
	return i !== "" && (a = Object.prototype.hasOwnProperty.call(r, i) ? r[i] ?? "" : r[`submission${i.charAt(0).toUpperCase()}${i.slice(1)}`] ?? ""), a === "" && t.defaultValue && (a = t.defaultValue), [a];
}
function q(e, t = "") {
	let n = e[0];
	if (!n) return [];
	if (n instanceof HTMLInputElement) {
		if (n.type === "checkbox" || n.type === "radio") {
			let n = e.filter((e) => e instanceof HTMLInputElement && e.checked);
			return t === "label" ? n.map((e) => (e.id ? e.ownerDocument.querySelector(`label[for="${e.id}"]`)?.textContent?.trim() : "") || e.closest("label")?.textContent?.trim() || "").filter(Boolean) : n.map((e) => e.value);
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
		let r = e.name || `__condition_input_${t}`, i = n.get(r) || [];
		i.push(e), n.set(r, i);
	});
	let r = Array.from(n.values()).flatMap((e) => q(e, t?.selector || ""));
	return (r.length === 0 || r.every((e) => e === "")) && t?.defaultValue ? [t.defaultValue] : r;
}
function X(e, t, n, r) {
	if (t?.transformerParams.scope) {
		let i = /* @__PURE__ */ new Map();
		for (let t of e) {
			let e = t.name.match(/\[([0-9]+)\]/)?.[1];
			e != null && i.set(e, [...i.get(e) ?? [], t]);
		}
		let a = [...i.values()].map((e) => X(e, {
			...t,
			transformerParams: {}
		}, n === "collection" ? e.length > 1 ? "collection" : "text" : n)), s = o(a, t.transformerParams, r);
		return s.diagnostic ? { conditionDiagnostic: s.diagnostic } : t.transformerParams.scope === "rows" && !Array.isArray(s.value) ? [s.value] : s.value;
	}
	if (n === "boolean") {
		let t = e.find((e) => e instanceof HTMLInputElement && e.type === "checkbox");
		if (t) return t.checked;
	}
	if ([
		"date",
		"time",
		"datetime"
	].includes(n)) {
		let t = {};
		for (let n of e) {
			let e = n.name.match(/\[(year|month|day|hour|minute|second|ampm|timezone)\]$/)?.[1];
			e && n.value !== "" && (t[e] = n.value);
		}
		if (Object.keys(t).length) return t;
	}
	let i = Y(e, t);
	return n === "collection" ? i.filter((e) => e !== "") : i[0] ?? null;
}
// src/js/modules/fields/conditions/evaluator.ts
var Z = "[data-formie-conditionally-hidden], [data-formie-conditionally-disabled], [data-formie-conditions-disabled]";
function ee(e) {
	return !e.closest(Z);
}
function te(e, t, n = {}) {
	let o = n.root, s = n.from || o, c = e.conditions.map((e) => {
		let n = t(e), i = n.filter(ee), c = z(e), l = c?.target === "submission" && o && s ? K(o, c, s) : Y(i, c);
		if (e.browserSafe === !1 || c?.transformerId || c?.isValid === !1 || !n.length && c?.target !== "submission") return {
			value: null,
			diagnostics: [{ code: "unresolvedReference" }]
		};
		if (c?.elementValues) {
			let t = a(l, c.elementValues) ?? (c.defaultValue || null);
			return r(e.condition, t, e.value, Array.isArray(t) ? "collection" : e.valueType ?? "text");
		}
		let u = e.valueType ?? (l.length > 1 ? "collection" : "text"), d = c?.target === "submission" ? u === "collection" ? l : l[0] ?? null : X(i, c, u, Number(s?.querySelector("input,select,textarea")?.getAttribute("name")?.match(/\[([0-9]+)\]/)?.[1]));
		return d && typeof d == "object" && "conditionDiagnostic" in d ? {
			value: null,
			diagnostics: [{ code: String(d.conditionDiagnostic) }]
		} : r(e.condition, d, e.value, u);
	});
	return i(e, c);
}
// src/js/modules/fields/conditions.ts
var Q = e("conditions");
function $(e) {
	let t = /* @__PURE__ */ new Set();
	return e.filter((e) => !t.has(e) && (t.add(e), !0));
}
var t = {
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
		let n = [], r = [], i = /* @__PURE__ */ new Set(), a = !1, o = !1, s = () => {
			n.forEach((e) => {
				e();
			}), n.length = 0;
		}, c = (e) => {
			let t = new Map(e.map((e) => [e.node, e])), n = /* @__PURE__ */ new Set(), r = [], a = [];
			i = /* @__PURE__ */ new Set();
			let o = (e) => {
				if (n.has(e.node)) return;
				let s = r.indexOf(e.node);
				if (s >= 0) {
					r.slice(s).forEach((e) => i.add(e));
					return;
				}
				r.push(e.node);
				let c = (e) => {
					for (let n = e?.closest(d); n; n = n.parentElement?.closest(d)) {
						let e = t.get(n);
						e && o(e);
					}
				};
				c(e.node.parentElement), e.sourceInputs.forEach((e) => c(e)), r.pop(), n.add(e.node), a.push(e);
			};
			return e.forEach(o), i.size && Q.warn("Condition dependency cycle.", { count: i.size }), a;
		}, l = e.options?.cpDisplayMode === "muted" ? "muted" : "hide", m = !1, h = /* @__PURE__ */ new WeakSet(), g = () => {
			let n = !1;
			return r.forEach((r) => {
				let a = i.has(r.node) ? {
					finalResult: !1,
					shouldHide: ["show", "enable"].includes(r.settings.showRule),
					diagnostics: [{ code: "dependencyCycle" }]
				} : te(r.settings, (e) => B(t, r.node, e), {
					root: t,
					from: r.node
				}), o = r.node.hasAttribute("data-formie-page") ? "hide" : l, s = !h.has(r.node);
				h.add(r.node);
				let c = N(r.node, a.shouldHide, r.settings.clearOnHide && !s, {
					displayMode: o,
					disabledOnly: ["enable", "disable"].includes(r.settings.showRule)
				});
				n ||= c, Q.log("Condition evaluated.", {
					shouldHide: a.shouldHide,
					finalResult: a.finalResult,
					stateChanged: c
				}), e.emit("formie:conditions:evaluated", {
					node: r.node,
					shouldHide: a.shouldHide,
					finalResult: a.finalResult,
					clearOnHide: r.settings.clearOnHide,
					diagnostics: i.has(r.node) ? [{ code: "dependencyCycle" }] : []
				});
			}), n;
		}, _ = () => {
			if (!m) {
				m = !0;
				try {
					g();
				} finally {
					m = !1;
				}
			}
		}, v = () => {
			m || a || (a = !0, requestAnimationFrame(() => {
				a = !1, m || _();
			}));
		}, y = () => {
			if ($(r.flatMap((e) => e.sourceInputs)).forEach((e) => {
				let t = () => {
					v();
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
						v();
					}, 0);
				};
				e.form.addEventListener("reset", t);
				let r = u("reset");
				e.form.addEventListener(r, _), n.push(() => {
					e.form?.removeEventListener("reset", t), e.form?.removeEventListener(r, _);
				});
				let i = () => {
					v();
				};
				e.form.addEventListener(H, i), n.push(() => {
					e.form?.removeEventListener(H, i);
				});
			}
		}, b = () => {
			s(), r = c(p(t).flatMap((e) => {
				let n = function(e) {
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
				}(e);
				return n ? [{
					node: e,
					settings: n,
					sourceInputs: $(n.conditions.flatMap((n) => B(t, e, n)))
				}] : [];
			})), y(), Q.log("Rebuilt condition graph.", { entryCount: r.length }), v();
		}, x = () => {
			m || o || (o = !0, requestAnimationFrame(() => {
				o = !1, m || b();
			}));
		}, S = new MutationObserver((e) => {
			if (m) return;
			let t = e.some((e) => e.type === "childList" && (e.addedNodes.length > 0 || e.removedNodes.length > 0)), n = e.some((e) => e.type === "attributes");
			t ? x() : n && v();
		});
		return S.observe(t, {
			childList: !0,
			subtree: !0,
			attributes: !0,
			attributeFilter: [
				"hidden",
				"aria-hidden",
				"data-formie-conditionally-hidden",
				"data-formie-page-hidden",
				"data-formie-row-hidden",
				V
			]
		}), b(), _(), await e.emit("formie:module:conditions:init", { count: r.length }), Q.log("Module setup complete.", { entryCount: r.length }), { destroy: () => {
			s(), S.disconnect(), Q.log("Module destroy."), e.emit("formie:module:conditions:destroy", {});
		} };
	}
};
export { t as conditionsModule };
