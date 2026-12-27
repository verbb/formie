import { s as e } from "./dist-DVk6DRWd.js";
import { t } from "./request-profile-XcvUZy5t.js";
// src/js/utils/country-from-ip.ts
var n = "formie/address/country-from-ip", r = /* @__PURE__ */ new Map();
async function i(i = n, a) {
	let o = new URL(/^https?:\/\//.test(i) || i.startsWith("/") ? i : `/actions/${i}`, window.location.origin).toString();
	return r.has(o) || r.set(o, (async () => {
		try {
			let n = await e(o, { headers: { Accept: "application/json" } }, t(a));
			if (!n.ok) return null;
			let r = await n.json();
			return r?.countryCode ? r : null;
		} catch {
			return null;
		}
	})()), r.get(o);
}
function a(e = n, t) {
	return (n) => {
		i(e, t).then((e) => {
			n(e?.countryCode?.toLowerCase() || "");
		});
	};
}
export { i as n, a as t };
