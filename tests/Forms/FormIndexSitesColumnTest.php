<?php

declare(strict_types=1);

use verbb\formie\Formie;
use verbb\formie\elements\Form;
use verbb\formie\models\FormGroup;
use verbb\formie\models\FormSitePolicy;

beforeEach(function(): void {
    if (!Craft::$app->getIsMultiSite()) {
        test()->markTestSkipped('Requires the multisite runtime; covered by the default suite.');
    }
});

function sitesColumnGroup(array $siteIds): FormGroup
{
    $group = new FormGroup([
        'name' => 'Sites Column Group',
        'handle' => 'sitesColumn' . uniqid(),
        'settings' => [
            'sitePolicy' => [
                'enabledSiteIds' => $siteIds,
                'propagation' => FormSitePolicy::PROPAGATION_ALL_ENABLED,
            ],
        ],
    ]);

    expect(Formie::$plugin->getFormGroups()->saveGroup($group))->toBeTrue();

    return $group;
}

it('offers a Sites column on the forms index without adding it to existing indexes', function(): void {
    expect(Form::tableAttributes())->toHaveKey('sites')
        ->and(Form::tableAttributes()['sites']['label'])->toBe('Sites')
        ->and(Form::defaultTableAttributes('*'))->not->toContain('sites');
});

it('shows the sites a form is available on', function(): void {
    $sites = Craft::$app->getSites();
    $siteIds = $sites->getAllSiteIds();

    expect(count($siteIds))->toBeGreaterThan(1);

    $form = formie()->form()->create();

    expect($form->getAttributeHtml('sites'))->toBe('All sites');

    $restricted = array_slice($siteIds, 0, 2);
    $form->groupId = sitesColumnGroup($restricted)->id;

    $names = array_map(fn(int $siteId) => $sites->getSiteById($siteId, true)->getName(), $restricted);

    expect(strip_tags($form->getAttributeHtml('sites')))->toBe(implode(', ', $names));
});

it('encodes site names in the Sites column', function(): void {
    $sites = Craft::$app->getSites();
    $site = $sites->getSiteById((int)$sites->getAllSiteIds()[1], true);
    $name = $site->getName(false);

    $form = formie()->form()->create();
    $form->groupId = sitesColumnGroup([$site->id])->id;

    try {
        $site->setName('<b>Bold</b> & Co');

        expect($form->getAttributeHtml('sites'))->toBe('&lt;b&gt;Bold&lt;/b&gt; &amp; Co');
    } finally {
        $site->setName($name);
    }
});
