function e(e) {
	return e.replace(/^\{field:/, "").replace(/^\{/, "").replace(/\}$/, "").trim().replace(/\]/g, "").split("[").join(".").replace(/\.+/g, ".").replace(/^\./, "").replace(/\.$/, "");
}
function t(t) {
	let n = e(t).split(".").filter(Boolean);
	if (!n.length) return "";
	let [r, ...i] = n;
	return `fields[${r}]${i.map((e) => `[${e}]`).join("")}`;
}
function n(e) {
	let t = String(e || "").trim().match(/^fields\[([^\]]+)\](.*)$/);
	if (!t) return "";
	let n = t[1] || "", r = t[2] || "";
	return [n, ...Array.from(r.matchAll(/\[([^\]]+)\]/g)).map((e) => e[1] || "").filter(Boolean)].join(".");
}
export { n, e as r, t };
