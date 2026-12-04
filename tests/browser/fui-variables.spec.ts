import { expect, test, type Page } from '@playwright/test';
import path from 'node:path';

// Formie 3 `--fui-` variables on Formie 4 markup, with the legacy classes the `legacyThemeClasses`
// setting adds. The bridge stylesheet must change nothing until a `--fui-` variable is set.
const origin = 'https://fui-variables.example.test';
const markup = `<form class="formie-form fui-i fui-form" data-formie>
    <div class="formie-message fui-alert formie-message-error fui-alert-error">Couldn't save</div>
    <div class="formie-page-tabs fui-tabs"><div class="formie-tab formie-tab-current fui-tab fui-tab-active"><a class="formie-tab-link">One</a></div><div class="formie-tab fui-tab"><a class="formie-tab-link">Two</a></div></div>
    <div class="formie-progress fui-progress"><div class="formie-progress-bar fui-progress-bar"><span class="formie-progress-value fui-progress-value">50%</span></div></div>
    <div class="formie-field fui-field formie-field-has-error fui-error">
        <div class="formie-field-layout fui-field-container">
            <label class="formie-label formie-field-label fui-label" for="name">Name</label>
            <div class="formie-field-content">
                <div class="formie-instructions fui-instructions">Help</div>
                <div class="formie-field-control fui-input-wrapper"><input id="name" class="formie-input fui-input formie-input-error"></div>
                <div class="formie-field-errors fui-errors"><p class="formie-field-error fui-error-message">Required</p></div>
            </div>
        </div>
    </div>
    <div class="formie-field fui-field"><div class="formie-field-control"><select class="formie-select fui-select"><option>One</option></select></div></div>
    <fieldset class="formie-field-layout fui-field-container fui-fieldset"><legend class="formie-label fui-legend">Topics</legend>
        <div class="formie-field-options formie-checkboxes-options fui-layout-wrap">
            <div class="formie-field-option formie-checkbox-option fui-checkbox"><input id="c1" type="checkbox" class="formie-input formie-checkbox-input fui-input fui-checkbox-input" checked><label for="c1" class="formie-field-option-label formie-checkbox-option-label fui-checkbox-label">News</label></div>
        </div>
    </fieldset>
    <div class="formie-button-container fui-btn-container">
        <button type="button" class="formie-button formie-button-secondary fui-btn fui-prev">Back</button>
        <button type="submit" class="formie-button formie-button-primary fui-btn fui-submit">Send</button>
        <button type="button" class="formie-button formie-button-primary formie-loading fui-btn fui-submit fui-loading" id="loading">Sending</button>
    </div>
</form>`;

const props = ['color', 'background-color', 'background-image', 'font-size', 'font-family', 'font-weight', 'line-height', 'padding-top', 'padding-left', 'margin-bottom', 'border-top-color', 'border-top-width', 'border-top-left-radius', 'box-shadow', 'gap', 'height', 'width', 'min-height', 'opacity', 'top', 'left'];

async function open(page: Page, layered: boolean, bridge: boolean, extraCss = ''): Promise<void> {
    const prefix = `/assets/${layered ? 'layered/' : ''}css/`;
    const links = ['formie-base.css', 'formie-theme.css', ...(bridge ? ['formie-fui-variables.css'] : [])]
        .map((file) => `<link rel="stylesheet" href="${prefix}${file}">`).join('');

    await page.route(`${origin}/**`, async (route) => {
        const url = new URL(route.request().url());

        if (url.pathname.startsWith('/assets/')) {
            await route.fulfill({ path: path.resolve('src/web/assets/frontend/dist', url.pathname.slice('/assets/'.length)), contentType: 'text/css' });
        } else {
            await route.fulfill({ contentType: 'text/html', body: `<!doctype html><html><head>${links}
                <style>*,*::before,*::after{transition:none!important;animation:none!important}</style>
                <style>${extraCss}</style></head><body>${markup}</body></html>` });
        }
    });
    await page.goto(origin);
}

async function computedStyles(page: Page): Promise<string[]> {
    return page.evaluate((props) => [...document.querySelectorAll('.formie-form, .formie-form *')].flatMap((element) => [null, '::before', '::after'].map((pseudo) => {
        const style = getComputedStyle(element, pseudo);

        return props.map((prop) => style.getPropertyValue(prop)).join('|');
    })), props);
}

