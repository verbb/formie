<?php

declare(strict_types=1);

use craft\db\Query;
use verbb\formie\elements\Form;
use verbb\formie\Formie;
use verbb\formie\models\FormGroup;

it('keeps form site availability when the primary site changes', function(): void {
    if (!Craft::$app->getIsMultiSite()) {
        $this->markTestSkipped('Multi-site contract.');
    }

    $sitesService = Craft::$app->getSites();
    $originalPrimary = $sitesService->getPrimarySite();
    $siteIds = array_map('intval', $sitesService->getAllSiteIds());
    $otherIds = array_values(array_diff($siteIds, [(int)$originalPrimary->id]));
    [$newPrimaryId, $regionalId] = $otherIds;

    $setPrimary = static function(int $siteId) use ($sitesService): void {
        $site = $sitesService->getSiteById($siteId);
        $site->primary = true;

        expect($sitesService->saveSite($site))->toBeTrue();
        expect((int)$sitesService->getPrimarySite()->id)->toBe($siteId);
    };

    $siteRows = static fn(int $formId): array => (new Query())
        ->select(['id', 'siteId', 'title', 'enabled'])
        ->from('{{%elements_sites}}')
        ->where(['elementId' => $formId])
        ->orderBy(['siteId' => SORT_ASC])
        ->all();

    $searchRows = static fn(int $formId): array => (new Query())
        ->select(['siteId', 'attribute', 'keywords'])
        ->from('{{%searchindex}}')
        ->where(['elementId' => $formId])
        ->orderBy(['siteId' => SORT_ASC, 'attribute' => SORT_ASC])
        ->all();

    $transaction = Craft::$app->getDb()->beginTransaction();

    try {
        $group = new FormGroup([
            'name' => 'Regional only',
            'handle' => 'regionalOnly' . bin2hex(random_bytes(5)),
            'settings' => ['sitePolicy' => ['enabledSiteIds' => [$regionalId], 'propagation' => 'allEnabled']],
        ]);
        expect(Formie::$plugin->getFormGroups()->saveGroup($group))->toBeTrue();

        $regional = formie()->form([
            'title' => 'Regional form',
            'groupId' => $group->id,
            'siteId' => $regionalId,
            'sourceSiteId' => $regionalId,
        ])->singleLineTextField('message')->create();
        $everywhere = formie()->form(['title' => 'Everywhere form'])->singleLineTextField('message')->create();

        $expected = [
            $regional->id => $siteRows($regional->id),
            $everywhere->id => $siteRows($everywhere->id),
        ];
        $expectedSearch = [
            $regional->id => $searchRows($regional->id),
            $everywhere->id => $searchRows($everywhere->id),
        ];

        expect(array_column($expected[$regional->id], 'siteId'))->toEqual([$regionalId]);
        expect(array_map('intval', array_column($expected[$everywhere->id], 'siteId')))->toBe($siteIds);

        $setPrimary($newPrimaryId);

        foreach ($expected as $formId => $rows) {
            expect($siteRows($formId))->toEqual($rows);
            expect($searchRows($formId))->toEqual($expectedSearch[$formId]);
        }

        expect(Form::find()->id($regional->id)->siteId($regionalId)->status(null)->one()?->title)->toBe('Regional form');

        foreach ($siteIds as $siteId) {
            expect(Form::find()->id($everywhere->id)->siteId($siteId)->status(null)->one()?->title)->toBe('Everywhere form');
        }

        $setPrimary((int)$originalPrimary->id);

        foreach ($expected as $formId => $rows) {
            expect($siteRows($formId))->toEqual($rows);
        }
    } finally {
        try {
            // The rollback restores the database, but the project config held in memory
            // also needs the original primary site so later tests see the fixture's sites.
            if ((int)$sitesService->getPrimarySite()->id !== (int)$originalPrimary->id) {
                $site = $sitesService->getSiteById((int)$originalPrimary->id);
                $site->primary = true;
                $sitesService->saveSite($site);
            }
        } finally {
            $transaction->rollBack();
            $sitesService->refreshSites();
            Formie::$plugin->getForms()->invalidateFormCaches();
        }
    }
});
