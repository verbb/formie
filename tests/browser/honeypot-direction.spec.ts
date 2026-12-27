import { test, expect } from '@playwright/test';

// The honeypot is moved off screen, which must not widen the page in either text direction.
for (const dir of ['ltr', 'rtl']) {
    for (const width of [375, 1280]) {
        test(`the honeypot doesn't add horizontal scroll on a ${dir} page at ${width}px`, async ({ page }) => {
            await page.setViewportSize({ width, height: 900 });
            await page.goto(`/browser-rendered?honeypot=1&dir=${dir}`);
            const honeypot = page.locator('form[data-formie] .formie-hp');
            await expect(honeypot).toHaveCount(1);
            await expect(honeypot.locator('input')).toHaveAttribute('tabindex', '-1');

            const measured = await page.evaluate(() => ({
                scrollWidth: document.documentElement.scrollWidth,
                clientWidth: document.documentElement.clientWidth,
                honeypotRight: document.querySelector('.formie-hp')!.getBoundingClientRect().right,
                honeypotLeft: document.querySelector('.formie-hp')!.getBoundingClientRect().left,
            }));
            expect(measured.scrollWidth).toBe(measured.clientWidth);
            // Still off screen, so visitors never see it.
            expect(measured.honeypotRight <= 0 || measured.honeypotLeft >= measured.clientWidth).toBe(true);
        });
    }
}
