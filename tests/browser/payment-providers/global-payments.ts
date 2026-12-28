import { expect, type Page } from '@playwright/test';
import type { PaymentProvider } from './types';

// The SDK's card form, which only its own button can send. It finds its elements again with a page-wide selector.
export const FAKE_GLOBAL_PAYMENTS = `
window.GlobalPayments = {
    configure: function (options) { window.__paymentObserved = { configure: options }; },
    creditCard: {
        form: function (target, options) {
            var listeners = {};
            target.className += ' secure-payment-form';
            var number = document.createElement('div');
            number.className = options.prefix + 'card-number-target';
            target.appendChild(number);
            var found = document.querySelector('.secure-payment-form .' + options.prefix + 'card-number-target');
            var input = document.createElement('span');
            input.setAttribute('data-fake-global-payments', 'card');
            found.appendChild(input);
            var button = document.createElement('button');
            button.type = 'button';
            button.setAttribute('data-fake-global-payments', 'submit');
            button.textContent = 'Submit';
            button.addEventListener('click', function () {
                if (window.__globalPaymentsError) {
                    listeners['token-error']({ error: true, reasons: [{ code: 'INVALID_CARD_NUMBER', message: window.__globalPaymentsError }] });
                    return;
                }
                listeners['token-success']({ details: {}, paymentReference: 'PMT_parity' });
            });
            target.appendChild(button);
            return {
                on: function (name, callback) { listeners[name] = callback; },
                ready: function (callback) {
                    setTimeout(function () {
                        callback({ submit: { setText: function (text) { button.textContent = text; }, setLabel: function (label) { button.setAttribute('aria-label', label); } } });
                    }, 0);
                },
                dispose: function () {},
            };
        },
    },
};`;

const seen = new WeakMap<Page, string[][]>();

// The card form mounts with an access token from Formie, the visitor confirms the card, and submitting posts the token.
export const globalPayments: PaymentProvider = {
    name: 'GlobalPayments',
    scripts: { 'https://js.globalpay.com/**': FAKE_GLOBAL_PAYMENTS },
    prepare: async (page) => {
        const sessions: string[][] = [];
        seen.set(page, sessions);

        // Formie's own session endpoint talks to Global Payments, which the test app can't reach.
        await page.route(/payment-sessions(%2F|\/)initialize/, async (route) => {
            const body = route.request().postDataBuffer()?.toString('utf8') ?? '';
            sessions.push([...body.matchAll(/name="([^"]+)"/g)].map(([, name]) => name).sort());
            await route.fulfill({ contentType: 'application/json', body: JSON.stringify({ accessToken: 'access-parity', expiresIn: 3599 }) });
        });
    },
    mounted: async (field) => {
        await expect(field.locator('[data-fake-global-payments="card"]')).toHaveCount(1, { timeout: 15000 });
    },
    interact: async (field) => {
        await field.locator('[data-fake-global-payments="submit"]').click();
        await expect(field.locator('input[name="fields[pay][globalPaymentsTokenId]"]')).toHaveValue('PMT_parity');
    },
    submits: 1,
    observe: async (page) => ({
        ...await page.evaluate(() => (window as any).__paymentObserved ?? null),
        sessions: seen.get(page),
    }),
};
