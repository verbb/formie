<?php
namespace verbb\formie\services;

use verbb\formie\Formie;
use verbb\formie\helpers\SpamProtectionEditor;
use verbb\formie\helpers\SpamProtectionSettings;
use verbb\formie\compatibility\integrations\LegacyIntegrationApiTrait;
use verbb\formie\base\Captcha;
use verbb\formie\base\DispatchableIntegrationInterface;
use verbb\formie\base\FormInterface;
use verbb\formie\base\Integration;
use verbb\formie\base\IntegrationInterface;
use verbb\formie\cache\IntegrationLookupCache;
use verbb\formie\elements\Form;
use verbb\formie\elements\Submission;
use verbb\formie\enums\IntegrationStatus;
use verbb\formie\enums\SubmissionOperation;
use verbb\formie\errors\IntegrationException;
use verbb\formie\events\IntegrationEvent;
use verbb\formie\events\ModifyFormIntegrationEvent;
use verbb\formie\events\ModifyFormIntegrationsEvent;
use verbb\formie\events\RegisterIntegrationsEvent;
use verbb\formie\events\TriggerIntegrationEvent;
use verbb\formie\events\TriggerIntegrationFailureEvent;
use verbb\formie\gql\types\input\CaptchaInputType;
use verbb\formie\helpers\ArrayHelper;
use verbb\formie\helpers\DeliveryAttempt;
use verbb\formie\helpers\IntegrationSecrets;
use verbb\formie\helpers\IntegrationTriggerEvents;
use verbb\formie\helpers\Plugin;
use verbb\formie\helpers\SchemaHelper;
use verbb\formie\helpers\StringHelper;
use verbb\formie\helpers\SystemMessageHelper;
use verbb\formie\helpers\Table;
use verbb\formie\integrations\addressproviders\AddressFinder;
use verbb\formie\integrations\addressproviders\Google;
use verbb\formie\integrations\addressproviders\Loqate;
use verbb\formie\integrations\addressproviders\Mapbox;
use verbb\formie\integrations\addressproviders\PlaceKit;
use verbb\formie\integrations\automations\Ifttt;
use verbb\formie\integrations\automations\Make;
use verbb\formie\integrations\automations\N8n;
use verbb\formie\integrations\automations\WebRequest;
use verbb\formie\integrations\automations\Zapier;
use verbb\formie\integrations\captchas;
use verbb\formie\integrations\captchas\Akismet;
use verbb\formie\integrations\captchas\CaptchaEu;
use verbb\formie\integrations\captchas\CleanTalk;
use verbb\formie\integrations\captchas\FriendlyCaptcha;
use verbb\formie\integrations\captchas\Hcaptcha;
use verbb\formie\integrations\captchas\OopSpam;
use verbb\formie\integrations\captchas\Question;
use verbb\formie\integrations\captchas\Recaptcha;
use verbb\formie\integrations\captchas\Snaptcha;
use verbb\formie\integrations\captchas\Turnstile;
use verbb\formie\integrations\crm\ActiveCampaign as CrmActiveCampaign;
use verbb\formie\integrations\crm\Agile;
use verbb\formie\integrations\crm\Attio;
use verbb\formie\integrations\crm\Avochato;
use verbb\formie\integrations\crm\Capsule;
use verbb\formie\integrations\crm\CiviCrm;
use verbb\formie\integrations\crm\Copper;
use verbb\formie\integrations\crm\Dotdigital;
use verbb\formie\integrations\crm\Flowlu;
use verbb\formie\integrations\crm\Freshsales;
use verbb\formie\integrations\crm\HubSpot;
use verbb\formie\integrations\crm\Infusionsoft;
use verbb\formie\integrations\crm\Insightly;
use verbb\formie\integrations\crm\IterableIntegration as CrmIterableIntegration;
use verbb\formie\integrations\crm\Klaviyo as CrmKlaviyo;
use verbb\formie\integrations\crm\LeadSquared;
use verbb\formie\integrations\crm\Marketo;
use verbb\formie\integrations\crm\Maximizer;
use verbb\formie\integrations\crm\Mercury;
use verbb\formie\integrations\crm\MicrosoftDynamics365;
use verbb\formie\integrations\crm\NoCrm;
use verbb\formie\integrations\crm\OneCrm;
use verbb\formie\integrations\crm\Outseta;
use verbb\formie\integrations\crm\Pardot;
use verbb\formie\integrations\crm\Pipedrive;
use verbb\formie\integrations\crm\Pipeliner;
use verbb\formie\integrations\crm\Procurios;
use verbb\formie\integrations\crm\Salesflare;
use verbb\formie\integrations\crm\Salesforce;
use verbb\formie\integrations\crm\Salesmate;
use verbb\formie\integrations\crm\Scoro;
use verbb\formie\integrations\crm\SharpSpring;
use verbb\formie\integrations\crm\SugarCrm;
use verbb\formie\integrations\crm\SuiteCrm;
use verbb\formie\integrations\crm\VCita;
use verbb\formie\integrations\crm\Xero;
use verbb\formie\integrations\crm\Zoho;
use verbb\formie\integrations\elements\CalendarEvent;
use verbb\formie\integrations\elements\Entry;
use verbb\formie\integrations\elements\EventsEvent;
use verbb\formie\integrations\elements\Product;
use verbb\formie\integrations\elements\User;
use verbb\formie\integrations\emailmarketing\ActiveCampaign;
use verbb\formie\integrations\emailmarketing\Adestra;
use verbb\formie\integrations\emailmarketing\AWeber;
use verbb\formie\integrations\emailmarketing\Beehiiv;
use verbb\formie\integrations\emailmarketing\Benchmark;
use verbb\formie\integrations\emailmarketing\Brevo;
use verbb\formie\integrations\emailmarketing\Campaign;
use verbb\formie\integrations\emailmarketing\CampaignMonitor;
use verbb\formie\integrations\emailmarketing\CleverReach;
use verbb\formie\integrations\emailmarketing\ConstantContact;
use verbb\formie\integrations\emailmarketing\ConvertKit;
use verbb\formie\integrations\emailmarketing\CustomerIo;
use verbb\formie\integrations\emailmarketing\Drip;
use verbb\formie\integrations\emailmarketing\Ecomail;
use verbb\formie\integrations\emailmarketing\EmailOctopus;
use verbb\formie\integrations\emailmarketing\Flodesk;
use verbb\formie\integrations\emailmarketing\GetResponse;
use verbb\formie\integrations\emailmarketing\IContact;
use verbb\formie\integrations\emailmarketing\IterableIntegration;
use verbb\formie\integrations\emailmarketing\Klaviyo;
use verbb\formie\integrations\emailmarketing\Mailchimp;
use verbb\formie\integrations\emailmarketing\Mailcoach;
use verbb\formie\integrations\emailmarketing\MailerLite;
use verbb\formie\integrations\emailmarketing\Mailjet;
use verbb\formie\integrations\emailmarketing\Mautic;
use verbb\formie\integrations\emailmarketing\Moosend;
use verbb\formie\integrations\emailmarketing\Omnisend;
use verbb\formie\integrations\emailmarketing\Ontraport;
use verbb\formie\integrations\emailmarketing\Ortto;
use verbb\formie\integrations\emailmarketing\Sender;
use verbb\formie\integrations\emailmarketing\Vero;
use verbb\formie\integrations\helpdesk\Freshdesk;
use verbb\formie\integrations\helpdesk\Front;
use verbb\formie\integrations\helpdesk\Gorgias;
use verbb\formie\integrations\helpdesk\HelpScout;
use verbb\formie\integrations\helpdesk\Intercom;
use verbb\formie\integrations\helpdesk\LiveChat;
use verbb\formie\integrations\helpdesk\Zendesk;
use verbb\formie\integrations\messaging\Discord;
use verbb\formie\integrations\messaging\Plivo;
use verbb\formie\integrations\messaging\Slack;
use verbb\formie\integrations\messaging\Telegram;
use verbb\formie\integrations\messaging\Twilio;
use verbb\formie\integrations\miscellaneous\ClickUp;
use verbb\formie\integrations\miscellaneous\GoogleSheets;
use verbb\formie\integrations\miscellaneous\Monday;
use verbb\formie\integrations\miscellaneous\Recruitee;
use verbb\formie\integrations\miscellaneous\Smartsheet;
use verbb\formie\integrations\miscellaneous\Trello;
use verbb\formie\integrations\payments\Bpoint;
use verbb\formie\integrations\payments\Eway;
use verbb\formie\integrations\payments\GlobalPayments;
use verbb\formie\integrations\payments\GoCardless;
use verbb\formie\integrations\payments\Mollie;
use verbb\formie\integrations\payments\Moneris;
use verbb\formie\integrations\payments\Opayo;
use verbb\formie\integrations\payments\Paddle;
use verbb\formie\integrations\payments\PayPal;
use verbb\formie\integrations\payments\PayWay;
use verbb\formie\integrations\payments\Square;
use verbb\formie\integrations\payments\Stripe;
use verbb\formie\jobs\TriggerIntegration;
use verbb\formie\models\FieldLayoutPage;
use verbb\formie\models\FormIntegration;
use verbb\formie\models\IntegrationResponse;
use verbb\formie\models\IntegrationResult;
use verbb\formie\models\IntegrationRunContext;
use verbb\formie\models\MissingIntegration;
use verbb\formie\models\Settings;
use verbb\formie\models\SubmissionAuthority;
use verbb\formie\records\Integration as IntegrationRecord;

