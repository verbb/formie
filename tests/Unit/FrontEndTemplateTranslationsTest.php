<?php

declare(strict_types=1);

$languages = array_values(array_filter(
    array_map('basename', glob(dirname(__DIR__, 2) . '/src/translations/*', GLOB_ONLYDIR)),
    fn (string $language): bool => $language !== 'en',
));

// Every quoted string the front-end form templates pass through t('formie').
function frontEndTemplateMessages(): array
{
    $messages = [];
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__, 2) . '/src/templates/_special/form-template', FilesystemIterator::SKIP_DOTS));

    foreach ($files as $file) {
        preg_match_all("/(['\"])((?:(?!\\1).)+)\\1\\s*\\|\\s*t\\(\\s*'formie'/", file_get_contents($file->getPathname()), $matches);

        foreach ($matches[2] as $message) {
            $messages[$message] = true;
        }
    }

    return array_keys($messages);
}

// The language files are built from the English one, so a string it lacks can't be translated by any of them.
it('has every front-end template string in the English file', function (): void {
    $english = require dirname(__DIR__, 2) . '/src/translations/en/formie.php';

    expect(array_values(array_filter(frontEndTemplateMessages(), fn (string $message): bool => !array_key_exists($message, $english))))->toBe([]);
});

// Link text written straight into a template, such as a payment summary's link to the provider, can't be translated.
it('has no untranslated link text in the front-end templates', function (): void {
    $bare = [];
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__, 2) . '/src/templates/_special/form-template', FilesystemIterator::SKIP_DOTS));

    foreach ($files as $file) {
        preg_match_all('/<a\\b[^>]*>\\s*([^\\s<{][^<{]*?)\\s*<\\/a>/', file_get_contents($file->getPathname()), $matches);

        foreach ($matches[1] as $text) {
            $bare[] = $text;
        }
    }

    expect($bare)->toBe([]);
});

// Visitors see the front-end form templates, so every string they translate that the English file has should be in each
// shipped language, or it shows in English on that language's sites.
it('has every front-end template string the English file has', function (string $language): void {
    $root = dirname(__DIR__, 2);
    $english = require "{$root}/src/translations/en/formie.php";
    $translations = require "{$root}/src/translations/{$language}/formie.php";

    $missing = array_filter(frontEndTemplateMessages(), fn (string $message): bool => array_key_exists($message, $english) && !array_key_exists($message, $translations));

    expect(array_values($missing))->toBe([]);
})->with($languages);
