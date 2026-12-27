import { l as e, o } from "./shared-x8Hp4G3Z.js";
var n = "[data-formie-custom-link]";
function r(e, o) {
	return e.getAttribute(o) === "1";
}
function i(e) {
	return e instanceof HTMLElement && e.matches(n);
}
function a(e) {
	let o = e.querySelector("[data-formie-custom-link-type]"), n = e.querySelector("[data-formie-custom-link-value]");
	if (!(o instanceof HTMLSelectElement) || !(n instanceof HTMLInputElement)) return () => {};
	let i = () => {
		let i = function(e, o) {
			return o === "email" ? {
				type: "email",
				inputMode: "email",
				autocomplete: "email"
			} : o === "tel" || o === "sms" ? {
				type: "tel",
				inputMode: "tel",
				autocomplete: "tel"
			} : {
				type: !r(e, "data-formie-custom-link-allow-root-relative") && !r(e, "data-formie-custom-link-allow-anchors") && !r(e, "data-formie-custom-link-allow-custom-schemes") ? "url" : "text",
				inputMode: "url",
				autocomplete: "url"
			};
		}(e, o.value);
		n.type = i.type, n.inputMode = i.inputMode, n.setAttribute("autocomplete", i.autocomplete);
	};
	return i(), o.addEventListener("change", i), () => {
		o.removeEventListener("change", i);
	};
}
var t = {
	moduleId: "formie:custom-link",
	version: 2,
	surfaces: [
		"server-rendered",
		"client-rendered",
		"cp-edit"
	],
	kind: "field",
	match: ({ target: e }) => e instanceof Element && (e.matches(n) || !!e.querySelector(n)),
	setup: async (r) => {
		let t = o(r) || r.target;
		if (t instanceof Element) return { destroy: e(t, n, i, a) };
	}
};
export { t as customLinkModule };
