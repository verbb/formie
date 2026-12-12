<?php
namespace verbb\formie\helpers;

use verbb\formie\Formie;
use verbb\formie\enums\PaymentCapabilityPurpose;
use verbb\formie\fields\Payment;
use verbb\formie\models\Payment as PaymentModel;

use Craft;

use yii\web\TooManyRequestsHttpException;

final class PaymentAccess
{
    // Static Methods
    // =========================================================================

    public static function issueStatusToken(PaymentModel $payment, ?int $issuedAt = null): ?string
    {
        if (!$payment->id || !$payment->uid) {
            return null;
        }

        return PaymentCapabilities::issue(
            PaymentCapabilityPurpose::STATUS,
            $payment->id,
            ['paymentUid' => $payment->uid,
            'integrationId' => $payment->integrationId, 'submissionId' => $payment->submissionId],
            (($issuedAt ?? time()) + self::STATUS_TOKEN_TTL_SECONDS - time())
        );
    }

    public static function resolveStatusToken(?string $token): ?array
    {
        if (!$token) {
            return null;
        }

        $row = PaymentCapabilities::resolve($token, PaymentCapabilityPurpose::STATUS);

        return $row ? self::_resolvePaymentCapability($row) : null;
    }

    public static function issueReturnToken(PaymentModel $payment, ?int $issuedAt = null): ?string
    {
        if (!$payment->id || !$payment->uid) {
            return null;
        }

        return PaymentCapabilities::issue(PaymentCapabilityPurpose::RETURN, $payment->id, [
            'paymentUid' => $payment->uid,
            'integrationId' => $payment->integrationId,
            'submissionId' => $payment->submissionId,
        ], (($issuedAt ?? time()) + self::RETURN_TOKEN_TTL_SECONDS - time()));
    }

    public static function resolveReturnToken(?string $token): ?array
    {
        if (!$token) {
            return null;
        }

        $row = PaymentCapabilities::resolve($token, PaymentCapabilityPurpose::RETURN);

        return $row ? self::_resolvePaymentCapability($row) : null;
    }

    public static function issueProviderSessionToken(string $provider, int $integrationId, string $integrationHandle, ?int $issuedAt = null, ?int $formId = null, ?int $fieldId = null, ?int $siteId = null): ?string
    {
        if (!$formId || !$fieldId || !$siteId || $integrationId <= 0) {
            return null;
        }

        return PaymentCapabilities::issue(PaymentCapabilityPurpose::SESSION, $integrationId, ['provider' => $provider, 'integrationHandle' => $integrationHandle,
            'formId' => $formId, 'fieldId' => $fieldId, 'siteId' => $siteId], (($issuedAt ?? time()) + self::PROVIDER_SESSION_TOKEN_TTL_SECONDS - time()));
    }

    public static function resolveProviderSessionToken(?string $token, string $provider): ?array
    {
        $row = $token ? PaymentCapabilities::resolve($token, PaymentCapabilityPurpose::SESSION) : null;

        if (!$row || ($row['scope']['provider'] ?? null) !== $provider) {
            return null;
        }

        $scope = $row['scope'];
        $form = Formie::$plugin->getForms()->getFormById((int)$scope['formId'], (int)$scope['siteId']);

        if (!$form || !$form->enabled) {
            return null;
        }

        foreach ($form->getFields() as $field) {
            if ((int)$field->id === (int)$scope['fieldId'] && $field instanceof Payment && !$field->getIsDisabled()
                && (int)$field->getPaymentIntegration()?->id === (int)$row['resourceId']) {
                return $scope + ['integrationId' => (int)$row['resourceId'], 'expiresAt' => (int)$row['expiresAt']];
            }
        }

        return null;
    }

    /** A session token can be used more than once, so limit how often each visitor can ask the provider for a session. */
    public static function enforceProviderSessionRateLimit(string $provider, string $token): void
    {
        $identity = md5($token . '|' . Craft::$app->getRequest()->getUserIP());
        $cacheKey = "formie.{$provider}-merchant-session-rate.{$identity}";
        $mutexKey = "formie.{$provider}-merchant-session-rate-lock.{$identity}";
        $cache = Craft::$app->getCache();
        $mutex = Craft::$app->getMutex();
        $now = time();

        if (!$mutex->acquire($mutexKey, 3)) {
            throw new TooManyRequestsHttpException('Payment session is busy.');
        }

        try {
            $entry = $cache->get($cacheKey);

            if (!is_array($entry) || !isset($entry['count'], $entry['resetAt']) || (int)$entry['resetAt'] <= $now) {
                $entry = [
                    'count' => 0,
                    'resetAt' => $now + self::PROVIDER_SESSION_RATE_WINDOW_SECONDS,
                ];
            }

            if ((int)$entry['count'] >= self::PROVIDER_SESSION_RATE_LIMIT) {
                Craft::$app->getResponse()->getHeaders()->set('Retry-After', (string)max(1, (int)$entry['resetAt'] - $now));

                throw new TooManyRequestsHttpException('Too many payment session requests. Please try again shortly.');
            }

            $entry['count'] = (int)$entry['count'] + 1;
            $cache->set($cacheKey, $entry, max(1, (int)$entry['resetAt'] - $now));
        } finally {
            $mutex->release($mutexKey);
        }
    }

    private static function _resolvePaymentCapability(array $row): ?array
    {
        $payment = Formie::$plugin->getPayments()->getPaymentById((int)$row['resourceId']);
        $scope = $row['scope'];

        if ($payment && $payment->uid === ($scope['paymentUid'] ?? null)
            && $payment->integrationId === ($scope['integrationId'] ?? null)
            && $payment->submissionId === ($scope['submissionId'] ?? null)) {
            return [
                'paymentUid' => $payment->uid,
                'paymentId' => $payment->id,
                'purpose' => $row['purpose'],
                'expiresAt' => $row['expiresAt'],
            ];
        }

        return null;
    }


    // Constants
    // =========================================================================

    private const STATUS_TOKEN_TTL_SECONDS = 86400;
    private const RETURN_TOKEN_TTL_SECONDS = 3600;
    private const PROVIDER_SESSION_TOKEN_TTL_SECONDS = 1800;
    private const PROVIDER_SESSION_RATE_LIMIT = 20;
    private const PROVIDER_SESSION_RATE_WINDOW_SECONDS = 60;
}
