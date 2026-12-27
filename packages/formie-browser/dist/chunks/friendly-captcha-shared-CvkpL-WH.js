import { i } from "./api-CQ0kJjZF.js";
import { n } from "./async-ZA9f-l6r.js";
// src/js/modules/captchas/friendly-captcha-shared.ts
function t(i) {
	let n = i.tokens.read();
	return n !== "" && !n.startsWith(".");
}
async function r(r, e = i) {
	let a = Date.now() + Math.max(e, 0);
	for (; !t(r);) {
		if (Date.now() >= a) return !1;
		await n(120);
	}
	return !0;
}
export { r as n, t };
