import { a as e, d as t, r as n, t as r } from "./shared-x8Hp4G3Z.js";
import { t as i } from "./styles-C-gvCOA-.js";
// ../../node_modules/signature_pad/dist/signature_pad.js
var a = class {
	x;
	y;
	pressure;
	time;
	constructor(e, t, n, r) {
		if (isNaN(e) || isNaN(t)) throw Error(`Point is invalid: (${e}, ${t})`);
		this.x = +e, this.y = +t, this.pressure = n || 0, this.time = r || Date.now();
	}
	distanceTo(e) {
		return Math.sqrt((this.x - e.x) ** 2 + (this.y - e.y) ** 2);
	}
	equals(e) {
		return this.x === e.x && this.y === e.y && this.pressure === e.pressure && this.time === e.time;
	}
	velocityFrom(e) {
		return this.time === e.time ? 0 : this.distanceTo(e) / (this.time - e.time);
	}
}, o = class e {
	static fromPoints(t, n) {
		let r = this.calculateControlPoints(t[0], t[1], t[2]).c2, i = this.calculateControlPoints(t[1], t[2], t[3]).c1;
		return new e(t[1], r, i, t[2], n.start, n.end);
	}
	static calculateControlPoints(e, t, n) {
		let r = e.x - t.x, i = e.y - t.y, o = t.x - n.x, s = t.y - n.y, c = {
			x: (e.x + t.x) / 2,
			y: (e.y + t.y) / 2
		}, l = {
			x: (t.x + n.x) / 2,
			y: (t.y + n.y) / 2
		}, u = Math.sqrt(r * r + i * i), d = Math.sqrt(o * o + s * s), f = c.x - l.x, p = c.y - l.y, m = u + d == 0 ? 0 : d / (u + d), h = {
			x: l.x + f * m,
			y: l.y + p * m
		}, g = t.x - h.x, _ = t.y - h.y;
		return {
			c1: new a(c.x + g, c.y + _),
			c2: new a(l.x + g, l.y + _)
		};
	}
	startPoint;
	control2;
	control1;
	endPoint;
	startWidth;
	endWidth;
	constructor(e, t, n, r, i, a) {
		this.startPoint = e, this.control2 = t, this.control1 = n, this.endPoint = r, this.startWidth = i, this.endWidth = a;
	}
	length() {
		let e = 0, t, n;
		for (let r = 0; r <= 10; r += 1) {
			let i = r / 10, a = this.point(i, this.startPoint.x, this.control1.x, this.control2.x, this.endPoint.x), o = this.point(i, this.startPoint.y, this.control1.y, this.control2.y, this.endPoint.y);
			if (r > 0) {
				let r = a - t, i = o - n;
				e += Math.sqrt(r * r + i * i);
			}
			t = a, n = o;
		}
		return e;
	}
	point(e, t, n, r, i) {
		return t * (1 - e) * (1 - e) * (1 - e) + 3 * n * (1 - e) * (1 - e) * e + 3 * r * (1 - e) * e * e + i * e * e * e;
	}
}, s = class {
	_et;
	constructor() {
		try {
			let e = typeof window < "u" && window.EventTarget ? window.EventTarget : EventTarget;
			this._et = new e();
		} catch {
			this._et = document;
		}
	}
	addEventListener(e, t, n) {
		this._et.addEventListener(e, t, n);
	}
	dispatchEvent(e) {
		return this._et.dispatchEvent(e);
	}
	removeEventListener(e, t, n) {
		this._et.removeEventListener(e, t, n);
	}
};
function c(e, t = 250) {
	let n = 0, r = null, i, a, o, s = () => {
		n = Date.now(), r = null, i = e.apply(a, o), r || (a = null, o = []);
	};
	return function(...c) {
		let l = Date.now(), u = t - (l - n);
		return a = this, o = c, u <= 0 || u > t ? (r &&= (clearTimeout(r), null), n = l, i = e.apply(a, o), r || (a = null, o = [])) : r ||= window.setTimeout(s, u), i;
	};
}
var l = class e extends s {
	dotSize;
	minWidth;
	maxWidth;
	penColor;
	minDistance;
	velocityFilterWeight;
	compositeOperation;
	backgroundColor;
	throttle;
	canvasContextOptions;
	canvas;
	_ctx;
	_drawingStroke = !1;
	_isEmpty = !0;
	_dataUrl;
	_dataUrlOptions;
	_lastPoints = [];
	_data = [];
	_lastVelocity = 0;
	_lastWidth = 0;
	_strokeMoveUpdate;
	_strokePointerId;
	constructor(t, n = {}) {
		super(), this.canvas = t, this.velocityFilterWeight = n.velocityFilterWeight ?? .7, this.minWidth = n.minWidth || .5, this.maxWidth = n.maxWidth || 2.5, this.throttle = n.throttle ?? 16, this.minDistance = n.minDistance ?? 5, this.dotSize = n.dotSize || 0, this.penColor = n.penColor || "black", this.backgroundColor = n.backgroundColor || "rgba(0,0,0,0)", this.compositeOperation = n.compositeOperation || "source-over", this.canvasContextOptions = n.canvasContextOptions ?? {}, this._strokeMoveUpdate = this.throttle ? c(e.prototype._strokeUpdate, this.throttle) : e.prototype._strokeUpdate, this._handleMouseDown = this._handleMouseDown.bind(this), this._handleMouseMove = this._handleMouseMove.bind(this), this._handleMouseUp = this._handleMouseUp.bind(this), this._handleTouchStart = this._handleTouchStart.bind(this), this._handleTouchMove = this._handleTouchMove.bind(this), this._handleTouchEnd = this._handleTouchEnd.bind(this), this._handlePointerDown = this._handlePointerDown.bind(this), this._handlePointerMove = this._handlePointerMove.bind(this), this._handlePointerUp = this._handlePointerUp.bind(this), this._handlePointerCancel = this._handlePointerCancel.bind(this), this._handleTouchCancel = this._handleTouchCancel.bind(this), this._ctx = t.getContext("2d", this.canvasContextOptions), this.clear(), this.on();
	}
	clear() {
		let { _ctx: e, canvas: t } = this;
		e.fillStyle = this.backgroundColor, e.clearRect(0, 0, t.width, t.height), e.fillRect(0, 0, t.width, t.height), this._data = [], this._reset(this._getPointGroupOptions()), this._isEmpty = !0, this._dataUrl = void 0, this._dataUrlOptions = void 0, this._drawingStroke || (this._strokePointerId = void 0);
	}
	redraw() {
		let e = this._data, t = this._dataUrl, n = this._dataUrlOptions;
		if (this.clear(), !t) {
			this.fromData(e, { clear: !1 });
			return;
		}
		let r = this.fromDataURL(t, n), i = this._data = this._data.concat(e), a = () => {
			this._data === i && this._drawPointGroups(e);
		};
		r.then(a, a);
	}
	_drawPointGroups(e) {
		this._fromData(e, this._drawCurve.bind(this), this._drawDot.bind(this), this._drawLine.bind(this));
	}
	fromDataURL(e, t = {}) {
		return new Promise((n, r) => {
			let i = new Image(), a = t.ratio || Math.max(window.devicePixelRatio || 1, 1), o = t.width || this.canvas.width / a, s = t.height || this.canvas.height / a, c = t.xOffset || 0, l = t.yOffset || 0;
			this._reset(this._getPointGroupOptions()), i.onload = () => {
				this._ctx.drawImage(i, c, l, o, s), n();
			}, i.onerror = (e) => {
				r(e);
			}, i.crossOrigin = "anonymous", i.src = e, this._isEmpty = !1, this._dataUrl = e, this._dataUrlOptions = { ...t };
		});
	}
	toDataURL(e = "image/png", t) {
		return e === "image/svg+xml" ? (typeof t != "object" && (t = void 0), `data:image/svg+xml;base64,${btoa(this.toSVG(t))}`) : (typeof t != "number" && (t = void 0), this.canvas.toDataURL(e, t));
	}
	on() {
		this.canvas.style.touchAction = "none", this.canvas.style.msTouchAction = "none", this.canvas.style.userSelect = "none", this.canvas.style.webkitUserSelect = "none";
		let e = /Macintosh/.test(navigator.userAgent) && "ontouchstart" in document;
		window.PointerEvent && !e ? this._handlePointerEvents() : (this._handleMouseEvents(), "ontouchstart" in window && this._handleTouchEvents());
	}
	off() {
		this.canvas.style.touchAction = "auto", this.canvas.style.msTouchAction = "auto", this.canvas.style.userSelect = "auto", this.canvas.style.webkitUserSelect = "auto", this.canvas.removeEventListener("pointerdown", this._handlePointerDown), this.canvas.removeEventListener("mousedown", this._handleMouseDown), this.canvas.removeEventListener("touchstart", this._handleTouchStart), this._removeMoveUpEventListeners();
	}
	_getListenerFunctions() {
		let e = window.document === this.canvas.ownerDocument ? window : this.canvas.ownerDocument.defaultView ?? this.canvas.ownerDocument;
		return {
			addEventListener: e.addEventListener.bind(e),
			removeEventListener: e.removeEventListener.bind(e)
		};
	}
	_removeMoveUpEventListeners() {
		let { removeEventListener: e } = this._getListenerFunctions();
		e("pointermove", this._handlePointerMove), e("pointerup", this._handlePointerUp), e("pointercancel", this._handlePointerCancel), e("mousemove", this._handleMouseMove), e("mouseup", this._handleMouseUp), e("touchmove", this._handleTouchMove), e("touchend", this._handleTouchEnd), e("touchcancel", this._handleTouchCancel);
	}
	isEmpty() {
		return this._isEmpty;
	}
	fromData(e, { clear: t = !0 } = {}) {
		t && this.clear(), this._drawPointGroups(e), this._data = this._data.concat(e);
	}
	toData() {
		return this._data;
	}
	_isLeftButtonPressed(e, t) {
		return t ? e.buttons === 1 : (e.buttons & 1) == 1;
	}
	_pointerEventToSignatureEvent(e) {
		return {
			event: e,
			type: e.type,
			x: e.clientX,
			y: e.clientY,
			pressure: "pressure" in e ? e.pressure : 0
		};
	}
	_touchEventToSignatureEvent(e) {
		let t = e.changedTouches[0];
		return {
			event: e,
			type: e.type,
			x: t.clientX,
			y: t.clientY,
			pressure: t.force
		};
	}
	_handleMouseDown(e) {
		this._isLeftButtonPressed(e, !0) && !this._drawingStroke && this._strokeBegin(this._pointerEventToSignatureEvent(e));
	}
	_handleMouseMove(e) {
		!this._isLeftButtonPressed(e, !0) || !this._drawingStroke ? this._strokeEnd(this._pointerEventToSignatureEvent(e), !1) : this._strokeMoveUpdate(this._pointerEventToSignatureEvent(e));
	}
	_handleMouseUp(e) {
		this._isLeftButtonPressed(e) || this._strokeEnd(this._pointerEventToSignatureEvent(e));
	}
	_handleTouchStart(e) {
		e.targetTouches.length !== 1 || this._drawingStroke || (e.cancelable && e.preventDefault(), this._strokeBegin(this._touchEventToSignatureEvent(e)));
	}
	_handleTouchMove(e) {
		e.targetTouches.length === 1 && (e.cancelable && e.preventDefault(), this._drawingStroke ? this._strokeMoveUpdate(this._touchEventToSignatureEvent(e)) : this._strokeEnd(this._touchEventToSignatureEvent(e), !1));
	}
	_handleTouchEnd(e) {
		e.targetTouches.length === 0 && (e.cancelable && e.preventDefault(), this._strokeEnd(this._touchEventToSignatureEvent(e)));
	}
	_handlePointerCancel(e) {
		this._allowPointerId(e) && (e.preventDefault(), this._strokeEnd(this._pointerEventToSignatureEvent(e), !1));
	}
	_handleTouchCancel(e) {
		e.cancelable && e.preventDefault(), this._strokeEnd(this._touchEventToSignatureEvent(e), !1);
	}
	_getPointerId(e) {
		return e.persistentDeviceId || e.pointerId;
	}
	_allowPointerId(e, t = !1) {
		return this._strokePointerId === void 0 ? t : this._getPointerId(e) === this._strokePointerId;
	}
	_handlePointerDown(e) {
		!this._drawingStroke && this._isLeftButtonPressed(e) && this._allowPointerId(e, !0) && (this._strokePointerId = this._getPointerId(e), e.preventDefault(), this._strokeBegin(this._pointerEventToSignatureEvent(e)), this._drawingStroke || (this._strokePointerId = void 0));
	}
	_handlePointerMove(e) {
		this._allowPointerId(e) && (!this._isLeftButtonPressed(e, !0) || !this._drawingStroke ? this._strokeEnd(this._pointerEventToSignatureEvent(e), !1) : (e.preventDefault(), this._strokeMoveUpdate(this._pointerEventToSignatureEvent(e))));
	}
	_handlePointerUp(e) {
		!this._isLeftButtonPressed(e) && this._allowPointerId(e) && (e.preventDefault(), this._strokeEnd(this._pointerEventToSignatureEvent(e)));
	}
	_getPointGroupOptions(e) {
		return {
			penColor: e && "penColor" in e ? e.penColor : this.penColor,
			dotSize: e && "dotSize" in e ? e.dotSize : this.dotSize,
			minWidth: e && "minWidth" in e ? e.minWidth : this.minWidth,
			maxWidth: e && "maxWidth" in e ? e.maxWidth : this.maxWidth,
			velocityFilterWeight: e && "velocityFilterWeight" in e ? e.velocityFilterWeight : this.velocityFilterWeight,
			compositeOperation: e && "compositeOperation" in e ? e.compositeOperation : this.compositeOperation
		};
	}
	_strokeBegin(e) {
		if (!this.dispatchEvent(new CustomEvent("beginStroke", {
			detail: e,
			cancelable: !0
		}))) return;
		let { addEventListener: t } = this._getListenerFunctions();
		switch (e.event.type) {
			case "mousedown":
				t("mousemove", this._handleMouseMove, { passive: !1 }), t("mouseup", this._handleMouseUp, { passive: !1 });
				break;
			case "touchstart":
				t("touchmove", this._handleTouchMove, { passive: !1 }), t("touchend", this._handleTouchEnd, { passive: !1 }), t("touchcancel", this._handleTouchCancel, { passive: !1 });
				break;
			case "pointerdown": t("pointermove", this._handlePointerMove, { passive: !1 }), t("pointerup", this._handlePointerUp, { passive: !1 }), t("pointercancel", this._handlePointerCancel, { passive: !1 });
		}
		this._drawingStroke = !0;
		let n = this._getPointGroupOptions(), r = {
			...n,
			points: []
		};
		this._data.push(r), this._reset(n), this._strokeUpdate(e);
	}
	_strokeUpdate(e) {
		if (!this._drawingStroke) return;
		if (this._data.length === 0) {
			this._strokeBegin(e);
			return;
		}
		this.dispatchEvent(new CustomEvent("beforeUpdateStroke", { detail: e }));
		let t = this._createPoint(e.x, e.y, e.pressure), n = this._data[this._data.length - 1], r = n.points, i = r.length > 0 && r[r.length - 1], a = i ? t.distanceTo(i) <= this.minDistance : !1, o = this._getPointGroupOptions(n);
		if (!i || !(i && a)) {
			let e = this._addPoint(t, o);
			i ? e && this._drawCurve(e, o) : this._drawDot(t, o), r.push({
				time: t.time,
				x: t.x,
				y: t.y,
				pressure: t.pressure
			});
		}
		this.dispatchEvent(new CustomEvent("afterUpdateStroke", { detail: e }));
	}
	_strokeEnd(e, t = !0) {
		if (this._removeMoveUpEventListeners(), !this._drawingStroke) return;
		t && this._strokeUpdate(e);
		let n = this._data[this._data.length - 1];
		if (n) {
			let e = this._getPointGroupOptions(n), t = this._addLastPoint(e);
			t && this._drawCurve(t, e);
		}
		this._drawingStroke = !1, this._strokePointerId = void 0, this.dispatchEvent(new CustomEvent("endStroke", { detail: e }));
	}
	_handlePointerEvents() {
		this._drawingStroke = !1, this._strokePointerId = void 0, this.canvas.addEventListener("pointerdown", this._handlePointerDown, { passive: !1 });
	}
	_handleMouseEvents() {
		this._drawingStroke = !1, this.canvas.addEventListener("mousedown", this._handleMouseDown, { passive: !1 });
	}
	_handleTouchEvents() {
		this.canvas.addEventListener("touchstart", this._handleTouchStart, { passive: !1 });
	}
	_reset(e) {
		this._lastPoints = [], this._lastVelocity = 0, this._lastWidth = (e.minWidth + e.maxWidth) / 2, this._ctx.fillStyle = e.penColor, this._ctx.globalCompositeOperation = e.compositeOperation;
	}
	_createPoint(e, t, n) {
		let r = this.canvas.getBoundingClientRect();
		return new a(e - r.left, t - r.top, n, (/* @__PURE__ */ new Date()).getTime());
	}
	_addPoint(e, t) {
		let { _lastPoints: n } = this;
		if (n.push(e), n.length > 2) {
			n.length === 3 && n.unshift(n[0]);
			let e = this._calculateCurveWidths(n[1], n[2], t), r = o.fromPoints(n, e);
			return n.shift(), r;
		}
		return null;
	}
	_addLastPoint(e) {
		let { _lastPoints: t } = this;
		return t.length < 3 ? null : this._addPoint(t[t.length - 1], e);
	}
	_calculateCurveWidths(e, t, n) {
		let r = n.velocityFilterWeight * t.velocityFrom(e) + (1 - n.velocityFilterWeight) * this._lastVelocity, i = this._strokeWidth(r, n), a = {
			end: i,
			start: this._lastWidth
		};
		return this._lastVelocity = r, this._lastWidth = i, a;
	}
	_strokeWidth(e, t) {
		return Math.max(t.maxWidth / (e + 1), t.minWidth);
	}
	_drawCurveSegment(e, t, n) {
		let r = this._ctx;
		r.moveTo(e, t), r.arc(e, t, n, 0, 2 * Math.PI, !1), this._isEmpty = !1;
	}
	_drawCurve(e, t) {
		let n = this._ctx, r = e.endWidth - e.startWidth, i = Math.ceil(e.length()) * 2;
		n.beginPath(), n.fillStyle = t.penColor;
		for (let n = 0; n < i; n += 1) {
			let a = n / i, o = a * a, s = o * a, c = 1 - a, l = c * c, u = l * c, d = u * e.startPoint.x;
			d += 3 * l * a * e.control1.x, d += 3 * c * o * e.control2.x, d += s * e.endPoint.x;
			let f = u * e.startPoint.y;
			f += 3 * l * a * e.control1.y, f += 3 * c * o * e.control2.y, f += s * e.endPoint.y;
			let p = Math.min(e.startWidth + s * r, t.maxWidth);
			this._drawCurveSegment(d, f, p);
		}
		n.closePath(), n.fill();
	}
	_getDotSize(e) {
		return e.dotSize > 0 ? e.dotSize : (e.minWidth + e.maxWidth) / 2;
	}
	_drawDot(e, t) {
		let n = this._ctx, r = this._getDotSize(t);
		n.beginPath(), this._drawCurveSegment(e.x, e.y, r), n.closePath(), n.fillStyle = t.penColor, n.fill();
	}
	_drawLine(e, t, n) {
		let r = this._ctx;
		r.save(), r.beginPath(), r.moveTo(e.x, e.y), r.lineTo(t.x, t.y), r.lineWidth = this._getDotSize(n) * 2, r.lineCap = "round", r.strokeStyle = n.penColor, r.stroke(), r.restore(), this._isEmpty = !1;
	}
	_fromData(e, t, n, r) {
		for (let i of e) {
			let { points: e } = i, o = this._getPointGroupOptions(i);
			if (e.length > 2) {
				for (let n = 0; n < e.length; n += 1) {
					let r = e[n], i = new a(r.x, r.y, r.pressure, r.time);
					n === 0 && this._reset(o);
					let s = this._addPoint(i, o);
					s && t(s, o);
				}
				let n = this._addLastPoint(o);
				n && t(n, o);
			} else e.length === 2 ? (this._reset(o), r(e[0], e[1], o)) : (this._reset(o), n(e[0], o));
		}
	}
	toSVG({ includeBackgroundColor: e = !1, includeDataUrl: t = !1 } = {}) {
		let n = this._data, r = Math.max(window.devicePixelRatio || 1, 1), i = this.canvas.width / r, a = this.canvas.height / r, o = document.createElementNS("http://www.w3.org/2000/svg", "svg");
		if (o.setAttribute("xmlns", "http://www.w3.org/2000/svg"), o.setAttribute("xmlns:xlink", "http://www.w3.org/1999/xlink"), o.setAttribute("viewBox", `0 0 ${i} ${a}`), o.setAttribute("width", i.toString()), o.setAttribute("height", a.toString()), e && this.backgroundColor) {
			let e = document.createElement("rect");
			e.setAttribute("width", "100%"), e.setAttribute("height", "100%"), e.setAttribute("fill", this.backgroundColor), o.appendChild(e);
		}
		if (t && this._dataUrl) {
			let e = this._dataUrlOptions?.ratio || Math.max(window.devicePixelRatio || 1, 1), t = this._dataUrlOptions?.width || this.canvas.width / e, n = this._dataUrlOptions?.height || this.canvas.height / e, r = this._dataUrlOptions?.xOffset || 0, i = this._dataUrlOptions?.yOffset || 0, a = document.createElement("image");
			a.setAttribute("x", r.toString()), a.setAttribute("y", i.toString()), a.setAttribute("width", t.toString()), a.setAttribute("height", n.toString()), a.setAttribute("preserveAspectRatio", "none"), a.setAttribute("href", this._dataUrl), o.appendChild(a);
		}
		return this._fromData(n, (e, { penColor: t }) => {
			let n = document.createElement("path");
			if (!isNaN(e.control1.x) && !isNaN(e.control1.y) && !isNaN(e.control2.x) && !isNaN(e.control2.y)) {
				let r = `M ${e.startPoint.x.toFixed(3)},${e.startPoint.y.toFixed(3)} C ${e.control1.x.toFixed(3)},${e.control1.y.toFixed(3)} ${e.control2.x.toFixed(3)},${e.control2.y.toFixed(3)} ${e.endPoint.x.toFixed(3)},${e.endPoint.y.toFixed(3)}`;
				n.setAttribute("d", r), n.setAttribute("stroke-width", (e.endWidth * 2.25).toFixed(3)), n.setAttribute("stroke", t), n.setAttribute("fill", "none"), n.setAttribute("stroke-linecap", "round"), o.appendChild(n);
			}
		}, (e, { penColor: t, dotSize: n, minWidth: r, maxWidth: i }) => {
			let a = document.createElement("circle"), s = n > 0 ? n : (r + i) / 2;
			a.setAttribute("r", s.toString()), a.setAttribute("cx", e.x.toString()), a.setAttribute("cy", e.y.toString()), a.setAttribute("fill", t), o.appendChild(a);
		}, (e, t, n) => {
			let r = document.createElement("line");
			r.setAttribute("x1", e.x.toString()), r.setAttribute("y1", e.y.toString()), r.setAttribute("x2", t.x.toString()), r.setAttribute("y2", t.y.toString()), r.setAttribute("stroke", n.penColor), r.setAttribute("stroke-width", (this._getDotSize(n) * 2).toString()), r.setAttribute("stroke-linecap", "round"), o.appendChild(r);
		}), o.outerHTML;
	}
}, 
// src/js/modules/fields/signature.ts
u = "input[data-formie-signature-input]", d = "canvas[data-formie-signature-canvas]", f = "[data-formie-signature-clear]", p = "[data-formie-signature-message]", m = "signature", h = 20, g = 100, _ = [
	"hidden",
	"data-formie-conditionally-hidden",
	"data-formie-page-hidden",
	"data-formie-row-hidden"
];
i(m, ["@layer formie-theme{[data-formie-field-type=signature] .formie-field-control{transition:border-color .15s,box-shadow .15s,background-color .15s;position:relative}[data-formie-field-type=signature] .formie-field-control:focus-within .formie-signature-canvas{border-color:var(--formie-focus-ring-border-color);box-shadow:var(--formie-shadow-focus)}.formie-field-has-error[data-formie-field-type=signature] .formie-signature-canvas{border-color:var(--formie-color-danger)}.formie-field-has-error[data-formie-field-type=signature] .formie-field-control:focus-within .formie-signature-canvas{box-shadow:var(--formie-shadow-danger-focus)}[data-formie-field-type=signature] .formie-signature-canvas{width:var(--formie-signature-width);min-height:var(--formie-signature-height);height:var(--formie-signature-height);border:var(--formie-signature-border);background:var(--formie-signature-background);border-radius:var(--formie-signature-border-radius);touch-action:none;transition:border-color .15s,box-shadow .15s,background-color .15s;display:block}[data-formie-field-type=signature] .formie-signature-remove-button{top:var(--formie-signature-remove-button-top);right:var(--formie-signature-remove-button-right);transform:var(--formie-signature-remove-button-transform);font-size:0;line-height:0;position:absolute}[data-formie-field-type=signature] .formie-signature-pad{position:relative}[data-formie-field-type=signature] .formie-signature-message{padding:var(--formie-space-3);border:var(--formie-signature-border);border-radius:var(--formie-signature-border-radius);background:var(--formie-signature-background);color:var(--formie-color-text-muted);font-size:var(--formie-font-size-sm);line-height:var(--formie-line-height-base);margin:0}[data-formie-field-type=signature].formie-signature-has-message .formie-signature-canvas{display:none}}"]);
function v(...e) {
	return e.reduce((e, t) => e + (parseFloat(t) || 0), 0);
}
function y(e) {
	let t = window.getComputedStyle(e);
	return {
		horizontal: v(t.borderLeftWidth, t.borderRightWidth, t.paddingLeft, t.paddingRight),
		vertical: v(t.borderTopWidth, t.borderBottomWidth, t.paddingTop, t.paddingBottom)
	};
}
function b(e) {
	let t = e.getBoundingClientRect(), n = y(e);
	return {
		width: Math.max(0, Math.round(t.width - n.horizontal)),
		height: Math.max(0, Math.round(t.height - n.vertical))
	};
}
function x(e) {
	let t = e.querySelector(p);
	return t instanceof HTMLElement ? t : null;
}
function S(e, t, n) {
	let r = x(e);
	r && (n ? (r.textContent = n, r.hidden = !1, t.setAttribute("aria-hidden", "true"), e.classList.add("formie-signature-has-message")) : (r.textContent = "", r.hidden = !0, t.removeAttribute("aria-hidden"), e.classList.remove("formie-signature-has-message")));
}
function C(e) {
	return !e.hasAttribute("hidden") && !e.hasAttribute("data-formie-conditionally-hidden") && !e.hasAttribute("data-formie-page-hidden") && !e.hasAttribute("data-formie-row-hidden") && e.getClientRects().length > 0;
}
function w(e, t) {
	if (!t) return;
	let n = new Image();
	n.src = t, n.onload = () => {
		let t = Math.max(window.devicePixelRatio || 1, 1), r = e.getContext("2d");
		r && r.drawImage(n, 0, 0, e.width / t, e.height / t);
	};
}
async function T(e, t) {
	let n = await function(e) {
		return new Promise((t) => {
			let n = new Image();
			n.onload = () => {
				t({
					width: n.naturalWidth,
					height: n.naturalHeight
				});
			}, n.onerror = () => t(null), n.src = e;
		});
	}(t);
	if (!n?.width || !n?.height) return;
	let { width: r } = b(e);
	if (!(r > 0)) return;
	let i = Math.max(1, Math.round(r * (n.height / n.width))), a = window.getComputedStyle(e).boxSizing === "border-box" ? y(e).vertical : 0;
	e.style.height = `${i + a}px`;
}
async function E(e, t, n) {
	if (n) {
		await T(t, n);
		try {
			await e.fromDataURL(n);
		} catch {
			w(t, n);
		}
	}
}
function D(e, t) {
	let n = e.value !== t;
	e.value = t, n && (e.dispatchEvent(new Event("input", { bubbles: !0 })), e.dispatchEvent(new Event("change", { bubbles: !0 })));
}
var O = {
	moduleId: `formie:${m}`,
	version: 2,
	surfaces: [
		"server-rendered",
		"client-rendered",
		"cp-edit"
	],
	kind: "field",
	match: (e) => !!e.target.querySelector(d),
	setup: async (i) => {
		let a = i.options || {}, o = i.root instanceof HTMLElement ? i.root : i.target instanceof HTMLElement ? i.target : null;
		if (!o) return;
		let s = e(i).map((e) => {
			let i = e.querySelector(u), s = e.querySelector(d), c = e.querySelector(f);
			return !(i instanceof HTMLInputElement) || !(s instanceof HTMLCanvasElement) ? () => {} : function(e, i, a, o, s, c) {
				let u = a.form, d = function(e) {
					let t = x(e);
					return {
						noCanvas: t?.dataset.formieSignatureMessageNoCanvas || "This browser does not support canvas, which is required for signatures.",
						initFailed: t?.dataset.formieSignatureMessageInitFailed || "The signature pad could not be loaded. Try refreshing the page."
					};
				}(i), f = t(u, a, m, () => {
					let e = a.value;
					return () => D(a, e);
				});
				if (!function() {
					let e = document.createElement("canvas");
					return typeof e.getContext == "function" && !!e.getContext("2d");
				}()) return S(i, o, d.noCanvas), () => {};
				let p = parseFloat(c.penWeight || "2") || 2, v = o.parentElement instanceof HTMLElement ? o.parentElement : i, y = 0, w = null, O = !1, k = !1, A = !1, j = !1, M = new l(o, {
					backgroundColor: c.backgroundColor || "rgba(255, 255, 255, 0)",
					penColor: c.penColor || "#000000",
					dotSize: p,
					minWidth: p,
					maxWidth: p
				}), N = () => {
					w !== null && (window.clearTimeout(w), w = null);
				}, P = () => {
					O || (O = !0, k = !1, S(i, o, null), n(i, m, "init", { signature: M }));
				}, F = () => {
					O || k || (k = !0, S(i, o, d.initFailed));
				}, I = () => A ? (j = !0, !0) : !1, L = async () => {
					if (I()) return !0;
					let e = a.value || (M.isEmpty() ? "" : M.toDataURL());
					if (e && (await T(o, e), I())) return !0;
					let { width: t, height: n } = b(o);
					if (!(t > 0) || !(n > 0)) return !1;
					let r = Math.max(window.devicePixelRatio || 1, 1), i = o.getContext("2d");
					if (!i) return !1;
					let s = Math.floor(t * r), c = Math.floor(n * r);
					return O && o.width === s && o.height === c || (o.width = s, o.height = c, i.setTransform(1, 0, 0, 1, 0, 0), i.scale(r, r), M.clear(), await E(M, o, e), P()), !0;
				}, R = () => {
					O || k || (y >= h ? F() : (N(), w = window.setTimeout(() => {
						w = null, y += 1, z();
					}, g)));
				}, z = async () => {
					await L() ? (N(), y = 0) : R();
				}, B = (e = 0) => {
					window.setTimeout(() => {
						window.requestAnimationFrame(() => {
							z();
						});
					}, e);
				}, V = () => {
					C(i) && !O && (k = !1), B();
				}, H = () => {
					V();
				}, U = () => {
					C(i) && (y = 0, k = !1, B(100));
				}, W = () => {
					C(i) && (y = 0, k = !1, V());
				}, G = typeof ResizeObserver > "u" ? null : new ResizeObserver(() => {
					V();
				}), K = new MutationObserver(() => {
					W();
				}), q = () => {
					D(a, M.isEmpty() ? "" : M.toDataURL());
				}, J = () => {
					A = !0;
				}, Y = () => {
					A = !1, q(), j && (j = !1, V());
				}, X = () => {
					M.clear(), D(a, "");
				}, Z = () => {
					M.clear(), E(M, o, a.value);
				};
				f.afterReset = Z;
				let Q = r(a, X);
				return M.addEventListener("beforeUpdateStroke", J), M.addEventListener("endStroke", Y), window.addEventListener("resize", H), e.addEventListener("formie:page:navigate:after", U), G?.observe(v), K.observe(i, {
					attributes: !0,
					attributeFilter: [..._]
				}), B(), s && s.addEventListener("click", X), () => {
					N(), Q(), f.unmount(Z), M.removeEventListener("beforeUpdateStroke", J), M.removeEventListener("endStroke", Y), window.removeEventListener("resize", H), e.removeEventListener("formie:page:navigate:after", U), G?.disconnect(), K.disconnect(), s && s.removeEventListener("click", X), M.clear();
				};
			}(o, e, i, s, c instanceof HTMLElement ? c : null, a);
		});
		return await i.emit("formie:module:signature:init", { count: s.length }), { destroy: () => {
			s.forEach((e) => {
				e();
			}), i.emit("formie:module:signature:destroy", {});
		} };
	}
};
export { O as signatureModule };
