import { a, i, r, t } from "./api-CQ0kJjZF.js";
import { r as n, t as e } from "./scripts-BIizDW33.js";
// src/js/modules/captchas/hcaptcha.ts
async function o(i) {
	let t = typeof i.language == "string" && i.language.trim() !== "" ? i.language.trim() : "en", { async: o, defer: s } = r(i.loadingMethod), c = "FORMIE_HCAPTCHA_ONLOAD", l = window, u = l.hcaptcha;
	if (u) return u;
	let d = new Promise((a) => {
		l[c] = () => {
			delete l[c], a();
		};
	});
	return await n({
		id: "FORMIE_HCAPTCHA_SCRIPT",
		src: `https://js.hcaptcha.com/1/api.js?recaptchacompat=off&render=explicit&onload=FORMIE_HCAPTCHA_ONLOAD&hl=${encodeURIComponent(t)}`,
		async: o,
		defer: s
	}), await d, e("hcaptcha", a);
}
var s = t({
	moduleId: "formie:hcaptcha",
	defaultPlaceholderSelector: "[data-hcaptcha-placeholder]",
	defaultTokenFieldNames: ["h-captcha-response"],
	load: ({ options: a }) => o(a.provider),
	mount: ({ api: a, container: i, provider: r, services: t }) => a.render(i, {
		sitekey: r.siteKey || "",
		theme: r.theme || "light",
		size: r.size || "normal",
		callback: (a) => {
			typeof a == "string" && a.trim() !== "" && t.tokens.write(a.trim()), t.errors.clear();
		},
		"expired-callback": () => {
			t.tokens.clear(), t.errors.clear();
		},
		"chalexpired-callback": () => {
			t.tokens.clear(), t.errors.clear();
		},
		"error-callback": () => {
			t.tokens.clear();
		}
	}),
	challenge: ({ api: a, widget: r, placeholder: t, services: n, stageCtx: e }) => {
		if (!n.tokens.has()) return a.execute(r), n.tokens.wait(i).then((a) => {
			if (!a) {
				let a = n.errors.getDefaultMessage();
				n.errors.show(a, t), e.abort(a);
			}
		});
	},
	unmount: ({ api: a, widget: i, services: r }) => {
		a.reset(i), r.tokens.clear();
	}
});
export { s as hcaptchaModule };
