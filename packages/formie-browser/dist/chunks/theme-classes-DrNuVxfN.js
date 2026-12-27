// src/js/theme/theme-classes.ts
var e = /* @__PURE__ */ new WeakMap(), t = "[data-formie-form], [data-formie], form";
function n(e) {
	return Array.from(new Set(e));
}
function r(t, r, i) {
	let a = function(e) {
		let t = {};
		return Object.entries(e || {}).forEach(([e, r]) => {
			let i = n(r ? (Array.isArray(r) ? r : [r]).flatMap((e) => String(e).split(/\s+/)).map((e) => e.trim()).filter(Boolean) : []);
			i.length && (t[e] = i);
		}), t;
	}(r), o = i || (t instanceof HTMLFormElement ? t : t.querySelector("form"));
	return e.set(t, a), o && e.set(o, a), a;
}
function i(n, r) {
	return function(n) {
		if (!n) return {};
		let r = e.get(n);
		if (r) return r;
		let i = n.closest(t);
		return i && e.get(i) || {};
	}(n)[r] || [];
}
function a(e, t, ...r) {
	let a = n(r.flatMap((e) => i(t, e)));
	a.length && e.classList.add(...a);
}
function o(e, t, ...r) {
	let a = n(r.flatMap((e) => i(t, e)));
	a.length && e.classList.remove(...a);
}
function s(e, t, n, r) {
	i(t, n).forEach((t) => {
		e.classList.toggle(t, r);
	});
}
export { s as a, o as i, i as n, r, a as t };