for (const layered of [false, true]) {
    const mode = layered ? 'layered' : 'unlayered';

    test(`${mode} bridge changes nothing without --fui- variables`, async ({ page, browser }) => {
        await open(page, layered, false);
        const without = await computedStyles(page);
        const other = await browser.newPage();
        await open(other, layered, true);

        expect(await computedStyles(other)).toEqual(without);
        await other.close();
    });

    test(`${mode} bridge applies --fui- variables set on :root`, async ({ page }) => {
        await open(page, layered, true, `:root {
            --fui-primary-color: rgb(15, 118, 110); --fui-border-radius: 0px; --fui-font: Georgia, serif;
            --fui-label-font-size: 20px; --fui-input-border-radius: 7px; --fui-error-color: rgb(200, 0, 0);
            --fui-alert-padding: 30px; --fui-progress-bar-bg-color: rgb(9, 9, 9);
        }`);

        await expect(page.locator('.fui-submit').first()).toHaveCSS('background-color', 'rgb(15, 118, 110)');
        await expect(page.locator('.fui-submit').first()).toHaveCSS('border-top-left-radius', '0px');
        await expect(page.locator('.formie-form')).toHaveCSS('font-family', 'Georgia, serif');
        await expect(page.locator('.fui-label').first()).toHaveCSS('font-size', '20px');
        await expect(page.locator('#name')).toHaveCSS('border-top-left-radius', '7px');
        await expect(page.locator('.fui-error-message')).toHaveCSS('color', 'rgb(200, 0, 0)');
        await expect(page.locator('.fui-alert')).toHaveCSS('padding-top', '30px');
        await expect(page.locator('.fui-progress-bar')).toHaveCSS('background-color', 'rgb(9, 9, 9)');
        // Component variables stay with their component.
        await expect(page.locator('.formie-select')).toHaveCSS('border-top-left-radius', '7px');
        await expect(page.locator('.fui-alert')).toHaveCSS('border-top-left-radius', '0px');
        await expect(page.locator('.fui-checkbox-label')).not.toHaveCSS('color', 'rgb(200, 0, 0)');
    });

    test(`${mode} bridge applies --fui- variables set on the component`, async ({ page }) => {
        await open(page, layered, true, `
            .fui-btn { --fui-btn-font-size: 19px; }
            .fui-submit { --fui-submit-btn-bg-color: rgb(220, 53, 69); --fui-submit-btn-border-color: rgb(1, 1, 1); }
            .fui-input { --fui-input-font-size: 17px; }
            .fui-checkbox { --fui-check-label-padding-left: 40px; }
            .fui-loading { --fui-loading-border-color: rgb(3, 3, 3); }
        `);

        await expect(page.locator('.fui-submit').first()).toHaveCSS('background-color', 'rgb(220, 53, 69)');
        await expect(page.locator('.fui-submit').first()).toHaveCSS('border-top-color', 'rgb(1, 1, 1)');
        await expect(page.locator('.fui-prev')).toHaveCSS('font-size', '19px');
        await expect(page.locator('.fui-prev')).not.toHaveCSS('background-color', 'rgb(220, 53, 69)');
        await expect(page.locator('#name')).toHaveCSS('font-size', '17px');
        await expect(page.locator('.fui-checkbox-label')).toHaveCSS('padding-left', '40px');
        expect(await page.locator('#loading').evaluate((element) => getComputedStyle(element, '::after').borderLeftColor)).toBe('rgb(3, 3, 3)');
    });

    test(`${mode} Formie 4 variables set on the form still win`, async ({ page }) => {
        await open(page, layered, true, `
            :root { --fui-primary-color: rgb(15, 118, 110); }
            .formie-form { --formie-color-primary: rgb(1, 2, 3); --formie-button-font-size: 21px; }
        `);

        await expect(page.locator('.fui-submit').first()).toHaveCSS('background-color', 'rgb(1, 2, 3)');
        await expect(page.locator('.fui-submit').first()).toHaveCSS('font-size', '21px');
    });
}
