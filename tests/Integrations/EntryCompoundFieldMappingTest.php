<?php

declare(strict_types=1);

use craft\base\Field;
use craft\elements\Address as AddressElement;
use craft\elements\Entry as EntryElement;
use craft\elements\User;
use craft\fieldlayoutelements\CustomField;
use craft\fieldlayoutelements\entries\EntryTitleField;
use craft\fields\Addresses;
use craft\fields\PlainText;
use craft\helpers\StringHelper;
use craft\models\EntryType;
use craft\models\FieldLayout;
use craft\models\FieldLayoutTab;
use craft\models\Section;
use craft\models\Section_SiteSettings;
use verbb\formie\Formie;
use verbb\formie\elements\Form;
use verbb\formie\enums\IntegrationStatus;
use verbb\formie\fields\Address;
use verbb\formie\helpers\References;
use verbb\formie\integrations\elements\Entry;
use verbb\formie\models\IntegrationField;

// The Google Maps plugin isn't installed in the test runtime, so its Address field gets a stand-in.
const COMPOUND_GOOGLE_MAPS_ADDRESS_FIELD = 'doublesecretagency\googlemaps\fields\AddressField';

if (!class_exists(COMPOUND_GOOGLE_MAPS_ADDRESS_FIELD)) {
    eval('namespace doublesecretagency\googlemaps\fields; class AddressField extends \craft\base\Field {}');
}

function compoundEntryDestination(): array
{
    $key = StringHelper::randomString(8);
    $addresses = new Addresses(['name' => 'Location ' . $key, 'handle' => 'location' . $key]);
    Craft::$app->getFields()->saveField($addresses);
    $separated = new PlainText(['name' => 'Separated ' . $key, 'handle' => 'location' . $key . '__sortingCode']);
    Craft::$app->getFields()->saveField($separated);

    $layout = new FieldLayout(['type' => EntryElement::class]);
    $tab = new FieldLayoutTab(['name' => 'Content']);
    $tab->setLayout($layout);
    $tab->setElements([new EntryTitleField(), new CustomField($addresses), new CustomField($separated)]);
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

    return [$section, $type, $addresses, $separated, $integration];
}

function compoundEntryRuntime(Form $form, Entry $integration, Section $section, EntryType $type, array $fieldMapping): mixed
{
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

    return reset($bindings)->createRuntime();
}

function compoundEntryCall(Entry $integration, string $method, mixed ...$arguments): mixed
{
    return (new ReflectionMethod($integration, $method))->invoke($integration, ...$arguments);
}

function compoundEntryLayoutElement(array $fields, ?int $id = null, mixed $currentValue = null): EntryElement
{
    $layout = new FieldLayout(['type' => EntryElement::class]);
    $tab = new FieldLayoutTab(['name' => 'Content']);
    $tab->setLayout($layout);
    $tab->setElements(array_map(fn($field) => new CustomField($field), $fields));
    $layout->setTabs([$tab]);

    $entry = new class(['id' => $id]) extends EntryElement {
        public FieldLayout $layout;
        public mixed $currentValue = null;

        public function getFieldLayout(): ?FieldLayout
        {
            return $this->layout;
        }

        public function getFieldValue(string $fieldHandle): mixed
        {
            return $this->currentValue;
        }
    };
    $entry->layout = $layout;
    $entry->currentValue = $currentValue;

    return $entry;
}

beforeEach(function(): void {
    $this->compoundFixtures = [];
});

afterEach(function(): void {
    foreach ($this->compoundFixtures as [$section, $type, $addresses, $separated, $integration]) {
        Formie::$plugin->getIntegrations()->deleteIntegration($integration);
        Craft::$app->getEntries()->deleteSection($section);
        Craft::$app->getEntries()->deleteEntryType($type);
        Craft::$app->getFields()->deleteField($addresses);
        Craft::$app->getFields()->deleteField($separated);
    }
});

it('lists a row for each part of an Addresses field after the field itself', function(): void {
    $this->compoundFixtures[] = [$section, $type, $addresses, $separated, $integration] = compoundEntryDestination();
    $fields = array_column(compoundEntryCall($integration, 'getFieldLayoutFields', $type->getFieldLayout()), null, 'handle');
    $handle = $addresses->handle;

    expect(array_keys($fields))->toContain($handle, "{$handle}__addressLine1", "{$handle}__locality", "{$handle}__administrativeArea", "{$handle}__postalCode", "{$handle}__countryCode", "{$handle}__latitude")
        ->and($fields["{$handle}__addressLine1"]->name)->toBe($addresses->name . ': Address Line 1')
        ->and($fields["{$handle}__locality"]->sourceType)->toBe(PlainText::class)
        ->and($fields["{$handle}__sortingCode"]->name)->toBe($separated->name)
        ->and(array_count_values(array_column(compoundEntryCall($integration, 'getFieldLayoutFields', $type->getFieldLayout()), 'handle'))["{$handle}__sortingCode"])->toBe(1)
        ->and($fields["{$handle}__countryCode"]->sourceType)->toBe(craft\fields\Country::class)
        ->and($fields["{$handle}__postalCode"]->required)->not->toBeTrue();
});

