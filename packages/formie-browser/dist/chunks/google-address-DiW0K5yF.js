import { t as e } from "./csrf-aeHT3Zx0.js";
import { s as t } from "./dist-DVk6DRWd.js";
import { t as n } from "./request-profile-XcvUZy5t.js";
import { t as r } from "./api-CZ5ty-td.js";
import { n as i } from "./event-names-so_z5rHR.js";
import { r as a, t as o } from "./scripts-BIizDW33.js";
// src/js/modules/address/google-address.ts
var s = "FORMIE_GOOGLE_ADDRESS_SCRIPT", c = "formieGoogleMapsReady", l = null;
async function u(e) {
	let t = window, n = t.google;
	if (n != null) {
		let e = n.maps;
		return e?.places?.PlaceAutocompleteElement || typeof e?.importLibrary == "function" && await e.importLibrary("places"), n;
	}
	if (l) return l;
	if (document.getElementById(s)) {
		let e = await o("google", 1e4), t = e?.maps;
		return typeof t?.importLibrary == "function" && await t.importLibrary("places"), e;
	}
	let r = new URL("https://maps.googleapis.com/maps/api/js");
	r.searchParams.set("key", e), r.searchParams.set("loading", "async"), r.searchParams.set("libraries", "places"), r.searchParams.set("callback", c), l = (async () => {
		let e = new Promise((e, n) => {
			let r = setTimeout(() => {
				t[c] && (delete t[c], n(/* @__PURE__ */ Error("Google Maps API load timeout")));
			}, 15e3);
			t[c] = () => {
				clearTimeout(r), delete t[c], e(t.google);
			};
		});
		await a({
			id: s,
			src: r.toString(),
			async: !0,
			defer: !0
		});
		let n = await e, i = n?.maps;
		return typeof i?.importLibrary == "function" && await i.importLibrary("places"), n;
	})();
	try {
		return await l;
	} catch (e) {
		throw l = null, e;
	}
}
function d(e, t) {
	t.formattedAddress && e.input.setValue("autoComplete", t.formattedAddress), t.address1 !== void 0 && e.input.setValue("address1", t.address1), t.city !== void 0 && e.input.setValue("city", t.city), t.state !== void 0 && e.input.setValue("state", t.state), t.zip !== void 0 && e.input.setValue("zip", t.zip), t.country !== void 0 && e.input.setValue("country", t.country);
}
function f(e) {
	let t = {
		subpremise: "shortText",
		street_number: "shortText",
		route: "longText",
		postal_town: "longText",
		locality: "longText",
		administrative_area_level_1: "shortText",
		country: "shortText",
		postal_code: "shortText"
	}, n = {};
	for (let r of e) {
		let e = r.types?.[0];
		e && t[e] && (n[e] = r[t[e]] ?? r.short_text ?? r.long_text ?? "");
	}
	return n;
}
function p(e, t) {
	let n = (t?.addressLines?.filter((e) => typeof e == "string" && e.trim() !== ""))?.join(", ") || "";
	return !n && (e.street_number || e.route) && (n = [e.street_number, e.route].filter(Boolean).join(" "), e.subpremise && (n = `${e.subpremise}/${n}`)), {
		address1: n,
		city: e.locality || e.postal_town || "",
		state: e.administrative_area_level_1 || "",
		zip: e.postal_code || "",
		country: e.country || ""
	};
}
var m = r({
	moduleId: "formie:google-address",
	load: async ({ options: e }) => {
		let t = e.provider.apiKey;
		if (!t) throw Error("Google Places API key is required");
		return u(t);
	},
	mount: async ({ api: e, field: t, services: n, provider: r }) => {
		let a = n.input.getAutocomplete(), o = e?.maps?.places?.PlaceAutocompleteElement;
		if (!a || typeof o != "function") return console.warn("[formie] Google Places API not ready; address autocomplete skipped."), null;
		let s = new o(function(e) {
			let t = {
				types: ["geocode"],
				...e.options || {}
			}, n = e.countryDefaultValue?.trim().toLowerCase();
			return !n || function(e) {
				let t = e.componentRestrictions;
				if (t && typeof t == "object") {
					let e = t.country;
					if (Array.isArray(e) ? e.length > 0 : e) return !0;
				}
				let n = e.includedRegionCodes;
				return Array.isArray(n) && n.length > 0;
			}(t) ? t : {
				...t,
				componentRestrictions: { country: n },
				includedRegionCodes: [n.toUpperCase()]
			};
		}(r)), c = window.getComputedStyle(a).height;
		s.style.height = c, s.style.boxSizing = "border-box";
		let l = a.parentElement;
		l?.classList.contains("formie-autocomplete-wrapper") || ((l = document.createElement("div")).classList.add("formie-autocomplete-wrapper"), a.parentNode?.insertBefore(l, a), l.appendChild(a));
		let u = a.value;
		if (u) {
			let e = document.createElement("div");
			e.classList.add("formie-autocomplete-placeholder"), e.textContent = u, l.style.position = "relative", e.style.cssText = `
                position: absolute; left: 0; top: 0; height: ${c};
                line-height: ${c}; width: 100%; padding: 0 2.5rem;
                pointer-events: none; color: #6B7280; font-size: 14px; z-index: 1;
            `, l.appendChild(e), s.addEventListener("focusin", () => {
				e.style.display = "none";
			}), s.addEventListener("focusout", () => {
				a.value && (e.style.display = "");
			});
		}
		return l.replaceChild(s, a), a.type = "hidden", a.name = a.getAttribute("name") || "", l.appendChild(a), s.addEventListener("gmp-select", async (e) => {
			let r = e.placePrediction;
			if (!r) return;
			let a = await r.toPlace();
			await a.fetchFields({ fields: [
				"addressComponents",
				"formattedAddress",
				"postalAddress"
			] }), a.addressComponents && (d(n, {
				...p(f(a.addressComponents), a.postalAddress),
				formattedAddress: a.formattedAddress
			}), t.dispatchEvent(new CustomEvent(i("google", "populate"), {
				bubbles: !0,
				detail: {
					addressProvider: "google",
					place: a,
					formattedAddress: a.formattedAddress,
					addressComponents: a.addressComponents,
					postalAddress: a.postalAddress
				}
			})));
		}), s;
	},
	onCurrentLocation: async (r, { field: i, services: a, provider: o }) => {
		let { latitude: s, longitude: c } = r.coords, l = a.form, u = o.geocodeEndpoint || l?.action || window.location.href, m = i.getAttribute("data-formie-field-handle")?.trim(), h = (l?.querySelector("[name=\"handle\"]"))?.value?.trim();
		if (h && m) try {
			let r = new FormData();
			l && e(r, l), r.append("action", "formie/address/google-places-geocode"), r.append("latlng", `${s},${c}`), r.append("handle", h), r.append("fieldHandle", m);
			let i = await (await t(u, {
				method: "POST",
				body: r,
				headers: {
					"X-Requested-With": "XMLHttpRequest",
					Accept: "application/json"
				}
			}, n(l))).json();
			i?.results?.[0]?.address_components && d(a, p(f(i.results[0].address_components)));
		} catch {}
	}
});
export { m as googleAddressModule };
