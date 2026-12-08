<?php

declare(strict_types=1);

use craft\db\Query;
use craft\helpers\Json;
use verbb\formie\elements\Form;
use verbb\formie\elements\Submission;
use verbb\formie\fields\Table;
use verbb\formie\helpers\Table as TableName;

// A Table with a heading column labelling each default row, and checkbox columns.
function tableEmptyRowConfig(): array
{
    $columns = ['col1' => ['heading' => 'Time', 'handle' => 'time', 'type' => 'heading']];

    foreach (['col2' => 'mon', 'col3' => 'thu', 'col4' => 'fri'] as $colId => $handle) {
        $columns[$colId] = ['heading' => ucfirst($handle), 'handle' => $handle, 'type' => 'checkbox'];
    }

    return ['columns' => $columns, 'defaults' => array_map(fn(int $hour) => ['col1' => sprintf('%02d:00', $hour)], range(8, 15))];
}

// As a form post sends it: every row, with an empty hidden input behind each unticked box.
function tableEmptyRowPost(array $ticked): array
{
    $posted = [];

    foreach (tableEmptyRowConfig()['defaults'] as $index => $row) {
        $posted[$index] = ['col1' => $row['col1'], 'col2' => '', 'col3' => '', 'col4' => ''];

        foreach ($ticked[$index] ?? [] as $colId) {
            $posted[$index][$colId] = '1';
        }
    }

    return $posted;
}

// Each row's heading with the days ticked in it.
function tableEmptyRowRead(?array $rows): array
{
    $read = [];

    foreach ($rows ?? [] as $row) {
        $read[] = $row['col1'] . ' ' . implode(',', array_keys(array_filter(['mon' => $row['col2'], 'thu' => $row['col3'], 'fri' => $row['col4']])));
    }

    return $read;
}

function tableEmptyRowContent(Submission $submission): array
{
    return Json::decode((new Query())->select('content')->from(TableName::FORMIE_SUBMISSIONS)->where(['id' => $submission->id])->scalar());
}

function tableEmptyRowReload(Submission $submission): Submission
{
    return Submission::find()->id($submission->id)->status(null)->one();
}

function tableEmptyRowSubmission(Form $form, string $handle, mixed $value): Submission
{
    $submission = new Submission();
    $submission->setForm($form);
    $submission->setFieldValueFromRequest($handle, $value);
    expect(Craft::$app->getElements()->saveElement($submission, false))->toBeTrue();

    return $submission;
}

$expected = ['08:00 thu,fri', '09:00 ', '10:00 ', '11:00 ', '12:00 ', '13:00 ', '14:00 thu', '15:00 thu,fri'];

it('keeps every table row in place, empty ones included', function() use ($expected): void {
    $form = formie()->form()->tableField('times', tableEmptyRowConfig())->create();
    $submission = tableEmptyRowSubmission($form, 'times', tableEmptyRowPost([0 => ['col3', 'col4'], 6 => ['col3'], 7 => ['col3', 'col4']]));
    expect(tableEmptyRowRead(tableEmptyRowReload($submission)->getFieldValue('times')))->toBe($expected);

    // Empty rows at the end come back too, so an edit form still has them to fill in.
    $submission = tableEmptyRowSubmission($form, 'times', tableEmptyRowPost([0 => ['col3'], 2 => ['col2']]));
    expect(tableEmptyRowRead(tableEmptyRowReload($submission)->getFieldValue('times')))
        ->toBe(['08:00 thu', '09:00 ', '10:00 mon', '11:00 ', '12:00 ', '13:00 ', '14:00 ', '15:00 '])
        ->and(tableEmptyRowContent($submission)[$form->getFieldByHandle('times')->uid])->toHaveCount(8);
});

it('reads rows in place from content saved without its empty rows', function() use ($expected): void {
    $form = formie()->form()->tableField('times', tableEmptyRowConfig())->create();
    $submission = tableEmptyRowSubmission($form, 'times', tableEmptyRowPost([]));
    $uid = $form->getFieldByHandle('times')->uid;

    // As Formie 4 stored it before empty rows were kept.
    $stored = [0 => ['col3' => '1', 'col4' => '1'], 6 => ['col3' => '1'], 7 => ['col3' => '1', 'col4' => '1']];
    Craft::$app->getDb()->createCommand()->update(TableName::FORMIE_SUBMISSIONS, ['content' => Json::encode([$uid => $stored])], ['id' => $submission->id])->execute();
    expect(tableEmptyRowRead(tableEmptyRowReload($submission)->getFieldValue('times')))->toBe($expected);

    // Saving it again, as an edit does, keeps them in place.
    $loaded = tableEmptyRowReload($submission);
    $loaded->setFieldValue('times', $loaded->getFieldValue('times'));
    expect(Craft::$app->getElements()->saveElement($loaded, false))->toBeTrue()
        ->and(tableEmptyRowRead(tableEmptyRowReload($submission)->getFieldValue('times')))->toBe($expected)
        ->and(tableEmptyRowContent($submission)[$uid])->toHaveCount(8);
});

it('keeps empty rows of a table in a group or repeater', function() use ($expected): void {
    $table = ['type' => Table::class, 'handle' => 'times', 'label' => 'Times', ...tableEmptyRowConfig()];
    $form = formie()->form()
        ->groupField('group', ['rows' => [['fields' => [$table]]]])
        ->repeaterField('repeater', ['rows' => [['fields' => [$table]]]])
        ->create();
    $posted = tableEmptyRowPost([0 => ['col3', 'col4'], 6 => ['col3'], 7 => ['col3', 'col4']]);

    $submission = new Submission();
    $submission->setForm($form);
    $submission->setFieldValueFromRequest('group', ['times' => $posted]);
    $submission->setFieldValueFromRequest('repeater', [['times' => $posted], ['times' => tableEmptyRowPost([])]]);
    expect(Craft::$app->getElements()->saveElement($submission, false))->toBeTrue();

    $saved = tableEmptyRowReload($submission);
    expect(tableEmptyRowRead($saved->getFieldValue('group.times')))->toBe($expected)
        ->and(tableEmptyRowRead($saved->getFieldValue('repeater.0.times')))->toBe($expected)
        ->and(tableEmptyRowRead($saved->getFieldValue('repeater.1.times')))->toHaveCount(8);
});

it('still leaves empty values out of other fields', function(): void {
    $form = formie()->form()->tableField('times', tableEmptyRowConfig())->singleLineTextField('note')->groupField('group', ['rows' => [['fields' => [
        ['type' => verbb\formie\fields\Checkboxes::class, 'handle' => 'days', 'label' => 'Days', 'options' => [['label' => 'Mon', 'value' => 'mon']]],
    ]]]])->create();
    $submission = tableEmptyRowSubmission($form, 'times', tableEmptyRowPost([1 => ['col2']]));

    expect(tableEmptyRowContent($submission))->not->toHaveKey($form->getFieldByHandle('group')->uid);
});
