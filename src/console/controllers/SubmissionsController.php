<?php
namespace verbb\formie\console\controllers;

use verbb\formie\Formie;
use verbb\formie\elements\Form;
use verbb\formie\elements\Submission;
use verbb\formie\helpers\ElementQueryHelper;

use Craft;
use craft\console\Controller;
use craft\helpers\Console;
use craft\helpers\DateTimeHelper;
use craft\helpers\Db;
use craft\helpers\FileHelper;

use yii\base\Exception;
use yii\console\ExitCode;

use Throwable;

/**
 * Manages Formie Submissions.
 */
class SubmissionsController extends Controller
{
    // Properties
    // =========================================================================

    public ?string $formId = null;
    public ?string $formHandle = null;
    public bool $spamOnly = false;
    public bool $incompleteOnly = false;
    public ?string $before = null;
    public ?string $after = null;
    public ?string $submissionId = null;
    public ?string $integration = null;
    public ?int $notificationId = null;
    public string $format = 'csv';
    public ?string $output = null;
    public bool $includeSpam = false;
    public bool $includeIncomplete = true;
    public ?string $site = null;
    public ?string $field = null;


    // Public Methods
    // =========================================================================

    public function options($actionID): array
    {
        $options = parent::options($actionID);

        if ($actionID === 'delete') {
            $options[] = 'formId';
            $options[] = 'formHandle';
            $options[] = 'spamOnly';
            $options[] = 'incompleteOnly';
            $options[] = 'before';
            $options[] = 'after';
            $options[] = 'field';
        }

        if ($actionID === 'export') {
            $options[] = 'formId';
            $options[] = 'formHandle';
            $options[] = 'format';
            $options[] = 'output';
            $options[] = 'includeSpam';
            $options[] = 'includeIncomplete';
            $options[] = 'before';
            $options[] = 'after';
            $options[] = 'site';
        }

        if ($actionID === 'run-integration') {
            $options[] = 'submissionId';
            $options[] = 'integration';
        }

        if ($actionID === 'send-notification') {
            $options[] = 'submissionId';
            $options[] = 'notificationId';
        }

        return $options;
    }

    /**
     * Delete Formie submissions.
     */
    public function actionDelete(): int
    {
        $formIds = null;

        if ($this->formId !== null) {
            $formIds = explode(',', $this->formId);
        }

        if ($this->formHandle !== null) {
            $formHandle = explode(',', $this->formHandle);

            $formIds = Form::find()->handle($formHandle)->site('*')->unique()->ids();
        }

        if (!$this->formId && !$this->formHandle) {
            $this->stderr('You must provide either a --form-id or --form-handle option.' . PHP_EOL, Console::FG_RED);

            return ExitCode::UNSPECIFIED_ERROR;
        }

        if (!$formIds) {
            $this->stderr('Unable to find any matching forms.' . PHP_EOL, Console::FG_RED);

            return ExitCode::UNSPECIFIED_ERROR;
        }

        $dates = $this->_parseDateBounds();

        if ($dates === null) {
            return ExitCode::USAGE;
        }

        $fieldFilter = $this->_parseFieldFilter($formIds);

        if ($fieldFilter === false) {
            return ExitCode::USAGE;
        }

        foreach ($formIds as $formId) {
            $query = Submission::find()->formId($formId);

            // Target spam submissions by default
            if ($this->spamOnly) {
                $query->isSpam(true);
            } else {
                $query->isSpam(null);
            }

            // Target incomplete submissions by default
            if ($this->incompleteOnly) {
                $query->isIncomplete(true);
            } else {
                $query->isIncomplete(null);
            }

            if (isset($dates['before'])) {
                $query->before($dates['before']);
            }

            if (isset($dates['after'])) {
                $query->after($dates['after']);
            }

            if ($fieldFilter) {
                $query->field($fieldFilter[0], $fieldFilter[1]);
            }

            $count = (int)$query->count();

            if ($count === 0) {
                $this->stdout('No submissions exist for that criteria.' . PHP_EOL, Console::FG_YELLOW);

                continue;
            }

            $elementsText = $count === 1 ? 'submission' : 'submissions';
            $this->stdout("Deleting {$count} {$elementsText} for form #{$formId} ..." . PHP_EOL, Console::FG_YELLOW);

            $elementsService = Craft::$app->getElements();

            foreach (ElementQueryHelper::eachById($query) as $element) {
                $elementsService->deleteElement($element);

                $this->stdout("Deleted submission #{$element->id} ..." . PHP_EOL, Console::FG_GREEN);
            }
        }

        return ExitCode::OK;
    }

