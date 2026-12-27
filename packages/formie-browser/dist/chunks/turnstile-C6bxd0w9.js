import { a, i, o, r, t } from "./api-CQ0kJjZF.js";
import { i as e } from "./scripts-BIizDW33.js";
async function n(i) {
	let { async: o, defer: t } = r(i.loadingMethod);
	return e("turnstile", {
		id: "FORMIE_TURNSTILE_SCRIPT",
		src: "https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit",
		async: o,
		defer: t,
		timeoutMs: a
	});
}
var s = t({
	moduleId: "formie:turnstile",
	defaultPlaceholderSelector: "[data-turnstile-placeholder]",
	defaultTokenFieldNames: ["cf-turnstile-response"],
	load: ({ options: a }) => n(a.provider),
	mount: ({ api: a, container: i, provider: o, services: r }) => {
		let t = o.appearance || "always", e = o.execution || (t === "execute" ? "execute" : "render");
		return a.render(i, {
			sitekey: o.siteKey || "",
			theme: o.theme || "auto",
			size: o.size || "normal",
			appearance: t,
			execution: e,
			callback: (a) => {
				typeof a == "string" && a.trim() !== "" && r.tokens.write(a.trim()), r.errors.clear();
			},
			"expired-callback": () => {
				r.tokens.clear(), r.errors.clear();
			},
			"timeout-callback": () => {
				r.tokens.clear(), r.errors.clear();
			},
			"error-callback": () => {
				r.tokens.clear();
			}
		});
	},
	challenge: ({ api: a, widget: r, placeholder: t, services: e, provider: n, stageCtx: s }) => {
		if (!e.tokens.has()) return a.execute(r), e.tokens.wait((
		// src/js/modules/captchas/turnstile.ts
		function(a) {
			let r = a.appearance || "always";
			return (a.execution || (r === "execute" ? "execute" : "render")) === "execute" ? i : o;
		})(n)).then((a) => {
			if (!a) {
				let a = e.errors.getDefaultMessage();
				e.errors.show(a, t), s.abort(a);
			}
		});
	},
	unmount: ({ api: a, widget: i, services: o }) => {
		typeof a.remove == "function" ? a.remove(i) : a.reset(i), o.tokens.clear();
	}
});
export { s as turnstileModule };
