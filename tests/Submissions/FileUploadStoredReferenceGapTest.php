<?php

declare(strict_types=1);

use Tests\Support\UploadTestHelper;
use Tests\Support\WebRequestTestHelper;
use verbb\formie\Formie;
use verbb\formie\elements\Submission;
use verbb\formie\helpers\UploadAccess;
use verbb\formie\models\SubmissionUploadClaims;

it('keeps stored uploads whose posted indexes have a gap', function(array $postedIndexes) {
    WebRequestTestHelper::withWebRequestContext(function() use ($postedIndexes) {
        UploadTestHelper::ensureUploadVolume();
        $form = formie()->form()->fileUploadField('files', ['restrictFiles' => false])->create();
        $field = $form->getFieldByHandle('files');
        $uploads = Formie::$plugin->getFileUploads();
        $references = [];
        $assetIds = [];

        foreach (['first', 'second', 'third'] as $index => $name) {
            $asset = UploadTestHelper::seedStagedAsset($form, $field->uid, 'files', "gap-{$name}.txt", $name);
            $references[$index] = [
                'uploadUid' => $uploads->getTrackedUploadByAssetId((int)$asset->id)['uid'],
                'attachToken' => UploadAccess::issueToken($asset->id, $form->id, $field->uid, purpose: 'attach'),
            ];
            $assetIds[$index] = (int)$asset->id;
        }

        // The multi-page template numbers stored files from 0, and removing one in the browser leaves a gap.
        $submission = new Submission();
        $submission->setForm($form);
        $submission->getContentState()->uploadClaims = new SubmissionUploadClaims();
        $submission->setFieldValueFromRequest('files', array_intersect_key($references, array_flip($postedIndexes)));

        expect($submission->getFieldValue('files')->ids())
            ->toBe(array_values(array_intersect_key($assetIds, array_flip($postedIndexes))));
    });
})->with([
    'first removed' => [[1, 2]],
    'middle removed' => [[0, 2]],
    'only the last kept' => [[2]],
]);

it('keeps retained asset IDs whose posted indexes have a gap', function() {
    WebRequestTestHelper::withWebRequestContext(function() {
        UploadTestHelper::ensureUploadVolume();
        $form = formie()->form()->fileUploadField('files', ['restrictFiles' => false])->create();
        $second = UploadTestHelper::seedAsset('gap-retained-second.txt', 'second');
        $submission = new Submission();
        $submission->setForm($form);
        $submission->setFieldValueFromRequest('files', [1 => ['assetId' => (string)$second->id]]);

        expect($submission->getFieldValue('files')->ids())->toBe([(int)$second->id]);
    });
});

it('keeps stored uploads in a Repeater row whose posted indexes have a gap', function(array $postedIndexes) {
    WebRequestTestHelper::withWebRequestContext(function() use ($postedIndexes) {
        UploadTestHelper::ensureUploadVolume();
        $form = formie()->form()->repeaterField('items', ['rows' => [[
            'fields' => [[
                'type' => \verbb\formie\fields\FileUpload::class,
                'handle' => 'rowFiles',
                'label' => 'Row files',
                'restrictFiles' => false,
            ]],
        ]]])->create();
        $field = $form->getFieldByHandle('items')->getFieldByHandle('rowFiles');
        $uploads = Formie::$plugin->getFileUploads();
        $references = [];
        $assetIds = [];

        foreach (['first', 'second', 'third'] as $index => $name) {
            $asset = UploadTestHelper::seedStagedAsset($form, $field->uid, 'items.0.rowFiles', "row-gap-{$name}.txt", $name);
            $references[$index] = [
                'uploadUid' => $uploads->getTrackedUploadByAssetId((int)$asset->id)['uid'],
                'attachToken' => UploadAccess::issueToken($asset->id, $form->id, $field->uid, purpose: 'attach'),
            ];
            $assetIds[$index] = (int)$asset->id;
        }

        $submission = new Submission();
        $submission->setForm($form);
        $submission->getContentState()->uploadClaims = new SubmissionUploadClaims();
        $submission->setFieldValueFromRequest('items', ['rows' => [['rowFiles' => array_intersect_key($references, array_flip($postedIndexes))]]]);

        expect($submission->getFieldValue('items.0.rowFiles')->ids())
            ->toBe(array_values(array_intersect_key($assetIds, array_flip($postedIndexes))));
    });
})->with([
    'first removed' => [[1, 2]],
    'middle removed' => [[0, 2]],
]);

it('keeps retained asset IDs in a Repeater row whose posted indexes have a gap', function() {
    WebRequestTestHelper::withWebRequestContext(function() {
        UploadTestHelper::ensureUploadVolume();
        $form = formie()->form()->repeaterField('items', ['rows' => [[
            'fields' => [[
                'type' => \verbb\formie\fields\FileUpload::class,
                'handle' => 'rowFiles',
                'label' => 'Row files',
                'restrictFiles' => false,
            ]],
        ]]])->create();
        $second = UploadTestHelper::seedAsset('row-gap-retained-second.txt', 'second');
        $submission = new Submission();
        $submission->setForm($form);
        $submission->setFieldValueFromRequest('items', ['rows' => [['rowFiles' => [1 => ['assetId' => (string)$second->id]]]]]);

        expect($submission->getFieldValue('items.0.rowFiles')->ids())->toBe([(int)$second->id]);
    });
});
