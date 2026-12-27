// ../formie-core/dist/index.js
var e = Object.create, t = Object.defineProperty, n = Object.getOwnPropertyDescriptor, r = Object.getOwnPropertyNames, i = Object.getPrototypeOf, a = Object.prototype.hasOwnProperty, o = (e, i, o, s) => {
	if (i && typeof i == "object" || typeof i == "function") for (let c of r(i)) !a.call(e, c) && c !== o && (s = n(i, c), t(e, c, {
		get: s && s.get && !s.configurable ? s.get : () => i[c],
		enumerable: !s || s.enumerable
	}));
	return e;
}, s = /* @__PURE__ */ ((n, r, a) => (a = n == null ? {} : e(i(n)), o(t(a, "default", {
	value: n,
	enumerable: !0
}), n)))((/* @__PURE__ */ ((e, t) => () => (t || (e((t = { exports: {} }).exports, t, t.exports), e = null), t.exports))(((e, t, n) => {
	var r;
	(function(n, i) {
		typeof e == "object" && t !== void 0 ? i(e) : typeof r == "function" && r.amd ? r(["exports"], i) : i((n = typeof globalThis < "u" ? globalThis : n || self).ExpressionLanguage = {});
	})(n, function(e) {
		var t;
		function M(e, t, n) {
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
		let an = function(e, t) {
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
						let r = an(this.subject, e);
						r < t && (n = e, t = r);
					}
					n !== null && t < 3 && (e += ` Did you mean "${n}"?`);
				}
				return e;
			}
		}
		class a {
			constructor(e, t) {
				M(this, "next", () => {
					if (this.position += 1, this.tokens[this.position] === void 0) throw new i("Unexpected end of expression", this.last.cursor, this.expression);
				}), M(this, "expect", (e, t, n) => {
					let r = this.current;
					if (!r.test(e, t)) {
						let a = "";
						n && (a = n + ". ");
						let o = "";
						throw t && (o = ` with value "${t}"`), a += `Unexpected token "${r.type}" of value "${r.value}" ("${e}" expected${o})`, new i(a, r.cursor, this.expression);
					}
					this.next();
				}), M(this, "isEOF", () => o.EOF_TYPE === this.current.type), M(this, "isEqualTo", (e) => {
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
				}), M(this, "diff", (e) => {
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
			constructor(e, t, n) {
				M(this, "test", (e, t = null) => this.type === e && (t === null || this.value === t)), M(this, "isEqualTo", (e) => e != null && e instanceof o && e.value == this.value && e.type === this.type && e.cursor === this.cursor), M(this, "diff", (e) => {
					let t = [];
					return this.isEqualTo(e) || (e.value !== this.value && t.push(`Value: ${e.value} != ${this.value}`), e.cursor !== this.cursor && t.push(`Cursor: ${e.cursor} != ${this.cursor}`), e.type !== this.type && t.push(`Type: ${e.type} != ${this.type}`)), t;
				}), this.value = t, this.type = e, this.cursor = n;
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
		M(o, "EOF_TYPE", "end of expression"), M(o, "NAME_TYPE", "name"), M(o, "NUMBER_TYPE", "number"), M(o, "STRING_TYPE", "string"), M(o, "OPERATOR_TYPE", "operator"), M(o, "PUNCTUATION_TYPE", "punctuation");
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
				M(this, "compile", (e) => {
					for (let t of Object.values(this.nodes)) t.compile(e);
				}), M(this, "evaluate", (e, t) => {
					let n = [];
					for (let r of Object.values(this.nodes)) n.push(r.evaluate(e, t));
					return n;
				}), M(this, "toArray", () => {
					throw Error(`Dumping a "${this.name}" instance is not supported yet.`);
				}), M(this, "dump", () => {
					let e = "";
					for (let t of this.toArray()) e += g(t) ? t : t.dump();
					return e;
				}), M(this, "dumpString", (e) => `"${_(e, "\0	\"\\")}"`), M(this, "isHash", (e) => {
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
			constructor(e, t, n) {
				super({
					left: t,
					right: n
				}, { operator: e }), M(this, "compile", (e) => {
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
				}), M(this, "evaluate", (e, t) => {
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
				}), M(this, "toArray", () => [
					"(",
					this.nodes.left,
					" " + this.attributes.operator + " ",
					this.nodes.right,
					")"
				]), this.name = "BinaryNode";
			}
		}
		M(y, "regex_expression", /\/(.+)\/(.*)/), M(y, "operators", {
			"~": ".",
			and: "&&",
			or: "||",
			xor: "xor",
			"<<": "<<",
			">>": ">>"
		}), M(y, "functions", {
			"**": "Math.pow",
			"..": "range",
			in: "includes",
			"not in": "!includes"
		});
		class b extends v {
			constructor(e, t) {
				super({ node: t }, { operator: e }), M(this, "compile", (e) => {
					e.raw("(").raw(b.operators[this.attributes.operator]).compile(this.nodes.node).raw(")");
				}), M(this, "evaluate", (e, t) => {
					let n = this.nodes.node.evaluate(e, t);
					switch (this.attributes.operator) {
						case "not":
						case "!": return !n;
						case "-": return -n;
						case "~": return ~n;
					}
					return n;
				}), M(this, "toArray", () => [
					"(",
					this.attributes.operator + " ",
					this.nodes.node,
					")"
				]), this.name = "UnaryNode";
			}
		}
		M(b, "operators", {
			"!": "!",
			not: "!",
			"+": "+",
			"-": "-",
			"~": "~"
		});
		class x extends v {
			constructor(e, t = !1, n = !1) {
				super({}, { value: e }), M(this, "compile", (e) => {
					e.repr(this.attributes.value, this.isIdentifier);
				}), M(this, "evaluate", (e, t) => this.attributes.value), M(this, "toArray", () => {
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
				}), this.isIdentifier = t, this.isNullSafe = n, this.name = "ConstantNode";
			}
		}
		class S extends v {
			constructor(e, t, n) {
				super({
					expr1: e,
					expr2: t,
					expr3: n
				}), M(this, "compile", (e) => {
					e.raw("((").compile(this.nodes.expr1).raw(") ? (").compile(this.nodes.expr2).raw(") : (").compile(this.nodes.expr3).raw("))");
				}), M(this, "evaluate", (e, t) => this.nodes.expr1.evaluate(e, t) ? this.nodes.expr2.evaluate(e, t) : this.nodes.expr3.evaluate(e, t)), M(this, "toArray", () => [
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
		class C extends v {
			constructor(e, t) {
				super({ fnArguments: t }, { name: e }), M(this, "compile", (e) => {
					let t = [];
					for (let n of Object.values(this.nodes.fnArguments.nodes)) t.push(e.subcompile(n));
					let n = e.getFunction(this.attributes.name);
					e.raw(n.compiler.apply(null, t));
				}), M(this, "evaluate", (e, t) => {
					let n = [t];
					for (let r of Object.values(this.nodes.fnArguments.nodes)) n.push(r.evaluate(e, t));
					return e[this.attributes.name].evaluator.apply(null, n);
				}), M(this, "toArray", () => {
					let e = [];
					e.push(this.attributes.name);
					for (let t of Object.values(this.nodes.fnArguments.nodes)) e.push(", "), e.push(t);
					return e[1] = "(", e.push(")"), e;
				}), this.name = "FunctionNode";
			}
		}
		class ee extends v {
			constructor(e) {
				super({}, { name: e }), M(this, "compile", (e) => {
					e.raw(this.attributes.name);
				}), M(this, "evaluate", (e, t) => t[this.attributes.name]), M(this, "toArray", () => [this.attributes.name]), this.name = "NameNode";
			}
		}
		class w extends v {
			constructor() {
				super(), M(this, "addElement", (e, t = null) => {
					t === null ? t = new x(++this.index) : this.type === "Array" && (this.type = "Object"), this.nodes[(++this.keyIndex).toString()] = t, this.nodes[(++this.keyIndex).toString()] = e;
				}), M(this, "compile", (e) => {
					this.type === "Object" ? e.raw("{") : e.raw("["), this.compileArguments(e, this.type !== "Array"), this.type === "Object" ? e.raw("}") : e.raw("]");
				}), M(this, "evaluate", (e, t) => {
					let n;
					if (this.type === "Array") {
						n = [];
						for (let r of this.getKeyValuePairs()) n.push(r.value.evaluate(e, t));
					} else {
						n = {};
						for (let r of this.getKeyValuePairs()) n[r.key.evaluate(e, t)] = r.value.evaluate(e, t);
					}
					return n;
				}), M(this, "toArray", () => {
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
				}), M(this, "getKeyValuePairs", () => {
					let e, t, n, r = [], i = Object.values(this.nodes);
					for (e = 0, t = i.length; e < t; e += 2) n = i.slice(e, e + 2), r.push({
						key: n[0],
						value: n[1]
					});
					return r;
				}), M(this, "compileArguments", (e, t = !0) => {
					let n = !0;
					for (let r of this.getKeyValuePairs()) n || e.raw(", "), n = !1, t && e.compile(r.key).raw(": "), e.compile(r.value);
				}), this.name = "ArrayNode", this.type = "Array", this.index = -1, this.keyIndex = -1;
			}
		}
		class T extends w {
			constructor() {
				super(), M(this, "compile", (e) => {
					this.compileArguments(e, !1);
				}), M(this, "toArray", () => {
					let e = [];
					for (let t of this.getKeyValuePairs()) e.push(t.value), e.push(", ");
					return e.pop(), e;
				}), this.name = "ArgumentsNode";
			}
		}
		class E extends v {
			constructor(e, t, n, r) {
				super({
					node: e,
					attribute: t,
					fnArguments: n
				}, {
					type: r,
					is_null_coalesce: !1,
					is_short_circuited: !1
				}), M(this, "compile", (e) => {
					let t = this.nodes.attribute instanceof x && this.nodes.attribute.isNullSafe;
					switch (this.attributes.type) {
						case E.PROPERTY_CALL:
							e.compile(this.nodes.node).raw(t ? "?." : ".").raw(this.nodes.attribute.attributes.value);
							break;
						case E.METHOD_CALL:
							e.compile(this.nodes.node).raw(t ? "?." : ".").raw(this.nodes.attribute.attributes.value).raw("(").compile(this.nodes.fnArguments).raw(")");
							break;
						case E.ARRAY_CALL: e.compile(this.nodes.node).raw("[").compile(this.nodes.attribute).raw("]");
					}
				}), M(this, "evaluate", (e, t) => {
					switch (this.attributes.type) {
						case E.PROPERTY_CALL:
							let n = this.nodes.node.evaluate(e, t);
							if (n === null && (this.nodes.attribute.isNullSafe || this.attributes.is_null_coalesce)) return this.attributes.is_short_circuited = !0, null;
							if (n === null && this.isShortCircuited()) return null;
							let r = this.nodes.attribute.attributes.value;
							if (typeof n != "object") throw Error(`Unable to get property "${r}" on a non-object: ` + typeof n);
							return this.attributes.is_null_coalesce ? n[r] ?? null : n[r];
						case E.METHOD_CALL:
							let i = this.nodes.node.evaluate(e, t);
							if (i === null && this.nodes.attribute.isNullSafe) return this.attributes.is_short_circuited = !0, null;
							if (i === null && this.isShortCircuited()) return null;
							let a = this.nodes.attribute.attributes.value;
							if (typeof i != "object") throw Error(`Unable to call method "${a}" on a non-object: ` + typeof i);
							if (i[a] === void 0) throw Error(`Method "${a}" is undefined on object.`);
							if (typeof i[a] != "function") throw Error(`Method "${a}" is not a function on object.`);
							let o = this.nodes.fnArguments.evaluate(e, t);
							return i[a].apply(null, o);
						case E.ARRAY_CALL:
							let s = this.nodes.node.evaluate(e, t);
							if (s === null && this.isShortCircuited()) return null;
							if (!(Array.isArray(s) || typeof s == "object" || s === null && this.attributes.is_null_coalesce)) throw Error("Unable to get an item on a non-array: " + typeof s);
							return this.attributes.is_null_coalesce ? s ? s[this.nodes.attribute.evaluate(e, t)] ?? null : null : s[this.nodes.attribute.evaluate(e, t)];
					}
				}), M(this, "toArray", () => {
					let e = this.nodes.attribute instanceof x && this.nodes.attribute.isNullSafe;
					switch (this.attributes.type) {
						case E.PROPERTY_CALL: return [
							this.nodes.node,
							e ? "?." : ".",
							this.nodes.attribute
						];
						case E.METHOD_CALL: return [
							this.nodes.node,
							e ? "?." : ".",
							this.nodes.attribute,
							"(",
							this.nodes.fnArguments,
							")"
						];
						case E.ARRAY_CALL: return [
							this.nodes.node,
							"[",
							this.nodes.attribute,
							"]"
						];
					}
				}), this.name = "GetAttrNode";
			}
			isShortCircuited() {
				return this.attributes.is_short_circuited || this.nodes.node instanceof E && this.nodes.node.isShortCircuited();
			}
		}
		M(E, "PROPERTY_CALL", 1), M(E, "METHOD_CALL", 2), M(E, "ARRAY_CALL", 3);
		class D extends v {
			constructor(e, t) {
				super({
					expr1: e,
					expr2: t
				}), M(this, "compile", (e) => {
					e.raw("((").compile(this.nodes.expr1).raw(") ?? (").compile(this.nodes.expr2).raw("))");
				}), M(this, "evaluate", (e, t) => (this.nodes.expr1 instanceof E && this._addNullCoalesceAttributeToGetAttrNodes(this.nodes.expr1), this.nodes.expr1.evaluate(e, t) ?? this.nodes.expr2.evaluate(e, t))), M(this, "toArray", () => [
					"(",
					this.nodes.expr1,
					") ?? (",
					this.nodes.expr2,
					")"
				]), M(this, "_addNullCoalesceAttributeToGetAttrNodes", (e) => {
					if (e instanceof E) {
						e.attributes.is_null_coalesce = !0;
						for (let t of Object.values(e.nodes)) this._addNullCoalesceAttributeToGetAttrNodes(t);
					}
				}), this.name = "NullCoalesceNode";
			}
		}
		class te extends v {
			constructor(e) {
				super({}, { name: e }), M(this, "compile", (e) => {
					e.raw(this.attributes.name + " ?? null");
				}), M(this, "evaluate", (e, t) => null), M(this, "toArray", () => [this.attributes.name + " ?? null"]), this.name = "NullCoalescedNameNode";
			}
		}
		class O {
			constructor(e = {}) {
				M(this, "functions", {}), M(this, "unaryOperators", {
					not: { precedence: 50 },
					"!": { precedence: 50 },
					"-": { precedence: 500 },
					"+": { precedence: 500 },
					"~": { precedence: 500 }
				}), M(this, "binaryOperators", {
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
				}), M(this, "parse", (e, t = [], n = 0) => {
					this.tokenStream = e, this.names = t, this.objectMatches = {}, this.cachedNames = null, this.nestedExecutions = 0, this.flags = n;
					let r = this.parseExpression();
					if (!this.tokenStream.isEOF()) throw new i(`Unexpected token "${this.tokenStream.current.type}" of value "${this.tokenStream.current.value}"`, this.tokenStream.current.cursor, this.tokenStream.expression);
					return r;
				}), M(this, "lint", (e, t = [], n = 0) => {
					t === null && (console.log("Deprecated: passing \"null\" as the second argument of lint is deprecated, pass IGNORE_UNKNOWN_VARIABLES instead as the third argument"), n |= 1, t = []), this.parse(e, t, n);
				}), M(this, "parseExpression", (e = 0) => {
					let t = this.getPrimary(), n = this.tokenStream.current;
					if (this.nestedExecutions++, this.nestedExecutions > 1e3) throw Error("Too many executions on '" + n.toString() + "' of '" + this.tokenStream.toString() + "'");
					for (; n.test(o.OPERATOR_TYPE) && this.binaryOperators[n.value] !== void 0 && this.binaryOperators[n.value] !== null && this.binaryOperators[n.value].precedence >= e;) {
						let e = this.binaryOperators[n.value];
						this.tokenStream.next();
						let r = this.parseExpression(e.associativity === 1 ? e.precedence + 1 : e.precedence);
						t = new y(n.value, t, r), n = this.tokenStream.current;
					}
					return e === 0 ? this.parseConditionalExpression(t) : t;
				}), M(this, "getPrimary", () => {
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
				}), M(this, "hasVariable", (e) => this.getNames().indexOf(e) >= 0), M(this, "getNames", () => {
					if (this.cachedNames !== null) return this.cachedNames;
					if (this.names && this.names.length > 0) {
						let e = [], t = 0;
						this.objectMatches = {};
						for (let n of this.names) typeof n == "object" ? (this.objectMatches[Object.values(n)[0]] = t, e.push(Object.keys(n)[0]), e.push(Object.values(n)[0])) : e.push(n), t++;
						return this.cachedNames = e, e;
					}
					return [];
				}), M(this, "parseArrayExpression", () => {
					this.tokenStream.expect(o.PUNCTUATION_TYPE, "[", "An array element was expected");
					let e = new w(), t = !0;
					for (; !this.tokenStream.current.test(o.PUNCTUATION_TYPE, "]") && (t || (this.tokenStream.expect(o.PUNCTUATION_TYPE, ",", "An array element must be followed by a comma"), !this.tokenStream.current.test(o.PUNCTUATION_TYPE, "]")));) t = !1, e.addElement(this.parseExpression());
					return this.tokenStream.expect(o.PUNCTUATION_TYPE, "]", "An opened array is not properly closed"), e;
				}), M(this, "parseHashExpression", () => {
					this.tokenStream.expect(o.PUNCTUATION_TYPE, "{", "A hash element was expected");
					let e = new w(), t = !0;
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
				}), M(this, "parsePostfixExpression", (e) => {
					let t = this.tokenStream.current;
					for (; o.PUNCTUATION_TYPE === t.type;) {
						if (t.value === "." || t.value === "?.") {
							let n = t.value === "?.";
							if (this.tokenStream.next(), t = this.tokenStream.current, this.tokenStream.next(), o.NAME_TYPE !== t.type && (o.OPERATOR_TYPE !== t.type || !/[a-zA-Z_\x7f-\xff][a-zA-Z0-9_\x7f-\xff]*/.test(t.value))) throw new i("Expected name", t.cursor, this.tokenStream.expression);
							let r = new x(t.value, !0, n), a = new T(), s = null;
							if (this.tokenStream.current.test(o.PUNCTUATION_TYPE, "(")) {
								s = E.METHOD_CALL;
								for (let e of Object.values(this.parseArguments().nodes)) a.addElement(e);
							} else s = E.PROPERTY_CALL;
							e = new E(e, r, a, s);
						} else {
							if (t.value !== "[") break;
							{
								this.tokenStream.next();
								let t = this.parseExpression();
								this.tokenStream.expect(o.PUNCTUATION_TYPE, "]"), e = new E(e, t, new T(), E.ARRAY_CALL);
							}
						}
						t = this.tokenStream.current;
					}
					return e;
				}), M(this, "parseArguments", () => {
					let e = [];
					for (this.tokenStream.expect(o.PUNCTUATION_TYPE, "(", "A list of arguments must begin with an opening parenthesis"); !this.tokenStream.current.test(o.PUNCTUATION_TYPE, ")");) e.length !== 0 && this.tokenStream.expect(o.PUNCTUATION_TYPE, ",", "Arguments must be separated by a comma"), e.push(this.parseExpression());
					return this.tokenStream.expect(o.PUNCTUATION_TYPE, ")", "A list of arguments must be closed by a parenthesis"), new v(e);
				}), this.functions = e, this.tokenStream = null, this.names = null, this.objectMatches = {}, this.cachedNames = null, this.nestedExecutions = 0, this.flags = 0;
			}
			parseConditionalExpression(e) {
				for (; this.tokenStream.current.test(o.PUNCTUATION_TYPE, "??");) {
					this.tokenStream.next();
					let t = this.parseExpression();
					e = new D(e, t);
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
								t = new C(e.value, this.parseArguments());
							} else {
								let n = null;
								if (1 & this.flags) n = e.value;
								else {
									if (!this.hasVariable(e.value)) {
										if (this.tokenStream.current.test(o.PUNCTUATION_TYPE, "??")) return new te(e.value);
										throw new i(`Variable "${e.value}" is not valid`, e.cursor, this.tokenStream.expression, e.value, this.getNames());
									}
									n = e.value, this.objectMatches[n] !== void 0 && (n = this.getNames()[this.objectMatches[n]]);
								}
								t = new ee(n);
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
		class ne {
			constructor(e) {
				M(this, "getFunction", (e) => this.functions[e]), M(this, "getSource", () => this.source), M(this, "reset", () => (this.source = "", this)), M(this, "compile", (e) => (e.compile(this), this)), M(this, "subcompile", (e) => {
					let t = this.source;
					this.source = "", e.compile(this);
					let n = this.source;
					return this.source = t, n;
				}), M(this, "raw", (e) => (this.source += e, this)), M(this, "string", (e) => (this.source += "\"" + _(e, "\0	\"$\\") + "\"", this)), M(this, "repr", (e, t = !1) => {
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
		class re {
			constructor(e) {
				this.expression = e;
			}
			toString() {
				return this.expression;
			}
		}
		class k extends re {
			constructor(e, t) {
				super(e), M(this, "getNodes", () => this.nodes), this.nodes = t;
			}
			static fromJSON(e) {
				let t = typeof e == "string" ? JSON.parse(e) : e, n = (e) => {
					if (e == null || e instanceof v || typeof e != "object" || !e.name) return e;
					switch (e.name) {
						case "ConstantNode": return new x(e.attributes?.value, !!e.isIdentifier, !!e.isNullSafe);
						case "NameNode": return new ee(e.attributes?.name);
						case "NullCoalescedNameNode": return new te(e.attributes?.name);
						case "UnaryNode": return new b(e.attributes?.operator, n(e.nodes?.node));
						case "BinaryNode": return new y(e.attributes?.operator, n(e.nodes?.left), n(e.nodes?.right));
						case "ConditionalNode": return new S(n(e.nodes?.expr1), n(e.nodes?.expr2), n(e.nodes?.expr3));
						case "NullCoalesceNode": return new D(n(e.nodes?.expr1), n(e.nodes?.expr2));
						case "ArgumentsNode": {
							let t = new T();
							typeof e.type == "string" && (t.type = e.type), typeof e.index == "number" && (t.index = e.index), typeof e.keyIndex == "number" && (t.keyIndex = e.keyIndex), t.nodes = {};
							for (let r of Object.keys(e.nodes || {})) t.nodes[r] = n(e.nodes[r]);
							return t;
						}
						case "ArrayNode": {
							let t = new w();
							typeof e.type == "string" && (t.type = e.type), typeof e.index == "number" && (t.index = e.index), typeof e.keyIndex == "number" && (t.keyIndex = e.keyIndex), t.nodes = {};
							for (let r of Object.keys(e.nodes || {})) t.nodes[r] = n(e.nodes[r]);
							return t;
						}
						case "FunctionNode": {
							let t = n(e.nodes?.fnArguments);
							return new C(e.attributes?.name, t);
						}
						case "GetAttrNode": {
							let t = new E(n(e.nodes?.node), n(e.nodes?.attribute), n(e.nodes?.fnArguments), e.attributes?.type);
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
				return new k(r, i);
			}
		}
		var ie;
		class ae {
			constructor(e = 0) {
				M(this, "createCacheItem", (e, t, n) => {
					let r = new A();
					return r.key = e, r.value = t, r.isHit = n, r.defaultLifetime = this.defaultLifetime, r;
				}), M(this, "get", (e, t, n = null, r = null) => {
					let i = this.getItem(e);
					return i.isHit || this.save(i.set(t(i, !0))), i.get();
				}), M(this, "getItem", (e) => {
					let t = this.hasItem(e), n = null;
					return t ? n = this.values[e] : this.values[e] = null, (0, this.createCacheItem)(e, n, t);
				}), M(this, "getItems", (e) => {
					for (let t of e) typeof t == "string" || this.expiries[t] || A.validateKey(t);
					return this.generateItems(e, (/* @__PURE__ */ new Date()).getTime() / 1e3, this.createCacheItem);
				}), M(this, "deleteItems", (e) => {
					for (let t of e) this.deleteItem(t);
					return !0;
				}), M(this, "save", (e) => e instanceof A && (e.expiry !== null && e.expiry <= (/* @__PURE__ */ new Date()).getTime() / 1e3 ? this.deleteItem(e.key) : (e.expiry === null && 0 < e.defaultLifetime && (e.expiry = (/* @__PURE__ */ new Date()).getTime() / 1e3 + e.defaultLifetime), this.values[e.key] = e.value, this.expiries[e.key] = e.expiry || 2 ** 53 - 1), !0)), M(this, "saveDeferred", (e) => this.save(e)), M(this, "commit", () => !0), M(this, "delete", (e) => this.deleteItem(e)), M(this, "getValues", () => this.values), M(this, "hasItem", (e) => !!(typeof e == "string" && this.expiries[e] && this.expiries[e] > (/* @__PURE__ */ new Date()).getTime() / 1e3) || (A.validateKey(e), !!this.expiries[e] && !this.deleteItem(e))), M(this, "clear", () => (this.values = {}, this.expiries = {}, !0)), M(this, "deleteItem", (e) => (typeof e == "string" && this.expiries[e] || A.validateKey(e), delete this.values[e], delete this.expiries[e], !0)), M(this, "reset", () => {
					this.clear();
				}), M(this, "generateItems", (e, t, n) => {
					let r = [];
					for (let i of e) {
						let e = null, a = !!this.expiries[i];
						a || !(this.expiries[i] > t) && this.deleteItem(i) ? e = this.values[i] : this.values[i] = null, r[i] = n(i, e, a);
					}
					return r;
				}), this.defaultLifetime = e, this.values = {}, this.expiries = {};
			}
		}
		class A {
			constructor() {
				M(this, "getKey", () => this.key), M(this, "get", () => this.value), M(this, "set", (e) => (this.value = e, this)), M(this, "expiresAt", (e) => {
					if (e === null) this.expiry = this.defaultLifetime > 0 ? Date.now() / 1e3 + this.defaultLifetime : null;
					else {
						if (!(e instanceof Date)) throw Error(`Expiration date must be instance of Date or be null, "${e.name}" given`);
						this.expiry = e.getTime() / 1e3;
					}
					return this;
				}), M(this, "expiresAfter", (e) => {
					if (e === null) this.expiry = this.defaultLifetime > 0 ? Date.now() / 1e3 + this.defaultLifetime : null;
					else {
						if (!Number.isInteger(e)) throw Error(`Expiration date must be an integer or be null, "${e.name}" given`);
						this.expiry = (/* @__PURE__ */ new Date()).getTime() / 1e3 + e;
					}
					return this;
				}), M(this, "tag", (e) => {
					if (!this.isTaggable) throw Error(`Cache item "${this.key}" comes from a non tag-aware pool: you cannot tag it.`);
					Array.isArray(e) || (e = [e]);
					for (let t of e) {
						if (typeof t != "string") throw Error(`Cache tag must by a string, "${typeof t}" given.`);
						if (this.newMetadata.tags[t] && t === "") throw Error("Cache tag length must be greater than zero");
						this.newMetadata.tags[t] = t;
					}
					return this;
				}), M(this, "getMetadata", () => this.metadata), this.key = null, this.value = null, this.isHit = !1, this.expiry = null, this.defaultLifetime = null, this.metadata = {}, this.newMetadata = {}, this.innerItem = null, this.poolHash = null, this.isTaggable = !1;
			}
		}
		ie = A, M(A, "METADATA_EXPIRY_OFFSET", 0x5b0be777), M(A, "RESERVED_CHARACTERS", [
			"{",
			"}",
			"(",
			")",
			"/",
			"\\",
			"@",
			":"
		]), M(A, "validateKey", (e) => {
			if (typeof e != "string") throw Error(`Cache key must be string, "${typeof e}" given.`);
			if (e === "") throw Error("Cache key length must be greater than zero");
			for (let t of ie.RESERVED_CHARACTERS) if (e.indexOf(t) >= 0) throw Error(`Cache key "${e}" contains reserved character "${t}".`);
			return e;
		});
		class oe extends Error {
			constructor(e) {
				super(e), this.name = "LogicException";
			}
			toString() {
				return `${this.name}: ${this.message}`;
			}
		}
		class j {
			constructor(e, t, n) {
				M(this, "getName", () => this.name), M(this, "getCompiler", () => this.compiler), M(this, "getEvaluator", () => this.evaluator), this.name = e, this.compiler = t, this.evaluator = n;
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
		class n {
			constructor(e = null, t = []) {
				M(this, "compile", (e, t = []) => this.getCompiler().compile(this.parse(e, t).getNodes()).getSource()), M(this, "evaluate", (e, t = {}) => this.parse(e, Object.keys(t)).getNodes().evaluate(this.functions, t)), M(this, "parse", (e, t = [], n = 0) => {
					if (e instanceof k) return e;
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
						a = new k(e, r), i.set(a), this.cache.save(i);
					}
					return a;
				}), M(this, "lint", (e, t = null, n = 0) => {
					t === null && (console.log("Deprecated: passing \"null\" as the second argument of lint is deprecated, pass IGNORE_UNKNOWN_VARIABLES instead as the third argument"), n |= 1, t = []), e instanceof k || this.getParser().lint(this.getLexer().tokenize(e), t, n);
				}), M(this, "fixedEncodeURIComponent", (e) => encodeURIComponent(e).replace(/[!'()*]/g, function(e) {
					return "%" + e.charCodeAt(0).toString(16);
				})), M(this, "register", (e, t, n) => {
					if (this.parser !== null) throw new oe("Registering functions after calling evaluate(), compile(), or parse() is not supported.");
					this.functions[e] = {
						compiler: t,
						evaluator: n
					};
				}), M(this, "addFunction", (e) => {
					this.register(e.getName(), e.getCompiler(), e.getEvaluator());
				}), M(this, "registerProvider", (e) => {
					for (let t of e.getFunctions()) this.addFunction(t);
				}), M(this, "getLexer", () => (this.lexer === null && (this.lexer = { tokenize: s }), this.lexer)), M(this, "getParser", () => (this.parser === null && (this.parser = new O(this.functions)), this.parser)), M(this, "getCompiler", () => (this.compiler === null && (this.compiler = new ne(this.functions)), this.compiler.reset())), this.functions = [], this.lexer = null, this.parser = null, this.compiler = null, this.cache = e || new ae(), this._registerBuiltinFunctions();
				for (let e of t) this.registerProvider(e);
			}
			_registerBuiltinFunctions() {
				let e = j.fromJavascript("Math.min", "min"), t = j.fromJavascript("Math.max", "max");
				this.addFunction(e), this.addFunction(t), this.addFunction(new j("constant", function(e) {
					return `(function(__n){var __g=(typeof globalThis!=='undefined'?globalThis:(typeof window!=='undefined'?window:(typeof global!=='undefined'?global:{})));return __n.split('.').reduce(function(o,k){return o==null?undefined:o[k];}, __g)})(${e})`;
				}, function(e, t) {
					if (typeof t != "string" || !t) return;
					let n = (r = typeof globalThis < "u" ? globalThis : typeof window < "u" ? window : typeof global < "u" ? global : {}, t.split(".").reduce((e, t) => e?.[t], r));
					var r;
					return n === void 0 && e && Object.prototype.hasOwnProperty.call(e, t) && (n = e[t]), n;
				})), this.addFunction(new j("enum", function(e) {
					return `(function(__n){var __g=(typeof globalThis!=='undefined'?globalThis:(typeof window!=='undefined'?window:(typeof global!=='undefined'?global:{})));if(typeof __n!=='string'||!__n)return undefined;var s=String(__n);var keys=[],buf='';for(var i=0;i<s.length;i++){var c=s.charCodeAt(i);if(c===46||c===92){if(buf){keys.push(buf);buf='';}continue;}if(c===58){if(i+1<s.length&&s.charCodeAt(i+1)===58){if(buf){keys.push(buf);buf='';}i++;continue;}}buf+=s[i];}if(buf)keys.push(buf);return keys.reduce(function(o,k){return o==null?undefined:o[k];}, __g)})(${e})`;
				}, function(e, t) {
					if (typeof t != "string" || !t) return;
					let n = String(t).replace(/\\/g, ".").replace(/::/g, ".");
					var r;
					return n ? (r = typeof globalThis < "u" ? globalThis : typeof window < "u" ? window : typeof global < "u" ? global : {}, n.split(".").reduce((e, t) => e?.[t], r)) : void 0;
				}));
			}
		}
		class N {
			getFunctions() {
				throw Error("getFunctions must be implemented by " + this.constructor.name);
			}
		}
		let se = new j("isset", function(e) {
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
		function ce(...e) {
			let [t, n, r] = e, i = t, a = n;
			if (e.length < 2 || i === void 0 || a === void 0) return null;
			if (i === "" || !1 === i || i === null) return !1;
			if (typeof i == "function" || typeof i == "object" || typeof a == "function" || typeof a == "object") return { 0: "" };
			!0 === i && (i = "1");
			let o = i + "", s = (a + "").split(o);
			return r === void 0 ? s : (r === 0 && (r = 1), r > 0 ? r >= s.length ? s : s.slice(0, r - 1).concat([s.slice(r - 1).join(o)]) : -r >= s.length ? [] : (s.splice(s.length + r), s));
		}
		let le = (e) => Object.entries(e);
		function ue(e) {
			return typeof e == "object" && !!e;
		}
		function de(e) {
			return ue(e) && !function(e) {
				return Array.isArray(e);
			}(e);
		}
		function et(e) {
			return function(e) {
				return ue(e);
			}(e) ? e : {};
		}
		let P = typeof window == "object" && window !== null ? window : typeof global == "object" && global !== null ? global : {};
		function tt(e) {
			let t = function() {
				let e = (() => {
					let e = P.$locutus;
					typeof e == "object" && e || (e = {}, P.$locutus = e);
					let t = e.php;
					return typeof t == "object" && t || (t = {}, e.php = t), t;
				})(), t = e.ini, n = e.locales, r = e.localeCategories, i = e.pointers, a = de(t) ? t : {}, o = ((e) => de(e))(n) ? n : {}, s = ((e) => de(e))(r) ? r : {}, c = Array.isArray(i) ? i : [];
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
		function nt(e) {
			if (e === void 0) throw Error("strlen() expects exactly 1 argument, 0 given");
			let t = e + "";
			if ((tt("unicode.semantics") || "off") === "off") return t.length;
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
		function rt(e) {
			if (e === void 0) throw Error("strtolower() expects exactly 1 argument, 0 given");
			return (e + "").toLowerCase();
		}
		function it(e) {
			if (e === void 0) throw Error("strtoupper() expects exactly 1 argument, 0 given");
			return (e + "").toUpperCase();
		}
		function at(e, t, n) {
			let r = function(e) {
				if (typeof e == "boolean") return e ? "1" : "";
				if (typeof e == "string") return e;
				if (typeof e == "number") return isNaN(e) ? "NAN" : isFinite(e) ? e + "" : (e < 0 ? "-" : "") + "INF";
				if (e === void 0) return "";
				if (typeof e == "object") return Array.isArray(e) ? "Array" : e === null ? "" : "Object";
				throw Error("Unsupported value type");
			}(e), i = tt("unicode.semantics") === "on" ? r.match(/[\uD800-\uDBFF][\uDC00-\uDFFF]|[\s\S]/g) || [] : null, a = i ? i.length : r.length, o = a;
			return t < 0 && (t += o), n !== void 0 && (o = n < 0 ? n + o : n + t), !(t > a || t < 0 || t > o) && (i ? i.slice(t, o).join("") : r.slice(t, o));
		}
		function ot(e, t, n) {
			let r = 0;
			return (r = (e += "").indexOf(t)) !== -1 && (n ? e.substr(0, r) : e.slice(r));
		}
		function st(e, t, n) {
			let r = 0;
			return (r = (e += "").toLowerCase().indexOf((t + "").toLowerCase())) !== -1 && (n ? e.substr(0, r) : e.slice(r));
		}
		function ct(e, ...t) {
			let n = {};
			if (t.length < 1) return n;
			let r = et(e);
			e: for (let [e, i] of le(r)) {
				for (let e of t) {
					let t = et(e), n = !1;
					for (let [, e] of le(t)) if (e === i) {
						n = !0;
						break;
					}
					if (!n) continue e;
				}
				n[e] = i;
			}
			return n;
		}
		let lt = (e) => {
			if (!e || typeof e != "object") return !1;
			let t = Object.getPrototypeOf(e);
			return t === Array.prototype || t === Object.prototype;
		};
		function ut(e, t = 0) {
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
					i && lt(r) && (n += ut(r, 1));
				}
				return n;
			}
			for (let t of Object.values(e)) n++, i && lt(t) && (n += ut(t, 1));
			return n;
		}
		function dt(...e) {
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
		let en = new j("implode", function(e, t) {
			return `__runtime.implode(${e}, ${t})`;
		}, function(e, t, n) {
			return dt(t, n);
		}), tn = new j("count", function(e, t) {
			let n = "";
			return t && (n = `, ${t}`), `__runtime.count(${e}${n})`;
		}, function(e, t, n) {
			return ut(t, n);
		}), nn = new j("array_intersect", function(e, ...t) {
			let n = "";
			return t.length > 0 && (n = ", " + t.join(", ")), `__runtime.array_intersect(${e}${n})`;
		}, function(e) {
			let t = [], n = !0;
			for (let e = 1; e < arguments.length; e++) t.push(arguments[e]), Array.isArray(arguments[e]) || (n = !1);
			let r = ct.apply(null, t);
			return n ? Object.values(r) : r;
		});
		function rn(e, t) {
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
		let r = "[ \\t]+", F = "[ \\t]*", I = "(?:([ap])\\.?m\\.?([\\t ]|$))", L = "(2[0-4]|[01]?[0-9])", R = "([01][0-9]|2[0-4])", z = "(0?[1-9]|1[0-2])", B = "([0-5]?[0-9])", V = "([0-5][0-9])", on = "(60|[0-5]?[0-9])", H = "(60|[0-5][0-9])", sn = "(?:\\.([0-9]+))", cn = "sunday|monday|tuesday|wednesday|thursday|friday|saturday|sun|mon|tue|wed|thu|fri|sat|weekdays?", ln = "next|last|previous|this", un = "(?:second|sec|minute|min|hour|day|fortnight|forthnight|month|year)s?|weeks|" + cn, U = "([0-9]{1,4})", W = "([0-9]{4})", G = "(1[0-2]|0?[0-9])", K = "(0[0-9]|1[0-2])", q = "(?:(3[01]|[0-2]?[0-9])(?:st|nd|rd|th)?)", J = "(0[0-9]|[1-2][0-9]|3[01])", dn = "january|february|march|april|may|june|july|august|september|october|november|december", er = "jan|feb|mar|apr|may|jun|jul|aug|sept?|oct|nov|dec", Y = "(" + dn + "|" + er + "|i[vx]|vi{0,3}|xi{0,2}|i{1,3})", tr = "((?:GMT)?([+-])" + L + ":?" + B + "?)", nr = Y + "[ .\\t-]*" + q + "[,.stndrh\\t ]*";
		function X(e, t) {
			switch (t?.toLowerCase()) {
				case "a":
					e += e === 12 ? -12 : 0;
					break;
				case "p": e += e === 12 ? 0 : 12;
			}
			return e;
		}
		function Z(e) {
			let t = +e;
			return e.length < 4 && t < 100 && (t += t < 70 ? 2e3 : 1900), t;
		}
		function Q(e) {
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
		function rr(e, t = 0) {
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
		function ir(e, t = NaN) {
			let n = e?.match(/(?:GMT)?([+-])(\d+)(:?)(\d{0,2})/i);
			if (!n) return t;
			let r = n[1] === "-" ? -1 : 1, i = +(n[2] ?? 0), a = +(n[4] ?? 0);
			return n[4] || n[3] || (a = Math.floor(i % 100), i = Math.floor(i / 100)), r * (60 * i + a) * 60;
		}
		let ar = {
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
		}, $ = {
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
				regex: RegExp("^(back|front) of " + L + F + I + "?", "i"),
				name: "backof | frontof",
				callback(e, t, n, r) {
					let i = +n, a = 15;
					return t.toLowerCase() === "back" || (--i, a = 45), i = X(i, r), this.resetTime() && this.time(i, a, 0, 0);
				}
			},
			mssqltime: {
				regex: RegExp("^" + z + ":" + V + ":" + H + "[:.]([0-9]+)" + I, "i"),
				name: "mssqltime",
				callback(e, t, n, r, i, a) {
					return this.time(X(+t, a), +n, +r, +i.substr(0, 3));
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
				regex: RegExp("^" + z + "[:.]" + B + "[:.]" + H + F + I, "i"),
				name: "timelong12",
				callback(e, t, n, r, i) {
					return this.time(X(+t, i), +n, +r, 0);
				}
			},
			timeShort12: {
				regex: RegExp("^" + z + "[:.]" + V + F + I, "i"),
				name: "timeshort12",
				callback(e, t, n, r) {
					return this.time(X(+t, r), +n, 0, 0);
				}
			},
			timeTiny12: {
				regex: RegExp("^" + z + F + I, "i"),
				name: "timetiny12",
				callback(e, t, n) {
					return this.time(X(+t, n), 0, 0, 0);
				}
			},
			soap: {
				regex: RegExp("^" + W + "-" + K + "-" + J + "T" + R + ":" + V + ":" + H + sn + tr + "?", "i"),
				name: "soap",
				callback(e, t, n, r, i, a, o, s, c) {
					return this.ymd(+t, n - 1, +r) && this.time(+i, +a, +o, +s.substr(0, 3)) && this.zone(ir(c));
				}
			},
			wddx: {
				regex: RegExp("^" + W + "-" + G + "-" + q + "T" + L + ":" + B + ":" + on),
				name: "wddx",
				callback(e, t, n, r, i, a, o) {
					return this.ymd(+t, n - 1, +r) && this.time(+i, +a, +o, 0);
				}
			},
			exif: {
				regex: RegExp("^" + W + ":" + K + ":" + J + " " + R + ":" + V + ":" + H, "i"),
				name: "exif",
				callback(e, t, n, r, i, a, o) {
					return this.ymd(+t, n - 1, +r) && this.time(+i, +a, +o, 0);
				}
			},
			xmlRpc: {
				regex: RegExp("^" + W + K + J + "T" + L + ":" + V + ":" + H),
				name: "xmlrpc",
				callback(e, t, n, r, i, a, o) {
					return this.ymd(+t, n - 1, +r) && this.time(+i, +a, +o, 0);
				}
			},
			xmlRpcNoColon: {
				regex: RegExp("^" + W + K + J + "[Tt]" + L + V + H),
				name: "xmlrpcnocolon",
				callback(e, t, n, r, i, a, o) {
					return this.ymd(+t, n - 1, +r) && this.time(+i, +a, +o, 0);
				}
			},
			clf: {
				regex: RegExp("^" + q + "/(" + er + ")/" + W + ":" + R + ":" + V + ":" + H + r + tr, "i"),
				name: "clf",
				callback(e, t, n, r, i, a, o, s) {
					return this.ymd(+r, Q(n), +t) && this.time(+i, +a, +o, 0) && this.zone(ir(s));
				}
			},
			iso8601long: {
				regex: RegExp("^t?" + L + "[:.]" + B + "[:.]" + on + sn, "i"),
				name: "iso8601long",
				callback(e, t, n, r, i) {
					return this.time(+t, +n, +r, +i.substr(0, 3));
				}
			},
			dateTextual: {
				regex: RegExp("^" + Y + "[ .\\t-]*" + q + "[,.stndrh\\t ]+" + U, "i"),
				name: "datetextual",
				callback(e, t, n, r) {
					return this.ymd(Z(r), Q(t), +n);
				}
			},
			pointedDate4: {
				regex: RegExp("^" + q + "[.\\t-]" + G + "[.-]" + W),
				name: "pointeddate4",
				callback(e, t, n, r) {
					return this.ymd(+r, n - 1, +t);
				}
			},
			pointedDate2: {
				regex: RegExp("^" + q + "[.\\t]" + G + "\\.([0-9]{2})"),
				name: "pointeddate2",
				callback(e, t, n, r) {
					return this.ymd(Z(r), n - 1, +t);
				}
			},
			timeLong24: {
				regex: RegExp("^t?" + L + "[:.]" + B + "[:.]" + on),
				name: "timelong24",
				callback(e, t, n, r) {
					return this.time(+t, +n, +r, 0);
				}
			},
			dateNoColon: {
				regex: RegExp("^" + W + K + J),
				name: "datenocolon",
				callback(e, t, n, r) {
					return this.ymd(+t, n - 1, +r);
				}
			},
			pgydotd: {
				regex: RegExp("^" + W + "\\.?(00[1-9]|0[1-9][0-9]|[12][0-9][0-9]|3[0-5][0-9]|36[0-6])"),
				name: "pgydotd",
				callback(e, t, n) {
					return this.ymd(+t, 0, +n);
				}
			},
			timeShort24: {
				regex: RegExp("^t?" + L + "[:.]" + B, "i"),
				name: "timeshort24",
				callback(e, t, n) {
					return this.time(+t, +n, 0, 0);
				}
			},
			iso8601noColon: {
				regex: RegExp("^t?" + R + V + H, "i"),
				name: "iso8601nocolon",
				callback(e, t, n, r) {
					return this.time(+t, +n, +r, 0);
				}
			},
			iso8601dateSlash: {
				regex: RegExp("^" + W + "/" + K + "/" + J + "/"),
				name: "iso8601dateslash",
				callback(e, t, n, r) {
					return this.ymd(+t, n - 1, +r);
				}
			},
			dateSlash: {
				regex: RegExp("^" + W + "/" + G + "/" + q),
				name: "dateslash",
				callback(e, t, n, r) {
					return this.ymd(+t, n - 1, +r);
				}
			},
			american: {
				regex: RegExp("^" + G + "/" + q + "/" + U),
				name: "american",
				callback(e, t, n, r) {
					return this.ymd(Z(r), t - 1, +n);
				}
			},
			americanShort: {
				regex: RegExp("^" + G + "/" + q),
				name: "americanshort",
				callback(e, t, n) {
					return this.ymd(this.y, t - 1, +n);
				}
			},
			gnuDateShortOrIso8601date2: {
				regex: RegExp("^" + U + "-" + G + "-" + q),
				name: "gnudateshort | iso8601date2",
				callback(e, t, n, r) {
					return this.ymd(Z(t), n - 1, +r);
				}
			},
			iso8601date4: {
				regex: RegExp("^([+-]?[0-9]{4})-" + K + "-" + J),
				name: "iso8601date4",
				callback(e, t, n, r) {
					return this.ymd(+t, n - 1, +r);
				}
			},
			gnuNoColon: {
				regex: RegExp("^t?" + R + V, "i"),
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
				regex: RegExp("^" + W + "-" + G),
				name: "gnudateshorter",
				callback(e, t, n) {
					return this.ymd(+t, n - 1, 1);
				}
			},
			pgTextReverse: {
				regex: RegExp("^(\\d{3,4}|[4-9]\\d|3[2-9])-(" + er + ")-" + J, "i"),
				name: "pgtextreverse",
				callback(e, t, n, r) {
					return this.ymd(Z(t), Q(n), +r);
				}
			},
			dateFull: {
				regex: RegExp("^" + q + "[ \\t.-]*" + Y + "[ \\t.-]*" + U, "i"),
				name: "datefull",
				callback(e, t, n, r) {
					return this.ymd(Z(r), Q(n), +t);
				}
			},
			dateNoDay: {
				regex: RegExp("^" + Y + "[ .\\t-]*" + W, "i"),
				name: "datenoday",
				callback(e, t, n) {
					return this.ymd(+n, Q(t), 1);
				}
			},
			dateNoDayRev: {
				regex: RegExp("^" + W + "[ .\\t-]*" + Y, "i"),
				name: "datenodayrev",
				callback(e, t, n) {
					return this.ymd(+t, Q(n), 1);
				}
			},
			pgTextShort: {
				regex: RegExp("^(" + er + ")-" + J + "-" + U, "i"),
				name: "pgtextshort",
				callback(e, t, n, r) {
					return this.ymd(Z(r), Q(t), +n);
				}
			},
			dateNoYear: {
				regex: RegExp("^" + nr, "i"),
				name: "datenoyear",
				callback(e, t, n) {
					return this.ymd(this.y, Q(t), +n);
				}
			},
			dateNoYearRev: {
				regex: RegExp("^" + q + "[ .\\t-]*" + Y, "i"),
				name: "datenoyearrev",
				callback(e, t, n) {
					return this.ymd(this.y, Q(n), +t);
				}
			},
			isoWeekDay: {
				regex: RegExp("^" + W + "-?W(0[1-9]|[1-4][0-9]|5[0-3])(?:-?([0-7]))?"),
				name: "isoweekday | isoweek",
				callback(e, t, n, r) {
					let i = r ? +r : 1;
					if (!this.ymd(+t, 0, 1)) return !1;
					let a = new Date(this.y, this.m, this.d).getDay();
					return a = 0 - (a > 4 ? a - 7 : a), this.rd += a + 7 * (n - 1) + i, !0;
				}
			},
			relativeText: {
				regex: RegExp("^(first|second|third|fourth|fifth|sixth|seventh|eighth?|ninth|tenth|eleventh|twelfth|" + ln + ")" + r + "(" + un + ")", "i"),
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
						case "sunday": this.resetTime(), this.weekday = rr(n, 7), this.weekdayBehavior = 1, this.rd += 7 * (r > 0 ? r - 1 : r);
					}
				}
			},
			relative: {
				regex: RegExp("^([+-]*)[ \\t]*(\\d+)" + F + "(" + un + "|week)", "i"),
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
						case "sunday": this.resetTime(), this.weekday = rr(r, 7), this.weekdayBehavior = 1, this.rd += 7 * (a > 0 ? a - 1 : a);
					}
				}
			},
			dayText: {
				regex: RegExp("^(" + cn + ")", "i"),
				name: "daytext",
				callback(e, t) {
					this.resetTime(), this.weekday = rr(t, 0), this.weekdayBehavior !== 2 && (this.weekdayBehavior = 1);
				}
			},
			relativeTextWeek: {
				regex: RegExp("^(" + ln + ")" + r + "week", "i"),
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
				regex: RegExp("^(" + dn + "|" + er + ")", "i"),
				name: "monthfull | monthabbr",
				callback(e, t) {
					return this.ymd(this.y, Q(t), this.d);
				}
			},
			tzCorrection: {
				regex: RegExp("^" + tr, "i"),
				name: "tzcorrection",
				callback(e) {
					return this.zone(ir(e));
				}
			},
			tzAbbr: {
				regex: /* @__PURE__ */ RegExp("^\\(?([a-zA-Z]{1,6})\\)?"),
				name: "tzabbr",
				callback(e, t) {
					let n = ar[t.toLowerCase()];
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
				regex: RegExp("^" + W),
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
				regex: RegExp("^" + nr + "t?" + L + "[:.]" + B + "[:.]" + on, "i"),
				name: "dateshortwithtimelong",
				callback(e, t, n, r, i, a) {
					return this.ymd(this.y, Q(t), +n) && this.time(+r, +i, +a, 0);
				}
			},
			dateShortWithTimeLong12: {
				regex: RegExp("^" + nr + z + "[:.]" + B + "[:.]" + H + F + I, "i"),
				name: "dateshortwithtimelong12",
				callback(e, t, n, r, i, a, o) {
					return this.ymd(this.y, Q(t), +n) && this.time(X(+r, o), +i, +a, 0);
				}
			},
			dateShortWithTimeShort: {
				regex: RegExp("^" + nr + "t?" + L + "[:.]" + B, "i"),
				name: "dateshortwithtimeshort",
				callback(e, t, n, r, i) {
					return this.ymd(this.y, Q(t), +n) && this.time(+r, +i, 0, 0);
				}
			},
			dateShortWithTimeShort12: {
				regex: RegExp("^" + nr + z + "[:.]" + V + F + I, "i"),
				name: "dateshortwithtimeshort12",
				callback(e, t, n, r, i, a) {
					return this.ymd(this.y, Q(t), +n) && this.time(X(+r, a), +i, 0, 0);
				}
			}
		}, or = {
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
		function sr(e, t) {
			let n = t ?? Math.floor(Date.now() / 1e3), r = [
				$.yesterday,
				$.now,
				$.noon,
				$.midnightOrToday,
				$.tomorrow,
				$.timestamp,
				$.firstOrLastDay,
				$.backOrFrontOf,
				$.timeTiny12,
				$.timeShort12,
				$.timeLong12,
				$.mssqltime,
				$.oracledate,
				$.timeShort24,
				$.timeLong24,
				$.iso8601long,
				$.gnuNoColon,
				$.iso8601noColon,
				$.americanShort,
				$.american,
				$.iso8601date4,
				$.iso8601dateSlash,
				$.dateSlash,
				$.gnuDateShortOrIso8601date2,
				$.gnuDateShorter,
				$.dateFull,
				$.pointedDate4,
				$.pointedDate2,
				$.dateNoDay,
				$.dateNoDayRev,
				$.dateTextual,
				$.dateNoYear,
				$.dateNoYearRev,
				$.dateNoColon,
				$.xmlRpc,
				$.xmlRpcNoColon,
				$.soap,
				$.wddx,
				$.exif,
				$.pgydotd,
				$.isoWeekDay,
				$.pgTextShort,
				$.pgTextReverse,
				$.clf,
				$.year4,
				$.ago,
				$.dayText,
				$.relativeTextWeek,
				$.relativeText,
				$.monthFullOrMonthAbbr,
				$.tzCorrection,
				$.tzAbbr,
				$.dateShortWithTimeShort12,
				$.dateShortWithTimeLong12,
				$.dateShortWithTimeShort,
				$.dateShortWithTimeLong,
				$.relative,
				$.whitespace
			], i = { ...or };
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
		var cr, lr = { exports: {} }, ur = (t = (cr || (cr = 1, function(e) {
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
				}(), C = S.prototype;
				return b.prototype = C, [
					["$ms", e],
					["$s", t],
					["$m", n],
					["$H", r],
					["$W", "day"],
					["$M", a],
					["$y", s],
					["$D", c]
				].forEach(function(e) {
					C[e[1]] = function(t) {
						return this.$g(t, e[0], e[1]);
					};
				}), b.extend = function(e, t) {
					return e.$i ||= (e(t, S, b), !0), b;
				}, b.locale = y, b.isDayjs = v, b.unix = function(e) {
					return b(1e3 * e);
				}, b.en = g[h], b.Ls = g, b.p = {}, b;
			}();
		}(lr)), lr.exports)) && t.__esModule && Object.prototype.hasOwnProperty.call(t, "default") ? t.default : t;
		let dr = (e) => typeof e == "string", ei = (e, t) => e.format(t), ti = {
			isString: dr,
			strLen: (e) => dr(e) ? e.length : 0,
			isEmail: (e) => !!dr(e) && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(e),
			isPhone: (e) => !!dr(e) && (e.substring(0, 2) === "+1" && (e = e.substring(2)), /^\d{10}$/.test(e.replace(/\D/g, ""))),
			isNull: (e) => e === null,
			isCurrency: (e) => /(?=.*?\d)^\$?(([1-9]\d{0,2}(,\d{3})*)|\d+)?(\.\d{1,2})?$/.test(e),
			now: () => ur(),
			dateFormat: ei,
			year: (e) => ei(e, "YYYY"),
			date: (e) => ei(e, "YYYY-MM-DD"),
			string: (e) => e == null || e.toString === void 0 ? "" : e.toString(),
			int: (e) => parseInt(e)
		}, ni = {
			strtolower: rt,
			strtoupper: it,
			explode: ce,
			strlen: nt,
			strstr: ot,
			stristr: st,
			substr: at,
			implode: dt,
			count: ut,
			array_intersect: (...e) => nn.getEvaluator()(null, ...e),
			date: rn,
			strtotime: sr
		};
		e.AbstractProvider = N, e.ArrayAdapter = ae, e.ArrayProvider = class extends N {
			getFunctions() {
				return [
					en,
					tn,
					nn
				];
			}
		}, e.BasicProvider = class extends N {
			getFunctions() {
				return [se];
			}
		}, e.CacheItem = A, e.CompileRuntime = ni, e.Compiler = ne, e.DateProvider = class extends N {
			getFunctions() {
				return [new j("date", function(e, t) {
					let n = "";
					return t && (n = `, ${t}`), `__runtime.date(${e}${n})`;
				}, function(e, t, n) {
					return rn(t, n);
				}), new j("strtotime", function(e, t) {
					let n = "";
					return t && (n = `, ${t}`), `__runtime.strtotime(${e}${n})`;
				}, function(e, t, n) {
					return sr(t, n);
				})];
			}
		}, e.Expression = re, e.ExpressionFunction = j, e.ExpressionLanguage = n, e.IGNORE_UNKNOWN_FUNCTIONS = 2, e.IGNORE_UNKNOWN_VARIABLES = 1, e.Node = v, e.OPERATOR_LEFT = 1, e.OPERATOR_RIGHT = 2, e.ParsedExpression = k, e.Parser = O, e.StringProvider = class extends N {
			getFunctions() {
				return [
					new j("strtolower", (e) => "__runtime.strtolower(" + e + ")", (e, t) => rt(t)),
					new j("strtoupper", (e) => "__runtime.strtoupper(" + e + ")", (e, t) => it(t)),
					new j("explode", (e, t, n = "null") => `__runtime.explode(${e}, ${t}, ${n})`, (e, t, n, r = null) => ce(t, n, r)),
					new j("strlen", function(e) {
						return `__runtime.strlen(${e})`;
					}, function(e, t) {
						return nt(t);
					}),
					new j("strstr", function(e, t, n) {
						let r = "";
						return n && (r = `, ${n}`), `__runtime.strstr(${e}, ${t}${r})`;
					}, function(e, t, n, r) {
						return ot(t, n, r);
					}),
					new j("stristr", function(e, t, n) {
						let r = "";
						return n && (r = `, ${n}`), `__runtime.stristr(${e}, ${t}${r})`;
					}, function(e, t, n, r) {
						return st(t, n, r);
					}),
					new j("substr", function(e, t, n) {
						let r = "";
						return n && (r = `, ${n}`), `__runtime.substr(${e}, ${t}${r})`;
					}, function(e, t, n, r) {
						return at(t, n, r);
					})
				];
			}
		}, e.SyntaxError = i, e.Token = o, e.TokenStream = a, e.default = n, e.defaultCustomFunctions = ti, e.tokenize = s, Object.defineProperty(e, "__esModule", { value: !0 });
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
function g(e, t, n) {
	return function(e, t) {
		if (t.formatting !== "number") return typeof e == "number" || typeof e == "string" ? e : "";
		let n = e;
		Array.isArray(n) && (n = n.reduce((e, t) => e + Number(t || 0), 0));
		let r = typeof t.decimals == "number" ? t.decimals : 0, i = Number(n || 0).toFixed(r);
		return `${t.prefix || ""}${i}${t.suffix || ""}`;
	}(function() {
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
var _ = "formie:field:phone-country:change";
function v(e) {
	return typeof e == "boolean" ? e ? "1" : "" : String(e);
}
function y(e, t) {
	return t.reduce((e, t) => e && typeof e == "object" && !Array.isArray(e) ? e[t] : void 0, e);
}
function b(e, t, n = !1) {
	let r = [e];
	for (let e of t) r = r.flatMap((t) => Array.isArray(t) ? t.map((t) => y(t, [e])) : [y(t, [e])]);
	let i = r.flatMap((e) => Array.isArray(e) ? e : [e]).map((e) => n && e == null ? "" : e).filter((e) => e != null && typeof e != "object").map(v);
	return t.length > 0 || Array.isArray(r[0]) ? i : i[0] ?? "";
}
function x(e, t) {
	let [n, ...r] = String(t || "").split(".").filter(Boolean), i = n ? e.definition.pages.flatMap((e) => e.rows.flatMap((e) => e.fields)).find((e) => e.handle === n) : void 0;
	return i ? {
		found: !0,
		value: b(e.values[i.id], r)
	} : {
		found: !1,
		value: ""
	};
}
function S(e, t, n) {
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
function C(e, t) {
	let n = (Array.isArray(e) ? e : [e]).map((e) => {
		let n = e && typeof e == "object" && "id" in e ? e.id : e;
		return n == null ? "" : t[String(n)] ?? "";
	}).filter((e) => e !== "");
	return n.length > 1 ? n : n[0] ?? null;
}
var ee = {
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
}, w = (e) => ({
	value: null,
	diagnostics: [{ code: e }]
}), T = (e) => typeof e == "number" && !Number.isFinite(e) ? null : e == null ? "" : [
	"string",
	"number",
	"boolean"
].includes(typeof e) ? String(e) : null, E = (e) => e.replace(/^[ \t\r\n\v\f]+|[ \t\r\n\v\f]+$/g, ""), D = (e) => e == null || typeof e == "string" && E(e) === "";
function te(e) {
	if (!["number", "string"].includes(typeof e) || !/^[+-]?(?:[0-9]+(?:\.[0-9]*)?|\.[0-9]+)(?:[eE][+-]?[0-9]+)?$/.test(E(String(e)))) return null;
	let t = Number(e);
	return Number.isFinite(t) ? t : null;
}
function O(e, t) {
	if (t === "text") return T(e);
	if (t === "number") return te(e);
	if (t === "boolean") {
		if (typeof e == "boolean") return e;
		let t = E(T(e) ?? "").toLowerCase();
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
			if (O(i, "date") === null || O(a, "time") === null) return null;
			let e = String(n.timezone ?? "UTC");
			if (/^(Z|[+-][0-9]{2}:[0-9]{2})$/.test(e)) return O(`${i}T${a}${e}`, "datetime");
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
function ne(e) {
	return e && typeof e == "object" ? Object.values(e).flatMap(ne) : [e];
}
function re(e, t, n, r = "text") {
	if (!ee.operators[e]?.includes(r)) return w("unsupportedOperator");
	if (e === "empty" || e === "notEmpty") {
		if (t && typeof t == "object" && !Array.isArray(t) && ![
			"collection",
			"date",
			"time",
			"datetime"
		].includes(r)) return w("invalidValue");
		let n = t == null || typeof t == "object" && !!t && Object.keys(t).length === 0 || typeof t == "string" && E(t) === "";
		return {
			value: e === "empty" ? n : !n,
			diagnostics: []
		};
	}
	if (r === "collection") {
		if (t != null && typeof t != "object") return w("invalidValue");
		let r = ne(t ?? []), i = Array.isArray(n) ? n : [n];
		if ([...r, ...i].some((e) => T(e) === null)) return w("invalidValue");
		let a = r.some((e) => i.some((t) => T(e) === T(t)));
		return {
			value: ["!=", "notContains"].includes(e) ? !a : a,
			diagnostics: []
		};
	}
	if (r === "number" && ["=", "!="].includes(e) && (D(t) || D(n))) {
		let i = D(t) ? n : t;
		return !D(i) && O(i, r) === null ? w("invalidValue") : {
			value: (D(t) && D(n)) === (e === "="),
			diagnostics: []
		};
	}
	let i = O(t, r), a = O(n, r);
	if (i === null || a === null) return w("invalidValue");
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
function k(e, t) {
	let n = function(e, t) {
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
		} : w("invalidSchema");
	}(e.conditionRule, t.map((e) => typeof e == "boolean" ? {
		value: e,
		diagnostics: []
	} : e)), r = n.value === !0;
	return {
		finalResult: r,
		shouldHide: ["show", "enable"].includes(e.showRule) ? !r : r,
		evaluation: n
	};
}
var ie = /* @__PURE__ */ new Map();
async function ae(e, t, n = {}) {
	let r = n.profile ?? "same-origin-browser", i = j(e, n, t.headers), a = await fetch(e, {
		...t,
		headers: i,
		credentials: r === "cross-origin-public" ? "omit" : "same-origin"
	}), o = new URL(e, typeof location > "u" ? "http://localhost" : location.href).origin, s = a.headers.get("X-Formie-Session");
	return r === "cross-origin-public" && s && ie.set(o, s), a;
}
var A = () => {};
async function oe(e = {}) {
	let t = Symbol.for("verbb.formie.uploadSession"), n = globalThis, r = n[t] ??= {
		started: !1,
		tail: Promise.resolve()
	};
	if ((e.profile ?? "same-origin-browser") !== "same-origin-browser" || r.started) return A;
	let i = A, a = r.tail;
	if (r.tail = new Promise((e) => {
		i = e;
	}), await a, r.started) return i(), A;
	let o = !1;
	return (e) => {
		o || (o = !0, r.started ||= e, i());
	};
}
function j(e, t = {}, n) {
	let r = t.profile ?? "same-origin-browser";
	if (!["same-origin-browser", "cross-origin-public"].includes(r)) throw Error("Client-rendered forms require a public browser profile. Use administrative API mutations for trusted administration.");
	let i = new Headers(n);
	i.set("X-Formie-Profile", r);
	let a = new URL(e, typeof location > "u" ? "http://localhost" : location.href).origin;
	if (r === "cross-origin-public") {
		let e = t.publicSession ?? ie.get(a);
		e && i.set("X-Formie-Session", e);
	}
	return i;
}
var M = (() => {
	if (typeof Intl > "u") return null;
	let e = Intl.Segmenter;
	if (!e) return null;
	try {
		return new e(void 0, { granularity: "grapheme" });
	} catch {
		return null;
	}
})(), N = /[^\s\u0085]+/gu, se = (() => {
	try {
		return /* @__PURE__ */ RegExp("(?:\\p{Regional_Indicator}{2}|\\p{Extended_Pictographic}[\\p{Emoji_Modifier}\\p{M}\\u{E0020}-\\u{E007F}]*(?:\\u{200D}\\p{Extended_Pictographic}[\\p{Emoji_Modifier}\\p{M}\\u{E0020}-\\u{E007F}]*)*|[\\s\\S])\\p{M}*", "gu");
	} catch {
		return null;
	}
})();
function ce(e) {
	return typeof DOMParser < "u" ? new DOMParser().parseFromString(e, "text/html").body.textContent || "" : e.replace(/<[^>]*>/g, "");
}
function le(e) {
	let t = ce(e), n = function(e) {
		return ce(e).replace(/[\s\u0085]+/g, " ").trim();
	}(e);
	return {
		graphemeCount: M ? Array.from(M.segment(t)).length : se ? t.match(se)?.length || 0 : Array.from(t).length,
		wordCount: function(e) {
			return e.match(N)?.length || 0;
		}(n)
	};
}
var ue = /* @__PURE__ */ new Map();
function de(e, t, n = {}) {
	let r = n.empty ?? (e == null || e === !1 || typeof e == "string" && e.trim() === "" || Array.isArray(e) && e.length === 0), i = n.label ?? "This field", a = (e, n) => t.messages?.[e] ?? t.message ?? n;
	if (t.type === "required") return r ? a("required", `${i} cannot be blank.`) : null;
	if (r) return null;
	if (t.type === "email") return typeof e == "string" && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(e) ? null : a("email", `${i} is not a valid email address.`);
	if (t.type === "number") {
		let n = te(e);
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
		let n = le(String(e)), r = (e) => e === "words" ? n.wordCount : n.graphemeCount, o = (e) => e === "words" ? "Words" : "Characters";
		return typeof t.min == "number" && t.min > 0 && r(t.minType) < t.min ? a(`min${o(t.minType)}`, `${i} must be no less than ${t.min} ${o(t.minType).toLowerCase()}.`) : typeof t.max == "number" && t.max > 0 && r(t.maxType) > t.max ? a(`max${o(t.maxType)}`, `${i} must be no greater than ${t.max} ${o(t.maxType).toLowerCase()}.`) : null;
	}
	if (t.type === "minmaxOptions" && Array.isArray(e)) {
		if (t.min != null && e.length < t.min) return a("minOptions", `Please select at least ${t.min} options.`);
		if (t.max != null && e.length > t.max) return a("maxOptions", `Please select no more than ${t.max} options.`);
	}
	return ue.get(t.type)?.(e, t, n) ?? null;
}
function et(e) {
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
var P = { username: "user:name" };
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
		P[`${e}.${t}`] = `${e}:${t}`;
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
		P[e + t] = `${e}:${t[0].toLowerCase()}${t.slice(1)}`;
	});
}), Object.entries({
	dateUs: "m/d/Y",
	dateInt: "d/m/Y",
	time12: "h:i a",
	time24: "H:i"
}).forEach(([e, t]) => {
	P[e] = `timestamp;transform=format;preset=custom;pattern=${encodeURIComponent(t)}`;
});
function tt(e) {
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
	i = (Object.prototype.hasOwnProperty.call(P, c) ? P[c] : c) + (s < 0 ? "" : i.slice(s));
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
function nt(e, t) {
	let n = tt(e);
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
export { le as _, de as a, f as c, re as d, oe as f, _ as g, j as h, x as i, h as l, p as m, k as n, nt as o, C as p, S as r, ae as s, g as t, m as u, et as v, tt as y };
