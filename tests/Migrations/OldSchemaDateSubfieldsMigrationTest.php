<?php

declare(strict_types=1);

use craft\db\Query;
use craft\helpers\Json;
use verbb\formie\fields\Date;
use verbb\formie\fields\SingleLineText;
use verbb\formie\fields\subfields\DateDate;
use verbb\formie\fields\subfields\DateTime;
use verbb\formie\helpers\Table;
use verbb\formie\migrations\m251014_000000_date_subfields;

/**
 * Formie 3 kept a field's layout on the field itself. The table that replaced it is added by a later migration, so
 * this runs against tables with their own prefix, where that one doesn't exist.
 */
function oldSchemaDateSubfieldTypes(string $displayType): array
{
    $db = Craft::$app->getDb();
    $prefix = $db->tablePrefix;
    $db->tablePrefix = 'formie3_';

    try {
        $db->createCommand()->dropTableIfExists(Table::FORMIE_FIELDS)->execute();
        $db->createCommand()->createTable(Table::FORMIE_FIELDS, [
            'id' => 'pk',
            'layoutId' => 'integer',
            'handle' => 'string',
            'type' => 'string',
            'settings' => 'text',
        ])->execute();
        $db->createCommand()->batchInsert(Table::FORMIE_FIELDS, ['layoutId', 'handle', 'type', 'settings'], [
            [1, 'when', Date::class, Json::encode(['displayType' => $displayType, 'nestedLayoutId' => 2])],
            [1, 'date', SingleLineText::class, '{}'],
            [2, 'date', SingleLineText::class, '{}'],
            [2, 'time', SingleLineText::class, '{}'],
        ])->execute();

        expect((new m251014_000000_date_subfields())->safeUp())->toBeTrue();

        return (new Query())->select(['type'])->from(Table::FORMIE_FIELDS)->orderBy(['id' => SORT_ASC])->column();
    } finally {
        $db->createCommand()->dropTableIfExists(Table::FORMIE_FIELDS)->execute();
        $db->tablePrefix = $prefix;
    }
}

it('updates date and time subfields before fields have their own layout table', function(string $displayType): void {
    // The first `date` is a field of the form's own, so it stays as it is
    expect(oldSchemaDateSubfieldTypes($displayType))->toBe([Date::class, SingleLineText::class, DateDate::class, DateTime::class]);
})->with(['calendar', 'datePicker']);

it('leaves the subfields of other date display types alone', function(): void {
    expect(oldSchemaDateSubfieldTypes('dropdowns'))->toBe([Date::class, SingleLineText::class, SingleLineText::class, SingleLineText::class]);
});
