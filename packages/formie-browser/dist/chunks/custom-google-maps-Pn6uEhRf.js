import { l as e, o as t } from "./shared-x8Hp4G3Z.js";
var n = "[data-formie-custom-google-maps]", r = null;
function i(e) {
	return e instanceof HTMLElement && e.matches(n);
}
function a(e) {
	if (e == null || e === "") return null;
	let t = Number(e);
	return Number.isFinite(t) ? t : null;
}
function o(e, t) {
	e && (e.value = t == null ? "" : String(t), e.dispatchEvent(new Event("input", { bubbles: !0 })), e.dispatchEvent(new Event("change", { bubbles: !0 })));
}
function s(e) {
	return new Promise((t) => {
		window.setTimeout(t, e);
	});
}
async function c(e = 12e3, t = 50) {
	let n = Date.now();
	for (; Date.now() - n < e;) {
		let e = window.google?.maps;
		if (e?.importLibrary) try {
			e.Map || await e.importLibrary("maps"), e.Marker || await e.importLibrary("marker"), e.places?.Autocomplete || await e.importLibrary("places");
		} catch {}
		if (window.google?.maps?.Map && window.google.maps.Marker && window.google.maps.places?.Autocomplete) return window.google;
		await s(t);
	}
	throw Error("Google Maps Places API did not initialize.");
}
function l(e, t, n = !1) {
	let r = e?.find((e) => e.types.includes(t));
	return n ? r?.short_name || "" : r?.long_name || "";
}
function u(e, t, n, r) {
	Object.entries(t).forEach(([t, n]) => {
		o(e.inputs[t], n);
	}), t.formatted !== void 0 && o(e.searchInput, t.formatted);
	let i = a(t.lat), s = a(t.lng);
	if (i !== null && s !== null) {
		let e = {
			lat: i,
			lng: s
		};
		r?.setPosition(e), n?.setCenter(e);
	}
}
async function d(e, t) {
	let n = await (t.apiUrl ? r ||= function(e) {
		return new Promise((t, n) => {
			let r = Array.from(document.scripts).find((t) => t.src === e);
			if (window.google?.maps?.places) {
				t();
				return;
			}
			if (r) {
				r.addEventListener("load", () => t(), { once: !0 }), r.addEventListener("error", () => n(/* @__PURE__ */ Error(`Failed to load ${e}`)), { once: !0 });
				return;
			}
			let i = document.createElement("script");
			i.src = e, i.async = !0, i.onload = () => t(), i.onerror = () => n(/* @__PURE__ */ Error(`Failed to load ${e}`)), document.head.appendChild(i);
		});
	}(t.apiUrl).then(() => c()) : Promise.reject(/* @__PURE__ */ Error("Google Maps API URL is missing."))), i = {
		lat: a(e.inputs.lat?.value) ?? t.defaultLat ?? -37.7841813,
		lng: a(e.inputs.lng?.value) ?? t.defaultLng ?? 144.9378721
	}, o = a(e.inputs.zoom?.value) ?? t.defaultZoom ?? 11, s, d;
	e.canvas && (s = new n.maps.Map(e.canvas, {
		center: i,
		zoom: o,
		minZoom: t.minZoom ?? void 0,
		maxZoom: t.maxZoom ?? void 0
	}), d = new n.maps.Marker({
		position: i,
		map: s,
		draggable: !0
	}), s.addListener("click", (t) => {
		let n = t.latLng?.lat(), r = t.latLng?.lng();
		n !== void 0 && r !== void 0 && u(e, {
			lat: n,
			lng: r,
			zoom: s?.getZoom() || o
		}, s, d);
	}), d.addListener("dragend", () => {
		let t = d?.getPosition();
		t && u(e, {
			lat: t.lat(),
			lng: t.lng(),
			zoom: s?.getZoom() || o
		}, s, d);
	}));
	let f = null;
	e.searchInput && (f = new n.maps.places.Autocomplete(e.searchInput, {
		fields: [
			"address_components",
			"formatted_address",
			"geometry",
			"name",
			"place_id"
		],
		componentRestrictions: t.country ? { country: t.country.toLowerCase() } : void 0
	})).addListener("place_changed", () => {
		let t = f?.getPlace();
		t && u(e, function(e) {
			let t = e.address_components || [], n = [l(t, "street_number"), l(t, "route")].filter(Boolean).join(" "), r = e.geometry?.location?.lat(), i = e.geometry?.location?.lng();
			return {
				formatted: e.formatted_address || "",
				raw: JSON.stringify(e),
				name: e.name || "",
				street1: n,
				city: l(t, "locality") || l(t, "postal_town") || l(t, "administrative_area_level_2"),
				state: l(t, "administrative_area_level_1", !0),
				zip: l(t, "postal_code"),
				neighborhood: l(t, "neighborhood") || l(t, "sublocality"),
				county: l(t, "administrative_area_level_2"),
				country: l(t, "country"),
				countryCode: l(t, "country", !0),
				placeId: e.place_id || "",
				lat: r === void 0 ? "" : String(r),
				lng: i === void 0 ? "" : String(i)
			};
		}(t), s, d);
	});
	let p = () => {
		navigator.geolocation?.getCurrentPosition((t) => {
			u(e, {
				lat: t.coords.latitude,
				lng: t.coords.longitude,
				zoom: s?.getZoom() || o
			}, s, d);
		});
	};
	return e.currentLocationButton?.addEventListener("click", p), () => {
		e.currentLocationButton?.removeEventListener("click", p);
	};
}
function f(e) {
	let t = function(e) {
		let t = {};
		return e.querySelectorAll("[data-formie-custom-google-maps-field]").forEach((e) => {
			let n = e.getAttribute("data-formie-custom-google-maps-field");
			n && (t[n] = e);
		}), {
			root: e,
			canvas: e.querySelector("[data-formie-custom-google-maps-canvas]"),
			searchInput: e.querySelector("[data-formie-custom-google-maps-search]"),
			currentLocationButton: e.querySelector("[data-formie-custom-google-maps-current-location]"),
			inputs: t
		};
	}(e), n = function(e) {
		let t = e.getAttribute("data-formie-custom-google-maps-settings");
		if (!t) return {};
		try {
			return JSON.parse(t);
		} catch {
			return {};
		}
	}(e), r = null, i = !1;
	return d(t, n).then((e) => {
		i ? e() : r = e;
	}).catch((e) => {
		console.warn("[Formie] Unable to initialize Google Maps custom field.", e);
	}), () => {
		i = !0, r?.();
	};
}
var p = {
	moduleId: "formie:custom-google-maps",
	version: 2,
	surfaces: [
		"server-rendered",
		"client-rendered",
		"cp-edit"
	],
	kind: "field",
	match: ({ target: e }) => e instanceof Element && (e.matches(n) || !!e.querySelector(n)),
	setup: async (r) => {
		let a = t(r) || r.target;
		if (a instanceof Element) return { destroy: e(a, n, i, f) };
	}
};
export { p as customGoogleMapsModule };
