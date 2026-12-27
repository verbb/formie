// \0rolldown/runtime.js
var S = Object.create, oe = Object.defineProperty, se = Object.getOwnPropertyDescriptor, ue = Object.getOwnPropertyNames, i = Object.getPrototypeOf, a = Object.prototype.hasOwnProperty, o = (e, t, n, r) => {
	if (t && typeof t == "object" || typeof t == "function") for (let i of ue(t)) !a.call(e, i) && i !== n && (r = se(t, i), oe(e, i, {
		get: r && r.get && !r.configurable ? r.get : () => t[i],
		enumerable: !r || r.enumerable
	}));
	return e;
}, 
// src/calculations.ts
s = /* @__PURE__ */ ((e, t, n) => (n = e == null ? {} : S(i(e)), o(oe(n, "default", {
	value: e,
	enumerable: !0
}), e)))((/* @__PURE__ */ ((e, t) => () => (t || (e((t = { exports: {} }).exports, t, t.exports), e = null), t.exports))(((e, t, n) => {
	var r;
	(function(n, i) {
		typeof e == "object" && t !== void 0 ? i(e) : typeof r == "function" && r.amd ? r(["exports"], i) : i((n = typeof globalThis < "u" ? globalThis : n || self).ExpressionLanguage = {});
	})(n, function(e) {
		var t;
		function n(e, t, n) {
			return (t = function(e) {
				var t = function(e, t) {
					if (typeof e != "object" || !e) return e;
					var n = e[Symbol.toPrimitive];
					if (n !== void 0) {
						var r = n.call(e, t);
						if (typeof r != "object") return r;
						throw TypeError("@@toPrimitive must return a primitive value.");
					}
					return String(e);
				}(e, "string");
				return typeof t == "symbol" ? t : t + "";
			}(t)) in e ? Object.defineProperty(e, t, {
				value: n,
				enumerable: !0,
				configurable: !0,
				writable: !0
			}) : e[t] = n, e;
		}
		let r = function(e, t) {
			if (e.length === 0) return t.length;
			if (t.length === 0) return e.length;
			let n, r, i = [];
			for (n = 0; n <= t.length; n++) i[n] = [n];
			for (r = 0; r <= e.length; r++) i[0] === void 0 && (i[0] = []), i[0][r] = r;
			for (n = 1; n <= t.length; n++) for (r = 1; r <= e.length; r++) t.charAt(n - 1) === e.charAt(r - 1) ? i[n][r] = i[n - 1][r - 1] : i[n][r] = Math.min(i[n - 1][r - 1] + 1, Math.min(i[n][r - 1] + 1, i[n - 1][r] + 1));
			return i[t.length] === void 0 && (i[t.length] = []), i[t.length][e.length];
		};
		class i extends Error {
			constructor(e, t, n, r, i) {
				super(e), this.name = "SyntaxError", this.cursor = t, this.expression = n, this.subject = r, this.proposals = i;
			}
			toString() {
				let e = `${this.name}: ${this.message} around position ${this.cursor}`;
				if (this.expression && (e += ` for expression \`${this.expression}\``), e += ".", this.subject && this.proposals) {
					let t = 2 ** 53 - 1, n = null;
					for (let e of this.proposals) {
						let i = r(this.subject, e);
						i < t && (n = e, t = i);
					}
					n !== null && t < 3 && (e += ` Did you mean "${n}"?`);
				}
				return e;
			}
		}
		class a {
			constructor(e, t) {
				n(this, "next", () => {
					if (this.position += 1, this.tokens[this.position] === void 0) throw new i("Unexpected end of expression", this.last.cursor, this.expression);
				}), n(this, "expect", (e, t, n) => {
					let r = this.current;
					if (!r.test(e, t)) {
						let a = "";
						n && (a = n + ". ");
						let o = "";
						throw t && (o = ` with value "${t}"`), a += `Unexpected token "${r.type}" of value "${r.value}" ("${e}" expected${o})`, new i(a, r.cursor, this.expression);
					}
					this.next();
				}), n(this, "isEOF", () => o.EOF_TYPE === this.current.type), n(this, "isEqualTo", (e) => {
					if (e == null || !(e instanceof a) || e.tokens.length !== this.tokens.length) return !1;
					let t = e.position;
					e.position = 0;
					let n = !0;
					for (let t of this.tokens) {
						if (!e.current.isEqualTo(t)) {
							n = !1;
							break;
						}
						e.position < e.tokens.length - 1 && e.next();
					}
					return e.position = t, n;
				}), n(this, "diff", (e) => {
					let t = [];
					if (!this.isEqualTo(e)) {
						let n = 0, r = e.position;
						e.position = 0;
						for (let r of this.tokens) {
							let i = r.diff(e.current);
							i.length > 0 && t.push({
								index: n,
								diff: i
							}), e.position < e.tokens.length - 1 && e.next(), n++;
						}
						e.position = r;
					}
					return t;
				}), this.expression = e, this.position = 0, this.tokens = t;
			}
			get current() {
				return this.tokens[this.position];
			}
			get last() {
				return this.tokens[this.position - 1];
			}
			toString() {
				return this.tokens.join("\n");
			}
		}
		class o {
			constructor(e, t, r) {
				n(this, "test", (e, t = null) => this.type === e && (t === null || this.value === t)), n(this, "isEqualTo", (e) => e != null && e instanceof o && e.value == this.value && e.type === this.type && e.cursor === this.cursor), n(this, "diff", (e) => {
					let t = [];
					return this.isEqualTo(e) || (e.value !== this.value && t.push(`Value: ${e.value} != ${this.value}`), e.cursor !== this.cursor && t.push(`Cursor: ${e.cursor} != ${this.cursor}`), e.type !== this.type && t.push(`Type: ${e.type} != ${this.type}`)), t;
				}), this.value = t, this.type = e, this.cursor = r;
			}
			toString() {
				return `${this.cursor} [${this.type}] ${this.value}`;
			}
		}
		function s(e) {
			let t = 0, n = [], r = [], s = (e = e.replace(/\r|\n|\t|\v|\f/g, " ")).length;
			for (; t < s;) {
				if (e[t] === " ") {
					++t;
					continue;
				}
				if (e.substr(t, 2) === "/*") {
					let n = e.indexOf("*/", t + 2);
					if (n === -1) {
						t = s;
						break;
					}
					t = n + 2;
					continue;
				}
				let a = c(e.substr(t));
				if (a !== null) {
					let e = a.length, r = a.replace(/_/g, "");
					a = r.indexOf(".") === -1 && r.indexOf("e") === -1 && r.indexOf("E") === -1 ? parseInt(r, 10) : parseFloat(r), n.push(new o(o.NUMBER_TYPE, a, t + 1)), t += e;
				} else if ("([{".indexOf(e[t]) >= 0) r.push([e[t], t]), n.push(new o(o.PUNCTUATION_TYPE, e[t], t + 1)), ++t;
				else if (")]}".indexOf(e[t]) >= 0) {
					if (r.length === 0) throw new i(`Unexpected "${e[t]}"`, t, e);
					let [a, s] = r.pop(), c = a.replace("(", ")").replace("{", "}").replace("[", "]");
					if (e[t] !== c) throw new i(`Unclosed "${a}"`, s, e);
					n.push(new o(o.PUNCTUATION_TYPE, e[t], t + 1)), ++t;
				} else {
					let r = d(e.substr(t));
					if (r !== null) n.push(new o(o.STRING_TYPE, r.captured, t + 1)), t += r.length;
					else if (e.substr(t, 2) === "\\\\") n.push(new o(o.PUNCTUATION_TYPE, "\\", t + 1)), t += 2;
					else {
						let r = n.length > 0 ? n[n.length - 1] : null;
						if (r && r.type === o.PUNCTUATION_TYPE && (r.value === "." || r.value === "?.")) {
							let r = h(e.substr(t));
							if (r) n.push(new o(o.NAME_TYPE, r, t + 1)), t += r.length;
							else {
								let r = m(e.substr(t));
								if (r) n.push(new o(o.OPERATOR_TYPE, r, t + 1)), t += r.length;
								else if (e.substr(t, 2) === "?." || e.substr(t, 2) === "??") n.push(new o(o.PUNCTUATION_TYPE, e.substr(t, 2), t + 1)), t += 2;
								else {
									if (!(".,?:".indexOf(e[t]) >= 0)) throw new i(`Unexpected character "${e[t]}"`, t, e);
									n.push(new o(o.PUNCTUATION_TYPE, e[t], t + 1)), ++t;
								}
							}
						} else {
							let r = m(e.substr(t));
							if (r) n.push(new o(o.OPERATOR_TYPE, r, t + 1)), t += r.length;
							else if (e.substr(t, 2) === "?." || e.substr(t, 2) === "??") n.push(new o(o.PUNCTUATION_TYPE, e.substr(t, 2), t + 1)), t += 2;
							else if (".,?:".indexOf(e[t]) >= 0) n.push(new o(o.PUNCTUATION_TYPE, e[t], t + 1)), ++t;
							else {
								let r = h(e.substr(t));
								if (!r) throw new i(`Unexpected character "${e[t]}"`, t, e);
								n.push(new o(o.NAME_TYPE, r, t + 1)), t += r.length;
							}
						}
					}
				}
			}
			if (n.push(new o(o.EOF_TYPE, null, t + 1)), r.length > 0) {
				let [t, n] = r.pop();
				throw new i(`Unclosed "${t}"`, n, e);
			}
			return new a(e, n);
		}
		function c(e) {
			let t = null, n = e.match(/^(?:((?:\d(?:_?\d)*)\.(?:\d(?:_?\d)*)|\.(?:\d(?:_?\d)*)|(?:\d(?:_?\d)*))(?:[eE][+-]?\d(?:_?\d)*)?)/);
			return n && n.length > 0 && (t = n[0]), t;
		}
		n(o, "EOF_TYPE", "end of expression"), n(o, "NAME_TYPE", "name"), n(o, "NUMBER_TYPE", "number"), n(o, "STRING_TYPE", "string"), n(o, "OPERATOR_TYPE", "operator"), n(o, "PUNCTUATION_TYPE", "punctuation");
		let l = /^"([^"\\]*(?:\\.[^"\\]*)*)"|'([^'\\]*(?:\\.[^'\\]*)*)'/s;
		function u(e, t) {
			return t === "\"" ? e = e.replace(/\\\"/g, "\"") : t === "'" && (e = e.replace(/\\'/g, "'")), e = e.replace(/\\\\/g, "\\");
		}
		function d(e) {
			let t = null;
			if (["'", "\""].indexOf(e.substr(0, 1)) === -1) return t;
			let n = l.exec(e);
			return n !== null && n.length > 0 && (t = n[1] === void 0 ? { captured: u(n[2], "'") } : { captured: u(n[1], "\"") }, t.length = n[0].length), t;
		}
		let f = /* @__PURE__ */ "&&,and,||,or,+,-,**,*,/,%,&,|,^,>>,<<,===,!==,!=,==,<=,>=,<,>,contains,matches,starts with,ends with,not in,in,not,!,xor,~,..".split(","), p = [
			"and",
			"or",
			"matches",
			"contains",
			"starts with",
			"ends with",
			"not in",
			"in",
			"not",
			"xor"
		];
		function m(e) {
			let t = null;
			for (let n of f) if (e.substr(0, n.length) === n) {
				p.indexOf(n) >= 0 ? e.substr(0, n.length + 1) === n + " " && (t = n) : t = n;
				break;
			}
			return t;
		}
		function h(e) {
			let t = null, n = e.match(/^[a-zA-Z_\x7f-\xff][a-zA-Z0-9_\x7f-\xff]*/);
			return n && n.length > 0 && (t = n[0]), t;
		}
		function g(e) {
			return /boolean|number|string/.test(typeof e);
		}
		function _(e, t) {
			var n = "", r = [], i = 0, a = 0, o = "", s = "", c = "", l = "", u = "", d = 0, f = 0, p = 0, m = 0, h = 0, g = [], _ = "", v = /%([\dA-Fa-f]+)/g, y = function(e, t) {
				return (e += "").length < t ? Array(++t - e.length).join("0") + e : e;
			};
			for (i = 0; i < t.length; i++) if (o = t.charAt(i), s = t.charAt(i + 1), o === "\\" && s && /\d/.test(s)) {
				if (m = i + (p = (c = t.slice(i + 1).match(/^\d+/)[0]).length) + 1, t.charAt(m) + t.charAt(m + 1) === "..") {
					if (d = c.charCodeAt(0), /\\\d/.test(t.charAt(m + 2) + t.charAt(m + 3))) l = t.slice(m + 3).match(/^\d+/)[0], i += 1;
					else {
						if (!t.charAt(m + 2)) throw Error("Range with no end point");
						l = t.charAt(m + 2);
					}
					if ((f = l.charCodeAt(0)) > d) for (a = d; a <= f; a++) r.push(String.fromCharCode(a));
					else r.push(".", c, l);
					i += l.length + 2;
				} else u = String.fromCharCode(parseInt(c, 8)), r.push(u);
				i += p;
			} else if (s + t.charAt(i + 2) === "..") {
				if (d = (c = o).charCodeAt(0), /\\\d/.test(t.charAt(i + 3) + t.charAt(i + 4))) l = t.slice(i + 4).match(/^\d+/)[0], i += 1;
				else {
					if (!t.charAt(i + 3)) throw Error("Range with no end point");
					l = t.charAt(i + 3);
				}
				if ((f = l.charCodeAt(0)) > d) for (a = d; a <= f; a++) r.push(String.fromCharCode(a));
				else r.push(".", c, l);
				i += l.length + 2;
			} else r.push(o);
			for (i = 0; i < e.length; i++) if (o = e.charAt(i), r.indexOf(o) !== -1) {
				if (n += "\\", (h = o.charCodeAt(0)) < 32 || h > 126) switch (o) {
					case "\n":
						n += "n";
						break;
					case "	":
						n += "t";
						break;
					case "\r":
						n += "r";
						break;
					case "\x07":
						n += "a";
						break;
					case "\v":
						n += "v";
						break;
					case "\b":
						n += "b";
						break;
					case "\f":
						n += "f";
						break;
					default: for (_ = encodeURIComponent(o), (g = v.exec(_)) !== null && (n += y(parseInt(g[1], 16).toString(8), 3)); (g = v.exec(_)) !== null;) n += "\\" + y(parseInt(g[1], 16).toString(8), 3);
				}
				else n += o;
			} else n += o;
			return n;
		}
		class v {
			constructor(e = {}, t = {}) {
				n(this, "compile", (e) => {
					for (let t of Object.values(this.nodes)) t.compile(e);
				}), n(this, "evaluate", (e, t) => {
					let n = [];
					for (let r of Object.values(this.nodes)) n.push(r.evaluate(e, t));
					return n;
				}), n(this, "toArray", () => {
					throw Error(`Dumping a "${this.name}" instance is not supported yet.`);
				}), n(this, "dump", () => {
					let e = "";
					for (let t of this.toArray()) e += g(t) ? t : t.dump();
					return e;
				}), n(this, "dumpString", (e) => `"${_(e, "\0	\"\\")}"`), n(this, "isHash", (e) => {
					let t = 0;
					for (let n of Object.keys(e)) if ((n = parseInt(n)) !== t++) return !0;
					return !1;
				}), this.name = "Node", this.nodes = e, this.attributes = t;
			}
			toString() {
				let e = [];
				for (let t of Object.keys(this.attributes)) {
					let n = "null";
					this.attributes[t] && (n = this.attributes[t].toString()), e.push(`${t}: '${n}'`);
				}
				let t = [this.name + "(" + e.join(", ")];
				if (this.nodes.length > 0) {
					for (let e of Object.values(this.nodes)) {
						let n = e.toString().split("\n");
						for (let e of n) t.push("    " + e);
					}
					t.push(")");
				} else t[0] += ")";
				return t.join("\n");
			}
		}
		class y extends v {
			constructor(e, t, r) {
				super({
					left: t,
					right: r
				}, { operator: e }), n(this, "compile", (e) => {
					let t = this.attributes.operator;
					if (t !== "matches") {
						if (t !== "contains") {
							if (t !== "starts with") {
								if (t !== "ends with") {
									if (t === "in" || t === "not in") {
										let n = t === "not in" ? "=== -1" : ">= 0";
										e.raw("(function(__l, __r){return __r.indexOf(__l) " + n + ";})(").compile(this.nodes.left).raw(", ").compile(this.nodes.right).raw(")");
										return;
									}
									t === ".." ? e.raw("(function(__s, __e){var __r=[];for(var __i=__s;__i<=__e;__i++){__r.push(__i);}return __r;})(").compile(this.nodes.left).raw(", ").compile(this.nodes.right).raw(")") : y.functions[t] === void 0 ? (y.operators[t] !== void 0 && (t = y.operators[t]), e.raw("(").compile(this.nodes.left).raw(" ").raw(t).raw(" ").compile(this.nodes.right).raw(")")) : e.raw(`${y.functions[t]}(`).compile(this.nodes.left).raw(", ").compile(this.nodes.right).raw(")");
								} else e.raw("(").compile(this.nodes.left).raw(".toString().toLowerCase().endsWith(").compile(this.nodes.right).raw(".toString().toLowerCase())");
							} else e.raw("(").compile(this.nodes.left).raw(".toString().toLowerCase().startsWith(").compile(this.nodes.right).raw(".toString().toLowerCase())");
						} else e.raw("(").compile(this.nodes.left).raw(".toString().toLowerCase().includes(").compile(this.nodes.right).raw(".toString().toLowerCase())");
					} else e.compile(this.nodes.right).raw(".test(").compile(this.nodes.left).raw(")");
				}), n(this, "evaluate", (e, t) => {
					let n = this.attributes.operator, r = this.nodes.left.evaluate(e, t);
					if (y.functions[n] !== void 0) {
						let i = this.nodes.right.evaluate(e, t);
						switch (n) {
							case "not in": return i.indexOf(r) === -1;
							case "in": return i.indexOf(r) >= 0;
							case "..": return function(e, t) {
								let n = [];
								for (let r = e; r <= t; r++) n.push(r);
								return n;
							}(r, i);
							case "**": return r ** +i;
						}
					}
					let i = null;
					switch (n) {
						case "or":
						case "||": return r || (i = this.nodes.right.evaluate(e, t)), r || i;
						case "and":
						case "&&": return r && (i = this.nodes.right.evaluate(e, t)), r && i;
						case "xor": return (i = this.nodes.right.evaluate(e, t)) && !r || r && !i;
						case "<<": return i = this.nodes.right.evaluate(e, t), r << i;
						case ">>": return i = this.nodes.right.evaluate(e, t), r >> i;
					}
					switch (i = this.nodes.right.evaluate(e, t), n) {
						case "|": return r | i;
						case "^": return r ^ i;
						case "&": return r & i;
						case "==": return r == i;
						case "===": return r === i;
						case "!=": return r != i;
						case "!==": return r !== i;
						case "<": return r < i;
						case ">": return r > i;
						case ">=": return r >= i;
						case "<=": return r <= i;
						case "not in": return i.indexOf(r) === -1;
						case "in": return i.indexOf(r) >= 0;
						case "+": return r + i;
						case "-": return r - i;
						case "~": return r.toString() + i.toString();
						case "*": return r * i;
						case "/": return r / i;
						case "%": return r % i;
						case "matches":
							if (r == null) return !1;
							let e = i.match(y.regex_expression);
							return new RegExp(e[1], e[2]).test(r);
						case "contains": return r.toString().toLowerCase().includes(i.toString().toLowerCase());
						case "starts with": return r.toString().toLowerCase().startsWith(i.toString().toLowerCase());
						case "ends with": return r.toString().toLowerCase().endsWith(i.toString().toLowerCase());
					}
				}), n(this, "toArray", () => [
					"(",
					this.nodes.left,
					" " + this.attributes.operator + " ",
					this.nodes.right,
					")"
				]), this.name = "BinaryNode";
			}
		}
		n(y, "regex_expression", /\/(.+)\/(.*)/), n(y, "operators", {
			"~": ".",
			and: "&&",
			or: "||",
			xor: "xor",
			"<<": "<<",
			">>": ">>"
		}), n(y, "functions", {
			"**": "Math.pow",
			"..": "range",
			in: "includes",
			"not in": "!includes"
		});
		class b extends v {
			constructor(e, t) {
				super({ node: t }, { operator: e }), n(this, "compile", (e) => {
					e.raw("(").raw(b.operators[this.attributes.operator]).compile(this.nodes.node).raw(")");
				}), n(this, "evaluate", (e, t) => {
					let n = this.nodes.node.evaluate(e, t);
					switch (this.attributes.operator) {
						case "not":
						case "!": return !n;
						case "-": return -n;
						case "~": return ~n;
					}
					return n;
				}), n(this, "toArray", () => [
					"(",
					this.attributes.operator + " ",
					this.nodes.node,
					")"
				]), this.name = "UnaryNode";
			}
		}
		n(b, "operators", {
			"!": "!",
			not: "!",
			"+": "+",
			"-": "-",
			"~": "~"
		});
		class x extends v {
			constructor(e, t = !1, r = !1) {
				super({}, { value: e }), n(this, "compile", (e) => {
					e.repr(this.attributes.value, this.isIdentifier);
				}), n(this, "evaluate", (e, t) => this.attributes.value), n(this, "toArray", () => {
					let e = [], t = this.attributes.value;
					if (this.isIdentifier) e.push(t);
					else if (!0 === t) e.push("true");
					else if (!1 === t) e.push("false");
					else if (t === null) e.push("null");
					else if (typeof t == "number") e.push(t);
					else if (typeof t == "string") e.push(this.dumpString(t));
					else if (Array.isArray(t)) {
						for (let n of t) e.push(","), e.push(new x(n));
						e[0] = "[", e.push("]");
					} else if (this.isHash(t)) {
						for (let n of Object.keys(t)) e.push(", "), e.push(new x(n)), e.push(": "), e.push(new x(t[n]));
						e[0] = "{", e.push("}");
					}
					return e;
				}), this.isIdentifier = t, this.isNullSafe = r, this.name = "ConstantNode";
			}
		}
		class S extends v {
			constructor(e, t, r) {
				super({
					expr1: e,
					expr2: t,
					expr3: r
				}), n(this, "compile", (e) => {
					e.raw("((").compile(this.nodes.expr1).raw(") ? (").compile(this.nodes.expr2).raw(") : (").compile(this.nodes.expr3).raw("))");
				}), n(this, "evaluate", (e, t) => this.nodes.expr1.evaluate(e, t) ? this.nodes.expr2.evaluate(e, t) : this.nodes.expr3.evaluate(e, t)), n(this, "toArray", () => [
					"(",
					this.nodes.expr1,
					" ? ",
					this.nodes.expr2,
					" : ",
					this.nodes.expr3,
					")"
				]), this.name = "ConditionalNode";
			}
		}
		class ee extends v {
			constructor(e, t) {
				super({ fnArguments: t }, { name: e }), n(this, "compile", (e) => {
					let t = [];
					for (let n of Object.values(this.nodes.fnArguments.nodes)) t.push(e.subcompile(n));
					let n = e.getFunction(this.attributes.name);
					e.raw(n.compiler.apply(null, t));
				}), n(this, "evaluate", (e, t) => {
					let n = [t];
					for (let r of Object.values(this.nodes.fnArguments.nodes)) n.push(r.evaluate(e, t));
					return e[this.attributes.name].evaluator.apply(null, n);
				}), n(this, "toArray", () => {
					let e = [];
					e.push(this.attributes.name);
					for (let t of Object.values(this.nodes.fnArguments.nodes)) e.push(", "), e.push(t);
					return e[1] = "(", e.push(")"), e;
				}), this.name = "FunctionNode";
			}
		}
		class te extends v {
			constructor(e) {
				super({}, { name: e }), n(this, "compile", (e) => {
					e.raw(this.attributes.name);
				}), n(this, "evaluate", (e, t) => t[this.attributes.name]), n(this, "toArray", () => [this.attributes.name]), this.name = "NameNode";
			}
		}
		class ne extends v {
			constructor() {
				super(), n(this, "addElement", (e, t = null) => {
					t === null ? t = new x(++this.index) : this.type === "Array" && (this.type = "Object"), this.nodes[(++this.keyIndex).toString()] = t, this.nodes[(++this.keyIndex).toString()] = e;
				}), n(this, "compile", (e) => {
					this.type === "Object" ? e.raw("{") : e.raw("["), this.compileArguments(e, this.type !== "Array"), this.type === "Object" ? e.raw("}") : e.raw("]");
				}), n(this, "evaluate", (e, t) => {
					let n;
					if (this.type === "Array") {
						n = [];
						for (let r of this.getKeyValuePairs()) n.push(r.value.evaluate(e, t));
					} else {
						n = {};
						for (let r of this.getKeyValuePairs()) n[r.key.evaluate(e, t)] = r.value.evaluate(e, t);
					}
					return n;
				}), n(this, "toArray", () => {
					let e = {};
					for (let t of this.getKeyValuePairs()) e[t.key.attributes.value] = t.value;
					let t = [];
					if (this.isHash(e)) {
						for (let n of Object.keys(e)) t.push(", "), t.push(new x(n)), t.push(": "), t.push(e[n]);
						t[0] = "{", t.push("}");
					} else {
						for (let n of Object.values(e)) t.push(", "), t.push(n);
						t[0] = "[", t.push("]");
					}
					return t;
				}), n(this, "getKeyValuePairs", () => {
					let e, t, n, r = [], i = Object.values(this.nodes);
					for (e = 0, t = i.length; e < t; e += 2) n = i.slice(e, e + 2), r.push({
						key: n[0],
						value: n[1]
					});
					return r;
				}), n(this, "compileArguments", (e, t = !0) => {
					let n = !0;
					for (let r of this.getKeyValuePairs()) n || e.raw(", "), n = !1, t && e.compile(r.key).raw(": "), e.compile(r.value);
				}), this.name = "ArrayNode", this.type = "Array", this.index = -1, this.keyIndex = -1;
			}
		}
		class C extends ne {
			constructor() {
				super(), n(this, "compile", (e) => {
					this.compileArguments(e, !1);
				}), n(this, "toArray", () => {
					let e = [];
					for (let t of this.getKeyValuePairs()) e.push(t.value), e.push(", ");
					return e.pop(), e;
				}), this.name = "ArgumentsNode";
			}
		}
		class w extends v {
			constructor(e, t, r, i) {
				super({
					node: e,
					attribute: t,
					fnArguments: r
				}, {
					type: i,
					is_null_coalesce: !1,
					is_short_circuited: !1
				}), n(this, "compile", (e) => {
					let t = this.nodes.attribute instanceof x && this.nodes.attribute.isNullSafe;
					switch (this.attributes.type) {
						case w.PROPERTY_CALL:
							e.compile(this.nodes.node).raw(t ? "?." : ".").raw(this.nodes.attribute.attributes.value);
							break;
						case w.METHOD_CALL:
							e.compile(this.nodes.node).raw(t ? "?." : ".").raw(this.nodes.attribute.attributes.value).raw("(").compile(this.nodes.fnArguments).raw(")");
							break;
						case w.ARRAY_CALL: e.compile(this.nodes.node).raw("[").compile(this.nodes.attribute).raw("]");
					}
				}), n(this, "evaluate", (e, t) => {
					switch (this.attributes.type) {
						case w.PROPERTY_CALL:
							let n = this.nodes.node.evaluate(e, t);
							if (n === null && (this.nodes.attribute.isNullSafe || this.attributes.is_null_coalesce)) return this.attributes.is_short_circuited = !0, null;
							if (n === null && this.isShortCircuited()) return null;
							let r = this.nodes.attribute.attributes.value;
							if (typeof n != "object") throw Error(`Unable to get property "${r}" on a non-object: ` + typeof n);
							return this.attributes.is_null_coalesce ? n[r] ?? null : n[r];
						case w.METHOD_CALL:
							let i = this.nodes.node.evaluate(e, t);
							if (i === null && this.nodes.attribute.isNullSafe) return this.attributes.is_short_circuited = !0, null;
							if (i === null && this.isShortCircuited()) return null;
							let a = this.nodes.attribute.attributes.value;
							if (typeof i != "object") throw Error(`Unable to call method "${a}" on a non-object: ` + typeof i);
							if (i[a] === void 0) throw Error(`Method "${a}" is undefined on object.`);
							if (typeof i[a] != "function") throw Error(`Method "${a}" is not a function on object.`);
							let o = this.nodes.fnArguments.evaluate(e, t);
							return i[a].apply(null, o);
						case w.ARRAY_CALL:
							let s = this.nodes.node.evaluate(e, t);
							if (s === null && this.isShortCircuited()) return null;
							if (!(Array.isArray(s) || typeof s == "object" || s === null && this.attributes.is_null_coalesce)) throw Error("Unable to get an item on a non-array: " + typeof s);
							return this.attributes.is_null_coalesce ? s ? s[this.nodes.attribute.evaluate(e, t)] ?? null : null : s[this.nodes.attribute.evaluate(e, t)];
					}
				}), n(this, "toArray", () => {
					let e = this.nodes.attribute instanceof x && this.nodes.attribute.isNullSafe;
					switch (this.attributes.type) {
						case w.PROPERTY_CALL: return [
							this.nodes.node,
							e ? "?." : ".",
							this.nodes.attribute
						];
						case w.METHOD_CALL: return [
							this.nodes.node,
							e ? "?." : ".",
							this.nodes.attribute,
							"(",
							this.nodes.fnArguments,
							")"
						];
						case w.ARRAY_CALL: return [
							this.nodes.node,
							"[",
							this.nodes.attribute,
							"]"
						];
					}
				}), this.name = "GetAttrNode";
			}
			isShortCircuited() {
				return this.attributes.is_short_circuited || this.nodes.node instanceof w && this.nodes.node.isShortCircuited();
			}
		}
		n(w, "PROPERTY_CALL", 1), n(w, "METHOD_CALL", 2), n(w, "ARRAY_CALL", 3);
		class re extends v {
			constructor(e, t) {
				super({
					expr1: e,
					expr2: t
				}), n(this, "compile", (e) => {
					e.raw("((").compile(this.nodes.expr1).raw(") ?? (").compile(this.nodes.expr2).raw("))");
				}), n(this, "evaluate", (e, t) => (this.nodes.expr1 instanceof w && this._addNullCoalesceAttributeToGetAttrNodes(this.nodes.expr1), this.nodes.expr1.evaluate(e, t) ?? this.nodes.expr2.evaluate(e, t))), n(this, "toArray", () => [
					"(",
					this.nodes.expr1,
					") ?? (",
					this.nodes.expr2,
					")"
				]), n(this, "_addNullCoalesceAttributeToGetAttrNodes", (e) => {
					if (e instanceof w) {
						e.attributes.is_null_coalesce = !0;
						for (let t of Object.values(e.nodes)) this._addNullCoalesceAttributeToGetAttrNodes(t);
					}
				}), this.name = "NullCoalesceNode";
			}
		}
		class ie extends v {
			constructor(e) {
				super({}, { name: e }), n(this, "compile", (e) => {
					e.raw(this.attributes.name + " ?? null");
				}), n(this, "evaluate", (e, t) => null), n(this, "toArray", () => [this.attributes.name + " ?? null"]), this.name = "NullCoalescedNameNode";
			}
		}
		class ae {
			constructor(e = {}) {
				n(this, "functions", {}), n(this, "unaryOperators", {
					not: { precedence: 50 },
					"!": { precedence: 50 },
					"-": { precedence: 500 },
					"+": { precedence: 500 },
					"~": { precedence: 500 }
				}), n(this, "binaryOperators", {
					or: {
						precedence: 10,
						associativity: 1
					},
					"||": {
						precedence: 10,
						associativity: 1
					},
					xor: {
						precedence: 12,
						associativity: 1
					},
					and: {
						precedence: 15,
						associativity: 1
					},
					"&&": {
						precedence: 15,
						associativity: 1
					},
					"|": {
						precedence: 16,
						associativity: 1
					},
					"^": {
						precedence: 17,
						associativity: 1
					},
					"&": {
						precedence: 18,
						associativity: 1
					},
					"==": {
						precedence: 20,
						associativity: 1
					},
					"===": {
						precedence: 20,
						associativity: 1
					},
					"!=": {
						precedence: 20,
						associativity: 1
					},
					"!==": {
						precedence: 20,
						associativity: 1
					},
					"<": {
						precedence: 20,
						associativity: 1
					},
					">": {
						precedence: 20,
						associativity: 1
					},
					">=": {
						precedence: 20,
						associativity: 1
					},
					"<=": {
						precedence: 20,
						associativity: 1
					},
					"not in": {
						precedence: 20,
						associativity: 1
					},
					in: {
						precedence: 20,
						associativity: 1
					},
					matches: {
						precedence: 20,
						associativity: 1
					},
					contains: {
						precedence: 20,
						associativity: 1
					},
					"starts with": {
						precedence: 20,
						associativity: 1
					},
					"ends with": {
						precedence: 20,
						associativity: 1
					},
					"..": {
						precedence: 25,
						associativity: 1
					},
					"<<": {
						precedence: 25,
						associativity: 1
					},
					">>": {
						precedence: 25,
						associativity: 1
					},
					"+": {
						precedence: 30,
						associativity: 1
					},
					"-": {
						precedence: 30,
						associativity: 1
					},
					"~": {
						precedence: 40,
						associativity: 1
					},
					"*": {
						precedence: 60,
						associativity: 1
					},
					"/": {
						precedence: 60,
						associativity: 1
					},
					"%": {
						precedence: 60,
						associativity: 1
					},
					"**": {
						precedence: 200,
						associativity: 2
					}
				}), n(this, "parse", (e, t = [], n = 0) => {
					this.tokenStream = e, this.names = t, this.objectMatches = {}, this.cachedNames = null, this.nestedExecutions = 0, this.flags = n;
					let r = this.parseExpression();
					if (!this.tokenStream.isEOF()) throw new i(`Unexpected token "${this.tokenStream.current.type}" of value "${this.tokenStream.current.value}"`, this.tokenStream.current.cursor, this.tokenStream.expression);
					return r;
				}), n(this, "lint", (e, t = [], n = 0) => {
					t === null && (console.log("Deprecated: passing \"null\" as the second argument of lint is deprecated, pass IGNORE_UNKNOWN_VARIABLES instead as the third argument"), n |= 1, t = []), this.parse(e, t, n);
				}), n(this, "parseExpression", (e = 0) => {
					let t = this.getPrimary(), n = this.tokenStream.current;
					if (this.nestedExecutions++, this.nestedExecutions > 1e3) throw Error("Too many executions on '" + n.toString() + "' of '" + this.tokenStream.toString() + "'");
					for (; n.test(o.OPERATOR_TYPE) && this.binaryOperators[n.value] !== void 0 && this.binaryOperators[n.value] !== null && this.binaryOperators[n.value].precedence >= e;) {
						let e = this.binaryOperators[n.value];
						this.tokenStream.next();
						let r = this.parseExpression(e.associativity === 1 ? e.precedence + 1 : e.precedence);
						t = new y(n.value, t, r), n = this.tokenStream.current;
					}
					return e === 0 ? this.parseConditionalExpression(t) : t;
				}), n(this, "getPrimary", () => {
					let e = this.tokenStream.current;
					if (e.test(o.OPERATOR_TYPE) && this.unaryOperators[e.value] !== void 0 && this.unaryOperators[e.value] !== null) {
						let t = this.unaryOperators[e.value];
						this.tokenStream.next();
						let n = this.parseExpression(t.precedence);
						return this.parsePostfixExpression(new b(e.value, n));
					}
					if (e.test(o.PUNCTUATION_TYPE, "(")) {
						this.tokenStream.next();
						let e = this.parseExpression();
						return this.tokenStream.expect(o.PUNCTUATION_TYPE, ")", "An opened parenthesis is not properly closed"), this.parsePostfixExpression(e);
					}
					return this.parsePrimaryExpression();
				}), n(this, "hasVariable", (e) => this.getNames().indexOf(e) >= 0), n(this, "getNames", () => {
					if (this.cachedNames !== null) return this.cachedNames;
					if (this.names && this.names.length > 0) {
						let e = [], t = 0;
						this.objectMatches = {};
						for (let n of this.names) typeof n == "object" ? (this.objectMatches[Object.values(n)[0]] = t, e.push(Object.keys(n)[0]), e.push(Object.values(n)[0])) : e.push(n), t++;
						return this.cachedNames = e, e;
					}
					return [];
				}), n(this, "parseArrayExpression", () => {
					this.tokenStream.expect(o.PUNCTUATION_TYPE, "[", "An array element was expected");
					let e = new ne(), t = !0;
					for (; !this.tokenStream.current.test(o.PUNCTUATION_TYPE, "]") && (t || (this.tokenStream.expect(o.PUNCTUATION_TYPE, ",", "An array element must be followed by a comma"), !this.tokenStream.current.test(o.PUNCTUATION_TYPE, "]")));) t = !1, e.addElement(this.parseExpression());
					return this.tokenStream.expect(o.PUNCTUATION_TYPE, "]", "An opened array is not properly closed"), e;
				}), n(this, "parseHashExpression", () => {
					this.tokenStream.expect(o.PUNCTUATION_TYPE, "{", "A hash element was expected");
					let e = new ne(), t = !0;
					for (; !this.tokenStream.current.test(o.PUNCTUATION_TYPE, "}") && (t || (this.tokenStream.expect(o.PUNCTUATION_TYPE, ",", "A hash value must be followed by a comma"), !this.tokenStream.current.test(o.PUNCTUATION_TYPE, "}")));) {
						t = !1;
						let n = null;
						if (this.tokenStream.current.test(o.STRING_TYPE) || this.tokenStream.current.test(o.NAME_TYPE) || this.tokenStream.current.test(o.NUMBER_TYPE)) n = new x(this.tokenStream.current.value), this.tokenStream.next();
						else {
							if (!this.tokenStream.current.test(o.PUNCTUATION_TYPE, "(")) {
								let e = this.tokenStream.current;
								throw new i(`A hash key must be a quoted string, a number, a name, or an expression enclosed in parentheses (unexpected token "${e.type}" of value "${e.value}"`, e.cursor, this.tokenStream.expression);
							}
							n = this.parseExpression();
						}
						this.tokenStream.expect(o.PUNCTUATION_TYPE, ":", "A hash key must be followed by a colon (:)");
						let r = this.parseExpression();
						e.addElement(r, n);
					}
					return this.tokenStream.expect(o.PUNCTUATION_TYPE, "}", "An opened hash is not properly closed"), e;
				}), n(this, "parsePostfixExpression", (e) => {
					let t = this.tokenStream.current;
					for (; o.PUNCTUATION_TYPE === t.type;) {
						if (t.value === "." || t.value === "?.") {
							let n = t.value === "?.";
							if (this.tokenStream.next(), t = this.tokenStream.current, this.tokenStream.next(), o.NAME_TYPE !== t.type && (o.OPERATOR_TYPE !== t.type || !/[a-zA-Z_\x7f-\xff][a-zA-Z0-9_\x7f-\xff]*/.test(t.value))) throw new i("Expected name", t.cursor, this.tokenStream.expression);
							let r = new x(t.value, !0, n), a = new C(), s = null;
							if (this.tokenStream.current.test(o.PUNCTUATION_TYPE, "(")) {
								s = w.METHOD_CALL;
								for (let e of Object.values(this.parseArguments().nodes)) a.addElement(e);
							} else s = w.PROPERTY_CALL;
							e = new w(e, r, a, s);
						} else {
							if (t.value !== "[") break;
							{
								this.tokenStream.next();
								let t = this.parseExpression();
								this.tokenStream.expect(o.PUNCTUATION_TYPE, "]"), e = new w(e, t, new C(), w.ARRAY_CALL);
							}
						}
						t = this.tokenStream.current;
					}
					return e;
				}), n(this, "parseArguments", () => {
					let e = [];
					for (this.tokenStream.expect(o.PUNCTUATION_TYPE, "(", "A list of arguments must begin with an opening parenthesis"); !this.tokenStream.current.test(o.PUNCTUATION_TYPE, ")");) e.length !== 0 && this.tokenStream.expect(o.PUNCTUATION_TYPE, ",", "Arguments must be separated by a comma"), e.push(this.parseExpression());
					return this.tokenStream.expect(o.PUNCTUATION_TYPE, ")", "A list of arguments must be closed by a parenthesis"), new v(e);
				}), this.functions = e, this.tokenStream = null, this.names = null, this.objectMatches = {}, this.cachedNames = null, this.nestedExecutions = 0, this.flags = 0;
			}
			parseConditionalExpression(e) {
				for (; this.tokenStream.current.test(o.PUNCTUATION_TYPE, "??");) {
					this.tokenStream.next();
					let t = this.parseExpression();
					e = new re(e, t);
				}
				for (; this.tokenStream.current.test(o.PUNCTUATION_TYPE, "?");) {
					let t, n;
					this.tokenStream.next(), this.tokenStream.current.test(o.PUNCTUATION_TYPE, ":") ? (this.tokenStream.next(), t = e, n = this.parseExpression()) : (t = this.parseExpression(), this.tokenStream.current.test(o.PUNCTUATION_TYPE, ":") ? (this.tokenStream.next(), n = this.parseExpression()) : t instanceof x && typeof t.attributes?.value == "string" ? n = new x("") : t instanceof S ? (n = t.nodes.expr3, t = t.nodes.expr2) : (n = t, t = e)), e = new S(e, t, n);
				}
				return e;
			}
			parsePrimaryExpression() {
				let e = this.tokenStream.current, t = null;
				switch (e.type) {
					case o.NAME_TYPE:
						switch (this.tokenStream.next(), e.value) {
							case "true":
							case "TRUE": return new x(!0);
							case "false":
							case "FALSE": return new x(!1);
							case "null":
							case "NULL": return new x(null);
							default: if (this.tokenStream.current.value === "(") {
								if (this.functions[e.value] === void 0 && !(2 & this.flags)) throw new i(`The function "${e.value}" does not exist`, e.cursor, this.tokenStream.expression, e.values, Object.keys(this.functions));
								t = new ee(e.value, this.parseArguments());
							} else {
								let n = null;
								if (1 & this.flags) n = e.value;
								else {
									if (!this.hasVariable(e.value)) {
										if (this.tokenStream.current.test(o.PUNCTUATION_TYPE, "??")) return new ie(e.value);
										throw new i(`Variable "${e.value}" is not valid`, e.cursor, this.tokenStream.expression, e.value, this.getNames());
									}
									n = e.value, this.objectMatches[n] !== void 0 && (n = this.getNames()[this.objectMatches[n]]);
								}
								t = new te(n);
							}
						}
						break;
					case o.NUMBER_TYPE:
					case o.STRING_TYPE: return this.tokenStream.next(), new x(e.value);
					default: if (e.test(o.PUNCTUATION_TYPE, "[")) t = this.parseArrayExpression();
					else {
						if (!e.test(o.PUNCTUATION_TYPE, "{")) throw new i(`Unexpected token "${e.type}" of value "${e.value}"`, e.cursor, this.tokenStream.expression);
						t = this.parseHashExpression();
					}
				}
				return this.parsePostfixExpression(t);
			}
		}
		class oe {
			constructor(e) {
				n(this, "getFunction", (e) => this.functions[e]), n(this, "getSource", () => this.source), n(this, "reset", () => (this.source = "", this)), n(this, "compile", (e) => (e.compile(this), this)), n(this, "subcompile", (e) => {
					let t = this.source;
					this.source = "", e.compile(this);
					let n = this.source;
					return this.source = t, n;
				}), n(this, "raw", (e) => (this.source += e, this)), n(this, "string", (e) => (this.source += "\"" + _(e, "\0	\"$\\") + "\"", this)), n(this, "repr", (e, t = !1) => {
					if (t) this.raw(e);
					else if (Number.isInteger(e) || +e === e && (!isFinite(e) || e % 1)) this.raw(e);
					else if (e === null) this.raw("null");
					else if (typeof e == "boolean") this.raw(e ? "true" : "false");
					else if (Array.isArray(e)) {
						this.raw("[");
						let t = !0;
						for (let n of e) t || this.raw(", "), t = !1, this.repr(n);
						this.raw("]");
					} else if (typeof e == "object") {
						this.raw("{");
						let t = !0;
						for (let n of Object.keys(e)) t || this.raw(", "), t = !1, this.repr(n), this.raw(":"), this.repr(e[n]);
						this.raw("}");
					} else this.string(e);
					return this;
				}), this.source = "", this.functions = e;
			}
		}
		class se {
			constructor(e) {
				this.expression = e;
			}
			toString() {
				return this.expression;
			}
		}
		class ce extends se {
			constructor(e, t) {
				super(e), n(this, "getNodes", () => this.nodes), this.nodes = t;
			}
			static fromJSON(e) {
				let t = typeof e == "string" ? JSON.parse(e) : e, n = (e) => {
					if (e == null || e instanceof v || typeof e != "object" || !e.name) return e;
					switch (e.name) {
						case "ConstantNode": return new x(e.attributes?.value, !!e.isIdentifier, !!e.isNullSafe);
						case "NameNode": return new te(e.attributes?.name);
						case "NullCoalescedNameNode": return new ie(e.attributes?.name);
						case "UnaryNode": return new b(e.attributes?.operator, n(e.nodes?.node));
						case "BinaryNode": return new y(e.attributes?.operator, n(e.nodes?.left), n(e.nodes?.right));
						case "ConditionalNode": return new S(n(e.nodes?.expr1), n(e.nodes?.expr2), n(e.nodes?.expr3));
						case "NullCoalesceNode": return new re(n(e.nodes?.expr1), n(e.nodes?.expr2));
						case "ArgumentsNode": {
							let t = new C();
							typeof e.type == "string" && (t.type = e.type), typeof e.index == "number" && (t.index = e.index), typeof e.keyIndex == "number" && (t.keyIndex = e.keyIndex), t.nodes = {};
							for (let r of Object.keys(e.nodes || {})) t.nodes[r] = n(e.nodes[r]);
							return t;
						}
						case "ArrayNode": {
							let t = new ne();
							typeof e.type == "string" && (t.type = e.type), typeof e.index == "number" && (t.index = e.index), typeof e.keyIndex == "number" && (t.keyIndex = e.keyIndex), t.nodes = {};
							for (let r of Object.keys(e.nodes || {})) t.nodes[r] = n(e.nodes[r]);
							return t;
						}
						case "FunctionNode": {
							let t = n(e.nodes?.fnArguments);
							return new ee(e.attributes?.name, t);
						}
						case "GetAttrNode": {
							let t = new w(n(e.nodes?.node), n(e.nodes?.attribute), n(e.nodes?.fnArguments), e.attributes?.type);
							return e.attributes && typeof e.attributes.is_null_coalesce == "boolean" && (t.attributes.is_null_coalesce = e.attributes.is_null_coalesce), e.attributes && typeof e.attributes.is_short_circuited == "boolean" && (t.attributes.is_short_circuited = e.attributes.is_short_circuited), t;
						}
						case "Node": {
							let t = new v();
							if (Array.isArray(e.nodes)) t.nodes = e.nodes.map(n);
							else {
								t.nodes = {};
								for (let r of Object.keys(e.nodes || {})) t.nodes[r] = n(e.nodes[r]);
							}
							return t.attributes = e.attributes || {}, t;
						}
						default: {
							let t = new v();
							if (t.name = e.name, Array.isArray(e.nodes)) t.nodes = e.nodes.map(n);
							else {
								t.nodes = {};
								for (let r of Object.keys(e.nodes || {})) t.nodes[r] = n(e.nodes[r]);
							}
							return t.attributes = e.attributes || {}, t;
						}
					}
				}, r = t.expression, i = ((e) => {
					if (e == null) return e;
					if (e.name) return n(e);
					if (Array.isArray(e)) return e.map(n);
					if (typeof e == "object") {
						let t = {};
						for (let r of Object.keys(e)) t[r] = n(e[r]);
						return t;
					}
					return e;
				})(t.nodes);
				return new ce(r, i);
			}
		}
		var le;
		class ue {
			constructor(e = 0) {
				n(this, "createCacheItem", (e, t, n) => {
					let r = new T();
					return r.key = e, r.value = t, r.isHit = n, r.defaultLifetime = this.defaultLifetime, r;
				}), n(this, "get", (e, t, n = null, r = null) => {
					let i = this.getItem(e);
					return i.isHit || this.save(i.set(t(i, !0))), i.get();
				}), n(this, "getItem", (e) => {
					let t = this.hasItem(e), n = null;
					return t ? n = this.values[e] : this.values[e] = null, (0, this.createCacheItem)(e, n, t);
				}), n(this, "getItems", (e) => {
					for (let t of e) typeof t == "string" || this.expiries[t] || T.validateKey(t);
					return this.generateItems(e, (/* @__PURE__ */ new Date()).getTime() / 1e3, this.createCacheItem);
				}), n(this, "deleteItems", (e) => {
					for (let t of e) this.deleteItem(t);
					return !0;
				}), n(this, "save", (e) => e instanceof T && (e.expiry !== null && e.expiry <= (/* @__PURE__ */ new Date()).getTime() / 1e3 ? this.deleteItem(e.key) : (e.expiry === null && 0 < e.defaultLifetime && (e.expiry = (/* @__PURE__ */ new Date()).getTime() / 1e3 + e.defaultLifetime), this.values[e.key] = e.value, this.expiries[e.key] = e.expiry || 2 ** 53 - 1), !0)), n(this, "saveDeferred", (e) => this.save(e)), n(this, "commit", () => !0), n(this, "delete", (e) => this.deleteItem(e)), n(this, "getValues", () => this.values), n(this, "hasItem", (e) => !!(typeof e == "string" && this.expiries[e] && this.expiries[e] > (/* @__PURE__ */ new Date()).getTime() / 1e3) || (T.validateKey(e), !!this.expiries[e] && !this.deleteItem(e))), n(this, "clear", () => (this.values = {}, this.expiries = {}, !0)), n(this, "deleteItem", (e) => (typeof e == "string" && this.expiries[e] || T.validateKey(e), delete this.values[e], delete this.expiries[e], !0)), n(this, "reset", () => {
					this.clear();
				}), n(this, "generateItems", (e, t, n) => {
					let r = [];
					for (let i of e) {
						let e = null, a = !!this.expiries[i];
						a || !(this.expiries[i] > t) && this.deleteItem(i) ? e = this.values[i] : this.values[i] = null, r[i] = n(i, e, a);
					}
					return r;
				}), this.defaultLifetime = e, this.values = {}, this.expiries = {};
			}
		}
		class T {
			constructor() {
				n(this, "getKey", () => this.key), n(this, "get", () => this.value), n(this, "set", (e) => (this.value = e, this)), n(this, "expiresAt", (e) => {
					if (e === null) this.expiry = this.defaultLifetime > 0 ? Date.now() / 1e3 + this.defaultLifetime : null;
					else {
						if (!(e instanceof Date)) throw Error(`Expiration date must be instance of Date or be null, "${e.name}" given`);
						this.expiry = e.getTime() / 1e3;
					}
					return this;
				}), n(this, "expiresAfter", (e) => {
					if (e === null) this.expiry = this.defaultLifetime > 0 ? Date.now() / 1e3 + this.defaultLifetime : null;
					else {
						if (!Number.isInteger(e)) throw Error(`Expiration date must be an integer or be null, "${e.name}" given`);
						this.expiry = (/* @__PURE__ */ new Date()).getTime() / 1e3 + e;
					}
					return this;
				}), n(this, "tag", (e) => {
					if (!this.isTaggable) throw Error(`Cache item "${this.key}" comes from a non tag-aware pool: you cannot tag it.`);
					Array.isArray(e) || (e = [e]);
					for (let t of e) {
						if (typeof t != "string") throw Error(`Cache tag must by a string, "${typeof t}" given.`);
						if (this.newMetadata.tags[t] && t === "") throw Error("Cache tag length must be greater than zero");
						this.newMetadata.tags[t] = t;
					}
					return this;
				}), n(this, "getMetadata", () => this.metadata), this.key = null, this.value = null, this.isHit = !1, this.expiry = null, this.defaultLifetime = null, this.metadata = {}, this.newMetadata = {}, this.innerItem = null, this.poolHash = null, this.isTaggable = !1;
			}
		}
		le = T, n(T, "METADATA_EXPIRY_OFFSET", 0x5b0be777), n(T, "RESERVED_CHARACTERS", [
			"{",
			"}",
			"(",
			")",
			"/",
			"\\",
			"@",
			":"
		]), n(T, "validateKey", (e) => {
			if (typeof e != "string") throw Error(`Cache key must be string, "${typeof e}" given.`);
			if (e === "") throw Error("Cache key length must be greater than zero");
			for (let t of le.RESERVED_CHARACTERS) if (e.indexOf(t) >= 0) throw Error(`Cache key "${e}" contains reserved character "${t}".`);
			return e;
		});
		class de extends Error {
			constructor(e) {
				super(e), this.name = "LogicException";
			}
			toString() {
				return `${this.name}: ${this.message}`;
			}
		}
		class E {
			constructor(e, t, r) {
				n(this, "getName", () => this.name), n(this, "getCompiler", () => this.compiler), n(this, "getEvaluator", () => this.evaluator), this.name = e, this.compiler = t, this.evaluator = r;
			}
			static fromJavascript(e, t = null) {
				if (typeof e != "string" || e.length === 0) throw TypeError("A JavaScript function name (string) must be provided.");
				let n = e.replace(/^\/+/, ""), r = n.split("."), i = typeof globalThis < "u" ? globalThis : typeof window < "u" ? window : typeof global < "u" ? global : {};
				for (let e of r) {
					if (i == null) break;
					i = i[e];
				}
				if (typeof i != "function") throw Error(`JavaScript function "${n}" does not exist.`);
				if (!t && r.length > 1) throw Error(`An expression function name must be defined when JavaScript function "${n}" is namespaced.`);
				return new this(t || r[r.length - 1], (...e) => `${n}(${e.join(", ")})`, (e, ...t) => i(...t));
			}
		}
		class et {
			constructor(e = null, t = []) {
				n(this, "compile", (e, t = []) => this.getCompiler().compile(this.parse(e, t).getNodes()).getSource()), n(this, "evaluate", (e, t = {}) => this.parse(e, Object.keys(t)).getNodes().evaluate(this.functions, t)), n(this, "parse", (e, t = [], n = 0) => {
					if (e instanceof ce) return e;
					t.sort((e, t) => {
						let n = e, r = t;
						return typeof e == "object" && (n = Object.values(e)[0]), typeof t == "object" && (r = Object.values(t)[0]), n.localeCompare(r);
					});
					let r = [];
					for (let e of t) {
						let t = e;
						typeof e == "object" && (t = Object.keys(e)[0] + ":" + Object.values(e)[0]), r.push(t);
					}
					let i = this.cache.getItem(this.fixedEncodeURIComponent(e + "//" + r.join("|"))), a = i.get();
					if (a === null) {
						let r = this.getParser().parse(this.getLexer().tokenize(e), t, n);
						a = new ce(e, r), i.set(a), this.cache.save(i);
					}
					return a;
				}), n(this, "lint", (e, t = null, n = 0) => {
					t === null && (console.log("Deprecated: passing \"null\" as the second argument of lint is deprecated, pass IGNORE_UNKNOWN_VARIABLES instead as the third argument"), n |= 1, t = []), e instanceof ce || this.getParser().lint(this.getLexer().tokenize(e), t, n);
				}), n(this, "fixedEncodeURIComponent", (e) => encodeURIComponent(e).replace(/[!'()*]/g, function(e) {
					return "%" + e.charCodeAt(0).toString(16);
				})), n(this, "register", (e, t, n) => {
					if (this.parser !== null) throw new de("Registering functions after calling evaluate(), compile(), or parse() is not supported.");
					this.functions[e] = {
						compiler: t,
						evaluator: n
					};
				}), n(this, "addFunction", (e) => {
					this.register(e.getName(), e.getCompiler(), e.getEvaluator());
				}), n(this, "registerProvider", (e) => {
					for (let t of e.getFunctions()) this.addFunction(t);
				}), n(this, "getLexer", () => (this.lexer === null && (this.lexer = { tokenize: s }), this.lexer)), n(this, "getParser", () => (this.parser === null && (this.parser = new ae(this.functions)), this.parser)), n(this, "getCompiler", () => (this.compiler === null && (this.compiler = new oe(this.functions)), this.compiler.reset())), this.functions = [], this.lexer = null, this.parser = null, this.compiler = null, this.cache = e || new ue(), this._registerBuiltinFunctions();
				for (let e of t) this.registerProvider(e);
			}
			_registerBuiltinFunctions() {
				let e = E.fromJavascript("Math.min", "min"), t = E.fromJavascript("Math.max", "max");
				this.addFunction(e), this.addFunction(t), this.addFunction(new E("constant", function(e) {
					return `(function(__n){var __g=(typeof globalThis!=='undefined'?globalThis:(typeof window!=='undefined'?window:(typeof global!=='undefined'?global:{})));return __n.split('.').reduce(function(o,k){return o==null?undefined:o[k];}, __g)})(${e})`;
				}, function(e, t) {
					if (typeof t != "string" || !t) return;
					let n = (r = typeof globalThis < "u" ? globalThis : typeof window < "u" ? window : typeof global < "u" ? global : {}, t.split(".").reduce((e, t) => e?.[t], r));
					var r;
					return n === void 0 && e && Object.prototype.hasOwnProperty.call(e, t) && (n = e[t]), n;
				})), this.addFunction(new E("enum", function(e) {
					return `(function(__n){var __g=(typeof globalThis!=='undefined'?globalThis:(typeof window!=='undefined'?window:(typeof global!=='undefined'?global:{})));if(typeof __n!=='string'||!__n)return undefined;var s=String(__n);var keys=[],buf='';for(var i=0;i<s.length;i++){var c=s.charCodeAt(i);if(c===46||c===92){if(buf){keys.push(buf);buf='';}continue;}if(c===58){if(i+1<s.length&&s.charCodeAt(i+1)===58){if(buf){keys.push(buf);buf='';}i++;continue;}}buf+=s[i];}if(buf)keys.push(buf);return keys.reduce(function(o,k){return o==null?undefined:o[k];}, __g)})(${e})`;
				}, function(e, t) {
					if (typeof t != "string" || !t) return;
					let n = String(t).replace(/\\/g, ".").replace(/::/g, ".");
					var r;
					return n ? (r = typeof globalThis < "u" ? globalThis : typeof window < "u" ? window : typeof global < "u" ? global : {}, n.split(".").reduce((e, t) => e?.[t], r)) : void 0;
				}));
			}
		}
		class tt {
			getFunctions() {
				throw Error("getFunctions must be implemented by " + this.constructor.name);
			}
		}
		let nt = new E("isset", function(e) {
			if (/^(?:"(?:[^"\\]|\\.)*"|'(?:[^'\\]|\\.)*')$/.test(e)) throw Error("isset() does not support compile() when called with a string-literal path (e.g. isset(\"foo.bar\")). Use an expression path instead (e.g. isset(foo.bar) or isset(foo?.bar)), or call evaluate() directly.");
			return `(function(){try{var __v=(${e});return __v!==null&&__v!==undefined;}catch(e){return false;}})()`;
		}, function(e, t) {
			if (typeof t != "string") return t != null;
			if (!(t.split(/[.\[]/)[0] in e)) return !0;
			let n = "", r = [], i = "", a = "";
			for (let e = 0; e < t.length; e++) {
				let o = t[e];
				if (o !== "]") {
					if (o !== "[") {
						if (i === "object" && (!/[A-z0-9_]/.test(o) || e === t.length - 1)) {
							let n = !1;
							if (e === t.length - 1 && (a += o, n = !0), i = "", r.push({
								type: "object",
								attribute: a
							}), a = "", n) continue;
						}
						o === "." ? (i = "object", a = "") : i ? a += o : n += o;
					} else i = "array", a = "";
				} else i = "", r.push({
					type: "array",
					index: a.replace(/"/g, "").replace(/'/g, "")
				}), a = "";
			}
			if (r.length > 0) {
				if (e[n] !== void 0) {
					let t = e[n];
					for (let e of r) {
						if (e.type === "array") {
							if (t[e.index] === void 0) return !1;
							t = t[e.index];
						}
						if (e.type === "object") {
							if (t[e.attribute] === void 0) return !1;
							t = t[e.attribute];
						}
					}
					return !0;
				}
				return !1;
			}
			return e[n] !== void 0;
		});
		function rt(...e) {
			let [t, n, r] = e, i = t, a = n;
			if (e.length < 2 || i === void 0 || a === void 0) return null;
			if (i === "" || !1 === i || i === null) return !1;
			if (typeof i == "function" || typeof i == "object" || typeof a == "function" || typeof a == "object") return { 0: "" };
			!0 === i && (i = "1");
			let o = i + "", s = (a + "").split(o);
			return r === void 0 ? s : (r === 0 && (r = 1), r > 0 ? r >= s.length ? s : s.slice(0, r - 1).concat([s.slice(r - 1).join(o)]) : -r >= s.length ? [] : (s.splice(s.length + r), s));
		}
		let it = (e) => Object.entries(e);
		function at(e) {
			return typeof e == "object" && !!e;
		}
		function ot(e) {
			return at(e) && !function(e) {
				return Array.isArray(e);
			}(e);
		}
		function st(e) {
			return function(e) {
				return at(e);
			}(e) ? e : {};
		}
		let ct = typeof window == "object" && window !== null ? window : typeof global == "object" && global !== null ? global : {};
		function D(e) {
			let t = function() {
				let e = (() => {
					let e = ct.$locutus;
					typeof e == "object" && e || (e = {}, ct.$locutus = e);
					let t = e.php;
					return typeof t == "object" && t || (t = {}, e.php = t), t;
				})(), t = e.ini, n = e.locales, r = e.localeCategories, i = e.pointers, a = ot(t) ? t : {}, o = ((e) => ot(e))(n) ? n : {}, s = ((e) => ot(e))(r) ? r : {}, c = Array.isArray(i) ? i : [];
				t !== a && (e.ini = a), n !== o && (e.locales = o), r !== s && (e.localeCategories = s), i !== c && (e.pointers = c);
				let l = e.locale_default;
				return {
					ini: a,
					locales: o,
					localeCategories: s,
					pointers: c,
					locale_default: typeof l == "string" ? l : void 0
				};
			}().ini[e];
			return t && t.local_value !== void 0 ? t.local_value === null ? "" : String(t.local_value) : "";
		}
		function lt(e) {
			if (e === void 0) throw Error("strlen() expects exactly 1 argument, 0 given");
			let t = e + "";
			if ((D("unicode.semantics") || "off") === "off") return t.length;
			let n = 0, r = 0, i = function(e, t) {
				let n = e.charCodeAt(t);
				if (n >= 55296 && n <= 56319) {
					if (e.length <= t + 1) throw Error("High surrogate without following low surrogate");
					let n = e.charCodeAt(t + 1);
					if (n < 56320 || n > 57343) throw Error("High surrogate without following low surrogate");
					return e.charAt(t) + e.charAt(t + 1);
				}
				if (n >= 56320 && n <= 57343) {
					if (t === 0) throw Error("Low surrogate without preceding high surrogate");
					let n = e.charCodeAt(t - 1);
					if (n < 55296 || n > 56319) throw Error("Low surrogate without preceding high surrogate");
					return !1;
				}
				return e.charAt(t);
			};
			for (r = n = 0; n < t.length; n++) !1 !== i(t, n) && r++;
			return r;
		}
		function ut(e) {
			if (e === void 0) throw Error("strtolower() expects exactly 1 argument, 0 given");
			return (e + "").toLowerCase();
		}
		function dt(e) {
			if (e === void 0) throw Error("strtoupper() expects exactly 1 argument, 0 given");
			return (e + "").toUpperCase();
		}
		function en(e, t, n) {
			let r = function(e) {
				if (typeof e == "boolean") return e ? "1" : "";
				if (typeof e == "string") return e;
				if (typeof e == "number") return isNaN(e) ? "NAN" : isFinite(e) ? e + "" : (e < 0 ? "-" : "") + "INF";
				if (e === void 0) return "";
				if (typeof e == "object") return Array.isArray(e) ? "Array" : e === null ? "" : "Object";
				throw Error("Unsupported value type");
			}(e), i = D("unicode.semantics") === "on" ? r.match(/[\uD800-\uDBFF][\uDC00-\uDFFF]|[\s\S]/g) || [] : null, a = i ? i.length : r.length, o = a;
			return t < 0 && (t += o), n !== void 0 && (o = n < 0 ? n + o : n + t), !(t > a || t < 0 || t > o) && (i ? i.slice(t, o).join("") : r.slice(t, o));
		}
		function tn(e, t, n) {
			let r = 0;
			return (r = (e += "").indexOf(t)) !== -1 && (n ? e.substr(0, r) : e.slice(r));
		}
		function nn(e, t, n) {
			let r = 0;
			return (r = (e += "").toLowerCase().indexOf((t + "").toLowerCase())) !== -1 && (n ? e.substr(0, r) : e.slice(r));
		}
		function rn(e, ...t) {
			let n = {};
			if (t.length < 1) return n;
			let r = st(e);
			e: for (let [e, i] of it(r)) {
				for (let e of t) {
					let t = st(e), n = !1;
					for (let [, e] of it(t)) if (e === i) {
						n = !0;
						break;
					}
					if (!n) continue e;
				}
				n[e] = i;
			}
			return n;
		}
		let an = (e) => {
			if (!e || typeof e != "object") return !1;
			let t = Object.getPrototypeOf(e);
			return t === Array.prototype || t === Object.prototype;
		};
		function on(e, t = 0) {
			let n = 0;
			if (e == null) return 0;
			if (typeof e != "object") return 1;
			let r = Object.getPrototypeOf(e);
			if (r !== Array.prototype && r !== Object.prototype) return 1;
			let i = t === "COUNT_RECURSIVE" || t === 1;
			if (Array.isArray(e)) {
				for (let t of Object.keys(e)) {
					n++;
					let r = e[Number(t)];
					i && an(r) && (n += on(r, 1));
				}
				return n;
			}
			for (let t of Object.values(e)) n++, i && an(t) && (n += on(t, 1));
			return n;
		}
		function sn(...e) {
			let t, n = "", r = "", i = "";
			if (e.length === 1) {
				let [n] = e;
				t = n;
			} else {
				let [n, r] = e;
				i = String(n ?? ""), t = r;
			}
			if (typeof t == "object" && t) {
				if (Array.isArray(t)) return t.join(i);
				for (let e in t) n += r + t[e], r = i;
				return n;
			}
			return String(t);
		}
		let cn = new E("implode", function(e, t) {
			return `__runtime.implode(${e}, ${t})`;
		}, function(e, t, n) {
			return sn(t, n);
		}), ln = new E("count", function(e, t) {
			let n = "";
			return t && (n = `, ${t}`), `__runtime.count(${e}${n})`;
		}, function(e, t, n) {
			return on(t, n);
		}), un = new E("array_intersect", function(e, ...t) {
			let n = "";
			return t.length > 0 && (n = ", " + t.join(", ")), `__runtime.array_intersect(${e}${n})`;
		}, function(e) {
			let t = [], n = !0;
			for (let e = 1; e < arguments.length; e++) t.push(arguments[e]), Array.isArray(arguments[e]) || (n = !1);
			let r = rn.apply(null, t);
			return n ? Object.values(r) : r;
		});
		function O(e, t) {
			let n, r = /* @__PURE__ */ new Date(), i = [
				"Sun",
				"Mon",
				"Tues",
				"Wednes",
				"Thurs",
				"Fri",
				"Satur",
				"January",
				"February",
				"March",
				"April",
				"May",
				"June",
				"July",
				"August",
				"September",
				"October",
				"November",
				"December"
			], a = /\\?(.?)/gi, o = function(e, t) {
				return r = e, Object.hasOwn(n, r) ? String(n[e]()) : t;
				var r;
			}, s = function(e, t) {
				let n = String(e);
				for (; n.length < t;) n = "0" + n;
				return n;
			};
			return n = {
				d: function() {
					return s(n.j(), 2);
				},
				D: function() {
					return String(n.l()).slice(0, 3);
				},
				j: function() {
					return r.getDate();
				},
				l: function() {
					return (i[Number(n.w())] ?? "") + "day";
				},
				N: function() {
					return Number(n.w()) || 7;
				},
				S: function() {
					let e = Number(n.j()), t = e % 10;
					return t <= 3 && Number.parseInt(String(e % 100 / 10), 10) === 1 && (t = 0), [
						"st",
						"nd",
						"rd"
					][t - 1] || "th";
				},
				w: function() {
					return r.getDay();
				},
				z: function() {
					let e = new Date(Number(n.Y()), Number(n.n()) - 1, Number(n.j())), t = new Date(Number(n.Y()), 0, 1);
					return Math.round((e.getTime() - t.getTime()) / 864e5);
				},
				W: function() {
					let e = new Date(Number(n.Y()), Number(n.n()) - 1, Number(n.j()) - Number(n.N()) + 3), t = new Date(e.getFullYear(), 0, 4);
					return s(1 + Math.round((e.getTime() - t.getTime()) / 864e5 / 7), 2);
				},
				F: function() {
					return i[6 + Number(n.n())] ?? "";
				},
				m: function() {
					return s(n.n(), 2);
				},
				M: function() {
					return String(n.F()).slice(0, 3);
				},
				n: function() {
					return r.getMonth() + 1;
				},
				t: function() {
					return new Date(Number(n.Y()), Number(n.n()), 0).getDate();
				},
				L: function() {
					let e = Number(n.Y());
					return +(e % 4 == 0 && e % 100 != 0 || e % 400 == 0);
				},
				o: function() {
					let e = Number(n.n()), t = Number(n.W());
					return Number(n.Y()) + (e === 12 && t < 9 ? 1 : e === 1 && t > 9 ? -1 : 0);
				},
				Y: function() {
					return r.getFullYear();
				},
				y: function() {
					return String(n.Y()).slice(-2);
				},
				a: function() {
					return r.getHours() > 11 ? "pm" : "am";
				},
				A: function() {
					return String(n.a()).toUpperCase();
				},
				B: function() {
					let e = 3600 * r.getUTCHours(), t = 60 * r.getUTCMinutes(), n = r.getUTCSeconds();
					return s(Math.floor((e + t + n + 3600) / 86.4) % 1e3, 3);
				},
				g: function() {
					return Number(n.G()) % 12 || 12;
				},
				G: function() {
					return r.getHours();
				},
				h: function() {
					return s(n.g(), 2);
				},
				H: function() {
					return s(n.G(), 2);
				},
				i: function() {
					return s(r.getMinutes(), 2);
				},
				s: function() {
					return s(r.getSeconds(), 2);
				},
				u: function() {
					return s(1e3 * r.getMilliseconds(), 6);
				},
				e: function() {
					throw Error("Not supported (see source code of date() for timezone on how to add support)");
				},
				I: function() {
					let e = new Date(Number(n.Y()), 0), t = Date.UTC(Number(n.Y()), 0), r = new Date(Number(n.Y()), 6), i = Date.UTC(Number(n.Y()), 6);
					return e.getTime() - t === r.getTime() - i ? 0 : 1;
				},
				O: function() {
					let e = r.getTimezoneOffset(), t = Math.abs(e);
					return (e > 0 ? "-" : "+") + s(100 * Math.floor(t / 60) + t % 60, 4);
				},
				P: function() {
					let e = String(n.O());
					return e.slice(0, 3) + ":" + e.slice(3, 5);
				},
				T: function() {
					return "UTC";
				},
				Z: function() {
					return 60 * -r.getTimezoneOffset();
				},
				c: function() {
					return "Y-m-d\\TH:i:sP".replace(a, o);
				},
				r: function() {
					return "D, d M Y H:i:s O".replace(a, o);
				},
				U: function() {
					return r.getTime() / 1e3 | 0;
				}
			}, c = e, r = (l = t) === void 0 ? /* @__PURE__ */ new Date() : l instanceof Date ? new Date(l) : /* @__PURE__ */ new Date(1e3 * Number(l)), c.replace(a, o);
			var c, l;
		}
		let k = "[ \\t]+", A = "[ \\t]*", j = "(?:([ap])\\.?m\\.?([\\t ]|$))", M = "(2[0-4]|[01]?[0-9])", dn = "([01][0-9]|2[0-4])", N = "(0?[1-9]|1[0-2])", P = "([0-5]?[0-9])", F = "([0-5][0-9])", I = "(60|[0-5]?[0-9])", L = "(60|[0-5][0-9])", er = "(?:\\.([0-9]+))", tr = "sunday|monday|tuesday|wednesday|thursday|friday|saturday|sun|mon|tue|wed|thu|fri|sat|weekdays?", nr = "next|last|previous|this", R = "(?:second|sec|minute|min|hour|day|fortnight|forthnight|month|year)s?|weeks|" + tr, z = "([0-9]{1,4})", B = "([0-9]{4})", V = "(1[0-2]|0?[0-9])", H = "(0[0-9]|1[0-2])", U = "(?:(3[01]|[0-2]?[0-9])(?:st|nd|rd|th)?)", W = "(0[0-9]|[1-2][0-9]|3[01])", rr = "january|february|march|april|may|june|july|august|september|october|november|december", G = "jan|feb|mar|apr|may|jun|jul|aug|sept?|oct|nov|dec", K = "(" + rr + "|" + G + "|i[vx]|vi{0,3}|xi{0,2}|i{1,3})", ir = "((?:GMT)?([+-])" + M + ":?" + P + "?)", ar = K + "[ .\\t-]*" + U + "[,.stndrh\\t ]*";
		function q(e, t) {
			switch (t?.toLowerCase()) {
				case "a":
					e += e === 12 ? -12 : 0;
					break;
				case "p": e += e === 12 ? 0 : 12;
			}
			return e;
		}
		function J(e) {
			let t = +e;
			return e.length < 4 && t < 100 && (t += t < 70 ? 2e3 : 1900), t;
		}
		function Y(e) {
			return {
				jan: 0,
				january: 0,
				i: 0,
				feb: 1,
				february: 1,
				ii: 1,
				mar: 2,
				march: 2,
				iii: 2,
				apr: 3,
				april: 3,
				iv: 3,
				may: 4,
				v: 4,
				jun: 5,
				june: 5,
				vi: 5,
				jul: 6,
				july: 6,
				vii: 6,
				aug: 7,
				august: 7,
				viii: 7,
				sep: 8,
				sept: 8,
				september: 8,
				ix: 8,
				oct: 9,
				october: 9,
				x: 9,
				nov: 10,
				november: 10,
				xi: 10,
				dec: 11,
				december: 11,
				xii: 11
			}[e.toLowerCase()] ?? NaN;
		}
		function or(e, t = 0) {
			return {
				mon: 1,
				monday: 1,
				tue: 2,
				tuesday: 2,
				wed: 3,
				wednesday: 3,
				thu: 4,
				thursday: 4,
				fri: 5,
				friday: 5,
				sat: 6,
				saturday: 6,
				sun: 0,
				sunday: 0
			}[e.toLowerCase()] || t;
		}
		function sr(e, t = NaN) {
			let n = e?.match(/(?:GMT)?([+-])(\d+)(:?)(\d{0,2})/i);
			if (!n) return t;
			let r = n[1] === "-" ? -1 : 1, i = +(n[2] ?? 0), a = +(n[4] ?? 0);
			return n[4] || n[3] || (a = Math.floor(i % 100), i = Math.floor(i / 100)), r * (60 * i + a) * 60;
		}
		let cr = {
			acdt: 37800,
			acst: 34200,
			addt: -7200,
			adt: -10800,
			aedt: 39600,
			aest: 36e3,
			ahdt: -32400,
			ahst: -36e3,
			akdt: -28800,
			akst: -32400,
			amt: -13840,
			apt: -10800,
			ast: -14400,
			awdt: 32400,
			awst: 28800,
			awt: -10800,
			bdst: 7200,
			bdt: -36e3,
			bmt: -14309,
			bst: 3600,
			cast: 34200,
			cat: 7200,
			cddt: -14400,
			cdt: -18e3,
			cemt: 10800,
			cest: 7200,
			cet: 3600,
			cmt: -15408,
			cpt: -18e3,
			cst: -21600,
			cwt: -18e3,
			chst: 36e3,
			dmt: -1521,
			eat: 10800,
			eddt: -10800,
			edt: -14400,
			eest: 10800,
			eet: 7200,
			emt: -26248,
			ept: -14400,
			est: -18e3,
			ewt: -14400,
			ffmt: -14660,
			fmt: -4056,
			gdt: 39600,
			gmt: 0,
			gst: 36e3,
			hdt: -34200,
			hkst: 32400,
			hkt: 28800,
			hmt: -19776,
			hpt: -34200,
			hst: -36e3,
			hwt: -34200,
			iddt: 14400,
			idt: 10800,
			imt: 25025,
			ist: 7200,
			jdt: 36e3,
			jmt: 8440,
			jst: 32400,
			kdt: 36e3,
			kmt: 5736,
			kst: 30600,
			lst: 9394,
			mddt: -18e3,
			mdst: 16279,
			mdt: -21600,
			mest: 7200,
			met: 3600,
			mmt: 9017,
			mpt: -21600,
			msd: 14400,
			msk: 10800,
			mst: -25200,
			mwt: -21600,
			nddt: -5400,
			ndt: -9052,
			npt: -9e3,
			nst: -12600,
			nwt: -9e3,
			nzdt: 46800,
			nzmt: 41400,
			nzst: 43200,
			pddt: -21600,
			pdt: -25200,
			pkst: 21600,
			pkt: 18e3,
			plmt: 25590,
			pmt: -13236,
			ppmt: -17340,
			ppt: -25200,
			pst: -28800,
			pwt: -25200,
			qmt: -18840,
			rmt: 5794,
			sast: 7200,
			sdmt: -16800,
			sjmt: -20173,
			smt: -13884,
			sst: -39600,
			tbmt: 10751,
			tmt: 12344,
			uct: 0,
			utc: 0,
			wast: 7200,
			wat: 3600,
			wemt: 7200,
			west: 3600,
			wet: 0,
			wib: 25200,
			wita: 28800,
			wit: 32400,
			wmt: 5040,
			yddt: -25200,
			ydt: -28800,
			ypt: -28800,
			yst: -32400,
			ywt: -28800,
			a: 3600,
			b: 7200,
			c: 10800,
			d: 14400,
			e: 18e3,
			f: 21600,
			g: 25200,
			h: 28800,
			i: 32400,
			k: 36e3,
			l: 39600,
			m: 43200,
			n: -3600,
			o: -7200,
			p: -10800,
			q: -14400,
			r: -18e3,
			s: -21600,
			t: -25200,
			u: -28800,
			v: -32400,
			w: -36e3,
			x: -39600,
			y: -43200,
			z: 0
		}, X = {
			yesterday: {
				regex: /^yesterday/i,
				name: "yesterday",
				callback() {
					return --this.rd, this.resetTime();
				}
			},
			now: {
				regex: /^now/i,
				name: "now"
			},
			noon: {
				regex: /^noon/i,
				name: "noon",
				callback() {
					return this.resetTime() && this.time(12, 0, 0, 0);
				}
			},
			midnightOrToday: {
				regex: /^(midnight|today)/i,
				name: "midnight | today",
				callback() {
					return this.resetTime();
				}
			},
			tomorrow: {
				regex: /^tomorrow/i,
				name: "tomorrow",
				callback() {
					return this.rd += 1, this.resetTime();
				}
			},
			timestamp: {
				regex: /^@(-?\d+)/i,
				name: "timestamp",
				callback(e, t) {
					return this.rs += +t, this.y = 1970, this.m = 0, this.d = 1, this.dates = 0, this.resetTime() && this.zone(0);
				}
			},
			firstOrLastDay: {
				regex: /^(first|last) day of/i,
				name: "firstdayof | lastdayof",
				callback(e, t) {
					this.firstOrLastDayOfMonth = t.toLowerCase() === "first" ? 1 : -1;
				}
			},
			backOrFrontOf: {
				regex: RegExp("^(back|front) of " + M + A + j + "?", "i"),
				name: "backof | frontof",
				callback(e, t, n, r) {
					let i = +n, a = 15;
					return t.toLowerCase() === "back" || (--i, a = 45), i = q(i, r), this.resetTime() && this.time(i, a, 0, 0);
				}
			},
			mssqltime: {
				regex: RegExp("^" + N + ":" + F + ":" + L + "[:.]([0-9]+)" + j, "i"),
				name: "mssqltime",
				callback(e, t, n, r, i, a) {
					return this.time(q(+t, a), +n, +r, +i.substr(0, 3));
				}
			},
			oracledate: {
				regex: /^(\d{2})-([A-Z]{3})-(\d{2})$/i,
				name: "d-M-y",
				callback(e, t, n, r) {
					let i = {
						JAN: 0,
						FEB: 1,
						MAR: 2,
						APR: 3,
						MAY: 4,
						JUN: 5,
						JUL: 6,
						AUG: 7,
						SEP: 8,
						OCT: 9,
						NOV: 10,
						DEC: 11
					}[n.toUpperCase()] ?? NaN;
					return this.ymd(2e3 + parseInt(r, 10), i, parseInt(t, 10));
				}
			},
			timeLong12: {
				regex: RegExp("^" + N + "[:.]" + P + "[:.]" + L + A + j, "i"),
				name: "timelong12",
				callback(e, t, n, r, i) {
					return this.time(q(+t, i), +n, +r, 0);
				}
			},
			timeShort12: {
				regex: RegExp("^" + N + "[:.]" + F + A + j, "i"),
				name: "timeshort12",
				callback(e, t, n, r) {
					return this.time(q(+t, r), +n, 0, 0);
				}
			},
			timeTiny12: {
				regex: RegExp("^" + N + A + j, "i"),
				name: "timetiny12",
				callback(e, t, n) {
					return this.time(q(+t, n), 0, 0, 0);
				}
			},
			soap: {
				regex: RegExp("^" + B + "-" + H + "-" + W + "T" + dn + ":" + F + ":" + L + er + ir + "?", "i"),
				name: "soap",
				callback(e, t, n, r, i, a, o, s, c) {
					return this.ymd(+t, n - 1, +r) && this.time(+i, +a, +o, +s.substr(0, 3)) && this.zone(sr(c));
				}
			},
			wddx: {
				regex: RegExp("^" + B + "-" + V + "-" + U + "T" + M + ":" + P + ":" + I),
				name: "wddx",
				callback(e, t, n, r, i, a, o) {
					return this.ymd(+t, n - 1, +r) && this.time(+i, +a, +o, 0);
				}
			},
			exif: {
				regex: RegExp("^" + B + ":" + H + ":" + W + " " + dn + ":" + F + ":" + L, "i"),
				name: "exif",
				callback(e, t, n, r, i, a, o) {
					return this.ymd(+t, n - 1, +r) && this.time(+i, +a, +o, 0);
				}
			},
			xmlRpc: {
				regex: RegExp("^" + B + H + W + "T" + M + ":" + F + ":" + L),
				name: "xmlrpc",
				callback(e, t, n, r, i, a, o) {
					return this.ymd(+t, n - 1, +r) && this.time(+i, +a, +o, 0);
				}
			},
			xmlRpcNoColon: {
				regex: RegExp("^" + B + H + W + "[Tt]" + M + F + L),
				name: "xmlrpcnocolon",
				callback(e, t, n, r, i, a, o) {
					return this.ymd(+t, n - 1, +r) && this.time(+i, +a, +o, 0);
				}
			},
			clf: {
				regex: RegExp("^" + U + "/(" + G + ")/" + B + ":" + dn + ":" + F + ":" + L + k + ir, "i"),
				name: "clf",
				callback(e, t, n, r, i, a, o, s) {
					return this.ymd(+r, Y(n), +t) && this.time(+i, +a, +o, 0) && this.zone(sr(s));
				}
			},
			iso8601long: {
				regex: RegExp("^t?" + M + "[:.]" + P + "[:.]" + I + er, "i"),
				name: "iso8601long",
				callback(e, t, n, r, i) {
					return this.time(+t, +n, +r, +i.substr(0, 3));
				}
			},
			dateTextual: {
				regex: RegExp("^" + K + "[ .\\t-]*" + U + "[,.stndrh\\t ]+" + z, "i"),
				name: "datetextual",
				callback(e, t, n, r) {
					return this.ymd(J(r), Y(t), +n);
				}
			},
			pointedDate4: {
				regex: RegExp("^" + U + "[.\\t-]" + V + "[.-]" + B),
				name: "pointeddate4",
				callback(e, t, n, r) {
					return this.ymd(+r, n - 1, +t);
				}
			},
			pointedDate2: {
				regex: RegExp("^" + U + "[.\\t]" + V + "\\.([0-9]{2})"),
				name: "pointeddate2",
				callback(e, t, n, r) {
					return this.ymd(J(r), n - 1, +t);
				}
			},
			timeLong24: {
				regex: RegExp("^t?" + M + "[:.]" + P + "[:.]" + I),
				name: "timelong24",
				callback(e, t, n, r) {
					return this.time(+t, +n, +r, 0);
				}
			},
			dateNoColon: {
				regex: RegExp("^" + B + H + W),
				name: "datenocolon",
				callback(e, t, n, r) {
					return this.ymd(+t, n - 1, +r);
				}
			},
			pgydotd: {
				regex: RegExp("^" + B + "\\.?(00[1-9]|0[1-9][0-9]|[12][0-9][0-9]|3[0-5][0-9]|36[0-6])"),
				name: "pgydotd",
				callback(e, t, n) {
					return this.ymd(+t, 0, +n);
				}
			},
			timeShort24: {
				regex: RegExp("^t?" + M + "[:.]" + P, "i"),
				name: "timeshort24",
				callback(e, t, n) {
					return this.time(+t, +n, 0, 0);
				}
			},
			iso8601noColon: {
				regex: RegExp("^t?" + dn + F + L, "i"),
				name: "iso8601nocolon",
				callback(e, t, n, r) {
					return this.time(+t, +n, +r, 0);
				}
			},
			iso8601dateSlash: {
				regex: RegExp("^" + B + "/" + H + "/" + W + "/"),
				name: "iso8601dateslash",
				callback(e, t, n, r) {
					return this.ymd(+t, n - 1, +r);
				}
			},
			dateSlash: {
				regex: RegExp("^" + B + "/" + V + "/" + U),
				name: "dateslash",
				callback(e, t, n, r) {
					return this.ymd(+t, n - 1, +r);
				}
			},
			american: {
				regex: RegExp("^" + V + "/" + U + "/" + z),
				name: "american",
				callback(e, t, n, r) {
					return this.ymd(J(r), t - 1, +n);
				}
			},
			americanShort: {
				regex: RegExp("^" + V + "/" + U),
				name: "americanshort",
				callback(e, t, n) {
					return this.ymd(this.y, t - 1, +n);
				}
			},
			gnuDateShortOrIso8601date2: {
				regex: RegExp("^" + z + "-" + V + "-" + U),
				name: "gnudateshort | iso8601date2",
				callback(e, t, n, r) {
					return this.ymd(J(t), n - 1, +r);
				}
			},
			iso8601date4: {
				regex: RegExp("^([+-]?[0-9]{4})-" + H + "-" + W),
				name: "iso8601date4",
				callback(e, t, n, r) {
					return this.ymd(+t, n - 1, +r);
				}
			},
			gnuNoColon: {
				regex: RegExp("^t?" + dn + F, "i"),
				name: "gnunocolon",
				callback(e, t, n) {
					switch (this.times) {
						case 0: return this.time(+t, +n, 0, this.f);
						case 1: return this.y = 100 * t + +n, this.times++, !0;
						default: return !1;
					}
				}
			},
			gnuDateShorter: {
				regex: RegExp("^" + B + "-" + V),
				name: "gnudateshorter",
				callback(e, t, n) {
					return this.ymd(+t, n - 1, 1);
				}
			},
			pgTextReverse: {
				regex: RegExp("^(\\d{3,4}|[4-9]\\d|3[2-9])-(" + G + ")-" + W, "i"),
				name: "pgtextreverse",
				callback(e, t, n, r) {
					return this.ymd(J(t), Y(n), +r);
				}
			},
			dateFull: {
				regex: RegExp("^" + U + "[ \\t.-]*" + K + "[ \\t.-]*" + z, "i"),
				name: "datefull",
				callback(e, t, n, r) {
					return this.ymd(J(r), Y(n), +t);
				}
			},
			dateNoDay: {
				regex: RegExp("^" + K + "[ .\\t-]*" + B, "i"),
				name: "datenoday",
				callback(e, t, n) {
					return this.ymd(+n, Y(t), 1);
				}
			},
			dateNoDayRev: {
				regex: RegExp("^" + B + "[ .\\t-]*" + K, "i"),
				name: "datenodayrev",
				callback(e, t, n) {
					return this.ymd(+t, Y(n), 1);
				}
			},
			pgTextShort: {
				regex: RegExp("^(" + G + ")-" + W + "-" + z, "i"),
				name: "pgtextshort",
				callback(e, t, n, r) {
					return this.ymd(J(r), Y(t), +n);
				}
			},
			dateNoYear: {
				regex: RegExp("^" + ar, "i"),
				name: "datenoyear",
				callback(e, t, n) {
					return this.ymd(this.y, Y(t), +n);
				}
			},
			dateNoYearRev: {
				regex: RegExp("^" + U + "[ .\\t-]*" + K, "i"),
				name: "datenoyearrev",
				callback(e, t, n) {
					return this.ymd(this.y, Y(n), +t);
				}
			},
			isoWeekDay: {
				regex: RegExp("^" + B + "-?W(0[1-9]|[1-4][0-9]|5[0-3])(?:-?([0-7]))?"),
				name: "isoweekday | isoweek",
				callback(e, t, n, r) {
					let i = r ? +r : 1;
					if (!this.ymd(+t, 0, 1)) return !1;
					let a = new Date(this.y, this.m, this.d).getDay();
					return a = 0 - (a > 4 ? a - 7 : a), this.rd += a + 7 * (n - 1) + i, !0;
				}
			},
			relativeText: {
				regex: RegExp("^(first|second|third|fourth|fifth|sixth|seventh|eighth?|ninth|tenth|eleventh|twelfth|" + nr + ")" + k + "(" + R + ")", "i"),
				name: "relativetext",
				callback(e, t, n) {
					let { amount: r } = function(e) {
						let t = e.toLowerCase();
						return {
							amount: {
								last: -1,
								previous: -1,
								this: 0,
								first: 1,
								next: 1,
								second: 2,
								third: 3,
								fourth: 4,
								fifth: 5,
								sixth: 6,
								seventh: 7,
								eight: 8,
								eighth: 8,
								ninth: 9,
								tenth: 10,
								eleventh: 11,
								twelfth: 12
							}[t] ?? 0,
							behavior: { this: 1 }[t] || 0
						};
					}(t);
					switch (n.toLowerCase()) {
						case "sec":
						case "secs":
						case "second":
						case "seconds":
							this.rs += r;
							break;
						case "min":
						case "mins":
						case "minute":
						case "minutes":
							this.ri += r;
							break;
						case "hour":
						case "hours":
							this.rh += r;
							break;
						case "day":
						case "days":
							this.rd += r;
							break;
						case "fortnight":
						case "fortnights":
						case "forthnight":
						case "forthnights":
							this.rd += 14 * r;
							break;
						case "week":
						case "weeks":
							this.rd += 7 * r;
							break;
						case "month":
						case "months":
							this.rm += r;
							break;
						case "year":
						case "years":
							this.ry += r;
							break;
						case "mon":
						case "monday":
						case "tue":
						case "tuesday":
						case "wed":
						case "wednesday":
						case "thu":
						case "thursday":
						case "fri":
						case "friday":
						case "sat":
						case "saturday":
						case "sun":
						case "sunday": this.resetTime(), this.weekday = or(n, 7), this.weekdayBehavior = 1, this.rd += 7 * (r > 0 ? r - 1 : r);
					}
				}
			},
			relative: {
				regex: RegExp("^([+-]*)[ \\t]*(\\d+)" + A + "(" + R + "|week)", "i"),
				name: "relative",
				callback(e, t, n, r) {
					let i = t.replace(/[^-]/g, "").length, a = +n * (-1) ** i;
					switch (r.toLowerCase()) {
						case "sec":
						case "secs":
						case "second":
						case "seconds":
							this.rs += a;
							break;
						case "min":
						case "mins":
						case "minute":
						case "minutes":
							this.ri += a;
							break;
						case "hour":
						case "hours":
							this.rh += a;
							break;
						case "day":
						case "days":
							this.rd += a;
							break;
						case "fortnight":
						case "fortnights":
						case "forthnight":
						case "forthnights":
							this.rd += 14 * a;
							break;
						case "week":
						case "weeks":
							this.rd += 7 * a;
							break;
						case "month":
						case "months":
							this.rm += a;
							break;
						case "year":
						case "years":
							this.ry += a;
							break;
						case "mon":
						case "monday":
						case "tue":
						case "tuesday":
						case "wed":
						case "wednesday":
						case "thu":
						case "thursday":
						case "fri":
						case "friday":
						case "sat":
						case "saturday":
						case "sun":
						case "sunday": this.resetTime(), this.weekday = or(r, 7), this.weekdayBehavior = 1, this.rd += 7 * (a > 0 ? a - 1 : a);
					}
				}
			},
			dayText: {
				regex: RegExp("^(" + tr + ")", "i"),
				name: "daytext",
				callback(e, t) {
					this.resetTime(), this.weekday = or(t, 0), this.weekdayBehavior !== 2 && (this.weekdayBehavior = 1);
				}
			},
			relativeTextWeek: {
				regex: RegExp("^(" + nr + ")" + k + "week", "i"),
				name: "relativetextweek",
				callback(e, t) {
					switch (this.weekdayBehavior = 2, t.toLowerCase()) {
						case "this":
							this.rd += 0;
							break;
						case "next":
							this.rd += 7;
							break;
						case "last":
						case "previous": this.rd -= 7;
					}
					isNaN(this.weekday) && (this.weekday = 1);
				}
			},
			monthFullOrMonthAbbr: {
				regex: RegExp("^(" + rr + "|" + G + ")", "i"),
				name: "monthfull | monthabbr",
				callback(e, t) {
					return this.ymd(this.y, Y(t), this.d);
				}
			},
			tzCorrection: {
				regex: RegExp("^" + ir, "i"),
				name: "tzcorrection",
				callback(e) {
					return this.zone(sr(e));
				}
			},
			tzAbbr: {
				regex: /* @__PURE__ */ RegExp("^\\(?([a-zA-Z]{1,6})\\)?"),
				name: "tzabbr",
				callback(e, t) {
					let n = cr[t.toLowerCase()];
					return n != null && !Number.isNaN(n) && this.zone(n);
				}
			},
			ago: {
				regex: /^ago/i,
				name: "ago",
				callback() {
					this.ry = -this.ry, this.rm = -this.rm, this.rd = -this.rd, this.rh = -this.rh, this.ri = -this.ri, this.rs = -this.rs, this.rf = -this.rf;
				}
			},
			year4: {
				regex: RegExp("^" + B),
				name: "year4",
				callback(e, t) {
					return this.y = +t, !0;
				}
			},
			whitespace: {
				regex: /^[ .,\t]+/,
				name: "whitespace"
			},
			dateShortWithTimeLong: {
				regex: RegExp("^" + ar + "t?" + M + "[:.]" + P + "[:.]" + I, "i"),
				name: "dateshortwithtimelong",
				callback(e, t, n, r, i, a) {
					return this.ymd(this.y, Y(t), +n) && this.time(+r, +i, +a, 0);
				}
			},
			dateShortWithTimeLong12: {
				regex: RegExp("^" + ar + N + "[:.]" + P + "[:.]" + L + A + j, "i"),
				name: "dateshortwithtimelong12",
				callback(e, t, n, r, i, a, o) {
					return this.ymd(this.y, Y(t), +n) && this.time(q(+r, o), +i, +a, 0);
				}
			},
			dateShortWithTimeShort: {
				regex: RegExp("^" + ar + "t?" + M + "[:.]" + P, "i"),
				name: "dateshortwithtimeshort",
				callback(e, t, n, r, i) {
					return this.ymd(this.y, Y(t), +n) && this.time(+r, +i, 0, 0);
				}
			},
			dateShortWithTimeShort12: {
				regex: RegExp("^" + ar + N + "[:.]" + F + A + j, "i"),
				name: "dateshortwithtimeshort12",
				callback(e, t, n, r, i, a) {
					return this.ymd(this.y, Y(t), +n) && this.time(q(+r, a), +i, 0, 0);
				}
			}
		}, lr = {
			y: NaN,
			m: NaN,
			d: NaN,
			h: NaN,
			i: NaN,
			s: NaN,
			f: NaN,
			ry: 0,
			rm: 0,
			rd: 0,
			rh: 0,
			ri: 0,
			rs: 0,
			rf: 0,
			weekday: NaN,
			weekdayBehavior: 0,
			firstOrLastDayOfMonth: 0,
			z: NaN,
			dates: 0,
			times: 0,
			zones: 0,
			ymd(e, t, n) {
				return !(this.dates > 0) && (this.dates++, this.y = e, this.m = t, this.d = n, !0);
			},
			time(e, t, n, r) {
				return !(this.times > 0) && (this.times++, this.h = e, this.i = t, this.s = n, this.f = r, !0);
			},
			resetTime() {
				return this.h = 0, this.i = 0, this.s = 0, this.f = 0, this.times = 0, !0;
			},
			zone(e) {
				return this.zones <= 1 && (this.zones++, this.z = e, !0);
			},
			toDate(e) {
				switch (this.dates && !this.times && (this.h = this.i = this.s = this.f = 0), isNaN(this.y) && (this.y = e.getFullYear()), isNaN(this.m) && (this.m = e.getMonth()), isNaN(this.d) && (this.d = e.getDate()), isNaN(this.h) && (this.h = e.getHours()), isNaN(this.i) && (this.i = e.getMinutes()), isNaN(this.s) && (this.s = e.getSeconds()), isNaN(this.f) && (this.f = e.getMilliseconds()), this.firstOrLastDayOfMonth) {
					case 1:
						this.d = 1;
						break;
					case -1: this.d = 0, this.m += 1;
				}
				if (!isNaN(this.weekday)) {
					let t = new Date(e.getTime());
					t.setFullYear(this.y, this.m, this.d), t.setHours(this.h, this.i, this.s, this.f);
					let n = t.getDay();
					if (this.weekdayBehavior === 2) n === 0 && this.weekday !== 0 && (this.weekday = -6), this.weekday === 0 && n !== 0 && (this.weekday = 7), this.d -= n, this.d += this.weekday;
					else {
						let e = this.weekday - n;
						(this.rd < 0 && e < 0 || this.rd >= 0 && e <= -this.weekdayBehavior) && (e += 7), this.weekday >= 0 ? this.d += e : this.d -= 7 - (Math.abs(this.weekday) - n), this.weekday = NaN;
					}
				}
				this.y += this.ry, this.m += this.rm, this.d += this.rd, this.h += this.rh, this.i += this.ri, this.s += this.rs, this.f += this.rf, this.ry = this.rm = this.rd = 0, this.rh = this.ri = this.rs = this.rf = 0;
				let t = new Date(e.getTime());
				switch (t.setFullYear(this.y, this.m, this.d), t.setHours(this.h, this.i, this.s, this.f), this.firstOrLastDayOfMonth) {
					case 1:
						t.setDate(1);
						break;
					case -1: t.setMonth(t.getMonth() + 1, 0);
				}
				return isNaN(this.z) || t.getTimezoneOffset() === this.z || (t.setUTCFullYear(t.getFullYear(), t.getMonth(), t.getDate()), t.setUTCHours(t.getHours(), t.getMinutes(), t.getSeconds() - this.z, t.getMilliseconds())), t;
			}
		};
		function ur(e, t) {
			let n = t ?? Math.floor(Date.now() / 1e3), r = [
				X.yesterday,
				X.now,
				X.noon,
				X.midnightOrToday,
				X.tomorrow,
				X.timestamp,
				X.firstOrLastDay,
				X.backOrFrontOf,
				X.timeTiny12,
				X.timeShort12,
				X.timeLong12,
				X.mssqltime,
				X.oracledate,
				X.timeShort24,
				X.timeLong24,
				X.iso8601long,
				X.gnuNoColon,
				X.iso8601noColon,
				X.americanShort,
				X.american,
				X.iso8601date4,
				X.iso8601dateSlash,
				X.dateSlash,
				X.gnuDateShortOrIso8601date2,
				X.gnuDateShorter,
				X.dateFull,
				X.pointedDate4,
				X.pointedDate2,
				X.dateNoDay,
				X.dateNoDayRev,
				X.dateTextual,
				X.dateNoYear,
				X.dateNoYearRev,
				X.dateNoColon,
				X.xmlRpc,
				X.xmlRpcNoColon,
				X.soap,
				X.wddx,
				X.exif,
				X.pgydotd,
				X.isoWeekDay,
				X.pgTextShort,
				X.pgTextReverse,
				X.clf,
				X.year4,
				X.ago,
				X.dayText,
				X.relativeTextWeek,
				X.relativeText,
				X.monthFullOrMonthAbbr,
				X.tzCorrection,
				X.tzAbbr,
				X.dateShortWithTimeShort12,
				X.dateShortWithTimeLong12,
				X.dateShortWithTimeShort,
				X.dateShortWithTimeLong,
				X.relative,
				X.whitespace
			], i = { ...lr };
			for (; e.length;) {
				let t = null, n = null;
				for (let i of r) {
					let r = e.match(i.regex);
					r && (!t || r[0].length > t[0].length) && (t = r, n = i);
				}
				if (!n || !t || n.callback && !1 === n.callback.apply(i, t)) return !1;
				e = e.substr(t[0].length), n = null, t = null;
			}
			return Math.floor(i.toDate(/* @__PURE__ */ new Date(1e3 * n)).getTime() / 1e3);
		}
		var dr, ei = { exports: {} }, ti = (t = (dr || (dr = 1, function(e) {
			e.exports = function() {
				var e = "millisecond", t = "second", n = "minute", r = "hour", i = "week", a = "month", o = "quarter", s = "year", c = "date", l = "Invalid Date", u = /^(\d{4})[-/]?(\d{1,2})?[-/]?(\d{0,2})[Tt\s]*(\d{1,2})?:?(\d{1,2})?:?(\d{1,2})?[.:]?(\d+)?$/, d = /\[([^\]]+)]|YYYY|YY|M{1,4}|D{1,2}|d{1,4}|H{1,2}|h{1,2}|a|A|m{1,2}|s{1,2}|Z{1,2}|SSS/g, f = {
					name: "en",
					weekdays: "Sunday_Monday_Tuesday_Wednesday_Thursday_Friday_Saturday".split("_"),
					months: "January_February_March_April_May_June_July_August_September_October_November_December".split("_"),
					ordinal: function(e) {
						var t = [
							"th",
							"st",
							"nd",
							"rd"
						], n = e % 100;
						return "[" + e + (t[(n - 20) % 10] || t[n] || t[0]) + "]";
					}
				}, p = function(e, t, n) {
					var r = String(e);
					return !r || r.length >= t ? e : "" + Array(t + 1 - r.length).join(n) + e;
				}, m = {
					s: p,
					z: function(e) {
						var t = -e.utcOffset(), n = Math.abs(t), r = Math.floor(n / 60), i = n % 60;
						return (t <= 0 ? "+" : "-") + p(r, 2, "0") + ":" + p(i, 2, "0");
					},
					m: function e(t, n) {
						if (t.date() < n.date()) return -e(n, t);
						var r = 12 * (n.year() - t.year()) + (n.month() - t.month()), i = t.clone().add(r, a), o = n - i < 0, s = t.clone().add(r + (o ? -1 : 1), a);
						return +(-(r + (n - i) / (o ? i - s : s - i)) || 0);
					},
					a: function(e) {
						return e < 0 ? Math.ceil(e) || 0 : Math.floor(e);
					},
					p: function(l) {
						return {
							M: a,
							y: s,
							w: i,
							d: "day",
							D: c,
							h: r,
							m: n,
							s: t,
							ms: e,
							Q: o
						}[l] || String(l || "").toLowerCase().replace(/s$/, "");
					},
					u: function(e) {
						return e === void 0;
					}
				}, h = "en", g = {};
				g[h] = f;
				var _ = "$isDayjsObject", v = function(e) {
					return e instanceof S || !(!e || !e[_]);
				}, y = function e(t, n, r) {
					var i;
					if (!t) return h;
					if (typeof t == "string") {
						var a = t.toLowerCase();
						g[a] && (i = a), n && (g[a] = n, i = a);
						var o = t.split("-");
						if (!i && o.length > 1) return e(o[0]);
					} else {
						var s = t.name;
						g[s] = t, i = s;
					}
					return !r && i && (h = i), i || !r && h;
				}, b = function(e, t) {
					if (v(e)) return e.clone();
					var n = typeof t == "object" ? t : {};
					return n.date = e, n.args = arguments, new S(n);
				}, x = m;
				x.l = y, x.i = v, x.w = function(e, t) {
					return b(e, {
						locale: t.$L,
						utc: t.$u,
						x: t.$x,
						$offset: t.$offset
					});
				};
				var S = function() {
					function f(e) {
						this.$L = y(e.locale, null, !0), this.parse(e), this.$x = this.$x || e.x || {}, this[_] = !0;
					}
					var p = f.prototype;
					return p.parse = function(e) {
						this.$d = function(e) {
							var t = e.date, n = e.utc;
							if (t === null) return /* @__PURE__ */ new Date(NaN);
							if (x.u(t)) return /* @__PURE__ */ new Date();
							if (t instanceof Date) return new Date(t);
							if (typeof t == "string" && !/Z$/i.test(t)) {
								var r = t.match(u);
								if (r) {
									var i = r[2] - 1 || 0, a = (r[7] || "0").substring(0, 3);
									return n ? new Date(Date.UTC(r[1], i, r[3] || 1, r[4] || 0, r[5] || 0, r[6] || 0, a)) : new Date(r[1], i, r[3] || 1, r[4] || 0, r[5] || 0, r[6] || 0, a);
								}
							}
							return new Date(t);
						}(e), this.init();
					}, p.init = function() {
						var e = this.$d;
						this.$y = e.getFullYear(), this.$M = e.getMonth(), this.$D = e.getDate(), this.$W = e.getDay(), this.$H = e.getHours(), this.$m = e.getMinutes(), this.$s = e.getSeconds(), this.$ms = e.getMilliseconds();
					}, p.$utils = function() {
						return x;
					}, p.isValid = function() {
						return this.$d.toString() !== l;
					}, p.isSame = function(e, t) {
						var n = b(e);
						return this.startOf(t) <= n && n <= this.endOf(t);
					}, p.isAfter = function(e, t) {
						return b(e) < this.startOf(t);
					}, p.isBefore = function(e, t) {
						return this.endOf(t) < b(e);
					}, p.$g = function(e, t, n) {
						return x.u(e) ? this[t] : this.set(n, e);
					}, p.unix = function() {
						return Math.floor(this.valueOf() / 1e3);
					}, p.valueOf = function() {
						return this.$d.getTime();
					}, p.startOf = function(e, o) {
						var l = this, u = !!x.u(o) || o, d = x.p(e), f = function(e, t) {
							var n = x.w(l.$u ? Date.UTC(l.$y, t, e) : new Date(l.$y, t, e), l);
							return u ? n : n.endOf("day");
						}, p = function(e, t) {
							return x.w(l.toDate()[e].apply(l.toDate("s"), (u ? [
								0,
								0,
								0,
								0
							] : [
								23,
								59,
								59,
								999
							]).slice(t)), l);
						}, m = this.$W, h = this.$M, g = this.$D, _ = "set" + (this.$u ? "UTC" : "");
						switch (d) {
							case s: return u ? f(1, 0) : f(31, 11);
							case a: return u ? f(1, h) : f(0, h + 1);
							case i:
								var v = this.$locale().weekStart || 0, y = (m < v ? m + 7 : m) - v;
								return f(u ? g - y : g + (6 - y), h);
							case "day":
							case c: return p(_ + "Hours", 0);
							case r: return p(_ + "Minutes", 1);
							case n: return p(_ + "Seconds", 2);
							case t: return p(_ + "Milliseconds", 3);
							default: return this.clone();
						}
					}, p.endOf = function(e) {
						return this.startOf(e, !1);
					}, p.$set = function(i, o) {
						var l, u = x.p(i), d = "set" + (this.$u ? "UTC" : ""), f = (l = {}, l.day = d + "Date", l[c] = d + "Date", l[a] = d + "Month", l[s] = d + "FullYear", l[r] = d + "Hours", l[n] = d + "Minutes", l[t] = d + "Seconds", l[e] = d + "Milliseconds", l)[u], p = u === "day" ? this.$D + (o - this.$W) : o;
						if (u === a || u === s) {
							var m = this.clone().set(c, 1);
							m.$d[f](p), m.init(), this.$d = m.set(c, Math.min(this.$D, m.daysInMonth())).$d;
						} else f && this.$d[f](p);
						return this.init(), this;
					}, p.set = function(e, t) {
						return this.clone().$set(e, t);
					}, p.get = function(e) {
						return this[x.p(e)]();
					}, p.add = function(e, o) {
						var c, l = this;
						e = Number(e);
						var u = x.p(o), d = function(t) {
							var n = b(l);
							return x.w(n.date(n.date() + Math.round(t * e)), l);
						};
						if (u === a) return this.set(a, this.$M + e);
						if (u === s) return this.set(s, this.$y + e);
						if (u === "day") return d(1);
						if (u === i) return d(7);
						var f = (c = {}, c[n] = 6e4, c[r] = 36e5, c[t] = 1e3, c)[u] || 1, p = this.$d.getTime() + e * f;
						return x.w(p, this);
					}, p.subtract = function(e, t) {
						return this.add(-1 * e, t);
					}, p.format = function(e) {
						var t = this, n = this.$locale();
						if (!this.isValid()) return n.invalidDate || l;
						var r = e || "YYYY-MM-DDTHH:mm:ssZ", i = x.z(this), a = this.$H, o = this.$m, s = this.$M, c = n.weekdays, u = n.months, f = n.meridiem, p = function(e, n, i, a) {
							return e && (e[n] || e(t, r)) || i[n].slice(0, a);
						}, m = function(e) {
							return x.s(a % 12 || 12, e, "0");
						}, h = f || function(e, t, n) {
							var r = e < 12 ? "AM" : "PM";
							return n ? r.toLowerCase() : r;
						};
						return r.replace(d, function(e, r) {
							return r || function(e) {
								switch (e) {
									case "YY": return String(t.$y).slice(-2);
									case "YYYY": return x.s(t.$y, 4, "0");
									case "M": return s + 1;
									case "MM": return x.s(s + 1, 2, "0");
									case "MMM": return p(n.monthsShort, s, u, 3);
									case "MMMM": return p(u, s);
									case "D": return t.$D;
									case "DD": return x.s(t.$D, 2, "0");
									case "d": return String(t.$W);
									case "dd": return p(n.weekdaysMin, t.$W, c, 2);
									case "ddd": return p(n.weekdaysShort, t.$W, c, 3);
									case "dddd": return c[t.$W];
									case "H": return String(a);
									case "HH": return x.s(a, 2, "0");
									case "h": return m(1);
									case "hh": return m(2);
									case "a": return h(a, o, !0);
									case "A": return h(a, o, !1);
									case "m": return String(o);
									case "mm": return x.s(o, 2, "0");
									case "s": return String(t.$s);
									case "ss": return x.s(t.$s, 2, "0");
									case "SSS": return x.s(t.$ms, 3, "0");
									case "Z": return i;
								}
								return null;
							}(e) || i.replace(":", "");
						});
					}, p.utcOffset = function() {
						return 15 * -Math.round(this.$d.getTimezoneOffset() / 15);
					}, p.diff = function(e, c, l) {
						var u, d = this, f = x.p(c), p = b(e), m = (p.utcOffset() - this.utcOffset()) * 6e4, h = this - p, g = function() {
							return x.m(d, p);
						};
						switch (f) {
							case s:
								u = g() / 12;
								break;
							case a:
								u = g();
								break;
							case o:
								u = g() / 3;
								break;
							case i:
								u = (h - m) / 6048e5;
								break;
							case "day":
								u = (h - m) / 864e5;
								break;
							case r:
								u = h / 36e5;
								break;
							case n:
								u = h / 6e4;
								break;
							case t:
								u = h / 1e3;
								break;
							default: u = h;
						}
						return l ? u : x.a(u);
					}, p.daysInMonth = function() {
						return this.endOf(a).$D;
					}, p.$locale = function() {
						return g[this.$L];
					}, p.locale = function(e, t) {
						if (!e) return this.$L;
						var n = this.clone(), r = y(e, t, !0);
						return r && (n.$L = r), n;
					}, p.clone = function() {
						return x.w(this.$d, this);
					}, p.toDate = function() {
						return new Date(this.valueOf());
					}, p.toJSON = function() {
						return this.isValid() ? this.toISOString() : null;
					}, p.toISOString = function() {
						return this.$d.toISOString();
					}, p.toString = function() {
						return this.$d.toUTCString();
					}, f;
				}(), ee = S.prototype;
				return b.prototype = ee, [
					["$ms", e],
					["$s", t],
					["$m", n],
					["$H", r],
					["$W", "day"],
					["$M", a],
					["$y", s],
					["$D", c]
				].forEach(function(e) {
					ee[e[1]] = function(t) {
						return this.$g(t, e[0], e[1]);
					};
				}), b.extend = function(e, t) {
					return e.$i ||= (e(t, S, b), !0), b;
				}, b.locale = y, b.isDayjs = v, b.unix = function(e) {
					return b(1e3 * e);
				}, b.en = g[h], b.Ls = g, b.p = {}, b;
			}();
		}(ei)), ei.exports)) && t.__esModule && Object.prototype.hasOwnProperty.call(t, "default") ? t.default : t;
		let ni = (e) => typeof e == "string", ri = (e, t) => e.format(t), ii = {
			isString: ni,
			strLen: (e) => ni(e) ? e.length : 0,
			isEmail: (e) => !!ni(e) && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(e),
			isPhone: (e) => !!ni(e) && (e.substring(0, 2) === "+1" && (e = e.substring(2)), /^\d{10}$/.test(e.replace(/\D/g, ""))),
			isNull: (e) => e === null,
			isCurrency: (e) => /(?=.*?\d)^\$?(([1-9]\d{0,2}(,\d{3})*)|\d+)?(\.\d{1,2})?$/.test(e),
			now: () => ti(),
			dateFormat: ri,
			year: (e) => ri(e, "YYYY"),
			date: (e) => ri(e, "YYYY-MM-DD"),
			string: (e) => e == null || e.toString === void 0 ? "" : e.toString(),
			int: (e) => parseInt(e)
		}, ai = {
			strtolower: ut,
			strtoupper: dt,
			explode: rt,
			strlen: lt,
			strstr: tn,
			stristr: nn,
			substr: en,
			implode: sn,
			count: on,
			array_intersect: (...e) => un.getEvaluator()(null, ...e),
			date: O,
			strtotime: ur
		};
		e.AbstractProvider = tt, e.ArrayAdapter = ue, e.ArrayProvider = class extends tt {
			getFunctions() {
				return [
					cn,
					ln,
					un
				];
			}
		}, e.BasicProvider = class extends tt {
			getFunctions() {
				return [nt];
			}
		}, e.CacheItem = T, e.CompileRuntime = ai, e.Compiler = oe, e.DateProvider = class extends tt {
			getFunctions() {
				return [new E("date", function(e, t) {
					let n = "";
					return t && (n = `, ${t}`), `__runtime.date(${e}${n})`;
				}, function(e, t, n) {
					return O(t, n);
				}), new E("strtotime", function(e, t) {
					let n = "";
					return t && (n = `, ${t}`), `__runtime.strtotime(${e}${n})`;
				}, function(e, t, n) {
					return ur(t, n);
				})];
			}
		}, e.Expression = se, e.ExpressionFunction = E, e.ExpressionLanguage = et, e.IGNORE_UNKNOWN_FUNCTIONS = 2, e.IGNORE_UNKNOWN_VARIABLES = 1, e.Node = v, e.OPERATOR_LEFT = 1, e.OPERATOR_RIGHT = 2, e.ParsedExpression = ce, e.Parser = ae, e.StringProvider = class extends tt {
			getFunctions() {
				return [
					new E("strtolower", (e) => "__runtime.strtolower(" + e + ")", (e, t) => ut(t)),
					new E("strtoupper", (e) => "__runtime.strtoupper(" + e + ")", (e, t) => dt(t)),
					new E("explode", (e, t, n = "null") => `__runtime.explode(${e}, ${t}, ${n})`, (e, t, n, r = null) => rt(t, n, r)),
					new E("strlen", function(e) {
						return `__runtime.strlen(${e})`;
					}, function(e, t) {
						return lt(t);
					}),
					new E("strstr", function(e, t, n) {
						let r = "";
						return n && (r = `, ${n}`), `__runtime.strstr(${e}, ${t}${r})`;
					}, function(e, t, n, r) {
						return tn(t, n, r);
					}),
					new E("stristr", function(e, t, n) {
						let r = "";
						return n && (r = `, ${n}`), `__runtime.stristr(${e}, ${t}${r})`;
					}, function(e, t, n, r) {
						return nn(t, n, r);
					}),
					new E("substr", function(e, t, n) {
						let r = "";
						return n && (r = `, ${n}`), `__runtime.substr(${e}, ${t}${r})`;
					}, function(e, t, n, r) {
						return en(t, n, r);
					})
				];
			}
		}, e.SyntaxError = i, e.Token = o, e.TokenStream = a, e.default = et, e.defaultCustomFunctions = ii, e.tokenize = s, Object.defineProperty(e, "__esModule", { value: !0 });
	}), function(e) {
		var t = e.ExpressionLanguage;
		if (t && typeof t.ExpressionLanguage == "function") {
			var n = t.ExpressionLanguage;
			Object.keys(t).forEach(function(e) {
				e in n || (n[e] = t[e]);
			}), e.ExpressionLanguage = n;
		}
	}(typeof globalThis < "u" ? globalThis : typeof self < "u" ? self : n);
})))(), 1), c = null;
function l(e) {
	return e == null ? "" : String(e);
}
function u(e) {
	return typeof e == "string" ? e.trim() === "" : e == null || typeof e == "object" && Object.keys(e).length === 0;
}
var d = {
	notContains: (e, t) => Array.isArray(e) ? !e.some((e) => l(e) === l(t)) : !l(e).includes(l(t)),
	startsWith: (e, t) => l(e).startsWith(l(t)),
	endsWith: (e, t) => l(e).endsWith(l(t)),
	empty: (e) => u(e),
	notEmpty: (e) => !u(e),
	sum: (e) => (Array.isArray(e) ? e : [e]).reduce((e, t) => e + ((typeof t == "number" ? !Number.isNaN(t) : typeof t == "string" && t.trim() !== "" && !Number.isNaN(Number(t))) ? Number(t) : 0), 0)
};
function f(e) {
	return (e.formula?.expression || e.formula?.formula || "").trim();
}
function p(e) {
	return Object.entries(e.formula?.variables || {}).filter((e) => !!e[1]?.sourceKey);
}
function m(e, t) {
	return Object.entries(e).forEach(([t, n]) => {
		if (Array.isArray(n)) {
			let r = n.map((e) => typeof e == "string" && e.trim() !== "" && !Number.isNaN(Number(e)) ? Number(e) : e), i = r.filter((e) => typeof e == "number");
			e[t] = i.length === r.length && r.length > 0 ? i.reduce((e, t) => e + Number(t || 0), 0) : r;
		} else typeof n == "string" && n.trim() !== "" && !Number.isNaN(Number(n)) && (e[t] = Number(n));
	}), e;
}
function h(e, t) {
	if (t.formatting !== "number") return typeof e == "number" || typeof e == "string" ? e : "";
	let n = e;
	Array.isArray(n) && (n = n.reduce((e, t) => e + Number(t || 0), 0));
	let r = typeof t.decimals == "number" ? t.decimals : 0, i = Number(n || 0).toFixed(r);
	return `${t.prefix || ""}${i}${t.suffix || ""}`;
}
function g(e, t) {
	if (e.numberFormat) {
		let { prefix: n = "", suffix: r = "" } = e.numberFormat, i = (e) => {
			let t = e;
			return n && t.startsWith(n) && (t = t.slice(n.length)), r && t.endsWith(r) && (t = t.slice(0, -r.length)), Number(t || 0);
		};
		return Array.isArray(t) ? t.map(i) : i(t);
	}
	let n = e.type?.endsWith("\\Number");
	return e.type?.endsWith("\\Checkboxes") ? Array.isArray(t) ? t.length ? t : "" : t ? [t] : "" : Array.isArray(t) ? t.length ? n ? t.map((e) => Number(e || 0)) : t : "" : n ? Number(t || 0) : t;
}
function _(e, t, n) {
	return h(function() {
		if (!c) {
			let e = new (function() {
				let e = s, t = e.ExpressionLanguage || e.default || s;
				if (typeof t != "function") throw TypeError("Unable to resolve expression-language constructor.");
				return t;
			}())();
			Object.entries(d).forEach(([t, n]) => {
				e.register(t, () => "", (e, ...t) => n(...t));
			}), c = e;
		}
		return c;
	}().evaluate(e, t), n);
}
// src/schema.ts
var v = /* @__PURE__ */ new Set([
	"single-line-text",
	"multi-line-text",
	"number",
	"email",
	"phone",
	"dropdown",
	"radio",
	"checkboxes",
	"agree",
	"date",
	"name",
	"address",
	"repeater",
	"signature",
	"file"
]);
function y(e) {
	return e.pages.flatMap((e) => e.rows.flatMap((e) => e.fields));
}
function b(e, t) {
	return y(e).find((e) => e.id === t);
}
function x(e, t) {
	return y(e).find((e) => e.handle === t);
}
function e(e, t) {
	return Object.fromEntries(Object.entries(t).map(([t, n]) => [b(e, t)?.handle ?? t, n]));
}
function ee(e) {
	return v.has(e);
}
function te(e) {
	if (!e.client?.children) throw Error(`Field "${e.handle}" is missing client-rendered value metadata. Update Formie and its packages together.`);
	return {
		structure: e.client.children.model,
		valueType: e.client.valueType
	};
}
function ne(e) {
	return te(e).structure;
}
function C(e) {
	let t = ne(e);
	return (t === "fixed-parent" || t === "container-parent") && R(e).length > 0;
}
var w = {
	text: "single-line-text",
	textarea: "multi-line-text",
	boolean: "agree",
	file: "file",
	select: "dropdown",
	"radio-group": "radio",
	"checkbox-group": "checkboxes",
	signature: "signature",
	table: "table"
}, re = {
	likert: "survey-likert",
	rank: "survey-rank",
	rating: "survey-rating",
	dropdown: "dropdown",
	radio: "radio",
	checkboxes: "checkboxes",
	singleLineText: "single-line-text",
	multiLineText: "multi-line-text"
};
function ie(e) {
	if (ee(e.type) || e.type === "table" || e.type === "section") return e.type;
	let t = typeof e.input.fieldKind == "string" ? e.input.fieldKind : null;
	return e.type === "survey" ? re[typeof e.input.displayType == "string" ? e.input.displayType : ""] ?? (t === "radio-group" ? "radio" : t === "checkbox-group" ? "checkboxes" : e.type) : t && w[t] || e.type;
}
function ae(e) {
	return e.type === "calculations";
}
function t(e, t) {
	if (e.type !== "summary") return null;
	let n = t?.summaryTokens?.[e.uid];
	return `<div data-formie-summary-container${typeof n == "string" && n ? ` data-formie-summary-token="${n.replace(/[&"<>]/g, (e) => `&#${e.charCodeAt(0)};`)}"` : ""}><div data-formie-summary-blocks></div></div>`;
}
function n(e, t) {
	let [n, ...r] = t.split(".");
	return [b(e, n)?.handle ?? n, ...r].join(".");
}
var ce = {
	"address-auto-complete": "data-formie-address-autocomplete-input",
	address1: "data-formie-address-line1-input",
	address2: "data-formie-address-line2-input",
	address3: "data-formie-address-line3-input",
	"address-city": "data-formie-address-city-input",
	"address-state": "data-formie-address-state-input",
	"address-zip": "data-formie-address-zip-input",
	"address-country": "data-formie-address-country-input"
};
function le(e) {
	return ce[e.type] ?? null;
}
function r(e) {
	return e.type === "address-auto-complete";
}
function T(e, t) {
	let n = (e) => e.replace(/[&"<>]/g, (e) => `&#${e.charCodeAt(0)};`), r = typeof e.input.defaultValue == "string" ? e.input.defaultValue : "";
	return `<input ${Object.entries({
		type: "search",
		...t,
		value: r,
		autocomplete: "autocomplete",
		"aria-autocomplete": "list",
		"data-autocomplete": !0,
		"data-formie-address-autocomplete-input": !0
	}).filter(([, e]) => e != null && e !== !1).map(([e, t]) => t === !0 ? e : `${e}="${n(String(t))}"`).join(" ")}>${typeof e.input.currentLocationLabel == "string" && e.input.currentLocationLabel ? `<button type="button" data-formie-address-location>${n(e.input.currentLocationLabel)}</button>` : ""}`;
}
function de(e, t) {
	return Object.fromEntries(R(t).flatMap((t) => {
		let n = le(t), r = n ? e.querySelector(`[${n}]`) : null;
		return r instanceof HTMLInputElement || r instanceof HTMLSelectElement ? [[t.handle, r.value]] : [];
	}));
}
function E(e) {
	return e.type === "address";
}
function et(e) {
	return I(e) && e.input.displayType === "uploadManager" && typeof e.input.html == "string" ? e.input.html : null;
}
function tt(e) {
	let t = /* @__PURE__ */ new Map();
	return e.querySelectorAll("input[type=\"hidden\"][name]").forEach((e) => {
		let n = e.name.match(/\[(\d+)\]\[(uploadUid|attachToken|assetId)\]$/);
		n && t.set(Number(n[1]), {
			...t.get(Number(n[1])),
			[n[2]]: e.value
		});
	}), [...t.entries()].sort(([e], [t]) => e - t).flatMap(([, e]) => e.uploadUid && e.attachToken ? [{
		uploadUid: e.uploadUid,
		attachToken: e.attachToken
	}] : e.assetId && /^\d+$/.test(e.assetId) ? [{ assetId: Number(e.assetId) }] : []);
}
function nt(e) {
	return e.type === "payment" && typeof e.input.html == "string" ? e.input.html : null;
}
function rt(e, t) {
	let n = e.input.inputType;
	if (n !== "link" && n !== "map" || typeof e.input.html != "string") return null;
	let r = (t ?? "").replace(/[&"<>]/g, (e) => `&#${e.charCodeAt(0)};`);
	return r ? e.input.html.replace(/ data-formie-custom-field-input(?=[\s>])/g, ` data-formie-custom-field-input aria-labelledby="${r}"`) : e.input.html;
}
function it(e, t) {
	let n = typeof t.input.htmlName == "string" ? t.input.htmlName : "", r = {};
	return e.querySelectorAll("input[name], select[name], textarea[name]").forEach((e) => {
		if (!n || !e.name.startsWith(`${n}[`) || e.disabled || (e.type === "checkbox" || e.type === "radio") && !e.checked) return;
		let t = [...e.name.slice(n.length).matchAll(/\[([^\]]*)\]/g)].map((e) => e[1]), i = r;
		t.forEach((n, r) => {
			r === t.length - 1 ? i[n] = e.value : (i[n] = i[n] && typeof i[n] == "object" ? i[n] : {}, i = i[n]);
		});
	}), r;
}
function at(e) {
	let t = e.input.toggleCheckbox, n = typeof e.input.toggleCheckboxLabel == "string" ? e.input.toggleCheckboxLabel : "";
	return (t === "top" || t === "bottom") && n ? {
		position: t,
		label: n
	} : null;
}
function ot(e, t) {
	let n = O(e).filter((e) => !e.disabled);
	return n.length > 0 && n.every((e) => t.includes(e.value));
}
function st(e, t, n) {
	return O(e).filter((e) => e.disabled ? t.includes(e.value) : n).map((e) => e.value);
}
function ct(e) {
	return e.input.useRichText === !0;
}
function D(e) {
	return e.type === "date" && e.input.displayType === "datePicker" && e.input.collectMode !== "range";
}
function lt(e) {
	let t = e && typeof e == "object" ? e : {};
	return typeof t.datetime == "string" ? t.datetime : [typeof t.date == "string" ? t.date : "", typeof t.time == "string" ? t.time : ""].filter(Boolean).join(" ");
}
function ut(e) {
	return { datetime: e.trim() };
}
function dt(e) {
	return e.type === "date" && e.input.displayType === "datePicker" && e.input.collectMode === "range";
}
function en(e, t) {
	let n = (e) => e.replace(/[&"<>]/g, (e) => `&#${e.charCodeAt(0)};`), r = e.input.defaultValue && typeof e.input.defaultValue == "object" ? e.input.defaultValue : {}, i = (e) => {
		let t = r[`${e}Datetime`];
		return typeof t == "string" ? t : [r[`${e}Date`], r[`${e}Time`]].filter((e) => typeof e == "string" && e !== "").join(" ");
	}, a = Object.entries({
		type: "text",
		...t,
		"data-formie-date-datepicker-input": !0,
		"data-formie-date-range-input": !0
	}).filter(([, e]) => e != null && e !== !1).map(([e, t]) => t === !0 ? e : `${e}="${n(String(t))}"`).join(" ");
	return `<input type="hidden" value="${n(i("start"))}" data-formie-date-range-start-input><input type="hidden" value="${n(i("end"))}" data-formie-date-range-end-input><input ${a}>`;
}
function tn(e) {
	let t = (t) => {
		let n = e.querySelector(t);
		return n instanceof HTMLInputElement ? n.value.trim() : "";
	};
	return {
		startDatetime: t("[data-formie-date-range-start-input]"),
		endDatetime: t("[data-formie-date-range-end-input]")
	};
}
function nn(e) {
	let t = lt(e).match(/^(\d{4})-(\d{2})-(\d{2})(?: (\d{2}):(\d{2})(?::(\d{2}))?)?$/);
	if (!t) return {};
	let [, n, r, i, a, o, s] = t;
	return Object.fromEntries(Object.entries({
		year: n,
		month: r,
		day: i,
		hour: a,
		minute: o,
		second: s
	}).filter(([, e]) => e !== void 0));
}
function rn(e) {
	return (Array.isArray(e.input.likertRows) ? e.input.likertRows : []).filter((e) => !!e && typeof e == "object").map((e) => ({
		label: String(e.label ?? ""),
		value: String(e.value ?? "")
	}));
}
function an(e, t) {
	let n = O(e).map((e) => e.value), r = (Array.isArray(t) ? t.map((e) => String(e)) : []).filter((e) => n.includes(e));
	return [...new Set(r), ...n.filter((e) => !r.includes(e))];
}
function on(e, t, n) {
	if (t === n || t < 0 || n < 0 || t >= e.length || n >= e.length) return e;
	let r = e.slice(), [i] = r.splice(t, 1);
	return r.splice(n, 0, i), r;
}
var sn = "formie:field:phone-country:change";
function cn(e) {
	if (typeof e == "string" || typeof e == "number") return {
		number: String(e),
		country: null
	};
	let t = e && typeof e == "object" ? e : {}, n = typeof t.country == "string" && t.country !== "" ? t.country : null;
	return {
		number: typeof t.number == "string" ? t.number : "",
		country: n
	};
}
function ln(e) {
	return e.type === "phone" && e.input.countryEnabled === !0;
}
function un(e, t) {
	let n = e?.querySelector("input[data-formie-phone-input]"), r = e?.querySelector("input[data-formie-phone-country-input]");
	return {
		number: n instanceof HTMLInputElement ? n.value : t.number,
		country: r instanceof HTMLInputElement ? r.value || null : t.country
	};
}
function O(e) {
	return (Array.isArray(e.input.options) ? e.input.options : []).filter((e) => !!e && typeof e == "object" && !e.optgroup).map((e) => {
		let t = String(e.value ?? "");
		return {
			label: String(e.label ?? "") || t,
			value: t,
			disabled: e.disabled === !0
		};
	});
}
function k(e) {
	return e.input.multiple === !0 || e.client?.valueType?.kind === "relationQuery";
}
function A(e) {
	let t = O(e), n = typeof e.input.placeholder == "string" ? e.input.placeholder : "";
	return e.input.multiple === !0 || !n || t.some((e) => e.value === "") ? t : [{
		label: n,
		value: "",
		disabled: !1
	}, ...t];
}
function j(e) {
	return e.input.useSearchable === !0;
}
function M(e, t) {
	let n = (e) => e.replace(/[&"<>]/g, (e) => `&#${e.charCodeAt(0)};`), r = e.input.multiple === !0, i = e.input.defaultValue, a = (Array.isArray(i) ? i : i == null || i === "" ? [] : [i]).map((e) => String(e)), o = r ? O(e) : A(e);
	return `<select ${Object.entries({
		...t,
		"data-formie-combobox-input": !0,
		multiple: r
	}).filter(([, e]) => e != null && e !== !1).map(([e, t]) => t === !0 ? e : `${e}="${n(String(t))}"`).join(" ")}>${o.map((e) => `<option value="${n(e.value)}"${a.includes(e.value) ? " selected" : ""}${e.disabled ? " disabled" : ""}>${n(e.label)}</option>`).join("")}</select>`;
}
function dn(e, t) {
	let n = Array.from(t.selectedOptions).map((e) => e.value).filter((e) => e !== "");
	return e.input.multiple === !0 || k(e) ? n : n[0] ?? "";
}
function N(e) {
	return (Array.isArray(e.input.columns) ? e.input.columns : []).filter((e) => !!e && typeof e == "object").map((e) => {
		let t = String(e.id ?? ""), n = Array.isArray(e.options) ? e.options : [];
		return {
			id: t,
			handle: String(e.handle || t),
			heading: String(e.heading ?? ""),
			type: String(e.type ?? "singleline"),
			options: n.map((e) => {
				let t = String(e.value ?? "");
				return {
					label: String(e.label ?? "") || t,
					value: t,
					disabled: !1
				};
			})
		};
	});
}
function P(e) {
	return Object.fromEntries(N(e).filter((e) => e.type !== "heading").map((e) => e.type === "checkbox" ? [e.handle, !1] : (e.type === "select" || e.type === "dropdown") && e.options.length > 0 ? [e.handle, e.options[0].value] : [e.handle, ""]));
}
function F(e) {
	return ne(e) === "repeatable-parent";
}
function I(e) {
	return e.type === "file" || e.input.fieldKind === "file";
}
function L(e) {
	let t = ie(e);
	return I(e) || t === "checkboxes" || t === "dropdown" && k(e) || t === "radio" && k(e);
}
function er(e) {
	return e.type === "agree" || e.input.fieldKind === "boolean";
}
function tr(e) {
	return e.type === "number";
}
function nr(e) {
	return e.type === "email";
}
function R(e) {
	let t = e.input;
	return Array.isArray(t.parts) ? t.parts.filter((e) => !!e && typeof e == "object" && "handle" in e && "type" in e) : [];
}
function z(e) {
	let t = e.input.rowSchema;
	return !t || typeof t != "object" || !Array.isArray(t.rows) ? [] : t.rows;
}
function B(e) {
	return z(e).flatMap((e) => e.fields);
}
function V(e) {
	let t = e.input, n = function(e) {
		let { valueSource: t, cookieName: n, queryParameter: r } = e.input;
		if (t === "cookie" && typeof n == "string" && n && typeof document < "u") {
			let e = document.cookie.split("; ").find((e) => e.startsWith(`${n}=`));
			return e === void 0 ? null : decodeURIComponent(e.slice(n.length + 1));
		}
		return typeof window > "u" ? null : t === "query" && typeof r == "string" && r ? new URLSearchParams(window.location.search).get(r) : t === "currentUrl" ? window.location.href : t === "currentUrlNoQueryString" ? `${window.location.origin}${window.location.pathname}` : t === "referUrl" && document.referrer || null;
	}(e);
	if (n !== null) return n;
	if (e.type === "checkboxes") return (Array.isArray(t.options) ? t.options : []).filter((e) => e.selected === !0).map((e) => e.value ?? "");
	let r = ie(e);
	if (r === "radio" || r === "dropdown") {
		let n = Array.isArray(t.options) ? t.options : [];
		if (r === "dropdown" && t.multiple === !0) return n.filter((e) => e.selected === !0).map((e) => e.value ?? "");
		if (k(e)) {
			let e = n.filter((e) => e.selected === !0).slice(0, 1).map((e) => String(e.value ?? ""));
			return e.length > 0 ? e : Array.isArray(t.defaultValue) ? t.defaultValue : [];
		}
		let i = n.find((e) => e.selected === !0);
		if (i) return i.value ?? "";
		if (r === "dropdown" && !k(e) && (t.defaultValue == null || t.defaultValue === "")) {
			let t = A(e).find((e) => !e.disabled);
			if (t && t.value !== "" && !A(e).some((e) => e.value === "")) return t.value;
		}
	}
	if (e.type === "agree") return t.defaultValue ?? !1;
	if (C(e)) {
		let n = t.defaultValue && typeof t.defaultValue == "object" ? t.defaultValue : {};
		return {
			...Object.fromEntries(R(e).map((e) => [e.handle, V(e)])),
			...Object.fromEntries(Object.entries(n).filter(([, e]) => e != null))
		};
	}
	if (r === "table") {
		let n = Array.isArray(t.defaultValue) ? t.defaultValue : [], r = Number(t.minRows ?? 0) || 0, i = N(e).filter((e) => (e.type === "select" || e.type === "dropdown") && e.options.length > 0);
		return n.length > 0 ? n.map((t) => {
			let n = {
				...P(e),
				...t && typeof t == "object" ? t : {}
			};
			return i.forEach((e) => {
				e.options.some((t) => t.value === String(n[e.handle] ?? "")) || (n[e.handle] = e.options[0].value);
			}), n;
		}) : Array.from({ length: r }, () => P(e));
	}
	if (F(e)) {
		let n = Number(t.minRows ?? 0) || 0, r = (Array.isArray(t.defaultValue) ? t.defaultValue : []).filter((e) => !!e && typeof e == "object" && !Array.isArray(e)).map((t) => ({
			...rr(e),
			...t
		}));
		for (; r.length < n;) r.push(rr(e));
		return r;
	}
	return I(e) || L(e) ? [] : (e.type, t.defaultValue ?? "");
}
var H = [
	"h2",
	"h3",
	"h4",
	"h5",
	"h6"
];
function U(e) {
	let t = e.input;
	if (e.type === "content" || e.type === "html") {
		let n = e.type === "content" ? t.contentHtml : t.htmlContent;
		return {
			kind: "html",
			html: typeof n == "string" ? n : ""
		};
	}
	return e.type === "heading" ? {
		kind: "heading",
		level: H.find((e) => e === t.headingSize) ?? "h2",
		text: e.label ?? ""
	} : null;
}
function W(e) {
	return e.type === "heading" || e.type === "section" || e.input.labelHidden === !0;
}
function rr(e) {
	return Object.fromEntries(B(e).map((e) => [e.handle, V(e)]));
}
function G(e, t) {
	if (e.type === "checkboxes" || I(e) || L(e)) return Array.isArray(t) ? t.flatMap((t) => G(e, t)) : [];
	if (F(e)) {
		let n = Array.isArray(t) ? t : [], r = B(e);
		return n.flatMap((e) => {
			if (!e || typeof e != "object") return [];
			let t = e;
			return r.flatMap((e) => G(e, t[e.handle]));
		});
	}
	return C(e) && t && typeof t == "object" ? Object.values(t).flatMap((t) => G(e, t)) : t == null ? [] : typeof t == "boolean" ? t ? ["true"] : ["false"] : Array.isArray(t) ? t.flatMap((t) => G(e, t)) : [String(t)];
}
async function K(e) {
	return (await Promise.all((Array.isArray(e) ? e : []).map(async (e) => {
		if (typeof e == "number") return { assetId: e };
		if (e && typeof e == "object" && typeof e.uploadUid == "string" && typeof e.attachToken == "string") return {
			uploadUid: e.uploadUid,
			attachToken: e.attachToken
		};
		if (e && typeof e == "object" && "assetId" in e && typeof e.assetId == "number") return {
			assetId: e.assetId,
			filename: typeof e.filename == "string" ? e.filename : void 0
		};
		if (e && typeof e == "object" && "fileData" in e && typeof e.fileData == "string") return {
			fileData: e.fileData,
			filename: typeof e.filename == "string" ? e.filename : void 0
		};
		if (function(e) {
			return typeof Blob < "u" && e instanceof Blob;
		}(e)) throw Error("Files must be staged before serialization. Use a Formie REST or GraphQL transport.");
		return null;
	}))).filter((e) => e !== null);
}
async function ir(e, t) {
	let n = t && typeof t == "object" ? t : {}, r = { ...n };
	return await Promise.all(e.map(async (e) => {
		r[e.handle] = await q(e, n[e.handle]);
	})), r;
}
async function ar(e, t) {
	let n = B(e);
	return n.length === 0 || !Array.isArray(t) ? [] : Promise.all(t.map(async (e) => ir(n, e)));
}
async function q(e, t) {
	return I(e) ? K(t) : F(e) ? ar(e, t) : C(e) ? ir(R(e), t) : t;
}
async function J(e, t) {
	let n = await Promise.all(Object.entries(t).map(async ([t, n]) => {
		let r = b(e, t);
		return r ? [r.handle, await q(r, n)] : [t, n];
	}));
	return Object.fromEntries(n);
}
var Y = /* @__PURE__ */ new Set([
	"first",
	"last",
	"index",
	"all",
	"count",
	"rows"
]);
function or(e) {
	return typeof e == "boolean" ? e ? "1" : "" : String(e);
}
function sr(e) {
	return Array.isArray(e) ? e.filter((e) => e != null && typeof e != "object").map(or) : e == null || typeof e == "object" ? "" : or(e);
}
function cr(e, t) {
	return t.reduce((e, t) => e && typeof e == "object" && !Array.isArray(e) ? e[t] : void 0, e);
}
function X(e) {
	return e.flatMap((e) => Array.isArray(e) ? e : e === "" ? [] : [e]);
}
function lr(e, t) {
	let n = String(e || "").trim().toLowerCase(), r = [];
	if (!n || t <= 0) return [];
	if (n === "even" || n === "odd") {
		for (let e = 1; e <= t; e++) e % 2 == 0 == (n === "even") && r.push(e - 1);
		return r;
	}
	let i = n.match(/^every:(\d+)$/);
	if (i) {
		for (let e = 1; e <= t; e += Math.max(1, Number.parseInt(i[1] || "1", 10))) r.push(e - 1);
		return r;
	}
	return n.split(/\s*,\s*/).forEach((e) => {
		let n = e.match(/^(\d+)\s*-\s*(\d+)$/);
		if (n) {
			let [e, i] = [Number(n[1]), Number(n[2])].sort((e, t) => e - t);
			for (let n = Math.max(1, e); n <= Math.min(t, i); n++) r.push(n - 1);
			return;
		}
		let i = Number.parseInt(e, 10);
		Number.isFinite(i) && i >= 1 && i <= t && r.push(i - 1);
	}), [...new Set(r)].sort((e, t) => e - t);
}
function ur(e, t, n = !1) {
	let r = [e];
	for (let e of t) r = r.flatMap((t) => Array.isArray(t) ? t.map((t) => cr(t, [e])) : [cr(t, [e])]);
	let i = r.flatMap((e) => Array.isArray(e) ? e : [e]).map((e) => n && e == null ? "" : e).filter((e) => e != null && typeof e != "object").map(or);
	return t.length > 0 || Array.isArray(r[0]) ? i : i[0] ?? "";
}
function dr(e, t) {
	let [n, ...r] = String(t || "").split(".").filter(Boolean), i = n ? y(e.definition).find((e) => e.handle === n) : void 0;
	return i ? {
		found: !0,
		value: ur(e.values[i.id], r)
	} : {
		found: !1,
		value: ""
	};
}
function ei(e, t) {
	return y(e.definition).flatMap((e) => {
		if (ae(e)) return [{
			field: e,
			key: e.id,
			path: [e.id]
		}];
		if (C(e)) return R(e).filter(ae).map((t) => ({
			field: t,
			key: `${e.id}.${t.handle}`,
			path: [e.id, t.handle]
		}));
		if (F(e)) {
			let n = Array.isArray(t[e.id]) ? t[e.id] : [], r = B(e).filter(ae);
			return n.flatMap((t, n) => r.map((t) => ({
				field: t,
				key: `${e.id}.${n}.${t.handle}`,
				path: [
					e.id,
					n,
					t.handle
				],
				row: {
					handle: e.handle,
					index: n
				}
			})));
		}
		return [];
	});
}
function ti(e, t) {
	return t.slice(1).reduce((e, t) => e && typeof e == "object" ? e[t] : void 0, e[t[0]]);
}
function ni(e, t, n) {
	let r = (e, t) => {
		let [i, ...a] = t, o = a.length === 0 ? n : r(e && typeof e == "object" ? e[i] : void 0, a);
		return Array.isArray(e) ? e.map((e, t) => t === i ? o : e) : {
			...e && typeof e == "object" ? e : {},
			[i]: o
		};
	};
	return r(e, t);
}
function ri(e, t) {
	let n = (
	// src/client-calculations.ts
	function(e, t) {
		let n = new Set(t.moduleRefs || []), r = e.definition.modules.entries.find((e) => n.has(e.key) && e.moduleId === "formie:calculations");
		return r ? r.config : null;
	})(e, t.field), r = n ? f(n) : "";
	if (!n || !r) return null;
	let i = {};
	p(n).forEach(([n, r]) => {
		i[n] = g(r, function(e, t, n) {
			let [r, ...i] = (t.sourceKey || "").split(".").filter(Boolean), a = y(e.definition).find((e) => e.handle === r), o = a?.type === "table" ? N(a) : [], s = i.map((e) => o.find((t) => t.id === e)?.handle ?? e), c = a ? e.values[a.id] : void 0, l = String(t.scope || "").trim().toLowerCase();
			if (n && !l && r === n.handle && s.length > 0) return sr(cr((Array.isArray(c) ? c : [])[n.index], /^\d+$/.test(s[0]) ? s.slice(1) : s));
			if (Y.has(l) && s.length > 0) {
				let e = s.length > 1 && /^\d+$/.test(s[0]) ? s.slice(1) : s, n = Array.isArray(c) ? c : [], r = n.map((t) => sr(cr(t, e)));
				if (l === "count") return String(n.length);
				if (l === "first") return r[0] ?? "";
				if (l === "last") return r[r.length - 1] ?? "";
				if (l === "index") return r[Number.parseInt(String(t.index ?? "0"), 10)] ?? "";
				if (l === "all") return X(r);
				let i = lr(String(t.rows || ""), r.length);
				return i.length === 1 ? r[i[0]] ?? "" : i.length === 0 ? "" : X(i.map((e) => r[e]));
			}
			return ur(c, s, t.type?.endsWith("\\Number"));
		}(e, r, t.row));
	});
	try {
		let e = _(r, m(i, n.formatting), n);
		return typeof e == "number" && !Number.isFinite(e) ? "" : e;
	} catch {
		return "";
	}
}
function ii(e) {
	let t = e.values, n = ei(e, t), r = new Set(n.map((e) => e.field.id || e.field.handle)).size + 1;
	for (let i = 0; i < r; i++) {
		let r = t;
		for (let r of n) {
			if (e.fieldStates?.[r.key]?.hidden === !0) continue;
			let n = r.path.length > 1 ? ti(t, r.path.slice(0, -1)) : t;
			if (!n || typeof n != "object") continue;
			let i = ri({
				...e,
				values: t
			}, r);
			i !== null && ti(t, r.path) !== i && (t = ni(t, r.path, i));
		}
		if (t === r) break;
		n = ei(e, t);
	}
	return t === e.values ? e : {
		...e,
		values: t
	};
}
// src/condition-projections.ts
function ai(e, t, n) {
	let r = t.scope;
	if (r === "count") return { value: e.length };
	if (r === "all") return { value: e };
	if (r === "first") return { value: e[0] ?? null };
	if (r === "last") return { value: e[e.length - 1] ?? null };
	if (r === "current" || r === "index") {
		let i = r === "current" ? n : /^[0-9]+$/.test(t.index ?? "") ? Number(t.index) : void 0;
		return i !== void 0 && i >= 0 && i < e.length ? { value: e[i] } : { diagnostic: "invalidRowScope" };
	}
	if (r === "rows") {
		let n = t.rows ?? "";
		if (!/^(?:even|odd|every:[1-9]\d*|[1-9]\d*(?:\s*-\s*[1-9]\d*)?(?:\s*,\s*[1-9]\d*(?:\s*-\s*[1-9]\d*)?)*)$/.test(n)) return { diagnostic: "invalidRowScope" };
		let r = e.filter((e, t) => n === "even" ? t % 2 == 1 : n === "odd" ? t % 2 == 0 : n.startsWith("every:") ? t % Number(n.slice(6)) === 0 : n.split(",").some((e) => {
			let [n, r = n] = e.split("-").map(Number);
			return t + 1 >= Math.min(n, r) && t + 1 <= Math.max(n, r);
		}));
		return { value: r.length === 1 ? r[0] : r };
	}
	return { diagnostic: "missingRowScope" };
}
function oi(e, t) {
	let n = (Array.isArray(e) ? e : [e]).map((e) => {
		let n = e && typeof e == "object" && "id" in e ? e.id : e;
		return n == null ? "" : t[String(n)] ?? "";
	}).filter((e) => e !== "");
	return n.length > 1 ? n : n[0] ?? null;
}
var si = {
	version: 1,
	operators: {
		"=": [
			"text",
			"number",
			"boolean",
			"date",
			"time",
			"datetime",
			"collection"
		],
		"!=": [
			"text",
			"number",
			"boolean",
			"date",
			"time",
			"datetime",
			"collection"
		],
		">": [
			"text",
			"number",
			"date",
			"time",
			"datetime"
		],
		"<": [
			"text",
			"number",
			"date",
			"time",
			"datetime"
		],
		contains: ["text", "collection"],
		notContains: ["text", "collection"],
		startsWith: ["text"],
		endsWith: ["text"],
		empty: [
			"text",
			"number",
			"boolean",
			"date",
			"time",
			"datetime",
			"collection"
		],
		notEmpty: [
			"text",
			"number",
			"boolean",
			"date",
			"time",
			"datetime",
			"collection"
		]
	}
}, 
// src/conditions.ts
Z = (e) => ({
	value: null,
	diagnostics: [{ code: e }]
}), ci = (e) => typeof e == "number" && !Number.isFinite(e) ? null : e == null ? "" : [
	"string",
	"number",
	"boolean"
].includes(typeof e) ? String(e) : null, li = (e) => e.replace(/^[ \t\r\n\v\f]+|[ \t\r\n\v\f]+$/g, ""), ui = (e) => e == null || typeof e == "string" && li(e) === "";
function di(e) {
	if (!["number", "string"].includes(typeof e) || !/^[+-]?(?:[0-9]+(?:\.[0-9]*)?|\.[0-9]+)(?:[eE][+-]?[0-9]+)?$/.test(li(String(e)))) return null;
	let t = Number(e);
	return Number.isFinite(t) ? t : null;
}
function ea(e, t) {
	if (t === "text") return ci(e);
	if (t === "number") return di(e);
	if (t === "boolean") {
		if (typeof e == "boolean") return e;
		let t = li(ci(e) ?? "").toLowerCase();
		return [
			"true",
			"1",
			"yes",
			"on"
		].includes(t) ? !0 : ![
			"false",
			"0",
			"no",
			"off"
		].includes(t) && null;
	}
	if (e && typeof e == "object" && !Array.isArray(e)) {
		let n = e;
		if ((t === "date" ? [
			"year",
			"month",
			"day"
		] : t === "time" ? ["hour", "minute"] : [
			"year",
			"month",
			"day",
			"hour",
			"minute"
		]).some((e) => !/^[0-9]+$/.test(String(n[e]))) || "_input" in n || n.second != null && !/^[0-9]+$/.test(String(n.second))) return null;
		let r = Number(n.hour ?? 0);
		if (n.ampm != null) {
			if (!["AM", "PM"].includes(String(n.ampm)) || r < 1 || r > 12) return null;
			r = r % 12 + (n.ampm === "PM" ? 12 : 0);
		}
		let i = `${String(n.year ?? 1970).padStart(4, "0")}-${String(n.month ?? 1).padStart(2, "0")}-${String(n.day ?? 1).padStart(2, "0")}`, a = `${String(r).padStart(2, "0")}:${String(n.minute ?? 0).padStart(2, "0")}:${String(n.second ?? 0).padStart(2, "0")}`;
		if (t === "datetime") {
			if (ea(i, "date") === null || ea(a, "time") === null) return null;
			let e = String(n.timezone ?? "UTC");
			if (/^(Z|[+-][0-9]{2}:[0-9]{2})$/.test(e)) return ea(`${i}T${a}${e}`, "datetime");
			try {
				let t = Date.parse(`${i}T${a}Z`), n = new Intl.DateTimeFormat("en-GB", {
					timeZone: e,
					year: "numeric",
					month: "2-digit",
					day: "2-digit",
					hour: "2-digit",
					minute: "2-digit",
					second: "2-digit",
					hourCycle: "h23"
				}), r = (e) => {
					let t = Object.fromEntries(n.formatToParts(e).map((e) => [e.type, e.value]));
					return Date.parse(`${t.year.padStart(4, "0")}-${t.month}-${t.day}T${t.hour}:${t.minute}:${t.second}Z`);
				}, o = new Set([
					-864e5,
					0,
					864e5
				].map((e) => t - (r(t + e) - (t + e))).filter((e) => r(e) === t));
				return o.size === 1 ? [...o][0] / 1e3 : null;
			} catch {
				return null;
			}
		}
		e = t === "date" ? i : a;
	}
	if (typeof e != "string") return null;
	if (t === "time") {
		let t = e.match(/^([0-9]{2}):([0-9]{2})(?::([0-9]{2}))?$/);
		return t && Number(t[1]) < 24 && Number(t[2]) < 60 && Number(t[3] ?? 0) < 60 ? Number(t[1]) * 3600 + Number(t[2]) * 60 + Number(t[3] ?? 0) : null;
	}
	let n = e.match(t === "date" ? /^([0-9]{4})-([0-9]{2})-([0-9]{2})$/ : /^([0-9]{4})-([0-9]{2})-([0-9]{2})T([0-9]{2}):([0-9]{2}):([0-9]{2})(Z|[+-][0-9]{2}:[0-9]{2})$/);
	if (!n || Number(n[1]) < 1) return null;
	let r = Number(n[1]), i = [
		31,
		r % 4 == 0 && (r % 100 != 0 || r % 400 == 0) ? 29 : 28,
		31,
		30,
		31,
		30,
		31,
		31,
		30,
		31,
		30,
		31
	];
	if (Number(n[2]) < 1 || Number(n[2]) > 12 || Number(n[3]) < 1 || Number(n[3]) > i[Number(n[2]) - 1] || t === "datetime" && (Number(n[4]) > 23 || Number(n[5]) > 59 || Number(n[6]) > 59 || n[7] !== "Z" && (Number(n[7].slice(1, 3)) > 23 || Number(n[7].slice(4)) > 59))) return null;
	let a = Date.parse(t === "date" ? `${e}T00:00:00Z` : e);
	return Number.isFinite(a) ? a / 1e3 : null;
}
function ta(e) {
	return e && typeof e == "object" ? Object.values(e).flatMap(ta) : [e];
}
function na(e, t, n, r = "text") {
	if (!si.operators[e]?.includes(r)) return Z("unsupportedOperator");
	if (e === "empty" || e === "notEmpty") {
		if (t && typeof t == "object" && !Array.isArray(t) && ![
			"collection",
			"date",
			"time",
			"datetime"
		].includes(r)) return Z("invalidValue");
		let n = t == null || typeof t == "object" && !!t && Object.keys(t).length === 0 || typeof t == "string" && li(t) === "";
		return {
			value: e === "empty" ? n : !n,
			diagnostics: []
		};
	}
	if (r === "collection") {
		if (t != null && typeof t != "object") return Z("invalidValue");
		let r = ta(t ?? []), i = Array.isArray(n) ? n : [n];
		if ([...r, ...i].some((e) => ci(e) === null)) return Z("invalidValue");
		let a = r.some((e) => i.some((t) => ci(e) === ci(t)));
		return {
			value: ["!=", "notContains"].includes(e) ? !a : a,
			diagnostics: []
		};
	}
	if (r === "number" && ["=", "!="].includes(e) && (ui(t) || ui(n))) {
		let i = ui(t) ? n : t;
		return !ui(i) && ea(i, r) === null ? Z("invalidValue") : {
			value: (ui(t) && ui(n)) === (e === "="),
			diagnostics: []
		};
	}
	let i = ea(t, r), a = ea(n, r);
	if (i === null || a === null) return Z("invalidValue");
	let o = r === "text" ? ((e, t) => {
		let n = Array.from(e, (e) => e.codePointAt(0)), r = Array.from(t, (e) => e.codePointAt(0));
		for (let e = 0; e < Math.min(n.length, r.length); e++) if (n[e] !== r[e]) return n[e] - r[e];
		return n.length - r.length;
	})(String(i), String(a)) : i === a ? 0 : i > a ? 1 : -1;
	return {
		value: {
			"=": i === a,
			"!=": i !== a,
			">": o > 0,
			"<": o < 0,
			contains: String(i).includes(String(a)),
			notContains: !String(i).includes(String(a)),
			startsWith: String(i).startsWith(String(a)),
			endsWith: String(i).endsWith(String(a))
		}[e],
		diagnostics: []
	};
}
function ra(e, t) {
	let n = t.flatMap((e, t) => e.diagnostics.map((e) => ({
		...e,
		rule: t
	})));
	return ["all", "any"].includes(e) ? n.length || t.some((e) => e.value === null) ? {
		value: null,
		diagnostics: n
	} : {
		value: e === "all" ? t.every((e) => e.value === !0) : t.some((e) => e.value === !0),
		diagnostics: []
	} : Z("invalidSchema");
}
function ia(e, t, n = {}) {
	if (e.browserSafe === !1) return Z("serverOnlyReference");
	let r = e.valueType ?? (t.length > 1 ? "collection" : "text");
	return na(e.condition, r === "collection" ? t : t[0] ?? null, e.value, r);
}
function aa(e, t) {
	let n = ra(e.conditionRule, t.map((e) => typeof e == "boolean" ? {
		value: e,
		diagnostics: []
	} : e)), r = n.value === !0;
	return {
		finalResult: r,
		shouldHide: ["show", "enable"].includes(e.showRule) ? !r : r,
		evaluation: n
	};
}
// src/condition-state.ts
var oa = (e) => [
	"show",
	"hide",
	"enable",
	"disable"
].includes(e ?? "") ? e : "show";
function sa(e) {
	let t = [], n = (e, r, i, a, o) => {
		t.push({
			field: e,
			key: i,
			path: a,
			parent: o
		}), F(e) ? (Array.isArray(r) ? r : []).forEach((t, r) => B(e).forEach((e) => n(e, t?.[e.handle], `${i}.${r}.${e.handle}`, [
			...a,
			String(r),
			e.handle
		], i))) : R(e).forEach((e) => n(e, r?.[e.handle], `${i}.${e.handle}`, [...a, e.handle], i));
	};
	return y(e.definition).forEach((t) => n(t, e.values[t.id], t.id, [t.handle])), t;
}
function ca(e, t, n) {
	let r = t.filter((t) => t.field.id === e.fieldId || t.field.handle === e.fieldId || t.path.filter((e) => !/^\d+$/.test(e)).join(".") === e.source?.handle);
	return r.find((e) => e.parent && e.parent === n?.parent) ?? r.find((e) => !e.parent) ?? (r.length === 1 ? r[0] : void 0);
}
function la(e, t, n) {
	if (!e) return {
		value: !0,
		diagnostics: []
	};
	if (e.version != null && e.version !== 1 || ![
		"show",
		"hide",
		"enable",
		"disable"
	].includes(e.effect)) return {
		value: null,
		diagnostics: [{ code: "invalidSchema" }]
	};
	let r = sa(t);
	return ra(e.mode, e.rules.map((e) => {
		let i = ca(e, r, n);
		if (e.browserSafe === !1 || !i) return {
			value: null,
			diagnostics: [{ code: e.browserSafe === !1 ? "serverOnlyReference" : "unresolvedReference" }]
		};
		if (e.source?.transformerId) return {
			value: null,
			diagnostics: [{ code: "serverOnlyReference" }]
		};
		let a = function(e, t) {
			let [n, ...r] = t.key.split(".");
			return r.reduce((e, t) => e && typeof e == "object" ? e[t] : null, e.values[n]);
		}(t, i);
		D(i.field) && (a = nn(a));
		let o = (e.source?.selector ?? "").split(/[.:]/).filter(Boolean), s = { ...e.source?.transformerParams ?? {} }, c = (e, t) => t.reduce((e, t) => e && typeof e == "object" && Object.prototype.hasOwnProperty.call(e, t) ? e[t] : void 0, e);
		if (F(i.field) && (o.length || s.scope)) {
			/^[0-9]+$/.test(o[0] ?? "") && !s.scope && (s.scope = "index", s.index = o.shift());
			let e = (Array.isArray(a) ? a : []).map((e) => c(e, o));
			if (e.some((e) => e === void 0)) return {
				value: null,
				diagnostics: [{ code: "invalidSelector" }]
			};
			let t = n?.path[i.path.length], r = ai(e, s, t != null && /^[0-9]+$/.test(t) ? Number(t) : void 0);
			if (r.diagnostic) return {
				value: null,
				diagnostics: [{ code: r.diagnostic }]
			};
			a = s.scope === "rows" && !Array.isArray(r.value) ? [r.value] : r.value;
		} else if (e.source?.elementValues) a = oi(a, e.source.elementValues);
		else if (o.length) {
			if (i.field.input.fieldKind === "options" && o.length === 1 && ["label", "value"].includes(o[0])) {
				if (o[0] === "label") {
					let e = i.field.input.options ?? [], t = (t) => e.find((e) => String(e.value) === String(t))?.label;
					a = Array.isArray(a) ? a.map(t) : t(a);
				}
			} else ["date", "time"].includes(o[0]) && i.field.type === "date" || (a = c(a, o));
			if (a === void 0) return {
				value: null,
				diagnostics: [{ code: "invalidSelector" }]
			};
		}
		(a == null || a === "" || Array.isArray(a) && !a.length) && e.source?.defaultValue && (a = e.source.defaultValue);
		let l = i.field.client?.valueType?.kind, u = e.source?.elementValues && Array.isArray(a) ? "collection" : e.valueType ?? (l === "boolean" ? "boolean" : Array.isArray(a) ? "collection" : "text");
		return na(e.operator, a, e.value, u);
	}));
}
function ua(e) {
	let t = e.definition.pages.find((t) => t.id === e.currentPageId)?.actions.primary.condition;
	if (!t) return !0;
	let n = la(t, e);
	return n.value !== null && n.value === (t.effect === "show" || t.effect === "enable");
}
// src/request-profile.ts
var da = /* @__PURE__ */ new Map();
async function eo(e, t, n = {}) {
	let r = n.profile ?? "same-origin-browser", i = ro(e, n, t.headers), a = await fetch(e, {
		...t,
		headers: i,
		credentials: r === "cross-origin-public" ? "omit" : "same-origin"
	}), o = new URL(e, typeof location > "u" ? "http://localhost" : location.href).origin, s = a.headers.get("X-Formie-Session");
	return r === "cross-origin-public" && s && da.set(o, s), a;
}
var to = () => {};
async function no(e = {}) {
	let t = Symbol.for("verbb.formie.uploadSession"), n = globalThis, r = n[t] ??= {
		started: !1,
		tail: Promise.resolve()
	};
	if ((e.profile ?? "same-origin-browser") !== "same-origin-browser" || r.started) return to;
	let i = to, a = r.tail;
	if (r.tail = new Promise((e) => {
		i = e;
	}), await a, r.started) return i(), to;
	let o = !1;
	return (e) => {
		o || (o = !0, r.started ||= e, i());
	};
}
function ro(e, t = {}, n) {
	let r = t.profile ?? "same-origin-browser";
	if (!["same-origin-browser", "cross-origin-public"].includes(r)) throw Error("Client-rendered forms require a public browser profile. Use administrative API mutations for trusted administration.");
	let i = new Headers(n);
	i.set("X-Formie-Profile", r);
	let a = new URL(e, typeof location > "u" ? "http://localhost" : location.href).origin;
	if (r === "cross-origin-public") {
		let e = t.publicSession ?? da.get(a);
		e && i.set("X-Formie-Session", e);
	}
	return i;
}
// src/address-state.ts
var io = /* @__PURE__ */ new Map(), ao = /* @__PURE__ */ new Map();
function oo(e) {
	return e.type === "address-state" && e.input.inputMode === "dropdownWhenAvailable" && typeof e.input.subdivisionsUrl == "string";
}
function so(e, t) {
	return [
		e.input.subdivisionsUrl,
		t,
		e.input.optionLabel,
		e.input.optionValue
	].join("|");
}
function co(e, t) {
	return io.get(so(e, t));
}
function lo(e, t, n = {}) {
	let r = so(e, t);
	if (io.has(r)) return Promise.resolve(io.get(r) ?? null);
	let i = ao.get(r);
	if (!i) {
		let a = new URL(String(e.input.subdivisionsUrl), typeof location > "u" ? "http://localhost" : location.href);
		a.searchParams.set("country", t), a.searchParams.set("optionLabel", e.input.optionLabel === "short" ? "short" : "name"), a.searchParams.set("optionValue", e.input.optionValue === "short" ? "short" : "name"), i = eo(a.toString(), { headers: { Accept: "application/json" } }, n).then(async (e) => {
			if (!e.ok) return null;
			let t = await e.json(), n = Array.isArray(t.subdivisions) ? t.subdivisions : [];
			return {
				label: typeof t.administrativeAreaLabel == "string" && t.administrativeAreaLabel ? t.administrativeAreaLabel : "",
				used: t.administrativeAreaUsed !== !1,
				options: n.filter((e) => !!e && typeof e.value == "string")
			};
		}).catch(() => null).then((e) => (io.set(r, e), ao.delete(r), e)), ao.set(r, i);
	}
	return i;
}
function uo(e, t, n) {
	let r = typeof n == "string" ? n : "";
	if (!oo(e)) return {
		field: e,
		hidden: !1,
		value: r,
		loading: !1
	};
	let i = e.input.hideWhenUnused !== !1, a = typeof t == "string" ? t.trim() : "";
	if (!a) return i ? {
		field: e,
		hidden: !0,
		value: "",
		loading: !1
	} : {
		field: {
			...e,
			meta: {
				...e.meta,
				disabled: !0
			}
		},
		hidden: !1,
		value: r,
		loading: !1
	};
	let o = co(e, a);
	if (o === void 0) return {
		field: e,
		hidden: !1,
		value: r,
		loading: !0
	};
	if (o && !o.used && i) return {
		field: e,
		hidden: !0,
		value: "",
		loading: !1
	};
	let s = o?.label || e.label, c = o?.options ?? [];
	if (c.length === 0) return {
		field: {
			...e,
			label: s
		},
		hidden: !1,
		value: r,
		loading: !1
	};
	let l = function(e, t) {
		let n = e.trim().toLowerCase();
		return n ? t.find((e) => [
			e.value,
			e.name,
			e.short,
			e.label
		].some((e) => (e ?? "").toLowerCase() === n))?.value ?? null : null;
	}(r, c) ?? "", u = typeof e.input.placeholder == "string" && e.input.placeholder ? e.input.placeholder : "";
	return {
		field: {
			...e,
			label: s,
			input: {
				...e.input,
				fieldKind: "select",
				placeholder: u,
				options: [{
					label: u,
					value: ""
				}, ...c.map((e) => ({
					label: e.label,
					value: e.value
				}))],
				defaultValue: l
			}
		},
		hidden: !1,
		value: l,
		loading: !1
	};
}
// src/text.ts
var es = (() => {
	if (typeof Intl > "u") return null;
	let e = Intl.Segmenter;
	if (!e) return null;
	try {
		return new e(void 0, { granularity: "grapheme" });
	} catch {
		return null;
	}
})(), ts = /[^\s\u0085]+/gu, ns = (() => {
	try {
		return /* @__PURE__ */ RegExp("(?:\\p{Regional_Indicator}{2}|\\p{Extended_Pictographic}[\\p{Emoji_Modifier}\\p{M}\\u{E0020}-\\u{E007F}]*(?:\\u{200D}\\p{Extended_Pictographic}[\\p{Emoji_Modifier}\\p{M}\\u{E0020}-\\u{E007F}]*)*|[\\s\\S])\\p{M}*", "gu");
	} catch {
		return null;
	}
})();
function rs(e) {
	return typeof DOMParser < "u" ? new DOMParser().parseFromString(e, "text/html").body.textContent || "" : e.replace(/<[^>]*>/g, "");
}
function is(e) {
	return rs(e).replace(/[\s\u0085]+/g, " ").trim();
}
function as(e) {
	return es ? Array.from(es.segment(e)).length : ns ? e.match(ns)?.length || 0 : Array.from(e).length;
}
function os(e) {
	return e.match(ts)?.length || 0;
}
function ss(e) {
	let t = rs(e), n = is(e);
	return {
		graphemeCount: as(t),
		wordCount: os(n)
	};
}
// src/validation.ts
var cs = /* @__PURE__ */ new Map();
function ls(e, t) {
	return cs.set(e, t), () => {
		cs.get(e) === t && cs.delete(e);
	};
}
function us(e) {
	return e == null || e === !1 || typeof e == "string" && e.trim() === "" || Array.isArray(e) && e.length === 0;
}
function ds(e, t, n = {}) {
	let r = n.empty ?? us(e), i = n.label ?? "This field", a = (e, n) => t.messages?.[e] ?? t.message ?? n;
	if (t.type === "required") return r ? a("required", `${i} cannot be blank.`) : null;
	if (r) return null;
	if (t.type === "email") return typeof e == "string" && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(e) ? null : a("email", `${i} is not a valid email address.`);
	if (t.type === "number") {
		let n = di(e);
		return n === null ? a("number", `${i} is not a valid number.`) : t.min != null && n < t.min ? a("numberMin", `${i} must be no less than ${t.min}.`) : t.max != null && n > t.max ? a("numberMax", `${i} must be no greater than ${t.max}.`) : null;
	}
	if (t.type === "url") {
		try {
			let t = new URL(String(e));
			if (["http:", "https:"].includes(t.protocol)) return null;
		} catch {}
		return a("url", `${i} is not a valid URL.`);
	}
	if (t.type === "pattern") try {
		let n = t.pattern instanceof RegExp ? t.pattern : typeof t.pattern == "string" ? RegExp(`^(?:${t.pattern})$`) : null;
		return n ? (n.lastIndex = 0, n.test(String(e)) ? null : a("pattern", `${i} is not a valid format.`)) : null;
	} catch {
		return null;
	}
	if (t.type === "match") return n.comparison === void 0 || e === n.comparison ? null : a("match", `${i} must match ${n.comparisonLabel ?? "the other field"}.`);
	if (t.type === "password") {
		let n = String(e);
		return typeof t.min == "number" && [...n].length < t.min ? a("minCharacters", `${i} must be no less than ${t.min} characters.`) : t.uppercase === !0 && !/[A-Z]/.test(n) ? a("passwordUppercase", `${i} must contain at least one uppercase letter.`) : t.lowercase === !0 && !/[a-z]/.test(n) ? a("passwordLowercase", `${i} must contain at least one lowercase letter.`) : t.specialCharacter === !0 && !/[^a-zA-Z0-9]/.test(n) ? a("passwordSpecialCharacter", `${i} must contain at least one special character.`) : null;
	}
	if (t.type === "textLimit") {
		let n = ss(String(e)), r = (e) => e === "words" ? n.wordCount : n.graphemeCount, o = (e) => e === "words" ? "Words" : "Characters";
		return typeof t.min == "number" && t.min > 0 && r(t.minType) < t.min ? a(`min${o(t.minType)}`, `${i} must be no less than ${t.min} ${o(t.minType).toLowerCase()}.`) : typeof t.max == "number" && t.max > 0 && r(t.maxType) > t.max ? a(`max${o(t.maxType)}`, `${i} must be no greater than ${t.max} ${o(t.maxType).toLowerCase()}.`) : null;
	}
	if (t.type === "minmaxOptions" && Array.isArray(e)) {
		if (t.min != null && e.length < t.min) return a("minOptions", `Please select at least ${t.min} options.`);
		if (t.max != null && e.length > t.max) return a("maxOptions", `Please select no more than ${t.max} options.`);
	}
	return cs.get(t.type)?.(e, t, n) ?? null;
}
// src/browser-modules.ts
var ec = 2;
function tc(e) {
	if (!e || e.contractVersion !== 2 || ![
		"server-rendered",
		"client-rendered",
		"cp-edit"
	].includes(e.surface) || !Array.isArray(e.entries)) throw Error("Unsupported browser module contractVersion. Update Formie and its browser packages together.");
	let t = /* @__PURE__ */ new Set();
	for (let n of e.entries) {
		if (!n || typeof n.key != "string" || !n.key || t.has(n.key) || typeof n.moduleId != "string" || !/^[a-z][a-z0-9.-]*:[a-z][a-z0-9.-]*$/.test(n.moduleId) || "src" in n || !Array.isArray(n.targets) || n.targets.length === 0 || typeof n.required != "boolean" || !n.config || typeof n.config != "object" || Array.isArray(n.config) || ![
			"field",
			"captcha",
			"payment",
			"address",
			"core"
		].includes(n.kind)) throw Error("Invalid browser module entry. Check the registered module ID, occurrence key, kind and targets.");
		for (let e of n.targets) {
			let t = e && typeof e == "object" ? Object.keys(e).length : 0;
			if (!(e && (e.type === "form" && t === 1 || e.type === "field" && t === 2 && typeof e.uid == "string" && e.uid !== "" || e.type === "page" && t === 2 && typeof e.id == "string" && e.id !== "" || e.type === "action" && t === 2 && typeof e.action == "string" && e.action !== "" || e.type === "selector" && t === 2 && typeof e.selector == "string" && e.selector !== ""))) throw Error("Invalid browser module target. Fields require a form-field instance UID.");
		}
		t.add(n.key);
	}
}
// src/contract.ts
var nc = 1;
function rc(e) {
	if (!e || e.contractVersion !== 1) throw Error("Unsupported client-rendered contractVersion. Update Formie and the client-rendered packages together.");
	if (!e.definition || !Array.isArray(e.definition.pages) || !e.session) throw Error("Invalid client-rendered bootstrap: definition, pages and session are required.");
	tc(e.definition.modules);
}
// src/date-parts-validation.ts
function Q(e) {
	return e == null ? "" : String(e).trim();
}
// src/events.ts
var ic = class {
	listeners = /* @__PURE__ */ new Map();
	on(e, t) {
		let n = this.listeners.get(e) ?? /* @__PURE__ */ new Set();
		return n.add(t), this.listeners.set(e, n), () => {
			n.delete(t), n.size === 0 && this.listeners.delete(e);
		};
	}
	emit(e, t) {
		let n = this.listeners.get(e);
		n && n.forEach((e) => {
			e(t);
		});
	}
};
// src/form-instance.ts
function ac(e) {
	return Array.isArray(e) ? e.map((e) => ac(e)) : !e || typeof e != "object" || typeof File < "u" && e instanceof File || typeof Blob < "u" && e instanceof Blob ? e : Object.fromEntries(Object.entries(e).map(([e, t]) => [e, ac(t)]));
}
function oc(e) {
	return {
		...e,
		session: {
			...e.session,
			tokens: { ...e.session.tokens },
			continuation: e.session.continuation ? { ...e.session.continuation } : null
		},
		values: ac(e.values),
		errors: {
			form: [...e.errors.form],
			fields: Object.fromEntries(Object.entries(e.errors.fields).map(([e, t]) => [e, [...t]]))
		},
		fieldStates: Object.fromEntries(Object.entries(e.fieldStates).map(([e, t]) => [e, { ...t }])),
		pageStates: Object.fromEntries(Object.entries(e.pageStates).map(([e, t]) => [e, { ...t }])),
		lastSubmitResult: e.lastSubmitResult ? {
			...e.lastSubmitResult,
			errors: {
				form: [...e.lastSubmitResult.errors.form],
				fields: Object.fromEntries(Object.entries(e.lastSubmitResult.errors.fields).map(([e, t]) => [e, [...t]]))
			},
			messages: { ...e.lastSubmitResult.messages },
			session: e.lastSubmitResult.session ? {
				...e.lastSubmitResult.session,
				tokens: { ...e.lastSubmitResult.session.tokens },
				continuation: e.lastSubmitResult.session.continuation ? { ...e.lastSubmitResult.session.continuation } : null
			} : null
		} : null
	};
}
function $(e) {
	return ii(function(e) {
		let t = (e) => Array.isArray(e) ? e.map(t) : e && typeof e == "object" && Object.getPrototypeOf(e) === Object.prototype ? Object.fromEntries(Object.entries(e).map(([e, n]) => [e, t(n)])) : e, n = {
			...e,
			values: t(e.values),
			fieldStates: {},
			pageStates: {}
		}, r = sa(n), i = /* @__PURE__ */ new Set(), a = /* @__PURE__ */ new Set(), o = (e) => {
			if (a.has(e.key)) return;
			if (i.has(e.key)) {
				n.fieldStates[e.key] = {
					hidden: !0,
					disabled: !0
				};
				return;
			}
			if (i.add(e.key), e.parent) {
				let t = r.find((t) => t.key === e.parent);
				t && o(t);
			}
			let t = n.definition.pages.find((t) => t.rows.some((t) => t.fields.some((t) => t.id === e.key.split(".")[0])));
			for (let n of [...e.field.condition?.rules ?? [], ...t?.condition?.rules ?? []]) {
				let t = ca(n, r, e);
				t && (o(t), n.source?.selector || r.filter((e) => e.key.startsWith(`${t.key}.`)).forEach(o));
			}
			let s = la(e.field.condition, n, e), c = oa(e.field.condition?.effect), l = e.field.condition ? ["show", "enable"].includes(c) ? s.value !== !0 : s.value === !0 : !1, u = la(t?.condition, n), d = t?.condition ? ["show", "enable"].includes(oa(t.condition.effect)) ? u.value !== !0 : u.value === !0 : !1, f = e.parent ? n.fieldStates[e.parent]?.hidden === !0 : !1, p = n.fieldStates[e.key]?.hidden === !0 || e.field.meta?.hidden === !0 || f || d || ["show", "hide"].includes(c) && l, m = e.field.meta?.disabled === !0 || (e.parent ? n.fieldStates[e.parent]?.disabled === !0 : !1) || ["enable", "disable"].includes(c) && l;
			if (n.fieldStates[e.key] = {
				hidden: p,
				disabled: m
			}, (p || m) && (e.field.condition || f || d || m)) {
				let [t, ...r] = e.key.split("."), i = n.values;
				if (r.length) {
					let e = i[t];
					for (let t of r.slice(0, -1)) e = e && typeof e == "object" ? e[t] : null;
					e && typeof e == "object" && (e[r[r.length - 1]] = null);
				} else i[t] = F(e.field) ? [] : null;
			}
			i.delete(e.key), a.add(e.key);
		};
		r.forEach(o);
		for (let e of n.definition.pages) {
			let t = la(e.condition, n);
			n.pageStates[e.id] = { hidden: e.condition ? ["show", "enable"].includes(oa(e.condition.effect)) ? t.value !== !0 : t.value === !0 : !1 };
		}
		return n.pageStates[n.currentPageId]?.hidden && (n.currentPageId = n.definition.pages.find((e) => !n.pageStates[e.id]?.hidden)?.id ?? n.currentPageId), n;
	}(ii(e)));
}
function sc(e, t) {
	if (e.type === "checkboxes") return !Array.isArray(t) || t.length === 0;
	if (er(e)) return t !== !0;
	if (e.type === "survey" && rn(e).length > 0) {
		let n = t && typeof t == "object" ? t : {};
		return rn(e).some((e) => n[e.value] == null || n[e.value] === "");
	}
	if (e.type === "phone") return cn(t).number.trim() === "";
	if (I(e) || F(e) || L(e)) return !Array.isArray(t) || t.length === 0;
	if (D(e)) {
		let e = t && typeof t == "object" ? t.datetime : null;
		return typeof e != "string" || e.trim() === "";
	}
	if (dt(e)) {
		let e = t && typeof t == "object" ? t : {};
		return [e.startDatetime, e.endDatetime].some((e) => typeof e != "string" || e.trim() === "");
	}
	return C(e) && t && typeof t == "object" ? Object.values(t).every((e) => e == null || e === !1 || Array.isArray(e) && e.length === 0 || typeof e == "string" && e.trim() === "") : t == null || typeof t == "string" && t.trim() === "";
}
function cc(e) {
	return e.label?.trim() || e.handle;
}
function lc(e, t, n, r, i) {
	if (n.fieldStates[r]?.hidden || n.fieldStates[r]?.disabled) return;
	let a = e.validation.slice();
	e.required && !a.some((e) => e.type === "required") && a.unshift({ type: "required" });
	for (let o of a) {
		let a = (o.fieldId ? b(n.definition, o.fieldId) : void 0) || (o.fieldHandle ? x(n.definition, o.fieldHandle) : void 0), s = ds(t, o, {
			label: cc(e),
			empty: sc(e, t),
			comparison: a ? n.values[a.id] : void 0,
			comparisonLabel: a ? cc(a) : void 0
		});
		if (s) {
			i[r] = [s];
			return;
		}
	}
	if (!(D(e) || dt(e))) {
		if (C(e)) {
			let a = R(e), o = t && typeof t == "object" ? t : {};
			a.forEach((e) => {
				e.meta?.hidden !== !0 && (uo(e, o.country, o[e.handle]).hidden || lc(e, o[e.handle], n, `${r}.${e.handle}`, i));
			}), function(e, t, n, r) {
				let i = e.validation.find((e) => e.type === "dateParts");
				if (!i || e.input.dateEnabled === !1) return;
				let a = t && typeof t == "object" ? t : {};
				if (!function(e, t) {
					let n = function(e) {
						return R(e).filter((e) => e.meta?.hidden !== !0).map((e) => e.handle).filter((e) => [
							"year",
							"month",
							"day"
						].includes(e));
					}(t);
					return n.length !== 0 && n.every((t) => Q(e[t]) !== "");
				}(a, e)) return;
				if (!function(e, t, n) {
					if (!Number.isInteger(e) || !Number.isInteger(t) || !Number.isInteger(n)) return !1;
					let r = new Date(e, t - 1, n);
					return r.getFullYear() === e && r.getMonth() === t - 1 && r.getDate() === n;
				}(Number.parseInt(Q(a.year), 10), Number.parseInt(Q(a.month), 10), Number.parseInt(Q(a.day), 10))) {
					let e = `${n}.day`;
					r[e] || (r[e] = ["Day is invalid."]);
					return;
				}
				let o = function(e) {
					let t = Number.parseInt(Q(e.year), 10), n = Number.parseInt(Q(e.month), 10), r = Number.parseInt(Q(e.day), 10), i = Q(e.hour) === "" ? 0 : Number.parseInt(Q(e.hour), 10), a = Q(e.minute) === "" ? 0 : Number.parseInt(Q(e.minute), 10), o = Q(e.second) === "" ? 0 : Number.parseInt(Q(e.second), 10);
					return new Date(t, n - 1, r, i, a, o);
				}(a);
				if (i.minDate) {
					let e = new Date(i.minDate);
					if (Number.isFinite(e.getTime()) && o < e) {
						r[n] = [`The date must be on or after ${e.toLocaleDateString()}.`];
						return;
					}
				}
				if (i.maxDate) {
					let e = new Date(i.maxDate);
					Number.isFinite(e.getTime()) && o > e && (r[n] = [`The date must be on or before ${e.toLocaleDateString()}.`]);
				}
			}(e, o, r, i);
		} else if (F(e)) {
			let a = Array.isArray(t) ? t : [], o = B(e);
			a.forEach((e, t) => {
				let a = e && typeof e == "object" ? e : {};
				o.forEach((e) => {
					lc(e, a[e.handle], n, `${r}.${t}.${e.handle}`, i);
				});
			});
		}
	}
}
function uc({ envelope: e, transport: t }) {
	rc(e);
	let n = new ic(), r = /* @__PURE__ */ new Set(), i = function(e) {
		return Object.fromEntries(y(e.definition).map((e) => [e.id, V(e)]));
	}(e), a = 0, o = e.session, s = {
		status: "ready",
		definition: e.definition,
		session: e.session,
		values: i,
		errors: {
			form: [],
			fields: {}
		},
		fieldStates: function(e) {
			return Object.fromEntries(y(e).map((e) => [e.id, {
				hidden: e.meta?.hidden === !0,
				disabled: e.meta?.disabled === !0
			}]));
		}(e.definition),
		pageStates: function(e) {
			return Object.fromEntries(e.pages.map((e) => [e.id, { hidden: !1 }]));
		}(e.definition),
		currentPageId: e.session.currentPageId || e.definition.settings.initialPageId,
		lastSubmitResult: null
	};
	s = $(s);
	let c = () => {
		if (s.status === "destroyed") return;
		let e = oc(s);
		r.forEach((t) => {
			t(e);
		});
	}, l = (e) => {
		s.status !== "destroyed" && (s = e(s), c());
	}, u = (e) => s.status === "destroyed" || e !== a, d = () => void 0, f = async () => ({}), p = {
		setBrowserModuleGuard(e) {
			d = e;
		},
		getBrowserRequestOptions() {
			return {
				profile: "same-origin-browser",
				...t.browserRequestOptions
			};
		},
		setBrowserModulePreparation(e) {
			f = e;
		},
		id: e.session.id,
		getState() {
			return oc(s);
		},
		subscribe(e) {
			return r.add(e), e(oc(s)), () => {
				r.delete(e);
			};
		},
		setValue(e, t) {
			l((n) => {
				let r = Object.fromEntries(Object.entries(n.errors.fields).filter(([t]) => t !== e && !t.startsWith(`${e}.`)));
				return r[e] = [], $({
					...n,
					values: {
						...n.values,
						[e]: t
					},
					errors: {
						...n.errors,
						fields: r
					}
				});
			});
		},
		patchValues(e) {
			l((t) => $({
				...t,
				values: {
					...t.values,
					...e
				}
			}));
		},
		async submit(e) {
			if (d(), s.status === "destroyed") return {
				success: !1,
				isFinalPage: !1,
				errors: {
					form: ["Form instance has been destroyed."],
					fields: {}
				},
				messages: { error: "Form instance has been destroyed." },
				session: s.session
			};
			if (s.status === "submitting") return {
				success: !1,
				isFinalPage: !1,
				errors: {
					form: ["A submission is already in progress."],
					fields: {}
				},
				messages: { error: "A submission is already in progress." },
				session: s.session
			};
			let r = s.definition.pages.find((e) => e.id === s.currentPageId), i = e || r?.actions.primary.type || "submit", c = i === "next" ? "submit" : i;
			if (c !== "back" && c !== "save" && s.definition.settings.validation.onSubmit) {
				let e = function(e) {
					let t = {
						form: [],
						fields: {}
					};
					return function(e, t) {
						let n = e.definition.pages.find((e) => e.id === t);
						if (!n) return [];
						let r = [];
						return n.rows.forEach((e) => {
							e.fields.forEach((e) => {
								r.push(e.id);
							});
						}), r;
					}(e, e.currentPageId).forEach((n) => {
						let r = b(e.definition, n);
						r && e.fieldStates[n]?.hidden !== !0 && e.fieldStates[n]?.disabled !== !0 && lc(r, e.values[n], e, n, t.fields);
					}), Object.keys(t.fields).length > 0 && (t.form = [e.definition.settings.validation.formErrorMessage || "Please correct the highlighted fields."]), t;
				}(s);
				if (e.form.length > 0 || Object.keys(e.fields).length > 0) {
					let t = {
						success: !1,
						isFinalPage: !1,
						errors: e,
						messages: { error: e.form[0] || null },
						session: s.session
					};
					return l((n) => ({
						...n,
						errors: e,
						lastSubmitResult: t
					})), n.emit("formie:submit:result", t), t;
				}
			}
			let p = ++a;
			l((e) => ({
				...e,
				status: "submitting",
				errors: {
					form: [],
					fields: {}
				}
			}));
			try {
				let e = await f(c);
				if (u(p)) throw Error("Submission was cancelled before sending.");
				let r = await t.submit({
					browserData: e,
					definition: s.definition,
					session: s.session,
					values: s.values,
					action: c
				});
				return u(p) || (r.success && r.completion && r.session && (o = r.session), l((e) => $({
					...e,
					status: "ready",
					session: r.session ?? e.session,
					currentPageId: r.session?.currentPageId || r.currentPageId || e.currentPageId,
					errors: r.errors,
					lastSubmitResult: r
				})), n.emit("formie:submit:result", r), (r.currentPageId || r.nextPageId) && n.emit("formie:page:navigate", {
					currentPageId: s.currentPageId,
					nextPageId: r.nextPageId || r.currentPageId
				})), r;
			} catch (e) {
				let t = e instanceof Error ? e.message : "Submission failed.", r = {
					success: !1,
					isFinalPage: !1,
					errors: {
						form: [t],
						fields: {}
					},
					messages: { error: t },
					session: s.session
				};
				return u(p) || (l((e) => ({
					...e,
					status: "ready",
					errors: r.errors,
					lastSubmitResult: r
				})), n.emit("formie:submit:result", r)), r;
			}
		},
		async setPage(e) {
			if (s.status === "destroyed" || s.status === "submitting") return;
			let r = ++a;
			if (!t.setPage) l((t) => $({
				...t,
				status: "ready",
				currentPageId: e,
				session: {
					...t.session,
					currentPageId: e
				}
			}));
			else {
				l((e) => ({
					...e,
					status: "refreshing"
				}));
				try {
					let i = await t.setPage({
						definition: s.definition,
						session: s.session,
						values: s.values,
						currentPageId: s.currentPageId,
						targetPageId: e
					});
					if (u(r)) return;
					if (!i.success || !i.session) {
						l((e) => ({
							...e,
							status: "ready",
							errors: i.errors,
							lastSubmitResult: i
						})), n.emit("formie:submit:result", i);
						return;
					}
					let a = i.session;
					l((e) => $({
						...e,
						status: "ready",
						session: a,
						currentPageId: a.currentPageId
					})), n.emit("formie:page:navigate", {
						currentPageId: s.currentPageId,
						nextPageId: e
					});
				} catch (t) {
					let i = t instanceof Error ? t.message : "Unable to change page.";
					u(r) || (l((e) => ({
						...e,
						status: "ready"
					})), n.emit("formie:page:navigate:error", {
						currentPageId: s.currentPageId,
						nextPageId: e,
						error: i
					}));
				}
			}
		},
		async refreshSession() {
			if (s.status === "destroyed" || s.status === "submitting") return;
			let e = ++a;
			l((e) => ({
				...e,
				status: "refreshing"
			}));
			try {
				let r = await t.refreshSession({
					formHandle: s.definition.handle,
					siteId: s.definition.siteId ?? void 0,
					session: s.session
				});
				if (u(e)) return;
				l((e) => $({
					...e,
					status: "ready",
					session: r,
					currentPageId: r.currentPageId || e.currentPageId
				})), n.emit("formie:session:refreshed", r);
			} catch (t) {
				let r = t instanceof Error ? t.message : "Unable to refresh session.";
				u(e) || (l((e) => ({
					...e,
					status: "ready"
				})), n.emit("formie:session:refresh:error", { error: r }));
			}
		},
		reset() {
			s.status !== "destroyed" && (a += 1, l((t) => $({
				...t,
				status: "ready",
				session: o,
				values: ac(i),
				errors: {
					form: [],
					fields: {}
				},
				currentPageId: o.currentPageId || e.definition.settings.initialPageId,
				lastSubmitResult: null
			})), n.emit("formie:state:reset", null));
		},
		async destroy() {
			a += 1, s = {
				...s,
				status: "destroyed"
			}, r.clear();
		},
		on(e, t) {
			return n.on(e, t);
		}
	};
	return queueMicrotask(() => {
		n.emit("formie:client:ready", p.getState());
	}), p;
}
// src/event-names.ts
var dc = [
	"formie:client:ready",
	"formie:submit:result",
	"formie:page:navigate",
	"formie:page:navigate:error",
	"formie:session:refreshed",
	"formie:session:refresh:error",
	"formie:state:reset"
], 
// src/uploads.ts
el = /* @__PURE__ */ new WeakMap();
function tl(e) {
	return [...Object.values(e?.errors ?? {}).flat(), e?.message].find((e) => typeof e == "string" && e.trim() !== "");
}
async function nl(e, t, n, r) {
	let i = async (n, a) => {
		if (typeof Blob < "u" && n instanceof Blob) {
			let i = JSON.stringify([
				e.id,
				t.tokens.render,
				t.continuation?.draftContextToken,
				a
			]), o = el.get(n) ?? /* @__PURE__ */ new Map();
			if (el.set(n, o), o.has(i)) return o.get(i);
			let s = (async () => {
				let i = new FormData();
				i.set("file", n, n instanceof File ? n.name : "upload"), i.set("handle", e.handle), e.siteId && i.set("siteId", String(e.siteId)), i.set("fieldHandle", a.replace(/\.\d+$/, "")), i.set("renderId", t.tokens.render ?? ""), i.set("draftContext", String(t.continuation?.draftContext ?? "")), i.set("draftContextToken", String(t.continuation?.draftContextToken ?? "")), i.set("uploadCreateToken", t.tokens.uploadCreate ?? ""), t.continuation?.submissionId && i.set("submissionId", String(t.continuation.submissionId)), t.tokens.csrf && i.set(t.tokens.csrf.name, t.tokens.csrf.value);
				let o = e.submission.uploadEndpoint;
				if (!o) throw Error("The form bootstrap does not provide a staged upload endpoint.");
				let s = await no(r), c = !1;
				try {
					let e = await eo(o, {
						method: "POST",
						headers: { Accept: "application/json" },
						body: i
					}, r), t = await e.json().catch(() => null);
					if (!e.ok || !t?.success || !t.uploadUid || !t.attachToken) throw Error(tl(t) ?? "The file could not be staged. Please select it again.");
					return c = !0, {
						uploadUid: t.uploadUid,
						attachToken: t.attachToken
					};
				} finally {
					s(c);
				}
			})();
			o.set(i, s);
			try {
				return await s;
			} catch (e) {
				throw o.delete(i), e;
			}
		}
		return Array.isArray(n) ? Promise.all(n.map((e, t) => i(e, `${a}.${t}`))) : n && typeof n == "object" ? Object.fromEntries(await Promise.all(Object.entries(n).map(async ([e, t]) => [e, await i(t, `${a}.${e}`)]))) : n;
	}, a = y(e);
	return Object.fromEntries(await Promise.all(Object.entries(n).map(async ([e, t]) => [e, await i(t, a.find((t) => t.id === e)?.handle ?? e)])));
}
// src/grants.ts
function rl(e) {
	if (!e || typeof window > "u") return;
	let t = new URL(window.location.href), n = !1;
	for (let r of [
		"grantToken",
		"resumeToken",
		"submissionEditToken"
	]) t.searchParams.get(r) === e && (t.searchParams.delete(r), n = !0);
	n && window.history.replaceState(window.history.state, "", t);
}
// src/rest.ts
function il(e, t) {
	if (t.startsWith("http://") || t.startsWith("https://")) return t;
	let n = t.startsWith("/") ? t : `/${t}`;
	if (e.startsWith("http://") || e.startsWith("https://")) {
		let t = new URL(e);
		return t.pathname = `${t.pathname.replace(/\/+$/, "")}${n}`, t.search = "", t.hash = "", t.toString();
	}
	let r = e.trim();
	return !r || r === "/" ? n : `${r.replace(/\/+$/, "")}${n}`;
}
async function al(e, t, n) {
	let r = await eo(e, t, n), i = await r.json();
	if (!r.ok && !(typeof i.outcome == "string" && [
		403,
		409,
		422,
		429
	].includes(r.status))) throw Error(`Request failed with status ${r.status}.`);
	return i;
}
function ol(e, t) {
	let n = t?.tokens?.csrf;
	n?.name && n.value && (e[n.name] = n.value);
}
async function sl(e) {
	let t = il(e.endpoint, "/actions/formie/client/forms/load"), n = JSON.stringify({
		handle: e.formHandle,
		siteId: e.siteId,
		grantToken: e.grantToken,
		grantPurpose: e.grantPurpose,
		draftContext: e.draftContext,
		query: e.query
	}), r = await al(t, {
		method: "POST",
		credentials: e.credentials ?? "same-origin",
		headers: { "Content-Type": "application/json" },
		body: n
	}, e);
	return rc(r), rl(e.grantToken), r;
}
function cl(e) {
	return {
		browserRequestOptions: {
			profile: e.profile ?? "same-origin-browser",
			publicSession: e.publicSession
		},
		async submit({ definition: t, session: n, values: r, action: i, browserData: a }) {
			let o = il(e.endpoint, "/actions/formie/client/submissions/submit"), s = await J(t, await nl(t, n, r, e)), c = {
				handle: e.formHandle,
				siteId: e.siteId,
				action: i,
				browserData: a,
				session: n,
				values: s
			};
			return ol(c, n), al(o, {
				method: "POST",
				credentials: e.credentials ?? "same-origin",
				headers: { "Content-Type": "application/json" },
				body: JSON.stringify(c)
			}, e);
		},
		async refreshSession({ session: t }) {
			let n = il(e.endpoint, "/actions/formie/client/sessions/refresh"), r = {
				handle: e.formHandle,
				siteId: e.siteId,
				session: t
			};
			return ol(r, t), al(n, {
				method: "POST",
				credentials: e.credentials ?? "same-origin",
				headers: { "Content-Type": "application/json" },
				body: JSON.stringify(r)
			}, e);
		},
		async setPage({ definition: t, session: n, values: r, currentPageId: i, targetPageId: a }) {
			let o = il(e.endpoint, "/actions/formie/client/forms/page"), s = await J(t, await nl(t, n, r, e)), c = {
				handle: e.formHandle,
				siteId: e.siteId,
				currentPageId: i,
				targetPageId: a,
				session: n,
				values: s
			};
			return ol(c, n), al(o, {
				method: "POST",
				credentials: e.credentials ?? "same-origin",
				headers: { "Content-Type": "application/json" },
				body: JSON.stringify(c)
			}, e);
		}
	};
}
// src/graphql.ts
var ll = "\n    id\n    version\n    currentPageId\n    tokens\n    continuation\n", ul = `
    success
    outcome
    version
    submissionUid
    resumeToken
    resumeUrl
    resumeTokenExpiresAt
    currentPageId
    nextPageId
    previousPageId
    isFinalPage
    errors
    messages
    clientEvents
    payment
    summaryTokens
    session {
        ${ll}
    }
    quizResult
    completion
    redirect
`;
async function dl(e, t, n) {
	let r = await eo(function(e) {
		if (e.startsWith("http://") || e.startsWith("https://")) return e;
		let t = e.trim();
		return !t || t === "/" ? "/api" : t;
	}(e.endpoint), {
		method: "POST",
		credentials: e.credentials ?? "same-origin",
		headers: {
			"Content-Type": "application/json",
			Accept: "application/json"
		},
		body: JSON.stringify({
			query: t,
			variables: n
		})
	}, e);
	if (!r.ok) throw Error(`Request failed with status ${r.status}.`);
	let i = await r.json();
	if (i.errors?.length) throw Error(i.errors[0]?.message || "GraphQL returned an error.");
	if (!i.data) throw Error("GraphQL returned no data.");
	return i.data;
}
async function eu(e) {
	let t = await dl(e, `
            query ClientForm($handle: String!, $siteId: Int, $grantToken: String, $grantPurpose: String, $draftContext: String, $query: Json) {
                formieClientForm(handle: $handle, siteId: $siteId, grantToken: $grantToken, grantPurpose: $grantPurpose, draftContext: $draftContext, query: $query) {
                    contractVersion
                    definition
                    session {
                        ${ll}
                    }
                }
            }
        `, {
		handle: e.formHandle,
		siteId: e.siteId,
		grantToken: e.grantToken,
		grantPurpose: e.grantPurpose,
		draftContext: e.draftContext,
		query: e.query
	});
	if (!t.formieClientForm) throw Error("No client form definition was returned.");
	return rc(t.formieClientForm), rl(e.grantToken), t.formieClientForm;
}
function tu(e) {
	return {
		browserRequestOptions: {
			profile: e.profile ?? "same-origin-browser",
			publicSession: e.publicSession
		},
		async submit({ definition: t, session: n, values: r, action: i, browserData: a }) {
			let o = await J(t, await nl(t, n, r, e)), s = await dl(e, `
                    mutation SubmitFormieClientForm(
                        $input: FormieClientSubmitInput!
                    ) {
                        submitFormieClientForm(input: $input) {
                            ${ul}
                        }
                    }
                `, { input: {
				handle: e.formHandle,
				siteId: e.siteId,
				action: i,
				browserData: a,
				session: n,
				values: o
			} });
			if (!s.submitFormieClientForm) throw Error("No client submit result was returned.");
			let { payment: c, ...l } = s.submitFormieClientForm;
			return {
				...l,
				payment: typeof c == "string" ? JSON.parse(c) : c
			};
		},
		async refreshSession({ session: t }) {
			let n = await dl(e, `
                    mutation RefreshFormieClientSession(
                        $input: FormieClientSessionRefreshInput!
                    ) {
                        refreshFormieClientSession(input: $input) {
                            ${ll}
                        }
                    }
                `, { input: {
				handle: e.formHandle,
				siteId: e.siteId,
				session: t
			} });
			if (!n.refreshFormieClientSession) throw Error("No client session was returned.");
			return n.refreshFormieClientSession;
		},
		async setPage({ definition: t, session: n, values: r, currentPageId: i, targetPageId: a }) {
			let o = await J(t, await nl(t, n, r, e)), s = await dl(e, `
                    mutation SetFormieClientPage(
                        $input: FormieClientSetPageInput!
                    ) {
                        setFormieClientPage(input: $input) {
                            success outcome httpStatus errors messages currentPageId nextPageId version session { ${ll} }
                        }
                    }
                `, { input: {
				handle: e.formHandle,
				siteId: e.siteId,
				currentPageId: i,
				targetPageId: a,
				session: n,
				values: o
			} });
			if (!s.setFormieClientPage) throw Error("No client page session was returned.");
			return s.setFormieClientPage;
		}
	};
}
// src/reorder.ts
function nu(e, t, n) {
	let r = -1, i = 0, a = !1, o = -1, s = () => Array.from(e.querySelectorAll(t)).filter((t) => t.parentElement === e), c = (e) => {
		let t = s(), n = t.findIndex((t) => {
			let n = t.getBoundingClientRect();
			return e < n.top + n.height / 2;
		}), i = n === -1 ? t.length : n;
		return i > r ? i - 1 : i;
	}, l = (e) => {
		s().forEach((t, n) => {
			t.toggleAttribute("data-formie-reorder-dragging", a && n === r), t.toggleAttribute("data-formie-reorder-target", a && n === e && e !== r);
		});
	}, u = (e) => {
		r !== -1 && (!a && Math.abs(e.clientY - i) < 4 || (a = !0, o = c(e.clientY), l(o), e.preventDefault()));
	}, d = () => {
		document.removeEventListener("pointermove", u), document.removeEventListener("pointerup", f), document.removeEventListener("pointercancel", p);
		let e = a && o !== -1 && o !== r ? [r, o] : null;
		return a = !1, l(-1), r = -1, o = -1, e;
	}, f = () => {
		let e = d();
		e && n(e[0], e[1]);
	}, p = () => {
		d();
	}, m = (e) => {
		if (e.button !== 0 || e.target?.closest("button, input, select, textarea, a")) return;
		let n = e.target?.closest(t), a = n ? s().indexOf(n) : -1;
		a !== -1 && (r = a, i = e.clientY, document.addEventListener("pointermove", u), document.addEventListener("pointerup", f), document.addEventListener("pointercancel", p));
	};
	return e.addEventListener("pointerdown", m), () => {
		e.removeEventListener("pointerdown", m), d();
	};
}
// src/accessibility.ts
function ru(e) {
	return e.settings.validation.errorAriaLive || "polite";
}
function iu(e, t) {
	return `${cu(e, t)}-errors`;
}
function au(e, t) {
	let n = cu(e, t);
	return {
		input: `${n}-input`,
		label: `${n}-label`,
		instructions: `${n}-instructions`,
		errors: `${n}-errors`
	};
}
function ou(e, t) {
	return U(e) || t === "signature" || t === "section" || e.type === "payment" || e.type === "summary" || rt(e) !== null ? "none" : D(e) || dt(e) ? "control" : [
		"radio",
		"checkboxes",
		"agree",
		"table",
		"survey-likert",
		"survey-rank",
		"survey-rating"
	].includes(t) || C(e) || F(e) ? "group" : "control";
}
function su(...e) {
	let t = e.filter((e) => typeof e == "string" && e !== "");
	return t.length > 0 ? t.join(" ") : void 0;
}
function cu(e, t) {
	return `formie-${e.tokens.render || e.id}-${t}`;
}
var lu = {
	addRow: "Add another row",
	remove: "Remove",
	removeRow: "Remove row",
	clear: "Clear",
	clearSignature: "Clear signature",
	progress: "Progress",
	moveUp: "Move up",
	moveDown: "Move down",
	textLimitCharactersAllowed: "{count, plural, one{character allowed} other{characters allowed}}",
	textLimitCharactersLeft: "{count, plural, one{character left} other{characters left}}",
	textLimitCharactersOver: "{count, plural, one{character over limit} other{characters over limit}}",
	textLimitWordsAllowed: "{count, plural, one{word allowed} other{words allowed}}",
	textLimitWordsLeft: "{count, plural, one{word left} other{words left}}",
	textLimitWordsOver: "{count, plural, one{word over limit} other{words over limit}}"
};
function uu(e, t) {
	return e?.settings?.strings?.[t] || lu[t];
}
function du(e) {
	let t = e.input.labelPosition;
	return {
		label: t === "below" || t === "left" || t === "right" || t === "hidden" ? t : "above",
		instructions: e.input.instructionsPosition === "below" ? "below" : "above",
		errors: e.input.errorMessagePosition === "above" ? "above" : "below"
	};
}
function ed(e) {
	return e.input.labelPosition === "hidden";
}
var td = {
	position: "absolute",
	width: "1px",
	height: "1px",
	padding: "0",
	margin: "-1px",
	overflow: "hidden",
	clip: "rect(0, 0, 0, 0)",
	whiteSpace: "nowrap",
	border: "0"
}, nd = "position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0";
function rd(e, t) {
	if (!e) return;
	let n = e.querySelector("[aria-invalid=\"true\"]"), r = e.querySelector("[data-formie-form-message]"), i = e.querySelector("[data-page-id]"), a = t != null && i?.getAttribute("data-page-id") !== t;
	(n || r || (a && i ? i.hasAttribute("tabindex") ? i : i.querySelector("input:not([type=\"hidden\"]):not([disabled]), select:not([disabled]), textarea:not([disabled]), button:not([disabled])") : null))?.focus();
}
function id(e, t) {
	let n = e.settings.progress, r = e.pages.length;
	if (!n?.display || r < 2) return null;
	let i = Math.max(0, e.pages.findIndex((e) => e.id === t)), a = n.calculation === "page-position" ? i + 1 : i;
	return {
		percent: Math.round(a / r * 100),
		position: n.position === "start" ? "start" : "end",
		valuePosition: n.valuePosition || "inside-center"
	};
}
function ad(e) {
	return e.settings.displayCurrentPageTitle === !0;
}
// src/text-limit.ts
function od(e) {
	let t = e.input.textLimit;
	if (!t || typeof t != "object") return null;
	let n = (e) => typeof e == "number" && e > 0 ? e : null;
	return {
		min: n(t.min),
		minType: t.minType === "words" ? "words" : "characters",
		max: n(t.max),
		maxType: t.maxType === "words" ? "words" : "characters"
	};
}
function sd(e, t, n) {
	let r = "", i = 0;
	for (; i < e.length;) {
		let a = e[i] === "{" ? e.slice(i).match(/^\{\w+,\s*plural,\s*/) : null;
		if (!a) {
			r += e[i], i++;
			continue;
		}
		let o = {};
		for (i += a[0].length; i < e.length && e[i] !== "}";) {
			let t = e.slice(i).match(/^\s*(\w+|=\d+)\s*\{/);
			if (!t) break;
			i += t[0].length;
			let n = i, r = 1;
			for (; i < e.length && r > 0;) r += e[i] === "{" ? 1 : e[i] === "}" ? -1 : 0, i++;
			o[t[1]] = e.slice(n, i - 1), i += e.slice(i).match(/^\s*/)?.[0].length ?? 0;
		}
		i++;
		let s = "other";
		try {
			s = new Intl.PluralRules(n).select(t);
		} catch {
			s = t === 1 ? "one" : "other";
		}
		let c = o[`=${t}`] ?? o[s] ?? o.other ?? "";
		r += c.replace(/#/g, String(t));
	}
	return r;
}
function cd(e, t, n) {
	let r = od(e);
	if (!r?.max) return null;
	let i = typeof t == "string" ? t : "", a = r.maxType === "words", o = ss(i), s = r.max - (a ? o.wordCount : o.graphemeCount), c = (a ? i.trim() === "" : i === "") ? "Allowed" : s < 0 ? "Over" : "Left", l = c === "Allowed" ? r.max : Math.abs(s), u = `textLimit${a ? "Words" : "Characters"}${c}`, d = n?.locale ?? void 0;
	return {
		count: l,
		text: sd(uu(n, u), l, d),
		over: c === "Over"
	};
}
// src/references.ts
var ld = { username: "user:name" };
Object.entries({
	form: ["name", "handle"],
	submission: [
		"id",
		"uid",
		"title",
		"url",
		"date",
		"site",
		"status"
	],
	site: [
		"id",
		"name",
		"handle",
		"url",
		"language"
	]
}).forEach(([e, t]) => {
	t.forEach((t) => {
		ld[`${e}.${t}`] = `${e}:${t}`;
	});
}), Object.entries({
	form: ["Name", "Handle"],
	submission: [
		"Title",
		"Url",
		"Id",
		"Uid",
		"Date",
		"Site",
		"Status"
	],
	system: [
		"Name",
		"Email",
		"ReplyTo"
	],
	site: [
		"Name",
		"Handle",
		"Url",
		"Id",
		"Language"
	],
	user: [
		"Ip",
		"Id",
		"Email",
		"FullName",
		"FirstName",
		"LastName"
	]
}).forEach(([e, t]) => {
	t.forEach((t) => {
		ld[e + t] = `${e}:${t[0].toLowerCase()}${t.slice(1)}`;
	});
}), Object.entries({
	dateUs: "m/d/Y",
	dateInt: "d/m/Y",
	time12: "h:i a",
	time24: "H:i"
}).forEach(([e, t]) => {
	ld[e] = `timestamp;transform=format;preset=custom;pattern=${encodeURIComponent(t)}`;
});
function ud(e) {
	let t = {
		raw: e,
		target: "",
		identifier: "",
		selector: "",
		default: "",
		transformerId: "",
		transformerParams: {},
		version: 1,
		isValid: !1
	}, n = (e) => ({
		...t,
		diagnostic: e
	}), r = e.trim().match(/^\{([^{}]+)\}$/);
	if (!r) return n("invalidSyntax");
	let i = r[1].replace(/^field\./, "field:"), a = i.indexOf("|"), o = a < 0 ? "" : i.slice(a + 1);
	i = a < 0 ? i : i.slice(0, a);
	let s = i.indexOf(";"), c = s < 0 ? i : i.slice(0, s);
	i = (Object.prototype.hasOwnProperty.call(ld, c) ? ld[c] : c) + (s < 0 ? "" : i.slice(s));
	let [l, ...u] = i.split(";"), d = Object.create(null);
	try {
		for (let e of u) {
			let t = e.match(/^([a-zA-Z][a-zA-Z0-9_]*)=(.*)$/);
			if (!t || Object.prototype.hasOwnProperty.call(d, t[1])) return n("invalidMetadata");
			d[t[1]] = decodeURIComponent(t[2]);
		}
		if ((d.v ?? "1") !== "1") return n("unsupportedVersion");
		delete d.v;
		let e = l.indexOf(":"), r = e < 0 ? l : l.slice(0, e), i = e < 0 ? "" : l.slice(e + 1);
		if (!/^[a-zA-Z][a-zA-Z0-9_-]*$/.test(r)) return n("invalidSource");
		let a = "";
		if (r === "field" && i.includes(":")) {
			let e = i.indexOf(":");
			a = i.slice(e + 1), i = i.slice(0, e);
		}
		if (![
			"timestamp",
			"allFields",
			"allContentFields",
			"allVisibleFields"
		].includes(r) && !i || /[\s{}]/.test(i + a)) return n("invalidIdentifier");
		let s = d.transform ?? "";
		return delete d.transform, {
			...t,
			target: r,
			identifier: decodeURIComponent(i),
			selector: decodeURIComponent(a),
			default: decodeURIComponent(o),
			transformerId: s,
			transformerParams: d,
			isValid: !0
		};
	} catch {
		return n("invalidEncoding");
	}
}
function dd(e) {
	if (!e.isValid || e.version !== 1) throw Error("Cannot serialize an invalid reference expression.");
	let t = (e) => encodeURIComponent(e).replace(/[!'()*]/g, (e) => `%${e.charCodeAt(0).toString(16).toUpperCase()}`), n = (e) => t(e).replace(/%2F/g, "/"), r = e.target;
	e.identifier && (r += `:${n(e.identifier)}`), e.selector && (r += `:${n(e.selector).replace(/%3A/g, ":")}`), e.transformerId && (r += `;transform=${t(e.transformerId)}`);
	for (let [n, i] of Object.entries(e.transformerParams)) r += `;${n}=${t(i)}`;
	return e.default && (r += `|${t(e.default)}`), `{${r}}`;
}
function ef(e, t) {
	let n = ud(e);
	if (!n.isValid) return {
		expression: n,
		diagnostic: "invalidExpression"
	};
	let r = `${n.target}:${n.identifier}`, i = (e, t) => Object.prototype.hasOwnProperty.call(e, t);
	if (!i(t.definitions, r)) return {
		expression: n,
		diagnostic: n.target === "field" ? "missingField" : "unknownSource"
	};
	let a = t.definitions[r];
	if (!a.availability.browser) return {
		expression: n,
		diagnostic: "forbiddenSource"
	};
	if (Object.keys(n.transformerParams).some((e) => [
		"scope",
		"index",
		"rows"
	].includes(e))) return {
		expression: n,
		diagnostic: "invalidRowScope"
	};
	if (n.selector && !a.selectors?.includes(n.selector)) return {
		expression: n,
		diagnostic: "invalidSelector"
	};
	let o = n.selector ? `${r}:${n.selector}` : r;
	if (!i(t.values, o)) return {
		expression: n,
		diagnostic: "missingField"
	};
	let s = t.values[o];
	if (n.transformerId) {
		let e = t.transforms?.[n.transformerId];
		if (!e) return {
			expression: n,
			diagnostic: "unknownTransform"
		};
		if (!e.browser) return {
			expression: n,
			diagnostic: "forbiddenSource"
		};
		if (a.transforms && !a.transforms.includes(n.transformerId) || !e.accepts(s) || Object.keys(n.transformerParams).some((t) => !e.parameters.includes(t)) || (s = e.resolve(s, n.transformerParams), !e.acceptsOutput(s))) return {
			expression: n,
			diagnostic: "invalidType"
		};
	} else if (Object.keys(n.transformerParams).length) return {
		expression: n,
		diagnostic: "invalidExpression"
	};
	return (s === "" || s == null || Array.isArray(s) && s.length === 0) && n.default && (s = n.default), {
		expression: n,
		value: s
	};
}
export { ec as BROWSER_MODULE_CONTRACT_VERSION, nc as CLIENT_FORM_CONTRACT_VERSION, dc as CLIENT_FORM_EVENT_NAMES, sn as PHONE_COUNTRY_CHANGE_EVENT, nd as VISUALLY_HIDDEN_CSS, td as VISUALLY_HIDDEN_STYLE, T as addressAutocompleteMarkup, le as addressPartMarker, uo as addressStatePart, y as allFields, ot as allOptionsSelected, tc as assertBrowserModuleManifest, rc as assertClientFormBootstrap, nu as attachPointerReorder, eo as browserRequest, ro as browserRequestHeaders, us as browserValueEmpty, il as buildActionUrl, co as cachedAddressSubdivisions, at as checkboxToggle, ua as clientActionAllowed, m as coerceCalculationVariables, ra as combineConditions, R as compositePartDefinitions, di as conditionNumber, as as countGraphemes, uc as createClientFormInstance, tu as createGraphqlClientTransport, rr as createRepeaterRowValue, cl as createRestClientTransport, P as createTableRowValue, rt as customFieldMarkup, lt as datePickerInputValue, nn as datePickerParts, ut as datePickerValue, en as dateRangePickerMarkup, tn as dateRangePickerValue, V as defaultValueForField, ii as deriveCalculationValues, U as displayFieldContent, A as dropdownOptions, _ as evaluateCalculationExpression, la as evaluateClientCondition, na as evaluateCondition, ia as evaluateConditionDefinition, n as fieldContentPath, O as fieldOptions, od as fieldTextLimit, G as fieldValueAsStrings, te as fieldValueContract, ne as fieldValueStructure, aa as finalizeConditionEvaluation, x as findFieldByHandle, b as findFieldById, rd as focusClientFormResult, h as formatCalculationValue, sd as formatPluralMessage, f as getCalculationFormula, p as getCalculationVariableEntries, ru as getClientErrorAriaLive, iu as getClientFieldErrorId, au as getClientFieldIds, ou as getClientFieldLabelTarget, du as getClientFieldLayout, id as getClientPageProgress, uu as getClientString, ss as getTextLimitMetrics, os as getWordCount, r as isAddressAutocompletePart, E as isAddressField, k as isArrayValuedField, er as isBooleanField, ae as isCalculationField, C as isCompositeField, D as isDatePickerField, dt as isDateRangePickerField, oo as isDynamicAddressStatePart, nr as isEmailField, W as isFieldLabelHidden, ed as isFieldLabelVisuallyHidden, I as isFileField, ee as isKnownClientFieldType, L as isMultiValueField, tr as isNumericField, ln as isPhoneCountryEnabled, F as isRepeatableField, ct as isRichTextField, j as isSearchableDropdown, su as joinIdReferences, lo as loadAddressSubdivisions, sl as loadClientFormBootstrap, eu as loadGraphqlClientFormBootstrap, on as moveListItem, is as normalizeText, ud as parseReference, lr as parseRowsExpression, nt as paymentFieldMarkup, cn as phoneFieldValue, oi as projectElementConditionValues, de as readAddressParts, g as readCalculationVariableValue, it as readCustomFieldControls, dr as readFieldValueByKey, un as readPhoneFieldControls, tt as readUploadManagerEntries, ls as registerBrowserValidationRule, B as repeaterFieldDefinitions, z as repeaterRowDefinitions, ie as resolveClientRendererType, ef as resolveReference, M as searchableDropdownMarkup, dn as searchableDropdownValue, ai as selectConditionRows, e as serializeFieldValues, dd as serializeReference, J as serializeTransportFieldValues, ad as showsClientPageTitle, t as summaryFieldMarkup, rn as surveyLikertRows, an as surveyRankOrder, N as tableColumns, cd as textLimitCounter, st as toggleAllOptions, et as uploadManagerMarkup, ds as validateBrowserValue, no as waitForUploadSession };
