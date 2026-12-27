<?php

declare(strict_types=1);

use craft\errors\GqlException;
use craft\helpers\StringHelper;
use craft\models\GqlSchema;
use Tests\Support\WebRequestTestHelper;
use verbb\formie\elements\Form;
use verbb\formie\elements\Submission;
use verbb\formie\fields\Email;
use verbb\formie\fields\Group;
use verbb\formie\fields\Name;
use verbb\formie\fields\Number;
use verbb\formie\fields\SingleLineText;
use verbb\formie\Formie;
use verbb\formie\helpers\FormSerializer;
use verbb\formie\helpers\ImportExportHelper;
use verbb\formie\models\FormGroup;
use verbb\formie\services\FieldPalette;

/**
 * Turning a field type off only stops the form builder offering it. Forms that already use the type keep their fields.
 */
beforeEach(function (): void {
    $this->originalPalette = Craft::$app->getProjectConfig()->get(FieldPalette::CONFIG_KEY);
});

afterEach(function (): void {
    Craft::$app->getProjectConfig()->set(FieldPalette::CONFIG_KEY, $this->originalPalette);
    Formie::$plugin->set('fieldPalette', new FieldPalette());
    Formie::$plugin->getFields()->resetFieldRegistryCache();
});

function disabledFieldTypeForm(): Form
{
    return formie()->form(['title' => 'Disabled Type', 'handle' => 'disabledType' . uniqid()])
        ->singleLineTextField('yourName', ['label' => 'Your name', 'required' => true, 'placeholder' => 'Jo Citizen'])
        ->emailField('emailAddress', ['label' => 'Email address'])
        ->groupField('details', ['label' => 'Details', 'rows' => [['fields' => [
            ['type' => SingleLineText::class, 'handle' => 'city', 'label' => 'City', 'placeholder' => 'Melbourne'],
        ]]]])
        ->create();
}

function disableFieldType(string $type): void
{
    $service = Formie::$plugin->getFieldPalette();
    $palette = $service->getResolvedPalette();

    foreach ($palette['groups'] as $groupKey => $group) {
        foreach ($group['fields'] as $fieldKey => $field) {
            if ($field['fieldClass'] === $type) {
                $palette['groups'][$groupKey]['fields'][$fieldKey]['enabled'] = false;
            }
        }
    }

    expect($service->savePalette($palette))->toBeTrue()
        ->and($service->isFieldClassEnabled($type))->toBeFalse();
}

function disabledFieldTypeReload(int $id): Form
{
    Craft::$app->getElements()->invalidateAllCaches();
    Formie::$plugin->getFields()->resetFieldRegistryCache();

    return Form::find()->id($id)->status(null)->one();
}

function disabledFieldTypeBuilderTypes(array $groups): array
{
    return array_column(array_merge(...array_column($groups, 'fields')), null, 'type');
}

function disabledFieldTypeErrors(Form $form): array
{
    $submission = new Submission();
    $submission->title = 'Empty';
    $submission->setForm($form);
    $submission->setScenario(Submission::SCENARIO_LIVE);
    $submission->validate();

    return $submission->getErrors();
}

function disabledFieldTypeGroup(): FormGroup
{
    $palette = Formie::$plugin->getFieldPalette()->getResolvedPalette();

    foreach ($palette['groups'] as $groupKey => $group) {
        foreach ($group['fields'] as $fieldKey => $field) {
            $palette['groups'][$groupKey]['fields'][$fieldKey]['enabled'] = $field['fieldClass'] !== SingleLineText::class;
        }
    }

    $group = new FormGroup(['name' => 'Palette Group', 'handle' => 'paletteGroup' . uniqid()]);
    expect(Formie::$plugin->getFormGroups()->saveGroup($group))->toBeTrue();

    $payload = Formie::$plugin->getFormGroupDefaults()->getEditorValues($group);
    $payload['useCustomFieldPalette'] = true;
    $payload['fieldPalette'] = $palette;

    expect(Formie::$plugin->getFormGroupDefaults()->applyPayload($group, $payload))->toBeTrue()
        ->and(Formie::$plugin->getFormGroups()->saveGroup($group))->toBeTrue();

    return $group;
}

function disabledFieldTypeExisting(?Form $form, string $formKey): array
{
    $service = Formie::$plugin->getFields();
    $service->resetFieldRegistryCache();
    $listed = fn(array $forms): array => array_column(array_merge(...array_column(array_values(array_filter($forms, fn($item) => $item['key'] === $formKey))[0]['pages'], 'fields')), 'handle');

    return [
        'summaries' => $listed($service->getExistingFieldSummaries($form, $formKey)),
        'full' => $listed($service->getExistingFields($form)),
    ];
}

