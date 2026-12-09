<?php

declare(strict_types=1);

use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Tests\Support\WebRequestTestHelper;
use verbb\formie\elements\Submission;
use verbb\formie\integrations\captchas\Recaptcha;
use yii\log\Logger;

function recaptchaWithGoogleReply(array $reply, string $type = Recaptcha::RECAPTCHA_TYPE_V3): Recaptcha
{
    $recaptcha = new class extends Recaptcha {
        public array $googleReply = [];

        protected function createValidationClient(): ClientInterface
        {
            $handler = new MockHandler([new Response(200, [], json_encode($this->googleReply))]);

            return new Client(['handler' => HandlerStack::create($handler)]);
        }
    };

    $recaptcha->handle = 'recaptcha';
    $recaptcha->type = $type;
    $recaptcha->siteKey = 'test-site-key';
    $recaptcha->secretKey = 'test-secret-key';
    $recaptcha->projectId = 'test-project';
    $recaptcha->enterpriseType = Recaptcha::ENTERPRISE_MODE_SCORE;
    $recaptcha->minScore = 0.5;
    $recaptcha->googleReply = $reply;

    return $recaptcha;
}

function validateRecaptchaToken(Recaptcha $recaptcha, string $token): bool
{
    // Verification sends the visitor's IP address, which only a web request has.
    return WebRequestTestHelper::withWebRequestContext(function() use ($recaptcha, $token): bool {
        $submission = new Submission();
        $submission->setCaptchaData('g-recaptcha-response', ['value' => $token]);

        return $recaptcha->validateSubmission($submission);
    }, ['method' => 'POST']);
}

function recaptchaLogLevelsFor(string $token): array
{
    $levels = [];

    foreach (Craft::getLogger()->messages as $message) {
        if (is_string($message[0]) && str_starts_with($message[0], $token . ':')) {
            $levels[] = Logger::getLevelName($message[1]);
        }
    }

    return $levels;
}

beforeEach(function(): void {
    $this->recaptchaLogger = Craft::getLogger();
    $this->recaptchaLogFlushInterval = $this->recaptchaLogger->flushInterval;
    $this->recaptchaLogger->flushInterval = 0;
});

afterEach(function(): void {
    try {
        $this->recaptchaLogger->flush();
    } finally {
        $this->recaptchaLogger->flushInterval = $this->recaptchaLogFlushInterval;
    }
});

it('logs failed verifications at a level that matches the cause', function(array $errorCodes, string $level): void {
    $reply = ['success' => false];

    if ($errorCodes) {
        $reply['error-codes'] = $errorCodes;
    }

    $token = 'recaptcha-log-level-' . uniqid();
    $recaptcha = recaptchaWithGoogleReply($reply);

    expect(validateRecaptchaToken($recaptcha, $token))->toBeFalse()
        ->and($recaptcha->spamReason)->toBe(json_encode($reply))
        ->and(recaptchaLogLevelsFor($token))->toBe([$level]);
})->with([
    'invalid response' => [['invalid-input-response'], 'warning'],
    'missing response' => [['missing-input-response'], 'warning'],
    'expired or reused response' => [['timeout-or-duplicate'], 'warning'],
    'invalid secret' => [['invalid-input-secret'], 'error'],
    'missing secret' => [['missing-input-secret'], 'error'],
    'invalid response and secret' => [['invalid-input-response', 'invalid-input-secret'], 'error'],
    'bad request' => [['bad-request'], 'error'],
    'no error codes' => [[], 'error'],
]);

it('includes Enterprise risk analysis reasons in the spam reason', function(): void {
    $recaptcha = recaptchaWithGoogleReply([
        'tokenProperties' => ['valid' => true],
        'riskAnalysis' => ['score' => 0.1, 'reasons' => ['AUTOMATION', 'UNEXPECTED_ENVIRONMENT']],
    ], Recaptcha::RECAPTCHA_TYPE_ENTERPRISE);

    expect(validateRecaptchaToken($recaptcha, 'enterprise-token'))->toBeFalse()
        ->and($recaptcha->spamReason)->toBe('Score 0.1 is below threshold 0.5. Reasons: AUTOMATION, UNEXPECTED_ENVIRONMENT.');
});
