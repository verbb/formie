<?php

use verbb\formie\Formie;
use verbb\formie\integrations\addressproviders\Mapbox;
use verbb\formie\models\BrowserModule;
use verbb\formie\models\BrowserModuleContext;

it('is registered as an address provider', function(): void {
    expect(Formie::$plugin->getIntegrations()->getAllIntegrationTypes()['addressProvider'])->toContain(Mapbox::class);
});

it('omits the Mapbox browser module without a public access token', function(array $config): void {
    $provider = new Mapbox($config);

    expect($provider->hasValidSettings())->toBeFalse()
        ->and($provider->getBrowserModule(new BrowserModuleContext()))->toBeNull();
})->with([
    'unset token' => [[]],
    'empty token' => [['accessToken' => '']],
    'secret token' => [['accessToken' => 'sk.synthetic-secret']],
    'temporary token' => [['accessToken' => 'tk.synthetic-temporary']],
]);

it('refuses to save a token that is not public', function(string $token, bool $valid): void {
    $provider = new Mapbox(['name' => 'Mapbox', 'handle' => 'mapbox', 'accessToken' => $token]);
    $provider->validate(['accessToken']);

    expect($provider->hasErrors('accessToken'))->toBe(!$valid);
})->with([
    'public' => ['pk.synthetic-public', true],
    'secret' => ['sk.synthetic-secret', false],
    'empty' => ['', false],
]);

it('passes the token, countries and language to the browser module on every surface', function(): void {
    $provider = new Mapbox([
        'accessToken' => ' pk.synthetic-public ',
        'countries' => 'AU, nz,,usa x1',
        'language' => 'FR',
    ]);

    $module = $provider->getBrowserModule(new BrowserModuleContext());

    expect($module)->toBeInstanceOf(BrowserModule::class)
        ->and($module->moduleId)->toBe('formie:mapbox')
        ->and($module->config)->toBe([
            'accessToken' => 'pk.synthetic-public',
            'country' => 'au,nz',
            'language' => 'fr',
        ])
        ->and($module->surfaces)->toBe([
            BrowserModule::SURFACE_SERVER_RENDERED,
            BrowserModule::SURFACE_CLIENT_RENDERED,
            BrowserModule::SURFACE_CP_EDIT,
        ]);
});

it('leaves out countries and language that are not set', function(): void {
    $module = (new Mapbox(['accessToken' => 'pk.synthetic-public']))->getBrowserModule(new BrowserModuleContext());

    expect($module->config)->toBe(['accessToken' => 'pk.synthetic-public']);
});
