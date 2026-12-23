<?php

declare(strict_types=1);

use verbb\formie\elements\Submission;
use verbb\formie\fields\Table;
use verbb\formie\helpers\References;
use verbb\formie\helpers\RepeaterReferenceHelper;
use verbb\formie\helpers\TableReferenceHelper;
use verbb\formie\integrations\crm\HubSpot;
use verbb\formie\models\IntegrationField;
use verbb\formie\models\RichText;
use verbb\formie\references\ReferenceContext;

it('parses table column scope metadata from reference tokens', function (): void {
    $form = formie()
        ->form(['title' => 'Table Reference Scopes'])
        ->tableField('tickets', [
            'columns' => [
                'col1' => ['heading' => 'Ticket', 'handle' => 'ticket', 'type' => 'singleline'],
                'col3' => ['heading' => 'Qty', 'handle' => 'qty', 'type' => 'number'],
            ],
            'staticRows' => true,
            'defaults' => [[], [], []],
        ])
        ->create();

    $tableField = $form->getFieldByHandle('tickets');
    expect($tableField)->toBeInstanceOf(Table::class);

    $ref = (string)$tableField->reference;
    $expr = References::parseReferenceExpression('{field:' . $ref . ':col3;scope=all}');

    expect($expr->isValid)->toBeTrue()
        ->and($expr->identifier)->toBe($ref)
        ->and($expr->selector)->toBe('col3')
        ->and($expr->transformerParams['scope'] ?? null)->toBe('all');
});

it('resolves table column references by row scope', function (): void {
    $form = formie()
        ->form(['title' => 'Table Column References'])
        ->tableField('tickets', [
            'columns' => [
                'col1' => ['heading' => 'Ticket', 'handle' => 'ticket', 'type' => 'singleline'],
                'col3' => ['heading' => 'Qty', 'handle' => 'qty', 'type' => 'number'],
            ],
            'staticRows' => true,
            'defaults' => [[], [], []],
        ])
        ->create();

    $tableField = $form->getFieldByHandle('tickets');
    $ref = (string)$tableField->reference;

    $submission = formie()->submission($form)->with([
        'tickets' => [
            ['col3' => '2'],
            ['col3' => '3'],
            ['col3' => '5'],
        ],
    ])->save();

    expect($submission->getFieldValue(References::field($ref, 'col3', ['scope' => 'first'])))->toBe('2')
        ->and($submission->getFieldValue(References::field($ref, 'col3', ['scope' => 'last'])))->toBe('5')
        ->and($submission->getFieldValue(References::field($ref, 'col3', ['scope' => 'all'])))->toBe(['2', '3', '5'])
        ->and($submission->getFieldValue(References::field($ref, 'col3', ['scope' => 'count'])))->toBe(3)
        ->and($submission->getFieldValue(References::field($ref, 'col3', ['scope' => 'rows', 'rows' => '1,3'])))->toBe(['2', '5'])
        ->and($submission->getFieldValue(References::field($ref, 'qty', ['scope' => 'all'])))->toBe(['2', '3', '5']);
    expect(References::parseContent(References::field($ref, 'qty', ['scope' => 'all']), $submission))->toBe('2, 3, 5');
});

it('requires row scope for table column tokens', function (): void {
    $form = formie()
        ->form(['title' => 'Table Scope Requirement'])
        ->tableField('tickets', [
            'columns' => [
                'col3' => ['heading' => 'Qty', 'handle' => 'qty', 'type' => 'number'],
            ],
        ])
        ->create();

    $tableField = $form->getFieldByHandle('tickets');
    $ref = (string)$tableField->reference;

    $submission = formie()->submission($form)->with([
        'tickets' => [
            ['col3' => '2'],
        ],
    ])->save();
    $compiled = (new \verbb\formie\conditions\ConditionCompiler())->compile(
        \verbb\formie\conditions\ConditionSet::fromArray([
            'conditions' => [[
                'field' => References::field($ref, 'qty', ['scope' => 'first']),
                'condition' => '=',
                'value' => '2',
            ]],
        ]),
        $form,
    );

    expect(TableReferenceHelper::requiresScope($submission, $ref, 'col3'))->toBeTrue()
        ->and(TableReferenceHelper::resolve($submission, $tableField, 'col3', ['scope' => 'first']))->toBe('2')
        ->and($compiled['rules'][0]['valueType'])->toBe('number')
        ->and($compiled['rules'][0]['browserSafe'])->toBeTrue();
});

it('builds calculation formula variables with table row scope metadata', function (): void {
    $form = formie()
        ->form(['title' => 'Table Calculations Formula'])
        ->tableField('tickets', [
            'columns' => [
                'col3' => ['heading' => 'Qty', 'handle' => 'qty', 'type' => 'number'],
            ],
            'staticRows' => true,
            'defaults' => [[], [], []],
        ])
        ->calculationsField('total')
        ->create();

    $tableField = $form->getFieldByHandle('tickets');
    $calcField = $form->getFieldByHandle('total');
    $ref = (string)$tableField->reference;

    $calcField->formula = RichText::from('{field:' . $ref . ':col3;scope=all}');
    $formula = $calcField->getFormula();

    expect($formula['expression'])->not->toContain('{field:')
        ->and($formula['variables'])->toHaveCount(1);

    $variable = array_values($formula['variables'])[0];

    expect($variable['sourceKey'] ?? null)->toBe('tickets.col3')
        ->and($variable['scope'] ?? null)->toBe('all')
        ->and($variable['fieldKind'] ?? null)->toBe(Table::KIND_TABLE);
});

