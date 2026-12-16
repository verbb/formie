import { a as e, t } from "./api-BPtH5RBA.js";
import { i as n } from "./scripts-Br6ohEoT.js";
//#region src/js/modules/captchas/captcha-eu.ts
async function r(t) {
	let r = String(t.endPoint || "https://www.captcha.eu").trim().replace(/\/+$/, "");
	return n("KROT", {
		id: "FORMIE_CAPTCHA_EU_SCRIPT",
		src: `${r}/sdk.js`,
		async: !0,
		defer: !0,
		timeoutMs: e
	});
}
var i = t({
	moduleId: "formie:captcha-eu",
	defaultPlaceholderSelector: "[data-captcha-eu-placeholder]",
	defaultTokenFieldNames: ["captcha-eu-token"],
	load: ({ options: e }) => r(e.provider),
	mount: ({ api: e, container: t, provider: n, services: r }) => (e.init(), e.setup(String(n.publicKey || "")), n.mode === "invisible" || (e.WidgetV2.render(t), e.on("CPT_OK", (e) => {
		r.tokens.write(JSON.stringify(e.detail || {}), { container: t }), r.errors.clear();
	}, t), e.on("CPT_EXPIRED", () => {
		r.tokens.clear(), r.errors.clear();
	}, t)), t),
	challenge: async ({ api: e, widget: t, placeholder: n, provider: r, services: i, stageCtx: a }) => {
		if (r.mode === "invisible") {
			i.tokens.clear();
			try {
				let n = await e.getSolution();
				i.tokens.write(JSON.stringify(n || {}), { container: t });
			} catch {}
		}
		if (!await i.tokens.wait()) {
			let e = i.errors.getDefaultMessage();
			i.errors.show(e, n), a.abort(e);
		}
	}
});
//#endregion
export { i as captchaEuModule };
