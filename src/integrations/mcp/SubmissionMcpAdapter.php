<?php
namespace verbb\formie\integrations\mcp;

use verbb\formie\Formie;
use verbb\formie\base\Field;
use verbb\formie\elements\Submission;
use verbb\formie\helpers\McpHelper;

use Craft;
use craft\base\ElementInterface;
use craft\elements\db\ElementQueryInterface;
use craft\elements\User;
use craft\mcp\ElementQueryCriteria;
use craft\mcp\elements\BaseElementAdapter;

use Mcp\Exception\ToolCallException;

/**
 * Exposes submissions through Craft's `elements_*` MCP tools (Craft 5.12.1+). Clients can read submissions,
 * mark them as spam or not spam, and delete or restore them, following Formie's per-form permissions.
 */
class SubmissionMcpAdapter extends BaseElementAdapter
{
    // Constants
    // =========================================================================

    // The placeholder Formie's exports use for encrypted values this environment can't decrypt.
    public const ENCRYPTED_PLACEHOLDER = '[encrypted: unavailable]';


    // Static Methods
    // =========================================================================

    public static function handle(): string
    {
        return 'formie-submissions';
    }

    public static function elementType(): string
    {
        return Submission::class;
    }

    /**
     * Returns the attributes MCP shows for a submission, wherever Craft serializes one. Craft's default is every
     * attribute, which includes the submission's metadata (such as tracking cookies) and its form snapshot.
     */
    public static function data(Submission $submission, bool $public = false): array
    {
        // Submissions are never public content, even if an admin adds them to Craft's public server.
        if ($public) {
            return ['type' => Submission::class, 'id' => $submission->id];
        }

        return [
            'type' => Submission::class,
            ...$submission->toArray(['id', 'uid', 'title', 'siteId', 'formId', 'statusId', 'userId', 'isIncomplete', 'isSpam', 'spamReason', 'spamClass', 'ipAddress', 'dateCreated', 'dateUpdated', 'dateDeleted']),
            'formHandle' => $submission->getFormHandle(),
            'status' => $submission->getStatus(),
        ];
    }

    /**
     * Returns the handles of the submission's own field values, which MCP output keeps alongside its attributes.
     */
    public static function fieldHandles(Submission $submission): array
    {
        $handles = [];

        foreach ($submission->getFields() as $field) {
            if ($field instanceof Field && !$field->getIsCosmetic()) {
                $handles[] = $field->handle;
            }
        }

        return $handles;
    }


    // Public Methods
    // =========================================================================

    public function listQuery(User $actor): ElementQueryInterface
    {
        $query = Submission::find()->orderBy('elements.id');
        $formIds = Formie::$plugin->getPermissions()->getViewableSubmissionFormIds($actor);
        $siteIds = McpHelper::getEditableSiteIds($actor);

        // Page only submissions the user can view, so the next offset doesn't count the others.
        if ($formIds !== null) {
            $query->andWhere(['formie_submissions.formId' => $formIds]);
        }

        if ($siteIds !== null) {
            $query->andWhere(['elements_sites.siteId' => $siteIds]);
        }

        return $query;
    }

    public function serialize(ElementInterface $element, ?array $fields = null, bool $summary = false): array
    {
        /* @var Submission $element */
        $data = self::data($element) + $this->_fieldValues($element, $fields);

        // Formie fields aren't Craft custom fields, so Craft's serializer only adds its event and null filtering.
        return $this->elementSerializer->serialize($element, data: $data, fields: [], filterNulls: false);
    }

    public function fieldSchemaElement(?ElementInterface $element, array $context, User $actor): ElementInterface
    {
        throw new ToolCallException('Submission field values are read-only over MCP.');
    }


    // Protected Methods
    // =========================================================================

    protected function criteriaProperties(): array
    {
        return [
            'formId' => [...ElementQueryCriteria::IntegerOrIntegersSchema, 'description' => 'Form ID or IDs. Find them with formie_forms_list.'],
            'isSpam' => ['type' => ['boolean', 'null'], 'description' => 'true returns spam, false (the default) excludes it, and null includes both.'],
            'isIncomplete' => ['type' => ['boolean', 'null'], 'description' => 'true returns incomplete submissions, false (the default) excludes them, and null includes both.'],
            'statusId' => [...ElementQueryCriteria::IntegerOrIntegersSchema, 'description' => 'Submission status ID or IDs.'],
            'userId' => [...ElementQueryCriteria::IntegerOrIntegersSchema, 'description' => 'ID of the user who made the submission.'],
            'after' => ['type' => 'string', 'description' => 'Submissions made on or after this date, such as 2026-11-01.'],
            'before' => ['type' => 'string', 'description' => 'Submissions made before this date, such as 2026-12-01.'],
        ];
    }

    protected function updateAttributesSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'isSpam' => ['type' => 'boolean', 'description' => 'Whether the submission is spam.'],
            ],
            'additionalProperties' => false,
        ];
    }

    protected function notes(): array
    {
        return [
            'Submission field values appear by field handle. Pass fields: null to elements_list for every value, or a list of handles. Find handles with elements_get on the formie-forms type.',
            'Elements in field values, such as uploaded files and related entries, are summarized and only included when you can view them. Passwords are masked, and signatures show whether the submitter signed.',
            'elements_update only changes isSpam. Marking a submission as not spam doesn’t send its notifications or run its integrations. Use the control panel for that.',
            'Submission field values can’t be changed over MCP.',
        ];
    }

    protected function findQuery(): ElementQueryInterface
    {
        // Spam and incomplete submissions are excluded by default, but can still be loaded by ID.
        return Submission::find()->status(null);
    }

    protected function populate(ElementInterface $element, array $attributes, array $fields, User $actor): void
    {
        if ($fields !== []) {
            throw new ToolCallException('Submission field values can’t be changed over MCP.');
        }

        parent::populate($element, $attributes, [], $actor);
    }

    protected function saveElement(ElementInterface $element, User $actor): ElementInterface
    {
        // Matches the Set Status spam actions on the submissions index. A spam submission may never have
        // passed live validation, so it's saved in the default scenario, and nothing is dispatched.
        if (!Craft::$app->getElements()->saveElement($element)) {
            throw $this->saveFailed($element);
        }

        return $element;
    }


    // Private Methods
    // =========================================================================

    private function _fieldValues(Submission $submission, ?array $handles): array
    {
        if ($handles === []) {
            return [];
        }

        $locked = $submission->getLockedContent();
        $values = [];

        foreach ($submission->getFields() as $field) {
            if (!$field instanceof Field || $field->getIsCosmetic() || ($handles !== null && !in_array($field->handle, $handles, true))) {
                continue;
            }

            if (isset($locked[$field->uid])) {
                $values[$field->handle] = self::ENCRYPTED_PLACEHOLDER;

                continue;
            }

            $values[$field->handle] = $field->getValueForMcp($submission->getFieldValue($field->handle), $submission);
        }

        // Summarizes elements and element queries anywhere in the values, leaving out those the user can't view.
        return $this->elementSerializer->serializeNestedValue($values);
    }
}
