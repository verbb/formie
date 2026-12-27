<?php

declare(strict_types=1);

use verbb\formie\console\controllers\MigrateController;
use verbb\formie\Formie;

it('accepts the submission batch size by either option name', function (string $option): void {
    $controller = new class('migrate', Formie::$plugin) extends MigrateController {
        public function actionFreeform5(): int
        {
            return 0;
        }
    };

    expect($controller->runAction('freeform5', [$option => '25']))->toBe(0);

    $config = (new ReflectionMethod(MigrateController::class, '_getFreeformMigrationConfig'))->invoke($controller, 1);

    expect($config['submissionBatchSize'] ?? null)->toBe(25);
})->with(['short' => 'batch-size', 'full' => 'submission-batch-size']);
