<?php

use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use verbb\formie\integrations\crm\ActiveCampaign;

class ActiveCampaignSubscribeStatusFixture extends ActiveCampaign
{
    public static HandlerStack $handler;

    protected function createDeliveryHttpHandler(): callable
    {
        return self::$handler;
    }

    public function getFieldMappingValues($submission, $mapping, $settings = [])
    {
        return $settings === 'contact' ? $mapping : [];
    }
}

it('sends the mapped Subscribe Status to the list and keeps it out of the contact’s custom fields', function(array $mapping, int $status): void {
    $requests = [];
    ActiveCampaignSubscribeStatusFixture::$handler = HandlerStack::create(new MockHandler([
        new Response(200, [], '{"contact":{"id":"123"}}'),
        new Response(200, [], '{"contactList":{"id":"456"}}'),
    ]));
    ActiveCampaignSubscribeStatusFixture::$handler->push(Middleware::history($requests));

    $form = formie()->form()->singleLineTextField('name')->create();
    $submission = formie()->submission($form)->save();
    $integration = new ActiveCampaignSubscribeStatusFixture([
        'name' => 'ActiveCampaign', 'handle' => 'activeCampaignStatus', 'enabled' => true,
        'apiUrl' => 'https://8.8.8.8', 'apiKey' => 'synthetic-key', 'mapToContact' => true,
        'contactFieldMapping' => ['email' => 'contact@example.test', 'listId' => '7', '42' => 'Blue'] + $mapping,
    ]);

    expect($integration->sendPayload($submission))->toBeTrue()
        ->and($requests)->toHaveCount(2);

    $contact = json_decode((string)$requests[0]['request']->getBody(), true);
    $list = json_decode((string)$requests[1]['request']->getBody(), true);

    expect($contact['contact']['fieldValues'])->toBe([['field' => 42, 'value' => 'Blue']])
        ->and($list['contactList']['status'])->toBe($status);
})->with([
    'Unsubscribe' => [['subscribed' => 2], 2],
    'Subscribe' => [['subscribed' => 1], 1],
    'not mapped' => [[], 1],
]);
