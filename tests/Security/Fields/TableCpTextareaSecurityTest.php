<?php

declare(strict_types=1);

use craft\web\View;
use Masterminds\HTML5;
use verbb\formie\fields\Table;
use Tests\Support\WebRequestTestHelper;

function renderTableSubmissionHtml(array $rows): DOMXPath
{
    $html = '';

    WebRequestTestHelper::withWebRequestContext(function() use ($rows, &$html): void {
        $field = new Table([
            'handle' => 'items',
            'columns' => [
                'col1' => ['heading' => 'Item', 'handle' => 'item', 'type' => 'singleline'],
                'col2' => ['heading' => 'Notes', 'handle' => 'notes', 'type' => 'multiline'],
            ],
        ]);

        $view = Craft::$app->getView();
        $mode = $view->getTemplateMode();
        $view->setTemplateMode(View::TEMPLATE_MODE_CP);

        try {
            $html = (string)$field->getSubmissionHtml($field->normalizeValue($rows, null), null);
        } finally {
            $view->setTemplateMode($mode);
        }
    });

    // Parse as a browser does. libxml's HTML parser reads markup inside a textarea, so it can't show a break-out.
    $document = (new HTML5(['disable_html_ns' => true]))->loadHTML('<!DOCTYPE html><html><body>' . $html . '</body></html>');

    return new DOMXPath($document);
}

it('keeps submitted table cells inside their textarea in the CP submission editor', function(): void {
    $cell = 'Widget</textarea><b data-table-marker="1">marker</b>';
    $notes = "Line one\n</TEXTAREA >after";
    $xpath = renderTableSubmissionHtml([['col1' => $cell, 'col2' => $notes]]);

    $textareas = $xpath->query('//textarea');

    expect($xpath->query('//*[@data-table-marker]')->length)->toBe(0)
        ->and($textareas->length)->toBe(2)
        ->and($textareas->item(0)->textContent)->toBe($cell)
        ->and($textareas->item(1)->textContent)->toBe($notes);
});

it('leaves ordinary table cell values and their preview unchanged', function(): void {
    $cell = 'Tom & Jerry <3';
    $xpath = renderTableSubmissionHtml([['col1' => $cell, 'col2' => '']]);

    expect($xpath->query('//textarea')->item(0)->textContent)->toBe($cell)
        ->and(trim($xpath->query('//*[contains(@class, "editable-table-preview")]')->item(0)->textContent))->toBe($cell);
});
