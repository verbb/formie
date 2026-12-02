<?php
namespace verbb\formie\models;

use verbb\formie\Formie;
use verbb\formie\base\TranslatablePropertiesInterface;
use verbb\formie\elements\Submission;
use verbb\formie\helpers\ArrayHelper;
use verbb\formie\helpers\ConditionsHelper;
use verbb\formie\helpers\RichTextHelper;
use verbb\formie\records\Notification as NotificationRecord;

use Craft;
use craft\base\Model;
use craft\elements\Asset;
use craft\elements\User;
use craft\helpers\Json;
use craft\validators\HandleValidator;
use craft\validators\UniqueValidator;
use craft\web\Request;
use craft\web\View;

use Throwable;

class Notification extends Model implements TranslatablePropertiesInterface
{
    // Static Methods
    // =========================================================================

    public static function translatableProperties(): array
    {
        return [
            'subject',
            'content',
            'fromName',
            'replyToName',
        ];
    }

    public static function translatableRichTextProperties(): array
    {
        return ['content'];
    }

    public static function normalizeLegacyConfig(array $config): array
    {
        if (array_key_exists('attachAssetsHtml', $config)) {
            if (empty($config['attachAssets']) && is_string($config['attachAssetsHtml']) && $config['attachAssetsHtml'] !== '') {
                $config['attachAssets'] = self::_parseAttachAssetsFromHtml($config['attachAssetsHtml']);
            }

            unset($config['attachAssetsHtml']);
        }

        return $config;
    }

    private static function _parseAttachAssetsFromHtml(string $html): array
    {
        if (!preg_match_all('/data-id="(\d+)"/', $html, $matches)) {
            return [];
        }

        $assets = [];

        foreach (array_unique($matches[1]) as $id) {
            $assets[] = ['id' => $id];
        }

        return $assets;
    }


    // Constants
    // =========================================================================

    public const RECIPIENTS_EMAIL = 'email';
    public const RECIPIENTS_CONDITIONS = 'conditions';

    // How Recipient Emails combine with conditional recipients. Notifications saved before this setting
    // existed have no mode, and keep sending only to matched conditions.
    public const TO_MODE_ALWAYS = 'always';
    public const TO_MODE_FALLBACK = 'fallback';

    public const DISPATCH_TIMING_DEFAULT = 'default';
    public const DISPATCH_TIMING_BEFORE = 'beforeIntegrations';
    public const DISPATCH_TIMING_AFTER = 'afterFinalizedDeliveryAttempts';
    public const DISPATCH_TIMING_SYNCHRONOUS = 'afterSynchronousIntegrations';


    // Properties
    // =========================================================================

    public ?int $id = null;
    public ?int $formId = null;
    public ?int $templateId = null;
    public ?int $pdfTemplateId = null;
    public ?string $name = null;
    public ?string $handle = null;
    public ?bool $enabled = null;
    public ?string $subject = null;
    public string $recipients = self::RECIPIENTS_EMAIL;
    public ?string $to = null;
    public ?array $toConditions = null;
    public ?string $toMode = null;
    public ?string $cc = null;
    public ?string $bcc = null;
    public ?string $replyTo = null;
    public ?string $replyToName = null;
    public ?string $from = null;
    public ?string $fromName = null;
    public ?string $sender = null;
    public ?string $content = null;
    public ?bool $attachFiles = null;
    public ?string $attachPdf = null;
    public ?array $attachAssets = null;
    public ?bool $enableConditions = null;
    public ?array $conditions = null;
    public string $dispatchTiming = self::DISPATCH_TIMING_DEFAULT;
    public array $customSettings = [];
    public ?string $uid = null;

    private ?EmailTemplate $_template = null;
    private ?PdfTemplate $_pdfTemplate = null;


    // Public Methods
    // =========================================================================

    public function __construct($config = [])
    {
        if (is_object($config)) {
            $config = (array)$config;
        }

        // Normalize the options
        if (is_array($config)) {
            $config = self::normalizeLegacyConfig($config);

            // Rich-text content can be posted as ProseMirror arrays/objects from React.
            // Persist as JSON string to satisfy typed model properties.
            if (array_key_exists('content', $config) && (is_array($config['content']) || is_object($config['content']))) {
                $normalizedContent = is_object($config['content']) ? (array)$config['content'] : $config['content'];
                $config['content'] = Json::encode(RichTextHelper::normalizeNodes($normalizedContent));
            }
        }

        parent::__construct($config);
    }

    public function __toString()
    {
        return (string)$this->name;
    }

