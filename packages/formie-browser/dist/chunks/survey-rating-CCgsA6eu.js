import { t as e } from "./_survey-presentations-CdnDqIGu.js";
import { r } from "./shared-x8Hp4G3Z.js";
import { t as n } from "./styles-C-gvCOA-.js";
import { t } from "./debug-y7L6bG3V.js";
// src/js/modules/fields/survey-rating.ts
var i = "[data-formie-survey-rating]", a = "[data-formie-survey-rating-stars]", o = "[data-formie-rating-option]", s = "input[data-formie-rating-input]", c = "data-formie-rating-pressed-while-checked", l = "survey-rating", u = t("fields", "survey-rating");
n(l, [e]);
function d(e) {
	return Array.from(e.querySelectorAll(s)).filter((e) => e instanceof HTMLInputElement);
}
function f(e) {
	let r = d(e).findIndex((e) => e.checked);
	r >= 0 ? e.setAttribute("data-formie-rating-value", String(r + 1)) : e.removeAttribute("data-formie-rating-value");
}
var p = {
	moduleId: `formie:${l}`,
	version: 2,
	surfaces: [
		"server-rendered",
		"client-rendered",
		"cp-edit"
	],
	kind: "field",
	match: (e) => e.target instanceof HTMLElement && (e.target.matches(i) || !!e.target.querySelector(i)),
	setup: async (e) => {
		if (!(e.target instanceof HTMLElement)) return;
		let n = e.target.matches(i) ? [e.target] : Array.from(e.target.querySelectorAll(i)).filter((e) => e instanceof HTMLElement);
		u.log("Module setup.", { fieldCount: n.length });
		let t = n.map((e) => function(e) {
			let n = e.querySelector(a);
			if (!(n instanceof HTMLElement)) return u.warn("Missing rating stars container; skipping field."), () => {};
			let t = [], i = () => {
				n.removeAttribute("data-formie-rating-hover");
			}, p = (e) => {
				let r = Array.from(n.querySelectorAll(o)).indexOf(e);
				r >= 0 && n.setAttribute("data-formie-rating-hover", String(r + 1));
			};
			n.querySelectorAll(o).forEach((e) => {
				if (!(e instanceof HTMLElement)) return;
				let r = e.querySelector(s), n = () => {
					r instanceof HTMLInputElement && (r.checked ? r.setAttribute(c, "true") : r.removeAttribute(c));
				}, i = () => {
					p(e);
				};
				e.addEventListener("pointerdown", n), e.addEventListener("mouseenter", i), t.push(() => {
					e.removeEventListener("pointerdown", n), e.removeEventListener("mouseenter", i);
				});
			}), n.addEventListener("mouseleave", i), t.push(() => {
				n.removeEventListener("mouseleave", i);
			}), d(n).forEach((i) => {
				let a = (t) => {
					i.getAttribute(c) === "true" ? (t.preventDefault(), d(n).forEach((e) => {
						e.checked = !1, e.removeAttribute(c);
					}), f(n), r(e, l, "change", {
						ratingField: e,
						value: ""
					})) : (f(n), r(e, l, "change", {
						ratingField: e,
						value: i.checked ? i.value : ""
					}));
				};
				i.addEventListener("click", a), t.push(() => {
					i.removeEventListener("click", a), i.removeAttribute(c);
				});
			});
			let m = e.closest("form"), h = (e) => {
				queueMicrotask(() => {
					e.defaultPrevented || (i(), d(n).forEach((e) => e.removeAttribute(c)), f(n));
				});
			};
			return m?.addEventListener("reset", h), f(n), () => {
				m?.removeEventListener("reset", h), t.forEach((e) => {
					e();
				}), i(), n.removeAttribute("data-formie-rating-value");
			};
		}(e));
		return await e.emit("formie:module:survey-rating:init", { count: n.length }), { destroy: () => {
			t.forEach((e) => {
				e();
			}), u.log("Module destroy.", { fieldCount: n.length }), e.emit("formie:module:survey-rating:destroy", {});
		} };
	}
};
export { p as surveyRatingModule };
