<?php

declare(strict_types=1);

// Composer installs the Git archive, so a runtime path under an `export-ignore` entry exists in
// this checkout but not on installed sites.
it('reads runtime files by alias only from paths the Composer archive ships', function (): void {
    $root = dirname(__DIR__, 2);
    $ignored = [];

    foreach (file($root . '/.gitattributes', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $parts = preg_split('/\s+/', trim($line));

        if ($parts[0] !== '' && $parts[0][0] !== '#' && in_array('export-ignore', array_slice($parts, 1), true)) {
            $ignored[] = $parts[0];
        }
    }

    $isIgnored = function (string $path) use ($ignored): bool {
        foreach ($ignored as $pattern) {
            if (str_ends_with($pattern, '/') && str_starts_with($path . '/', $pattern)) {
                return true;
            }

            if (fnmatch($pattern, $path) || (!str_contains($pattern, '/') && fnmatch($pattern, basename($path)))) {
                return true;
            }
        }

        return false;
    };

    $shippedPaths = [];
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/src', FilesystemIterator::SKIP_DOTS));

    foreach ($files as $file) {
        if ($file->getExtension() !== 'php') {
            continue;
        }

        preg_match_all('#[\'"]@verbb/formie/([^\'"]+)[\'"]#', file_get_contents($file->getPathname()), $matches);

        foreach ($matches[1] as $relative) {
            $path = 'src/' . rtrim($relative, '/');
            $shippedPaths[$path] = $isIgnored($path);
        }
    }

    expect($shippedPaths)->toHaveKey('src/web/assets/cp/dist')
        ->and(array_keys(array_filter($shippedPaths)))->toBe([]);
});
