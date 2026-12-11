<?php

declare(strict_types=1);

$languages = array_values(array_filter(
    array_map('basename', glob(dirname(__DIR__, 2) . '/src/translations/*', GLOB_ONLYDIR)),
    fn (string $language): bool => $language !== 'en',
));

// Visitors see the front-end form templates, so every string they translate that the English file has should be in each
// shipped language, or it shows in English on that language's sites.
it('has every front-end template string the English file has', function (string $language): void {
    $root = dirname(__DIR__, 2);
    $english = require "{$root}/src/translations/en/formie.php";
    $translations = require "{$root}/src/translations/{$language}/formie.php";
    $missing = [];

    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("{$root}/src/templates/_special/form-template", FilesystemIterator::SKIP_DOTS));

    foreach ($files as $file) {
        preg_match_all("/(['\"])((?:(?!\\1).)+)\\1\\s*\\|\\s*t\\(\\s*'formie'/", file_get_contents($file->getPathname()), $matches);

        foreach ($matches[2] as $message) {
            if (array_key_exists($message, $english) && !array_key_exists($message, $translations)) {
                $missing[$message] = true;
            }
        }
    }

    expect(array_keys($missing))->toBe([]);
})->with($languages);
