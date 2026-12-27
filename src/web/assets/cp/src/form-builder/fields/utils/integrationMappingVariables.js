// Destinations convert ordinary scalar values themselves. Block summaries are offered
// only where the server reports a free-text destination.
export const MAPPING_VARIABLE_CONFIG = {
    usage: 'integration',
    shapes: ['inline'],
    types: ['text', 'date', 'number', 'boolean'],
    groupFieldsByPage: true,
    groups: ['fieldsVariables', 'staticFormVariables', 'staticGeneralVariables', 'staticSiteVariables'],
};

export const SUMMARY_MAPPING_VARIABLE_CONFIG = {
    ...MAPPING_VARIABLE_CONFIG,
    shapes: ['inline', 'block'],
    includeBlockValues: true,
};

export const supportsMappingSummaries = (integrationField) => {
    return integrationField?.acceptsSummaries === true;
};

// A whole Table can only be picked where the server reports a destination that takes its rows, such as a Craft Table field.
export const supportsMappingTableRows = (integrationField) => {
    return integrationField?.acceptsTableRows === true;
};

// Picking a Table opens its columns, so the whole Table is added as the first choice there.
export const withWholeTableOptions = (variableCategories = {}) => {
    return Object.fromEntries(Object.entries(variableCategories).map(([key, items]) => {
        if (!Array.isArray(items)) {
            return [key, items];
        }

        return [key, items.map((item) => {
            if (!item?.isTableField || !Array.isArray(item.children) || !item.value) {
                return item;
            }

            const wholeTable = {
                label: `${item.label}: ${Craft.t('formie', 'All rows')}`,
                value: item.value,
                shape: 'inline',
                types: ['text'],
            };

            return { ...item, children: [wholeTable, ...item.children] };
        })];
    }));
};
