import { a, t } from "./api-CQ0kJjZF.js";
import { i } from "./scripts-BIizDW33.js";
// src/js/modules/captchas/captcha-eu.ts
async function r(t) {
	let r = String(t.endPoint || "https://www.captcha.eu").trim().replace(/\/+$/, "");
	return i("KROT", {
		id: "FORMIE_CAPTCHA_EU_SCRIPT",
		src: `${r}/sdk.js`,
		async: !0,
		defer: !0,
		timeoutMs: a
	});
}
var n = t({
	moduleId: "formie:captcha-eu",
	defaultPlaceholderSelector: "[data-captcha-eu-placeholder]",
	defaultTokenFieldNames: ["captcha-eu-token"],
	load: ({ options: a }) => r(a.provider),
	mount: ({ api: a, container: t, provider: i, services: r }) => (a.init(), a.setup(String(i.publicKey || "")), i.mode === "invisible" || (a.WidgetV2.render(t), a.on("CPT_OK", (a) => {
		r.tokens.write(JSON.stringify(a.detail || {}), { container: t }), r.errors.clear();
	}, t), a.on("CPT_EXPIRED", () => {
		r.tokens.clear(), r.errors.clear();
	}, t)), t),
	challenge: async ({ api: a, widget: t, placeholder: i, provider: r, services: n, stageCtx: e }) => {
		if (r.mode === "invisible") {
			n.tokens.clear();
			try {
				let i = await a.getSolution();
				n.tokens.write(JSON.stringify(i || {}), { container: t });
			} catch {}
		}
		if (!await n.tokens.wait()) {
			let a = n.errors.getDefaultMessage();
			n.errors.show(a, i), e.abort(a);
		}
	}
});
export { n as captchaEuModule };
