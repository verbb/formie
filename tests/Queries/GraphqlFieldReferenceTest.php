<?php

declare(strict_types=1);

use craft\errors\GqlException;
use craft\helpers\StringHelper;
use craft\models\GqlSchema;
use verbb\formie\elements\Form;
use verbb\formie\fields\Radio;
use verbb\formie\fields\SingleLineText;
use verbb\formie\Formie;

// Conditions and other settings name their target field as `{field:<reference>}`. Headless clients can only follow
// that token if every field, nested ones included, returns its reference.
it('returns the reference that field conditions use to name their target', function (): void {
    $options = [['label' => 'Saturday', 'value' => 'Saturday'], ['label' => 'Sunday', 'value' => 'Sunday']];
    $created = formie()->form()
        ->radioField('optionsRadio', ['options' => $options])
        ->singleLineTextField('anotherField')
        ->groupField('details', ['rows' => [['fields' => [
            ['type' => Radio::class, 'handle' => 'day', 'label' => 'Day', 'options' => $options],
            ['type' => SingleLineText::class, 'handle' => 'note', 'label' => 'Note'],
        ]]]])
        ->create();

    // Store the rule the way the form builder does, with the target's reference token.
    $form = Formie::$plugin->getForms()->getFormById($created->id);
    $radio = $form->getFieldByHandle('optionsRadio');
    $form->getFieldByHandle('anotherField')->enableConditions = true;
    $form->getFieldByHandle('anotherField')->conditions = ['version' => 1, 'showRule' => 'show', 'conditionRule' => 'any', 'conditions' => [
        ['id' => 'graphql-reference', 'field' => '{field:' . $radio->reference . '}', 'condition' => '=', 'value' => 'Sunday'],
    ]];
    expect(Craft::$app->getElements()->saveElement($form))->toBeTrue();

    $form = Form::find()->id($created->id)->one();
    $gql = Craft::$app->getGql();
    $previous = null;

    try {
        $previous = $gql->getActiveSchema();
    } catch (GqlException) {
    }

    $schema = new GqlSchema(['name' => 'Field references', 'uid' => StringHelper::UUID(), 'scope' => ["formieForms.{$form->uid}:read"]]);
    $gql->flushCaches();
    $gql->setActiveSchema($schema);

    try {
        $query = '{ formieForm(handle: "' . $form->handle . '") { formFields { uid handle reference conditions ... on Field_Group { fields { handle reference } } } } }';
        $result = json_decode(json_encode($gql->executeQuery($schema, $query)), true);
    } finally {
        $gql->flushCaches();
        $gql->setActiveSchema($previous);
    }

    expect($result['errors'] ?? [])->toBe([]);

    $fields = array_column($result['data']['formieForm']['formFields'], null, 'handle');
    $condition = json_decode($fields['anotherField']['conditions'], true)['conditions'][0];
    $nested = array_column($fields['details']['fields'], 'reference', 'handle');
    $group = $form->getFieldByHandle('details');

    expect($fields['optionsRadio']['reference'])->toBe($radio->reference)
        ->and($fields['optionsRadio']['reference'])->not->toBe($fields['optionsRadio']['uid'])
        ->and($condition['field'])->toBe('{field:' . $fields['optionsRadio']['reference'] . '}')
        ->and($fields['details']['reference'])->toBe($group->reference)
        ->and($nested)->toBe([
            'day' => $group->getFieldByHandle('day')->reference,
            'note' => $group->getFieldByHandle('note')->reference,
        ]);
});
