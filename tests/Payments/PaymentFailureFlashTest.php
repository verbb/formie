<?php

declare(strict_types=1);

use Tests\Support\WebRequestTestHelper;
use verbb\formie\controllers\PaymentStatusController;
use verbb\formie\controllers\server\SubmissionsController as ServerSubmissionsController;
use verbb\formie\controllers\SubmissionsController;
use verbb\formie\elements\Form;
use verbb\formie\elements\Submission;
use verbb\formie\Formie;
use verbb\formie\helpers\PaymentAccess;
use verbb\formie\integrations\payments\Mollie;
use verbb\formie\models\Payment as PaymentModel;

use craft\helpers\UrlHelper;

class PaymentFailureFlashMollie extends Mollie
{
    public function request(string $method, string $uri, array $options = []): mixed
    {
        return ['id' => 'tr_flash' . bin2hex(random_bytes(4)), 'status' => 'open', '_links' => ['checkout' => ['href' => 'https://example.test/checkout']]];
    }
}

it('shows the payment failure message on the form page the visitor returns to', function(string $controller, string $status, string $message): void {
    $integration = new PaymentFailureFlashMollie(['enabled' => true, 'name' => 'Failure flash', 'handle' => 'failureFlash' . bin2hex(random_bytes(5)), 'apiKey' => 'test-flash']);
    Formie::$plugin->getIntegrations()->saveIntegration($integration, false);

    $form = formie()->form()
        ->settings(['submitMethod' => 'ajax', 'errorMessagePosition' => 'bottom-form', 'disableCaptchas' => true])
        ->singleLineTextField('fullName')
        ->paymentField('payment', [
            'paymentIntegration' => $integration->handle,
            'paymentIntegrationType' => PaymentFailureFlashMollie::class,
            'providerSettings' => [$integration->handle => ['currency' => 'EUR', 'amountType' => 'fixed', 'amountFixed' => 10]],
        ])
        ->create();

    WebRequestTestHelper::withWebRequestContext(function($request) use ($form, $controller, $status, $message): void {
        Craft::$app->getUser()->setIdentity(null);
        $formPageUrl = UrlHelper::siteUrl('checkout-form');
        $request->setPathInfo('checkout-form');

        // The visitor loads the form page and submits it, which hands the payment off to the provider.
        $document = new DOMDocument();
        @$document->loadHTML('<?xml encoding="utf-8" ?>' . Formie::$plugin->getRendering()->renderForm($form));
        $body = [];

        foreach ((new DOMXPath($document))->query('//input[@type="hidden"]') as $input) {
            $body[$input->getAttribute('name')] = $input->getAttribute('value');
        }

        $request->getHeaders()->set('Referer', $formPageUrl);
        $request->setBodyParams(array_merge($body, ['formStartedAt' => (string)((int)(microtime(true) * 1000) - 60000), 'formieHoneypot' => '', 'fields' => ['fullName' => 'Payment visitor']]));
        (new $controller('submissions', Formie::$plugin))->runAction('submit');

        $submission = Submission::find()->formId($form->id)->isIncomplete(true)->status(null)->one();
        $payment = Formie::$plugin->getPayments()->getSubmissionPayments($submission)[0] ?? null;
        expect($payment?->status)->toBe(PaymentModel::STATUS_REQUIRES_ACTION);

        // The provider reports the outcome, and the status page polls from its own action URL.
        $payment->status = $status;
        $payment->message = $message;
        Formie::$plugin->getPayments()->savePayment($payment, false);
        $payment = Formie::$plugin->getPayments()->getPaymentByUid($payment->uid);

        $request->setPathInfo('actions/formie/payment-status/poll-status');
        $request->setBodyParams([]);
        $request->setQueryParams(['statusToken' => PaymentAccess::issueStatusToken($payment)]);
        $poll = (new PaymentStatusController('payment-status', Craft::$app))->actionPollStatus();
        expect($poll->data['status'])->toBe($status)
            ->and($poll->data['redirectUrl'])->toBe($formPageUrl);

        // The status page sends the visitor back to the form page, where a fresh render reads the message.
        $request->setPathInfo('checkout-form');
        $request->setQueryParams([]);
        $returned = Form::find()->id($form->id)->one();
        // A real redirected request starts its render sequence again. Preserve that slot in this simulated request.
        $returned->setRenderId($body['renderId']);
        $html = (string)Formie::$plugin->getRendering()->renderForm($returned, [], false);

        expect($html)->toContain($message);
    }, ['method' => 'POST', 'headers' => ['Accept' => 'application/json'], 'requestUri' => '/checkout-form']);
})->with([
    'submit endpoint' => [SubmissionsController::class],
    'server HTML submit endpoint' => [ServerSubmissionsController::class],
])->with([
    'failed' => [PaymentModel::STATUS_FAILED, 'Card declined by the bank.'],
    'cancelled' => [PaymentModel::STATUS_CANCELLED, 'Payment cancelled by the visitor.'],
]);