use Craft;
use craft\base\MemoizableArray;
use craft\db\Query;
use craft\errors\MissingComponentException;
use craft\events\ConfigEvent;
use craft\helpers\App;
use craft\helpers\Component as ComponentHelper;
use craft\helpers\Db;
use craft\helpers\Json;
use craft\helpers\ProjectConfig as ProjectConfigHelper;
use craft\queue\Queue as CraftQueue;

use yii\base\Component;
use yii\base\InvalidConfigException;
use yii\base\UnknownPropertyException;
use yii\db\Exception;

use InvalidArgumentException;
use Throwable;

class Integrations extends Component
{
    // Static Methods
    // =========================================================================

    public static function resolveScopeForNew(?string $requestedScope = null): string
    {
        if ($requestedScope === self::SCOPE_PROJECT && Craft::$app->getConfig()->getGeneral()->allowAdminChanges) {
            return self::SCOPE_PROJECT;
        }

        return self::SCOPE_SITE;
    }


    // Constants
    // =========================================================================

    public const EVENT_REGISTER_INTEGRATIONS = 'registerFormieIntegrations';
    public const EVENT_MODIFY_FORM_INTEGRATIONS = 'modifyFormIntegrations';
    public const EVENT_MODIFY_FORM_INTEGRATION = 'modifyFormIntegration';
    public const EVENT_BEFORE_SAVE_INTEGRATION = 'beforeSaveIntegration';
    public const EVENT_AFTER_SAVE_INTEGRATION = 'afterSaveIntegration';
    public const EVENT_BEFORE_DELETE_INTEGRATION = 'beforeDeleteIntegration';
    public const EVENT_BEFORE_APPLY_INTEGRATION_DELETE = 'beforeApplyIntegrationDelete';
    public const EVENT_AFTER_DELETE_INTEGRATION = 'afterDeleteIntegration';
    public const EVENT_BEFORE_TRIGGER_INTEGRATION = 'beforeTriggerIntegration';
    public const EVENT_AFTER_TRIGGER_INTEGRATION_FAILED = 'afterTriggerIntegrationFailed';
    public const CONFIG_INTEGRATIONS_KEY = 'formie.integrations';
    public const SCOPE_PROJECT = 'project';
    public const SCOPE_SITE = 'site';


    // Traits
    // =========================================================================

    use LegacyIntegrationApiTrait;


    // Properties
    // =========================================================================

    private ?MemoizableArray $_integrations = null;
    private ?IntegrationLookupCache $_lookupCache = null;
    private array $_lastCaptchaSaveErrors = [];


    // Public Methods
    // =========================================================================

    public function getAllIntegrationTypes(): array
    {
        if ($this->_getLookupCache()->groupedIntegrationTypes) {
            return $this->_getLookupCache()->groupedIntegrationTypes;
        }

        $addressProviders = [
            Google::class,
            AddressFinder::class,
            Loqate::class,
            Mapbox::class,
            PlaceKit::class,
        ];

        $captchas = [
            Akismet::class,
            CaptchaEu::class,
            CleanTalk::class,
            Turnstile::class,
            FriendlyCaptcha::class,
            Hcaptcha::class,
            OopSpam::class,
            Question::class,
            Recaptcha::class,
            Snaptcha::class,
        ];

        $elements = [
            CalendarEvent::class,
            Entry::class,
            EventsEvent::class,
            Product::class,
            User::class,
        ];

        $emailMarketing = [
            ActiveCampaign::class,
            Adestra::class,
            AWeber::class,
            Beehiiv::class,
            Benchmark::class,
            Brevo::class,
            Campaign::class,
            CampaignMonitor::class,
            CleverReach::class,
            ConstantContact::class,
            ConvertKit::class,
            CustomerIo::class,
            Drip::class,
            Ecomail::class,
            EmailOctopus::class,
            Flodesk::class,
            GetResponse::class,
            IContact::class,
            IterableIntegration::class,
            Klaviyo::class,
            Mailchimp::class,
            Mailcoach::class,
            Mailjet::class,
            MailerLite::class,
            Mautic::class,
            Moosend::class,
            Omnisend::class,
            Ontraport::class,
            Ortto::class,
            Sender::class,
            Vero::class,
        ];

        $crm = [
            CrmActiveCampaign::class,
            Agile::class,
            Attio::class,
            Avochato::class,
            Capsule::class,
            CiviCrm::class,
            Copper::class,
            Dotdigital::class,
            Flowlu::class,
            Freshsales::class,
            HubSpot::class,
            Infusionsoft::class,
            Insightly::class,
            CrmIterableIntegration::class,
            CrmKlaviyo::class,
            LeadSquared::class,
            Marketo::class,
            Maximizer::class,
            Mercury::class,
            MicrosoftDynamics365::class,
            NoCrm::class,
            OneCrm::class,
            Outseta::class,
            Pardot::class,
            Pipedrive::class,
            Pipeliner::class,
            Procurios::class,
            Salesflare::class,
            Salesforce::class,
            Salesmate::class,
            Scoro::class,
            SharpSpring::class,
            SugarCrm::class,
            SuiteCrm::class,
            VCita::class,
            Xero::class,
            Zoho::class,
        ];

        $helpDesk = [
            Freshdesk::class,
            Front::class,
            Gorgias::class,
            HelpScout::class,
            Intercom::class,
            LiveChat::class,
            Zendesk::class,
        ];

        $messaging = [
            Discord::class,
            Plivo::class,
            Slack::class,
            Telegram::class,
            Twilio::class,
        ];

        $payments = [
            Bpoint::class,
            Eway::class,
            GlobalPayments::class,
            GoCardless::class,
            Mollie::class,
            Moneris::class,
            Opayo::class,
            Paddle::class,
            PayPal::class,
            PayWay::class,
            Square::class,
            Stripe::class,
        ];

        $automations = [
            Ifttt::class,
            Make::class,
            N8n::class,
            WebRequest::class,
            Zapier::class,
        ];

        $miscellaneous = [
            ClickUp::class,
            GoogleSheets::class,
            Monday::class,
            Recruitee::class,
            Smartsheet::class,
            Trello::class,
        ];

        $event = new RegisterIntegrationsEvent([
            'addressProviders' => $addressProviders,
            'captchas' => $captchas,
            'elements' => $elements,
            'emailMarketing' => $emailMarketing,
            'crm' => $crm,
            'helpDesk' => $helpDesk,
            'messaging' => $messaging,
            'payments' => $payments,
            'automations' => $automations,
            'miscellaneous' => $miscellaneous,
        ]);

        $this->trigger(self::EVENT_REGISTER_INTEGRATIONS, $event);

        $groupedTypes = [
            Integration::TYPE_ADDRESS_PROVIDER => $event->addressProviders,
            Integration::TYPE_CAPTCHA => $event->captchas,
            Integration::TYPE_ELEMENT => $event->elements,
            Integration::TYPE_EMAIL_MARKETING => $event->emailMarketing,
            Integration::TYPE_CRM => $event->crm,
            Integration::TYPE_HELP_DESK => $event->helpDesk,
            Integration::TYPE_MESSAGING => $event->messaging,
            Integration::TYPE_PAYMENT => $event->payments,

            Integration::TYPE_AUTOMATION => array_merge($event->automations ?? [], $event->webhooks ?? []),

            Integration::TYPE_MISC => $event->miscellaneous,
        ];

        // Fetch all for performance
        $plugins = Craft::$app->getPlugins()->getAllPlugins();

        $groupedTypes = array_filter(array_map(function(array $integrations) use ($plugins) {
            return array_values(array_filter($integrations, function(string $integrationClass) use ($plugins) {
                if (!is_subclass_of($integrationClass, Integration::class)) {
                    throw new InvalidConfigException(sprintf('Integration type “%s” must extend %s or an integration category base.', $integrationClass, Integration::class));
                }

                foreach ((array)$integrationClass::getRequiredPlugins() as $pluginInfo) {
                    $handle = $pluginInfo;
                    $version = null;

                    if (is_array($pluginInfo)) {
                        $handle = $pluginInfo['handle'] ?? '';
                        $version = $pluginInfo['version'] ?? null;
                    }

                    // Only compare declared minimums, as a branch install such as `dev-main` sorts below any number
                    if (
                        !Plugin::isPluginInstalledAndEnabled($handle) ||
                        !isset($plugins[$handle]) ||
                        ($version !== null && version_compare($plugins[$handle]->getVersion(), $version, '<'))
                    ) {
                        return false;
                    }
                }

                return true;
            }));
        }, $groupedTypes));

        return $this->_getLookupCache()->groupedIntegrationTypes = $groupedTypes;
    }

