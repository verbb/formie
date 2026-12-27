import { f as e, r as t, u as n } from "./shared-x8Hp4G3Z.js";
import { t as r } from "./debug-y7L6bG3V.js";
// src/js/modules/fields/checkbox-radio.ts
var i = "[data-formie-checkboxes-field-layout], [data-formie-radio-field-layout]", a = "minmaxOptions", o = "otherOptionText", s = "data-formie-checkbox-radio-max-disabled", c = "checkbox-radio", l = "checkbox-radio", u = r("fields", "checkbox-radio");
function d(e) {
	return e.hasAttribute("data-checkbox-toggle") || e.hasAttribute("data-formie-checkbox-toggle");
}
function f(e) {
	let t = e(a);
	return !t || t === !0 || typeof t != "object" ? {
		min: null,
		max: null
	} : {
		min: typeof t.min == "number" ? t.min : null,
		max: typeof t.max == "number" ? t.max : null
	};
}
function p(e) {
	let t = [];
	return e.querySelectorAll("[data-formie-other-option-text]").forEach((e) => {
		if (!(e instanceof HTMLInputElement)) return;
		let n = e.closest("[data-formie-field-option]") ?? e.parentElement;
		if (!n) return;
		let r = n.querySelector("input[type=\"checkbox\"][data-formie-other-option], input[type=\"radio\"][data-formie-other-option]") ?? n.querySelector("input[type=\"checkbox\"], input[type=\"radio\"]");
		r instanceof HTMLInputElement && t.push({
			choiceInput: r,
			textInput: e
		});
	}), t;
}
function m(e) {
	p(e).forEach(({ choiceInput: e, textInput: t }) => {
		let n = e.checked;
		t.disabled = !n, n || (t.value = "");
	});
}
function h(e) {
	return Array.from(e.querySelectorAll("input[type=\"checkbox\"]")).filter((e) => e instanceof HTMLInputElement && !d(e)).filter((e) => e.checked).length;
}
function g(e) {
	if (!e.length) return;
	let t = e.some((e) => e.checked);
	e.forEach((e) => {
		t ? (e.removeAttribute("required"), e.setAttribute("aria-required", "false")) : (e.setAttribute("required", "true"), e.setAttribute("aria-required", "true"));
	});
}
function _(e) {
	let t = parseInt(e.closest("[data-formie-field-handle]")?.getAttribute("data-formie-max-options") || "", 10);
	if (!(t > 0)) return;
	let n = Array.from(e.querySelectorAll("input[type=\"checkbox\"]")).filter((e) => e instanceof HTMLInputElement && !d(e) && !(e.hasAttribute("data-formie-other-option") || e.closest("[data-formie-other-option]"))), r = n.filter((e) => e.checked).length >= t;
	n.forEach((e) => {
		let t = r && !e.checked, n = e.hasAttribute(s);
		t ? e.disabled || (e.disabled = !0, e.setAttribute(s, "true")) : n && (e.disabled = !1, e.removeAttribute(s));
	});
}
var v = {
	moduleId: `formie:${c}`,
	version: 2,
	surfaces: [
		"server-rendered",
		"client-rendered",
		"cp-edit"
	],
	kind: "field",
	match: (e) => e.target instanceof HTMLElement && (e.target.matches(i) || !!e.target.querySelector(i)),
	setup: async (r) => {
		if (!(r.target instanceof HTMLElement)) return;
		let s = r.target.matches(i) ? [r.target] : Array.from(r.target.querySelectorAll(i)).filter((e) => e instanceof HTMLElement);
		(function(t) {
			e(t, l, (e) => {
				e.addValidator(o, ({ field: e, getRule: t }) => !e || !t(o) || p(e).every(({ choiceInput: e, textInput: t }) => !e.checked || t.value.trim() !== ""), ({ field: e, label: t, t: n, getRule: r }) => {
					if (!e || !r(o)) return n("{label} is invalid.", { label: t });
					let i = p(e).find(({ choiceInput: e }) => e.checked)?.choiceInput.closest("[data-formie-field-option]")?.querySelector("[data-formie-field-option-label]")?.textContent?.trim() ?? t;
					return e.getAttribute("data-formie-validation-other-option-text-message") ?? n("Please enter a value for “{label}”.", { label: i });
				}), e.addValidator(a, ({ field: e, getRule: t }) => {
					if (!e || !t(a)) return !0;
					let n = h(e), { min: r, max: i } = f(t);
					return !(r !== null && n < r || i !== null && n > i);
				}, ({ field: e, label: t, t: n, getRule: r }) => {
					if (!e) return n("{label} is invalid.", { label: t });
					let i = h(e), { min: a, max: o } = f(r);
					return a !== null && i < a ? e.getAttribute("data-formie-validation-min-options-message") ?? n("{label} should contain at least {min, number} {min, plural, one{option} other{options}}.", {
						label: t,
						min: a
					}) : o !== null && i > o ? e.getAttribute("data-formie-validation-max-options-message") ?? n("{label} should contain at most {max, number} {max, plural, one{option} other{options}}.", {
						label: t,
						max: o
					}) : n("{label} is invalid.", { label: t });
				});
			});
		})(r.form), u.log("Module setup.", { fieldCount: s.length });
		let v = s.map((e) => function(e) {
			let n = Array.from(e.querySelectorAll("input[type=\"checkbox\"], input[type=\"radio\"]")).filter((e) => e instanceof HTMLInputElement);
			if (!n.length) return u.log("No checkbox/radio inputs found for field."), () => {};
			let r = n.filter((e) => e.type === "checkbox" && e.required), i = e.closest("form"), a = (t) => {
				queueMicrotask(() => {
					t.defaultPrevented || (g(r), _(e), m(e));
				});
			};
			i?.addEventListener("reset", a);
			let o = n.map((t) => {
				let n = t.type === "radio" ? "change" : "click", i = () => {
					t.type === "checkbox" && d(t) && function(e, t) {
						Array.from(e.querySelectorAll("input[type=\"checkbox\"]")).filter((e) => e instanceof HTMLInputElement && e !== t && !d(e)).forEach((e) => {
							(!e.disabled || e.checked) && (e.checked = t.checked, e.dispatchEvent(new Event("change", { bubbles: !0 })), e.dispatchEvent(new Event("input", { bubbles: !0 })));
						});
					}(e, t), g(r), _(e), queueMicrotask(() => {
						m(e);
					}), u.log("Input interaction processed.", {
						inputName: t.name,
						inputType: t.type,
						checked: t.checked
					});
				};
				return t.addEventListener(n, i), () => {
					t.removeEventListener(n, i);
				};
			}), s = function(e) {
				let t = p(e);
				if (!t.length) return () => {};
				let n = [];
				return Array.from(e.querySelectorAll("input[type=\"checkbox\"], input[type=\"radio\"]")).filter((e) => e instanceof HTMLInputElement && !d(e)).forEach((t) => {
					let r = () => {
						m(e);
					};
					t.addEventListener("change", r), n.push(() => {
						t.removeEventListener("change", r);
					});
				}), t.forEach(({ textInput: t }) => {
					let r = () => {
						m(e);
					};
					t.addEventListener("input", r), t.addEventListener("change", r), n.push(() => {
						t.removeEventListener("input", r), t.removeEventListener("change", r);
					});
				}), m(e), () => {
					n.forEach((e) => {
						e();
					});
				};
			}(e);
			return g(r), _(e), m(e), t(e, c, "init", { checkboxRadio: e }), () => {
				o.forEach((e) => {
					e();
				}), i?.removeEventListener("reset", a), s();
			};
		}(e));
		return await r.emit("formie:module:checkbox-radio:init", { count: s.length }), { destroy: () => {
			v.forEach((e) => {
				e();
			}), function(e) {
				n(e, l, [a, o]);
			}(r.form), u.log("Module destroy.", { fieldCount: s.length }), r.emit("formie:module:checkbox-radio:destroy", {});
		} };
	}
};
export { v as checkboxRadioModule };
