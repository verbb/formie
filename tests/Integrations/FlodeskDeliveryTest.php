<?php

use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use verbb\formie\errors\IntegrationException;
use verbb\formie\Formie;
use verbb\formie\helpers\References;
use verbb\formie\integrations\emailmarketing\Flodesk;

class FlodeskDeliveryFixture extends Flodesk
{
    public mixed $transport;

    protected function createDeliveryHttpHandler(): callable
    {
        return $this->transport;
    }
}

function flodeskDeliveryFixture(array &$history, array $responses, array $config = []): FlodeskDeliveryFixture
{
    // Keep the real client, auth and origin guards, replacing only network I/O.
    $transport = HandlerStack::create(new MockHandler($responses));
    $transport->push(Middleware::history($history));
    $integration = new FlodeskDeliveryFixture(array_merge([
        'name' => 'Flodesk',
        'handle' => 'flodesk' . uniqid(),
        'apiKey' => 'fd-synthetic-key',
        'listId' => 'segment-2',
    ], $config));
    $integration->transport = $transport;

    return $integration;
}

function flodeskJson(array $body): Response
{
    return new Response(200, ['Content-Type' => 'application/json'], json_encode($body, JSON_THROW_ON_ERROR));
}

function flodeskRequests(array $history): array
{
    return array_map(fn($entry) => $entry['request']->getMethod() . ' ' . rawurldecode((string)$entry['request']->getUri()), $history);
}

it('is registered as an email marketing integration', function(): void {
    expect(Formie::$plugin->getIntegrations()->getAllIntegrationTypes()['emailMarketing'])->toContain(Flodesk::class);
});

it('loads every page of segments with the standard and custom subscriber fields', function(): void {
    $history = [];
    $integration = flodeskDeliveryFixture($history, [
        flodeskJson(['meta' => ['page' => 1, 'total_pages' => 1], 'data' => []]),
        flodeskJson(['meta' => ['page' => 1, 'total_pages' => 2], 'data' => [['id' => 'segment-1', 'name' => 'Customers']]]),
        flodeskJson(['meta' => ['page' => 2, 'total_pages' => 2], 'data' => [['id' => 'segment-2', 'name' => 'Newsletter']]]),
        flodeskJson([['key' => 'favorite_color', 'label' => 'Favourite colour']]),
    ]);

    expect($integration->checkConnection(false))->toBeTrue();
    $lists = $integration->refreshConfig()->get('lists');

    expect(flodeskRequests($history))->toBe([
        'GET https://api.flodesk.com/v1/segments?per_page=1',
        'GET https://api.flodesk.com/v1/segments?page=1&per_page=100',
        'GET https://api.flodesk.com/v1/segments?page=2&per_page=100',
        'GET https://api.flodesk.com/v1/custom-fields/all',
    ])
        ->and(array_column($lists, 'name'))->toBe(['Customers', 'Newsletter'])
        ->and(array_column($lists[1]['fields'], 'handle'))->toBe(['email', 'first_name', 'last_name', 'custom:favorite_color'])
        ->and($lists[1]['fields'][0]['required'])->toBeTruthy()
        ->and($history[0]['request']->getHeaderLine('Authorization'))->toBe('Basic ' . base64_encode('fd-synthetic-key:'));
});

it('adds the subscriber to the chosen segment with mapped and custom fields', function(bool $doubleOptIn): void {
    $history = [];
    $integration = flodeskDeliveryFixture($history, [
        flodeskJson(['id' => 'subscriber-1', 'status' => 'active']),
    ], ['useDoubleOptIn' => $doubleOptIn]);

    $form = formie()->form()->emailField('email')->singleLineTextField('firstName')->singleLineTextField('colour')->create();
    $token = fn(string $handle) => ['kind' => 'reference', 'value' => References::field($form->getFieldByHandle($handle)->reference)];
    $integration->fieldMapping = [
        'email' => $token('email'),
        'first_name' => $token('firstName'),
        'last_name' => '',
        'custom:favorite_color' => $token('colour'),
    ];
    $submission = formie()->submission($form)->with(['email' => 'reader@example.test', 'firstName' => 'Rory', 'colour' => 'Teal'])->save();

    expect($integration->sendPayload($submission))->toBeTrue()
        ->and(flodeskRequests($history))->toBe(['POST https://api.flodesk.com/v1/subscribers'])
        ->and(json_decode((string)$history[0]['request']->getBody(), true))->toBe(array_filter([
            'email' => 'reader@example.test',
            'segment_ids' => ['segment-2'],
            'first_name' => 'Rory',
            'custom_fields' => ['favorite_color' => 'Teal'],
            'double_optin' => $doubleOptIn ?: null,
        ], fn($value) => $value !== null));
})->with([
    'single opt-in' => false,
    'double opt-in' => true,
]);

it('fails the delivery when Flodesk returns no subscriber', function(): void {
    $history = [];
    $integration = flodeskDeliveryFixture($history, [flodeskJson(['message' => 'Invalid email'])]);
    $form = formie()->form()->emailField('email')->create();
    $integration->fieldMapping = ['email' => ['kind' => 'reference', 'value' => References::field($form->getFieldByHandle('email')->reference)]];

    $submission = formie()->submission($form)->with(['email' => 'reader@example.test'])->save();

    expect(fn() => $integration->sendPayload($submission))->toThrow(IntegrationException::class, 'Invalid email');
});
