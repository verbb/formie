import { describe, expect, it } from 'vitest';

import { failedDeliveryAttemptUid } from './queueDiagnostics';

const uid = '827ea7aa-db0c-4843-a952-642cd00bbc3b';
const legacyError = `Notification delivery failed. Open this job in Utilities → Queue Manager and select Diagnostics for more information. Delivery attempt: ${uid}.`;

// Mirrors Craft's Queue Manager job detail: the class in a `td > code` cell,
// the status and error cells marked `td.error`, and Job Data in `pre code`.
function detail({ failed = false, job = '', jobClass = 'verbb\\formie\\jobs\\SendNotification', error = '' } = {}) {
    const errorCells = failed ? [{ textContent: 'Failed' }, { textContent: error }] : [];

    return {
        querySelector(selector) {
            if (selector === 'td.error') {
                return errorCells[0] ?? null;
            }

            if (selector === 'pre code') {
                return { textContent: job };
            }

            if (selector === 'td > code') {
                return { textContent: jobClass };
            }

            return null;
        },
        querySelectorAll(selector) {
            return selector === 'td.error' ? errorCells : [];
        },
    };
}

describe('failedDeliveryAttemptUid', () => {
    it('returns the delivery locator only for failed Formie jobs', () => {
        const job = JSON.stringify({ deliveryAttemptUid: uid });

        expect(failedDeliveryAttemptUid(detail({ failed: true, job }))).toBe(uid);
        expect(failedDeliveryAttemptUid(detail({ failed: false, job }))).toBeNull();
        expect(failedDeliveryAttemptUid(detail({ failed: true, job: '{}' }))).toBeNull();
    });

    it('reads the attempt from the error of a job queued in the older format', () => {
        // Older jobs store submission and notification IDs, so Craft shows no locator in Job Data.
        const job = JSON.stringify({ description: null });

        expect(failedDeliveryAttemptUid(detail({ failed: true, job, error: legacyError }))).toBe(uid);
        expect(failedDeliveryAttemptUid(detail({ failed: false, job, error: legacyError }))).toBeNull();
    });

    it('ignores an attempt named in the error of a job from another plugin', () => {
        const job = JSON.stringify({ description: null });

        expect(failedDeliveryAttemptUid(detail({ failed: true, job, error: legacyError, jobClass: 'craft\\queue\\jobs\\ResaveElements' }))).toBeNull();
    });
});
