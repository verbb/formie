<?php

use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use League\OAuth2\Client\Token\AccessToken;
use verbb\auth\models\Token;
use verbb\formie\base\Automation;
use verbb\formie\base\Integration;
use verbb\formie\base\Payment;
use verbb\formie\errors\IntegrationException;
use verbb\formie\errors\IntegrationStepException;
use verbb\formie\integrations\crm\ActiveCampaign;
use verbb\formie\integrations\emailmarketing\Brevo;
use verbb\formie\integrations\emailmarketing\Mailchimp;
use verbb\formie\integrations\miscellaneous\Recruitee;
use verbb\formie\models\IntegrationConfig;

class ProxyBrevoFixture extends Brevo
{
    public $transport;
    protected function createDeliveryHttpHandler(): callable { return $this->transport; }
}

class ProxyMailchimpFixture extends Mailchimp
{
    public $transport;
    protected function createDeliveryHttpHandler(): callable { return $this->transport; }
}

class ProxyRecruiteeFixture extends Recruitee
{
    public $transport;
    protected function createDeliveryHttpHandler(): callable { return $this->transport; }
}

class ProxyActiveCampaignFixture extends ActiveCampaign
{
    public $transport;
    protected function createDeliveryHttpHandler(): callable { return $this->transport; }
}

class ProxyOAuthProviderFixture extends \verbb\auth\providers\Generic
{
    public function refreshToken(Token $token, bool $force = false): ?Token { return $token; }
    public function getBaseApiUrl(?Token $token): ?string { return ProxyOAuthFixture::$apiUrl; }
    public function getApiRequestQueryParams(?Token $token): array { return []; }
}

class ProxyOAuthFixture extends Integration
{
    public static string $apiUrl = '';
    public static string $tokenUrl = '';
    public $transport;
    public static function displayName(): string { return 'Proxy OAuth fixture'; }
    public static function supportsOAuthConnection(): bool { return true; }
    public static function getOAuthProviderClass(): string { return ProxyOAuthProviderFixture::class; }
    public function getToken(): ?Token {
        $token = new Token();
        $token->setToken(new AccessToken(['access_token' => 'test-token', 'expires' => time() + 3600]));
        return $token;
    }
    public function getOAuthProviderConfig(): array {
        return ['clientId' => 'id', 'clientSecret' => 'secret', 'urlAuthorize' => self::$tokenUrl, 'urlAccessToken' => self::$tokenUrl, 'urlResourceOwnerDetails' => self::$tokenUrl];
    }
    public function fetchConfig(): IntegrationConfig { return new IntegrationConfig(); }
    protected function createDeliveryHttpHandler(): callable { return $this->transport; }
}

function proxyTransport(array &$history, Response ...$responses): callable
{
    $stack = HandlerStack::create(new MockHandler($responses ?: [new Response(200, [], '{"email":"owner@example.com"}')]));
    $stack->push(Middleware::history($history));

    return $stack;
}

beforeEach(function () {
    $this->previousHttpsProxy = getenv('HTTPS_PROXY');
    $this->previousHttpProxy = Craft::$app->getConfig()->getGeneral()->httpProxy;
    putenv('HTTPS_PROXY=http://proxy.invalid:3128');
    Craft::$app->getConfig()->getGeneral()->httpProxy = null;
});

afterEach(function () {
    putenv($this->previousHttpsProxy === false ? 'HTTPS_PROXY' : 'HTTPS_PROXY=' . $this->previousHttpsProxy);
    Craft::$app->getConfig()->getGeneral()->httpProxy = $this->previousHttpProxy;
});

it('connects to Brevo through the proxy set in the environment', function () {
    $history = [];
    $brevo = new ProxyBrevoFixture(['name' => 'Brevo', 'handle' => 'brevo', 'apiKey' => 'test-key']);
    $brevo->transport = proxyTransport($history);

    expect($brevo->fetchConnection())->toBeTrue()
        ->and($history)->toHaveCount(1)
        ->and((string)$history[0]['request']->getUri())->toBe('https://api.brevo.com/v3/account')
        ->and($history[0]['options']['proxy']['https'] ?? null)->toBe('http://proxy.invalid:3128')
        ->and($history[0]['options']['curl'][CURLOPT_RESOLVE] ?? null)->toBeNull()
        ->and($history[0]['options']['allow_redirects'])->toBeFalse()
        ->and($history[0]['options']['verify'])->toBeTrue();
});

it('uses Craft’s httpProxy setting for providers and still refuses redirects', function () {
    Craft::$app->getConfig()->getGeneral()->httpProxy = 'http://craft-proxy.invalid:3128';
    $history = [];
    $brevo = new ProxyBrevoFixture(['apiKey' => 'test-key']);
    $brevo->transport = proxyTransport($history, new Response(302, ['Location' => 'http://127.0.0.1/']));

    expect(fn() => $brevo->request('GET', 'account'))->toThrow(\GuzzleHttp\Exception\RequestException::class, 'Integration redirects are not permitted.')
        ->and($history)->toHaveCount(1)
        ->and($history[0]['options']['proxy'])->toBe('http://craft-proxy.invalid:3128');
});

it('uses the proxy for additional clients on a fixed provider host', function () {
    $history = [];
    $brevo = new ProxyBrevoFixture(['apiKey' => 'test-key']);
    $brevo->transport = proxyTransport($history);
    $brevo->requestWithProviderClient(Craft::createGuzzleClient(['base_uri' => 'https://api.hsforms.com/']), 'GET', 'forms');

    expect($history[0]['options']['proxy']['https'] ?? null)->toBe('http://proxy.invalid:3128');
});

