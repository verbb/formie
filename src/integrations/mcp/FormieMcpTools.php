<?php
namespace verbb\formie\integrations\mcp;

use verbb\formie\elements\Form;
use verbb\formie\elements\Submission;
use verbb\formie\helpers\McpHelper;
use verbb\formie\helpers\Table;

use craft\db\Query;
use craft\db\Table as CraftTable;
use craft\helpers\DateTimeHelper;
use craft\helpers\Db;
use craft\mcp\McpActor;
use craft\mcp\elements\ElementAdapterRegistry;

use DateTime;

use Mcp\Capability\Attribute\McpTool;
use Mcp\Capability\Attribute\Schema;
use Mcp\Exception\ToolCallException;
use Mcp\Schema\ToolAnnotations;

/**
 * Formie tools for Craft's MCP server (Craft 5.12.1+). Forms and submissions themselves are read through
 * the `elements_*` tools via FormMcpAdapter and SubmissionMcpAdapter.
 */
class FormieMcpTools
{
    // Constants
    // =========================================================================

    public const MAX_TRIAGE_LIMIT = 100;


    // Public Methods
    // =========================================================================

    public function __construct(
        private McpActor $_actor,
        private ElementAdapterRegistry $_adapters,
    ) {
    }

    #[McpTool(
        name: 'formie_forms_list',
        description: 'Lists the Formie forms you can view, or whose submissions you can view, with the IDs and handles the other Formie tools take and what you can do with each form’s submissions.',
        annotations: new ToolAnnotations(readOnlyHint: true),
    )]
    public function listForms(
        #[Schema(description: 'Include each form’s field handles, labels and types, including fields inside Group and Repeater fields.')]
        bool $withFields = false,
    ): array {
        $forms = [];

        foreach (McpHelper::getFormAccess($this->_actor->user()) as $access) {
            /* @var Form $form */
            $form = $access['form'];
            $row = [
                'id' => $form->id,
                'handle' => $form->handle,
                'title' => $form->title,
                'status' => $form->getStatus(),
                'groupHandle' => $form->getGroup()?->handle,
                'canViewForm' => $access['canViewForm'],
                'canViewSubmissions' => $access['canViewSubmissions'],
                'canSaveSubmissions' => $access['canSaveSubmissions'],
                'canDeleteSubmissions' => $access['canDeleteSubmissions'],
            ];

            if ($withFields) {
                $row['fields'] = McpHelper::describeFields($form->getFields());
            }

            $forms[] = $row;
        }

        return ['forms' => $forms];
    }

    #[McpTool(
        name: 'formie_submissions_summary',
        description: 'Counts submissions for each form whose submissions you can view, on the sites you can edit, optionally within a date range. total counts every submission, complete excludes spam and incomplete ones, incomplete excludes spam, and spam includes incomplete spam. Deleted submissions aren’t counted.',
        annotations: new ToolAnnotations(readOnlyHint: true),
    )]
    public function submissionsSummary(
        #[Schema(description: 'Form handle, or form ID as a string. Omit for every form.')]
        ?string $form = null,
        #[Schema(description: 'Only count submissions made on or after this date or date and time, such as 2026-11-01.')]
        ?string $after = null,
        #[Schema(description: 'Only count submissions made before this date or date and time, such as 2026-12-01.')]
        ?string $before = null,
    ): array {
        $forms = $this->_submissionForms($form);
        $siteIds = McpHelper::getEditableSiteIds($this->_actor->user());
        $afterDate = $this->_date($after, 'after');
        $beforeDate = $this->_date($before, 'before');
        $empty = ['total' => 0, 'complete' => 0, 'incomplete' => 0, 'spam' => 0];
        $counts = array_fill_keys(array_keys($forms), $empty);

        // One grouped count across every form, rather than a query per form and state.
        $query = (new Query())
            ->select(['formId' => 's.formId', 'isSpam' => 's.isSpam', 'isIncomplete' => 's.isIncomplete', 'count' => 'COUNT(*)'])
            ->from(['s' => Table::FORMIE_SUBMISSIONS])
            ->innerJoin(['e' => CraftTable::ELEMENTS], '[[e.id]] = [[s.id]]')
            ->where(['e.dateDeleted' => null, 's.formId' => array_keys($forms)])
            ->groupBy(['s.formId', 's.isSpam', 's.isIncomplete']);

        // A submission belongs to one site, and Craft only shows it to users who can edit that site.
        if ($siteIds !== null) {
            $query
                ->innerJoin(['es' => CraftTable::ELEMENTS_SITES], '[[es.elementId]] = [[s.id]]')
                ->andWhere(['es.siteId' => $siteIds]);
        }

        if ($afterDate) {
            $query->andWhere(Db::parseDateParam('s.dateCreated', $afterDate, '>='));
        }

        if ($beforeDate) {
            $query->andWhere(Db::parseDateParam('s.dateCreated', $beforeDate, '<'));
        }

        foreach ($query->all() as $row) {
            $formId = (int)$row['formId'];
            $count = (int)$row['count'];
            $state = match (true) {
                (bool)$row['isSpam'] => 'spam',
                (bool)$row['isIncomplete'] => 'incomplete',
                default => 'complete',
            };

            $counts[$formId]['total'] += $count;
            $counts[$formId][$state] += $count;
        }

        $totals = $empty;
        $rows = [];

        foreach ($forms as $formId => $formElement) {
            foreach ($counts[$formId] as $key => $count) {
                $totals[$key] += $count;
            }

            $rows[] = [
                'id' => $formId,
                'handle' => $formElement->handle,
                'title' => $formElement->title,
                ...$counts[$formId],
            ];
        }

        return [
            'after' => $afterDate ? DateTimeHelper::toIso8601($afterDate) : null,
            'before' => $beforeDate ? DateTimeHelper::toIso8601($beforeDate) : null,
            'totals' => $totals,
            'forms' => $rows,
        ];
    }

    #[McpTool(
        name: 'formie_spam_triage',
        description: 'Lists spam submissions you can view, newest first, with their spam reasons and field values, so you can review them. Mark one as not spam with elements_update (type formie-submissions, attributes {"isSpam": false}), or delete it with elements_delete. Marking a submission as not spam doesn’t send its notifications or run its integrations.',
        annotations: new ToolAnnotations(readOnlyHint: true),
    )]
    public function spamTriage(
        #[Schema(description: 'Form handle, or form ID as a string. Omit for every form.')]
        ?string $form = null,
        #[Schema(description: 'Only include submissions made on or after this date or date and time, such as 2026-11-01.')]
        ?string $after = null,
        #[Schema(description: 'Only include submissions made before this date or date and time, such as 2026-12-01.')]
        ?string $before = null,
        #[Schema(minimum: 1, maximum: self::MAX_TRIAGE_LIMIT, description: 'Maximum number of submissions to return.')]
        int $limit = 20,
        #[Schema(minimum: 0, description: 'Number of submissions to skip.')]
        int $offset = 0,
    ): array {
        $limit = max(1, min($limit, self::MAX_TRIAGE_LIMIT));
        $offset = max(0, $offset);
        $afterDate = $this->_date($after, 'after');
        $beforeDate = $this->_date($before, 'before');

        // status(null) also clears the spam and incomplete filters, so set those afterwards.
        $query = Submission::find()
            ->status(null)
            ->isSpam(true)
            ->isIncomplete(null)
            ->formId(array_keys($this->_submissionForms($form)))
            ->orderBy(['elements.dateCreated' => SORT_DESC, 'elements.id' => SORT_DESC]);

        if ($afterDate) {
            $query->after($afterDate);
        }

        if ($beforeDate) {
            $query->before($beforeDate);
        }

        if (($siteIds = McpHelper::getEditableSiteIds($this->_actor->user())) !== null) {
            $query->andWhere(['elements_sites.siteId' => $siteIds]);
        }

        $total = (int)(clone $query)->count();
        $submissions = $query->offset($offset)->limit($limit + 1)->all();
        $adapter = $this->_adapters->find(SubmissionMcpAdapter::handle());

        return [
            'total' => $total,
            'limit' => $limit,
            'offset' => $offset,
            'nextOffset' => count($submissions) > $limit ? $offset + $limit : null,
            'submissions' => array_map(fn(Submission $submission) => $adapter->serialize($submission), array_slice($submissions, 0, $limit)),
        ];
    }


    // Private Methods
    // =========================================================================

    /**
     * Returns the forms, keyed by ID, whose submissions the user can view, or the one form a handle or ID names.
     */
    private function _submissionForms(?string $form): array
    {
        $forms = [];

        foreach (McpHelper::getFormAccess($this->_actor->user()) as $formId => $access) {
            if ($access['canViewSubmissions']) {
                $forms[$formId] = $access['form'];
            }
        }

        if ($form === null || $form === '') {
            return $forms;
        }

        foreach ($forms as $formId => $formElement) {
            if ($formElement->handle === $form || (ctype_digit($form) && $formId === (int)$form)) {
                return [$formId => $formElement];
            }
        }

        throw new ToolCallException("No form “{$form}” exists whose submissions you can view.");
    }

    private function _date(?string $value, string $name): ?DateTime
    {
        if ($value === null || $value === '') {
            return null;
        }

        $date = DateTimeHelper::toDateTime($value);

        if (!$date) {
            throw new ToolCallException("“{$value}” isn’t a valid {$name} date. Use a date such as 2026-11-01.");
        }

        return $date;
    }
}
