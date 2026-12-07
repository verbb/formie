import { beforeEach, describe, expect, it, vi } from 'vitest';

const TEST_TRANSLATABLE_CONFIG = {
    form: ['title'],
    formSettings: ['errorMessage'],
    page: ['label'],
    pageSettings: ['submitButtonLabel'],
    notification: ['subject', 'content', 'fromName', 'replyToName'],
    fieldInstance: ['required'],
    fieldTypes: {
        'verbb\\formie\\fields\\SingleLineText': [
            'label',
            'instructions',
            'placeholder',
            'defaultValue',
            'validationMessages',
        ],
        'verbb\\formie\\base\\OptionsField': [
            'label',
            'options',
        ],
        'verbb\\formie\\fields\\Table': [
            'label',
            'addRowLabel',
            'columns',
        ],
        'verbb\\formie\\fields\\Name': [
            'label',
            'instructions',
            'validationMessages',
        ],
        'verbb\\formie\\fields\\Dropdown': [
            'label',
            'options',
            'instructions',
            'validationMessages',
        ],
        'verbb\\formie\\fields\\Group': [
            'label',
            'instructions',
            'validationMessages',
        ],
        'verbb\\formie\\fields\\Repeater': [
            'label',
            'addRowLabel',
            'instructions',
            'validationMessages',
        ],
        'verbb\\formie\\fields\\Date': [
            'label',
            'instructions',
        ],
        'verbb\\formie\\fields\\subfields\\DateDayDropdown': [
            'label',
            'options',
        ],
    },
    scalarKeys: ['label', 'title', 'subject', 'content'],
    nestedKeys: ['options', 'columns'],
};

vi.mock('@form-builder/hooks/useAppStore', () => {
    return {
        default: {
            getState: () => ({
                translatableProperties: TEST_TRANSLATABLE_CONFIG,
            }),
        },
    };
});

import {
    extractSiteTranslationsFromFormData,
    mergeSiteOverridesIntoFormData,
    stripTranslatableValuesToCanonical,
} from './siteOverrides.js';
import { saveFormSnapshot } from './formBuilderSnapshot.js';

