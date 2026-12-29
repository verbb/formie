<?php
namespace verbb\formie\elements\db;

use verbb\formie\Formie;
use verbb\formie\helpers\McpHelper;
use verbb\formie\helpers\Table;
use verbb\formie\models\FormGroup;
use verbb\formie\models\FormTemplate;

use Craft;
use craft\db\Query;
use craft\elements\db\ElementQuery;
use craft\enums\CmsEdition;
use craft\helpers\Cp;
use craft\helpers\Db;

class FormQuery extends ElementQuery
{
    // Properties
    // =========================================================================

    public mixed $handle = null;
    public mixed $layoutId = null;
    public mixed $templateId = null;
    public mixed $groupId = null;
    public mixed $formStatusId = null;
    public mixed $pageCount = null;

    protected array $defaultOrderBy = ['elements.dateCreated' => SORT_DESC];

    private bool $_skipCpIndexScope = false;
    private mixed $_requestedSiteId = null;


    // Public Methods
    // =========================================================================

    public function handle($value): static
    {
        $this->handle = $value;

        return $this;
    }

    public function layoutId($value): static
    {
        $this->layoutId = $value;

        return $this;
    }

    public function template($value): static
    {
        if ($value instanceof FormTemplate) {
            $this->templateId = $value->id;
        } elseif ($value !== null) {
            $this->templateId = (new Query())
                ->select(['id'])
                ->from([Table::FORMIE_FORM_TEMPLATES])
                ->where(Db::parseParam('handle', $value))
                ->column();
        } else {
            $this->templateId = null;
        }

        return $this;
    }

    public function templateId($value): static
    {
        $this->templateId = $value;

        return $this;
    }

    public function group($value): static
    {
        if ($value instanceof FormGroup) {
            $this->groupId = $value->id;
        } elseif ($value !== null) {
            $groups = Formie::$plugin->getFormGroups();
            $group = $groups->getGroupByHandle((string)$value)
                ?? $groups->getGroupByUid((string)$value);
            $this->groupId = $group?->id;
        } else {
            $this->groupId = null;
        }

        return $this;
    }

    public function groupId($value): static
    {
        $this->groupId = $value;

        return $this;
    }

    public function formStatusId($value): static
    {
        if ($value !== null && $value !== ':empty:') {
            $formStatuses = Formie::$plugin->getFormStatuses();
            $resolved = $formStatuses->resolveStatusIdParam($value);
            $this->formStatusId = $resolved ?? $value;
        } else {
            $this->formStatusId = $value;
        }

        return $this;
    }

    public function pageCount($value): static
    {
        $this->pageCount = $value;

        return $this;
    }

    /** @internal Apply authorized shared configuration independently of CP index visibility. */
    public function forProjectConfig(): static
    {
        return $this->withoutCpIndexScope();
    }

    /** @internal Callers must authorize access independently of the CP form index. */
    public function withoutCpIndexScope(): static
    {
        $this->_skipCpIndexScope = true;

        return $this;
    }

    public function prepare($builder): Query
    {
        // Form content is shared, but availability still uses elements_sites.
        // Craft otherwise replaces this criterion because Form is not localized.
        $this->_requestedSiteId = $this->siteId;

        return parent::prepare($builder);
    }

    public function count($q = '*', $db = null): bool|int|string|null
    {
        // Craft counts forms to name its own jobs for them, such as a queued resave, where an error would stop the rest of
        // the queue. Forms can’t be loaded while Formie is disabled, so the job itself still fails and can be retried.
        if (!Formie::$plugin) {
            return 0;
        }

        return parent::count($q, $db);
    }


    // Protected Methods
    // =========================================================================