    public function getParsedContent(): string
    {
        if ($this->content === null || $this->content === '') {
            return '';
        }

        try {
            $content = $this->content;

            if (is_string($content)) {
                $decodedContent = Json::decodeIfJson($content);

                // If the content is already plain text/HTML, use it directly.
                if (!is_array($decodedContent)) {
                    return $content;
                }

                $content = $decodedContent;
            }

            return RichTextHelper::getHtmlContent($content, null, false);
        } catch (Throwable $e) {
            return (string)$this->content;
        }
    }

    public function getToEmail(Submission $submission): ?string
    {
        if ($this->recipients === self::RECIPIENTS_EMAIL) {
            return $this->to;
        }

        if ($this->recipients === self::RECIPIENTS_CONDITIONS) {
            $conditionSettings = $this->toConditions ?? [];
            $results = null;

            if ($conditionSettings) {
                // The current editor stores rows directly; older notifications wrap them in toRecipients.
                $toRecipients = array_is_list($conditionSettings) ? $conditionSettings : ($conditionSettings['toRecipients'] ?? []);

                // Normalize conditions for emails (just the emails, not the matching string)
                if ($toRecipients && is_array($toRecipients)) {
                    foreach ($toRecipients as $key => $toRecipient) {
                        // Normalize only literal emails. Reference tokens and
                        // env expressions need to keep their authored casing and
                        // syntax so they can still be resolved later.
                        if (str_contains($toRecipient['email'], '@')) {
                            $toRecipients[$key]['email'] = strtolower($toRecipient['email']);
                        }
                    }
                }

                $results = array_column(ConditionsHelper::matchingRules($toRecipients, $submission), 'email');
            }

            // Recipient Emails join matched conditions, or stand in when none match. Without a mode they're unused.
            $to = trim((string)$this->to);

            if ($to !== '' && $this->toMode === self::TO_MODE_ALWAYS) {
                $results = [$to, ...($results ?? [])];
            }

            if ($to !== '' && $this->toMode === self::TO_MODE_FALLBACK && !$results) {
                $results = [$to];
            }

            return $results === null ? null : implode(',', $results);
        }

        return null;
    }

    public function getStatusCondition(Submission $submission): ?string
    {
        $conditionSettings = $this->conditions ?? [];

        if ($conditionSettings) {
            $conditions = $conditionSettings['conditions'] ?? [];

            if ($condition = ArrayHelper::firstWhere($conditions, 'field', '{submission:status}')) {
                return $condition['value'];
            }
        }

        return null;
    }

    public function renderTemplate(array|string $components, array $variables = []): string
    {
        $view = Craft::$app->getView();

        // Normalise the components to allow for a single component
        if (!is_array($components)) {
            $components = [$components];
        }

        // Check for email templates, and a custom set of templates
        if (($template = $this->getTemplate()) && $template->template) {
            // Find the first available, resolved template in potential multiple components
            foreach ($components as $component) {
                $path = $template->template . DIRECTORY_SEPARATOR . $component;

                // Ensure that the path exists in site templates
                if ($view->doesTemplateExist($path, View::TEMPLATE_MODE_SITE)) {
                    return $view->renderTemplate($path, $variables, View::TEMPLATE_MODE_SITE);
                }
            }
        }

        // Otherwise, fall back on the default Formie templates.
        // Find the first available, resolved template in potential multiple components
        foreach ($components as $component) {
            $templatePath = 'formie/_special/email-template' . DIRECTORY_SEPARATOR . $component;

            // Resolve bundled templates explicitly because site template config
            // can remove `.html` from the default extension list, while Formie's
            // shipped email templates still live at fixed HTML paths.
            $paths = [
                $templatePath . '.html',
                $templatePath . DIRECTORY_SEPARATOR . 'index.html',

                // Also include searching the component path itself, for custom fields that don't resolve to Formie
                $component,
            ];

            foreach ($paths as $path) {
                if ($view->doesTemplateExist($path, View::TEMPLATE_MODE_CP)) {
                    return $view->renderTemplate($path, $variables, View::TEMPLATE_MODE_CP);
                }
            }
        }

        return '';
    }

    public function getTemplate(): ?EmailTemplate
    {
        if (!$this->_template) {
            if ($this->templateId) {
                $this->_template = Formie::$plugin->getEmailTemplates()->getTemplateById($this->templateId);
            } else {
                return null;
            }
        }

        return $this->_template;
    }

    public function setTemplate(?EmailTemplate $template): void
    {
        if ($template) {
            $this->_template = $template;
            $this->templateId = $template->id;
        } else {
            $this->_template = $this->templateId = null;
        }
    }

    public function getPdfTemplate(): ?PdfTemplate
    {
        if (!$this->_pdfTemplate) {
            if ($this->pdfTemplateId) {
                $this->_pdfTemplate = Formie::$plugin->getPdfTemplates()->getTemplateById($this->pdfTemplateId);
            } else {
                return null;
            }
        }

        return $this->_pdfTemplate;
    }