    /**
     * Export Formie submissions to a file.
     */
    public function actionExport(): int
    {
        if (!$this->formId && !$this->formHandle) {
            $this->stderr('You must provide either a --form-id or --form-handle option.' . PHP_EOL, Console::FG_RED);

            return ExitCode::USAGE;
        }

        $formIds = $this->formHandle !== null
            ? Form::find()->handle(explode(',', $this->formHandle))->site('*')->unique()->status(null)->ids()
            : Form::find()->id(explode(',', (string)$this->formId))->site('*')->unique()->status(null)->ids();

        if (!$formIds) {
            $this->stderr('Unable to find any matching forms.' . PHP_EOL, Console::FG_RED);

            return ExitCode::UNSPECIFIED_ERROR;
        }

        $format = strtolower(trim($this->format));

        if (!in_array($format, self::EXPORT_FORMATS, true)) {
            $this->stderr('The --format option must be one of: ' . implode(', ', self::EXPORT_FORMATS) . '.' . PHP_EOL, Console::FG_RED);

            return ExitCode::USAGE;
        }

        $siteIds = [];

        if ($this->site !== null) {
            $site = Craft::$app->getSites()->getSiteByHandle($this->site);

            if (!$site) {
                $this->stderr("Unable to find the site “{$this->site}”." . PHP_EOL, Console::FG_RED);

                return ExitCode::USAGE;
            }

            $siteIds = [(int)$site->id];
        }

        $dates = $this->_parseDateBounds();

        if ($dates === null) {
            return ExitCode::USAGE;
        }

        $reportExport = Formie::$plugin->getReportExport();

        // A console command runs with server access and no signed-in user, so it exports every matching submission and field.
        $report = $reportExport->createSubmissionExportReport([
            'formIds' => $formIds,
            'includeSpam' => $this->includeSpam,
            'includeIncomplete' => $this->includeIncomplete,
            'siteId' => $siteIds,
        ], false);

        $query = Formie::$plugin->getReportQuery()->buildSubmissionQuery($report, null, [], false);

        if (isset($dates['before'])) {
            $query->before($dates['before']);
        }

        if (isset($dates['after'])) {
            $query->after($dates['after']);
        }

        $count = $reportExport->getExportRowCount($query);
        $elementsText = $count === 1 ? 'submission' : 'submissions';
        $this->stdout("Exporting {$count} {$elementsText} ..." . PHP_EOL, Console::FG_YELLOW);

        $columns = $reportExport->getSubmissionExportColumns($report, null, null, false);
        $export = $reportExport->export($report, $format, $query, columnOverride: $columns);
        $path = $this->output !== null ? FileHelper::normalizePath($this->output) : Formie::$plugin->getSettings()->getAbsoluteDefaultExportFolder() . DIRECTORY_SEPARATOR . $export['filename'];

        try {
            FileHelper::createDirectory(dirname($path));

            if (!@rename($export['path'], $path) && !(@copy($export['path'], $path) && @unlink($export['path']))) {
                throw new Exception("Unable to write to $path.");
            }
        } catch (Throwable $e) {
            @unlink($export['path']);
            $this->stderr($e->getMessage() . PHP_EOL, Console::FG_RED);

            return ExitCode::CANTCREAT;
        }

        $this->stdout("Exported submissions to $path" . PHP_EOL, Console::FG_GREEN);

        return ExitCode::OK;
    }

    /**
     * Run an integration on a Formie submission.
     */
    public function actionRunIntegration(): int
    {
        if (!$this->submissionId) {
            $this->stderr('You must provide an --submission-id option.' . PHP_EOL, Console::FG_RED);

            return ExitCode::UNSPECIFIED_ERROR;
        }

        if (!$this->integration) {
            $this->stderr('You must provide an --integration option.' . PHP_EOL, Console::FG_RED);

            return ExitCode::UNSPECIFIED_ERROR;
        }

        $integration = Formie::$plugin->getIntegrations()->getIntegrationByHandle($this->integration);

        if (!$integration) {
            $this->stderr('Unable to find matching integration.' . PHP_EOL, Console::FG_RED);

            return ExitCode::UNSPECIFIED_ERROR;
        }

        if (!$integration::supportsPayloadSending()) {
            $this->stderr('Integration does not support payload sending.' . PHP_EOL, Console::FG_RED);

            return ExitCode::UNSPECIFIED_ERROR;
        }

        $submissionIds = explode(',', $this->submissionId);
        $submissions = Submission::find()->id($submissionIds)->all();

        if (!$submissions) {
            $this->stderr('Unable to find any matching submissions.' . PHP_EOL, Console::FG_RED);

            return ExitCode::UNSPECIFIED_ERROR;
        }

        $failed = false;

        foreach ($submissions as $submission) {
            // Ensure that the integration settings are prepped from the form settings
            $form = $submission->getForm();
            $formSettings = $form->settings->integrations[$this->integration] ?? [];
            $formIntegration = Formie::$plugin->getIntegrations()->createIntegrationRuntime($integration, $formSettings);
            $formIntegration->populateSubmissionContext($submission);

            $result = Formie::$plugin->getIntegrationTriggers()->runManualIntegration($formIntegration, $submission);

            if (!$result->isSuccessful()) {
                $failed = true;
                $this->stderr("Unable to trigger integration for submission #{$submission->id} ..." . PHP_EOL, Console::FG_RED);

                continue;
            }

            $this->stdout("Triggered integration for submission #{$submission->id} ..." . PHP_EOL, Console::FG_GREEN);
        }

        return $failed ? ExitCode::UNSPECIFIED_ERROR : ExitCode::OK;
    }

