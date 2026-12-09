<?php

use craft\db\Query;
use craft\db\Table;
use craft\helpers\Db;
use yii\db\Schema;
use verbb\formie\elements\Submission;

it('limits submission field search keywords to what the search index column holds', function(): void {
    // Words past MySQL's 65,535-byte TEXT column, with lengths that leave the cut part-way through one.
    mt_srand(3193);
    $words = [];

    while (strlen(implode(' ', $words)) < 100000) {
        $length = mt_rand(3, 12);
        $word = '';

        for ($i = 0; $i < $length; $i++) {
            $word .= chr(mt_rand(97, 122));
        }

        $words[] = $word;
    }

    $description = implode(' ', $words);
    // Multibyte words past the limit (Craft keeps these as they are), so the cut has to keep valid UTF-8 and whole words.
    $notes = trim(str_repeat('日本語 ', 25000));

    $form = formie()
        ->form(['title' => 'Search Keyword Limit'])
        ->singleLineTextField('fullName')
        ->multiLineTextField('description')
        ->multiLineTextField('notes')
        ->create();

    // A console save indexes straight away, through the same `Search::indexElementAttributes()` as Craft's queued job.
    $submission = formie()->submission($form)->with([
        'fullName' => 'Guest signer',
        'description' => $description,
        'notes' => $notes,
    ])->save();

    $rows = [];

    foreach ($submission->getFields() as $field) {
        $rows[$field->handle] = (new Query())
            ->select(['keywords'])
            ->from(Table::SEARCHINDEX)
            ->where(['elementId' => $submission->id, 'attribute' => 'field', 'fieldId' => $field->id])
            ->scalar();
    }

    $maxSize = Craft::$app->getDb()->getIsPgsql()
        ? Craft::$app->getSearch()->maxPostgresKeywordLength
        : Db::getTextualColumnStorageCapacity(Schema::TYPE_TEXT);

    expect($rows['fullName'])->toBe(' guest signer ');

    foreach (['description', 'notes'] as $handle) {
        expect(strlen($rows[$handle]))->toBeLessThanOrEqual($maxSize)
            ->and(strlen($rows[$handle]))->toBeGreaterThan((int)($maxSize * 0.9))
            ->and(mb_check_encoding($rows[$handle], 'UTF-8'))->toBeTrue()
            ->and($rows[$handle])->toStartWith(' ')
            ->and($rows[$handle])->toEndWith(' ');
    }

    // Whole words from the start of the value, with none cut in half.
    expect(str_starts_with(" $description ", $rows['description']))->toBeTrue()
        ->and(array_unique(explode(' ', trim($rows['notes']))))->toBe(['日本語']);

    // Craft's own attribute rows are written once Formie's field rows no longer fail.
    expect(Submission::find()->form($form)->search('signer')->ids())->toBe([$submission->id]);
});
