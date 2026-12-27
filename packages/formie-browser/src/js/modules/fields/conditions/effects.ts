import { getThemeClasses } from '#theme/theme-classes';
import { isSubmitLocked, LOCKED_DISABLED_ATTR } from '#utils/submit-lock';

const CONDITION_DISABLED_ATTR = 'data-formie-conditions-disabled';
const PRESERVED_DISABLED_ATTR = 'data-formie-preserve-disabled';
const CONDITIONAL_HIDDEN_ATTR = 'data-formie-conditionally-hidden';
const PAGE_HIDDEN_ATTR = 'data-formie-page-hidden';
const CP_MUTED_CLASS = 'fui-cp-muted-conditional-field';
const CP_MUTED_EXPANDED_CLASS = 'fui-cp-muted-conditional-field--expanded';
const CP_MUTED_ATTR = 'data-formie-cp-muted';
const ROW_HIDDEN_ATTR = 'data-formie-row-hidden';
const FIELD_COUNT_ATTR = 'data-formie-field-count';
const ROW_SELECTOR = '[data-formie-row], [data-formie-subfield-row], [data-formie-nested-field-row]';
const FIELD_SELECTOR = ':scope > [data-formie-field]';

function clearConditionNodeValues(node: Element): void {
    node.querySelectorAll('input, select, textarea').forEach((element) => {
        if (!(element instanceof HTMLInputElement) &&
            !(element instanceof HTMLSelectElement) &&
            !(element instanceof HTMLTextAreaElement)) {
            return;
        }

        if (element instanceof HTMLInputElement) {
            if (element.type === 'checkbox' || element.type === 'radio') {
                element.checked = false;
            } else if (element.type !== 'hidden') {
                element.value = '';
            }
        }

        if (element instanceof HTMLSelectElement) {
            if (element.multiple) {
                Array.from(element.options).forEach((option) => {
                    option.selected = false;
                });
            } else {
                // Selects the empty placeholder option when there is one, otherwise leaves nothing selected.
                element.value = '';
            }
        }

        if (element instanceof HTMLTextAreaElement) {
            element.value = '';
        }
    });

    node.dispatchEvent(new CustomEvent('formie:field:clear', { bubbles: true }));
}

function setVisibilityState(node: Element, hidden: boolean): boolean {
    // Navigation owns page-hidden. A matching condition must not reveal an
    // inactive page, or clear its values just because the visitor moved on.
    const hiddenAttr = CONDITIONAL_HIDDEN_ATTR;
    const hiddenClasses = getThemeClasses(node, 'conditionalHidden');
    const wasHidden = node.hasAttribute(hiddenAttr);

    if (hidden) {
        if (!wasHidden) {
            node.setAttribute(hiddenAttr, 'true');
        }

        node.classList.add(...hiddenClasses);
    } else {
        if (wasHidden) {
            node.removeAttribute(hiddenAttr);
        }

        node.classList.remove(...hiddenClasses);
    }

    return wasHidden !== hidden;
}

const SUBMIT_CONTROL_SELECTOR = 'button[type="submit"], button[data-formie-action], input[type="submit"]';

function syncControlDisabledState(control: Element, hidden: boolean): void {
    if (!(control instanceof HTMLButtonElement || control instanceof HTMLInputElement)) {
        return;
    }

    // Conditions can settle while a submission has every button disabled. Work on the state the button
    // returns to, so the lock isn't mistaken for the button's own state or released early.
    const disabledAttr = isSubmitLocked(control) ? LOCKED_DISABLED_ATTR : 'disabled';

    if (hidden) {
        if (!control.hasAttribute(CONDITION_DISABLED_ATTR)) {
            if (control.hasAttribute(disabledAttr)) {
                control.setAttribute(PRESERVED_DISABLED_ATTR, 'true');
            }

            control.setAttribute(CONDITION_DISABLED_ATTR, 'true');
        }

        control.setAttribute(disabledAttr, 'true');
        return;
    }

    if (!control.hasAttribute(CONDITION_DISABLED_ATTR)) {
        return;
    }

    if (control.hasAttribute(PRESERVED_DISABLED_ATTR)) {
        control.setAttribute(disabledAttr, 'true');
        control.removeAttribute(PRESERVED_DISABLED_ATTR);
    } else {
        control.removeAttribute(disabledAttr);
    }

    control.removeAttribute(CONDITION_DISABLED_ATTR);
}

function syncDisabledState(node: Element, hidden: boolean): void {
    if (node.matches(SUBMIT_CONTROL_SELECTOR)) {
        syncControlDisabledState(node, hidden);
    }

    node.querySelectorAll(SUBMIT_CONTROL_SELECTOR).forEach((control) => {
        syncControlDisabledState(control, hidden);
    });

    node.querySelectorAll('input, textarea, select').forEach((input) => {
        if (hidden) {
            if (!input.hasAttribute(CONDITION_DISABLED_ATTR)) {
                if (input.hasAttribute('disabled')) {
                    input.setAttribute(PRESERVED_DISABLED_ATTR, 'true');
                }

                input.setAttribute(CONDITION_DISABLED_ATTR, 'true');
            }

            input.setAttribute('disabled', 'true');
            return;
        }

        if (!input.hasAttribute(CONDITION_DISABLED_ATTR)) {
            return;
        }

        if (input.hasAttribute(PRESERVED_DISABLED_ATTR)) {
            input.setAttribute('disabled', 'true');
            input.removeAttribute(PRESERVED_DISABLED_ATTR);
        } else {
            input.removeAttribute('disabled');
        }

        input.removeAttribute(CONDITION_DISABLED_ATTR);
    });
}

