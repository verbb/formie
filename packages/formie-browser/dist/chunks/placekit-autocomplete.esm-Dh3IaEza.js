// ../../node_modules/@placekit/autocomplete-js/dist/placekit-autocomplete.esm.mjs
var y = /* @__PURE__ */ new Map();
function V(e, t = {}) {
	if (["string", "undefined"].includes(typeof e)) e || console.warn("PlaceKit: missing or empty `apiKey` argument.");
	else throw Error("PlaceKit: `apiKey` argument is invalid, expected a string.");
	let n = 0, r = ["https://api.placekit.co"], i = !1, a = { maxResults: 5 };
	typeof window < "u" && navigator.language && (a.language = navigator.language.slice(0, 2));
	let o = function() {
		let e = [];
		return typeof window < "u" && navigator.userAgent && e.push(navigator.userAgent), e.push("PlaceKit/2.3.0 (Client=JavaScript)"), typeof process < "u" && process.version && e.push(`NodeJS/${process.version}`), e.join(" ");
	}();
	function s(t = "POST", i = "", a = {}) {
		let { timeout: c, forwardIP: l, ...u } = a, d = new AbortController(), f = c === void 0 ? void 0 : setTimeout(() => d.abort(), c), p = new URL(i.trim().replace(/^\/+/, ""), r[n]);
		["GET", "HEAD"].includes(t) && u !== void 0 && Object.keys(u).forEach((e) => p.searchParams.append(e, u[e]));
		let m = {
			"Content-Type": "application/json; charset=UTF-8",
			"User-Agent": o,
			"x-placekit-api-key": e
		};
		return l && (m["x-forwarded-for"] = l), fetch(p, {
			method: t,
			headers: m,
			signal: d.signal,
			body: ["GET", "HEAD"].includes(t) ? void 0 : JSON.stringify(u)
		}).then(async (e) => {
			clearTimeout(f);
			let t = await e.json();
			if (!e.ok) throw {
				status: e.status,
				statusText: e.statusText,
				...t
			};
			return t;
		}).catch((e) => {
			if ((e.name === "AbortError" || e.status && e.status >= 500) && ++n < r.length - 1) return s(t, i, a);
			throw e;
		});
	}
	let c = {
		get options() {
			return a;
		},
		get hasGeolocation() {
			return i;
		},
		configure(e = {}) {
			if (!["object", "undefined"].includes(typeof e) || Array.isArray(e) || e === null) throw Error("PlaceKit.configure: `opts` argument is invalid, expected an object.");
			Object.assign(a, e);
		},
		requestGeolocation(e = {}) {
			if (!["object", "undefined"].includes(typeof e) || Array.isArray(e) || e === null) throw Error("PlaceKit.requestGeolocation: `opts` argument is invalid, expected an object.");
			return new Promise((t, n) => {
				typeof window > "u" || !navigator.geolocation ? n(Error("PlaceKit.requestGeolocation: geolocation is only available in the browser.")) : navigator.geolocation.getCurrentPosition((e) => {
					i = !0, a.coordinates = `${e.coords.latitude},${e.coords.longitude}`, t(e);
				}, (e) => {
					i = !1, delete a.coordinates, n(Error(`PlaceKit.requestGeolocation: (${e.code}) ${e.message}`));
				}, e);
			});
		},
		clearGeolocation() {
			i = !1, delete a.coordinates;
		}
	};
	for (let [e, t] of y.entries()) {
		if (e in c) throw Error(`PlaceKit extend: \`client.${e}\` already exists.`);
		c[e] = t(s, c);
	}
	return c.configure(t), c;
}
V.extend = function(e, t) {
	if (!t?.call) throw Error("PlaceKit extend: `init` argument is invalid, expected a function.");
	y.set(e, t);
}, V.extend("search", (e, t) => (n, r = {}) => {
	if (!["string", "undefined"].includes(typeof n)) throw Error("PlaceKit `client.search`: `query` argument is invalid, expected a string.");
	if (!["object", "undefined"].includes(typeof r) || Array.isArray(r) || r === null) throw Error("PlaceKit.search: `opts` argument is invalid, expected an object.");
	return e("POST", "search", {
		...t.options,
		...r,
		query: n
	});
}), V.extend("reverse", (e, t) => (n = {}) => {
	if (!["object", "undefined"].includes(typeof n) || Array.isArray(n) || n === null) throw Error("PlaceKit.reverse: `opts` argument is invalid, expected an object.");
	return e("POST", "reverse", {
		...t.options,
		...n
	});
});
var G = "bottom", q = "right", i = "left", a = "auto", o = [
	"top",
	G,
	q,
	i
], s = "start", c = "end", l = "viewport", u = "popper", d = o.reduce(function(e, t) {
	return e.concat([t + "-" + s, t + "-" + c]);
}, []), f = [].concat(o, [a]).reduce(function(e, t) {
	return e.concat([
		t,
		t + "-" + s,
		t + "-" + c
	]);
}, []), p = [
	"beforeRead",
	"read",
	"afterRead",
	"beforeMain",
	"main",
	"afterMain",
	"beforeWrite",
	"write",
	"afterWrite"
];
function m(e) {
	return e ? (e.nodeName || "").toLowerCase() : null;
}
function h(e) {
	if (e == null) return window;
	if (e.toString() !== "[object Window]") {
		var t = e.ownerDocument;
		return t && t.defaultView || window;
	}
	return e;
}
function g(e) {
	return e instanceof h(e).Element || e instanceof Element;
}
function _(e) {
	return e instanceof h(e).HTMLElement || e instanceof HTMLElement;
}
function v(e) {
	return typeof ShadowRoot > "u" ? !1 : e instanceof h(e).ShadowRoot || e instanceof ShadowRoot;
}
var e = {
	name: "applyStyles",
	enabled: !0,
	phase: "write",
	fn: function(e) {
		var t = e.state;
		Object.keys(t.elements).forEach(function(e) {
			var n = t.styles[e] || {}, r = t.attributes[e] || {}, i = t.elements[e];
			_(i) && m(i) && (Object.assign(i.style, n), Object.keys(r).forEach(function(e) {
				var t = r[e];
				t === !1 ? i.removeAttribute(e) : i.setAttribute(e, t === !0 ? "" : t);
			}));
		});
	},
	effect: function(e) {
		var t = e.state, n = {
			popper: {
				position: t.options.strategy,
				left: "0",
				top: "0",
				margin: "0"
			},
			arrow: { position: "absolute" },
			reference: {}
		};
		return Object.assign(t.elements.popper.style, n.popper), t.styles = n, t.elements.arrow && Object.assign(t.elements.arrow.style, n.arrow), function() {
			Object.keys(t.elements).forEach(function(e) {
				var r = t.elements[e], i = t.attributes[e] || {}, a = Object.keys(t.styles.hasOwnProperty(e) ? t.styles[e] : n[e]).reduce(function(e, t) {
					return e[t] = "", e;
				}, {});
				_(r) && m(r) && (Object.assign(r.style, a), Object.keys(i).forEach(function(e) {
					r.removeAttribute(e);
				}));
			});
		};
	},
	requires: ["computeStyles"]
};
function b(e) {
	return e.split("-")[0];
}
var x = Math.max, S = Math.min, C = Math.round;
function w() {
	var e = navigator.userAgentData;
	return e != null && e.brands && Array.isArray(e.brands) ? e.brands.map(function(e) {
		return e.brand + "/" + e.version;
	}).join(" ") : navigator.userAgent;
}
function T() {
	return !/^((?!chrome|android).)*safari/i.test(w());
}
function E(e, t, n) {
	t === void 0 && (t = !1), n === void 0 && (n = !1);
	var r = e.getBoundingClientRect(), i = 1, a = 1;
	t && _(e) && (i = e.offsetWidth > 0 && C(r.width) / e.offsetWidth || 1, a = e.offsetHeight > 0 && C(r.height) / e.offsetHeight || 1);
	var o = (g(e) ? h(e) : window).visualViewport, s = !T() && n, c = (r.left + (s && o ? o.offsetLeft : 0)) / i, l = (r.top + (s && o ? o.offsetTop : 0)) / a, u = r.width / i, d = r.height / a;
	return {
		width: u,
		height: d,
		top: l,
		right: c + u,
		bottom: l + d,
		left: c,
		x: c,
		y: l
	};
}
function D(e) {
	var t = E(e), n = e.offsetWidth, r = e.offsetHeight;
	return Math.abs(t.width - n) <= 1 && (n = t.width), Math.abs(t.height - r) <= 1 && (r = t.height), {
		x: e.offsetLeft,
		y: e.offsetTop,
		width: n,
		height: r
	};
}
function O(e, t) {
	var n = t.getRootNode && t.getRootNode();
	if (e.contains(t)) return !0;
	if (n && v(n)) {
		var r = t;
		do {
			if (r && e.isSameNode(r)) return !0;
			r = r.parentNode || r.host;
		} while (r);
	}
	return !1;
}
function k(e) {
	return h(e).getComputedStyle(e);
}
function A(e) {
	return [
		"table",
		"td",
		"th"
	].indexOf(m(e)) >= 0;
}
function j(e) {
	return ((g(e) ? e.ownerDocument : e.document) || window.document).documentElement;
}
function M(e) {
	return m(e) === "html" ? e : e.assignedSlot || e.parentNode || (v(e) ? e.host : null) || j(e);
}
function N(e) {
	return !_(e) || k(e).position === "fixed" ? null : e.offsetParent;
}
function P(e) {
	for (var t = h(e), n = N(e); n && A(n) && k(n).position === "static";) n = N(n);
	return n && (m(n) === "html" || m(n) === "body" && k(n).position === "static") ? t : n || function(e) {
		var t = /firefox/i.test(w());
		if (/Trident/i.test(w()) && _(e) && k(e).position === "fixed") return null;
		var n = M(e);
		for (v(n) && (n = n.host); _(n) && ["html", "body"].indexOf(m(n)) < 0;) {
			var r = k(n);
			if (r.transform !== "none" || r.perspective !== "none" || r.contain === "paint" || ["transform", "perspective"].indexOf(r.willChange) !== -1 || t && r.willChange === "filter" || t && r.filter && r.filter !== "none") return n;
			n = n.parentNode;
		}
		return null;
	}(e) || t;
}
function F(e) {
	return ["top", "bottom"].indexOf(e) >= 0 ? "x" : "y";
}
function I(e, t, n) {
	return x(e, S(t, n));
}
function L() {
	return {
		top: 0,
		right: 0,
		bottom: 0,
		left: 0
	};
}
function R(e) {
	return Object.assign({}, L(), e);
}
function z(e, t) {
	return t.reduce(function(t, n) {
		return t[n] = e, t;
	}, {});
}
var B = function(e, t) {
	return e = typeof e == "function" ? e(Object.assign({}, t.rects, { placement: t.placement })) : e, R(typeof e == "number" ? z(e, o) : e);
}, t = {
	name: "arrow",
	enabled: !0,
	phase: "main",
	fn: function(e) {
		var t, n = e.state, r = e.name, a = e.options, o = n.elements.arrow, s = n.modifiersData.popperOffsets, c = b(n.placement), l = F(c), u = [i, q].indexOf(c) >= 0 ? "height" : "width";
		if (o && s) {
			var d = B(a.padding, n), f = D(o), p = l === "y" ? "top" : i, m = l === "y" ? G : q, h = n.rects.reference[u] + n.rects.reference[l] - s[l] - n.rects.popper[u], g = s[l] - n.rects.reference[l], _ = P(o), v = _ ? l === "y" ? _.clientHeight || 0 : _.clientWidth || 0 : 0, y = h / 2 - g / 2, x = d[p], S = v - f[u] - d[m], C = v / 2 - f[u] / 2 + y, w = I(x, C, S);
			n.modifiersData[r] = (t = {}, t[l] = w, t.centerOffset = w - C, t);
		}
	},
	effect: function(e) {
		var t = e.state, n = e.options.element, r = n === void 0 ? "[data-popper-arrow]" : n;
		r != null && (typeof r != "string" || (r = t.elements.popper.querySelector(r))) && O(t.elements.popper, r) && (t.elements.arrow = r);
	},
	requires: ["popperOffsets"],
	requiresIfExists: ["preventOverflow"]
};
function H(e) {
	return e.split("-")[1];
}
var U = {
	top: "auto",
	right: "auto",
	bottom: "auto",
	left: "auto"
};
function W(e) {
	var t, n = e.popper, r = e.popperRect, a = e.placement, o = e.variation, s = e.offsets, l = e.position, u = e.gpuAcceleration, d = e.adaptive, f = e.roundOffsets, p = e.isFixed, m = s.x, g = m === void 0 ? 0 : m, _ = s.y, v = _ === void 0 ? 0 : _, y = typeof f == "function" ? f({
		x: g,
		y: v
	}) : {
		x: g,
		y: v
	};
	g = y.x, v = y.y;
	var b = s.hasOwnProperty("x"), x = s.hasOwnProperty("y"), S = i, w = "top", T = window;
	if (d) {
		var E = P(n), D = "clientHeight", O = "clientWidth";
		if (E === h(n) && (E = j(n), k(E).position !== "static" && l === "absolute" && (D = "scrollHeight", O = "scrollWidth")), E = E, a === "top" || (a === i || a === q) && o === c) {
			w = G;
			var A = p && E === T && T.visualViewport ? T.visualViewport.height : E[D];
			v -= A - r.height, v *= u ? 1 : -1;
		}
		if (a === i || (a === "top" || a === G) && o === c) {
			S = q;
			var M = p && E === T && T.visualViewport ? T.visualViewport.width : E[O];
			g -= M - r.width, g *= u ? 1 : -1;
		}
	}
	var N = Object.assign({ position: l }, d && U), F = f === !0 ? function(e, t) {
		var n = e.x, r = e.y, i = t.devicePixelRatio || 1;
		return {
			x: C(n * i) / i || 0,
			y: C(r * i) / i || 0
		};
	}({
		x: g,
		y: v
	}, h(n)) : {
		x: g,
		y: v
	};
	if (g = F.x, v = F.y, u) {
		var I;
		return Object.assign({}, N, (I = {}, I[w] = x ? "0" : "", I[S] = b ? "0" : "", I.transform = (T.devicePixelRatio || 1) <= 1 ? "translate(" + g + "px, " + v + "px)" : "translate3d(" + g + "px, " + v + "px, 0)", I));
	}
	return Object.assign({}, N, (t = {}, t[w] = x ? v + "px" : "", t[S] = b ? g + "px" : "", t.transform = "", t));
}
var n = {
	name: "computeStyles",
	enabled: !0,
	phase: "beforeWrite",
	fn: function(e) {
		var t = e.state, n = e.options, r = n.gpuAcceleration, i = r === void 0 || r, a = n.adaptive, o = a === void 0 || a, s = n.roundOffsets, c = s === void 0 || s, l = {
			placement: b(t.placement),
			variation: H(t.placement),
			popper: t.elements.popper,
			popperRect: t.rects.popper,
			gpuAcceleration: i,
			isFixed: t.options.strategy === "fixed"
		};
		t.modifiersData.popperOffsets != null && (t.styles.popper = Object.assign({}, t.styles.popper, W(Object.assign({}, l, {
			offsets: t.modifiersData.popperOffsets,
			position: t.options.strategy,
			adaptive: o,
			roundOffsets: c
		})))), t.modifiersData.arrow != null && (t.styles.arrow = Object.assign({}, t.styles.arrow, W(Object.assign({}, l, {
			offsets: t.modifiersData.arrow,
			position: "absolute",
			adaptive: !1,
			roundOffsets: c
		})))), t.attributes.popper = Object.assign({}, t.attributes.popper, { "data-popper-placement": t.placement });
	},
	data: {}
}, K = { passive: !0 }, r = {
	name: "eventListeners",
	enabled: !0,
	phase: "write",
	fn: function() {},
	effect: function(e) {
		var t = e.state, n = e.instance, r = e.options, i = r.scroll, a = i === void 0 || i, o = r.resize, s = o === void 0 || o, c = h(t.elements.popper), l = [].concat(t.scrollParents.reference, t.scrollParents.popper);
		return a && l.forEach(function(e) {
			e.addEventListener("scroll", n.update, K);
		}), s && c.addEventListener("resize", n.update, K), function() {
			a && l.forEach(function(e) {
				e.removeEventListener("scroll", n.update, K);
			}), s && c.removeEventListener("resize", n.update, K);
		};
	},
	data: {}
}, ee = {
	left: "right",
	right: "left",
	bottom: "top",
	top: "bottom"
};
function J(e) {
	return e.replace(/left|right|bottom|top/g, function(e) {
		return ee[e];
	});
}
var te = {
	start: "end",
	end: "start"
};
function ne(e) {
	return e.replace(/start|end/g, function(e) {
		return te[e];
	});
}
function re(e) {
	var t = h(e);
	return {
		scrollLeft: t.pageXOffset,
		scrollTop: t.pageYOffset
	};
}
function Y(e) {
	return E(j(e)).left + re(e).scrollLeft;
}
function X(e) {
	var t = k(e), n = t.overflow, r = t.overflowX, i = t.overflowY;
	return /auto|scroll|overlay|hidden/.test(n + i + r);
}
function ie(e) {
	return [
		"html",
		"body",
		"#document"
	].indexOf(m(e)) >= 0 ? e.ownerDocument.body : _(e) && X(e) ? e : ie(M(e));
}
function Z(e, t) {
	t === void 0 && (t = []);
	var n = ie(e), r = n === e.ownerDocument?.body, i = h(n), a = r ? [i].concat(i.visualViewport || [], X(n) ? n : []) : n, o = t.concat(a);
	return r ? o : o.concat(Z(M(a)));
}
function ae(e) {
	return Object.assign({}, e, {
		left: e.x,
		top: e.y,
		right: e.x + e.width,
		bottom: e.y + e.height
	});
}
function oe(e, t, n) {
	return t === l ? ae(function(e, t) {
		var n = h(e), r = j(e), i = n.visualViewport, a = r.clientWidth, o = r.clientHeight, s = 0, c = 0;
		if (i) {
			a = i.width, o = i.height;
			var l = T();
			(l || !l && t === "fixed") && (s = i.offsetLeft, c = i.offsetTop);
		}
		return {
			width: a,
			height: o,
			x: s + Y(e),
			y: c
		};
	}(e, n)) : g(t) ? function(e, t) {
		var n = E(e, !1, t === "fixed");
		return n.top += e.clientTop, n.left += e.clientLeft, n.bottom = n.top + e.clientHeight, n.right = n.left + e.clientWidth, n.width = e.clientWidth, n.height = e.clientHeight, n.x = n.left, n.y = n.top, n;
	}(t, n) : ae(function(e) {
		var t = j(e), n = re(e), r = e.ownerDocument?.body, i = x(t.scrollWidth, t.clientWidth, r ? r.scrollWidth : 0, r ? r.clientWidth : 0), a = x(t.scrollHeight, t.clientHeight, r ? r.scrollHeight : 0, r ? r.clientHeight : 0), o = -n.scrollLeft + Y(e), s = -n.scrollTop;
		return k(r || t).direction === "rtl" && (o += x(t.clientWidth, r ? r.clientWidth : 0) - i), {
			width: i,
			height: a,
			x: o,
			y: s
		};
	}(j(e)));
}
function Q(e) {
	var t = e.reference, n = e.element, r = e.placement, a = r ? b(r) : null, o = r ? H(r) : null, l = t.x + t.width / 2 - n.width / 2, u = t.y + t.height / 2 - n.height / 2, d;
	switch (a) {
		case "top":
			d = {
				x: l,
				y: t.y - n.height
			};
			break;
		case G:
			d = {
				x: l,
				y: t.y + t.height
			};
			break;
		case q:
			d = {
				x: t.x + t.width,
				y: u
			};
			break;
		case i:
			d = {
				x: t.x - n.width,
				y: u
			};
			break;
		default: d = {
			x: t.x,
			y: t.y
		};
	}
	var f = a ? F(a) : null;
	if (f != null) {
		var p = f === "y" ? "height" : "width";
		switch (o) {
			case s:
				d[f] = d[f] - (t[p] / 2 - n[p] / 2);
				break;
			case c: d[f] = d[f] + (t[p] / 2 - n[p] / 2);
		}
	}
	return d;
}
function se(e, t) {
	t === void 0 && (t = {});
	var n = t, r = n.placement, i = r === void 0 ? e.placement : r, a = n.strategy, s = a === void 0 ? e.strategy : a, c = n.boundary, d = c === void 0 ? "clippingParents" : c, f = n.rootBoundary, p = f === void 0 ? l : f, h = n.elementContext, v = h === void 0 ? u : h, y = n.altBoundary, b = y !== void 0 && y, C = n.padding, w = C === void 0 ? 0 : C, T = R(typeof w == "number" ? z(w, o) : w), D = v === u ? "reference" : u, A = e.rects.popper, N = e.elements[b ? D : v], F = function(e, t, n, r) {
		var i = t === "clippingParents" ? function(e) {
			var t = Z(M(e)), n = ["absolute", "fixed"].indexOf(k(e).position) >= 0 && _(e) ? P(e) : e;
			return g(n) ? t.filter(function(e) {
				return g(e) && O(e, n) && m(e) !== "body";
			}) : [];
		}(e) : [].concat(t), a = [].concat(i, [n]), o = a[0], s = a.reduce(function(t, n) {
			var i = oe(e, n, r);
			return t.top = x(i.top, t.top), t.right = S(i.right, t.right), t.bottom = S(i.bottom, t.bottom), t.left = x(i.left, t.left), t;
		}, oe(e, o, r));
		return s.width = s.right - s.left, s.height = s.bottom - s.top, s.x = s.left, s.y = s.top, s;
	}(g(N) ? N : N.contextElement || j(e.elements.popper), d, p, s), I = E(e.elements.reference), L = Q({
		reference: I,
		element: A,
		placement: i
	}), B = ae(Object.assign({}, A, L)), V = v === u ? B : I, H = {
		top: F.top - V.top + T.top,
		bottom: V.bottom - F.bottom + T.bottom,
		left: F.left - V.left + T.left,
		right: V.right - F.right + T.right
	}, U = e.modifiersData.offset;
	if (v === u && U) {
		var W = U[i];
		Object.keys(H).forEach(function(e) {
			var t = [q, G].indexOf(e) >= 0 ? 1 : -1, n = ["top", G].indexOf(e) >= 0 ? "y" : "x";
			H[e] += W[n] * t;
		});
	}
	return H;
}
function ce(e, t) {
	t === void 0 && (t = {});
	var n = t, r = n.placement, i = n.boundary, a = n.rootBoundary, s = n.padding, c = n.flipVariations, l = n.allowedAutoPlacements, u = l === void 0 ? f : l, p = H(r), m = p ? c ? d : d.filter(function(e) {
		return H(e) === p;
	}) : o, h = m.filter(function(e) {
		return u.indexOf(e) >= 0;
	});
	h.length === 0 && (h = m);
	var g = h.reduce(function(t, n) {
		return t[n] = se(e, {
			placement: n,
			boundary: i,
			rootBoundary: a,
			padding: s
		})[b(n)], t;
	}, {});
	return Object.keys(g).sort(function(e, t) {
		return g[e] - g[t];
	});
}
function le(e) {
	if (b(e) === a) return [];
	var t = J(e);
	return [
		ne(e),
		t,
		ne(t)
	];
}
var ue = {
	name: "flip",
	enabled: !0,
	phase: "main",
	fn: function(e) {
		var t = e.state, n = e.options, r = e.name;
		if (!t.modifiersData[r]._skip) {
			for (var o = n.mainAxis, c = o === void 0 || o, l = n.altAxis, u = l === void 0 || l, d = n.fallbackPlacements, f = n.padding, p = n.boundary, m = n.rootBoundary, h = n.altBoundary, g = n.flipVariations, _ = g === void 0 || g, v = n.allowedAutoPlacements, y = t.options.placement, x = b(y) === y, S = d || (x || !_ ? [J(y)] : le(y)), C = [y].concat(S).reduce(function(e, n) {
				return e.concat(b(n) === a ? ce(t, {
					placement: n,
					boundary: p,
					rootBoundary: m,
					padding: f,
					flipVariations: _,
					allowedAutoPlacements: v
				}) : n);
			}, []), w = t.rects.reference, T = t.rects.popper, E = /* @__PURE__ */ new Map(), D = !0, O = C[0], k = 0; k < C.length; k++) {
				var A = C[k], j = b(A), M = H(A) === s, N = ["top", G].indexOf(j) >= 0, P = N ? "width" : "height", F = se(t, {
					placement: A,
					boundary: p,
					rootBoundary: m,
					altBoundary: h,
					padding: f
				}), I = N ? M ? q : i : M ? G : "top";
				w[P] > T[P] && (I = J(I));
				var L = J(I), R = [];
				if (c && R.push(F[j] <= 0), u && R.push(F[I] <= 0, F[L] <= 0), R.every(function(e) {
					return e;
				})) {
					O = A, D = !1;
					break;
				}
				E.set(A, R);
			}
			if (D) for (var z = _ ? 3 : 1, B = function(e) {
				var t = C.find(function(t) {
					var n = E.get(t);
					if (n) return n.slice(0, e).every(function(e) {
						return e;
					});
				});
				if (t) return O = t, "break";
			}, V = z; V > 0 && B(V) !== "break"; V--);
			t.placement !== O && (t.modifiersData[r]._skip = !0, t.placement = O, t.reset = !0);
		}
	},
	requiresIfExists: ["offset"],
	data: { _skip: !1 }
};
function de(e, t, n) {
	return n === void 0 && (n = {
		x: 0,
		y: 0
	}), {
		top: e.top - t.height - n.y,
		right: e.right - t.width + n.x,
		bottom: e.bottom - t.height + n.y,
		left: e.left - t.width - n.x
	};
}
function et(e) {
	return [
		"top",
		q,
		G,
		i
	].some(function(t) {
		return e[t] >= 0;
	});
}
var tt = {
	name: "hide",
	enabled: !0,
	phase: "main",
	requiresIfExists: ["preventOverflow"],
	fn: function(e) {
		var t = e.state, n = e.name, r = t.rects.reference, i = t.rects.popper, a = t.modifiersData.preventOverflow, o = se(t, { elementContext: "reference" }), s = se(t, { altBoundary: !0 }), c = de(o, r), l = de(s, i, a), u = et(c), d = et(l);
		t.modifiersData[n] = {
			referenceClippingOffsets: c,
			popperEscapeOffsets: l,
			isReferenceHidden: u,
			hasPopperEscaped: d
		}, t.attributes.popper = Object.assign({}, t.attributes.popper, {
			"data-popper-reference-hidden": u,
			"data-popper-escaped": d
		});
	}
}, nt = {
	name: "offset",
	enabled: !0,
	phase: "main",
	requires: ["popperOffsets"],
	fn: function(e) {
		var t = e.state, n = e.options, r = e.name, a = n.offset, o = a === void 0 ? [0, 0] : a, s = f.reduce(function(e, n) {
			return e[n] = function(e, t, n) {
				var r = b(e), a = [i, "top"].indexOf(r) >= 0 ? -1 : 1, o = typeof n == "function" ? n(Object.assign({}, t, { placement: e })) : n, s = o[0], c = o[1];
				return s ||= 0, c = (c || 0) * a, [i, q].indexOf(r) >= 0 ? {
					x: c,
					y: s
				} : {
					x: s,
					y: c
				};
			}(n, t.rects, o), e;
		}, {}), c = s[t.placement], l = c.x, u = c.y;
		t.modifiersData.popperOffsets != null && (t.modifiersData.popperOffsets.x += l, t.modifiersData.popperOffsets.y += u), t.modifiersData[r] = s;
	}
}, $ = {
	name: "popperOffsets",
	enabled: !0,
	phase: "read",
	fn: function(e) {
		var t = e.state, n = e.name;
		t.modifiersData[n] = Q({
			reference: t.rects.reference,
			element: t.rects.popper,
			placement: t.placement
		});
	},
	data: {}
}, rt = {
	name: "preventOverflow",
	enabled: !0,
	phase: "main",
	fn: function(e) {
		var t = e.state, n = e.options, r = e.name, a = n.mainAxis, o = a === void 0 || a, c = n.altAxis, l = c !== void 0 && c, u = n.boundary, d = n.rootBoundary, f = n.altBoundary, p = n.padding, m = n.tether, h = m === void 0 || m, g = n.tetherOffset, _ = g === void 0 ? 0 : g, v = se(t, {
			boundary: u,
			rootBoundary: d,
			padding: p,
			altBoundary: f
		}), y = b(t.placement), C = H(t.placement), w = !C, T = F(y), E = T === "x" ? "y" : "x", O = t.modifiersData.popperOffsets, k = t.rects.reference, A = t.rects.popper, j = typeof _ == "function" ? _(Object.assign({}, t.rects, { placement: t.placement })) : _, M = typeof j == "number" ? {
			mainAxis: j,
			altAxis: j
		} : Object.assign({
			mainAxis: 0,
			altAxis: 0
		}, j), N = t.modifiersData.offset ? t.modifiersData.offset[t.placement] : null, R = {
			x: 0,
			y: 0
		};
		if (O) {
			if (o) {
				var z = T === "y" ? "top" : i, B = T === "y" ? G : q, V = T === "y" ? "height" : "width", U = O[T], W = U + v[z], K = U - v[B], ee = h ? -A[V] / 2 : 0, J = C === s ? k[V] : A[V], te = C === s ? -A[V] : -k[V], ne = t.elements.arrow, re = h && ne ? D(ne) : {
					width: 0,
					height: 0
				}, Y = t.modifiersData["arrow#persistent"] ? t.modifiersData["arrow#persistent"].padding : L(), X = Y[z], ie = Y[B], Z = I(0, k[V], re[V]), ae = w ? k[V] / 2 - ee - Z - X - M.mainAxis : J - Z - X - M.mainAxis, oe = w ? -k[V] / 2 + ee + Z + ie + M.mainAxis : te + Z + ie + M.mainAxis, Q = t.elements.arrow && P(t.elements.arrow), ce = Q ? T === "y" ? Q.clientTop || 0 : Q.clientLeft || 0 : 0, le = N?.[T] ?? 0, ue = U + ae - le - ce, de = U + oe - le, et = I(h ? S(W, ue) : W, U, h ? x(K, de) : K);
				O[T] = et, R[T] = et - U;
			}
			if (l) {
				var tt = T === "x" ? "top" : i, nt = T === "x" ? G : q, $ = O[E], rt = E === "y" ? "height" : "width", it = $ + v[tt], at = $ - v[nt], ot = ["top", i].indexOf(y) !== -1, st = N?.[E] ?? 0, ct = ot ? it : $ - k[rt] - A[rt] - st + M.altAxis, lt = ot ? $ + k[rt] + A[rt] - st - M.altAxis : at, ut = h && ot ? function(e, t, n) {
					var r = I(e, t, n);
					return r > n ? n : r;
				}(ct, $, lt) : I(h ? ct : it, $, h ? lt : at);
				O[E] = ut, R[E] = ut - $;
			}
			t.modifiersData[r] = R;
		}
	},
	requiresIfExists: ["offset"]
}, it = {
	placement: "bottom",
	modifiers: [],
	strategy: "absolute"
};
function at() {
	return ![...arguments].some(function(e) {
		return !(e && typeof e.getBoundingClientRect == "function");
	});
}
function ot(e) {
	e === void 0 && (e = {});
	var t = e, n = t.defaultModifiers, r = n === void 0 ? [] : n, i = t.defaultOptions, a = i === void 0 ? it : i;
	return function(e, t, n) {
		n === void 0 && (n = a);
		var i = {
			placement: "bottom",
			orderedModifiers: [],
			options: Object.assign({}, it, a),
			modifiersData: {},
			elements: {
				reference: e,
				popper: t
			},
			attributes: {},
			styles: {}
		}, o = [], s = !1, c = {
			state: i,
			setOptions: function(n) {
				var s = typeof n == "function" ? n(i.options) : n;
				l(), i.options = Object.assign({}, a, i.options, s), i.scrollParents = {
					reference: g(e) ? Z(e) : e.contextElement ? Z(e.contextElement) : [],
					popper: Z(t)
				};
				var u = function(e) {
					var t = function(e) {
						var t = /* @__PURE__ */ new Map(), n = /* @__PURE__ */ new Set(), r = [];
						function i(e) {
							n.add(e.name), [].concat(e.requires || [], e.requiresIfExists || []).forEach(function(e) {
								if (!n.has(e)) {
									var r = t.get(e);
									r && i(r);
								}
							}), r.push(e);
						}
						return e.forEach(function(e) {
							t.set(e.name, e);
						}), e.forEach(function(e) {
							n.has(e.name) || i(e);
						}), r;
					}(e);
					return p.reduce(function(e, n) {
						return e.concat(t.filter(function(e) {
							return e.phase === n;
						}));
					}, []);
				}(function(e) {
					var t = e.reduce(function(e, t) {
						var n = e[t.name];
						return e[t.name] = n ? Object.assign({}, n, t, {
							options: Object.assign({}, n.options, t.options),
							data: Object.assign({}, n.data, t.data)
						}) : t, e;
					}, {});
					return Object.keys(t).map(function(e) {
						return t[e];
					});
				}([].concat(r, i.options.modifiers)));
				return i.orderedModifiers = u.filter(function(e) {
					return e.enabled;
				}), i.orderedModifiers.forEach(function(e) {
					var t = e.name, n = e.options, r = n === void 0 ? {} : n, a = e.effect;
					if (typeof a == "function") {
						var s = a({
							state: i,
							name: t,
							instance: c,
							options: r
						});
						o.push(s || function() {});
					}
				}), c.update();
			},
			forceUpdate: function() {
				if (!s) {
					var e = i.elements, t = e.reference, n = e.popper;
					if (at(t, n)) {
						i.rects = {
							reference: function(e, t, n) {
								n === void 0 && (n = !1);
								var r = _(t), i = _(t) && function(e) {
									var t = e.getBoundingClientRect(), n = C(t.width) / e.offsetWidth || 1, r = C(t.height) / e.offsetHeight || 1;
									return n !== 1 || r !== 1;
								}(t), a = j(t), o = E(e, i, n), s = {
									scrollLeft: 0,
									scrollTop: 0
								}, c = {
									x: 0,
									y: 0
								};
								return (r || !r && !n) && ((m(t) !== "body" || X(a)) && (s = t === h(t) || !_(t) ? re(t) : {
									scrollLeft: t.scrollLeft,
									scrollTop: t.scrollTop
								}), _(t) ? (c = E(t, !0), c.x += t.clientLeft, c.y += t.clientTop) : a && (c.x = Y(a))), {
									x: o.left + s.scrollLeft - c.x,
									y: o.top + s.scrollTop - c.y,
									width: o.width,
									height: o.height
								};
							}(t, P(n), i.options.strategy === "fixed"),
							popper: D(n)
						}, i.reset = !1, i.placement = i.options.placement, i.orderedModifiers.forEach(function(e) {
							return i.modifiersData[e.name] = Object.assign({}, e.data);
						});
						for (var r = 0; r < i.orderedModifiers.length; r++) if (i.reset === !0) i.reset = !1, r = -1;
						else {
							var a = i.orderedModifiers[r], o = a.fn, l = a.options, u = l === void 0 ? {} : l, d = a.name;
							typeof o == "function" && (i = o({
								state: i,
								options: u,
								name: d,
								instance: c
							}) || i);
						}
					}
				}
			},
			update: function(e) {
				var t;
				return function() {
					return t ||= new Promise(function(n) {
						Promise.resolve().then(function() {
							t = void 0, n(e());
						});
					});
				};
			}(function() {
				return new Promise(function(e) {
					c.forceUpdate(), e(i);
				});
			}),
			destroy: function() {
				l(), s = !0;
			}
		};
		if (!at(e, t)) return c;
		c.setOptions(n).then(function(e) {
			!s && n.onFirstUpdate && n.onFirstUpdate(e);
		});
		function l() {
			o.forEach(function(e) {
				return e();
			}), o = [];
		}
		return c;
	};
}
ot();
var st = ot({ defaultModifiers: [
	r,
	$,
	n,
	e,
	nt,
	ue,
	rt,
	t,
	tt
] }), ct = (e) => Object.prototype.toString.call(e) === "[object String]", lt = (e) => typeof e == "object" && !Array.isArray(e) && e !== null, ut = (e, t) => lt(e) ? (Object.keys(t).forEach((n) => e[n] = lt(t[n]) ? ut(e[n] || {}, t[n]) : t[n]), e) : t;
function dt(e, { target: t = "#placekit", ...n } = {}) {
	let r = ct(t) ? document.querySelector(t) : t;
	if (!r) throw "Error: target not found.";
	if (r.tagName !== "INPUT" || !["text", "search"].includes(r.getAttribute("type"))) throw "Error: target must be an HTML input of type \"text\" or \"search\".";
	let i = V(e), a = /* @__PURE__ */ new Map(), o = [], s = null, c = null, l = null, u = !1, d = {}, f = {
		empty: !r.value,
		dirty: !1,
		freeForm: !0,
		geolocation: !1,
		countryMode: !1
	}, p = {
		panel: {
			className: "",
			offset: 4,
			strategy: "absolute",
			flip: !1
		},
		format: {
			flag: (e) => `<img class="pka-flag" src="https://flagcdn.com/64x48/${e?.toLowerCase()}.png" alt="${e}" loading="lazy" />`,
			icon: (e, t) => `<span class="pka-icon pka-icon-${e}" role="img" aria-label="${t || "icon"}"></span>`,
			sub: (e) => {
				switch (e.type) {
					case "administrative": return [e.country].filter((e) => e).join(" ");
					case "city": return [e.zipcode.sort()[0], e.country].filter((e) => e).join(" ");
					case "country": return "";
					case "county": return [e.administrative, e.country].filter((e) => e).join(" ");
					default: return [e.city, e.county].filter((e) => e).join(", ");
				}
			},
			noResults: (e) => `No results for ${e}`,
			value: (e) => e.name,
			applySuggestion: "Apply suggestion",
			suggestions: "Address suggestions",
			changeCountry: "Change country",
			cancel: "Cancel"
		},
		countryAutoFill: !0,
		countrySelect: !0
	};
	r.setAttribute("autocomplete", "off"), r.setAttribute("aria-autocomplete", "list"), r.setAttribute("aria-expanded", !1), r.setAttribute("role", "combobox");
	let m = document.createElement("div");
	m.classList.add("pka-panel"), m.innerHTML = `
    <div class="pka-panel-loading" role="progressbar" aria-hidden="true">${p.format.icon("loading")}</div>
    <div class="pka-panel-suggestions" role="listbox" aria-label="${p.format.suggestions}"></div>
    <div class="pka-panel-footer">
      <div class="pka-panel-country">
        <input type="checkbox" id="pka-panel-country-mode" class="pka-sr-only" />
        <label for="pka-panel-country-mode" class="pka-panel-country-open" aria-label="${p.format.changeCountry}">
        </label>
        <label for="pka-panel-country-mode" class="pka-panel-country-close">
          ${p.format.icon("cancel")}
          <span class="pka-panel-country-label">${p.format.cancel}</span>
        </label>
      </div>
      <div class="pka-panel-credits">
        <span class="pka-panel-credits-text">Powered by</span>
        <a href="https://placekit.io/?utm_source=${encodeURI(window.location.hostname)}" target="_blank" class="pka-panel-credits-link" aria-label="PlaceKit.io">
          <svg viewBox="0 0 98 24" fill-rule="evenodd" fill="currentColor" height="14">
            <path d="M10.618 20.336a.506.506 0 0 1 .558-.414 8.009 8.009 0 0 0 1.867 0 .506.506 0 0 1 .557.414l.177 1a.504.504 0 0 1-.435.59 10.227 10.227 0 0 1-2.465 0 .51.51 0 0 1-.434-.59l.175-1Zm-6.577-5.521a.506.506 0 0 1 .639.28 8.12 8.12 0 0 0 2.971 3.542.504.504 0 0 1 .164.675c-.152.268-.35.612-.507.884a.508.508 0 0 1-.71.174 10.181 10.181 0 0 1-3.807-4.539.502.502 0 0 1 .293-.665c.294-.109.667-.245.957-.351Zm15.5.281a.504.504 0 0 1 .637-.278c.29.103.664.239.958.346a.503.503 0 0 1 .295.668 10.19 10.19 0 0 1-3.811 4.536.5.5 0 0 1-.707-.174c-.158-.27-.357-.614-.511-.88a.508.508 0 0 1 .165-.679 8.107 8.107 0 0 0 2.974-3.539Zm-11.003-.391-.008-.007a5.064 5.064 0 0 1 0-7.158 5.064 5.064 0 0 1 7.158 0 5.064 5.064 0 0 1 .001 7.157l.006.007-2.863 2.864a1.013 1.013 0 0 1-1.432 0l-2.862-2.863Zm3.575-5.601a2.015 2.015 0 0 1 0 4.028 2.015 2.015 0 0 1 0-4.028Zm9.023-.511a.507.507 0 0 1 .656.324c.236.775.382 1.591.426 2.433a.504.504 0 0 1-.505.527c-.312.002-.709.002-1.016.002a.507.507 0 0 1-.505-.481 7.986 7.986 0 0 0-.321-1.833.505.505 0 0 1 .31-.623l.955-.349Zm-18.707.324a.505.505 0 0 1 .654-.323c.295.106.667.242.956.347.253.092.39.367.311.624a7.988 7.988 0 0 0-.323 1.833.505.505 0 0 1-.504.479c-.308.002-.704.002-1.017.002a.508.508 0 0 1-.505-.529c.044-.842.191-1.658.428-2.433Zm11.349-6.499a.504.504 0 0 1 .607-.406 10.143 10.143 0 0 1 5.128 2.967.507.507 0 0 1-.049.726c-.238.203-.542.458-.778.656a.506.506 0 0 1-.697-.045 8.071 8.071 0 0 0-4.001-2.315.504.504 0 0 1-.385-.579c.051-.304.12-.695.175-1.004Zm-3.942-.404a.502.502 0 0 1 .604.405c.056.308.125.699.179 1.003a.506.506 0 0 1-.387.581 8.07 8.07 0 0 0-4.003 2.312.504.504 0 0 1-.694.044c-.237-.196-.541-.451-.781-.653a.506.506 0 0 1-.049-.728 10.136 10.136 0 0 1 5.131-2.964Z" />
            <path d="M30.315 20.5v-5.028c.597.868 1.483 1.321 2.55 1.321 2.496 0 4.087-1.845 4.087-5.137 0-3.165-1.555-5.1-4.087-5.1-1.067 0-1.935.489-2.55 1.375V6.828H28V20.5h2.315Zm61.146-6.999c0 2.17.94 3.292 2.911 3.292.633 0 1.158-.109 1.411-.236v-1.7h-.434c-1.284 0-1.573-.542-1.573-1.555V8.618h2.043v-1.79h-2.043V4.603h-2.315v2.225h-1.248v1.79h1.248v4.883Zm-28.412-3.237c-.326-2.478-2.062-3.708-4.268-3.708-2.785 0-4.576 1.845-4.576 5.137 0 3.146 1.736 5.1 4.594 5.1 2.188 0 3.888-1.14 4.322-3.563h-2.333c-.235 1.103-.94 1.646-1.935 1.646-1.465 0-2.26-1.14-2.26-3.183 0-2.08.759-3.22 2.188-3.22.976 0 1.736.525 1.953 1.791h2.315Zm-17.018-.253c.145-.923.741-1.538 1.845-1.538 1.284 0 1.88.67 1.88 1.917v.236c-1.627.018-2.875.126-4.159.56-1.483.488-2.225 1.483-2.225 2.803 0 1.863 1.357 2.804 3.256 2.804 1.157 0 2.351-.471 3.146-1.592.019.525.073.995.199 1.32h2.406c-.181-.506-.29-1.175-.29-2.369V10.39c0-2.242-1.374-3.834-4.069-3.834-2.441 0-4.015 1.303-4.322 3.455h2.333Zm27.905 3.345h-2.441c-.308 1.031-1.049 1.538-2.134 1.538-1.411 0-2.225-.977-2.333-2.749h6.836v-.543c0-3.129-1.754-5.046-4.594-5.046-2.821 0-4.63 1.845-4.63 5.137 0 3.164 1.791 5.1 4.721 5.1 2.315 0 4.051-1.194 4.575-3.437Zm12.425 3.165h2.315V6.828h-2.315v9.693Zm-47.365 0h2.315V3.5h-2.315v13.021Zm36.966 0h2.315v-4.684l3.653 4.684h2.839l-4.178-5.389 3.907-4.304h-2.713l-3.508 4.051V3.5h-2.315v13.021Zm-30.257-2.658c0-.977.76-1.754 4.051-1.809v.416c0 1.447-1.103 2.604-2.532 2.604-.94 0-1.519-.47-1.519-1.211Zm-13.256-5.39c1.356 0 2.116 1.14 2.116 3.183 0 2.08-.742 3.22-2.116 3.22-1.356 0-2.134-1.158-2.134-3.22 0-2.061.741-3.183 2.134-3.183Zm36.821-.018c1.212 0 1.953.796 2.17 2.243h-4.358c.217-1.465.958-2.243 2.188-2.243Zm17.091-2.712h2.315V3.5h-2.315v2.243Z" />
          </svg>
        </a>
      </div>
    </div>
  `, document.body.append(m);
	let h = m.querySelector(".pka-panel-loading"), g = m.querySelector(".pka-panel-suggestions"), _ = m.querySelector("#pka-panel-country-mode"), v = st(r, m);
	function y(e, ...t) {
		a.has(e) && a.get(e).apply(d, t);
	}
	function b(e, t = !1) {
		if (!lt(e)) throw "TypeError: setState first argument must be a key/value object.";
		let n = !1;
		for (let r in f) r in e && e[r] !== f[r] && (f[r] = e[r], n = !0, t || y(r, f[r]));
		n && y("state", f);
	}
	function x(e, { notify: t = !1, focus: n = !0 } = {}) {
		ct(e) && (Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, "value").set.call(r, e), b({ empty: !r.value }), t && (s = null, r.dispatchEvent(new Event("input", { bubbles: !0 })), r.dispatchEvent(new Event("change", { bubbles: !0 }))), n && r.focus());
	}
	function S() {
		x("", {
			notify: !0,
			focus: !0
		}), w(!1), f.geolocation ? j() : o = [];
	}
	function C(e = !1) {
		s !== null && (x(s, { focus: !1 }), e && (s = null));
	}
	function w(e) {
		let t = m.classList.contains("pka-open"), n = e === void 0 ? !t : e;
		m.classList.toggle("pka-open", n), r.setAttribute("aria-expanded", n), t !== n && (n || T(), y(n ? "open" : "close"));
	}
	function T() {
		m.querySelectorAll("[role=\"option\"]").forEach((e) => e.classList.remove("pka-active"));
	}
	function E(e) {
		s === null && (s = r.value);
		let t = Array.from(g.children), n = t.findIndex((e) => e.classList.contains("pka-active"));
		T();
		let i = t.length + 1, a = (n + 1 + e + i) % i;
		if (a === 0) C();
		else {
			let e = t[a - 1];
			e.classList.add("pka-active"), g.scrollTo({ top: e.offsetTop }), x(p.format.value(o[a - 1]));
		}
	}
	function D(e) {
		let t = Array.from(g.children);
		if (e === void 0 && (e = t.findIndex((e) => e.classList.contains("pka-active"))), !t[e]) return;
		let n = o[e];
		f.countryMode ? (M(n), N(!1)) : (t.forEach((t, n) => {
			t.classList.toggle("pka-selected", n === e), t.setAttribute("aria-selected", n === e);
		}), x(p.format.value(n), { notify: !0 }), b({
			dirty: !0,
			freeForm: !1
		}), w(!1), y("pick", r.value, n, e));
	}
	let O;
	function k(e) {
		clearTimeout(O), h.setAttribute("aria-hidden", !0), e && (O = setTimeout(() => {
			h.setAttribute("aria-hidden", !1);
		}, 300));
	}
	let A = 0;
	async function j() {
		let e = ++A;
		s = null;
		let t = r.value;
		b({
			empty: !t,
			dirty: !0,
			freeForm: !0
		}), k(!0), _.disabled || await P();
		let n = u ? ["city", "country"] : ["country"];
		i.search(t, {
			countries: l ? [l.countrycode] : p.countries,
			types: f.countryMode ? ["country"] : p.types,
			maxResults: f.countryMode ? 20 : p.maxResults
		}).then(({ results: i }) => {
			e === A && k(!1), r.value === t && (o = i, g.innerHTML = i.length > 0 ? i.map((e) => `
        <div class="pka-panel-suggestion" role="option" tabindex="-1" aria-selected="false">
          ${n.includes(e.type) ? p.format.flag(e.countrycode) : p.format.icon(e.type || "pin", e.type)}
          <span class="pka-panel-suggestion-label">
            <span class="pka-panel-suggestion-label-name">${e.highlight}</span>
            <span class="pka-panel-suggestion-label-sub">${p.format.sub(e)}</span>
          </span>
          <button type="button" class="pka-panel-suggestion-action" aria-label="${p.format.applySuggestion}" />
        </div>
      `).join("") : `
        <div class="pka-panel-suggestion" role="option" tabindex="-1" aria-selected="false" aria-disabled="true">
          ${p.format.icon("noresults")}
          <span class="pka-panel-suggestion-label">
            <span class="pka-panel-suggestion-label-name">
              ${p.format.noResults?.call ? p.format.noResults(t) : p.format.noResults}
            </span>
          </span>
        </div>
      `, v.update(), y("results", t, i));
		}).catch((t) => {
			e === A && k(!1), y("error", t);
		});
	}
	function M(e) {
		m.querySelector(".pka-panel-country-open").innerHTML = e === null ? "" : `
      ${p.format.flag(e.countrycode)}
      <span class="pka-panel-country-label">${e.name}</span>
      ${p.format.icon("switch")}
    `, e?.countrycode !== l?.countrycode && (l = e, y("countryChange", l));
	}
	function N(e) {
		_.checked = !_.disabled && (e === void 0 ? !_.checked : e), b({ countryMode: _.checked }), f.countryMode ? (c = r.value, x(l.name), r.select(), j()) : c !== null && (x(c), c = null, j());
	}
	function P() {
		return l ? Promise.resolve(l) : i.reverse({
			maxResults: 1,
			types: ["country"]
		}).then(({ results: e }) => e.length ? (M(e[0]), e[0]) : null).catch((e) => y("error", e));
	}
	function F(e) {
		e instanceof InputEvent && (w(!!r.value.trim() || f.countryMode), j());
	}
	function I() {
		!f.dirty && r.value ? (w(!0), j()) : w(!!r.value.trim() || f.geolocation || f.countryMode);
	}
	function L(e) {
		![r, m].includes(e.target) && !m.contains(e.target) && (w(!1), C(!0));
	}
	function R(e) {
		if (r === document.activeElement) {
			let t = m.classList.contains("pka-open");
			switch (e.key) {
				case "Up":
				case "ArrowUp":
					t && (e.preventDefault(), e.altKey ? w(!1) : E(-1));
					break;
				case "Down":
				case "ArrowDown":
					o.length > 0 && (t ? e.altKey || (e.preventDefault(), E(1)) : (e.preventDefault(), w(!0)));
					break;
				case "Enter":
					t && (e.preventDefault(), D());
					break;
				case "Esc":
				case "Escape":
					e.preventDefault(), t ? f.countryMode ? N(!1) : (w(!1), C(!0)) : S();
					break;
				case "Tab": w(!1);
			}
		}
	}
	function z() {
		window.requestAnimationFrame(() => {
			m.style.width = `${r.offsetWidth}px`, v.update();
		});
	}
	m.addEventListener("mousemove", (e) => {
		(e.movementX || e.movementY) && (T(), e.target.closest("[role=\"option\"]")?.classList.add("pka-active"));
	}), m.addEventListener("click", (e) => {
		let t = e.target.closest("[role=\"option\"]");
		if (!t) return;
		e.stopPropagation();
		let n = Array.from(g.children).indexOf(t);
		if (e.target.closest(".pka-panel-suggestion-action")) {
			let e = o[n];
			e && (x(`${p.format.value(e)} `, { notify: !0 }), b({
				dirty: !0,
				freeForm: !1
			}));
		} else D(n);
	}), _.addEventListener("change", (e) => {
		N(e.target.checked);
	}), r.addEventListener("input", F), r.addEventListener("click", I), r.addEventListener("focus", I), window.addEventListener("click", L), window.addEventListener("keydown", R), z();
	let B = new ResizeObserver(z);
	function H(e = {}) {
		delete e.target;
		let { panel: t, format: n, countryAutoFill: a, countrySelect: o, ...s } = ut(p, e);
		i.configure(s), m.setAttribute("class", `pka-panel ${p.panel.className}`.trim()), v.setOptions({
			placement: "bottom-start",
			strategy: p.panel.strategy,
			modifiers: [{
				name: "flip",
				enabled: p.panel.flip
			}, {
				name: "offset",
				options: { offset: [0, p.panel.offset] }
			}]
		});
		let c = p.types?.join(",").toLowerCase() ?? "";
		_.disabled = p.countries || !p.countrySelect || c === "country", m.querySelector(".pka-panel-country").setAttribute("aria-hidden", _.disabled), u = !p.countries && !p.countrySelect && [
			"city",
			"city,country",
			"country,city",
			"country"
		].includes(c), p.countryAutoFill && c === "country" && !f.dirty && !r.value.trim() && P().then((e) => {
			x(e.name, {
				notify: !0,
				focus: !1
			}), b({ freeForm: !1 }), y("pick", e.name, e, 0);
		});
	}
	return B.observe(r), H(n), Object.defineProperty(d, "input", { get: () => r }), Object.defineProperty(d, "options", { get: () => ({
		target: t,
		...p,
		...i.options
	}) }), Object.defineProperty(d, "handlers", { get: () => Object.fromEntries(a) }), Object.defineProperty(d, "state", { get: () => f }), d.setValue = (e, t = !1) => (x(e, {
		notify: t,
		focus: !1
	}), d), d.clear = S, d.on = (e, t) => {
		if (!ct(e)) throw "Error: first argument 'event' must be a string.";
		if (t !== void 0 && !t.call) throw "Error: second argument 'handler' must be a function if defined.";
		return t ? a.set(e, t) : a.has(e) && a.delete(e), d;
	}, d.open = () => (w(!0), d), d.close = () => (w(!1), d), d.configure = (e = {}) => (H(e), d), d.requestGeolocation = (e = {}) => i.requestGeolocation(e).then((e) => (b({ geolocation: !0 }, !0), y("geolocation", !0, e), M(null), r.focus(), j(), e)).catch((e) => {
		b({ geolocation: !1 }, !0), y("geolocation", !1, void 0, e.message);
	}), d.clearGeolocation = () => (i.clearGeolocation(), b({ geolocation: !1 }), d), d.destroy = () => {
		r.removeEventListener("input", F), r.removeEventListener("click", I), r.removeEventListener("focus", I), window.removeEventListener("keydown", R), window.removeEventListener("click", L), B.unobserve(r), m.remove();
	}, d;
}
export { dt as default };
