import { n as e, t } from "./async-ZA9f-l6r.js";
import { t as n } from "./theme-classes-DrNuVxfN.js";
import { i as r } from "./i18n-_3K79jcM.js";
import { t as i } from "./debug-y7L6bG3V.js";
import { a } from "./event-names-so_z5rHR.js";
var o = 5e3, s = 5e3, c = 12e4;
// src/js/modules/captchas/utils.ts
function l(e) {
	let t = String(e || "asyncDefer").toLowerCase();
	return {
		async: t.includes("async"),
		defer: t.includes("defer")
	};
}
function u(e, t) {
	let n = Array.from(e.querySelectorAll(`input[name="${t}"], textarea[name="${t}"]`));
	for (let e of n) {
		let t = String(e.value || "").trim();
		if (t !== "") return t;
	}
	return "";
}
function d(e, t) {
	return t.some((t) => u(e, t) !== "");
}
function f(e, t, { value: n = "", container: r } = {}) {
	let i = e.querySelector(`input[name="${t}"]`);
	return i || (i = document.createElement("input"), i.type = "hidden", i.name = t, (r || (e instanceof HTMLElement ? e : null))?.appendChild(i)), i.value = n, i;
}
async function p(t, n, r) {
	if (d(t, n)) return !0;
	let i = Date.now() + Math.max(r, 0);
	for (; Date.now() < i;) if (await e(120), d(t, n)) return !0;
	return !1;
}
// src/js/modules/captchas/host.ts
var m = /* @__PURE__ */ new Set([
	"handle",
	"placeholderSelector",
	"errorMessage",
	"sessionKey",
	"value"
]), h = [
	"formie:page:navigate",
	"formie:page:navigate:after",
	"formie:submit:result"
], g = /* @__PURE__ */ new Set(["formie:page:navigate", "formie:page:navigate:after"]);
function _(e, t, n) {
	return e.addEventListener(t, n), () => {
		e.removeEventListener(t, n);
	};
}
function v(e, t) {
	return e instanceof HTMLElement && e.matches(t) ? [e, ...Array.from(e.querySelectorAll(t))] : Array.from(e.querySelectorAll(t));
}
function y(e) {
	if (!(e instanceof HTMLElement) || !e.isConnected || e.hidden || e.closest("[hidden]") || e.closest("[data-formie-page-hidden]") || e.closest("[aria-hidden=\"true\"]")) return !1;
	let t = window.getComputedStyle(e);
	return t.display !== "none" && t.visibility !== "hidden" && e.getClientRects().length > 0;
}
function b(e, t) {
	let n = v(e, t);
	return n.find((e) => y(e)) || n[0] || null;
}
function x(e) {
	e?.querySelector("[data-formie-captcha-error-container]")?.remove();
}
function S(e, t, { defaultPlaceholderSelector: n, defaultTokenFieldNames: i = [], defaultWaitForValueMs: a = 2e3 }) {
	let o = t || {}, s = Object.entries(o).reduce((e, [t, n]) => (m.has(t) || (e[t] = n), e), {}), c = i.map(String).filter(Boolean), l = Number(a), u = typeof o.placeholderSelector == "string" && o.placeholderSelector.trim() !== "" ? o.placeholderSelector.trim() : n, d = typeof o.errorMessage == "string" && o.errorMessage.trim() !== "" ? o.errorMessage.trim() : r("Captcha challenge must be completed."), f = typeof o.sessionKey == "string" && o.sessionKey.trim() !== "" ? o.sessionKey.trim() : null, p = typeof o.value == "string" ? o.value : null;
	return {
		handle: (typeof o.handle == "string" && o.handle.trim() !== "" ? o.handle.trim() : "") || e,
		ui: {
			placeholderSelector: u,
			errorMessage: d
		},
		transport: {
			tokenFieldNames: c,
			waitForValueMs: Number.isFinite(l) ? l : a,
			sessionKey: f,
			value: p
		},
		provider: s
	};
}
function C(e, r, i = {}) {
	let a = e.form || e.root, o = r.ui.placeholderSelector, s = r.handle;
	return {
		form: e.form,
		root: e.root,
		placeholder: {
			query: () => v(e.root, o),
			getPrimary: () => b(e.root, o),
			observe: (n, r) => function(e, n, r, i) {
				let a = /* @__PURE__ */ new Set(), o = !0, s = () => {
					if (!o) return;
					let t = v(e, n), s = new Set(t.filter((e) => y(e)));
					t.forEach((e) => {
						s.has(e) && !a.has(e) && (a.add(e), r(e));
					}), Array.from(a).forEach((e) => {
						s.has(e) || (a.delete(e), i(e));
					});
				}, c = t(s, 20), l = new MutationObserver(() => {
					c();
				});
				l.observe(e, {
					childList: !0,
					subtree: !0,
					attributes: !0,
					attributeFilter: [
						"class",
						"style",
						"hidden",
						"aria-hidden",
						"data-formie-page-hidden"
					]
				});
				let u = [_(window, "resize", () => {
					c();
				}), ...h.map((t) => _(e, t, () => {
					g.has(t) ? s() : c();
				}))];
				return s(), {
					cleanup: () => {
						o && (o = !1, l.disconnect(), u.forEach((e) => {
							e();
						}), Array.from(a).forEach((e) => {
							i(e);
						}), a.clear());
					},
					reconcile: c,
					reconcileImmediate: s,
					getVisible: () => v(e, n).filter((e) => y(e))
				};
			}(e.root, o, n, r),
			createContainer: (e) => function(e) {
				e.innerHTML = "";
				let t = document.createElement("div");
				return e.appendChild(t), t;
			}(e),
			clear: (e) => {
				e && (x(e), e.innerHTML = "");
			}
		},
		errors: {
			getDefaultMessage: () => r.ui.errorMessage,
			show: (t, a) => {
				i.isActive?.() !== !1 && function(e, t, r) {
					if (!e) return;
					x(e);
					let i = document.createElement("div");
					i.setAttribute("data-formie-captcha-error-container", ""), i.setAttribute("aria-live", "polite"), i.setAttribute("aria-atomic", "true"), n(i, r || e, "fieldErrors");
					let a = document.createElement("div");
					a.setAttribute("data-formie-captcha-error", ""), a.setAttribute("role", "alert"), n(a, r || e, "fieldError"), a.textContent = t, i.appendChild(a), e.appendChild(i);
				}(a || b(e.root, o), t || r.ui.errorMessage, e.form || e.root);
			},
			clear: (t) => {
				i.isActive?.() !== !1 && x(t || b(e.root, o));
			}
		},
		tokens: {
			names: r.transport.tokenFieldNames,
			has: (e = r.transport.tokenFieldNames, t = a) => d(t, e),
			read: (e = r.transport.tokenFieldNames[0], t = a) => e ? u(t, e) : "",
			write: (t, { names: n = r.transport.tokenFieldNames, root: o = a, container: s = e.form } = {}) => {
				i.isActive?.() !== !1 && (i.onTokenFieldNames?.(n), n.forEach((e) => {
					f(o, e, {
						value: t,
						container: s
					});
				}));
			},
			clear: (e = r.transport.tokenFieldNames, t = a) => {
				i.isActive?.() !== !1 && function(e, t) {
					t.forEach((t) => {
						Array.from(e.querySelectorAll(`input[name="${t}"], textarea[name="${t}"]`)).forEach((e) => {
							e.value = "";
						});
					});
				}(t, e);
			},
			wait: (e = r.transport.waitForValueMs, t = r.transport.tokenFieldNames, n = a) => p(n, t, e)
		},
		refresh: {
			providerHandle: s,
			onTokensRefreshed: (t) => {
				let n = ["formie:refresh-tokens:after", "formie:refresh-tokens:refreshed"].map((n) => _(e.root, n, (e) => {
					let n = function(e, t) {
						if (!e?.captchas || typeof e.captchas != "object") return null;
						let n = e.captchas[t];
						return !n || typeof n != "object" ? null : n;
					}(function(e) {
						let t = e instanceof CustomEvent ? e.detail : null;
						return !t || typeof t != "object" ? null : t;
					}(e), s);
					n && t(n);
				}));
				return () => {
					n.forEach((e) => {
						e();
					});
				};
			}
		},
		events: {
			onRoot: (t, n) => _(e.root, t, n),
			onForm: (t, n) => e.form ? _(e.form, t, n) : () => {}
		}
	};
}
// src/js/modules/captchas/factories.ts
var w = i("captchas");
function T({ moduleId: e, defaultPlaceholderSelector: t, defaultTokenFieldNames: n = [], defaultWaitForValueMs: r = 2e3, setup: i }) {
	return {
		moduleId: e,
		version: 2,
		surfaces: ["server-rendered", "client-rendered"],
		kind: "captcha",
		match: () => !0,
		setup: async (a) => {
			let o = S(e.split(":")[1], a.options || {}, {
				defaultPlaceholderSelector: t,
				defaultTokenFieldNames: n,
				defaultWaitForValueMs: r
			});
			w.log("Setup module.", {
				moduleId: e,
				placeholderSelector: o.ui.placeholderSelector,
				tokenFieldNames: o.transport.tokenFieldNames
			});
			let s;
			if (a.surface === "client-rendered" && !a.root.querySelector(o.ui.placeholderSelector)) {
				let e = /^\[(data-[a-z0-9-]+)\]$/.exec(o.ui.placeholderSelector)?.[1];
				if (!e) throw Error("The CAPTCHA needs a supported placeholder in the client-rendered form.");
				(s = document.createElement("div")).setAttribute(e, ""), (a.form ?? a.root).append(s);
			}
			let c = new Set(o.transport.tokenFieldNames), l = !0, u = (e) => {
				e.filter(Boolean).forEach((e) => c.add(e));
			};
			u(o.transport.sessionKey ? [o.transport.sessionKey] : []);
			let d = C(a, o, {
				onTokenFieldNames: u,
				isActive: () => l
			}), f = d.events.onForm("formie:unload-warning:collect-exclusions", (e) => {
				let t = e.detail;
				t?.form === a.form && t.exclude(...c);
			}), p = d.refresh.onTokensRefreshed((e) => {
				typeof e.sessionKey == "string" && e.sessionKey.trim() !== "" && u([e.sessionKey.trim()]);
			}), m = () => {
				l = !1, f(), p(), s?.remove();
			};
			try {
				let e = await i({
					...a,
					options: o,
					services: d
				});
				if (!e) {
					m();
					return;
				}
				let t = e.destroy;
				return {
					...e,
					destroy: async () => {
						try {
							await t();
						} finally {
							m();
						}
					}
				};
			} catch (e) {
				throw m(), e;
			}
		}
	};
}
// src/js/modules/captchas/api.ts
var E = function(e) {
	return T({
		moduleId: e.moduleId,
		defaultPlaceholderSelector: e.defaultPlaceholderSelector,
		defaultTokenFieldNames: e.defaultTokenFieldNames,
		setup: async (t) => {
			let n = [], r = /* @__PURE__ */ new Map(), i = /* @__PURE__ */ new Map(), o = /* @__PURE__ */ new Map(), s = null, c = t.services.placeholder.getPrimary(), l = !1, u, d = null, f = async () => d ||= (w.log("Loading captcha provider API.", { moduleId: e.moduleId }), e.load(t)), p = (n) => {
				let a = o.get(n);
				if (a) return a;
				let s = (async () => {
					await i.get(n)?.catch(() => {}), t.services.errors.clear(n);
					let a = r.has(n), o = r.get(n);
					r.delete(n);
					try {
						if (a && e.unmount) {
							let r = await f();
							await e.unmount({
								api: r,
								widget: o,
								placeholder: n,
								services: t.services,
								options: t.options,
								provider: t.options.provider
							});
						}
					} finally {
						n.innerHTML = "", t.services.tokens.clear(), c === n && (c = t.services.placeholder.getPrimary());
					}
				})().finally(() => o.delete(n));
				return o.set(n, s), s;
			}, m = async (n) => {
				let a = o.get(n);
				if (a && await a, l || r.has(n)) return;
				if (i.has(n)) return i.get(n);
				let s = (async () => {
					let i = await f();
					if (l || r.has(n)) return;
					let a = t.services.placeholder.createContainer(n), o = await e.mount({
						api: i,
						placeholder: n,
						container: a,
						services: t.services,
						options: t.options,
						provider: t.options.provider
					});
					r.set(n, o), c = n, w.log("Mounted captcha placeholder widget.", { moduleId: e.moduleId });
				})().finally(() => {
					i.delete(n);
				});
				i.set(n, s), await s;
			}, h = t.services.placeholder.observe((e) => {
				c = e, m(e).catch((e) => {
					u = e;
				});
			}, (e) => {
				l || p(e).catch((e) => {
					u = e;
				});
			});
			n.push(h.cleanup);
			let g = async (n) => {
				if (l) return;
				let i = h.getVisible();
				if (e.reset) {
					let a = await f();
					for (let o of i) {
						let i = r.get(o);
						r.has(o) ? (await e.reset({
							api: a,
							widget: i,
							placeholder: o,
							services: t.services,
							options: t.options,
							provider: t.options.provider,
							reason: n
						}), t.services.tokens.clear(), t.services.errors.clear(o)) : await m(o);
					}
					h.reconcile();
				} else {
					for (let e of Array.from(r.keys())) await p(e);
					for (let e of i) await m(e);
					h.reconcile();
				}
			};
			n.push(t.services.events.onRoot("formie:submit:result", (e) => {
				let t = e instanceof CustomEvent ? e.detail : null;
				t?.stage !== "validate" && (t?.ok !== !1 || t?.stage !== "challenge") && t?.ok !== !0 && g("submit-result");
			})), t.form && n.push(t.services.events.onForm(a("reset"), () => {
				c = t.services.placeholder.getPrimary() || c, window.setTimeout(() => {
					g("reset-state");
				}, 0);
			}));
			let _ = () => s ||= (l = !0, (async () => {
				n.forEach((e) => e()), await Promise.allSettled([...i.values()]);
				let e = (await Promise.allSettled(/* @__PURE__ */ new Set([...o.values(), ...Array.from(r.keys(), p)]))).flatMap((e) => e.status === "rejected" ? [e.reason] : []);
				if (e.length) throw AggregateError(e, "CAPTCHA widgets could not clean up.");
			})());
			h.reconcileImmediate();
			try {
				if (await Promise.all([...i.values()]), u) throw u;
			} catch (e) {
				throw await _().catch((e) => {
					w.warn("Captcha cleanup after failed setup.", { error: e });
				}), e;
			}
			return {
				assertReady: () => {
					if (u) throw u;
				},
				destroy: _,
				beforeSubmit: async (n) => {
					if (n.action !== "submit") return;
					h.reconcileImmediate();
					let i = h.getVisible();
					if (i.length === 0) return;
					let a = i.find((e) => e === c) || i[0];
					await m(a), a = c || a, t.services.errors.clear(a);
					let o = r.get(a);
					if (!r.has(a)) {
						let r = t.services.errors.getDefaultMessage();
						t.services.errors.show(r, a), w.warn("Captcha widget unavailable at challenge stage.", { moduleId: e.moduleId }), n.abort(r);
						return;
					}
					let s = await f();
					await e.challenge({
						api: s,
						widget: o,
						placeholder: a,
						services: t.services,
						options: t.options,
						provider: t.options.provider,
						stageCtx: n
					});
				}
			};
		}
	});
}, D = function({ moduleId: e, defaultPlaceholderSelector: t, defaultTokenFieldNames: n = [], defaultWaitForValueMs: r = 2e3 }) {
	return T({
		moduleId: e,
		defaultPlaceholderSelector: t,
		defaultTokenFieldNames: n,
		defaultWaitForValueMs: r,
		setup: async ({ services: t, options: n, root: r }) => {
			let i = [], a = t.placeholder.getPrimary(), o = n.transport.sessionKey, s = n.transport.value || "", c = (e) => {
				e && o && (e.innerHTML = "", f(e, o, {
					value: s,
					container: e
				}));
			}, l = t.placeholder.observe((t) => {
				a = t, w.log("Passive placeholder visible.", { moduleId: e }), c(t);
			}, (e) => {
				a === e && (a = t.placeholder.getPrimary()), e.innerHTML = "";
			});
			return i.push(l.cleanup), c(a), i.push(t.refresh.onTokensRefreshed((e) => {
				o = typeof e.sessionKey == "string" && e.sessionKey.trim() !== "" ? e.sessionKey.trim() : o, s = typeof e.value == "string" ? e.value : "";
				let n = t.placeholder.getPrimary() || a;
				a = n, c(n);
			})), {
				destroy: () => {
					i.forEach((e) => {
						e();
					});
				},
				beforeSubmit: async (i) => {
					if (i.action !== "submit") return;
					let s = o ? [o] : n.transport.tokenFieldNames;
					if (s.length !== 0 && !await p(r, s, n.transport.waitForValueMs)) {
						let n = t.errors.getDefaultMessage();
						t.errors.show(n, a), w.warn("Passive captcha missing token.", {
							moduleId: e,
							tokenFieldNames: s
						}), i.abort(n);
					}
				}
			};
		}
	});
};
export { o as a, c as i, D as n, s as o, l as r, E as t };
