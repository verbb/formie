import { beforeAll, describe, expect, it } from 'vitest';

import { getFieldReferenceOptions } from './useFormTools';

beforeAll(() => {
    globalThis.Craft = {
        t: (_category, message) => { return message; },
    };
});

describe('field reference options', () => {
    it('uses canonical semantic metadata and explicit scopes for Table columns', () => {
        const values = {
            pages: [{
                rows: [{
                    fields: [{
                        _id: 'table-field',
                        type: 'TableField',
                        reference: 'table-reference',
                        handle: 'attendees',
                        label: 'Attendees',
                        columns: {
                            col1: { heading: 'Email', type: 'email' },
                            col2: { heading: 'Seats', type: 'number' },
                        },
                    }],
                }],
            }],
        };
        const getFieldTypeByType = () => ({
            isTableField: true,
            referenceValues: [],
        });

        const options = getFieldReferenceOptions(values, {
            getFieldTypeByType,
            target: 'variablePicker',
            variableTypes: ['email'],
        });

        expect(options).toHaveLength(1);
        expect(options[0]).toMatchObject({
            label: 'Attendees: Email',
            value: '{field:table-reference:col1;scope=first}',
            shape: 'inline',
            types: ['email', 'text'],
        });
    });

    it('marks a Table in the top-level picker, so a mapping can offer the whole Table', () => {
        const values = {
            pages: [{
                rows: [{
                    fields: [
                        { _id: 'table-field', type: 'TableField', reference: 'table-reference', handle: 'attendees', label: 'Attendees', columns: { col1: { heading: 'Email', type: 'email' } } },
                        { _id: 'text-field', type: 'TextField', reference: 'text-reference', handle: 'notes', label: 'Notes' },
                    ],
                }],
            }],
        };
        const getFieldTypeByType = (type) => {
            return type === 'TableField'
                ? { isTableField: true, referenceValues: [] }
                : { referenceValues: [{ kind: 'primary', types: ['text'], shape: 'inline', supportsVariablePicker: true }] };
        };

        const options = getFieldReferenceOptions(values, {
            getFieldTypeByType,
            target: 'variablePicker',
            variablePickerMode: 'topLevel',
        });

        expect(options.map((option) => { return [option.label, option.isTableField === true]; })).toEqual([
            ['Attendees', true],
            ['Notes', false],
        ]);
    });
});

describe('Table options', () => {
    const table = { _id: 'table-field', type: 'TableField', reference: 'table-reference', handle: 'parts', label: 'Parts', columns: { col1: { heading: 'Item', type: 'singleline' } } };
    const getFieldTypeByType = (type) => {
        return type === 'TableField' ? {
            isTableField: true,
            referenceValues: [
                { kind: 'selector', selector: 'summary', label: 'Formatted Summary', types: ['text'], shape: 'block', supportsFieldSelect: false, supportsBrowser: false, allowTransforms: false, meta: [] },
                { kind: 'selector', selector: 'default1', label: 'Default column', types: ['text'], shape: 'inline', meta: { rowScoped: true } },
            ],
        } : { isRepeatableParentField: type === 'RepeaterField', referenceValues: [] };
    };
    const getOptions = (field, options) => {
        return getFieldReferenceOptions({ pages: [{ rows: [{ fields: [field] }] }] }, { getFieldTypeByType, ...options });
    };
    const topLevel = { target: 'variablePicker', variablePickerMode: 'topLevel' };
    const inside = (type) => {
        return { _id: 'parent', type, reference: 'parent-reference', handle: 'parent', label: 'Parent', rows: [{ fields: [table] }] };
    };

    it('comes before the columns of a Table', () => {
        const [option] = getOptions(table, topLevel);

        expect(option.children.map(({ label, value, shape }) => { return [label, value, shape]; })).toEqual([
            ['Parts: Formatted Summary', '{field:table-reference:summary}', 'block'],
            ['Parts: Item', '{field:table-reference:col1;scope=first}', 'inline'],
        ]);
        expect(option.children[0].allowTransforms).toBe(false);
    });

    it('is offered inside a Group but not a Repeater, which has a Table for each row', () => {
        const summary = '{field:table-reference:summary}';
        const values = (field, options) => {
            return JSON.stringify(getOptions(field, options));
        };

        expect(values(inside('GroupField'), topLevel)).toContain(summary);

        for (const options of [topLevel, { target: 'variablePicker' }]) {
            expect(values(inside('RepeaterField'), options)).not.toContain('table-reference:summary');
            expect(values(inside('RepeaterField'), options)).toContain('table-reference:col1;scope=first');
        }
    });

    it('gives the columns of a Table inside a Group a row, like those of a Table on its own', () => {
        const [option] = getOptions(inside('GroupField'), topLevel);

        expect(option.children.map(({ label, value }) => { return [label, value]; })).toEqual([
            ['Parent: Parts: Formatted Summary', '{field:table-reference:summary}'],
            ['Parent: Parts: Item', '{field:table-reference:col1;scope=first}'],
        ]);
    });

    it('is not offered for conditions', () => {
        expect(getOptions(table, { target: 'fieldSelect' }).map(({ value }) => { return value; })).toEqual(['{field:table-reference:col1;scope=first}']);
    });
});

