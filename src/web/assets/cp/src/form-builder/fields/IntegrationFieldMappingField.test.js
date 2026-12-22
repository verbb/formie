import React from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import {
    MappingValueControl,
    getDefaultMappingMode,
    getMappingIntegrationFields,
    isSingleFieldCustomValue,
    getUnavailableMappingFields,
    normalizeMappingValue,
} from './IntegrationFieldMappingField';

const controls = vi.hoisted(() => {
    globalThis.Craft = { t: (_category, text) => {return text} };
    return { picker: null, input: null, actions: [] };
});

vi.mock('@verbb/plugin-kit-react/utils', () => {return {
    cn: (...values) => {return values.filter(Boolean).join(' ')},
}});
vi.mock('@verbb/plugin-kit-react/forms', () => {return {
    FieldLayout: () => {return null},
    useEngineField: vi.fn(),
}});
vi.mock('@form-builder/hooks/useFormTools', () => {return {
    refreshIntegrationFormSettings: vi.fn(),
}});
vi.mock(
    '@form-builder/fields/components/FormBuilderVariablePickerControl',
    () => {return {
        FormBuilderVariablePickerControl: (props) => {
            controls.picker = props;
            return null;
        },
    }},
);
vi.mock('@form-builder/fields/variable-picker/VariablePickerInputCell', () => {return {
    VariablePickerInputCell: (props) => {
        controls.input = props;
        return null;
    },
}});
vi.mock('@form-builder/fields/components/VariablePickerActionsMenu', () => {return {
    VariablePickerActionsMenu: ({ children }) => {return children},
}});
vi.mock('@verbb/plugin-kit-react/components', () => {return {
    Button: () => {return null},
    Icon: () => {return null},
    Input: (props) => {
        controls.input = props;
        return null;
    },
    DropdownItem: (props) => {
        controls.actions.push(props);
        return null;
    },
}});

const options = [
    { label: 'Open', value: 2 },
    { label: 'Pending', value: 3 },
    { label: 'Zero', value: 0 },
    { label: 'Encoded', value: 'A/B + % {x}' },
];
const renderMapping = (storedValue, overrides = {}) => {
    controls.picker = null;
    controls.input = null;
    controls.actions = [];
    const onChange = vi.fn();
    renderToStaticMarkup(
        React.createElement(MappingValueControl, {
            mappingValue: normalizeMappingValue(storedValue),
            mappingKind: storedValue?.kind,
            onChange,
            variableCategories: {},
            baseVariableOptionIndex: {
                labelByValue: new Map(),
                optionByValue: new Map(),
            },
            baseFieldOptionValues: new Set(),
            integrationFieldOptions: options,
            variableTransformerRegistry: {},
            globalVariableCategoryLabels: {},
            variableCategoryOrder: [],
            ...overrides,
        }),
    );
    return onChange;
};

beforeEach(() => {
    vi.stubGlobal('Craft', { t: (_category, text) => {return text} });
    controls.picker = null;
    controls.input = null;
    controls.actions = [];
});

describe('integration provider option mappings', () => {
    it.each([
        2,
        '2',
        { value: 2 },
        { kind: 'text', value: '2' },
        { kind: 'literal', value: '2' },
    ])(
        'displays saved and migrated Open values in the picker: %j',
        (storedValue) => {
            renderMapping(storedValue);
            expect(controls.picker?.value).toBe('{providerOption:2}');
            expect(
                controls.picker.variableOptionIndex.labelByValue.get(
                    controls.picker.value,
                ),
            ).toBe('Open');
            expect(controls.input).toBeNull();
        },
    );

    it.each([0, { kind: 'literal', value: 0 }])(
        'preserves a zero-valued provider option: %j',
        (storedValue) => {
            renderMapping(storedValue);
            expect(controls.picker?.value).toBe('{providerOption:0}');
        },
    );

    it.each(['2', '0', 'A/B + % {x}'])(
        'stores a selected option literally and restores its picker identity: %s',
        (value) => {
            const onChange = renderMapping('');
            controls.picker.onChange(
                `{providerOption:${encodeURIComponent(value)}}`,
            );
            expect(onChange).toHaveBeenCalledWith({ kind: 'literal', value });
            renderMapping(
                JSON.parse(JSON.stringify(onChange.mock.calls[0][0])),
            );
            expect(controls.picker?.value).toBe(
                `{providerOption:${encodeURIComponent(value)}}`,
            );
        },
    );

    it('keeps existing provider tokens and field references selectable', () => {
        renderMapping('{providerOption:2}');
        expect(controls.picker?.value).toBe('{providerOption:2}');
        renderMapping({
            kind: 'reference',
            value: '{field:deleted;transform=upper|Fallback}',
        });
        expect(controls.picker?.value).toBe(
            '{field:deleted;transform=upper|Fallback}',
        );
    });

    it('preserves reference and empty selections', () => {
        const onChange = renderMapping('');
        controls.picker.onChange('{field:contact}');
        controls.picker.onChange('');
        expect(onChange.mock.calls).toEqual([
            [{ kind: 'reference', value: '{field:contact}' }],
            [{ kind: 'reference', value: '' }],
        ]);
    });

    it.each([
        { kind: 'literal', value: '99' },
        { kind: 'text', value: 'Ticket {field:contact}' },
    ])(
        'retains custom values without a matching provider option: %j',
        (storedValue) => {
            renderMapping(storedValue);
            expect(controls.input?.value).toBe(storedValue.value);
            expect(controls.picker).toBeNull();
        },
    );

    it.each([
        { kind: 'literal', value: '' },
        { kind: 'text', value: '' },
    ])(
        'shows an empty stored slot as unmapped in the picker: %j',
        (storedValue) => {
            renderMapping(storedValue);
            expect(controls.picker?.value).toBe('');
            expect(controls.input).toBeNull();
        },
    );

    it('does not reinterpret an explicit reference as a literal option', () => {
        renderMapping(
            { kind: 'reference', value: '{field:contact}' },
            {
                integrationFieldOptions: [
                    { label: 'Literal token', value: '{field:contact}' },
                ],
            },
        );
        expect(controls.picker?.value).toBe('{field:contact}');
    });
});

