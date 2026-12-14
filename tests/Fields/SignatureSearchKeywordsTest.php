<?php

use craft\db\Query;
use craft\db\Table;
use verbb\formie\elements\Submission;
use verbb\formie\fields\Signature;
use verbb\formie\fields\SingleLineText;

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

it('leaves the image data of a Signature in a Group or Repeater out of the search index', function(): void {
    // Longer than the search index column holds, so indexing it would cut off the keywords of the fields after it.
    $signature = 'data:image/png;base64,' . base64_encode(random_bytes(60000));

    $rows = [
        ['fields' => [['type' => Signature::class, 'handle' => 'signature', 'label' => 'Signature']]],
        ['fields' => [['type' => SingleLineText::class, 'handle' => 'witness', 'label' => 'Witness']]],
    ];

    $form = formie()
        ->form(['title' => 'Nested Signature Search Keywords'])
        ->groupField('approval', ['rows' => $rows])
        ->repeaterField('signers', ['rows' => $rows])
        ->create();

    $submission = formie()->submission($form)->with([
        'approval' => ['signature' => $signature, 'witness' => 'Group witness'],
        'signers' => [['signature' => $signature, 'witness' => 'Repeater witness']],
    ])->save();

    $keywords = (new Query())
        ->select(['fieldId', 'keywords'])
        ->from(Table::SEARCHINDEX)
        ->where(['elementId' => $submission->id, 'attribute' => 'field'])
        ->pairs();

    $fieldIds = [];

    foreach ($submission->getFields() as $field) {
        $fieldIds[$field->handle] = (int)$field->id;
    }

    expect($submission->getFieldValue('approval.signature'))->toBe($signature)
        ->and(array_map('strlen', $keywords))->toBe([
            $fieldIds['approval'] => strlen(' group witness '),
            $fieldIds['signers'] => strlen(' repeater witness '),
        ])
        ->and(Submission::find()->form($form)->search('"group witness"')->ids())->toBe([$submission->id])
        ->and(Submission::find()->form($form)->search('"repeater witness"')->ids())->toBe([$submission->id]);
});
