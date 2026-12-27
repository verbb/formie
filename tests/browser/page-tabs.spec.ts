import { test, expect, type Page } from '@playwright/test';
import { build } from 'esbuild';
import { readFileSync } from 'node:fs';
import path from 'node:path';
import type { createFormieClient } from '../../packages/formie-browser/src';

// A page tab has to name the submission and site its form is for, as the Next button does (#3209).

declare global {
    interface Window {
        pageTabs: { createFormieClient: typeof createFormieClient };
    }
}

let script: string;

test.beforeAll(async () => {
    const imports = JSON.parse(
        readFileSync('packages/formie-browser/package.json', 'utf8'),
    ).imports;
    const result = await build({
        stdin: {
            contents: `export { createFormieClient } from './packages/formie-browser/src/js/core/create-formie-client';`,
            resolveDir: process.cwd(),
        },
        bundle: true,
        format: 'iife',
        globalName: 'pageTabs',
        loader: {
            '.css': 'text',
            '.svg': 'text',
            '.png': 'dataurl',
            '.webp': 'dataurl',
        },
        alias: Object.fromEntries(
            Object.entries(imports).map(([key, value]) => [
                key.replace('/*', ''),
                path.resolve(
                    'packages/formie-browser',
                    (typeof value === 'string'
                        ? value
                        : (value as { default: string }).default
                    ).replace('/*', ''),
                ),
            ]),
        ),
        write: false,
    });
    script = result.outputFiles[0].text;
});

type Reply = { status?: number; json: Record<string, unknown> };

// Answers each tab click with the next reply, and returns the fields each click posted.
async function mountForm(
    page: Page,
    inputs: string,
    replies: Reply[],
): Promise<Array<Record<string, string>>> {
    const posted: Array<Record<string, string>> = [];
    const tab = (id: string) =>
        `<a data-formie-tab-link data-formie-page-id="${id}" href="/page-tabs-set-page?pageId=${id}">Tab ${id}</a>`;

    await page.route('**/page-tabs-fixture', (route) =>
        route.fulfill({
            contentType: 'text/html',
            body: `<style>[data-formie-page-hidden] { display: none; }</style>
            <form data-formie data-formie-submit-method="ajax" method="post" action="/page-tabs-submit"
                data-formie-modules='{"contractVersion":2,"surface":"server-rendered","entries":[]}'>
                <input type="hidden" name="handle" value="contact">
                <input type="hidden" name="siteId" value="2">
                <input type="hidden" name="requestToken" value="request-1">
                ${inputs}
                <div data-formie-form-messages-top></div>
                ${tab('11')}${tab('12')}
                <section data-formie-page data-formie-page-id="11"><input name="fields[name]" value="Ben"></section>
                <section data-formie-page data-formie-page-id="12" data-formie-page-hidden><input name="fields[second]"></section>
            </form>`,
        }),
    );
    await page.route('**/page-tabs-set-page**', async (route) => {
        const data = await new Response(route.request().postDataBuffer(), {
            headers: {
                'content-type': route.request().headers()['content-type'],
            },
        }).formData();
        posted.push(
            Object.fromEntries(
                [...data].map(([name, value]) => [name, String(value)]),
            ),
        );
        const reply = replies[posted.length - 1];
        await route.fulfill({ status: reply.status ?? 200, json: reply.json });
    });
    await page.goto('/page-tabs-fixture');
    await page.addScriptTag({ content: script });
    await page.evaluate(async () => {
        await window.pageTabs
            .createFormieClient()
            .mount(document.querySelector('form')!, {
                mode: 'server-rendered',
                refreshTokens: false,
            });
    });

    return posted;
}

const changed = (pageId: string, version: number): Reply => ({
    json: {
        success: true,
        pageId,
        submissionUid: 'uid-1',
        session: { version, tokens: { request: `request-${version + 1}` } },
    },
});

test('a page tab names the submission and site the form is for', async ({
    page,
}) => {
    const posted = await mountForm(
        page,
        `<input type="hidden" name="expectedVersion" value="1"><input type="hidden" name="submissionUid" value="uid-1">`,
        [changed('12', 2)],
    );
    await page.getByText('Tab 12').click();
    await expect(page.locator('[name="fields[second]"]')).toBeVisible();
    await expect(page.locator('[name="expectedVersion"]')).toHaveValue('2');
    expect(posted[0]).toMatchObject({
        submissionUid: 'uid-1',
        siteId: '2',
        expectedVersion: '1',
        pageId: '12',
    });
});

test('a submission started by a page tab is continued by the next click', async ({
    page,
}) => {
    const posted = await mountForm(
        page,
        `<input type="hidden" name="expectedVersion" value="0">`,
        [changed('12', 1), changed('11', 2)],
    );
    await page.getByText('Tab 12').click();
    await expect(page.locator('[name="submissionUid"]')).toHaveValue('uid-1');
    await page.getByText('Tab 11').click();
    await expect(page.locator('[name="expectedVersion"]')).toHaveValue('2');
    expect(posted[0]).not.toHaveProperty('submissionUid');
    expect(posted[1]).toMatchObject({
        submissionUid: 'uid-1',
        expectedVersion: '1',
    });
});

test('a refused page tab keeps the submission and version', async ({
    page,
}) => {
    await mountForm(
        page,
        `<input type="hidden" name="expectedVersion" value="3"><input type="hidden" name="submissionUid" value="uid-1">`,
        [
            {
                status: 403,
                json: {
                    success: false,
                    pageId: null,
                    submissionUid: null,
                    errors: { form: ['Unable to perform the action.'] },
                    session: null,
                },
            },
        ],
    );
    await page.getByText('Tab 12').click();
    await expect(page.getByText('Unable to perform the action.')).toBeVisible();
    await expect(page.locator('[name="submissionUid"]')).toHaveValue('uid-1');
    await expect(page.locator('[name="expectedVersion"]')).toHaveValue('3');
    await expect(page.locator('[name="fields[name]"]')).toBeVisible();
});
