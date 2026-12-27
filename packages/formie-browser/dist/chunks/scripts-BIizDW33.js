import { r } from "./async-ZA9f-l6r.js";
// src/js/utils/scripts.ts
var t = /* @__PURE__ */ new Map();
function n() {
	let r = document.querySelector("meta[property=\"csp-nonce\"], meta[name=\"csp-nonce\"]");
	return r && (r.nonce || r.getAttribute("nonce") || r.getAttribute("content")) || null;
}
async function e(t, n = 5e3) {
	return r(() => window[t] ?? null, {
		timeoutMs: n,
		intervalMs: 30
	});
}
async function i({ id: r, src: e, async: i = !0, defer: a = !0 }) {
	return document.getElementById(r) || (t.has(r) || t.set(r, new Promise((o, s) => {
		let c = document.createElement("script");
		c.id = r, c.src = e, c.async = i, c.defer = a;
		let l = n();
		l && c.setAttribute("nonce", l), c.onload = () => {
			o(c);
		}, c.onerror = () => {
			t.delete(r), s(/* @__PURE__ */ Error(`Failed to load external script: ${e}`));
		}, document.body.appendChild(c);
	})), t.get(r));
}
async function a(r, t) {
	return window[r] ?? (await i(t), e(r, t.timeoutMs));
}
export { a as i, n, i as r, e as t };
