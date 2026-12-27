import { test, expect, type Page } from '@playwright/test';
import { build } from 'esbuild';
import { readFileSync } from 'node:fs';
import path from 'node:path';

// Issue 3199: keyboard and screen reader use of the Upload Manager. Focus stays on the list's controls as files are
// removed and sorted, Browse can't open the file chooser on a full field, and each file's buttons are named after it.
let script: string;
const origin = 'http://upload-manager-a11y.test';

test.beforeAll(async () => {
    const imports = JSON.parse(readFileSync('packages/formie-browser/package.json', 'utf8')).imports;
    const result = await build({
        stdin: {
            contents: `export { uploadManagerModule } from './packages/formie-browser/src/js/modules/fields/upload-manager';`,
            resolveDir: process.cwd(),
        },
        bundle: true,
        format: 'iife',
        globalName: 'uploadBoundary',
        loader: { '.css': 'text', '.svg': 'text' },
        define: { 'process.env.NODE_ENV': '"development"' },
        alias: Object.fromEntries(Object.entries(imports).map(([key, value]) => [
            key.replace('/*', ''),
            path.resolve('packages/formie-browser', (typeof value === 'string' ? value : (value as { default: string }).default).replace('/*', '')),
        ])),
        write: false,
    });
    script = result.outputFiles[0].text;
});

type FieldSetup = { limit?: number; dropzoneTabindex?: boolean };

// The field as FileUpload renders it, with the dropzone a tab stop only when a custom template makes it one.
const markup = ({ limit, dropzoneTabindex }: FieldSetup) => `<!doctype html><html><body>
    <form>
        <input type="hidden" name="handle" value="uploads">
        <div data-formie-field-handle="files">
            <label data-formie-field-label for="files-input">Files</label>
            <div class="formie-upload-manager" data-formie-upload-manager-root>
                <div data-formie-upload-manager ${dropzoneTabindex ? 'tabindex="0"' : ''}
                    data-formie-file-upload-upload-endpoint="${origin}/upload"
                    data-formie-file-upload-delete-endpoint="${origin}/delete"
                    data-formie-file-upload-hydrate-endpoint="${origin}/hydrate"
                    ${limit ? `data-formie-file-limit="${limit}"` : ''}>
                    <p class="formie-upload-manager-prompt">Drop files here or browse to upload.</p>
                    <button type="button" data-formie-upload-manager-browse>Browse files</button>
                </div>
                <input id="files-input" type="file" multiple tabindex="-1" data-formie-upload-manager-input data-formie-validation-skip>
                <input type="text" readonly tabindex="-1" aria-hidden="true" data-formie-input data-formie-upload-manager-status>
                <ul data-formie-upload-manager-list></ul>
            </div>
        </div>
    </form>
</body></html>`;

const png = (name: string) => ({ name, mimeType: 'image/png', buffer: Buffer.alloc(70, 1) });

let nextAssetId = 40;

async function open(page: Page, setup: FieldSetup = {}) {
    await page.route(`${origin}/`, (route) => route.fulfill({ contentType: 'text/html; charset=utf-8', body: markup(setup) }));
    await page.route(`${origin}/upload`, (route) => {
        nextAssetId++;
        return route.fulfill({ contentType: 'application/json', body: JSON.stringify({ success: true, assetId: nextAssetId, filename: `file-${nextAssetId}.png`, uploadUid: `uid-${nextAssetId}`, deleteToken: `delete-${nextAssetId}` }) });
    });
    await page.route(`${origin}/delete`, (route) => route.fulfill({ contentType: 'application/json', body: '{"success":true}' }));
    await page.goto(`${origin}/`);
    await page.addScriptTag({ content: script });
    await page.evaluate(async() => {
        const form = document.querySelector('form')!;

        await (window as any).uploadBoundary.uploadManagerModule.setup({
            formId: 'uploads', root: form, form, target: form, scope: 'form', surface: 'server-rendered', state: {}, options: {},
            on: () => () => {}, emit: async() => {},
        });
    });
}

const rows = (page: Page) => page.locator('[data-formie-upload-manager-list] li');
const browse = (page: Page) => page.locator('[data-formie-upload-manager-browse]');
const selectionMessage = (page: Page) => page.locator('[data-formie-upload-manager-root] > .formie-upload-manager-error[role="alert"]');

async function addFiles(page: Page, names: string[]) {
    const before = await page.locator('[data-formie-upload-manager-list] li.is-complete').count();
    await page.locator('[data-formie-upload-manager-input]').setInputFiles(names.map(png));
    await expect(page.locator('[data-formie-upload-manager-list] li.is-complete')).toHaveCount(before + names.length);
}

// What has focus: a control in a file's row, Browse, or something else.
const focused = (page: Page) => page.evaluate(() => {
    const el = document.activeElement;

    if (!el || el === document.body) {
        return 'body';
    }

    const filename = el.closest('li')?.querySelector('[data-formie-upload-manager-filename]')?.textContent;

    if (el.hasAttribute('data-formie-upload-manager-remove')) {
        return `remove ${filename}`;
    }

    if (el.hasAttribute('data-formie-upload-manager-sort')) {
        return `${el.getAttribute('data-formie-upload-manager-sort')} ${filename}`;
    }

    return el.hasAttribute('data-formie-upload-manager-browse') ? 'browse' : el.tagName.toLowerCase();
});

