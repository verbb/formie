<?php
namespace verbb\formie\controllers;

use verbb\formie\Formie;
use verbb\formie\models\Settings;


use yii\web\Response;

class BehaviourController extends AdminController
{
    // Public Methods
    // =========================================================================

    /**
     * @inheritdoc
     */
    public function actionIndex(): Response
    {
        return $this->renderTemplate('formie/settings/behaviour', []);
    }

}
