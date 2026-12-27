import { n } from "./scripts-BIizDW33.js";
// src/js/modules/styles.ts
var t = /* @__PURE__ */ new Set();
function e(e, r) {
	if (typeof document > "u") return;
	let i = `formie-module-style:${e}`;
	if (t.has(i) || document.querySelector(`style[data-formie-module-style="${e}"]`)) {
		t.add(i);
		return;
	}
	let a = r.filter((n) => typeof n == "string" && n.trim().length > 0).join("\n");
	if (!a) {
		t.add(i);
		return;
	}
	let o = document.createElement("style"), s = function() {
		let t = document.querySelector("script[data-formie-startup]");
		return n() || t?.nonce || null;
	}();
	s && (o.nonce = s), o.setAttribute("data-formie-module-style", e), o.textContent = a, document.head.appendChild(o), t.add(i);
}
export { e as t };
