import { t } from "./api-CZ5ty-td.js";
import { i } from "./constants-LplWqxHI.js";
import { i as n } from "./scripts-BIizDW33.js";
// src/js/modules/address/loqate.ts
var r = "FORMIE_LOQATE_SCRIPT", e = t({
	moduleId: "formie:loqate",
	load: async () => {
		await n("pca", {
			id: r,
			src: "https://services.pcapredict.com/js/address-3.91.min.js",
			async: !0,
			defer: !0
		});
		let t = document.createElement("link");
		return t.href = "https://services.pcapredict.com/css/address-3.91.min.css", t.rel = "stylesheet", t.type = "text/css", document.querySelector(`link[href="${t.href}"]`) || document.body.appendChild(t), window.pca;
	},
	mount: ({ api: t, field: n, services: r, provider: e }) => {
		let a = e.namespace || "", o = e.apiKey || "";
		if (!o) throw Error("Loqate API key is required");
		let s = (t) => {
			if (a && n.querySelector(`[name="${CSS.escape(`${a}[${t}]`)}"]`)) return `${a}[${t}]`;
			let r = i(n, t);
			return r?.name ? r.name : r?.id ? r.id : "";
		}, c = s("autoComplete");
		if (!c) throw Error("Loqate: could not find autocomplete input within address field");
		let l = [
			{
				element: c,
				field: "",
				mode: t.fieldMode.SEARCH
			},
			{
				element: s("address1"),
				field: "Line1",
				mode: t.fieldMode.POPULATE
			},
			{
				element: s("address2"),
				field: "Line2",
				mode: t.fieldMode.POPULATE
			},
			{
				element: s("address3"),
				field: "Line3",
				mode: t.fieldMode.POPULATE
			},
			{
				element: s("city"),
				field: "City",
				mode: t.fieldMode.POPULATE
			},
			{
				element: s("state"),
				field: "Province",
				mode: t.fieldMode.POPULATE
			},
			{
				element: s("zip"),
				field: "PostalCode",
				mode: t.fieldMode.POPULATE
			},
			{
				element: s("country"),
				field: "CountryName",
				mode: t.fieldMode.COUNTRY
			}
		].filter((t) => t.element), u = new t.Address(l, {
			key: o,
			simulateReactEvents: !0,
			...e.reconfigurableOptions || {}
		});
		return typeof u.load == "function" && u.load(), u;
	}
});
export { e as loqateModule };
