import { test, expect } from '@playwright/test';
import { build } from 'esbuild';
import { readFileSync } from 'node:fs';
import path from 'node:path';
import type { stripeModule } from '../../packages/formie-browser/src/js/modules/payments/stripe';
import type { BrowserModuleInstance, ModuleSetupContext } from '../../packages/formie-browser/src/js/contracts/modules';

// A Stripe Payment field limited to some payment methods, with Link and wallets hidden (#2887). The Payment Element must
// be given the same payment methods as the server's PaymentIntent, or Stripe refuses to confirm it.
declare global {
    interface Window {
        stripePaymentMethods: { stripeModule: typeof stripeModule };
        stripeTest: {
            setup: (options: Record<string, unknown>) => Promise<BrowserModuleInstance>;
            calls: { call: string; options: Record<string, unknown> }[];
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
        globalName: 'stripePaymentMethods',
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

    // Stripe.js stand-in that records the options the Elements group and Payment Element are given.
    await page.addScriptTag({ content: `
        window.Stripe = function () {
            return {
                elements: function (options) {
                    window.stripeTest.calls.push({ call: 'elements', options: options });
                    return {
                        create: function (type, options) {
                            window.stripeTest.calls.push({ call: 'create', options: options });
                            return { mount: function () {}, destroy: function () {} };
                        },
                        update: function () {},
                        submit: function () { return Promise.resolve({}); },
                    };
                },
            };
        };
    ` });
    await page.addScriptTag({ content: script });
    await page.evaluate(() => {
        const form = document.querySelector('form')!;

        window.stripeTest = {
            calls: [],
            setup: async (options) => {
                const context = {
                    formId: 'issue-2887',
                    form,
                    root: form,
                    target: form.querySelector<HTMLElement>('[data-formie-field-handle="payment"]')!,
                    scope: 'field',
                    state: {},
                    surface: 'server-rendered',
                    entryKey: 'payment',
                    options: {
                        handle: 'stripe',
                        publishableKey: 'pk_test_2887',
                        paymentType: 'single',
                        amountType: 'fixed',
                        currencyType: 'fixed',
                        initialPaymentInformation: { amount: 2500, currency: 'aud' },
                        ...options,
                    },
                    on: () => () => {},
                    emit: async () => {},
                } as unknown as ModuleSetupContext;

                return (await window.stripePaymentMethods.stripeModule.setup(context))!;
            },
        };
    });
});

const recorded = async (page: import('@playwright/test').Page) => {
    const calls = await page.evaluate(() => window.stripeTest.calls);

    return {
        elements: calls.find((call) => call.call === 'elements')?.options,
        paymentElement: calls.find((call) => call.call === 'create')?.options,
    };
};

test('the payment methods turned on in Stripe are used when none are selected', async ({ page }) => {
    await page.evaluate(() => window.stripeTest.setup({}));
    const { elements, paymentElement } = await recorded(page);

    expect(elements).toMatchObject({ amount: 2500, currency: 'aud', mode: 'payment' });
    expect(elements).not.toHaveProperty('paymentMethodTypes');
    expect(paymentElement).toEqual({});
});

test('the Payment Element offers only the selected payment methods', async ({ page }) => {
    await page.evaluate(() => window.stripeTest.setup({ paymentMethodTypes: ['card', 'klarna'] }));
    const { elements, paymentElement } = await recorded(page);

    expect(elements).toMatchObject({ amount: 2500, currency: 'aud', paymentMethodTypes: ['card', 'klarna'] });
    expect(paymentElement).toEqual({});
});

test('a subscription offers only the selected payment methods', async ({ page }) => {
    await page.evaluate(() => window.stripeTest.setup({ paymentType: 'subscription', paymentMethodTypes: ['card'] }));

    expect((await recorded(page)).elements).toMatchObject({ mode: 'subscription', paymentMethodTypes: ['card'] });
});

test('Link and the Apple Pay and Google Pay buttons can be hidden', async ({ page }) => {
    await page.evaluate(() => window.stripeTest.setup({ hideLink: true, hideWallets: true }));

    expect((await recorded(page)).paymentElement).toEqual({ wallets: { applePay: 'never', googlePay: 'never', link: 'never' } });
});

test('Link can be hidden while keeping the wallet buttons', async ({ page }) => {
    await page.evaluate(() => window.stripeTest.setup({ hideLink: true, hideWallets: false }));

    expect((await recorded(page)).paymentElement).toEqual({ wallets: { link: 'never' } });
});