    public function setPdfTemplate(?PdfTemplate $template): void
    {
        if ($template) {
            $this->_pdfTemplate = $template;
            $this->pdfTemplateId = $template->id;
        } else {
            $this->_pdfTemplate = $this->pdfTemplateId = null;
        }
    }

    public function getAssetAttachments(): array
    {
        if ($this->attachAssets) {
            if ($ids = ArrayHelper::getColumn($this->attachAssets, 'id')) {
                return Asset::find()->id($ids)->all();
            }
        }

        return [];
    }

    public function canViewAssetAttachments(?User $user): bool
    {
        $assets = $this->getAssetAttachments();

        if (!$assets) {
            return true;
        }

        if (!$user) {
            return false;
        }

        foreach ($assets as $asset) {
            if (!Craft::$app->getElements()->canView($asset, $user)) {
                return false;
            }
        }

        return true;
    }

    public function getPlaceholder(): string
    {
        /* @var Settings $settings */
        $settings = Formie::$plugin->getSettings();

        return (string)$settings->emptyValuePlaceholder;
    }

    public function validateAttachAssets(string $attribute): void
    {
        $request = Craft::$app->getRequest();
        $user = $request instanceof Request ? Craft::$app->getUser()->getIdentity() : null;

        // Element IDs are sequential, so an ID that doesn't resolve yet could later belong to an asset
        // the user can't view. Keep only attachments that exist when a user saves them.
        if ($user && $this->attachAssets) {
            $existingIds = array_map('intval', Asset::find()->id(ArrayHelper::getColumn($this->attachAssets, 'id'))->ids());

            $this->attachAssets = array_values(array_filter($this->attachAssets, static fn($attachment) => is_array($attachment)
                && in_array((int)($attachment['id'] ?? 0), $existingIds, true)));
        }

        if ($user && !$this->canViewAssetAttachments($user)) {
            $this->addError($attribute, Craft::t('formie', 'User is not permitted to perform this action.'));

            return;
        }

        $maxAttachmentSize = Formie::$plugin->getSettings()->getMaxEmailAttachmentSizeBytes();

        if ($maxAttachmentSize === null) {
            return;
        }

        foreach ($this->getAssetAttachments() as $asset) {
            if ($asset->size > $maxAttachmentSize) {
                $this->addError($attribute, Craft::t('formie', '“{filename}” exceeds the maximum email attachment size of {limit} MB.', [
                    'filename' => $asset->filename,
                    'limit' => Formie::$plugin->getSettings()->maxEmailAttachmentSizeMb,
                ]));
            }
        }
    }


    // Protected Methods
    // =========================================================================

    protected function defineRules(): array
    {
        $rules = parent::defineRules();

        $rules[] = [['name', 'subject', 'handle'], 'required'];
        $rules[] = [['name', 'subject', 'to', 'cc', 'bcc', 'replyTo', 'replyToName', 'from', 'fromName', 'sender'], 'string'];
        $rules[] = [['formId', 'templateId', 'pdfTemplateId'], 'number', 'integerOnly' => true];

        $rules[] = [['handle'], HandleValidator::class, 'reservedWords' => ['id', 'dateCreated', 'dateUpdated', 'uid', 'title']];
        $rules[] = [['handle'], UniqueValidator::class, 'targetClass' => NotificationRecord::class, 'targetAttribute' => ['handle', 'formId']];
        $rules[] = [['handle'], 'string', 'max' => 255];

        $rules[] = [
            ['to'], 'required', 'when' => function($model) {
                return $model->recipients === self::RECIPIENTS_EMAIL;
            },
        ];

        $rules[] = [['toMode'], 'in', 'range' => [self::TO_MODE_ALWAYS, self::TO_MODE_FALLBACK]];

        // Only the fallback mode needs emails: it exists to send them when no condition matches.
        $rules[] = [
            ['to'], 'required', 'when' => function($model) {
                return $model->recipients === self::RECIPIENTS_CONDITIONS && $model->toMode === self::TO_MODE_FALLBACK;
            }, 'message' => Craft::t('formie', 'Enter the emails to send to when no condition matches.'),
        ];

        $rules[] = [['attachAssets'], 'validateAttachAssets'];
        $rules[] = [['dispatchTiming'], 'in', 'range' => [
            self::DISPATCH_TIMING_DEFAULT,
            self::DISPATCH_TIMING_BEFORE,
            self::DISPATCH_TIMING_AFTER,
            self::DISPATCH_TIMING_SYNCHRONOUS,
        ]];

        return $rules;
    }
}
