<?php

declare(strict_types=1);

use verbb\formie\Formie;
use verbb\formie\console\controllers\SubmissionsController;
use verbb\formie\elements\Submission;
use verbb\formie\fields\SingleLineText;

function deleteFieldController(): SubmissionsController
{
    return new class ('submissions', Formie::$plugin) extends SubmissionsController {
        public string $errors = '';
        public function stdout($string)
        {
            return strlen($string);
        }
        public function stderr($string)
        {
            $this->errors .= $string;

            return strlen($string);
        }
    };
}

function deleteFieldLiveIds(int $formId): array
{
    return Submission::find()->formId($formId)->status(null)->orderBy(['elements.id' => SORT_ASC])->ids();
}

it('deletes only submissions whose field value matches exactly', function(): void {
    $form = formie()->form()->emailField('email')->singleLineTextField('name')->create();
    $spamA = formie()->submission($form)->with(['email' => 'spam@example.com', 'name' => 'A'])->save()->id;
    $keep = formie()->submission($form)->with(['email' => 'person@example.com', 'name' => 'B'])->save()->id;
    $spamB = formie()->submission($form)->with(['email' => 'spam@example.com', 'name' => 'C'])->save()->id;
    $lookalike = formie()->submission($form)->with(['email' => 'spam@example.com.au', 'name' => 'D'])->save()->id;

    $controller = deleteFieldController();
    $controller->formId = (string)$form->id;
    $controller->field = 'email:spam@example.com';

    expect($controller->actionDelete())->toBe(0);
    expect(deleteFieldLiveIds($form->id))->toBe([$keep, $lookalike]);
    expect(Submission::find()->formId($form->id)->status(null)->trashed(true)->orderBy(['elements.id' => SORT_ASC])->ids())->toBe([$spamA, $spamB]);
});

it('treats commas and asterisks in the value literally', function(): void {
    $form = formie()->form()->singleLineTextField('name')->create();
    $literal = formie()->submission($form)->with(['name' => 'Smith, *'])->save()->id;
    $smith = formie()->submission($form)->with(['name' => 'Smith'])->save()->id;
    $other = formie()->submission($form)->with(['name' => 'Anything'])->save()->id;

    $controller = deleteFieldController();
    $controller->formId = (string)$form->id;
    $controller->field = 'name:Smith, *';

    expect($controller->actionDelete())->toBe(0);
    expect(deleteFieldLiveIds($form->id))->toBe([$smith, $other]);
    expect(Submission::find()->id($literal)->status(null)->trashed(true)->exists())->toBeTrue();
});

it('refuses a field filter it cannot apply and deletes nothing', function(string $filter): void {
    $form = formie()->form()
        ->emailField('email')
        ->singleLineTextField('secret', ['enableContentEncryption' => true])
        ->groupField('contact', ['rows' => [['fields' => [['type' => SingleLineText::class, 'handle' => 'inner', 'label' => 'Inner']]]]])
        ->create();
    $ids = [
        formie()->submission($form)->with(['email' => 'spam@example.com', 'secret' => 'x'])->save()->id,
        formie()->submission($form)->with(['email' => 'other@example.com', 'secret' => 'y'])->save()->id,
    ];

    $controller = deleteFieldController();
    $controller->formId = (string)$form->id;
    $controller->field = $filter;

    expect($controller->actionDelete())->not->toBe(0);
    expect($controller->errors)->not->toBe('');
    expect(deleteFieldLiveIds($form->id))->toBe($ids);
})->with([
    'unknown handle' => 'emial:spam@example.com',
    'nested handle' => 'inner:spam@example.com',
    'encrypted field' => 'secret:x',
    'missing value' => 'email:',
    'missing handle' => ':spam@example.com',
    'no separator' => 'spam@example.com',
]);

it('checks the field on every selected form before deleting from any', function(): void {
    $withEmail = formie()->form()->emailField('email')->create();
    $withoutEmail = formie()->form()->singleLineTextField('name')->create();
    $id = formie()->submission($withEmail)->with(['email' => 'spam@example.com'])->save()->id;

    $controller = deleteFieldController();
    $controller->formId = $withEmail->id . ',' . $withoutEmail->id;
    $controller->field = 'email:spam@example.com';

    expect($controller->actionDelete())->not->toBe(0);
    expect($controller->errors)->toContain('#' . $withoutEmail->id);
    expect(deleteFieldLiveIds($withEmail->id))->toBe([$id]);
});