    public function getIntegrationTypes($type)
    {
        return $this->getAllIntegrationTypes()[$type] ?? [];
    }

    public function getAllIntegrations(): array
    {
        return $this->_integrations()->all();
    }

    public function getAllIntegrationsForType($type): array
    {
        if (array_key_exists($type, $this->_getLookupCache()->integrationsByType)) {
            return $this->_getLookupCache()->integrationsByType[$type];
        }

        $this->_getLookupCache()->integrationsByType[$type] = [];

        $getIntegrationTypes = $this->getIntegrationTypes($type);

        foreach ($this->getAllIntegrations() as $integration) {
            if (in_array(get_class($integration), $getIntegrationTypes)) {
                $this->_getLookupCache()->integrationsByType[$type][] = $integration;
            }
        }

        return $this->_getLookupCache()->integrationsByType[$type];
    }

    public function triggerIntegrations(
        Submission $submission,
        SubmissionOperation $operation = SubmissionOperation::SUBMIT,
        ?string $triggerEvent = null,
        bool $operatorInitiated = false,
        ?SubmissionAuthority $authority = null,
    ): void {
        $submission->assertContentAvailable();
        $form = $submission->getForm();

        if (!$form) {
            return;
        }

        $this->_warnAboutMissingIntegrations($form);

        $triggerContext = $this->_buildTriggerContext($operation, $triggerEvent, $operatorInitiated, $authority);

        if (Formie::$plugin->getIntegrationDispatcher()->shouldOrchestrate($form)) {
            Formie::$plugin->getIntegrationDispatcher()->dispatchSubmission(
                $submission,
                $operation,
                $triggerContext,
            );

            return;
        }

        $executor = Formie::$plugin->getIntegrationRunner();
        $handles = $executor->resolveEnabledHandles($form);

        if (!$handles) {
            return;
        }

        $settings = Formie::$plugin->getSettings();

        if ($settings->useQueueForIntegrations) {
            $executor->queueSteps($submission, $handles, $operation, $triggerContext);

            return;
        }

        $executor->runSteps($submission, $handles, $triggerContext);
    }

    /** @internal Provider lifecycle used by IntegrationRunner after eligibility and attempt preparation. */
    public function sendIntegrationPayload(Integration $integration, Submission $submission): IntegrationResult
    {
        try {
            $submission->assertContentAvailable();
            IntegrationSecrets::assertAvailable($integration->getSettings());
            $event = new TriggerIntegrationEvent([
                'submission' => $submission,
                'type' => get_class($integration),
                'integration' => $integration,
            ]);
            $this->trigger(self::EVENT_BEFORE_TRIGGER_INTEGRATION, $event);

            if (!$event->isValid) {
                return IntegrationResult::skipped('event_cancelled');
            }

            $context = IntegrationRunContext::forIntegration($integration, $event->submission);
            $integration->beginRun($context);
            $result = $integration instanceof DispatchableIntegrationInterface
                ? $integration->execute($context)
                : $integration->executeLegacyPayload($context);

            if (!in_array($result->status, [IntegrationStatus::Succeeded, IntegrationStatus::Skipped], true)) {
                $this->handleTriggerIntegrationFailed($integration, $submission, new IntegrationException('Integration delivery ' . $result->status->value), $integration->getLegacyIntegrationResponse() ?? $result->toStorage());
            }

            return $result;
        } catch (Throwable $error) {
            $this->handleTriggerIntegrationFailed($integration, $submission, new IntegrationException('Integration delivery failed; inspect delivery diagnostics.'));

            return $integration->resultForException($error);
        }
    }

    public function handleTriggerIntegrationFailed(
        Integration $integration,
        Submission $submission,
        Throwable $exception,
        IntegrationResponse|array|null $integrationResponse = null,
        ?int $queueJobId = null,
    ): void {
        $queueJob = $integration->getQueueJob();
        $fromQueue = $queueJob instanceof TriggerIntegration;
        $payload = $fromQueue ? ($queueJob->payload ?? null) : null;

        if ($fromQueue && $queueJobId === null) {
            $queue = Craft::$app->getQueue();

            if ($queue instanceof CraftQueue && method_exists($queue, 'getJobId')) {
                // The runner can resume a queued attempt outside an active Craft
                // worker. Craft's typed getter throws when no job is executing.
                try {
                    $currentJobId = (int)$queue->getJobId();

                    if ($currentJobId > 0) {
                        $queueJobId = $currentJobId;
                    }
                } catch (Throwable) {
                    $queueJobId = null;
                }
            }
        }

        if ($this->hasEventHandlers(self::EVENT_AFTER_TRIGGER_INTEGRATION_FAILED)) {
            $this->trigger(self::EVENT_AFTER_TRIGGER_INTEGRATION_FAILED, new TriggerIntegrationFailureEvent([
                'submission' => $submission,
                'integration' => $integration,
                'exception' => $exception,
                'integrationResponse' => $integrationResponse,
                'payload' => $payload,
                'queueJobId' => $queueJobId,
                'fromQueue' => $fromQueue,
            ]));
        }

        $this->sendFailAlertEmail($integration, $submission, $exception, $integrationResponse, $payload, $queueJobId);
    }

    public function sendFailAlertEmail(
        Integration $integration,
        Submission $submission,
        Throwable $exception,
        IntegrationResponse|array|null $integrationResponse = null,
        mixed $payload = null,
        ?int $queueJobId = null,
    ): ?array {
        /** @var Settings $settings */
        $settings = Formie::$plugin->getSettings();

        if (!$settings->sendIntegrationAlerts) {
            return null;
        }

        if (!$settings->validate()) {
            $error = Craft::t('formie', 'Integration fail alert settings are invalid: “{errors}”.', [
                'errors' => Json::encode($settings->getErrors()),
            ]);

            Formie::error($error);

            return ['error' => $error];
        }

        $form = $submission->getForm();
        $renderVariables = [
            'integration' => $integration,
            // Integrations and `json_encode` aren't allowed in Craft's Twig sandbox, so messages get these ready-made.
            'integrationName' => $integration->getName(),
            'submission' => $submission,
            'form' => $form,
            'exception' => $exception,
            // The error can carry a provider's response or submitted values, so it's escaped for the HTML body.
            'errorMessage' => SystemMessageHelper::text($exception->getMessage()),
            'integrationResponse' => $integrationResponse instanceof IntegrationResponse
                ? $integrationResponse->toArray()
                : $integrationResponse,
            'payload' => $payload,
            'queueJobId' => $queueJobId,
        ];

        $renderVariables['integrationResponseJson'] = SystemMessageHelper::text((string)json_encode($renderVariables['integrationResponse'], JSON_PARTIAL_OUTPUT_ON_ERROR));

        $recipients = $settings->getIntegrationFailAlertRecipients();

        if (!$recipients) {
            $error = Craft::t('formie', 'No integration fail alert recipients are configured.');

            Formie::error($error);

            return ['error' => $error];
        }

        foreach ($recipients as $recipient) {
            try {
                Formie::$plugin->getDeliveryAttempts()->sendAlert($submission, 'integration-alert:' . $integration->handle, $integration->getDeliveryExecutionContext()?->executionUid ?? DeliveryAttempt::workflowIdentity() ?? 'legacy-alert', $recipient['email'], fn() => Craft::$app->getMailer()
                    ->composeFromKey('formie_failed_integration', $renderVariables)
                    ->setTo($recipient['email'])
                    ->send());
            } catch (Throwable $e) {
                Craft::$app->getErrorHandler()->logException($e);

                $error = Craft::t('formie', 'Integration failure alert email could not be sent for submission “{submission}”. Error: {error} {file}:{line}', [
                    'error' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                    'submission' => $submission->id ?: 'new',
                ]);

                Formie::error($error);

                return ['error' => $error];
            }
        }

        return null;
    }

