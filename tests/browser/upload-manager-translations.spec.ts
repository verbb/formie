import { test, expect, type Page } from '@playwright/test';
import { build } from 'esbuild';
import { mkdtempSync, readFileSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import path from 'node:path';

// The Upload Manager's own labels, buttons and messages, and the Uppy restriction messages it shows, come from Formie's
// browser translations. Each string here is the Dutch one a page seeds, so an English string means it skipped t().
let script: string;
const origin = 'http://upload-manager.test';

const dutch: Record<string, string> = {
    'Preparing…': 'Voorbereiden…',
    'Uploading…': 'Uploaden…',
    'Uploading… {percent}%': 'Uploaden… {percent}%',
    'Processing…': 'Verwerken…',
    'Retrying…': 'Opnieuw proberen…',
    Complete: 'Voltooid',
    'Upload failed': 'Uploaden mislukt',
    'Upload failed.': 'Uploaden mislukt.',
    'Remove file': 'Bestand verwijderen',
    Remove: 'Verwijderen',
    'Move file up': 'Bestand omhoog verplaatsen',
    'Move file down': 'Bestand omlaag verplaatsen',
    'Remove {name}': '{name} verwijderen',
    'Move {name} up': '{name} omhoog verplaatsen',
    'Move {name} down': '{name} omlaag verplaatsen',
    'File limit reached.': 'Maximaal aantal bestanden bereikt.',
    'Failed to upload {file}': 'Uploaden van {file} mislukt',
    'You can only upload {count, plural, one{# file} other{# files}}': 'U kunt maximaal {count, plural, one{# bestand} other{# bestanden}} uploaden',
    'You can only upload {count, plural, one{# file} other{# files}}, so {files} {skipped, plural, one{wasn’t} other{weren’t}} added.': 'U kunt maximaal {count, plural, one{# bestand} other{# bestanden}} uploaden, dus {files} {skipped, plural, one{is} other{zijn}} niet toegevoegd.',
    'You can only upload: {types}': 'U kunt alleen deze bestandstypen uploaden: {types}',
    '{file} exceeds maximum allowed size of {size} MB': '{file} is groter dan de maximale grootte van {size} MB',
    'This file is smaller than the allowed size of {size} MB': 'Dit bestand is kleiner dan de minimale grootte van {size} MB',
    '“{file}” has already been added.': '“{file}” is al toegevoegd.',
};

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

type FieldSetup = { limit?: number; accept?: string; maxSize?: string; minSize?: string; hydratedAssetId?: number };

const markup = ({ limit, accept, maxSize, minSize, hydratedAssetId }: FieldSetup) => `<!doctype html><html><body>
    <script type="application/json" data-formie-translations>${JSON.stringify(dutch)}</script>
    <form>
        <input type="hidden" name="handle" value="uploads">
        <div data-formie-field-handle="files">
            <label data-formie-field-label for="files-input">Files</label>
            <div class="formie-upload-manager" data-formie-upload-manager-root>
                <div data-formie-upload-manager
                    data-formie-file-upload-upload-endpoint="${origin}/upload"
                    data-formie-file-upload-delete-endpoint="${origin}/delete"
                    data-formie-file-upload-hydrate-endpoint="${origin}/hydrate"
                    ${limit ? `data-formie-file-limit="${limit}"` : ''}
                    ${maxSize ? `data-formie-size-max-limit="${maxSize}"` : ''}
                    ${minSize ? `data-formie-size-min-limit="${minSize}"` : ''}>
                    <button type="button" data-formie-upload-manager-browse>Browse files</button>
                </div>
                <input id="files-input" type="file" multiple ${accept ? `accept="${accept}"` : ''} data-formie-upload-manager-input data-formie-validation-skip>
                ${hydratedAssetId ? `<input type="hidden" name="fields[files][]" value="${hydratedAssetId}">` : ''}
                <input type="text" readonly data-formie-input data-formie-upload-manager-status>
                <ul data-formie-upload-manager-list></ul>
            </div>
        </div>
    </form>
</body></html>`;

const png = (name: string, size = 70) => ({ name, mimeType: 'image/png', buffer: Buffer.alloc(size, 1) });

let nextAssetId = 40;

async function open(page: Page, setup: FieldSetup = {}) {
    await page.route(`${origin}/`, (route) => route.fulfill({ contentType: 'text/html; charset=utf-8', body: markup(setup) }));
    await page.route(`${origin}/upload`, (route) => {
        nextAssetId++;
        return route.fulfill({ contentType: 'application/json', body: JSON.stringify({ success: true, assetId: nextAssetId, filename: `file-${nextAssetId}.png`, uploadUid: `uid-${nextAssetId}`, deleteToken: `delete-${nextAssetId}` }) });
    });
    await page.route(`${origin}/delete`, (route) => route.fulfill({ contentType: 'application/json', body: '{"success":true}' }));
    await page.route(`${origin}/hydrate`, (route) => route.fulfill({ contentType: 'application/json', body: JSON.stringify({ assets: [{ assetId: setup.hydratedAssetId, filename: 'kept.png' }] }) }));
    await page.goto(`${origin}/`);
    await page.addScriptTag({ content: script });
    await page.evaluate(async() => {
        const boundary = (window as any).uploadBoundary;
        const form = document.querySelector('form')!;

        // Every label a list row shows, in order.
        (window as any).labelsSeen = [];
        new MutationObserver(() => {
            document.querySelectorAll('[data-formie-upload-manager-progress-label]').forEach((label) => {
                const seen = (window as any).labelsSeen;

                if (seen[seen.length - 1] !== label.textContent) {
                    seen.push(label.textContent);
                }
            });
        }).observe(document.body, { subtree: true, childList: true, characterData: true });

        await boundary.uploadManagerModule.setup({
            formId: 'uploads', root: form, form, target: form, scope: 'form', surface: 'server-rendered', state: {}, options: {},
            on: () => () => {}, emit: async() => {},
        });
    });
}

const rows = (page: Page) => page.locator('[data-formie-upload-manager-list] li');
const selectionMessage = (page: Page) => page.locator('[data-formie-upload-manager-root] > .formie-upload-manager-error[role="alert"]');

test('progress labels and the remove and sort buttons use the page translations', async ({ page }) => {
    await open(page);
    await page.locator('[data-formie-upload-manager-input]').setInputFiles([png('one.png'), png('two.png')]);
    await expect(page.locator('[data-formie-upload-manager-list] li.is-complete')).toHaveCount(2);

    const labels = await page.evaluate(() => (window as any).labelsSeen as string[]);
    expect(labels).toContain('Voorbereiden…');
    expect(labels).toContain('Voltooid');
    // Which in-between labels show depends on how fast the routed upload reports progress, but each one is Dutch.
    expect(labels.filter((label) => !['Voorbereiden…', 'Uploaden…', 'Verwerken…', 'Voltooid'].includes(label) && !/^Uploaden… \d+%$/.test(label))).toEqual([]);

    const remove = rows(page).first().locator('[data-formie-upload-manager-remove]');
    await expect(remove).toHaveAttribute('title', 'Bestand verwijderen');
    await expect(remove).toHaveAttribute('aria-label', 'one.png verwijderen');
    await expect(remove).toHaveText('Verwijderen');

    for (const [direction, label, name] of [['up', 'Bestand omhoog verplaatsen', 'one.png omhoog verplaatsen'], ['down', 'Bestand omlaag verplaatsen', 'one.png omlaag verplaatsen']]) {
        const button = rows(page).first().locator(`[data-formie-upload-manager-sort="${direction}"]`);
        await expect(button).toHaveAttribute('title', label);
        await expect(button).toHaveAttribute('aria-label', name);
        await expect(button).toHaveText(label);
    }
});

test('a failed upload shows the translated label, fallback error and message', async ({ page }) => {
    await open(page);
    // A response that reports no success and gives no reason.
    await page.route(`${origin}/upload`, (route) => route.fulfill({ contentType: 'application/json', body: '{"success":false}' }));
    await page.locator('[data-formie-upload-manager-input]').setInputFiles(png('fallback.png'));
    await expect(page.locator('[data-formie-upload-manager-list] li.is-error')).toHaveCount(1);
    await expect(rows(page).first().locator('[data-formie-upload-manager-progress-label]')).toHaveText('Uploaden mislukt');
    await expect(rows(page).first().locator('[data-formie-upload-manager-error]')).toHaveText('Uploaden mislukt.');

    await rows(page).first().locator('[data-formie-upload-manager-remove]').click();
    await expect(rows(page)).toHaveCount(0);

    // A rejection the server explains keeps its own message on the row, and Uppy's line names the file.
    await page.route(`${origin}/upload`, (route) => route.fulfill({ status: 400, contentType: 'application/json', body: JSON.stringify({ message: 'Server reason.' }) }));
    await page.locator('[data-formie-upload-manager-input]').setInputFiles(png('rejected.png'));
    await expect(page.locator('[data-formie-upload-manager-list] li.is-error')).toHaveCount(1);
    await expect(rows(page).first().locator('[data-formie-upload-manager-error]')).toHaveText('Server reason.');
    await expect(selectionMessage(page)).toContainText('Uploaden van rejected.png mislukt');
});

test('restriction messages use the page translations', async ({ page }) => {
    await open(page, { limit: 1 });
    await page.locator('[data-formie-upload-manager-input]').setInputFiles([png('one.png'), png('two.png')]);
    await expect(selectionMessage(page)).toHaveText('U kunt maximaal 1 bestand uploaden, dus two.png is niet toegevoegd.');

    await open(page, { limit: 3 });
    await page.locator('[data-formie-upload-manager-input]').setInputFiles([png('one.png'), png('two.png'), png('three.png'), png('four.png'), png('five.png')]);
    await expect(selectionMessage(page)).toHaveText('U kunt maximaal 3 bestanden uploaden, dus four.png, five.png zijn niet toegevoegd.');

    await open(page, { accept: '.png,.jpg' });
    await page.locator('[data-formie-upload-manager-input]').setInputFiles({ name: 'notes.txt', mimeType: 'text/plain', buffer: Buffer.from('notes') });
    await expect(selectionMessage(page)).toHaveText('U kunt alleen deze bestandstypen uploaden: .png, .jpg');

    await open(page, { maxSize: '0.0002' });
    await page.locator('[data-formie-upload-manager-input]').setInputFiles(png('large.png', 500));
    await expect(selectionMessage(page)).toHaveText('large.png is groter dan de maximale grootte van 0.0002 MB');

    await open(page, { minSize: '0.001' });
    await page.locator('[data-formie-upload-manager-input]').setInputFiles(png('small.png'));
    await expect(selectionMessage(page)).toHaveText('Dit bestand is kleiner dan de minimale grootte van 0.001 MB');
});

// Issue 3200: Uppy refuses the same file picked again. A file from disk keeps its last-modified time, so Uppy sees it as
// the same file, which a buffer (given a new time on every pick) never is.
test('picking a file already in the list says so in the page language', async ({ page }) => {
    const file = path.join(mkdtempSync(path.join(tmpdir(), 'upload-manager-')), 'foto.png');
    writeFileSync(file, Buffer.alloc(70, 1));

    await open(page, { limit: 3 });
    await page.locator('[data-formie-upload-manager-input]').setInputFiles(file);
    await expect(page.locator('[data-formie-upload-manager-list] li.is-complete')).toHaveCount(1);
    await page.locator('[data-formie-upload-manager-input]').setInputFiles(file);
    await expect(selectionMessage(page)).toHaveText('“foto.png” is al toegevoegd.');
    await expect(rows(page)).toHaveCount(1);
});

test('a field already holding its limit says so in the page language', async ({ page }) => {
    await open(page, { limit: 1, hydratedAssetId: 7 });
    await expect(rows(page)).toHaveCount(1);
    await expect(rows(page).first().locator('[data-formie-upload-manager-remove]')).toHaveAttribute('title', 'Bestand verwijderen');

    await page.locator('[data-formie-upload-manager-input]').setInputFiles(png('extra.png'));
    await expect(selectionMessage(page)).toHaveText('Maximaal aantal bestanden bereikt.');
    await expect(rows(page)).toHaveCount(1);
});

// Issue 3198: a selection bigger than the room left keeps the files that fit, in the order chosen, and names the rest.
test('files chosen past the limit are left out and named', async ({ page }) => {
    const names = () => rows(page).locator('[data-formie-upload-manager-filename]').allTextContents();

    await open(page, { limit: 3 });
    await page.locator('[data-formie-upload-manager-input]').setInputFiles([png('one.png'), png('two.png'), png('three.png'), png('four.png')]);
    await expect(page.locator('[data-formie-upload-manager-list] li.is-complete')).toHaveCount(3);
    expect(await names()).toEqual(['one.png', 'two.png', 'three.png']);
    await expect(selectionMessage(page)).toHaveText('U kunt maximaal 3 bestanden uploaden, dus four.png is niet toegevoegd.');

    // Two in the list, then two more at once.
    await open(page, { limit: 3 });
    await page.locator('[data-formie-upload-manager-input]').setInputFiles([png('one.png'), png('two.png')]);
    await expect(page.locator('[data-formie-upload-manager-list] li.is-complete')).toHaveCount(2);
    await page.locator('[data-formie-upload-manager-input]').setInputFiles([png('three.png'), png('four.png')]);
    await expect(page.locator('[data-formie-upload-manager-list] li.is-complete')).toHaveCount(3);
    await expect(rows(page)).toHaveCount(3);
    await expect(selectionMessage(page)).toHaveText('U kunt maximaal 3 bestanden uploaden, dus four.png is niet toegevoegd.');

    // A file already on the field from an earlier render takes one of the places.
    await open(page, { limit: 2, hydratedAssetId: 7 });
    await expect(rows(page)).toHaveCount(1);
    await page.locator('[data-formie-upload-manager-input]').setInputFiles([png('one.png'), png('two.png')]);
    await expect(page.locator('[data-formie-upload-manager-list] li.is-complete')).toHaveCount(2);
    await expect(rows(page)).toHaveCount(2);
    await expect(selectionMessage(page)).toHaveText('U kunt maximaal 2 bestanden uploaden, dus two.png is niet toegevoegd.');

    // A file the field refuses for its type doesn't use up a place.
    await open(page, { limit: 2, accept: '.png' });
    await page.locator('[data-formie-upload-manager-input]').setInputFiles([{ name: 'notes.txt', mimeType: 'text/plain', buffer: Buffer.from('notes') }, png('one.png'), png('two.png'), png('three.png')]);
    await expect(page.locator('[data-formie-upload-manager-list] li.is-complete')).toHaveCount(2);
    await expect(selectionMessage(page)).toContainText('U kunt alleen deze bestandstypen uploaden: .png');
    await expect(selectionMessage(page)).toContainText('U kunt maximaal 2 bestanden uploaden, dus three.png is niet toegevoegd.');

    // A field filled by earlier picks keeps its own message.
    await open(page, { limit: 2 });
    await page.locator('[data-formie-upload-manager-input]').setInputFiles([png('one.png'), png('two.png')]);
    await expect(page.locator('[data-formie-upload-manager-list] li.is-complete')).toHaveCount(2);
    await page.locator('[data-formie-upload-manager-input]').setInputFiles([png('four.png')]);
    await expect(selectionMessage(page)).toHaveText('Maximaal aantal bestanden bereikt.');
    await expect(rows(page)).toHaveCount(2);
});
