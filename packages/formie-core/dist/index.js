//#region \0rolldown/runtime.js
var e = Object.create, t = Object.defineProperty, n = Object.getOwnPropertyDescriptor, r = Object.getOwnPropertyNames, i = Object.getPrototypeOf, a = Object.prototype.hasOwnProperty, o = (e, t) => () => (t || (e((t = { exports: {} }).exports, t, t.exports), e = null), t.exports), s = (e, i, o, s) => {
	if (i && typeof i == "object" || typeof i == "function") for (var c = r(i), l = 0, u = c.length, d; l < u; l++) d = c[l], !a.call(e, d) && d !== o && t(e, d, {
		get: ((e) => i[e]).bind(null, d),
		enumerable: !(s = n(i, d)) || s.enumerable
	});
	return e;
}, c = /* @__PURE__ */ ((n, r, a) => (a = n == null ? {} : e(i(n)), s(t(a, "default", {
	value: n,
	enumerable: !0
}), n)))((/* @__PURE__ */ o(((e, t, n) => {
	(function(n, r) {
		typeof e == "object" && t !== void 0 ? r(e) : typeof define == "function" && define.amd ? define(["exports"], r) : r((n = typeof globalThis < "u" ? globalThis : n || self).ExpressionLanguage = {});
	})(n, function(e) {
		function t(e, t, n) {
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
		let n = function(e, t) {
			if (e.length === 0) return t.length;
			if (t.length === 0) return e.length;
			let n, r, i = [];
			for (n = 0; n <= t.length; n++) i[n] = [n];
			for (r = 0; r <= e.length; r++) i[0] === void 0 && (i[0] = []), i[0][r] = r;
			for (n = 1; n <= t.length; n++) for (r = 1; r <= e.length; r++) t.charAt(n - 1) === e.charAt(r - 1) ? i[n][r] = i[n - 1][r - 1] : i[n][r] = Math.min(i[n - 1][r - 1] + 1, Math.min(i[n][r - 1] + 1, i[n - 1][r] + 1));
			return i[t.length] === void 0 && (i[t.length] = []), i[t.length][e.length];
		};
		class r extends Error {
			constructor(e, t, n, r, i) {
				super(e), this.name = "SyntaxError", this.cursor = t, this.expression = n, this.subject = r, this.proposals = i;
			}
			toString() {
				let e = `${this.name}: ${this.message} around position ${this.cursor}`;
				if (this.expression && (e += ` for expression \`${this.expression}\``), e += ".", this.subject && this.proposals) {
					let t = 2 ** 53 - 1, r = null;
					for (let e of this.proposals) {
						let i = n(this.subject, e);
						i < t && (r = e, t = i);
					}
					r !== null && t < 3 && (e += ` Did you mean "${r}"?`);
				}
				return e;
			}
		}
		class i {
			constructor(e, n) {
				t(this, "next", () => {
					if (this.position += 1, this.tokens[this.position] === void 0) throw new r("Unexpected end of expression", this.last.cursor, this.expression);
				}), t(this, "expect", (e, t, n) => {
					let i = this.current;
					if (!i.test(e, t)) {
						let a = "";
						n && (a = n + ". ");
						let o = "";
						throw t && (o = ` with value "${t}"`), a += `Unexpected token "${i.type}" of value "${i.value}" ("${e}" expected${o})`, new r(a, i.cursor, this.expression);
					}
					this.next();
				}), t(this, "isEOF", () => a.EOF_TYPE === this.current.type), t(this, "isEqualTo", (e) => {
					if (e == null || !(e instanceof i) || e.tokens.length !== this.tokens.length) return !1;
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
				}), t(this, "diff", (e) => {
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
				}), this.expression = e, this.position = 0, this.tokens = n;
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
		class a {
			constructor(e, n, r) {
				t(this, "test", (e, t = null) => this.type === e && (t === null || this.value === t)), t(this, "isEqualTo", (e) => e != null && e instanceof a && e.value == this.value && e.type === this.type && e.cursor === this.cursor), t(this, "diff", (e) => {
					let t = [];
					return this.isEqualTo(e) || (e.value !== this.value && t.push(`Value: ${e.value} != ${this.value}`), e.cursor !== this.cursor && t.push(`Cursor: ${e.cursor} != ${this.cursor}`), e.type !== this.type && t.push(`Type: ${e.type} != ${this.type}`)), t;
				}), this.value = n, this.type = e, this.cursor = r;
			}
			toString() {
				return `${this.cursor} [${this.type}] ${this.value}`;
			}
		}
		function o(e) {
			let t = 0, n = [], o = [], c = (e = e.replace(/\r|\n|\t|\v|\f/g, " ")).length;
			for (; t < c;) {
				if (e[t] === " ") {
					++t;
					continue;
				}
				if (e.substr(t, 2) === "/*") {
					let n = e.indexOf("*/", t + 2);
					if (n === -1) {
						t = c;
						break;
					}
					t = n + 2;
					continue;
				}
				let i = s(e.substr(t));
				if (i !== null) {
					let e = i.length, r = i.replace(/_/g, "");
					i = r.indexOf(".") === -1 && r.indexOf("e") === -1 && r.indexOf("E") === -1 ? parseInt(r, 10) : parseFloat(r), n.push(new a(a.NUMBER_TYPE, i, t + 1)), t += e;
				} else if ("([{".indexOf(e[t]) >= 0) o.push([e[t], t]), n.push(new a(a.PUNCTUATION_TYPE, e[t], t + 1)), ++t;
				else if (")]}".indexOf(e[t]) >= 0) {
					if (o.length === 0) throw new r(`Unexpected "${e[t]}"`, t, e);
					let [i, s] = o.pop(), c = i.replace("(", ")").replace("{", "}").replace("[", "]");
					if (e[t] !== c) throw new r(`Unclosed "${i}"`, s, e);
					n.push(new a(a.PUNCTUATION_TYPE, e[t], t + 1)), ++t;
				} else {
					let i = u(e.substr(t));
					if (i !== null) n.push(new a(a.STRING_TYPE, i.captured, t + 1)), t += i.length;
					else if (e.substr(t, 2) === "\\\\") n.push(new a(a.PUNCTUATION_TYPE, "\\", t + 1)), t += 2;
					else {
						let i = n.length > 0 ? n[n.length - 1] : null;
						if (i && i.type === a.PUNCTUATION_TYPE && (i.value === "." || i.value === "?.")) {
							let i = m(e.substr(t));
							if (i) n.push(new a(a.NAME_TYPE, i, t + 1)), t += i.length;
							else {
								let i = p(e.substr(t));
								if (i) n.push(new a(a.OPERATOR_TYPE, i, t + 1)), t += i.length;
								else if (e.substr(t, 2) === "?." || e.substr(t, 2) === "??") n.push(new a(a.PUNCTUATION_TYPE, e.substr(t, 2), t + 1)), t += 2;
								else {
									if (!(".,?:".indexOf(e[t]) >= 0)) throw new r(`Unexpected character "${e[t]}"`, t, e);
									n.push(new a(a.PUNCTUATION_TYPE, e[t], t + 1)), ++t;
								}
							}
						} else {
							let i = p(e.substr(t));
							if (i) n.push(new a(a.OPERATOR_TYPE, i, t + 1)), t += i.length;
							else if (e.substr(t, 2) === "?." || e.substr(t, 2) === "??") n.push(new a(a.PUNCTUATION_TYPE, e.substr(t, 2), t + 1)), t += 2;
							else if (".,?:".indexOf(e[t]) >= 0) n.push(new a(a.PUNCTUATION_TYPE, e[t], t + 1)), ++t;
							else {
								let i = m(e.substr(t));
								if (!i) throw new r(`Unexpected character "${e[t]}"`, t, e);
								n.push(new a(a.NAME_TYPE, i, t + 1)), t += i.length;
							}
						}
					}
				}
			}
			if (n.push(new a(a.EOF_TYPE, null, t + 1)), o.length > 0) {
				let [t, n] = o.pop();
				throw new r(`Unclosed "${t}"`, n, e);
			}
			return new i(e, n);
		}
		function s(e) {
			let t = null, n = e.match(/^(?:((?:\d(?:_?\d)*)\.(?:\d(?:_?\d)*)|\.(?:\d(?:_?\d)*)|(?:\d(?:_?\d)*))(?:[eE][+-]?\d(?:_?\d)*)?)/);
			return n && n.length > 0 && (t = n[0]), t;
		}
		t(a, "EOF_TYPE", "end of expression"), t(a, "NAME_TYPE", "name"), t(a, "NUMBER_TYPE", "number"), t(a, "STRING_TYPE", "string"), t(a, "OPERATOR_TYPE", "operator"), t(a, "PUNCTUATION_TYPE", "punctuation");
		let c = /^"([^"\\]*(?:\\.[^"\\]*)*)"|'([^'\\]*(?:\\.[^'\\]*)*)'/s;
		function l(e, t) {
			return t === "\"" ? e = e.replace(/\\\"/g, "\"") : t === "'" && (e = e.replace(/\\'/g, "'")), e = e.replace(/\\\\/g, "\\");
		}
		function u(e) {
			let t = null;
			if (["'", "\""].indexOf(e.substr(0, 1)) === -1) return t;
			let n = c.exec(e);
			return n !== null && n.length > 0 && (t = n[1] === void 0 ? { captured: l(n[2], "'") } : { captured: l(n[1], "\"") }, t.length = n[0].length), t;
		}
		let d = /* @__PURE__ */ "&&,and,||,or,+,-,**,*,/,%,&,|,^,>>,<<,===,!==,!=,==,<=,>=,<,>,contains,matches,starts with,ends with,not in,in,not,!,xor,~,..".split(","), f = [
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
		function p(e) {
			let t = null;
			for (let n of d) if (e.substr(0, n.length) === n) {
				f.indexOf(n) >= 0 ? e.substr(0, n.length + 1) === n + " " && (t = n) : t = n;
				break;
			}
			return t;
		}
		function m(e) {
			let t = null, n = e.match(/^[a-zA-Z_\x7f-\xff][a-zA-Z0-9_\x7f-\xff]*/);
			return n && n.length > 0 && (t = n[0]), t;
		}
		function h(e) {
			return /boolean|number|string/.test(typeof e);
		}
		function g(e, t) {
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
		class _ {
			constructor(e = {}, n = {}) {
				t(this, "compile", (e) => {
					for (let t of Object.values(this.nodes)) t.compile(e);
				}), t(this, "evaluate", (e, t) => {
					let n = [];
					for (let r of Object.values(this.nodes)) n.push(r.evaluate(e, t));
					return n;
				}), t(this, "toArray", () => {
					throw Error(`Dumping a "${this.name}" instance is not supported yet.`);
				}), t(this, "dump", () => {
					let e = "";
					for (let t of this.toArray()) e += h(t) ? t : t.dump();
					return e;
				}), t(this, "dumpString", (e) => `"${g(e, "\0	\"\\")}"`), t(this, "isHash", (e) => {
					let t = 0;
					for (let n of Object.keys(e)) if (n = parseInt(n), n !== t++) return !0;
					return !1;
				}), this.name = "Node", this.nodes = e, this.attributes = n;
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
		class v extends _ {
			constructor(e, n, r) {
				super({
					left: n,
					right: r
				}, { operator: e }), t(this, "compile", (e) => {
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
									t === ".." ? e.raw("(function(__s, __e){var __r=[];for(var __i=__s;__i<=__e;__i++){__r.push(__i);}return __r;})(").compile(this.nodes.left).raw(", ").compile(this.nodes.right).raw(")") : v.functions[t] === void 0 ? (v.operators[t] !== void 0 && (t = v.operators[t]), e.raw("(").compile(this.nodes.left).raw(" ").raw(t).raw(" ").compile(this.nodes.right).raw(")")) : e.raw(`${v.functions[t]}(`).compile(this.nodes.left).raw(", ").compile(this.nodes.right).raw(")");
								} else e.raw("(").compile(this.nodes.left).raw(".toString().toLowerCase().endsWith(").compile(this.nodes.right).raw(".toString().toLowerCase())");
							} else e.raw("(").compile(this.nodes.left).raw(".toString().toLowerCase().startsWith(").compile(this.nodes.right).raw(".toString().toLowerCase())");
						} else e.raw("(").compile(this.nodes.left).raw(".toString().toLowerCase().includes(").compile(this.nodes.right).raw(".toString().toLowerCase())");
					} else e.compile(this.nodes.right).raw(".test(").compile(this.nodes.left).raw(")");
				}), t(this, "evaluate", (e, t) => {
					let n = this.attributes.operator, r = this.nodes.left.evaluate(e, t);
					if (v.functions[n] !== void 0) {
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
						case "xor": return i = this.nodes.right.evaluate(e, t), i && !r || r && !i;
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
							let e = i.match(v.regex_expression);
							return new RegExp(e[1], e[2]).test(r);
						case "contains": return r.toString().toLowerCase().includes(i.toString().toLowerCase());
						case "starts with": return r.toString().toLowerCase().startsWith(i.toString().toLowerCase());
						case "ends with": return r.toString().toLowerCase().endsWith(i.toString().toLowerCase());
					}
				}), t(this, "toArray", () => [
					"(",
					this.nodes.left,
					" " + this.attributes.operator + " ",
					this.nodes.right,
					")"
				]), this.name = "BinaryNode";
			}
		}
		t(v, "regex_expression", /\/(.+)\/(.*)/), t(v, "operators", {
			"~": ".",
			and: "&&",
			or: "||",
			xor: "xor",
			"<<": "<<",
			">>": ">>"
		}), t(v, "functions", {
			"**": "Math.pow",
			"..": "range",
			in: "includes",
			"not in": "!includes"
		});
		class y extends _ {
			constructor(e, n) {
				super({ node: n }, { operator: e }), t(this, "compile", (e) => {
					e.raw("(").raw(y.operators[this.attributes.operator]).compile(this.nodes.node).raw(")");
				}), t(this, "evaluate", (e, t) => {
					let n = this.nodes.node.evaluate(e, t);
					switch (this.attributes.operator) {
						case "not":
						case "!": return !n;
						case "-": return -n;
						case "~": return ~n;
					}
					return n;
				}), t(this, "toArray", () => [
					"(",
					this.attributes.operator + " ",
					this.nodes.node,
					")"
				]), this.name = "UnaryNode";
			}
		}
		t(y, "operators", {
			"!": "!",
			not: "!",
			"+": "+",
			"-": "-",
			"~": "~"
		});
		class b extends _ {
			constructor(e, n = !1, r = !1) {
				super({}, { value: e }), t(this, "compile", (e) => {
					e.repr(this.attributes.value, this.isIdentifier);
				}), t(this, "evaluate", (e, t) => this.attributes.value), t(this, "toArray", () => {
					let e = [], t = this.attributes.value;
					if (this.isIdentifier) e.push(t);
					else if (!0 === t) e.push("true");
					else if (!1 === t) e.push("false");
					else if (t === null) e.push("null");
					else if (typeof t == "number") e.push(t);
					else if (typeof t == "string") e.push(this.dumpString(t));
					else if (Array.isArray(t)) {
						for (let n of t) e.push(","), e.push(new b(n));
						e[0] = "[", e.push("]");
					} else if (this.isHash(t)) {
						for (let n of Object.keys(t)) e.push(", "), e.push(new b(n)), e.push(": "), e.push(new b(t[n]));
						e[0] = "{", e.push("}");
					}
					return e;
				}), this.isIdentifier = n, this.isNullSafe = r, this.name = "ConstantNode";
			}
		}
		class x extends _ {
			constructor(e, n, r) {
				super({
					expr1: e,
					expr2: n,
					expr3: r
				}), t(this, "compile", (e) => {
					e.raw("((").compile(this.nodes.expr1).raw(") ? (").compile(this.nodes.expr2).raw(") : (").compile(this.nodes.expr3).raw("))");
				}), t(this, "evaluate", (e, t) => this.nodes.expr1.evaluate(e, t) ? this.nodes.expr2.evaluate(e, t) : this.nodes.expr3.evaluate(e, t)), t(this, "toArray", () => [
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
		class ee extends _ {
			constructor(e, n) {
				super({ fnArguments: n }, { name: e }), t(this, "compile", (e) => {
					let t = [];
					for (let n of Object.values(this.nodes.fnArguments.nodes)) t.push(e.subcompile(n));
					let n = e.getFunction(this.attributes.name);
					e.raw(n.compiler.apply(null, t));
				}), t(this, "evaluate", (e, t) => {
					let n = [t];
					for (let r of Object.values(this.nodes.fnArguments.nodes)) n.push(r.evaluate(e, t));
					return e[this.attributes.name].evaluator.apply(null, n);
				}), t(this, "toArray", () => {
					let e = [];
					e.push(this.attributes.name);
					for (let t of Object.values(this.nodes.fnArguments.nodes)) e.push(", "), e.push(t);
					return e[1] = "(", e.push(")"), e;
				}), this.name = "FunctionNode";
			}
		}
		class S extends _ {
			constructor(e) {
				super({}, { name: e }), t(this, "compile", (e) => {
					e.raw(this.attributes.name);
				}), t(this, "evaluate", (e, t) => t[this.attributes.name]), t(this, "toArray", () => [this.attributes.name]), this.name = "NameNode";
			}
		}
		class C extends _ {
			constructor() {
				super(), t(this, "addElement", (e, t = null) => {
					t === null ? t = new b(++this.index) : this.type === "Array" && (this.type = "Object"), this.nodes[(++this.keyIndex).toString()] = t, this.nodes[(++this.keyIndex).toString()] = e;
				}), t(this, "compile", (e) => {
					this.type === "Object" ? e.raw("{") : e.raw("["), this.compileArguments(e, this.type !== "Array"), this.type === "Object" ? e.raw("}") : e.raw("]");
				}), t(this, "evaluate", (e, t) => {
					let n;
					if (this.type === "Array") {
						n = [];
						for (let r of this.getKeyValuePairs()) n.push(r.value.evaluate(e, t));
					} else {
						n = {};
						for (let r of this.getKeyValuePairs()) n[r.key.evaluate(e, t)] = r.value.evaluate(e, t);
					}
					return n;
				}), t(this, "toArray", () => {
					let e = {};
					for (let t of this.getKeyValuePairs()) e[t.key.attributes.value] = t.value;
					let t = [];
					if (this.isHash(e)) {
						for (let n of Object.keys(e)) t.push(", "), t.push(new b(n)), t.push(": "), t.push(e[n]);
						t[0] = "{", t.push("}");
					} else {
						for (let n of Object.values(e)) t.push(", "), t.push(n);
						t[0] = "[", t.push("]");
					}
					return t;
				}), t(this, "getKeyValuePairs", () => {
					let e, t, n, r = [], i = Object.values(this.nodes);
					for (e = 0, t = i.length; e < t; e += 2) n = i.slice(e, e + 2), r.push({
						key: n[0],
						value: n[1]
					});
					return r;
				}), t(this, "compileArguments", (e, t = !0) => {
					let n = !0;
					for (let r of this.getKeyValuePairs()) n || e.raw(", "), n = !1, t && e.compile(r.key).raw(": "), e.compile(r.value);
				}), this.name = "ArrayNode", this.type = "Array", this.index = -1, this.keyIndex = -1;
			}
		}
		class w extends C {
			constructor() {
				super(), t(this, "compile", (e) => {
					this.compileArguments(e, !1);
				}), t(this, "toArray", () => {
					let e = [];
					for (let t of this.getKeyValuePairs()) e.push(t.value), e.push(", ");
					return e.pop(), e;
				}), this.name = "ArgumentsNode";
			}
		}
		class T extends _ {
			constructor(e, n, r, i) {
				super({
					node: e,
					attribute: n,
					fnArguments: r
				}, {
					type: i,
					is_null_coalesce: !1,
					is_short_circuited: !1
				}), t(this, "compile", (e) => {
					let t = this.nodes.attribute instanceof b && this.nodes.attribute.isNullSafe;
					switch (this.attributes.type) {
						case T.PROPERTY_CALL:
							e.compile(this.nodes.node).raw(t ? "?." : ".").raw(this.nodes.attribute.attributes.value);
							break;
						case T.METHOD_CALL:
							e.compile(this.nodes.node).raw(t ? "?." : ".").raw(this.nodes.attribute.attributes.value).raw("(").compile(this.nodes.fnArguments).raw(")");
							break;
						case T.ARRAY_CALL: e.compile(this.nodes.node).raw("[").compile(this.nodes.attribute).raw("]");
					}
				}), t(this, "evaluate", (e, t) => {
					switch (this.attributes.type) {
						case T.PROPERTY_CALL:
							let n = this.nodes.node.evaluate(e, t);
							if (n === null && (this.nodes.attribute.isNullSafe || this.attributes.is_null_coalesce)) return this.attributes.is_short_circuited = !0, null;
							if (n === null && this.isShortCircuited()) return null;
							let r = this.nodes.attribute.attributes.value;
							if (typeof n != "object") throw Error(`Unable to get property "${r}" on a non-object: ` + typeof n);
							return this.attributes.is_null_coalesce ? n[r] ?? null : n[r];
						case T.METHOD_CALL:
							let i = this.nodes.node.evaluate(e, t);
							if (i === null && this.nodes.attribute.isNullSafe) return this.attributes.is_short_circuited = !0, null;
							if (i === null && this.isShortCircuited()) return null;
							let a = this.nodes.attribute.attributes.value;
							if (typeof i != "object") throw Error(`Unable to call method "${a}" on a non-object: ` + typeof i);
							if (i[a] === void 0) throw Error(`Method "${a}" is undefined on object.`);
							if (typeof i[a] != "function") throw Error(`Method "${a}" is not a function on object.`);
							let o = this.nodes.fnArguments.evaluate(e, t);
							return i[a].apply(null, o);
						case T.ARRAY_CALL:
							let s = this.nodes.node.evaluate(e, t);
							if (s === null && this.isShortCircuited()) return null;
							if (!(Array.isArray(s) || typeof s == "object" || s === null && this.attributes.is_null_coalesce)) throw Error("Unable to get an item on a non-array: " + typeof s);
							return this.attributes.is_null_coalesce ? s ? s[this.nodes.attribute.evaluate(e, t)] ?? null : null : s[this.nodes.attribute.evaluate(e, t)];
					}
				}), t(this, "toArray", () => {
					let e = this.nodes.attribute instanceof b && this.nodes.attribute.isNullSafe;
					switch (this.attributes.type) {
						case T.PROPERTY_CALL: return [
							this.nodes.node,
							e ? "?." : ".",
							this.nodes.attribute
						];
						case T.METHOD_CALL: return [
							this.nodes.node,
							e ? "?." : ".",
							this.nodes.attribute,
							"(",
							this.nodes.fnArguments,
							")"
						];
						case T.ARRAY_CALL: return [
							this.nodes.node,
							"[",
							this.nodes.attribute,
							"]"
						];
					}
				}), this.name = "GetAttrNode";
			}
			isShortCircuited() {
				return this.attributes.is_short_circuited || this.nodes.node instanceof T && this.nodes.node.isShortCircuited();
			}
		}
		t(T, "PROPERTY_CALL", 1), t(T, "METHOD_CALL", 2), t(T, "ARRAY_CALL", 3);
		class te extends _ {
			constructor(e, n) {
				super({
					expr1: e,
					expr2: n
				}), t(this, "compile", (e) => {
					e.raw("((").compile(this.nodes.expr1).raw(") ?? (").compile(this.nodes.expr2).raw("))");
				}), t(this, "evaluate", (e, t) => (this.nodes.expr1 instanceof T && this._addNullCoalesceAttributeToGetAttrNodes(this.nodes.expr1), this.nodes.expr1.evaluate(e, t) ?? this.nodes.expr2.evaluate(e, t))), t(this, "toArray", () => [
					"(",
					this.nodes.expr1,
					") ?? (",
					this.nodes.expr2,
					")"
				]), t(this, "_addNullCoalesceAttributeToGetAttrNodes", (e) => {
					if (e instanceof T) {
						e.attributes.is_null_coalesce = !0;
						for (let t of Object.values(e.nodes)) this._addNullCoalesceAttributeToGetAttrNodes(t);
					}
				}), this.name = "NullCoalesceNode";
			}
		}
		class ne extends _ {
			constructor(e) {
				super({}, { name: e }), t(this, "compile", (e) => {
					e.raw(this.attributes.name + " ?? null");
				}), t(this, "evaluate", (e, t) => null), t(this, "toArray", () => [this.attributes.name + " ?? null"]), this.name = "NullCoalescedNameNode";
			}
		}
		class re {
			constructor(e = {}) {
				t(this, "functions", {}), t(this, "unaryOperators", {
					not: { precedence: 50 },
					"!": { precedence: 50 },
					"-": { precedence: 500 },
					"+": { precedence: 500 },
					"~": { precedence: 500 }
				}), t(this, "binaryOperators", {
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
				}), t(this, "parse", (e, t = [], n = 0) => {
					this.tokenStream = e, this.names = t, this.objectMatches = {}, this.cachedNames = null, this.nestedExecutions = 0, this.flags = n;
					let i = this.parseExpression();
					if (!this.tokenStream.isEOF()) throw new r(`Unexpected token "${this.tokenStream.current.type}" of value "${this.tokenStream.current.value}"`, this.tokenStream.current.cursor, this.tokenStream.expression);
					return i;
				}), t(this, "lint", (e, t = [], n = 0) => {
					t === null && (console.log("Deprecated: passing \"null\" as the second argument of lint is deprecated, pass IGNORE_UNKNOWN_VARIABLES instead as the third argument"), n |= 1, t = []), this.parse(e, t, n);
				}), t(this, "parseExpression", (e = 0) => {
					let t = this.getPrimary(), n = this.tokenStream.current;
					if (this.nestedExecutions++, this.nestedExecutions > 1e3) throw Error("Too many executions on '" + n.toString() + "' of '" + this.tokenStream.toString() + "'");
					for (; n.test(a.OPERATOR_TYPE) && this.binaryOperators[n.value] !== void 0 && this.binaryOperators[n.value] !== null && this.binaryOperators[n.value].precedence >= e;) {
						let e = this.binaryOperators[n.value];
						this.tokenStream.next();
						let r = this.parseExpression(e.associativity === 1 ? e.precedence + 1 : e.precedence);
						t = new v(n.value, t, r), n = this.tokenStream.current;
					}
					return e === 0 ? this.parseConditionalExpression(t) : t;
				}), t(this, "getPrimary", () => {
					let e = this.tokenStream.current;
					if (e.test(a.OPERATOR_TYPE) && this.unaryOperators[e.value] !== void 0 && this.unaryOperators[e.value] !== null) {
						let t = this.unaryOperators[e.value];
						this.tokenStream.next();
						let n = this.parseExpression(t.precedence);
						return this.parsePostfixExpression(new y(e.value, n));
					}
					if (e.test(a.PUNCTUATION_TYPE, "(")) {
						this.tokenStream.next();
						let e = this.parseExpression();
						return this.tokenStream.expect(a.PUNCTUATION_TYPE, ")", "An opened parenthesis is not properly closed"), this.parsePostfixExpression(e);
					}
					return this.parsePrimaryExpression();
				}), t(this, "hasVariable", (e) => this.getNames().indexOf(e) >= 0), t(this, "getNames", () => {
					if (this.cachedNames !== null) return this.cachedNames;
					if (this.names && this.names.length > 0) {
						let e = [], t = 0;
						this.objectMatches = {};
						for (let n of this.names) typeof n == "object" ? (this.objectMatches[Object.values(n)[0]] = t, e.push(Object.keys(n)[0]), e.push(Object.values(n)[0])) : e.push(n), t++;
						return this.cachedNames = e, e;
					}
					return [];
				}), t(this, "parseArrayExpression", () => {
					this.tokenStream.expect(a.PUNCTUATION_TYPE, "[", "An array element was expected");
					let e = new C(), t = !0;
					for (; !this.tokenStream.current.test(a.PUNCTUATION_TYPE, "]") && (t || (this.tokenStream.expect(a.PUNCTUATION_TYPE, ",", "An array element must be followed by a comma"), !this.tokenStream.current.test(a.PUNCTUATION_TYPE, "]")));) t = !1, e.addElement(this.parseExpression());
					return this.tokenStream.expect(a.PUNCTUATION_TYPE, "]", "An opened array is not properly closed"), e;
				}), t(this, "parseHashExpression", () => {
					this.tokenStream.expect(a.PUNCTUATION_TYPE, "{", "A hash element was expected");
					let e = new C(), t = !0;
					for (; !this.tokenStream.current.test(a.PUNCTUATION_TYPE, "}") && (t || (this.tokenStream.expect(a.PUNCTUATION_TYPE, ",", "A hash value must be followed by a comma"), !this.tokenStream.current.test(a.PUNCTUATION_TYPE, "}")));) {
						t = !1;
						let n = null;
						if (this.tokenStream.current.test(a.STRING_TYPE) || this.tokenStream.current.test(a.NAME_TYPE) || this.tokenStream.current.test(a.NUMBER_TYPE)) n = new b(this.tokenStream.current.value), this.tokenStream.next();
						else {
							if (!this.tokenStream.current.test(a.PUNCTUATION_TYPE, "(")) {
								let e = this.tokenStream.current;
								throw new r(`A hash key must be a quoted string, a number, a name, or an expression enclosed in parentheses (unexpected token "${e.type}" of value "${e.value}"`, e.cursor, this.tokenStream.expression);
							}
							n = this.parseExpression();
						}
						this.tokenStream.expect(a.PUNCTUATION_TYPE, ":", "A hash key must be followed by a colon (:)");
						let i = this.parseExpression();
						e.addElement(i, n);
					}
					return this.tokenStream.expect(a.PUNCTUATION_TYPE, "}", "An opened hash is not properly closed"), e;
				}), t(this, "parsePostfixExpression", (e) => {
					let t = this.tokenStream.current;
					for (; a.PUNCTUATION_TYPE === t.type;) {
						if (t.value === "." || t.value === "?.") {
							let n = t.value === "?.";
							if (this.tokenStream.next(), t = this.tokenStream.current, this.tokenStream.next(), a.NAME_TYPE !== t.type && (a.OPERATOR_TYPE !== t.type || !/[a-zA-Z_\x7f-\xff][a-zA-Z0-9_\x7f-\xff]*/.test(t.value))) throw new r("Expected name", t.cursor, this.tokenStream.expression);
							let i = new b(t.value, !0, n), o = new w(), s = null;
							if (this.tokenStream.current.test(a.PUNCTUATION_TYPE, "(")) {
								s = T.METHOD_CALL;
								for (let e of Object.values(this.parseArguments().nodes)) o.addElement(e);
							} else s = T.PROPERTY_CALL;
							e = new T(e, i, o, s);
						} else {
							if (t.value !== "[") break;
							{
								this.tokenStream.next();
								let t = this.parseExpression();
								this.tokenStream.expect(a.PUNCTUATION_TYPE, "]"), e = new T(e, t, new w(), T.ARRAY_CALL);
							}
						}
						t = this.tokenStream.current;
					}
					return e;
				}), t(this, "parseArguments", () => {
					let e = [];
					for (this.tokenStream.expect(a.PUNCTUATION_TYPE, "(", "A list of arguments must begin with an opening parenthesis"); !this.tokenStream.current.test(a.PUNCTUATION_TYPE, ")");) e.length !== 0 && this.tokenStream.expect(a.PUNCTUATION_TYPE, ",", "Arguments must be separated by a comma"), e.push(this.parseExpression());
					return this.tokenStream.expect(a.PUNCTUATION_TYPE, ")", "A list of arguments must be closed by a parenthesis"), new _(e);
				}), this.functions = e, this.tokenStream = null, this.names = null, this.objectMatches = {}, this.cachedNames = null, this.nestedExecutions = 0, this.flags = 0;
			}
			parseConditionalExpression(e) {
				for (; this.tokenStream.current.test(a.PUNCTUATION_TYPE, "??");) {
					this.tokenStream.next();
					let t = this.parseExpression();
					e = new te(e, t);
				}
				for (; this.tokenStream.current.test(a.PUNCTUATION_TYPE, "?");) {
					let t, n;
					this.tokenStream.next(), this.tokenStream.current.test(a.PUNCTUATION_TYPE, ":") ? (this.tokenStream.next(), t = e, n = this.parseExpression()) : (t = this.parseExpression(), this.tokenStream.current.test(a.PUNCTUATION_TYPE, ":") ? (this.tokenStream.next(), n = this.parseExpression()) : t instanceof b && typeof t.attributes?.value == "string" ? n = new b("") : t instanceof x ? (n = t.nodes.expr3, t = t.nodes.expr2) : (n = t, t = e)), e = new x(e, t, n);
				}
				return e;
			}
			parsePrimaryExpression() {
				let e = this.tokenStream.current, t = null;
				switch (e.type) {
					case a.NAME_TYPE:
						switch (this.tokenStream.next(), e.value) {
							case "true":
							case "TRUE": return new b(!0);
							case "false":
							case "FALSE": return new b(!1);
							case "null":
							case "NULL": return new b(null);
							default: if (this.tokenStream.current.value === "(") {
								if (this.functions[e.value] === void 0 && !(2 & this.flags)) throw new r(`The function "${e.value}" does not exist`, e.cursor, this.tokenStream.expression, e.values, Object.keys(this.functions));
								t = new ee(e.value, this.parseArguments());
							} else {
								let n = null;
								if (1 & this.flags) n = e.value;
								else {
									if (!this.hasVariable(e.value)) {
										if (this.tokenStream.current.test(a.PUNCTUATION_TYPE, "??")) return new ne(e.value);
										throw new r(`Variable "${e.value}" is not valid`, e.cursor, this.tokenStream.expression, e.value, this.getNames());
									}
									n = e.value, this.objectMatches[n] !== void 0 && (n = this.getNames()[this.objectMatches[n]]);
								}
								t = new S(n);
							}
						}
						break;
					case a.NUMBER_TYPE:
					case a.STRING_TYPE: return this.tokenStream.next(), new b(e.value);
					default: if (e.test(a.PUNCTUATION_TYPE, "[")) t = this.parseArrayExpression();
					else {
						if (!e.test(a.PUNCTUATION_TYPE, "{")) throw new r(`Unexpected token "${e.type}" of value "${e.value}"`, e.cursor, this.tokenStream.expression);
						t = this.parseHashExpression();
					}
				}
				return this.parsePostfixExpression(t);
			}
		}
		class E {
			constructor(e) {
				t(this, "getFunction", (e) => this.functions[e]), t(this, "getSource", () => this.source), t(this, "reset", () => (this.source = "", this)), t(this, "compile", (e) => (e.compile(this), this)), t(this, "subcompile", (e) => {
					let t = this.source;
					this.source = "", e.compile(this);
					let n = this.source;
					return this.source = t, n;
				}), t(this, "raw", (e) => (this.source += e, this)), t(this, "string", (e) => (this.source += "\"" + g(e, "\0	\"$\\") + "\"", this)), t(this, "repr", (e, t = !1) => {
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
		class ie {
			constructor(e) {
				this.expression = e;
			}
			toString() {
				return this.expression;
			}
		}
		class ae extends ie {
			constructor(e, n) {
				super(e), t(this, "getNodes", () => this.nodes), this.nodes = n;
			}
			static fromJSON(e) {
				let t = typeof e == "string" ? JSON.parse(e) : e, n = (e) => {
					if (e == null || e instanceof _ || typeof e != "object" || !e.name) return e;
					switch (e.name) {
						case "ConstantNode": return new b(e.attributes?.value, !!e.isIdentifier, !!e.isNullSafe);
						case "NameNode": return new S(e.attributes?.name);
						case "NullCoalescedNameNode": return new ne(e.attributes?.name);
						case "UnaryNode": return new y(e.attributes?.operator, n(e.nodes?.node));
						case "BinaryNode": return new v(e.attributes?.operator, n(e.nodes?.left), n(e.nodes?.right));
						case "ConditionalNode": return new x(n(e.nodes?.expr1), n(e.nodes?.expr2), n(e.nodes?.expr3));
						case "NullCoalesceNode": return new te(n(e.nodes?.expr1), n(e.nodes?.expr2));
						case "ArgumentsNode": {
							let t = new w();
							typeof e.type == "string" && (t.type = e.type), typeof e.index == "number" && (t.index = e.index), typeof e.keyIndex == "number" && (t.keyIndex = e.keyIndex), t.nodes = {};
							for (let r of Object.keys(e.nodes || {})) t.nodes[r] = n(e.nodes[r]);
							return t;
						}
						case "ArrayNode": {
							let t = new C();
							typeof e.type == "string" && (t.type = e.type), typeof e.index == "number" && (t.index = e.index), typeof e.keyIndex == "number" && (t.keyIndex = e.keyIndex), t.nodes = {};
							for (let r of Object.keys(e.nodes || {})) t.nodes[r] = n(e.nodes[r]);
							return t;
						}
						case "FunctionNode": {
							let t = n(e.nodes?.fnArguments);
							return new ee(e.attributes?.name, t);
						}
						case "GetAttrNode": {
							let t = new T(n(e.nodes?.node), n(e.nodes?.attribute), n(e.nodes?.fnArguments), e.attributes?.type);
							return e.attributes && typeof e.attributes.is_null_coalesce == "boolean" && (t.attributes.is_null_coalesce = e.attributes.is_null_coalesce), e.attributes && typeof e.attributes.is_short_circuited == "boolean" && (t.attributes.is_short_circuited = e.attributes.is_short_circuited), t;
						}
						case "Node": {
							let t = new _();
							if (Array.isArray(e.nodes)) t.nodes = e.nodes.map(n);
							else {
								t.nodes = {};
								for (let r of Object.keys(e.nodes || {})) t.nodes[r] = n(e.nodes[r]);
							}
							return t.attributes = e.attributes || {}, t;
						}
						default: {
							let t = new _();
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
				return new ae(r, i);
			}
		}
		var oe;
		class se {
			constructor(e = 0) {
				t(this, "createCacheItem", (e, t, n) => {
					let r = new D();
					return r.key = e, r.value = t, r.isHit = n, r.defaultLifetime = this.defaultLifetime, r;
				}), t(this, "get", (e, t, n = null, r = null) => {
					let i = this.getItem(e);
					return i.isHit || this.save(i.set(t(i, !0))), i.get();
				}), t(this, "getItem", (e) => {
					let t = this.hasItem(e), n = null;
					return t ? n = this.values[e] : this.values[e] = null, (0, this.createCacheItem)(e, n, t);
				}), t(this, "getItems", (e) => {
					for (let t of e) typeof t == "string" || this.expiries[t] || D.validateKey(t);
					return this.generateItems(e, (/* @__PURE__ */ new Date()).getTime() / 1e3, this.createCacheItem);
				}), t(this, "deleteItems", (e) => {
					for (let t of e) this.deleteItem(t);
					return !0;
				}), t(this, "save", (e) => e instanceof D && (e.expiry !== null && e.expiry <= (/* @__PURE__ */ new Date()).getTime() / 1e3 ? (this.deleteItem(e.key), !0) : (e.expiry === null && 0 < e.defaultLifetime && (e.expiry = (/* @__PURE__ */ new Date()).getTime() / 1e3 + e.defaultLifetime), this.values[e.key] = e.value, this.expiries[e.key] = e.expiry || 2 ** 53 - 1, !0))), t(this, "saveDeferred", (e) => this.save(e)), t(this, "commit", () => !0), t(this, "delete", (e) => this.deleteItem(e)), t(this, "getValues", () => this.values), t(this, "hasItem", (e) => !!(typeof e == "string" && this.expiries[e] && this.expiries[e] > (/* @__PURE__ */ new Date()).getTime() / 1e3) || (D.validateKey(e), !!this.expiries[e] && !this.deleteItem(e))), t(this, "clear", () => (this.values = {}, this.expiries = {}, !0)), t(this, "deleteItem", (e) => (typeof e == "string" && this.expiries[e] || D.validateKey(e), delete this.values[e], delete this.expiries[e], !0)), t(this, "reset", () => {
					this.clear();
				}), t(this, "generateItems", (e, t, n) => {
					let r = [];
					for (let i of e) {
						let e = null, a = !!this.expiries[i];
						a || !(this.expiries[i] > t) && this.deleteItem(i) ? e = this.values[i] : this.values[i] = null, r[i] = n(i, e, a);
					}
					return r;
				}), this.defaultLifetime = e, this.values = {}, this.expiries = {};
			}
		}
		class D {
			constructor() {
				t(this, "getKey", () => this.key), t(this, "get", () => this.value), t(this, "set", (e) => (this.value = e, this)), t(this, "expiresAt", (e) => {
					if (e === null) this.expiry = this.defaultLifetime > 0 ? Date.now() / 1e3 + this.defaultLifetime : null;
					else {
						if (!(e instanceof Date)) throw Error(`Expiration date must be instance of Date or be null, "${e.name}" given`);
						this.expiry = e.getTime() / 1e3;
					}
					return this;
				}), t(this, "expiresAfter", (e) => {
					if (e === null) this.expiry = this.defaultLifetime > 0 ? Date.now() / 1e3 + this.defaultLifetime : null;
					else {
						if (!Number.isInteger(e)) throw Error(`Expiration date must be an integer or be null, "${e.name}" given`);
						this.expiry = (/* @__PURE__ */ new Date()).getTime() / 1e3 + e;
					}
					return this;
				}), t(this, "tag", (e) => {
					if (!this.isTaggable) throw Error(`Cache item "${this.key}" comes from a non tag-aware pool: you cannot tag it.`);
					Array.isArray(e) || (e = [e]);
					for (let t of e) {
						if (typeof t != "string") throw Error(`Cache tag must by a string, "${typeof t}" given.`);
						if (this.newMetadata.tags[t] && t === "") throw Error("Cache tag length must be greater than zero");
						this.newMetadata.tags[t] = t;
					}
					return this;
				}), t(this, "getMetadata", () => this.metadata), this.key = null, this.value = null, this.isHit = !1, this.expiry = null, this.defaultLifetime = null, this.metadata = {}, this.newMetadata = {}, this.innerItem = null, this.poolHash = null, this.isTaggable = !1;
			}
		}
		oe = D, t(D, "METADATA_EXPIRY_OFFSET", 1527506807), t(D, "RESERVED_CHARACTERS", [
			"{",
			"}",
			"(",
			")",
			"/",
			"\\",
			"@",
			":"
		]), t(D, "validateKey", (e) => {
			if (typeof e != "string") throw Error(`Cache key must be string, "${typeof e}" given.`);
			if (e === "") throw Error("Cache key length must be greater than zero");
			for (let t of oe.RESERVED_CHARACTERS) if (e.indexOf(t) >= 0) throw Error(`Cache key "${e}" contains reserved character "${t}".`);
			return e;
		});
		class ce extends Error {
			constructor(e) {
				super(e), this.name = "LogicException";
			}
			toString() {
				return `${this.name}: ${this.message}`;
			}
		}
		class O {
			constructor(e, n, r) {
				t(this, "getName", () => this.name), t(this, "getCompiler", () => this.compiler), t(this, "getEvaluator", () => this.evaluator), this.name = e, this.compiler = n, this.evaluator = r;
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
		class le {
			constructor(e = null, n = []) {
				t(this, "compile", (e, t = []) => this.getCompiler().compile(this.parse(e, t).getNodes()).getSource()), t(this, "evaluate", (e, t = {}) => this.parse(e, Object.keys(t)).getNodes().evaluate(this.functions, t)), t(this, "parse", (e, t = [], n = 0) => {
					if (e instanceof ae) return e;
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
						a = new ae(e, r), i.set(a), this.cache.save(i);
					}
					return a;
				}), t(this, "lint", (e, t = null, n = 0) => {
					t === null && (console.log("Deprecated: passing \"null\" as the second argument of lint is deprecated, pass IGNORE_UNKNOWN_VARIABLES instead as the third argument"), n |= 1, t = []), e instanceof ae || this.getParser().lint(this.getLexer().tokenize(e), t, n);
				}), t(this, "fixedEncodeURIComponent", (e) => encodeURIComponent(e).replace(/[!'()*]/g, function(e) {
					return "%" + e.charCodeAt(0).toString(16);
				})), t(this, "register", (e, t, n) => {
					if (this.parser !== null) throw new ce("Registering functions after calling evaluate(), compile(), or parse() is not supported.");
					this.functions[e] = {
						compiler: t,
						evaluator: n
					};
				}), t(this, "addFunction", (e) => {
					this.register(e.getName(), e.getCompiler(), e.getEvaluator());
				}), t(this, "registerProvider", (e) => {
					for (let t of e.getFunctions()) this.addFunction(t);
				}), t(this, "getLexer", () => (this.lexer === null && (this.lexer = { tokenize: o }), this.lexer)), t(this, "getParser", () => (this.parser === null && (this.parser = new re(this.functions)), this.parser)), t(this, "getCompiler", () => (this.compiler === null && (this.compiler = new E(this.functions)), this.compiler.reset())), this.functions = [], this.lexer = null, this.parser = null, this.compiler = null, this.cache = e || new se(), this._registerBuiltinFunctions();
				for (let e of n) this.registerProvider(e);
			}
			_registerBuiltinFunctions() {
				let e = O.fromJavascript("Math.min", "min"), t = O.fromJavascript("Math.max", "max");
				this.addFunction(e), this.addFunction(t), this.addFunction(new O("constant", function(e) {
					return `(function(__n){var __g=(typeof globalThis!=='undefined'?globalThis:(typeof window!=='undefined'?window:(typeof global!=='undefined'?global:{})));return __n.split('.').reduce(function(o,k){return o==null?undefined:o[k];}, __g)})(${e})`;
				}, function(e, t) {
					if (typeof t != "string" || !t) return;
					let n = (r = typeof globalThis < "u" ? globalThis : typeof window < "u" ? window : typeof global < "u" ? global : {}, t.split(".").reduce((e, t) => e?.[t], r));
					var r;
					return n === void 0 && e && Object.prototype.hasOwnProperty.call(e, t) && (n = e[t]), n;
				})), this.addFunction(new O("enum", function(e) {
					return `(function(__n){var __g=(typeof globalThis!=='undefined'?globalThis:(typeof window!=='undefined'?window:(typeof global!=='undefined'?global:{})));if(typeof __n!=='string'||!__n)return undefined;var s=String(__n);var keys=[],buf='';for(var i=0;i<s.length;i++){var c=s.charCodeAt(i);if(c===46||c===92){if(buf){keys.push(buf);buf='';}continue;}if(c===58){if(i+1<s.length&&s.charCodeAt(i+1)===58){if(buf){keys.push(buf);buf='';}i++;continue;}}buf+=s[i];}if(buf)keys.push(buf);return keys.reduce(function(o,k){return o==null?undefined:o[k];}, __g)})(${e})`;
				}, function(e, t) {
					if (typeof t != "string" || !t) return;
					let n = String(t).replace(/\\/g, ".").replace(/::/g, ".");
					var r;
					return n ? (r = typeof globalThis < "u" ? globalThis : typeof window < "u" ? window : typeof global < "u" ? global : {}, n.split(".").reduce((e, t) => e?.[t], r)) : void 0;
				}));
			}
		}
		class ue {
			getFunctions() {
				throw Error("getFunctions must be implemented by " + this.constructor.name);
			}
		}
		let de = new O("isset", function(e) {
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
		function fe(...e) {
			let [t, n, r] = e, i = t, a = n;
			if (e.length < 2 || i === void 0 || a === void 0) return null;
			if (i === "" || !1 === i || i === null) return !1;
			if (typeof i == "function" || typeof i == "object" || typeof a == "function" || typeof a == "object") return { 0: "" };
			!0 === i && (i = "1");
			let o = i + "", s = (a + "").split(o);
			return r === void 0 ? s : (r === 0 && (r = 1), r > 0 ? r >= s.length ? s : s.slice(0, r - 1).concat([s.slice(r - 1).join(o)]) : -r >= s.length ? [] : (s.splice(s.length + r), s));
		}
		let pe = (e) => Object.entries(e);
		function me(e) {
			return typeof e == "object" && !!e;
		}
		function he(e) {
			return me(e) && !function(e) {
				return Array.isArray(e);
			}(e);
		}
		function ge(e) {
			return function(e) {
				return me(e);
			}(e) ? e : {};
		}
		let _e = typeof window == "object" && window !== null ? window : typeof global == "object" && global !== null ? global : {};
		function ve() {
			let e = (() => {
				let e = _e.$locutus;
				typeof e == "object" && e || (e = {}, _e.$locutus = e);
				let t = e.php;
				return typeof t == "object" && t || (t = {}, e.php = t), t;
			})(), t = e.ini, n = e.locales, r = e.localeCategories, i = e.pointers, a = he(t) ? t : {}, o = ((e) => he(e))(n) ? n : {}, s = ((e) => he(e))(r) ? r : {}, c = Array.isArray(i) ? i : [];
			t !== a && (e.ini = a), n !== o && (e.locales = o), r !== s && (e.localeCategories = s), i !== c && (e.pointers = c);
			let l = e.locale_default;
			return {
				ini: a,
				locales: o,
				localeCategories: s,
				pointers: c,
				locale_default: typeof l == "string" ? l : void 0
			};
		}
		function ye(e) {
			let t = ve().ini[e];
			return t && t.local_value !== void 0 ? t.local_value === null ? "" : String(t.local_value) : "";
		}
		function be(e) {
			if (e === void 0) throw Error("strlen() expects exactly 1 argument, 0 given");
			let t = e + "";
			if ((ye("unicode.semantics") || "off") === "off") return t.length;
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
			for (n = 0, r = 0; n < t.length; n++) !1 !== i(t, n) && r++;
			return r;
		}
		function xe(e) {
			if (e === void 0) throw Error("strtolower() expects exactly 1 argument, 0 given");
			return (e + "").toLowerCase();
		}
		function Se(e) {
			if (e === void 0) throw Error("strtoupper() expects exactly 1 argument, 0 given");
			return (e + "").toUpperCase();
		}
		function k(e, t, n) {
			let r = function(e) {
				if (typeof e == "boolean") return e ? "1" : "";
				if (typeof e == "string") return e;
				if (typeof e == "number") return isNaN(e) ? "NAN" : isFinite(e) ? e + "" : (e < 0 ? "-" : "") + "INF";
				if (e === void 0) return "";
				if (typeof e == "object") return Array.isArray(e) ? "Array" : e === null ? "" : "Object";
				throw Error("Unsupported value type");
			}(e), i = ye("unicode.semantics") === "on" ? r.match(/[\uD800-\uDBFF][\uDC00-\uDFFF]|[\s\S]/g) || [] : null, a = i ? i.length : r.length, o = a;
			return t < 0 && (t += o), n !== void 0 && (o = n < 0 ? n + o : n + t), !(t > a || t < 0 || t > o) && (i ? i.slice(t, o).join("") : r.slice(t, o));
		}
		function Ce(e, t, n) {
			let r = 0;
			return r = (e += "").indexOf(t), r !== -1 && (n ? e.substr(0, r) : e.slice(r));
		}
		function we(e, t, n) {
			let r = 0;
			return r = (e += "").toLowerCase().indexOf((t + "").toLowerCase()), r !== -1 && (n ? e.substr(0, r) : e.slice(r));
		}
		function Te(e, ...t) {
			let n = {};
			if (t.length < 1) return n;
			let r = ge(e);
			e: for (let [e, i] of pe(r)) {
				for (let e of t) {
					let t = ge(e), n = !1;
					for (let [, e] of pe(t)) if (e === i) {
						n = !0;
						break;
					}
					if (!n) continue e;
				}
				n[e] = i;
			}
			return n;
		}
		let Ee = (e) => {
			if (!e || typeof e != "object") return !1;
			let t = Object.getPrototypeOf(e);
			return t === Array.prototype || t === Object.prototype;
		};
		function De(e, t = 0) {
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
					i && Ee(r) && (n += De(r, 1));
				}
				return n;
			}
			for (let t of Object.values(e)) n++, i && Ee(t) && (n += De(t, 1));
			return n;
		}
		function Oe(...e) {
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
		let ke = new O("implode", function(e, t) {
			return `__runtime.implode(${e}, ${t})`;
		}, function(e, t, n) {
			return Oe(t, n);
		}), Ae = new O("count", function(e, t) {
			let n = "";
			return t && (n = `, ${t}`), `__runtime.count(${e}${n})`;
		}, function(e, t, n) {
			return De(t, n);
		}), je = new O("array_intersect", function(e, ...t) {
			let n = "";
			return t.length > 0 && (n = ", " + t.join(", ")), `__runtime.array_intersect(${e}${n})`;
		}, function(e) {
			let t = [], n = !0;
			for (let e = 1; e < arguments.length; e++) t.push(arguments[e]), Array.isArray(arguments[e]) || (n = !1);
			let r = Te.apply(null, t);
			return n ? Object.values(r) : r;
		});
		function Me(e, t) {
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
		let Ne = "[ \\t]+", A = "[ \\t]*", j = "(?:([ap])\\.?m\\.?([\\t ]|$))", M = "(2[0-4]|[01]?[0-9])", N = "([01][0-9]|2[0-4])", P = "(0?[1-9]|1[0-2])", F = "([0-5]?[0-9])", I = "([0-5][0-9])", Pe = "(60|[0-5]?[0-9])", L = "(60|[0-5][0-9])", Fe = "(?:\\.([0-9]+))", R = "sunday|monday|tuesday|wednesday|thursday|friday|saturday|sun|mon|tue|wed|thu|fri|sat|weekdays?", z = "next|last|previous|this", Ie = "(?:second|sec|minute|min|hour|day|fortnight|forthnight|month|year)s?|weeks|" + R, B = "([0-9]{1,4})", V = "([0-9]{4})", H = "(1[0-2]|0?[0-9])", U = "(0[0-9]|1[0-2])", W = "(?:(3[01]|[0-2]?[0-9])(?:st|nd|rd|th)?)", G = "(0[0-9]|[1-2][0-9]|3[01])", Le = "january|february|march|april|may|june|july|august|september|october|november|december", K = "jan|feb|mar|apr|may|jun|jul|aug|sept?|oct|nov|dec", Re = "(" + Le + "|" + K + "|i[vx]|vi{0,3}|xi{0,2}|i{1,3})", ze = "((?:GMT)?([+-])" + M + ":?" + F + "?)", Be = Re + "[ .\\t-]*" + W + "[,.stndrh\\t ]*";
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
		function Ve(e, t = 0) {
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
		function He(e, t = NaN) {
			let n = e?.match(/(?:GMT)?([+-])(\d+)(:?)(\d{0,2})/i);
			if (!n) return t;
			let r = n[1] === "-" ? -1 : 1, i = +(n[2] ?? 0), a = +(n[4] ?? 0);
			return n[4] || n[3] || (a = Math.floor(i % 100), i = Math.floor(i / 100)), r * (60 * i + a) * 60;
		}
		let Ue = {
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
				regex: RegExp("^" + P + ":" + I + ":" + L + "[:.]([0-9]+)" + j, "i"),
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
				regex: RegExp("^" + P + "[:.]" + F + "[:.]" + L + A + j, "i"),
				name: "timelong12",
				callback(e, t, n, r, i) {
					return this.time(q(+t, i), +n, +r, 0);
				}
			},
			timeShort12: {
				regex: RegExp("^" + P + "[:.]" + I + A + j, "i"),
				name: "timeshort12",
				callback(e, t, n, r) {
					return this.time(q(+t, r), +n, 0, 0);
				}
			},
			timeTiny12: {
				regex: RegExp("^" + P + A + j, "i"),
				name: "timetiny12",
				callback(e, t, n) {
					return this.time(q(+t, n), 0, 0, 0);
				}
			},
			soap: {
				regex: RegExp("^" + V + "-" + U + "-" + G + "T" + N + ":" + I + ":" + L + Fe + ze + "?", "i"),
				name: "soap",
				callback(e, t, n, r, i, a, o, s, c) {
					return this.ymd(+t, n - 1, +r) && this.time(+i, +a, +o, +s.substr(0, 3)) && this.zone(He(c));
				}
			},
			wddx: {
				regex: RegExp("^" + V + "-" + H + "-" + W + "T" + M + ":" + F + ":" + Pe),
				name: "wddx",
				callback(e, t, n, r, i, a, o) {
					return this.ymd(+t, n - 1, +r) && this.time(+i, +a, +o, 0);
				}
			},
			exif: {
				regex: RegExp("^" + V + ":" + U + ":" + G + " " + N + ":" + I + ":" + L, "i"),
				name: "exif",
				callback(e, t, n, r, i, a, o) {
					return this.ymd(+t, n - 1, +r) && this.time(+i, +a, +o, 0);
				}
			},
			xmlRpc: {
				regex: RegExp("^" + V + U + G + "T" + M + ":" + I + ":" + L),
				name: "xmlrpc",
				callback(e, t, n, r, i, a, o) {
					return this.ymd(+t, n - 1, +r) && this.time(+i, +a, +o, 0);
				}
			},
			xmlRpcNoColon: {
				regex: RegExp("^" + V + U + G + "[Tt]" + M + I + L),
				name: "xmlrpcnocolon",
				callback(e, t, n, r, i, a, o) {
					return this.ymd(+t, n - 1, +r) && this.time(+i, +a, +o, 0);
				}
			},
			clf: {
				regex: RegExp("^" + W + "/(" + K + ")/" + V + ":" + N + ":" + I + ":" + L + Ne + ze, "i"),
				name: "clf",
				callback(e, t, n, r, i, a, o, s) {
					return this.ymd(+r, Y(n), +t) && this.time(+i, +a, +o, 0) && this.zone(He(s));
				}
			},
			iso8601long: {
				regex: RegExp("^t?" + M + "[:.]" + F + "[:.]" + Pe + Fe, "i"),
				name: "iso8601long",
				callback(e, t, n, r, i) {
					return this.time(+t, +n, +r, +i.substr(0, 3));
				}
			},
			dateTextual: {
				regex: RegExp("^" + Re + "[ .\\t-]*" + W + "[,.stndrh\\t ]+" + B, "i"),
				name: "datetextual",
				callback(e, t, n, r) {
					return this.ymd(J(r), Y(t), +n);
				}
			},
			pointedDate4: {
				regex: RegExp("^" + W + "[.\\t-]" + H + "[.-]" + V),
				name: "pointeddate4",
				callback(e, t, n, r) {
					return this.ymd(+r, n - 1, +t);
				}
			},
			pointedDate2: {
				regex: RegExp("^" + W + "[.\\t]" + H + "\\.([0-9]{2})"),
				name: "pointeddate2",
				callback(e, t, n, r) {
					return this.ymd(J(r), n - 1, +t);
				}
			},
			timeLong24: {
				regex: RegExp("^t?" + M + "[:.]" + F + "[:.]" + Pe),
				name: "timelong24",
				callback(e, t, n, r) {
					return this.time(+t, +n, +r, 0);
				}
			},
			dateNoColon: {
				regex: RegExp("^" + V + U + G),
				name: "datenocolon",
				callback(e, t, n, r) {
					return this.ymd(+t, n - 1, +r);
				}
			},
			pgydotd: {
				regex: RegExp("^" + V + "\\.?(00[1-9]|0[1-9][0-9]|[12][0-9][0-9]|3[0-5][0-9]|36[0-6])"),
				name: "pgydotd",
				callback(e, t, n) {
					return this.ymd(+t, 0, +n);
				}
			},
			timeShort24: {
				regex: RegExp("^t?" + M + "[:.]" + F, "i"),
				name: "timeshort24",
				callback(e, t, n) {
					return this.time(+t, +n, 0, 0);
				}
			},
			iso8601noColon: {
				regex: RegExp("^t?" + N + I + L, "i"),
				name: "iso8601nocolon",
				callback(e, t, n, r) {
					return this.time(+t, +n, +r, 0);
				}
			},
			iso8601dateSlash: {
				regex: RegExp("^" + V + "/" + U + "/" + G + "/"),
				name: "iso8601dateslash",
				callback(e, t, n, r) {
					return this.ymd(+t, n - 1, +r);
				}
			},
			dateSlash: {
				regex: RegExp("^" + V + "/" + H + "/" + W),
				name: "dateslash",
				callback(e, t, n, r) {
					return this.ymd(+t, n - 1, +r);
				}
			},
			american: {
				regex: RegExp("^" + H + "/" + W + "/" + B),
				name: "american",
				callback(e, t, n, r) {
					return this.ymd(J(r), t - 1, +n);
				}
			},
			americanShort: {
				regex: RegExp("^" + H + "/" + W),
				name: "americanshort",
				callback(e, t, n) {
					return this.ymd(this.y, t - 1, +n);
				}
			},
			gnuDateShortOrIso8601date2: {
				regex: RegExp("^" + B + "-" + H + "-" + W),
				name: "gnudateshort | iso8601date2",
				callback(e, t, n, r) {
					return this.ymd(J(t), n - 1, +r);
				}
			},
			iso8601date4: {
				regex: RegExp("^([+-]?[0-9]{4})-" + U + "-" + G),
				name: "iso8601date4",
				callback(e, t, n, r) {
					return this.ymd(+t, n - 1, +r);
				}
			},
			gnuNoColon: {
				regex: RegExp("^t?" + N + I, "i"),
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
				regex: RegExp("^" + V + "-" + H),
				name: "gnudateshorter",
				callback(e, t, n) {
					return this.ymd(+t, n - 1, 1);
				}
			},
			pgTextReverse: {
				regex: RegExp("^(\\d{3,4}|[4-9]\\d|3[2-9])-(" + K + ")-" + G, "i"),
				name: "pgtextreverse",
				callback(e, t, n, r) {
					return this.ymd(J(t), Y(n), +r);
				}
			},
			dateFull: {
				regex: RegExp("^" + W + "[ \\t.-]*" + Re + "[ \\t.-]*" + B, "i"),
				name: "datefull",
				callback(e, t, n, r) {
					return this.ymd(J(r), Y(n), +t);
				}
			},
			dateNoDay: {
				regex: RegExp("^" + Re + "[ .\\t-]*" + V, "i"),
				name: "datenoday",
				callback(e, t, n) {
					return this.ymd(+n, Y(t), 1);
				}
			},
			dateNoDayRev: {
				regex: RegExp("^" + V + "[ .\\t-]*" + Re, "i"),
				name: "datenodayrev",
				callback(e, t, n) {
					return this.ymd(+t, Y(n), 1);
				}
			},
			pgTextShort: {
				regex: RegExp("^(" + K + ")-" + G + "-" + B, "i"),
				name: "pgtextshort",
				callback(e, t, n, r) {
					return this.ymd(J(r), Y(t), +n);
				}
			},
			dateNoYear: {
				regex: RegExp("^" + Be, "i"),
				name: "datenoyear",
				callback(e, t, n) {
					return this.ymd(this.y, Y(t), +n);
				}
			},
			dateNoYearRev: {
				regex: RegExp("^" + W + "[ .\\t-]*" + Re, "i"),
				name: "datenoyearrev",
				callback(e, t, n) {
					return this.ymd(this.y, Y(n), +t);
				}
			},
			isoWeekDay: {
				regex: RegExp("^" + V + "-?W(0[1-9]|[1-4][0-9]|5[0-3])(?:-?([0-7]))?"),
				name: "isoweekday | isoweek",
				callback(e, t, n, r) {
					let i = r ? +r : 1;
					if (!this.ymd(+t, 0, 1)) return !1;
					let a = new Date(this.y, this.m, this.d).getDay();
					return a = 0 - (a > 4 ? a - 7 : a), this.rd += a + 7 * (n - 1) + i, !0;
				}
			},
			relativeText: {
				regex: RegExp("^(first|second|third|fourth|fifth|sixth|seventh|eighth?|ninth|tenth|eleventh|twelfth|" + z + ")" + Ne + "(" + Ie + ")", "i"),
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
						case "sunday": this.resetTime(), this.weekday = Ve(n, 7), this.weekdayBehavior = 1, this.rd += 7 * (r > 0 ? r - 1 : r);
					}
				}
			},
			relative: {
				regex: RegExp("^([+-]*)[ \\t]*(\\d+)[ \\t]*(" + Ie + "|week)", "i"),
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
						case "sunday": this.resetTime(), this.weekday = Ve(r, 7), this.weekdayBehavior = 1, this.rd += 7 * (a > 0 ? a - 1 : a);
					}
				}
			},
			dayText: {
				regex: RegExp("^(" + R + ")", "i"),
				name: "daytext",
				callback(e, t) {
					this.resetTime(), this.weekday = Ve(t, 0), this.weekdayBehavior !== 2 && (this.weekdayBehavior = 1);
				}
			},
			relativeTextWeek: {
				regex: RegExp("^(" + z + ")" + Ne + "week", "i"),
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
				regex: RegExp("^(" + Le + "|" + K + ")", "i"),
				name: "monthfull | monthabbr",
				callback(e, t) {
					return this.ymd(this.y, Y(t), this.d);
				}
			},
			tzCorrection: {
				regex: RegExp("^" + ze, "i"),
				name: "tzcorrection",
				callback(e) {
					return this.zone(He(e));
				}
			},
			tzAbbr: {
				regex: /* @__PURE__ */ RegExp("^\\(?([a-zA-Z]{1,6})\\)?"),
				name: "tzabbr",
				callback(e, t) {
					let n = Ue[t.toLowerCase()];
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
				regex: RegExp("^" + V),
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
				regex: RegExp("^" + Be + "t?" + M + "[:.]" + F + "[:.]" + Pe, "i"),
				name: "dateshortwithtimelong",
				callback(e, t, n, r, i, a) {
					return this.ymd(this.y, Y(t), +n) && this.time(+r, +i, +a, 0);
				}
			},
			dateShortWithTimeLong12: {
				regex: RegExp("^" + Be + P + "[:.]" + F + "[:.]" + L + A + j, "i"),
				name: "dateshortwithtimelong12",
				callback(e, t, n, r, i, a, o) {
					return this.ymd(this.y, Y(t), +n) && this.time(q(+r, o), +i, +a, 0);
				}
			},
			dateShortWithTimeShort: {
				regex: RegExp("^" + Be + "t?" + M + "[:.]" + F, "i"),
				name: "dateshortwithtimeshort",
				callback(e, t, n, r, i) {
					return this.ymd(this.y, Y(t), +n) && this.time(+r, +i, 0, 0);
				}
			},
			dateShortWithTimeShort12: {
				regex: RegExp("^" + Be + P + "[:.]" + I + A + j, "i"),
				name: "dateshortwithtimeshort12",
				callback(e, t, n, r, i, a) {
					return this.ymd(this.y, Y(t), +n) && this.time(q(+r, a), +i, 0, 0);
				}
			}
		}, We = {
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
		function Ge(e, t) {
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
			], i = { ...We };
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
		function Ke(e) {
			return e && e.__esModule && Object.prototype.hasOwnProperty.call(e, "default") ? e.default : e;
		}
		var qe, Je = { exports: {} }, Ye = Ke((qe || (qe = 1, function(e) {
			e.exports = function() {
				var e = 1e3, t = 6e4, n = 36e5, r = "millisecond", i = "second", a = "minute", o = "hour", s = "day", c = "week", l = "month", u = "quarter", d = "year", f = "date", p = "Invalid Date", m = /^(\d{4})[-/]?(\d{1,2})?[-/]?(\d{0,2})[Tt\s]*(\d{1,2})?:?(\d{1,2})?:?(\d{1,2})?[.:]?(\d+)?$/, h = /\[([^\]]+)]|YYYY|YY|M{1,4}|D{1,2}|d{1,4}|H{1,2}|h{1,2}|a|A|m{1,2}|s{1,2}|Z{1,2}|SSS/g, g = {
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
				}, _ = function(e, t, n) {
					var r = String(e);
					return !r || r.length >= t ? e : "" + Array(t + 1 - r.length).join(n) + e;
				}, v = {
					s: _,
					z: function(e) {
						var t = -e.utcOffset(), n = Math.abs(t), r = Math.floor(n / 60), i = n % 60;
						return (t <= 0 ? "+" : "-") + _(r, 2, "0") + ":" + _(i, 2, "0");
					},
					m: function e(t, n) {
						if (t.date() < n.date()) return -e(n, t);
						var r = 12 * (n.year() - t.year()) + (n.month() - t.month()), i = t.clone().add(r, l), a = n - i < 0, o = t.clone().add(r + (a ? -1 : 1), l);
						return +(-(r + (n - i) / (a ? i - o : o - i)) || 0);
					},
					a: function(e) {
						return e < 0 ? Math.ceil(e) || 0 : Math.floor(e);
					},
					p: function(e) {
						return {
							M: l,
							y: d,
							w: c,
							d: s,
							D: f,
							h: o,
							m: a,
							s: i,
							ms: r,
							Q: u
						}[e] || String(e || "").toLowerCase().replace(/s$/, "");
					},
					u: function(e) {
						return e === void 0;
					}
				}, y = "en", b = {};
				b[y] = g;
				var x = "$isDayjsObject", ee = function(e) {
					return e instanceof T || !(!e || !e[x]);
				}, S = function e(t, n, r) {
					var i;
					if (!t) return y;
					if (typeof t == "string") {
						var a = t.toLowerCase();
						b[a] && (i = a), n && (b[a] = n, i = a);
						var o = t.split("-");
						if (!i && o.length > 1) return e(o[0]);
					} else {
						var s = t.name;
						b[s] = t, i = s;
					}
					return !r && i && (y = i), i || !r && y;
				}, C = function(e, t) {
					if (ee(e)) return e.clone();
					var n = typeof t == "object" ? t : {};
					return n.date = e, n.args = arguments, new T(n);
				}, w = v;
				w.l = S, w.i = ee, w.w = function(e, t) {
					return C(e, {
						locale: t.$L,
						utc: t.$u,
						x: t.$x,
						$offset: t.$offset
					});
				};
				var T = function() {
					function g(e) {
						this.$L = S(e.locale, null, !0), this.parse(e), this.$x = this.$x || e.x || {}, this[x] = !0;
					}
					var _ = g.prototype;
					return _.parse = function(e) {
						this.$d = function(e) {
							var t = e.date, n = e.utc;
							if (t === null) return /* @__PURE__ */ new Date(NaN);
							if (w.u(t)) return /* @__PURE__ */ new Date();
							if (t instanceof Date) return new Date(t);
							if (typeof t == "string" && !/Z$/i.test(t)) {
								var r = t.match(m);
								if (r) {
									var i = r[2] - 1 || 0, a = (r[7] || "0").substring(0, 3);
									return n ? new Date(Date.UTC(r[1], i, r[3] || 1, r[4] || 0, r[5] || 0, r[6] || 0, a)) : new Date(r[1], i, r[3] || 1, r[4] || 0, r[5] || 0, r[6] || 0, a);
								}
							}
							return new Date(t);
						}(e), this.init();
					}, _.init = function() {
						var e = this.$d;
						this.$y = e.getFullYear(), this.$M = e.getMonth(), this.$D = e.getDate(), this.$W = e.getDay(), this.$H = e.getHours(), this.$m = e.getMinutes(), this.$s = e.getSeconds(), this.$ms = e.getMilliseconds();
					}, _.$utils = function() {
						return w;
					}, _.isValid = function() {
						return this.$d.toString() !== p;
					}, _.isSame = function(e, t) {
						var n = C(e);
						return this.startOf(t) <= n && n <= this.endOf(t);
					}, _.isAfter = function(e, t) {
						return C(e) < this.startOf(t);
					}, _.isBefore = function(e, t) {
						return this.endOf(t) < C(e);
					}, _.$g = function(e, t, n) {
						return w.u(e) ? this[t] : this.set(n, e);
					}, _.unix = function() {
						return Math.floor(this.valueOf() / 1e3);
					}, _.valueOf = function() {
						return this.$d.getTime();
					}, _.startOf = function(e, t) {
						var n = this, r = !!w.u(t) || t, u = w.p(e), p = function(e, t) {
							var i = w.w(n.$u ? Date.UTC(n.$y, t, e) : new Date(n.$y, t, e), n);
							return r ? i : i.endOf(s);
						}, m = function(e, t) {
							return w.w(n.toDate()[e].apply(n.toDate("s"), (r ? [
								0,
								0,
								0,
								0
							] : [
								23,
								59,
								59,
								999
							]).slice(t)), n);
						}, h = this.$W, g = this.$M, _ = this.$D, v = "set" + (this.$u ? "UTC" : "");
						switch (u) {
							case d: return r ? p(1, 0) : p(31, 11);
							case l: return r ? p(1, g) : p(0, g + 1);
							case c:
								var y = this.$locale().weekStart || 0, b = (h < y ? h + 7 : h) - y;
								return p(r ? _ - b : _ + (6 - b), g);
							case s:
							case f: return m(v + "Hours", 0);
							case o: return m(v + "Minutes", 1);
							case a: return m(v + "Seconds", 2);
							case i: return m(v + "Milliseconds", 3);
							default: return this.clone();
						}
					}, _.endOf = function(e) {
						return this.startOf(e, !1);
					}, _.$set = function(e, t) {
						var n, c = w.p(e), u = "set" + (this.$u ? "UTC" : ""), p = (n = {}, n[s] = u + "Date", n[f] = u + "Date", n[l] = u + "Month", n[d] = u + "FullYear", n[o] = u + "Hours", n[a] = u + "Minutes", n[i] = u + "Seconds", n[r] = u + "Milliseconds", n)[c], m = c === s ? this.$D + (t - this.$W) : t;
						if (c === l || c === d) {
							var h = this.clone().set(f, 1);
							h.$d[p](m), h.init(), this.$d = h.set(f, Math.min(this.$D, h.daysInMonth())).$d;
						} else p && this.$d[p](m);
						return this.init(), this;
					}, _.set = function(e, t) {
						return this.clone().$set(e, t);
					}, _.get = function(e) {
						return this[w.p(e)]();
					}, _.add = function(r, u) {
						var f, p = this;
						r = Number(r);
						var m = w.p(u), h = function(e) {
							var t = C(p);
							return w.w(t.date(t.date() + Math.round(e * r)), p);
						};
						if (m === l) return this.set(l, this.$M + r);
						if (m === d) return this.set(d, this.$y + r);
						if (m === s) return h(1);
						if (m === c) return h(7);
						var g = (f = {}, f[a] = t, f[o] = n, f[i] = e, f)[m] || 1, _ = this.$d.getTime() + r * g;
						return w.w(_, this);
					}, _.subtract = function(e, t) {
						return this.add(-1 * e, t);
					}, _.format = function(e) {
						var t = this, n = this.$locale();
						if (!this.isValid()) return n.invalidDate || p;
						var r = e || "YYYY-MM-DDTHH:mm:ssZ", i = w.z(this), a = this.$H, o = this.$m, s = this.$M, c = n.weekdays, l = n.months, u = n.meridiem, d = function(e, n, i, a) {
							return e && (e[n] || e(t, r)) || i[n].slice(0, a);
						}, f = function(e) {
							return w.s(a % 12 || 12, e, "0");
						}, m = u || function(e, t, n) {
							var r = e < 12 ? "AM" : "PM";
							return n ? r.toLowerCase() : r;
						};
						return r.replace(h, function(e, r) {
							return r || function(e) {
								switch (e) {
									case "YY": return String(t.$y).slice(-2);
									case "YYYY": return w.s(t.$y, 4, "0");
									case "M": return s + 1;
									case "MM": return w.s(s + 1, 2, "0");
									case "MMM": return d(n.monthsShort, s, l, 3);
									case "MMMM": return d(l, s);
									case "D": return t.$D;
									case "DD": return w.s(t.$D, 2, "0");
									case "d": return String(t.$W);
									case "dd": return d(n.weekdaysMin, t.$W, c, 2);
									case "ddd": return d(n.weekdaysShort, t.$W, c, 3);
									case "dddd": return c[t.$W];
									case "H": return String(a);
									case "HH": return w.s(a, 2, "0");
									case "h": return f(1);
									case "hh": return f(2);
									case "a": return m(a, o, !0);
									case "A": return m(a, o, !1);
									case "m": return String(o);
									case "mm": return w.s(o, 2, "0");
									case "s": return String(t.$s);
									case "ss": return w.s(t.$s, 2, "0");
									case "SSS": return w.s(t.$ms, 3, "0");
									case "Z": return i;
								}
								return null;
							}(e) || i.replace(":", "");
						});
					}, _.utcOffset = function() {
						return 15 * -Math.round(this.$d.getTimezoneOffset() / 15);
					}, _.diff = function(r, f, p) {
						var m, h = this, g = w.p(f), _ = C(r), v = (_.utcOffset() - this.utcOffset()) * t, y = this - _, b = function() {
							return w.m(h, _);
						};
						switch (g) {
							case d:
								m = b() / 12;
								break;
							case l:
								m = b();
								break;
							case u:
								m = b() / 3;
								break;
							case c:
								m = (y - v) / 6048e5;
								break;
							case s:
								m = (y - v) / 864e5;
								break;
							case o:
								m = y / n;
								break;
							case a:
								m = y / t;
								break;
							case i:
								m = y / e;
								break;
							default: m = y;
						}
						return p ? m : w.a(m);
					}, _.daysInMonth = function() {
						return this.endOf(l).$D;
					}, _.$locale = function() {
						return b[this.$L];
					}, _.locale = function(e, t) {
						if (!e) return this.$L;
						var n = this.clone(), r = S(e, t, !0);
						return r && (n.$L = r), n;
					}, _.clone = function() {
						return w.w(this.$d, this);
					}, _.toDate = function() {
						return new Date(this.valueOf());
					}, _.toJSON = function() {
						return this.isValid() ? this.toISOString() : null;
					}, _.toISOString = function() {
						return this.$d.toISOString();
					}, _.toString = function() {
						return this.$d.toUTCString();
					}, g;
				}(), te = T.prototype;
				return C.prototype = te, [
					["$ms", r],
					["$s", i],
					["$m", a],
					["$H", o],
					["$W", s],
					["$M", l],
					["$y", d],
					["$D", f]
				].forEach(function(e) {
					te[e[1]] = function(t) {
						return this.$g(t, e[0], e[1]);
					};
				}), C.extend = function(e, t) {
					return e.$i ||= (e(t, T, C), !0), C;
				}, C.locale = S, C.isDayjs = ee, C.unix = function(e) {
					return C(1e3 * e);
				}, C.en = b[y], C.Ls = b, C.p = {}, C;
			}();
		}(Je)), Je.exports));
		let Xe = (e) => typeof e == "string", Ze = (e, t) => e.format(t), Qe = {
			isString: Xe,
			strLen: (e) => Xe(e) ? e.length : 0,
			isEmail: (e) => !!Xe(e) && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(e),
			isPhone: (e) => !!Xe(e) && (e.substring(0, 2) === "+1" && (e = e.substring(2)), /^\d{10}$/.test(e.replace(/\D/g, ""))),
			isNull: (e) => e === null,
			isCurrency: (e) => /(?=.*?\d)^\$?(([1-9]\d{0,2}(,\d{3})*)|\d+)?(\.\d{1,2})?$/.test(e),
			now: () => Ye(),
			dateFormat: Ze,
			year: (e) => Ze(e, "YYYY"),
			date: (e) => Ze(e, "YYYY-MM-DD"),
			string: (e) => e == null || e.toString === void 0 ? "" : e.toString(),
			int: (e) => parseInt(e)
		}, $e = {
			strtolower: xe,
			strtoupper: Se,
			explode: fe,
			strlen: be,
			strstr: Ce,
			stristr: we,
			substr: k,
			implode: Oe,
			count: De,
			array_intersect: (...e) => je.getEvaluator()(null, ...e),
			date: Me,
			strtotime: Ge
		};
		e.AbstractProvider = ue, e.ArrayAdapter = se, e.ArrayProvider = class extends ue {
			getFunctions() {
				return [
					ke,
					Ae,
					je
				];
			}
		}, e.BasicProvider = class extends ue {
			getFunctions() {
				return [de];
			}
		}, e.CacheItem = D, e.CompileRuntime = $e, e.Compiler = E, e.DateProvider = class extends ue {
			getFunctions() {
				return [new O("date", function(e, t) {
					let n = "";
					return t && (n = `, ${t}`), `__runtime.date(${e}${n})`;
				}, function(e, t, n) {
					return Me(t, n);
				}), new O("strtotime", function(e, t) {
					let n = "";
					return t && (n = `, ${t}`), `__runtime.strtotime(${e}${n})`;
				}, function(e, t, n) {
					return Ge(t, n);
				})];
			}
		}, e.Expression = ie, e.ExpressionFunction = O, e.ExpressionLanguage = le, e.IGNORE_UNKNOWN_FUNCTIONS = 2, e.IGNORE_UNKNOWN_VARIABLES = 1, e.Node = _, e.OPERATOR_LEFT = 1, e.OPERATOR_RIGHT = 2, e.ParsedExpression = ae, e.Parser = re, e.StringProvider = class extends ue {
			getFunctions() {
				return [
					new O("strtolower", (e) => "__runtime.strtolower(" + e + ")", (e, t) => xe(t)),
					new O("strtoupper", (e) => "__runtime.strtoupper(" + e + ")", (e, t) => Se(t)),
					new O("explode", (e, t, n = "null") => `__runtime.explode(${e}, ${t}, ${n})`, (e, t, n, r = null) => fe(t, n, r)),
					new O("strlen", function(e) {
						return `__runtime.strlen(${e})`;
					}, function(e, t) {
						return be(t);
					}),
					new O("strstr", function(e, t, n) {
						let r = "";
						return n && (r = `, ${n}`), `__runtime.strstr(${e}, ${t}${r})`;
					}, function(e, t, n, r) {
						return Ce(t, n, r);
					}),
					new O("stristr", function(e, t, n) {
						let r = "";
						return n && (r = `, ${n}`), `__runtime.stristr(${e}, ${t}${r})`;
					}, function(e, t, n, r) {
						return we(t, n, r);
					}),
					new O("substr", function(e, t, n) {
						let r = "";
						return n && (r = `, ${n}`), `__runtime.substr(${e}, ${t}${r})`;
					}, function(e, t, n, r) {
						return k(t, n, r);
					})
				];
			}
		}, e.SyntaxError = r, e.Token = a, e.TokenStream = i, e.default = le, e.defaultCustomFunctions = Qe, e.tokenize = o, Object.defineProperty(e, "__esModule", { value: !0 });
	}), function(e) {
		var t = e.ExpressionLanguage;
		if (t && typeof t.ExpressionLanguage == "function") {
			var n = t.ExpressionLanguage;
			Object.keys(t).forEach(function(e) {
				e in n || (n[e] = t[e]);
			}), e.ExpressionLanguage = n;
		}
	}(typeof globalThis < "u" ? globalThis : typeof self < "u" ? self : n);
})))(), 1), l = null;
function u() {
	let e = c, t = e.ExpressionLanguage || e.default || c;
	if (typeof t != "function") throw TypeError("Unable to resolve expression-language constructor.");
	return t;
}
function d(e) {
	return typeof e == "number" ? !Number.isNaN(e) : typeof e == "string" && e.trim() !== "" && !Number.isNaN(Number(e));
}
function f(e) {
	return e == null ? "" : String(e);
}
function p(e) {
	return typeof e == "string" ? e.trim() === "" : e == null || typeof e == "object" && Object.keys(e).length === 0;
}
var m = {
	notContains: (e, t) => Array.isArray(e) ? !e.some((e) => f(e) === f(t)) : !f(e).includes(f(t)),
	startsWith: (e, t) => f(e).startsWith(f(t)),
	endsWith: (e, t) => f(e).endsWith(f(t)),
	empty: (e) => p(e),
	notEmpty: (e) => !p(e),
	sum: (e) => (Array.isArray(e) ? e : [e]).reduce((e, t) => e + (d(t) ? Number(t) : 0), 0)
};
function h() {
	if (!l) {
		let e = new (u())();
		Object.entries(m).forEach(([t, n]) => {
			e.register(t, () => "", (e, ...t) => n(...t));
		}), l = e;
	}
	return l;
}
function g(e) {
	return (e.formula?.expression || e.formula?.formula || "").trim();
}
function _(e) {
	return Object.entries(e.formula?.variables || {}).filter((e) => !!e[1]?.sourceKey);
}
function v(e, t) {
	return Object.entries(e).forEach(([t, n]) => {
		if (Array.isArray(n)) {
			let r = n.map((e) => typeof e == "string" && e.trim() !== "" && !Number.isNaN(Number(e)) ? Number(e) : e), i = r.filter((e) => typeof e == "number");
			e[t] = i.length === r.length && r.length > 0 ? i.reduce((e, t) => e + Number(t || 0), 0) : r;
		} else typeof n == "string" && n.trim() !== "" && !Number.isNaN(Number(n)) && (e[t] = Number(n));
	}), e;
}
function y(e, t) {
	if (t.formatting !== "number") return typeof e == "number" || typeof e == "string" ? e : "";
	let n = e;
	Array.isArray(n) && (n = n.reduce((e, t) => e + Number(t || 0), 0));
	let r = typeof t.decimals == "number" ? t.decimals : 0, i = Number(n || 0).toFixed(r);
	return `${t.prefix || ""}${i}${t.suffix || ""}`;
}
function b(e, t) {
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
function x(e, t, n) {
	return y(h().evaluate(e, t), n);
}
//#endregion
//#region src/schema.ts
var ee = /* @__PURE__ */ new Set([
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
function S(e) {
	return e.pages.flatMap((e) => e.rows.flatMap((e) => e.fields));
}
function C(e, t) {
	return S(e).find((e) => e.id === t);
}
function w(e, t) {
	return S(e).find((e) => e.handle === t);
}
function T(e, t) {
	return Object.fromEntries(Object.entries(t).map(([t, n]) => [C(e, t)?.handle ?? t, n]));
}
function te(e) {
	return ee.has(e);
}
function ne(e) {
	if (!e.client?.children) throw Error(`Field "${e.handle}" is missing client-rendered value metadata. Update Formie and its packages together.`);
	return {
		structure: e.client.children.model,
		valueType: e.client.valueType
	};
}
function re(e) {
	return ne(e).structure;
}
function E(e) {
	let t = re(e);
	return (t === "fixed-parent" || t === "container-parent") && U(e).length > 0;
}
var ie = {
	text: "single-line-text",
	textarea: "multi-line-text",
	boolean: "agree",
	file: "file",
	select: "dropdown",
	"radio-group": "radio",
	"checkbox-group": "checkboxes",
	signature: "signature",
	table: "table"
}, ae = {
	likert: "survey-likert",
	rank: "survey-rank",
	rating: "survey-rating",
	dropdown: "dropdown",
	radio: "radio",
	checkboxes: "checkboxes",
	singleLineText: "single-line-text",
	multiLineText: "multi-line-text"
};
function oe(e) {
	if (te(e.type) || e.type === "table" || e.type === "section") return e.type;
	let t = typeof e.input.fieldKind == "string" ? e.input.fieldKind : null;
	return e.type === "survey" ? ae[typeof e.input.displayType == "string" ? e.input.displayType : ""] ?? (t === "radio-group" ? "radio" : t === "checkbox-group" ? "checkboxes" : e.type) : t && ie[t] || e.type;
}
function se(e) {
	return e.type === "calculations";
}
function D(e, t) {
	if (e.type !== "summary") return null;
	let n = t?.summaryTokens?.[e.uid];
	return `<div data-formie-summary-container${typeof n == "string" && n ? ` data-formie-summary-token="${n.replace(/[&"<>]/g, (e) => `&#${e.charCodeAt(0)};`)}"` : ""}><div data-formie-summary-blocks></div></div>`;
}
function ce(e, t) {
	let [n, ...r] = t.split(".");
	return [C(e, n)?.handle ?? n, ...r].join(".");
}
var O = {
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
	return O[e.type] ?? null;
}
function ue(e) {
	return e.type === "address-auto-complete";
}
function de(e, t) {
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
function fe(e, t) {
	return Object.fromEntries(U(t).flatMap((t) => {
		let n = le(t), r = n ? e.querySelector(`[${n}]`) : null;
		return r instanceof HTMLInputElement || r instanceof HTMLSelectElement ? [[t.handle, r.value]] : [];
	}));
}
function pe(e) {
	return e.type === "address";
}
function me(e) {
	return z(e) && e.input.displayType === "uploadManager" && typeof e.input.html == "string" ? e.input.html : null;
}
function he(e) {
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
function ge(e) {
	return e.type === "payment" && typeof e.input.html == "string" ? e.input.html : null;
}
function _e(e, t) {
	let n = e.input.inputType;
	if (n !== "link" && n !== "map" || typeof e.input.html != "string") return null;
	let r = (t ?? "").replace(/[&"<>]/g, (e) => `&#${e.charCodeAt(0)};`);
	return r ? e.input.html.replace(/ data-formie-custom-field-input(?=[\s>])/g, ` data-formie-custom-field-input aria-labelledby="${r}"`) : e.input.html;
}
function ve(e, t) {
	let n = typeof t.input.htmlName == "string" ? t.input.htmlName : "", r = {};
	return e.querySelectorAll("input[name], select[name], textarea[name]").forEach((e) => {
		if (!n || !e.name.startsWith(`${n}[`) || e.disabled || (e.type === "checkbox" || e.type === "radio") && !e.checked) return;
		let t = [...e.name.slice(n.length).matchAll(/\[([^\]]*)\]/g)].map((e) => e[1]), i = r;
		t.forEach((n, r) => {
			r === t.length - 1 ? i[n] = e.value : (i[n] = i[n] && typeof i[n] == "object" ? i[n] : {}, i = i[n]);
		});
	}), r;
}
function ye(e) {
	let t = e.input.toggleCheckbox, n = typeof e.input.toggleCheckboxLabel == "string" ? e.input.toggleCheckboxLabel : "";
	return (t === "top" || t === "bottom") && n ? {
		position: t,
		label: n
	} : null;
}
function be(e, t) {
	let n = M(e).filter((e) => !e.disabled);
	return n.length > 0 && n.every((e) => t.includes(e.value));
}
function xe(e, t, n) {
	return M(e).filter((e) => e.disabled ? t.includes(e.value) : n).map((e) => e.value);
}
function Se(e) {
	return e.input.useRichText === !0;
}
function k(e) {
	return e.type === "date" && e.input.displayType === "datePicker" && e.input.collectMode !== "range";
}
function Ce(e) {
	let t = e && typeof e == "object" ? e : {};
	return typeof t.datetime == "string" ? t.datetime : [typeof t.date == "string" ? t.date : "", typeof t.time == "string" ? t.time : ""].filter(Boolean).join(" ");
}
function we(e) {
	return { datetime: e.trim() };
}
function Te(e) {
	return e.type === "date" && e.input.displayType === "datePicker" && e.input.collectMode === "range";
}
function Ee(e, t) {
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
function De(e) {
	let t = (t) => {
		let n = e.querySelector(t);
		return n instanceof HTMLInputElement ? n.value.trim() : "";
	};
	return {
		startDatetime: t("[data-formie-date-range-start-input]"),
		endDatetime: t("[data-formie-date-range-end-input]")
	};
}
function Oe(e) {
	let t = Ce(e).match(/^(\d{4})-(\d{2})-(\d{2})(?: (\d{2}):(\d{2})(?::(\d{2}))?)?$/);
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
function ke(e) {
	return (Array.isArray(e.input.likertRows) ? e.input.likertRows : []).filter((e) => !!e && typeof e == "object").map((e) => ({
		label: String(e.label ?? ""),
		value: String(e.value ?? "")
	}));
}
function Ae(e, t) {
	let n = M(e).map((e) => e.value), r = (Array.isArray(t) ? t.map((e) => String(e)) : []).filter((e) => n.includes(e));
	return [...new Set(r), ...n.filter((e) => !r.includes(e))];
}
function je(e, t, n) {
	if (t === n || t < 0 || n < 0 || t >= e.length || n >= e.length) return e;
	let r = e.slice(), [i] = r.splice(t, 1);
	return r.splice(n, 0, i), r;
}
var Me = "formie:field:phone-country:change";
function Ne(e) {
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
function A(e) {
	return e.type === "phone" && e.input.countryEnabled === !0;
}
function j(e, t) {
	let n = e?.querySelector("input[data-formie-phone-input]"), r = e?.querySelector("input[data-formie-phone-country-input]");
	return {
		number: n instanceof HTMLInputElement ? n.value : t.number,
		country: r instanceof HTMLInputElement ? r.value || null : t.country
	};
}
function M(e) {
	return (Array.isArray(e.input.options) ? e.input.options : []).filter((e) => !!e && typeof e == "object" && !e.optgroup).map((e) => {
		let t = String(e.value ?? "");
		return {
			label: String(e.label ?? "") || t,
			value: t,
			disabled: e.disabled === !0
		};
	});
}
function N(e) {
	return e.input.multiple === !0 || e.client?.valueType?.kind === "relationQuery";
}
function P(e) {
	let t = M(e), n = typeof e.input.placeholder == "string" ? e.input.placeholder : "";
	return e.input.multiple === !0 || !n || t.some((e) => e.value === "") ? t : [{
		label: n,
		value: "",
		disabled: !1
	}, ...t];
}
function F(e) {
	return e.input.useSearchable === !0;
}
function I(e, t) {
	let n = (e) => e.replace(/[&"<>]/g, (e) => `&#${e.charCodeAt(0)};`), r = e.input.multiple === !0, i = e.input.defaultValue, a = (Array.isArray(i) ? i : i == null || i === "" ? [] : [i]).map((e) => String(e)), o = r ? M(e) : P(e);
	return `<select ${Object.entries({
		...t,
		"data-formie-combobox-input": !0,
		multiple: r
	}).filter(([, e]) => e != null && e !== !1).map(([e, t]) => t === !0 ? e : `${e}="${n(String(t))}"`).join(" ")}>${o.map((e) => `<option value="${n(e.value)}"${a.includes(e.value) ? " selected" : ""}${e.disabled ? " disabled" : ""}>${n(e.label)}</option>`).join("")}</select>`;
}
function Pe(e, t) {
	let n = Array.from(t.selectedOptions).map((e) => e.value).filter((e) => e !== "");
	return e.input.multiple === !0 || N(e) ? n : n[0] ?? "";
}
function L(e) {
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
function Fe(e) {
	return Object.fromEntries(L(e).filter((e) => e.type !== "heading").map((e) => e.type === "checkbox" ? [e.handle, !1] : (e.type === "select" || e.type === "dropdown") && e.options.length > 0 ? [e.handle, e.options[0].value] : [e.handle, ""]));
}
function R(e) {
	return re(e) === "repeatable-parent";
}
function z(e) {
	return e.type === "file" || e.input.fieldKind === "file";
}
function Ie(e) {
	let t = oe(e);
	return z(e) || t === "checkboxes" || t === "dropdown" && N(e) || t === "radio" && N(e);
}
function B(e) {
	return e.type === "agree" || e.input.fieldKind === "boolean";
}
function V(e) {
	return e.type === "number";
}
function H(e) {
	return e.type === "email";
}
function U(e) {
	let t = e.input;
	return Array.isArray(t.parts) ? t.parts.filter((e) => !!e && typeof e == "object" && "handle" in e && "type" in e) : [];
}
function W(e) {
	let t = e.input.rowSchema;
	return !t || typeof t != "object" || !Array.isArray(t.rows) ? [] : t.rows;
}
function G(e) {
	return W(e).flatMap((e) => e.fields);
}
function Le(e) {
	let { valueSource: t, cookieName: n, queryParameter: r } = e.input;
	if (t === "cookie" && typeof n == "string" && n && typeof document < "u") {
		let e = document.cookie.split("; ").find((e) => e.startsWith(`${n}=`));
		return e === void 0 ? null : decodeURIComponent(e.slice(n.length + 1));
	}
	return typeof window > "u" ? null : t === "query" && typeof r == "string" && r ? new URLSearchParams(window.location.search).get(r) : t === "currentUrl" ? window.location.href : t === "currentUrlNoQueryString" ? `${window.location.origin}${window.location.pathname}` : t === "referUrl" && document.referrer || null;
}
function K(e) {
	let t = e.input, n = Le(e);
	if (n !== null) return n;
	if (e.type === "checkboxes") return (Array.isArray(t.options) ? t.options : []).filter((e) => e.selected === !0).map((e) => e.value ?? "");
	let r = oe(e);
	if (r === "radio" || r === "dropdown") {
		let n = Array.isArray(t.options) ? t.options : [];
		if (r === "dropdown" && t.multiple === !0) return n.filter((e) => e.selected === !0).map((e) => e.value ?? "");
		if (N(e)) {
			let e = n.filter((e) => e.selected === !0).slice(0, 1).map((e) => String(e.value ?? ""));
			return e.length > 0 ? e : Array.isArray(t.defaultValue) ? t.defaultValue : [];
		}
		let i = n.find((e) => e.selected === !0);
		if (i) return i.value ?? "";
		if (r === "dropdown" && !N(e) && (t.defaultValue == null || t.defaultValue === "")) {
			let t = P(e).find((e) => !e.disabled);
			if (t && t.value !== "" && !P(e).some((e) => e.value === "")) return t.value;
		}
	}
	if (e.type === "agree") return t.defaultValue ?? !1;
	if (E(e)) {
		let n = t.defaultValue && typeof t.defaultValue == "object" ? t.defaultValue : {};
		return {
			...Object.fromEntries(U(e).map((e) => [e.handle, K(e)])),
			...Object.fromEntries(Object.entries(n).filter(([, e]) => e != null))
		};
	}
	if (r === "table") {
		let n = Array.isArray(t.defaultValue) ? t.defaultValue : [], r = Number(t.minRows ?? 0) || 0, i = L(e).filter((e) => (e.type === "select" || e.type === "dropdown") && e.options.length > 0);
		return n.length > 0 ? n.map((t) => {
			let n = {
				...Fe(e),
				...t && typeof t == "object" ? t : {}
			};
			return i.forEach((e) => {
				e.options.some((t) => t.value === String(n[e.handle] ?? "")) || (n[e.handle] = e.options[0].value);
			}), n;
		}) : Array.from({ length: r }, () => Fe(e));
	}
	if (R(e)) {
		let n = Number(t.minRows ?? 0) || 0, r = (Array.isArray(t.defaultValue) ? t.defaultValue : []).filter((e) => !!e && typeof e == "object" && !Array.isArray(e)).map((t) => ({
			...q(e),
			...t
		}));
		for (; r.length < n;) r.push(q(e));
		return r;
	}
	return z(e) || Ie(e) ? [] : (e.type, t.defaultValue ?? "");
}
var Re = [
	"h2",
	"h3",
	"h4",
	"h5",
	"h6"
];
function ze(e) {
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
		level: Re.find((e) => e === t.headingSize) ?? "h2",
		text: e.label ?? ""
	} : null;
}
function Be(e) {
	return e.type === "heading" || e.type === "section" || e.input.labelHidden === !0;
}
function q(e) {
	return Object.fromEntries(G(e).map((e) => [e.handle, K(e)]));
}
function J(e, t) {
	if (e.type === "checkboxes" || z(e) || Ie(e)) return Array.isArray(t) ? t.flatMap((t) => J(e, t)) : [];
	if (R(e)) {
		let n = Array.isArray(t) ? t : [], r = G(e);
		return n.flatMap((e) => {
			if (!e || typeof e != "object") return [];
			let t = e;
			return r.flatMap((e) => J(e, t[e.handle]));
		});
	}
	return E(e) && t && typeof t == "object" ? Object.values(t).flatMap((t) => J(e, t)) : t == null ? [] : typeof t == "boolean" ? t ? ["true"] : ["false"] : Array.isArray(t) ? t.flatMap((t) => J(e, t)) : [String(t)];
}
function Y(e) {
	return typeof Blob < "u" && e instanceof Blob;
}
async function Ve(e) {
	let t = Array.isArray(e) ? e : [];
	return (await Promise.all(t.map(async (e) => {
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
		if (Y(e)) throw Error("Files must be staged before serialization. Use a Formie REST or GraphQL transport.");
		return null;
	}))).filter((e) => e !== null);
}
async function He(e, t) {
	let n = t && typeof t == "object" ? t : {}, r = { ...n };
	return await Promise.all(e.map(async (e) => {
		r[e.handle] = await X(e, n[e.handle]);
	})), r;
}
async function Ue(e, t) {
	let n = G(e);
	return n.length === 0 || !Array.isArray(t) ? [] : Promise.all(t.map(async (e) => He(n, e)));
}
async function X(e, t) {
	return z(e) ? Ve(t) : R(e) ? Ue(e, t) : E(e) ? He(U(e), t) : t;
}
async function We(e, t) {
	let n = await Promise.all(Object.entries(t).map(async ([t, n]) => {
		let r = C(e, t);
		return r ? [r.handle, await X(r, n)] : [t, n];
	}));
	return Object.fromEntries(n);
}
//#endregion
//#region src/client-calculations.ts
function Ge(e, t) {
	let n = new Set(t.moduleRefs || []), r = e.definition.modules.entries.find((e) => n.has(e.key) && e.moduleId === "formie:calculations");
	return r ? r.config : null;
}
var Ke = /* @__PURE__ */ new Set([
	"first",
	"last",
	"index",
	"all",
	"count",
	"rows"
]);
function qe(e) {
	return typeof e == "boolean" ? e ? "1" : "" : String(e);
}
function Je(e) {
	return Array.isArray(e) ? e.filter((e) => e != null && typeof e != "object").map(qe) : e == null || typeof e == "object" ? "" : qe(e);
}
function Ye(e, t) {
	return t.reduce((e, t) => e && typeof e == "object" && !Array.isArray(e) ? e[t] : void 0, e);
}
function Xe(e) {
	return e.flatMap((e) => Array.isArray(e) ? e : e === "" ? [] : [e]);
}
function Ze(e, t) {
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
function Qe(e, t, n) {
	let [r, ...i] = (t.sourceKey || "").split(".").filter(Boolean), a = S(e.definition).find((e) => e.handle === r), o = a?.type === "table" ? L(a) : [], s = i.map((e) => o.find((t) => t.id === e)?.handle ?? e), c = a ? e.values[a.id] : void 0, l = String(t.scope || "").trim().toLowerCase();
	if (n && !l && r === n.handle && s.length > 0) return Je(Ye((Array.isArray(c) ? c : [])[n.index], /^\d+$/.test(s[0]) ? s.slice(1) : s));
	if (Ke.has(l) && s.length > 0) {
		let e = s.length > 1 && /^\d+$/.test(s[0]) ? s.slice(1) : s, n = Array.isArray(c) ? c : [], r = n.map((t) => Je(Ye(t, e)));
		if (l === "count") return String(n.length);
		if (l === "first") return r[0] ?? "";
		if (l === "last") return r[r.length - 1] ?? "";
		if (l === "index") return r[Number.parseInt(String(t.index ?? "0"), 10)] ?? "";
		if (l === "all") return Xe(r);
		let i = Ze(String(t.rows || ""), r.length);
		return i.length === 1 ? r[i[0]] ?? "" : i.length === 0 ? "" : Xe(i.map((e) => r[e]));
	}
	return $e(c, s, t.type?.endsWith("\\Number"));
}
function $e(e, t, n = !1) {
	let r = [e];
	for (let e of t) r = r.flatMap((t) => Array.isArray(t) ? t.map((t) => Ye(t, [e])) : [Ye(t, [e])]);
	let i = r.flatMap((e) => Array.isArray(e) ? e : [e]).map((e) => n && e == null ? "" : e).filter((e) => e != null && typeof e != "object").map(qe);
	return t.length > 0 || Array.isArray(r[0]) ? i : i[0] ?? "";
}
function et(e, t) {
	let [n, ...r] = String(t || "").split(".").filter(Boolean), i = n ? S(e.definition).find((e) => e.handle === n) : void 0;
	return i ? {
		found: !0,
		value: $e(e.values[i.id], r)
	} : {
		found: !1,
		value: ""
	};
}
function tt(e, t) {
	return S(e.definition).flatMap((e) => {
		if (se(e)) return [{
			field: e,
			key: e.id,
			path: [e.id]
		}];
		if (E(e)) return U(e).filter(se).map((t) => ({
			field: t,
			key: `${e.id}.${t.handle}`,
			path: [e.id, t.handle]
		}));
		if (R(e)) {
			let n = Array.isArray(t[e.id]) ? t[e.id] : [], r = G(e).filter(se);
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
function nt(e, t) {
	return t.slice(1).reduce((e, t) => e && typeof e == "object" ? e[t] : void 0, e[t[0]]);
}
function rt(e, t, n) {
	let r = (e, t) => {
		let [i, ...a] = t, o = a.length === 0 ? n : r(e && typeof e == "object" ? e[i] : void 0, a);
		return Array.isArray(e) ? e.map((e, t) => t === i ? o : e) : {
			...e && typeof e == "object" ? e : {},
			[i]: o
		};
	};
	return r(e, t);
}
function it(e, t) {
	let n = Ge(e, t.field), r = n ? g(n) : "";
	if (!n || !r) return null;
	let i = {};
	_(n).forEach(([n, r]) => {
		i[n] = b(r, Qe(e, r, t.row));
	});
	try {
		let e = x(r, v(i, n.formatting), n);
		return typeof e == "number" && !Number.isFinite(e) ? "" : e;
	} catch {
		return "";
	}
}
function at(e) {
	let t = e.values, n = tt(e, t), r = new Set(n.map((e) => e.field.id || e.field.handle)).size + 1;
	for (let i = 0; i < r; i++) {
		let r = t;
		for (let r of n) {
			if (e.fieldStates?.[r.key]?.hidden === !0) continue;
			let n = r.path.length > 1 ? nt(t, r.path.slice(0, -1)) : t;
			if (!n || typeof n != "object") continue;
			let i = it({
				...e,
				values: t
			}, r);
			i !== null && nt(t, r.path) !== i && (t = rt(t, r.path, i));
		}
		if (t === r) break;
		n = tt(e, t);
	}
	return t === e.values ? e : {
		...e,
		values: t
	};
}
//#endregion
//#region src/condition-projections.ts
function ot(e, t, n) {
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
function st(e, t) {
	let n = (Array.isArray(e) ? e : [e]).map((e) => {
		let n = e && typeof e == "object" && "id" in e ? e.id : e;
		return n == null ? "" : t[String(n)] ?? "";
	}).filter((e) => e !== "");
	return n.length > 1 ? n : n[0] ?? null;
}
var ct = {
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
}, Z = (e) => ({
	value: null,
	diagnostics: [{ code: e }]
}), lt = (e) => typeof e == "number" && !Number.isFinite(e) ? null : e == null ? "" : [
	"string",
	"number",
	"boolean"
].includes(typeof e) ? String(e) : null, ut = (e) => e.replace(/^[ \t\r\n\v\f]+|[ \t\r\n\v\f]+$/g, ""), dt = (e) => e == null || typeof e == "string" && ut(e) === "";
function ft(e) {
	if (!["number", "string"].includes(typeof e) || !/^[+-]?(?:[0-9]+(?:\.[0-9]*)?|\.[0-9]+)(?:[eE][+-]?[0-9]+)?$/.test(ut(String(e)))) return null;
	let t = Number(e);
	return Number.isFinite(t) ? t : null;
}
function pt(e, t) {
	if (t === "text") return lt(e);
	if (t === "number") return ft(e);
	if (t === "boolean") {
		if (typeof e == "boolean") return e;
		let t = ut(lt(e) ?? "").toLowerCase();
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
			if (pt(i, "date") === null || pt(a, "time") === null) return null;
			let e = String(n.timezone ?? "UTC");
			if (/^(Z|[+-][0-9]{2}:[0-9]{2})$/.test(e)) return pt(`${i}T${a}${e}`, "datetime");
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
function mt(e) {
	return e && typeof e == "object" ? Object.values(e).flatMap(mt) : [e];
}
function ht(e, t, n, r = "text") {
	if (!ct.operators[e]?.includes(r)) return Z("unsupportedOperator");
	if (e === "empty" || e === "notEmpty") {
		if (t && typeof t == "object" && !Array.isArray(t) && ![
			"collection",
			"date",
			"time",
			"datetime"
		].includes(r)) return Z("invalidValue");
		let n = t == null || typeof t == "object" && !!t && Object.keys(t).length === 0 || typeof t == "string" && ut(t) === "";
		return {
			value: e === "empty" ? n : !n,
			diagnostics: []
		};
	}
	if (r === "collection") {
		if (t != null && typeof t != "object") return Z("invalidValue");
		let r = mt(t ?? []), i = Array.isArray(n) ? n : [n];
		if ([...r, ...i].some((e) => lt(e) === null)) return Z("invalidValue");
		let a = r.some((e) => i.some((t) => lt(e) === lt(t)));
		return {
			value: ["!=", "notContains"].includes(e) ? !a : a,
			diagnostics: []
		};
	}
	if (r === "number" && ["=", "!="].includes(e) && (dt(t) || dt(n))) {
		let i = dt(t) ? n : t;
		return !dt(i) && pt(i, r) === null ? Z("invalidValue") : {
			value: (dt(t) && dt(n)) === (e === "="),
			diagnostics: []
		};
	}
	let i = pt(t, r), a = pt(n, r);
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
function gt(e, t) {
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
function _t(e, t, n = {}) {
	if (e.browserSafe === !1) return Z("serverOnlyReference");
	let r = e.valueType ?? (t.length > 1 ? "collection" : "text");
	return ht(e.condition, r === "collection" ? t : t[0] ?? null, e.value, r);
}
function vt(e, t) {
	let n = gt(e.conditionRule, t.map((e) => typeof e == "boolean" ? {
		value: e,
		diagnostics: []
	} : e)), r = n.value === !0;
	return {
		finalResult: r,
		shouldHide: ["show", "enable"].includes(e.showRule) ? !r : r,
		evaluation: n
	};
}
//#endregion
//#region src/condition-state.ts
var yt = (e) => [
	"show",
	"hide",
	"enable",
	"disable"
].includes(e ?? "") ? e : "show";
function bt(e) {
	let t = [], n = (e, r, i, a, o) => {
		t.push({
			field: e,
			key: i,
			path: a,
			parent: o
		}), R(e) ? (Array.isArray(r) ? r : []).forEach((t, r) => G(e).forEach((e) => n(e, t?.[e.handle], `${i}.${r}.${e.handle}`, [
			...a,
			String(r),
			e.handle
		], i))) : U(e).forEach((e) => n(e, r?.[e.handle], `${i}.${e.handle}`, [...a, e.handle], i));
	};
	return S(e.definition).forEach((t) => n(t, e.values[t.id], t.id, [t.handle])), t;
}
function xt(e, t) {
	let [n, ...r] = t.key.split(".");
	return r.reduce((e, t) => e && typeof e == "object" ? e[t] : null, e.values[n]);
}
function St(e, t, n) {
	let r = t.filter((t) => t.field.id === e.fieldId || t.field.handle === e.fieldId || t.path.filter((e) => !/^\d+$/.test(e)).join(".") === e.source?.handle);
	return r.find((e) => e.parent && e.parent === n?.parent) ?? r.find((e) => !e.parent) ?? (r.length === 1 ? r[0] : void 0);
}
function Ct(e, t, n) {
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
	let r = bt(t);
	return gt(e.mode, e.rules.map((e) => {
		let i = St(e, r, n);
		if (e.browserSafe === !1 || !i) return {
			value: null,
			diagnostics: [{ code: e.browserSafe === !1 ? "serverOnlyReference" : "unresolvedReference" }]
		};
		if (e.source?.transformerId) return {
			value: null,
			diagnostics: [{ code: "serverOnlyReference" }]
		};
		let a = xt(t, i);
		k(i.field) && (a = Oe(a));
		let o = (e.source?.selector ?? "").split(/[.:]/).filter(Boolean), s = { ...e.source?.transformerParams ?? {} }, c = (e, t) => t.reduce((e, t) => e && typeof e == "object" && Object.prototype.hasOwnProperty.call(e, t) ? e[t] : void 0, e);
		if (R(i.field) && (o.length || s.scope)) {
			/^[0-9]+$/.test(o[0] ?? "") && !s.scope && (s.scope = "index", s.index = o.shift());
			let e = (Array.isArray(a) ? a : []).map((e) => c(e, o));
			if (e.some((e) => e === void 0)) return {
				value: null,
				diagnostics: [{ code: "invalidSelector" }]
			};
			let t = n?.path[i.path.length], r = ot(e, s, t != null && /^[0-9]+$/.test(t) ? Number(t) : void 0);
			if (r.diagnostic) return {
				value: null,
				diagnostics: [{ code: r.diagnostic }]
			};
			a = s.scope === "rows" && !Array.isArray(r.value) ? [r.value] : r.value;
		} else if (e.source?.elementValues) a = st(a, e.source.elementValues);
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
		return ht(e.operator, a, e.value, u);
	}));
}
function wt(e) {
	let t = e.definition.pages.find((t) => t.id === e.currentPageId)?.actions.primary.condition;
	if (!t) return !0;
	let n = Ct(t, e);
	return n.value !== null && n.value === (t.effect === "show" || t.effect === "enable");
}
function Tt(e) {
	let t = (e) => Array.isArray(e) ? e.map(t) : e && typeof e == "object" && Object.getPrototypeOf(e) === Object.prototype ? Object.fromEntries(Object.entries(e).map(([e, n]) => [e, t(n)])) : e, n = {
		...e,
		values: t(e.values),
		fieldStates: {},
		pageStates: {}
	}, r = bt(n), i = /* @__PURE__ */ new Set(), a = /* @__PURE__ */ new Set(), o = (e) => {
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
			let t = St(n, r, e);
			t && (o(t), n.source?.selector || r.filter((e) => e.key.startsWith(`${t.key}.`)).forEach(o));
		}
		let s = Ct(e.field.condition, n, e), c = yt(e.field.condition?.effect), l = e.field.condition ? ["show", "enable"].includes(c) ? s.value !== !0 : s.value === !0 : !1, u = Ct(t?.condition, n), d = t?.condition ? ["show", "enable"].includes(yt(t.condition.effect)) ? u.value !== !0 : u.value === !0 : !1, f = e.parent ? n.fieldStates[e.parent]?.hidden === !0 : !1, p = n.fieldStates[e.key]?.hidden === !0 || e.field.meta?.hidden === !0 || f || d || ["show", "hide"].includes(c) && l, m = e.field.meta?.disabled === !0 || (e.parent ? n.fieldStates[e.parent]?.disabled === !0 : !1) || ["enable", "disable"].includes(c) && l;
		if (n.fieldStates[e.key] = {
			hidden: p,
			disabled: m
		}, (p || m) && (e.field.condition || f || d || m)) {
			let [t, ...r] = e.key.split("."), i = n.values;
			if (r.length) {
				let e = i[t];
				for (let t of r.slice(0, -1)) e = e && typeof e == "object" ? e[t] : null;
				e && typeof e == "object" && (e[r[r.length - 1]] = null);
			} else i[t] = R(e.field) ? [] : null;
		}
		i.delete(e.key), a.add(e.key);
	};
	r.forEach(o);
	for (let e of n.definition.pages) {
		let t = Ct(e.condition, n);
		n.pageStates[e.id] = { hidden: e.condition ? ["show", "enable"].includes(yt(e.condition.effect)) ? t.value !== !0 : t.value === !0 : !1 };
	}
	return n.pageStates[n.currentPageId]?.hidden && (n.currentPageId = n.definition.pages.find((e) => !n.pageStates[e.id]?.hidden)?.id ?? n.currentPageId), n;
}
//#endregion
//#region src/request-profile.ts
var Et = /* @__PURE__ */ new Map();
async function Dt(e, t, n = {}) {
	let r = n.profile ?? "same-origin-browser", i = At(e, n, t.headers), a = await fetch(e, {
		...t,
		headers: i,
		credentials: r === "cross-origin-public" ? "omit" : "same-origin"
	}), o = new URL(e, typeof location > "u" ? "http://localhost" : location.href).origin, s = a.headers.get("X-Formie-Session");
	return r === "cross-origin-public" && s && Et.set(o, s), a;
}
var Ot = () => {};
async function kt(e = {}) {
	let t = Symbol.for("verbb.formie.uploadSession"), n = globalThis, r = n[t] ??= {
		started: !1,
		tail: Promise.resolve()
	};
	if ((e.profile ?? "same-origin-browser") !== "same-origin-browser" || r.started) return Ot;
	let i = Ot, a = r.tail;
	if (r.tail = new Promise((e) => {
		i = e;
	}), await a, r.started) return i(), Ot;
	let o = !1;
	return (e) => {
		o || (o = !0, r.started ||= e, i());
	};
}
function At(e, t = {}, n) {
	let r = t.profile ?? "same-origin-browser";
	if (!["same-origin-browser", "cross-origin-public"].includes(r)) throw Error("Client-rendered forms require a public browser profile. Use administrative API mutations for trusted administration.");
	let i = new Headers(n);
	i.set("X-Formie-Profile", r);
	let a = new URL(e, typeof location > "u" ? "http://localhost" : location.href).origin;
	if (r === "cross-origin-public") {
		let e = t.publicSession ?? Et.get(a);
		e && i.set("X-Formie-Session", e);
	}
	return i;
}
//#endregion
//#region src/address-state.ts
var jt = /* @__PURE__ */ new Map(), Mt = /* @__PURE__ */ new Map();
function Nt(e) {
	return e.type === "address-state" && e.input.inputMode === "dropdownWhenAvailable" && typeof e.input.subdivisionsUrl == "string";
}
function Pt(e, t) {
	return [
		e.input.subdivisionsUrl,
		t,
		e.input.optionLabel,
		e.input.optionValue
	].join("|");
}
function Ft(e, t) {
	return jt.get(Pt(e, t));
}
function It(e, t, n = {}) {
	let r = Pt(e, t);
	if (jt.has(r)) return Promise.resolve(jt.get(r) ?? null);
	let i = Mt.get(r);
	if (!i) {
		let a = new URL(String(e.input.subdivisionsUrl), typeof location > "u" ? "http://localhost" : location.href);
		a.searchParams.set("country", t), a.searchParams.set("optionLabel", e.input.optionLabel === "short" ? "short" : "name"), a.searchParams.set("optionValue", e.input.optionValue === "short" ? "short" : "name"), i = Dt(a.toString(), { headers: { Accept: "application/json" } }, n).then(async (e) => {
			if (!e.ok) return null;
			let t = await e.json(), n = Array.isArray(t.subdivisions) ? t.subdivisions : [];
			return {
				label: typeof t.administrativeAreaLabel == "string" && t.administrativeAreaLabel ? t.administrativeAreaLabel : "",
				used: t.administrativeAreaUsed !== !1,
				options: n.filter((e) => !!e && typeof e.value == "string")
			};
		}).catch(() => null).then((e) => (jt.set(r, e), Mt.delete(r), e)), Mt.set(r, i);
	}
	return i;
}
function Lt(e, t) {
	let n = e.trim().toLowerCase();
	return n ? t.find((e) => [
		e.value,
		e.name,
		e.short,
		e.label
	].some((e) => (e ?? "").toLowerCase() === n))?.value ?? null : null;
}
function Rt(e, t, n) {
	let r = typeof n == "string" ? n : "";
	if (!Nt(e)) return {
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
	let o = Ft(e, a);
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
	let l = Lt(r, c) ?? "", u = typeof e.input.placeholder == "string" && e.input.placeholder ? e.input.placeholder : "";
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
//#endregion
//#region src/text.ts
var zt = (() => {
	if (typeof Intl > "u") return null;
	let e = Intl.Segmenter;
	if (!e) return null;
	try {
		return new e(void 0, { granularity: "grapheme" });
	} catch {
		return null;
	}
})(), Bt = /[^\s\u0085]+/gu, Vt = (() => {
	try {
		return /* @__PURE__ */ RegExp("(?:\\p{Regional_Indicator}{2}|\\p{Extended_Pictographic}[\\p{Emoji_Modifier}\\p{M}\\u{E0020}-\\u{E007F}]*(?:\\u{200D}\\p{Extended_Pictographic}[\\p{Emoji_Modifier}\\p{M}\\u{E0020}-\\u{E007F}]*)*|[\\s\\S])\\p{M}*", "gu");
	} catch {
		return null;
	}
})();
function Ht(e) {
	return typeof DOMParser < "u" ? new DOMParser().parseFromString(e, "text/html").body.textContent || "" : e.replace(/<[^>]*>/g, "");
}
function Ut(e) {
	return Ht(e);
}
function Wt(e) {
	return Ut(e).replace(/[\s\u0085]+/g, " ").trim();
}
function Gt(e) {
	return zt ? Array.from(zt.segment(e)).length : Vt ? e.match(Vt)?.length || 0 : Array.from(e).length;
}
function Kt(e) {
	return e.match(Bt)?.length || 0;
}
function qt(e) {
	let t = Ut(e), n = Wt(e);
	return {
		graphemeCount: Gt(t),
		wordCount: Kt(n)
	};
}
//#endregion
//#region src/validation.ts
var Jt = /* @__PURE__ */ new Map();
function Yt(e, t) {
	return Jt.set(e, t), () => {
		Jt.get(e) === t && Jt.delete(e);
	};
}
function Xt(e) {
	return e == null || e === !1 || typeof e == "string" && e.trim() === "" || Array.isArray(e) && e.length === 0;
}
function Zt(e, t, n = {}) {
	let r = n.empty ?? Xt(e), i = n.label ?? "This field", a = (e, n) => t.messages?.[e] ?? t.message ?? n;
	if (t.type === "required") return r ? a("required", `${i} cannot be blank.`) : null;
	if (r) return null;
	if (t.type === "email") return typeof e == "string" && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(e) ? null : a("email", `${i} is not a valid email address.`);
	if (t.type === "number") {
		let n = ft(e);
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
		let n = qt(String(e)), r = (e) => e === "words" ? n.wordCount : n.graphemeCount, o = (e) => e === "words" ? "Words" : "Characters";
		return typeof t.min == "number" && t.min > 0 && r(t.minType) < t.min ? a(`min${o(t.minType)}`, `${i} must be no less than ${t.min} ${o(t.minType).toLowerCase()}.`) : typeof t.max == "number" && t.max > 0 && r(t.maxType) > t.max ? a(`max${o(t.maxType)}`, `${i} must be no greater than ${t.max} ${o(t.maxType).toLowerCase()}.`) : null;
	}
	if (t.type === "minmaxOptions" && Array.isArray(e)) {
		if (t.min != null && e.length < t.min) return a("minOptions", `Please select at least ${t.min} options.`);
		if (t.max != null && e.length > t.max) return a("maxOptions", `Please select no more than ${t.max} options.`);
	}
	return Jt.get(t.type)?.(e, t, n) ?? null;
}
//#endregion
//#region src/browser-modules.ts
var Qt = 2;
function $t(e) {
	let t = e;
	if (!t || t.contractVersion !== 2 || ![
		"server-rendered",
		"client-rendered",
		"cp-edit"
	].includes(t.surface) || !Array.isArray(t.entries)) throw Error("Unsupported browser module contractVersion. Update Formie and its browser packages together.");
	let n = /* @__PURE__ */ new Set();
	for (let e of t.entries) {
		if (!e || typeof e.key != "string" || !e.key || n.has(e.key) || typeof e.moduleId != "string" || !/^[a-z][a-z0-9.-]*:[a-z][a-z0-9.-]*$/.test(e.moduleId) || "src" in e || !Array.isArray(e.targets) || e.targets.length === 0 || typeof e.required != "boolean" || !e.config || typeof e.config != "object" || Array.isArray(e.config) || ![
			"field",
			"captcha",
			"payment",
			"address",
			"core"
		].includes(e.kind)) throw Error("Invalid browser module entry. Check the registered module ID, occurrence key, kind and targets.");
		for (let t of e.targets) {
			let e = t && typeof t == "object" ? Object.keys(t).length : 0;
			if (!(t && (t.type === "form" && e === 1 || t.type === "field" && e === 2 && typeof t.uid == "string" && t.uid !== "" || t.type === "page" && e === 2 && typeof t.id == "string" && t.id !== "" || t.type === "action" && e === 2 && typeof t.action == "string" && t.action !== "" || t.type === "selector" && e === 2 && typeof t.selector == "string" && t.selector !== ""))) throw Error("Invalid browser module target. Fields require a form-field instance UID.");
		}
		n.add(e.key);
	}
}
//#endregion
//#region src/contract.ts
var en = 1;
function tn(e) {
	let t = e;
	if (!t || t.contractVersion !== 1) throw Error("Unsupported client-rendered contractVersion. Update Formie and the client-rendered packages together.");
	if (!t.definition || !Array.isArray(t.definition.pages) || !t.session) throw Error("Invalid client-rendered bootstrap: definition, pages and session are required.");
	$t(t.definition.modules);
}
//#endregion
//#region src/date-parts-validation.ts
function Q(e) {
	return e == null ? "" : String(e).trim();
}
function nn(e) {
	return U(e).filter((e) => e.meta?.hidden !== !0).map((e) => e.handle).filter((e) => [
		"year",
		"month",
		"day"
	].includes(e));
}
function rn(e, t) {
	let n = nn(t);
	return n.length !== 0 && n.every((t) => Q(e[t]) !== "");
}
function an(e, t, n) {
	if (!Number.isInteger(e) || !Number.isInteger(t) || !Number.isInteger(n)) return !1;
	let r = new Date(e, t - 1, n);
	return r.getFullYear() === e && r.getMonth() === t - 1 && r.getDate() === n;
}
function on(e) {
	let t = Number.parseInt(Q(e.year), 10), n = Number.parseInt(Q(e.month), 10), r = Number.parseInt(Q(e.day), 10), i = Q(e.hour) === "" ? 0 : Number.parseInt(Q(e.hour), 10), a = Q(e.minute) === "" ? 0 : Number.parseInt(Q(e.minute), 10), o = Q(e.second) === "" ? 0 : Number.parseInt(Q(e.second), 10);
	return new Date(t, n - 1, r, i, a, o);
}
function sn(e, t, n, r) {
	let i = e.validation.find((e) => e.type === "dateParts");
	if (!i || e.input.dateEnabled === !1) return;
	let a = t && typeof t == "object" ? t : {};
	if (!rn(a, e)) return;
	if (!an(Number.parseInt(Q(a.year), 10), Number.parseInt(Q(a.month), 10), Number.parseInt(Q(a.day), 10))) {
		let e = `${n}.day`;
		r[e] || (r[e] = ["Day is invalid."]);
		return;
	}
	let o = on(a);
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
}
//#endregion
//#region src/events.ts
var cn = class {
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
//#endregion
//#region src/form-instance.ts
function ln(e) {
	return Array.isArray(e) ? e.map((e) => ln(e)) : !e || typeof e != "object" || typeof File < "u" && e instanceof File || typeof Blob < "u" && e instanceof Blob ? e : Object.fromEntries(Object.entries(e).map(([e, t]) => [e, ln(t)]));
}
function un(e) {
	return {
		...e,
		session: {
			...e.session,
			tokens: { ...e.session.tokens },
			continuation: e.session.continuation ? { ...e.session.continuation } : null
		},
		values: ln(e.values),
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
function dn(e) {
	return Object.fromEntries(S(e.definition).map((e) => [e.id, K(e)]));
}
function fn(e) {
	return Object.fromEntries(S(e).map((e) => [e.id, {
		hidden: e.meta?.hidden === !0,
		disabled: e.meta?.disabled === !0
	}]));
}
function pn(e) {
	return Object.fromEntries(e.pages.map((e) => [e.id, { hidden: !1 }]));
}
function mn(e, t) {
	let n = e.definition.pages.find((e) => e.id === t);
	if (!n) return [];
	let r = [];
	return n.rows.forEach((e) => {
		e.fields.forEach((e) => {
			r.push(e.id);
		});
	}), r;
}
function $(e) {
	return at(Tt(at(e)));
}
function hn(e, t) {
	if (e.type === "checkboxes") return !Array.isArray(t) || t.length === 0;
	if (B(e)) return t !== !0;
	if (e.type === "survey" && ke(e).length > 0) {
		let n = t && typeof t == "object" ? t : {};
		return ke(e).some((e) => n[e.value] == null || n[e.value] === "");
	}
	if (e.type === "phone") return Ne(t).number.trim() === "";
	if (z(e) || R(e) || Ie(e)) return !Array.isArray(t) || t.length === 0;
	if (k(e)) {
		let e = t && typeof t == "object" ? t.datetime : null;
		return typeof e != "string" || e.trim() === "";
	}
	if (Te(e)) {
		let e = t && typeof t == "object" ? t : {};
		return [e.startDatetime, e.endDatetime].some((e) => typeof e != "string" || e.trim() === "");
	}
	return E(e) && t && typeof t == "object" ? Object.values(t).every((e) => e == null || e === !1 || Array.isArray(e) && e.length === 0 || typeof e == "string" && e.trim() === "") : t == null || typeof t == "string" && t.trim() === "";
}
function gn(e) {
	return e.label?.trim() || e.handle;
}
function _n(e, t, n, r, i) {
	if (n.fieldStates[r]?.hidden || n.fieldStates[r]?.disabled) return;
	let a = e.validation.slice();
	e.required && !a.some((e) => e.type === "required") && a.unshift({ type: "required" });
	for (let o of a) {
		let a = (o.fieldId ? C(n.definition, o.fieldId) : void 0) || (o.fieldHandle ? w(n.definition, o.fieldHandle) : void 0), s = Zt(t, o, {
			label: gn(e),
			empty: hn(e, t),
			comparison: a ? n.values[a.id] : void 0,
			comparisonLabel: a ? gn(a) : void 0
		});
		if (s) {
			i[r] = [s];
			return;
		}
	}
	if (!(k(e) || Te(e))) {
		if (E(e)) {
			let a = U(e), o = t && typeof t == "object" ? t : {};
			a.forEach((e) => {
				e.meta?.hidden !== !0 && (Rt(e, o.country, o[e.handle]).hidden || _n(e, o[e.handle], n, `${r}.${e.handle}`, i));
			}), sn(e, o, r, i);
		} else if (R(e)) {
			let a = Array.isArray(t) ? t : [], o = G(e);
			a.forEach((e, t) => {
				let a = e && typeof e == "object" ? e : {};
				o.forEach((e) => {
					_n(e, a[e.handle], n, `${r}.${t}.${e.handle}`, i);
				});
			});
		}
	}
}
function vn(e) {
	let t = {
		form: [],
		fields: {}
	};
	return mn(e, e.currentPageId).forEach((n) => {
		let r = C(e.definition, n);
		r && e.fieldStates[n]?.hidden !== !0 && e.fieldStates[n]?.disabled !== !0 && _n(r, e.values[n], e, n, t.fields);
	}), Object.keys(t.fields).length > 0 && (t.form = [e.definition.settings.validation.formErrorMessage || "Please correct the highlighted fields."]), t;
}
function yn({ envelope: e, transport: t }) {
	tn(e);
	let n = new cn(), r = /* @__PURE__ */ new Set(), i = dn(e), a = 0, o = e.session, s = {
		status: "ready",
		definition: e.definition,
		session: e.session,
		values: i,
		errors: {
			form: [],
			fields: {}
		},
		fieldStates: fn(e.definition),
		pageStates: pn(e.definition),
		currentPageId: e.session.currentPageId || e.definition.settings.initialPageId,
		lastSubmitResult: null
	};
	s = $(s);
	let c = () => {
		if (s.status === "destroyed") return;
		let e = un(s);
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
			return un(s);
		},
		subscribe(e) {
			return r.add(e), e(un(s)), () => {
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
				let e = vn(s);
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
				values: ln(i),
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
//#endregion
//#region src/event-names.ts
var bn = [
	"formie:client:ready",
	"formie:submit:result",
	"formie:page:navigate",
	"formie:page:navigate:error",
	"formie:session:refreshed",
	"formie:session:refresh:error",
	"formie:state:reset"
], xn = /* @__PURE__ */ new WeakMap();
function Sn(e) {
	return [...Object.values(e?.errors ?? {}).flat(), e?.message].find((e) => typeof e == "string" && e.trim() !== "");
}
async function Cn(e, t, n, r) {
	let i = async (n, a) => {
		if (typeof Blob < "u" && n instanceof Blob) {
			let i = JSON.stringify([
				e.id,
				t.tokens.render,
				t.continuation?.draftContextToken,
				a
			]), o = xn.get(n) ?? /* @__PURE__ */ new Map();
			if (xn.set(n, o), o.has(i)) return o.get(i);
			let s = (async () => {
				let i = new FormData();
				i.set("file", n, n instanceof File ? n.name : "upload"), i.set("handle", e.handle), e.siteId && i.set("siteId", String(e.siteId)), i.set("fieldHandle", a.replace(/\.\d+$/, "")), i.set("renderId", t.tokens.render ?? ""), i.set("draftContext", String(t.continuation?.draftContext ?? "")), i.set("draftContextToken", String(t.continuation?.draftContextToken ?? "")), i.set("uploadCreateToken", t.tokens.uploadCreate ?? ""), t.continuation?.submissionId && i.set("submissionId", String(t.continuation.submissionId)), t.tokens.csrf && i.set(t.tokens.csrf.name, t.tokens.csrf.value);
				let o = e.submission.uploadEndpoint;
				if (!o) throw Error("The form bootstrap does not provide a staged upload endpoint.");
				let s = await kt(r), c = !1;
				try {
					let e = await Dt(o, {
						method: "POST",
						headers: { Accept: "application/json" },
						body: i
					}, r), t = await e.json().catch(() => null);
					if (!e.ok || !t?.success || !t.uploadUid || !t.attachToken) throw Error(Sn(t) ?? "The file could not be staged. Please select it again.");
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
	}, a = S(e);
	return Object.fromEntries(await Promise.all(Object.entries(n).map(async ([e, t]) => [e, await i(t, a.find((t) => t.id === e)?.handle ?? e)])));
}
//#endregion
//#region src/grants.ts
function wn(e) {
	if (!e || typeof window > "u") return;
	let t = new URL(window.location.href), n = !1;
	for (let r of [
		"grantToken",
		"resumeToken",
		"submissionEditToken"
	]) t.searchParams.get(r) === e && (t.searchParams.delete(r), n = !0);
	n && window.history.replaceState(window.history.state, "", t);
}
//#endregion
//#region src/rest.ts
function Tn(e, t) {
	if (t.startsWith("http://") || t.startsWith("https://")) return t;
	let n = t.startsWith("/") ? t : `/${t}`;
	if (e.startsWith("http://") || e.startsWith("https://")) {
		let t = new URL(e);
		return t.pathname = `${t.pathname.replace(/\/+$/, "")}${n}`, t.search = "", t.hash = "", t.toString();
	}
	let r = e.trim();
	return !r || r === "/" ? n : `${r.replace(/\/+$/, "")}${n}`;
}
async function En(e, t, n) {
	let r = await Dt(e, t, n), i = await r.json();
	if (!r.ok && !(typeof i.outcome == "string" && [
		403,
		409,
		422,
		429
	].includes(r.status))) throw Error(`Request failed with status ${r.status}.`);
	return i;
}
function Dn(e, t) {
	let n = t?.tokens?.csrf;
	n?.name && n.value && (e[n.name] = n.value);
}
async function On(e) {
	let t = Tn(e.endpoint, "/actions/formie/client/forms/load"), n = JSON.stringify({
		handle: e.formHandle,
		siteId: e.siteId,
		grantToken: e.grantToken,
		grantPurpose: e.grantPurpose,
		draftContext: e.draftContext,
		query: e.query
	}), r = await En(t, {
		method: "POST",
		credentials: e.credentials ?? "same-origin",
		headers: { "Content-Type": "application/json" },
		body: n
	}, e);
	return tn(r), wn(e.grantToken), r;
}
function kn(e) {
	return {
		browserRequestOptions: {
			profile: e.profile ?? "same-origin-browser",
			publicSession: e.publicSession
		},
		async submit({ definition: t, session: n, values: r, action: i, browserData: a }) {
			let o = Tn(e.endpoint, "/actions/formie/client/submissions/submit"), s = await We(t, await Cn(t, n, r, e)), c = {
				handle: e.formHandle,
				siteId: e.siteId,
				action: i,
				browserData: a,
				session: n,
				values: s
			};
			return Dn(c, n), En(o, {
				method: "POST",
				credentials: e.credentials ?? "same-origin",
				headers: { "Content-Type": "application/json" },
				body: JSON.stringify(c)
			}, e);
		},
		async refreshSession({ session: t }) {
			let n = Tn(e.endpoint, "/actions/formie/client/sessions/refresh"), r = {
				handle: e.formHandle,
				siteId: e.siteId,
				session: t
			};
			return Dn(r, t), En(n, {
				method: "POST",
				credentials: e.credentials ?? "same-origin",
				headers: { "Content-Type": "application/json" },
				body: JSON.stringify(r)
			}, e);
		},
		async setPage({ definition: t, session: n, values: r, currentPageId: i, targetPageId: a }) {
			let o = Tn(e.endpoint, "/actions/formie/client/forms/page"), s = await We(t, await Cn(t, n, r, e)), c = {
				handle: e.formHandle,
				siteId: e.siteId,
				currentPageId: i,
				targetPageId: a,
				session: n,
				values: s
			};
			return Dn(c, n), En(o, {
				method: "POST",
				credentials: e.credentials ?? "same-origin",
				headers: { "Content-Type": "application/json" },
				body: JSON.stringify(c)
			}, e);
		}
	};
}
//#endregion
//#region src/graphql.ts
var An = "\n    id\n    version\n    currentPageId\n    tokens\n    continuation\n", jn = `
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
        ${An}
    }
    quizResult
    completion
    redirect
`;
function Mn(e) {
	if (e.startsWith("http://") || e.startsWith("https://")) return e;
	let t = e.trim();
	return !t || t === "/" ? "/api" : t;
}
async function Nn(e, t, n) {
	let r = await Dt(Mn(e.endpoint), {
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
async function Pn(e) {
	let t = await Nn(e, `
            query ClientForm($handle: String!, $siteId: Int, $grantToken: String, $grantPurpose: String, $draftContext: String, $query: Json) {
                formieClientForm(handle: $handle, siteId: $siteId, grantToken: $grantToken, grantPurpose: $grantPurpose, draftContext: $draftContext, query: $query) {
                    contractVersion
                    definition
                    session {
                        ${An}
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
	return tn(t.formieClientForm), wn(e.grantToken), t.formieClientForm;
}
function Fn(e) {
	return {
		browserRequestOptions: {
			profile: e.profile ?? "same-origin-browser",
			publicSession: e.publicSession
		},
		async submit({ definition: t, session: n, values: r, action: i, browserData: a }) {
			let o = await We(t, await Cn(t, n, r, e)), s = await Nn(e, `
                    mutation SubmitFormieClientForm(
                        $input: FormieClientSubmitInput!
                    ) {
                        submitFormieClientForm(input: $input) {
                            ${jn}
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
			let n = await Nn(e, `
                    mutation RefreshFormieClientSession(
                        $input: FormieClientSessionRefreshInput!
                    ) {
                        refreshFormieClientSession(input: $input) {
                            ${An}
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
			let o = await We(t, await Cn(t, n, r, e)), s = await Nn(e, `
                    mutation SetFormieClientPage(
                        $input: FormieClientSetPageInput!
                    ) {
                        setFormieClientPage(input: $input) {
                            success outcome httpStatus errors messages currentPageId nextPageId version session { ${An} }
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
//#endregion
//#region src/reorder.ts
function In(e, t, n) {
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
//#endregion
//#region src/accessibility.ts
function Ln(e) {
	return e.settings.validation.errorAriaLive || "polite";
}
function Rn(e, t) {
	return `${Hn(e, t)}-errors`;
}
function zn(e, t) {
	let n = Hn(e, t);
	return {
		input: `${n}-input`,
		label: `${n}-label`,
		instructions: `${n}-instructions`,
		errors: `${n}-errors`
	};
}
function Bn(e, t) {
	return ze(e) || t === "signature" || t === "section" || e.type === "payment" || e.type === "summary" || _e(e) !== null ? "none" : k(e) || Te(e) ? "control" : [
		"radio",
		"checkboxes",
		"agree",
		"table",
		"survey-likert",
		"survey-rank",
		"survey-rating"
	].includes(t) || E(e) || R(e) ? "group" : "control";
}
function Vn(...e) {
	let t = e.filter((e) => typeof e == "string" && e !== "");
	return t.length > 0 ? t.join(" ") : void 0;
}
function Hn(e, t) {
	return `formie-${e.tokens.render || e.id}-${t}`;
}
var Un = {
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
function Wn(e, t) {
	return e?.settings?.strings?.[t] || Un[t];
}
function Gn(e) {
	let t = e.input.labelPosition;
	return {
		label: t === "below" || t === "left" || t === "right" || t === "hidden" ? t : "above",
		instructions: e.input.instructionsPosition === "below" ? "below" : "above",
		errors: e.input.errorMessagePosition === "above" ? "above" : "below"
	};
}
function Kn(e) {
	return e.input.labelPosition === "hidden";
}
var qn = {
	position: "absolute",
	width: "1px",
	height: "1px",
	padding: "0",
	margin: "-1px",
	overflow: "hidden",
	clip: "rect(0, 0, 0, 0)",
	whiteSpace: "nowrap",
	border: "0"
}, Jn = "position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0";
function Yn(e, t) {
	if (!e) return;
	let n = e.querySelector("[aria-invalid=\"true\"]"), r = e.querySelector("[data-formie-form-message]"), i = e.querySelector("[data-page-id]"), a = t != null && i?.getAttribute("data-page-id") !== t;
	(n || r || (a && i ? i.hasAttribute("tabindex") ? i : i.querySelector("input:not([type=\"hidden\"]):not([disabled]), select:not([disabled]), textarea:not([disabled]), button:not([disabled])") : null))?.focus();
}
function Xn(e, t) {
	let n = e.settings.progress, r = e.pages.length;
	if (!n?.display || r < 2) return null;
	let i = Math.max(0, e.pages.findIndex((e) => e.id === t)), a = n.calculation === "page-position" ? i + 1 : i;
	return {
		percent: Math.round(a / r * 100),
		position: n.position === "start" ? "start" : "end",
		valuePosition: n.valuePosition || "inside-center"
	};
}
function Zn(e) {
	return e.settings.displayCurrentPageTitle === !0;
}
//#endregion
//#region src/text-limit.ts
function Qn(e) {
	let t = e.input.textLimit;
	if (!t || typeof t != "object") return null;
	let n = t, r = (e) => typeof e == "number" && e > 0 ? e : null;
	return {
		min: r(n.min),
		minType: n.minType === "words" ? "words" : "characters",
		max: r(n.max),
		maxType: n.maxType === "words" ? "words" : "characters"
	};
}
function $n(e, t, n) {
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
function er(e, t, n) {
	let r = Qn(e);
	if (!r?.max) return null;
	let i = typeof t == "string" ? t : "", a = r.maxType === "words", o = qt(i), s = r.max - (a ? o.wordCount : o.graphemeCount), c = (a ? i.trim() === "" : i === "") ? "Allowed" : s < 0 ? "Over" : "Left", l = c === "Allowed" ? r.max : Math.abs(s), u = `textLimit${a ? "Words" : "Characters"}${c}`, d = n?.locale ?? void 0;
	return {
		count: l,
		text: $n(Wn(n, u), l, d),
		over: c === "Over"
	};
}
//#endregion
//#region src/references.ts
var tr = { username: "user:name" };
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
		tr[`${e}.${t}`] = `${e}:${t}`;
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
		tr[e + t] = `${e}:${t[0].toLowerCase()}${t.slice(1)}`;
	});
}), Object.entries({
	dateUs: "m/d/Y",
	dateInt: "d/m/Y",
	time12: "h:i a",
	time24: "H:i"
}).forEach(([e, t]) => {
	tr[e] = `timestamp;transform=format;preset=custom;pattern=${encodeURIComponent(t)}`;
});
function nr(e) {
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
	i = (Object.prototype.hasOwnProperty.call(tr, c) ? tr[c] : c) + (s < 0 ? "" : i.slice(s));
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
function rr(e) {
	if (!e.isValid || e.version !== 1) throw Error("Cannot serialize an invalid reference expression.");
	let t = (e) => encodeURIComponent(e).replace(/[!'()*]/g, (e) => `%${e.charCodeAt(0).toString(16).toUpperCase()}`), n = (e) => t(e).replace(/%2F/g, "/"), r = e.target;
	e.identifier && (r += `:${n(e.identifier)}`), e.selector && (r += `:${n(e.selector).replace(/%3A/g, ":")}`), e.transformerId && (r += `;transform=${t(e.transformerId)}`);
	for (let [n, i] of Object.entries(e.transformerParams)) r += `;${n}=${t(i)}`;
	return e.default && (r += `|${t(e.default)}`), `{${r}}`;
}
function ir(e, t) {
	let n = nr(e);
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
//#endregion
export { Qt as BROWSER_MODULE_CONTRACT_VERSION, en as CLIENT_FORM_CONTRACT_VERSION, bn as CLIENT_FORM_EVENT_NAMES, Me as PHONE_COUNTRY_CHANGE_EVENT, Jn as VISUALLY_HIDDEN_CSS, qn as VISUALLY_HIDDEN_STYLE, de as addressAutocompleteMarkup, le as addressPartMarker, Rt as addressStatePart, S as allFields, be as allOptionsSelected, $t as assertBrowserModuleManifest, tn as assertClientFormBootstrap, In as attachPointerReorder, Dt as browserRequest, At as browserRequestHeaders, Xt as browserValueEmpty, Tn as buildActionUrl, Ft as cachedAddressSubdivisions, ye as checkboxToggle, wt as clientActionAllowed, v as coerceCalculationVariables, gt as combineConditions, U as compositePartDefinitions, ft as conditionNumber, Gt as countGraphemes, yn as createClientFormInstance, Fn as createGraphqlClientTransport, q as createRepeaterRowValue, kn as createRestClientTransport, Fe as createTableRowValue, _e as customFieldMarkup, Ce as datePickerInputValue, Oe as datePickerParts, we as datePickerValue, Ee as dateRangePickerMarkup, De as dateRangePickerValue, K as defaultValueForField, at as deriveCalculationValues, ze as displayFieldContent, P as dropdownOptions, x as evaluateCalculationExpression, Ct as evaluateClientCondition, ht as evaluateCondition, _t as evaluateConditionDefinition, ce as fieldContentPath, M as fieldOptions, Qn as fieldTextLimit, J as fieldValueAsStrings, ne as fieldValueContract, re as fieldValueStructure, vt as finalizeConditionEvaluation, w as findFieldByHandle, C as findFieldById, Yn as focusClientFormResult, y as formatCalculationValue, $n as formatPluralMessage, g as getCalculationFormula, _ as getCalculationVariableEntries, Ln as getClientErrorAriaLive, Rn as getClientFieldErrorId, zn as getClientFieldIds, Bn as getClientFieldLabelTarget, Gn as getClientFieldLayout, Xn as getClientPageProgress, Wn as getClientString, qt as getTextLimitMetrics, Kt as getWordCount, ue as isAddressAutocompletePart, pe as isAddressField, N as isArrayValuedField, B as isBooleanField, se as isCalculationField, E as isCompositeField, k as isDatePickerField, Te as isDateRangePickerField, Nt as isDynamicAddressStatePart, H as isEmailField, Be as isFieldLabelHidden, Kn as isFieldLabelVisuallyHidden, z as isFileField, te as isKnownClientFieldType, Ie as isMultiValueField, V as isNumericField, A as isPhoneCountryEnabled, R as isRepeatableField, Se as isRichTextField, F as isSearchableDropdown, Vn as joinIdReferences, It as loadAddressSubdivisions, On as loadClientFormBootstrap, Pn as loadGraphqlClientFormBootstrap, je as moveListItem, Wt as normalizeText, nr as parseReference, Ze as parseRowsExpression, ge as paymentFieldMarkup, Ne as phoneFieldValue, st as projectElementConditionValues, fe as readAddressParts, b as readCalculationVariableValue, ve as readCustomFieldControls, et as readFieldValueByKey, j as readPhoneFieldControls, he as readUploadManagerEntries, Yt as registerBrowserValidationRule, G as repeaterFieldDefinitions, W as repeaterRowDefinitions, oe as resolveClientRendererType, ir as resolveReference, I as searchableDropdownMarkup, Pe as searchableDropdownValue, ot as selectConditionRows, T as serializeFieldValues, rr as serializeReference, We as serializeTransportFieldValues, Zn as showsClientPageTitle, D as summaryFieldMarkup, ke as surveyLikertRows, Ae as surveyRankOrder, L as tableColumns, er as textLimitCounter, xe as toggleAllOptions, me as uploadManagerMarkup, Zt as validateBrowserValue, kt as waitForUploadSession };