    public function getIntegrationById(int $integrationId): ?IntegrationInterface
    {
        if (!$integrationId) {
            return null;
        }

        if (array_key_exists($integrationId, $this->_getLookupCache()->integrationsById)) {
            return $this->_getLookupCache()->integrationsById[$integrationId];
        }

        return $this->_getLookupCache()->integrationsById[$integrationId] = ArrayHelper::firstWhere($this->getAllIntegrations(), 'id', $integrationId);
    }

    public function getIntegrationByUid(string $integrationUid): ?IntegrationInterface
    {
        if ($integrationUid === '') {
            return null;
        }

        if (array_key_exists($integrationUid, $this->_getLookupCache()->integrationsByUid)) {
            return $this->_getLookupCache()->integrationsByUid[$integrationUid];
        }

        return $this->_getLookupCache()->integrationsByUid[$integrationUid] = ArrayHelper::firstWhere($this->getAllIntegrations(), 'uid', $integrationUid);
    }

    public function getIntegrationByHandle(string $handle): ?IntegrationInterface
    {
        if ($handle === '') {
            return null;
        }

        $normalizedHandle = mb_strtolower($handle);

        if (array_key_exists($normalizedHandle, $this->_getLookupCache()->integrationsByHandle)) {
            return $this->_getLookupCache()->integrationsByHandle[$normalizedHandle];
        }

        return $this->_getLookupCache()->integrationsByHandle[$normalizedHandle] = ArrayHelper::firstWhere($this->getAllIntegrations(), 'handle', $handle, true);
    }

    /**
     * Returns an integration or captcha by handle from the form builder list (getGroupedBuilderIntegrations).
     * Use this when resolving by handle for form settings config; getIntegrationByHandle only checks DB integrations.
     */
    public function getBuilderIntegrationByHandle(string $handle): ?IntegrationInterface
    {
        return $this->callLegacyIntegrationMethod('getFormIntegrationByHandle', Integrations::class, [$handle], function() use ($handle) {
            $grouped = $this->getGroupedBuilderIntegrations();

            foreach ($grouped as $integrations) {
                $found = ArrayHelper::firstWhere($integrations, 'handle', $handle, true);

                if ($found !== null) {
                    return $found;
                }
            }

            return null;
        }, canonicalMethod: 'getBuilderIntegrationByHandle');
    }

    /** @deprecated Use getBuilderIntegrationByHandle(). */
    public function getFormIntegrationByHandle(string $handle): ?IntegrationInterface
    {
        return $this->callCanonicalIntegrationMethod('getFormIntegrationByHandle', fn() => $this->getBuilderIntegrationByHandle($handle));
    }

    /** Resolve definitions for authorization without applying builder visibility or enablement. */
    public function resolveIntegrationDefinitionByHandle(string $handle): ?IntegrationInterface
    {
        return $this->callLegacyIntegrationMethod('getFormIntegrationDefinitionByHandle', Integrations::class, [$handle], function() use ($handle) {
            $integrationsByHandle = [];
            $hasHandlers = $this->hasEventHandlers(self::EVENT_MODIFY_FORM_INTEGRATION);

            // Match runtime replacement order, including handles changed by extensions.
            foreach (array_merge($this->getAllIntegrations(), $this->getAllCaptchas()) as $integration) {
                if ($hasHandlers) {
                    $event = new ModifyFormIntegrationEvent(['integration' => $integration]);
                    $this->trigger(self::EVENT_MODIFY_FORM_INTEGRATION, $event);
                    $integration = $event->integration;
                }

                $integrationsByHandle[$integration->handle] = $integration;
            }

            return $integrationsByHandle[$handle] ?? null;
        }, canonicalMethod: 'resolveIntegrationDefinitionByHandle');
    }

    /** @deprecated Use resolveIntegrationDefinitionByHandle(). */
    public function getFormIntegrationDefinitionByHandle(string $handle): ?IntegrationInterface
    {
        return $this->callCanonicalIntegrationMethod('getFormIntegrationDefinitionByHandle', fn() => $this->resolveIntegrationDefinitionByHandle($handle));
    }

    public function filterIntegrationFormSettings(IntegrationInterface $integration, array $settings): array
    {
        if (is_callable([$integration, 'hasFormSettings']) && !$integration::hasFormSettings()) {
            return [];
        }

        return FormIntegration::filterSettings($integration, $settings);
    }

    public function filterAllIntegrationFormSettings(array $settings, bool $preserveMissing = false): array
    {
        $filtered = [];

        foreach ($settings as $handle => $integrationSettings) {
            if (is_object($integrationSettings)) {
                if (method_exists($integrationSettings, 'getAttributes')) {
                    $integrationSettings = $integrationSettings->getAttributes() ?? [];
                } else {
                    $integrationSettings = Json::decode(Json::encode($integrationSettings));
                }
            }

            if (!is_string($handle) || !is_array($integrationSettings)) {
                continue;
            }

            $integration = $this->getIntegrationByHandle($handle) ?? $this->getCaptchaByHandle($handle);

            if ($integration && !($integration instanceof MissingIntegration)) {
                try {
                    if ($this->hasEventHandlers(self::EVENT_MODIFY_FORM_INTEGRATION)) {
                        $event = new ModifyFormIntegrationEvent([
                            'integration' => $integration,
                        ]);
                        $this->trigger(self::EVENT_MODIFY_FORM_INTEGRATION, $event);
                        $integration = $event->integration;
                    }

                    $filtered[$handle] = $this->filterIntegrationFormSettings($integration, $integrationSettings);
                } catch (Throwable) {
                    // A registered integration with an invalid boundary must fail closed.
                    continue;
                }
            } elseif ($preserveMissing) {
                $filtered[$handle] = $integrationSettings;
            }
        }

        return $filtered;
    }

    public function createIntegrationRuntime(IntegrationInterface $integration, array $settings): IntegrationInterface
    {
        return $this->callLegacyIntegrationMethod('populateIntegrationFromFormSettings', Integrations::class, [$integration, $settings], function() use ($integration, $settings) {
            return FormIntegration::fromSettings($integration, $settings)->createRuntime();
        }, canonicalMethod: 'createIntegrationRuntime');
    }

    /** @deprecated Use createIntegrationRuntime(). */
    public function populateIntegrationFromFormSettings(IntegrationInterface $integration, array $settings): IntegrationInterface
    {
        return $this->callCanonicalIntegrationMethod('populateIntegrationFromFormSettings', fn() => $this->createIntegrationRuntime($integration, $settings));
    }

    /**
     * Returns form builder config for one integration: compiled schema and current values for settings.integrations[handle].
     */
    public function getIntegrationFormSettingsConfig(string $handle, FormInterface $form): ?array
    {
        $integration = $this->getBuilderIntegrationByHandle($handle);

        if ($integration === null) {
            $integration = $this->getIntegrationByHandle($handle) ?? $this->getCaptchaByHandle($handle);
        }

        if ($integration === null) {
            return null;
        }

        $formSettings = $form->getSettings();
        $saved = $formSettings ? ($formSettings->integrations[$handle] ?? []) : [];

        if (is_object($saved)) {
            if (method_exists($saved, 'getAttributes')) {
                $saved = $saved->getAttributes() ?? [];
            } else {
                // Form settings can contain stdClass payloads from decoded JSON.
                // Normalize recursively to arrays so defaults hydrate correctly.
                $saved = Json::decode(Json::encode($saved));
            }
        }

        if (!is_array($saved)) {
            $saved = [];
        }

        $saved = $this->filterIntegrationFormSettings($integration, $saved);
        $integration = $this->createIntegrationRuntime($integration, $saved);

        $schema = $integration->getFormSettingsSchema($form);
        $compiled = SchemaHelper::compileSchema($schema);

        if (Craft::$app->getConfig()->getGeneral()->devMode) {
            FormIntegration::validateSchema($integration, $compiled);
        }

        return [
            'schema' => $compiled['schema'],
            'schemaIndex' => $compiled,
            'defaultValues' => $saved,
        ];
    }

    public function createProjectConfig(IntegrationInterface $integration): array
    {
        return $this->callLegacyIntegrationMethod('createIntegrationConfig', Integrations::class, [$integration], function() use ($integration) {
            return [
                'name' => $integration->name,
                'handle' => $integration->handle,
                'type' => get_class($integration),
                'enabled' => $integration->getEnabled(false),
                'sortOrder' => (int)$integration->sortOrder,
                'settings' => ProjectConfigHelper::packAssociativeArrays($integration->getSettings()),
            ];
        }, canonicalMethod: 'createProjectConfig');
    }

