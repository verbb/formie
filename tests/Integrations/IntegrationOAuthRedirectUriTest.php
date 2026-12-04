<?php

declare(strict_types=1);

use craft\elements\User;
use craft\helpers\Cp;
use verbb\formie\base\Integration;
use verbb\formie\Formie;
use verbb\formie\integrations\emailmarketing\Mailchimp;
use Tests\Support\WebRequestTestHelper;

it('uses a Craft action URL for the default OAuth redirect URI', function (): void {
    $settings = Formie::$plugin->getSettings();
    $previous = $settings->redirectUri;

    $settings->redirectUri = null;

    try {
        $integration = new Mailchimp(['name' => 'Mailchimp', 'handle' => 'mailchimp']);

        expect($integration->getRedirectUri())
            ->toContain('actions/' . Integration::OAUTH_CALLBACK_ACTION);
    } finally {
        $settings->redirectUri = $previous;
    }
});

it('uses the plugin OAuth redirect URI override when configured', function (): void {
    $settings = Formie::$plugin->getSettings();
    $previous = $settings->redirectUri;

    $settings->redirectUri = 'https://oauth.example.test/formie/callback';

    try {
        $integration = new Mailchimp(['name' => 'Mailchimp', 'handle' => 'mailchimp']);

        expect($integration->getRedirectUri())->toBe('https://oauth.example.test/formie/callback');
    } finally {
        $settings->redirectUri = $previous;
    }
});

it('leaves the control panel site out of the default OAuth redirect URI', function (): void {
    if (!Craft::$app->getIsMultiSite()) {
        $this->markTestSkipped('Craft only adds the site parameter on multi-site installs.');
    }

    $settings = Formie::$plugin->getSettings();
    $previous = $settings->redirectUri;
    $requestedSite = new ReflectionProperty(Cp::class, '_requestedSite');
    $settings->redirectUri = null;

    try {
        $uris = [];

        foreach ([null, 'translationOne'] as $siteHandle) {
            $uris[] = WebRequestTestHelper::withWebRequestContext(function ($request) use ($requestedSite): string {
                Craft::$app->getUser()->setIdentity(User::find()->admin()->one());
                $request->setIsCpRequest(true);
                // Craft caches the selected site for the whole process.
                $requestedSite->setValue(null, null);

                return (new Mailchimp(['name' => 'Mailchimp', 'handle' => 'mailchimp']))->getRedirectUri();
            }, ['queryParams' => array_filter(['site' => $siteHandle])]);
        }

        $requestedSite->setValue(null, null);

        // Azure refuses redirect URIs with query parameters for apps that sign in personal Microsoft
        // accounts, and the URI has to be the same whichever site the control panel is showing.
        expect($uris[0])->toContain('actions/' . Integration::OAUTH_CALLBACK_ACTION)
            ->not->toContain('site=')
            ->and($uris[1])->toBe($uris[0]);
    } finally {
        $settings->redirectUri = $previous;
    }
});
