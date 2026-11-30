<?php
namespace verbb\formie\elements\db;

use verbb\formie\Formie;
use verbb\formie\elements\Form;
use verbb\formie\elements\SentNotification;
use verbb\formie\helpers\McpHelper;
use verbb\formie\helpers\Table;

use Craft;
use craft\db\Query;
use craft\elements\db\ElementQuery;
use craft\helpers\Db;
use craft\web\Application as WebApplication;

class SentNotificationQuery extends ElementQuery
{
    // Properties
    // =========================================================================

    public mixed $id = null;
    public mixed $formId = null;
    public mixed $submissionId = null;
    public mixed $notificationId = null;

    protected array $defaultOrderBy = ['elements.dateCreated' => SORT_DESC];


    // Public Methods
    // =========================================================================

    public function form(Form|string|null $value): static
    {
        if ($value instanceof Form) {
            $this->formId = $value->id;
        } elseif ($value !== null) {
            $this->formId = (new Query())
                ->select(['id'])
                ->from([Table::FORMIE_FORMS])
                ->where(Db::parseParam('handle', $value))
                ->scalar();
        } else {
            $this->formId = null;
        }

        return $this;
    }

    public function formId($value): static
    {
        $this->formId = $value;

        return $this;
    }

    public function submissionId($value): static
    {
        $this->submissionId = $value;

        return $this;
    }

    public function notificationId($value): static
    {
        $this->notificationId = $value;

        return $this;
    }

    public function status(array|string|null $value): static
    {
        return parent::status($value);
    }


    // Protected Methods
    // =========================================================================

    protected function beforePrepare(): bool
    {
        $this->joinElementTable('formie_sentnotifications');

        $this->query->select([
            'formie_sentnotifications.id',
            'formie_sentnotifications.title',
            'formie_sentnotifications.formId',
            'formie_sentnotifications.submissionId',
            'formie_sentnotifications.notificationId',
            'formie_sentnotifications.subject',
            'formie_sentnotifications.to',
            'formie_sentnotifications.cc',
            'formie_sentnotifications.bcc',
            'formie_sentnotifications.replyTo',
            'formie_sentnotifications.replyToName',
            'formie_sentnotifications.from',
            'formie_sentnotifications.fromName',
            'formie_sentnotifications.sender',
            'formie_sentnotifications.body',
            'formie_sentnotifications.htmlBody',
            'formie_sentnotifications.info',
            'formie_sentnotifications.success',
            'formie_sentnotifications.message',
            'formie_sentnotifications.dateCreated',
            'formie_sentnotifications.dateUpdated',
        ]);

        if ($this->formId) {
            $this->subQuery->andWhere(Db::parseParam('formie_sentnotifications.formId', $this->formId));
        }

        $this->_applyElementIndexPermissionScope();

        if ($this->submissionId) {
            $this->subQuery->andWhere(Db::parseParam('formie_sentnotifications.submissionId', $this->submissionId));
        }

        if ($this->notificationId) {
            $this->subQuery->andWhere(Db::parseParam('formie_sentnotifications.notificationId', $this->notificationId));
        }

        return parent::beforePrepare();
    }

    protected function statusCondition(string $status): mixed
    {
        return match ($status) {
            SentNotification::STATUS_SUCCESS => [
                'formie_sentnotifications.success' => true,
            ],
            SentNotification::STATUS_FAILED => [
                'formie_sentnotifications.success' => false,
            ],
            default => parent::statusCondition($status),
        };
    }


    // Private Methods
    // =========================================================================

    private function _applyElementIndexPermissionScope(): void
    {
        // Craft's MCP tools page queries before checking each element, so they need the same scope.
        if (!McpHelper::isMcpRequest() && (!(Craft::$app instanceof WebApplication) || Craft::$app->controller?->getUniqueId() !== 'element-indexes')) {
            return;
        }

        $allowedFormIds = Formie::$plugin->getPermissions()->getViewableSentNotificationFormIds(Craft::$app->getUser()->getIdentity());

        if ($allowedFormIds !== null) {
            // An empty list builds a false condition on every engine, unlike a bound boolean.
            $this->subQuery->andWhere(['formie_sentnotifications.formId' => $allowedFormIds]);
        }
    }
}
