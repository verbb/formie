import { describe, expect, it } from 'vitest';
import { createValidationEngine } from '@verbb/plugin-kit-forms';

import { withGeneratedBlankOptions, withoutGeneratedBlankOptions } from '@form-builder/utils/optionAvailability';

describe('generated blank options in the sub-field editor', () => {
    const blankRow = { value: '', label: null, disabled: true };

    const dayField = (options) => {
        return {
            type: 'verbb\\formie\\fields\\subfields\\DateDayDropdown',
            label: 'Day',
            handle: 'day',
            options,
        };
    };

    // SchemaHelper indexes the Dropdown's required Option Label column as `options.*.label`.
    const { validate } = createValidationEngine({
        schema: [],
        fieldEntries: [{ path: 'options.*.label', field: { name: 'label', label: 'Option Label', required: true } }],
    });

    it('lets a Date dropdown sub-field pass the Option Label check', () => {
        const editorValues = dayField([blankRow, { label: 1, value: 1 }]);

        expect(Object.keys(validate(editorValues)?.fields ?? {})).toEqual(['options.0.label']);
        expect(validate(withoutGeneratedBlankOptions(editorValues).field)).toBeUndefined();
    });

    it('keeps the blank row Date dropdowns generate out of the editor and restores it on Apply', () => {
        const options = [blankRow, { label: 1, value: 1 }, { label: 2, value: 2 }];
        const { field, blankOptions } = withoutGeneratedBlankOptions(dayField(options));

        expect(field.options).toEqual([{ label: 1, value: 1 }, { label: 2, value: 2 }]);

        const applied = { ...field, label: 'Jour', options: [{ label: 'un', value: 1 }, { label: 2, value: 2 }] };

        expect(withGeneratedBlankOptions(applied, blankOptions).options).toEqual([
            blankRow,
            { label: 'un', value: 1 },
            { label: 2, value: 2 },
        ]);
    });

    it.each([
        ['a row with a label', { value: '', label: 'Choose a day', disabled: true }],
        ['a row with a value', { value: '0', label: '', disabled: true }],
        ['a blank row shown on the form', { value: '', label: '' }],
        ['a blank row someone has made visible', { value: '', label: '', availability: 'disabled' }],
    ])('leaves %s in the editor', (_name, row) => {
        const options = [row, { label: 1, value: 1 }];
        const { field, blankOptions } = withoutGeneratedBlankOptions(dayField(options));

        expect(field.options).toEqual(options);
        expect(blankOptions).toEqual([]);
    });

    it('only takes blank rows from the start of the list', () => {
        const options = [{ label: 1, value: 1 }, blankRow];
        const { field } = withoutGeneratedBlankOptions(dayField(options));

        expect(field.options).toEqual(options);
    });

    it('leaves fields without options unchanged', () => {
        const field = { label: 'Year', handle: 'year' };

        expect(withoutGeneratedBlankOptions(field)).toEqual({ field, blankOptions: [] });
        expect(withGeneratedBlankOptions(field, [])).toBe(field);
    });
});
