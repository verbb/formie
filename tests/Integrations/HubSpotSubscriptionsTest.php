<?php

use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use craft\web\Request;
use verbb\formie\errors\IntegrationException;
use verbb\formie\helpers\References;
use verbb\formie\integrations\crm\HubSpot;
use verbb\formie\models\IntegrationSettingsContext;

class HubSpotSubscriptionsFixture extends HubSpot
{
    public mixed $transport;

    protected function createDeliveryHttpHandler(): callable
    {
        return $this->transport;
    }
}

function hubSpotSubscriptionsFixture(array &$history, array $responses, array $config = []): HubSpotSubscriptionsFixture
{
    // Keep the real client, auth and origin guards, replacing only network I/O.
    $transport = HandlerStack::create(new MockHandler($responses));
    $transport->push(Middleware::history($history));
    $integration = new HubSpotSubscriptionsFixture(array_merge([
        'name' => 'HubSpot',
        'handle' => 'hubSpot' . uniqid(),
        'accessToken' => 'hubspot-synthetic-token',
        'mapToContact' => true,
    ], $config));
    $integration->transport = $transport;

    return $integration;
}

function hubSpotSubscriptionsJson(array $body, int $status = 200): Response
{
    return new Response($status, ['Content-Type' => 'application/json'], json_encode($body, JSON_THROW_ON_ERROR));
}

function hubSpotSubscriptionsRequests(array $history): array
{
    return array_map(fn($entry) => $entry['request']->getMethod() . ' ' . rawurldecode((string)$entry['request']->getUri()), $history);
}

function hubSpotSubscriptionsSubmission(HubSpotSubscriptionsFixture $integration): mixed
{
    $form = formie()->form()->emailField('email')->singleLineTextField('firstName')->create();
    $token = fn(string $handle) => ['kind' => 'reference', 'value' => References::field($form->getFieldByHandle($handle)->reference)];
    $integration->contactFieldMapping = ['email' => $token('email'), 'firstname' => $token('firstName')];

    return formie()->submission($form)->with(['email' => 'reader+news@example.test', 'firstName' => 'Rory'])->save();
}

it('only loads subscription types when the form subscribes contacts', function(bool $subscribe): void {
    $history = [];
    $responses = [hubSpotSubscriptionsJson(['results' => [['name' => 'firstname', 'label' => 'First Name', 'type' => 'string', 'fieldType' => 'text']]])];

    if ($subscribe) {
        $responses[] = hubSpotSubscriptionsJson(['status' => 'COMPLETE', 'results' => [
            ['id' => '1001', 'name' => 'Newsletter', 'isActive' => true, 'isInternal' => false, 'businessUnitId' => 0],
            ['id' => '1002', 'name' => 'One to One', 'isActive' => true, 'isInternal' => true, 'businessUnitId' => 0],
            ['id' => '1003', 'name' => 'Old Offers', 'isActive' => false, 'isInternal' => false, 'businessUnitId' => 0],
            ['id' => '1004', 'name' => 'Events', 'isActive' => true, 'isInternal' => false, 'businessUnitId' => 0],
        ]]);
    }

    $integration = hubSpotSubscriptionsFixture($history, $responses, ['mapToSubscriptions' => $subscribe]);
    $integration->cache = ['connection' => 'success'];
    $integration->settingsContext = new IntegrationSettingsContext(['dataKey' => 'contact']);

    // HubSpot reads the builder's refresh request, so the refresh runs as one.
    $request = Craft::$app->getRequest();
    Craft::$app->set('request', new Request());

    try {
        $config = $integration->refreshConfig();
    } finally {
        Craft::$app->set('request', $request);
    }

    expect(hubSpotSubscriptionsRequests($history))->toBe(array_slice([
        'GET https://api.hubapi.com/crm/v3/properties/contacts',
        'GET https://api.hubapi.com/communication-preferences/2026-09/definitions',
    ], 0, $subscribe ? 2 : 1))
        ->and($config->get('subscriptions'))->toBe($subscribe ? [['id' => '1001', 'name' => 'Newsletter'], ['id' => '1004', 'name' => 'Events']] : []);
})->with([
    'subscribing' => true,
    'not subscribing' => false,
]);

