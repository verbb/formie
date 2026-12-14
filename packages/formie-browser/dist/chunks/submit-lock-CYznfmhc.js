//#region src/js/utils/submit-lock.ts
var e = "[data-formie-action]", t = "data-formie-was-disabled";
function n(e) {
	return e.matches("[data-formie-action]") && e.closest("form")?.getAttribute("data-formie-loading") === "true";
}
//#endregion
export { t as n, n as r, e as t };
