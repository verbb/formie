import { test, expect, type Page } from '@playwright/test';
import { build } from 'esbuild';
import { readFileSync } from 'node:fs';
import path from 'node:path';

// The module loader mounts an Upload Manager instance on each Repeater row's field as the row is added. A dropped file must
// be added once, however many rows and Upload Manager fields the form has.
let script: string;
const origin = 'http://upload-manager-repeater.test';

test.beforeAll(async () => {
    const imports = JSON.parse(readFileSync('packages/formie-browser/package.json', 'utf8')).imports;
    const result = await build({
        stdin: {
            contents: `
                export { loadModulesFromManifest } from './packages/formie-browser/src/js/modules/loader';
                export { ModuleRegistry } from './packages/formie-browser/src/js/modules/registry';
                export { uploadManagerModule } from './packages/formie-browser/src/js/modules/fields/upload-manager';
                export { repeaterModule } from './packages/formie-browser/src/js/modules/fields/repeater';
            `,
            resolveDir: process.cwd(),
        },
        bundle: true,
        format: 'iife',
        globalName: 'repeaterUploads',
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

const uploadManager = (handle: string, uid: string, name: string) => `
    <div data-formie-field data-formie-field-handle="${handle}" data-formie-field-uid="${uid}" data-formie-field-type="file-upload">
        <label data-formie-field-label>${handle}</label>
        <input type="hidden" name="${name}" value="" data-formie-file-upload-anchor="true">
        <div class="formie-upload-manager" data-formie-upload-manager-root>
            <div tabindex="0" data-formie-upload-manager data-formie-file-limit="5" data-formie-file-upload-upload-endpoint="${origin}/upload">
                <button type="button" data-formie-upload-manager-browse>Browse files</button>
            </div>
            <input type="file" multiple data-formie-upload-manager-input data-formie-validation-skip>
            <input type="text" readonly data-formie-input data-formie-upload-manager-status>
            <ul data-formie-upload-manager-list></ul>
        </div>
    </div>`;

const repeater = (handle: string, uid: string, childHandle: string, childUid: string) => `
    <div data-formie-field data-formie-field-handle="${handle}" data-formie-field-uid="${uid}" data-formie-field-type="repeater">
        <fieldset data-formie-repeater-field-layout data-formie-template-id="${handle}-template">
            <div data-formie-repeater-container data-formie-template-id="${handle}-template"></div>
            <button type="button" data-formie-repeater-add="${handle}" data-formie-template-id="${handle}-template">Add ${handle}</button>
        </fieldset>
    </div>
    <script type="text/x-template" id="${handle}-template" data-formie-template-id="${handle}-template">
        <div data-formie-repeater-item="__ROW__" data-formie-repeater-item-id="__ROW__">
            ${uploadManager(`${handle}.__ROW__.${childHandle}`, childUid, `fields[${handle}][__ROW__][${childHandle}]`)}
            <button type="button" data-formie-repeater-remove>Remove</button>
        </div>
    </script>`;

// The report's layout: one Upload Manager outside the Repeaters, and one in each of two Repeaters.
const fields = [
    { key: 'top', moduleId: 'formie:upload-manager', uid: 'top-files' },
    { key: 'people', moduleId: 'formie:repeater', uid: 'people' },
    { key: 'person-files', moduleId: 'formie:upload-manager', uid: 'person-files' },
    { key: 'places', moduleId: 'formie:repeater', uid: 'places' },
    { key: 'place-files', moduleId: 'formie:upload-manager', uid: 'place-files' },
];

const markup = `<!doctype html><html><body>
    <form>
        <input type="hidden" name="handle" value="uploads">
        ${uploadManager('topFiles', 'top-files', 'fields[topFiles]')}
        ${repeater('people', 'people', 'personFiles', 'person-files')}
        ${repeater('places', 'places', 'placeFiles', 'place-files')}
        <button type="submit" data-formie-action="submit">Submit</button>
    </form>
</body></html>`;

async function open(page: Page) {
    let uploads = 0;
    await page.route(`${origin}/`, (route) => route.fulfill({ contentType: 'text/html', body: markup }));
    await page.route(`${origin}/upload`, (route) => {
        uploads += 1;
        return route.fulfill({ contentType: 'application/json', body: JSON.stringify({ success: true, assetId: 40 + uploads, filename: 'dropped.txt', uploadUid: `uid-${uploads}`, attachToken: `attach-${uploads}` }) });
    });
    await page.goto(`${origin}/`);
    await page.addScriptTag({ content: script });
    await page.evaluate(async(fields) => {
        const { loadModulesFromManifest, ModuleRegistry, uploadManagerModule, repeaterModule } = (window as any).repeaterUploads;
        const form = document.querySelector('form')!;
        const registry = new ModuleRegistry();
        registry.register(uploadManagerModule);
        registry.register(repeaterModule);
        const manifest = {
            contractVersion: 2,
            surface: 'server-rendered',
            entries: fields.map((field: { key: string; moduleId: string; uid: string }) => ({
                key: field.key, moduleId: field.moduleId, kind: 'field', targets: [{ type: 'field', uid: field.uid }], config: {}, required: true,
            })),
        };
        await loadModulesFromManifest(manifest, {
            registry,
            setupContext: { formId: 'uploads', root: form, form, target: form, scope: 'form', surface: 'server-rendered', state: {}, options: {}, on: () => () => {}, emit: async() => {} },
            matchContext: { root: form, form, surface: 'server-rendered' },
        });
    }, fields);

    return { uploads: () => uploads };
}

const addRow = async(page: Page, handle: string, count: number) => {
    await page.getByRole('button', { name: `Add ${handle}`, exact: true }).click();
    await expect(page.locator(`[data-formie-field-handle="${handle}"] [data-formie-repeater-item]`)).toHaveCount(count);
    // The Repeater announces the row after a short delay, which is when other modules used to bind it again.
    await page.waitForTimeout(150);
};

const drop = (page: Page, handle: string) => page.evaluate((handle) => {
    const zone = document.querySelector(`[data-formie-field-handle="${handle}"] [data-formie-upload-manager]`)!;
    const transfer = new DataTransfer();
    transfer.items.add(new File(['dropped'], 'dropped.txt', { type: 'text/plain' }));
    zone.dispatchEvent(new DragEvent('drop', { bubbles: true, cancelable: true, dataTransfer: transfer }));
}, handle);

const listItems = (page: Page, handle: string) => page.locator(`[data-formie-field-handle="${handle}"] [data-formie-upload-manager-list] [data-formie-upload-manager-item]`);

test('a file dropped on an Upload Manager in a Repeater row is added once', async ({ page }) => {
    const errors: string[] = [];
    page.on('pageerror', (error) => errors.push(error.message));
    const { uploads } = await open(page);

    await addRow(page, 'people', 1);
    await addRow(page, 'people', 2);
    await addRow(page, 'places', 1);

    for (const handle of ['topFiles', 'people.0.personFiles', 'people.1.personFiles', 'places.0.placeFiles']) {
        await drop(page, handle);
        await expect(listItems(page, handle).filter({ hasText: 'dropped.txt' }).first()).toBeVisible();
    }

    await expect.poll(uploads).toBe(4);
    for (const handle of ['topFiles', 'people.0.personFiles', 'people.1.personFiles', 'places.0.placeFiles']) {
        await expect(listItems(page, handle)).toHaveCount(1);
    }

    // A second file in the same row shows the sort controls, which only a single binding keeps in step.
    await drop(page, 'people.1.personFiles');
    await expect(listItems(page, 'people.1.personFiles')).toHaveCount(2);
    await expect(page.locator('[data-formie-field-handle="people.1.personFiles"] [data-formie-upload-manager-sort-controls]:visible')).toHaveCount(2);
    expect(errors).toEqual([]);
});

test('a Repeater row keeps one working Upload Manager after an earlier row is removed', async ({ page }) => {
    const { uploads } = await open(page);

    await addRow(page, 'people', 1);
    await addRow(page, 'people', 2);
    await page.locator('[data-formie-field-handle="people"] [data-formie-repeater-item]').first().getByRole('button', { name: 'Remove', exact: true }).click();
    await expect(page.locator('[data-formie-field-handle="people"] [data-formie-repeater-item]')).toHaveCount(1);

    await drop(page, 'people.1.personFiles');
    await expect(listItems(page, 'people.1.personFiles')).toHaveCount(1);
    await expect.poll(uploads).toBe(1);
});
