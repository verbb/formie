<?php
namespace verbb\formie\elements;

use verbb\formie\Formie;
use verbb\formie\elements\actions\ResendNotifications;
use verbb\formie\elements\db\SentNotificationQuery;
use verbb\formie\helpers\StringHelper;
use verbb\formie\models\Notification;
use verbb\formie\records\SentNotification as SentNotificationRecord;

use Craft;
use craft\base\Element;
use craft\elements\actions\Delete;
use craft\elements\actions\Restore;
use craft\elements\User;
use craft\helpers\ElementHelper;
use craft\helpers\Html;
use craft\helpers\Json;
use craft\helpers\UrlHelper;

use Exception;

class SentNotification extends Element
{
    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        // Craft’s own jobs, such as a queued resave, use this in their names, where an error would stop the rest of the queue.
        // Formie’s translations aren’t available while it’s disabled.
        return Formie::$plugin ? Craft::t('formie', 'Sent Notification') : 'Sent Notification';
    }

    public static function pluralDisplayName(): string
    {
        return Formie::$plugin ? Craft::t('formie', 'Sent Notifications') : 'Sent Notifications';
    }

    public static function find(): SentNotificationQuery
    {
        return new SentNotificationQuery(static::class);
    }

    public static function hasStatuses(): bool
    {
        return true;
    }

    public static function statuses(): array
    {
        return [
            self::STATUS_SUCCESS => Craft::t('formie', 'Success'),
            self::STATUS_FAILED => Craft::t('formie', 'Failed'),
        ];
    }

    protected static function defineSources(?string $context = null): array
    {
        $currentUser = Craft::$app->getUser()->getIdentity();
        $forms = Form::find()->all();

        $sources = [];

        if ($currentUser->can('formie-viewSentNotifications')) {
            $sources[] = [
                'key' => '*',
                'label' => Craft::t('formie', 'All Forms'),
                'defaultSort' => ['dateCreated', 'desc'],
            ];
        }

        // Match the Submissions sidebar, which lists forms by title within their form groups.
        usort($forms, fn(Form $left, Form $right): int => strcasecmp((string)$left->title, (string)$right->title));

        $formItemsByGroupId = [];
        $ungroupedFormItems = [];

        foreach ($forms as $form) {
            if (!Formie::$plugin->getPermissions()->canViewSentNotifications($currentUser, $form)) {
                continue;
            }

            /* @var Form $form */
            $key = "form:{$form->id}";

            $formItem = [
                'key' => $key,
                'label' => $form->title,
                'data' => [
                    'handle' => $form->handle,
                ],
                'criteria' => ['formId' => $form->id],
                'defaultSort' => ['dateCreated', 'desc'],
            ];

            if ($form->groupId) {
                $formItemsByGroupId[$form->groupId][$key] = $formItem;
            } else {
                $ungroupedFormItems[$key] = $formItem;
            }
        }

        $formGroups = Formie::$plugin->getFormGroups()->getAllGroups();

        if ($formGroups) {
            foreach ($formGroups as $group) {
                $groupFormItems = $formItemsByGroupId[$group->id] ?? [];

                if (!$groupFormItems) {
                    continue;
                }

                $sources[] = ['heading' => $group->name];
                $sources += $groupFormItems;
            }

            if ($ungroupedFormItems) {
                $sources[] = ['heading' => Craft::t('formie', 'Ungrouped')];
                $sources += $ungroupedFormItems;
            }
        } else {
            $formItems = [];

            foreach ($formItemsByGroupId as $groupFormItems) {
                $formItems += $groupFormItems;
            }

            $formItems += $ungroupedFormItems;

            if ($formItems) {
                $sources[] = ['heading' => Craft::t('formie', 'Forms')];
                $sources += $formItems;
            }
        }

        return $sources;
    }

    protected static function defineActions(?string $source = null): array
    {
        $elementsService = Craft::$app->getElements();

        $actions = parent::defineActions($source);

        // Get the form from the ID (for the source)
        $formId = (int)str_replace('form:', '', $source);
        $form = Formie::$plugin->getForms()->getFormById($formId);

        $currentUser = Craft::$app->getUser()->getIdentity();
        $permissions = Formie::$plugin->getPermissions();
        $canResendNotifications = $permissions->canResendSentNotifications($currentUser, $form);
        $canDeleteNotifications = $permissions->canDeleteSentNotifications($currentUser, $form);

        if ($canResendNotifications) {
            $actions[] = $elementsService->createAction([
                'type' => ResendNotifications::class,
            ]);
        }

        if ($canDeleteNotifications) {
            $actions[] = $elementsService->createAction([
                'type' => Delete::class,
                'confirmationMessage' => Craft::t('formie', 'Are you sure you want to delete the selected sent notification?'),
                'successMessage' => Craft::t('formie', 'Sent Notification deleted.'),
            ]);
        }

        $actions[] = Craft::$app->elements->createAction([
            'type' => Restore::class,
            'successMessage' => Craft::t('formie', 'Sent Notification restored.'),
            'partialSuccessMessage' => Craft::t('formie', 'Some Sent Notifications restored.'),
            'failMessage' => Craft::t('formie', 'Sent Notifications not restored.'),
        ]);

        return $actions;
    }

    protected static function defineTableAttributes(): array
    {
        return [
            'dateCreated' => ['label' => Craft::t('formie', 'Date Sent')],
            'form' => ['label' => Craft::t('formie', 'Form')],
            'submission' => ['label' => Craft::t('formie', 'Submission')],
            'notification' => ['label' => Craft::t('formie', 'Email Notification')],
            'to' => ['label' => Craft::t('formie', 'Recipient')],
            'subject' => ['label' => Craft::t('formie', 'Subject')],
            'resend' => ['label' => Craft::t('formie', 'Resend')],
            'preview' => ['label' => Craft::t('formie', 'Preview'), 'icon' => 'view'],
            'status' => ['label' => Craft::t('formie', 'Status')],
        ];
    }

    protected static function defineDefaultTableAttributes(string $source): array
    {
        $attributes = [];
        $attributes[] = 'dateCreated';

        if ($source === '*') {
            $attributes[] = 'form';
        }

        $attributes[] = 'to';
        $attributes[] = 'subject';
        $attributes[] = 'resend';

        return $attributes;
    }

    protected static function defineSearchableAttributes(): array
    {
        return ['to', 'subject'];
    }

    protected static function defineSortOptions(): array
    {
        return [
            [
                'label' => Craft::t('formie', 'Date Sent'),
                'orderBy' => 'elements.dateCreated',
                'attribute' => 'dateCreated',
            ],
        ];
    }


    // Constants
    // =========================================================================

    public const STATUS_SUCCESS = 'success';
    public const STATUS_FAILED = 'failed';


    // Properties
    // =========================================================================

    public ?int $id = null;
    public ?string $title = null;
    public ?string $formId = null;
    public ?string $submissionId = null;
    public ?string $notificationId = null;
    public ?string $subject = null;
    public ?string $to = null;
    public ?string $cc = null;
    public ?string $bcc = null;
    public ?string $replyTo = null;
    public ?string $replyToName = null;
    public ?string $from = null;
    public ?string $fromName = null;
    public ?string $sender = null;
    public ?string $body = null;
    public ?string $htmlBody = null;
    public ?array $info = null;
    public bool $success = false;
    public ?string $message = null;

    private ?Form $_form = null;
    private ?Submission $_submission = null;
    private ?Notification $_notification = null;
    private static array $_formByIdCache = [];


    // Public Methods
    // =========================================================================

    public function init(): void
    {
        parent::init();

        if ($this->info) {
            $this->info = Json::decodeIfJson($this->info);
        }
    }

    public function __toString(): string
    {
        // Just in case we try and render the element before a `dateCreated` exists
        return $this->dateCreated?->format('M j, Y H:i:s A') ?? parent::__toString();
    }

    public function canView(User $user): bool
    {
        if (parent::canView($user)) {
            return true;
        }

        return Formie::$plugin->getPermissions()->canViewSentNotifications($user, $this->getForm());
    }

    public function canSave(User $user): bool
    {
        return false;
    }

    public function canDelete(User $user): bool
    {
        if (parent::canDelete($user)) {
            return true;
        }

        return Formie::$plugin->getPermissions()->canDeleteSentNotifications($user, $this->getForm());
    }

    public function canResend(User $user): bool
    {
        return Formie::$plugin->getPermissions()->canResendSentNotifications($user, $this->getForm());
    }

    public function getStatus(): ?string
    {
        if (!$this->success) {
            return self::STATUS_FAILED;
        }

        return self::STATUS_SUCCESS;
    }

    public function getForm(): ?Form
    {
        if (!$this->_form && $this->formId) {
            // Share the lookup across the request, so an index page doesn't query the same form for every row.
            // `unique()` prefers the current site, so that is part of the key.
            $cacheKey = $this->formId . ':' . Craft::$app->getSites()->getCurrentSite()->id;

            if (!array_key_exists($cacheKey, self::$_formByIdCache)) {
                self::$_formByIdCache[$cacheKey] = Form::find()->withoutCpIndexScope()->id($this->formId)->site('*')->unique()->status(null)->one();
            }

            $this->_form = self::$_formByIdCache[$cacheKey];
        }

        return $this->_form;
    }

    public function getSubmission(): ?Submission
    {
        if (!$this->_submission && $this->submissionId) {
            $this->_submission = Formie::$plugin->getSubmissions()->getSubmissionById((int)$this->submissionId);
        }

        return $this->_submission;
    }

    public function getNotification(): ?Notification
    {
        if (!$this->_notification && $this->notificationId) {
            $this->_notification = Formie::$plugin->getNotifications()->getNotificationById($this->notificationId);
        }

        return $this->_notification;
    }

    public function afterSave(bool $isNew): void
    {
        if (!$isNew) {
            $record = SentNotificationRecord::findOne($this->id);

            if (!$record) {
                throw new Exception('Invalid sent notification ID: ' . $this->id);
            }
        } else {
            $record = new SentNotificationRecord();
            $record->id = $this->id;
        }

        $record->title = $this->title;
        $record->formId = $this->formId;
        $record->submissionId = $this->submissionId;
        $record->notificationId = $this->notificationId;
        $record->subject = $this->subject;
        $record->to = $this->to;
        $record->cc = $this->cc;
        $record->bcc = $this->bcc;
        $record->replyTo = $this->replyTo;
        $record->replyToName = $this->replyToName;
        $record->from = $this->from;
        $record->fromName = $this->fromName;
        $record->sender = $this->sender;
        $record->body = $this->body;
        $record->htmlBody = $this->htmlBody;
        $record->info = $this->info;
        $record->success = $this->success;
        $record->message = $this->message;
        $record->dateCreated = $this->dateCreated;
        $record->dateUpdated = $this->dateUpdated;

        $record->save(false);

        parent::afterSave($isNew);
    }


    // Protected Methods
    // =========================================================================

    protected function attributeHtml(string $attribute): string
    {
        $currentUser = Craft::$app->getUser()->getIdentity();

        return match ($attribute) {
            'form' => Html::encode($this->getForm()->title ?? '-'),
            'submission' => Html::encode($this->getSubmission()->title ?? '-'),
            'notification' => Html::encode($this->getNotification()->name ?? '-'),
            'resend' => $this->canResend($currentUser) ? Html::a(Craft::t('formie', 'Resend'), '#', [
                'class' => 'btn small formsubmit js-fui-notification-modal-resend-btn',
                'data-id' => $this->id,
                'title' => Craft::t('formie', 'Resend'),
            ]) : '-',
            'preview' => $this->body ? ElementHelper::attributeHtml(StringHelper::safeTruncate($this->body, 50)) : '',
            'status' => '<span class="status ' . $this->status . '"></span>',
            default => parent::attributeHtml($attribute),
        };
    }

    protected function cpEditUrl(): ?string
    {
        return UrlHelper::cpUrl('formie/sent-notifications/edit/' . $this->id);
    }
}