    /**
     * Send an email notification on a Formie submission.
     */
    public function actionSendNotification(): int
    {
        if (!$this->submissionId) {
            $this->stderr('You must provide an --submission-id option.' . PHP_EOL, Console::FG_RED);

            return ExitCode::UNSPECIFIED_ERROR;
        }

        if (!$this->notificationId) {
            $this->stderr('You must provide an --notification option.' . PHP_EOL, Console::FG_RED);

            return ExitCode::UNSPECIFIED_ERROR;
        }

        $notification = Formie::$plugin->getNotifications()->getNotificationById($this->notificationId);

        if (!$notification) {
            $this->stderr('Unable to find matching notification.' . PHP_EOL, Console::FG_RED);

            return ExitCode::UNSPECIFIED_ERROR;
        }

        $submissionIds = explode(',', $this->submissionId);
        $submissions = Submission::find()->id($submissionIds)->all();

        if (!$submissions) {
            $this->stderr('Unable to find any matching submissions.' . PHP_EOL, Console::FG_RED);

            return ExitCode::UNSPECIFIED_ERROR;
        }

        $failed = false;

        foreach ($submissions as $submission) {
            $result = Formie::$plugin->getNotifications()->sendNotificationEmail($notification, $submission);

            if ($result !== true && !($result['success'] ?? false)) {
                $failed = true;
                $this->stderr("Unable to send notification for submission #{$submission->id} ..." . PHP_EOL, Console::FG_RED);

                continue;
            }

            $this->stdout("Sent notification for submission #{$submission->id} ..." . PHP_EOL, Console::FG_GREEN);
        }

        return $failed ? ExitCode::UNSPECIFIED_ERROR : ExitCode::OK;
    }


    // Private Methods
    // =========================================================================

    private function _parseDateBounds(): ?array
    {
        $dates = [];

        foreach (['before', 'after'] as $bound) {
            if ($this->$bound === null) {
                continue;
            }

            $date = trim($this->$bound) !== '' ? DateTimeHelper::toDateTime($this->$bound) : false;

            if ($date === false) {
                $this->stderr("Invalid --$bound date." . PHP_EOL, Console::FG_RED);

                return null;
            }

            $dates[$bound] = $date;
        }

        return $dates;
    }


    /**
     * Reads `--field=handle:value`, checking every form can match it before anything is deleted. A field criterion
     * the query can't apply would otherwise be dropped, and every submission deleted.
     */
    private function _parseFieldFilter(array $formIds): array|false|null
    {
        if ($this->field === null) {
            return null;
        }

        $parts = explode(':', $this->field, 2);
        $handle = trim($parts[0]);
        $value = $parts[1] ?? '';

        if ($handle === '' || $value === '') {
            $this->stderr('The --field option needs a field handle and a value, such as --field=email:spam@example.com.' . PHP_EOL, Console::FG_RED);

            return false;
        }

        foreach ($formIds as $formId) {
            $form = Form::find()->id($formId)->site('*')->unique()->status(null)->one();
            $field = null;

            foreach ($form?->getFields() ?? [] as $formField) {
                if ($formField->handle === $handle) {
                    $field = $formField;

                    break;
                }
            }

            if (!$field) {
                $this->stderr("Form #{$formId} has no field with the handle “{$handle}”. Use the handle of a field on the form itself, not one inside a Group or Repeater." . PHP_EOL, Console::FG_RED);

                return false;
            }

            if ($field->enableContentEncryption) {
                $this->stderr("The “{$handle}” field on form #{$formId} is encrypted, so its values can't be matched." . PHP_EOL, Console::FG_RED);

                return false;
            }

            if ($field->getValueSql() === null) {
                $this->stderr("Submissions can't be matched by the “{$handle}” field on form #{$formId}." . PHP_EOL, Console::FG_RED);

                return false;
            }
        }

        // Match the value exactly, so commas and asterisks in it can't widen what gets deleted.
        return [$handle, Db::escapeParam($value)];
    }


    // Constants
    // =========================================================================

    private const EXPORT_FORMATS = ['csv', 'json', 'xml', 'xlsx', 'text'];
}
