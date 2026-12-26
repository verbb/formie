<?php

use craft\db\Query;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use verbb\formie\enums\IntegrationStatus;
use verbb\formie\errors\IntegrationException;
use verbb\formie\Formie;
use verbb\formie\integrations\helpdesk\Zendesk;

class ZendeskOAuthFixture extends Zendesk
{
    public static string $testClientId = 'synthetic-id';
    public static array $requests = [];
    public static HandlerStack $handler;

    protected function createDeliveryHttpHandler(): callable { return self::$handler; }
    public function getFieldMappingValues($submission, $mapping, $settings = []) { return ['subject' => 'Help', 'description' => 'Please help.', 'requester_email' => 'requester@example.test']; }

    public function expireTokenForTest(): void
    {
        (new ReflectionProperty(Zendesk::class, '_tokenExpires'))->setValue($this, time() - 1);
        Craft::$app->getCache()->delete((new ReflectionMethod(Zendesk::class, '_getTokenCacheKey'))->invoke($this));
    }
}

function zendeskOAuthResponses(array $responses): void
{
    // Tokens are cached by credentials, so a new client ID keeps one test's token out of the next.
    ZendeskOAuthFixture::$testClientId = uniqid('synthetic-id-');
    ZendeskOAuthFixture::$requests = [];
    ZendeskOAuthFixture::$handler = HandlerStack::create(new MockHandler($responses));
    ZendeskOAuthFixture::$handler->push(Middleware::history(ZendeskOAuthFixture::$requests));
}

function zendeskOAuthFixture(array $config = []): ZendeskOAuthFixture
{
    return new ZendeskOAuthFixture($config + [
        'name' => 'Zendesk', 'handle' => 'zendeskOAuth', 'enabled' => true, 'domain' => 'https://8.8.8.8/',
        'clientId' => ZendeskOAuthFixture::$testClientId, 'clientSecret' => 'synthetic-secret', 'mapToTicket' => true, 'ticketFieldMapping' => [],
    ]);
}

function zendeskToken(string $token): Response
{
    return new Response(200, [], json_encode(['access_token' => $token, 'token_type' => 'bearer', 'scope' => 'read write', 'expires_in' => 1800]));
}

// Every request as its method, path and Authorization header.
function zendeskSent(): array
{
    return array_map(fn($entry) => trim($entry['request']->getMethod() . ' ' . $entry['request']->getUri()->getPath() . ' ' . $entry['request']->getHeaderLine('Authorization')), ZendeskOAuthFixture::$requests);
}

it('requests a token with client credentials and reuses it until it expires', function(): void {
    zendeskOAuthResponses([zendeskToken('one'), new Response(200, [], '{}'), new Response(200, [], '{}'), zendeskToken('two'), new Response(200, [], '{}')]);

    zendeskOAuthFixture()->request('GET', 'users/me.json');
    $integration = zendeskOAuthFixture();
    $integration->request('GET', 'users/me.json');
    $integration->expireTokenForTest();
    $integration->request('GET', 'users/me.json');

    expect(zendeskSent())->toBe([
        'POST /oauth/tokens', 'GET /api/v2/users/me.json Bearer one', 'GET /api/v2/users/me.json Bearer one',
        'POST /oauth/tokens', 'GET /api/v2/users/me.json Bearer two',
    ]);

    $token = ZendeskOAuthFixture::$requests[0];
    expect(json_decode((string)$token['request']->getBody(), true))->toBe([
        'grant_type' => 'client_credentials', 'client_id' => ZendeskOAuthFixture::$testClientId, 'client_secret' => 'synthetic-secret',
        'scope' => 'read write', 'expires_in' => 1800,
    ])->and($token['options']['allow_redirects'])->toBeFalse()->and($token['options']['proxy'])->toBe('');
});

it('asks for a new token when the credentials change or the connection is checked', function(): void {
    zendeskOAuthResponses([zendeskToken('one'), new Response(200, [], '{}'), zendeskToken('two'), new Response(200, [], '{}'), zendeskToken('three'), new Response(200, [], '{}')]);

    zendeskOAuthFixture()->request('GET', 'users/me.json');
    zendeskOAuthFixture(['clientSecret' => 'new-secret'])->request('GET', 'users/me.json');
    expect(zendeskOAuthFixture()->fetchConnection())->toBeTrue()
        ->and(zendeskSent()[5])->toBe('GET /api/v2/users/me.json Bearer three');
});