describe('element field link options', () => {
    it('only offer links where the field type says they fit', () => {
        const values = {
            pages: [{
                rows: [{
                    fields: [{
                        _id: 'entries-field',
                        type: 'EntriesField',
                        reference: 'entries-reference',
                        handle: 'association',
                        label: 'Association',
                    }],
                }],
            }],
        };
        const getFieldTypeByType = () => ({
            referenceValues: [
                { kind: 'primary', label: 'Formatted', types: ['text'] },
                { kind: 'selector', selector: 'title', label: 'Title', types: ['text'], meta: [] },
                { kind: 'selector', selector: 'link', label: 'Link', types: ['text'], allowTransforms: false, meta: { usages: ['richText'] } },
            ],
        });

        const options = getFieldReferenceOptions(values, { getFieldTypeByType, target: 'variablePicker' });
        const link = options.find((option) => { return option.value === '{field:entries-reference:link}'; });
        const title = options.find((option) => { return option.value === '{field:entries-reference:title}'; });

        expect(link).toMatchObject({ label: 'Association: Link', usages: ['richText'], allowTransforms: false });
        expect(title).not.toHaveProperty('usages');
    });
});

describe('address country options', () => {
    const addressValues = (countryEnabled) => {
        return {
            pages: [{
                rows: [{
                    fields: [{
                        _id: 'address-field',
                        type: 'AddressField',
                        reference: 'address-reference',
                        handle: 'address',
                        label: 'Address',
                        rows: [{ fields: [{ type: 'AddressLine', handle: 'address1', enabled: true }, { type: 'AddressCountry', handle: 'country', enabled: countryEnabled }] }],
                    }],
                }],
            }],
        };
    };
    const getFieldTypeByType = (type) => ({
        referenceValues: type !== 'AddressField' ? [] : [
            { kind: 'primary', label: 'Formatted', types: ['text'] },
            { kind: 'selector', selector: 'address1', label: 'Address 1', types: ['text'], meta: [] },
            { kind: 'selector', selector: 'country', label: 'Country', types: ['text'], meta: [] },
            { kind: 'selector', selector: 'country.label', label: 'Country (Label)', types: ['text'], meta: [] },
            { kind: 'selector', selector: 'country.value', label: 'Country (Value)', types: ['text'], meta: [] },
        ],
    });
    const countryOptions = (countryEnabled) => {
        return getFieldReferenceOptions(addressValues(countryEnabled), { getFieldTypeByType, target: 'variablePicker' })
            .map((option) => { return option.value; })
            .filter((value) => { return value.startsWith('{field:address-reference:country'); });
    };

    it('offers the country choices while the Country sub-field is enabled', () => {
        expect(countryOptions(true)).toEqual([
            '{field:address-reference:country}',
            '{field:address-reference:country.label}',
            '{field:address-reference:country.value}',
        ]);
    });

    it('leaves out every country choice when the Country sub-field is disabled', () => {
        expect(countryOptions(false)).toEqual([]);
    });
});

describe('integration actions', () => {
    it('refreshes metadata and sends test payloads through distinct endpoints', async() => {
        const calls = [];
        Craft.sendActionRequest = async(method, action, options) => {
            calls.push({ method, action, data: options.data });
            return { data: action.endsWith('send-test-payload') ? { success: true, status: 'succeeded' } : { fields: [] } };
        };
        const { refreshIntegrationFormSettings, sendIntegrationTestPayload } = await import('./useFormTools');
        expect(await refreshIntegrationFormSettings('webhook', { enabled: true }, { formId: 42 })).toEqual({ ok: true, data: { fields: [] } });
        expect(await sendIntegrationTestPayload('webhook', { enabled: true }, { formId: 42 })).toEqual({ ok: true, data: { success: true, status: 'succeeded' } });
        expect(calls).toEqual([
            { method: 'POST', action: 'formie/integrations/form-settings', data: { integration: 'webhook', formId: 42, settings: { enabled: true } } },
            { method: 'POST', action: 'formie/integrations/send-test-payload', data: { integration: 'webhook', formId: 42, settings: { enabled: true } } },
        ]);
    });

    it('does not show successful delivery for a rejected test send', async() => {
        Craft.sendActionRequest = async() => { return { data: { success: false, status: 'rejected', message: 'The test data was not delivered.' } }; };
        const { sendIntegrationTestPayload } = await import('./useFormTools');
        expect(await sendIntegrationTestPayload('webhook', {}, { formId: 42 })).toMatchObject({ ok: false, error: 'The test data was not delivered.' });
        Craft.sendActionRequest = async() => { return { data: { success: false } }; };
        expect(await sendIntegrationTestPayload('webhook', {}, { formId: 42 })).toMatchObject({ ok: false, error: 'Failed to send test data.' });
    });
});

describe('save as stencil', () => {
    it('sends the chosen stencil type only when one is given', async() => {
        const calls = [];
        Craft.sendActionRequest = async(method, action, options) => {
            calls.push({ method, action, data: options.data });
            return { data: { success: true } };
        };
        const { saveAsStencil } = await import('./useFormTools');
        const values = { title: 'Contact', handle: 'contact', pages: [] };

        expect(await saveAsStencil(values, { scope: 'project' })).toEqual({ ok: true, data: { success: true } });
        expect(await saveAsStencil(values)).toEqual({ ok: true, data: { success: true } });
        expect(calls).toEqual([
            { method: 'POST', action: 'formie/forms/save-as-stencil', data: { ...values, scope: 'project' } },
            { method: 'POST', action: 'formie/forms/save-as-stencil', data: values },
        ]);
    });
});
