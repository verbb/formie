<?php

declare(strict_types=1);

use verbb\formie\Formie;
use verbb\formie\models\FormGroup;
use verbb\formie\models\FormSitePolicy;

beforeEach(function (): void {
    if (!Craft::$app->getIsMultiSite()) {
        test()->markTestSkipped('Requires the multisite runtime; covered by the default suite.');
    }
});

it('returns empty overrides for the source site', function (): void {
    $service = Formie::$plugin->getFormSiteOverrides();
    $form = formie()
        ->form(['title' => 'Source Site Form'])
        ->create();
    $sourceSiteId = $service->getSourceSiteId($form);

    expect($service->getOverrides((int)$form->id, $sourceSiteId))->toBe([]);
});

it('saves explicit translations payload without server-side diffing', function (): void {
    $service = Formie::$plugin->getFormSiteOverrides();

    $form = formie()
        ->form(['title' => 'Explicit Translations Form'])
        ->singleLineTextField('testField', ['label' => 'Test Field'])
        ->create();

    $canonicalForm = Formie::$plugin->getForms()->getFormById((int)$form->id, $service->getSourceSiteId($form));
    $fields = $canonicalForm->getFields();
    $field = reset($fields);
    $reference = $field?->reference;

    expect($reference)->not->toBeEmpty();

    $siteIds = Formie::$plugin->getFormSitePropagation()->resolveSiteIdsForForm($canonicalForm);
    $sourceSiteId = $service->getSourceSiteId($canonicalForm);
    $secondarySiteId = null;

    foreach ($siteIds as $siteId) {
        if ((int)$siteId !== $sourceSiteId) {
            $secondarySiteId = (int)$siteId;
            break;
        }
    }

    expect($secondarySiteId === null)->toBeFalse();

    $translations = [
        'title' => 'Explicit Translations Form (Site 2)',
        'fieldOverrides' => [
            (string)$field->definitionId => [
                'label' => 'Test Field Site 2',
            ],
        ],
    ];

    $service->saveTranslationBundle((int)$form->id, $secondarySiteId, $translations);

    $saved = $service->getOverrides((int)$form->id, $secondarySiteId);
    $fieldOverride = Formie::$plugin->getFieldSiteOverrides()->getOverride((int)$field->definitionId, $secondarySiteId);

    expect($saved['title'] ?? null)->toBe('Explicit Translations Form (Site 2)');
    expect($fieldOverride['label'] ?? null)->toBe('Test Field Site 2');
});

it('shows translated Dropdown option labels in the builder for each site', function (): void {
    $service = Formie::$plugin->getFormSiteOverrides();

    $form = formie()
        ->form(['title' => 'Dropdown Option Translations Form'])
        ->dropdownField('colour', ['label' => 'Colour', 'options' => [
            ['optgroup' => 'Warm'],
            ['label' => 'Red', 'value' => 'red'],
            ['label' => 'Blue', 'value' => 'blue'],
        ]])
        ->create();

    $sourceSiteId = $service->getSourceSiteId($form);
    $canonicalForm = Formie::$plugin->getForms()->getFormById((int)$form->id, $sourceSiteId);
    $secondarySiteId = current(array_filter(
        Formie::$plugin->getFormSitePropagation()->resolveSiteIdsForForm($canonicalForm),
        static fn(int $siteId): bool => $siteId !== $sourceSiteId,
    ));
    $field = $canonicalForm->getFieldByHandle('colour');

    expect($secondarySiteId)->not->toBeFalse()
        ->and($field?->definitionId)->not->toBeEmpty();

    $service->saveTranslationBundle((int)$form->id, (int)$secondarySiteId, [
        'fieldOverrides' => [
            (string)$field->definitionId => [
                'options' => [['value' => 'red', 'label' => 'Rot']],
            ],
        ],
    ]);

    $canonicalBuilder = $canonicalForm->getFormBuilderConfig();
    $builderOptions = $service->applyToBuilderData($canonicalBuilder, (int)$secondarySiteId)['pages'][0]['rows'][0]['fields'][0]['options'];
    $applied = $service->applyToForm($canonicalForm, (int)$secondarySiteId, true)->getFieldByHandle('colour');

    expect(array_column($builderOptions, 'label'))->toBe(['Warm', 'Rot', 'Blue'])
        ->and(array_map(static fn(array $option): ?string => $option['value'] ?? null, $builderOptions))->toBe([null, 'red', 'blue'])
        ->and(array_column($canonicalBuilder['pages'][0]['rows'][0]['fields'][0]['options'], 'label'))->toBe(['Warm', 'Red', 'Blue'])
        ->and(array_column($applied->options, 'label'))->toBe(['Rot', 'Blue'])
        ->and($canonicalForm->getFieldByHandle('colour')->options[1]['label'])->toBe('Red');
});