    protected function beforePrepare(): bool
    {
        $this->joinElementTable('formie_forms');

        $formColumns = [
            'formie_forms.id',
            'formie_forms.handle',
            'formie_forms.settings',
            'formie_forms.layoutId',
            'formie_forms.templateId',
            'formie_forms.redirectEntryId',
            'formie_forms.redirectEntrySiteId',
            'formie_forms.defaultStatusId',
            'formie_forms.dataRetention',
            'formie_forms.dataRetentionValue',
            'formie_forms.userDeletedAction',
            'formie_forms.fileUploadsAction',
            'formie_forms.createdById',
            'formie_forms.updatedById',
            'formie_forms.groupId',
            'formie_forms.formStatusId',
            'formie_forms.sourceSiteId',
        ];

        $this->query->select($formColumns);

        $pageQuery = (new Query())
            ->select(['COUNT(*)'])
            ->from(['pages' => Table::FORMIE_FIELD_LAYOUT_PAGES])
            ->where('[[pages.layoutId]] = [[formie_forms.layoutId]]');

        $this->subQuery->addSelect(['pageCount' => $pageQuery]);

        if ($this->handle) {
            $this->subQuery->andWhere(Db::parseParam('formie_forms.handle', $this->handle));
        }

        if ($this->layoutId) {
            $this->subQuery->andWhere(Db::parseParam('formie_forms.layoutId', $this->layoutId));
        }

        if ($this->templateId) {
            $this->subQuery->andWhere(Db::parseParam('formie_forms.templateId', $this->templateId));
        }

        if ($this->groupId !== null) {
            if ($this->groupId === ':empty:') {
                $this->subQuery->andWhere(['formie_forms.groupId' => null]);
            } else {
                $this->subQuery->andWhere(Db::parseParam('formie_forms.groupId', $this->groupId));
            }
        }

        if ($this->formStatusId !== null) {
            if ($this->formStatusId === ':empty:') {
                $this->subQuery->andWhere(['formie_forms.formStatusId' => null]);
            } elseif ($this->formStatusId === false) {
                // An unresolved status matches nothing. PostgreSQL rejects a boolean for this integer column.
                $this->subQuery->andWhere(['formie_forms.formStatusId' => []]);
            } else {
                $this->subQuery->andWhere(Db::parseParam('formie_forms.formStatusId', $this->formStatusId));
            }
        }

        if ($this->pageCount) {
            $this->query->andWhere(Db::parseParam('pageCount', $this->pageCount));
        }

        // Scope CP form indexes to the forms the current user can view or manage. GraphQL requests
        // are authorized by their schema, including token requests sent to a CP action URL. Craft's MCP
        // tools page queries before checking each form, wherever their endpoint is, so they're scoped too.
        $scopedRequest = (Craft::$app->getRequest()->getIsCpRequest() && !$this->_isGraphqlRequest()) || McpHelper::isMcpRequest();

        if (!$this->_skipCpIndexScope && $scopedRequest && Craft::$app->edition !== CmsEdition::Solo) {
            $accessibleFormIds = Formie::$plugin->getPermissions()->getAccessibleFormIds(Craft::$app->getUser()->getIdentity());

            if ($accessibleFormIds !== null) {
                // An empty list builds a false condition on every engine, unlike a bound boolean.
                $this->subQuery->andWhere(['formie_forms.id' => $accessibleFormIds]);
            }
        }

        if (!parent::beforePrepare()) {
            return false;
        }

        if (Formie::$plugin->getFormSitePropagation()->isEnabled()) {
            // Group availability applies independently of optional form statuses.
            // Maintenance callers can explicitly include disabled rows with status(null).
            if ($this->status) {
                $this->subQuery->andWhere(['elements_sites.enabled' => true]);
            }

            $this->siteId = $this->_requestedSiteId ?? Craft::$app->getSites()->getCurrentSite()->id;

            if ($this->siteId === '*') {
                $this->siteId = Craft::$app->getSites()->getAllSiteIds();
            }

            if ($this->_requestedSiteId === null && !$this->_skipCpIndexScope && Craft::$app->getRequest()->getIsCpRequest()) {
                $siteId = $this->_resolveIndexSiteId();

                if ($siteId !== null) {
                    $this->siteId = $siteId;
                }
            }
        }

        return true;
    }

    protected function statusCondition(string $status): mixed
    {
        $formStatuses = Formie::$plugin->getFormStatuses();

        if (!$formStatuses->hasConfiguredStatuses()) {
            return parent::statusCondition($status);
        }

        $statusId = $formStatuses->resolveStatusId($status);

        if ($statusId) {
            $defaultStatusId = $formStatuses->getDefaultStatus()?->id;

            if ($defaultStatusId && (int)$defaultStatusId === (int)$statusId) {
                return [
                    'or',
                    ['formie_forms.formStatusId' => null],
                    ['formie_forms.formStatusId' => $statusId],
                ];
            }

            return ['formie_forms.formStatusId' => $statusId];
        }

        return parent::statusCondition($status);
    }


    // Private Methods
    // =========================================================================

    private function _isGraphqlRequest(): bool
    {
        return Craft::$app->controller?->getUniqueId() === 'graphql';
    }

    private function _resolveIndexSiteId(): ?int
    {
        $requestedSite = Cp::requestedSite();

        if ($requestedSite) {
            return (int)$requestedSite->id;
        }

        $siteId = $this->siteId;

        if (is_array($siteId)) {
            $siteId = reset($siteId) ?: null;
        }

        if ($siteId && $siteId !== '*' && is_numeric($siteId)) {
            return (int)$siteId;
        }

        return null;
    }
}
