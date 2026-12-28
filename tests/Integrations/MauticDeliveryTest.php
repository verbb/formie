<?php

use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use verbb\formie\errors\IntegrationException;
use verbb\formie\Formie;
use verbb\formie\helpers\References;
use verbb\formie\integrations\emailmarketing\Mautic;

class MauticDeliveryFixture extends Mautic
{
    public mixed $transport;

    protected function createDeliveryHttpHandler(): callable
    {
        return $this->transport;
    }
}

function mauticDeliveryFixture(array &$history, array $responses, array $config = []): MauticDeliveryFixture
{
    // Keep the real client, auth and origin guards, replacing only network I/O.
    $transport = HandlerStack::create(new MockHandler($responses));
    $transport->push(Middleware::history($history));
    $integration = new MauticDeliveryFixture(array_merge([
        'name' => 'Mautic',
        'handle' => 'mautic' . uniqid(),
        'baseUrl' => 'https://example.org/',
        'username' => 'formie',
        'password' => 'mautic-synthetic-password',
        'listId' => '3',
    ], $config));
    $integration->transport = $transport;

    return $integration;
}

function mauticJson(array $body, int $status = 200): Response
{
    return new Response($status, ['Content-Type' => 'application/json'], json_encode($body, JSON_THROW_ON_ERROR));
}

function mauticRequests(array $history): array
{
    return array_map(fn($entry) => $entry['request']->getMethod() . ' ' . rawurldecode((string)$entry['request']->getUri()), $history);
}

it('is registered as an email marketing integration', function(): void {
    expect(Formie::$plugin->getIntegrations()->getAllIntegrationTypes()['emailMarketing'])->toContain(Mautic::class);
});

it('loads published contact fields and every page of segments', function(): void {
    $history = [];
    $fields = [
        ['alias' => 'firstname', 'label' => 'First Name', 'type' => 'text', 'isRequired' => false, 'isPublished' => true],
        ['alias' => 'email', 'label' => 'Email', 'type' => 'email', 'isRequired' => false, 'isPublished' => true],
        ['alias' => 'interests', 'label' => 'Interests', 'type' => 'multiselect', 'isPublished' => true, 'properties' => ['list' => [['label' => 'News', 'value' => 'news'], ['label' => 'Events', 'value' => 'events']]]],
        ['alias' => 'retired', 'label' => 'Retired', 'type' => 'text', 'isPublished' => false],
        ['alias' => 'budget', 'label' => 'Budget', 'type' => 'number', 'isRequired' => true, 'isPublished' => true],
    ];
    $integration = mauticDeliveryFixture($history, [
        mauticJson(['user' => ['id' => 1, 'username' => 'formie']]),
        mauticJson(['total' => 5, 'fields' => $fields]),
        mauticJson(['total' => 101, 'lists' => array_combine(range(1, 100), array_map(fn($id) => ['id' => $id, 'name' => "Segment {$id}"], range(1, 100)))]),
        mauticJson(['total' => 101, 'lists' => ['101' => ['id' => 101, 'name' => 'Newsletter']]]),
    ]);

    expect($integration->checkConnection(false))->toBeTrue();
    $lists = $integration->refreshConfig()->get('lists');

    expect(mauticRequests($history))->toBe([
        'GET https://example.org/api/users/self',
        'GET https://example.org/api/fields/contact?start=0&limit=100',
        'GET https://example.org/api/segments?start=0&limit=100',
        'GET https://example.org/api/segments?start=100&limit=100',
    ])
        ->and($history[0]['request']->getHeaderLine('Authorization'))->toBe('Basic ' . base64_encode('formie:mautic-synthetic-password'))
        ->and(count($lists))->toBe(101)
        ->and($lists[100]['name'])->toBe('Newsletter')
        ->and(array_column($lists[100]['fields'], 'handle'))->toBe(['email', 'firstname', 'interests', 'budget'])
        ->and((bool)$lists[100]['fields'][0]['required'])->toBeTrue()
        ->and((bool)$lists[100]['fields'][3]['required'])->toBeTrue()
        ->and(array_column($lists[100]['fields'], 'type'))->toBe(['string', 'string', 'array', 'float'])
        ->and($lists[100]['fields'][2]['options']['options'])->toBe([['label' => 'News', 'value' => 'news'], ['label' => 'Events', 'value' => 'events']]);
});

it('creates or updates the contact, then adds it to the segment', function(): void {
    $history = [];
    $integration = mauticDeliveryFixture($history, [
        mauticJson(['contact' => ['id' => 87, 'fields' => []]], 201),
        mauticJson(['success' => 1]),
    ]);

    $form = formie()->form()->emailField('email')->singleLineTextField('firstName')->singleLineTextField('company')->create();
    $token = fn(string $handle) => ['kind' => 'reference', 'value' => References::field($form->getFieldByHandle($handle)->reference)];
    $integration->fieldMapping = [
        'email' => $token('email'),
        'firstname' => $token('firstName'),
        'company' => $token('company'),
    ];
    $submission = formie()->submission($form)->with(['email' => 'reader@example.test', 'firstName' => 'Rory', 'company' => ''])->save();

    expect($integration->sendPayload($submission))->toBeTrue()
        ->and(mauticRequests($history))->toBe([
            'POST https://example.org/api/contacts/new',
            'POST https://example.org/api/segments/3/contact/87/add',
        ])
        ->and(json_decode((string)$history[0]['request']->getBody(), true))->toBe([
            'email' => 'reader@example.test',
            'firstname' => 'Rory',
        ]);
});

it('fails the delivery when Mautic does not add the contact to the segment', function(): void {
    $history = [];
    $integration = mauticDeliveryFixture($history, [
        mauticJson(['contact' => ['id' => 87]], 201),
        mauticJson(['errors' => [['code' => 404, 'message' => 'Segment not found']]]),
    ]);
    $form = formie()->form()->emailField('email')->create();
    $integration->fieldMapping = ['email' => ['kind' => 'reference', 'value' => References::field($form->getFieldByHandle('email')->reference)]];

    $submission = formie()->submission($form)->with(['email' => 'reader@example.test'])->save();

    expect(fn() => $integration->sendPayload($submission))->toThrow(IntegrationException::class, 'Segment not found');
});

it('only accepts an HTTPS site address', function(string $baseUrl, bool $valid): void {
    $integration = new Mautic(['name' => 'Mautic', 'handle' => 'mautic', 'baseUrl' => $baseUrl, 'username' => 'u', 'password' => 'p']);
    $integration->validate(['baseUrl']);

    expect($integration->hasErrors('baseUrl'))->toBe(!$valid);
})->with([
    'site' => ['https://mautic.example.com', true],
    'API address' => ['https://mautic.example.com/api/', true],
    'subfolder' => ['https://example.com/mautic', true],
    'http' => ['http://mautic.example.com', false],
    'no scheme' => ['mautic.example.com', false],
    'credentials' => ['https://user:pass@mautic.example.com', false],
]);
