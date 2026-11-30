<?php

declare(strict_types=1);

use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Response;
use League\OAuth2\Client\Token\AccessToken;
use Psr\Http\Message\RequestInterface;
use verbb\auth\models\Token;
use verbb\formie\Formie;
use verbb\formie\enums\IntegrationStatus;
use verbb\formie\integrations\crm\Salesforce;

class SalesforceDuplicateLeadTaskFixture extends Salesforce
{
    public mixed $transport;
    public array $leadValues = [];

    public function getToken(): ?Token
    {
        $token = new Token();
        $token->setToken(new AccessToken(['access_token' => 'synthetic-salesforce-token', 'expires' => time() + 3600]));
        $token->values = ['instance_url' => 'https://8.8.8.8'];

        return $token;
    }

    public function validate($attributeNames = null, $clearErrors = true): bool
    {
        return true;
    }

    public function getFieldMappingValues($submission, $fieldMapping, $fieldSettings = null)
    {
        return $fieldSettings === 'lead' ? $this->leadValues : [];
    }

    protected function createDeliveryHttpHandler(): callable
    {
        return $this->transport;
    }
}

it('creates a readable Salesforce Task for a duplicate lead', function(array $leadValues, string $description): void {
    $history = [];
    // Route by path so each object always gets the same answer: the Lead is a duplicate and the Task is created.
    $transport = HandlerStack::create(function(RequestInterface $request): mixed {
        $path = $request->getUri()->getPath();
        $response = match (true) {
            str_ends_with($path, '/sobjects/Lead') => new Response(400, ['Content-Type' => 'application/json'], json_encode([[
                'message' => 'Use one of these records?', 'errorCode' => 'DUPLICATES_DETECTED',
                'duplicateResult' => ['matchResults' => [['matchRecords' => [['record' => ['Id' => '00QDUPLICATE']]]]]],
            ]], JSON_THROW_ON_ERROR)),
            str_ends_with($path, '/sobjects/Task') => new Response(201, ['Content-Type' => 'application/json'], '{"id":"00TTASK","success":true,"errors":[]}'),
            default => new Response(404, [], 'Unexpected ' . $path),
        };

        return Create::promiseFor($response);
    });
    $transport->push(Middleware::history($history));
    $integration = new SalesforceDuplicateLeadTaskFixture([
        'name' => 'Salesforce', 'handle' => 'salesforceDuplicateLeadTask', 'enabled' => true,
        'mapToLead' => true, 'duplicateLeadTask' => true, 'duplicateLeadTaskSubject' => 'Duplicate lead',
    ]);
    $integration->transport = $transport;
    $integration->leadValues = $leadValues;
    $form = formie()->form()->singleLineTextField('name')->create();
    $submission = formie()->submission($form)->save();

    // Craft throws PHP errors in devMode, so a warning while building the Task fails the delivery there.
    set_error_handler(static function(int $level, string $message, string $file, int $line): bool {
        if (!(error_reporting() & $level) || ($level & (E_DEPRECATED | E_USER_DEPRECATED))) {
            return false;
        }

        throw new ErrorException($message, 0, $level, $file, $line);
    });

    try {
        $result = Formie::$plugin->getIntegrationRunner()->runIntegration($integration, $submission, 'salesforce-duplicate-lead-task', 'queued');
    } finally {
        restore_error_handler();
    }

    $paths = array_map(fn($entry) => $entry['request']->getMethod() . ' ' . $entry['request']->getUri()->getPath(), $history);

    expect($result->status)->toBe(IntegrationStatus::Succeeded)
        ->and($paths)->toBe(['POST /services/data/v49.0/sobjects/Lead', 'POST /services/data/v49.0/sobjects/Task'])
        ->and(json_decode((string)$history[1]['request']->getBody(), true))->toBe([
            'Subject' => 'Duplicate lead',
            'WhoId' => '00QDUPLICATE',
            'Description' => $description,
        ]);
})->with([
    'owner mapped to an email' => [
        ['LastName' => 'Example', 'Email' => 'lead@example.test', 'OwnerId' => 'owner@example.test'],
        "LastName: Example\nEmail: lead@example.test\nOwner: owner@example.test\nIsUnreadByOwner: 1\n",
    ],
    'owner mapped to an ID' => [
        ['LastName' => 'Example', 'Email' => 'lead@example.test', 'OwnerId' => '005OWNER'],
        "LastName: Example\nEmail: lead@example.test\nOwnerId: 005OWNER\nIsUnreadByOwner: 1\n",
    ],
    'other array value' => [
        ['LastName' => 'Example', 'Interests__c' => ['One', 'Two']],
        "LastName: Example\nInterests__c: [\"One\",\"Two\"]\nIsUnreadByOwner: 1\n",
    ],
]);
