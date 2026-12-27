<?php
namespace verbb\formie\services;

use verbb\formie\elements\Submission;
use verbb\formie\helpers\Table;

use Craft;
use craft\base\Component;
use craft\base\ElementInterface;
use craft\db\Query;
use craft\helpers\Db;

class Relations extends Component
{
    // Public Methods
    // =========================================================================

    public function getRelations(Submission $submission): array
    {
        $elements = [];

        $relations = (new Query())
            ->from([Table::FORMIE_RELATIONS])
            ->where(['targetId' => $submission->id])
            ->all();

        foreach ($relations as $relation) {
            $element = Craft::$app->getElements()->getElementById($relation['sourceId'], $relation['type'], $relation['sourceSiteId']);

            if ($element) {
                $elements[] = $element;
            }
        }

        return $elements;
    }

    public function getSubmissionRelations(ElementInterface $element): array
    {
        $elements = [];

        $relations = (new Query())
            ->from([Table::FORMIE_RELATIONS])
            ->where(['sourceId' => $element->id, 'sourceSiteId' => $element->siteId])
            ->all();

        if (!$relations) {
            return $elements;
        }

        // Load the related submissions with the criteria `getElementById()` uses, rather than one query per relation.
        // Batches of up to 100 IDs keep Craft's per-element cache tags, and the fixed order populates them in the
        // relation rows' order.
        $submissions = [];
        $ids = array_values(array_unique(array_map(static fn(array $relation): int => (int)$relation['targetId'], $relations)));

        foreach (array_chunk($ids, 100) as $batch) {
            $query = Submission::find()
                ->id($batch)
                ->fixedOrder()
                ->siteId(null)
                ->status(null)
                ->drafts(null)
                ->provisionalDrafts(null)
                ->revisions(null);

            foreach ($query->all() as $submission) {
                // Each submission stands alone, as it did when loaded by ID, with no previous or next element.
                $submission->elementQueryResult = [$submission];
                $submission->setPrev(false);
                $submission->setNext(false);
                $submissions[$submission->id] = $submission;
            }
        }

        $returnedIds = [];

        foreach ($relations as $relation) {
            $targetId = (int)$relation['targetId'];
            $submission = $submissions[$targetId] ?? null;

            // A repeated relation row gets its own instance, as it did when every row was loaded by ID.
            if ($submission && isset($returnedIds[$targetId])) {
                $submission = Craft::$app->getElements()->getElementById($targetId, Submission::class);
            }

            if ($submission) {
                $returnedIds[$targetId] = true;
                $elements[] = $submission;
            }
        }

        return $elements;
    }

    public function saveRelations(Submission $submission): void
    {
        $form = $submission->getForm();

        if (!$form) {
            return;
        }

        $relations = $form->getRelationsFromRequest();

        if (!$relations) {
            return;
        }

        $db = Craft::$app->getDb();
        $values = [];

        // Keep relations fresh
        Db::delete(Table::FORMIE_RELATIONS, ['targetId' => $submission->id], [], $db);

        foreach ($relations as $relation) {
            // The same element can be related more than once, but it's stored once per site.
            $values[$relation['id'] . ':' . $relation['siteId']] = [
                $relation['type'],
                $relation['id'],
                $relation['siteId'],
                $submission->id,
            ];
        }

        Db::batchInsert(Table::FORMIE_RELATIONS, ['type', 'sourceId', 'sourceSiteId', 'targetId'], array_values($values), $db);
    }
}