it('saves the mapped Address subfields as the entry’s address', function(): void {
    $this->compoundFixtures[] = [$section, $type, $addresses, $separated, $integration] = compoundEntryDestination();
    $form = formie()->form()->singleLineTextField('headline')->addressField('place', ['rows' => (new Address())->getSubFields()])->create();
    $place = $form->getFieldByHandle('place')->reference;
    $handle = $addresses->handle;
    $runtime = compoundEntryRuntime($form, $integration, $section, $type, [
        "{$handle}__addressLine1" => References::field($place, 'address1'),
        "{$handle}__locality" => References::field($place, 'city'),
        "{$handle}__administrativeArea" => References::field($place, 'state'),
        "{$handle}__postalCode" => References::field($place, 'zip'),
        "{$handle}__countryCode" => References::field($place, 'country'),
        // A field whose own handle looks like a part still gets its value.
        $separated->handle => References::field($place, 'address2'),
    ]);
    $title = 'Compound address ' . uniqid();
    $submission = formie()->submission($form)->with(['headline' => $title, 'place' => [
        'address1' => ' 10 Smith Street ', 'city' => 'Collingwood', 'state' => 'Victoria', 'zip' => '3066', 'country' => 'AU', 'address2' => 'Rear entrance',
    ]])->save();

    expect(Formie::$plugin->getIntegrationRunner()->runIntegration($runtime, $submission, 'compound-' . uniqid(), 'synchronous', ['triggerEvent' => 'submit'])->status)->toBe(IntegrationStatus::Succeeded);

    Craft::$app->getElements()->invalidateAllCaches();
    $entry = EntryElement::find()->sectionId($section->id)->status(null)->title($title)->one();
    $saved = $entry->getFieldValue($handle)->all();

    expect($saved)->toHaveCount(1)
        ->and($saved[0]->addressLine1)->toBe('10 Smith Street')
        ->and($saved[0]->locality)->toBe('Collingwood')
        ->and($saved[0]->administrativeArea)->toBe('Victoria')
        ->and($saved[0]->postalCode)->toBe('3066')
        ->and($saved[0]->countryCode)->toBe('AU')
        ->and($saved[0]->title)->toBe($addresses->name)
        ->and($saved[0]->sortingCode)->toBeNull()
        ->and($entry->getFieldValue($separated->handle))->toBe('Rear entrance');
});

it('updates an entry’s first address and keeps its others', function(): void {
    $this->compoundFixtures[] = [$section, $type, $addresses, $separated, $integration] = compoundEntryDestination();
    $entry = new EntryElement(['sectionId' => $section->id, 'typeId' => $type->id, 'title' => 'Existing ' . uniqid()]);
    $entry->setFieldValue($addresses->handle, [
        'new1' => ['title' => 'Home', 'countryCode' => 'AU', 'addressLine1' => '1 First Street', 'locality' => 'Fitzroy'],
        'new2' => ['title' => 'Work', 'countryCode' => 'NZ', 'addressLine1' => '2 Second Street', 'locality' => 'Auckland'],
    ]);
    expect(Craft::$app->getElements()->saveElement($entry))->toBeTrue();
    [$first, $second] = AddressElement::find()->fieldId($addresses->id)->owner($entry)->status(null)->orderBy(['id' => SORT_ASC])->all();

    $values = compoundEntryCall($integration, 'prepareCompoundFieldValues', $entry, [
        "{$addresses->handle}__locality" => 'Collingwood',
        'other' => 'kept',
    ]);

    expect($values)->toBe([
        'other' => 'kept',
        $addresses->handle => [$first->id => ['locality' => 'Collingwood'], $second->id => []],
    ]);

    unset($values['other']);
    $entry->setFieldValues($values);
    expect(Craft::$app->getElements()->saveElement($entry))->toBeTrue();
    Craft::$app->getElements()->invalidateAllCaches();
    $saved = AddressElement::find()->fieldId($addresses->id)->owner($entry)->status(null)->orderBy(['id' => SORT_ASC])->all();

    expect(array_map(fn($address) => [$address->id, $address->addressLine1, $address->locality], $saved))->toBe([
        [$first->id, '1 First Street', 'Collingwood'],
        [$second->id, '2 Second Street', 'Auckland'],
    ]);
});

it('combines Google Maps Address parts onto the field’s current value', function(?int $id, mixed $current, array $expected): void {
    $integration = new Entry(['name' => 'Entry', 'handle' => 'entryCompound']);
    $fieldClass = COMPOUND_GOOGLE_MAPS_ADDRESS_FIELD;
    $field = new $fieldClass(['name' => 'Map', 'handle' => 'map']);
    $entry = compoundEntryLayoutElement([$field], $id, $current);

    expect(compoundEntryCall($integration, 'prepareCompoundFieldValues', $entry, [
        'map__street1' => '10 Smith Street',
        'map__city' => 'Collingwood',
        'map__lat' => -37.8,
        'map__unknown' => 'Left alone',
    ]))->toBe(['map__unknown' => 'Left alone', 'map' => $expected]);
})->with([
    'new entry' => [null, null, ['street1' => '10 Smith Street', 'city' => 'Collingwood', 'lat' => -37.8]],
    'existing value' => [12, new class {
        public function toArray(): array
        {
            return ['elementId' => 12, 'street1' => '1 Old Street', 'zip' => '3066', 'zoom' => 11, 'lat' => 1.5];
        }
    }, ['street1' => '10 Smith Street', 'zip' => '3066', 'zoom' => 11, 'lat' => -37.8, 'city' => 'Collingwood']],
]);

it('lists Google Maps Address parts with numeric coordinates', function(): void {
    $integration = new Entry(['name' => 'Entry', 'handle' => 'entryCompound']);
    $parts = compoundEntryCall($integration, 'getCompoundFieldParts', COMPOUND_GOOGLE_MAPS_ADDRESS_FIELD);

    expect(array_keys($parts))->toBe(['name', 'street1', 'street2', 'city', 'state', 'zip', 'neighborhood', 'county', 'country', 'countryCode', 'lat', 'lng', 'formatted'])
        ->and($parts['lat']['type'])->toBe(IntegrationField::TYPE_FLOAT)
        ->and(compoundEntryCall($integration, 'getCompoundFieldParts', PlainText::class))->toBeNull();
});