it('translates the label of a Dropdown option with an empty value for each site', function (): void {
    $service = Formie::$plugin->getFormSiteOverrides();

    $form = formie()
        ->form(['title' => 'Empty Option Value Translations Form'])
        ->dropdownField('language', ['label' => 'Language', 'options' => [
            ['label' => 'Gewünschte Sprache*', 'value' => ''],
            ['optgroup' => 'Sprachen'],
            ['label' => 'Deutsch', 'value' => 'de'],
        ]])
        ->create();

    $sourceSiteId = $service->getSourceSiteId($form);
    $canonicalForm = Formie::$plugin->getForms()->getFormById((int)$form->id, $sourceSiteId);
    $secondarySiteId = current(array_filter(
        Formie::$plugin->getFormSitePropagation()->resolveSiteIdsForForm($canonicalForm),
        static fn(int $siteId): bool => $siteId !== $sourceSiteId,
    ));
    $field = $canonicalForm->getFieldByHandle('language');

    expect($secondarySiteId)->not->toBeFalse();

    $service->saveTranslationBundle((int)$form->id, (int)$secondarySiteId, [
        'fieldOverrides' => [
            (string)$field->definitionId => [
                'options' => [['value' => '', 'label' => 'Preferred language*']],
            ],
        ],
    ]);

    $canonicalBuilder = $canonicalForm->getFormBuilderConfig();
    $builderOptions = $service->applyToBuilderData($canonicalBuilder, (int)$secondarySiteId)['pages'][0]['rows'][0]['fields'][0]['options'];
    $applied = $service->applyToForm($canonicalForm, (int)$secondarySiteId, true)->getFieldByHandle('language');

    expect(array_column($builderOptions, 'label'))->toBe(['Preferred language*', 'Sprachen', 'Deutsch'])
        ->and(array_map(static fn(array $option): ?string => $option['value'] ?? null, $builderOptions))->toBe(['', null, 'de'])
        ->and(array_map(static fn(array $option): ?string => $option['label'] ?? $option['optgroup'] ?? null, $applied->options))->toBe(['Preferred language*', 'Sprachen', 'Deutsch'])
        ->and($applied->options[0]['value'])->toBe('')
        ->and($canonicalForm->getFieldByHandle('language')->options[0]['label'])->toBe('Gewünschte Sprache*')
        ->and(array_column($service->applyToForm($canonicalForm, $sourceSiteId, true)->getFieldByHandle('language')->options, 'label'))->toBe(['Gewünschte Sprache*', 'Deutsch']);
});

it('applies required overrides to the field placement for each site', function (): void {
    $service = Formie::$plugin->getFormSiteOverrides();

    $form = formie()
        ->form(['title' => 'Required Site Overrides Form'])
        ->singleLineTextField('phone', ['required' => true])
        ->singleLineTextField('company', ['required' => false])
        ->create();

    $sourceSiteId = $service->getSourceSiteId($form);
    $canonicalForm = Formie::$plugin->getForms()->getFormById((int)$form->id, $sourceSiteId);
    $secondarySiteId = current(array_filter(
        Formie::$plugin->getFormSitePropagation()->resolveSiteIdsForForm($canonicalForm),
        static fn(int $siteId): bool => $siteId !== $sourceSiteId,
    ));
    $phone = $canonicalForm->getFieldByHandle('phone');
    $company = $canonicalForm->getFieldByHandle('company');

    expect($secondarySiteId)->not->toBeFalse()
        ->and($phone?->reference)->not->toBeEmpty()
        ->and($company?->reference)->not->toBeEmpty();

    $service->saveTranslationBundle((int)$form->id, (int)$secondarySiteId, [
        'fieldInstanceOverrides' => [
            $phone->reference => ['required' => false],
            $company->reference => ['required' => true],
        ],
    ]);

    $saved = $service->getOverrides((int)$form->id, (int)$secondarySiteId);
    $applied = $service->applyToForm($canonicalForm, (int)$secondarySiteId, true);
    $builderData = $service->applyToBuilderData(
        $canonicalForm->getFormBuilderConfig(),
        (int)$secondarySiteId,
    );
    $submission = new \verbb\formie\elements\Submission();
    $submission->formId = (int)$form->id;
    $submission->siteId = (int)$secondarySiteId;
    $submission->title = 'Required site override submission';
    $submission->setScenario(\craft\base\Element::SCENARIO_LIVE);
    $submission->setFieldValueFromRequest('phone', '');
    $submission->setFieldValueFromRequest('company', '');

    expect(Craft::$app->getElements()->saveElement($submission))->toBeFalse();

    expect($saved['fieldInstanceOverrides'][$phone->reference]['required'] ?? null)->toBeFalse()
        ->and($saved['fieldInstanceOverrides'][$company->reference]['required'] ?? null)->toBeTrue()
        ->and($applied->getFieldByHandle('phone')->required)->toBeFalse()
        ->and($applied->getFieldByHandle('company')->required)->toBeTrue()
        ->and($canonicalForm->getFieldByHandle('phone')->required)->toBeTrue()
        ->and($canonicalForm->getFieldByHandle('company')->required)->toBeFalse()
        ->and($builderData['pages'][0]['rows'][0]['fields'][0]['required'])->toBeFalse()
        ->and($builderData['pages'][0]['rows'][0]['fields'][1]['required'])->toBeTrue()
        ->and($submission)->not->toHaveFieldError('phone')
        ->and($submission)->toHaveFieldError('company');
});

