<?php

declare(strict_types=1);

use craft\helpers\Json;
use verbb\formie\elements\Submission;
use verbb\formie\helpers\Table as TableName;

// Rows with no ticked boxes are left out of storage, so the rows after them must stay in their place.
it('keeps table rows in place when rows between them are empty', function(): void {
    $columns = ['col1' => ['heading' => 'Time', 'handle' => 'time', 'type' => 'heading']];

    foreach (['col2' => 'mon', 'col3' => 'thu', 'col4' => 'fri'] as $colId => $handle) {
        $columns[$colId] = ['heading' => ucfirst($handle), 'handle' => $handle, 'type' => 'checkbox'];
    }

    $defaults = array_map(fn(int $hour) => ['col1' => sprintf('%02d:00', $hour)], range(8, 15));
    $form = formie()->form()->tableField('times', ['columns' => $columns, 'defaults' => $defaults])->create();

    // As a form post sends it: every row, with an empty hidden input behind each unticked box.
    $ticked = [0 => ['col3', 'col4'], 6 => ['col3'], 7 => ['col3', 'col4']];
    $posted = [];

    foreach ($defaults as $index => $row) {
        $posted[$index] = ['col1' => $row['col1'], 'col2' => '', 'col3' => '', 'col4' => ''];

        foreach ($ticked[$index] ?? [] as $colId) {
            $posted[$index][$colId] = '1';
        }
    }

    $submission = new Submission();
    $submission->setForm($form);
    $submission->setFieldValueFromRequest('times', $posted);
    expect(Craft::$app->getElements()->saveElement($submission, false))->toBeTrue();

    $read = function() use ($submission): array {
        $rows = [];

        foreach (Submission::find()->id($submission->id)->status(null)->one()->getFieldValue('times') as $row) {
            $rows[$row['col1']] = array_keys(array_filter(['mon' => $row['col2'], 'thu' => $row['col3'], 'fri' => $row['col4']]));
        }

        return array_filter($rows);
    };
    $expected = ['08:00' => ['thu', 'fri'], '14:00' => ['thu'], '15:00' => ['thu', 'fri']];
    expect($read())->toBe($expected);

    // Saving the submission again, as an edit does, keeps them in place too.
    $loaded = Submission::find()->id($submission->id)->status(null)->one();
    $loaded->setFieldValue('times', $loaded->getFieldValue('times'));
    expect(Craft::$app->getElements()->saveElement($loaded, false))->toBeTrue()
        ->and($read())->toBe($expected);

    $content = Json::decode((new craft\db\Query())->select('content')->from(TableName::FORMIE_SUBMISSIONS)->where(['id' => $submission->id])->scalar());
    expect(array_keys($content[$form->getFieldByHandle('times')->uid]))->toBe([0, 6, 7]);
});
