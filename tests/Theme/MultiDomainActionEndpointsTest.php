<?php

declare(strict_types=1);

use craft\helpers\Json;
use Tests\Support\WebRequestTestHelper;
use verbb\formie\elements\Form;
use verbb\formie\fields\Address;
use verbb\formie\Formie;
use verbb\formie\helpers\UrlHelper;

/**
 * Runs a guest site request on `$host` for a current site at `$siteUrl`, with `@web` set to `$web`.
 */
function withMultiDomainRequest(callable $callback, string $siteUrl, string $web, string $host): void
{
    WebRequestTestHelper::withWebRequestContext(function($request) use ($callback, $siteUrl, $web): void {
        $site = Craft::$app->getSites()->getCurrentSite();
        $originalBaseUrl = $site->getBaseUrl(false);
        $originalWeb = Craft::getAlias('@web', false);
        $site->setBaseUrl($siteUrl);
        Craft::setAlias('@web', $web);

        try {
            expect($request->getIsSiteRequest())->toBeTrue();
            $callback();
        } finally {
            $site->setBaseUrl($originalBaseUrl);
            Craft::setAlias('@web', $originalWeb ?: null);
        }
    }, ['serverName' => $host, 'hostInfo' => "https://{$host}", 'requestUri' => '/contact']);
}

function multiDomainFormEndpoints(Form $form): array
{
    $payload = Formie::$plugin->getServerRenderPayloadBuilder()->buildServerRenderPayload($form, ['renderCss' => false, 'renderJs' => false]);
    $document = new DOMDocument();
    @$document->loadHTML('<?xml encoding="utf-8" ?>' . $payload['html']);
    $element = $document->getElementsByTagName('form')->item(0);

    $endpoints = [
        'submit' => $element->getAttribute('data-formie-submit-endpoint'),
        'refresh-tokens' => $element->getAttribute('data-formie-refresh-tokens-endpoint'),
        'clear-submission' => $element->getAttribute('data-formie-clear-submission-endpoint'),
        'upload' => UrlHelper::frontEndActionUrl('formie/file-upload/upload'),
    ];

    // The Phone and Address modules fetch the visitor's country and the chosen country's states from these.
    foreach (Json::decode($element->getAttribute('data-formie-modules') ?: '{}')['entries'] ?? [] as $module) {
        foreach (['countryFromIpAction', 'subdivisionsAction'] as $key) {
            if (isset($module['config'][$key])) {
                $endpoints["{$module['moduleId']} {$key}"] = $module['config'][$key];
            }
        }
    }

    expect(array_keys($endpoints))->toContain('formie:phone-country countryFromIpAction', 'formie:address-country countryFromIpAction', 'formie:address-state subdivisionsAction');

    return $endpoints;
}

function createMultiDomainForm(): Form
{
    $rows = (new Address())->getSubFields();

    foreach ($rows as &$row) {
        foreach ($row['fields'] as &$subField) {
            if (($subField['handle'] ?? null) === 'state') {
                $subField['inputMode'] = 'dropdownWhenAvailable';
            }
        }
    }

    unset($row, $subField);

    return formie()->form(['title' => 'Multi-domain endpoints'])
        ->singleLineTextField('name')
        ->phoneField('phone', ['countryEnabled' => true, 'countryPreselectFromIp' => true])
        ->addressField('address', ['countryPreselectFromIp' => true, 'rows' => $rows])
        ->create();
}

// A multi-site install that sets `@web` to its primary site URL rendered forms on other domains with endpoints on the
// primary domain, so browsers blocked refresh-tokens, submits and the country lookups as cross-origin requests.
it('puts form endpoints on the domain the page was requested on when @web is another domain', function(string $web): void {
    $form = createMultiDomainForm();

    try {
        withMultiDomainRequest(function() use ($form): void {
            foreach (multiDomainFormEndpoints($form) as $name => $url) {
                expect($url)->toStartWith('https://penelope.example.test/', "{$name} endpoint {$url}")
                    ->and($url)->toContain('formie');
            }
        }, 'https://penelope.example.test/nl/', $web, 'penelope.example.test');
    } finally {
        Craft::$app->getElements()->deleteElement($form, true);
    }
})->with([
    '@web on https' => ['https://www.example.test'],
    // Craft gives action URLs the request's scheme, so these are https URLs on `@web`'s host.
    '@web on http' => ['http://www.example.test/'],
]);

it('leaves form endpoints on @web when the page was not requested on the site domain', function(string $siteUrl, string $web, string $host, bool $headless, string $expectedOrigin): void {
    $form = createMultiDomainForm();

    try {
        withMultiDomainRequest(function() use ($form, $expectedOrigin, $headless): void {
            $general = Craft::$app->getConfig()->getGeneral();
            $originalHeadless = $general->headlessMode;
            $general->headlessMode = $headless;

            try {
                foreach (multiDomainFormEndpoints($form) as $name => $url) {
                    expect($url)->toStartWith($expectedOrigin, "{$name} endpoint {$url}");
                }
            } finally {
                $general->headlessMode = $originalHeadless;
            }
        }, $siteUrl, $web, $host);
    } finally {
        Craft::$app->getElements()->deleteElement($form, true);
    }
})->with([
    // A decoupled front end: Craft answers on its own host, and the site URL is a domain Craft doesn't serve.
    'request on the Craft host' => ['https://www.example.test/', 'https://cms.example.test', 'cms.example.test', false, 'https://cms.example.test/'],
    // Headless sites' base URLs are the front end, so they keep #3157's site action URLs.
    'headless mode' => ['https://penelope.example.test/', 'https://www.example.test', 'penelope.example.test', true, 'https://www.example.test/'],
    // `@web` in a subfolder means index.php isn't at the site domain's root.
    '@web in a subfolder' => ['https://penelope.example.test/', 'https://www.example.test/craft', 'penelope.example.test', false, 'https://www.example.test/craft/'],
    'same domain' => ['https://www.example.test/nl/', 'https://www.example.test', 'www.example.test', false, 'https://www.example.test/'],
]);
