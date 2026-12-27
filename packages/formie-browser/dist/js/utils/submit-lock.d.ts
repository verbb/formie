export declare const ACTION_SELECTOR = "[data-formie-action]";
export declare const LOCKED_DISABLED_ATTR = "data-formie-was-disabled";
/**
 * Whether a running submission is holding this button disabled. Until it finishes, the button's `disabled`
 * attribute belongs to the lock, so its own state has to be read from and written to `LOCKED_DISABLED_ATTR`.
 */
export declare function isSubmitLocked(control: Element): boolean;
//# sourceMappingURL=submit-lock.d.ts.map