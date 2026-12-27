import { o as e, y as t } from "./dist-DVk6DRWd.js";
import { n, r, t as i } from "./field-references.keys-D1Woonva.js";
// src/js/utils/field-references.parser.ts
function a(e) {
	let n = String(e || "").trim(), i = t(n), a = n.startsWith("{"), o = i.isValid && i.target === "field";
	return {
		raw: n,
		target: o ? "field" : "",
		key: o ? r(i.identifier) : a ? "" : r(n),
		selector: i.selector,
		defaultValue: i.default,
		transforms: i.transformerId ? [{
			id: i.transformerId,
			params: i.transformerParams
		}] : [],
		isToken: a,
		isValid: a ? o : n !== ""
	};
}
function o(e) {
	let t = /* @__PURE__ */ new Map();
	return Array.from(e.querySelectorAll("[name]")).filter((e) => e instanceof HTMLInputElement || e instanceof HTMLTextAreaElement || e instanceof HTMLSelectElement).forEach((e) => {
		let r = n(e.name);
		r && function(e, t, n) {
			let r = t.trim(), i = String(n.name || "").trim();
			if (!r || !i) return;
			let a = e.get(r) || {
				key: r,
				names: [],
				inputs: []
			};
			a.names.includes(i) || a.names.push(i), a.inputs.includes(n) || a.inputs.push(n), e.set(r, a);
		}(t, r, e);
	}), t;
}
function s(e, t) {
	return e.get(r(t)) || null;
}
function c(n, r, i) {
	let a = n.trim().startsWith("{") ? n : `{field:${encodeURIComponent(r)}}`, o = t(a), s = `field:${o.identifier}`, c = o.selector ? `${s}:${o.selector}` : s, l = e(a, {
		definitions: { [s]: {
			id: s,
			selectors: o.selector ? [o.selector] : [],
			availability: {
				server: !0,
				browser: !0
			}
		} },
		values: { [c]: i }
	});
	return {
		key: r,
		value: l.diagnostic ? "" : l.value,
		found: !l.diagnostic,
		diagnostic: l.diagnostic
	};
}
function l(e, t) {
	let n = a(e), r = n.key, i = n.selector ? `${r}.${n.selector.replace(/:/g, ".")}` : r, o = n.isValid ? s(t, i) : null;
	return o ? c(e, r, (
	// src/js/utils/field-references.resolver.ts
	function(e) {
		if (!e.length) return "";
		let t = e[0];
		if (t instanceof HTMLSelectElement && t.multiple) return Array.from(t.selectedOptions).map((e) => e.value);
		if (e.some((e) => e instanceof HTMLInputElement && (e.type === "checkbox" || e.type === "radio"))) {
			let t = e.flatMap((e) => !(e instanceof HTMLInputElement) || !e.checked ? [] : [e.value]);
			return t.length > 1 ? t : t[0] || "";
		}
		return t.value;
	})(o.inputs)) : {
		key: r,
		value: "",
		found: !1,
		diagnostic: n.isValid ? n.selector ? "invalidSelector" : "missingField" : "invalidExpression"
	};
}
function u(e, t, n) {
	let r = a(e), o = r.key, l = r.selector ? `${o}.${r.selector.replace(/:/g, ".")}` : o, u = n ? s(n, l) : null;
	if (!r.isValid || n && !u) return {
		key: o,
		value: "",
		found: !1,
		diagnostic: r.isValid ? "missingField" : "invalidExpression"
	};
	let d = u?.names?.length ? u.names : [i(l)];
	if (!(u || d.some((e) => t.has(e) || t.has(`${e}[]`)))) return {
		key: o,
		value: "",
		found: !1,
		diagnostic: "missingField"
	};
	let f = d.flatMap((e) => [...t.getAll(e), ...t.getAll(`${e}[]`)]).map((e) => String(e ?? ""));
	return c(e, o, f.length > 1 ? f : f[0] ?? "");
}
export { a as i, l as n, o as r, u as t };
