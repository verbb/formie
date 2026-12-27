import { t } from "./api-CQ0kJjZF.js";
import { n, t as e } from "./recaptcha-shared-Drdts6uq.js";
// src/js/modules/captchas/recaptcha-v3.ts
var r = t({
	moduleId: "formie:recaptcha-v3",
	defaultPlaceholderSelector: "[data-recaptcha-placeholder]",
	defaultTokenFieldNames: ["g-recaptcha-response"],
	load: ({ options: t }) => e(t.provider),
	mount: ({ api: t, container: e, provider: r, services: i }) => new Promise((a, o) => {
		n(t, async () => {
			a(t.render(e, {
				sitekey: r.siteKey || "",
				size: "invisible",
				badge: r.badge || "bottomright",
				theme: r.theme || "light",
				"expired-callback": () => i.tokens.clear(),
				"error-callback": () => i.tokens.clear()
			}));
		}).catch(o);
	}),
	challenge: async ({ api: t, widget: e, provider: r, placeholder: i, services: a, stageCtx: o }) => {
		if (!a.tokens.has() && (await n(t, async () => {
			let n = await t.execute(e, { action: r.action || "submit" });
			typeof n == "string" && n.trim() !== "" && a.tokens.write(n.trim());
		}), !await a.tokens.wait(12e4))) {
			let t = a.errors.getDefaultMessage();
			a.errors.show(t, i), o.abort(t);
		}
	},
	reset: ({ api: t, widget: n, services: e }) => {
		t.reset(n), e.tokens.clear();
	},
	unmount: ({ api: t, widget: n, services: e }) => {
		t.reset(n), e.tokens.clear();
	}
});
export { r as recaptchaV3Module };
