import { describe, expect, it } from 'vitest';
import { collectMappableFields } from './clientEventTemplates.js';

const field = (type, handle) => ({
    type: `verbb\\formie\\fields\\${type}`, handle, label: handle, reference: `ref-${handle}`,
});
const page = {
    label: 'Page 1',
    rows: [{ fields: [field('Email', 'email'), field('SingleLineText', 'text'), field('Number', 'amount'), field('Dropdown', 'choice')] }],
};
const handles = (fieldTypes) => collectMappableFields([page], fieldTypes).map((item) => item.handle);

describe('collectMappableFields', () => {
    it('matches field classes to the field type handles in a template', () => {
        expect(handles(['email'])).toEqual(['email']);
        expect(handles(['number', 'calculations', 'single-line-text'])).toEqual(['text', 'amount']);
    });

    it('still matches field types given as class names', () => {
        expect(handles(['verbb\\formie\\fields\\Dropdown'])).toEqual(['choice']);
    });

    it('returns every field when a template accepts any type', () => {
        expect(handles([])).toEqual(['email', 'text', 'amount', 'choice']);
    });
});
