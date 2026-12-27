import { r } from "./scripts-BIizDW33.js";
import { r as t } from "./async-ZA9f-l6r.js";
import { a, r as e } from "./api-CQ0kJjZF.js";
// src/js/modules/captchas/recaptcha-shared.ts
async function i(i, n = !1, o) {
	let s = typeof i.language == "string" && i.language.trim() !== "" ? i.language.trim() : "en", { async: c, defer: l } = e(i.loadingMethod), u = n ? "https://www.google.com/recaptcha/enterprise.js" : "https://www.recaptcha.net/recaptcha/api.js", d = typeof o == "string" && o.trim() !== "" ? o.trim() : "explicit", f = new URL(u);
	f.searchParams.set("render", d), f.searchParams.set("hl", s), d !== "explicit" && typeof i.badge == "string" && i.badge.trim() !== "" && f.searchParams.set("badge", i.badge.trim());
	let p = () => {
		let r = window.grecaptcha, t = n ? r?.enterprise : r;
		return r && t && typeof t.ready == "function" && typeof t.execute == "function" && typeof t.render == "function" ? r : null;
	};
	return p() || (await r({
		id: n ? "FORMIE_RECAPTCHA_ENTERPRISE_SCRIPT" : "FORMIE_RECAPTCHA_SCRIPT",
		src: f.toString(),
		async: c,
		defer: l
	}), t(p, { timeoutMs: a }));
}
function n(r, t, a = !1) {
	let e = a ? r.enterprise : r;
	return new Promise((r, a) => {
		try {
			if (!e) throw Error("The reCAPTCHA API is unavailable.");
			e.ready(() => {
				Promise.resolve(t()).then(r).catch(a);
			});
		} catch (r) {
			a(r);
		}
	});
}
export { n, i as t };
