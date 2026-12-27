import { beforeAll, describe, expect, it } from 'vitest';

import { supportsMappingTableRows, withWholeTableOptions } from './integrationMappingVariables';

beforeAll(() => {
    globalThis.Craft = {
        t: (_category, message) => { return message; },
    };
});

describe('whole Table mapping options', () => {
    const categories = {
        fields: [
            {
                label: 'People',
                value: '{field:table-reference}',
                isTableField: true,
                children: [{ label: 'People: Name', value: '{field:table-reference:col1;scope=first}', shape: 'inline', types: ['text'] }],
            },
            {
                label: 'Guests',
                value: '{field:repeater-reference}',
                children: [{ label: 'Guests: Name', value: '{field:repeater-reference:name;scope=first}', shape: 'inline', types: ['text'] }],
            },
            { label: 'Notes', value: '{field:text-reference}', shape: 'inline', types: ['text'] },
        ],
    };

    it('offers the whole Table first among its columns', () => {
        const [table, repeater, text] = withWholeTableOptions(categories).fields;

        expect(table.children.map((child) => { return [child.label, child.value]; })).toEqual([
            ['People: All rows', '{field:table-reference}'],
            ['People: Name', '{field:table-reference:col1;scope=first}'],
        ]);
        expect(repeater).toBe(categories.fields[1]);
        expect(text).toBe(categories.fields[2]);
    });

    it('only offers it where the destination takes Table rows', () => {
        expect(supportsMappingTableRows({ acceptsTableRows: true })).toBe(true);
        expect(supportsMappingTableRows({ acceptsSummaries: true })).toBe(false);
        expect(supportsMappingTableRows(null)).toBe(false);
    });
});
