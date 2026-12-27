import { t as e } from "./_survey-presentations-CdnDqIGu.js";
import { r as t } from "./shared-x8Hp4G3Z.js";
import { t as n } from "./styles-C-gvCOA-.js";
import { t as r } from "./debug-y7L6bG3V.js";
// src/js/modules/fields/survey-rank.ts
var i = "[data-formie-survey-rank]", a = "[data-formie-survey-rank-list]", o = "[data-formie-survey-rank-item]", s = "[data-formie-rank-handle]", c = "formie-rank-placeholder", l = .42, u = "survey-rank", d = r("fields", "survey-rank");
n(u, [e]);
function f(e) {
	e.querySelectorAll(o).forEach((e, t) => {
		e instanceof HTMLElement && e.querySelectorAll("input[data-formie-rank-input]").forEach((e) => {
			e instanceof HTMLInputElement && (e.dataset.formieRankOrder = String(t));
		});
	});
}
function p(e) {
	return Array.from(e.querySelectorAll(o)).filter((e) => e instanceof HTMLElement);
}
function m(e, t) {
	return Array.from(e.children).indexOf(t);
}
function h(e, t, n) {
	return Array.from(e.children).filter((e) => e instanceof HTMLElement && e !== t && e !== n);
}
function g(e, t) {
	return Math.max(0, Math.min(e.bottom, t.bottom) - Math.max(e.top, t.top));
}
function _(e) {
	let t = e.getBoundingClientRect();
	return t.top + t.height / 2;
}
function v(e, t, n, r) {
	let i = e.getBoundingClientRect(), a = _(e), o = h(t, n, e);
	for (let e = 0; e < o.length; e += 1) {
		let t = o[e].getBoundingClientRect(), n = t.top + t.height * l;
		if (g(i, t) / t.height >= l) return r ? Math.min(e + 1, o.length) : e;
		if (a < n) return e;
	}
	return o.length;
}
var y = {
	moduleId: `formie:${u}`,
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
		d.log("Module setup.", { fieldCount: n.length });
		let r = n.map((e) => function(e) {
			let n = e.querySelector(a);
			if (!(n instanceof HTMLElement)) return d.warn("Missing rank list; skipping field."), () => {};
			let r = p(n), i = e.closest("form"), o = null, l = null, g = null, y = null, b = null, x = null, S = null, C = null, w = null, T = !1, E = [], D = () => {
				if (o && l ? (n.insertBefore(o, l), l.remove()) : l && l.remove(), o && g && (function(e, t) {
					e.style.position = t.position, e.style.left = t.left, e.style.top = t.top, e.style.width = t.width, e.style.zIndex = t.zIndex, e.style.pointerEvents = t.pointerEvents, e.style.margin = t.margin;
				}(o, g), o.removeAttribute("data-formie-rank-dragging")), b && x !== null) try {
					b.releasePointerCapture(x);
				} catch {}
				o = null, l = null, g = null, y = null, b = null, x = null, S = null, C = null, w = null, n.removeAttribute("data-formie-rank-sorting"), T && (f(n), t(e, u, "reorder", { rankField: e })), T = !1;
			}, O = (e) => {
				if (!o || !l || !y || e.pointerId !== x) return;
				e.preventDefault(), function(e, t, n) {
					e.style.left = `${t.clientX - n.x}px`, e.style.top = `${t.clientY - n.y}px`;
				}(o, e, y);
				let t = _(o), r = w === null || t >= w;
				w = t;
				let i = v(o, n, l, r);
				i !== S && (S = i, function(e, t, n, r) {
					let i = h(e, t, n)[r] ?? null;
					i ? e.insertBefore(t, i) : e.appendChild(t);
				}(n, l, o, i));
			}, k = (e) => {
				e.pointerId === x && (document.removeEventListener("pointermove", O), document.removeEventListener("pointerup", k), document.removeEventListener("pointercancel", k), l && C !== null && (T = m(n, l) !== C), D());
			};
			p(n).forEach((e) => {
				if (!e.querySelector(s)) return;
				let t = (t) => {
					var r;
					if (t.button !== 0 || t.target instanceof HTMLInputElement) return;
					t.preventDefault();
					let i = e.getBoundingClientRect();
					o = e, b = e, x = t.pointerId, y = {
						x: t.clientX - i.left,
						y: t.clientY - i.top
					}, g = (r = e, {
						position: r.style.position,
						left: r.style.left,
						top: r.style.top,
						width: r.style.width,
						zIndex: r.style.zIndex,
						pointerEvents: r.style.pointerEvents,
						margin: r.style.margin
					}), l = function(e, t) {
						let n = document.createElement("li");
						return n.className = c, n.setAttribute("data-formie-rank-placeholder", "true"), n.setAttribute("aria-hidden", "true"), n.style.height = `${t.offsetHeight}px`, e.insertBefore(n, t), n;
					}(n, e), C = m(n, l), T = !1, function(e, t) {
						e.style.position = "fixed", e.style.left = `${t.left}px`, e.style.top = `${t.top}px`, e.style.width = `${t.width}px`, e.style.zIndex = "1000", e.style.pointerEvents = "none", e.style.margin = "0";
					}(e, i), e.setAttribute("data-formie-rank-dragging", "true"), n.setAttribute("data-formie-rank-sorting", "true"), e.setPointerCapture(t.pointerId), w = _(e), S = v(e, n, l, !0), document.addEventListener("pointermove", O), document.addEventListener("pointerup", k), document.addEventListener("pointercancel", k);
				};
				e.addEventListener("pointerdown", t), E.push(() => {
					e.removeEventListener("pointerdown", t);
				});
			});
			let A = (e) => {
				queueMicrotask(() => {
					e.defaultPrevented || (document.removeEventListener("pointermove", O), document.removeEventListener("pointerup", k), document.removeEventListener("pointercancel", k), D(), r.forEach((e) => n.appendChild(e)), f(n));
				});
			};
			return i?.addEventListener("reset", A), f(n), () => {
				i?.removeEventListener("reset", A), document.removeEventListener("pointermove", O), document.removeEventListener("pointerup", k), document.removeEventListener("pointercancel", k), E.forEach((e) => {
					e();
				}), D();
			};
		}(e));
		return await e.emit("formie:module:survey-rank:init", { count: n.length }), { destroy: () => {
			r.forEach((e) => {
				e();
			}), d.log("Module destroy.", { fieldCount: n.length }), e.emit("formie:module:survey-rank:destroy", {});
		} };
	}
};
export { y as surveyRankModule };
