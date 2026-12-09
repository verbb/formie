<?php

use craft\db\Query;
use craft\db\Table;
use craft\helpers\Db;
use yii\db\Schema;
use verbb\formie\elements\Submission;

it('limits submission field search keywords to what the search index column holds', function(): void {
    // A detailed signature is stored as a base64 PNG data URI well past MySQL's 65,535-byte TEXT column.
    mt_srand(3193);
    $bytes = '';

    for ($i = 0; $i < 90000; $i++) {
        $bytes .= chr(mt_rand(0, 255));
    }

    $signature = 'data:image/png;base64,' . base64_encode($bytes);
    // Multibyte words past the limit (Craft keeps these as they are), so the cut has to keep valid UTF-8 and whole words.
    $notes = trim(str_repeat('日本語 ', 25000));

    $form = formie()
        ->form(['title' => 'Search Keyword Limit'])
        ->singleLineTextField('fullName')
        ->signatureField('signature')
        ->multiLineTextField('notes')
        ->create();

    // A console save indexes straight away, through the same `Search::indexElementAttributes()` as Craft's queued job.
    $submission = formie()->submission($form)->with([
        'fullName' => 'Guest signer',
        'signature' => $signature,
        'notes' => $notes,
    ])->save();

    $rows = (new Query())
        ->select(['fieldId', 'keywords'])
        ->from(Table::SEARCHINDEX)
        ->where(['elementId' => $submission->id, 'attribute' => 'field'])
        ->pairs();

    $fieldIds = [];

    foreach ($submission->getFields() as $submissionField) {
        $fieldIds[$submissionField->handle] = (int)$submissionField->id;
    }

    $field = static fn(string $handle): int => $fieldIds[$handle];
    $maxSize = Craft::$app->getDb()->getIsPgsql()
        ? Craft::$app->getSearch()->maxPostgresKeywordLength
        : Db::getTextualColumnStorageCapacity(Schema::TYPE_TEXT);

    expect($rows[$field('fullName')])->toBe(' guest signer ');

    foreach (['signature', 'notes'] as $handle) {
        $keywords = $rows[$field($handle)];

        expect(strlen($keywords))->toBeLessThanOrEqual($maxSize)
            ->and(mb_check_encoding($keywords, 'UTF-8'))->toBeTrue()
            ->and($keywords)->toStartWith(' ')
            ->and($keywords)->toEndWith(' ');
    }

    expect($rows[$field('signature')])->toStartWith(' data image png base64 ')
        ->and(array_unique(explode(' ', trim($rows[$field('notes')]))))->toBe(['日本語']);

    // Craft's own attribute rows are written once Formie's field rows no longer fail.
    expect(Submission::find()->search('signer')->ids())->toBe([$submission->id]);
});
