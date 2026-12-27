import { FORMIE_HTML_EVENT_NAMES as sa, createFormieClient as e, createFormieClient as ca, mountClientRenderedModules as ua } from "@verbb/formie-browser";
import { CLIENT_FORM_EVENT_NAMES as i, PHONE_COUNTRY_CHANGE_EVENT as a, VISUALLY_HIDDEN_CSS as o, addressAutocompleteMarkup as s, addressPartMarker as c, addressStatePart as l, allOptionsSelected as u, attachPointerReorder as d, checkboxToggle as f, clientActionAllowed as p, compositePartDefinitions as m, createClientFormInstance as h, createGraphqlClientTransport as g, createRepeaterRowValue as ee, createRestClientTransport as _, createTableRowValue as te, customFieldMarkup as ne, datePickerInputValue as re, datePickerValue as ie, dateRangePickerMarkup as ae, dateRangePickerValue as oe, displayFieldContent as se, dropdownOptions as v, fieldContentPath as ce, fieldOptions as y, fieldValueStructure as le, focusClientFormResult as b, getClientErrorAriaLive as ue, getClientFieldIds as x, getClientFieldLabelTarget as S, getClientFieldLayout as de, getClientPageProgress as C, getClientString as w, isAddressAutocompletePart as et, isAddressField as tt, isArrayValuedField as nt, isCalculationField as rt, isCompositeField as it, isDatePickerField as at, isDateRangePickerField as ot, isDynamicAddressStatePart as st, isFieldLabelHidden as ct, isFieldLabelVisuallyHidden as lt, isFileField as ut, isKnownClientFieldType as dt, isPhoneCountryEnabled as en, isRepeatableField as tn, isRichTextField as nn, isSearchableDropdown as rn, joinIdReferences as an, loadAddressSubdivisions as on, loadClientFormBootstrap as sn, loadGraphqlClientFormBootstrap as cn, moveListItem as ln, paymentFieldMarkup as un, phoneFieldValue as dn, readAddressParts as er, readCustomFieldControls as tr, readPhoneFieldControls as nr, readUploadManagerEntries as rr, repeaterRowDefinitions as ir, resolveClientRendererType as ar, searchableDropdownMarkup as or, searchableDropdownValue as sr, showsClientPageTitle as cr, summaryFieldMarkup as lr, surveyLikertRows as ur, surveyRankOrder as dr, tableColumns as ei, textLimitCounter as ti, toggleAllOptions as ni, uploadManagerMarkup as ri } from "@verbb/formie-core";
// ../../node_modules/@lit/reactive-element/css-tag.js
var ii = globalThis, ai = ii.ShadowRoot && (ii.ShadyCSS === void 0 || ii.ShadyCSS.nativeShadow) && "adoptedStyleSheets" in Document.prototype && "replace" in CSSStyleSheet.prototype, oi = Symbol(), si = /* @__PURE__ */ new WeakMap(), ci = class {
	constructor(e, t, n) {
		if (this._$cssResult$ = !0, n !== oi) throw Error("CSSResult is not constructable. Use `unsafeCSS` or `css` instead.");
		this.cssText = e, this.t = t;
	}
	get styleSheet() {
		let e = this.o, t = this.t;
		if (ai && e === void 0) {
			let n = t !== void 0 && t.length === 1;
			n && (e = si.get(t)), e === void 0 && ((this.o = e = new CSSStyleSheet()).replaceSync(this.cssText), n && si.set(t, e));
		}
		return e;
	}
	toString() {
		return this.cssText;
	}
}, li = (e) => new ci(typeof e == "string" ? e : e + "", void 0, oi), ui = (e, ...t) => new ci(e.length === 1 ? e[0] : t.reduce((t, n, r) => t + ((e) => {
	if (!0 === e._$cssResult$) return e.cssText;
	if (typeof e == "number") return e;
	throw Error("Value passed to 'css' function must be a 'css' function result: " + e + ". Use 'unsafeCSS' to pass non-literal values, but take care to ensure page security.");
})(n) + e[r + 1], e[0]), e, oi), di = (e, t) => {
	if (ai) e.adoptedStyleSheets = t.map((e) => e instanceof CSSStyleSheet ? e : e.styleSheet);
	else for (let n of t) {
		let t = document.createElement("style"), r = ii.litNonce;
		r !== void 0 && t.setAttribute("nonce", r), t.textContent = n.cssText, e.appendChild(t);
	}
}, ea = ai ? (e) => e : (e) => e instanceof CSSStyleSheet ? ((e) => {
	let t = "";
	for (let n of e.cssRules) t += n.cssText;
	return li(t);
})(e) : e, 
// ../../node_modules/@lit/reactive-element/reactive-element.js
{ is: ta, defineProperty: na, getOwnPropertyDescriptor: ra, getOwnPropertyNames: ia, getOwnPropertySymbols: aa, getPrototypeOf: oa } = Object, t = globalThis, n = t.trustedTypes, la = n ? n.emptyScript : "", r = t.reactiveElementPolyfillSupport, T = (e, t) => e, da = {
	toAttribute(e, t) {
		switch (t) {
			case Boolean:
				e = e ? la : null;
				break;
			case Object:
			case Array: e = e == null ? e : JSON.stringify(e);
		}
		return e;
	},
	fromAttribute(e, t) {
		let n = e;
		switch (t) {
			case Boolean:
				n = e !== null;
				break;
			case Number:
				n = e === null ? null : Number(e);
				break;
			case Object:
			case Array: try {
				n = JSON.parse(e);
			} catch {
				n = null;
			}
		}
		return n;
	}
}, eo = (e, t) => !ta(e, t), to = {
	attribute: !0,
	type: String,
	converter: da,
	reflect: !1,
	useDefault: !1,
	hasChanged: eo
};
Symbol.metadata ??= Symbol("metadata"), t.litPropertyMetadata ??= /* @__PURE__ */ new WeakMap();
var E = class extends HTMLElement {
	static addInitializer(e) {
		this._$Ei(), (this.l ??= []).push(e);
	}
	static get observedAttributes() {
		return this.finalize(), this._$Eh && [...this._$Eh.keys()];
	}
	static createProperty(e, t = to) {
		if (t.state && (t.attribute = !1), this._$Ei(), this.prototype.hasOwnProperty(e) && ((t = Object.create(t)).wrapped = !0), this.elementProperties.set(e, t), !t.noAccessor) {
			let n = Symbol(), r = this.getPropertyDescriptor(e, n, t);
			r !== void 0 && na(this.prototype, e, r);
		}
	}
	static getPropertyDescriptor(e, t, n) {
		let { get: r, set: i } = ra(this.prototype, e) ?? {
			get() {
				return this[t];
			},
			set(e) {
				this[t] = e;
			}
		};
		return {
			get: r,
			set(t) {
				let a = r?.call(this);
				i?.call(this, t), this.requestUpdate(e, a, n);
			},
			configurable: !0,
			enumerable: !0
		};
	}
	static getPropertyOptions(e) {
		return this.elementProperties.get(e) ?? to;
	}
	static _$Ei() {
		if (this.hasOwnProperty(T("elementProperties"))) return;
		let e = oa(this);
		e.finalize(), e.l !== void 0 && (this.l = [...e.l]), this.elementProperties = new Map(e.elementProperties);
	}
	static finalize() {
		if (this.hasOwnProperty(T("finalized"))) return;
		if (this.finalized = !0, this._$Ei(), this.hasOwnProperty(T("properties"))) {
			let e = this.properties, t = [...ia(e), ...aa(e)];
			for (let n of t) this.createProperty(n, e[n]);
		}
		let e = this[Symbol.metadata];
		if (e !== null) {
			let t = litPropertyMetadata.get(e);
			if (t !== void 0) for (let [e, n] of t) this.elementProperties.set(e, n);
		}
		this._$Eh = /* @__PURE__ */ new Map();
		for (let [e, t] of this.elementProperties) {
			let n = this._$Eu(e, t);
			n !== void 0 && this._$Eh.set(n, e);
		}
		this.elementStyles = this.finalizeStyles(this.styles);
	}
	static finalizeStyles(e) {
		let t = [];
		if (Array.isArray(e)) {
			let n = new Set(e.flat(1 / 0).reverse());
			for (let e of n) t.unshift(ea(e));
		} else e !== void 0 && t.push(ea(e));
		return t;
	}
	static _$Eu(e, t) {
		let n = t.attribute;
		return !1 === n ? void 0 : typeof n == "string" ? n : typeof e == "string" ? e.toLowerCase() : void 0;
	}
	constructor() {
		super(), this._$Ep = void 0, this.isUpdatePending = !1, this.hasUpdated = !1, this._$Em = null, this._$Ev();
	}
	_$Ev() {
		this._$ES = new Promise((e) => this.enableUpdating = e), this._$AL = /* @__PURE__ */ new Map(), this._$E_(), this.requestUpdate(), this.constructor.l?.forEach((e) => e(this));
	}
	addController(e) {
		(this._$EO ??= /* @__PURE__ */ new Set()).add(e), this.renderRoot !== void 0 && this.isConnected && e.hostConnected?.();
	}
	removeController(e) {
		this._$EO?.delete(e);
	}
	_$E_() {
		let e = /* @__PURE__ */ new Map(), t = this.constructor.elementProperties;
		for (let n of t.keys()) this.hasOwnProperty(n) && (e.set(n, this[n]), delete this[n]);
		e.size > 0 && (this._$Ep = e);
	}
	createRenderRoot() {
		let e = this.shadowRoot ?? this.attachShadow(this.constructor.shadowRootOptions);
		return di(e, this.constructor.elementStyles), e;
	}
	connectedCallback() {
		this.renderRoot ??= this.createRenderRoot(), this.enableUpdating(!0), this._$EO?.forEach((e) => e.hostConnected?.());
	}
	enableUpdating(e) {}
	disconnectedCallback() {
		this._$EO?.forEach((e) => e.hostDisconnected?.());
	}
	attributeChangedCallback(e, t, n) {
		this._$AK(e, n);
	}
	_$ET(e, t) {
		let n = this.constructor.elementProperties.get(e), r = this.constructor._$Eu(e, n);
		if (r !== void 0 && !0 === n.reflect) {
			let i = (n.converter?.toAttribute === void 0 ? da : n.converter).toAttribute(t, n.type);
			this._$Em = e, i == null ? this.removeAttribute(r) : this.setAttribute(r, i), this._$Em = null;
		}
	}
	_$AK(e, t) {
		let n = this.constructor, r = n._$Eh.get(e);
		if (r !== void 0 && this._$Em !== r) {
			let e = n.getPropertyOptions(r), i = typeof e.converter == "function" ? { fromAttribute: e.converter } : e.converter?.fromAttribute === void 0 ? da : e.converter;
			this._$Em = r;
			let a = i.fromAttribute(t, e.type);
			this[r] = a ?? this._$Ej?.get(r) ?? a, this._$Em = null;
		}
	}
	requestUpdate(e, t, n, r = !1, i) {
		if (e !== void 0) {
			let a = this.constructor;
			if (!1 === r && (i = this[e]), n ??= a.getPropertyOptions(e), !((n.hasChanged ?? eo)(i, t) || n.useDefault && n.reflect && i === this._$Ej?.get(e) && !this.hasAttribute(a._$Eu(e, n)))) return;
			this.C(e, t, n);
		}
		!1 === this.isUpdatePending && (this._$ES = this._$EP());
	}
	C(e, t, { useDefault: n, reflect: r, wrapped: i }, a) {
		n && !(this._$Ej ??= /* @__PURE__ */ new Map()).has(e) && (this._$Ej.set(e, a ?? t ?? this[e]), !0 !== i || a !== void 0) || (this._$AL.has(e) || (this.hasUpdated || n || (t = void 0), this._$AL.set(e, t)), !0 === r && this._$Em !== e && (this._$Eq ??= /* @__PURE__ */ new Set()).add(e));
	}
	async _$EP() {
		this.isUpdatePending = !0;
		try {
			await this._$ES;
		} catch (e) {
			Promise.reject(e);
		}
		let e = this.scheduleUpdate();
		return e != null && await e, !this.isUpdatePending;
	}
	scheduleUpdate() {
		return this.performUpdate();
	}
	performUpdate() {
		if (!this.isUpdatePending) return;
		if (!this.hasUpdated) {
			if (this.renderRoot ??= this.createRenderRoot(), this._$Ep) {
				for (let [e, t] of this._$Ep) this[e] = t;
				this._$Ep = void 0;
			}
			let e = this.constructor.elementProperties;
			if (e.size > 0) for (let [t, n] of e) {
				let { wrapped: e } = n, r = this[t];
				!0 !== e || this._$AL.has(t) || r === void 0 || this.C(t, void 0, n, r);
			}
		}
		let e = !1, t = this._$AL;
		try {
			(e = this.shouldUpdate(t)) ? (this.willUpdate(t), this._$EO?.forEach((e) => e.hostUpdate?.()), this.update(t)) : this._$EM();
		} catch (t) {
			throw e = !1, this._$EM(), t;
		}
		e && this._$AE(t);
	}
	willUpdate(e) {}
	_$AE(e) {
		this._$EO?.forEach((e) => e.hostUpdated?.()), this.hasUpdated || (this.hasUpdated = !0, this.firstUpdated(e)), this.updated(e);
	}
	_$EM() {
		this._$AL = /* @__PURE__ */ new Map(), this.isUpdatePending = !1;
	}
	get updateComplete() {
		return this.getUpdateComplete();
	}
	getUpdateComplete() {
		return this._$ES;
	}
	shouldUpdate(e) {
		return !0;
	}
	update(e) {
		this._$Eq &&= this._$Eq.forEach((e) => this._$ET(e, this[e])), this._$EM();
	}
	updated(e) {}
	firstUpdated(e) {}
};
E.elementStyles = [], E.shadowRootOptions = { mode: "open" }, E[T("elementProperties")] = /* @__PURE__ */ new Map(), E[T("finalized")] = /* @__PURE__ */ new Map(), r?.({ ReactiveElement: E }), (t.reactiveElementVersions ??= []).push("2.1.2");
// ../../node_modules/lit-html/lit-html.js
var no = globalThis, ro = (e) => e, io = no.trustedTypes, ao = io ? io.createPolicy("lit-html", { createHTML: (e) => e }) : void 0, oo = "$lit$", D = `lit$${Math.random().toFixed(9).slice(2)}$`, so = "?" + D, co = `<${so}>`, O = document, k = () => O.createComment(""), A = (e) => e === null || typeof e != "object" && typeof e != "function", lo = Array.isArray, uo = (e) => lo(e) || typeof e?.[Symbol.iterator] == "function", es = "[ 	\n\f\r]", j = /<(?:(!--|\/[^a-zA-Z])|(\/?[a-zA-Z][^>\s]*)|(\/?$))/g, ts = /-->/g, ns = />/g, M = RegExp(`>|${es}(?:([^\\s"'>=/]+)(${es}*=${es}*(?:[^ 	
\f\r"'\`<>=]|("|')|))|$)`, "g"), rs = /'/g, is = /"/g, as = /^(?:script|style|textarea|title)$/i, N = ((e) => (t, ...n) => ({
	_$litType$: e,
	strings: t,
	values: n
}))(1), P = Symbol.for("lit-noChange"), F = Symbol.for("lit-nothing"), os = /* @__PURE__ */ new WeakMap(), I = O.createTreeWalker(O, 129);
function ss(e, t) {
	if (!lo(e) || !e.hasOwnProperty("raw")) throw Error("invalid template strings array");
	return ao === void 0 ? t : ao.createHTML(t);
}
var cs = (e, t) => {
	let n = e.length - 1, r = [], i, a = t === 2 ? "<svg>" : t === 3 ? "<math>" : "", o = j;
	for (let t = 0; t < n; t++) {
		let n = e[t], s, c, l = -1, u = 0;
		for (; u < n.length && (o.lastIndex = u, (c = o.exec(n)) !== null);) u = o.lastIndex, o === j ? c[1] === "!--" ? o = ts : c[1] === void 0 ? c[2] === void 0 ? c[3] !== void 0 && (o = M) : (as.test(c[2]) && (i = RegExp("</" + c[2], "g")), o = M) : o = ns : o === M ? c[0] === ">" ? (o = i ?? j, l = -1) : c[1] === void 0 ? l = -2 : (l = o.lastIndex - c[2].length, s = c[1], o = c[3] === void 0 ? M : c[3] === "\"" ? is : rs) : o === is || o === rs ? o = M : o === ts || o === ns ? o = j : (o = M, i = void 0);
		let d = o === M && e[t + 1].startsWith("/>") ? " " : "";
		a += o === j ? n + co : l >= 0 ? (r.push(s), n.slice(0, l) + oo + n.slice(l) + D + d) : n + D + (l === -2 ? t : d);
	}
	return [ss(e, a + (e[n] || "<?>") + (t === 2 ? "</svg>" : t === 3 ? "</math>" : "")), r];
}, ls = class e {
	constructor({ strings: t, _$litType$: n }, r) {
		let i;
		this.parts = [];
		let a = 0, o = 0, s = t.length - 1, c = this.parts, [l, u] = cs(t, n);
		if (this.el = e.createElement(l, r), I.currentNode = this.el.content, n === 2 || n === 3) {
			let e = this.el.content.firstChild;
			e.replaceWith(...e.childNodes);
		}
		for (; (i = I.nextNode()) !== null && c.length < s;) {
			if (i.nodeType === 1) {
				if (i.hasAttributes()) for (let e of i.getAttributeNames()) if (e.endsWith(oo)) {
					let t = u[o++], n = i.getAttribute(e).split(D), r = /([.?@])?(.*)/.exec(t);
					c.push({
						type: 1,
						index: a,
						name: r[2],
						strings: n,
						ctor: r[1] === "." ? ec : r[1] === "?" ? tc : r[1] === "@" ? nc : R
					}), i.removeAttribute(e);
				} else e.startsWith(D) && (c.push({
					type: 6,
					index: a
				}), i.removeAttribute(e));
				if (as.test(i.tagName)) {
					let e = i.textContent.split(D), t = e.length - 1;
					if (t > 0) {
						i.textContent = io ? io.emptyScript : "";
						for (let n = 0; n < t; n++) i.append(e[n], k()), I.nextNode(), c.push({
							type: 2,
							index: ++a
						});
						i.append(e[t], k());
					}
				}
			} else if (i.nodeType === 8) {
				if (i.data === so) c.push({
					type: 2,
					index: a
				});
				else {
					let e = -1;
					for (; (e = i.data.indexOf(D, e + 1)) !== -1;) c.push({
						type: 7,
						index: a
					}), e += D.length - 1;
				}
			}
			a++;
		}
	}
	static createElement(e, t) {
		let n = O.createElement("template");
		return n.innerHTML = e, n;
	}
};
function L(e, t, n = e, r) {
	if (t === P) return t;
	let i = r === void 0 ? n._$Cl : n._$Co?.[r], a = A(t) ? void 0 : t._$litDirective$;
	return i?.constructor !== a && (i?._$AO?.(!1), a === void 0 ? i = void 0 : (i = new a(e))._$AT(e, n, r), r === void 0 ? n._$Cl = i : (n._$Co ??= [])[r] = i), i !== void 0 && (t = L(e, i._$AS(e, t.values), i, r)), t;
}
var us = class {
	constructor(e, t) {
		this._$AV = [], this._$AN = void 0, this._$AD = e, this._$AM = t;
	}
	get parentNode() {
		return this._$AM.parentNode;
	}
	get _$AU() {
		return this._$AM._$AU;
	}
	u(e) {
		let { el: { content: t }, parts: n } = this._$AD, r = (e?.creationScope ?? O).importNode(t, !0);
		I.currentNode = r;
		let i = I.nextNode(), a = 0, o = 0, s = n[0];
		for (; s !== void 0;) {
			if (a === s.index) {
				let t;
				s.type === 2 ? t = new ds(i, i.nextSibling, this, e) : s.type === 1 ? t = new s.ctor(i, s.name, s.strings, this, e) : s.type === 6 && (t = new rc(i, this, e)), this._$AV.push(t), s = n[++o];
			}
			a !== s?.index && (i = I.nextNode(), a++);
		}
		return I.currentNode = O, r;
	}
	p(e) {
		let t = 0;
		for (let n of this._$AV) n !== void 0 && (n.strings === void 0 ? n._$AI(e[t]) : (n._$AI(e, n, t), t += n.strings.length - 2)), t++;
	}
}, ds = class e {
	get _$AU() {
		return this._$AM?._$AU ?? this._$Cv;
	}
	constructor(e, t, n, r) {
		this.type = 2, this._$AH = F, this._$AN = void 0, this._$AA = e, this._$AB = t, this._$AM = n, this.options = r, this._$Cv = r?.isConnected ?? !0;
	}
	get parentNode() {
		let e = this._$AA.parentNode, t = this._$AM;
		return t !== void 0 && e?.nodeType === 11 && (e = t.parentNode), e;
	}
	get startNode() {
		return this._$AA;
	}
	get endNode() {
		return this._$AB;
	}
	_$AI(e, t = this) {
		e = L(this, e, t), A(e) ? e === F || e == null || e === "" ? (this._$AH !== F && this._$AR(), this._$AH = F) : e !== this._$AH && e !== P && this._(e) : e._$litType$ === void 0 ? e.nodeType === void 0 ? uo(e) ? this.k(e) : this._(e) : this.T(e) : this.$(e);
	}
	O(e) {
		return this._$AA.parentNode.insertBefore(e, this._$AB);
	}
	T(e) {
		this._$AH !== e && (this._$AR(), this._$AH = this.O(e));
	}
	_(e) {
		this._$AH !== F && A(this._$AH) ? this._$AA.nextSibling.data = e : this.T(O.createTextNode(e)), this._$AH = e;
	}
	$(e) {
		let { values: t, _$litType$: n } = e, r = typeof n == "number" ? this._$AC(e) : (n.el === void 0 && (n.el = ls.createElement(ss(n.h, n.h[0]), this.options)), n);
		if (this._$AH?._$AD === r) this._$AH.p(t);
		else {
			let e = new us(r, this), n = e.u(this.options);
			e.p(t), this.T(n), this._$AH = e;
		}
	}
	_$AC(e) {
		let t = os.get(e.strings);
		return t === void 0 && os.set(e.strings, t = new ls(e)), t;
	}
	k(t) {
		lo(this._$AH) || (this._$AH = [], this._$AR());
		let n = this._$AH, r, i = 0;
		for (let a of t) i === n.length ? n.push(r = new e(this.O(k()), this.O(k()), this, this.options)) : r = n[i], r._$AI(a), i++;
		i < n.length && (this._$AR(r && r._$AB.nextSibling, i), n.length = i);
	}
	_$AR(e = this._$AA.nextSibling, t) {
		for (this._$AP?.(!1, !0, t); e !== this._$AB;) {
			let t = ro(e).nextSibling;
			ro(e).remove(), e = t;
		}
	}
	setConnected(e) {
		this._$AM === void 0 && (this._$Cv = e, this._$AP?.(e));
	}
}, R = class {
	get tagName() {
		return this.element.tagName;
	}
	get _$AU() {
		return this._$AM._$AU;
	}
	constructor(e, t, n, r, i) {
		this.type = 1, this._$AH = F, this._$AN = void 0, this.element = e, this.name = t, this._$AM = r, this.options = i, n.length > 2 || n[0] !== "" || n[1] !== "" ? (this._$AH = Array(n.length - 1).fill(/* @__PURE__ */ new String()), this.strings = n) : this._$AH = F;
	}
	_$AI(e, t = this, n, r) {
		let i = this.strings, a = !1;
		if (i === void 0) e = L(this, e, t, 0), (a = !A(e) || e !== this._$AH && e !== P) && (this._$AH = e);
		else {
			let r = e, o, s;
			for (e = i[0], o = 0; o < i.length - 1; o++) (s = L(this, r[n + o], t, o)) === P && (s = this._$AH[o]), a ||= !A(s) || s !== this._$AH[o], s === F ? e = F : e !== F && (e += (s ?? "") + i[o + 1]), this._$AH[o] = s;
		}
		a && !r && this.j(e);
	}
	j(e) {
		e === F ? this.element.removeAttribute(this.name) : this.element.setAttribute(this.name, e ?? "");
	}
}, ec = class extends R {
	constructor() {
		super(...arguments), this.type = 3;
	}
	j(e) {
		this.element[this.name] = e === F ? void 0 : e;
	}
}, tc = class extends R {
	constructor() {
		super(...arguments), this.type = 4;
	}
	j(e) {
		this.element.toggleAttribute(this.name, !!e && e !== F);
	}
}, nc = class extends R {
	constructor(e, t, n, r, i) {
		super(e, t, n, r, i), this.type = 5;
	}
	_$AI(e, t = this) {
		if ((e = L(this, e, t, 0) ?? F) === P) return;
		let n = this._$AH, r = e === F && n !== F || e.capture !== n.capture || e.once !== n.once || e.passive !== n.passive, i = e !== F && (n === F || r);
		r && this.element.removeEventListener(this.name, this, n), i && this.element.addEventListener(this.name, this, e), this._$AH = e;
	}
	handleEvent(e) {
		typeof this._$AH == "function" ? this._$AH.call(this.options?.host ?? this.element, e) : this._$AH.handleEvent(e);
	}
}, rc = class {
	constructor(e, t, n) {
		this.element = e, this.type = 6, this._$AN = void 0, this._$AM = t, this.options = n;
	}
	get _$AU() {
		return this._$AM._$AU;
	}
	_$AI(e) {
		L(this, e);
	}
}, ic = {
	M: oo,
	P: D,
	A: so,
	C: 1,
	L: cs,
	R: us,
	D: uo,
	V: L,
	I: ds,
	H: R,
	N: tc,
	U: nc,
	B: ec,
	F: rc
};
(0, no.litHtmlPolyfillSupport)?.(ls, ds), (no.litHtmlVersions ??= []).push("3.3.3");
var ac = (e, t, n) => {
	let r = n?.renderBefore ?? t, i = r._$litPart$;
	if (i === void 0) {
		let e = n?.renderBefore ?? null;
		r._$litPart$ = i = new ds(t.insertBefore(k(), e), e, void 0, n ?? {});
	}
	return i._$AI(e), i;
}, 
// ../../node_modules/lit-element/lit-element.js
oc = globalThis, z = class extends E {
	constructor() {
		super(...arguments), this.renderOptions = { host: this }, this._$Do = void 0;
	}
	createRenderRoot() {
		let e = super.createRenderRoot();
		return this.renderOptions.renderBefore ??= e.firstChild, e;
	}
	update(e) {
		let t = this.render();
		this.hasUpdated || (this.renderOptions.isConnected = this.isConnected), super.update(e), this._$Do = ac(t, this.renderRoot, this.renderOptions);
	}
	connectedCallback() {
		super.connectedCallback(), this._$Do?.setConnected(!0);
	}
	disconnectedCallback() {
		super.disconnectedCallback(), this._$Do?.setConnected(!1);
	}
	render() {
		return P;
	}
};
z._$litElement$ = !0, z.finalized = !0, oc.litElementHydrateSupport?.({ LitElement: z }), (0, oc.litElementPolyfillSupport)?.({ LitElement: z }), (oc.litElementVersions ??= []).push("4.2.2");
// ../../node_modules/lit-html/static.js
var sc = Symbol.for(""), cc = (e) => {
	if (e?.r === sc) return e?._$litStatic$;
}, lc = (e) => ({
	_$litStatic$: e,
	r: sc
}), uc = /* @__PURE__ */ new Map(), B = ((e) => (t, ...n) => {
	let r = n.length, i, a, o = [], s = [], c, l = 0, u = !1;
	for (; l < r;) {
		for (c = t[l]; l < r && (a = n[l], (i = cc(a)) !== void 0);) c += i + t[++l], u = !0;
		l !== r && s.push(a), o.push(c), l++;
	}
	if (l === r && o.push(t[r]), u) {
		let e = o.join("$$lit$$");
		(t = uc.get(e)) === void 0 && (o.raw = o, uc.set(e, t = o)), n = s;
	}
	return e(t, ...n);
})(N), 
// ../../node_modules/@lit/reactive-element/decorators/property.js
dc = {
	attribute: !0,
	type: String,
	converter: da,
	reflect: !1,
	hasChanged: eo
}, el = (e = dc, t, n) => {
	let { kind: r, metadata: i } = n, a = globalThis.litPropertyMetadata.get(i);
	if (a === void 0 && globalThis.litPropertyMetadata.set(i, a = /* @__PURE__ */ new Map()), r === "setter" && ((e = Object.create(e)).wrapped = !0), a.set(n.name, e), r === "accessor") {
		let { name: r } = n;
		return {
			set(n) {
				let i = t.get.call(this);
				t.set.call(this, n), this.requestUpdate(r, i, e, !0, n);
			},
			init(t) {
				return t !== void 0 && this.C(r, void 0, e, t), t;
			}
		};
	}
	if (r === "setter") {
		let { name: r } = n;
		return function(n) {
			let i = this[r];
			t.call(this, n), this.requestUpdate(r, i, e, !0, n);
		};
	}
	throw Error("Unsupported decorator location: " + r);
};
function V(e) {
	return (t, n) => typeof n == "object" ? el(e, t, n) : ((e, t, n) => {
		let r = t.hasOwnProperty(n);
		return t.constructor.createProperty(n, e), r ? Object.getOwnPropertyDescriptor(t, n) : void 0;
	})(e, t, n);
}
// ../../node_modules/@lit/reactive-element/decorators/state.js
function tl(e) {
	return V({
		...e,
		state: !0,
		attribute: !1
	});
}
// src/registry.ts
var nl = /^[a-z][a-z0-9]*(-[a-z0-9]+)+$/;
function H(e) {
	if (!nl.test(e)) throw Error(`[Formie WC] Invalid custom element tag "${e}". Use lowercase hyphenated names (e.g. my-text-field).`);
}
var rl = class e {
	constructor() {
		this.fieldControls = {}, this.fieldTag = null, this.regions = {};
	}
	registerFieldControl(e, t) {
		return H(t), this.fieldControls[e] = t, this;
	}
	registerField(e) {
		return H(e), this.fieldTag = e, this;
	}
	registerRegion(e, t) {
		return H(t), this.regions[e] = t, this;
	}
	clone() {
		let t = new e();
		return t.fieldControls = { ...this.fieldControls }, t.fieldTag = this.fieldTag, t.regions = { ...this.regions }, t;
	}
}, il = new rl();
function al() {
	return il;
}
function ol() {
	return new rl();
}
// ../../node_modules/lit-html/directive-helpers.js
var { I: sl } = ic, cl = (e) => e, ll = () => document.createComment(""), U = (e, t, n) => {
	let r = e._$AA.parentNode, i = t === void 0 ? e._$AB : t._$AA;
	if (n === void 0) n = new sl(r.insertBefore(ll(), i), r.insertBefore(ll(), i), e, e.options);
	else {
		let t = n._$AB.nextSibling, a = n._$AM, o = a !== e;
		if (o) {
			let t;
			n._$AQ?.(e), n._$AM = e, n._$AP !== void 0 && (t = e._$AU) !== a._$AU && n._$AP(t);
		}
		if (t !== i || o) {
			let e = n._$AA;
			for (; e !== t;) {
				let t = cl(e).nextSibling;
				cl(r).insertBefore(e, i), e = t;
			}
		}
	}
	return n;
}, W = (e, t, n = e) => (e._$AI(t, n), e), ul = {}, dl = (e, t = ul) => e._$AH = t, eu = (e) => {
	e._$AR(), e._$AA.remove();
}, 
// ../../node_modules/lit-html/directive.js
tu = {
	ATTRIBUTE: 1,
	CHILD: 2,
	PROPERTY: 3,
	BOOLEAN_ATTRIBUTE: 4,
	EVENT: 5,
	ELEMENT: 6
}, nu = (e) => (...t) => ({
	_$litDirective$: e,
	values: t
}), ru = class {
	constructor(e) {}
	get _$AU() {
		return this._$AM._$AU;
	}
	_$AT(e, t, n) {
		this._$Ct = e, this._$AM = t, this._$Ci = n;
	}
	_$AS(e, t) {
		return this.update(e, t);
	}
	update(e, t) {
		return this.render(...t);
	}
}, 
// ../../node_modules/lit-html/async-directive.js
iu = (e, t) => {
	let n = e._$AN;
	if (n === void 0) return !1;
	for (let e of n) e._$AO?.(t, !1), iu(e, t);
	return !0;
}, au = (e) => {
	let t, n;
	do {
		if ((t = e._$AM) === void 0) break;
		(n = t._$AN).delete(e), e = t;
	} while (n?.size === 0);
}, ou = (e) => {
	for (let t; t = e._$AM; e = t) {
		let n = t._$AN;
		if (n === void 0) t._$AN = n = /* @__PURE__ */ new Set();
		else if (n.has(e)) break;
		n.add(e), lu(t);
	}
};
function su(e) {
	this._$AN === void 0 ? this._$AM = e : (au(this), this._$AM = e, ou(this));
}
function cu(e, t = !1, n = 0) {
	let r = this._$AH, i = this._$AN;
	if (i !== void 0 && i.size !== 0) {
		if (t) {
			if (Array.isArray(r)) for (let e = n; e < r.length; e++) iu(r[e], !1), au(r[e]);
			else r != null && (iu(r, !1), au(r));
		} else iu(this, e);
	}
}
var lu = (e) => {
	e.type == tu.CHILD && (e._$AP ??= cu, e._$AQ ??= su);
}, uu = class extends ru {
	constructor() {
		super(...arguments), this._$AN = void 0;
	}
	_$AT(e, t, n) {
		super._$AT(e, t, n), ou(this), this.isConnected = e._$AU;
	}
	_$AO(e, t = !0) {
		e !== this.isConnected && (this.isConnected = e, e ? this.reconnected?.() : this.disconnected?.()), t && (iu(this, e), au(this));
	}
	setValue(e) {
		if (this._$Ct.strings === void 0) this._$Ct._$AI(e, this);
		else {
			let t = [...this._$Ct._$AH];
			t[this._$Ci] = e, this._$Ct._$AI(t, this, 0);
		}
	}
	disconnected() {}
	reconnected() {}
}, 
// ../../node_modules/lit-html/directives/ref.js
du = /* @__PURE__ */ new WeakMap(), ed = nu(class extends uu {
	render(e) {
		return F;
	}
	update(e, [t]) {
		let n = t !== this.G;
		return n && this.rt(void 0), (n || this.lt !== this.ct) && (this.G = t, this.ht = e.options?.host, this.rt(this.ct = e.element)), F;
	}
	rt(e) {
		if (this.G !== void 0) {
			if (this.isConnected || (e = void 0), typeof this.G == "function") {
				let t = this.ht ?? globalThis, n = du.get(t);
				n === void 0 && (n = /* @__PURE__ */ new WeakMap(), du.set(t, n)), n.get(this.G) !== void 0 && this.G.call(this.ht, void 0), n.set(this.G, e), e !== void 0 && this.G.call(this.ht, e);
			} else this.G.value = e;
		}
	}
	get lt() {
		return typeof this.G == "function" ? du.get(this.ht ?? globalThis)?.get(this.G) : this.G?.value;
	}
	disconnected() {
		this.lt === this.ct && this.rt(void 0);
	}
	reconnected() {
		this.rt(this.ct);
	}
}), 
// ../../node_modules/lit-html/directives/repeat.js
td = (e, t, n) => {
	let r = /* @__PURE__ */ new Map();
	for (let i = t; i <= n; i++) r.set(e[i], i);
	return r;
}, nd = nu(class extends ru {
	constructor(e) {
		if (super(e), e.type !== tu.CHILD) throw Error("repeat() can only be used in text expressions");
	}
	dt(e, t, n) {
		let r;
		n === void 0 ? n = t : t !== void 0 && (r = t);
		let i = [], a = [], o = 0;
		for (let t of e) i[o] = r ? r(t, o) : o, a[o] = n(t, o), o++;
		return {
			values: a,
			keys: i
		};
	}
	render(e, t, n) {
		return this.dt(e, t, n).values;
	}
	update(e, [t, n, r]) {
		let i = e._$AH, { values: a, keys: o } = this.dt(t, n, r);
		if (!Array.isArray(i)) return this.ut = o, a;
		let s = this.ut ??= [], c = [], l, u, d = 0, f = i.length - 1, p = 0, m = a.length - 1;
		for (; d <= f && p <= m;) if (i[d] === null) d++;
		else if (i[f] === null) f--;
		else if (s[d] === o[p]) c[p] = W(i[d], a[p]), d++, p++;
		else if (s[f] === o[m]) c[m] = W(i[f], a[m]), f--, m--;
		else if (s[d] === o[m]) c[m] = W(i[d], a[m]), U(e, c[m + 1], i[d]), d++, m--;
		else if (s[f] === o[p]) c[p] = W(i[f], a[p]), U(e, i[d], i[f]), f--, p++;
		else if (l === void 0 && (l = td(o, p, m), u = td(s, d, f)), l.has(s[d])) {
			if (l.has(s[f])) {
				let t = u.get(o[p]), n = t === void 0 ? null : i[t];
				if (n === null) {
					let t = U(e, i[d]);
					W(t, a[p]), c[p] = t;
				} else c[p] = W(n, a[p]), U(e, i[d], n), i[t] = null;
				p++;
			} else eu(i[f]), f--;
		} else eu(i[d]), d++;
		for (; p <= m;) {
			let t = U(e, c[m + 1]);
			W(t, a[p]), c[p++] = t;
		}
		for (; d <= f;) {
			let e = i[d++];
			e !== null && eu(e);
		}
		return this.ut = o, dl(e, c), P;
	}
}), 
// ../../node_modules/lit-html/directives/unsafe-html.js
rd = class extends ru {
	constructor(e) {
		if (super(e), this.it = F, e.type !== tu.CHILD) throw Error(this.constructor.directiveName + "() can only be used in child bindings");
	}
	render(e) {
		if (e === F || e == null) return this._t = void 0, this.it = e;
		if (e === P) return e;
		if (typeof e != "string") throw Error(this.constructor.directiveName + "() called with a non-string value");
		if (e === this.it) return this._t;
		this.it = e;
		let t = [e];
		return t.raw = t, this._t = {
			_$litType$: this.constructor.resultType,
			strings: t,
			values: []
		};
	}
};
rd.directiveName = "unsafeHTML", rd.resultType = 1;
var G = nu(rd);
// src/field-utils.ts
function id(e) {
	return !!e && typeof e == "object" && "id" in e && "handle" in e && "type" in e;
}
function ad(e) {
	return ar(e);
}
// src/types.ts
var K = "formie-control-value-change";
// src/render-view.ts
function od(e) {
	return H(e), lc(e);
}
function sd(e, t, n, r, i, a, o = "default") {
	if (o === "compositePart") return function(e, t, n, r, i) {
		let { layout: a, children: o } = ud(e, e.label && !ct(e) ? N`<label class="starter-component-subfield-label" style=${cd(e)} id=${n.label} for=${ld(e, n)}>${e.label}</label>` : F, F, N`<div class="starter-component-injected-control grid gap-2 text-slate-900">${i}</div>`, dd(t, n, r));
		return N`
        <div class="starter-component-subfield" data-formie-field-type=${e.type} data-formie-field-uid=${e.uid} data-formie-field-handle=${e.handle} data-formie-field-required=${e.required ? "true" : F} data-formie-label-position=${a.label} data-formie-instructions-position=${a.instructions} data-formie-error-position=${a.errors}>${o}</div>
    `;
	}(t, n, r, i, a);
	let s = e.registry.fieldTag;
	if (!s) return function(e, t, n, r, i) {
		let { layout: a, children: o } = ud(e, e.label && !ct(e) ? N`<label class="starter-component-label" style=${cd(e)} id=${n.label} for=${ld(e, n)}>${e.label}</label>` : F, e.instructions ? N`<div class="starter-component-help" id=${n.instructions}>${G(e.instructions)}</div>` : F, N`<div class="starter-component-injected-control grid gap-2 text-slate-900">${i}</div>`, dd(t, n, r));
		return N`
        <div class="starter-component-card" data-formie-field-type=${e.type} data-formie-field-uid=${e.uid} data-formie-field-handle=${e.handle} data-formie-field-required=${e.required ? "true" : F} data-formie-label-position=${a.label} data-formie-instructions-position=${a.instructions} data-formie-error-position=${a.errors}>${o}</div>
    `;
	}(t, n, r, i, a);
	let c = od(s);
	return B`<${c} .field=${t} .errors=${n} .errorId=${r.errors} .inputId=${r.input} .labelId=${r.label} .instructionsId=${r.instructions} .errorAriaLive=${i}>${a}</${c}>`;
}
function cd(e) {
	return lt(e) ? o : F;
}
function ld(e, t) {
	return S(e, ad(e)) === "control" ? t.input : F;
}
function ud(e, t, n, r, i) {
	let a = de(e), o = [
		a.instructions === "above" ? n : F,
		a.errors === "above" ? i : F,
		r,
		a.instructions === "below" ? n : F,
		a.errors === "below" ? i : F
	], s = a.label === "left" || a.label === "right" ? N`<div class="starter-component-field-content">${o}</div>` : N`${o}`;
	return {
		layout: a,
		children: a.label === "below" || a.label === "right" ? N`${s}${t}` : N`${t}${s}`
	};
}
function dd(e, t, n) {
	return N`<ul id=${t.errors} data-formie-field-errors aria-live=${n === "off" ? F : n} aria-atomic=${n === "off" ? F : "true"} style=${e.length === 0 ? "position: absolute" : F} class="grid gap-1 text-sm text-red-600">
        ${e.map((e) => N`<li>${e}</li>`)}
    </ul>`;
}
function ef(e, t) {
	return t.labelledByWrapper && e.instructions ? t.ids.instructions : null;
}
function q(e, t) {
	return an(ef(e, t), t.errors.length > 0 && t.ids.errors) ?? F;
}
function J(e, t) {
	return t.labelledByWrapper ? F : e.label || e.handle;
}
function tf(e) {
	return typeof e.input.autocomplete == "string" ? e.input.autocomplete : F;
}
function nf(e) {
	let t = c(e);
	return ed((e) => {
		t && e && e.setAttribute(t, "true");
	});
}
function rf(e, t, n, r, i, a = ad(e)) {
	let o = e.input, s = i.errors, l = i.ids.errors;
	if (a === "multi-line-text" && nn(e)) return N`
            <div class="starter-component-rich-text" @input=${(e) => {
		e.target instanceof HTMLTextAreaElement && r(e.target.value);
	}}>
                <div data-formie-rich-text></div>
                <textarea
                    id=${i.ids.input}
                    data-formie-multi-line-text-input
                    style="display: none"
                    aria-label=${J(e, i)}
                    aria-required=${e.required ? "true" : F}
                    aria-invalid=${s.length > 0 ? "true" : F}
                    aria-errormessage=${s.length > 0 ? l : F}
                    aria-describedby=${q(e, i)}
                    .value=${typeof t == "string" ? t : ""}
                    ?disabled=${n}
                    placeholder=${typeof o.placeholder == "string" ? o.placeholder : ""}
                ></textarea>
            </div>
        `;
	if (a === "multi-line-text") return N`
            <textarea
            id=${i.ids.input}
            aria-label=${J(e, i)}
            aria-required=${e.required ? "true" : F}
            aria-invalid=${s.length > 0 ? "true" : F}
            aria-errormessage=${s.length > 0 ? l : F}
            aria-describedby=${q(e, i)}
            autocomplete=${tf(e)}
                class="starter-component-control"
                ${nf(e)}
                .value=${typeof t == "string" ? t : ""}
                ?disabled=${n}
                placeholder=${typeof o.placeholder == "string" ? o.placeholder : ""}
                @input=${(e) => {
		r(e.target.value);
	}}
            ></textarea>
        `;
	if (a === "dropdown" && rn(e)) return N`
            <div class="starter-component-combobox" @input=${(t) => {
		t.target instanceof HTMLSelectElement && r(sr(e, t.target));
	}}>
                <div>${G(or(e, {
		id: i.ids.input,
		"aria-required": e.required ? "true" : void 0,
		disabled: n,
		...c(e) ? { [c(e)]: !0 } : {}
	}))}</div>
            </div>
        `;
	if (a === "dropdown") {
		let a = o.multiple === !0, c = nt(e), u = (Array.isArray(t) ? t : t == null ? [] : [t]).map((e) => String(e)), d = a ? y(e) : v(e), f = u[0] ?? "", p = !a && f === "" && !d.some((e) => e.value === "");
		return N`
            <select
            ${nf(e)}
            id=${i.ids.input}
            aria-label=${J(e, i)}
            aria-required=${e.required ? "true" : F}
            aria-invalid=${s.length > 0 ? "true" : F}
            aria-errormessage=${s.length > 0 ? l : F}
            aria-describedby=${q(e, i)}
            autocomplete=${tf(e)}
                class="starter-component-control"
                ?disabled=${n}
                ?multiple=${a}
                @change=${(e) => {
			let t = e.target;
			r(a ? Array.from(t.selectedOptions).map((e) => e.value) : c ? t.value === "" ? [] : [t.value] : t.value);
		}}
            >
                ${p ? N`<option value="" disabled hidden .selected=${!0}></option>` : F}
                ${d.map((e) => N`
                        <option
                            value=${e.value}
                            ?disabled=${e.disabled}
                            .selected=${a ? u.includes(e.value) : f === e.value}
                        >
                            ${e.label}
                        </option>
                    `)}
            </select>
        `;
	}
	let u = typeof o.inputType == "string" ? o.inputType : e.type === "email" ? "email" : e.type === "phone" ? "tel" : e.type === "number" ? "number" : "text";
	return N`
        <input
            id=${i.ids.input}
            aria-label=${J(e, i)}
            aria-required=${e.required ? "true" : F}
            aria-invalid=${s.length > 0 ? "true" : F}
            aria-errormessage=${s.length > 0 ? l : F}
            aria-describedby=${q(e, i)}
            autocomplete=${tf(e)}
            class="starter-component-control"
            ${nf(e)}
            type=${u}
            data-formie-phone-input=${en(e) ? "true" : F}
            .value=${typeof t == "string" || typeof t == "number" ? String(t) : ""}
            ?disabled=${n}
            ?readonly=${rt(e)}
            placeholder=${typeof o.placeholder == "string" ? o.placeholder : ""}
            @input=${(e) => {
		r(e.target.value);
	}}
        />
    `;
}
var af = /* @__PURE__ */ new WeakMap(), of = /* @__PURE__ */ new WeakMap();
function Y(e, t) {
	return {
		labelledBy: t.labelledByWrapper ? t.ids.label : F,
		label: J(e, t),
		describedBy: an(ef(e, t)) ?? F
	};
}
function sf(e, t, n = "default") {
	var r;
	let { field: i, value: c, errors: p, errorKey: h, disabled: g, setValue: _ } = t, v = e.state.fieldStates[h]?.hidden === !0;
	if (v) return N``;
	let b = ad(i), S = x(e.state.session, h), de = S.errors, C = ue(e.state.definition), rt = e.registry.fieldControls[i.type] || e.registry.fieldControls[b] || null, lt = (t) => {
		_(t), e.host.requestUpdate();
	}, nn = rt ? function(e, t, n, r, i, a, o, s, c, l, u) {
		return N`<div
        class="starter-core-registry-host min-w-0"
        ${ed((e) => {
			(function(e, t, n, r, i, a, o, s, c, l, u) {
				if (!e || !(e instanceof HTMLElement)) return;
				let d = t.toLowerCase(), f = e.firstElementChild;
				f && f.tagName.toLowerCase() === d || (e.replaceChildren(), (f = document.createElement(t)).addEventListener(K, (e) => {
					u(e.detail);
				}), e.append(f)), f.field = n, f.value = r, f.errorKey = i, f.errors = a, f.errorId = o.errors, f.inputId = o.input, f.labelId = o.label, f.instructionsId = o.instructions, f.errorAriaLive = s, f.disabled = c, f.hidden = l;
			})(e, t, n, r, i, a, o, s, c, l, u);
		})}
    ></div>`;
	}(e, rt, i, c, h, p, S, C, g, v, lt) : function(e, t) {
		let { field: n, value: r, errorKey: i, disabled: c, setValue: p } = t, h = n.input, g = ad(n), _ = {
			errors: t.errors,
			ids: t.ids,
			labelledByWrapper: t.labelledByWrapper && !!n.label
		}, v = _.labelledByWrapper ? t.ids.label : F, b = an(ef(n, _)) ?? F;
		if (et(n)) return N`<div class="starter-component-address-autocomplete"><div>${G(s(n, {
			id: _.ids.input,
			"aria-label": _.labelledByWrapper ? void 0 : n.label || n.handle,
			"aria-required": n.required ? "true" : void 0,
			placeholder: typeof h.placeholder == "string" ? h.placeholder : void 0
		}))}</div></div>`;
		if (ot(n)) return N`
            <div class="starter-component-date-range-picker" @input=${(e) => p(oe(e.currentTarget))}>
                <div>${G(ae(n, {
			id: _.ids.input,
			"aria-label": _.labelledByWrapper ? void 0 : n.label || n.handle,
			"aria-required": n.required ? "true" : void 0,
			placeholder: typeof h.placeholder == "string" ? h.placeholder : void 0
		}))}</div>
            </div>
        `;
		if (at(n)) return N`
            <div class="starter-component-date-picker" @input=${(e) => {
			let t = e.currentTarget.querySelector("input[type=\"hidden\"]");
			t instanceof HTMLInputElement && p(ie(t.value));
		}}>
                <div><input
                    type="text"
                    id=${_.ids.input}
                    data-formie-date-datepicker-input
                    aria-label=${J(n, _)}
                    aria-required=${n.required ? "true" : F}
                    aria-describedby=${q(n, _)}
                    .value=${re(r)}
                    ?disabled=${c}
                    placeholder=${typeof h.placeholder == "string" ? h.placeholder : ""}
                /></div>
            </div>
        `;
		if (it(n)) return function(e, t, n) {
			let { field: r, value: i, errorKey: a, disabled: o, setValue: s } = t, c = m(r), u = i && typeof i == "object" ? i : {};
			if (c.length === 0) return N`<div class="text-sm text-amber-800">Composite field has no parts.</div>`;
			let d = Y(r, n);
			return N`
        <div class="starter-component-name-grid" role="group" aria-labelledby=${d.labelledBy} aria-label=${d.label} aria-describedby=${d.describedBy} @input=${(e) => {
				tt(r) && s({
					...u,
					...er(e.currentTarget, r)
				});
			}} @change=${(e) => {
				tt(r) && s({
					...u,
					...er(e.currentTarget, r)
				});
			}}>
            ${c.filter((e) => e.meta?.hidden !== !0).map((t) => {
				let n = `${a}.${t.handle}`, i = l(t, u.country, u[t.handle]), c = i.field;
				return i.loading ? on(t, String(u.country), e.instance.getBrowserRequestOptions()).then(() => e.host.requestUpdate()) : st(t) && (u[c.handle] ?? "") !== i.value && queueMicrotask(() => s({
					...u,
					[c.handle]: i.value
				})), i.hidden ? F : sf(e, {
					field: c,
					value: u[c.handle],
					errors: e.state.errors.fields[n] || [],
					errorKey: n,
					disabled: o || c.meta?.disabled === !0,
					setValue(e) {
						s({
							...u,
							[c.handle]: e
						});
					}
				}, le(r) === "container-parent" ? "default" : "compositePart");
			})}
        </div>
    `;
		}(e, t, _);
		if (tn(n)) return function(e, t, n) {
			let { field: r, value: i, errorKey: a, disabled: o, setValue: s } = t, c = ir(r), l = Array.isArray(i) ? i : [], u = r.input, d = Number(u.minRows ?? 0) || 0, f = Number(u.maxRows ?? 0) || 0, p = !o && (f <= 0 || l.length < f);
			if (c.length === 0) return N`<div class="text-sm text-amber-800">Repeater has no row layout.</div>`;
			let m = Y(r, n), h = e.state.definition;
			return N`
        <div class="grid gap-4" data-formie-repeater-container role="group" aria-labelledby=${m.labelledBy} aria-label=${m.label} aria-describedby=${m.describedBy}>
            ${l.map((t, n) => N`
                    <div class="rounded-xl border border-slate-200 p-4" data-formie-repeater-item>
                        ${c.map((r, i) => function(e, t, n, r, i, a) {
				return N`
        <div class="starter-core-row grid gap-4">
            ${t.fields.map((t) => {
					let o = `${r}.${t.handle}`;
					return sf(e, {
						field: t,
						value: n[t.handle],
						errors: e.state.errors.fields[o] || [],
						errorKey: o,
						disabled: i === !0 || e.state.fieldStates[o]?.disabled === !0,
						setValue(e) {
							a(t, e);
						}
					});
				})}
        </div>
    `;
			}(e, r, t, `${a}.${n}`, o, (e, t) => {
				let r = l.map((r, i) => i === n ? {
					...r,
					[e.handle]: t
				} : r);
				s(r);
			}))}
                        <button
                            type="button"
                            class="mt-2 rounded-lg border border-slate-200 px-3 py-1.5 text-sm font-medium text-slate-700"
                            ?disabled=${o || d > 0 && l.length <= d}
                            aria-label=${`${w(h, "removeRow")} ${n + 1}`}
                            data-formie-repeater-remove
                            @click=${() => {
				s(l.filter((e, t) => t !== n));
			}}
                        >
                            ${w(h, "remove")}
                        </button>
                    </div>
                `)}
            <button
                type="button"
                class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm"
                ?disabled=${!p}
                @click=${() => {
				s([...l, ee(r)]);
			}}
            >
                ${String(u.addRowLabel || w(h, "addRow"))}
            </button>
        </div>
    `;
		}(e, t, _);
		if (g === "table") return function(e, t, n, r, i, a) {
			let o = ei(t), s = Array.isArray(n) ? n : [], c = t.input, l = c.static === !0 || c.staticRows === !0, u = Number(c.minRows ?? 0) || 0, d = Number(c.maxRows ?? 0) || 0, f = !r && !l && (d <= 0 || s.length < d), p = e.state.definition, m = (e, t, n) => {
				i(s.map((r, i) => i === e ? {
					...r,
					[t]: n
				} : r));
			};
			return N`
        <div class="grid gap-2" role="group" aria-labelledby=${a.labelledByWrapper ? a.ids.label : F} aria-label=${J(t, a)}>
            <table>
                <thead>
                    <tr>
                        ${o.map((e) => N`<th scope="col">${e.heading}</th>`)}
                        ${l ? F : N`<td></td>`}
                    </tr>
                </thead>
                <tbody>
                    ${s.map((e, t) => N`
                        <tr>
                            ${o.map((n) => N`<td>${function(e, t, n, r) {
				if (e.type === "heading") return N`<span>${typeof t == "string" ? t : ""}</span>`;
				if (e.type === "checkbox") return N`<input type="checkbox" aria-label=${e.heading} .checked=${t === !0 || t === "1" || t === 1} ?disabled=${n} @change=${(e) => r(e.target.checked)} />`;
				if (e.type === "multiline") return N`<textarea aria-label=${e.heading} .value=${typeof t == "string" ? t : ""} ?disabled=${n} @input=${(e) => r(e.target.value)}></textarea>`;
				if (e.type === "select" || e.type === "dropdown") {
					let i = t == null ? "" : String(t);
					return N`<select aria-label=${e.heading} ?disabled=${n} @change=${(e) => r(e.target.value)}>
            ${e.options.some((e) => e.value === i) ? F : N`<option value=${i} disabled hidden .selected=${!0}></option>`}
            ${e.options.map((e) => N`<option value=${e.value} .selected=${e.value === i}>${e.label}</option>`)}
        </select>`;
				}
				return N`<input type=${{
					number: "number",
					email: "email",
					url: "url",
					date: "date",
					time: "time",
					color: "color"
				}[e.type] ?? "text"} aria-label=${e.heading} .value=${typeof t == "string" || typeof t == "number" ? String(t) : ""} ?disabled=${n} @input=${(e) => r(e.target.value)} />`;
			}(n, e[n.handle], r, (e) => m(t, n.handle, e))}</td>`)}
                            ${l ? F : N`<td>
                                <button type="button" aria-label=${`${w(p, "removeRow")} ${t + 1}`} ?disabled=${r || s.length <= u} @click=${() => i(s.filter((e, n) => n !== t))}>
                                    ${w(p, "remove")}
                                </button>
                            </td>`}
                        </tr>
                    `)}
                </tbody>
            </table>
            ${l ? F : N`<button type="button" ?disabled=${!f} @click=${() => i([...s, te(t)])}>
                ${String(c.addRowLabel || w(p, "addRow"))}
            </button>`}
        </div>
    `;
		}(e, n, r, c, p, _);
		if (g === "phone") return function(e, t, n, r, i) {
			let o = dn(t), s = rf(e, o.number, n, (e) => {
				r({
					...nr(document.getElementById(i.ids.input)?.closest(".starter-component-phone"), o),
					number: String(e ?? "")
				});
			}, i, "phone");
			return en(e) ? N`
        <div class="starter-component-phone" ${function(e) {
				return ed((t) => {
					t && (af.has(t) || t.addEventListener(a, (e) => af.get(t)?.(e)), af.set(t, e));
				});
			}((e) => {
				r(nr(e.currentTarget, o));
			})}>
            ${s}
            <input type="hidden" data-formie-phone-country-input="true" .value=${o.country ?? ""} />
        </div>
    ` : s;
		}(n, r, c, p, _);
		if (g === "survey-likert") return function(e, t, n, r, i, a) {
			let o = y(e), s = ur(e), c = s.length > 0, l = c && t && typeof t == "object" ? t : {}, u = i.ids.input, d = Y(e, i), f = i.errors.length > 0;
			return N`
        <div class="starter-component-likert" role="group" aria-labelledby=${d.labelledBy} aria-label=${d.label} aria-describedby=${d.describedBy}>
            <table>
                <thead><tr><td></td>${o.map((e, t) => N`<th id=${`${u}-col-${t}`} scope="col">${e.label}</th>`)}</tr></thead>
                <tbody>
                    ${(c ? s : [{
				label: "",
				value: ""
			}]).map((e, i) => {
				let s = c ? String(l[e.value] ?? "") : t == null ? "" : String(t), d = `${u}-row-${i}`;
				return N`<tr>
                            ${c ? N`<th id=${d} scope="row">${e.label}</th>` : N`<td></td>`}
                            ${o.map((t, o) => N`<td><input
                                type="radio"
                                name=${`${u}-${i}`}
                                value=${t.value}
                                .checked=${s === t.value}
                                ?disabled=${n || t.disabled}
                                aria-labelledby=${c ? `${u}-col-${o} ${d}` : `${u}-col-${o}`}
                                aria-invalid=${f ? "true" : F}
                                aria-errormessage=${f ? a : F}
                                @change=${() => r(c ? {
					...l,
					[e.value]: t.value
				} : t.value)}
                            /></td>`)}
                        </tr>`;
			})}
                </tbody>
            </table>
        </div>
    `;
		}(n, r, c, p, _, _.ids.errors);
		if (g === "survey-rank") return function(e, t, n, r, i, a) {
			let o = e.state.definition, s = Object.fromEntries(y(t).map((e) => [e.value, e.label])), c = dr(t, n), l = Y(t, a), u = (e, t) => i(ln(c, e, t));
			return N`
        <ol class="starter-component-rank" role="group" aria-labelledby=${l.labelledBy} aria-label=${l.label} aria-describedby=${l.describedBy} ${function(e) {
				return ed((t) => {
					t && (of.has(t) || d(t, "li", (e, n) => of.get(t)?.(e, n)), of.set(t, e));
				});
			}(u)}>
            ${nd(c, (e) => e, (e, t) => N`<li>
                <span>${s[e] ?? e}</span>
                <button type="button" ?disabled=${r || t === 0} aria-label=${`${w(o, "moveUp")}: ${s[e] ?? e}`} @click=${() => u(t, t - 1)}>${w(o, "moveUp")}</button>
                <button type="button" ?disabled=${r || t === c.length - 1} aria-label=${`${w(o, "moveDown")}: ${s[e] ?? e}`} @click=${() => u(t, t + 1)}>${w(o, "moveDown")}</button>
            </li>`)}
        </ol>
    `;
		}(e, n, r, c, p, _);
		if (g === "survey-rating") return function(e, t, n, r, i, a) {
			let s = y(e), c = t == null ? "" : String(t), l = s.findIndex((e) => e.value === c), u = typeof e.input.starColor == "string" && e.input.starColor ? `color: ${e.input.starColor}` : F, d = Y(e, i), f = i.errors.length > 0;
			return N`
        <div class="starter-component-rating" style=${u} role="radiogroup" aria-labelledby=${d.labelledBy} aria-label=${d.label} aria-describedby=${d.describedBy}>
            ${s.map((e, t) => N`<label style="position: relative; display: inline-block" data-formie-rating-filled=${t <= l ? "true" : F}>
                <input
                    type="radio"
                    name=${i.ids.input}
                    value=${e.value}
                    .checked=${c === e.value}
                    ?disabled=${n || e.disabled}
                    style="position: absolute; inset: 0; width: 100%; height: 100%; margin: 0; opacity: 0; cursor: pointer"
                    aria-invalid=${f ? "true" : F}
                    aria-errormessage=${f ? a : F}
                    @change=${() => r(e.value)}
                    @click=${() => {
				c === e.value && r(null);
			}}
                />
                <span aria-hidden="true">${t <= l ? "★" : "☆"}</span>
                <span style=${o}>${e.label}</span>
            </label>`)}
        </div>
    `;
		}(n, r, c, p, _, _.ids.errors);
		if (g === "section") return N`<hr class="starter-component-section" />`;
		let ue = ri(n);
		if (ue !== null) return N`<div class="starter-component-upload-manager" data-formie-upload-field-handle=${ce(e.state.definition, i)} @input=${(e) => p(rr(e.currentTarget))}>
            <div>${G(ue)}</div>
        </div>`;
		if (ut(n)) return function(e, t, n, r, i) {
			let a = i.errors, o = i.ids.errors, s = e.input, c = Array.isArray(t) ? t : [], l = s.multiple === !0, u = c.map((e, t) => e && typeof e == "object" && "name" in e && typeof e.name == "string" ? e.name : e && typeof e == "object" && "filename" in e && typeof e.filename == "string" ? e.filename : e && typeof e == "object" && "assetId" in e && typeof e.assetId == "number" ? `Asset #${e.assetId}` : `File ${t + 1}`);
			return N`
        <div class="grid gap-2">
            <input
                type="file"
                id=${i.ids.input}
                aria-label=${J(e, i)}
                aria-required=${e.required ? "true" : F}
                aria-invalid=${a.length > 0 ? "true" : F}
                aria-errormessage=${a.length > 0 ? o : F}
                aria-describedby=${q(e, i)}
                class="starter-component-control"
                ${nf(e)}
                ?disabled=${n}
                ?multiple=${l}
                @change=${(e) => {
				let t = e.target;
				r(Array.from(t.files || []));
			}}
            />
            ${u.length > 0 ? N`<ul class="starter-component-file-list grid gap-1 text-sm text-slate-600">
                      ${u.map((e) => N`<li>${e}</li>`)}
                  </ul>` : F}
        </div>
    `;
		}(n, r, c, p, _);
		if (g === "signature") return N`<formie-internal-signature
            aria-invalid=${t.errors.length > 0 ? "true" : F}
            aria-errormessage=${t.errors.length > 0 ? t.errorId : F}
            aria-describedby=${t.errors.length > 0 ? t.errorId : F}
            .clearLabel=${w(e.state.definition, "clear")}
            .clearAccessibleLabel=${w(e.state.definition, "clearSignature")}
            .field=${n}
            .modules=${e.state.definition.modules}
            .value=${typeof r == "string" ? r : ""}
            ?disabled=${c}
            @formie-control-value-change=${(e) => {
			p(e.detail);
		}}
        ></formie-internal-signature>`;
		if (g === "multi-line-text" || g === "dropdown") return rf(n, r, c, p, _, g);
		if (g === "radio") {
			let e = y(n), i = nt(n), a = Array.isArray(r) ? String(r[0] ?? "") : r == null ? "" : String(r);
			return N`
            <div class="flex flex-col gap-2" role="radiogroup" aria-labelledby=${v} aria-label=${J(n, _)} aria-required=${n.required ? "true" : F} aria-describedby=${b}>
                ${e.map((e) => {
				let n = e.value, r = c || e.disabled;
				return N`
                        <label class="flex items-center gap-2 text-sm text-slate-800">
                            <input
                                type="radio"
                                aria-invalid=${t.errors.length > 0 ? "true" : F}
                                aria-errormessage=${t.errors.length > 0 ? t.errorId : F}
                                aria-describedby=${t.errors.length > 0 ? t.errorId : F}
                                name=${t.ids.input}
                                value=${n}
                                .checked=${a === n}
                                ?disabled=${r}
                                @change=${() => {
					p(i ? [n] : n);
				}}
                            />
                            <span>${e.label}</span>
                        </label>
                    `;
			})}
            </div>
        `;
		}
		if (g === "checkboxes") {
			let e = y(n), i = Array.isArray(r) ? r.map((e) => String(e)) : [], a = f(n), o = a ? N`
            <label class="starter-component-checkbox-toggle flex items-center gap-2 text-sm text-slate-800">
                <input type="checkbox" .checked=${u(n, i)} ?disabled=${c} @change=${(e) => p(ni(n, i, e.target.checked))} />
                <span>${a.label}</span>
            </label>
        ` : F;
			return N`
            <div class="flex flex-col gap-2" role="group" aria-labelledby=${v} aria-label=${J(n, _)} aria-describedby=${b}>
                ${a?.position === "top" ? o : F}
                ${e.map((e) => {
				let n = e.value, r = i.includes(n), a = c || e.disabled;
				return N`
                        <label class="flex items-center gap-2 text-sm text-slate-800">
                            <input
                                type="checkbox"
                                aria-invalid=${t.errors.length > 0 ? "true" : F}
                                aria-errormessage=${t.errors.length > 0 ? t.errorId : F}
                                aria-describedby=${t.errors.length > 0 ? t.errorId : F}
                                .checked=${r}
                                ?disabled=${a}
                                @change=${() => {
					let e = r ? i.filter((e) => e !== n) : [...i, n];
					p(e);
				}}
                            />
                            <span>${e.label}</span>
                        </label>
                    `;
			})}
                ${a?.position === "bottom" ? o : F}
            </div>
        `;
		}
		if (g === "agree") {
			let e = typeof h.descriptionHtml == "string" ? h.descriptionHtml : null;
			return N`
            <div role="group" aria-labelledby=${v} aria-label=${J(n, _)} aria-describedby=${b}>
                <label class="flex items-start gap-2 text-sm text-slate-800">
                    <input
                        type="checkbox"
                        id=${t.ids.input}
                        aria-required=${n.required ? "true" : F}
                        aria-invalid=${t.errors.length > 0 ? "true" : F}
                        aria-errormessage=${t.errors.length > 0 ? t.errorId : F}
                        aria-describedby=${t.errors.length > 0 ? t.errorId : F}
                        .checked=${r === !0}
                        ?disabled=${c}
                        @change=${(e) => {
				p(e.target.checked);
			}}
                    />
                    <span>${e ? G(e) : n.label ?? ""}</span>
                </label>
            </div>
        `;
		}
		let x = se(n);
		if (x) return x.kind === "heading" ? B`<${lc(x.level)} class="starter-component-heading">${x.text}</${lc(x.level)}>` : N`<div class="starter-component-content">${G(x.html)}</div>`;
		let S = lr(n, e.state.lastSubmitResult);
		if (S !== null) return N`<div class="starter-component-summary">${G(S)}</div>`;
		let de = ne(n, _.labelledByWrapper && !ct(n) ? t.ids.label : null);
		if (de !== null) {
			let e = (e) => p(tr(e.currentTarget, n));
			return N`<div class="starter-component-custom-field" @input=${e} @change=${e}>${G(de)}</div>`;
		}
		let C = un(n);
		return C === null ? dt(g) ? rf(n, r, c, p, _, g) : N`<div class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
            Unknown field type:
            ${String(n.meta?.fieldType ?? n.type)}
        </div>` : N`<div class="starter-component-payment">${G(C)}</div>`;
	}(e, {
		...t,
		errorId: de,
		errorAriaLive: C,
		ids: S,
		labelledByWrapper: n === "compositePart" || !e.registry.fieldTag,
		setValue: lt
	}), rn = (r = ti(i, c, e.state.definition)) ? N`<div class="starter-component-limit" data-formie-limit-text="true"><span class=${r.over ? "starter-component-limit-number starter-component-limit-number-error" : "starter-component-limit-number"}>${r.count}</span> ${r.text}</div>` : F;
	return sd(e, i, p, S, C, rn === F ? nn : N`${nn}${rn}`, n);
}
function cf(e) {
	let t = e.state.definition.pages.find((t) => t.id === e.state.currentPageId && e.state.pageStates[t.id]?.hidden !== !0) || e.state.definition.pages.find((t) => e.state.pageStates[t.id]?.hidden !== !0) || e.state.definition.pages[0];
	if (!t) return N``;
	let n = e.state.errors.form, r = e.state.lastSubmitResult?.messages.error, i = e.state.lastSubmitResult?.messages.notice, a = !!r && !n.includes(r), o = !(e.state.lastSubmitResult?.completion?.behavior === "message" && e.state.lastSubmitResult.completion.hideForm), s = C(e.state.definition, e.state.currentPageId)?.position, c = N`
        ${n.length > 0 ? N`<div class="starter-core-msg starter-core-msg-error mb-4 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert" tabindex="-1" data-formie-form-message>
                  <ul class="list-inside list-disc">
                      ${n.map((e) => N`<li>${e}</li>`)}
                  </ul>
              </div>` : F}
        ${i ? N`<div class="mb-4 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status" tabindex="-1" data-formie-form-message>
                  ${G(i)}
              </div>` : F}
        ${a ? N`<div class="mb-4 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert" tabindex="-1" data-formie-form-message>${r}</div>` : F}
        ${o && s === "start" ? lf(e) : F}
        ${o ? function(e, t) {
		let n = e.registry.regions.page, r = N`
        <div class="starter-core-fields grid gap-4">
            ${t.rows.map((t) => function(e, t) {
			return N`
        <div class="starter-core-row grid gap-4">
            ${t.fields.map((t) => sf(e, {
				field: t,
				value: e.state.values[t.id],
				errors: e.state.errors.fields[t.id] || [],
				errorKey: t.id,
				disabled: e.state.fieldStates[t.id]?.disabled === !0,
				setValue(n) {
					e.instance.setValue(t.id, n);
				}
			}))}
        </div>
    `;
		}(e, t))}
        </div>
        ${function(e) {
			let t = e.state.definition.pages.find((t) => t.id === e.state.currentPageId);
			if (!t) return N``;
			let n = e.registry.regions.pageActions;
			if (n) {
				let r = od(n);
				return B`<${r}
            .page=${t}
            .state=${e.state}
            .instance=${e.instance}
        ></${r}>`;
			}
			return N`
        <div class="formie-page-actions">
            ${t.actions.secondary.map((t) => N`
            <button
                type="button"
                @click=${async (n) => {
				let r = n.currentTarget.closest("form"), i = e.state.currentPageId;
				await e.instance.submit(t.type), await e.host.updateComplete, b(r, i);
			}}
            >
                ${t.label}
            </button>
        `)}
            <button type="submit" ?disabled=${!p(e.state)}>${t.actions.primary.label}</button>
        </div>
    `;
		}(e)}
    `;
		if (n) {
			let i = od(n);
			return B`<${i} .page=${t} .state=${e.state}>${r}</${i}>`;
		}
		let i = cr(e.state.definition) && !!t.label, a = `formie-${e.state.session.tokens.render || e.state.session.id}-page-${t.id}-title`;
		return N`
        <section data-page-id=${t.id} class="starter-core-page space-y-4" tabindex="-1" aria-labelledby=${i ? a : F} aria-label=${!i && e.state.definition.pages.length > 1 && t.label ? t.label : F}>
            ${i ? N`<h3 id=${a} class="starter-core-page-title">${t.label}</h3>` : F}
            ${r}
        </section>
    `;
	}(e, t) : F}
        ${o && s === "end" ? lf(e) : F}
    `, l = e.state.session.tokens.render ?? "";
	return N`
        <form
            class=${e.formClass || "starter-component-form starter-core-preview text-slate-900"}
            data-formie-definition=${e.state.definition.handle}
            data-formie-render-id=${l}
            @submit=${async (t) => {
		t.preventDefault();
		let n = t.currentTarget, r = e.state.currentPageId;
		await e.instance.submit(), await e.host.updateComplete, b(n, r);
	}}
        >
            ${c}
        </form>
    `;
}
function lf(e) {
	let t = C(e.state.definition, e.state.currentPageId);
	if (!t) return N``;
	let n = N`<span class="starter-core-progress-value text-xs font-semibold" aria-hidden="true">${t.percent}%</span>`, r = ![
		"left",
		"right",
		"hidden"
	].includes(t.valuePosition), i = t.percent <= 0 ? "start" : t.percent >= 100 ? "end" : "middle";
	return N`
        <div class="starter-core-progress mb-4 flex items-center gap-2" data-formie-progress-position=${t.position} data-formie-progress-value-position=${t.valuePosition} data-formie-progress-state=${i}>
            ${t.valuePosition === "left" ? n : F}
            <div class="starter-core-progress-track h-4 flex-1 overflow-hidden rounded-full bg-slate-200" role="progressbar" aria-label=${w(e.state.definition, "progress")} aria-valuenow=${t.percent} aria-valuemin="0" aria-valuemax="100">
                <div class="starter-core-progress-bar flex h-full items-center justify-center rounded-full bg-slate-900 text-white" style=${`width: ${t.percent}%`}>${r ? n : F}</div>
            </div>
            ${t.valuePosition === "right" ? n : F}
        </div>
    `;
}
function uf(e = "Loading form…") {
	return N`<div class="mt-3 text-sm text-slate-500">${e}</div>`;
}
function df(e) {
	return N`<div class="mb-4 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">${e}</div>`;
}
// \0@oxc-project+runtime@0.164.0/helpers/esm/decorate.js
function X(e, t, n, r) {
	var i = arguments.length, a = i < 3 ? t : r === null ? r = Object.getOwnPropertyDescriptor(t, n) : r, o;
	if (typeof Reflect == "object" && typeof Reflect.decorate == "function") a = Reflect.decorate(e, t, n, r);
	else for (var s = e.length - 1; s >= 0; s--) (o = e[s]) && (a = (i < 3 ? o(a) : i > 3 ? o(t, n, a) : o(t, n)) || a);
	return i > 3 && a && Object.defineProperty(t, n, a), a;
}
// src/formie-client-form.ts
function ep(e) {
	return H(e), lc(e);
}
var Z = class extends z {
	constructor(...e) {
		super(...e), this.endpoint = "", this.profile = "same-origin-browser", this.formHandle = "", this.transport = "rest", this.fetchCredentials = "same-origin", this.query = {}, this.formClass = "", this.loadingMessage = "Loading form…", this.loadError = null, this.booting = !1, this.snapshot = null, this.instance = null, this.unsubscribers = [], this.loadGeneration = 0;
	}
	createRenderRoot() {
		return this;
	}
	disconnectedCallback() {
		super.disconnectedCallback(), this.teardown();
	}
	connectedCallback() {
		super.connectedCallback(), this.bootstrap(!1);
	}
	willUpdate(e) {
		super.willUpdate(e), this.hasUpdated && [
			"endpoint",
			"formHandle",
			"siteId",
			"transport",
			"profile",
			"fetchCredentials",
			"query"
		].some((t) => e.has(t)) && this.bootstrap(!0);
	}
	getFormieInstance() {
		return this.instance;
	}
	async reload() {
		await this.bootstrap(!0);
	}
	get resolvedRegistry() {
		return this.registry ?? al();
	}
	teardown() {
		this.moduleHost?.destroy(), this.moduleHost = void 0;
		for (let e of this.unsubscribers) e();
		this.unsubscribers = [], this.instance?.destroy(), this.instance = null, this.snapshot = null;
	}
	async bootstrap(e) {
		let t = ++this.loadGeneration, n = this.formHandle.trim(), r = this.endpoint.trim();
		if (!n) {
			this.teardown(), this.booting = !1, this.loadError = "Set `form-handle` on <formie-client-form>.";
			return;
		}
		if (e) this.teardown();
		else if (this.instance) return;
		this.booting = !0, this.loadError = null;
		let a = this.fetchCredentials, o = this.siteId;
		try {
			let e = {
				endpoint: r,
				profile: this.profile,
				formHandle: n,
				...o === void 0 ? {} : { siteId: o },
				credentials: a,
				query: this.query
			}, s = this.transport === "graphql" ? await cn(e) : await sn(e);
			if (t !== this.loadGeneration) return;
			let c = this.transport === "graphql" ? g(e) : _(e), l = h({
				envelope: s,
				transport: c
			});
			this.instance = l;
			for (let e of i) {
				let t = l.on(e, (t) => {
					this.dispatchEvent(new CustomEvent(e, {
						detail: t,
						bubbles: !0,
						composed: !0
					}));
				});
				this.unsubscribers.push(t);
			}
			this.unsubscribers.push(l.subscribe((e) => {
				this.snapshot = e, this.requestUpdate();
			})), this.booting = !1, l.setBrowserModuleGuard(() => {
				throw Error("Form features are still loading.");
			}), await this.updateComplete;
			let u = await ua(this, l);
			t === this.loadGeneration ? this.moduleHost = u : await u.destroy();
		} catch (e) {
			if (t !== this.loadGeneration) return;
			this.teardown(), this.booting = !1, this.loadError = e instanceof Error ? e.message : "Unable to load the form.";
		}
	}
	render() {
		let e = this.resolvedRegistry;
		if (this.loadError) {
			let t = e.regions.errorSummary;
			if (t) {
				let e = ep(t);
				return B`<${e} .errors=${[this.loadError]} .kind=${"load"}></${e}>`;
			}
			return df(this.loadError);
		}
		if (this.booting || !this.snapshot || !this.instance) {
			let t = e.regions.loading;
			if (t) {
				let e = ep(t);
				return B`<${e} .message=${this.loadingMessage}></${e}>`;
			}
			return uf(this.loadingMessage);
		}
		return cf({
			registry: e,
			state: this.snapshot,
			instance: this.instance,
			host: this,
			formClass: this.formClass || ""
		});
	}
};
X([V({ type: String })], Z.prototype, "endpoint", void 0), X([V({
	type: String,
	attribute: "request-profile"
})], Z.prototype, "profile", void 0), X([V({
	type: String,
	attribute: "form-handle"
})], Z.prototype, "formHandle", void 0), X([V({
	type: Number,
	attribute: "site-id",
	converter: { fromAttribute(e) {
		if (e == null || e === "") return;
		let t = Number(e);
		return Number.isFinite(t) ? t : void 0;
	} }
})], Z.prototype, "siteId", void 0), X([V({
	attribute: "transport",
	converter: { fromAttribute(e) {
		return (e ?? "rest").toLowerCase() === "graphql" ? "graphql" : "rest";
	} }
})], Z.prototype, "transport", void 0), X([V({
	attribute: "fetch-credentials",
	converter: { fromAttribute(e) {
		return e === "omit" || e === "same-origin" || e === "include" ? e : "same-origin";
	} }
})], Z.prototype, "fetchCredentials", void 0), X([V({ attribute: !1 })], Z.prototype, "query", void 0), X([V({
	type: String,
	attribute: "form-class"
})], Z.prototype, "formClass", void 0), X([V({
	type: String,
	attribute: "loading-message"
})], Z.prototype, "loadingMessage", void 0), X([V({ attribute: !1 })], Z.prototype, "registry", void 0), X([tl()], Z.prototype, "loadError", void 0), X([tl()], Z.prototype, "booting", void 0), X([tl()], Z.prototype, "snapshot", void 0);
// src/form-element.ts
function tp(e) {
	if (e == null || e === "") return !1;
	let t = e.toLowerCase();
	return t === "true" || t === "1";
}
function Q(e, t, n) {
	typeof n == "string" && n.length > 0 ? e.setAttribute(t, n) : e.removeAttribute(t);
}
function np(e, t, n) {
	n === !0 ? e.setAttribute(t, "true") : e.removeAttribute(t);
}
var rp = class extends HTMLElement {
	static get observedAttributes() {
		return [
			"mode",
			"transport",
			"request-profile",
			"theme",
			"form-handle",
			"endpoint",
			"refresh-tokens",
			"static-cache",
			"locale",
			"site-id",
			"auto-visible",
			"base-url"
		];
	}
	constructor() {
		super(), this.mountedInstance = null, this.optionState = {}, this.mountScheduled = null, this.eventUnsubs = [];
	}
	ensureInitialized() {
		this.mountRoot ||= (this.client = ca(), document.createElement("div"));
	}
	connectedCallback() {
		this.ensureInitialized(), this.style.display = "block", this.contains(this.mountRoot) || this.append(this.mountRoot), this.scheduleMount();
	}
	disconnectedCallback() {
		this.unmount();
	}
	attributeChangedCallback(e, t, n) {
		t === n || !this.isConnected || e === "refresh-tokens" && this.optionState.refreshTokens !== void 0 || e === "static-cache" && this.optionState.staticCache !== void 0 || this.scheduleMount();
	}
	get baseUrl() {
		let e = this.getAttribute("base-url");
		return this.optionState.baseUrl ?? e ?? void 0;
	}
	set baseUrl(e) {
		this.optionState.baseUrl = e, Q(this, "base-url", e), this.scheduleMount();
	}
	get transport() {
		let e = this.getAttribute("transport");
		return this.optionState.transport ?? e ?? void 0;
	}
	set transport(e) {
		this.optionState.transport = e, Q(this, "transport", e), this.scheduleMount();
	}
	get theme() {
		let e = this.getAttribute("theme");
		return this.optionState.theme ?? e ?? void 0;
	}
	set theme(e) {
		this.optionState.theme = e, Q(this, "theme", e), this.scheduleMount();
	}
	get themeConfig() {
		return this.optionState.themeConfig;
	}
	set themeConfig(e) {
		this.optionState.themeConfig = e, this.scheduleMount();
	}
	get payload() {
		return this.optionState.payload;
	}
	set payload(e) {
		this.optionState.payload = e, this.scheduleMount();
	}
	get formHandle() {
		let e = this.getAttribute("form-handle");
		return this.optionState.formHandle ?? e ?? void 0;
	}
	set formHandle(e) {
		this.optionState.formHandle = e, Q(this, "form-handle", e), this.scheduleMount();
	}
	get endpoint() {
		let e = this.getAttribute("endpoint");
		return this.optionState.endpoint ?? e ?? void 0;
	}
	set endpoint(e) {
		this.optionState.endpoint = e, Q(this, "endpoint", e), this.scheduleMount();
	}
	get staticCache() {
		return this.optionState.staticCache ?? (this.hasAttribute("static-cache") ? tp(this.getAttribute("static-cache")) : void 0);
	}
	set staticCache(e) {
		this.optionState.staticCache = e, np(this, "static-cache", e), this.scheduleMount();
	}
	get refreshTokens() {
		return this.optionState.refreshTokens ?? (this.hasAttribute("refresh-tokens") ? tp(this.getAttribute("refresh-tokens")) : void 0);
	}
	set refreshTokens(e) {
		this.optionState.refreshTokens = e, np(this, "refresh-tokens", e), this.scheduleMount();
	}
	get locale() {
		let e = this.getAttribute("locale");
		return this.optionState.locale ?? e ?? void 0;
	}
	set locale(e) {
		this.optionState.locale = e, Q(this, "locale", e), this.scheduleMount();
	}
	get siteId() {
		return this.optionState.siteId ?? (this.getAttribute("site-id") ? Number(this.getAttribute("site-id")) : void 0);
	}
	set siteId(e) {
		this.optionState.siteId = e, Q(this, "site-id", typeof e == "number" ? String(e) : void 0), this.scheduleMount();
	}
	get autoVisible() {
		return this.optionState.autoVisible ?? (this.hasAttribute("auto-visible") ? tp(this.getAttribute("auto-visible")) : void 0);
	}
	set autoVisible(e) {
		this.optionState.autoVisible = e, np(this, "auto-visible", e), this.scheduleMount();
	}
	get mode() {
		let e = this.getAttribute("mode");
		return this.optionState.mode ?? e ?? "server-rendered";
	}
	set mode(e) {
		this.optionState.mode = e, Q(this, "mode", e), this.scheduleMount();
	}
	getInstance() {
		return this.ensureInitialized(), this.mountedInstance;
	}
	async submit(e = "submit") {
		return this.ensureInitialized(), this.mountedInstance ? this.mountedInstance.submit(e) : null;
	}
	buildOptions() {
		let e = this.baseUrl || "", t = this.transport, n = t === "graphql" ? "/api" : "/actions/formie/server/forms/render", r = function(e, t) {
			if (t) return t.startsWith("http") ? t : `${e}${t}`;
		}(e, this.endpoint || n), i = this.staticCache, a = this.refreshTokens;
		return {
			profile: this.optionState.profile ?? this.getAttribute("request-profile") ?? "same-origin-browser",
			mode: this.mode,
			transport: t,
			theme: this.theme,
			themeConfig: this.themeConfig,
			formHandle: this.formHandle,
			endpoint: r,
			payload: this.payload,
			staticCache: i,
			refreshTokens: a,
			locale: this.locale,
			siteId: this.siteId,
			autoVisible: this.autoVisible ?? !1
		};
	}
	bindInstanceEvents(e) {
		this.eventUnsubs.forEach((e) => e()), this.eventUnsubs = sa.map((t) => e.on(t, (e) => {
			this.dispatchEvent(new CustomEvent(t, {
				detail: e,
				bubbles: !0,
				composed: !0
			}));
		}));
	}
	async scheduleMount() {
		return this.ensureInitialized(), this.mountScheduled ||= Promise.resolve().then(async () => {
			this.mountScheduled = null, this.isConnected && await this.mount();
		}), this.mountScheduled;
	}
	async mount() {
		await this.unmount();
		let e = await this.client.mount(this.mountRoot, this.buildOptions());
		this.mountedInstance = e, this.bindInstanceEvents(e), this.dispatchEvent(new CustomEvent("formie-mounted", {
			detail: {
				id: e.id,
				instance: e
			},
			bubbles: !0,
			composed: !0
		}));
	}
	async unmount() {
		if (this.eventUnsubs.forEach((e) => e()), this.eventUnsubs = [], !this.mountRoot || !this.mountedInstance) return;
		let e = this.mountedInstance;
		await this.client.unmount(this.mountRoot), this.mountedInstance = null, this.dispatchEvent(new CustomEvent("formie-unmounted", {
			detail: { id: e.id },
			bubbles: !0,
			composed: !0
		}));
	}
}, 
// src/signature-element.ts
$ = class extends z {
	constructor(...e) {
		super(...e), this.modules = {
			contractVersion: 2,
			surface: "client-rendered",
			entries: []
		}, this.value = "", this.disabled = !1, this.clearLabel = "Clear", this.clearAccessibleLabel = "Clear signature", this.loadError = null, this.pad = null, this.strokeListener = () => {
			this.emitValue();
		}, this.onWinResize = () => {
			let e = this.shadowRoot?.querySelector("canvas");
			e instanceof HTMLCanvasElement && this.resizeCanvas(e);
		};
	}
	static {
		this.styles = ui`
        :host {
            display: block;
        }
        .wrap {
            display: grid;
            gap: 0.5rem;
        }
        canvas {
            width: 100%;
            height: 12rem;
            border-radius: 0.75rem;
            border: 1px dashed #fda4af;
            background: linear-gradient(180deg, #fff1f2 0%, #fff 100%);
        }
        button {
            justify-self: start;
            border-radius: 0.75rem;
            border: 1px solid #cbd5e1;
            background: #fff;
            padding: 0.45rem 0.85rem;
            font-size: 0.875rem;
            font-weight: 600;
            color: #334155;
            cursor: pointer;
        }
        button:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        .err {
            font-size: 0.875rem;
            color: #b91c1c;
        }
    `;
	}
	async firstUpdated() {
		let e = this.shadowRoot?.querySelector("canvas");
		if (e && e instanceof HTMLCanvasElement) try {
			let { default: t } = await import("./signature_pad-DHOQutW7.js"), n = this.resolveDrawModuleConfig(), r = typeof n?.backgroundColor == "string" ? String(n.backgroundColor) : "#ffffff", i = typeof n?.penColor == "string" ? String(n.penColor) : "#000000", a = Number(n?.penWeight ?? 2) || 2, o = new t(e, {
				backgroundColor: r,
				penColor: i,
				minWidth: a,
				maxWidth: a
			});
			this.pad = o, o.addEventListener?.("endStroke", this.strokeListener), this.resizeCanvas(e), window.addEventListener("resize", this.onWinResize), this.applySerializedValue();
		} catch (e) {
			this.loadError = e instanceof Error ? e.message : "Signature pad failed to load.";
		}
	}
	disconnectedCallback() {
		super.disconnectedCallback(), window.removeEventListener("resize", this.onWinResize), this.pad?.removeEventListener && this.pad.removeEventListener("endStroke", this.strokeListener), this.pad = null;
	}
	resolveDrawModuleConfig() {
		let e = new Set(this.field.moduleRefs || []), t = this.modules.entries.find((t) => e.has(t.key) && t.moduleId === "formie:signature");
		return t && typeof t.config == "object" && t.config ? t.config : null;
	}
	resizeCanvas(e) {
		let t = Math.max(window.devicePixelRatio || 1, 1), n = Math.max(1, Math.floor(e.clientWidth || 480)), r = e.getContext("2d");
		e.width = n * t, e.height = 192 * t, r?.setTransform(1, 0, 0, 1, 0, 0), r?.scale(t, t), e.style.width = `${n}px`, e.style.height = "192px", this.applySerializedValue();
	}
	updated(e) {
		if (e.has("value") && this.pad && this.applySerializedValue(), e.has("disabled") && this.pad) {
			let e = this.shadowRoot?.querySelector("canvas");
			e instanceof HTMLElement && (e.style.pointerEvents = this.disabled ? "none" : "");
		}
	}
	applySerializedValue() {
		if (this.pad) {
			if (!this.value) this.pad.isEmpty() || this.pad.clear();
			else try {
				Promise.resolve(this.pad.fromDataURL(this.value)).catch(() => void 0);
			} catch {}
		}
	}
	emitValue() {
		!this.pad || this.pad.isEmpty() ? this.dispatchEvent(new CustomEvent(K, {
			detail: "",
			bubbles: !0,
			composed: !0
		})) : this.dispatchEvent(new CustomEvent(K, {
			detail: this.pad.toDataURL(),
			bubbles: !0,
			composed: !0
		}));
	}
	render() {
		return this.loadError ? N`<div class="err">${this.loadError}</div>` : N`
            <div class="wrap">
                <canvas role="img" aria-label=${this.field?.label || this.field?.handle || ""}></canvas>
                <button type="button" aria-label=${this.clearAccessibleLabel} ?disabled=${this.disabled} @click=${() => {
			this.pad?.clear(), this.dispatchEvent(new CustomEvent(K, {
				detail: "",
				bubbles: !0,
				composed: !0
			}));
		}}>${this.clearLabel}</button>
            </div>
        `;
	}
};
X([V({ attribute: !1 })], $.prototype, "field", void 0), X([V({ attribute: !1 })], $.prototype, "modules", void 0), X([V({ type: String })], $.prototype, "value", void 0), X([V({ type: Boolean })], $.prototype, "disabled", void 0), X([V({ attribute: !1 })], $.prototype, "clearLabel", void 0), X([V({ attribute: !1 })], $.prototype, "clearAccessibleLabel", void 0), X([tl()], $.prototype, "loadError", void 0);
// src/index.ts
var ip = !1;
function ap() {
	ip || (ip = !0, customElements.get("formie-form") || customElements.define("formie-form", rp), customElements.get("formie-internal-signature") || customElements.define("formie-internal-signature", $), customElements.get("formie-client-form") || customElements.define("formie-client-form", Z));
}
export { K as FORMIE_CONTROL_VALUE_EVENT, Z as FormieClientFormElement, rp as FormieFormElement, $ as FormieInternalSignature, rl as FormieRegistry, H as assertValidCustomElementName, e as createFormieClient, ol as createFormieRegistry, al as getFormieRegistry, id as isFieldDefinition, ap as registerFormieWebComponents, df as renderErrorView, cf as renderFormView, uf as renderLoadingView, ad as resolveFieldRendererType };