    /** @deprecated Use createProjectConfig(). */
    public function createIntegrationConfig(IntegrationInterface $integration): array
    {
        return $this->callCanonicalIntegrationMethod('createIntegrationConfig', fn() => $this->createProjectConfig($integration));
    }

    public function saveIntegration(IntegrationInterface $integration, bool $runValidation = true): bool
    {
        if (!$integration instanceof Integration) {
            throw new InvalidConfigException('Integration connections must extend ' . Integration::class . '.');
        }

        $isNewIntegration = $integration->getIsNew();

        if (IntegrationSecrets::containsUnavailable($integration->getSettings())) {
            $integration->addError('settings', Craft::t('formie', 'Restore the former encryption key or replace the unavailable beta-encrypted setting before saving this integration.'));

            return false;
        }

        // Fire a 'beforeSaveIntegration' event
        if ($this->hasEventHandlers(self::EVENT_BEFORE_SAVE_INTEGRATION)) {
            $this->trigger(self::EVENT_BEFORE_SAVE_INTEGRATION, new IntegrationEvent([
                'integration' => $integration,
                'isNew' => $isNewIntegration,
            ]));
        }

        if (!$integration->beforeSave($isNewIntegration)) {
            return false;
        }

        if ($runValidation && !$integration->validate()) {
            Formie::info('Integration not saved due to validation error.');

            return false;
        }

        if (!$integration->canEdit()) {
            $integration->addError('name', Craft::t('formie', 'This integration cannot be edited in the current environment.'));

            return false;
        }

        if ($isNewIntegration) {
            if (!$integration->scope) {
                $integration->scope = self::SCOPE_SITE;
            }

            $integration->uid = $integration->uid ?: StringHelper::UUID();

            $integration->sortOrder = (new Query())
                    ->from([Table::FORMIE_INTEGRATIONS])
                    ->max('[[sortOrder]]') + 1;
        } elseif (!$integration->uid) {
            $integration->uid = Db::uidById(Table::FORMIE_INTEGRATIONS, $integration->id);
        }

        if ($integration->isSiteScope()) {
            return $this->_saveSiteIntegration($integration, $isNewIntegration);
        }

        return $this->_saveProjectIntegration($integration, $isNewIntegration);
    }

    public function handleChangedIntegration(ConfigEvent $event): void
    {
        $integrationUid = $event->tokenMatches[0];
        $data = $event->newValue;

        // Skip captchas - already done, and are PC-only.
        if (in_array($data['type'], $this->getIntegrationTypes(Integration::TYPE_CAPTCHA))) {
            return;
        }

        $integrationRecord = $this->_getIntegrationRecord($integrationUid, true);

        // Project config must not overwrite or restore an instance-owned connection.
        if ($integrationRecord->scope === self::SCOPE_SITE) {
            return;
        }

        $transaction = Craft::$app->getDb()->beginTransaction();

        try {
            $isNewIntegration = $integrationRecord->getIsNewRecord();

            $settings = $data['settings'] ?? [];

            // Don't merge any attributes in `extraAttributes()` which are environment-specific
            if ($integrationRecord->id) {
                $integration = $this->getIntegrationById($integrationRecord->id);

                if ($integration) {
                    foreach ($integration->extraAttributes() as $attribute) {
                        $settings[$attribute] = $settings[$attribute] ?? $integration->$attribute;
                    }
                }
            }

            $settings = ProjectConfigHelper::unpackAssociativeArrays($settings);

            if ($this->_isConfigCacheStale($integrationRecord, $data['type'], $settings)) {
                $integrationRecord->cache = [];
            }

            $integrationRecord->name = $data['name'];
            $integrationRecord->handle = $data['handle'];
            $integrationRecord->type = $data['type'];
            $integrationRecord->enabled = $data['enabled'];
            $integrationRecord->sortOrder = $data['sortOrder'];
            $integrationRecord->scope = self::SCOPE_PROJECT;
            $integrationRecord->settings = $settings;
            $integrationRecord->uid = $integrationUid;

            // Save the integration
            if ($wasTrashed = (bool)$integrationRecord->dateDeleted) {
                $integrationRecord->restore();
            } else {
                $integrationRecord->save(false);
            }

            $transaction->commit();
        } catch (Throwable $e) {
            $transaction->rollBack();

            throw $e;
        }

        // Clear caches
        $this->_resetIntegrationCaches();

        $integration = $this->getIntegrationById($integrationRecord->id);
        $integration->afterSave($isNewIntegration);

        // Fire an 'afterSaveIntegration' event
        if ($this->hasEventHandlers(self::EVENT_AFTER_SAVE_INTEGRATION)) {
            $this->trigger(self::EVENT_AFTER_SAVE_INTEGRATION, new IntegrationEvent([
                'integration' => $this->getIntegrationById($integrationRecord->id),
                'isNew' => $isNewIntegration,
            ]));
        }
    }

    public function reorderIntegrations(array $integrationIds): bool
    {
        $projectConfig = Craft::$app->getProjectConfig();
        $db = Craft::$app->getDb();

        foreach ($integrationIds as $integrationOrder => $integrationId) {
            $integration = $this->getIntegrationById((int)$integrationId);

            if (!$integration || !$integration->canEdit()) {
                continue;
            }

            $sortOrder = $integrationOrder + 1;

            if ($integration->isSiteScope()) {
                $db->createCommand()
                    ->update(Table::FORMIE_INTEGRATIONS, ['sortOrder' => $sortOrder], ['id' => $integration->id])
                    ->execute();
            } elseif ($integration->uid) {
                $projectConfig->set(
                    self::CONFIG_INTEGRATIONS_KEY . '.' . $integration->uid . '.sortOrder',
                    $sortOrder,
                    'Reorder integrations',
                );
            }
        }

        $this->_resetIntegrationCaches();

        return true;
    }

    public function createIntegration(mixed $config): IntegrationInterface
    {
        if (is_string($config)) {
            $config = ['type' => $config];
        }

        if (isset($config['settings']) && is_string($config['settings'])) {
            $config['settings'] = Json::decode($config['settings']);
        }

        if (isset($config['settings']) && is_array($config['settings'])) {
            $config['settings'] = IntegrationSecrets::reveal($config['settings']);
        }

        // `cache` is stored as JSON in the DB (longText); decode like `settings` so in-memory merge/state stays correct.
        if (array_key_exists('cache', $config)) {
            if (is_string($config['cache']) && $config['cache'] !== '') {
                $config['cache'] = Json::decode($config['cache']) ?: [];
            }

            if (!is_array($config['cache'])) {
                unset($config['cache']);
            }
        }

        try {
            $integration = ComponentHelper::createComponent($config, Integration::class);
        } catch (UnknownPropertyException $e) {
            throw $e;
        } catch (MissingComponentException $e) {
            $config['errorMessage'] = $e->getMessage();
            $config['expectedType'] = $config['type'];
            unset($config['type']);

            $integration = new MissingIntegration($config);
        }

        return $integration;
    }

    public function deleteIntegrationById(int $integrationId): bool
    {
        $integration = $this->getIntegrationById($integrationId);

        if (!$integration) {
            return false;
        }

        return $this->deleteIntegration($integration);
    }

    public function deleteIntegration(IntegrationInterface $integration): bool
    {
        if ($integration->id
            && Formie::$plugin->getSubscriptions()->hasManageableSubscriptionsForIntegration($integration->id)) {
            $integration->addError('id', Craft::t('formie', 'Cancel or complete active subscriptions before deleting this payment integration.'));

            return false;
        }

        // Fire a 'beforeDeleteIntegration' event
        if ($this->hasEventHandlers(self::EVENT_BEFORE_DELETE_INTEGRATION)) {
            $this->trigger(self::EVENT_BEFORE_DELETE_INTEGRATION, new IntegrationEvent([
                'integration' => $integration,
            ]));
        }

        if (!$integration->beforeDelete()) {
            return false;
        }

        if (!$integration->canDelete()) {
            return false;
        }

        if ($integration->isSiteScope()) {
            return $this->_deleteSiteIntegration($integration);
        }

        Craft::$app->getProjectConfig()->remove(self::CONFIG_INTEGRATIONS_KEY . '.' . $integration->uid, "Delete the “{$integration->handle}” integration");

        return true;
    }

