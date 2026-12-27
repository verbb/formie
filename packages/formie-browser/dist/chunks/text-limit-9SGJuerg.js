import { _ as e } from "./dist-DVk6DRWd.js";
import { f as t, o as n, u } from "./shared-x8Hp4G3Z.js";
import { t as i } from "./styles-C-gvCOA-.js";
import { i as a } from "./i18n-_3K79jcM.js";
// src/js/modules/fields/text-limit.ts
var o = "input[data-formie-single-line-text-input], textarea[data-formie-multi-line-text-input]", s = [
	"textMinCharacterLimit",
	"textMaxCharacterLimit",
	"textMinWordLimit",
	"textMaxWordLimit"
], c = "text-limit", l = "data-formie-text-limit-allow-overtype", r = "{count, plural, one{character allowed} other{characters allowed}}", d = "{count, plural, one{character left} other{characters left}}", f = "{count, plural, one{character over limit} other{characters over limit}}", p = "{count, plural, one{word allowed} other{words allowed}}", m = "{count, plural, one{word left} other{words left}}", h = "{count, plural, one{word over limit} other{words over limit}}", g = /* @__PURE__ */ new WeakMap();
i("text-limit", ["@layer formie-theme{.formie-limit-number{font-weight:var(--formie-font-weight-semibold);color:var(--formie-color-text)}.formie-limit-number-error{color:var(--formie-color-danger)}}"]);
function _(e) {
	return e instanceof HTMLInputElement || e instanceof HTMLTextAreaElement;
}
function v(e, t) {
	return parseInt(e.getAttribute(t) || "", 10) || 0;
}
function y(e) {
	return e.hasAttribute(l);
}
function b(e) {
	return e.value === "";
}
function x(e, t, n, u, i) {
	let o = (i === "character" ? t.value === "" : t.value.trim() === "") ? "allowed" : n < 0 ? "over" : "left", s = o === "allowed" ? u : Math.abs(n), c = document.createElement("span");
	c.className = o === "over" ? "formie-limit-number formie-limit-number-error" : "formie-limit-number", c.textContent = String(s);
	let l = i === "character" ? o === "allowed" ? r : o === "over" ? f : d : o === "allowed" ? p : o === "over" ? h : m;
	e.replaceChildren(c, document.createTextNode(` ${a(l, { count: s })}`));
}
function S(t) {
	let n = v(t, "data-formie-max-chars"), u = v(t, "data-formie-max-words"), i = function(e) {
		if (g.has(e)) return g.get(e) || null;
		let t = e.closest("[data-formie-field-handle]");
		if (!t) return g.set(e, null), null;
		let n = t.querySelector("[data-formie-limit-text]");
		if (n) return g.set(e, n), n;
		let u = t.querySelector("[data-formie-field-control]"), i = document.createElement("div");
		return i.className = "formie-field-limit formie-limit-text", i.setAttribute("data-formie-field-limit", "true"), i.setAttribute("data-formie-limit-text", "true"), u?.parentElement ? u.insertAdjacentElement("afterend", i) : t.appendChild(i), g.set(e, i), i;
	}(t);
	if (!i) return;
	let a = e(t.value);
	n > 0 ? x(i, t, n - a.graphemeCount, n, "character") : u > 0 && x(i, t, u - a.wordCount, u, "word");
}
var C = {
	moduleId: "formie:text-limit",
	version: 2,
	surfaces: [
		"server-rendered",
		"client-rendered",
		"cp-edit"
	],
	kind: "field",
	match: (e) => !!e.target.querySelector(o),
	setup: async (i) => {
		let a = i.options || {}, r = n(i), d = Array.from((r || i.target).querySelectorAll(o)).filter((e) => (e instanceof HTMLInputElement || e instanceof HTMLTextAreaElement) && (e.hasAttribute("data-formie-min-chars") || e.hasAttribute("data-formie-max-chars") || e.hasAttribute("data-formie-min-words") || e.hasAttribute("data-formie-max-words"))), f = d.filter((e) => e.hasAttribute("data-formie-max-chars") || e.hasAttribute("data-formie-max-words"));
		a.allowOvertype && d.forEach((e) => {
			e.setAttribute(l, "true");
		}), function(n) {
			t(n, c, (t) => {
				t.addValidator("textMinCharacterLimit", ({ input: t }) => {
					if (!_(t)) return !0;
					let n = v(t, "data-formie-min-chars");
					return !n || b(t) ? !0 : e(t.value).graphemeCount >= n;
				}, ({ label: e, input: t, t: n }) => t.getAttribute("data-formie-validation-min-characters-message") || n("{label} must be no less than {min} characters.", {
					label: e,
					min: t.getAttribute("data-formie-min-chars") || ""
				})), t.addValidator("textMaxCharacterLimit", ({ input: t }) => {
					if (!_(t) || y(t)) return !0;
					let n = v(t, "data-formie-max-chars");
					return !n || b(t) ? !0 : e(t.value).graphemeCount <= n;
				}, ({ label: e, input: t, t: n }) => t.getAttribute("data-formie-validation-max-characters-message") || n("{label} must be no greater than {max} characters.", {
					label: e,
					max: t.getAttribute("data-formie-max-chars") || ""
				})), t.addValidator("textMinWordLimit", ({ input: t }) => {
					if (!_(t)) return !0;
					let n = v(t, "data-formie-min-words");
					return !n || t.value.trim() === "" || e(t.value).wordCount >= n;
				}, ({ label: e, input: t, t: n }) => t.getAttribute("data-formie-validation-min-words-message") || n("{label} must be no less than {min} words.", {
					label: e,
					min: t.getAttribute("data-formie-min-words") || ""
				})), t.addValidator("textMaxWordLimit", ({ input: t }) => {
					if (!_(t) || y(t)) return !0;
					let n = v(t, "data-formie-max-words");
					return !n || t.value.trim() === "" || e(t.value).wordCount <= n;
				}, ({ label: e, input: t, t: n }) => t.getAttribute("data-formie-validation-max-words-message") || n("{label} must be no greater than {max} words.", {
					label: e,
					max: t.getAttribute("data-formie-max-words") || ""
				}));
			});
		}(i.form);
		let p = f.map((e) => {
			let t = () => {
				S(e);
			};
			return e.addEventListener("input", t), e.addEventListener("change", t), S(e), () => {
				e.removeEventListener("input", t), e.removeEventListener("change", t);
			};
		}), m = (e) => {
			queueMicrotask(() => {
				e.defaultPrevented || f.forEach(S);
			});
		};
		return i.form?.addEventListener("reset", m), await i.emit("formie:module:text-limit:init", { count: d.length }), { destroy: () => {
			i.form?.removeEventListener("reset", m), p.forEach((e) => {
				e();
			}), a.allowOvertype && d.forEach((e) => {
				e.removeAttribute(l);
			}), function(e) {
				u(e, c, s);
			}(i.form), i.emit("formie:module:text-limit:destroy", {});
		} };
	}
};
export { C as textLimitModule };
