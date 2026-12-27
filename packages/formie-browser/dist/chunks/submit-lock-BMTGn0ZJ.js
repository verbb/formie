var e = "[data-formie-action]", t = "data-formie-was-disabled";
function n(e) {
	return e.matches("[data-formie-action]") && e.closest("form")?.getAttribute("data-formie-loading") === "true";
}
export { t as n, n as r, e as t };