    public function handleDeletedIntegration(ConfigEvent $event): void
    {
        $uid = $event->tokenMatches[0];
        $integrationRecord = $this->_getIntegrationRecord($uid);

        // Ignore stale project config before applying deletion hooks to local connections.
        if ($integrationRecord->getIsNewRecord() || $integrationRecord->scope === self::SCOPE_SITE) {
            return;
        }

        $integration = $this->getIntegrationById($integrationRecord->id);

        if (Formie::$plugin->getSubscriptions()->hasManageableSubscriptionsForIntegration($integrationRecord->id)) {
            throw new InvalidConfigException('Cancel or complete active subscriptions before removing this payment integration from project config.');
        }

        // Fire a 'beforeApplyIntegrationDelete' event
        if ($this->hasEventHandlers(self::EVENT_BEFORE_APPLY_INTEGRATION_DELETE)) {
            $this->trigger(self::EVENT_BEFORE_APPLY_INTEGRATION_DELETE, new IntegrationEvent([
                'integration' => $integration,
            ]));
        }

        $db = Craft::$app->getDb();
        $transaction = $db->beginTransaction();

        try {
            $integration->beforeApplyDelete();

            // Delete the integration
            $db->createCommand()
                ->softDelete(Table::FORMIE_INTEGRATIONS, ['id' => $integrationRecord->id])
                ->execute();

            $integration->afterDelete();

            $transaction->commit();
        } catch (Throwable $e) {
            $transaction->rollBack();

            throw $e;
        }

        // Clear caches
        $this->_resetIntegrationCaches();

        // Fire an 'afterDeleteIntegration' event
        if ($this->hasEventHandlers(self::EVENT_AFTER_DELETE_INTEGRATION)) {
            $this->trigger(self::EVENT_AFTER_DELETE_INTEGRATION, new IntegrationEvent([
                'integration' => $integration,
            ]));
        }
    }

    public function getGroupedBuilderIntegrations(): array
    {
        return $this->callLegacyIntegrationMethod('getAllIntegrationsForForm', Integrations::class, [], function() {
            $grouped = [];
            $hasModifyFormIntegrationHandlers = $this->hasEventHandlers(self::EVENT_MODIFY_FORM_INTEGRATION);

            foreach ($this->getAllCaptchas() as $key => $captcha) {
                if ($captcha->getEnabled() && $captcha->hasFormSettings()) {
                    $resolvedIntegration = $captcha;

                    // Fire a 'modifyFormIntegration' event only when handlers exist.
                    if ($hasModifyFormIntegrationHandlers) {
                        $event = new ModifyFormIntegrationEvent([
                            'integration' => $captcha,
                        ]);
                        $this->trigger(self::EVENT_MODIFY_FORM_INTEGRATION, $event);
                        $resolvedIntegration = $event->integration;
                    }

                    $grouped[$resolvedIntegration->typeName()][] = $resolvedIntegration;
                }
            }

            foreach ($this->getAllIntegrations() as $key => $integration) {
                if ($integration->getEnabled() && $integration->hasFormSettings()) {
                    $resolvedIntegration = $integration;

                    // Fire a 'modifyFormIntegration' event only when handlers exist.
                    if ($hasModifyFormIntegrationHandlers) {
                        $event = new ModifyFormIntegrationEvent([
                            'integration' => $integration,
                        ]);
                        $this->trigger(self::EVENT_MODIFY_FORM_INTEGRATION, $event);
                        $resolvedIntegration = $event->integration;
                    }

                    $grouped[$resolvedIntegration->typeName()][] = $resolvedIntegration;
                }
            }

            return $grouped;
        }, canonicalMethod: 'getGroupedBuilderIntegrations');
    }

    /** @deprecated Use getGroupedBuilderIntegrations(). */
    public function getAllIntegrationsForForm(): array
    {
        return $this->callCanonicalIntegrationMethod('getAllIntegrationsForForm', fn() => $this->getGroupedBuilderIntegrations());
    }

    /**
     * Returns a lightweight list of integrations for the form builder left panel (group, handle, name, icon, enabled).
     * Use this in the form builder bootstrap instead of getGroupedBuilderIntegrations() to avoid sending full integration objects and schemas.
     */
    public function getGroupedBuilderIntegrationSummaries(): array
    {
        return $this->callLegacyIntegrationMethod('getIntegrationSummariesForForm', Integrations::class, [], function() {
            $summaries = [];
            $hasModifyFormIntegrationHandlers = $this->hasEventHandlers(self::EVENT_MODIFY_FORM_INTEGRATION);
            $resolveSummaryIconUrl = function(IntegrationInterface $integration): string {
                return $integration->getCpIconUrl();
            };

            $appendSummary = function(IntegrationInterface $integration) use (&$summaries, $hasModifyFormIntegrationHandlers, $resolveSummaryIconUrl) {
                if (!$integration->getEnabled() || !$integration->hasFormSettings()) {
                    return;
                }

                $resolvedIntegration = $integration;

                if ($hasModifyFormIntegrationHandlers) {
                    $event = new ModifyFormIntegrationEvent([
                        'integration' => $integration,
                    ]);
                    $this->trigger(self::EVENT_MODIFY_FORM_INTEGRATION, $event);
                    $resolvedIntegration = $event->integration;
                }

                $groupName = $resolvedIntegration->typeName();

                $summaries[$groupName][] = [
                    'handle' => $resolvedIntegration->getHandle(),
                    'name' => $resolvedIntegration->getName(),
                    'displayName' => $resolvedIntegration::displayName(),
                    'classHandle' => $resolvedIntegration->getClassHandle(),
                    'description' => $resolvedIntegration->getDescription(),
                    'enabled' => $resolvedIntegration->getEnabled(false),
                    'icon' => $resolveSummaryIconUrl($resolvedIntegration),
                    'supportsRefresh' => $resolvedIntegration->supportsConfigRefresh(),
                    'supportsPayloadSending' => $resolvedIntegration::supportsPayloadSending(),
                ];
            };

            foreach ($this->getAllCaptchas() as $captcha) {
                $appendSummary($captcha);
            }

            foreach ($this->getAllIntegrations() as $integration) {
                $appendSummary($integration);
            }

            return $summaries;
        }, canonicalMethod: 'getGroupedBuilderIntegrationSummaries');
    }

    /** @deprecated Use getGroupedBuilderIntegrationSummaries(). */
    public function getIntegrationSummariesForForm(): array
    {
        return $this->callCanonicalIntegrationMethod('getIntegrationSummariesForForm', fn() => $this->getGroupedBuilderIntegrationSummaries());
    }

    public function getEnabledIntegrationRuntimes(Form $form): array
    {
        return $this->callLegacyIntegrationMethod('getAllEnabledIntegrationsForForm', Integrations::class, [$form], function() use ($form) {
            return array_map(
                static fn(FormIntegration $binding): IntegrationInterface => $binding->createRuntime(),
                $this->getEnabledFormIntegrations($form),
            );
        }, canonicalMethod: 'getEnabledIntegrationRuntimes');
    }

    /** @deprecated Use getEnabledIntegrationRuntimes(). */
    public function getAllEnabledIntegrationsForForm(Form $form): array
    {
        return $this->callCanonicalIntegrationMethod('getAllEnabledIntegrationsForForm', fn() => $this->getEnabledIntegrationRuntimes($form));
    }

    public function getEnabledFormIntegrations(Form $form): array
    {
        return $this->callLegacyIntegrationMethod('getFormIntegrationsForForm', Integrations::class, [$form], function() use ($form) {
            $enabledIntegrations = [];
            $integrationsByHandle = [];
            $hasModifyFormIntegrationHandlers = $this->hasEventHandlers(self::EVENT_MODIFY_FORM_INTEGRATION);

            // Use all integrations + captchas
            foreach (array_merge($this->getAllIntegrations(), $this->getAllCaptchas()) as $integration) {
                $resolvedIntegration = $integration;

                if ($hasModifyFormIntegrationHandlers) {
                    $event = new ModifyFormIntegrationEvent([
                        'integration' => $integration,
                    ]);
                    $this->trigger(self::EVENT_MODIFY_FORM_INTEGRATION, $event);
                    $resolvedIntegration = $event->integration;
                }

                $integrationsByHandle[$resolvedIntegration->handle] = $resolvedIntegration;
            }

            // Find all the form-enabled integrations
            $formIntegrationSettings = $form->settings->integrations ?? [];
            $enabledFormSettings = ArrayHelper::where($formIntegrationSettings, 'enabled', true);

            foreach ($enabledFormSettings as $handle => $formSettings) {
                $integration = $integrationsByHandle[$handle] ?? null;

                // If this disabled globally? Then don't include it, otherwise populate the settings
                if ($integration && $integration->getEnabled()) {
                    // The dispatch plan supplies the lane; each runtime receives it as immutable common binding policy.
                    $plan = Formie::$plugin->getIntegrationDispatcher()->getPlan($form);

                    if ($plan->enabled) {
                        $formSettings['execution'] = $plan->getStepExecution((string)$handle);
                    }

                    $enabledIntegrations[] = FormIntegration::fromSettings($integration, $formSettings, $form->getId(), $form->getHandle());
                }
            }

            // Preserve the Formie 3 aggregate event at the compatibility boundary,
            // then restore immutable bindings before canonical callers receive them.
            $bindingsByHandle = [];

            foreach ($enabledIntegrations as $binding) {
                $bindingsByHandle[$binding->integration->handle] = $binding;
            }

            $event = new ModifyFormIntegrationsEvent([
                'allIntegrations' => array_values($integrationsByHandle),
                'integrations' => array_map(static fn(FormIntegration $binding): IntegrationInterface => $binding->createRuntime(), $enabledIntegrations),
                'form' => $form,
            ]);
            $this->trigger(self::EVENT_MODIFY_FORM_INTEGRATIONS, $event);

            return array_values(array_map(
                static function(IntegrationInterface $integration) use ($bindingsByHandle, $form): FormIntegration {
                    $settings = $integration instanceof Integration ? FormIntegration::settingsFromRuntime($integration) : ['enabled' => $integration->getEnabled()] + $integration->getAttributes();
                    $binding = $bindingsByHandle[$integration->handle] ?? null;

                    if ($binding !== null) {
                        $settings['execution'] = $binding->execution;
                    }

                    return FormIntegration::fromSettings($integration, $settings, $form->getId(), $form->getHandle());
                },
                $event->integrations,
            ));
        }, canonicalMethod: 'getEnabledFormIntegrations');
    }

