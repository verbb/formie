import { t } from "./api-CZ5ty-td.js";
import { n } from "./event-names-so_z5rHR.js";
import { i } from "./scripts-BIizDW33.js";
// src/js/modules/address/address-finder.ts
var r = "FORMIE_ADDRESS_FINDER_SCRIPT", e = t({
	moduleId: "formie:address-finder",
	load: async () => i("AddressFinder", {
		id: r,
		src: "https://api.addressfinder.io/assets/v3/widget.js",
		async: !0,
		defer: !0
	}),
	mount: ({ api: t, field: i, services: r, provider: e }) => {
		let a = r.input.getAutocomplete();
		if (!a || t === void 0 || !t.Widget) throw Error("AddressFinder API not ready");
		let o = e.apiKey || "", s = e.countryCode || "au", c = new t.Widget(a, o, s, e.widgetOptions);
		return c.on("result:select", (t, e) => {
			e.address_line_2 ? (r.input.setValue("address1", e.address_line_2), r.input.setValue("address2", e.address_line_1)) : (r.input.setValue("address1", e.address_line_1 || ""), r.input.setValue("address2", "")), r.input.setValue("city", e.locality_name || ""), r.input.setValue("zip", e.postcode || ""), r.input.setValue("state", e.state_territory || ""), r.input.setValue("country", s), i.dispatchEvent(new CustomEvent(n("address-finder", "populate"), {
				bubbles: !0,
				detail: {
					addressProvider: "address-finder",
					fullAddress: t,
					metaData: e
				}
			}));
		}), c;
	}
});
export { e as addressFinderModule };
