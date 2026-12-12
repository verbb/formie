<?php

declare(strict_types=1);

use verbb\formie\base\Integration;
use verbb\formie\events\SendIntegrationPayloadEvent;
use verbb\formie\helpers\References;
use verbb\formie\integrations\crm\CiviCrm;

use GuzzleHttp\HandlerStack;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Response;

use yii\base\Event;

use Psr\Http\Message\RequestInterface;

class CiviCrmRequestFixture extends CiviCrm
{
    public mixed $transport;

    protected function createDeliveryHttpHandler(): callable
    {
        return $this->transport;
    }
}

// Reads a request as CiviCRM 5.69 to 6.21 does, which take API4 parameters from the `params` query or form value only.
function civiCrmReadParams(RequestInterface $request): array
{
    parse_str($request->getUri()->getQuery(), $values);

    if (str_starts_with($request->getHeaderLine('Content-Type'), 'application/x-www-form-urlencoded')) {
        parse_str((string)$request->getBody(), $body);
        $values = $body + $values;
    }

    return isset($values['params']) ? json_decode($values['params'], true, 512, JSON_THROW_ON_ERROR) : [];
}

it('creates a contact with values CiviCRM can read', function(): void {
    $received = [];
    $integration = new CiviCrmRequestFixture([
        'name' => 'CiviCRM',
        'handle' => 'civiCrm' . uniqid(),
        'apiKey' => 'civi-synthetic-key',
        'siteKey' => 'civi-synthetic-site-key',
        'apiDomain' => 'https://example.org',
        'mapToContact' => true,
    ]);
    $integration->transport = HandlerStack::create(function(RequestInterface $request) use (&$received) {
        $params = civiCrmReadParams($request);
        $received[] = [$request->getMethod() . ' ' . $request->getUri()->getPath(), $params];

        return Create::promiseFor(empty($params['values'])
            ? new Response(500, ['Content-Type' => 'application/json'], '{"error_code":"mandatory_missing","error_message":"Mandatory values missing from Api4 Contact::create"}')
            : new Response(200, ['Content-Type' => 'application/json'], '{"values":[{"id":42}]}'));
    });

    $form = formie()->form()->emailField('email')->singleLineTextField('firstName')->singleLineTextField('phone')->create();
    $token = fn(string $handle) => ['kind' => 'reference', 'value' => References::field($form->getFieldByHandle($handle)->reference)];
    $integration->contactFieldMapping = ['email_primary' => $token('email'), 'phone_primary' => $token('phone'), 'first_name' => $token('firstName')];
    $submission = formie()->submission($form)->with(['email' => 'reader@example.test', 'firstName' => 'Zoë & Co'])->save();

    // Event handlers still get the values as an array, and what they change is what's sent.
    $handler = function(SendIntegrationPayloadEvent $event): void {
        $event->payload['values']['source'] = 'Event';
    };
    Event::on(CiviCrmRequestFixture::class, Integration::EVENT_BEFORE_SEND_PAYLOAD, $handler);

    try {
        $sent = $integration->sendPayload($submission);
    } finally {
        Event::off(CiviCrmRequestFixture::class, Integration::EVENT_BEFORE_SEND_PAYLOAD, $handler);
    }

    expect($received)->toBe([['POST /civicrm/ajax/api4/Contact/create', [
        // A blank phone isn't sent, as CiviCRM refuses it after creating the contact.
        'values' => ['first_name' => 'Zoë & Co', 'email_primary.email' => 'reader@example.test', 'source' => 'Event'],
    ]]])
        ->and($sent)->toBeTrue();
});
