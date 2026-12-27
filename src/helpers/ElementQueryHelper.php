<?php
namespace verbb\formie\helpers;

use craft\base\ElementInterface;
use craft\elements\db\ElementQueryInterface;

use Generator;

/**
 * @internal
 */
class ElementQueryHelper
{
    // Static Methods
    // =========================================================================

    /**
     * Yields every element the query matches, in the query's order, loading a batch of elements at a time.
     *
     * Unlike `Db::each()`, this doesn't hold every matching row in memory when the connection is buffered.
     * Only the IDs are fetched up front, and each batch is loaded again by ID with the query's other criteria,
     * so an element that stops matching before its batch is loaded (deleted along with an earlier one, say)
     * is skipped. Elements are keyed by ID within a batch, so use it with a query that returns each element once, such
     * as one for a single site or a `unique()` one.
     *
     * @return Generator<ElementInterface>
     */
    public static function eachById(ElementQueryInterface $query, int $batchSize = 100): Generator
    {
        foreach (array_chunk($query->ids(), $batchSize) as $batchIds) {
            $elements = (clone $query)
                ->id($batchIds)
                ->limit(null)
                ->offset(null)
                ->indexBy('id')
                ->all();

            foreach ($batchIds as $elementId) {
                if (isset($elements[$elementId])) {
                    yield $elements[$elementId];
                }
            }
        }
    }
}
