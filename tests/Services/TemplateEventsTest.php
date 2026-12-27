<?php

declare(strict_types=1);

use verbb\formie\events\EmailTemplateEvent;
use verbb\formie\events\PdfTemplateEvent;
use verbb\formie\Formie;
use verbb\formie\models\EmailTemplate;
use verbb\formie\models\PdfTemplate;
use verbb\formie\services\EmailTemplates;
use verbb\formie\services\PdfTemplates;

it('gives template event handlers the template model', function (string $service, string $eventName, string $eventClass, string $modelClass): void {
    $component = $service === EmailTemplates::class ? Formie::$plugin->getEmailTemplates() : Formie::$plugin->getPdfTemplates();
    $received = null;
    $handler = function($event) use (&$received): void {
        $received = $event;
    };
    $component->on($eventName, $handler);

    try {
        // An empty template fails validation, after the event has been triggered.
        $template = new $modelClass();
        $component->saveTemplate($template);
    } finally {
        $component->off($eventName, $handler);
    }

    expect($received)->toBeInstanceOf($eventClass)
        ->and($received->template)->toBe($template);
})->with([
    'email' => [EmailTemplates::class, EmailTemplates::EVENT_BEFORE_SAVE_EMAIL_TEMPLATE, EmailTemplateEvent::class, EmailTemplate::class],
    'pdf' => [PdfTemplates::class, PdfTemplates::EVENT_BEFORE_SAVE_PDF_TEMPLATE, PdfTemplateEvent::class, PdfTemplate::class],
]);
