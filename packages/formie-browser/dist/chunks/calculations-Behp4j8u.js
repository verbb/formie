import { c as e, l as t, m as n, t as r, u as i } from "./dist-DVk6DRWd.js";
import { a, r as o } from "./shared-x8Hp4G3Z.js";
import { n as s, r as c } from "./field-references.resolver-Hs0Txy2V.js";
import { n as l, r as u, t as d } from "./field-references.keys-D1Woonva.js";
import { t as f } from "./debug-y7L6bG3V.js";
// src/js/utils/field-references.row-scope.ts
var p = /* @__PURE__ */ new Set([
	"first",
	"last",
	"index",
	"all",
	"count",
	"rows"
]);
function m(e) {
	return e.replace(/[.*+?^${}()|[\]\\]/g, "\\$&");
}
function h(e) {
	let t = u(e), n = t.split(".").filter(Boolean);
	return n.length < 2 ? {
		fieldKey: t,
		columnKey: n[n.length - 1] || ""
	} : n.length >= 3 && /^\d+$/.test(n[1] || "") ? {
		fieldKey: n[0] || "",
		columnKey: n.slice(2).join(".")
	} : {
		fieldKey: n[0] || "",
		columnKey: n.slice(1).join(".")
	};
}
function g(e, t, n) {
	let r = RegExp(`^${m(e)}\\.(\\d+)\\.${m(t)}$`);
	return [...n.keys()].filter((e) => r.test(e)).sort((e, t) => Number.parseInt(e.split(".")[1] || "0", 10) - Number.parseInt(t.split(".")[1] || "0", 10));
}
// src/js/modules/fields/calculations.ts
var _ = "input[data-formie-calculation-input]", v = "[data-formie-conditionally-hidden], [data-formie-conditionally-disabled], [data-formie-conditions-disabled]";
function y(e) {
	return {
		scope: e.scope,
		index: e.index,
		rows: e.rows,
		fieldKind: e.fieldKind
	};
}
var b = "calculations";
function x(e, t) {
	let n = u(e).split(".").filter(Boolean);
	return !t || n.length < 2 || n[0] !== t.handle || /^\d+$/.test(n[1] || "") ? e : [
		n[0],
		t.row,
		...n.slice(1)
	].join(".");
}
var S = f("fields", "calculations");
function C(e, n, r, a = null) {
	let o = c(e), l = {};
	return o.forEach((e, t) => {
		e.inputs = e.inputs.filter((e) => !e.closest(v)), e.inputs.length || o.delete(t);
	}), n.forEach(([e, n]) => {
		let r = y(n);
		if (String(r.scope || "").trim()) {
			let i = function(e, t, n) {
				let r = String(t.scope || "").trim().toLowerCase();
				if (!r || !p.has(r)) return s(e, n);
				let { fieldKey: i, columnKey: a } = h(e);
				if (!i || !a) return s(e, n);
				let o = g(i, a, n), c = o.map((e) => function(e, t) {
					return s(e, t).value;
				}(e, n));
				if (r === "count") return {
					key: `${i}.${a}`,
					value: String(o.length),
					found: !0
				};
				if (r === "first") return {
					key: o[0] || `${i}.0.${a}`,
					value: c[0] ?? "",
					found: o.length > 0
				};
				if (r === "last") return {
					key: o[o.length - 1] || `${i}.0.${a}`,
					value: c[c.length - 1] ?? "",
					found: o.length > 0
				};
				if (r === "index") {
					let e = Number.parseInt(String(t.index ?? "0"), 10);
					return {
						key: o[e] || `${i}.${e}.${a}`,
						value: c[e] ?? "",
						found: e >= 0 && e < o.length
					};
				}
				if (r === "all") {
					let e = c.flatMap((e) => Array.isArray(e) ? e : e === "" ? [] : [e]);
					return {
						key: `${i}.${a}`,
						value: e,
						found: e.length > 0
					};
				}
				if (r === "rows") {
					let e = function(e, t) {
						let n = String(e || "").trim().toLowerCase();
						if (!n || t <= 0) return [];
						if (n === "even") {
							let e = [];
							for (let n = 1; n <= t; n++) n % 2 == 0 && e.push(n - 1);
							return e;
						}
						if (n === "odd") {
							let e = [];
							for (let n = 1; n <= t; n++) n % 2 == 1 && e.push(n - 1);
							return e;
						}
						let r = n.match(/^every:(\d+)$/);
						if (r) {
							let e = Math.max(1, Number.parseInt(r[1] || "1", 10)), n = [];
							for (let r = 1; r <= t; r += e) n.push(r - 1);
							return n;
						}
						let i = [];
						return n.split(/\s*,\s*/).forEach((e) => {
							let n = e.trim();
							if (!n) return;
							let r = n.match(/^(\d+)\s*-\s*(\d+)$/);
							if (r) {
								let e = Number.parseInt(r[1] || "0", 10), n = Number.parseInt(r[2] || "0", 10);
								e > n && ([e, n] = [n, e]);
								for (let r = Math.max(1, e); r <= Math.min(t, n); r++) r >= 1 && r <= t && i.push(r - 1);
								return;
							}
							let a = Number.parseInt(n, 10);
							Number.isFinite(a) && a >= 1 && a <= t && i.push(a - 1);
						}), [...new Set(i)].sort((e, t) => e - t);
					}(String(t.rows || ""), o.length);
					if (e.length === 0) return {
						key: `${i}.${a}`,
						value: "",
						found: !1
					};
					if (e.length === 1) return {
						key: o[e[0]] || `${i}.${e[0]}.${a}`,
						value: c[e[0]] ?? "",
						found: !0
					};
					let n = e.flatMap((e) => {
						let t = c[e];
						return Array.isArray(t) ? t : t === "" ? [] : [t];
					});
					return {
						key: `${i}.${a}`,
						value: n,
						found: n.length > 0
					};
				}
				return s(e, n);
			}(n.sourceKey || "", r, o);
			l[e] = t(n, i.value);
			return;
		}
		let i = s(x(n.sourceKey || "", a), o);
		l[e] = t(n, i.value);
	}), i(l, r.formatting);
}
function w(e, t, n = null) {
	let r = c(e), i = /* @__PURE__ */ new Set();
	return t.forEach(([, e]) => {
		let t = y(e);
		if (String(t.scope || "").trim()) {
			(function(e, t, n) {
				let r = /* @__PURE__ */ new Set(), { fieldKey: i, columnKey: a } = h(e), o = String(t.scope || "").trim().toLowerCase();
				if (!i || !a || !p.has(o)) {
					let t = d(e);
					return t && (r.add(t), r.add(`${t}[]`)), r;
				}
				return g(i, a, n).forEach((e) => {
					let t = n.get(e);
					if (t?.names?.length) {
						t.names.forEach((e) => {
							r.add(e);
						});
						return;
					}
					let i = d(e);
					i && (r.add(i), r.add(`${i}[]`));
				}), r;
			})(e.sourceKey || "", t, r).forEach((e) => {
				i.add(e);
			});
			return;
		}
		let a = u(x(e.sourceKey || "", n)), o = r.get(a);
		if (o?.names?.length) {
			o.names.forEach((e) => {
				i.add(e);
			});
			return;
		}
		let s = d(a);
		s && (i.add(s), i.add(`${s}[]`));
	}), i;
}
var T = {
	moduleId: `formie:${b}`,
	version: 2,
	surfaces: [
		"server-rendered",
		"client-rendered",
		"cp-edit"
	],
	kind: "field",
	match: (e) => !!e.target.querySelector(_),
	setup: async (t) => {
		let i = t.options || {}, s = a(t);
		S.log("Module setup.", {
			fieldCount: s.length,
			formatting: i.formatting || null
		});
		let c = s.flatMap((a) => {
			let s = a.querySelector(_);
			return s instanceof HTMLInputElement ? [function(t, i, a, s) {
				let c = e(s), u = n(s), d = function(e) {
					let t = l(e.name).split(".").filter(Boolean);
					return t.length >= 3 ? {
						handle: t[0],
						row: t[1]
					} : null;
				}(a), f = /* @__PURE__ */ new Map(), p = null, m = !1, h = !1, g = !1, _ = () => {
					f.forEach((e, t) => {
						e.forEach((e, n) => {
							t.removeEventListener(n, e);
						});
					}), f.clear();
				}, v = (e) => {
					e && !m && queueMicrotask(() => {
						m || (a.dispatchEvent(new Event("input", { bubbles: !0 })), a.dispatchEvent(new Event("change", { bubbles: !0 })));
					});
				}, y = (e = !1) => {
					let n = C(t, u, s, d);
					S.log("Evaluate requested.", {
						fieldHandle: i.getAttribute("data-formie-field-handle") || null,
						isInit: e
					});
					let l = {
						calculations: a,
						init: e,
						formula: c,
						variables: n
					};
					if (o(i, b, "before-evaluate", l), !l.formula) {
						let e = a.value !== "";
						a.value = "", v(e);
					} else try {
						let t = r(l.formula, l.variables, s), n = {
							calculations: a,
							init: e,
							formula: l.formula,
							variables: l.variables,
							result: t
						};
						o(i, b, "after-evaluate", n);
						let c = typeof n.result == "string" || typeof n.result == "number" ? String(n.result) : "", u = a.value !== c;
						a.value = c, S.log("Evaluate complete.", {
							fieldHandle: i.getAttribute("data-formie-field-handle") || null,
							valueChanged: u,
							nextValue: c
						}), v(u);
					} catch (e) {
						let t = a.value !== "";
						console.error("[formie] Failed to evaluate calculation.", e), S.warn("Evaluate failed.", {
							fieldHandle: i.getAttribute("data-formie-field-handle") || null,
							error: e instanceof Error ? e.message : e
						}), a.value = "", v(t);
					}
				}, x = (e = !1) => {
					h || m || (h = !0, queueMicrotask(() => {
						h = !1, y(e);
					}));
				}, T = () => {
					_();
					let e = w(t, u, d);
					if (S.log("Binding variable watchers.", {
						fieldHandle: i.getAttribute("data-formie-field-handle") || null,
						watchCount: e.size
					}), !e.size) return;
					let n = (t) => {
						let n = t.target?.name || "";
						n && e.has(n) && (S.log("Source change detected.", {
							fieldHandle: i.getAttribute("data-formie-field-handle") || null,
							sourceName: n,
							eventType: t.type
						}), x(!1));
					};
					["input", "change"].forEach((e) => {
						t.addEventListener(e, n);
						let r = f.get(t) || /* @__PURE__ */ new Map();
						r.set(e, n), f.set(t, r);
					});
				}, E = () => {
					g || m || (g = !0, queueMicrotask(() => {
						g = !1, T(), x(!1);
					}));
				};
				return T(), (p = new MutationObserver(() => {
					E();
				})).observe(t, {
					childList: !0,
					subtree: !0
				}), y(!0), {
					destroy: () => {
						m = !0, p?.disconnect(), _();
					},
					reevaluate: () => x(!1)
				};
			}(t.root, a, s, i)] : [];
		}), u = t.on("formie:conditions:evaluated", () => {
			c.forEach((e) => e.reevaluate());
		});
		return await t.emit("formie:module:calculations:init", { count: c.length }), { destroy: () => {
			S.log("Module destroy.", { fieldCount: c.length }), u(), c.forEach((e) => {
				e.destroy();
			}), t.emit("formie:module:calculations:destroy", {});
		} };
	}
};
export { T as calculationsModule };
