<?php
namespace verbb\formie\services;

use verbb\formie\Formie;
use verbb\formie\deprecations\SubmissionStatusesDeprecations;
use verbb\formie\elements\Form;
use verbb\formie\events\SubmissionStatusEvent;
use verbb\formie\helpers\StatusColorHelper;
use verbb\formie\helpers\StringHelper;
use verbb\formie\helpers\Table;
use verbb\formie\models\SubmissionStatus;
use verbb\formie\records\SubmissionStatus as SubmissionStatusRecord;

use Craft;
use craft\base\MemoizableArray;
use craft\db\Query;
use craft\events\ConfigEvent;
use craft\helpers\Db;

use yii\base\Component;

use Throwable;

class SubmissionStatuses extends Component
{
    // Constants
    // =========================================================================

    public const EVENT_BEFORE_SAVE_STATUS = 'beforeSaveStatus';
    public const EVENT_AFTER_SAVE_STATUS = 'afterSaveStatus';
    public const EVENT_BEFORE_DELETE_STATUS = 'beforeDeleteStatus';
    public const EVENT_BEFORE_APPLY_STATUS_DELETE = 'beforeApplyStatusDelete';
    public const EVENT_AFTER_DELETE_STATUS = 'afterDeleteStatus';
    public const CONFIG_SUBMISSION_STATUSES_KEY = 'formie.statuses';


    // Traits
    // =========================================================================

    use SubmissionStatusesDeprecations;


    // Properties
    // =========================================================================

    private ?MemoizableArray $_statuses = null;


    // Public Methods
    // =========================================================================

    public function invalidateCaches(): void
    {
        $this->_statuses = null;
    }

    public function getAllStatuses(): array
    {
        return $this->_statuses()->all();
    }

    public function getSubmissionStatusesForForm(?Form $form): array
    {
        return Formie::$plugin->getFormGroupPolicy()->getSubmissionStatusesForForm($form);
    }

    public function getStatusesArray(): array
    {
        $statuses = [];

        foreach ($this->getAllStatuses() as $status) {
            $statuses[$status->handle] = [
                'label' => $status->name,
                'color' => StatusColorHelper::resolveColor($status->color, $status->handle),
            ];
        }

        return $statuses;
    }

    public function getStatusById(int $id): ?SubmissionStatus
    {
        return $this->_statuses()->firstWhere('id', $id);
    }

    public function getStatusByHandle(string $handle): ?SubmissionStatus
    {
        return $this->_statuses()->firstWhere('handle', $handle, true);
    }

    public function getStatusByUid(string $uid): ?SubmissionStatus
    {
        return $this->_statuses()->firstWhere('uid', $uid, true);
    }

    public function getDefaultStatus(): ?SubmissionStatus
    {
        return $this->_statuses()->firstWhere('isDefault', true);
    }

    public function getDefaultStatusOrFirst(): ?SubmissionStatus
    {
        return $this->getDefaultStatus() ?? $this->getAllStatuses()[0] ?? null;
    }

    public function resolveStatusId(string $value): ?int
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        if ($status = $this->getStatusByHandle($value)) {
            return (int)$status->id;
        }

        $normalized = strtolower($value);

        foreach ($this->getAllStatuses() as $status) {
            if (strtolower((string)$status->handle) === $normalized) {
                return (int)$status->id;
            }

            if (strtolower((string)$status->name) === $normalized) {
                return (int)$status->id;
            }
        }

