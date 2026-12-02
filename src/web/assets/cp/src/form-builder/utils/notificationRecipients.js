// Recipient Emails, the Conditional Recipients lightswitch (`recipients`), how the two combine
// (`toMode`) and the condition rows (`toConditions`). The schema engine can only make a field
// required all the time, so the notification editor checks these together before applying.

export const TO_MODE_ALWAYS = 'always';
export const TO_MODE_FALLBACK = 'fallback';

export function hasRecipientEmails(value) {
    return String(value ?? '').trim() !== '';
}

function conditionRows(toConditions) {
    // Older notifications wrap the rows in `toRecipients`.
    const rows = Array.isArray(toConditions) ? toConditions : toConditions?.toRecipients;

    return Array.isArray(rows) ? rows : [];
}

export function getNotificationRecipientErrors(values, t) {
    const to = values?.to;

    if (values?.recipients !== 'conditions') {
        return hasRecipientEmails(to) ? {} : {
            to: [t('{attribute} cannot be blank.', { attribute: t('Recipient Emails') })],
        };
    }

    if (values.toMode === TO_MODE_FALLBACK) {
        return hasRecipientEmails(to) ? {} : {
            to: [t('Enter the emails to send to when no condition matches.')],
        };
    }

    const hasRow = conditionRows(values.toConditions).some((row) => { return hasRecipientEmails(row?.email); });

    return hasRow || hasRecipientEmails(to) ? {} : {
        toConditions: [t('Add a recipient condition, or enter Recipient Emails.')],
    };
}

export function normalizeNotificationRecipients(values) {
    const next = { recipients: 'email', ...(values || {}) };

    // Conditional notifications saved before the mode existed never sent to Recipient Emails.
    // Open them empty so applying the notification can't start sending to an old address.
    if (next.recipients === 'conditions' && !next.toMode) {
        next.to = '';
    }

    next.toMode ||= TO_MODE_ALWAYS;

    return next;
}