    /** @deprecated Use getEnabledFormIntegrations(). */
    public function getFormIntegrationsForForm(Form $form): array
    {
        return $this->callCanonicalIntegrationMethod('getFormIntegrationsForForm', fn() => $this->getEnabledFormIntegrations($form));
    }

    public function getAllCaptchas(): array
    {
        if ($this->_getLookupCache()->captchas !== null) {
            return $this->_getLookupCache()->captchas;
        }

        $captchas = [];

        foreach ($this->getIntegrationTypes(Integration::TYPE_CAPTCHA) as $captchaClass) {
            $config = Formie::$plugin->getCaptchaProviders()->getIntegrationConfigForClass($captchaClass);
            $captchas[] = $this->createIntegration($config);
        }

        return $this->_getLookupCache()->captchas = $captchas;
    }

    public function getAllGroupedCaptchas(): array
    {
        $grouped = [];

        $captchas = $this->getAllCaptchas();

        foreach ($captchas as $captcha) {
            $grouped[$captcha->typeName()][] = $captcha;
        }

        return $grouped;
    }

    public function getCaptchaByHandle(string $handle): ?IntegrationInterface
    {
        if ($handle === '') {
            return null;
        }

        if (array_key_exists($handle, $this->_getLookupCache()->captchasByHandle)) {
            return $this->_getLookupCache()->captchasByHandle[$handle];
        }

        return $this->_getLookupCache()->captchasByHandle[$handle] = ArrayHelper::firstWhere($this->getAllCaptchas(), 'handle', $handle, false);
    }

    public function getGqlCaptchaArgumentsForForm(Form $form): array
    {
        $cacheKey = $this->_getGqlCaptchaArgumentsCacheKey($form);

        if (array_key_exists($cacheKey, $this->_getLookupCache()->captchaArgumentsByForm)) {
            return $this->_getLookupCache()->captchaArgumentsByForm[$cacheKey];
        }

        $captchaArguments = [];

        // A mutation can complete a multi-page form in one request, so every captcha needs its argument.
        foreach ($this->getAllEnabledCaptchasForForm($form, null, true) as $captcha) {
            $handle = $captcha->getGqlHandle();

            $captchaArguments[$handle] = [
                'name' => $handle,
                'type' => CaptchaInputType::getType(),
            ];
        }

        return $this->_getLookupCache()->captchaArgumentsByForm[$cacheKey] = $captchaArguments;
    }

    public function getAllEnabledCaptchasForForm(Form $form, ?FieldLayoutPage $page = null, bool $force = false): array
    {
        $captchas = [];

        // If we're editing a submission from the front-end, don't enable captchas
        if ($form->isEditingSubmission()) {
            return $captchas;
        }

        // Check if we've disabled captchas in the form settings
        if ($form->settings->disableCaptchas) {
            return $captchas;
        }

        $integrations = $this->getEnabledIntegrationRuntimes($form);

        foreach ($integrations as $integration) {
            if ($integration instanceof Captcha) {
                // Check if this is a multipage form, because by default, we want to only show it
                // on the last page. But also check the form setting if this is enabled to show on each page.
                //
                // Lastly, check if we're forcing to return the captcha. Notably, when prepping the JS variables
                // for ajax forms. They might not show it immediately, but they need it prepped on-load.
                if ($form->hasMultiplePages() && !$force) {
                    // Only show the captcha on the last *reachable* page for this submission
                    // (conditionally hidden later pages must not keep captchas off the real final page).
                    if (!$integration->showAllPages && !$form->isLastPage($page, $form->getCurrentSubmission())) {
                        continue;
                    }
                }

                $captchas[] = $integration;
            }
        }

        return $captchas;
    }

    public function getCaptchasHtmlForForm(Form $form, ?FieldLayoutPage $page = null): string
    {
        $html = '';

        $captchas = $this->getAllEnabledCaptchasForForm($form, $page);

        foreach ($captchas as $captcha) {
            $html .= $captcha->renderHtml($form, $page);
        }

        return $html;
    }

    public function saveCaptcha(Integration $integration): bool
    {
        return Formie::$plugin->getCaptchaProviders()->saveProvider($integration);
    }

    public function buildCaptchaFromPostedConfig(string $handle, array $postedConfig): IntegrationInterface
    {
        $handle = trim($handle);

        if ($handle === '') {
            throw new InvalidArgumentException('Captcha handle is required.');
        }

        $existing = $this->getCaptchaByHandle($handle);
        $config = [
            'handle' => $handle,
        ];

        if ($existing) {
            $config = [
                'id' => $existing->id,
                'handle' => $handle,
                'type' => get_class($existing),
                'scope' => $existing->scope,
                'uid' => $existing->uid,
                'enabled' => $existing->getEnabled(false),
                'saveSpam' => $existing->saveSpam,
                'settings' => $existing->getSettings(),
            ];
        } else {
            throw new InvalidArgumentException('Unknown CAPTCHA provider.');
        }

        if (array_key_exists('enabled', $postedConfig)) {
            $config['enabled'] = $postedConfig['enabled'];
        }

        if (array_key_exists('saveSpam', $postedConfig)) {
            $config['saveSpam'] = (bool)$postedConfig['saveSpam'];
        }

        $postedSettings = $postedConfig['settings'] ?? [];

        if (is_array($postedSettings)) {
            $config['settings'] = array_merge($config['settings'] ?? [], $postedSettings);
        }

        $integration = $this->createIntegration($config);

        if (array_key_exists('enabled', $postedConfig)) {
            $integration->setEnabled($postedConfig['enabled']);
        }

        return $integration;
    }

    public function savePostedCaptchaConfigs(mixed $integrations): bool
    {
        $this->_lastCaptchaSaveErrors = [];

        if (!is_array($integrations)) {
            return false;
        }

        if ($integrations === [] && $this->getAllCaptchas() !== []) {
            return false;
        }

        return SpamProtectionSettings::atomic(function() use ($integrations) {
            SpamProtectionSettings::requireManager('captcha:all');
            SpamProtectionSettings::resetCaches();
            $providers = [];

            foreach ($integrations as $handle => $config) {
                if (!is_string($handle) || !is_array($config)) {
                    throw new \yii\web\BadRequestHttpException('Invalid CAPTCHA settings.');
                }

                if (!Craft::$app->getRequest()->getIsConsoleRequest()) {
                    SpamProtectionSettings::assertCurrent('captcha:' . $handle, (string)($config['token'] ?? ''));
                }

                $providers[] = SpamProtectionEditor::postedProvider($handle, $config);
            }

            foreach ($providers as $provider) {
                if (!$this->saveCaptcha($provider)) {
                    throw new \yii\web\BadRequestHttpException('Couldn’t save CAPTCHA settings.');
                }
            }

            return true;
        });
    }


    public function getLastCaptchaSaveErrors(): array
    {
        return $this->_lastCaptchaSaveErrors;
    }

    public function resetCaptchaCaches(): void
    {
        $this->_getLookupCache()->captchas = null;
        $this->_getLookupCache()->captchasByHandle = [];
    }


    // Private Methods
    // =========================================================================

