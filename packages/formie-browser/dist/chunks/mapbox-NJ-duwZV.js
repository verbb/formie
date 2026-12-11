import { n as e } from "./event-names-BCI2FLD8.js";
import { t } from "./api-CmuOZ0i3.js";
import { t as n } from "./styles-CBQ_fQem.js";
//#region src/js/modules/address/mapbox.ts
var r = "https://api.mapbox.com/search/searchbox/v1", i = 3, a = 250;
n("mapbox", ["\n.fui-mapbox-listbox { position: absolute; z-index: 1000; margin: 2px 0 0; padding: 4px 0; list-style: none; background: #fff; border: 1px solid #d1d5db; border-radius: 4px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12); max-height: 280px; overflow-y: auto; box-sizing: border-box; }\n.fui-mapbox-listbox[hidden] { display: none; }\n.fui-mapbox-option { padding: 6px 10px; cursor: pointer; line-height: 1.3; }\n.fui-mapbox-option[aria-selected=\"true\"], .fui-mapbox-option:hover { background: #f3f4f6; }\n.fui-mapbox-option-secondary { display: block; font-size: 0.85em; color: #6b7280; }\n"]);
function o() {
	return typeof crypto < "u" && typeof crypto.randomUUID == "function" ? crypto.randomUUID() : `${Date.now().toString(16)}-${Math.random().toString(16).slice(2)}`;
}
function s(e) {
	let t = e.properties || {}, n = t.context || {}, r = [n.address?.address_number, n.address?.street_name || n.street?.name].filter(Boolean).join(" ");
	return {
		autoComplete: t.full_address || "",
		address1: r || n.address?.name || t.name || "",
		city: n.place?.name || n.locality?.name || "",
		state: n.region?.name || "",
		zip: n.postcode?.name || "",
		country: (n.country?.country_code || "").toUpperCase()
	};
}
var c = t({
	moduleId: "formie:mapbox",
	load: async () => null,
	mount: ({ field: t, services: n, provider: c }) => {
		let l = n.input.getAutocomplete(), u = c.accessToken || "";
		if (!l || !u) throw Error("Mapbox access token is required");
		let d = {
			types: "address",
			limit: "5"
		};
		c.country && (d.country = c.country), c.language && (d.language = c.language), t.dispatchEvent(new CustomEvent(e("mapbox", "before-init"), {
			bubbles: !0,
			detail: {
				addressProvider: "mapbox",
				options: d
			}
		}));
		let f = `${l.id || "fui-address"}-mapbox-listbox`, p = document.createElement("ul");
		p.id = f, p.className = "fui-mapbox-listbox", p.setAttribute("role", "listbox"), p.hidden = !0, l.insertAdjacentElement("afterend", p);
		let m = [
			"role",
			"aria-autocomplete",
			"aria-expanded",
			"aria-controls",
			"aria-activedescendant",
			"autocomplete"
		].map((e) => [e, l.getAttribute(e)]);
		l.setAttribute("role", "combobox"), l.setAttribute("aria-autocomplete", "list"), l.setAttribute("aria-expanded", "false"), l.setAttribute("aria-controls", f), l.setAttribute("autocomplete", "off");
		let h = [], g = -1, _ = o(), v = null, y = null, b = async (e, t) => {
			y?.abort(), y = new AbortController();
			let n = new URL(`${r}/${e}`);
			Object.entries({
				...t,
				access_token: u,
				session_token: _
			}).forEach(([e, t]) => {
				n.searchParams.set(e, t);
			});
			try {
				let e = await fetch(n.toString(), { signal: y.signal });
				return e.ok ? await e.json() : null;
			} catch {
				return null;
			}
		}, x = () => {
			p.hidden = !0, p.replaceChildren(), l.setAttribute("aria-expanded", "false"), l.removeAttribute("aria-activedescendant"), g = -1;
		}, S = (e) => {
			let t = Array.from(p.children);
			g = t.length ? (e + t.length) % t.length : -1, t.forEach((e, t) => e.setAttribute("aria-selected", t === g ? "true" : "false")), g >= 0 ? (l.setAttribute("aria-activedescendant", t[g].id), t[g].scrollIntoView({ block: "nearest" })) : l.removeAttribute("aria-activedescendant");
		}, C = async (r) => {
			x();
			let i = await b(`retrieve/${encodeURIComponent(r.mapbox_id)}`, {}), a = Array.isArray(i?.features) ? i.features : [];
			if (_ = o(), !a.length) return;
			let c = s(a[0]);
			n.input.setValue("autoComplete", c.autoComplete, r.full_address || r.name), n.input.setValue("address1", c.address1), n.input.setValue("city", c.city), n.input.setValue("state", c.state), n.input.setValue("zip", c.zip), n.input.setValue("country", c.country), t.dispatchEvent(new CustomEvent(e("mapbox", "populate"), {
				bubbles: !0,
				detail: {
					addressProvider: "mapbox",
					addressComponents: a[0],
					state: c.state
				}
			}));
		}, w = () => {
			p.replaceChildren(...h.map((e, t) => {
				let n = document.createElement("li");
				if (n.id = `${f}-${t}`, n.className = "fui-mapbox-option", n.setAttribute("role", "option"), n.setAttribute("aria-selected", "false"), n.textContent = e.name || e.full_address || "", e.place_formatted) {
					let t = document.createElement("span");
					t.className = "fui-mapbox-option-secondary", t.textContent = e.place_formatted, n.appendChild(t);
				}
				return n.addEventListener("mousedown", (t) => {
					t.preventDefault(), C(e);
				}), n;
			})), h.length ? (p.style.top = `${l.offsetTop + l.offsetHeight}px`, p.style.left = `${l.offsetLeft}px`, p.style.width = `${l.offsetWidth}px`, p.hidden = !1, l.setAttribute("aria-expanded", "true"), g = -1) : x();
		}, T = async () => {
			let e = l.value.trim();
			if (e.length < i) {
				h = [], x();
				return;
			}
			let t = await b("suggest", {
				...d,
				q: e
			});
			l.value.trim() === e && (h = Array.isArray(t?.suggestions) ? t.suggestions.filter((e) => typeof e?.mapbox_id == "string") : [], w());
		}, E = (e) => {
			e.isTrusted && (v && clearTimeout(v), v = setTimeout(() => void T(), a));
		}, D = (e) => {
			p.hidden || (e.key === "ArrowDown" || e.key === "ArrowUp" ? (e.preventDefault(), S(g + (e.key === "ArrowDown" ? 1 : -1))) : e.key === "Enter" && g >= 0 ? (e.preventDefault(), C(h[g])) : e.key === "Escape" && (e.preventDefault(), x()));
		}, O = () => {
			x();
		};
		return l.addEventListener("input", E), l.addEventListener("keydown", D), l.addEventListener("blur", O), { destroy: () => {
			v && clearTimeout(v), y?.abort(), l.removeEventListener("input", E), l.removeEventListener("keydown", D), l.removeEventListener("blur", O), p.remove(), m.forEach(([e, t]) => {
				t === null ? l.removeAttribute(e) : l.setAttribute(e, t);
			});
		} };
	},
	unmount: ({ widget: e }) => {
		e.destroy();
	}
});
//#endregion
export { c as mapboxModule };