it('reuses repeater row expression parsing for table custom row scopes', function (): void {
    expect(RepeaterReferenceHelper::parseRowsExpression('1,3,5', 5))
        ->toBe([0, 2, 4])
        ->and(TableReferenceHelper::getColumnReferenceSelector(new Table([
            'columns' => [
                'col3' => ['heading' => 'Qty', 'handle' => 'qty', 'type' => 'number'],
            ],
        ]), 'qty'))->toBe('col3');
});

it('uses the default for a table column whose rows are all blank', function (array $rows, string $metadata, string $expected): void {
    $form = formie()
        ->form(['title' => 'Table Column Default'])
        ->tableField('parts', ['columns' => [
            'col1' => ['heading' => 'Item', 'handle' => 'item', 'type' => 'singleline'],
            'col2' => ['heading' => 'Size', 'handle' => 'size', 'type' => 'singleline'],
        ]])
        ->create();
    $ref = (string)$form->getFieldByHandle('parts')->reference;
    $saved = formie()->submission($form)->with(['parts' => $rows])->save();
    $submission = Submission::find()->id($saved->id)->status(null)->one();
    $token = '{field:' . $ref . ':col2;' . $metadata . '|None}';

    // The Custom Value a HubSpot rich text property stores.
    $value = (new HubSpot())->resolveMappedFieldValue(['kind' => 'text', 'value' => 'Size: ' . $token], $submission, new IntegrationField(['handle' => 'details', 'type' => IntegrationField::TYPE_STRING]));

    expect($value)->toBe('Size: ' . $expected)
        ->and(References::parseContent('Size: ' . $token, $submission))->toBe('Size: ' . $expected);
})->with([
    'one row' => [[['col1' => 'Pump', 'col2' => '']], 'scope=all', 'None'],
    'several rows' => [[['col1' => 'Pump', 'col2' => ''], ['col1' => 'Valve', 'col2' => '']], 'scope=all', 'None'],
    'selected rows' => [[['col1' => 'Pump', 'col2' => ''], ['col1' => 'Valve', 'col2' => '']], 'scope=rows;rows=1-2', 'None'],
    'joined rows' => [[['col1' => 'Pump', 'col2' => ''], ['col1' => 'Valve', 'col2' => '']], 'transform=join;scope=all;separator=%20%2F%20', 'None'],
    'no rows' => [[], 'scope=all', 'None'],
    'some rows filled' => [[['col1' => 'Pump', 'col2' => ''], ['col1' => 'Valve', 'col2' => 'Large']], 'scope=all', ', Large'],
    'a zero' => [[['col1' => 'Pump', 'col2' => '0']], 'scope=all', '0'],
    'row count' => [[['col1' => 'Pump', 'col2' => ''], ['col1' => 'Valve', 'col2' => '']], 'scope=count', '2'],
]);

it('reads the first row for a column of a Table inside a Group saved without a row', function (array $rows, string $suffix, string $expected): void {
    $form = formie()->form(['title' => 'Grouped Table Column'])->groupField('order', ['rows' => [['fields' => [
        ['type' => Table::class, 'handle' => 'lines', 'label' => 'Lines', 'columns' => [
            'col1' => ['heading' => 'Item', 'handle' => 'item', 'type' => 'singleline'],
            'col2' => ['heading' => 'Size', 'handle' => 'size', 'type' => 'singleline'],
        ]],
    ]]]])->create();
    $saved = formie()->submission($form)->with(['order' => ['lines' => $rows]])->save();
    $submission = Submission::find()->id($saved->id)->status(null)->one();
    $token = '{field:' . $form->getFieldByHandle('order')->getFieldByHandle('lines')->reference . ':col2' . $suffix . '}';
    $destination = new IntegrationField(['handle' => 'details', 'type' => IntegrationField::TYPE_STRING]);

    foreach (['reference', 'text'] as $kind) {
        expect((string)(new HubSpot())->resolveMappedFieldValue(['kind' => $kind, 'value' => $token], $submission, $destination))->toBe($expected);
    }

    expect(References::parseContent($token, $submission))->toBe($expected);
})->with([
    'no row' => [[['col1' => 'Bolt', 'col2' => '5mm'], ['col1' => 'Nut', 'col2' => '6mm']], '', '5mm'],
    'no row and no rows submitted' => [[], '', ''],
    'no row and a default' => [[], '|None', 'None'],
    'last row' => [[['col1' => 'Bolt', 'col2' => '5mm'], ['col1' => 'Nut', 'col2' => '6mm']], ';scope=last', '6mm'],
]);

it('still refuses a row setting that is not valid for a Table column', function (string $suffix): void {
    $form = formie()->form()->groupField('order', ['rows' => [['fields' => [
        ['type' => Table::class, 'handle' => 'lines', 'label' => 'Lines', 'columns' => ['col1' => ['heading' => 'Item', 'handle' => 'item', 'type' => 'singleline']]],
    ]]]])->create();
    $submission = formie()->submission($form)->with(['order' => ['lines' => [['col1' => 'Bolt']]]])->save();
    $token = '{field:' . $form->getFieldByHandle('order')->getFieldByHandle('lines')->reference . ':' . $suffix . '}';

    expect(References::resolveValue($token, ReferenceContext::forSubmission($submission))->diagnostic)->not->toBeNull();
})->with(['col1;scope=other', 'col1;rows=1', 'col9']);