    private function _integrations(): MemoizableArray
    {
        if (!isset($this->_integrations)) {
            $integrations = [];

            foreach ($this->_createIntegrationQuery()->all() as $result) {
                $integrations[] = $this->createIntegration($result);
            }

            $this->_integrations = new MemoizableArray($integrations);
        }

        return $this->_integrations;
    }

    private function _getLookupCache(): IntegrationLookupCache
    {
        if ($this->_lookupCache === null) {
            $this->_lookupCache = new IntegrationLookupCache();
        }

        return $this->_lookupCache;
    }

    private function _resetIntegrationCaches(): void
    {
        $this->_integrations = null;
        $this->_lookupCache?->reset();
    }

    /**
     * Fields fetched from the provider stay valid until the connection changes, and delivery only sends mapped values
     * for fields in them. Settings an upgrade adds don't count, so an existing setting has to change for them to go.
     */
    private function _isConfigCacheStale(IntegrationRecord $integrationRecord, string $type, array $settings): bool
    {
        if ($integrationRecord->getIsNewRecord() || $integrationRecord->type !== $type) {
            return true;
        }

        $previous = $integrationRecord->settings;

        if (is_string($previous)) {
            $previous = Json::decodeIfJson($previous);
        }

        if (!is_array($previous)) {
            return false;
        }

        foreach ($previous as $key => $value) {
            if (array_key_exists($key, $settings) && $this->_comparableSetting($value) !== $this->_comparableSetting($settings[$key])) {
                return true;
            }
        }

        return false;
    }

    // Formie 3 and project config store switches as '1' and '', so compare what a setting means rather than its type.
    private function _comparableSetting(mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map(fn($item) => $this->_comparableSetting($item), $value);
        }

        if (is_bool($value)) {
            return $value ? '1' : '';
        }

        return is_scalar($value) || $value === null ? (string)$value : Json::encode($value);
    }

    private function _getGqlCaptchaArgumentsCacheKey(Form $form): string
    {
        return $this->_getFormRequestCacheKey($form);
    }

    private function _getFormRequestCacheKey(Form $form): string
    {
        $formId = (int)($form->id ?? 0);
        $siteId = (int)($form->siteId ?? 0);

        if ($formId) {
            return 'id:' . $formId . ':site:' . $siteId;
        }

        return 'obj:' . spl_object_id($form);
    }

    private function _createIntegrationQuery(): Query
    {
        $select = [
            'id',
            'name',
            'handle',
            'scope',
            'type',
            'enabled',
            'sortOrder',
            'settings',
            'cache',
            'dateCreated',
            'dateUpdated',
            'uid',
        ];

        return (new Query())
            ->select($select)
            ->from([Table::FORMIE_INTEGRATIONS])
            ->where(['dateDeleted' => null])
            ->orderBy(['sortOrder' => SORT_ASC]);
    }

    private function _saveProjectIntegration(IntegrationInterface $integration, bool $isNewIntegration): bool
    {
        if (!Craft::$app->getConfig()->getGeneral()->allowAdminChanges) {
            $integration->addError('name', Craft::t('formie', 'Project integrations cannot be saved when admin changes are disabled.'));

            return false;
        }

        if ($isNewIntegration) {
            $integration->scope = self::SCOPE_PROJECT;
        }

        $configPath = self::CONFIG_INTEGRATIONS_KEY . '.' . $integration->uid;
        $configData = $this->createProjectConfig($integration);
        Craft::$app->getProjectConfig()->set($configPath, $configData, "Save the “{$integration->handle}” integration");

        if ($isNewIntegration) {
            $integration->id = Db::idByUid(Table::FORMIE_INTEGRATIONS, $integration->uid);
        }

        return true;
    }

    private function _saveSiteIntegration(IntegrationInterface $integration, bool $isNewIntegration): bool
    {
        $integration->scope = self::SCOPE_SITE;
        $settings = $integration->getSettings();

        $transaction = Craft::$app->getDb()->beginTransaction();

        try {
            if ($isNewIntegration) {
                $integrationRecord = new IntegrationRecord();
                $integrationRecord->uid = $integration->uid;
            } else {
                $integrationRecord = IntegrationRecord::findOne($integration->id);

                if (!$integrationRecord) {
                    throw new Exception('Invalid integration ID: ' . $integration->id);
                }

                foreach ($integration->extraAttributes() as $attribute) {
                    $settings[$attribute] = $settings[$attribute] ?? $integration->$attribute;
                }
            }

            if ($this->_isConfigCacheStale($integrationRecord, get_class($integration), $settings)) {
                $integrationRecord->cache = [];
            }

            $integrationRecord->name = (string)$integration->name;
            $integrationRecord->handle = (string)$integration->handle;
            $integrationRecord->type = get_class($integration);
            $integrationRecord->enabled = $integration->getEnabled(false);
            $integrationRecord->sortOrder = (int)$integration->sortOrder;
            $integrationRecord->scope = self::SCOPE_SITE;
            $integrationRecord->settings = $settings;

            if ($wasTrashed = (bool)$integrationRecord->dateDeleted) {
                $integrationRecord->restore();
            } else {
                $integrationRecord->save(false);
            }

            $integration->id = $integrationRecord->id;
            $integration->uid = $integrationRecord->uid;

            $transaction->commit();
        } catch (Throwable $e) {
            $transaction->rollBack();

            throw $e;
        }

        $this->_resetIntegrationCaches();

        $integration->afterSave($isNewIntegration);

        if ($this->hasEventHandlers(self::EVENT_AFTER_SAVE_INTEGRATION)) {
            $this->trigger(self::EVENT_AFTER_SAVE_INTEGRATION, new IntegrationEvent([
                'integration' => $this->getIntegrationById($integration->id),
                'isNew' => $isNewIntegration,
            ]));
        }

        return true;
    }

    private function _deleteSiteIntegration(IntegrationInterface $integration): bool
    {
        if ($integration->id
            && Formie::$plugin->getSubscriptions()->hasManageableSubscriptionsForIntegration($integration->id)) {
            $integration->addError('id', Craft::t('formie', 'Cancel or complete active subscriptions before deleting this payment integration.'));

            return false;
        }

        if ($this->hasEventHandlers(self::EVENT_BEFORE_APPLY_INTEGRATION_DELETE)) {
            $this->trigger(self::EVENT_BEFORE_APPLY_INTEGRATION_DELETE, new IntegrationEvent([
                'integration' => $integration,
            ]));
        }

        $transaction = Craft::$app->getDb()->beginTransaction();

        try {
            $integrationRecord = IntegrationRecord::findOne($integration->id);

            if (!$integrationRecord || $integrationRecord->scope !== self::SCOPE_SITE) {
                $transaction->rollBack();

                return false;
            }

            $integration->beforeApplyDelete();
            $integrationRecord->softDelete();
            $transaction->commit();
        } catch (Throwable $e) {
            $transaction->rollBack();

            throw $e;
        }

        $this->_resetIntegrationCaches();

        $integration->afterDelete();

        if ($this->hasEventHandlers(self::EVENT_AFTER_DELETE_INTEGRATION)) {
            $this->trigger(self::EVENT_AFTER_DELETE_INTEGRATION, new IntegrationEvent([
                'integration' => $integration,
            ]));
        }

        return true;
    }

    private function _getIntegrationRecord(string $uid, bool $withTrashed = false): IntegrationRecord
    {
        $query = $withTrashed ? IntegrationRecord::findWithTrashed() : IntegrationRecord::find();
        $query->andWhere(['uid' => $uid]);

        return $query->one() ?? new IntegrationRecord();
    }

    private function _warnAboutMissingIntegrations(Form $form): void
    {
        foreach ($this->getEnabledFormIntegrations($form) as $binding) {
            $integration = $binding->integration;

            if ($integration instanceof MissingIntegration) {
                Integration::warning($integration, Craft::t('formie', 'Nothing was sent for form “{form}”, because the provider “{type}” isn’t available in this version of Formie. Replace this integration, or turn it off on the form.', [
                    'form' => $form->handle,
                    'type' => $integration->expectedType,
                ]));
            }
        }
    }

    private function _buildTriggerContext(
        SubmissionOperation $operation,
        ?string $triggerEvent,
        bool $operatorInitiated,
        ?SubmissionAuthority $authority,
    ): array {
        return [
            'operation' => $operation,
            'isSubmissionEdit' => $operation === SubmissionOperation::REVISE,
            'triggerEvent' => $triggerEvent ?? IntegrationTriggerEvents::resolveFromOperation($operation),
            'operatorInitiated' => $operatorInitiated,
            'authorityType' => $authority?->type->value,
            'authorityScope' => $authority?->scope,
            'actorId' => $authority?->actorId,
        ];
    }
}