const chooserOpens = async (page: Page, action: () => Promise<void>) => {
    const chooser = page.waitForEvent('filechooser', { timeout: 1000 }).then(() => true, () => false);
    await action();

    return chooser;
};

test('each file’s remove and sort buttons are named after the file', async ({ page }) => {
    await open(page);
    await addFiles(page, ['one.png', 'two.png']);

    await expect(page.getByRole('button', { name: 'Remove one.png', exact: true })).toHaveCount(1);
    await expect(page.getByRole('button', { name: 'Remove two.png', exact: true })).toHaveCount(1);
    await expect(page.getByRole('button', { name: 'Move one.png down', exact: true })).toBeEnabled();
    await expect(page.getByRole('button', { name: 'Move two.png up', exact: true })).toBeEnabled();

    // The tooltip and visible text stay as they were.
    const remove = page.getByRole('button', { name: 'Remove one.png', exact: true });
    await expect(remove).toHaveAttribute('title', 'Remove file');
    await expect(remove).toHaveText('Remove');
});

test('removing a file with the keyboard moves focus to the next file, the previous one, then Browse', async ({ page }) => {
    await open(page);
    await addFiles(page, ['one.png', 'two.png', 'three.png']);

    await page.getByRole('button', { name: 'Remove two.png', exact: true }).focus();
    await page.keyboard.press('Enter');
    await expect(rows(page)).toHaveCount(2);
    expect(await focused(page)).toBe('remove three.png');

    await page.keyboard.press('Enter');
    await expect(rows(page)).toHaveCount(1);
    expect(await focused(page)).toBe('remove one.png');

    await page.keyboard.press('Enter');
    await expect(rows(page)).toHaveCount(0);
    expect(await focused(page)).toBe('browse');
});

test('removing a file with the mouse while focus is elsewhere leaves focus alone', async ({ page }) => {
    await open(page);
    await addFiles(page, ['one.png', 'two.png']);

    await browse(page).focus();
    await page.getByRole('button', { name: 'Remove one.png', exact: true }).dispatchEvent('click');
    await expect(rows(page)).toHaveCount(1);
    expect(await focused(page)).toBe('browse');
});

test('sorting a file with the keyboard keeps focus on that file’s buttons', async ({ page }) => {
    await open(page);
    await addFiles(page, ['one.png', 'two.png', 'three.png']);

    await page.getByRole('button', { name: 'Move one.png down', exact: true }).focus();
    await page.keyboard.press('Enter');
    await expect(rows(page).nth(1).locator('[data-formie-upload-manager-filename]')).toHaveText('one.png');
    expect(await focused(page)).toBe('down one.png');

    // At the bottom, Move down is disabled, so focus goes to Move up.
    await page.keyboard.press('Enter');
    await expect(rows(page).nth(2).locator('[data-formie-upload-manager-filename]')).toHaveText('one.png');
    expect(await focused(page)).toBe('up one.png');
});

test('Browse can’t open the file chooser on a full field, and says why', async ({ page }) => {
    await open(page, { limit: 2 });
    await expect(browse(page)).not.toHaveAttribute('aria-disabled', 'true');

    await addFiles(page, ['one.png', 'two.png']);
    await expect(browse(page)).toHaveAttribute('aria-disabled', 'true');
    // Still a tab stop, so focus isn't lost when the last file fills the field.
    await browse(page).focus();
    expect(await focused(page)).toBe('browse');

    expect(await chooserOpens(page, () => page.keyboard.press('Enter'))).toBe(false);
    await expect(selectionMessage(page)).toHaveText('File limit reached.');
    // Playwright waits for an aria-disabled control to be enabled, so the click is forced as a real one would land.
    expect(await chooserOpens(page, () => browse(page).click({ force: true }))).toBe(false);
    expect(await chooserOpens(page, () => page.locator('.formie-upload-manager-prompt').click())).toBe(false);

    // A removed file makes room again.
    await page.getByRole('button', { name: 'Remove two.png', exact: true }).focus();
    await page.keyboard.press('Enter');
    await expect(rows(page)).toHaveCount(1);
    await expect(browse(page)).not.toHaveAttribute('aria-disabled', 'true');
    await browse(page).focus();
    expect(await chooserOpens(page, () => page.keyboard.press('Enter'))).toBe(true);

    // A form reset empties the field.
    await addFiles(page, ['three.png']);
    await expect(browse(page)).toHaveAttribute('aria-disabled', 'true');
    await page.evaluate(() => document.querySelector('form')!.dispatchEvent(new CustomEvent('formie:state:reset')));
    await expect(rows(page)).toHaveCount(0);
    await expect(browse(page)).not.toHaveAttribute('aria-disabled', 'true');
});

test('Enter on Browse opens the chooser once, and a custom focusable dropzone still opens it', async ({ page }) => {
    await open(page);
    await page.evaluate(() => {
        (window as any).chooserClicks = 0;
        document.querySelector('[data-formie-upload-manager-input]')!.addEventListener('click', () => { (window as any).chooserClicks++; });
    });
    await browse(page).focus();
    await page.keyboard.press('Enter');
    expect(await page.evaluate(() => (window as any).chooserClicks)).toBe(1);

    await open(page, { dropzoneTabindex: true });
    await page.locator('[data-formie-upload-manager]').focus();
    expect(await chooserOpens(page, () => page.keyboard.press('Enter'))).toBe(true);
});
