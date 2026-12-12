import { test, expect } from '@playwright/test';
import { build } from 'esbuild';
import { readFileSync } from 'node:fs';
import path from 'node:path';
import { FAKE_GLOBAL_PAYMENTS } from './payment-providers/global-payments';
import type { globalPaymentsModule } from '../../packages/formie-browser/src/js/modules/payments/global-payments';
import type { BrowserModuleInstance, ModuleSetupContext } from '../../packages/formie-browser/src/js/contracts/modules';

// Global Payments' card form has its own button to send the card details (#2722), so the card is confirmed before the
// form is submitted. Its SDK is faked, along with Formie's session endpoint.
declare global {
    interface Window {
        globalPaymentsBundle: { globalPaymentsModule: typeof globalPaymentsModule };
        globalPaymentsTest: { modules: Record<string, BrowserModuleInstance>; submit: (handle: string) => Promise<boolean> };
        __globalPaymentsError?: string;
    }
}

const field = (handle: string) => `<div data-formie-field data-formie-field-handle="${handle}" data-formie-field-type="payment">
    <div data-formie-field-control>
        <input type="hidden" name="fields[${handle}][globalPaymentsTokenId]">
        <div data-formie-global-payments-card></div>
    </div>
</div>`;

let script: string;

test.beforeAll(async () => {
    const imports = JSON.parse(readFileSync('packages/formie-browser/package.json', 'utf8')).imports;
    const result = await build({
        stdin: {
            contents: `export { globalPaymentsModule } from './packages/formie-browser/src/js/modules/payments/global-payments';`,
            resolveDir: process.cwd(),
        },
        bundle: true,
        format: 'iife',
        globalName: 'globalPaymentsBundle',
        write: false,
        loader: { '.css': 'text' },
        alias: Object.fromEntries(Object.entries(imports).map(([key, value]) => [
            key.replace('/*', ''),
            path.resolve('packages/formie-browser', (typeof value === 'string' ? value : (value as { default: string }).default).replace('/*', '')),
        ])),
    });
    script = result.outputFiles[0].text;
});

async function mount(page: import('@playwright/test').Page, session: Record<string, unknown>) {
    await page.route('https://payments.example.test/**', (route) => (route.request().method() === 'POST'
        ? route.fulfill({ contentType: 'application/json', body: JSON.stringify(session) })
        : route.fulfill({ contentType: 'text/html', body: `<form action="/submit">${field('first')}${field('second')}</form>` })));
    await page.route('https://js.globalpay.com/**', (route) => route.fulfill({ contentType: 'text/javascript', body: FAKE_GLOBAL_PAYMENTS }));
    await page.goto('https://payments.example.test/form');
    await page.addScriptTag({ content: script });
    await page.evaluate(async () => {
        const form = document.querySelector('form')!;
        window.globalPaymentsTest = {
            modules: {},
            submit: async (handle) => {
                let allowed = true;
                await window.globalPaymentsTest.modules[handle].beforeSubmit?.({
                    action: 'submit',
                    abort: () => { allowed = false; },
                } as never);
                return allowed;
            },
        };

        for (const handle of ['first', 'second']) {
            const instance = await window.globalPaymentsBundle.globalPaymentsModule.setup({
                root: form,
                form,
                target: document.querySelector(`[data-formie-field-handle="${handle}"]`)!,
                formId: 'issue-2722',
                scope: 'field',
                state: {},
                surface: 'server-rendered',
                entryKey: handle,
                on: () => () => {},
                emit: async () => {},
                options: { handle: 'gp', useSandbox: true, sessionToken: 'session', sessionEndpoint: 'https://payments.example.test/session', requiredInputSuffixes: ['globalPaymentsTokenId'] },
            } as unknown as ModuleSetupContext);
            window.globalPaymentsTest.modules[handle] = instance as BrowserModuleInstance;
        }
    });
}

test('each field on a page gets its own card form', async ({ page }) => {
    await mount(page, { accessToken: 'access', expiresIn: 3599 });

    for (const handle of ['first', 'second']) {
        await expect(page.locator(`[data-formie-field-handle="${handle}"] [data-fake-global-payments="card"]`)).toHaveCount(1);
    }

    await page.locator('[data-formie-field-handle="second"] [data-fake-global-payments="submit"]').click();
    await expect(page.locator('input[name="fields[second][globalPaymentsTokenId]"]')).toHaveValue('PMT_parity');
    await expect(page.locator('input[name="fields[first][globalPaymentsTokenId]"]')).toHaveValue('');
});

test('a form can only be submitted once its card is confirmed', async ({ page }) => {
    await mount(page, { accessToken: 'access', expiresIn: 3599 });
    const payment = page.locator('[data-formie-field-handle="first"]');

    // The SDK calls its own button Submit, which the form's button is called too.
    await expect(payment.getByRole('button', { name: 'Confirm Card' })).toHaveText('Confirm Card');

    expect(await page.evaluate(() => window.globalPaymentsTest.submit('first'))).toBe(false);
    await expect(payment.locator('[data-payment-error]')).toHaveText('Enter your card details and select “Confirm Card” before submitting.');

    await payment.locator('[data-fake-global-payments="submit"]').click();
    await expect(payment.locator('[data-payment-error]')).toHaveCount(0);
    await expect(payment.locator('[data-payment-success]')).toHaveText('Card confirmed. Submit the form to complete payment.');
    expect(await page.evaluate(() => window.globalPaymentsTest.submit('first'))).toBe(true);

    // The token has been used, so paying again needs the card confirmed again.
    await page.evaluate(() => window.globalPaymentsTest.modules.first.afterSubmit?.({} as never, { ok: false } as never));
    await expect(payment.locator('[data-payment-success]')).toHaveCount(0);
    expect(await page.evaluate(() => window.globalPaymentsTest.submit('first'))).toBe(false);
});

test('a refused card shows its reason and clears an earlier token', async ({ page }) => {
    await mount(page, { accessToken: 'access', expiresIn: 3599 });
    const payment = page.locator('[data-formie-field-handle="first"]');
    await payment.locator('[data-fake-global-payments="submit"]').click();

    await page.evaluate(() => { window.__globalPaymentsError = 'The card number is invalid.'; });
    await payment.locator('[data-fake-global-payments="submit"]').click();
    await expect(payment.locator('[data-payment-error]')).toHaveText('The card number is invalid.');
    await expect(payment.locator('[data-payment-success]')).toHaveCount(0);
    await expect(page.locator('input[name="fields[first][globalPaymentsTokenId]"]')).toHaveValue('');
});

test('the form is kept from submitting when Formie has no access token to give', async ({ page }) => {
    await mount(page, { error: 'Unable to initialize payment session.' });
    const payment = page.locator('[data-formie-field-handle="first"]');

    await expect(payment.locator('[data-payment-error]')).toHaveText('Unable to initialize payment session.');
    await expect(payment.locator('[data-fake-global-payments="card"]')).toHaveCount(0);
    expect(await page.evaluate(() => window.globalPaymentsTest.submit('first'))).toBe(false);
});
