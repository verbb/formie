<?php

declare(strict_types=1);

use verbb\formie\Formie;
use verbb\formie\fields\MissingField;
use verbb\formie\fields\Section;
use verbb\formie\fields\SingleLineText;
use verbb\formie\fields\Summary;
use verbb\formie\helpers\SchemaHelper;

// The form builder shows a field's handle only when its edit modal has a Handle setting to change it.
it('shows the handle in the form builder only for fields with a Handle setting', function(): void {
    $mismatches = [];

    foreach (Formie::$plugin->getFields()->getRegisteredFields(false) as $class => $field) {
        $definition = $class::getFieldTypeDefinition();

        // A missing field has no settings, but its handle is real and identifies which field is missing.
        if ($definition['isBuilderField'] || $class === MissingField::class) {
            continue;
        }

        $entries = SchemaHelper::compileSchema($field->getFormBuilderSchema())['fieldEntries'];
        $hasHandleSetting = in_array('handle', array_column($entries, 'path'), true);

        if ($definition['hasHandle'] !== $hasHandleSetting) {
            $mismatches[] = $class;
        }
    }

    expect($mismatches)->toBe([])
        ->and(Section::getFieldTypeDefinition()['hasHandle'])->toBeFalse()
        ->and(Summary::getFieldTypeDefinition()['hasHandle'])->toBeFalse()
        ->and(SingleLineText::getFieldTypeDefinition()['hasHandle'])->toBeTrue();
});