it('retries a failed ticket without recording the token request', function(array $responses, array $expected): void {
    zendeskOAuthResponses($responses);
    $form = formie()->form()->singleLineTextField('name')->create();
    $submission = formie()->submission($form)->save();
    $runner = Formie::$plugin->getIntegrationRunner();

    expect($runner->runIntegration(zendeskOAuthFixture(), $submission, 'zendesk-retry', 'queued')->status)->toBe(IntegrationStatus::Failed)
        ->and($runner->runIntegration(zendeskOAuthFixture(), $submission, 'zendesk-retry', 'queued')->status)->toBe(IntegrationStatus::Succeeded)
        ->and(zendeskSent())->toBe($expected);

    $rows = (new Query())->from(Formie::$plugin->getDeliveryAttempts()::TABLE)->where(['submissionId' => $submission->id])->all();
    $steps = array_values(array_unique(array_filter(array_column($rows, 'step'), fn($step) => str_starts_with((string)$step, 'POST:'))));
    expect($steps)->toBe(['POST:' . hash('sha256', 'tickets.json') . ':1'])
        ->and(json_encode($rows))->not->toContain('synthetic-secret')->not->toContain('token-one');
})->with([
    'server error keeps the token' => [
        fn() => [zendeskToken('token-one'), new Response(503), new Response(201, [], '{"ticket":{"id":5}}')],
        ['POST /oauth/tokens', 'POST /api/v2/tickets.json Bearer token-one', 'POST /api/v2/tickets.json Bearer token-one'],
    ],
    'revoked token is replaced' => [
        fn() => [zendeskToken('token-one'), new Response(401, [], '{"error":"invalid_token"}'), zendeskToken('token-two'), new Response(201, [], '{"ticket":{"id":5}}')],
        ['POST /oauth/tokens', 'POST /api/v2/tickets.json Bearer token-one', 'POST /oauth/tokens', 'POST /api/v2/tickets.json Bearer token-two'],
    ],
    'refused credentials' => [
        fn() => [new Response(401, [], '{"error":"invalid_client"}'), zendeskToken('token-one'), new Response(201, [], '{"ticket":{"id":5}}')],
        ['POST /oauth/tokens', 'POST /oauth/tokens', 'POST /api/v2/tickets.json Bearer token-one'],
    ],
]);

it('fails the connection when no token is returned', function(): void {
    zendeskOAuthResponses([new Response(200, [], '{}')]);

    expect(fn() => zendeskOAuthFixture()->fetchConnection())->toThrow(IntegrationException::class, 'return an access token')
        ->and(zendeskSent())->toBe(['POST /oauth/tokens']);
});

it('keeps using the API token for integrations saved without an authentication setting', function(): void {
    zendeskOAuthResponses([new Response(200, [], '{}')]);
    $integration = zendeskOAuthFixture(['clientId' => null, 'clientSecret' => null, 'username' => 'agent@example.test', 'apiKey' => 'synthetic-key']);

    expect($integration->getAuthType())->toBe(Zendesk::AUTH_API_TOKEN)
        ->and($integration->validate(['domain', 'authType', 'clientId', 'clientSecret', 'username', 'apiKey']))->toBeTrue()
        ->and($integration->fetchConnection())->toBeTrue()
        ->and(zendeskSent())->toBe(['GET /api/v2/users/me.json Basic ' . base64_encode('agent@example.test/token:synthetic-key')]);
});

it('requires the settings for the chosen authentication', function(array $config, array $errors): void {
    $integration = new Zendesk($config + ['name' => 'Zendesk', 'handle' => 'zendesk', 'domain' => 'https://example.zendesk.com']);
    $integration->validate(['domain', 'authType', 'clientId', 'clientSecret', 'username', 'apiKey']);

    expect(array_keys($integration->getErrors()))->toEqualCanonicalizing($errors);
})->with([
    'new integration' => [[], ['clientId', 'clientSecret']],
    'API token' => [['authType' => 'apiToken'], ['username', 'apiKey']],
    'switched to OAuth' => [['authType' => 'oauth', 'username' => 'agent@example.test', 'apiKey' => 'key'], ['clientId', 'clientSecret']],
    'unknown' => [['authType' => 'other', 'clientId' => 'id', 'clientSecret' => 'secret'], ['authType']],
]);

it('stores the OAuth settings and marks the secret as sensitive', function(): void {
    $settings = zendeskOAuthFixture(['authType' => 'oauth'])->getSettings();

    expect($settings)->toMatchArray(['authType' => 'oauth', 'clientId' => ZendeskOAuthFixture::$testClientId, 'clientSecret' => 'synthetic-secret'])
        ->and(\verbb\formie\helpers\IntegrationSecrets::sensitiveAttributes(new Zendesk()))->toContain('clientSecret', 'apiKey');
});