describe('siteOverrides', () => {
    const canonicalData = {
        title: 'Primary title',
        settings: {
            errorMessage: 'Primary error',
            submitMethod: 'ajax',
        },
        pages: [
            {
                uid: 'page-1',
                _handle: 'pageOne',
                label: 'Page 1',
                settings: {
                    submitButtonLabel: 'Submit',
                },
                rows: [
                    {
                        fields: [
                            {
                                uid: 'field-1',
                                reference: 'name-field',
                                fieldId: 101,
                                type: 'verbb\\formie\\fields\\SingleLineText',
                                label: 'Name',
                                handle: 'name',
                                required: true,
                            },
                            {
                                uid: 'field-2',
                                reference: 'choice-field',
                                fieldId: 102,
                                type: 'verbb\\formie\\base\\OptionsField',
                                label: 'Choice',
                                handle: 'choice',
                                required: false,
                                options: [
                                    { value: 'a', label: 'Option A' },
                                    { value: 'b', label: 'Option B' },
                                ],
                            },
                            {
                                uid: 'field-3',
                                fieldId: 103,
                                type: 'verbb\\formie\\fields\\Table',
                                label: 'Table',
                                handle: 'table',
                                columns: [
                                    { handle: 'col1', heading: 'Column 1' },
                                ],
                            },
                        ],
                    },
                ],
            },
        ],
        notifications: [
            {
                handle: 'admin',
                uid: 'notif-1',
                subject: 'Primary subject',
                content: 'Primary content',
                fromName: 'Primary from',
                replyToName: 'Primary reply',
            },
        ],
    };

    beforeEach(() => {
        vi.clearAllMocks();
    });

    it.each([false, true])('translates a Name label with multiple fields set to %s', (useMultipleFields) => {
        const canonical = {
            pages: [{
                uid: 'name-page',
                rows: [{
                    fields: [{
                        type: 'verbb\\formie\\fields\\Name',
                        definitionId: 201,
                        reference: 'name-reference',
                        label: 'Name',
                        useMultipleFields,
                        rows: [{
                            fields: [{
                                type: 'verbb\\formie\\fields\\SingleLineText',
                                definitionId: useMultipleFields ? 202 : null,
                                reference: useMultipleFields ? 'first-name' : null,
                                label: 'First Name',
                                handle: 'firstName',
                            }],
                        }],
                    }],
                }],
            }],
        };
        const values = structuredClone(canonical);
        values.pages[0].rows[0].fields[0].label = 'Nom';

        // Saving assigns references to editor-only Name children as well.
        const snapshot = saveFormSnapshot(values);
        expect(snapshot.pages[0].rows[0].fields[0].rows[0].fields[0].reference).toBeTruthy();
        expect(extractSiteTranslationsFromFormData(canonical, snapshot).fieldOverrides).toEqual({
            201: { label: 'Nom' },
        });

        if (useMultipleFields) {
            snapshot.pages[0].rows[0].fields[0].rows[0].fields[0].label = 'Prénom';
            expect(extractSiteTranslationsFromFormData(canonical, snapshot).fieldOverrides).toEqual({
                201: { label: 'Nom' },
                202: { label: 'Prénom' },
            });
        }
    });

    it('merges form root, settings, page, field, and notification overrides', () => {
        const merged = mergeSiteOverridesIntoFormData(canonicalData, {
            title: 'French title',
            settings: {
                errorMessage: 'French error',
            },
            pages: {
                'page-1': {
                    label: 'Page FR',
                    settings: {
                        submitButtonLabel: 'Envoyer',
                    },
                },
            },
            notifications: {
                admin: {
                    subject: 'Sujet FR',
                    fromName: 'De FR',
                },
            },
            fieldInstanceOverrides: {
                'name-field': {
                    required: false,
                },
            },
        }, {
            101: {
                label: 'Nom',
            },
            102: {
                options: [
                    { value: 'a', label: 'Option A FR' },
                ],
            },
            103: {
                columns: [
                    { handle: 'col1', heading: 'Colonne 1' },
                ],
            },
        });

        expect(merged.title).toBe('French title');
        expect(merged.settings.errorMessage).toBe('French error');
        expect(merged.settings.submitMethod).toBe('ajax');
        expect(merged.pages[0].label).toBe('Page FR');
        expect(merged.pages[0].settings.submitButtonLabel).toBe('Envoyer');
        expect(merged.pages[0].rows[0].fields[0].label).toBe('Nom');
        expect(merged.pages[0].rows[0].fields[0].required).toBe(false);
        expect(merged.pages[0].rows[0].fields[1].options[0].label).toBe('Option A FR');
        expect(merged.pages[0].rows[0].fields[1].options[1].label).toBe('Option B');
        expect(merged.pages[0].rows[0].fields[2].columns[0].heading).toBe('Colonne 1');
        expect(merged.notifications[0].subject).toBe('Sujet FR');
        expect(merged.notifications[0].fromName).toBe('De FR');
        expect(merged.notifications[0].content).toBe('Primary content');
    });

    it('merges page overrides keyed by handle when page has uid', () => {
        const merged = mergeSiteOverridesIntoFormData(canonicalData, {
            pages: {
                pageOne: {
                    label: 'Page FR by handle',
                },
            },
        });

        expect(merged.pages[0].label).toBe('Page FR by handle');
    });

    it('does not translate a synced field added since the source data loaded', () => {
        const canonical = {
            pages: [{
                uid: 'synced-page',
                rows: [{
                    fields: [{
                        type: 'verbb\\formie\\fields\\SingleLineText',
                        definitionId: 10,
                        reference: 'first-name',
                        label: 'First Name',
                    }],
                }],
            }],
        };
        const values = structuredClone(canonical);
        values.pages[0].rows[0].fields[0].label = 'Prénom';

        // Added from Existing fields as a synced field, so it keeps the shared definition's ID.
        values.pages[0].rows.push({
            fields: [{
                type: 'verbb\\formie\\fields\\SingleLineText',
                definitionId: 77,
                isSynced: true,
                reference: 'email',
                label: 'Email',
            }],
        });

        expect(extractSiteTranslationsFromFormData(canonical, values).fieldOverrides).toEqual({
            10: { label: 'Prénom' },
        });
    });

    describe('a synced field added since the source data loaded, with its picked values', () => {
        const canonical = {
            pages: [{
                uid: 'synced-page',
                rows: [{
                    fields: [{
                        type: 'verbb\\formie\\fields\\SingleLineText',
                        definitionId: 10,
                        reference: 'first-name',
                        label: 'First Name',
                    }],
                }],
            }],
        };
        const addSyncedField = (label) => {
            const values = structuredClone(canonical);
            values.pages[0].rows.push({
                fields: [{
                    type: 'verbb\\formie\\fields\\SingleLineText',
                    definitionId: 77,
                    isSynced: true,
                    reference: 'email',
                    label,
                    instructions: 'Your email',
                    required: true,
                    _syncSource: { label: 'Email', instructions: 'Your email', required: false },
                }],
            });

            return values;
        };

        it('translates only the values edited on this site', () => {
            const translations = extractSiteTranslationsFromFormData(canonical, addSyncedField('Courriel'));

            expect(translations.fieldOverrides).toEqual({ 77: { label: 'Courriel' } });
            expect(extractSiteTranslationsFromFormData(canonical, addSyncedField('Email')).fieldOverrides).toBeUndefined();
        });

        it('posts its picked values as the source content', () => {
            const field = stripTranslatableValuesToCanonical(addSyncedField('Courriel'), canonical).pages[0].rows[1].fields[0];

            // Placement settings such as required stay as set, like any field added on this site.
            expect(field.label).toBe('Email');
            expect(field.required).toBe(true);
        });
    });

    it('extracts only changed translatable values', () => {
        const formData = mergeSiteOverridesIntoFormData(canonicalData, {
            title: 'French title',
            settings: {
                errorMessage: 'French error',
            },
            pages: {
                'page-1': {
                    label: 'Page FR',
                    settings: {
                        submitButtonLabel: 'Envoyer',
                    },
                },
            },
            notifications: {
                admin: {
                    subject: 'Sujet FR',
                },
            },
        }, {
            101: {
                label: 'Nom',
            },
        });

        const translations = extractSiteTranslationsFromFormData(canonicalData, formData);

        expect(translations).toEqual({
            title: 'French title',
            settings: {
                errorMessage: 'French error',
            },
            pages: {
                'page-1': {
                    label: 'Page FR',
                    settings: {
                        submitButtonLabel: 'Envoyer',
                    },
                },
            },
            fieldOverrides: {
                101: {
                    label: 'Nom',
                },
            },
            fieldInstanceOverrides: {},
            notifications: {
                admin: {
                    subject: 'Sujet FR',
                },
            },
        });
    });

    it('extracts and merges required overrides by field placement in both directions', () => {
        const formData = structuredClone(canonicalData);
        formData.pages[0].rows[0].fields[0].required = false;
        formData.pages[0].rows[0].fields[1].required = true;

        const translations = extractSiteTranslationsFromFormData(canonicalData, formData);

        expect(translations.fieldInstanceOverrides).toEqual({
            'name-field': {
                required: false,
            },
            'choice-field': {
                required: true,
            },
        });

        const merged = mergeSiteOverridesIntoFormData(canonicalData, translations);

        expect(merged.pages[0].rows[0].fields[0].required).toBe(false);
        expect(merged.pages[0].rows[0].fields[1].required).toBe(true);
    });

    it('emits an empty placement override section when required returns to its source value', () => {
        const translations = extractSiteTranslationsFromFormData(canonicalData, canonicalData);

        expect(translations.fieldInstanceOverrides).toEqual({});
    });

    it('keeps required for a field added since the source data loaded as its source setting', () => {
        const formData = structuredClone(canonicalData);
        formData.pages[0].rows[0].fields[1].required = true;
        formData.pages[0].rows.push({
            fields: [{
                reference: 'phone-field',
                type: 'verbb\\formie\\fields\\SingleLineText',
                label: 'Phone',
                handle: 'phone',
                required: false,
            }],
        });

        expect(extractSiteTranslationsFromFormData(canonicalData, formData).fieldInstanceOverrides).toEqual({
            'choice-field': { required: true },
        });
        expect(stripTranslatableValuesToCanonical(formData, canonicalData).pages[0].rows[1].fields[0].required).toBe(false);
    });

    it('does not extract unchanged nested child fields when canonical uses settings.rows', () => {
        const nameFieldCanonical = {
            uid: 'name-field',
            reference: 'name-field',
            fieldId: 201,
            type: 'verbb\\formie\\fields\\Name',
            label: 'Name',
            handle: 'name',
            settings: {
                rows: [
                    {
                        fields: [
                            {
                                uid: 'first-name',
                                reference: 'first-name',
                                fieldId: 202,
                                type: 'verbb\\formie\\fields\\SingleLineText',
                                label: 'First Name',
                                handle: 'firstName',
                                instructions: [],
                                validationMessages: [],
                            },
                            {
                                uid: 'last-name',
                                reference: 'last-name',
                                fieldId: 203,
                                type: 'verbb\\formie\\fields\\SingleLineText',
                                label: 'Last Name',
                                handle: 'lastName',
                                instructions: [],
                                validationMessages: [],
                            },
                        ],
                    },
                ],
            },
        };

        const canonicalWithName = {
            ...canonicalData,
            pages: [
                {
                    ...canonicalData.pages[0],
                    rows: [
                        {
                            fields: [nameFieldCanonical],
                        },
                    ],
                },
            ],
        };

        const formData = mergeSiteOverridesIntoFormData(canonicalWithName, {
            title: 'Multi Site (Site 2)',
        }, {
            201: {
                label: 'Name (Site 2)',
            },
            202: {
                label: 'First Name (Site 2)',
            },
        });

        const nameField = formData.pages[0].rows[0].fields[0];

        nameField.rows = nameField.settings.rows;

        const translations = extractSiteTranslationsFromFormData(canonicalWithName, formData);

        expect(translations).toEqual({
            title: 'Multi Site (Site 2)',
            fieldOverrides: {
                201: {
                    label: 'Name (Site 2)',
                },
                202: {
                    label: 'First Name (Site 2)',
                },
            },
            fieldInstanceOverrides: {},
        });
    });

    it('extracts option overrides with canonical match keys when label and value change', () => {
        const canonicalWithRadio = {
            ...canonicalData,
            pages: [
                {
                    ...canonicalData.pages[0],
                    rows: [
                        {
                            fields: [
                                {
                                    uid: 'radio-field',
                                    fieldId: 501,
                                    type: 'verbb\\formie\\base\\OptionsField',
                                    label: 'Radio',
                                    handle: 'radio',
                                    options: [
                                        { label: 'Option 1', value: 'Option 1' },
                                        { label: 'Option 2', value: 'Option 2' },
                                        { label: 'Option 3', value: 'Option 3' },
                                    ],
                                },
                            ],
                        },
                    ],
                },
            ],
        };

        const formData = {
            ...canonicalWithRadio,
            pages: [
                {
                    ...canonicalWithRadio.pages[0],
                    rows: [
                        {
                            fields: [
                                {
                                    ...canonicalWithRadio.pages[0].rows[0].fields[0],
                                    options: [
                                        { label: 'Option 1', value: 'Option 1' },
                                        { label: 'Option 2 (Site 2)', value: 'Option 2 (Site 2)' },
                                        { label: 'Option 3', value: 'Option 3' },
                                    ],
                                },
                            ],
                        },
                    ],
                },
            ],
        };

        const translations = extractSiteTranslationsFromFormData(canonicalWithRadio, formData);

        expect(translations.fieldOverrides[501].options).toEqual([
            { value: 'Option 2', label: 'Option 2 (Site 2)', optionValue: 'Option 2 (Site 2)' },
        ]);
    });

    it('merges canonical-keyed option overrides with translated values', () => {
        const canonicalWithRadio = {
            ...canonicalData,
            pages: [
                {
                    ...canonicalData.pages[0],
                    rows: [
                        {
                            fields: [
                                {
                                    uid: 'radio-field',
                                    fieldId: 501,
                                    type: 'verbb\\formie\\base\\OptionsField',
                                    label: 'Radio',
                                    handle: 'radio',
                                    options: [
                                        { label: 'Option 1', value: 'Option 1' },
                                        { label: 'Option 2', value: 'Option 2' },
                                        { label: 'Option 3', value: 'Option 3' },
                                    ],
                                },
                            ],
                        },
                    ],
                },
            ],
        };

        const merged = mergeSiteOverridesIntoFormData(canonicalWithRadio, {}, {
            501: {
                options: [
                    { value: 'Option 2', label: 'Option 2 (Site 2)', optionValue: 'Option 2 (Site 2)' },
                ],
            },
        });

        expect(merged.pages[0].rows[0].fields[0].options[1].label).toBe('Option 2 (Site 2)');
        expect(merged.pages[0].rows[0].fields[0].options[1].value).toBe('Option 2 (Site 2)');
    });

    it('translates Dropdown option labels, whose builder rows carry optgroup: false', () => {
        // Dropdown builder settings mark every row with optgroup, false for options and true for group headings.
        const canonicalWithDropdown = {
            ...canonicalData,
            pages: [
                {
                    ...canonicalData.pages[0],
                    rows: [
                        {
                            fields: [
                                {
                                    uid: 'dropdown-field',
                                    fieldId: 601,
                                    type: 'verbb\\formie\\fields\\Dropdown',
                                    label: 'Colour',
                                    handle: 'colour',
                                    options: [
                                        { label: 'Warm', value: '', optgroup: true, default: false },
                                        { label: 'Red', value: 'red', optgroup: false, default: false },
                                        { label: 'Blue', value: 'blue', optgroup: false, default: false },
                                    ],
                                },
                            ],
                        },
                    ],
                },
            ],
        };
        const translated = structuredClone(canonicalWithDropdown);
        translated.pages[0].rows[0].fields[0].options[1].label = 'Rot';

        const translations = extractSiteTranslationsFromFormData(canonicalWithDropdown, translated);
        const labels = (data) => {
            return data.pages[0].rows[0].fields[0].options.map((option) => {
                return option.label;
            });
        };

        expect(translations.fieldOverrides[601].options).toEqual([
            { value: 'red', label: 'Rot' },
        ]);

        const stripped = stripTranslatableValuesToCanonical(translated, canonicalWithDropdown);

        expect(labels(stripped)).toEqual(['Warm', 'Red', 'Blue']);

        const merged = mergeSiteOverridesIntoFormData(canonicalWithDropdown, {}, translations.fieldOverrides);

        expect(labels(merged)).toEqual(['Warm', 'Rot', 'Blue']);
        expect(merged.pages[0].rows[0].fields[0].options[1].value).toBe('red');
    });

    it('translates the label of an option with an empty value', () => {
        const canonicalWithPrompt = {
            ...canonicalData,
            pages: [
                {
                    ...canonicalData.pages[0],
                    rows: [
                        {
                            fields: [
                                {
                                    uid: 'dropdown-field',
                                    fieldId: 602,
                                    type: 'verbb\\formie\\fields\\Dropdown',
                                    label: 'Language',
                                    handle: 'language',
                                    options: [
                                        { label: 'Gewünschte Sprache*', value: '', optgroup: false, default: false },
                                        { label: 'Sprachen', value: '', optgroup: true, default: false },
                                        { label: 'Deutsch', value: 'de', optgroup: false, default: false },
                                    ],
                                },
                            ],
                        },
                    ],
                },
            ],
        };
        const translated = structuredClone(canonicalWithPrompt);
        translated.pages[0].rows[0].fields[0].options[0].label = 'Preferred language*';
        translated.pages[0].rows[0].fields[0].options[1].label = 'Languages';

        const translations = extractSiteTranslationsFromFormData(canonicalWithPrompt, translated);
        const options = (data) => {
            return data.pages[0].rows[0].fields[0].options.map((option) => {
                return [option.label, option.value];
            });
        };

        expect(translations.fieldOverrides[602].options).toEqual([
            { value: '', label: 'Preferred language*' },
        ]);

        const stripped = stripTranslatableValuesToCanonical(translated, canonicalWithPrompt);

        expect(options(stripped)).toEqual([['Gewünschte Sprache*', ''], ['Languages', ''], ['Deutsch', 'de']]);

        const merged = mergeSiteOverridesIntoFormData(canonicalWithPrompt, {}, translations.fieldOverrides);

        expect(options(merged)).toEqual([['Preferred language*', ''], ['Sprachen', ''], ['Deutsch', 'de']]);
    });

    it('stores a new value for an option whose source value is empty as its translated value', () => {
        const canonicalWithPrompt = {
            ...canonicalData,
            pages: [
                {
                    ...canonicalData.pages[0],
                    rows: [
                        {
                            fields: [
                                {
                                    uid: 'dropdown-field',
                                    fieldId: 603,
                                    type: 'verbb\\formie\\fields\\Dropdown',
                                    label: 'Language',
                                    handle: 'language',
                                    options: [
                                        { label: 'Gewünschte Sprache*', value: '', optgroup: false, default: false },
                                        { label: 'Deutsch', value: 'de', optgroup: false, default: false },
                                    ],
                                },
                            ],
                        },
                    ],
                },
            ],
        };
        const translated = structuredClone(canonicalWithPrompt);
        translated.pages[0].rows[0].fields[0].options[0].label = 'Preferred language*';
        translated.pages[0].rows[0].fields[0].options[0].value = 'preferred';

        const translations = extractSiteTranslationsFromFormData(canonicalWithPrompt, translated);

        expect(translations.fieldOverrides[603].options).toEqual([
            { value: '', label: 'Preferred language*', optionValue: 'preferred' },
        ]);

        const merged = mergeSiteOverridesIntoFormData(canonicalWithPrompt, {}, translations.fieldOverrides);

        expect(merged.pages[0].rows[0].fields[0].options[0]).toMatchObject({ label: 'Preferred language*', value: 'preferred' });
    });

    it('strips translatable values back to canonical for save payload', () => {
        const formData = mergeSiteOverridesIntoFormData(canonicalData, {
            title: 'French title',
            settings: {
                errorMessage: 'French error',
            },
            pages: {
                'page-1': {
                    label: 'Page FR',
                    settings: {
                        submitButtonLabel: 'Envoyer',
                    },
                },
            },
            notifications: {
                admin: {
                    subject: 'Sujet FR',
                },
            },
        }, {
            101: {
                label: 'Nom',
            },
        });

        const stripped = stripTranslatableValuesToCanonical(formData, canonicalData);

        expect(stripped.title).toBe('Primary title');
        expect(stripped.settings.errorMessage).toBe('Primary error');
        expect(stripped.pages[0].label).toBe('Page 1');
        expect(stripped.pages[0].settings.submitButtonLabel).toBe('Submit');
        expect(stripped.pages[0].rows[0].fields[0].label).toBe('Name');
        expect(stripped.pages[0].rows[0].fields[0].required).toBe(true);
        expect(stripped.notifications[0].subject).toBe('Primary subject');
    });

    describe('a Date sub-field relabelled on another site', () => {
        const dayChild = (label) => {
            return {
                uid: 'day-uid',
                reference: 'day-reference',
                fieldId: 302,
                type: 'verbb\\formie\\fields\\subfields\\DateDayDropdown',
                label,
                handle: 'day',
            };
        };

        const dateField = (label, dayLabel) => {
            return {
                uid: 'date-uid',
                reference: 'date-reference',
                fieldId: 301,
                type: 'verbb\\formie\\fields\\Date',
                label,
                handle: 'dob',
                displayType: 'dropdowns',
                rows: [{ fields: [dayChild(dayLabel)] }],
                layouts: {
                    dropdowns: [{ fields: [dayChild(dayLabel)] }],
                    inputs: [{ fields: [{ reference: 'inputs-day', type: 'verbb\\formie\\fields\\subfields\\DateDayDropdown', label: 'Day (inputs)', handle: 'day' }] }],
                },
            };
        };

        const withDate = (date, inGroup) => {
            const group = {
                uid: 'group-uid',
                reference: 'group-reference',
                fieldId: 300,
                type: 'verbb\\formie\\fields\\Group',
                label: 'Details',
                handle: 'details',
                rows: [{ fields: [date] }],
            };

            return {
                ...canonicalData,
                pages: [{
                    ...canonicalData.pages[0],
                    rows: [{ fields: [inGroup ? group : date] }],
                }],
            };
        };

        const findDate = (data, inGroup) => {
            const field = data.pages[0].rows[0].fields[0];

            return inGroup ? field.rows[0].fields[0] : field;
        };

        // The Date editor writes the active display variant, which the server saves as the live children.
        it.each([false, true])('posts the active variant with source labels and the edit as a translation (in a Group: %s)', (inGroup) => {
            const canonical = withDate(dateField('Geboortedatum', 'Dag'), inGroup);
            const formData = withDate(dateField('Date de naissance', 'Jour'), inGroup);

            const stripped = findDate(stripTranslatableValuesToCanonical(formData, canonical), inGroup);
            const translations = extractSiteTranslationsFromFormData(canonical, formData);

            expect(stripped.label).toBe('Geboortedatum');
            expect(stripped.rows[0].fields[0].label).toBe('Dag');
            expect(stripped.layouts.dropdowns[0].fields[0].label).toBe('Dag');
            expect(stripped.layouts.inputs[0].fields[0].label).toBe('Day (inputs)');
            expect(translations.fieldOverrides).toEqual({
                301: { label: 'Date de naissance' },
                302: { label: 'Jour' },
            });
        });

        // A Date in a Group posts its edit in the active variant only. Its rows keep the old label
        // under temporary references, and the server ignores them.
        it.each([false, true])('takes the edit from the active variant when rows are stale (in a Group: %s)', (inGroup) => {
            const canonical = withDate(dateField('Geboortedatum', 'Dag'), inGroup);
            const formData = withDate(dateField('Geboortedatum', 'Jour'), inGroup);
            const posted = findDate(formData, inGroup);

            posted.rows = [{ fields: [{ ...dayChild('Dag'), reference: 'temporary-reference' }] }];

            const stripped = findDate(stripTranslatableValuesToCanonical(formData, canonical), inGroup);
            const translations = extractSiteTranslationsFromFormData(canonical, formData);

            expect(translations.fieldOverrides).toEqual({
                302: { label: 'Jour' },
            });
            expect(stripped.layouts.dropdowns[0].fields[0].label).toBe('Dag');
        });

        it.each([false, true])('shows the translation in the active variant the Date editor reads (in a Group: %s)', (inGroup) => {
            const canonical = withDate(dateField('Geboortedatum', 'Dag'), inGroup);

            const merged = findDate(mergeSiteOverridesIntoFormData(canonical, {}, {
                301: { label: 'Date de naissance' },
                302: { label: 'Jour' },
            }), inGroup);

            expect(merged.label).toBe('Date de naissance');
            expect(merged.rows[0].fields[0].label).toBe('Jour');
            expect(merged.layouts.dropdowns[0].fields[0].label).toBe('Jour');
            expect(merged.layouts.inputs[0].fields[0].label).toBe('Day (inputs)');
            expect(findDate(canonical, inGroup).layouts.dropdowns[0].fields[0].label).toBe('Dag');
        });
    });

    it.each([null, 501])('uses stable field references for stencil fields with definition id %s', (fieldId) => {
        const canonicalStencil = {
            isStencil: true,
            pages: [
                {
                    uid: 'stencil-page',
                    rows: [
                        {
                            fields: [
                                {
                                    reference: 'stencil-field-reference',
                                    fieldId,
                                    type: 'verbb\\formie\\fields\\SingleLineText',
                                    label: 'Name',
                                },
                            ],
                        },
                    ],
                },
            ],
        };
        const translatedStencil = structuredClone(canonicalStencil);
        translatedStencil.pages[0].rows[0].fields[0].label = 'Nom';

        const translations = extractSiteTranslationsFromFormData(canonicalStencil, translatedStencil);
        const merged = mergeSiteOverridesIntoFormData(canonicalStencil, {}, translations.fieldOverrides);

        expect(translations.fieldOverrides['stencil-field-reference']).toEqual({ label: 'Nom' });
        expect(translations.fieldOverrides[501]).toBeUndefined();
        expect(merged.pages[0].rows[0].fields[0].label).toBe('Nom');
    });
});
