<?php
namespace verbb\formie\controllers;

use craft\web\Controller;

abstract class AdminController extends Controller
{
    // Public Methods
    // =========================================================================

    /**
     * Formie's settings, templates, import/export and migration screens are admin-only in the control
     * panel, so their actions are too. Without this, any logged-in front-end user could call them.
     */
    public function beforeAction($action)
    {
        $this->requireAdmin(false);

        return parent::beforeAction($action);
    }
}
