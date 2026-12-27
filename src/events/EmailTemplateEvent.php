<?php
namespace verbb\formie\events;

use verbb\formie\models\EmailTemplate;

use yii\base\Event;

class EmailTemplateEvent extends Event
{
    // Properties
    // =========================================================================

    public ?EmailTemplate $template = null;
    public bool $isNew = false;
}
