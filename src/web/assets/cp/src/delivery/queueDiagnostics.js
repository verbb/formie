const deliveryAttemptPattern = /"deliveryAttemptUid"\s*:\s*"([a-f0-9-]{36})"/i;
const errorAttemptPattern = /Delivery attempt: ([a-f0-9-]{36})\./i;

export function failedDeliveryAttemptUid(detail) {
    // Craft applies this class to the status and error cells for failed jobs,
    // which avoids coupling the bridge to a translated status label.
    if (!detail?.querySelector('td.error')) {
        return null;
    }

    const code = detail.querySelector('pre code');
    const uid = code?.textContent.match(deliveryAttemptPattern)?.[1];

    if (uid) {
        return uid;
    }

    // Jobs queued in the older format store submission and notification IDs,
    // so Job Data has no locator. The delivery attempt they resolve when they
    // run is named in their error instead. Only trust it on Formie's own jobs.
    if (!detail.querySelector('td > code')?.textContent.trim().startsWith('verbb\\formie\\jobs\\')) {
        return null;
    }

    for (const cell of detail.querySelectorAll('td.error')) {
        const match = cell.textContent.match(errorAttemptPattern);

        if (match) {
            return match[1];
        }
    }

    return null;
}
