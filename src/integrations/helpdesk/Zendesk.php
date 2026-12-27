<?php
namespace verbb\formie\integrations\helpdesk;

use verbb\formie\attributes\FormIntegrationSetting;
use verbb\formie\attributes\Sensitive;
use verbb\formie\base\FormInterface;
use verbb\formie\base\HelpDesk;
use verbb\formie\base\Integration;
use verbb\formie\elements\Submission;
use verbb\formie\errors\IntegrationException;
use verbb\formie\helpers\SchemaHelper;
use verbb\formie\models\IntegrationConfig;
use verbb\formie\models\IntegrationField;
use verbb\formie\models\IntegrationResult;

use Craft;
use craft\helpers\App;
use craft\helpers\ArrayHelper;
use craft\helpers\Json;

use Throwable;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;

class Zendesk extends HelpDesk
{
    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return 'Zendesk';
    }


    // Constants
    // =========================================================================

    public const AUTH_API_TOKEN = 'apiToken';
    public const AUTH_OAUTH = 'oauth';

    private const TOKEN_LIFETIME = 1800;


    // Properties
    // =========================================================================

    public ?string $domain = null;
    public ?string $authType = null;
    public ?string $clientId = null;
    public ?string $username = null;

    #[Sensitive]
    public ?string $clientSecret = null;

    #[Sensitive]
    public ?string $apiKey = null;

    #[FormIntegrationSetting]
    public bool $mapToTicket = false;

    #[FormIntegrationSetting]
    public ?array $ticketFieldMapping = null;

    private ?int $_tokenExpires = null;


    // Public Methods
    // =========================================================================

    public function getDescription(): string
    {
        return Craft::t('formie', 'Send your form content to Zendesk.');
    }

    public function fetchConfig(): IntegrationConfig
    {
        $settings = [];

        try {
            if ($this->mapToTicket && $this->settingsContext->dataKey === 'ticket') {
                $ticketFields = [
                new IntegrationField([
                    'handle' => 'subject',
                    'name' => Craft::t('formie', 'Subject'),
                    'required' => true,
                ]),
                new IntegrationField([
                    'handle' => 'description',
                    'name' => Craft::t('formie', 'Description'),
                    'required' => true,
                ]),
                new IntegrationField([
                    'handle' => 'priority',
                    'name' => Craft::t('formie', 'Priority'),
                    'options' => [
                        'label' => Craft::t('formie', 'Priority'),
                        'options' => [
                            ['label' => Craft::t('formie', 'Low'), 'value' => 'low'],
                            ['label' => Craft::t('formie', 'Normal'), 'value' => 'normal'],
                            ['label' => Craft::t('formie', 'High'), 'value' => 'high'],
                            ['label' => Craft::t('formie', 'Urgent'), 'value' => 'urgent'],
                        ],
                    ],
                ]),
                new IntegrationField([
                    'handle' => 'tags',
                    'name' => Craft::t('formie', 'Tags'),
                ]),
                new IntegrationField([
                    'handle' => 'requester_name',
                    'name' => Craft::t('formie', 'Requester Name'),
                ]),
                new IntegrationField([
                    'handle' => 'requester_email',
                    'name' => Craft::t('formie', 'Requester Email'),
                ]),
                ];

                $settings['ticket'] = $ticketFields;
            }
        } catch (Throwable $e) {
            Integration::apiError($this, $e);
        }

        return new IntegrationConfig($settings);
    }

    public function getAuthType(): string
    {
        if (in_array($this->authType, [self::AUTH_API_TOKEN, self::AUTH_OAUTH], true)) {
            return $this->authType;
        }

        // Integrations saved before the setting was added only have an API token.
        return $this->apiKey ? self::AUTH_API_TOKEN : self::AUTH_OAUTH;
    }

    public function getClient()
    {
        // A long-running queue worker can keep the client for longer than its token lasts.
        if ($this->_tokenExpires !== null && $this->_tokenExpires <= time()) {
            $this->_client = null;
            $this->_tokenExpires = null;
        }

        return parent::getClient();
    }

    public function request(string $method, string $uri, array $options = []): mixed
    {
        try {
            return parent::request($method, $uri, $options);
        } catch (RequestException $e) {
            // Zendesk can revoke a token early, so make sure the next attempt gets a new one.
            if ($e->getResponse()?->getStatusCode() === 401) {
                $this->_forgetAccessToken();
            }

            throw $e;
        }
    }

    public function shouldTrigger(Submission $submission, array $context = []): bool
    {
        $shouldTrigger = parent::shouldTrigger($submission, $context);

        // Warn here rather than when sending, as sending is given the API key.
        if ($shouldTrigger && $this->mapToTicket) {
            $this->_deprecateApiToken();
        }

        return $shouldTrigger;
    }

    public function fetchConnection(): bool
    {
        // Always check the saved credentials, not a token fetched earlier.
        $this->_forgetAccessToken();
        $this->_deprecateApiToken();

        try {
            $response = $this->request('GET', 'users/me.json');
        } catch (Throwable $e) {
            Integration::apiError($this, $e);

            return false;
        }

        return true;
    }


    // Protected Methods
    // =========================================================================

    protected function executePayload(Submission $submission): IntegrationResult
    {
        $this->beginPayloadDelivery($submission);

        try {
            if ($this->mapToTicket) {
                $ticketValues = $this->getFieldMappingValues($submission, $this->ticketFieldMapping, 'ticket');

                $subject = ArrayHelper::remove($ticketValues, 'subject') ?? 'New Form Submission';
                $description = ArrayHelper::remove($ticketValues, 'description') ?? '';
                $priority = ArrayHelper::remove($ticketValues, 'priority') ?? null;
                $tags = ArrayHelper::remove($ticketValues, 'tags') ?? [];
                $requesterName = ArrayHelper::remove($ticketValues, 'requester_name') ?? 'Anonymous';
                $requesterEmail = ArrayHelper::remove($ticketValues, 'requester_email') ?? 'anonymous@example.com';

                // A mapped optional field can be blank rather than null, but Zendesk requires a requester name.
                if (trim((string)$requesterName) === '') {
                    $requesterName = 'Anonymous';
                }

                $tags = is_array($tags) ? $tags : array_filter(array_map('trim', explode(',', $tags)));

                $ticketPayload = [
                    'ticket' => [
                        'subject' => $subject,
                        'comment' => [
                            'body' => $description,
                        ],
                        'priority' => $priority,
                        'tags' => $tags,
                        'requester' => [
                            'name' => $requesterName,
                            'email' => $requesterEmail,
                        ],
                    ],
                ];

                $response = $this->deliverPayload($submission, 'tickets.json', $ticketPayload);

                if ($response === false) {
                    return $this->resultForPayload(true);
                }

                $ticketId = $response['ticket']['id'] ?? '';

                if (!$ticketId) {
                    Integration::error($this, Craft::t('formie', 'Missing return “ticketId” {response}. Sent payload {payload}', [
                        'response' => Json::encode($response),
                        'payload' => Json::encode($ticketPayload),
                    ]), true);

                    return $this->resultForPayload(false);
                }
            }
        } catch (Throwable $e) {
            Integration::apiError($this, $e);

            return $this->resultForPayload(false);
        }

        return $this->resultForPayload(true);
    }

    protected function defineRules(): array
    {
        $rules = parent::defineRules();

        $rules[] = [['domain'], 'required'];
        $rules[] = [['authType'], 'in', 'range' => [self::AUTH_API_TOKEN, self::AUTH_OAUTH]];

        $rules[] = [
            ['clientId', 'clientSecret'], 'required', 'when' => function($model) {
                return $model->getAuthType() === self::AUTH_OAUTH;
            },
        ];

        $rules[] = [
            ['username', 'apiKey'], 'required', 'when' => function($model) {
                return $model->getAuthType() === self::AUTH_API_TOKEN;
            },
        ];

        $ticket = $this->getConfigValue('ticket');

        // Validate the following when saving form settings
        $rules[] = [
            ['ticketFieldMapping'], 'validateFieldMapping', 'params' => $ticket, 'when' => function($model) {
                return $model->enabled && $model->mapToTicket;
            }, 'on' => [Integration::SCENARIO_FORM], 'skipOnEmpty' => false,
        ];

        return $rules;
    }

    protected function defineClient(): Client
    {
        $url = $this->_getUrl();

        if ($this->getAuthType() === self::AUTH_OAUTH) {
            return Craft::createGuzzleClient([
                'base_uri' => "$url/api/v2/",
                'headers' => ['Authorization' => 'Bearer ' . $this->_getAccessToken()],
            ]);
        }

        $username = App::parseEnv($this->username);
        $apiKey = App::parseEnv($this->apiKey);

        return Craft::createGuzzleClient([
            'base_uri' => "$url/api/v2/",
            'auth' => ["{$username}/token", $apiKey],
        ]);
    }

    protected function defineFormSettingsSchema(FormInterface $form): array
    {
        $schema = parent::defineFormSettingsSchema($form);
        $schema[] = SchemaHelper::lightswitchField([
            'name' => 'mapToTicket',
            'label' => Craft::t('formie', 'Map to {name}', ['name' => 'Ticket']),
            'instructions' => Craft::t('formie', 'Whether to map form data to {name} {label}.', ['name' => $this->displayName(), 'label' => 'Tickets']),
        ]);
        $schema[] = $this->createFieldMappingField([
            'name' => 'ticketFieldMapping',
            'if' => 'mapToTicket',
            'dataLabel' => 'Ticket',
            'dataKey' => 'ticket',
        ]);

        return $schema;
    }


    // Private Methods
    // =========================================================================

    private function _deprecateApiToken(): void
    {
        if ($this->getAuthType() !== self::AUTH_API_TOKEN) {
            return;
        }

        // Craft saves the arguments of every call leading here, so don't call this from anything given the API key or the ticket's values.
        // Passing the file keeps it to one warning for each integration, wherever it's called from.
        Craft::$app->getDeprecator()->log(self::class . '::apiToken:' . $this->handle, "The `{$this->handle}` integration uses a Zendesk API token, which will stop working on April 30, 2027. Change its **Authentication** setting to **OAuth**.", __FILE__);
    }

    private function _getUrl(): string
    {
        return rtrim((string)App::parseEnv($this->domain), '/');
    }

    private function _getTokenCacheKey(): string
    {
        // Changing any of the credentials needs a new token.
        return 'formie:zendesk:' . hash('sha256', Json::encode([
            $this->_getUrl(),
            App::parseEnv($this->clientId),
            App::parseEnv($this->clientSecret),
        ]));
    }

    private function _getAccessToken(): string
    {
        $cached = Craft::$app->getCache()->get($this->_getTokenCacheKey());

        if (is_array($cached) && $cached['expires'] > time()) {
            $this->_tokenExpires = $cached['expires'];

            return $cached['token'];
        }

        $url = $this->_getUrl() . '/oauth/tokens';

        // Older OAuth clients issue tokens that never expire, unless they're given a lifetime.
        $payload = [
            'grant_type' => 'client_credentials',
            'client_id' => App::parseEnv($this->clientId),
            'client_secret' => App::parseEnv($this->clientSecret),
            'scope' => 'read write',
            'expires_in' => self::TOKEN_LIFETIME,
        ];

        try {
            // Sent outside of `request()`, which records writes and skips the ones that already succeeded on a retry.
            // The client is still limited to public addresses.
            $response = $this->createPublicEndpointClient($url)->request('POST', $url, ['json' => $payload]);
        } catch (Throwable $e) {
            $this->_deliveryState->error = $this->resultForException($e);

            throw $e;
        }

        $data = Json::decodeIfJson((string)$response->getBody());
        $token = $data['access_token'] ?? null;

        if (!is_string($token) || $token === '') {
            throw new IntegrationException('Zendesk didn’t return an access token.');
        }

        // Stop using the token a minute early, so it can't expire during a request.
        $duration = max(1, (int)($data['expires_in'] ?? self::TOKEN_LIFETIME) - 60);
        $this->_tokenExpires = time() + $duration;

        Craft::$app->getCache()->set($this->_getTokenCacheKey(), [
            'token' => $token,
            'expires' => $this->_tokenExpires,
        ], $duration);

        return $token;
    }

    private function _forgetAccessToken(): void
    {
        if ($this->getAuthType() !== self::AUTH_OAUTH) {
            return;
        }

        Craft::$app->getCache()->delete($this->_getTokenCacheKey());

        // Leave a client that was set by other code, as it has no token of ours.
        if ($this->_tokenExpires !== null) {
            $this->_client = null;
            $this->_tokenExpires = null;
        }
    }
}
