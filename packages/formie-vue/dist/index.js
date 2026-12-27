import { FORMIE_HTML_EVENT_NAMES as a, createFormieClient as P, mountClientRenderedModules as oo } from "@verbb/formie-browser";
import { cloneVNode as so, computed as i, defineComponent as e, h as o, inject as s, onBeforeUnmount as c, onMounted as l, provide as u, ref as d, shallowRef as f, watch as p } from "vue";
import { CLIENT_FORM_EVENT_NAMES as m, PHONE_COUNTRY_CHANGE_EVENT as h, VISUALLY_HIDDEN_STYLE as g, addressAutocompleteMarkup as _, addressPartMarker as v, addressStatePart as y, allOptionsSelected as ee, attachPointerReorder as te, checkboxToggle as ne, clientActionAllowed as re, compositePartDefinitions as ie, createClientFormInstance as ae, createGraphqlClientTransport as oe, createRepeaterRowValue as se, createRestClientTransport as ce, createTableRowValue as le, customFieldMarkup as ue, datePickerInputValue as de, datePickerValue as et, dateRangePickerMarkup as tt, dateRangePickerValue as nt, displayFieldContent as rt, dropdownOptions as it, fieldContentPath as at, fieldOptions as b, focusClientFormResult as x, getClientErrorAriaLive as ot, getClientFieldIds as st, getClientFieldLabelTarget as ct, getClientFieldLayout as lt, getClientPageProgress as S, getClientString as C, isAddressAutocompletePart as ut, isAddressField as dt, isArrayValuedField as w, isCalculationField as en, isCompositeField as tn, isDatePickerField as nn, isDateRangePickerField as rn, isDynamicAddressStatePart as an, isFieldLabelHidden as T, isFieldLabelVisuallyHidden as on, isFileField as sn, isKnownClientFieldType as cn, isPhoneCountryEnabled as ln, isRepeatableField as un, isRichTextField as dn, isSearchableDropdown as er, joinIdReferences as E, loadAddressSubdivisions as tr, loadClientFormBootstrap as nr, loadGraphqlClientFormBootstrap as rr, moveListItem as ir, paymentFieldMarkup as ar, phoneFieldValue as D, readAddressParts as O, readCustomFieldControls as or, readPhoneFieldControls as k, readUploadManagerEntries as sr, repeaterRowDefinitions as cr, resolveClientRendererType as lr, searchableDropdownMarkup as ur, searchableDropdownValue as dr, showsClientPageTitle as ei, summaryFieldMarkup as ti, surveyLikertRows as ni, surveyRankOrder as A, tableColumns as ri, textLimitCounter as ii, toggleAllOptions as ai, uploadManagerMarkup as oi } from "@verbb/formie-core";
// src/stable.ts
function j(e, t) {
	if (e == null) return String(e);
	if (typeof e == "string") return JSON.stringify(e);
	if (typeof e == "number" || typeof e == "boolean") return String(e);
	if (typeof e == "function") return "[function]";
	if (typeof File < "u" && e instanceof File) return `[file:${e.name}:${e.size}:${e.type}]`;
	if (typeof Blob < "u" && e instanceof Blob) return `[blob:${e.size}:${e.type}]`;
	if (Array.isArray(e)) return `[${e.map((e) => j(e, t)).join(",")}]`;
	if (typeof e == "object") {
		if (t.has(e)) return "[circular]";
		t.add(e);
		let n = Object.entries(e).sort(([e], [t]) => e.localeCompare(t)).map(([e, n]) => `${JSON.stringify(e)}:${j(n, t)}`);
		return t.delete(e), `{${n.join(",")}}`;
	}
	return JSON.stringify(String(e));
}
function M(e) {
	return j(e, /* @__PURE__ */ new WeakSet());
}
// src/definition-form.ts
var N = Symbol("formie-definition-context"), t = {
	field: {
		type: Object,
		required: !0
	},
	value: {
		type: null,
		default: void 0
	},
	errors: {
		type: Array,
		default: () => []
	},
	errorKey: {
		type: String,
		required: !0
	},
	errorId: {
		type: String,
		default: ""
	},
	errorAriaLive: {
		type: String,
		default: "polite"
	},
	inputId: {
		type: String,
		default: ""
	},
	labelId: {
		type: String,
		default: ""
	},
	instructionsId: {
		type: String,
		default: ""
	},
	disabled: {
		type: Boolean,
		default: !1
	},
	hidden: {
		type: Boolean,
		default: !1
	},
	setValue: {
		type: Function,
		required: !0
	}
};
function F() {
	let e = s(N);
	if (!e) throw Error("Formie definition composables must be used within a client-rendered <FormieForm>.");
	return e;
}
function I(e) {
	return "definition" in e;
}
async function si(e) {
	return I(e) ? e.definition : e.transport === "graphql" ? rr({
		endpoint: e.endpoint,
		profile: e.profile,
		formHandle: e.formHandle,
		siteId: e.siteId,
		query: e.query
	}) : nr({
		endpoint: e.endpoint,
		profile: e.profile,
		formHandle: e.formHandle,
		siteId: e.siteId,
		query: e.query
	});
}
function ci(e) {
	let t = I(e) ? e.transport : {
		type: e.transport,
		endpoint: e.endpoint,
		profile: e.profile,
		formHandle: e.formHandle,
		siteId: e.siteId,
		query: e.query
	};
	return t.type === "graphql" ? oe(t) : ce(t);
}
function L(e) {
	return lr(e);
}
function R(e) {
	return !e.components.value.Field;
}
function z(e, t, n, r, i) {
	if (!n) return null;
	let a = e.slots.value[t];
	return a ? o(a, {
		slotKey: t,
		attributes: r,
		field: i
	}, { default: () => [n] }) : n;
}
var li = e({
	name: "FormieVueDefaultErrorSummary",
	props: { errors: {
		type: Array,
		required: !0
	} },
	setup(e) {
		return () => e.errors.length === 0 ? null : o("div", {
			class: "formie-vue-errors",
			role: "alert",
			tabindex: -1,
			"data-formie-form-message": !0
		}, [o("ul", null, e.errors.map((e, t) => o("li", { key: `${e}:${t}` }, e)))]);
	}
}), ui = e({
	name: "FormieVueDefaultField",
	props: {
		field: {
			type: Object,
			required: !0
		},
		errors: {
			type: Array,
			required: !0
		},
		errorId: {
			type: String,
			required: !0
		},
		errorAriaLive: {
			type: String,
			required: !0
		},
		inputId: {
			type: String,
			default: ""
		},
		labelId: {
			type: String,
			default: ""
		},
		instructionsId: {
			type: String,
			default: ""
		}
	},
	setup(e, t) {
		let n = F();
		return () => {
			let r = t.slots.default?.() || [], i = {
				class: "formie-vue-label",
				style: on(e.field) ? g : void 0,
				id: e.labelId || void 0,
				for: e.inputId && ct(e.field, L(e.field)) === "control" ? e.inputId : void 0
			}, a = {
				class: "formie-vue-description",
				id: e.instructionsId || void 0
			}, s = lt(e.field), c = e.field.label && !T(e.field) ? z(n, "label", o("label", i, e.field.label), i, e.field) : null, l = e.field.instructions ? z(n, "instructions", o("div", {
				...a,
				innerHTML: e.field.instructions
			}), a, e.field) : null, u = z(n, "input", o("div", { class: "formie-vue-input" }, r), { class: "formie-vue-input" }, e.field), d = z(n, "errors", o("ul", {
				id: e.errorId,
				class: "formie-vue-field-errors",
				style: e.errors.length === 0 ? { position: "absolute" } : void 0,
				"data-formie-field-errors": !0,
				"aria-live": e.errorAriaLive === "off" ? void 0 : e.errorAriaLive,
				"aria-atomic": e.errorAriaLive === "off" ? void 0 : "true"
			}, e.errors.map((e, t) => o("li", { key: `${e}:${t}` }, e))), {
				id: e.errorId,
				class: "formie-vue-field-errors",
				style: e.errors.length === 0 ? { position: "absolute" } : void 0,
				"data-formie-field-errors": !0,
				"aria-live": e.errorAriaLive === "off" ? void 0 : e.errorAriaLive,
				"aria-atomic": e.errorAriaLive === "off" ? void 0 : "true"
			}, e.field), f = [
				s.instructions === "above" ? l : null,
				s.errors === "above" ? d : null,
				u,
				s.instructions === "below" ? l : null,
				s.errors === "below" ? d : null
			], p = s.label === "left" || s.label === "right" ? [o("div", { class: "formie-vue-field-content" }, f)] : f;
			return o("div", {
				class: "formie-vue-field",
				"data-formie-field-uid": e.field.uid,
				"data-formie-field-handle": e.field.handle,
				"data-formie-field-type": e.field.type,
				"data-formie-field-required": e.field.required ? "true" : void 0,
				"data-formie-label-position": s.label,
				"data-formie-instructions-position": s.instructions,
				"data-formie-error-position": s.errors
			}, s.label === "below" || s.label === "right" ? [...p, c] : [c, ...p]);
		};
	}
}), di = e({ setup(e, { slots: t }) {
	let n = F(), r = d(null), i = !1, a;
	return l(async () => {
		let e = n.instance.value;
		e.setBrowserModuleGuard(() => {
			throw Error("Form features are still loading.");
		});
		let t = await oo(r.value, e);
		i ? t.destroy() : a = t;
	}), c(() => {
		i = !0, a?.destroy();
	}), () => o("div", { ref: r }, t.default?.());
} }), ea = e({
	name: "FormieVueDefaultForm",
	props: {
		definition: {
			type: Object,
			required: !0
		},
		session: {
			type: Object,
			required: !0
		},
		state: {
			type: Object,
			required: !0
		},
		className: {
			type: String,
			default: void 0
		},
		onSubmit: {
			type: Function,
			required: !0
		}
	},
	setup(e, t) {
		return () => o("form", {
			class: e.className,
			onSubmit: async (t) => {
				t.preventDefault();
				let n = t.currentTarget, r = e.state.currentPageId;
				await e.onSubmit(), requestAnimationFrame(() => x(n, r));
			},
			"data-formie-definition": e.definition.handle,
			"data-formie-render-id": e.session.tokens.render
		}, t.slots.default?.() || []);
	}
}), ta = e({
	name: "FormieVueDefaultPage",
	props: {
		page: {
			type: Object,
			required: !0
		},
		state: {
			type: Object,
			required: !0
		}
	},
	setup(e, t) {
		return () => {
			let n = ei(e.state.definition) && !!e.page.label, r = `formie-${e.state.session.tokens.render || e.state.session.id}-page-${e.page.id}-title`;
			return o("section", {
				"data-page-id": e.page.id,
				class: "formie-vue-page",
				tabindex: -1,
				"aria-labelledby": n ? r : void 0,
				"aria-label": !n && e.state.definition.pages.length > 1 && e.page.label ? e.page.label : void 0
			}, [n ? o("h3", {
				id: r,
				class: "formie-vue-page-title"
			}, e.page.label) : null, ...t.slots.default?.() || []]);
		};
	}
});
function B(e) {
	let t = S(e.definition, e.currentPageId);
	if (!t) return null;
	let n = o("span", {
		class: "formie-vue-progress-value",
		"aria-hidden": "true"
	}, `${t.percent}%`), r = ![
		"left",
		"right",
		"hidden"
	].includes(t.valuePosition);
	return o("div", {
		key: "progress",
		class: "formie-vue-progress",
		"data-formie-progress-position": t.position,
		"data-formie-progress-value-position": t.valuePosition,
		"data-formie-progress-state": t.percent <= 0 ? "start" : t.percent >= 100 ? "end" : "middle"
	}, [
		t.valuePosition === "left" ? n : null,
		o("div", {
			class: "formie-vue-progress-track",
			role: "progressbar",
			"aria-label": C(e.definition, "progress"),
			"aria-valuenow": t.percent,
			"aria-valuemin": 0,
			"aria-valuemax": 100
		}, o("div", {
			class: "formie-vue-progress-bar",
			style: { width: `${t.percent}%` }
		}, r ? n : null)),
		t.valuePosition === "right" ? n : null
	]);
}
var na = e({
	name: "FormieVueSignatureFieldInput",
	props: t,
	setup(e) {
		let t = F(), n = d(null), r = f(null), a = d(null), s = i(() => function(e, t, n) {
			let r = new Set(e.moduleRefs || []);
			return t.modules.entries.find((e) => r.has(e.key) && e.moduleId === n) || null;
		}(e.field, t.state.value?.definition || { modules: {
			contractVersion: 2,
			surface: "client-rendered",
			entries: []
		} }, "formie:signature")?.config), u = i(() => typeof s.value?.backgroundColor == "string" ? s.value.backgroundColor : "#ffffff"), m = i(() => typeof s.value?.penColor == "string" ? s.value.penColor : "#000000"), h = i(() => Number(s.value?.penWeight ?? 2) || 2), g = i(() => typeof e.value == "string" ? e.value : ""), _ = !1, v = () => void 0, y = () => void 0;
		return l(() => {
			(async () => {
				try {
					let t = n.value;
					if (!t) return;
					let { default: i } = await import("./signature_pad-DHOQutW7.js");
					if (_) return;
					let o = new i(t, {
						backgroundColor: u.value,
						penColor: m.value,
						minWidth: h.value,
						maxWidth: h.value
					}), s = () => {
						let e = typeof window > "u" ? 1 : Math.max(window.devicePixelRatio || 1, 1), n = Math.max(1, Math.floor(t.clientWidth || 480)), r = t.getContext("2d");
						t.width = n * e, t.height = 192 * e, t.style.height = "192px", r && (r.setTransform(1, 0, 0, 1, 0, 0), r.scale(e, e)), o.clear();
					}, c = () => {
						e.setValue(o.isEmpty() ? "" : o.toDataURL());
					};
					s(), o.addEventListener?.("endStroke", c), v = () => {
						o.removeEventListener?.("endStroke", c);
					}, typeof window < "u" && (window.addEventListener("resize", s), y = () => {
						window.removeEventListener("resize", s);
					}), r.value = o, a.value = null;
				} catch (e) {
					_ || (a.value = e.message || "Unable to load signature support.");
				}
			})();
		}), c(() => {
			_ = !0, v(), y(), r.value = null;
		}), p(g, (e) => {
			let t = r.value;
			if (t) {
				if (!e) t.isEmpty() || t.clear();
				else try {
					t.fromDataURL(e);
				} catch {}
			}
		}, { immediate: !0 }), () => o("div", { class: "formie-vue-signature" }, [
			o("canvas", {
				key: "canvas",
				ref: n,
				"data-formie-signature-canvas": !0,
				...function(e, t) {
					return {
						role: "img",
						"aria-labelledby": t.labelledByWrapper ? t.labelId : void 0,
						"aria-label": t.labelledByWrapper ? void 0 : e.label || e.handle
					};
				}(e.field, W(e, R(t))),
				style: e.disabled ? { pointerEvents: "none" } : void 0
			}),
			o("button", {
				key: "clear",
				type: "button",
				disabled: e.disabled,
				"aria-label": C(t.state.value?.definition, "clearSignature"),
				"data-formie-signature-clear": !0,
				onClick: () => {
					r.value?.clear(), e.setValue("");
				}
			}, C(t.state.value?.definition, "clear")),
			a.value ? o("div", {
				key: "error",
				class: "formie-vue-unsupported"
			}, a.value) : null
		]);
	}
}), ra = e({
	name: "FormieVueDatePickerFieldInput",
	props: t,
	setup(e) {
		let t = F();
		return () => {
			let n = W(e, R(t));
			return o("div", {
				class: "formie-vue-date-picker",
				onInput: (t) => {
					let n = t.currentTarget.querySelector("input[type=\"hidden\"]");
					n instanceof HTMLInputElement && e.setValue(et(n.value));
				}
			}, o("div", null, o("input", {
				type: "text",
				...K(e.field, n),
				"data-formie-date-datepicker-input": "true",
				value: de(e.value),
				disabled: e.disabled,
				placeholder: typeof e.field.input.placeholder == "string" ? e.field.input.placeholder : void 0
			})));
		};
	}
}), ia = e({
	name: "FormieVueCompositeFieldInput",
	props: t,
	setup(e) {
		let t = F(), n = d(0);
		return () => {
			let r = t.state.value;
			if (n.value, !r) return null;
			let i = ie(e.field), a = e.value && typeof e.value == "object" ? e.value : {};
			return i.length === 0 ? o("div", { class: "formie-vue-unsupported" }, `Unsupported field type: ${e.field.type}`) : o("div", {
				class: "formie-vue-name-grid",
				...q(e.field, W(e, R(t)), "group"),
				...dt(e.field) ? {
					onInput: (t) => e.setValue({
						...a,
						...O(t.currentTarget, e.field)
					}),
					onChange: (t) => e.setValue({
						...a,
						...O(t.currentTarget, e.field)
					})
				} : {}
			}, i.filter((e) => e.meta?.hidden !== !0).map((i) => {
				let s = `${e.errorKey}.${i.handle}`, c = y(i, a.country, a[i.handle]), l = c.field;
				return c.loading ? tr(i, String(a.country), t.instance.value?.getBrowserRequestOptions()).then(() => {
					n.value++;
				}) : an(i) && (a[l.handle] ?? "") !== c.value && queueMicrotask(() => e.setValue({
					...e.value || {},
					[l.handle]: c.value
				})), c.hidden ? null : o(V, {
					key: `${e.field.id}:${l.handle}`,
					field: l,
					value: a[l.handle],
					errors: r.errors.fields[s] || [],
					errorKey: s,
					disabled: e.disabled || l.meta?.disabled === !0,
					hidden: !1,
					setValue(t) {
						e.setValue({
							...a,
							[l.handle]: t
						});
					}
				});
			}));
		};
	}
}), aa = e({
	name: "FormieVueFileFieldInput",
	props: t,
	setup(e) {
		let t = F();
		return () => {
			let n = e.field.input, r = Array.isArray(e.value) ? e.value : [], i = n.multiple === !0, a = r.map((e, t) => e && typeof e == "object" && "name" in e && typeof e.name == "string" ? e.name : e && typeof e == "object" && "filename" in e && typeof e.filename == "string" ? e.filename : e && typeof e == "object" && "assetId" in e && typeof e.assetId == "number" ? `Asset #${e.assetId}` : `File ${t + 1}`);
			return o("div", { class: "formie-vue-file" }, [o("input", {
				key: "input",
				type: "file",
				...K(e.field, W(e, R(t))),
				disabled: e.disabled,
				multiple: i,
				onChange: (t) => {
					let n = t.target;
					e.setValue(Array.from(n.files || []));
				}
			}), a.length > 0 ? o("ul", {
				key: "summary",
				class: "formie-vue-file-list"
			}, a.map((e, t) => o("li", { key: `${e}:${t}` }, e))) : null]);
		};
	}
}), V = e({
	name: "FormieVueConfigFieldNode",
	props: t,
	setup(e) {
		let t = F();
		return () => {
			let n = t.state.value;
			if (!n) return null;
			let r = n.fieldStates[e.errorKey]?.hidden === !0 || e.hidden;
			if (r) return null;
			let i = L(e.field), a = t.fieldComponents.value[e.field.type] || t.fieldComponents.value[i] || ro, s = t.components.value.Field || ui, c = st(n.session, e.errorKey), l = c.errors, u = ot(n.definition);
			return o(s, {
				field: e.field,
				errors: e.errors,
				errorId: l,
				errorAriaLive: u,
				inputId: c.input,
				labelId: c.label,
				instructionsId: c.instructions
			}, { default: () => {
				var t;
				return [o(a, {
					field: e.field,
					value: e.value,
					errors: e.errors,
					errorKey: e.errorKey,
					errorId: l,
					errorAriaLive: u,
					inputId: c.input,
					labelId: c.label,
					instructionsId: c.instructions,
					disabled: e.disabled,
					hidden: r,
					setValue: e.setValue
				}), (t = ii(e.field, e.value, n.definition)) ? o("div", {
					class: "formie-vue-limit",
					"data-formie-limit-text": "true"
				}, [o("span", { class: t.over ? "formie-vue-limit-number formie-vue-limit-number-error" : "formie-vue-limit-number" }, String(t.count)), ` ${t.text}`]) : null];
			} });
		};
	}
}), oa = e({
	name: "FormieVueConfigField",
	props: { field: {
		type: Object,
		required: !0
	} },
	setup(e) {
		let t = F();
		return () => {
			let n = t.state.value, r = t.instance.value;
			if (!n || !r) return null;
			let i = n.fieldStates[e.field.id];
			return o(V, {
				field: e.field,
				value: n.values[e.field.id],
				errors: n.errors.fields[e.field.id] || [],
				errorKey: e.field.id,
				disabled: i?.disabled === !0,
				hidden: i?.hidden === !0,
				setValue(t) {
					r.setValue(e.field.id, t);
				}
			});
		};
	}
}), H = e({
	name: "FormieVueConfigRow",
	props: {
		row: {
			type: Object,
			required: !0
		},
		rowIndex: {
			type: Number,
			required: !0
		},
		values: {
			type: Object,
			default: void 0
		},
		errorPrefix: {
			type: String,
			default: void 0
		},
		disabled: {
			type: Boolean,
			default: !1
		},
		setFieldValue: {
			type: Function,
			default: void 0
		}
	},
	setup(e) {
		let t = F();
		return () => {
			let n = t.state.value;
			return n ? o("div", { class: "formie-vue-row" }, e.row.fields.map((t, r) => {
				if (!e.values || !e.setFieldValue) return o(oa, {
					key: t.id || `${e.rowIndex}:${r}`,
					field: t
				});
				let i = `${e.errorPrefix}.${t.handle}`;
				return o(V, {
					key: t.id || `${e.rowIndex}:${r}`,
					field: t,
					value: e.values[t.handle],
					errors: n.errors.fields[i] || [],
					errorKey: i,
					disabled: e.disabled === !0 || n.fieldStates[i]?.disabled === !0,
					hidden: n.fieldStates[i]?.hidden === !0,
					setValue(n) {
						e.setFieldValue?.(t, n);
					}
				});
			})) : null;
		};
	}
}), sa = e({
	name: "FormieVueRepeaterFieldInput",
	props: t,
	setup(e) {
		let t = F();
		return () => {
			let n = t.state.value;
			if (!n) return null;
			let r = cr(e.field), i = Array.isArray(e.value) ? e.value : [], a = e.field.input, s = Number(a.minRows ?? 0) || 0, c = Number(a.maxRows ?? 0) || 0, l = !e.disabled && (c <= 0 || i.length < c);
			if (r.length === 0) return o("div", { class: "formie-vue-unsupported" }, "Unsupported repeater field.");
			let u = W(e, R(t)), d = n.definition;
			return o("div", {
				class: "formie-vue-repeater",
				"data-formie-repeater-container": !0,
				...q(e.field, u, "group")
			}, [...i.map((t, n) => {
				let a = `${e.field.id}:${n}`;
				return o("div", {
					key: a,
					class: "formie-vue-repeater-item",
					"data-formie-repeater-item": !0
				}, [...r.map((r, s) => o(H, {
					key: `${a}:${s}`,
					row: r,
					rowIndex: s,
					values: t,
					errorPrefix: `${e.errorKey}.${n}`,
					disabled: e.disabled,
					setFieldValue(t, r) {
						let a = i.map((e, i) => i === n ? {
							...e,
							[t.handle]: r
						} : e);
						e.setValue(a);
					}
				})), o("button", {
					key: "remove",
					type: "button",
					disabled: e.disabled || s > 0 && i.length <= s,
					"aria-label": `${C(d, "removeRow")} ${n + 1}`,
					"data-formie-repeater-remove": !0,
					onClick: () => {
						e.setValue(i.filter((e, t) => t !== n));
					}
				}, C(d, "remove"))]);
			}), o("button", {
				key: "add",
				type: "button",
				disabled: !l,
				"data-formie-repeater-add": e.field.handle,
				onClick: () => {
					e.setValue([...i, se(e.field)]);
				}
			}, String(a.addRowLabel || C(d, "addRow")))]);
		};
	}
});
function U(e, t) {
	return e.length > 0 ? {
		"aria-invalid": "true",
		"aria-errormessage": t,
		"aria-describedby": t
	} : {};
}
function W(e, t) {
	return {
		errors: e.errors,
		errorId: e.errorId,
		inputId: e.inputId,
		labelId: e.labelId,
		instructionsId: e.instructionsId,
		labelledByWrapper: t && !!e.field.label
	};
}
function G(e, t) {
	return t.labelledByWrapper && e.instructions ? t.instructionsId : null;
}
function K(e, t) {
	let n = t.errors.length > 0;
	return {
		id: t.inputId || void 0,
		"aria-label": t.labelledByWrapper ? void 0 : e.label || e.handle,
		"aria-required": e.required ? "true" : void 0,
		"aria-invalid": n ? "true" : void 0,
		"aria-errormessage": n ? t.errorId : void 0,
		"aria-describedby": E(G(e, t), n && t.errorId),
		autocomplete: typeof e.input.autocomplete == "string" ? e.input.autocomplete : void 0,
		...v(e) ? { [v(e)]: "true" } : {}
	};
}
function q(e, t, n) {
	return {
		role: n,
		"aria-labelledby": t.labelledByWrapper ? t.labelId : void 0,
		"aria-label": t.labelledByWrapper ? void 0 : e.label || e.handle,
		"aria-required": n === "radiogroup" && e.required ? "true" : void 0,
		"aria-describedby": E(G(e, t))
	};
}
function J(e, t, n, r, i, a = L(e)) {
	let s = e.input;
	if (a === "multi-line-text" && dn(e)) return o("div", {
		class: "formie-vue-rich-text",
		onInput: (e) => {
			let t = e.target;
			t instanceof HTMLTextAreaElement && r(t.value);
		}
	}, [o("div", {
		key: "editor",
		"data-formie-rich-text": "true"
	}), o("textarea", {
		key: "input",
		...K(e, i),
		"data-formie-multi-line-text-input": "true",
		style: { display: "none" },
		value: typeof t == "string" ? t : "",
		disabled: n,
		placeholder: typeof s.placeholder == "string" ? s.placeholder : void 0
	})]);
	if (a === "multi-line-text") return o("textarea", {
		...K(e, i),
		value: typeof t == "string" ? t : "",
		disabled: n,
		placeholder: typeof s.placeholder == "string" ? s.placeholder : void 0,
		onInput: (e) => {
			r(e.target.value);
		}
	});
	if (a === "dropdown" && er(e)) return o("div", {
		class: "formie-vue-combobox",
		onInput: (t) => {
			let n = t.target;
			n instanceof HTMLSelectElement && r(dr(e, n));
		}
	}, o("div", { innerHTML: ur(e, {
		id: i.inputId || void 0,
		"aria-required": e.required ? "true" : void 0,
		disabled: n,
		...v(e) ? { [v(e)]: !0 } : {}
	}) }));
	if (a === "dropdown") {
		let a = s.multiple === !0, c = w(e), l = (Array.isArray(t) ? t : t == null ? [] : [t]).map((e) => String(e)), u = a ? b(e) : it(e), d = a ? "" : l[0] ?? "", f = !a && d === "" && !u.some((e) => e.value === "");
		return o("select", {
			...K(e, i),
			...a ? {} : { value: d },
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
			disabled: t.disabled,
			selected: a ? l.includes(t.value) : void 0
		}, t.label))]);
	}
	let c = typeof s.inputType == "string" ? s.inputType : e.type === "email" ? "email" : e.type === "phone" ? "tel" : e.type === "number" ? "number" : "text";
	return o("input", {
		...K(e, i),
		type: c,
		value: typeof t == "string" || typeof t == "number" ? String(t) : "",
		disabled: n,
		readonly: en(e) || void 0,
		placeholder: typeof s.placeholder == "string" ? s.placeholder : void 0,
		onInput: (e) => {
			let t = e.target;
			if (c === "number") {
				let e = t.valueAsNumber;
				r(Number.isFinite(e) ? e : "");
			} else r(t.value);
		}
	});
}
var ca = e({
	name: "FormieVuePhoneFieldInput",
	props: t,
	setup(e) {
		let t = F(), n = d(null), r = () => {
			e.setValue(k(n.value, D(e.value)));
		};
		return l(() => {
			n.value?.addEventListener(h, r);
		}), c(() => {
			n.value?.removeEventListener(h, r);
		}), () => {
			let r = W(e, R(t)), i = D(e.value), a = J(e.field, i.number, e.disabled, (t) => {
				e.setValue({
					...k(n.value, i),
					number: String(t ?? "")
				});
			}, r, "phone");
			return ln(e.field) ? o("div", {
				ref: n,
				class: "formie-vue-phone"
			}, [so(a, { "data-formie-phone-input": "true" }), o("input", {
				type: "hidden",
				value: i.country ?? "",
				"data-formie-phone-country-input": "true"
			})]) : a;
		};
	}
}), la = e({
	name: "FormieVueSurveyLikertFieldInput",
	props: t,
	setup(e) {
		let t = F();
		return () => {
			let n = W(e, R(t)), r = b(e.field), i = ni(e.field), a = i.length > 0, s = a && e.value && typeof e.value == "object" ? e.value : {}, c = e.inputId || `${e.field.id}-likert`;
			return o("div", {
				class: "formie-vue-likert",
				...q(e.field, n, "group")
			}, [o("table", null, [o("thead", null, o("tr", null, [o("td", { key: "corner" }), ...r.map((e, t) => o("th", {
				key: e.value,
				id: `${c}-col-${t}`,
				scope: "col"
			}, e.label))])), o("tbody", null, (a ? i : [{
				label: "",
				value: ""
			}]).map((t, n) => {
				let i = a ? String(s[t.value] ?? "") : e.value == null ? "" : String(e.value), l = `${c}-row-${n}`;
				return o("tr", { key: t.value || "answer" }, [a ? o("th", {
					id: l,
					scope: "row"
				}, t.label) : o("td"), ...r.map((r, u) => o("td", { key: r.value }, o("input", {
					type: "radio",
					name: `${c}-${n}`,
					value: r.value,
					checked: i === r.value,
					disabled: e.disabled || r.disabled,
					"aria-labelledby": a ? `${c}-col-${u} ${l}` : `${c}-col-${u}`,
					...U(e.errors, e.errorId),
					onChange: () => {
						e.setValue(a ? {
							...s,
							[t.value]: r.value
						} : r.value);
					}
				})))]);
			}))])]);
		};
	}
}), ua = e({
	name: "FormieVueSurveyRankFieldInput",
	props: t,
	setup(e) {
		let t = F(), n = d(null), r, i = (t, n) => {
			e.setValue(ir(A(e.field, e.value), t, n));
		};
		return l(() => {
			n.value && (r = te(n.value, "li", i));
		}), c(() => r?.()), () => {
			let r = W(e, R(t)), a = t.state.value?.definition, s = Object.fromEntries(b(e.field).map((e) => [e.value, e.label])), c = A(e.field, e.value);
			return o("ol", {
				ref: n,
				class: "formie-vue-rank",
				...q(e.field, r, "group")
			}, c.map((t, n) => o("li", { key: t }, [
				o("span", null, s[t] ?? t),
				o("button", {
					type: "button",
					disabled: e.disabled || n === 0,
					"aria-label": `${C(a, "moveUp")}: ${s[t] ?? t}`,
					onClick: () => i(n, n - 1)
				}, C(a, "moveUp")),
				o("button", {
					type: "button",
					disabled: e.disabled || n === c.length - 1,
					"aria-label": `${C(a, "moveDown")}: ${s[t] ?? t}`,
					onClick: () => i(n, n + 1)
				}, C(a, "moveDown"))
			])));
		};
	}
}), da = {
	position: "absolute",
	inset: "0",
	width: "100%",
	height: "100%",
	margin: "0",
	opacity: "0",
	cursor: "pointer"
}, eo = e({
	name: "FormieVueSurveyRatingFieldInput",
	props: t,
	setup(e) {
		let t = F();
		return () => {
			let n = W(e, R(t)), r = b(e.field), i = e.value == null ? "" : String(e.value), a = r.findIndex((e) => e.value === i), s = typeof e.field.input.starColor == "string" && e.field.input.starColor ? e.field.input.starColor : void 0;
			return o("div", {
				class: "formie-vue-rating",
				style: s ? { color: s } : void 0,
				...q(e.field, n, "radiogroup")
			}, r.map((t, n) => o("label", {
				key: t.value,
				style: {
					position: "relative",
					display: "inline-block"
				},
				"data-formie-rating-filled": n <= a ? "true" : void 0
			}, [
				o("input", {
					type: "radio",
					name: e.inputId || `${e.field.id}-rating`,
					value: t.value,
					checked: i === t.value,
					disabled: e.disabled || t.disabled,
					style: da,
					...U(e.errors, e.errorId),
					onChange: () => e.setValue(t.value),
					onClick: () => {
						i === t.value && e.setValue(null);
					}
				}),
				o("span", { "aria-hidden": "true" }, n <= a ? "★" : "☆"),
				o("span", { style: g }, t.label)
			])));
		};
	}
}), to = e({
	name: "FormieVueSummaryFieldInput",
	props: t,
	setup(e) {
		let t = F();
		return () => o("div", {
			class: "formie-vue-summary",
			innerHTML: ti(e.field, t.state.value?.lastSubmitResult) ?? ""
		});
	}
}), no = e({
	name: "FormieVueTableFieldInput",
	props: t,
	setup(e) {
		let t = F();
		return () => {
			let n = t.state.value?.definition, r = ri(e.field), i = Array.isArray(e.value) ? e.value : [], a = e.field.input, s = a.static === !0 || a.staticRows === !0, c = Number(a.minRows ?? 0) || 0, l = Number(a.maxRows ?? 0) || 0, u = !e.disabled && !s && (l <= 0 || i.length < l), d = (t, n, r) => {
				e.setValue(i.map((e, i) => i === t ? {
					...e,
					[n]: r
				} : e));
			};
			return o("div", {
				class: "formie-vue-table",
				...q(e.field, W(e, R(t)), "group")
			}, [o("table", null, [o("thead", null, o("tr", null, [...r.map((e) => o("th", {
				key: e.id,
				scope: "col"
			}, e.heading)), s ? null : o("td", { key: "actions" })])), o("tbody", null, i.map((t, a) => o("tr", { key: a }, [...r.map((n) => o("td", { key: n.id }, function(e, t, n, r) {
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
					onInput: (e) => r(e.target.value)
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
					onInput: (e) => r(e.target.value)
				});
			}(n, t[n.handle], e.disabled, (e) => d(a, n.handle, e)))), s ? null : o("td", { key: "actions" }, o("button", {
				type: "button",
				disabled: e.disabled || i.length <= c,
				"aria-label": `${C(n, "removeRow")} ${a + 1}`,
				onClick: () => e.setValue(i.filter((e, t) => t !== a))
			}, C(n, "remove")))])))]), s ? null : o("button", {
				type: "button",
				disabled: !u,
				onClick: () => e.setValue([...i, le(e.field)])
			}, String(a.addRowLabel || C(n, "addRow")))]);
		};
	}
}), ro = e({
	name: "FormieVueDefaultFieldInput",
	props: t,
	setup(e) {
		let t = F();
		return () => {
			let n = e.field.input, r = L(e.field), i = W(e, R(t));
			if (rn(e.field)) return o("div", {
				class: "formie-vue-date-range-picker",
				onInput: (t) => e.setValue(nt(t.currentTarget))
			}, o("div", { innerHTML: tt(e.field, {
				id: i.inputId || void 0,
				"aria-label": i.labelledByWrapper ? void 0 : e.field.label || e.field.handle,
				"aria-required": e.field.required ? "true" : void 0,
				placeholder: typeof n.placeholder == "string" ? n.placeholder : void 0
			}) }));
			if (nn(e.field)) return o(ra, e);
			if (ut(e.field)) return o("div", { class: "formie-vue-address-autocomplete" }, o("div", { innerHTML: _(e.field, {
				id: i.inputId || void 0,
				"aria-label": i.labelledByWrapper ? void 0 : e.field.label || e.field.handle,
				"aria-required": e.field.required ? "true" : void 0,
				placeholder: typeof n.placeholder == "string" ? n.placeholder : void 0
			}) }));
			if (tn(e.field)) return o(ia, e);
			if (un(e.field)) return o(sa, e);
			let a = oi(e.field);
			if (a !== null) return o("div", {
				class: "formie-vue-upload-manager",
				"data-formie-upload-field-handle": t.state.value ? at(t.state.value.definition, e.errorKey) : e.field.handle,
				onInput: (t) => e.setValue(sr(t.currentTarget))
			}, o("div", { innerHTML: a }));
			if (sn(e.field)) return o(aa, e);
			if (r === "signature") return o(na, e);
			if (r === "multi-line-text" || r === "dropdown") return J(e.field, e.value, e.disabled, e.setValue, i, r);
			if (r === "table") return o(no, e);
			if (r === "phone") return o(ca, e);
			if (r === "survey-likert") return o(la, e);
			if (r === "survey-rank") return o(ua, e);
			if (r === "survey-rating") return o(eo, e);
			if (r === "section") return o("hr", { class: "formie-vue-section" });
			if (r === "radio") {
				let t = b(e.field), n = w(e.field), r = Array.isArray(e.value) ? String(e.value[0] ?? "") : e.value == null ? "" : String(e.value);
				return o("div", {
					class: "formie-vue-choices",
					...q(e.field, i, "radiogroup")
				}, t.map((t) => {
					let i = t.value, a = e.disabled || t.disabled;
					return o("label", { key: `${e.field.id}:${i}` }, [o("input", {
						key: "input",
						type: "radio",
						name: e.inputId || `${e.field.id}-radio`,
						value: i,
						...U(e.errors, e.errorId),
						checked: r === i,
						disabled: a,
						onChange: () => {
							e.setValue(n ? [i] : i);
						}
					}), o("span", { key: "label" }, t.label)]);
				}));
			}
			if (r === "checkboxes") {
				let t = b(e.field), n = Array.isArray(e.value) ? e.value.map((e) => String(e)) : [], r = ne(e.field), a = r ? o("label", {
					key: "toggle",
					class: "formie-vue-checkbox-toggle"
				}, [o("input", {
					type: "checkbox",
					checked: ee(e.field, n),
					disabled: e.disabled,
					onChange: (t) => e.setValue(ai(e.field, n, t.target.checked))
				}), o("span", null, r.label)]) : null;
				return o("div", {
					class: "formie-vue-choices",
					...q(e.field, i, "group")
				}, [
					r?.position === "top" ? a : null,
					...t.map((t) => {
						let r = t.value, i = n.includes(r), a = e.disabled || t.disabled;
						return o("label", { key: `${e.field.id}:${r}` }, [o("input", {
							key: "input",
							type: "checkbox",
							...U(e.errors, e.errorId),
							checked: i,
							disabled: a,
							onChange: () => {
								let t = i ? n.filter((e) => e !== r) : [...n, r];
								e.setValue(t);
							}
						}), o("span", { key: "label" }, t.label)]);
					}),
					r?.position === "bottom" ? a : null
				]);
			}
			if (r === "agree") {
				let t = typeof n.descriptionHtml == "string" ? n.descriptionHtml : null;
				return o("div", {
					class: "formie-vue-agree",
					...q(e.field, i, "group")
				}, [o("label", { class: "formie-vue-boolean" }, [o("input", {
					key: "input",
					type: "checkbox",
					id: e.inputId || void 0,
					"aria-required": e.field.required ? "true" : void 0,
					...U(e.errors, e.errorId),
					checked: e.value === !0,
					disabled: e.disabled,
					onChange: (t) => {
						let n = t.target;
						e.setValue(n.checked);
					}
				}), t ? o("span", {
					key: "description",
					innerHTML: t
				}) : o("span", { key: "description" }, e.field.label)])]);
			}
			let s = rt(e.field);
			if (s) return s.kind === "heading" ? o(s.level, { class: "formie-vue-heading" }, s.text) : o("div", {
				class: "formie-vue-content",
				innerHTML: s.html
			});
			if (e.field.type === "summary") return o(to, e);
			let c = ue(e.field, e.field.label && !T(e.field) ? e.labelId : null);
			if (c !== null) {
				let t = (t) => e.setValue(or(t.currentTarget, e.field));
				return o("div", {
					class: "formie-vue-custom-field",
					onInput: t,
					onChange: t,
					innerHTML: c
				});
			}
			let l = ar(e.field);
			return l === null ? cn(r) ? J(e.field, e.value, e.disabled, e.setValue, i, r) : o("div", { class: "formie-vue-unsupported" }, `Unsupported field type: ${String(e.field.meta?.fieldType ?? e.field.type)}`) : o("div", {
				class: "formie-vue-payment",
				innerHTML: l
			});
		};
	}
}), io = e({
	name: "FormieVueConfigPageActions",
	setup() {
		let e = F();
		return () => {
			let t = e.state.value, n = e.instance.value;
			if (!t || !n) return null;
			let r = t.definition.pages.find((e) => e.id === t.currentPageId);
			if (!r) return null;
			let i = [];
			return r.actions.secondary.forEach((e) => {
				i.push(o("button", {
					key: e.type,
					type: "button",
					onClick: async (r) => {
						let i = r.currentTarget.closest("form"), a = t.currentPageId;
						await n.submit(e.type), requestAnimationFrame(() => x(i, a));
					}
				}, e.label));
			}), i.push(o("button", {
				key: r.actions.primary.type,
				type: "submit",
				disabled: !re(t)
			}, r.actions.primary.label)), o("div", { class: "formie-page-actions" }, i);
		};
	}
}), ao = e({
	name: "FormieVueConfigRenderer",
	props: { className: {
		type: String,
		default: void 0
	} },
	setup(e) {
		let t = F();
		return () => {
			let n = t.instance.value, r = t.state.value;
			if (!n || !r) return null;
			let i = t.components.value.Form || ea, a = t.components.value.Page || ta, s = t.components.value.ErrorSummary || li, c = r.definition.pages.find((e) => e.id === r.currentPageId && r.pageStates[e.id]?.hidden !== !0) || r.definition.pages.find((e) => r.pageStates[e.id]?.hidden !== !0) || r.definition.pages[0], l = r.lastSubmitResult?.messages.error, u = !!l && !r.errors.form.includes(l), d = !(r.lastSubmitResult?.completion?.behavior === "message" && r.lastSubmitResult.completion.hideForm);
			return c ? o(i, {
				definition: r.definition,
				session: r.session,
				state: r,
				className: e.className,
				onSubmit: () => n.submit()
			}, { default: () => [
				o(s, {
					key: "errors",
					errors: r.errors.form
				}),
				r.lastSubmitResult?.messages.notice ? o("div", {
					key: "notice",
					class: "formie-vue-notice",
					role: "status",
					tabindex: -1,
					"data-formie-form-message": !0,
					innerHTML: r.lastSubmitResult.messages.notice
				}) : null,
				u ? o("div", {
					key: "error",
					class: "formie-vue-error",
					role: "alert",
					tabindex: -1,
					"data-formie-form-message": !0
				}, l) : null,
				d && S(r.definition, r.currentPageId)?.position === "start" ? B(r) : null,
				d ? o(a, {
					key: c.id,
					page: c,
					state: r
				}, { default: () => [...c.rows.map((e, t) => o(H, {
					key: `${c.id}:${t}`,
					row: e,
					rowIndex: t
				})), o(io, { key: "actions" })] }) : null,
				d && S(r.definition, r.currentPageId)?.position === "end" ? B(r) : null
			] }) : null;
		};
	}
});
function Y(e, t, ...n) {
	e?.(...n), t && t !== e && t(...n);
}
var X = e({
	name: "FormieVueDefinitionFormView",
	props: {
		source: {
			type: Object,
			required: !0
		},
		components: {
			type: Object,
			default: () => ({})
		},
		fieldComponents: {
			type: Object,
			default: () => ({})
		},
		slots: {
			type: Object,
			default: () => ({})
		},
		className: {
			type: String,
			default: void 0
		},
		onMount: {
			type: Function,
			default: void 0
		},
		onReady: {
			type: Function,
			default: void 0
		},
		onUnmount: {
			type: Function,
			default: void 0
		},
		onResult: {
			type: Function,
			default: void 0
		},
		onSuccess: {
			type: Function,
			default: void 0
		},
		onError: {
			type: Function,
			default: void 0
		},
		onSubmitResult: {
			type: Function,
			default: void 0
		},
		onSubmitSuccess: {
			type: Function,
			default: void 0
		},
		onSubmitError: {
			type: Function,
			default: void 0
		},
		onEvent: {
			type: Function,
			default: void 0
		}
	},
	emits: [
		"mount",
		"ready",
		"unmount",
		"result",
		"success",
		"error",
		"submit-result",
		"submit-success",
		"submit-error",
		"event"
	],
	setup(e, { emit: t }) {
		let n = f(null), r = f(null), a = d(null), s = {
			instance: n,
			state: r,
			components: i(() => e.components || {}),
			fieldComponents: i(() => e.fieldComponents || {}),
			slots: i(() => e.slots || {})
		}, c = i(() => M(e.source));
		return u(N, s), p(c, (i, o, s) => {
			let c = !1, l = () => void 0;
			(async () => {
				try {
					let i = await si(e.source), o = ci(e.source), s = ae({
						envelope: i,
						transport: o
					});
					if (c) {
						await s.destroy();
						return;
					}
					a.value = null, n.value = s, r.value = s.getState(), e.onMount?.(s), e.onReady?.(s), t("mount", s), t("ready", s);
					let u = [
						s.subscribe((e) => {
							r.value = e;
						}),
						s.on("formie:submit:result", (n) => {
							Y(e.onSubmitResult, e.onResult, n), t("result", n), t("submit-result", n), n.success ? (Y(e.onSubmitSuccess, e.onSuccess, n), t("success", n), t("submit-success", n)) : (Y(e.onSubmitError, e.onError, n), t("error", n), t("submit-error", n));
						}),
						...m.map((n) => s.on(n, (r) => {
							let i = {
								name: n,
								payload: r
							};
							e.onEvent?.(i), t("event", i);
						}))
					];
					l = () => {
						u.forEach((e) => e()), s.destroy(), n.value === s && (n.value = null, r.value = null), e.onUnmount?.(), t("unmount");
					};
				} catch (e) {
					c || (a.value = e);
				}
			})(), s(() => {
				c = !0, l();
			});
		}, { immediate: !0 }), () => a.value ? o("div", { class: "formie-vue-error" }, a.value.message) : !n.value || !r.value ? o("div", { class: "formie-vue-loading" }, "Loading form...") : o(di, {}, { default: () => o(ao, { className: e.className }) });
	}
});
function n() {
	let e = F();
	return {
		definition: i(() => e.state.value?.definition || null),
		session: i(() => e.state.value?.session || null),
		state: e.state,
		instance: e.instance
	};
}
function r(e) {
	let t = F(), n = i(() => {
		let n = t.state.value?.definition;
		return n && n.pages.flatMap((e) => e.rows).flatMap((e) => e.fields).find((t) => t.id === e) || null;
	});
	return {
		field: n,
		value: i(() => t.state.value?.values[e]),
		errors: i(() => t.state.value?.errors.fields[e] || []),
		hidden: i(() => t.state.value?.fieldStates[e]?.hidden === !0),
		disabled: i(() => t.state.value?.fieldStates[e]?.disabled === !0),
		setValue(e) {
			n.value && t.instance.value && t.instance.value.setValue(n.value.id, e);
		}
	};
}
function co(e) {
	let t = F();
	return {
		page: i(() => t.state.value?.definition.pages.find((t) => t.id === e) || null),
		isCurrent: i(() => t.state.value?.currentPageId === e),
		hidden: i(() => t.state.value?.pageStates[e]?.hidden === !0)
	};
}
function lo() {
	return F().instance;
}
function uo(e) {
	let t = F();
	return i(() => t.slots.value[e] || null);
}
// src/index.ts
function Z(e) {
	return !!e && "payload" in e;
}
function Q(e, t, ...n) {
	e?.(...n), t && t !== e && t(...n);
}
function es() {
	return P();
}
function $() {
	return P();
}
function ts(e) {
	let t = $(), n = d(null), r = f(null), a = d(null), o = i(() => M(e));
	return p([n, o], ([n], i, o) => {
		if (!n) return;
		let s = !1, c = !1, l = async () => {
			c || (c = !0, await t.unmount(n));
		}, u = Promise.resolve().then(async () => {
			if (!s) try {
				let i = await t.mount(n, {
					...e,
					mode: "server-rendered"
				});
				if (s) {
					await l();
					return;
				}
				r.value = i, a.value = null;
			} catch (e) {
				s || (a.value = e);
			}
		});
		o(() => {
			s = !0, r.value = null, u.finally(l);
		});
	}, { immediate: !0 }), {
		rootRef: n,
		state: {
			instance: r,
			isMounted: i(() => !!r.value),
			error: a
		},
		submit: async (e = "submit") => r.value ? r.value.submit(e) : null
	};
}
var ns = e({
	name: "FormieVueHtmlFormView",
	props: { options: {
		type: Object,
		required: !0
	} },
	emits: [
		"mount",
		"ready",
		"unmount",
		"result",
		"success",
		"error",
		"submit-result",
		"submit-success",
		"submit-error",
		"event"
	],
	setup(e, { emit: t }) {
		let n = d(null), r = P(), s = i(() => function(e) {
			let t = e.transport;
			if (!t && !Z(e.source)) throw Error("`transport` is required for <FormieForm>.");
			return {
				mode: "server-rendered",
				transport: t,
				profile: e.profile,
				endpoint: e.endpoint,
				formHandle: e.formHandle,
				payload: Z(e.source) ? e.source.payload : void 0,
				staticCache: e.staticCache,
				refreshTokens: e.refreshTokens,
				locale: e.locale,
				siteId: e.siteId,
				autoVisible: e.autoVisible,
				theme: e.theme,
				themeConfig: e.themeConfig
			};
		}(e.options)), c = i(() => M(s.value));
		return p([n, c], ([n], i, o) => {
			if (!n) return;
			let c = !1, l = null, u = [], d = Promise.resolve().then(async () => {
				let i = await r.mount(n, s.value);
				c ? await r.unmount(n) : (l = i, e.options.onMount?.(i), e.options.onReady?.(i), t("mount", i), t("ready", i), u.push(i.on("formie:submit:result", (n) => {
					Q(e.options.onSubmitResult, e.options.onResult, n), t("result", n), t("submit-result", n), ("success" in n ? n.success : n.ok) ? (Q(e.options.onSubmitSuccess, e.options.onSuccess, n), t("success", n), t("submit-success", n)) : (Q(e.options.onSubmitError, e.options.onError, n), t("error", n), t("submit-error", n));
				})), a.forEach((n) => {
					u.push(i.on(n, (r) => {
						let i = {
							name: n,
							payload: r
						};
						e.options.onEvent?.(i), t("event", i);
					}));
				}));
			});
			o(() => {
				c = !0, u.forEach((e) => e()), d.finally(async () => {
					await r.unmount(n), l &&= (e.options.onUnmount?.(), t("unmount"), null);
				});
			});
		}, { immediate: !0 }), () => o("div", {
			ref: n,
			class: e.options.className
		});
	}
}), rs = {
	source: {
		type: Object,
		default: void 0
	},
	profile: {
		type: String,
		default: "same-origin-browser"
	},
	transport: {
		type: String,
		default: void 0
	},
	endpoint: {
		type: String,
		default: void 0
	},
	formHandle: {
		type: String,
		default: void 0
	},
	staticCache: {
		type: Boolean,
		default: void 0
	},
	refreshTokens: {
		type: Boolean,
		default: void 0
	},
	locale: {
		type: String,
		default: void 0
	},
	siteId: {
		type: Number,
		default: void 0
	},
	autoVisible: {
		type: Boolean,
		default: void 0
	},
	theme: {
		type: String,
		default: void 0
	},
	themeConfig: {
		type: Object,
		default: void 0
	},
	className: {
		type: String,
		default: void 0
	},
	onMount: {
		type: Function,
		default: void 0
	},
	onReady: {
		type: Function,
		default: void 0
	},
	onUnmount: {
		type: Function,
		default: void 0
	},
	onResult: {
		type: Function,
		default: void 0
	},
	onSuccess: {
		type: Function,
		default: void 0
	},
	onError: {
		type: Function,
		default: void 0
	},
	onSubmitResult: {
		type: Function,
		default: void 0
	},
	onSubmitSuccess: {
		type: Function,
		default: void 0
	},
	onSubmitError: {
		type: Function,
		default: void 0
	},
	onEvent: {
		type: Function,
		default: void 0
	}
}, is = {
	source: {
		type: Object,
		default: void 0
	},
	profile: {
		type: String,
		default: "same-origin-browser"
	},
	transport: {
		type: String,
		default: void 0
	},
	endpoint: {
		type: String,
		default: void 0
	},
	formHandle: {
		type: String,
		default: void 0
	},
	siteId: {
		type: Number,
		default: void 0
	},
	components: {
		type: Object,
		default: void 0
	},
	fieldComponents: {
		type: Object,
		default: void 0
	},
	slots: {
		type: Object,
		default: void 0
	},
	className: {
		type: String,
		default: void 0
	},
	onMount: {
		type: Function,
		default: void 0
	},
	onReady: {
		type: Function,
		default: void 0
	},
	onUnmount: {
		type: Function,
		default: void 0
	},
	onResult: {
		type: Function,
		default: void 0
	},
	onSuccess: {
		type: Function,
		default: void 0
	},
	onError: {
		type: Function,
		default: void 0
	},
	onSubmitResult: {
		type: Function,
		default: void 0
	},
	onSubmitSuccess: {
		type: Function,
		default: void 0
	},
	onSubmitError: {
		type: Function,
		default: void 0
	},
	onEvent: {
		type: Function,
		default: void 0
	}
}, as = e({
	name: "FormieVueForm",
	props: rs,
	emits: [
		"mount",
		"ready",
		"unmount",
		"result",
		"success",
		"error",
		"submit-result",
		"submit-success",
		"submit-error",
		"event"
	],
	setup(e, { emit: t }) {
		return () => {
			let n = {
				source: e.source,
				profile: e.profile,
				transport: e.transport,
				endpoint: e.endpoint,
				formHandle: e.formHandle,
				staticCache: e.staticCache,
				refreshTokens: e.refreshTokens,
				locale: e.locale,
				siteId: e.siteId,
				autoVisible: e.autoVisible,
				theme: e.theme,
				themeConfig: e.themeConfig,
				className: e.className,
				onMount: e.onMount,
				onReady: e.onReady,
				onUnmount: e.onUnmount,
				onResult: e.onResult,
				onSuccess: e.onSuccess,
				onError: e.onError,
				onSubmitResult: e.onSubmitResult,
				onSubmitSuccess: e.onSubmitSuccess,
				onSubmitError: e.onSubmitError,
				onEvent: e.onEvent
			};
			return o(ns, {
				options: n,
				onMount: (e) => t("mount", e),
				onReady: (e) => t("ready", e),
				onUnmount: () => t("unmount"),
				onResult: (e) => t("result", e),
				onSuccess: (e) => t("success", e),
				onError: (e) => t("error", e),
				onSubmitResult: (e) => t("submit-result", e),
				onSubmitSuccess: (e) => t("submit-success", e),
				onSubmitError: (e) => t("submit-error", e),
				onEvent: (e) => t("event", e)
			});
		};
	}
}), os = e({
	name: "FormieVueClientForm",
	props: is,
	emits: [
		"mount",
		"ready",
		"unmount",
		"result",
		"success",
		"error",
		"submit-result",
		"submit-success",
		"submit-error",
		"event"
	],
	setup(e, { emit: t }) {
		return () => o(X, {
			source: function(e) {
				if (e.source) return e.source;
				let t = e.transport, n = e.endpoint, r = e.formHandle;
				if (t !== "rest" && t !== "graphql") throw Error("Vue client-rendered forms require `transport=\"rest\"` or `transport=\"graphql\"`.");
				if (!n || !r) throw Error("Vue client-rendered forms require either `source` or both `endpoint` and `formHandle`.");
				return {
					transport: t,
					endpoint: n,
					formHandle: r,
					siteId: e.siteId,
					profile: e.profile
				};
			}({
				source: e.source,
				profile: e.profile,
				transport: e.transport,
				endpoint: e.endpoint,
				formHandle: e.formHandle,
				siteId: e.siteId,
				components: e.components,
				fieldComponents: e.fieldComponents,
				slots: e.slots,
				className: e.className,
				onMount: e.onMount,
				onReady: e.onReady,
				onUnmount: e.onUnmount,
				onResult: e.onResult,
				onSuccess: e.onSuccess,
				onError: e.onError,
				onSubmitResult: e.onSubmitResult,
				onSubmitSuccess: e.onSubmitSuccess,
				onSubmitError: e.onSubmitError,
				onEvent: e.onEvent
			}),
			components: e.components,
			fieldComponents: e.fieldComponents,
			slots: e.slots,
			className: e.className,
			onMount: (n) => {
				e.onMount?.(n), t("mount", n);
			},
			onReady: (n) => {
				e.onReady?.(n), t("ready", n);
			},
			onUnmount: () => {
				e.onUnmount?.(), t("unmount");
			},
			onSubmitResult: (n) => {
				e.onSubmitResult?.(n), e.onResult?.(n), t("result", n), t("submit-result", n);
			},
			onSubmitSuccess: (n) => {
				e.onSubmitSuccess?.(n), e.onSuccess?.(n), t("success", n), t("submit-success", n);
			},
			onSubmitError: (n) => {
				e.onSubmitError?.(n), e.onError?.(n), t("error", n), t("submit-error", n);
			},
			onEvent: (n) => {
				e.onEvent?.(n), t("event", n);
			}
		});
	}
});
export { os as FormieClientForm, as as FormieForm, es as createVueFormieClient, n as useFormie, $ as useFormieClient, r as useFormieField, ts as useFormieHtml, lo as useFormieInstance, co as useFormiePage, uo as useFormieSlot };
