import { _ as e } from "./dist-DVk6DRWd.js";
import { f as t, o, u } from "./shared-x8Hp4G3Z.js";
// src/js/modules/fields/password-validation.ts
var i = "input[data-formie-password-input]", a = [
	"passwordMinLength",
	"passwordUppercase",
	"passwordLowercase",
	"passwordSpecialCharacter"
], n = "password-validation";
function s(e) {
	return e instanceof HTMLInputElement && e.matches(i);
}
function c(e) {
	return e.value === "";
}
var l = {
	moduleId: "formie:password-validation",
	version: 2,
	surfaces: [
		"server-rendered",
		"client-rendered",
		"cp-edit"
	],
	kind: "field",
	match: (e) => !!e.target.querySelector(`${i}[data-formie-password-min-length], ${i}[data-formie-password-require-uppercase], ${i}[data-formie-password-require-lowercase], ${i}[data-formie-password-require-special-character]`),
	setup: async (l) => {
		let r = o(l), d = Array.from((r || l.target).querySelectorAll(i)).filter((e) => e instanceof HTMLInputElement && (e.hasAttribute("data-formie-password-min-length") || e.hasAttribute("data-formie-password-require-uppercase") || e.hasAttribute("data-formie-password-require-lowercase") || e.hasAttribute("data-formie-password-require-special-character")));
		return function(o) {
			t(o, n, (t) => {
				t.addValidator("passwordMinLength", ({ input: t }) => {
					if (!s(t)) return !0;
					let o = function(e) {
						return parseInt(e.getAttribute("data-formie-password-min-length") || "", 10) || 0;
					}(t);
					return !o || c(t) ? !0 : e(t.value).graphemeCount >= o;
				}, ({ label: e, input: t, t: o }) => t.getAttribute("data-formie-validation-min-characters-message") || o("{label} must be no less than {min} characters.", {
					label: e,
					min: t.getAttribute("data-formie-password-min-length") || ""
				})), t.addValidator("passwordUppercase", ({ input: e }) => !s(e) || !e.hasAttribute("data-formie-password-require-uppercase") || c(e) ? !0 : /[A-Z]/.test(e.value), ({ label: e, input: t, t: o }) => t.getAttribute("data-formie-validation-password-uppercase-message") || o("{label} must contain at least one uppercase letter.", { label: e })), t.addValidator("passwordLowercase", ({ input: e }) => !s(e) || !e.hasAttribute("data-formie-password-require-lowercase") || c(e) ? !0 : /[a-z]/.test(e.value), ({ label: e, input: t, t: o }) => t.getAttribute("data-formie-validation-password-lowercase-message") || o("{label} must contain at least one lowercase letter.", { label: e })), t.addValidator("passwordSpecialCharacter", ({ input: e }) => !s(e) || !e.hasAttribute("data-formie-password-require-special-character") || c(e) ? !0 : /[^a-zA-Z0-9]/.test(e.value), ({ label: e, input: t, t: o }) => t.getAttribute("data-formie-validation-password-special-character-message") || o("{label} must contain at least one special character.", { label: e }));
			});
		}(l.form), await l.emit("formie:module:password-validation:init", { count: d.length }), { destroy: () => {
			(function(e) {
				u(e, n, a);
			})(l.form), l.emit("formie:module:password-validation:destroy", {});
		} };
	}
};
export { l as passwordValidationModule };
