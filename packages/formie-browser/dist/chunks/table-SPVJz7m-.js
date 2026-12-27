import { c as e, d, n, r, s } from "./shared-x8Hp4G3Z.js";
import { t as a } from "./styles-C-gvCOA-.js";
import { n as o } from "./async-ZA9f-l6r.js";
// src/js/modules/fields/table.ts
var i = "[data-formie-table-field-layout]", c = "[data-formie-table]", l = "[data-formie-table-body]", u = "[data-formie-table-row]", t = "[data-formie-table-add]", f = "[data-formie-table-remove]", p = "data-formie-template-id", m = "data-formie-table-row-id", h = "table";
a(h, ["@layer formie-theme{.formie-table-wrapper{-webkit-overflow-scrolling:touch;max-width:100%;overflow:auto hidden}.formie-table{width:var(--formie-table-width);margin-bottom:var(--formie-table-margin-bottom);border-collapse:var(--formie-table-border-collapse)}.formie-table th{text-align:var(--formie-table-th-text-align);font-size:var(--formie-table-th-font-size);font-weight:var(--formie-table-th-font-weight);color:var(--formie-table-th-color,var(--formie-color-text-muted))}.formie-table th,.formie-table td{padding:var(--formie-table-row-padding);vertical-align:top}.formie-table th:first-child,.formie-table td:first-child{padding-left:0}.formie-table th:last-child,.formie-table td:last-child{padding-right:0}.formie-table [data-col-remove]{width:calc(var(--formie-button-icon-button-size) + (var(--formie-table-row-padding) * 2));min-width:calc(var(--formie-button-icon-button-size) + (var(--formie-table-row-padding) * 2));white-space:nowrap;text-align:center;vertical-align:middle}.formie-table [data-formie-table-column-type=checkbox]{text-align:center;vertical-align:middle}.formie-table [data-formie-table-column-type=checkbox] .formie-checkbox-option{width:100%;min-height:var(--formie-check-size);justify-content:center;align-items:center;margin:0;display:flex}.formie-table [data-formie-table-column-type=checkbox] .formie-checkbox-option-label{width:var(--formie-check-size);min-width:var(--formie-check-size);height:var(--formie-check-size);margin:0 auto;padding-left:0;font-size:0;line-height:0;display:block}.formie-table [data-formie-table-column-type=checkbox] .formie-checkbox-option-label:before{position:static}.formie-table-color-input{min-width:4rem;padding:var(--formie-space-1)}.formie-table-multiline-input{min-height:calc(var(--formie-control-height) + var(--formie-space-2))}.formie-table-remove-button{vertical-align:middle;display:inline-flex}.formie-button.formie-table-add-button{width:auto;max-width:100%;padding-left:var(--formie-table-add-button-padding-left);justify-content:center;justify-self:start;align-items:center;display:inline-flex;position:relative}.formie-button.formie-table-add-button:before{content:\"\";width:var(--formie-table-add-button-width);height:var(--formie-table-add-button-height);left:var(--formie-table-add-button-left);-webkit-mask-image:var(--formie-table-add-button-icon-mask);-webkit-mask-image:var(--formie-table-add-button-icon-mask);mask-image:var(--formie-table-add-button-icon-mask);background-color:currentColor;display:block;position:absolute;top:50%;transform:translateY(-50%);-webkit-mask-position:50%;mask-position:50%;-webkit-mask-size:contain;mask-size:contain;-webkit-mask-repeat:no-repeat;mask-repeat:no-repeat}}"]);
function g(e) {
	return e.querySelectorAll(u).length;
}
function _(e, d) {
	if (!e) return;
	let n = parseInt(e.getAttribute("data-formie-max-rows") || "", 10);
	e.disabled = n > 0 && d >= n;
}
var v = {
	moduleId: `formie:${h}`,
	version: 2,
	surfaces: [
		"server-rendered",
		"client-rendered",
		"cp-edit"
	],
	kind: "field",
	match: (e) => e.target instanceof HTMLElement && (e.target.matches(i) || !!e.target.querySelector(i)),
	setup: async (a) => {
		let v = a.options || {};
		if (!(a.target instanceof HTMLElement)) return;
		let y = a.target.matches(i) ? [a.target] : Array.from(a.target.querySelectorAll(i)).filter((e) => e instanceof HTMLElement), b = y.map((a) => function(a, i) {
			let v = a.querySelector(c), y = a.querySelector(l), b = a.querySelector(t);
			if (!(v instanceof HTMLElement) || !(y instanceof HTMLElement)) return () => {};
			let x = /* @__PURE__ */ new Map(), S = function(e) {
				return Array.from(e.querySelectorAll(u)).reduce((e, d) => {
					let n = parseInt(d.getAttribute(m) || "", 10);
					return Number.isNaN(n) ? e : Math.max(e, n + 1);
				}, 0);
			}(a), C = () => {
				a.querySelectorAll(f).forEach((e) => {
					if (!(e instanceof HTMLElement) || x.has(e)) return;
					let d = (d) => {
						d.preventDefault();
						let n = e.closest(u);
						if (!(n instanceof HTMLElement)) return;
						let s = parseInt((b instanceof HTMLButtonElement ? b.getAttribute("data-formie-min-rows") : "") || "", 10);
						s > 0 && g(a) <= s || (n.remove(), _(b instanceof HTMLButtonElement ? b : null, g(a)), r(a, h, "remove", {
							table: a,
							row: n
						}));
					};
					e.addEventListener("click", d), x.set(e, d);
				});
			}, w = async () => {
				if (i.static || !(b instanceof HTMLButtonElement) || !b.getAttribute("data-formie-table-add")) return;
				let d = b.getAttribute(p) || a.getAttribute(p), n = parseInt(b.getAttribute("data-formie-max-rows") || "", 10);
				if (n > 0 && g(a) >= n) return;
				let c = function(e, d) {
					return s(e, d);
				}(a, d);
				if (!c) return;
				let l = e(c).replaceAll("__ROW__", String(S++)), u = document.createElement("tr");
				u.setAttribute("data-formie-table-row", "true"), u.setAttribute(m, String(S - 1)), u.innerHTML = l, y.appendChild(u), await o(50), u.isConnected && (C(), _(b, g(a)), r(a, h, "append", {
					table: a,
					row: u
				}));
			}, T = (e) => {
				e.preventDefault(), w();
			};
			b instanceof HTMLButtonElement && !i.static && b.addEventListener("click", T), C(), _(b instanceof HTMLButtonElement ? b : null, g(a));
			let E = d(a.closest("form"), y, h, () => {
				let e = Array.from(y.children).map(n);
				return () => y.replaceChildren(...e.map((e) => e.cloneNode(!0)));
			}), D = () => {
				x.forEach((e, d) => d.removeEventListener("click", e)), x.clear(), C(), _(b instanceof HTMLButtonElement ? b : null, g(a));
			};
			return E.afterReset = D, r(a, h, "init", { table: a }), () => {
				E.unmount(D), b instanceof HTMLButtonElement && b.removeEventListener("click", T), x.forEach((e, d) => {
					d.removeEventListener("click", e);
				});
			};
		}(a, v));
		return await a.emit("formie:module:table:init", { count: y.length }), { destroy: () => {
			b.forEach((e) => {
				e();
			}), a.emit("formie:module:table:destroy", {});
		} };
	}
};
export { v as tableModule };
