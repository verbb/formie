import { test, expect } from '@playwright/test';
import { build } from 'esbuild';
import { readFileSync } from 'node:fs';
import path from 'node:path';
import type { stripeModule } from '../../packages/formie-browser/src/js/modules/payments/stripe';
import type { BrowserModuleInstance, ModuleSetupContext } from '../../packages/formie-browser/src/js/contracts/modules';

// A promotion code lowers the amount on the server (#2808). Stripe refuses to confirm a PaymentIntent whose amount differs
// from the Elements group's, so the Payment Element takes the PaymentIntent's amount before it's confirmed.
declare global {
    interface Window {
        stripePromotions: { stripeModule: typeof stripeModule };
        stripeTest: {
            setup: () => Promise<BrowserModuleInstance>;
            confirm: (data: Record<string, unknown>) => Promise<void>;
            calls: { call: string; amount?: unknown }[];
            submitError: string | null;
            submitted: Record<string, string>[];
        };
    }
}

let script: string;

test.beforeAll(async () => {
    const imports = JSON.parse(readFileSync('packages/formie-browser/package.json', 'utf8')).imports;
    const result = await build({
        stdin: {
            contents: `export { stripeModule } from './packages/formie-browser/src/js/modules/payments/stripe';`,
            resolveDir: process.cwd(),
        },
        bundle: true,
        format: 'iife',
        globalName: 'stripePromotions',
        write: false,
        loader: { '.css': 'text' },
        alias: Object.fromEntries(Object.entries(imports).map(([key, value]) => [
            key.replace('/*', ''),
            path.resolve('packages/formie-browser', (typeof value === 'string' ? value : (value as { default: string }).default).replace('/*', '')),
        ])),
    });
    script = result.outputFiles[0].text;
});

test.beforeEach(async ({ page }) => {
    await page.setContent(`<form action="https://payments.example.test/submit">
        <div data-formie-field data-formie-field-handle="payment" data-formie-field-type="payment">
            <div data-formie-field-control>
                <div data-formie-stripe-elements-placeholder></div>
                <div data-formie-stripe-elements></div>
                <input type="hidden" name="fields[payment][stripePaymentIntentId]">
            </div>
        </div>
    </form>`);

    // Stripe.js stand-in that records each call in order, with the amount the Elements group holds when it's confirmed.
    await page.addScriptTag({ content: `
        window.Stripe = function () {
            var amount;
            return {
                elements: function (options) {
                    amount = options.amount;
                    window.stripeTest.calls.push({ call: 'elements', amount: amount });
                    return {
                        create: function () { return { mount: function () {}, destroy: function () {} }; },
                        update: function (options) {
                            amount = options.amount;
                            window.stripeTest.calls.push({ call: 'update', amount: options.amount });
                        },
                        submit: function () {
                            window.stripeTest.calls.push({ call: 'submit' });
                            return Promise.resolve(window.stripeTest.submitError ? { error: { message: window.stripeTest.submitError } } : {});
                        },
                    };
                },
                confirmPayment: function () {
                    window.stripeTest.calls.push({ call: 'confirmPayment', amount: amount });
                    return Promise.resolve({ paymentIntent: { id: 'pi_2808' } });
                },
            };
        };
    ` });
    await page.addScriptTag({ content: script });
    await page.evaluate(() => {
        const form = document.querySelector('form')!;

        window.stripeTest = {
            calls: [],
            submitError: null,
            submitted: [],
            setup: async () => {
                const context = {
                    formId: 'issue-2808',
                    form,
                    root: form,
                    target: form.querySelector<HTMLElement>('[data-formie-field-handle="payment"]')!,
                    scope: 'field',
                    state: {},
                    surface: 'server-rendered',
                    entryKey: 'payment',
                    options: {
                        handle: 'stripe',
                        publishableKey: 'pk_test_2808',
                        paymentType: 'single',
                        amountType: 'fixed',
                        currencyType: 'fixed',
                        initialPaymentInformation: { amount: 2500, currency: 'aud' },
                    },
                    on: () => () => {},
                    emit: async () => {},
                } as unknown as ModuleSetupContext;

                return (await window.stripePromotions.stripeModule.setup(context))!;
            },
            // Replays the server's request to confirm the PaymentIntent.
            confirm: async (data) => {
                form.dispatchEvent(new CustomEvent('formie:payment:stripe:confirm', { bubbles: true, detail: { data: { clientSecret: 'pi_2808_secret', ...data } } }));
                await new Promise((resolve) => setTimeout(resolve, 50));
            },
        };

        // Capture the internal resubmit instead of navigating.
        form.requestSubmit = () => {
            window.stripeTest.submitted.push(Object.fromEntries(new FormData(form)) as Record<string, string>);
        };
    });
});

test('a discounted PaymentIntent is confirmed at its own amount', async ({ page }) => {
    const result = await page.evaluate(async () => {
        await window.stripeTest.setup();
        await window.stripeTest.confirm({ amount: 2000 });

        return window.stripeTest;
    });

    expect(result.calls).toEqual([
        { call: 'elements', amount: 2500 },
        { call: 'update', amount: 2000 },
        { call: 'submit' },
        { call: 'confirmPayment', amount: 2000 },
    ]);
    expect(result.submitted).toHaveLength(1);
    expect(result.submitted[0]['fields[payment][stripePaymentIntentId]']).toBe('pi_2808');
});

test('a PaymentIntent at the form’s amount is confirmed as before', async ({ page }) => {
    const result = await page.evaluate(async () => {
        await window.stripeTest.setup();
        await window.stripeTest.confirm({ amount: 2500 });
        await window.stripeTest.confirm({ clientSecret: 'pi_2808_secret_2' });

        return window.stripeTest;
    });

    expect(result.calls).toEqual([
        { call: 'elements', amount: 2500 },
        { call: 'confirmPayment', amount: 2500 },
        { call: 'confirmPayment', amount: 2500 },
    ]);
    expect(result.submitted).toHaveLength(2);
});

test('the payment isn’t confirmed when Stripe rejects the new amount', async ({ page }) => {
    const result = await page.evaluate(async () => {
        await window.stripeTest.setup();
        window.stripeTest.submitError = 'This payment method can’t be used for this amount.';
        await window.stripeTest.confirm({ amount: 2000 });

        return window.stripeTest;
    });

    expect(result.calls.map((call) => call.call)).toEqual(['elements', 'update', 'submit']);
    expect(result.submitted).toEqual([]);
});
