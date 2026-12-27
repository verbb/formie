import { t } from "./api-_zNZ2OqT.js";
import { s } from "./event-names-so_z5rHR.js";
import { i } from "./scripts-BIizDW33.js";
// src/js/modules/payments/paddle.ts
var r = "FORMIE_PADDLE_SCRIPT", n = s("paddle", "initialize"), a = t({
	moduleId: "formie:paddle",
	defaultRequiredInputSuffixes: ["paddleCheckoutData"],
	load: async () => null,
	setup: async (t) => {
		let { services: s } = t;
		t.target;
		let a = t.options.provider, o = a.clientSideToken;
		if (!o?.trim()) return s.addError("Missing clientSideToken for Paddle."), {};
		let e;
		try {
			(e = await i("Paddle", {
				id: r,
				src: "https://cdn.paddle.com/paddle/v2/paddle.js"
			})).Environment.set(a.environment || "production");
		} catch (t) {
			return s.addError(t instanceof Error ? t.message : "Failed to load Paddle SDK."), {};
		}
		e.Initialize({
			token: o,
			checkout: { settings: {
				displayMode: "overlay",
				variant: "multi-page"
			} },
			eventCallback: (t) => {
				t.name === "checkout.completed" && (s.updateInputs("paddleCheckoutInit", ""), s.updateInputs("paddleCheckoutData", JSON.stringify(t.data || {})), setTimeout(() => {
					e.Checkout.close(), s.triggerSubmit();
				}, 500));
			}
		});
		let c = (t) => {
			if (!t?.transactionId) return s.addError("Missing Paddle checkout transaction."), !1;
			try {
				s.releaseSubmitLoading(), e.Checkout.open(t);
			} catch (t) {
				return s.addError(t instanceof Error ? t.message : "Unable to open Paddle checkout."), !1;
			}
			return !0;
		}, l = s.events.onForm(n, ((t) => {
			c(t.detail?.data);
		}));
		return { destroy: () => {
			l();
		} };
	},
	onAfterSubmit: async ({ services: t }) => {
		t.updateInputs("paddleCheckoutInit", "true"), t.updateInputs("paddleCheckoutData", "");
	}
});
export { a as paddleModule };
