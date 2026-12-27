import { i as e, r as t, t as n } from "./constants-LplWqxHI.js";
import { t as r } from "./debug-y7L6bG3V.js";
// src/js/modules/address/host.ts
var i = /* @__PURE__ */ new Set(["handle"]), 
// src/js/modules/address/factories.ts
a = r("address");
function o(e) {
	return !e.closest("[data-formie-page-hidden]") && !e.closest("[hidden]");
}
// src/js/modules/address/api.ts
var s = function(r) {
	return {
		moduleId: r.moduleId,
		version: 2,
		surfaces: [
			"server-rendered",
			"client-rendered",
			"cp-edit"
		],
		kind: "address",
		match: (e) => !!e.target.querySelector("[data-formie-address-autocomplete-input]"),
		setup: async (s) => {
			let c = function(e, t) {
				let n = t || {}, r = Object.entries(n).reduce((e, [t, n]) => (i.has(t) || (e[t] = n), e), {});
				return {
					handle: (typeof n.handle == "string" && n.handle.trim() !== "" ? n.handle.trim() : "") || e,
					provider: r
				};
			}(r.moduleId.split(":")[1], s.options || {}), l = function(r) {
				let i = r.target, a = r.form, o = r.root, s = t;
				return {
					root: o,
					field: i,
					form: a,
					input: {
						getAutocomplete: () => i.querySelector(s),
						setValue: (t, n, r) => {
							let a = e(i, t);
							if (!a) return;
							let o = n || r || "";
							a.value !== o && (a.value = o, a.dispatchEvent(new Event("input", { bubbles: !0 })), a.dispatchEvent(new Event("change", { bubbles: !0 })));
						}
					},
					location: {
						getButton: () => i.querySelector(n),
						onUseLocation: (e) => {
							let t = i.querySelector(n);
							if (!t) return () => {};
							let r = (t) => {
								t.preventDefault(), navigator.geolocation && navigator.geolocation.getCurrentPosition(e, () => {}, { enableHighAccuracy: !0 });
							};
							return t.addEventListener("click", r), () => {
								t.removeEventListener("click", r);
							};
						}
					},
					events: { onField: (e, t) => function(e, t, n) {
						return e.addEventListener(t, n), () => {
							e.removeEventListener(t, n);
						};
					}(i, e, t) }
				};
			}(s);
			a.log("Setup module.", { moduleId: r.moduleId });
			let u = {
				...s,
				options: c,
				services: l
			}, d = [], f = null, p = null;
			if (!l.input.getAutocomplete()) return console.warn(`[formie] Address module "${r.moduleId}" skipped: no autocomplete input found in target. Ensure the Address field has the Auto-Complete subfield enabled.`), a.warn("Autocomplete input missing; skipping module.", { moduleId: r.moduleId }), { destroy: () => {} };
			let m = async () => f ||= (a.log("Loading provider API.", { moduleId: r.moduleId }), r.load(u)), h = async () => {
				if (p || !o(s.target)) return;
				let e = await m();
				p = await r.mount({
					api: e,
					field: s.target,
					services: l,
					options: c,
					provider: c.provider
				}), a.log("Widget mounted.", { moduleId: r.moduleId });
			};
			o(s.target) && await h(), ["formie:page:navigate:after", "formie:submit:result"].forEach((e) => {
				let t = () => {
					h();
				};
				s.root.addEventListener(e, t), d.push(() => {
					s.root.removeEventListener(e, t);
				});
			});
			let g = l.location.onUseLocation((e) => {
				r.onCurrentLocation && (async () => {
					if (await h(), !p) return;
					let t = await m();
					await r.onCurrentLocation?.(e, {
						api: t,
						widget: p,
						field: s.target,
						services: l,
						options: c,
						provider: c.provider
					});
				})();
			});
			return g && d.push(g), { destroy: async () => {
				if (a.log("Destroying module.", { moduleId: r.moduleId }), d.forEach((e) => e()), p && r.unmount) {
					let e = await m();
					await r.unmount({
						api: e,
						widget: p,
						field: s.target,
						services: l,
						options: c,
						provider: c.provider
					}), a.log("Widget unmounted.", { moduleId: r.moduleId });
				}
			} };
		}
	};
};
export { s as t };
