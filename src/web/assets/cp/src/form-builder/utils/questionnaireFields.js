export const fieldSupportsQuestionnaireResults = (field, fieldType) => {
    if (!fieldType?.isQuestionnaireField) {
        return false;
    }

    const when = fieldType?.questionnaireResultsWhen;

    if (!when?.property || !Array.isArray(when.values) || when.values.length === 0) {
        return true;
    }

    return when.values.includes(field?.[when.property]);
};

export const formHasQuestionnaireFields = (values = {}, getFieldTypeByType = null) => {
    const pages = Array.isArray(values?.pages) ? values.pages : [];

    if (typeof getFieldTypeByType !== 'function') {
        return false;
    }

    const supportsResults = (field) => {
        return fieldSupportsQuestionnaireResults(field, getFieldTypeByType(field?.type));
    };
    const isGroupedSurvey = (child) => {
        return child?.type === 'verbb\\formie\\fields\\Survey' && supportsResults(child);
    };

    for (const page of pages) {
        for (const row of page?.rows || []) {
            for (const field of row?.fields || []) {
                if (supportsResults(field)) {
                    return true;
                }

                if (field?.type === 'verbb\\formie\\fields\\Group') {
                    const rows = field.rows ?? field.settings?.rows ?? [];

                    for (const childRow of rows) {
                        if (childRow?.fields?.some(isGroupedSurvey)) {
                            return true;
                        }
                    }
                }
            }
        }
    }

    return false;
};

export const formHasQuizFields = (values = {}, getFieldTypeByType = null) => {
    const pages = Array.isArray(values?.pages) ? values.pages : [];

    for (const page of pages) {
        for (const row of page?.rows || []) {
            for (const field of row?.fields || []) {
                const fieldType = typeof getFieldTypeByType === 'function'
                    ? getFieldTypeByType(field?.type)
                    : null;

                if (fieldType?.type?.includes('\\Quiz') || field?.type?.includes('\\Quiz')) {
                    return true;
                }
            }
        }
    }

    return false;
};
