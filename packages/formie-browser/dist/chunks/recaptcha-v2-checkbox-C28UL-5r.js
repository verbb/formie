import { t } from "./api-CQ0kJjZF.js";
import { t as e } from "./recaptcha-shared-Drdts6uq.js";
// src/js/modules/captchas/recaptcha-v2-checkbox.ts
var n = t({
	moduleId: "formie:recaptcha-v2-checkbox",
	defaultPlaceholderSelector: "[data-recaptcha-placeholder]",
	defaultTokenFieldNames: ["g-recaptcha-response"],
	load: ({ options: t }) => e(t.provider),
	mount: ({ api: t, container: e, provider: n, services: r }) => new Promise((i) => {
		t.ready(() => {
			i(t.render(e, {
				sitekey: n.siteKey || "",
				theme: n.theme || "light",
				size: n.size || "normal",
				callback: (t) => {
					typeof t == "string" && t.trim() !== "" && r.tokens.write(t.trim()), r.errors.clear();
				},
				"expired-callback": () => {
					r.tokens.clear(), r.errors.clear();
				},
				"error-callback": () => {
					r.tokens.clear();
				}
			}));
		});
	}),
	challenge: ({ placeholder: t, services: e, stageCtx: n }) => {
		if (e.tokens.has()) return;
		let r = e.errors.getDefaultMessage();
		e.errors.show(r, t), n.abort(r);
	},
	reset: ({ api: t, widget: e, services: n }) => {
		t.reset(e), n.tokens.clear();
	},
	unmount: ({ api: t, widget: e, services: n }) => {
		t.reset(e), n.tokens.clear();
	}
});
export { n as recaptchaV2CheckboxModule };