function isFieldVisible(field: Element): boolean {
    return !field.hasAttribute(CONDITIONAL_HIDDEN_ATTR)
        && !field.hasAttribute(PAGE_HIDDEN_ATTR)
        && !field.hasAttribute(ROW_HIDDEN_ATTR)
        && !field.hasAttribute('hidden');
}

function syncRowState(row: Element): void {
    const hiddenClasses = getThemeClasses(row, 'rowHidden');
    const directFields = Array.from(row.querySelectorAll(FIELD_SELECTOR));
    const visibleFieldCount = directFields.filter((field) => {
        return isFieldVisible(field);
    }).length;

    if (visibleFieldCount > 0) {
        const visibleCount = String(visibleFieldCount);

        if (row.getAttribute(FIELD_COUNT_ATTR) !== visibleCount) {
            row.setAttribute(FIELD_COUNT_ATTR, visibleCount);
        }

        if (row.hasAttribute(ROW_HIDDEN_ATTR)) {
            row.removeAttribute(ROW_HIDDEN_ATTR);
        }

        row.classList.remove(...hiddenClasses);

        return;
    }

    if (row.hasAttribute(FIELD_COUNT_ATTR)) {
        row.removeAttribute(FIELD_COUNT_ATTR);
    }

    if (!row.hasAttribute(ROW_HIDDEN_ATTR)) {
        row.setAttribute(ROW_HIDDEN_ATTR, 'true');
    }

    row.classList.add(...hiddenClasses);
}

function clearCpMutedState(node: Element): void {
    node.removeAttribute(CP_MUTED_ATTR);
    node.classList.remove(CP_MUTED_CLASS);
    node.classList.remove(CP_MUTED_EXPANDED_CLASS);
}

function clearHideState(node: Element): void {
    node.removeAttribute(CONDITIONAL_HIDDEN_ATTR);
    node.classList.remove(...getThemeClasses(node, 'conditionalHidden'));
}

function syncAncestorRows(node: Element): void {
    let currentRow = node.closest(ROW_SELECTOR);

    while (currentRow) {
        syncRowState(currentRow);
        currentRow = currentRow.parentElement?.closest(ROW_SELECTOR) || null;
    }
}

export function applyConditionVisibility(
    node: Element,
    hidden: boolean,
    clearOnHide: boolean,
    options: { displayMode?: 'hide' | 'muted'; disabledOnly?: boolean } = {},
): boolean {
    if (options.disabledOnly) {
        const changed = node.hasAttribute('data-formie-conditionally-disabled') !== hidden;
        node.toggleAttribute('data-formie-conditionally-disabled', hidden);
        syncDisabledState(node, hidden);
        if (hidden && clearOnHide && changed) clearConditionNodeValues(node);
        return changed;
    }
    if (options.displayMode === 'muted') {
        return applyMutedConditionVisibility(node, hidden);
    }

    let stateChanged = false;

    if (node.hasAttribute(CP_MUTED_ATTR)
        || node.classList.contains(CP_MUTED_CLASS)
        || node.classList.contains(CP_MUTED_EXPANDED_CLASS)) {
        clearCpMutedState(node);
        stateChanged = true;
    }

    stateChanged = setVisibilityState(node, hidden) || stateChanged;

    syncDisabledState(node, hidden);
    syncAncestorRows(node);

    if (hidden && clearOnHide && stateChanged) {
        clearConditionNodeValues(node);
    }

    return stateChanged;
}

function applyMutedConditionVisibility(node: Element, hidden: boolean): boolean {
    let stateChanged = false;

    if (hidden) {
        if (node.hasAttribute(CONDITIONAL_HIDDEN_ATTR)
            || node.hasAttribute(PAGE_HIDDEN_ATTR)) {
            clearHideState(node);
            stateChanged = true;
        }

        if (!node.hasAttribute(CP_MUTED_ATTR)) {
            node.setAttribute(CP_MUTED_ATTR, 'true');
            stateChanged = true;
        }

        if (!node.classList.contains(CP_MUTED_CLASS)) {
            node.classList.add(CP_MUTED_CLASS);
            stateChanged = true;
        }
    } else {
        if (node.hasAttribute(CP_MUTED_ATTR)
            || node.classList.contains(CP_MUTED_CLASS)
            || node.classList.contains(CP_MUTED_EXPANDED_CLASS)) {
            clearCpMutedState(node);
            stateChanged = true;
        }

        if (node.hasAttribute(CONDITIONAL_HIDDEN_ATTR)
            || node.hasAttribute(PAGE_HIDDEN_ATTR)) {
            clearHideState(node);
            stateChanged = true;
        }
    }

    syncAncestorRows(node);

    return stateChanged;
}
