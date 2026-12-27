import { t } from "./api-CQ0kJjZF.js";
import { n, t as e } from "./friendly-captcha-shared-CvkpL-WH.js";
// src/js/modules/captchas/friendly-captcha-v2.ts
var r = t({
	moduleId: "formie:friendly-captcha-v2",
	defaultPlaceholderSelector: "[data-friendly-captcha-placeholder]",
	defaultTokenFieldNames: ["frc-captcha-response"],
	load: async () => import("./sdk-BcNjpxrK.js"),
	mount: ({ api: t, container: n, provider: e, services: r }) => {
		let i = new t.FriendlyCaptchaSDK().createWidget({
			element: n,
			sitekey: e.siteKey || "",
			formFieldName: "frc-captcha-response",
			language: e.language,
			startMode: e.startMode || "none",
			theme: e.theme || "auto"
		});
		return i.addEventListener("frc:widget.complete", (t) => {
			let n = t.detail;
			typeof n?.response == "string" && n.response.trim() !== "" && r.tokens.write(n.response.trim()), r.errors.clear();
		}), i.addEventListener("frc:widget.expire", () => {
			r.tokens.clear(), r.errors.clear();
		}), i.addEventListener("frc:widget.error", (t) => {
			t.detail?.error && r.tokens.clear();
		}), i;
	},
	challenge: async ({ widget: t, placeholder: r, services: i, stageCtx: a }) => {
		if (!e(i) && (t.start(), !await n(i))) {
			let t = i.errors.getDefaultMessage();
			i.errors.show(t, r), a.abort(t);
		}
	},
	unmount: ({ widget: t, services: n }) => {
		t.destroy(), n.tokens.clear();
	}
});
export { r as friendlyCaptchaV2Module };
