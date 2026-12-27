import { t } from "./api-CQ0kJjZF.js";
import { n, t as e } from "./friendly-captcha-shared-CvkpL-WH.js";
// src/js/modules/captchas/friendly-captcha-v1.ts
var r = t({
	moduleId: "formie:friendly-captcha-v1",
	defaultPlaceholderSelector: "[data-friendly-captcha-placeholder]",
	defaultTokenFieldNames: ["frc-captcha-solution"],
	load: async () => import("./friendly-challenge-D4x4YRzA.js"),
	mount: ({ api: t, container: n, provider: e, services: r }) => {
		let i = e.theme || "auto", a = window.matchMedia?.("(prefers-color-scheme: dark)").matches ?? !1;
		return (i === "dark" || i === "auto" && a) && n.classList.add("dark"), new t.WidgetInstance(n, {
			sitekey: e.siteKey || "",
			startMode: e.startMode || "none",
			language: e.language || "en",
			solutionFieldName: "frc-captcha-solution",
			doneCallback: (t) => {
				typeof t == "string" && t.trim() !== "" && r.tokens.write(t.trim()), r.errors.clear();
			},
			errorCallback: () => {
				r.tokens.clear();
			}
		});
	},
	challenge: async ({ widget: t, placeholder: r, services: i, stageCtx: a }) => {
		if (!e(i) && (await t.start(), !await n(i))) {
			let t = i.errors.getDefaultMessage();
			i.errors.show(t, r), a.abort(t);
		}
	},
	unmount: ({ widget: t, services: n }) => {
		t.destroy(), n.tokens.clear();
	}
});
export { r as friendlyCaptchaV1Module };
