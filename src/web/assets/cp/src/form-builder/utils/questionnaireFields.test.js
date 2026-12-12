import { expect, it } from 'vitest';

import { formHasQuestionnaireFields } from './questionnaireFields';

it('shows grouped option-based survey results while leaving other nested fields alone', () => {
    const survey = 'verbb\\formie\\fields\\Survey';
    const getType = (type) => {
        return {
            isQuestionnaireField: type === survey,
            questionnaireResultsWhen: { property: 'displayType', values: ['radio'] },
        };
    };
    const form = (type, displayType) => {
        const question = { type: survey, displayType };
        const parent = { type, rows: [{ fields: [question] }] };

        return { pages: [{ rows: [{ fields: [parent] }] }] };
    };

    expect(formHasQuestionnaireFields(form('verbb\\formie\\fields\\Group', 'radio'), getType)).toBe(true);
    expect(formHasQuestionnaireFields(form('verbb\\formie\\fields\\Group', 'singleLineText'), getType)).toBe(false);
    expect(formHasQuestionnaireFields(form('verbb\\formie\\fields\\Repeater', 'radio'), getType)).toBe(false);
});
