import { c as e, d as t, n, r, s } from "./shared-x8Hp4G3Z.js";
import { t as a } from "./styles-C-gvCOA-.js";
import { n as o } from "./async-ZA9f-l6r.js";
import { t as i } from "./debug-y7L6bG3V.js";
// src/js/modules/fields/repeater.ts
var c = "[data-formie-repeater-field-layout]", l = "[data-formie-repeater-container]", u = "[data-formie-repeater-item]", d = "[data-formie-repeater-add]", f = "[data-formie-repeater-remove]", p = "data-formie-template-id", m = "repeater", h = i("fields", "repeater");
a(m, ["@layer formie-theme{.formie-repeater-container{gap:var(--formie-space-4);display:grid}.formie-repeater-item-wrapper{gap:var(--formie-space-4);padding:var(--formie-space-4);border:var(--formie-border-width) solid var(--formie-color-border-control);border-radius:var(--formie-radius-md);transition:border-color .15s,box-shadow .15s,background-color .15s;display:grid;position:relative}.formie-repeater-item-wrapper:focus-within{border-color:var(--formie-focus-ring-border-color);box-shadow:var(--formie-shadow-focus)}.formie-field-has-error .formie-repeater-item-wrapper{border-color:var(--formie-color-danger)}.formie-field-has-error .formie-repeater-item-wrapper:focus-within{box-shadow:var(--formie-shadow-danger-focus)}.formie-repeater-item-wrapper>.formie-repeater-remove-button{top:var(--formie-repeater-remove-button-top);right:var(--formie-repeater-remove-button-right);transform:var(--formie-repeater-remove-button-transform);font-size:0;line-height:0;position:absolute}.formie-button.formie-repeater-add-button{width:auto;max-width:100%;padding-left:var(--formie-repeater-add-button-padding-left);justify-content:center;justify-self:start;align-items:center;display:inline-flex;position:relative}.formie-button.formie-repeater-add-button:before{content:\"\";width:var(--formie-repeater-add-button-width);height:var(--formie-repeater-add-button-height);left:var(--formie-repeater-add-button-left);-webkit-mask-image:var(--formie-repeater-add-button-icon-mask);-webkit-mask-image:var(--formie-repeater-add-button-icon-mask);mask-image:var(--formie-repeater-add-button-icon-mask);background-color:currentColor;display:block;position:absolute;top:50%;transform:translateY(-50%);-webkit-mask-position:50%;mask-position:50%;-webkit-mask-size:contain;mask-size:contain;-webkit-mask-repeat:no-repeat;mask-repeat:no-repeat}}"]);
function g(e) {
	return e.querySelectorAll(u).length;
}
function _(e) {
	let t = Array.from(e?.querySelectorAll("input:not([type=\"hidden\"]), select, textarea, button, a[href], [role=\"button\"], [role=\"combobox\"], [role=\"textbox\"], [contenteditable=\"true\"]") || []).find((e) => e.tabIndex >= 0 && !e.matches(":disabled") && !e.closest("[hidden], [inert]") && e.getClientRects().length > 0);
	return t?.focus(), !!t;
}
function v(e, t) {
	if (!e) return;
	let n = parseInt(e.getAttribute("data-formie-max-rows") || "", 10);
	e.disabled = n > 0 && t >= n;
}
var y = {
	moduleId: `formie:${m}`,
	version: 2,
	surfaces: [
		"server-rendered",
		"client-rendered",
		"cp-edit"
	],
	kind: "field",
	match: (e) => e.target instanceof HTMLElement && (e.target.matches(c) || !!e.target.querySelector(c)),
	setup: async (a) => {
		if (!(a.target instanceof HTMLElement)) return;
		let i = a.target.matches(c) ? [a.target] : Array.from(a.target.querySelectorAll(c)).filter((e) => e instanceof HTMLElement), y = i.map((i) => function(a, i) {
			let c = a.matches(l) ? a : a.querySelector(l), y = a.querySelector(d);
			if (!(c instanceof HTMLElement)) return h.warn("Missing repeater container; skipping field."), () => {};
			let b = a.closest("form"), x = !1, S = 0, C = /* @__PURE__ */ new Map(), w = Array.from(a.querySelectorAll(u)).reduce((e, t) => {
				let n = parseInt(t.getAttribute("data-formie-repeater-item-id") || "", 10);
				return Number.isNaN(n) ? e : Math.max(e, n + 1);
			}, 0), T = () => {
				a.querySelectorAll(f).forEach((e) => {
					if (!(e instanceof HTMLElement) || C.has(e)) return;
					let t = (t) => {
						t.preventDefault();
						let n = e.closest(u);
						if (!(n instanceof HTMLElement)) return;
						let s = parseInt((y instanceof HTMLButtonElement ? y.getAttribute("data-formie-min-rows") : "") || "", 10);
						if (s > 0 && g(a) <= s) return;
						let o = n.contains(document.activeElement) && (!i || t instanceof MouseEvent && t.detail === 0), c = n.nextElementSibling, l = n.previousElementSibling;
						n.remove(), v(y instanceof HTMLButtonElement ? y : null, g(a)), o && !_(c) && !_(l) && y instanceof HTMLButtonElement && y.focus(), h.log("Row removed.", { rowCount: g(a) }), r(a, m, "remove", {
							repeater: a,
							row: n
						});
					};
					e.addEventListener("click", t), C.set(e, t);
				});
			}, E = async (t = !1) => {
				if (!(y instanceof HTMLButtonElement)) return;
				let n = y.getAttribute("data-formie-repeater-add");
				if (!n) {
					h.warn("Add handle missing.");
					return;
				}
				let i = y.getAttribute(p) || a.getAttribute(p), l = parseInt(y.getAttribute("data-formie-max-rows") || "", 10);
				if (l > 0 && g(a) >= l) return;
				let u = function(e, t) {
					return s(e, t);
				}(a, i);
				if (!u) {
					h.warn("Template not found for add action.", { handle: n });
					return;
				}
				let d = function(e, t) {
					let n = document.createElement("div");
					return n.innerHTML = e.replaceAll("__ROW__", String(t)).trim(), n.firstElementChild instanceof HTMLElement ? n.firstElementChild : null;
				}(e(u), w++);
				if (!d) {
					h.warn("Failed to build row from template.");
					return;
				}
				let f = S;
				c.appendChild(d), await o(50), !x && f === S && d.isConnected && (T(), t && document.activeElement === y && _(d), v(y, g(a)), h.log("Row appended.", { rowCount: g(a) }), r(a, m, "append", {
					repeater: a,
					row: d
				}), r(a, m, "init-row", {
					repeater: a,
					row: d
				}));
			}, D = (e) => {
				e.preventDefault();
				let t = !i || e instanceof MouseEvent && e.detail === 0;
				E(t);
			};
			if (y instanceof HTMLButtonElement && y.addEventListener("click", D), T(), v(y instanceof HTMLButtonElement ? y : null, g(a)), y instanceof HTMLButtonElement && g(a) === 0) {
				let e = parseInt(y.getAttribute("data-formie-min-rows") || "", 10);
				for (let t = 0; t < e; t += 1) E();
			}
			let O = t(b, c, m, () => {
				let e = Array.from(c.children).map(n);
				return () => c.replaceChildren(...e.map((e) => e.cloneNode(!0)));
			}), k = () => {
				S++, C.forEach((e, t) => t.removeEventListener("click", e)), C.clear(), T(), v(y instanceof HTMLButtonElement ? y : null, g(a));
			};
			return O.afterReset = k, r(a, m, "init", { repeater: a }), h.log("Field initialized.", { rowCount: g(a) }), () => {
				x = !0, O.unmount(k), y instanceof HTMLButtonElement && y.removeEventListener("click", D), C.forEach((e, t) => {
					t.removeEventListener("click", e);
				});
			};
		}(i, a.surface === "cp-edit"));
		return h.log("Module setup.", { fieldCount: i.length }), await a.emit("formie:module:repeater:init", { count: i.length }), { destroy: () => {
			y.forEach((e) => {
				e();
			}), h.log("Module destroy.", { fieldCount: i.length }), a.emit("formie:module:repeater:destroy", {});
		} };
	}
};
export { y as repeaterModule };
