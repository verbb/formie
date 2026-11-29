<?php
namespace verbb\formie\controllers;

use verbb\formie\elements\db\SubmissionQuery;

use Craft;
use craft\controllers\ElementIndexesController;
use craft\helpers\ChartHelper;
use craft\helpers\DateTimeHelper;

use yii\base\Response;
use yii\web\BadRequestHttpException;
use Exception;

class ChartsController extends ElementIndexesController
{
    // Public Methods
    // =========================================================================

    /**
     * @inheritdoc
     */
    public function actionGetSubmissionsData(): Response
    {
        $this->requirePermission('formie-viewSubmissions');

        $request = Craft::$app->getRequest();

        $startDateParam = $request->getRequiredBodyParam('startDate');
        $endDateParam = $request->getRequiredBodyParam('endDate');

        $startDate = DateTimeHelper::toDateTime($startDateParam);
        $endDate = DateTimeHelper::toDateTime($endDateParam);
        $endDate->modify('+1 day');

        $intervalUnit = ChartHelper::getRunChartIntervalUnit($startDate, $endDate);

        // The criteria configure an element query, so drop any keys that would attach behaviors or events
        $criteria = $request->getParam('criteria');
        $criteria = is_array($criteria) ? $this->_cleanseCriteria($criteria) : [];

        // There must be a better way to do this?
        $checkParams = ['isIncomplete', 'isSpam', 'trashed', 'drafts'];

        foreach ($checkParams as $param) {
            if (isset($criteria[$param])) {
                $criteria[$param] = filter_var($criteria[$param], FILTER_VALIDATE_BOOLEAN);
            }
        }

        $query = clone $this->getElementQuery()->search(null);

        Craft::configure($query, $criteria);

        // Get the chart data table
        $dataTable = ChartHelper::getRunChartDataFromQuery($query, $startDate, $endDate, 'formie_submissions.dateCreated', 'count', '*', [
            'intervalUnit' => $intervalUnit,
            'valueLabel' => Craft::t('formie', 'Submissions'),
            'valueType' => 'number',
        ]);

        // Get the total submissions
        $total = 0;

        foreach ($dataTable['rows'] as $row) {
            $total += $row[1];
        }

        return $this->asJson([
            'dataTable' => $dataTable,
            'total' => $query,
            'totalHtml' => $total,
            'formats' => ChartHelper::formats(),
            'orientation' => Craft::$app->locale->getOrientation(),
            'scale' => $intervalUnit,
            'localeDefinition' => [],
        ]);
    }


    // Private Methods
    // =========================================================================

    /**
     * Removes `on …` and `as …` keys at any depth, matching Craft's `Component::cleanseConfig()`,
     * which only exists from Craft 3.9.4.
     */
    private function _cleanseCriteria(array $criteria): array
    {
        foreach ($criteria as $key => $value) {
            if (is_string($key) && (strncmp($key, 'on ', 3) === 0 || strncmp($key, 'as ', 3) === 0)) {
                unset($criteria[$key]);

                continue;
            }

            if (is_array($value)) {
                $criteria[$key] = $this->_cleanseCriteria($value);
            }
        }

        return $criteria;
    }
}
