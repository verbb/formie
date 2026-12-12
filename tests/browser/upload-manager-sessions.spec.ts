import { test, expect, type Page } from '@playwright/test';

// A new visitor has no session until their first upload. Files chosen together must still share one session,
// or the submit refuses the ones staged in another session's temporary folder.
const files = [
    { name: 'first.txt', mimeType: 'text/plain', buffer: Buffer.from('First file contents') },
    { name: 'second.txt', mimeType: 'text/plain', buffer: Buffer.from('Second file contents') },
    { name: 'third.txt', mimeType: 'text/plain', buffer: Buffer.from('Third file contents') },
];

async function openFirstVisit(page: Page) {
    await page.addInitScript(() => {
        document.addEventListener('formie:mount:after', () => {
            document.documentElement.dataset.formieReady = 'true';
        });
    });
    await page.goto('/browser-upload-reset?mode=multiple');
    await expect(page.locator('html')).toHaveAttribute('data-formie-ready', 'true');
    expect((await page.context().cookies()).map((cookie) => cookie.name)).not.toContain('CraftSessionId');

    return page.locator('form[data-formie]');
}

async function chooseFilesAtOnce(page: Page, name: string, count: number) {
    const form = await openFirstVisit(page);
    await page.getByRole('textbox', { name: 'Visitor name', exact: true }).fill(name);
    await form.locator('input[type="file"]').setInputFiles(files.slice(0, count));
    await expect(form.locator('[data-formie-upload-manager-item].is-complete')).toHaveCount(count);
    await page.waitForFunction(
        () => Date.now() - Number(document.querySelector<HTMLInputElement>('input[name="formStartedAt"]')?.value) >= 3500,
    );

    return form;
}

for (const count of [2, 3]) {
    test(`${count} files chosen at once on a first visit submit together`, async ({ page, request }) => {
        test.setTimeout(60000);
        const name = `Upload sessions ${count} ${Date.now()}`;
        const form = await chooseFilesAtOnce(page, name, count);
        const next = form.locator('[data-formie-action="submit"]:visible');

        await next.click();
        await page.getByRole('textbox', { name: 'Confirmation', exact: true }).fill('Confirmed');
        await next.click();
        await expect(page.getByText('Submission saved.', { exact: true })).toBeVisible();

        const saved = (await (await request.get('/browser-upload-saved')).json()).filter((row: { name: string }) => row.name === name);
        expect(saved).toHaveLength(1);
        expect(saved[0].files.map((file: { contents: string }) => file.contents).sort()).toEqual(
            files.slice(0, count).map((file) => file.buffer.toString()).sort(),
        );
    });
}

// A file removed while it waits for the first upload to start the session must not be sent once its turn comes.
test('a file removed while waiting for its turn is never uploaded', async ({ page }) => {
    const sent: string[] = [];
    let held = false;

    await page.route(/file-upload(\/|%2F)upload/, async (route) => {
        sent.push(route.request().postDataBuffer()?.toString('latin1').match(/filename="([^"]+)"/)?.[1] ?? '');

        // Hold the first upload, so the second is still waiting when it's removed.
        if (!held) {
            held = true;
            await new Promise((resolve) => setTimeout(resolve, 2000));
        }

        await route.continue();
    });

    const form = await openFirstVisit(page);
    await form.locator('input[type="file"]').setInputFiles(files.slice(0, 2));
    await form.getByRole('button', { name: 'Remove second.txt' }).click();
    await expect(form.locator('[data-formie-upload-manager-item].is-complete')).toHaveCount(1);
    await page.waitForTimeout(1000);

    expect(sent).toEqual(['first.txt']);
    await expect(form.locator('[data-formie-upload-manager-item]')).toHaveText([/first\.txt/]);
});

// Client-rendered forms stage every file when the form is submitted, all at once.
for (const adapter of ['react', 'vue', 'web-components']) {
    test(`${adapter}: several files submitted on a first visit are staged in one session`, async ({ page }) => {
        await page.goto(`/browser-fixture?adapter=${adapter}&form=valueCountContract`);
        const host = page.locator('#host');
        await expect(host.getByLabel('Documents', { exact: true })).toBeVisible();
        expect((await page.context().cookies()).map((cookie) => cookie.name)).not.toContain('CraftSessionId');

        const staged: number[] = [];
        page.on('response', (response) => {
            if (response.url().includes('file-upload') && response.url().includes('upload')) {
                staged.push(response.status());
            }
        });
        await host.getByLabel('Documents', { exact: true }).setInputFiles(files.slice(0, 2));
        await host.locator('button[type="submit"]').click();
        await expect(host).toContainText('Submission saved.');
        expect(staged).toEqual([200, 200]);
    });
}
