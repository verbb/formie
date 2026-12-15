import { expect, it } from 'vitest';

import { isFieldLabelHidden } from './fieldDisplayLabel';

const hidden = 'verbb\\formie\\positions\\Hidden';
const above = 'verbb\\formie\\positions\\AboveInput';
const withLabelPosition = { schemaIndex: { fieldEntries: [{ path: 'label' }, { path: 'labelPosition' }] } };
const withoutLabelPosition = { schemaIndex: { fieldEntries: [{ path: 'label' }, { path: 'defaultValue' }] } };

it('marks a label hidden by the field or by the form default', () => {
    expect(isFieldLabelHidden({ labelPosition: hidden }, withLabelPosition, above)).toBe(true);
    expect(isFieldLabelHidden({ labelPosition: '' }, withLabelPosition, hidden)).toBe(true);
    expect(isFieldLabelHidden({ labelPosition: null }, withLabelPosition, hidden)).toBe(true);
    expect(isFieldLabelHidden({}, withLabelPosition, hidden)).toBe(true);
});

it('leaves labels the field or the form default shows', () => {
    expect(isFieldLabelHidden({ labelPosition: above }, withLabelPosition, hidden)).toBe(false);
    expect(isFieldLabelHidden({ labelPosition: '' }, withLabelPosition, above)).toBe(false);
    expect(isFieldLabelHidden({ labelPosition: '' }, withLabelPosition, '')).toBe(false);
    expect(isFieldLabelHidden({ labelPosition: '' }, withLabelPosition, undefined)).toBe(false);
});

it('ignores field types without a Label Position setting', () => {
    // The Hidden field stores a Hidden position but never shows a label, so it needs no marker.
    expect(isFieldLabelHidden({ labelPosition: hidden }, withoutLabelPosition, above)).toBe(false);
    expect(isFieldLabelHidden({ labelPosition: '' }, withoutLabelPosition, hidden)).toBe(false);
    expect(isFieldLabelHidden({ labelPosition: hidden }, {}, above)).toBe(false);
    expect(isFieldLabelHidden({ labelPosition: hidden }, null, above)).toBe(false);
});