it('uses the proxy for hosts built from a provider’s account region or subdomain', function (string $class, array $settings, string $host) {
    $history = [];
    $integration = new $class($settings);
    $integration->transport = proxyTransport($history);
    $integration->request('GET', 'test');

    expect($history[0]['request']->getUri()->getHost())->toBe($host)
        ->and($history[0]['options']['proxy']['https'] ?? null)->toBe('http://proxy.invalid:3128');
})->with([
    'Mailchimp' => [ProxyMailchimpFixture::class, ['apiKey' => 'test-us21'], 'us21.api.mailchimp.com'],
    'Recruitee' => [ProxyRecruiteeFixture::class, ['subdomain' => 'example'], 'example.recruitee.com'],
]);

it('keeps direct pinned connections for hosts entered in the settings', function () {
    $history = [];
    $integration = new ProxyActiveCampaignFixture(['apiUrl' => 'https://example.com', 'apiKey' => 'test-key']);
    $integration->transport = proxyTransport($history);
    $integration->request('GET', 'users/me');

    expect($history[0]['options']['proxy'])->toBe('')
        ->and($history[0]['options']['curl'][CURLOPT_RESOLVE][0])->toStartWith('example.com:443:');

    $private = new ProxyActiveCampaignFixture(['apiUrl' => 'https://127.0.0.1', 'apiKey' => 'test-key']);
    $private->transport = proxyTransport($history);

    expect(fn() => $private->request('GET', 'users/me'))->toThrow(IntegrationException::class)
        ->and($history)->toHaveCount(1);
});

it('sends OAuth requests and token refreshes through the proxy together', function (string $apiUrl, string $tokenUrl, bool $proxied) {
    ProxyOAuthFixture::$apiUrl = $apiUrl;
    ProxyOAuthFixture::$tokenUrl = $tokenUrl;
    $history = [];
    $integration = new ProxyOAuthFixture(['name' => 'OAuth', 'handle' => 'proxyOAuth']);
    $integration->transport = proxyTransport($history, new Response(200, [], '{}'), new Response(200, [], '{"access_token":"new-token"}'));
    $integration->request('GET', 'contacts');
    $integration->getClient()->request('POST', $tokenUrl);

    expect($history)->toHaveCount(2);

    foreach ($history as $sent) {
        expect($sent['options']['proxy']['https'] ?? null)->toBe($proxied ? 'http://proxy.invalid:3128' : null)
            ->and(isset($sent['options']['curl'][CURLOPT_RESOLVE]))->toBe(!$proxied);
    }

    expect(fn() => $integration->getClient()->request('GET', 'https://8.8.8.8/'))->toThrow(IntegrationStepException::class)
        ->and($history)->toHaveCount(2);
})->with([
    'both fixed' => ['https://slack.com/api/', 'https://slack.com/api/oauth.access', true],
    'Trello with OAuth 2' => ['https://api.trello.com/1/', 'https://auth.atlassian.com/oauth/token', true],
    // A provider can tie a token to the address it was issued to, so one connection never mixes the two.
    'API host from the settings' => ['https://example.com/api/', 'https://oauth2.googleapis.com/token', false],
]);

it('only treats exact HTTPS provider hosts as fixed', function (string $url, bool $expected) {
    $method = new ReflectionMethod(Integration::class, 'isFixedProviderUrl');
    expect($method->invoke(new Brevo(), $url))->toBe($expected);
})->with([
    ['https://api.brevo.com/v3/account', true],
    ['https://API.BREVO.COM:443/v3/account', true],
    ['https://api.smartsheet.com/2.0/', true],
    ['https://api.smartsheet.eu/2.0/', true],
    ['https://api.smartsheet.au/2.0/', true],
    ['http://api.brevo.com/v3/account', false],
    ['https://api.brevo.com:8443/v3/account', false],
    ['https://user@api.brevo.com/v3/account', false],
    ['https://api.brevo.com@127.0.0.1/v3/account', false],
    ['https://api.brevo.com.example.com/v3/account', false],
    ['https://127.0.0.1/.api.mailchimp.com/3.0/', false],
    ['https://127.0.0.1#.recruitee.com/api/', false],
    ['https://recruitee.com.example.com/api/', false],
]);

it('lists every API host that is written into a built-in integration', function () {
    $missing = [];
    $count = 0;
    $method = new ReflectionMethod(Integration::class, 'isFixedProviderUrl');

    foreach (glob(dirname(__DIR__, 2) . '/src/integrations/*/*.php') as $file) {
        $class = 'verbb\\formie\\integrations\\' . basename(dirname($file)) . '\\' . basename($file, '.php');

        // Payments have their own clients, which already follow the site's proxy, and automations only send to webhooks.
        if (is_subclass_of($class, Payment::class) || is_subclass_of($class, Automation::class)) {
            continue;
        }

        preg_match_all('~(?:\'base_uri\' => |return |\$url = )[\'"](https://[a-z0-9.-]+/[^\'"]*)[\'"]~', file_get_contents($file), $matches);

        foreach ($matches[1] as $url) {
            $count++;

            if (!$method->invoke(new Brevo(), $url)) {
                $missing[] = basename($file, '.php') . ': ' . $url;
            }
        }
    }

    expect($count)->toBeGreaterThan(40)->and($missing)->toBe([]);
});
