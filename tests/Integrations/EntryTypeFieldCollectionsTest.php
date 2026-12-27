<?php

declare(strict_types=1);

use craft\elements\Entry as EntryElement;
use craft\fieldlayoutelements\CustomField;
use craft\fieldlayoutelements\entries\EntryTitleField;
use craft\fields\PlainText;
use craft\helpers\StringHelper;
use craft\models\EntryType;
use craft\models\FieldLayout;
use craft\models\FieldLayoutTab;
use craft\models\Section;
use craft\models\Section_SiteSettings;
use verbb\formie\integrations\elements\Entry;

it('sends the builder the fields of every entry type, so the mapping tables follow the selection', function(): void {
    $key = StringHelper::randomString(8);
    $body = new PlainText(['name' => 'Body', 'handle' => 'body' . $key]);
    Craft::$app->getFields()->saveField($body);
    $types = [];

    foreach (['plain' => [], 'body' => [$body]] as $handle => $fields) {
        $layout = new FieldLayout(['type' => EntryElement::class]);
        $tab = new FieldLayoutTab(['name' => 'Content']);
        $tab->setLayout($layout);
        $tab->setElements([new EntryTitleField(), ...array_map(fn(PlainText $field) => new CustomField($field), $fields)]);
        $layout->setTabs([$tab]);
        $types[] = $type = new EntryType(['name' => $handle, 'handle' => $handle . $key, 'hasTitleField' => true]);
        $type->setFieldLayout($layout);
        Craft::$app->getEntries()->saveEntryType($type);
    }

    $section = new Section(['name' => 'Section ' . $key, 'handle' => 'section' . $key, 'type' => Section::TYPE_CHANNEL]);
    $section->setEntryTypes($types);
    $section->setSiteSettings([new Section_SiteSettings(['siteId' => Craft::$app->getSites()->getPrimarySite()->id, 'enabledByDefault' => true, 'hasUrls' => false])]);
    Craft::$app->getEntries()->saveSection($section);

    try {
        [$plainId, $bodyId] = array_map(fn(EntryType $type) => $section->uid . ':' . $type->uid, $types);

        // The saved type has no fields, which used to leave the field mapping table out altogether.
        $integration = new Entry(['name' => 'Entry', 'handle' => 'entry', 'entryTypeSection' => $plainId]);
        $schema = (new ReflectionMethod($integration, 'defineFormSettingsSchema'))->invoke($integration, formie()->form()->singleLineTextField('headline')->create());
        $tables = array_column($schema, null, 'name');

        foreach (['fieldMapping' => [], 'updateElementMapping' => ['id', 'title', 'slug', 'site']] as $name => $shared) {
            $collections = array_column($tables[$name]['integrationFieldCollections'], 'fields', 'id');

            expect($tables[$name]['selectedCollectionField'])->toBe('entryTypeSection')
                ->and(array_column($tables[$name]['integrationFields'], 'handle'))->toBe($shared)
                ->and(array_column($collections[$plainId], 'handle'))->toBe($shared)
                ->and(array_column($collections[$bodyId], 'handle'))->toBe([...$shared, $body->handle]);
        }
    } finally {
        Craft::$app->getEntries()->deleteSection($section);
        array_map(fn(EntryType $type) => Craft::$app->getEntries()->deleteEntryType($type), $types);
        Craft::$app->getFields()->deleteField($body);
    }
});
