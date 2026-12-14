const LOADING_ATTR = 'data-formie-loading';

export const ACTION_SELECTOR = '[data-formie-action]';

// Set on a locked button that should still be disabled once the submission finishes.
export const LOCKED_DISABLED_ATTR = 'data-formie-was-disabled';

/**
 * Whether a running submission is holding this button disabled. Until it finishes, the button's `disabled`
 * attribute belongs to the lock, so its own state has to be read from and written to `LOCKED_DISABLED_ATTR`.
 */
export function isSubmitLocked(control: Element): boolean {
    return control.matches(ACTION_SELECTOR) && control.closest('form')?.getAttribute(LOADING_ATTR) === 'true';
}
