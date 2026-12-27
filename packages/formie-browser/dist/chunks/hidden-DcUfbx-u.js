import { a } from "./shared-x8Hp4G3Z.js";
// src/js/modules/fields/hidden.ts
var t = "input[data-formie-hidden-input]", n = {
	moduleId: "formie:hidden",
	version: 2,
	surfaces: [
		"server-rendered",
		"client-rendered",
		"cp-edit"
	],
	kind: "field",
	match: (a) => !!a.target.querySelector(t),
	setup: async (n) => {
		let r = n.options || {}, i = r.cookieName ? function(a) {
			let t = document.cookie ? document.cookie.split("; ") : [];
			for (let n of t) {
				let t = n.split("=");
				if (decodeURIComponent(t.shift() || "") === a) return decodeURIComponent(t.join("="));
			}
			return null;
		}(r.cookieName) : null, e = a(n).map((a) => a.querySelector(t)).filter((a) => a instanceof HTMLInputElement);
		return i !== null && e.forEach((a) => {
			a.value = i;
		}), await n.emit("formie:module:hidden:init", { count: e.length }), { destroy: () => {
			n.emit("formie:module:hidden:destroy", {});
		} };
	}
};
export { n as hiddenModule };