it('clears required overrides when the placement returns to its source value', function (): void {
    $service = Formie::$plugin->getFormSiteOverrides();

    $form = formie()
        ->form(['title' => 'Reset Required Site Override Form'])
        ->singleLineTextField('phone', ['required' => true])
        ->create();

    $sourceSiteId = $service->getSourceSiteId($form);
    $canonicalForm = Formie::$plugin->getForms()->getFormById((int)$form->id, $sourceSiteId);
    $secondarySiteId = current(array_filter(
        Formie::$plugin->getFormSitePropagation()->resolveSiteIdsForForm($canonicalForm),
        static fn(int $siteId): bool => $siteId !== $sourceSiteId,
    ));
    $field = $canonicalForm->getFieldByHandle('phone');

    expect($secondarySiteId)->not->toBeFalse()
        ->and($field?->reference)->not->toBeEmpty();

    $service->saveTranslationBundle((int)$form->id, (int)$secondarySiteId, [
        'fieldInstanceOverrides' => [
            $field->reference => ['required' => false],
        ],
    ]);
    $service->saveTranslationBundle((int)$form->id, (int)$secondarySiteId, [
        'fieldInstanceOverrides' => [],
    ]);

    expect($service->getOverrides((int)$form->id, (int)$secondarySiteId))->toBe([])
        ->and($service->applyToForm($canonicalForm, (int)$secondarySiteId, true)->getFieldByHandle('phone')->required)->toBeTrue();
});

it('merges sparse title overrides into builder data', function (): void {
    $service = Formie::$plugin->getFormSiteOverrides();

    $canonical = [
        'id' => 10,
        'title' => 'Primary title',
        'settings' => [],
        'pages' => [],
        'notifications' => [],
    ];

    $merged = $service->mergeOverridesIntoBuilderData($canonical, [
        'title' => 'French title',
    ]);

    expect($merged['title'])->toBe('French title');

    if ($service->isEnabled()) {
        $siteIds = Craft::$app->getSites()->getAllSiteIds();
        $secondarySiteId = null;

        foreach ($siteIds as $siteId) {
            if ((int)$siteId !== $service->getSourceSiteIdForFormId((int)$canonical['id'])) {
                $secondarySiteId = (int)$siteId;
                break;
            }
        }

        if ($secondarySiteId !== null) {
            $applied = $service->applyToBuilderData($canonical, $secondarySiteId, [
                'title' => 'French title',
            ]);

            expect($applied['title'])->toBe('French title');
        }
    }
});

it('merges field overrides keyed by fieldId into builder data', function (): void {
    $service = Formie::$plugin->getFormSiteOverrides();

    $canonical = [
        'id' => 10,
        'title' => 'Primary title',
        'settings' => [],
        'pages' => [
            [
                '_handle' => 'pageOne',
                'label' => 'Page One',
                'rows' => [
                    [
                        'fields' => [
                            [
                                'fieldId' => 1193,
                                'type' => \verbb\formie\fields\SingleLineText::class,
                                'reference' => 'field-ref-1',
                                'uid' => 'legacy-field-uid',
                                'label' => 'Primary label',
                            ],
                        ],
                    ],
                ],
            ],
        ],
        'notifications' => [],
    ];

    $merged = $service->mergeOverridesIntoBuilderData($canonical, [], [
        1193 => [
            'label' => 'Translated label',
        ],
    ]);

    expect($merged['pages'][0]['rows'][0]['fields'][0]['label'])->toBe('Translated label');
});

