import { getRichTextText } from '@utils/tiptapUtils';

import { hasRichTextValue } from '@form-builder/utils/richTextValue';

export const usesQuestionFieldLabel = (fieldType) => {
    return fieldType?.labelSource === 'question';
};

export const getFieldDisplayLabel = (field, fieldType, fallback) => {
    const resolvedFallback = fallback || Craft.t('formie', 'Field');

    if (usesQuestionFieldLabel(fieldType)) {
        const questionText = getRichTextText(field?.question).trim();

        if (questionText) {
            return questionText;
        }
    }

    const shouldUseFieldLabel = fieldType?.hasLabel !== false;

    if (shouldUseFieldLabel) {
        return field?.label || fieldType?.label || resolvedFallback;
    }

    return fieldType?.label || resolvedFallback;
};

export const shouldShowFieldDisplayLabel = (field, fieldType) => {
    if (fieldType?.hasLabel !== false) {
        return true;
    }

    if (usesQuestionFieldLabel(fieldType)) {
        return hasRichTextValue(field?.question) || Boolean(getRichTextText(field?.question).trim());
    }

    return false;
};

const HIDDEN_LABEL_POSITION = 'verbb\\formie\\positions\\Hidden';

// Matches the front end, where an empty field position falls back to the form's default. Types without a
// Label Position setting (such as Hidden) never show a label, so they aren't marked.
export const isFieldLabelHidden = (field, fieldType, defaultLabelPosition) => {
    const entries = fieldType?.schemaIndex?.fieldEntries;

    if (!Array.isArray(entries) || !entries.some((entry) => { return entry?.path === 'labelPosition'; })) {
        return false;
    }

    return (field?.labelPosition || defaultLabelPosition) === HIDDEN_LABEL_POSITION;
};

export const hasQuestionFieldLabelContent = (field, fieldType) => {
    return usesQuestionFieldLabel(fieldType) && hasRichTextValue(field?.question);
};