        return null;
    }

    public function resolveStatusIdParam(array|string $value): mixed
    {
        if (is_array($value)) {
            $resolvedIds = [];

            foreach ($value as $candidate) {
                $resolvedId = $this->resolveStatusId((string)$candidate);

                if ($resolvedId !== null) {
                    $resolvedIds[] = $resolvedId;
                }
            }

            if ($resolvedIds) {
                return $resolvedIds;
            }
        } else {
            $trimmedValue = trim($value);
            $normalizedValue = strtolower($trimmedValue);
            $resolvedId = $this->resolveStatusId($trimmedValue);

            if ($resolvedId !== null) {
                return $resolvedId;
            }

            if (str_starts_with($normalizedValue, 'not ')) {
                $candidate = trim(substr($trimmedValue, 4));
                $resolvedId = $this->resolveStatusId($candidate);

                if ($resolvedId !== null) {
                    return "not {$resolvedId}";
                }
            }
        }

        return (new Query())
            ->select(['id'])
            ->from([Table::FORMIE_SUBMISSION_STATUSES])
            ->where(Db::parseParam('handle', $value))
            ->scalar();
    }

    public function reorderStatuses(array $statusIds): bool
    {
        $projectConfig = Craft::$app->getProjectConfig();

        $uidsByIds = Db::uidsByIds(Table::FORMIE_SUBMISSION_STATUSES, $statusIds);

        foreach ($statusIds as $statusOrder => $statusId) {
            if (!empty($uidsByIds[$statusId])) {
                $statusUid = $uidsByIds[$statusId];
                $projectConfig->set(self::CONFIG_SUBMISSION_STATUSES_KEY . '.' . $statusUid . '.sortOrder', $statusOrder + 1, 'Reorder statuses');
            }
        }

        return true;
    }

    public function getSubmissionCountByStatus(): array
    {
        $countGroupedByStatusId = (new Query())
            ->select(['[[s.statusId]]', 'count(s.id) as submissionCount'])
            ->where(['[[e.dateDeleted]]' => null])
            ->from(['s' => Table::FORMIE_SUBMISSIONS])
            ->leftJoin(['e' => Table::ELEMENTS], '[[s.id]] = [[e.id]]')
            ->groupBy(['[[s.statusId]]'])
            ->indexBy('statusId')
            ->all();

        // For those not in the groupBy
        $allStatuses = $this->getAllStatuses();

        foreach ($allStatuses as $status) {
            if (!isset($countGroupedByStatusId[$status->id])) {
                $countGroupedByStatusId[$status->id] = [
                    'orderStatusId' => $status->id,
                    'handle' => $status->handle,
                    'orderCount' => 0,
                ];
            }

            // Make sure all have their handle
            $countGroupedByStatusId[$status->id]['handle'] = $status->handle;
        }

        return $countGroupedByStatusId;
    }

    public function saveStatus(SubmissionStatus $status, bool $runValidation = true): bool
    {
        $isNewStatus = !(bool)$status->id;

        // Fire a 'beforeSaveStatus' event
        if ($this->hasEventHandlers(self::EVENT_BEFORE_SAVE_STATUS)) {
            $this->trigger(self::EVENT_BEFORE_SAVE_STATUS, new SubmissionStatusEvent([
                'status' => $status,
                'isNew' => $isNewStatus,
            ]));
        }

        if ($runValidation && !$status->validate()) {
            Formie::info('Status not saved due to validation error.');

            return false;
        }

        if ($isNewStatus) {
            $status->uid = StringHelper::UUID();

            $status->sortOrder = (new Query())
                ->from([Table::FORMIE_SUBMISSION_STATUSES])
                ->max('[[sortOrder]]') + 1;
        } else {
            if (!$status->uid) {
                $status->uid = Db::uidById(Table::FORMIE_SUBMISSION_STATUSES, $status->id);
            }

            $status->sortOrder ??= $this->getStatusById($status->id)?->sortOrder;
        }

        // Make sure no statuses that are not archived share the handle
        $existingStatus = $this->getStatusByHandle($status->handle);

        if ($existingStatus && (!$status->id || $status->id != $existingStatus->id)) {
            $status->addError('handle', Craft::t('formie', 'That handle is already in use'));

            return false;
        }

        $projectConfig = Craft::$app->getProjectConfig();
        $configPath = self::CONFIG_SUBMISSION_STATUSES_KEY . '.' . $status->uid;
        $projectConfig->set($configPath, $status->getConfig(), "Save the “{$status->handle}” status");

        if ($status->isDefault) {
            foreach ($this->getAllStatuses() as $otherStatus) {
                if ($otherStatus->isDefault && $otherStatus->uid !== $status->uid) {
                    $otherPath = self::CONFIG_SUBMISSION_STATUSES_KEY . '.' . $otherStatus->uid;
                    $otherConfig = $projectConfig->get($otherPath) ?? $otherStatus->getConfig();
                    $otherConfig['isDefault'] = false;
                    $projectConfig->set($otherPath, $otherConfig);
                }
            }
        }

        if ($isNewStatus) {
            $status->id = Db::idByUid(Table::FORMIE_SUBMISSION_STATUSES, $status->uid);
        }

        return true;
    }

    public function handleChangedSubmissionStatus(ConfigEvent $event): void
    {
        $statusUid = $event->tokenMatches[0];
        $data = $event->newValue;

        $transaction = Craft::$app->getDb()->beginTransaction();

        try {
            $statusRecord = $this->_getStatusRecord($statusUid, true);
            $isNewStatus = $statusRecord->getIsNewRecord();

            $statusRecord->name = $data['name'];
            $statusRecord->handle = $data['handle'];
            $statusRecord->color = $data['color'];
            $statusRecord->description = $data['description'] ?? null;
            $statusRecord->sortOrder = $data['sortOrder'];
            $statusRecord->isDefault = $data['isDefault'] ?? false;
            $statusRecord->uid = $statusUid;

            if ((bool)$statusRecord->dateDeleted) {
                $statusRecord->restore();
            } else {
                $statusRecord->save(false);
            }

            $transaction->commit();
        } catch (Throwable $e) {
            $transaction->rollBack();

            throw $e;
        }

        // Clear caches
        $this->_statuses = null;

        // Fire an 'afterSaveStatus' event
        if ($this->hasEventHandlers(self::EVENT_AFTER_SAVE_STATUS)) {
            $this->trigger(self::EVENT_AFTER_SAVE_STATUS, new SubmissionStatusEvent([
                'status' => $this->getStatusById($statusRecord->id),
                'isNew' => $isNewStatus,
            ]));
        }
    }

    public function deleteStatusById(int $id): bool
    {
        $status = $this->getStatusById($id);

        if (!$status) {
            return false;
        }

        return $this->deleteStatus($status);
    }

    public function deleteStatus(SubmissionStatus $status): bool
    {
        // Can't delete the default status
        if ($status->isDefault) {
            return false;
        }

        // Fire a 'beforeDeleteStatus' event
        if ($this->hasEventHandlers(self::EVENT_BEFORE_DELETE_STATUS)) {
            $this->trigger(self::EVENT_BEFORE_DELETE_STATUS, new SubmissionStatusEvent([
                'status' => $status,
            ]));
        }

        Craft::$app->getProjectConfig()->remove(self::CONFIG_SUBMISSION_STATUSES_KEY . '.' . $status->uid, "Delete status “{$status->handle}”");

        return true;
    }

    public function handleDeletedSubmissionStatus(ConfigEvent $event): void
    {
        $uid = $event->tokenMatches[0];
        $statusRecord = $this->_getStatusRecord($uid);

        if ($statusRecord->getIsNewRecord()) {
            return;
        }

        $status = $this->getStatusById($statusRecord->id);

        // Fire a 'beforeApplyStatusDelete' event
        if ($this->hasEventHandlers(self::EVENT_BEFORE_APPLY_STATUS_DELETE)) {
            $this->trigger(self::EVENT_BEFORE_APPLY_STATUS_DELETE, new SubmissionStatusEvent([
                'status' => $status,
            ]));
        }

        $transaction = Craft::$app->getDb()->beginTransaction();

        try {
            Craft::$app->getDb()->createCommand()
                ->softDelete(Table::FORMIE_SUBMISSION_STATUSES, ['id' => $statusRecord->id])
                ->execute();

            $transaction->commit();
        } catch (Throwable $e) {
            $transaction->rollBack();

            throw $e;
        }

        // Fire an 'afterDeleteStatus' event
        if ($this->hasEventHandlers(self::EVENT_AFTER_DELETE_STATUS)) {
            $this->trigger(self::EVENT_AFTER_DELETE_STATUS, new SubmissionStatusEvent([
                'status' => $status,
            ]));
        }
    }


    // Private Methods
    // =========================================================================

    private function _statuses(): MemoizableArray
    {
        if (!isset($this->_statuses)) {
            $statuses = [];

            foreach ($this->_createStatusesQuery()->all() as $result) {
                $statuses[] = new SubmissionStatus($result);
            }

            $this->_statuses = new MemoizableArray($statuses);
        }

        return $this->_statuses;
    }

    private function _createStatusesQuery(): Query
    {
        return (new Query())
            ->select([
                'id',
                'name',
                'handle',
                'color',
                'description',
                'sortOrder',
                'isDefault',
                'dateDeleted',
                'uid',
            ])
            ->from([Table::FORMIE_SUBMISSION_STATUSES])
            ->where(['dateDeleted' => null])
            ->orderBy(['sortOrder' => SORT_ASC]);
    }

    private function _getStatusRecord(string $uid, bool $withTrashed = false): SubmissionStatusRecord
    {
        $query = $withTrashed ? SubmissionStatusRecord::findWithTrashed() : SubmissionStatusRecord::find();
        $query->andWhere(['uid' => $uid]);

        return $query->one() ?? new SubmissionStatusRecord();
    }
}
