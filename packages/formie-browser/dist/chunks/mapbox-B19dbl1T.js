import { t as e } from "./api-CZ5ty-td.js";
import { t } from "./styles-C-gvCOA-.js";
import { n } from "./event-names-so_z5rHR.js";
// src/js/modules/address/mapbox.ts
var r = "https://api.mapbox.com/search/searchbox/v1", i = 3, a = 250;
t("mapbox", ["\n.fui-mapbox-listbox { position: absolute; z-index: 1000; margin: 2px 0 0; padding: 4px 0; list-style: none; background: #fff; border: 1px solid #d1d5db; border-radius: 4px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12); max-height: 280px; overflow-y: auto; box-sizing: border-box; }\n.fui-mapbox-listbox[hidden] { display: none; }\n.fui-mapbox-option { padding: 6px 10px; cursor: pointer; line-height: 1.3; }\n.fui-mapbox-option[aria-selected=\"true\"], .fui-mapbox-option:hover { background: #f3f4f6; }\n.fui-mapbox-option-secondary { display: block; font-size: 0.85em; color: #6b7280; }\n"]);
function o() {
	return typeof crypto < "u" && typeof crypto.randomUUID == "function" ? crypto.randomUUID() : `${Date.now().toString(16)}-${Math.random().toString(16).slice(2)}`;
}
var s = e({
	moduleId: "formie:mapbox",
	load: async () => null,
	mount: ({ field: e, services: t, provider: s }) => {
		let c = t.input.getAutocomplete(), l = s.accessToken || "";
		if (!c || !l) throw Error("Mapbox access token is required");
		let u = {
			types: "address",
			limit: "5"
		};
		s.country && (u.country = s.country), s.language && (u.language = s.language), e.dispatchEvent(new CustomEvent(n("mapbox", "before-init"), {
			bubbles: !0,
			detail: {
				addressProvider: "mapbox",
				options: u
			}
		}));
		let d = `${c.id || "fui-address"}-mapbox-listbox`, f = document.createElement("ul");
		f.id = d, f.className = "fui-mapbox-listbox", f.setAttribute("role", "listbox"), f.hidden = !0, c.insertAdjacentElement("afterend", f);
		let p = [
			"role",
			"aria-autocomplete",
			"aria-expanded",
			"aria-controls",
			"aria-activedescendant",
			"autocomplete"
		].map((e) => [e, c.getAttribute(e)]);
		c.setAttribute("role", "combobox"), c.setAttribute("aria-autocomplete", "list"), c.setAttribute("aria-expanded", "false"), c.setAttribute("aria-controls", d), c.setAttribute("autocomplete", "off");
		let m = [], h = -1, g = o(), _ = null, v = null, y = async (e, t) => {
			v?.abort(), v = new AbortController();
			let n = new URL(`${r}/${e}`);
			Object.entries({
				...t,
				access_token: l,
				session_token: g
			}).forEach(([e, t]) => {
				n.searchParams.set(e, t);
			});
			try {
				let e = await fetch(n.toString(), { signal: v.signal });
				return e.ok ? await e.json() : null;
			} catch {
				return null;
			}
		}, b = () => {
			f.hidden = !0, f.replaceChildren(), c.setAttribute("aria-expanded", "false"), c.removeAttribute("aria-activedescendant"), h = -1;
		}, x = (e) => {
			let t = Array.from(f.children);
			h = t.length ? (e + t.length) % t.length : -1, t.forEach((e, t) => e.setAttribute("aria-selected", t === h ? "true" : "false")), h >= 0 ? (c.setAttribute("aria-activedescendant", t[h].id), t[h].scrollIntoView({ block: "nearest" })) : c.removeAttribute("aria-activedescendant");
		}, S = async (r) => {
			b();
			let i = await y(`retrieve/${encodeURIComponent(r.mapbox_id)}`, {}), a = Array.isArray(i?.features) ? i.features : [];
			if (g = o(), !a.length) return;
			let s = function(e) {
				let t = e.properties || {}, n = t.context || {}, r = [n.address?.address_number, n.address?.street_name || n.street?.name].filter(Boolean).join(" ");
				return {
					autoComplete: t.full_address || "",
					address1: r || n.address?.name || t.name || "",
					city: n.place?.name || n.locality?.name || "",
					state: n.region?.name || "",
					zip: n.postcode?.name || "",
					country: (n.country?.country_code || "").toUpperCase()
				};
			}(a[0]);
			t.input.setValue("autoComplete", s.autoComplete, r.full_address || r.name), t.input.setValue("address1", s.address1), t.input.setValue("city", s.city), t.input.setValue("state", s.state), t.input.setValue("zip", s.zip), t.input.setValue("country", s.country), e.dispatchEvent(new CustomEvent(n("mapbox", "populate"), {
				bubbles: !0,
				detail: {
					addressProvider: "mapbox",
					addressComponents: a[0],
					state: s.state
				}
			}));
		}, C = () => {
			f.replaceChildren(...m.map((e, t) => {
				let n = document.createElement("li");
				if (n.id = `${d}-${t}`, n.className = "fui-mapbox-option", n.setAttribute("role", "option"), n.setAttribute("aria-selected", "false"), n.textContent = e.name || e.full_address || "", e.place_formatted) {
					let t = document.createElement("span");
					t.className = "fui-mapbox-option-secondary", t.textContent = e.place_formatted, n.appendChild(t);
				}
				return n.addEventListener("mousedown", (t) => {
					t.preventDefault(), S(e);
				}), n;
			})), m.length ? (f.style.top = `${c.offsetTop + c.offsetHeight}px`, f.style.left = `${c.offsetLeft}px`, f.style.width = `${c.offsetWidth}px`, f.hidden = !1, c.setAttribute("aria-expanded", "true"), h = -1) : b();
		}, w = async () => {
			let e = c.value.trim();
			if (e.length < i) {
				m = [], b();
				return;
			}
			let t = await y("suggest", {
				...u,
				q: e
			});
			c.value.trim() === e && (m = Array.isArray(t?.suggestions) ? t.suggestions.filter((e) => typeof e?.mapbox_id == "string") : [], C());
		}, T = (e) => {
			e.isTrusted && (_ && clearTimeout(_), _ = setTimeout(() => void w(), a));
		}, E = (e) => {
			f.hidden || (e.key === "ArrowDown" || e.key === "ArrowUp" ? (e.preventDefault(), x(h + (e.key === "ArrowDown" ? 1 : -1))) : e.key === "Enter" && h >= 0 ? (e.preventDefault(), S(m[h])) : e.key === "Escape" && (e.preventDefault(), b()));
		}, D = () => {
			b();
		};
		return c.addEventListener("input", T), c.addEventListener("keydown", E), c.addEventListener("blur", D), { destroy: () => {
			_ && clearTimeout(_), v?.abort(), c.removeEventListener("input", T), c.removeEventListener("keydown", E), c.removeEventListener("blur", D), f.remove(), p.forEach(([e, t]) => {
				t === null ? c.removeAttribute(e) : c.setAttribute(e, t);
			});
		} };
	},
	unmount: ({ widget: e }) => {
		e.destroy();
	}
});
export { s as mapboxModule };
