import { test, expect, type Page } from '@playwright/test';
import { build } from 'esbuild';
import { readFileSync } from 'node:fs';
import path from 'node:path';

let script: string;

test.beforeAll(async () => {
    const imports = JSON.parse(readFileSync('packages/formie-browser/package.json', 'utf8')).imports;
    const result = await build({
        stdin: {
            contents: `
                export { conditionsModule } from './packages/formie-browser/src/js/modules/fields/conditions';
                export { clearSubmitLoading, setSubmitLoading } from './packages/formie-browser/src/js/core/submit-result-state';
            `,
            resolveDir: process.cwd(),
        },
        bundle: true,
        format: 'iife',
        globalName: 'pageButtons',
        alias: Object.fromEntries(Object.entries(imports).map(([key, value]) => [
            key.replace('/*', ''),
            path.resolve('packages/formie-browser', (typeof value === 'string' ? value : (value as { default: string }).default).replace('/*', '')),
        ])),
        write: false,
    });
    script = result.outputFiles[0].text;
});

async function mount(page: Page, options: { answer?: string; authorDisabled?: boolean } = {}): Promise<void> {
    const conditions = JSON.stringify({
        version: 1, mode: 'all', effect: 'show',
        rules: [{ field: '{field:q1}', source: { raw: '{field:q1}', target: 'field', handle: 'q1' }, operator: '=', value: 'yes', valueType: 'text' }],
    });

    await page.setContent(`
        <form>
            <div data-formie-page>
                <div data-formie-field data-formie-field-handle="q1">
                    <label><input type="radio" name="fields[q1]" value="yes" ${options.answer === 'yes' ? 'checked' : ''}>Yes</label>
                    <label><input type="radio" name="fields[q1]" value="no" ${options.answer === 'no' ? 'checked' : ''}>No</label>
                </div>
            </div>
            <div data-formie-page data-formie-conditions='${conditions}'>
                <button type="submit" data-formie-action="submit" ${options.authorDisabled ? 'disabled' : ''}>Next</button>
                <button type="submit" data-formie-action="back">Back</button>
            </div>
        </form>
    `);
    await page.addScriptTag({ content: script });
    await page.evaluate(async () => {
        const form = document.querySelector('form')!;
        await (window as any).pageButtons.conditionsModule.setup({ root: form, target: form, form, options: {}, emit: async () => {} });
    });
}

// Answers without waiting for the module, which settles conditions on the next animation frame.
const answer = (page: Page, value: string) => page.evaluate((value) => {
    document.querySelector<HTMLInputElement>(`input[value="${value}"]`)!.click();
}, value);
const settle = (page: Page) => page.evaluate(() => new Promise((resolve) => {
    requestAnimationFrame(() => requestAnimationFrame(() => requestAnimationFrame(resolve)));
}));
const lock = (page: Page) => page.evaluate(() => (window as any).pageButtons.setSubmitLoading(document.querySelector('form')));
const unlock = (page: Page) => page.evaluate(() => (window as any).pageButtons.clearSubmitLoading(document.querySelector('form')));

test('a page shown while the form is submitting gets working buttons once it finishes', async ({ page }) => {
    await mount(page);
    await page.evaluate(() => {
        document.querySelector<HTMLInputElement>('input[value="yes"]')!.click();
        (window as any).pageButtons.setSubmitLoading(document.querySelector('form'));
    });
    await settle(page);

    // The submission is still running, so showing the page mustn't release its buttons early.
    await expect(page.locator('button[data-formie-action="submit"]')).toBeDisabled();
    await expect(page.locator('button[data-formie-action="back"]')).toBeDisabled();

    await unlock(page);
    await settle(page);
    await expect(page.locator('button[data-formie-action="submit"]')).toBeEnabled();
    await expect(page.locator('button[data-formie-action="back"]')).toBeEnabled();
});

test('a page hidden while the form is submitting gets working buttons when it is shown later', async ({ page }) => {
    await mount(page, { answer: 'yes' });
    await lock(page);
    await answer(page, 'no');
    await settle(page);
    await unlock(page);
    await settle(page);
    await expect(page.locator('button[data-formie-action="submit"]')).toBeDisabled();
    await expect(page.locator('button[data-formie-action="back"]')).toBeDisabled();

    await answer(page, 'yes');
    await settle(page);
    await expect(page.locator('button[data-formie-action="submit"]')).toBeEnabled();
    await expect(page.locator('button[data-formie-action="back"]')).toBeEnabled();
});

test('a button the template disabled stays disabled when its page is shown while submitting', async ({ page }) => {
    await mount(page, { authorDisabled: true });
    await page.evaluate(() => {
        document.querySelector<HTMLInputElement>('input[value="yes"]')!.click();
        (window as any).pageButtons.setSubmitLoading(document.querySelector('form'));
    });
    await settle(page);
    await unlock(page);
    await settle(page);
    await expect(page.locator('button[data-formie-action="submit"]')).toBeDisabled();
    await expect(page.locator('button[data-formie-action="back"]')).toBeEnabled();
});
