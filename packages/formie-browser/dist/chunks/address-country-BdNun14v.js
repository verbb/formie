import { i as e, n } from "./constants-LplWqxHI.js";
import { a } from "./shared-x8Hp4G3Z.js";
import { n as r } from "./country-from-ip-qadJO53m.js";
import { t } from "./debug-y7L6bG3V.js";
var i = n.country, o = t("fields", "address-country");
function s(e, n = []) {
	if (!n.length) return !0;
	let a = e.toUpperCase();
	return n.some((e) => e.toUpperCase() === a);
}
async function c(e, n) {
	for (let a = 0; a < 20; a += 1) {
		let a = e._formieTomSelect;
		if (a || !e.hasAttribute("data-formie-combobox-input")) {
			a ? a.setValue(n, !0) : e.value = n, e.dispatchEvent(new Event("change", { bubbles: !0 }));
			return;
		}
		await new Promise((e) => {
			window.setTimeout(e, 50);
		});
	}
	o.warn("Timed out waiting for country combobox initialisation.");
}
async function l(n, a) {
	let t = e(n, "country");
	if (!(t instanceof HTMLSelectElement)) {
		o.warn("Country control not found or not a select; skipping preselect.");
		return;
	}
	if (t.value.trim()) return;
	let i = await r(a.countryFromIpAction, n.closest("form"));
	if (!i?.countryCode) return;
	if (!s(i.countryCode, a.allowedCountryCodes)) {
		o.log("Detected country is not in the allowed list; skipping preselect.", { countryCode: i.countryCode });
		return;
	}
	let l = a.countryOptionValue === "full" ? "full" : "short", u = function(e, n, a) {
		return a === "full" && n ? n : e.toUpperCase();
	}(i.countryCode, i.countryName, l);
	(function(e, n) {
		return Array.from(e.options).some((e) => e.value === n);
	})(t, u) ? (await c(t, u), o.log("Preselected country from IP.", { selectValue: u })) : o.warn("Detected country is not available in the country dropdown; skipping preselect.", { selectValue: u });
}
var u = {
	moduleId: "formie:address-country",
	version: 2,
	surfaces: [
		"server-rendered",
		"client-rendered",
		"cp-edit"
	],
	kind: "field",
	match: (e) => !!e.target.querySelector(i),
	setup: async (e) => {
		let n = e.options || {};
		if (!n.countryPreselectFromIp) return { destroy: () => {} };
		let r = a(e), t = r.map(async (e) => {
			let a = e.closest("[data-formie-field-type=\"address\"]") || e.closest("[data-formie-address-field-layout]")?.closest("[data-formie-field]") || e;
			a instanceof HTMLElement && await l(a, n);
		});
		return await Promise.all(t), o.log("Module setup.", { fieldCount: r.length }), { destroy: () => {
			o.log("Module destroy.", { fieldCount: r.length });
		} };
	}
};
export { u as addressCountryModule };
