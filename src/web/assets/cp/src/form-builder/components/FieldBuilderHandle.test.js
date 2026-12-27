import React from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { afterEach, expect, it, vi } from 'vitest';
import { getIcon } from '@verbb/plugin-kit-icons';

let showFieldHandles = true;

vi.mock('@form-builder/hooks/useAppStore', () => {
    return {
        default: (selector) => { return selector({ showFieldHandles }); },
    };
});

vi.mock('@verbb/plugin-kit-react/components', () => {
    return {
        Button: ({ children, className, title }) => { return React.createElement('button', { className, title }, children); },
        Icon: ({ icon, className }) => { return React.createElement('i', { 'data-icon': icon, className }); },
    };
});

vi.mock('@verbb/plugin-kit-react/utils', () => {
    return {
        cn: (...values) => { return values.filter(Boolean).join(' '); },
    };
});

vi.mock('@utils/copyToClipboard', () => {
    return { copyToClipboardWithMeta: () => {} };
});

import '../../utils/formieIcons';
import { FieldBuilderHandle, shouldShowFieldHandle } from './FieldBuilderHandle';

afterEach(() => {
    vi.unstubAllGlobals();
    showFieldHandles = true;
});

const renderHandle = (handle, fieldType = { hasHandle: true }) => {
    vi.stubGlobal('Craft', { t: (_category, message) => { return message; } });

    return renderToStaticMarkup(React.createElement(FieldBuilderHandle, { handle, fieldType }));
};

it('hides the handle for field types without a Handle setting, such as Section and Summary', () => {
    expect(renderHandle('sectionHandleb0639aff7ede64080a885441f96a208c', { hasHandle: false })).toBe('');
    expect(renderHandle('emailAddress', {})).toContain('emailAddress');
    expect(shouldShowFieldHandle('sectionHandle1', { hasHandle: false }, true)).toBe(false);
    expect(shouldShowFieldHandle('emailAddress', { hasHandle: true }, true)).toBe(true);
    expect(shouldShowFieldHandle('emailAddress', undefined, true)).toBe(true);
    expect(shouldShowFieldHandle('emailAddress', { hasHandle: true }, false)).toBe(false);
});

it('uses the outline copy icon, which is registered for the builder', () => {
    const html = renderHandle('emailAddress');

    expect(html).toContain('data-icon="copy-outline"');
    expect(html).not.toContain('data-icon="clipboard"');
    expect(getIcon('copy-outline')).toBeTruthy();
});

it('cuts long handles short but keeps the full handle in the tooltip and the button label', () => {
    const handle = 'sectionHandleb0639aff7ede64080a885441f96a208c';
    const html = renderHandle(handle);

    expect(html).toMatch(new RegExp(`<span class="[^"]*\\btruncate\\b[^"]*" title="${handle}" aria-hidden="true">${handle}</span>`));
    expect(html).toContain('title="Copy to clipboard"');
    expect(html).toContain('<span class="sr-only">Copy to clipboard</span>');
});

it('renders nothing while field handles are hidden', () => {
    showFieldHandles = false;

    expect(renderHandle('emailAddress')).toBe('');
});
