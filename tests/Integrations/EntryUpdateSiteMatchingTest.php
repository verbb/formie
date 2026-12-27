<?php

declare(strict_types=1);

use craft\elements\Entry as EntryElement;
use craft\elements\User;
use craft\fieldlayoutelements\CustomField as LayoutField;
use craft\fieldlayoutelements\entries\EntryTitleField;
use craft\fields\PlainText;
use craft\helpers\StringHelper;
use craft\models\EntryType;
use craft\models\FieldLayout;
use craft\models\FieldLayoutTab;
use craft\models\Section;
use craft\models\Section_SiteSettings;
use craft\models\Site;
use verbb\formie\Formie;
use verbb\formie\base\Element;
use verbb\formie\elements\Submission;
use verbb\formie\enums\IntegrationStatus;
use verbb\formie\helpers\References;
use verbb\formie\integrations\elements\Entry;
use verbb\formie\models\IntegrationExecutionContext;
use verbb\formie\models\IntegrationRunContext;

/** Delivers a submission made on the site, matching existing entries by title. */
function updateSiteDeliver(array $fixture, int $siteId, string $title, string $body, array $settings = []): void
{
    [$section, $type, [$mapped]] = $fixture;
    $form = formie()->form()->singleLineTextField('headline')->singleLineTextField('body')->singleLineTextField('targetSite')->create();
    $saved = formie()->submission($form)->with(['headline' => $title, 'body' => $body, 'targetSite' => (string)$fixture[3]->id])->save();
    $submission = Submission::find()->id($saved->id)->status(null)->one();
    $submission->siteId = $siteId;
    $title = References::field($form->getFieldByHandle('headline')->reference);

    if ($settings === ['mapSite']) {
        $settings = ['attributeMapping' => ['title' => $title, 'siteId' => References::field($form->getFieldByHandle('targetSite')->reference)]];
    }

    $integration = new Entry(array_replace([
        'name' => 'Entry',
        'handle' => 'entryUpdateSite',
        'entryTypeSection' => $section->uid . ':' . $type->uid,
        'defaultAuthorId' => User::find()->admin(true)->status(null)->one()->id,
        'updateElement' => true,
        'overwriteValues' => true,
        'updateElementMapping' => ['title' => $title],
        'attributeMapping' => ['title' => $title],
        'fieldMapping' => [$mapped->handle => References::field($form->getFieldByHandle('body')->reference)],
    ], $settings));

    expect($integration->execute(IntegrationRunContext::forIntegration($integration, $submission))->status)->toBe(IntegrationStatus::Succeeded);
    Craft::$app->getElements()->invalidateAllCaches();
}

function updateSiteFixture(bool $includePrimary): array
{
    $key = StringHelper::randomString(8);
    $primary = Craft::$app->getSites()->getPrimarySite();
    $site = new Site(['groupId' => $primary->groupId, 'name' => 'Second ' . $key, 'handle' => 'second' . $key, 'language' => 'fr', 'hasUrls' => false]);
    expect(Craft::$app->getSites()->saveSite($site))->toBeTrue();

    $fields = [];

    foreach (['mapped', 'unmapped'] as $handle) {
        $fields[] = $field = new PlainText(['name' => $handle, 'handle' => $handle . $key, 'translationMethod' => PlainText::TRANSLATION_METHOD_SITE]);
        Craft::$app->getFields()->saveField($field);
    }

    $layout = new FieldLayout(['type' => EntryElement::class]);
    $tab = new FieldLayoutTab(['name' => 'Content']);
    $tab->setLayout($layout);
    $tab->setElements([new EntryTitleField(), ...array_map(fn(PlainText $field) => new LayoutField($field), $fields)]);
    $layout->setTabs([$tab]);
    $type = new EntryType(['name' => 'Type ' . $key, 'handle' => 'type' . $key, 'hasTitleField' => true]);
    $type->setFieldLayout($layout);
    Craft::$app->getEntries()->saveEntryType($type);

    $section = new Section(['name' => 'Section ' . $key, 'handle' => 'section' . $key, 'type' => Section::TYPE_CHANNEL]);
    $section->setEntryTypes([$type]);
    $section->setSiteSettings(array_map(fn(int $siteId) => new Section_SiteSettings(['siteId' => $siteId, 'enabledByDefault' => true, 'hasUrls' => false]), $includePrimary ? [$primary->id, $site->id] : [$site->id]));
    expect(Craft::$app->getEntries()->saveSection($section))->toBeTrue();

    return [$section, $type, $fields, $site];
}

beforeEach(function(): void {
    $this->updateSiteFixtures = [];
});

