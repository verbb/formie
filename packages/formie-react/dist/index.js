import { FORMIE_HTML_EVENT_NAMES as a, createFormieClient as to, mountClientRenderedModules as no } from "@verbb/formie-browser";
import { Fragment as ro, cloneElement as i, createContext as e, createElement as o, isValidElement as s, useContext as c, useEffect as l, useMemo as u, useRef as d, useState as f } from "react";
import { CLIENT_FORM_EVENT_NAMES as p, PHONE_COUNTRY_CHANGE_EVENT as m, VISUALLY_HIDDEN_STYLE as h, addressAutocompleteMarkup as g, addressPartMarker as _, addressStatePart as v, allOptionsSelected as y, attachPointerReorder as b, checkboxToggle as x, clientActionAllowed as S, compositePartDefinitions as C, createClientFormInstance as w, createGraphqlClientTransport as T, createRepeaterRowValue as E, createRestClientTransport as D, createTableRowValue as O, customFieldMarkup as k, datePickerInputValue as A, datePickerValue as j, dateRangePickerMarkup as M, dateRangePickerValue as N, displayFieldContent as P, dropdownOptions as F, fieldContentPath as I, fieldOptions as L, focusClientFormResult as R, getClientErrorAriaLive as z, getClientFieldIds as B, getClientFieldLabelTarget as V, getClientFieldLayout as H, getClientPageProgress as ee, getClientString as U, isAddressAutocompletePart as te, isAddressField as ne, isArrayValuedField as re, isCalculationField as ie, isCompositeField as ae, isDatePickerField as oe, isDateRangePickerField as se, isDynamicAddressStatePart as ce, isFieldLabelHidden as le, isFieldLabelVisuallyHidden as ue, isFileField as de, isKnownClientFieldType as et, isPhoneCountryEnabled as tt, isRepeatableField as nt, isRichTextField as rt, isSearchableDropdown as it, joinIdReferences as at, loadAddressSubdivisions as ot, loadClientFormBootstrap as st, loadGraphqlClientFormBootstrap as ct, moveListItem as lt, paymentFieldMarkup as ut, phoneFieldValue as dt, readAddressParts as en, readCustomFieldControls as tn, readPhoneFieldControls as nn, readUploadManagerEntries as rn, repeaterRowDefinitions as an, resolveClientRendererType as on, searchableDropdownMarkup as sn, searchableDropdownValue as cn, showsClientPageTitle as ln, summaryFieldMarkup as un, surveyLikertRows as dn, surveyRankOrder as er, tableColumns as tr, textLimitCounter as nr, toggleAllOptions as rr, uploadManagerMarkup as ir } from "@verbb/formie-core";
import { jsx as ar, jsxs as or } from "react/jsx-runtime";
// src/stable.ts
function W(e, t) {
	if (e == null) return String(e);
	if (typeof e == "string") return JSON.stringify(e);
	if (typeof e == "number" || typeof e == "boolean") return String(e);
	if (typeof e == "function") return "[function]";
	if (typeof File < "u" && e instanceof File) return `[file:${e.name}:${e.size}:${e.type}]`;
	if (typeof Blob < "u" && e instanceof Blob) return `[blob:${e.size}:${e.type}]`;
	if (Array.isArray(e)) return `[${e.map((e) => W(e, t)).join(",")}]`;
	if (typeof e == "object") {
		if (t.has(e)) return "[circular]";
		t.add(e);
		let n = Object.entries(e).sort(([e], [t]) => e.localeCompare(t)).map(([e, n]) => `${JSON.stringify(e)}:${W(n, t)}`);
		return t.delete(e), `{${n.join(",")}}`;
	}
	return JSON.stringify(String(e));
}
function G(e) {
	return W(e, /* @__PURE__ */ new WeakSet());
}
// src/definition-form.tsx
var sr = e(null);
function cr(e) {
	return "definition" in e;
}
async function lr(e) {
	return cr(e) ? e.definition : e.transport === "graphql" ? ct({
		endpoint: e.endpoint,
		profile: e.profile,
		formHandle: e.formHandle,
		siteId: e.siteId,
		query: e.query
	}) : st({
		endpoint: e.endpoint,
		profile: e.profile,
		formHandle: e.formHandle,
		siteId: e.siteId,
		query: e.query
	});
}
function ur(e) {
	let t = cr(e) ? e.transport : {
		type: e.transport,
		endpoint: e.endpoint,
		profile: e.profile,
		formHandle: e.formHandle,
		siteId: e.siteId,
		query: e.query
	};
	return t.type === "graphql" ? T(t) : D(t);
}
function dr({ errors: e }) {
	return e.length === 0 ? null : o("div", {
		className: "formie-react-errors",
		role: "alert",
		tabIndex: -1,
		"data-formie-form-message": !0
	}, o("ul", null, e.map((e, t) => o("li", { key: `${e}:${t}` }, e))));
}
function ei({ field: e, errors: t, errorId: n, errorAriaLive: r, inputId: i, labelId: a, instructionsId: s, children: c }) {
	let { slots: l } = K(), u = (t, n, r) => {
		let i = l[t];
		return i ? o(i, {
			slotKey: t,
			children: n,
			attributes: r,
			field: e
		}) : n;
	}, d = H(e), f = e.label && !le(e) ? u("label", o("label", {
		key: "label",
		className: "formie-react-label",
		style: ue(e) ? h : void 0,
		id: a || void 0,
		htmlFor: i && V(e, q(e)) === "control" ? i : void 0
	}, e.label)) : null, p = e.instructions ? u("instructions", o("div", {
		key: "instructions",
		className: "formie-react-description",
		id: s || void 0,
		dangerouslySetInnerHTML: { __html: e.instructions }
	})) : null, m = u("input", o("div", {
		key: "input",
		className: "formie-react-input"
	}, c)), g = u("errors", o("ul", {
		key: "errors",
		id: n,
		className: "formie-react-field-errors",
		style: t.length === 0 ? { position: "absolute" } : void 0,
		"data-formie-field-errors": !0,
		"aria-live": r === "off" ? void 0 : r,
		"aria-atomic": r === "off" ? void 0 : "true"
	}, t.map((e, t) => o("li", { key: `${e}:${t}` }, e))), {
		id: n,
		style: t.length === 0 ? { position: "absolute" } : void 0,
		"data-formie-field-errors": !0,
		"aria-live": r === "off" ? void 0 : r,
		"aria-atomic": r === "off" ? void 0 : "true"
	}), _ = [
		d.instructions === "above" ? p : null,
		d.errors === "above" ? g : null,
		m,
		d.instructions === "below" ? p : null,
		d.errors === "below" ? g : null
	], v = d.label === "left" || d.label === "right" ? [o("div", {
		key: "content",
		className: "formie-react-field-content"
	}, _)] : _;
	return o("div", {
		className: "formie-react-field",
		"data-formie-field-type": e.type,
		"data-formie-field-uid": e.uid,
		"data-formie-field-handle": e.handle,
		"data-formie-field-required": e.required ? "true" : void 0,
		"data-formie-label-position": d.label,
		"data-formie-instructions-position": d.instructions,
		"data-formie-error-position": d.errors
	}, d.label === "below" || d.label === "right" ? [...v, f] : [f, ...v]);
}
function ti({ children: e }) {
	let { instance: t } = K(), n = d(null);
	return l(() => {
		let e = !1, r;
		return t.setBrowserModuleGuard(() => {
			throw Error("Form features are still loading.");
		}), no(n.current, t).then((t) => {
			e ? t.destroy() : r = t;
		}), () => {
			e = !0, r?.destroy();
		};
	}, [t]), o("div", { ref: n }, e);
}
function ni({ definition: e, session: t, state: n, children: r, className: i, onSubmit: a }) {
	let { instance: s } = K(), c = d(null), u = d(n.currentPageId), f = d(null);
	return l(() => s.on("formie:submit:result", () => {
		f.current = u.current;
	}), [s]), l(() => {
		f.current !== null && (R(c.current, f.current), f.current = null), u.current = n.currentPageId;
	}), o("form", {
		ref: c,
		className: i,
		onSubmit: async (e) => {
			e.preventDefault(), await a();
		},
		"data-formie-definition": e.handle,
		"data-formie-render-id": t.tokens.render
	}, r);
}
function ri({ page: e, state: t, children: n }) {
	let r = ln(t.definition) && !!e.label, i = `formie-${t.session.tokens.render || t.session.id}-page-${e.id}-title`;
	return o("section", {
		"data-page-id": e.id,
		"data-formie-page-id": e.id,
		className: "formie-react-page",
		tabIndex: -1,
		"aria-labelledby": r ? i : void 0,
		"aria-label": !r && t.definition.pages.length > 1 && e.label ? e.label : void 0
	}, r ? o("h3", {
		id: i,
		className: "formie-react-page-title"
	}, e.label) : null, n);
}
function ii(e) {
	let t = ee(e.definition, e.currentPageId);
	if (!t) return null;
	let n = o("span", {
		key: "value",
		className: "formie-react-progress-value",
		"aria-hidden": "true"
	}, `${t.percent}%`), r = ![
		"left",
		"right",
		"hidden"
	].includes(t.valuePosition);
	return o("div", {
		key: "progress",
		className: "formie-react-progress",
		"data-formie-progress-position": t.position,
		"data-formie-progress-value-position": t.valuePosition,
		"data-formie-progress-state": t.percent <= 0 ? "start" : t.percent >= 100 ? "end" : "middle"
	}, [
		t.valuePosition === "left" ? n : null,
		o("div", {
			key: "track",
			className: "formie-react-progress-track",
			role: "progressbar",
			"aria-label": U(e.definition, "progress"),
			"aria-valuenow": t.percent,
			"aria-valuemin": 0,
			"aria-valuemax": 100
		}, o("div", {
			className: "formie-react-progress-bar",
			style: { width: `${t.percent}%` }
		}, r ? n : null)),
		t.valuePosition === "right" ? n : null
	]);
}
function K() {
	let e = c(sr);
	if (!e) throw Error("Formie definition hooks must be used within a client-rendered <FormieClientForm />.");
	return e;
}
function q(e) {
	return on(e);
}
function J(e, t) {
	return e.length > 0 ? {
		"aria-invalid": "true",
		"aria-errormessage": t,
		"aria-describedby": t
	} : {};
}
function ai(e, t) {
	return t.labelledByWrapper && e.instructions ? t.instructionsId : null;
}
function Y(e, t) {
	let n = t.errors.length > 0;
	return {
		id: t.inputId || void 0,
		"aria-label": t.labelledByWrapper ? void 0 : e.label || e.handle,
		"aria-required": e.required ? "true" : void 0,
		"aria-invalid": n ? "true" : void 0,
		"aria-errormessage": n ? t.errorId : void 0,
		"aria-describedby": at(ai(e, t), n && t.errorId),
		autoComplete: typeof e.input.autocomplete == "string" ? e.input.autocomplete : void 0,
		..._(e) ? { [_(e)]: "true" } : {}
	};
}
function X(e, t, n) {
	return {
		role: n,
		"aria-labelledby": t.labelledByWrapper ? t.labelId : void 0,
		"aria-label": t.labelledByWrapper ? void 0 : e.label || e.handle,
		"aria-required": n === "radiogroup" && e.required ? "true" : void 0,
		"aria-describedby": at(ai(e, t))
	};
}
function Z(e, t, n, r, i, a = q(e)) {
	let s = e.input;
	if (a === "multi-line-text" && rt(e)) return o("div", {
		className: "formie-react-rich-text",
		onInput: (e) => {
			e.target instanceof HTMLTextAreaElement && r(e.target.value);
		}
	}, o("div", {
		key: "editor",
		"data-formie-rich-text": "true"
	}), o("textarea", {
		key: "input",
		...Y(e, i),
		"data-formie-multi-line-text-input": "true",
		style: { display: "none" },
		value: typeof t == "string" ? t : "",
		readOnly: !0,
		disabled: n,
		placeholder: typeof s.placeholder == "string" ? s.placeholder : void 0
	}));
	if (a === "multi-line-text") return o("textarea", {
		...Y(e, i),
		value: typeof t == "string" ? t : "",
		disabled: n,
		placeholder: typeof s.placeholder == "string" ? s.placeholder : void 0,
		onChange: (e) => {
			r(e.target.value);
		}
	});
	if (a === "dropdown" && it(e)) return o("div", {
		className: "formie-react-combobox",
		onInput: (t) => {
			t.target instanceof HTMLSelectElement && r(cn(e, t.target));
		}
	}, o("div", { dangerouslySetInnerHTML: { __html: sn(e, {
		id: i.inputId || void 0,
		"aria-required": e.required ? "true" : void 0,
		disabled: n,
		..._(e) ? { [_(e)]: !0 } : {}
	}) } }));
	if (a === "dropdown") {
		let a = s.multiple === !0, c = re(e), l = (Array.isArray(t) ? t : t == null ? [] : [t]).map((e) => String(e)), u = a ? L(e) : F(e), d = l[0] ?? "", f = !a && d === "" && !u.some((e) => e.value === "");
		return o("select", {
			...Y(e, i),
			value: a ? l : d,
			disabled: n,
			multiple: a,
			onChange: (e) => {
				let t = e.target;
				r(a ? Array.from(t.selectedOptions).map((e) => e.value) : c ? t.value === "" ? [] : [t.value] : t.value);
			}
		}, [f ? o("option", {
			key: `${e.id}:empty`,
			value: "",
			disabled: !0,
			hidden: !0
		}) : null, ...u.map((t) => o("option", {
			key: `${e.id}:${t.value}`,
			value: t.value,
			disabled: t.disabled
		}, t.label))]);
	}
	let c = typeof s.inputType == "string" ? s.inputType : e.type === "email" ? "email" : e.type === "phone" ? "tel" : e.type === "number" ? "number" : "text";
	return o("input", {
		...Y(e, i),
		type: c,
		value: typeof t == "string" || typeof t == "number" ? String(t) : "",
		disabled: n,
		readOnly: ie(e) || void 0,
		placeholder: typeof s.placeholder == "string" ? s.placeholder : void 0,
		onChange: (e) => {
			r(e.target.value);
		}
	});
}
function oi({ field: e, value: t, labelling: n, disabled: r, setValue: a }) {
	let c = d(null), u = d({
		value: t,
		setValue: a
	}), f = tt(e), p = dt(t);
	l(() => {
		u.current = {
			value: t,
			setValue: a
		};
	}, [t, a]), l(() => {
		let e = c.current;
		if (!e) return;
		let t = () => {
			u.current.setValue(nn(e, dt(u.current.value)));
		};
		return e.addEventListener(m, t), () => {
			e.removeEventListener(m, t);
		};
	}, [f]);
	let h = Z(e, p.number, r, (e) => {
		a({
			...nn(c.current, p),
			number: String(e ?? "")
		});
	}, n, "phone");
	return !f || !s(h) ? h : o("div", {
		ref: c,
		className: "formie-react-phone"
	}, i(h, { "data-formie-phone-input": "true" }), o("input", {
		type: "hidden",
		value: p.country ?? "",
		readOnly: !0,
		"data-formie-phone-country-input": "true"
	}));
}
function si({ field: e, value: t, disabled: n, setValue: r, labelling: i, inputId: a, errors: s, errorId: c }) {
	let l = L(e), u = dn(e), d = u.length > 0, f = d && t && typeof t == "object" ? t : {}, p = a || `${e.id}-likert`;
	return o("div", {
		className: "formie-react-likert",
		...X(e, i, "group")
	}, o("table", null, o("thead", null, o("tr", null, o("td", { key: "corner" }), ...l.map((e, t) => o("th", {
		key: e.value,
		id: `${p}-col-${t}`,
		scope: "col"
	}, e.label)))), o("tbody", null, (d ? u : [{
		label: "",
		value: ""
	}]).map((e, i) => {
		let a = d ? String(f[e.value] ?? "") : t == null ? "" : String(t), u = `${p}-row-${i}`;
		return o("tr", { key: e.value || "answer" }, d ? o("th", {
			id: u,
			scope: "row"
		}, e.label) : o("td"), ...l.map((t, l) => o("td", { key: t.value }, o("input", {
			type: "radio",
			name: `${p}-${i}`,
			value: t.value,
			checked: a === t.value,
			disabled: n || t.disabled,
			"aria-labelledby": d ? `${p}-col-${l} ${u}` : `${p}-col-${l}`,
			...J(s, c),
			onChange: () => r(d ? {
				...f,
				[e.value]: t.value
			} : t.value)
		}))));
	}))));
}
function ci({ field: e, value: t, disabled: n, setValue: r, labelling: i }) {
	let { state: a } = K(), s = d(null), c = d({
		field: e,
		value: t,
		setValue: r
	}), u = Object.fromEntries(L(e).map((e) => [e.value, e.label])), f = er(e, t);
	l(() => {
		c.current = {
			field: e,
			value: t,
			setValue: r
		};
	}, [
		e,
		t,
		r
	]), l(() => {
		if (s.current) return b(s.current, "li", (e, t) => {
			let { field: n, value: r, setValue: i } = c.current;
			i(lt(er(n, r), e, t));
		});
	}, []);
	let p = (e, t) => r(lt(f, e, t));
	return o("ol", {
		ref: s,
		className: "formie-react-rank",
		...X(e, i, "group")
	}, f.map((e, t) => o("li", { key: e }, o("span", null, u[e] ?? e), o("button", {
		type: "button",
		disabled: n || t === 0,
		"aria-label": `${U(a.definition, "moveUp")}: ${u[e] ?? e}`,
		onClick: () => p(t, t - 1)
	}, U(a.definition, "moveUp")), o("button", {
		type: "button",
		disabled: n || t === f.length - 1,
		"aria-label": `${U(a.definition, "moveDown")}: ${u[e] ?? e}`,
		onClick: () => p(t, t + 1)
	}, U(a.definition, "moveDown")))));
}
var li = {
	position: "absolute",
	inset: 0,
	width: "100%",
	height: "100%",
	margin: 0,
	opacity: 0,
	cursor: "pointer"
};
function ui({ field: e, value: t, disabled: n, setValue: r, labelling: i, inputId: a, errors: s, errorId: c }) {
	let l = L(e), u = t == null ? "" : String(t), d = l.findIndex((e) => e.value === u), f = typeof e.input.starColor == "string" && e.input.starColor ? e.input.starColor : void 0;
	return o("div", {
		className: "formie-react-rating",
		style: f ? { color: f } : void 0,
		...X(e, i, "radiogroup")
	}, l.map((t, i) => o("label", {
		key: t.value,
		style: {
			position: "relative",
			display: "inline-block"
		},
		"data-formie-rating-filled": i <= d ? "true" : void 0
	}, o("input", {
		type: "radio",
		name: a || `${e.id}-rating`,
		value: t.value,
		checked: u === t.value,
		disabled: n || t.disabled,
		style: li,
		...J(s, c),
		onChange: () => r(t.value),
		onClick: () => {
			u === t.value && r(null);
		}
	}), o("span", { "aria-hidden": "true" }, i <= d ? "★" : "☆"), o("span", { style: h }, t.label))));
}
function di({ field: e }) {
	let { state: t } = K();
	return o("div", {
		className: "formie-react-summary",
		dangerouslySetInnerHTML: { __html: un(e, t.lastSubmitResult) ?? "" }
	});
}
function ea({ field: e, value: t, disabled: n, setValue: r, labelling: i }) {
	let [a] = f(() => `<input ${function(e) {
		return Object.entries(e).filter(([, e]) => e !== void 0 && e !== !1).map(([e, t]) => {
			let n = e === "autoComplete" ? "autocomplete" : e;
			return t === !0 ? n : `${n}="${String(t).replace(/[&"<>]/g, (e) => `&#${e.charCodeAt(0)};`)}"`;
		}).join(" ");
	}({
		type: "text",
		...Y(e, i),
		"data-formie-date-datepicker-input": "true",
		value: A(t),
		placeholder: typeof e.input.placeholder == "string" ? e.input.placeholder : void 0,
		disabled: n
	})}>`);
	return o("div", {
		className: "formie-react-date-picker",
		onInput: (e) => {
			let t = e.currentTarget.querySelector("input[type=\"hidden\"]");
			t instanceof HTMLInputElement && r(j(t.value));
		}
	}, o("div", { dangerouslySetInnerHTML: { __html: a } }));
}
function ta({ markup: e, errorKey: t, setValue: n }) {
	let { state: r } = K();
	return o("div", {
		className: "formie-react-upload-manager",
		"data-formie-upload-field-handle": I(r.definition, t),
		onInput: (e) => n(rn(e.currentTarget))
	}, o("div", { dangerouslySetInnerHTML: { __html: e } }));
}
function na({ field: e, value: t, labelling: n, disabled: r, setValue: i }) {
	let { state: a } = K(), s = tr(e), c = Array.isArray(t) ? t : [], l = e.input, u = l.static === !0 || l.staticRows === !0, d = Number(l.minRows ?? 0) || 0, f = Number(l.maxRows ?? 0) || 0, p = !r && !u && (f <= 0 || c.length < f), m = (e, t, n) => {
		i(c.map((r, i) => i === e ? {
			...r,
			[t]: n
		} : r));
	};
	return o("div", {
		className: "formie-react-table",
		...X(e, n, "group")
	}, [o("table", { key: "table" }, [o("thead", { key: "head" }, o("tr", null, [...s.map((e) => o("th", {
		key: e.id,
		scope: "col"
	}, e.heading)), u ? null : o("td", { key: "actions" })])), o("tbody", { key: "body" }, c.map((e, t) => o("tr", { key: t }, [...s.map((n) => o("td", { key: n.id }, function(e, t, n, r) {
		if (e.type === "heading") return o("span", null, typeof t == "string" ? t : "");
		if (e.type === "checkbox") return o("input", {
			type: "checkbox",
			"aria-label": e.heading,
			checked: t === !0 || t === "1" || t === 1,
			disabled: n,
			onChange: (e) => r(e.target.checked)
		});
		if (e.type === "multiline") return o("textarea", {
			"aria-label": e.heading,
			value: typeof t == "string" ? t : "",
			disabled: n,
			onChange: (e) => r(e.target.value)
		});
		if (e.type === "select" || e.type === "dropdown") {
			let i = t == null ? "" : String(t);
			return o("select", {
				"aria-label": e.heading,
				value: i,
				disabled: n,
				onChange: (e) => r(e.target.value)
			}, [e.options.some((e) => e.value === i) ? null : o("option", {
				key: ":empty",
				value: i,
				disabled: !0,
				hidden: !0
			}), ...e.options.map((e) => o("option", {
				key: e.value,
				value: e.value
			}, e.label))]);
		}
		return o("input", {
			type: {
				number: "number",
				email: "email",
				url: "url",
				date: "date",
				time: "time",
				color: "color"
			}[e.type] ?? "text",
			"aria-label": e.heading,
			value: typeof t == "string" || typeof t == "number" ? String(t) : "",
			disabled: n,
			onChange: (e) => r(e.target.value)
		});
	}(n, e[n.handle], r, (e) => m(t, n.handle, e)))), u ? null : o("td", { key: "actions" }, o("button", {
		type: "button",
		disabled: r || c.length <= d,
		"aria-label": `${U(a.definition, "removeRow")} ${t + 1}`,
		onClick: () => i(c.filter((e, n) => n !== t))
	}, U(a.definition, "remove")))])))]), u ? null : o("button", {
		key: "add",
		type: "button",
		disabled: !p,
		onClick: () => i([...c, O(e)])
	}, String(l.addRowLabel || U(a.definition, "addRow")))]);
}
function ra({ field: e, value: t, labelling: n, disabled: r, setValue: i }) {
	let { state: a } = K(), s = d(null), c = d(null), [u, p] = f(null), m = function(e, t, n) {
		let r = new Set(e.moduleRefs || []);
		return t.modules.entries.find((e) => r.has(e.key) && e.moduleId === n) || null;
	}(e, a.definition, "formie:signature")?.config, h = typeof m?.backgroundColor == "string" ? String(m.backgroundColor) : "#ffffff", g = typeof m?.penColor == "string" ? String(m.penColor) : "#000000", _ = Number(m?.penWeight ?? 2) || 2, v = typeof t == "string" ? t : "";
	return l(() => {
		let e = !1, t = () => void 0, n = () => void 0;
		return (async () => {
			try {
				let r = s.current;
				if (!r) return;
				let { default: a } = await import("./signature_pad-DHOQutW7.js");
				if (e) return;
				let o = new a(r, {
					backgroundColor: h,
					penColor: g,
					minWidth: _,
					maxWidth: _
				}), l = () => {
					let e = typeof window > "u" ? 1 : Math.max(window.devicePixelRatio || 1, 1), t = Math.max(1, Math.floor(r.clientWidth || 480)), n = r.getContext("2d");
					r.width = t * e, r.height = 192 * e, r.style.height = "192px", n && (n.setTransform(1, 0, 0, 1, 0, 0), n.scale(e, e)), o.clear();
				}, u = () => {
					i(o.isEmpty() ? "" : o.toDataURL());
				};
				l(), o.addEventListener?.("endStroke", u), t = () => {
					o.removeEventListener?.("endStroke", u);
				}, typeof window < "u" && (window.addEventListener("resize", l), n = () => {
					window.removeEventListener("resize", l);
				}), c.current = o, p(null);
			} catch (t) {
				e || p(t.message || "Unable to load signature support.");
			}
		})(), () => {
			e = !0, t(), n(), c.current = null;
		};
	}, [
		h,
		g,
		_
	]), l(() => {
		let e = c.current;
		if (e) {
			if (!v) e.isEmpty() || e.clear();
			else try {
				e.fromDataURL(v);
			} catch {}
		}
	}, [v]), o("div", { className: "formie-react-signature" }, [
		o("canvas", {
			key: "canvas",
			ref: s,
			"data-formie-signature-canvas": !0,
			role: "img",
			"aria-labelledby": n.labelledByWrapper ? n.labelId : void 0,
			"aria-label": n.labelledByWrapper ? void 0 : e.label || e.handle,
			style: r ? { pointerEvents: "none" } : void 0
		}),
		o("button", {
			key: "clear",
			type: "button",
			disabled: r,
			"aria-label": U(a.definition, "clearSignature"),
			"data-formie-signature-clear": !0,
			onClick: () => {
				c.current?.clear(), i("");
			}
		}, U(a.definition, "clear")),
		u ? o("div", {
			key: "error",
			className: "formie-react-unsupported"
		}, u) : null
	]);
}
function ia({ field: e, value: t, errorKey: n, labelling: r, disabled: i, setValue: a }) {
	let { state: s, instance: c } = K(), [, u] = f(0), d = C(e), p = t && typeof t == "object" ? t : {}, m = d.map((e) => v(e, p.country, p[e.handle])), h = m.find((e) => e.loading), g = m.find((e) => ce(e.field) && !e.loading && (p[e.field.handle] ?? "") !== e.value);
	if (l(() => {
		if (h) {
			let e = !0;
			return ot(h.field, String(p.country), c.getBrowserRequestOptions()).then(() => {
				e && u((e) => e + 1);
			}), () => {
				e = !1;
			};
		}
		g && a({
			...p,
			[g.field.handle]: g.value
		});
	}), d.length === 0) return o("div", { className: "formie-react-unsupported" }, `Unsupported field type: ${e.type}`);
	let _ = (t) => a({
		...p,
		...en(t.currentTarget, e)
	});
	return o("div", {
		className: "formie-react-name-grid",
		...X(e, r, "group"),
		...ne(e) ? {
			onInput: _,
			onChange: _
		} : {}
	}, m.filter((e) => e.field.meta?.hidden !== !0 && !e.hidden).map(({ field: t }) => {
		let r = `${n}.${t.handle}`;
		return o($, {
			key: `${e.id}:${t.handle}`,
			field: t,
			value: p[t.handle],
			errors: s.errors.fields[r] || [],
			errorKey: r,
			disabled: i || t.meta?.disabled === !0,
			setValue(e) {
				a({
					...p,
					[t.handle]: e
				});
			}
		});
	}));
}
function aa({ field: e, value: t, labelling: n, disabled: r, setValue: i }) {
	let a = e.input, s = Array.isArray(t) ? t : [], c = a.multiple === !0, l = s.map((e, t) => e && typeof e == "object" && "name" in e && typeof e.name == "string" ? e.name : e && typeof e == "object" && "filename" in e && typeof e.filename == "string" ? e.filename : e && typeof e == "object" && "assetId" in e && typeof e.assetId == "number" ? `Asset #${e.assetId}` : `File ${t + 1}`);
	return o("div", { className: "formie-react-file" }, [o("input", {
		key: "input",
		type: "file",
		...Y(e, n),
		disabled: r,
		multiple: c,
		onChange: (e) => {
			let t = e.target;
			i(Array.from(t.files || []));
		}
	}), l.length > 0 ? o("ul", {
		key: "summary",
		className: "formie-react-file-list"
	}, l.map((e, t) => o("li", { key: `${e}:${t}` }, e))) : null]);
}
function oa({ field: e, value: t, errorKey: n, labelling: r, disabled: i, setValue: a }) {
	let { state: s } = K(), c = an(e), l = Array.isArray(t) ? t : [], u = e.input, d = Number(u.minRows ?? 0) || 0, f = Number(u.maxRows ?? 0) || 0, p = !i && (f <= 0 || l.length < f);
	return c.length === 0 ? o("div", { className: "formie-react-unsupported" }, "Unsupported repeater field.") : o("div", {
		className: "formie-react-repeater",
		"data-formie-repeater-container": !0,
		...X(e, r, "group")
	}, [...l.map((t, r) => {
		let u = `${e.id}:${r}`;
		return o("div", {
			key: u,
			className: "formie-react-repeater-item",
			"data-formie-repeater-item": !0
		}, [...c.map((e, s) => o(ca, {
			key: `${u}:${s}`,
			row: e,
			rowIndex: s,
			values: t,
			errorPrefix: `${n}.${r}`,
			disabled: i,
			setFieldValue(e, t) {
				a(l.map((n, i) => i === r ? {
					...n,
					[e.handle]: t
				} : n));
			}
		})), o("button", {
			key: "remove",
			type: "button",
			disabled: i || d > 0 && l.length <= d,
			"aria-label": `${U(s.definition, "removeRow")} ${r + 1}`,
			"data-formie-repeater-remove": !0,
			onClick: () => {
				a(l.filter((e, t) => t !== r));
			}
		}, U(s.definition, "remove"))]);
	}), o("button", {
		key: "add",
		type: "button",
		disabled: !p,
		"data-formie-repeater-add": e.handle,
		onClick: () => {
			a([...l, E(e)]);
		}
	}, String(u.addRowLabel || U(s.definition, "addRow")))]);
}
function Q(e, t = !0) {
	let { field: n, value: r, errorKey: i, errorId: a, disabled: s, setValue: c } = e, l = n.input, u = q(n), d = {
		errors: e.errors,
		errorId: e.errorId,
		inputId: e.inputId,
		labelId: e.labelId,
		instructionsId: e.instructionsId,
		labelledByWrapper: t && !!e.field.label
	};
	if (se(n)) return o("div", {
		className: "formie-react-date-range-picker",
		onInput: (e) => c(N(e.currentTarget))
	}, o("div", { dangerouslySetInnerHTML: { __html: M(n, {
		id: d.inputId || void 0,
		"aria-label": d.labelledByWrapper ? void 0 : n.label || n.handle,
		"aria-required": n.required ? "true" : void 0,
		placeholder: typeof l.placeholder == "string" ? l.placeholder : void 0
	}) } }));
	if (oe(n)) return o(ea, {
		field: n,
		value: r,
		disabled: s,
		setValue: c,
		labelling: d
	});
	if (te(n)) return o("div", { className: "formie-react-address-autocomplete" }, o("div", { dangerouslySetInnerHTML: { __html: g(n, {
		id: d.inputId || void 0,
		"aria-label": d.labelledByWrapper ? void 0 : n.label || n.handle,
		"aria-required": n.required ? "true" : void 0,
		placeholder: typeof l.placeholder == "string" ? l.placeholder : void 0
	}) } }));
	if (ae(n)) return o(ia, {
		field: n,
		value: r,
		errorKey: i,
		labelling: d,
		disabled: s,
		setValue: c
	});
	if (nt(n)) return o(oa, {
		field: n,
		value: r,
		errorKey: i,
		labelling: d,
		disabled: s,
		setValue: c
	});
	if (u === "phone") return o(oi, {
		field: n,
		value: r,
		labelling: d,
		disabled: s,
		setValue: c
	});
	if (u === "survey-likert") return o(si, {
		...e,
		labelling: d
	});
	if (u === "survey-rank") return o(ci, {
		...e,
		labelling: d
	});
	if (u === "survey-rating") return o(ui, {
		...e,
		labelling: d
	});
	if (u === "table") return o(na, {
		field: n,
		value: r,
		labelling: d,
		disabled: s,
		setValue: c
	});
	if (u === "section") return o("hr", { className: "formie-react-section" });
	let f = ir(n);
	if (f !== null) return o(ta, {
		markup: f,
		errorKey: i,
		setValue: c
	});
	if (de(n)) return o(aa, {
		field: n,
		value: r,
		labelling: d,
		disabled: s,
		setValue: c
	});
	if (u === "signature") return o(ra, {
		field: n,
		value: r,
		labelling: d,
		disabled: s,
		setValue: c
	});
	if (u === "multi-line-text" || u === "dropdown") return Z(n, r, s, c, d, u);
	if (u === "radio") {
		let t = L(n), i = re(n), l = Array.isArray(r) ? String(r[0] ?? "") : r == null ? "" : String(r);
		return o("div", {
			className: "formie-react-choices",
			...X(n, d, "radiogroup")
		}, t.map((t) => {
			let r = t.value, u = s || t.disabled;
			return o("label", { key: `${n.id}:${r}` }, [o("input", {
				key: "input",
				type: "radio",
				name: e.inputId || `${n.id}-radio`,
				value: r,
				...J(e.errors, a),
				checked: l === r,
				disabled: u,
				onChange: () => {
					c(i ? [r] : r);
				}
			}), o("span", { key: "label" }, t.label)]);
		}));
	}
	if (u === "checkboxes") {
		let t = L(n), i = Array.isArray(r) ? r.map((e) => String(e)) : [], l = x(n), u = l ? o("label", {
			key: "toggle",
			className: "formie-react-checkbox-toggle"
		}, o("input", {
			type: "checkbox",
			checked: y(n, i),
			disabled: s,
			onChange: (e) => c(rr(n, i, e.target.checked))
		}), o("span", null, l.label)) : null;
		return o("div", {
			className: "formie-react-choices",
			...X(n, d, "group")
		}, l?.position === "top" ? u : null, ...t.map((t) => {
			let r = t.value, l = i.includes(r), u = s || t.disabled;
			return o("label", { key: `${n.id}:${r}` }, [o("input", {
				key: "input",
				type: "checkbox",
				...J(e.errors, a),
				checked: l,
				disabled: u,
				onChange: () => {
					let e = l ? i.filter((e) => e !== r) : [...i, r];
					c(e);
				}
			}), o("span", { key: "label" }, t.label)]);
		}), l?.position === "bottom" ? u : null);
	}
	if (u === "agree") {
		let t = typeof l.descriptionHtml == "string" ? l.descriptionHtml : null;
		return o("div", {
			className: "formie-react-agree",
			...X(n, d, "group")
		}, o("label", { className: "formie-react-boolean" }, [o("input", {
			key: "input",
			type: "checkbox",
			id: e.inputId || void 0,
			"aria-required": n.required ? "true" : void 0,
			...J(e.errors, a),
			checked: r === !0,
			disabled: s,
			onChange: (e) => {
				let t = e.target;
				c(t.checked);
			}
		}), t ? o("span", {
			key: "description",
			dangerouslySetInnerHTML: { __html: t }
		}) : o("span", { key: "description" }, n.label)]));
	}
	let p = P(n);
	if (p) return p.kind === "heading" ? o(p.level, { className: "formie-react-heading" }, p.text) : o("div", {
		className: "formie-react-content",
		dangerouslySetInnerHTML: { __html: p.html }
	});
	if (n.type === "summary") return o(di, { field: n });
	let m = k(n, d.labelledByWrapper && !le(n) ? d.labelId : null);
	if (m !== null) return o("div", {
		className: "formie-react-custom-field",
		onInput: (e) => c(tn(e.currentTarget, n)),
		dangerouslySetInnerHTML: { __html: m }
	});
	let h = ut(n);
	return h === null ? et(u) ? Z(n, r, s, c, d, u) : o("div", { className: "formie-react-unsupported" }, `Unsupported field type: ${String(n.meta?.fieldType ?? n.type)}`) : o("div", {
		className: "formie-react-payment",
		dangerouslySetInnerHTML: { __html: h }
	});
}
function $({ field: e, value: t, errors: n, errorKey: r, disabled: i, setValue: a }) {
	var s;
	let { components: c, fieldComponents: l, state: u } = K(), d = u.fieldStates[r]?.hidden === !0;
	if (d) return null;
	let f = q(e), p = l[e.type] || l[f] || Q, m = c.Field || ei, h = B(u.session, r), g = h.errors, _ = z(u.definition), v = {
		field: e,
		value: t,
		errors: n,
		errorKey: r,
		errorId: g,
		errorAriaLive: _,
		inputId: h.input,
		labelId: h.label,
		instructionsId: h.instructions,
		disabled: i,
		hidden: d,
		setValue: a
	};
	return o(m, {
		field: e,
		errors: n,
		errorId: g,
		errorAriaLive: _,
		inputId: h.input,
		labelId: h.label,
		instructionsId: h.instructions,
		children: o(ro, null, p === Q ? Q(v, !c.Field) : o(p, v), (s = nr(e, t, u.definition)) ? /* @__PURE__ */ or("div", {
			className: "formie-react-limit",
			"data-formie-limit-text": "true",
			children: [/* @__PURE__ */ ar("span", {
				className: s.over ? "formie-react-limit-number formie-react-limit-number-error" : "formie-react-limit-number",
				children: s.count
			}), ` ${s.text}`]
		}) : null)
	});
}
function sa({ field: e }) {
	let { state: t, instance: n } = K(), r = t.fieldStates[e.id];
	return o($, {
		field: e,
		value: t.values[e.id],
		errors: t.errors.fields[e.id] || [],
		errorKey: e.id,
		disabled: r?.disabled === !0,
		setValue(t) {
			n.setValue(e.id, t);
		}
	});
}
function ca({ row: e, rowIndex: t, values: n, errorPrefix: r, disabled: i, setFieldValue: a }) {
	let { state: s } = K();
	return o("div", { className: "formie-react-row" }, e.fields.map((e, c) => {
		if (!n || !a) return o(sa, {
			key: e.id || `${t}:${c}`,
			field: e
		});
		let l = `${r}.${e.handle}`;
		return o($, {
			key: e.id || `${t}:${c}`,
			field: e,
			value: n[e.handle],
			errors: s.errors.fields[l] || [],
			errorKey: l,
			disabled: i === !0 || s.fieldStates[l]?.disabled === !0,
			setValue(t) {
				a(e, t);
			}
		});
	}));
}
function la() {
	let { state: e, instance: t } = K(), n = e.definition.pages.find((t) => t.id === e.currentPageId);
	if (!n) return null;
	let r = [];
	return n.actions.secondary.forEach((e) => {
		r.push(o("button", {
			key: e.type,
			type: "button",
			onClick: () => {
				t.submit(e.type);
			}
		}, e.label));
	}), r.push(o("button", {
		key: n.actions.primary.type,
		type: "submit",
		disabled: !S(e)
	}, n.actions.primary.label)), o("div", { className: "formie-page-actions" }, r);
}
function ua({ className: e }) {
	let { instance: t, state: n, components: r } = K(), i = r.Form || ni, a = r.Page || ri, s = r.ErrorSummary || dr, c = n.definition.pages.find((e) => e.id === n.currentPageId && n.pageStates[e.id]?.hidden !== !0) || n.definition.pages.find((e) => n.pageStates[e.id]?.hidden !== !0) || n.definition.pages[0], l = n.lastSubmitResult?.messages.error, u = !!l && !n.errors.form.includes(l), d = !(n.lastSubmitResult?.completion?.behavior === "message" && n.lastSubmitResult.completion.hideForm), f = d ? ee(n.definition, n.currentPageId)?.position : void 0;
	return c ? o(i, {
		definition: n.definition,
		session: n.session,
		state: n,
		className: e,
		onSubmit: () => t.submit(),
		children: [
			o(s, {
				key: "errors",
				errors: n.errors.form
			}),
			n.lastSubmitResult?.messages.notice ? o("div", {
				key: "notice",
				className: "formie-react-notice",
				role: "status",
				tabIndex: -1,
				"data-formie-form-message": !0,
				dangerouslySetInnerHTML: { __html: n.lastSubmitResult.messages.notice }
			}) : null,
			u ? o("div", {
				key: "error",
				className: "formie-react-error",
				role: "alert",
				tabIndex: -1,
				"data-formie-form-message": !0
			}, l) : null,
			f === "start" ? ii(n) : null,
			d ? o(a, {
				key: c.id,
				page: c,
				state: n,
				children: [...c.rows.map((e, t) => o(ca, {
					key: `${c.id}:${t}`,
					row: e,
					rowIndex: t
				})), o(la, { key: "actions" })]
			}) : null,
			f === "end" ? ii(n) : null
		]
	}) : null;
}
function da(e, t, ...n) {
	e?.(...n), t && t !== e && t(...n);
}
function eo({ source: e, components: t = {}, fieldComponents: n = {}, slots: r = {}, className: i, onMount: a, onReady: s, onUnmount: c, onResult: m, onSuccess: h, onError: g, onSubmitResult: _, onSubmitSuccess: v, onSubmitError: y, onEvent: b }) {
	let [x, S] = f(null), [C, T] = f(null), [E, D] = f(null), O = d(a), k = d(s), A = d(c), j = d(m), M = d(h), N = d(g), P = d(_), F = d(v), I = d(y), L = d(b), R = u(() => G(e), [e]), z = d(e);
	l(() => {
		O.current = a;
	}, [a]), l(() => {
		k.current = s;
	}, [s]), l(() => {
		A.current = c;
	}, [c]), l(() => {
		j.current = m;
	}, [m]), l(() => {
		M.current = h;
	}, [h]), l(() => {
		N.current = g;
	}, [g]), l(() => {
		P.current = _;
	}, [_]), l(() => {
		F.current = v;
	}, [v]), l(() => {
		I.current = y;
	}, [y]), l(() => {
		L.current = b;
	}, [b]), l(() => {
		z.current = e;
	}, [e, R]), l(() => {
		let e = !1, t = () => void 0;
		return (async () => {
			try {
				let n = await lr(z.current), r = ur(z.current), i = w({
					envelope: n,
					transport: r
				});
				if (e) {
					await i.destroy();
					return;
				}
				D(null), S(i), T(i.getState()), O.current?.(i), k.current?.(i);
				let a = [
					i.subscribe((e) => {
						T(e);
					}),
					i.on("formie:submit:result", (e) => {
						da(P.current, j.current, e), e.success ? da(F.current, M.current, e) : da(I.current, N.current, e);
					}),
					...p.map((e) => i.on(e, (t) => {
						L.current?.({
							name: e,
							payload: t
						});
					}))
				];
				t = () => {
					a.forEach((e) => e()), i.destroy(), A.current?.();
				};
			} catch (t) {
				e || D(t);
			}
		})(), () => {
			e = !0, t();
		};
	}, [R]);
	let B = u(() => !x || !C ? null : {
		instance: x,
		state: C,
		components: t,
		fieldComponents: n,
		slots: r
	}, [
		t,
		n,
		x,
		r,
		C
	]);
	return E ? o("div", { className: "formie-react-error" }, E.message) : B ? o(sr.Provider, {
		value: B,
		children: o(ti, { children: o(ua, { className: i }) })
	}) : o("div", { className: "formie-react-loading" }, "Loading form...");
}
function t() {
	let e = K();
	return {
		definition: e.state.definition,
		session: e.state.session,
		state: e.state,
		instance: e.instance
	};
}
function n(e) {
	let t = K(), n = t.state.definition.pages.flatMap((e) => e.rows).flatMap((e) => e.fields).find((t) => t.id === e);
	return {
		field: n,
		value: t.state.values[e],
		errors: t.state.errors.fields[e] || [],
		hidden: t.state.fieldStates[e]?.hidden === !0,
		disabled: t.state.fieldStates[e]?.disabled === !0,
		setValue(e) {
			n && t.instance.setValue(n.id, e);
		}
	};
}
function r(e) {
	let t = K();
	return {
		page: t.state.definition.pages.find((t) => t.id === e) || null,
		isCurrent: t.state.currentPageId === e,
		hidden: t.state.pageStates[e]?.hidden === !0
	};
}
function io() {
	return K().instance;
}
function ao(e) {
	return K().slots[e] || null;
}
// src/index.ts
function oo(e) {
	return !!e && "payload" in e;
}
function so(e, t, ...n) {
	e?.(...n), t && t !== e && t(...n);
}
function co({ source: e, transport: t, profile: n, endpoint: r, formHandle: i, staticCache: s, refreshTokens: c, locale: f, siteId: p, autoVisible: m, theme: h, themeConfig: g, className: _, onMount: v, onReady: y, onUnmount: b, onResult: x, onSuccess: S, onError: C, onSubmitResult: w, onSubmitSuccess: T, onSubmitError: E, onEvent: D }) {
	let O = d(null), k = d(null), A = d(v), j = d(y), M = d(b), N = d(x), P = d(S), F = d(C), I = d(w), L = d(T), R = d(E), z = d(D), B = u(() => function(e) {
		let t = e.transport;
		if (!t && !oo(e.source)) throw Error("`transport` is required for <FormieForm />.");
		return {
			mode: "server-rendered",
			transport: t,
			profile: e.profile,
			endpoint: e.endpoint,
			formHandle: e.formHandle,
			payload: oo(e.source) ? e.source.payload : void 0,
			staticCache: e.staticCache,
			refreshTokens: e.refreshTokens,
			locale: e.locale,
			siteId: e.siteId,
			autoVisible: e.autoVisible,
			theme: e.theme,
			themeConfig: e.themeConfig
		};
	}({
		transport: t,
		profile: n,
		endpoint: r,
		formHandle: i,
		staticCache: s,
		refreshTokens: c,
		locale: f,
		siteId: p,
		autoVisible: m,
		theme: h,
		themeConfig: g,
		source: e
	}), [
		t,
		n,
		r,
		i,
		s,
		c,
		f,
		p,
		m,
		h,
		g,
		e
	]), V = u(() => G(B), [B]), H = d(B);
	return l(() => {
		A.current = v, j.current = y, M.current = b, N.current = x, P.current = S, F.current = C, I.current = w, L.current = T, R.current = E, z.current = D;
	}, [
		v,
		y,
		b,
		x,
		S,
		C,
		w,
		T,
		E,
		D
	]), l(() => {
		H.current = B;
	}, [B, V]), k.current ||= to(), l(() => {
		let e = O.current, t = k.current;
		if (!e || !t) return;
		let n = !1, r = [];
		return t.mount(e, H.current).then((e) => {
			n || (A.current?.(e), j.current?.(e), r.push(e.on("formie:submit:result", (e) => {
				so(I.current, N.current, e), ("success" in e ? e.success : e.ok) ? so(L.current, P.current, e) : so(R.current, F.current, e);
			})), a.forEach((t) => {
				r.push(e.on(t, (e) => {
					z.current?.({
						name: t,
						payload: e
					});
				}));
			}));
		}), () => {
			n = !0, r.forEach((e) => e()), e && t && t.unmount(e).finally(() => {
				M.current?.();
			});
		};
	}, [V]), o("div", {
		ref: O,
		className: _
	});
}
function lo({ source: e, transport: t, profile: n, endpoint: r, formHandle: i, staticCache: a, refreshTokens: s, locale: c, siteId: l, autoVisible: u, theme: d, themeConfig: f, className: p, onMount: m, onReady: h, onUnmount: g, onResult: _, onSuccess: v, onError: y, onSubmitResult: b, onSubmitSuccess: x, onSubmitError: S, onEvent: C }) {
	return o(co, {
		source: e,
		transport: t,
		profile: n,
		endpoint: r,
		formHandle: i,
		staticCache: a,
		refreshTokens: s,
		locale: c,
		siteId: l,
		autoVisible: u,
		theme: d,
		themeConfig: f,
		className: p,
		onMount: m,
		onReady: h,
		onUnmount: g,
		onResult: _,
		onSuccess: v,
		onError: y,
		onSubmitResult: b,
		onSubmitSuccess: x,
		onSubmitError: S,
		onEvent: C
	});
}
function uo({ source: e, transport: t, profile: n, endpoint: r, formHandle: i, siteId: a, components: s, fieldComponents: c, slots: l, className: u, onMount: d, onReady: f, onUnmount: p, onResult: m, onSuccess: h, onError: g, onSubmitResult: _, onSubmitSuccess: v, onSubmitError: y, onEvent: b }) {
	return o(eo, {
		source: function(e) {
			if (e.source) return e.source;
			let t = e.transport, n = e.endpoint, r = e.formHandle;
			if (t !== "rest" && t !== "graphql") throw Error("React client-rendered forms require `transport=\"rest\"` or `transport=\"graphql\"`.");
			if (!n || !r) throw Error("React client-rendered forms require either `source` or both `endpoint` and `formHandle`.");
			return {
				transport: t,
				endpoint: n,
				formHandle: r,
				siteId: e.siteId,
				profile: e.profile
			};
		}({
			source: e,
			transport: t,
			profile: n,
			endpoint: r,
			formHandle: i,
			siteId: a,
			components: s,
			fieldComponents: c,
			slots: l,
			className: u,
			onMount: d,
			onReady: f,
			onUnmount: p,
			onResult: m,
			onSuccess: h,
			onError: g,
			onSubmitResult: _,
			onSubmitSuccess: v,
			onSubmitError: y,
			onEvent: b
		}),
		components: s,
		fieldComponents: c,
		slots: l,
		className: u,
		onMount: d,
		onReady: f,
		onUnmount: p,
		onResult: m,
		onSuccess: h,
		onError: g,
		onSubmitResult: _,
		onSubmitSuccess: v,
		onSubmitError: y,
		onEvent: b
	});
}
function es() {
	return u(() => to(), []);
}
function ts(e) {
	let t = d(null), n = es(), r = u(() => G(e), [e]), i = d(e), [a, o] = f(null), [s, c] = f(null);
	return l(() => {
		i.current = e;
	}, [e, r]), l(() => {
		let e = t.current;
		if (!e) return;
		let r = !1, a = !1, s = async () => {
			a || (a = !0, await n.unmount(e));
		}, l = new Promise((t) => {
			queueMicrotask(() => {
				r ? t() : n.mount(e, {
					...i.current,
					mode: "server-rendered"
				}).then(async (e) => {
					r ? await s() : (o(e), c(null)), t();
				}).catch((e) => {
					r || c(e), t();
				});
			});
		});
		return () => {
			r = !0, o(null), l.finally(s);
		};
	}, [n, r]), {
		rootRef: t,
		state: {
			instance: a,
			isMounted: !!a,
			error: s
		},
		submit: async (e = "submit") => a ? a.submit(e) : null
	};
}
export { uo as FormieClientForm, lo as FormieForm, t as useFormie, es as useFormieClient, n as useFormieField, ts as useFormieHtml, io as useFormieInstance, r as useFormiePage, ao as useFormieSlot };