describe('default mapping mode', () => {
    const decide = (overrides) => {
        return getDefaultMappingMode({
            mappingKind: undefined,
            mappingValue: '',
            comparableMappingValue: '',
            fieldOptionValues: new Set(['{submission:title}']),
            providerOptionValue: '',
            isEmptyOnMount: false,
            ...overrides,
        });
    };

    it.each([
        ['an empty literal', 'literal'],
        ['an empty text value', 'text'],
    ])('shows %s that loaded empty as unmapped', (_name, mappingKind) => {
        expect(decide({ mappingKind, isEmptyOnMount: true })).toBe('field');
    });

    it('keeps a picked reference in the picker on a row that loaded empty, even when the token is not in the picker list', () => {
        const value = '{form:name;transform=lower}';
        expect(decide({ mappingKind: 'reference', mappingValue: value, comparableMappingValue: value, isEmptyOnMount: true })).toBe('field');
    });

    it.each([
        ['literal', 'literal'],
        ['text', 'custom'],
    ])('keeps the %s input when a value that loaded set is cleared', (mappingKind, mode) => {
        expect(decide({ mappingKind, isEmptyOnMount: false })).toBe(mode);
    });

    it.each([
        ['literal', 'abc', 'literal'],
        ['text', 'Hello {submission:title}', 'custom'],
        ['reference', '{submission:title}', 'field'],
    ])('uses the stored %s kind for a set value', (mappingKind, value, mode) => {
        expect(decide({ mappingKind, mappingValue: value, comparableMappingValue: value })).toBe(mode);
        expect(decide({ mappingKind, mappingValue: value, comparableMappingValue: value, isEmptyOnMount: true })).toBe(mode);
    });

    it('shows a provider option in the picker', () => {
        expect(decide({ mappingKind: 'literal', mappingValue: '2', providerOptionValue: '{providerOption:2}' })).toBe('field');
    });
});

describe('getUnavailableMappingFields', () => {
    const integrationFields = [{ handle: 'title', name: 'Title' }];

    it('lists mapped rows the destination no longer offers', () => {
        const fields = getUnavailableMappingFields({
            title: { kind: 'reference', value: '{field:headline}' },
            plainText: { kind: 'reference', value: '{field:headline}' },
            legacy: 'Static',
        }, integrationFields);

        expect(fields.map((field) => {return [field.handle, field.name, field.isUnavailable]})).toEqual([
            ['plainText', 'plainText', true],
            ['legacy', 'legacy', true],
        ]);
    });

    it('drops a row once it is cleared', () => {
        expect(getUnavailableMappingFields({
            plainText: { kind: 'reference', value: '' },
            email: '',
            slug: { type: 'none', value: 'x' },
        }, integrationFields)).toEqual([]);
        expect(getUnavailableMappingFields([], integrationFields)).toEqual([]);
        expect(getUnavailableMappingFields(null, integrationFields)).toEqual([]);
    });
});

describe('getMappingIntegrationFields', () => {
    const field = {
        selectedCollectionField: 'entryTypeSection',
        integrationFieldCollections: [
            { id: 'section:news', fields: [{ handle: 'summary', name: 'Intro text' }] },
            { id: 'section:pages', fields: [{ handle: 'body', name: 'Body' }] },
            { id: 'section:empty', fields: [] },
        ],
        integrationFields: [{ handle: 'summary', name: 'Intro text' }],
    };
    const handles = (selected) => {return getMappingIntegrationFields(field, selected).map(({ handle }) => {return handle})};

    it('follows the selected destination', () => {
        expect(handles('section:news')).toEqual(['summary']);
        expect(handles('section:pages')).toEqual(['body']);
    });

    it('lists nothing for a destination with no fields', () => {
        expect(handles('section:empty')).toEqual([]);
    });

    it('keeps the saved fields when the selection is not listed', () => {
        expect(handles(null)).toEqual(['summary']);
        expect(handles('3:5')).toEqual(['summary']);
        expect(getMappingIntegrationFields({ integrationFields: field.integrationFields }, 'section:pages')).toHaveLength(1);
    });
});

describe('isSingleFieldCustomValue', () => {
    const fieldOptionValues = new Set(['{field:phone}', '{field:people}']);

    it('spots a Custom Value that is only one field', () => {
        expect(isSingleFieldCustomValue('{field:phone}', fieldOptionValues)).toBe(true);
        expect(isSingleFieldCustomValue(' {field:people} ', fieldOptionValues)).toBe(true);
    });

    it('leaves text, transforms and other variables alone', () => {
        expect(isSingleFieldCustomValue('Call {field:phone}', fieldOptionValues)).toBe(false);
        expect(isSingleFieldCustomValue('{field:phone;transform=upper}', fieldOptionValues)).toBe(false);
        expect(isSingleFieldCustomValue('{form:handle}', fieldOptionValues)).toBe(false);
        expect(isSingleFieldCustomValue('', fieldOptionValues)).toBe(false);
    });
});
