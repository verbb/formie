import { f as e, r as t, u as n } from "./shared-x8Hp4G3Z.js";
import { t as r } from "./styles-C-gvCOA-.js";
import { t as i } from "./csrf-aeHT3Zx0.js";
import { a, i as o, r as s } from "./event-names-so_z5rHR.js";
import { n as c } from "./http-BPG54hPb.js";
// src/js/modules/fields/file-upload.ts
var l = "input[type=\"file\"][data-formie-file-input]", u = o("uploaded"), d = a("reset"), f = "data-formie-file-upload-key", p = "data-formie-file-upload-hydrate-endpoint", m = "data-formie-file-upload-anchor", h = "data-formie-file-upload-asset-id", g = "data-formie-file-upload-entry", _ = [
	"fileLimit",
	"fileSizeMinLimit",
	"fileSizeMaxLimit"
], v = "file-upload", y = "file-upload", b = s("repeater", "init-row"), x = "[data-formie-field-handle]";
r(y, ["@layer formie-theme{.formie-file-input{padding:var(--formie-space-1);line-height:var(--formie-line-height-base);cursor:pointer}.formie-file-input::file-selector-button{appearance:none;padding:calc(var(--formie-control-padding-y) - 1px) var(--formie-space-2);min-height:calc(var(--formie-control-height) - (var(--formie-space-1) * 2));border:var(--formie-border-width) solid var(--formie-color-border-control);border-radius:calc(var(--formie-radius-sm) - 1px);background:var(--formie-color-surface-subtle);color:var(--formie-color-heading);font-weight:var(--formie-font-weight-normal);font-size:var(--formie-font-size-xs);white-space:nowrap;cursor:pointer;margin-inline-end:var(--formie-space-2);line-height:1.1;transition:border-color .15s,background-color .15s,color .15s,box-shadow .15s}.formie-file-input::-webkit-file-upload-button{appearance:none;padding:calc(var(--formie-control-padding-y) - 1px) var(--formie-space-2);min-height:calc(var(--formie-control-height) - (var(--formie-space-1) * 2));border:var(--formie-border-width) solid var(--formie-color-border-control);border-radius:calc(var(--formie-radius-sm) - 1px);background:var(--formie-color-surface-subtle);color:var(--formie-color-heading);font-weight:var(--formie-font-weight-normal);font-size:var(--formie-font-size-xs);white-space:nowrap;cursor:pointer;margin-inline-end:var(--formie-space-2);line-height:1.1;transition:border-color .15s,background-color .15s,color .15s,box-shadow .15s}.formie-file-input:hover::file-selector-button{border-color:color-mix(in srgb, var(--formie-color-border-control) 70%, var(--formie-color-heading) 30%);background:var(--formie-color-surface-muted)}.formie-file-input:hover::-webkit-file-upload-button{border-color:color-mix(in srgb, var(--formie-color-border-control) 70%, var(--formie-color-heading) 30%);background:var(--formie-color-surface-muted)}.formie-file-input:focus{outline:0}.formie-file-input:focus-visible::file-selector-button{border-color:var(--formie-color-focus-ring)}.formie-file-input:focus-visible::-webkit-file-upload-button{border-color:var(--formie-color-focus-ring)}.formie-field-has-error .formie-file-input::file-selector-button{border-color:var(--formie-color-danger)}.formie-field-has-error .formie-file-input::-webkit-file-upload-button{border-color:var(--formie-color-danger)}.formie-file-summary{padding:var(--formie-file-summary-padding);gap:var(--formie-gap-file-summary);border:var(--formie-border-width) solid var(--formie-color-border-control);border-radius:var(--formie-radius-sm)}.formie-file-summary-container{padding-left:var(--formie-list-indent);margin:0}}"]);
function S(e) {
	return !!e && typeof e == "object" && !Array.isArray(e);
}
function C(e) {
	let t = Number(e);
	return Number.isInteger(t) && t > 0 ? t : null;
}
function w(e) {
	return typeof e == "string" ? e.trim() : "";
}
function T(e) {
	return e.getAttribute("data-formie-field-handle")?.trim() || "";
}
function E(e) {
	return e.name.endsWith("[]") ? e.name.slice(0, -2) : e.name;
}
function D(e) {
	return Array.from(e.querySelectorAll("input[type=\"hidden\"]")).filter((e) => e instanceof HTMLInputElement);
}
function O(e) {
	if (Array.isArray(e)) return null;
	let t = C(e);
	if (t) return {
		assetId: t,
		filename: ""
	};
	if (!S(e)) return null;
	let n = C(e.assetId ?? e.id ?? e.value), r = w(e.filename ?? e.title ?? e.label ?? e.name), i = w(e.url) || null;
	return !n && !r ? null : {
		assetId: n,
		filename: r,
		url: i,
		uploadUid: w(e.uploadUid) || null,
		attachToken: w(e.attachToken) || null,
		viewToken: w(e.viewToken ?? e.uploadToken) || null
	};
}
function k(e) {
	if (!Array.isArray(e)) {
		let t = O(e);
		return t ? [t] : [];
	}
	return e.flatMap((e) => {
		if (Array.isArray(e)) return k(e);
		let t = O(e);
		return t ? [t] : [];
	});
}
function A(e) {
	return e ? Array.from(e.querySelectorAll("[data-formie-file-summary-item]")).map((e) => ({
		assetId: null,
		filename: e.textContent?.trim() || ""
	})).filter((e) => e.filename !== "") : [];
}
function j(e, t) {
	return function(e, t) {
		let n = function(e) {
			return `${E(e)}[]`;
		}(t);
		return D(e).filter((e) => e.hasAttribute(h) || e.name === n && e.value.trim() !== "");
	}(e, t).map((t) => ({
		assetId: C(t.getAttribute(h)) ?? C(t.value),
		filename: "",
		viewToken: t.getAttribute("data-formie-file-upload-token"),
		uploadUid: t.name.endsWith("[uploadUid]") ? t.value : null,
		attachToken: D(e).find((e) => e.name === t.name.replace(/\[uploadUid\]$/, "[attachToken]"))?.value
	})).filter((e) => e.assetId !== null);
}
function M(e, t) {
	return e.length ? e.map((e, n) => ({
		...e,
		assetId: e.assetId,
		filename: t[n]?.filename || ""
	})) : t;
}
function N(e) {
	return e.map((e) => e.trim().toLowerCase()).filter(Boolean);
}
function P(e, t) {
	let n = N(e.map((e) => e.filename)), r = N(t);
	return !n.length || !r.length ? !1 : n.every((e) => r.includes(e));
}
function F(e, t) {
	let n = e.querySelector("[data-formie-file-summary]");
	if (n) return n;
	let r = document.createElement("div");
	return r.className = "formie-file-summary", r.setAttribute("data-formie-file-summary", "true"), t.insertAdjacentElement("afterend", r), r;
}
function I(e) {
	let t = e.pendingFiles.length ? e.pendingFiles : e.uploadedAssets.map((e) => e.filename || (e.assetId ? `Asset #${e.assetId}` : "")).filter(Boolean), n = e.summaryRoot || e.field.querySelector("[data-formie-file-summary]");
	if (!t.length) {
		n && (n.replaceChildren(), n.hidden = !0), e.summaryRoot = n;
		return;
	}
	let r = n || F(e.field, e.input);
	if (!r) return;
	r.hidden = !1, e.summaryRoot = r;
	let i = document.createElement("ul");
	i.className = "formie-file-summary-container", i.setAttribute("data-formie-file-summary-container", "true"), t.forEach((e) => {
		let t = document.createElement("li");
		t.className = "formie-file-summary-item", t.setAttribute("data-formie-file-summary-item", "true"), t.textContent = e, i.appendChild(t);
	}), r.replaceChildren(i);
}
function L(e, t, n) {
	let r = function(e, t) {
		let n = E(t), r = D(e).find((e) => e.hasAttribute(m) || e.name === n && e.value === "");
		if (r) return r.setAttribute(m, "true"), r.name = n, r.value = "", r;
		let i = document.createElement("input");
		return i.type = "hidden", i.name = n, i.value = "", i.setAttribute(m, "true"), t.insertAdjacentElement("afterend", i), i;
	}(e, t), i = E(t);
	D(e).filter((e) => e.hasAttribute(g) || e.name === `${i}[]` && e.value.trim() !== "").forEach((e) => {
		e.remove();
	}), n.forEach((e, t) => {
		if (!e.assetId) return;
		let n = document.createElement("input");
		n.type = "hidden";
		let a = e.uploadUid && e.attachToken;
		if (n.name = `${i}[${t}][${a ? "uploadUid" : "assetId"}]`, n.value = a ? e.uploadUid : String(e.assetId), n.setAttribute(g, "true"), n.setAttribute(h, String(e.assetId)), e.viewToken && n.setAttribute("data-formie-file-upload-token", e.viewToken), r.insertAdjacentElement("afterend", n), r = n, a) {
			let n = document.createElement("input");
			n.type = "hidden", n.name = `${i}[${t}][attachToken]`, n.value = e.attachToken, n.setAttribute(g, "true"), r.insertAdjacentElement("afterend", n), r = n;
		}
	}), t.value = "";
}
async function R(e, t, n) {
	if (!n.map((e) => e.assetId).filter((e) => e !== null).length) return n;
	let r = t.getAttribute(p)?.trim() || "/actions/formie/file-upload/hydrate", a = k((await c(r, {
		profile: e.closest("form")?.dataset.formieRequestProfile,
		method: "POST",
		body: function(e, t, n) {
			let r = t.form, a = new FormData(), o = function(e) {
				if (!e) return "";
				let t = e.querySelector("input[name=\"handle\"]");
				return t instanceof HTMLInputElement && t.value.trim() ? t.value.trim() : e.getAttribute("data-formie-handle")?.trim() || "";
			}(r), s = T(e);
			return o && a.append("handle", o), s && a.append("fieldHandle", s), [
				"submissionUid",
				"resumeToken",
				"submissionEditToken",
				"siteId",
				"renderId",
				"draftContext",
				"draftContextToken"
			].forEach((e) => {
				let t = r?.querySelector(`input[name="${e}"]`);
				t instanceof HTMLInputElement && t.value.trim() && a.append(e, t.value.trim());
			}), n.forEach((e) => {
				e.assetId && (a.append("assetIds[]", String(e.assetId)), e.viewToken && a.append(`uploadTokens[${e.assetId}]`, e.viewToken));
			}), i(a, r), a;
		}(e, t, n)
	})).assets);
	if (!a.length) return n;
	let o = new Map(a.map((e) => [e.assetId, e]));
	return n.map((e) => {
		if (!e.assetId || !o.has(e.assetId)) return e;
		let t = o.get(e.assetId);
		return {
			...e,
			assetId: e.assetId,
			filename: t.filename || e.filename,
			url: t.url ?? e.url
		};
	});
}
var z = {
	moduleId: `formie:${y}`,
	version: 2,
	surfaces: [
		"server-rendered",
		"client-rendered",
		"cp-edit"
	],
	kind: "field",
	match: (e) => !!e.target.querySelector(l),
	setup: async (r) => {
		let i = r.form, a = /* @__PURE__ */ new WeakSet(), o = [], s = (e) => {
			(function(e) {
				return Array.from(e.querySelectorAll(l)).filter((e) => e instanceof HTMLInputElement);
			})(e).forEach((e) => {
				if (a.has(e)) return;
				let n = function(e) {
					let t = e.closest(x);
					return t instanceof HTMLElement ? t : null;
				}(e);
				n && (a.add(e), o.push(function(e, n, r) {
					let i = {
						field: e,
						input: n,
						summaryRoot: F(e, n),
						uploadedAssets: M(j(e, n), A(e.querySelector("[data-formie-file-summary]"))),
						pendingFiles: [],
						hydrationToken: 0
					}, a = () => {
						i.pendingFiles = Array.from(n.files || []).map((e) => e.name), I(i);
					}, o = async (r) => {
						i.hydrationToken += 1;
						let a = i.hydrationToken;
						i.pendingFiles = [], i.uploadedAssets = r, L(e, n, r), I(i);
						try {
							let o = await R(e, n, r);
							if (a !== i.hydrationToken) return;
							let s = j(e, n);
							if (s.length !== r.length || s.some((e, t) => e.assetId !== r[t].assetId)) return;
							i.uploadedAssets = o, I(i), t(e, y, "uploaded-assets-sync", {
								fileUpload: e,
								assets: o
							});
						} catch (e) {
							console.error("[formie] Failed to hydrate uploaded file details.", e);
						}
					}, s = () => {
						i.hydrationToken += 1, i.pendingFiles = [], i.uploadedAssets = [], L(e, n, []), I(i);
					}, c = (t) => {
						var r;
						let a = T(e);
						if (!a) return;
						let s = function(e, t) {
							let n = e.detail;
							if (!S(n)) return [];
							let r = w(n.fieldHandle), i = w(n.inputKey), a = w(n.inputName ?? n.name), o = S(n.data) ? n.data : null, s = w(o?.fieldHandle), c = w(o?.inputKey), l = w(o?.inputName ?? o?.name), u = [], d = !1, f = !1, p = !1;
							if (i !== "" && i === t.inputKey && (d = !0, u.push(n.uploadedAssets, n.assets, n.assetIds, n.data)), a !== "" && a === t.inputName && (f = !0, u.push(n.uploadedAssets, n.assets, n.assetIds, n.data)), r === t.fieldHandle && (p = !0, u.push(n.uploadedAssets, n.assets, n.assetIds, n.data)), o) {
								let e = [
									o.uploadedAssets,
									o.assets,
									o.assetIds,
									o.data
								];
								c !== "" && c === t.inputKey && (d = !0, u.push(...e)), l !== "" && l === t.inputName && (f = !0, u.push(...e)), s === t.fieldHandle && (p = !0, u.push(...e));
							}
							[
								n.assets,
								n.assetIds,
								n.data
							].forEach((e) => {
								S(e) && (t.inputKey && t.inputKey in e && (d = !0, u.push(e[t.inputKey])), t.inputName in e && (f = !0, u.push(e[t.inputName])), t.fieldHandle in e && u.push(e[t.fieldHandle]));
							});
							for (let e of u) {
								let n = k(e);
								if (n.length && (d || f || p || P(n, t.pendingFiles))) return n;
							}
							return [];
						}(t, {
							fieldHandle: a,
							inputKey: (r = n).getAttribute(f)?.trim() || r.getAttribute("data-formie-input-id")?.trim() || "",
							inputName: n.name,
							pendingFiles: i.pendingFiles
						});
						s.length && o(s);
					}, l = () => {
						s();
					};
					return n.addEventListener("change", a), r?.addEventListener(u, c), r?.addEventListener(d, l), (() => {
						let t = j(e, n), r = A(i.summaryRoot);
						i.uploadedAssets = M(t, r), i.uploadedAssets.some((e) => e.assetId && !e.filename) ? o(i.uploadedAssets) : I(i);
					})(), () => {
						n.removeEventListener("change", a), r?.removeEventListener(u, c), r?.removeEventListener(d, l);
					};
				}(n, e, i)));
			});
		};
		(function(t) {
			e(t, v, (e) => {
				e.addValidator("fileLimit", ({ input: e }) => {
					let t = parseInt(e.getAttribute("data-formie-file-limit") || "", 10);
					return e.type !== "file" || !t || !("files" in e) || !e.files?.length || e.files.length <= t;
				}, ({ input: e, t }) => e.getAttribute("data-formie-validation-max-files-message") ?? t("Choose up to {files} files.", { files: e.getAttribute("data-formie-file-limit") || "" })), e.addValidator("fileSizeMinLimit", ({ input: e }) => {
					let t = parseFloat(e.getAttribute("data-formie-size-min-limit") || "") * 1e3 * 1e3;
					return e.type !== "file" || !t || !("files" in e) || !e.files?.length || Array.from(e.files).every((e) => e.size >= t);
				}, ({ input: e, t }) => e.getAttribute("data-formie-validation-min-file-size-message") ?? t("File must be larger than {filesize} MB.", { filesize: e.getAttribute("data-formie-size-min-limit") || "" })), e.addValidator("fileSizeMaxLimit", ({ input: e }) => {
					let t = parseFloat(e.getAttribute("data-formie-size-max-limit") || "") * 1e3 * 1e3;
					return e.type !== "file" || !t || !("files" in e) || !e.files?.length || Array.from(e.files).every((e) => e.size <= t);
				}, ({ input: e, t }) => e.getAttribute("data-formie-validation-max-file-size-message") ?? t("File must be smaller than {filesize} MB.", { filesize: e.getAttribute("data-formie-size-max-limit") || "" }));
			});
		})(i), s(r.target);
		let c = (e) => {
			let t = e.detail;
			if (!S(t)) return;
			let n = t.row;
			n instanceof HTMLElement && s(n);
		};
		return i?.addEventListener(b, c), await r.emit("formie:module:file-upload:init", { count: o.length }), { destroy: () => {
			i?.removeEventListener(b, c), o.forEach((e) => {
				e();
			}), function(e) {
				n(e, v, _);
			}(i), r.emit("formie:module:file-upload:destroy", {});
		} };
	}
};
export { z as fileUploadModule };
