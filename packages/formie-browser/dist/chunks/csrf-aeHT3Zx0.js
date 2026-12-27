// src/js/utils/csrf.ts
var e = "CRAFT_CSRF_TOKEN", t = "data-formie-csrf-param";
function n() {
	let e = globalThis.Craft?.csrfTokenName;
	return typeof e == "string" && e.trim() ? e.trim() : null;
}
function r(e, t) {
	let n = e.querySelector(`input[name="${typeof CSS < "u" && typeof CSS.escape == "function" ? CSS.escape(t) : t.replace(/\\/g, "\\\\").replace(/"/g, "\\\"")}"]`);
	return n instanceof HTMLInputElement ? n : null;
}
function i(i) {
	let a = function(i) {
		if (!i) return null;
		let a = i.querySelector("input[data-formie-csrf]");
		if (a instanceof HTMLInputElement && a.name.trim()) return a;
		if (i instanceof Element) {
			let e = i.getAttribute(t)?.trim();
			if (e) {
				let t = r(i, e);
				if (t) return t;
			}
		}
		let o = n();
		if (o) {
			let e = r(i, o);
			if (e) return e;
		}
		return r(i, e);
	}(i), o = a?.name?.trim() || "", s = a?.value?.trim() || "";
	return !o || !s ? null : {
		name: o,
		value: s
	};
}
function a(e, t) {
	let n = i(t);
	n && e.append(n.name, n.value);
}
function o(e, t) {
	let n = i(t);
	n && (e[n.name] = n.value);
}
function s(r, a) {
	let o = r.endsWith("[]") ? r.slice(0, -2) : r;
	if (!o) return !1;
	if (o === e) return !0;
	let s = n();
	if (s && o === s) return !0;
	if (a instanceof Element) {
		let e = a.getAttribute(t)?.trim();
		if (e && o === e) return !0;
	}
	let c = i(a);
	return !!c && o === c.name;
}
export { s as i, o as n, i as r, a as t };
