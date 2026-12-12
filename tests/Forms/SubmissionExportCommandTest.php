<?php

declare(strict_types=1);

use craft\helpers\Db;
use craft\helpers\Json;
use verbb\formie\Formie;
use verbb\formie\console\controllers\SubmissionsController;
use verbb\formie\elements\Submission;
use verbb\formie\helpers\Table;

use yii\console\ExitCode;

function exportCommandController(): SubmissionsController
{
    return new class('submissions', Formie::$plugin) extends SubmissionsController {
        public string $out = '';
        public string $errors = '';
        public function stdout($string) { $this->out .= $string; return strlen($string); }
        public function stderr($string) { $this->errors .= $string; return strlen($string); }
    };
}

function exportCommandForm(): array
{
    $form = formie()->form(['title' => 'Export Command ' . uniqid()])
        ->singleLineTextField('yourName', ['label' => 'Your Name'])
        ->emailField('emailAddress', ['label' => 'Email Address'])
        ->create();
    $submissions = [];

    foreach (['complete' => [], 'incomplete' => ['isIncomplete' => true], 'spam' => ['isSpam' => true]] as $key => $state) {
        $submission = formie()->submission($form)->with(['yourName' => ucfirst($key) . ' Person', 'emailAddress' => $key . '@example.test'])->save();

        if ($state) {
            Db::update(Table::FORMIE_SUBMISSIONS, $state, ['id' => $submission->id]);
        }

        $submissions[$key] = $submission->id;
    }

    return [$form, $submissions];
}

function exportCommandPath(string $extension): string
{
    return Craft::$app->getPath()->getTempPath() . '/formie-export-command-' . uniqid() . '.' . $extension;
}

it('exports a form’s submissions to a CSV file without a signed-in user', function (): void {
    [$form, $ids] = exportCommandForm();
    $path = exportCommandPath('csv');
    $controller = exportCommandController();
    $controller->formHandle = $form->handle;
    $controller->output = $path;

    expect(Craft::$app->getUser()->getIdentity())->toBeNull();

    try {
        expect($controller->actionExport())->toBe(ExitCode::OK)
            ->and($controller->out)->toContain('Exporting 2 submissions')
            ->and($controller->out)->toContain($path);

        $rows = array_map('str_getcsv', file($path, FILE_IGNORE_NEW_LINES));
        $header = $rows[0];
        $values = array_map(fn(array $row): array => array_combine($header, $row), array_slice($rows, 1));

        expect($header)->toContain('Your Name')
            ->and($header)->toContain('Email Address')
            ->and(array_column($values, 'Email Address'))->toEqualCanonicalizing(['complete@example.test', 'incomplete@example.test']);
    } finally {
        @unlink($path);
    }
});

it('includes spam, leaves out incomplete submissions and writes other formats when asked', function (): void {
    [$form, $ids] = exportCommandForm();
    $path = exportCommandPath('json');
    $controller = exportCommandController();
    $controller->formId = (string)$form->id;
    $controller->format = 'json';
    $controller->includeSpam = true;
    $controller->includeIncomplete = false;
    $controller->output = $path;

    try {
        expect($controller->actionExport())->toBe(ExitCode::OK);

        $rows = Json::decode(file_get_contents($path));

        expect(array_column($rows, 'Email Address'))->toEqualCanonicalizing(['complete@example.test', 'spam@example.test']);
    } finally {
        @unlink($path);
    }
});

it('limits the export by creation date', function (): void {
    [$form, $ids] = exportCommandForm();
    Db::update(Table::FORMIE_SUBMISSIONS, ['dateCreated' => '2025-06-01 00:00:00'], ['id' => $ids['complete']]);
    Db::update('{{%elements}}', ['dateCreated' => '2025-06-01 00:00:00'], ['id' => $ids['complete']]);
    $path = exportCommandPath('csv');
    $controller = exportCommandController();
    $controller->formHandle = $form->handle;
    $controller->before = '2026-01-01';
    $controller->output = $path;

    try {
        expect($controller->actionExport())->toBe(ExitCode::OK)
            ->and($controller->out)->toContain('Exporting 1 submission ');
        expect(file_get_contents($path))->toContain('complete@example.test')
            ->and(file_get_contents($path))->not->toContain('incomplete@example.test');
    } finally {
        @unlink($path);
    }
});

it('writes to the export folder by default', function (): void {
    [$form] = exportCommandForm();
    $controller = exportCommandController();
    $controller->formHandle = $form->handle;

    expect($controller->actionExport())->toBe(ExitCode::OK);

    preg_match('/Exported submissions to (\S+)/', $controller->out, $matches);
    $path = $matches[1] ?? '';

    try {
        expect(dirname($path))->toBe(Formie::$plugin->getSettings()->getAbsoluteDefaultExportFolder())
            ->and(basename($path))->toStartWith($form->handle . '-submissions-')
            ->and(is_file($path))->toBeTrue();
    } finally {
        @unlink($path);
    }
});

it('refuses missing forms, unknown formats, sites and dates', function (array $options, string $message): void {
    [$form] = exportCommandForm();
    $controller = exportCommandController();
    $controller->formHandle = $form->handle;

    foreach ($options as $name => $value) {
        $controller->{$name} = $value;
    }

    expect($controller->actionExport())->not->toBe(ExitCode::OK)
        ->and($controller->errors)->toContain($message);
})->with([
    'no form' => [['formHandle' => null], '--form-id or --form-handle'],
    'unknown form' => [['formHandle' => 'noSuchForm' . 'Handle'], 'Unable to find any matching forms.'],
    'format' => [['format' => 'pdf'], '--format'],
    'site' => [['site' => 'noSuchSite'], 'noSuchSite'],
    'date' => [['after' => 'not-a-date'], '--after'],
]);
