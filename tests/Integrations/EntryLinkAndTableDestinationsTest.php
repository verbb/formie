<?php

declare(strict_types=1);

use craft\base\FieldInterface as CraftFieldInterface;
use craft\elements\Entry as EntryElement;
use craft\elements\User;
use craft\fieldlayoutelements\CustomField as LayoutField;
use craft\fieldlayoutelements\entries\EntryTitleField;
use craft\fields\Link;
use craft\fields\PlainText;
use craft\fields\Table as CraftTable;
use craft\helpers\StringHelper;
use craft\models\EntryType;
use craft\models\FieldLayout;
use craft\models\FieldLayoutTab;
use craft\models\Section;
use craft\models\Section_SiteSettings;
use verbb\formie\Formie;
use verbb\formie\elements\Form;
use verbb\formie\elements\Submission;
use verbb\formie\enums\IntegrationStatus;
use verbb\formie\fields\CustomField;
use verbb\formie\fields\custom\adapters\LinkCustomFieldAdapter;
use verbb\formie\helpers\References;
use verbb\formie\integrations\elements\Entry;

/** @param CraftFieldInterface[] $fields */
function linkTableDestination(array $fields): array
{
    $key = StringHelper::randomString(8);

    foreach ($fields as $field) {
        $field->handle .= $key;
        Craft::$app->getFields()->saveField($field);
    }

    $layout = new FieldLayout(['type' => EntryElement::class]);
    $tab = new FieldLayoutTab(['name' => 'Content']);
    $tab->setLayout($layout);
    $tab->setElements([new EntryTitleField(), ...array_map(fn(CraftFieldInterface $field) => new LayoutField($field), $fields)]);
    $layout->setTabs([$tab]);

    $type = new EntryType(['name' => 'Type ' . $key, 'handle' => 'type' . $key, 'hasTitleField' => true]);
    $type->setFieldLayout($layout);
    Craft::$app->getEntries()->saveEntryType($type);

    $section = new Section(['name' => 'Section ' . $key, 'handle' => 'section' . $key, 'type' => Section::TYPE_CHANNEL]);
    $section->setEntryTypes([$type]);
    $section->setSiteSettings([new Section_SiteSettings(['siteId' => Craft::$app->getSites()->getPrimarySite()->id, 'enabledByDefault' => true, 'hasUrls' => false])]);
    Craft::$app->getEntries()->saveSection($section);

    $integration = new Entry(['name' => 'Entry ' . $key, 'handle' => 'entry' . $key, 'enabled' => true]);
    Formie::$plugin->getIntegrations()->saveIntegration($integration);

    return [$section, $type, $fields, $integration];
}

/** Saves the mapping on the form, delivers a fresh submission and returns the entry it made. */
function linkTableDeliver(Form $form, array $fixture, array $fieldMapping, array $values): ?EntryElement
{
    [$section, $type, , $integration] = $fixture;
    $form->settings->integrations = [$integration->handle => [
        'enabled' => true,
        'execution' => 'synchronous',
        'entryTypeSection' => $section->uid . ':' . $type->uid,
        'defaultAuthorId' => User::find()->admin(true)->status(null)->one()->id,
        'attributeMapping' => ['title' => References::field($form->getFieldByHandle('headline')->reference)],
        'fieldMapping' => $fieldMapping,
    ]];

    Craft::$app->getElements()->saveElement($form);
    Formie::$plugin->getForms()->invalidateFormCaches();

    $form = Form::find()->id($form->id)->status(null)->one();
    $bindings = array_filter(Formie::$plugin->getIntegrations()->getEnabledFormIntegrations($form), fn($binding) => $binding->integration->handle === $integration->handle);
    $title = 'Destination ' . uniqid();
    $submission = formie()->submission($form)->with(['headline' => $title] + $values)->save();

    // Delivery runs from the stored submission, not the values of the request that created it.
    Craft::$app->getElements()->invalidateAllCaches();
    $submission = Submission::find()->id($submission->id)->status(null)->one();

    expect(Formie::$plugin->getIntegrationRunner()->runIntegration(reset($bindings)->createRuntime(), $submission, 'link-table-' . uniqid(), 'synchronous', ['triggerEvent' => 'submit'])->status)->toBe(IntegrationStatus::Succeeded);

    Craft::$app->getElements()->invalidateAllCaches();

    return EntryElement::find()->sectionId($section->id)->status(null)->title($title)->one();
}

beforeEach(function(): void {
    $this->linkTableFixtures = [];
});

