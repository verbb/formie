<?php

use craft\db\Query;
use craft\db\Table;
use verbb\formie\elements\Submission;

it('leaves a Signature’s image data out of the search index', function(): void {
    $signature = 'data:image/png;base64,' . base64_encode(random_bytes(2000));

    $form = formie()
        ->form(['title' => 'Signature Search Keywords'])
        ->singleLineTextField('fullName')
        ->signatureField('signature')
        ->create();

    // A console save indexes straight away, through the same `Search::indexElementAttributes()` as Craft's queued job.
    $submission = formie()->submission($form)->with([
        'fullName' => 'Guest signer',
        'signature' => $signature,
    ])->save();

    $rows = (new Query())
        ->select(['fieldId', 'keywords'])
        ->from(Table::SEARCHINDEX)
        ->where(['elementId' => $submission->id, 'attribute' => 'field'])
        ->pairs();

    $fieldIds = [];

    foreach ($submission->getFields() as $field) {
        $fieldIds[$field->handle] = (int)$field->id;
    }

    expect($submission->getFieldValue('signature'))->toBe($signature)
        ->and($rows)->toBe([$fieldIds['fullName'] => ' guest signer '])
        ->and(Submission::find()->form($form)->search('base64')->ids())->toBe([]);
});
