import { describe, expect, it } from 'vitest';

import {
    getNotificationRecipientErrors,
    hasRecipientEmails,
    normalizeNotificationRecipients,
} from './notificationRecipients';

const t = (message, params = {}) => {
    return message.replace(/\{(\w+)\}/g, (match, key) => { return params[key] ?? match; });
};

const row = (email) => { return { email, field: '{field:team}', condition: '=', value: 'bronte' }; };

describe('hasRecipientEmails', () => {
    it('treats blank and whitespace as empty', () => {
        expect(hasRecipientEmails('')).toBe(false);
        expect(hasRecipientEmails('   ')).toBe(false);
        expect(hasRecipientEmails(null)).toBe(false);
        expect(hasRecipientEmails('office@example.test')).toBe(true);
        expect(hasRecipientEmails('{field:email}')).toBe(true);
    });
});

describe('getNotificationRecipientErrors', () => {
    it('requires Recipient Emails without conditions', () => {
        expect(getNotificationRecipientErrors({ recipients: 'email', to: '' }, t)).toEqual({
            to: ['Recipient Emails cannot be blank.'],
        });
        expect(getNotificationRecipientErrors({ recipients: 'email', to: 'office@example.test' }, t)).toEqual({});
    });

    it('accepts conditions, emails or both when sending always', () => {
        expect(getNotificationRecipientErrors({ recipients: 'conditions', toMode: 'always', to: '', toConditions: [row('a@example.test')] }, t)).toEqual({});
        expect(getNotificationRecipientErrors({ recipients: 'conditions', toMode: 'always', to: 'office@example.test', toConditions: [] }, t)).toEqual({});
    });

    it('needs a condition or emails when sending always', () => {
        expect(getNotificationRecipientErrors({ recipients: 'conditions', toMode: 'always', to: '', toConditions: [row('  ')] }, t)).toEqual({
            toConditions: ['Add a recipient condition, or enter Recipient Emails.'],
        });
    });

    it('needs emails for the fallback', () => {
        expect(getNotificationRecipientErrors({ recipients: 'conditions', toMode: 'fallback', to: '', toConditions: [row('a@example.test')] }, t)).toEqual({
            to: ['Enter the emails to send to when no condition matches.'],
        });
    });

    it('reads conditions saved in the older wrapped format', () => {
        expect(getNotificationRecipientErrors({ recipients: 'conditions', toMode: 'always', to: '', toConditions: { toRecipients: [row('a@example.test')] } }, t)).toEqual({});
    });
});

describe('normalizeNotificationRecipients', () => {
    it('opens conditional notifications saved without a mode with no Recipient Emails', () => {
        // Those emails were never sent to, so they mustn't start sending once the notification is applied.
        expect(normalizeNotificationRecipients({ recipients: 'conditions', toMode: null, to: 'stale@example.test' })).toEqual({
            recipients: 'conditions', toMode: 'always', to: '',
        });
    });

    it('keeps a chosen mode and its emails', () => {
        const values = { recipients: 'conditions', toMode: 'fallback', to: 'office@example.test' };

        expect(normalizeNotificationRecipients(values)).toEqual(values);
    });

    it('defaults the mode for email-only and new notifications', () => {
        expect(normalizeNotificationRecipients({ recipients: 'email', to: 'office@example.test' })).toEqual({
            recipients: 'email', to: 'office@example.test', toMode: 'always',
        });
        expect(normalizeNotificationRecipients({})).toEqual({ recipients: 'email', toMode: 'always' });
    });
});
