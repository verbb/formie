<?php

declare(strict_types=1);

use craft\elements\User;
use craft\queue\jobs\ReplaceRelations;
use craft\queue\jobs\ResaveElements;
use verbb\formie\elements\Form;
use verbb\formie\elements\SentNotification;
use verbb\formie\elements\Submission;
use verbb\formie\Formie;
use verbb\formie\jobs\DispatchSubmission;
use verbb\formie\jobs\ExportReport;
use verbb\formie\jobs\ImportForm;
use verbb\formie\jobs\ProcessPaymentWebhook;
use verbb\formie\jobs\RebuildUploadReferences;
use verbb\formie\jobs\SendNotification;
use verbb\formie\jobs\TriggerIntegration;
use verbb\formie\jobs\UpdateSubmissionContent;

// Craft doesn’t load a disabled plugin, so it has no instance or translations.
function whileFormieIsDisabled(Closure $callback): mixed
{
    $plugin = Formie::$plugin;
    $i18n = Craft::$app->getI18n();
    $translations = $i18n->translations['formie'];

    Formie::$plugin = null;
    unset($i18n->translations['formie']);

    try {
        return $callback();
    } finally {
        Formie::$plugin = $plugin;
        $i18n->translations['formie'] = $translations;
    }
}

it('keeps a waiting job without stopping the queue while Formie is disabled', function (string $jobClass, array $config, string $description): void {
    $queue = Craft::$app->getQueue();
    $job = new $jobClass($config);
    $id = $queue->push($job);

    try {
        expect($job->getDescription())->toBe($description);

        whileFormieIsDisabled(function () use ($queue, $id, $description): void {
            expect($queue->getJobDetails($id)['job']->getDescription())->toBe($description)
                // An error while Craft names the job is thrown from here, and ends the whole run.
                ->and($queue->executeJob($id))->toBeTrue()
                ->and($queue->isFailed($id))->toBeTrue('The job is kept, so it can be retried once Formie is enabled.');
        });
    } finally {
        $queue->release($id);
    }
})->with([
    'submission recovery' => [DispatchSubmission::class, ['submissionId' => 0, 'dispatchUid' => 'missing'], 'Recovering submission delivery.'],
    'report export' => [ExportReport::class, ['exportFileId' => 0], 'Exporting report'],
    'payment webhook' => [ProcessPaymentWebhook::class, ['receiptId' => 0], 'Processing a verified payment webhook.'],
    'upload index' => [RebuildUploadReferences::class, ['formId' => 0], 'Indexing submission uploads.'],
    'email notification' => [SendNotification::class, ['deliveryAttemptUid' => 'missing'], 'Sending form notification.'],
    'integration' => [TriggerIntegration::class, ['deliveryAttemptUid' => 'missing'], 'Delivering form integrations.'],
    'form import' => [ImportForm::class, ['fileLocation' => '/missing/form.json'], 'Import of JSON \'form.json\'.'],
    'submission content' => [UpdateSubmissionContent::class, ['formId' => 999999], 'Updating form submission content.'],
]);

it('names its elements for Craft’s own jobs while Formie is disabled', function (string $elementType, string $name): void {
    expect($elementType::displayName())->toBe($name)
        ->and(whileFormieIsDisabled(fn(): string => $elementType::displayName()))->toBe($name);
})->with([[Form::class, 'Form'], [Submission::class, 'Submission'], [SentNotification::class, 'Sent Notification']]);

it('doesn’t stop the queue when Craft resaves its elements while Formie is disabled', function (string $elementType, bool $isFailed): void {
    $queue = Craft::$app->getQueue();
    $id = $queue->push(new ResaveElements(['elementType' => $elementType, 'criteria' => ['id' => 999999]]));

    try {
        whileFormieIsDisabled(function () use ($queue, $id, $isFailed): void {
            expect($queue->executeJob($id))->toBeTrue()
                ->and($queue->isFailed($id))->toBe($isFailed);
        });
    } finally {
        $queue->release($id);
    }
})->with([
    // Forms can’t be loaded without Formie, so the job has to be kept rather than finish without resaving anything.
    'forms' => [Form::class, true],
    'sent notifications' => [SentNotification::class, false],
]);

it('keeps a waiting job that replaces relations to its elements while Formie is disabled', function (string $elementType): void {
    $queue = Craft::$app->getQueue();
    // Any element will do as the source, as the job has to fail before it looks for relation fields.
    $id = $queue->push(new ReplaceRelations([
        'sourceElementType' => User::class,
        'targetElementType' => $elementType,
        'sourceIds' => [User::find()->status(null)->one()->id],
        'oldTargetIds' => [999998],
        'newTargetId' => 999999,
    ]));

    try {
        whileFormieIsDisabled(function () use ($queue, $id): void {
            expect($queue->executeJob($id))->toBeTrue()
                ->and($queue->isFailed($id))->toBeTrue('The job is kept, rather than finishing without replacing anything.');
        });

        $queue->retry($id);
        $queue->executeJob($id);

        expect($queue->isFailed($id))->toBeFalse('The job can finish once Formie is enabled.');
    } finally {
        $queue->release($id);
    }
})->with([[Form::class], [Submission::class]])->skip(fn(): bool => !class_exists(ReplaceRelations::class), 'This Craft version doesn’t replace relations in the queue.');

it('can still render a submission while Formie is disabled', function (): void {
    expect(whileFormieIsDisabled(fn(): string => (string)(new Submission(['title' => 'Kept']))->render()))->toContain('Kept');
})->skip(fn(): bool => !method_exists(Submission::class, 'render'), 'This Craft version doesn’t render elements.');
