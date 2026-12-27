<?php

declare(strict_types=1);

require_once __DIR__ . '/Support/Factories/functions.php';
require_once __DIR__ . '/Support/submission-workflow.php';

pest()
    ->extend(Tests\General\TestCase::class)
    ->in('Fields', 'Forms', 'Submissions', 'Queries', 'Integrations', 'Performance', 'Migrations', 'Frontend', 'Security', 'Theme', 'Services', 'Helpers', 'Notifications', 'References', 'Reports', 'Prosemirror', 'Payments', 'Cleanup', 'Models');

pest()->in('Unit');

// These assertions read Yii's buffer directly. Retain messages for each test,
// then flush and restore the interval so suite order cannot discard the evidence.
pest()->beforeEach(function (): void {
    $this->integrationLogger = Craft::getLogger();
    $this->integrationLogFlushInterval = $this->integrationLogger->flushInterval;
    $this->integrationLogger->flushInterval = 0;
})->afterEach(function (): void {
    try {
        $this->integrationLogger->flush();
    } finally {
        $this->integrationLogger->flushInterval = $this->integrationLogFlushInterval;
    }
})->in(
    'Integrations/IntegrationDiagnosticSecretsTest.php',
    'Integrations/MissingIntegrationDiagnosticTest.php',
    'Integrations/SalesforceClientCredentialsTest.php',
    'Integrations/SalesforceFormSettingsFetchTest.php',
    'Integrations/SalesforceRequestDiagnosticsTest.php',
    'Security/Rendering/HtmlFieldTwigSandboxSecurityTest.php',
    'Submissions/SubmissionLogPrivacyTest.php',
);

expect()->extend('toHaveFieldError', function (string $fieldHandle) {
    $errors = $this->value->getErrors($fieldHandle);

    if (!$errors) {
        $errors = $this->value->getErrors("field:{$fieldHandle}");
    }

    return expect($errors)->not->toBeEmpty();
});

// Synthetic performance fixtures must not accumulate into later workload sizes.
// Keep transactions local to these tests; delivery/concurrency tests need commits.
pest()->beforeEach(function (): void {
    $this->performanceTransaction = Craft::$app->getDb()->beginTransaction();
})->afterEach(function (): void {
    $this->performanceTransaction->rollBack();
    \verbb\formie\Formie::$plugin->getForms()->invalidateFormCaches();
    \verbb\formie\Formie::$plugin->getFields()->resetFieldRegistryCache();
    Craft::$app->getGql()->flushCaches();
})->in('Performance');
