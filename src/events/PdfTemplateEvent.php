<?php
namespace verbb\formie\events;

use verbb\formie\models\PdfTemplate;

use yii\base\Event;

class PdfTemplateEvent extends Event
{
    // Properties
    // =========================================================================

    public ?PdfTemplate $template = null;
    public bool $isNew = false;
}
