import { t } from "./api-CQ0kJjZF.js";
import { t as e } from "./recaptcha-shared-Drdts6uq.js";
// src/js/modules/captchas/recaptcha-v2-invisible.ts
async function n(t, e, n = 1e3) {
	let r = Date.now() + n;
	for (; Date.now() < r;) {
		let n = typeof t.getResponse == "function" ? t.getResponse(e) : "";
		if (typeof n == "string" && n.trim() !== "") return n.trim();
		await new Promise((t) => {
			window.setTimeout(t, 100);
		});
	}
}
var r = t({
	moduleId: "formie:recaptcha-v2-invisible",
	defaultPlaceholderSelector: "[data-recaptcha-placeholder]",
	defaultTokenFieldNames: ["g-recaptcha-response"],
	load: ({ options: t }) => e(t.provider),
	mount: ({ api: t, container: e, provider: n, services: r }) => new Promise((i) => {
		t.ready(() => {
			let a = t.render(e, {
				sitekey: n.siteKey || "",
				badge: n.badge || "bottomright",
				size: "invisible",
				callback: (e) => {
					let n = typeof e == "string" && e.trim() !== "" ? e.trim() : typeof t.getResponse == "function" ? t.getResponse(a) : "";
					n && r.tokens.write(n), r.errors.clear();
				},
				"expired-callback": () => {
					r.tokens.clear(), r.errors.clear();
				},
				"error-callback": () => {
					r.tokens.clear();
				}
			});
			i({ id: a });
		});
	}),
	challenge: async ({ api: t, widget: e, placeholder: r, services: i, stageCtx: a }) => {
		if (i.tokens.has()) return;
		t.execute(e.id);
		let o = await n(t, e.id);
		if (typeof o == "string" && o.trim() !== "" && i.tokens.write(o.trim()), !await i.tokens.wait(12e4)) {
			let t = i.errors.getDefaultMessage();
			i.errors.show(t, r), a.abort(t);
		}
	},
	unmount: ({ api: t, widget: e, services: n }) => {
		t.reset(e.id), n.tokens.clear();
	}
});
export { r as recaptchaV2InvisibleModule };
