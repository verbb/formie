<?php
namespace verbb\formie\server;

use verbb\formie\Formie;
use verbb\formie\elements\Form;

use yii\base\Component;

class ServerRenderPayloadBuilder extends Component
{
    // Public Methods
    // =========================================================================

    public function buildServerRenderPayload(Form $form, array $renderOptions = [], array $populateFormValues = []): array
    {
        $form->setActionUrl('formie/server/submissions/submit');
        $renderOptions['_transportedThemeConfig'] = true;

        // Only the form's HTML is returned, without the script Craft adds to the page to fill in async CSRF inputs.
        if (($csrfInput = $renderOptions['csrfInput'] ?? true) !== false) {
            $renderOptions['csrfInput'] = array_merge(is_array($csrfInput) ? $csrfInput : [], ['async' => false]);
        }

        if ($populateFormValues) {
            Formie::$plugin->getRendering()->populateFormValues($form, $populateFormValues);
        }

        return [
            'html' => (string)Formie::$plugin->getRendering()->renderForm($form, $renderOptions),
        ];
    }

    public function buildRefreshTokensPayload(Form $form): array
    {
        $payload = Formie::$plugin->getFormSessions()->buildTokenPayload($form, true);

        // Cached markup always says version 0, so a returning visitor needs the version a fresh render would have.
        if ($submission = $form->getCurrentSubmission()) {
            $payload['version'] = (int)$submission->stateVersion;
        }

        return $payload;
    }
}