it('subscribes the contact to each selected type with the legal basis', function(): void {
    $history = [];
    $integration = hubSpotSubscriptionsFixture($history, [
        hubSpotSubscriptionsJson(['vid' => 501, 'isNew' => true]),
        hubSpotSubscriptionsJson(['status' => 'SUBSCRIBED', 'subscriptionId' => 1001]),
        hubSpotSubscriptionsJson(['status' => 'SUBSCRIBED', 'subscriptionId' => 1004]),
    ], [
        'mapToSubscriptions' => true,
        'subscriptionIds' => ['1001', '1004', '1001', 'x'],
        'legalBasis' => 'CONSENT_WITH_NOTICE',
        'legalBasisExplanation' => ' Ticked “Send me the newsletter” ',
    ]);

    expect($integration->sendPayload(hubSpotSubscriptionsSubmission($integration)))->toBeTrue()
        ->and(hubSpotSubscriptionsRequests($history))->toBe([
            'POST https://api.hubapi.com/contacts/v1/contact/createOrUpdate/email/reader+news@example.test',
            'POST https://api.hubapi.com/communication-preferences/2026-09/statuses/reader+news@example.test',
            'POST https://api.hubapi.com/communication-preferences/2026-09/statuses/reader+news@example.test',
        ])
        ->and((string)$history[1]['request']->getUri())->toEndWith('/statuses/reader%2Bnews%40example.test')
        ->and(json_decode((string)$history[1]['request']->getBody(), true))->toBe([
            'channel' => 'EMAIL',
            'statusState' => 'SUBSCRIBED',
            'subscriptionId' => 1001,
            'legalBasis' => 'CONSENT_WITH_NOTICE',
            'legalBasisExplanation' => 'Ticked “Send me the newsletter”',
        ])
        ->and(json_decode((string)$history[2]['request']->getBody(), true)['subscriptionId'])->toBe(1004);
});

it('leaves out the legal basis when none is chosen', function(): void {
    $history = [];
    $integration = hubSpotSubscriptionsFixture($history, [
        hubSpotSubscriptionsJson(['vid' => 501]),
        hubSpotSubscriptionsJson(['status' => 'SUBSCRIBED']),
    ], ['mapToSubscriptions' => true, 'subscriptionIds' => ['1001'], 'legalBasis' => '', 'legalBasisExplanation' => 'Ignored without a basis']);

    expect($integration->sendPayload(hubSpotSubscriptionsSubmission($integration)))->toBeTrue()
        ->and(json_decode((string)$history[1]['request']->getBody(), true))->toBe([
            'channel' => 'EMAIL',
            'statusState' => 'SUBSCRIBED',
            'subscriptionId' => 1001,
        ]);
});

it('sends only the contact when subscriptions are off', function(): void {
    $history = [];
    $integration = hubSpotSubscriptionsFixture($history, [hubSpotSubscriptionsJson(['vid' => 501])], ['subscriptionIds' => ['1001']]);

    expect($integration->sendPayload(hubSpotSubscriptionsSubmission($integration)))->toBeTrue()
        ->and(hubSpotSubscriptionsRequests($history))->toHaveCount(1);
});

it('fails the delivery when HubSpot refuses the subscription', function(): void {
    $history = [];
    $integration = hubSpotSubscriptionsFixture($history, [
        hubSpotSubscriptionsJson(['vid' => 501]),
        hubSpotSubscriptionsJson(['status' => 'error', 'message' => 'Cannot subscribe a contact who has opted out of all email.', 'category' => 'VALIDATION_ERROR'], 400),
    ], ['mapToSubscriptions' => true, 'subscriptionIds' => ['1001']]);

    expect(fn() => $integration->sendPayload(hubSpotSubscriptionsSubmission($integration)))->toThrow(IntegrationException::class, 'opted out of all email');
});
