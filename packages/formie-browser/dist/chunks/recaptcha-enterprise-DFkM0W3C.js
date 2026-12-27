import { t as e } from "./api-CQ0kJjZF.js";
import { n, t } from "./recaptcha-shared-Drdts6uq.js";
// src/js/modules/captchas/recaptcha-enterprise.ts
var r = e({
	moduleId: "formie:recaptcha-enterprise",
	defaultPlaceholderSelector: "[data-recaptcha-placeholder]",
	defaultTokenFieldNames: ["g-recaptcha-response"],
	load: ({ options: e }) => t(e.provider, !0, (e.provider.enterpriseType === "score" || e.provider.enterpriseType === "policy") && e.provider.siteKey || void 0),
	mount: ({ api: e, container: n, provider: t, services: r }) => {
		let i = e.enterprise || e;
		return new Promise((e) => {
			i.ready(() => {
				t.enterpriseType === "checkbox" ? e(i.render(n, {
					sitekey: t.siteKey || "",
					theme: t.theme || "light",
					badge: t.badge || "bottomright",
					size: t.size || "normal",
					action: t.action || "submit",
					callback: (e) => {
						typeof e == "string" && e.trim() !== "" && r.tokens.write(e.trim()), r.errors.clear();
					},
					"expired-callback": () => {
						r.tokens.clear(), r.errors.clear();
					},
					"error-callback": () => {
						r.tokens.clear();
					}
				})) : e(t.siteKey || `recaptcha-enterprise-${t.enterpriseType || "score"}`);
			});
		});
	},
	challenge: async ({ api: e, widget: t, provider: r, placeholder: i, services: a, stageCtx: o }) => {
		let s = e.enterprise || e;
		if (r.enterpriseType === "checkbox") {
			if (a.tokens.has()) return;
			let e = a.errors.getDefaultMessage();
			a.errors.show(e, i), o.abort(e);
		} else if (!a.tokens.has() && (await n(e, async () => {
			if (r.enterpriseType === "score" || r.enterpriseType === "policy") {
				let e = await s.execute(r.siteKey || "", { action: r.action || "submit" });
				typeof e == "string" && e.trim() !== "" && a.tokens.write(e.trim());
			} else s.execute(t);
		}, !0), !await a.tokens.wait(12e4))) {
			let e = a.errors.getDefaultMessage();
			a.errors.show(e, i), o.abort(e);
		}
	},
	reset: ({ api: e, widget: n, provider: t, services: r }) => {
		let i = e.enterprise || e;
		t.enterpriseType === "checkbox" && i.reset(n), r.tokens.clear();
	},
	unmount: ({ api: e, widget: n, provider: t, services: r }) => {
		let i = e.enterprise || e;
		t.enterpriseType === "checkbox" && i.reset(n), r.tokens.clear();
	}
});
export { r as recaptchaEnterpriseModule };
