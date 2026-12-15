import { test, expect } from '@playwright/test';
import { build } from 'esbuild';
import { readFileSync } from 'node:fs';

declare global {
    interface Window {
        renderSectionPreview: (element: HTMLElement) => void;
    }
}

let script: string;
let styles: string;

test.beforeAll(async () => {
    const result = await build({
        stdin: {
            contents: `
                import React from 'react';
                import { flushSync } from 'react-dom';
                import { createRoot } from 'react-dom/client';
                import { PreviewSection } from './src/web/assets/cp/src/form-builder/components/preview/PreviewSection.jsx';

                window.renderSectionPreview = (element) => {
                    flushSync(() => createRoot(element).render(React.createElement(PreviewSection)));
                };
            `,
            resolveDir: process.cwd(),
            loader: 'jsx',
        },
        bundle: true,
        format: 'iife',
        jsx: 'automatic',
        loader: { '.jsx': 'jsx' },
        define: { 'process.env.NODE_ENV': '"production"' },
        write: false,
    });
    script = result.outputFiles[0].text;
    styles = readFileSync('src/web/assets/cp/src/form-builder/css/preview.css', 'utf8');
});

test('the Section line sits in the middle of its field card', async ({ page }) => {
    // The field card pads its content by 12px, as the builder's `p-3` does.
    await page.setContent(`
        <style>${styles}</style>
        <div id="card" style="padding: 12px; width: 600px; display: flow-root"><div id="content"></div></div>
    `);
    await page.addScriptTag({ content: script });
    await page.evaluate(() => window.renderSectionPreview(document.getElementById('content')!));
    await page.waitForFunction(() => document.querySelector('pk-separator')?.shadowRoot?.querySelector('.line'));

    const { above, below } = await page.evaluate(() => {
        const card = document.getElementById('card')!.getBoundingClientRect();
        const line = document.querySelector('pk-separator')!.shadowRoot!.querySelector('.line')!.getBoundingClientRect();

        return { above: line.top - card.top, below: card.bottom - line.bottom };
    });

    expect(Math.abs(above - below)).toBeLessThanOrEqual(1);
    // Taller than the builder's 48px minimum card would be needless empty space.
    expect(above + below + 1).toBeLessThanOrEqual(50);
});
