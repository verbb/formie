<?php
namespace verbb\formie\controllers;

use verbb\formie\Formie;
use verbb\formie\models\Settings;


use yii\web\Response;

class SecurityController extends AdminController
{
    // Public Methods
    // =========================================================================

    /**
     * @inheritdoc
     */
    public function actionIndex(): Response
    {
        return $this->renderTemplate('formie/settings/security', []);
    }

}