it('does not mutate canonical builder data while merging overrides', function (): void {
    $service = Formie::$plugin->getFormSiteOverrides();

    $canonical = [
        'title' => 'Primary title',
        'pages' => [
            [
                'uid' => 'page-uid-1',
                'label' => 'Primary page',
                'rows' => [
                    [
                        'fields' => [
                            [
                                'fieldId' => 1193,
                                'type' => \verbb\formie\fields\SingleLineText::class,
                                'reference' => 'field-ref-1',
                                'label' => 'Primary label',
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ];

    $service->mergeOverridesIntoBuilderData($canonical, [
        'title' => 'Translated title',
        'pages' => [
            'page-uid-1' => [
                'label' => 'Translated page',
            ],
        ],
    ], [
        1193 => [
            'label' => 'Translated label',
        ],
    ]);

    expect($canonical['title'])->toBe('Primary title');
    expect($canonical['pages'][0]['label'])->toBe('Primary page');
    expect($canonical['pages'][0]['rows'][0]['fields'][0]['label'])->toBe('Primary label');
});

it('merges page overrides keyed by handle into builder data', function (): void {
    $service = Formie::$plugin->getFormSiteOverrides();

    $canonical = [
        'pages' => [
            [
                'id' => 42,
                'uid' => 'page-uid-1',
                '_handle' => 'pageOne',
                'label' => 'Primary page',
                'rows' => [],
            ],
        ],
    ];

    $merged = $service->mergeOverridesIntoBuilderData($canonical, [
        'pages' => [
            'pageOne' => [
                'label' => 'Translated page',
            ],
        ],
    ]);

    expect($merged['pages'][0]['label'])->toBe('Translated page');
});

it('merges page overrides keyed by uid into builder data', function (): void {
    $service = Formie::$plugin->getFormSiteOverrides();

    $canonical = [
        'pages' => [
            [
                'id' => 42,
                'uid' => 'page-uid-1',
                '_handle' => 'pageOne',
                'label' => 'Primary page',
                'rows' => [],
            ],
        ],
    ];

    $merged = $service->mergeOverridesIntoBuilderData($canonical, [
        'pages' => [
            'page-uid-1' => [
                'label' => 'Translated page',
            ],
        ],
    ]);

    expect($merged['pages'][0]['label'])->toBe('Translated page');
});

it('merges page overrides keyed by id into builder data', function (): void {
    $service = Formie::$plugin->getFormSiteOverrides();

    $canonical = [
        'pages' => [
            [
                'id' => 42,
                'uid' => 'page-uid-1',
                '_handle' => 'pageOne',
                'label' => 'Primary page',
                'rows' => [],
            ],
        ],
    ];

    $merged = $service->mergeOverridesIntoBuilderData($canonical, [
        'pages' => [
            '42' => [
                'label' => 'Translated page',
            ],
        ],
    ]);

    expect($merged['pages'][0]['label'])->toBe('Translated page');
});

it('merges notification overrides keyed by handle into builder data', function (): void {
    $service = Formie::$plugin->getFormSiteOverrides();

    $canonical = [
        'notifications' => [
            [
                'handle' => 'adminNotification',
                'uid' => 'legacy-notification-uid',
                'subject' => 'Primary subject',
            ],
        ],
    ];

    $merged = $service->mergeOverridesIntoBuilderData($canonical, [
        'notifications' => [
            'adminNotification' => [
                'subject' => 'Translated subject',
            ],
        ],
    ]);

    expect($merged['notifications'][0]['subject'])->toBe('Translated subject');
});

it('merges option overrides with translated labels and values on secondary sites only', function (): void {
    $service = Formie::$plugin->getFormSiteOverrides();

    $canonical = [
        'title' => 'Primary title',
        'pages' => [
            [
                'uid' => 'page-1',
                'label' => 'Page 1',
                'rows' => [
                    [
                        'fields' => [
                            [
                                'uid' => 'radio-field',
                                'fieldId' => 1193,
                                'type' => 'verbb\\formie\\fields\\Radio',
                                'label' => 'Radio',
                                'handle' => 'radio',
                                'options' => [
                                    ['label' => 'Option 1', 'value' => 'Option 1'],
                                    ['label' => 'Option 2', 'value' => 'Option 2'],
                                    ['label' => 'Option 3', 'value' => 'Option 3'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ];

    $merged = $service->mergeOverridesIntoBuilderData($canonical, [], [
        1193 => [
            'options' => [
                ['value' => 'Option 2', 'label' => 'Option 2 (Site 2)', 'optionValue' => 'Option 2 (Site 2)'],
            ],
        ],
    ]);

    expect($merged['pages'][0]['rows'][0]['fields'][0]['options'][1]['label'])->toBe('Option 2 (Site 2)');
    expect($merged['pages'][0]['rows'][0]['fields'][0]['options'][1]['value'])->toBe('Option 2 (Site 2)');
    expect($canonical['pages'][0]['rows'][0]['fields'][0]['options'][1]['value'])->toBe('Option 2');
});

it('merges label-derived option overrides using canonical option values', function (): void {
    $service = Formie::$plugin->getFormSiteOverrides();

    $canonical = [
        'title' => 'Primary title',
        'pages' => [
            [
                'uid' => 'page-1',
                'label' => 'Page 1',
                'rows' => [
                    [
                        'fields' => [
                            [
                                'uid' => 'radio-field',
                                'fieldId' => 1193,
                                'type' => 'verbb\\formie\\fields\\Radio',
                                'label' => 'Radio',
                                'handle' => 'radio',
                                'options' => [
                                    ['label' => 'Option 1', 'value' => 'Option 1'],
                                    ['label' => 'Option 2', 'value' => 'Option 2'],
                                    ['label' => 'Option 3', 'value' => 'Option 3'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ];

    $merged = $service->mergeOverridesIntoBuilderData($canonical, [], [
        1193 => [
            'options' => [
                ['label' => 'Option 2 (Site 2)', 'value' => 'Option 2 (Site 2)'],
            ],
        ],
    ]);

    expect($merged['pages'][0]['rows'][0]['fields'][0]['options'][1]['label'])->toBe('Option 2 (Site 2)');
    expect($merged['pages'][0]['rows'][0]['fields'][0]['options'][1]['value'])->toBe('Option 2 (Site 2)');
});

it('normalizes and prunes empty override payloads', function (): void {
    $service = Formie::$plugin->getFormSiteOverrides();

    $normalized = $service->normalizeOverrides([
        'title' => '',
        'settings' => [
            'errorMessage' => '',
        ],
        'fields' => [
            'abc' => [
                'label' => 'Alt label',
            ],
        ],
    ]);

    expect($normalized)->toBe([]);
});

it('normalizes field overrides separately from form overrides', function (): void {
    $service = Formie::$plugin->getFormSiteOverrides();

    expect($service->normalizeFieldOverrides([
        '1193' => ['label' => 'Alt label'],
    ]))->toBe([
        '1193' => ['label' => 'Alt label'],
    ]);
});

it('resolves site-specific form titles for cp indexes', function (): void {
    $service = Formie::$plugin->getFormSiteOverrides();
    $form = formie()
        ->form(['title' => 'Primary title'])
        ->create();

    expect($service->resolveFormTitlesForSite([
        (int)$form->id => 'Primary title',
    ], $service->getSourceSiteId($form)))->toBe([
        (int)$form->id => 'Primary title',
    ]);
});

it('does not store field overrides in form override payloads', function (): void {
    $service = Formie::$plugin->getFormSiteOverrides();

    expect($service->normalizeOverrides([
        'title' => 'Site title',
        'fields' => [
            'abc' => ['label' => 'Alt label'],
        ],
    ]))->toBe([
        'title' => 'Site title',
    ]);
});

it('ignores field overrides nested under pages', function (): void {
    $service = Formie::$plugin->getFormSiteOverrides();

    expect($service->normalizeOverrides([
        'pages' => [
            'fields' => [
                'abc' => ['label' => 'Alt label'],
            ],
        ],
    ]))->toBe([]);
});

it('resolves all-enabled propagation for ungrouped forms', function (): void {
    $form = formie()
        ->form(['title' => 'Propagation Form'])
        ->singleLineTextField('name')
        ->create();

    $propagation = Formie::$plugin->getFormSitePropagation();
    $siteIds = $propagation->resolveSiteIdsForForm($form);

    expect($siteIds)->not->toBeEmpty();
});

it('propagates canonical form titles to secondary element site rows', function (): void {
    $propagation = Formie::$plugin->getFormSitePropagation();

    expect(!$propagation->isEnabled())->toBeFalse();

    $form = formie()
        ->form(['title' => 'Canonical Form Title'])
        ->singleLineTextField('name')
        ->create();

    $propagation->syncFormSites($form);

    $siteIds = $propagation->resolveSiteIdsForForm($form);
    $sourceSiteId = Formie::$plugin->getFormSiteOverrides()->getSourceSiteId($form);
    $secondarySiteIds = array_values(array_filter(
        $siteIds,
        fn(int $siteId) => $siteId !== $sourceSiteId,
    ));

    expect($secondarySiteIds === [])->toBeFalse();

    $secondarySiteId = $secondarySiteIds[0];

    $title = (new \craft\db\Query())
        ->select(['title'])
        ->from([\craft\db\Table::ELEMENTS_SITES])
        ->where(['elementId' => $form->id, 'siteId' => $secondarySiteId])
        ->scalar();

    expect($title)->toBe('Canonical Form Title');
});

it('merges nested child field overrides into form elements for front-end rendering', function (): void {
    $service = Formie::$plugin->getFormSiteOverrides();

    expect(!$service->isEnabled())->toBeFalse();

    $form = formie()
        ->form(['title' => 'Nested Override Form'])
        ->nameField('fullName', ['useMultipleFields' => true, 'label' => 'Name', 'rows' => (new \verbb\formie\fields\Name(['useMultipleFields' => true]))->getSubFields()])
        ->create();

    Formie::$plugin->getFormSitePropagation()->syncFormSites($form);

    $canonicalForm = Formie::$plugin->getForms()->getFormById((int)$form->id, $service->getSourceSiteId($form));
    $nameField = $canonicalForm->getFieldByHandle('fullName');
    $childField = $nameField?->getFieldByHandle('firstName');

    expect(!$childField)->toBeFalse();

    $siteIds = Formie::$plugin->getFormSitePropagation()->resolveSiteIdsForForm($canonicalForm);
    $sourceSiteId = $service->getSourceSiteId($canonicalForm);
    $secondarySiteId = null;

    foreach ($siteIds as $siteId) {
        if ((int)$siteId !== $sourceSiteId) {
            $secondarySiteId = (int)$siteId;
            break;
        }
    }

    expect($secondarySiteId === null)->toBeFalse();

    Formie::$plugin->getFieldSiteOverrides()->saveOverride(
        (int)$childField->definitionId,
        $secondarySiteId,
        ['label' => 'First Name (Site 2)'],
    );

    $applied = $service->applyToForm($canonicalForm, $secondarySiteId, true);
    $appliedChild = $applied->getFieldByHandle('fullName')->getFieldByHandle('firstName');

    expect($appliedChild->label)->toBe('First Name (Site 2)')
        ->and($canonicalForm->getFieldByHandle('fullName')->getFieldByHandle('firstName')->label)->not->toBe('First Name (Site 2)');
});

it('exposes builder translatable config for client merge/extract', function (): void {
    $service = Formie::$plugin->getFormSiteOverrides();
    $config = $service->getBuilderTranslatableConfig();

    expect($config)->toHaveKeys([
        'form',
        'formSettings',
        'page',
        'pageSettings',
        'notification',
        'fieldTypes',
        'fieldInstance',
        'scalarKeys',
        'nestedKeys',
    ])
        ->and($config['form'])->toContain('title')
        ->and($config['fieldInstance'])->toBe(['required'])
        ->and($config['nestedKeys'])->toContain('options', 'columns')
        ->and($config['fieldTypes']['verbb\\formie\\fields\\SingleLineText'] ?? null)
        ->toContain('label', 'placeholder');
});

it('restricts form group availability to enabled sites', function (): void {
    $propagation = Formie::$plugin->getFormSitePropagation();

    expect(!$propagation->isEnabled())->toBeFalse();

    $allSiteIds = Craft::$app->getSites()->getAllSiteIds();

    expect(count($allSiteIds) < 2)->toBeFalse();

    $restrictedSiteId = (int)$allSiteIds[1];
    $otherSiteId = count($allSiteIds) > 2 ? (int)$allSiteIds[2] : (int)$allSiteIds[0];

    $group = new FormGroup([
        'name' => 'Site Restricted Group',
        'handle' => 'siteRestricted' . uniqid(),
        'settings' => [
            'sitePolicy' => [
                'enabledSiteIds' => [$restrictedSiteId],
                'propagation' => FormSitePolicy::PROPAGATION_ALL_ENABLED,
            ],
        ],
    ]);

    expect(Formie::$plugin->getFormGroups()->saveGroup($group))->toBeTrue();

    expect($propagation->resolveSiteIdsForGroup($group))->toBe([$restrictedSiteId])
        ->and($propagation->isGroupAvailableForSite($group, $restrictedSiteId))->toBeTrue()
        ->and($propagation->isGroupAvailableForSite($group, $otherSiteId))->toBeFalse()
        ->and($propagation->isGroupAvailableForSite(null, $otherSiteId))->toBeTrue();
});

it('resolves the creation site for new forms restricted to a single enabled site', function (): void {
    $propagation = Formie::$plugin->getFormSitePropagation();

    expect(!$propagation->isEnabled())->toBeFalse();

    $allSiteIds = Craft::$app->getSites()->getAllSiteIds();

    expect(count($allSiteIds) < 2)->toBeFalse();

    $restrictedSiteId = (int)$allSiteIds[1];

    $group = new FormGroup([
        'name' => 'Creation Site Group',
        'handle' => 'creationSiteGroup' . uniqid(),
        'settings' => [
            'sitePolicy' => [
                'enabledSiteIds' => [$restrictedSiteId],
                'propagation' => FormSitePolicy::PROPAGATION_ALL_ENABLED,
            ],
        ],
    ]);

    expect(Formie::$plugin->getFormGroups()->saveGroup($group))->toBeTrue();

    $form = new \verbb\formie\elements\Form();
    $form->groupId = $group->id;

    \Tests\Support\WebRequestTestHelper::withWebRequestContext(function () use ($propagation, $form, $restrictedSiteId): void {
        expect($propagation->resolveCreationSiteIdForForm($form))->toBe($restrictedSiteId)
            ->and($propagation->resolveSiteIdsForForm($form))->toBe([$restrictedSiteId]);
    }, ['method' => 'POST', 'bodyParams' => ['siteId' => $restrictedSiteId]]);
});

it('limits builder site switcher options to form availability', function (): void {
    $siteOverrides = Formie::$plugin->getFormSiteOverrides();

    expect(!$siteOverrides->isEnabled())->toBeFalse();

    $allSiteIds = Craft::$app->getSites()->getAllSiteIds();

    expect(count($allSiteIds) < 2)->toBeFalse();

    $restrictedSiteId = (int)$allSiteIds[1];

    $group = new FormGroup([
        'name' => 'Builder Site Group',
        'handle' => 'builderSiteGroup' . uniqid(),
        'settings' => [
            'sitePolicy' => [
                'enabledSiteIds' => [$restrictedSiteId],
                'propagation' => FormSitePolicy::PROPAGATION_ALL_ENABLED,
            ],
        ],
    ]);

    expect(Formie::$plugin->getFormGroups()->saveGroup($group))->toBeTrue();

    $form = formie()
        ->form([
            'title' => 'Builder Site Form',
            'groupId' => $group->id,
        ])
        ->singleLineTextField('name')
        ->create();

    Formie::$plugin->getFormSitePropagation()->syncFormSites($form);

    $builderSites = $siteOverrides->getBuilderSitesForForm($form);
    $builderSiteIds = array_map(fn(\craft\models\Site $site) => (int)$site->id, $builderSites);
    $multiSite = $siteOverrides->getBuilderMultiSiteConfig($form, $restrictedSiteId);

    expect($builderSiteIds)->toBe([$restrictedSiteId])
        ->and($multiSite['enabled'])->toBeFalse()
        ->and($multiSite['sites'])->toHaveCount(1)
        ->and($multiSite['sourceSiteId'])->toBe($restrictedSiteId)
        ->and($siteOverrides->getBuilderSiteCrumbConfig($form, $restrictedSiteId))->toBeNull();
});

it('propagates using the form source site site group instead of craft primary', function (): void {
    $propagation = Formie::$plugin->getFormSitePropagation();

    expect(!$propagation->isEnabled())->toBeFalse();

    $allSiteIds = Craft::$app->getSites()->getAllSiteIds();

    expect(count($allSiteIds) < 2)->toBeFalse();

    $sourceSiteId = (int)$allSiteIds[1];
    $otherSiteId = count($allSiteIds) > 2 ? (int)$allSiteIds[2] : (int)$allSiteIds[0];
    $sourceSite = Craft::$app->getSites()->getSiteById($sourceSiteId);
    $matchingSiteIds = array_values(array_filter(
        $allSiteIds,
        function(int $siteId) use ($sourceSite) {
            $site = Craft::$app->getSites()->getSiteById($siteId);

            return $site && $site->groupId === $sourceSite->groupId;
        },
    ));

    expect(count($matchingSiteIds) < 2)->toBeFalse();

    $group = new FormGroup([
        'name' => 'Source Site Group Propagation',
        'handle' => 'sourceSiteGroupPropagation' . uniqid(),
        'settings' => [
            'sitePolicy' => [
                'enabledSiteIds' => $matchingSiteIds,
                'propagation' => FormSitePolicy::PROPAGATION_SAME_SITE_GROUP,
            ],
        ],
    ]);

    expect(Formie::$plugin->getFormGroups()->saveGroup($group))->toBeTrue();

    $form = new \verbb\formie\elements\Form();
    $form->groupId = $group->id;
    $form->sourceSiteId = $sourceSiteId;
    $form->siteId = $sourceSiteId;

    expect($propagation->resolveSiteIdsForForm($form))->toBe($matchingSiteIds)
        ->and($propagation->validateFormSiteAvailability($form))->toBeNull();

    $form->sourceSiteId = $otherSiteId;
    $form->siteId = $otherSiteId;

    $resolved = $propagation->resolveSiteIdsForForm($form);
    $otherSite = Craft::$app->getSites()->getSiteById($otherSiteId);

    expect($resolved)->toBe(array_values(array_filter(
        $matchingSiteIds,
        fn(int $siteId) => Craft::$app->getSites()->getSiteById($siteId)?->groupId === $otherSite?->groupId,
    )));
});

it('migrates legacy repeater label translations before filtering and preserves stored history', function (): void {
    $service = Formie::$plugin->getFormSiteOverrides();
    $form = formie()->form(['title' => 'Legacy Repeater Translation'])->repeaterField('people', [
        'addRowLabel' => 'Add person',
        'rows' => [['fields' => [['type' => \verbb\formie\fields\SingleLineText::class, 'handle' => 'name', 'label' => 'Name']]]],
    ])->create();
    $field = $form->getFieldByHandle('people');
    $sourceSiteId = $service->getSourceSiteId($form);
    $siteId = (int)current(array_filter(Formie::$plugin->getFormSitePropagation()->resolveSiteIdsForForm($form), fn($id) => $id !== $sourceSiteId));
    expect($siteId)->toBeGreaterThan(0);
    $record = new \verbb\formie\records\FieldSiteOverride([
        'fieldId' => $field->definitionId,
        'siteId' => $siteId,
        'overrides' => ['addLabel' => 'Ajouter une personne', 'maxRows' => 999],
    ]);
    expect($record->save(false))->toBeTrue();
    $store = Formie::$plugin->getFieldSiteOverrides();
    $before = $store->getOverride($field->definitionId, $siteId);
    $translated = $service->applyToForm($form, $siteId, true)->getFieldByHandle('people');
    expect($translated->addRowLabel)->toBe('Ajouter une personne')->and($translated->maxRows)->toBe($field->maxRows);
    $data = $service->applyToBuilderData($form->getFormBuilderConfig(), $siteId);
    $builderField = $data['pages'][0]['rows'][0]['fields'][0];
    expect($builderField['addRowLabel'])->toBe('Ajouter une personne')->and($builderField)->not->toHaveKey('addLabel');
    $switchPayload = $service->filterFieldTranslationsForLayout($form->getFormLayout(), [$field->definitionId => $before]);
    expect($switchPayload[$field->definitionId])->toBe(['addRowLabel' => 'Ajouter une personne'])
        ->and($store->getOverride($field->definitionId, $siteId))->toBe($before);
    $service->saveTranslationBundle($form->id, $siteId, ['fieldOverrides' => $switchPayload]);
    expect($service->applyToForm($form, $siteId, true)->getFieldByHandle('people')->addRowLabel)->toBe('Ajouter une personne');
    $store->saveOverride($field->definitionId, $siteId, ['addLabel' => 'Ancien', 'addRowLabel' => 'Nouveau']);
    expect($service->applyToForm($form, $siteId, true)->getFieldByHandle('people')->addRowLabel)->toBe('Nouveau');
    expect($service->filterFieldTranslationProperties(\verbb\formie\fields\Phone::class, ['countryAllowed' => ['AU']]))->toBe([]);
});

it('shows translated Date sub-field labels in the builder for each site', function (): void {
    $service = Formie::$plugin->getFormSiteOverrides();

    $form = formie()
        ->form(['title' => 'Date Sub-field Translations Form'])
        ->dateField('dob', ['label' => 'Date of Birth', 'displayType' => 'dropdowns'])
        ->groupField('details', ['label' => 'Details', 'rows' => [['fields' => [['type' => \verbb\formie\fields\Date::class, 'handle' => 'innerDob', 'label' => 'Inner Date', 'displayType' => 'dropdowns']]]]])
        ->create();

    $sourceSiteId = $service->getSourceSiteId($form);
    $canonicalForm = Formie::$plugin->getForms()->getFormById((int)$form->id, $sourceSiteId);
    $secondarySiteId = current(array_filter(
        Formie::$plugin->getFormSitePropagation()->resolveSiteIdsForForm($canonicalForm),
        static fn(int $siteId): bool => $siteId !== $sourceSiteId,
    ));
    $dates = [
        $canonicalForm->getFieldByHandle('dob'),
        $canonicalForm->getFieldByHandle('details')->getFieldByHandle('innerDob'),
    ];
    $overrides = [];

    foreach ($dates as $date) {
        $overrides[(string)$date->getFieldByHandle('day')->definitionId] = ['label' => 'Jour'];
    }

    expect($secondarySiteId)->not->toBeFalse();

    $service->saveTranslationBundle((int)$form->id, (int)$secondarySiteId, ['fieldOverrides' => $overrides]);

    // The Date editor shows the active variant in `layouts`, which the builder data must translate too.
    $findDates = static function(array $data): array {
        $found = [];
        $walk = static function(array $rows) use (&$walk, &$found): void {
            foreach ($rows as $row) {
                foreach ($row['fields'] ?? [] as $field) {
                    if (in_array($field['handle'] ?? null, ['dob', 'innerDob'], true)) {
                        $found[$field['handle']] = $field;
                    }

                    $walk($field['rows'] ?? $field['settings']['rows'] ?? []);
                }
            }
        };
        $walk($data['pages'][0]['rows']);

        return $found;
    };
    $dayLabels = static function(array $field, string $variant): array {
        $layouts = $field['layouts'] ?? $field['settings']['layouts'] ?? [];
        $labels = [];

        foreach ($layouts[$variant] ?? [] as $row) {
            foreach ($row['fields'] as $child) {
                if (($child['handle'] ?? null) === 'day') {
                    $labels[] = $child['label'];
                }
            }
        }

        return $labels;
    };

    $canonicalBuilder = $canonicalForm->getFormBuilderConfig();
    $builderDates = $findDates($service->applyToBuilderData($canonicalBuilder, (int)$secondarySiteId));
    $canonicalDates = $findDates($canonicalBuilder);
    $applied = $service->applyToForm($canonicalForm, (int)$secondarySiteId, true);

    expect(array_keys($builderDates))->toBe(['dob', 'innerDob']);

    foreach (['dob', 'innerDob'] as $handle) {
        expect($dayLabels($builderDates[$handle], 'dropdowns'))->toBe(['Jour'])
            ->and($dayLabels($builderDates[$handle], 'inputs'))->toBe($dayLabels($canonicalDates[$handle], 'inputs'))
            ->and($dayLabels($canonicalDates[$handle], 'dropdowns'))->toBe(['Day']);
    }

    expect($applied->getFieldByHandle('dob')->getFieldByHandle('day')->label)->toBe('Jour')
        ->and($applied->getFieldByHandle('details')->getFieldByHandle('innerDob')->getFieldByHandle('day')->label)->toBe('Jour')
        ->and($canonicalForm->getFieldByHandle('dob')->getFieldByHandle('day')->label)->toBe('Day');
});
