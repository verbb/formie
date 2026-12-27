<?php

declare(strict_types=1);

use verbb\formie\integrations\elements\Entry;
use verbb\formie\integrations\elements\User;

it('has the builder list leftover Update Element Mapping rows, which stop any match', function(string $class): void {
    $form = formie()->form()->singleLineTextField('headline')->create();
    $integration = new $class(['name' => 'Element', 'handle' => 'element']);

    if ($integration instanceof Entry) {
        $section = Craft::$app->getEntries()->getSectionByHandle('formieTestEntries');
        $integration->entryTypeSection = $section->uid . ':' . $section->getEntryTypes()[0]->uid;
    }

    $schema = (new ReflectionMethod($integration, 'defineFormSettingsSchema'))->invoke($integration, $form);
    $mappings = array_column(array_filter($schema, fn(array $field) => ($field['$field'] ?? null) === 'integrationFieldMapping'), 'showUnavailableFields', 'name');

    // A leftover in the other mappings is skipped on delivery, so only this one needs clearing.
    expect($mappings)->toBe(['updateElementMapping' => true]);
})->with([Entry::class, User::class]);
