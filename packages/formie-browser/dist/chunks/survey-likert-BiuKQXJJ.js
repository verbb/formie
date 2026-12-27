import { t } from "./_survey-presentations-CdnDqIGu.js";
import { t as e } from "./styles-C-gvCOA-.js";
import { t as n } from "./debug-y7L6bG3V.js";
// src/js/modules/fields/survey-likert.ts
var r = "[data-formie-likert-field-layout]", i = "survey-likert", a = n("fields", "survey-likert");
e(i, [t]);
var o = {
	moduleId: `formie:${i}`,
	version: 2,
	surfaces: [
		"server-rendered",
		"client-rendered",
		"cp-edit"
	],
	kind: "field",
	match: (t) => t.target instanceof HTMLElement && (t.target.matches(r) || !!t.target.querySelector(r)),
	setup: async (t) => {
		if (!(t.target instanceof HTMLElement)) return;
		let e = t.target.matches(r) ? [t.target] : Array.from(t.target.querySelectorAll(r)).filter((t) => t instanceof HTMLElement);
		return a.log("Module setup.", { fieldCount: e.length }), await t.emit("formie:module:survey-likert:init", { count: e.length }), { destroy: () => {
			a.log("Module destroy.", { fieldCount: e.length }), t.emit("formie:module:survey-likert:destroy", {});
		} };
	}
};
export { o as surveyLikertModule };
