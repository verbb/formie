import { test, expect } from '@playwright/test';
import { build } from 'esbuild';
import { readFileSync } from 'node:fs';
import path from 'node:path';
import type { stripeModule } from '../../packages/formie-browser/src/js/modules/payments/stripe';
import type { BeforeSubmitContext, BrowserModuleInstance, ModuleSetupContext } from '../../packages/formie-browser/src/js/contracts/modules';

// Hide ZIP / Postal Code on a Stripe Payment field. Stripe rejects a payment when its postal code field is hidden and the
// value isn't passed when confirming, so the field is only hidden when the form's billing address can supply it.
declare global {
    interface Window {
        stripePostalCode: { stripeModule: typeof stripeModule };
        stripePostalTest: {
            setup: (options: Record<string, unknown>) => Promise<void>;
            pay: () => Promise<void>;
            calls: { call: string; options: Record<string, unknown> }[];
        };
    }
}

const hidden = { fields: { billingDetails: { address: { postalCode: 'never' } } } };
const shown = { fields: { billingDetails: { address: { postalCode: 'auto' } } } };
const billingDetails = { billingAddress: 'address' };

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
        globalName: 'stripePostalCode',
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
        <input name="fields[address][zip]" value="3000">
        <div data-formie-field data-formie-field-handle="payment" data-formie-field-type="payment">
            <div data-formie-field-control>
                <div data-formie-stripe-elements-placeholder></div>
                <div data-formie-stripe-elements></div>
                <input type="hidden" name="fields[payment][stripePaymentIntentId]">
            </div>
        </div>
    </form>`);

    // Stripe.js stand-in that records what it's given, and refuses to confirm as Stripe does without a hidden field's value.
    await page.addScriptTag({ content: `
        window.Stripe = function () {
            var postalCode = 'auto';
            var record = function (call, options) { window.stripePostalTest.calls.push({ call: call, options: options }); };
            var read = function (options) { postalCode = options && options.fields ? options.fields.billingDetails.address.postalCode : postalCode; };
            var confirm = function (options) {
                record('confirm', options.confirmParams);
                var data = options.confirmParams.payment_method_data;
                if (postalCode === 'never' && !(data && data.billing_details.address.postal_code)) {
                    return Promise.resolve({ error: { message: 'You must pass billing_details.address.postal_code.' } });
                }
                return Promise.resolve({ paymentIntent: { id: 'pi_confirmed' } });
            };
            return {
                elements: function () {
                    return {
                        create: function (type, options) {
                            record('create', options);
                            read(options);
                            return { mount: function () {}, destroy: function () {}, update: function (options) { record('update', options); read(options); } };
                        },
                        update: function () {},
                        submit: function () { record('submit', {}); return Promise.resolve({}); },
                    };
                },
                confirmPayment: confirm,
                confirmSetup: confirm,
            };
        };
    ` });
    await page.addScriptTag({ content: script });
    await page.evaluate(() => {
        const form = document.querySelector('form')!;
        let instance: BrowserModuleInstance | null | undefined;

        window.stripePostalTest = {
            calls: [],
            setup: async (options) => {
                instance = await window.stripePostalCode.stripeModule.setup({
                    formId: 'postal-code',
                    form,
                    root: form,
                    target: form.querySelector<HTMLElement>('[data-formie-field-handle="payment"]')!,
                    scope: 'field',
                    state: {},
                    surface: 'server-rendered',
                    entryKey: 'payment',
                    options: {
                        handle: 'stripe',
                        publishableKey: 'pk_test_postal',
                        paymentType: 'single',
                        amountType: 'fixed',
                        currencyType: 'fixed',
                        initialPaymentInformation: { amount: 2500, currency: 'aud' },
                        ...options,
                    },
                    on: () => () => {},
                    emit: async () => {},
                } as unknown as ModuleSetupContext);
            },
            pay: async () => {
                await instance?.beforeSubmit?.({ action: 'submit', abort: () => {} } as unknown as BeforeSubmitContext);
                form.dispatchEvent(new CustomEvent('formie:payment:stripe:confirm', { detail: { data: { clientSecret: 'secret', returnUrl: 'https://payments.example.test/return' } } }));
                await new Promise((resolve) => setTimeout(resolve, 50));
            },
        };

        // Capture the internal resubmit instead of navigating.
        form.requestSubmit = () => {};
    });
});

const recorded = async (page: import('@playwright/test').Page, name: string) => (await page.evaluate(() => window.stripePostalTest.calls)).filter((call) => call.call === name).map((call) => call.options);
const intent = (page: import('@playwright/test').Page) => page.locator('input[name="fields[payment][stripePaymentIntentId]"]').inputValue();

test('the postal code from the billing address is sent when Stripe’s own field is hidden', async ({ page }) => {
    await page.evaluate((details) => window.stripePostalTest.setup({ hidePostalCode: true, billingDetails: details }), billingDetails);
    expect(await recorded(page, 'create')).toEqual([hidden]);

    await page.evaluate(() => window.stripePostalTest.pay());

    expect(await recorded(page, 'confirm')).toEqual([expect.objectContaining({ payment_method_data: { billing_details: { address: { postal_code: '3000' } } } })]);
    expect(await intent(page)).toBe('pi_confirmed');
});

test('Stripe’s postal code field stays when no billing address can supply it', async ({ page }) => {
    await page.evaluate(() => window.stripePostalTest.setup({ hidePostalCode: true }));
    await page.evaluate(() => window.stripePostalTest.pay());

    expect(await recorded(page, 'create')).toEqual([{}]);
    expect((await recorded(page, 'confirm'))[0]).not.toHaveProperty('payment_method_data');
    expect(await intent(page)).toBe('pi_confirmed');
});

test('Stripe asks for the postal code again when the visitor left it blank', async ({ page }) => {
    await page.evaluate((details) => window.stripePostalTest.setup({ hidePostalCode: true, billingDetails: details }), billingDetails);
    await page.locator('input[name="fields[address][zip]"]').fill('');
    await page.evaluate(() => window.stripePostalTest.pay());

    expect(await recorded(page, 'update')).toEqual([shown]);
    expect((await page.evaluate(() => window.stripePostalTest.calls)).map((call) => call.call)).toEqual(['create', 'update', 'submit', 'confirm']);
    expect((await recorded(page, 'confirm'))[0]).not.toHaveProperty('payment_method_data');
    expect(await intent(page)).toBe('pi_confirmed');
});

test('Stripe’s postal code field shows unless it’s hidden', async ({ page }) => {
    await page.evaluate((details) => window.stripePostalTest.setup({ hidePostalCode: false, billingDetails: details }), billingDetails);
    await page.evaluate(() => window.stripePostalTest.pay());

    expect(await recorded(page, 'create')).toEqual([{}]);
    expect(await recorded(page, 'update')).toEqual([]);
});