afterEach(function(): void {
    foreach ($this->updateSiteFixtures as [$section, $type, $fields, $site]) {
        Craft::$app->getEntries()->deleteSection($section);
        Craft::$app->getEntries()->deleteEntryType($type);

        foreach ($fields as $field) {
            Craft::$app->getFields()->deleteField($field);
        }

        Craft::$app->getSites()->deleteSite($site);
    }
});

it('updates an existing entry in a section that is not on the primary site', function(): void {
    $this->updateSiteFixtures[] = $fixture = updateSiteFixture(false);
    [$section, , [$mapped], $site] = $fixture;

    updateSiteDeliver($fixture, $site->id, 'Same title', 'First');
    updateSiteDeliver($fixture, $site->id, 'Same title', 'Second');
    $entries = EntryElement::find()->sectionId($section->id)->siteId($site->id)->status(null)->all();

    expect($entries)->toHaveCount(1)
        ->and($entries[0]->getFieldValue($mapped->handle))->toBe('Second');
});

it('matches in the site chosen by the Site ID mapping', function(): void {
    $this->updateSiteFixtures[] = $fixture = updateSiteFixture(false);
    [$section, , [$mapped], $site] = $fixture;
    $primaryId = Craft::$app->getSites()->getPrimarySite()->id;

    updateSiteDeliver($fixture, $primaryId, 'Mapped site', 'First', ['mapSite']);
    updateSiteDeliver($fixture, $primaryId, 'Mapped site', 'Second', ['mapSite']);
    $entries = EntryElement::find()->sectionId($section->id)->siteId($site->id)->status(null)->all();

    expect($entries)->toHaveCount(1)
        ->and($entries[0]->getFieldValue($mapped->handle))->toBe('Second');
});

it('keeps the submission site’s own content in fields that are not mapped', function(): void {
    $this->updateSiteFixtures[] = $fixture = updateSiteFixture(true);
    [$section, $type, [$mapped, $unmapped], $site] = $fixture;
    $primaryId = Craft::$app->getSites()->getPrimarySite()->id;

    $entry = new EntryElement(['sectionId' => $section->id, 'typeId' => $type->id, 'siteId' => $primaryId, 'title' => 'Shared', 'authorId' => User::find()->admin(true)->status(null)->one()->id]);
    $entry->setFieldValues([$mapped->handle => 'Primary', $unmapped->handle => 'Primary only']);
    expect(Craft::$app->getElements()->saveElement($entry))->toBeTrue();
    $second = EntryElement::find()->id($entry->id)->siteId($site->id)->status(null)->one();
    $second->setFieldValue($unmapped->handle, 'Second site only');
    expect(Craft::$app->getElements()->saveElement($second))->toBeTrue();

    updateSiteDeliver($fixture, $site->id, 'Shared', 'Delivered');
    $second = EntryElement::find()->id($entry->id)->siteId($site->id)->status(null)->one();
    $primary = EntryElement::find()->id($entry->id)->siteId($primaryId)->status(null)->one();

    expect($second->getFieldValue($mapped->handle))->toBe('Delivered')
        ->and($second->getFieldValue($unmapped->handle))->toBe('Second site only')
        ->and($primary->getFieldValue($mapped->handle))->toBe('Primary');
});

it('retries against the entry it already made in a section that is not on the primary site', function(): void {
    $this->updateSiteFixtures[] = $fixture = updateSiteFixture(false);
    [$section, $type, , $site] = $fixture;
    $entry = new EntryElement(['sectionId' => $section->id, 'typeId' => $type->id, 'siteId' => $site->id, 'title' => 'Retried', 'authorId' => User::find()->admin(true)->status(null)->one()->id]);
    expect(Craft::$app->getElements()->saveElement($entry))->toBeTrue();
    $form = formie()->form()->singleLineTextField('headline')->create();
    $submission = formie()->submission($form)->with(['headline' => 'Retried'])->save();
    $submission->siteId = $site->id;

    $attempts = Formie::$plugin->getDeliveryAttempts();
    $context = new IntegrationExecutionContext((int)$submission->id, (int)$form->id, 'entryUpdateSite', 'retry-' . uniqid());
    $uid = $attempts->prepare($context, 'integration');
    $attempts->recordResource($uid, ['elementType' => EntryElement::class, 'elementId' => (int)$entry->id, 'url' => null]);
    $integration = new Entry(['name' => 'Entry', 'handle' => 'entryUpdateSite']);
    $integration->setDeliveryContext($context, $uid);

    $method = new ReflectionMethod(Element::class, 'defineElementForPayload');
    expect($method->invoke($integration, EntryElement::class, '', $submission)->id)->toBe($entry->id);
});