it('keeps existing fields working on the front end', function (): void {
    $form = disabledFieldTypeForm();
    $errorsWhileOn = disabledFieldTypeErrors(disabledFieldTypeReload($form->id));
    disableFieldType(SingleLineText::class);
    $form = disabledFieldTypeReload($form->id);

    expect($form->getFieldByHandle('yourName'))->toBeInstanceOf(SingleLineText::class)
        ->and($form->getFieldByHandle('yourName')->placeholder)->toBe('Jo Citizen')
        ->and($form->getFieldByHandle('details')->getFields()[0])->toBeInstanceOf(SingleLineText::class);

    $html = WebRequestTestHelper::withWebRequestContext(fn(): string => (string)Formie::$plugin->getRendering()->renderForm($form));

    expect($html)->toContain('name="fields[yourName]"')
        ->toContain('name="fields[details][city]"');

    // The required rule still applies, exactly as it does while the type is on.
    expect(disabledFieldTypeErrors($form))->toBe($errorsWhileOn)
        ->and(json_encode($errorsWhileOn))->toContain('yourName');

    $submission = new Submission();
    $submission->title = 'Filled in';
    $submission->setForm($form);
    $submission->setFieldValue('yourName', 'Sam');
    $submission->setFieldValue('details', ['city' => 'Hobart']);

    expect(Craft::$app->getElements()->saveElement($submission))->toBeTrue(json_encode($submission->getErrors()));

    $saved = Submission::find()->id($submission->id)->one();

    expect((string)$saved->getFieldValue('yourName'))->toBe('Sam')
        ->and((string)$saved->getFieldValue('details.city'))->toBe('Hobart');
});

it('keeps existing fields through a builder save', function (): void {
    $original = disabledFieldTypeForm();
    disableFieldType(SingleLineText::class);
    $form = disabledFieldTypeReload($original->id);

    $pages = $form->getFormLayout()->getFormBuilderConfig();
    $form->getFormLayout()->setPages((new FormSerializer())->hydrateBuilder($pages, $form));

    expect(Craft::$app->getElements()->saveElement($form))->toBeTrue();

    $saved = disabledFieldTypeReload($original->id);

    foreach (['yourName', 'details'] as $handle) {
        expect($saved->getFieldByHandle($handle)->id)->toBe($original->getFieldByHandle($handle)->id)
            ->and($saved->getFieldByHandle($handle)->uid)->toBe($original->getFieldByHandle($handle)->uid);
    }

    $city = $saved->getFieldByHandle('details')->getFields()[0];

    expect($saved->getFieldByHandle('yourName')->placeholder)->toBe('Jo Citizen')
        ->and($saved->getFieldByHandle('yourName')->required)->toBeTrue()
        ->and($city)->toBeInstanceOf(SingleLineText::class)
        ->and($city->id)->toBe($original->getFieldByHandle('details')->getFields()[0]->id)
        ->and($city->placeholder)->toBe('Melbourne');
});

it('gives the builder the type’s settings without offering it', function (): void {
    $form = disabledFieldTypeForm();
    disableFieldType(SingleLineText::class);

    $types = disabledFieldTypeBuilderTypes(Formie::$plugin->getFields()->getFormBuilderFieldTypes([], disabledFieldTypeReload($form->id)));

    expect($types[SingleLineText::class]['isPickable'])->toBeFalse()
        ->and($types[SingleLineText::class]['preview'])->not->toBeEmpty()
        ->and($types[SingleLineText::class]['schemaIndex'])->not->toBeEmpty()
        ->and($types[Email::class]['isPickable'])->toBeTrue()
        // The builder removes nested fields of any type its parent doesn’t list.
        ->and($types[Group::class]['data']['nestedLayoutBuilder']['allowedFieldTypes'])->toContain(SingleLineText::class);
});

it('does the same for a type turned off in a form group’s palette', function (): void {
    $group = disabledFieldTypeGroup();
    $form = disabledFieldTypeForm();
    $form->groupId = $group->id;
    $types = disabledFieldTypeBuilderTypes(Formie::$plugin->getFields()->getFormBuilderFieldTypes([], $form));

    expect($types[SingleLineText::class]['isPickable'] ?? null)->toBeFalse()
        ->and($types[Email::class]['isPickable'])->toBeTrue();
});

it('does not offer a turned off type when changing a field’s type', function (): void {
    $offersEmail = fn(): bool => str_contains(
        json_encode(Formie::$plugin->getFields()->getRegisteredFieldByType(SingleLineText::class)->getFormBuilderSchema()),
        '"value":' . json_encode(Email::class),
    );

    expect($offersEmail())->toBeTrue();

    disableFieldType(Email::class);

    expect($offersEmail())->toBeFalse();
});