afterEach(function(): void {
    foreach ($this->linkTableFixtures as [$section, $type, $fields, $integration]) {
        Formie::$plugin->getIntegrations()->deleteIntegration($integration);
        Craft::$app->getEntries()->deleteSection($section);
        Craft::$app->getEntries()->deleteEntryType($type);

        foreach ($fields as $field) {
            Craft::$app->getFields()->deleteField($field);
        }
    }
});

it('saves the label of a Link field mapped to a Craft Link field', function(): void {
    $this->linkTableFixtures[] = $fixture = linkTableDestination([
        new Link(['name' => 'Phone', 'handle' => 'phone', 'types' => ['url', 'tel'], 'showLabelField' => true]),
    ]);
    $link = $fixture[2][0];
    $form = formie()->form()->singleLineTextField('headline')
        ->addField(CustomField::class, 'phone', ['customFieldAdapter' => LinkCustomFieldAdapter::class, 'customFieldAdapterSettings' => [
            'allowedTypes' => ['tel'], 'defaultType' => 'tel', 'showLabelField' => true,
        ]])
        ->create();

    $entry = linkTableDeliver($form, $fixture, [$link->handle => References::field($form->getFieldByHandle('phone')->reference)], [
        'phone' => ['type' => 'tel', 'value' => '+61400111222', 'label' => 'Call the office'],
    ]);
    $value = $entry->getFieldValue($link->handle);

    expect($value->type)->toBe('tel')
        ->and($value->getUrl())->toBe('tel:+61400111222')
        ->and($value->label)->toBe('Call the office');
});

it('keeps saving a text answer mapped to a Craft Link field', function(): void {
    $this->linkTableFixtures[] = $fixture = linkTableDestination([
        new Link(['name' => 'Website', 'handle' => 'website', 'types' => ['url'], 'showLabelField' => true]),
    ]);
    $link = $fixture[2][0];
    $form = formie()->form()->singleLineTextField('headline')->singleLineTextField('website')->create();

    $entry = linkTableDeliver($form, $fixture, [$link->handle => References::field($form->getFieldByHandle('website')->reference)], [
        'website' => 'https://verbb.io',
    ]);
    $value = $entry->getFieldValue($link->handle);

    expect($value->type)->toBe('url')
        ->and($value->getUrl())->toBe('https://verbb.io');
});

it('tells the builder which destinations take a whole Table', function(): void {
    $this->linkTableFixtures[] = $fixture = linkTableDestination([
        new CraftTable(['name' => 'Rows', 'handle' => 'rows', 'columns' => ['col1' => ['heading' => 'Name', 'handle' => 'name', 'type' => 'singleline']]]),
        new PlainText(['name' => 'Text', 'handle' => 'text']),
        new Link(['name' => 'Website', 'handle' => 'website', 'types' => ['url']]),
    ]);
    [$section, $type, [$table, $text, $link], $integration] = $fixture;

    $schema = Closure::bind(function(EntryType $type): array {
        return $this->convertIntegrationFieldsToSchema($this->getFieldLayoutFields($type->getFieldLayout()));
    }, $integration, Entry::class)($type);
    $accepts = array_column($schema, 'acceptsTableRows', 'handle');

    expect($accepts)->toBe([$table->handle => true, $text->handle => false, $link->handle => false]);
});

it('saves the entry when a Custom Value is mapped to a Craft Table field, which needs a whole Table', function(): void {
    $this->linkTableFixtures[] = $fixture = linkTableDestination([
        new CraftTable(['name' => 'Rows', 'handle' => 'rows', 'columns' => ['col1' => ['heading' => 'Name', 'handle' => 'name', 'type' => 'singleline']]]),
        new PlainText(['name' => 'Note', 'handle' => 'note']),
    ]);
    [$table, $note] = $fixture[2];
    $form = formie()->form()->singleLineTextField('headline')->singleLineTextField('story')->tableField('people', ['columns' => [
        'col1' => ['heading' => 'Name', 'handle' => 'name', 'type' => 'singleline'],
    ]])->create();
    $people = References::field($form->getFieldByHandle('people')->reference);

    $entry = linkTableDeliver($form, $fixture, [
        $table->handle => ['kind' => 'text', 'value' => $people],
        $note->handle => References::field($form->getFieldByHandle('story')->reference),
    ], ['story' => 'Still saved', 'people' => [['col1' => 'Ada']]]);

    // A new entry's Table starts with its default blank row, so look for any value in its cells.
    $cells = array_filter(array_merge([], ...array_map(fn(array $row) => array_values($row), $entry?->getFieldValue($table->handle) ?? [])));

    expect($entry?->getFieldValue($note->handle))->toBe('Still saved')
        ->and($cells)->toBe([]);
});
