import { a as e, r as t } from "./shared-x8Hp4G3Z.js";
import { t as n } from "./styles-C-gvCOA-.js";
import { a } from "./theme-classes-DrNuVxfN.js";
import { t as i } from "./async-ZA9f-l6r.js";
import { t as o } from "./debug-y7L6bG3V.js";
import { r } from "./http-BPG54hPb.js";
import { t as s } from "./request-profile-XcvUZy5t.js";
// src/js/modules/fields/summary.ts
var c = "[data-formie-summary-blocks]", l = "[data-formie-summary-container]", u = "formie/fields/get-summary-html", d = "summary", f = o("fields", "summary");
n(d, ["@layer formie-theme{.formie-summary-container{padding:var(--formie-summary-padding);border:var(--formie-border-width) solid var(--formie-color-border);border-radius:var(--formie-radius-sm)}.formie-summary-heading{color:var(--formie-color-heading)}.formie-summary-blocks{gap:var(--formie-gap-summary);display:grid}.formie-summary-blocks[data-formie-loading=true]{min-height:calc(var(--formie-loading-size) + var(--formie-space-4));position:relative}.formie-summary-blocks[data-formie-loading=true]>*{opacity:0;pointer-events:none}.formie-summary-blocks[data-formie-loading=true]:before{content:\"\";background:var(--formie-color-bg);border-radius:inherit;z-index:1;display:block;position:absolute;inset:0}.formie-summary-blocks[data-formie-loading=true]:after{width:var(--formie-loading-size);height:var(--formie-loading-size);content:\"\";border:var(--formie-loading-border-width) solid var(--formie-loading-color);border-radius:var(--formie-radius-full);z-index:2;animation:formie-loading-spin var(--formie-loading-speed) linear infinite;border-top-color:#0000;border-right-color:#0000;display:block;position:absolute;top:50%;left:50%;transform:translate(-50%,-50%)}}"]);
async function p(e, t, n, a) {
	if (!t.accessToken) throw Error("Summary field requires an access token.");
	let i = new FormData(e);
	return i.set("action", u), i.set("accessToken", t.accessToken), r(function(e, t) {
		let n = new URL(e.dataset.formieSummaryEndpoint || t || window.location.href);
		return n.hash = "", n.toString();
	}(e, n), {
		...s(e),
		method: "POST",
		body: i,
		signal: a,
		headers: { Accept: "text/html" }
	});
}
var m = {
	moduleId: `formie:${d}`,
	version: 2,
	surfaces: [
		"server-rendered",
		"client-rendered",
		"cp-edit"
	],
	kind: "field",
	match: (e) => !!e.target.querySelector(c),
	setup: async (n) => {
		let o = n.options || {}, r = n.surface === "client-rendered" && typeof o.summaryUrl == "string" ? o.summaryUrl : null, s = e(n).map((e) => function(e, n, o) {
			let r = e.closest("form");
			if (!(r instanceof HTMLFormElement)) return f.warn("Missing form ancestor; skipping field."), () => {};
			let s = !1, u = !0, m = !1, h = 0, g = 0, _ = null, v = !1, y = function(e) {
				let t = e.querySelector("[data-formie-summary-token]");
				return { accessToken: (t instanceof HTMLInputElement ? t.value : t?.getAttribute("data-formie-summary-token"))?.trim() || null };
			}(e), b = y.accessToken, x = () => {
				let t = e.querySelector(c);
				return t instanceof HTMLElement ? t : null;
			}, S = () => {
				let t = e.querySelector(l);
				return t instanceof HTMLElement ? t : null;
			}, C = (e) => {
				let t = x();
				t && (e ? (t.setAttribute("data-formie-loading", "true"), t.setAttribute("aria-busy", "true"), a(t, r, "loading", !0)) : (t.removeAttribute("data-formie-loading"), t.removeAttribute("aria-busy"), a(t, r, "loading", !1)));
			};
			C(!!y.accessToken);
			let w = () => {
				v || !m || s && !u || (f.log("Queueing fetch."), T());
			}, T = i(async () => {
				if (v) return;
				let n = { accessToken: b };
				if (!x() || !n.accessToken) {
					f.warn("Missing state for fetch.", n), C(!1);
					return;
				}
				g += 1;
				let a = g, i = h;
				_?.abort(), _ = new AbortController(), C(!0);
				try {
					let c = await p(r, n, o, _.signal);
					if (a !== g) return;
					let m = S(), v = document.createElement("template");
					v.innerHTML = c.trim();
					let y = v.content.querySelector(l);
					m && y instanceof HTMLElement ? m.replaceWith(y) : m && (m.innerHTML = c), s = !0, u = h !== i, f.log("Fetch complete.", {
						isDirty: u,
						dirtyVersion: h,
						requestVersion: a
					}), t(e, d, "fetch-summary", {
						summary: e,
						html: c
					});
				} catch (e) {
					if (e instanceof DOMException && e.name === "AbortError") {
						f.log("Fetch aborted.");
						return;
					}
					console.error("[formie] Failed to load summary field HTML.", e);
				} finally {
					a === g && (C(!1), _ = null, u && h !== i && w());
				}
			}, 300), E = (t) => {
				let n = t?.target;
				n instanceof Node && e.contains(n) || (u = !0, h += 1, f.log("Marked dirty.", { dirtyVersion: h }));
			}, D = (e) => {
				E(e), w();
			}, O = (t) => {
				let n = t.detail?.meta?.summaryTokens, a = e.dataset.formieFieldUid;
				if (a && n && typeof n == "object") {
					let e = n[a];
					typeof e == "string" && e && (b = e, S()?.setAttribute("data-formie-summary-token", e));
				}
				E(), f.log("Submit result received; refreshing.", {
					uid: a,
					hasToken: !!b
				}), w();
			}, k = () => {
				E(), f.log("Page navigation received; refreshing."), w();
			}, A = (t) => {
				queueMicrotask(() => {
					t.defaultPrevented || v || (g += 1, _?.abort(), _ = null, b = null, S()?.removeAttribute("data-formie-summary-token"), e.querySelectorAll("input[data-formie-summary-token]").forEach((e) => e.remove()), s = !1, x()?.replaceChildren(), C(!1), E(), w());
				});
			}, j = new IntersectionObserver((n) => {
				(m = !!n[0]?.isIntersecting) && (f.log("Field became visible."), t(e, d, "field-visible", { summary: e }), w());
			}, {
				root: r,
				rootMargin: "50px"
			});
			return j.observe(e), r.addEventListener("input", D), r.addEventListener("change", D), r.addEventListener("reset", A), n.addEventListener("formie:page:navigate:after", k), n.addEventListener("formie:submit:result", O), () => {
				v = !0, g += 1, _?.abort(), j.disconnect(), r.removeEventListener("input", D), r.removeEventListener("change", D), r.removeEventListener("reset", A), n.removeEventListener("formie:page:navigate:after", k), n.removeEventListener("formie:submit:result", O), f.log("Field destroyed.");
			};
		}(e, n.root, r));
		return f.log("Module setup.", { fieldCount: s.length }), await n.emit("formie:module:summary:init", { count: s.length }), { destroy: () => {
			s.forEach((e) => {
				e();
			}), f.log("Module destroy.", { fieldCount: s.length }), n.emit("formie:module:summary:destroy", {});
		} };
	}
};
export { m as summaryModule };