it('keeps the type in exports, imports and GraphQL', function (): void {
    $form = disabledFieldTypeForm();
    disableFieldType(SingleLineText::class);
    $form = disabledFieldTypeReload($form->id);

    $result = ImportExportHelper::createFromImport(ImportExportHelper::generateFormExport($form));

    expect($result->missingTypes)->toBe([])
        ->and(disabledFieldTypeReload($result->form->id)->getFieldByHandle('yourName'))->toBeInstanceOf(SingleLineText::class);

    $gql = Craft::$app->getGql();
    $previous = null;

    try {
        $previous = $gql->getActiveSchema();
    } catch (GqlException) {
    }

    $schema = new GqlSchema(['name' => 'Disabled type', 'uid' => StringHelper::UUID(), 'scope' => ["formieForms.{$form->uid}:read"]]);
    $gql->flushCaches();
    $gql->setActiveSchema($schema);

    try {
        $response = $gql->executeQuery($schema, '{ formieForm(handle: "' . $form->handle . '") { formFields { handle ... on Field_SingleLineText { placeholder } } } }');
    } finally {
        $gql->flushCaches();
        $gql->setActiveSchema($previous);
    }

    expect($response['errors'] ?? [])->toBe([])
        ->and((array)$response['data']['formieForm']['formFields'][0])->toBe(['handle' => 'yourName', 'placeholder' => 'Jo Citizen']);
});

it('keeps translations of the field', function (): void {
    disableFieldType(SingleLineText::class);

    expect(Formie::$plugin->getFormSiteOverrides()->filterFieldTranslationProperties(SingleLineText::class, ['label' => 'Votre nom']))
        ->toBe(['label' => 'Votre nom']);
});

it('leaves a turned off type out of the existing fields picker', function (): void {
    $source = disabledFieldTypeForm();
    $target = formie()->form()->numberField('amount')->create();
    $all = ['emailAddress', 'details', 'yourName'];
    // The details group holds a Single-line Text field, so it isn’t offered either.
    $offered = ['emailAddress'];

    foreach (disabledFieldTypeExisting($target, $source->handle) as $handles) {
        expect($handles)->toEqualCanonicalizing($all);
    }

    disableFieldType(SingleLineText::class);

    // A new form or stencil has no form yet, so it uses the global palette too.
    foreach ([$target, null] as $form) {
        foreach (disabledFieldTypeExisting($form, $source->handle) as $handles) {
            expect($handles)->toEqualCanonicalizing($offered);
        }
    }
});

it('follows the form group’s palette in the existing fields picker', function (): void {
    $source = disabledFieldTypeForm();
    $target = formie()->form()->numberField('amount')->create();
    $target->groupId = disabledFieldTypeGroup()->id;

    foreach (disabledFieldTypeExisting($target, $source->handle) as $handles) {
        expect($handles)->toEqualCanonicalizing(['emailAddress']);
    }

    // The group’s palette replaces the global one, so a type off globally but on for the group is offered.
    disableFieldType(Email::class);

    foreach (disabledFieldTypeExisting($target, $source->handle) as $handles) {
        expect($handles)->toEqualCanonicalizing(['emailAddress']);
    }
});

it('leaves groups and repeaters holding a turned off type out of the existing fields picker', function (): void {
    $rows = fn(string $type, string $handle): array => ['rows' => [['fields' => [['type' => $type, 'handle' => $handle, 'label' => $handle]]]]];
    $source = formie()->form()
        ->groupField('textGroup', $rows(SingleLineText::class, 'text'))
        ->groupField('numberGroup', $rows(Number::class, 'number'))
        ->repeaterField('textRepeater', $rows(SingleLineText::class, 'text'))
        ->repeaterField('numberRepeater', $rows(Number::class, 'number'))
        ->groupField('outerGroup', ['rows' => [['fields' => [
            ['type' => Group::class, 'handle' => 'innerGroup', 'label' => 'Inner', ...$rows(SingleLineText::class, 'text')],
        ]]]])
        ->nameField('fullName', ['useMultipleFields' => true, 'rows' => (new Name())->getSubFields()])
        ->create();
    $target = formie()->form()->numberField('amount')->create();

    foreach (disabledFieldTypeExisting($target, $source->handle) as $handles) {
        expect($handles)->toEqualCanonicalizing(['textGroup', 'numberGroup', 'textRepeater', 'numberRepeater', 'outerGroup', 'fullName']);
    }

    disableFieldType(SingleLineText::class);

    foreach (disabledFieldTypeExisting($target, $source->handle) as $handles) {
        expect($handles)->toEqualCanonicalizing(['numberGroup', 'numberRepeater', 'fullName']);
    }
});
