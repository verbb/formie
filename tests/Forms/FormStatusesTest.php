<?php

declare(strict_types=1);

use verbb\formie\Formie;
use verbb\formie\models\FormStatus;

it('resolves form status handles to ids', function (): void {
    $service = Formie::$plugin->getFormStatuses();
    $active = $service->getStatusByHandle('active');

    expect($active)->not->toBeNull()
        ->and($service->resolveStatusId('active'))->toBe((int)$active->id)
        ->and($service->resolveStatusId('draft'))->toBeInt();
})->skip(fn (): bool => !class_exists(\Craft::class) || !\Craft::$app, 'Requires Craft bootstrap');

it('prevents deleting the default form status', function (): void {
    $default = Formie::$plugin->getFormStatuses()->getDefaultStatus();

    expect($default)->not->toBeNull()
        ->and($default->canDelete())->toBeFalse();
})->skip(fn (): bool => !class_exists(\Craft::class) || !\Craft::$app, 'Requires Craft bootstrap');

it('allows deleting unused non-default form statuses', function (): void {
    $status = new FormStatus([
        'name' => 'Temporary',
        'handle' => 'temporary' . uniqid(),
        'color' => 'blue',
    ]);

    expect(Formie::$plugin->getFormStatuses()->saveStatus($status))->toBeTrue()
        ->and($status->canDelete())->toBeTrue();
})->skip(fn (): bool => !class_exists(\Craft::class) || !\Craft::$app, 'Requires Craft bootstrap');

it('resolves missing or invalid form status ids to a configured status', function (): void {
    $service = Formie::$plugin->getFormStatuses();
    $default = $service->getDefaultStatus();

    expect($default)->not->toBeNull()
        ->and($service->resolveStatus(null)?->id)->toBe((int)$default->id)
        ->and($service->resolveStatus(999999)?->id)->toBe((int)$default->id);
})->skip(fn (): bool => !class_exists(\Craft::class) || !\Craft::$app, 'Requires Craft bootstrap');

it('replaces each previous default and honours a form-specific submission status', function (): void {
    $plugin = Formie::$plugin;
    $forms = $plugin->getFormStatuses();
    $submissions = $plugin->getSubmissionStatuses();
    $previousForm = $forms->getDefaultStatus();
    $previousSubmission = $submissions->getDefaultStatus();
    $handle = 'selected' . bin2hex(random_bytes(4));
    $attrs = ['name' => 'Selected', 'handle' => $handle, 'color' => 'blue', 'isDefault' => true];
    $formStatus = new FormStatus($attrs);
    $submissionStatus = new \verbb\formie\models\SubmissionStatus($attrs);

    try {
        expect($forms->saveStatus($formStatus))->toBeTrue()
            ->and($submissions->saveStatus($submissionStatus))->toBeTrue()
            ->and($forms->getDefaultStatus()?->id)->toBe($formStatus->id)
            ->and($submissions->getDefaultStatus()?->id)->toBe($submissionStatus->id)
            ->and($forms->getStatusById($previousForm->id)->isDefault)->toBeFalse()
            ->and($submissions->getStatusById($previousSubmission->id)->isDefault)->toBeFalse()
            ->and((new \verbb\formie\models\Stencil())->getDefaultStatus()?->id)->toBe($submissionStatus->id)
            ->and((new \verbb\formie\elements\Form())->getDefaultStatus()?->id)->toBe($submissionStatus->id)
            ->and((new \verbb\formie\elements\Form(['defaultStatusId' => $previousSubmission->id]))->getDefaultStatus()?->id)->toBe($previousSubmission->id);
    } finally {
        $previousForm->isDefault = true;
        $forms->saveStatus($previousForm);
        $previousSubmission->isDefault = true;
        $submissions->saveStatus($previousSubmission);
        if ($formStatus->id) {
            $forms->deleteStatusById($formStatus->id);
        }
        if ($submissionStatus->id) {
            $submissions->deleteStatusById($submissionStatus->id);
        }
    }
});

it('keeps a status in position when saved with only its editable attributes', function (string $serviceName, string $class): void {
    $service = Formie::$plugin->$serviceName();
    $attributes = ['name' => 'Ordered', 'handle' => 'ordered' . bin2hex(random_bytes(4)), 'color' => 'green'];
    $created = new $class($attributes);
    expect($service->saveStatus($created))->toBeTrue();

    try {
        $before = $service->getStatusById($created->id)->sortOrder;
        $edit = new $class($attributes + ['id' => $created->id, 'description' => 'Edited description']);
        expect($before)->toBeInt()
            ->and($service->saveStatus($edit))->toBeTrue()
            ->and($service->getStatusById($created->id)->description)->toBe('Edited description')
            ->and($service->getStatusById($created->id)->sortOrder)->toBe($before);
    } finally {
        $service->deleteStatusById($created->id);
    }
})->with([
    ['getFormStatuses', FormStatus::class],
    ['getSubmissionStatuses', \verbb\formie\models\SubmissionStatus::class],
]);
