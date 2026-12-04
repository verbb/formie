<?php

declare(strict_types=1);

const FUI_VARIABLES_SOURCE = '/src/web/assets/frontend/src/css/formie-fui-variables.css';

// Formie 3 shorthand variables hold several values that one Formie 4 token can't take, such as
// `--fui-btn-padding: 0.5rem 1.25rem`, and `--fui-success-color` has no Formie 4 consumer.
const FUI_VARIABLES_NOT_BRIDGED = [
    '--fui-btn-padding',
    '--fui-btn-margin',
    '--fui-btn-container-margin',
    '--fui-btn-container-padding',
    '--fui-input-padding',
    '--fui-input-border',
    '--fui-tab-padding',
    '--fui-check-label-border',
    '--fui-success-color',
];

function fuiVariablesPath(string $path): string
{
    return dirname(__DIR__, 2) . $path;
}

/**
 * @return array<int, array{selector: string, declarations: array<int, array{0: string, 1: string}>}>
 */
function fuiVariablesRules(string $css): array
{
    $css = preg_replace('#/\*.*?\*/#s', '', $css);
    preg_match_all('/([^{}]+)\{([^{}]*)\}/', $css, $matches, PREG_SET_ORDER);
    $rules = [];

    foreach ($matches as $match) {
        preg_match_all('/([\w-]+)\s*:\s*((?:"[^"]*"|\'[^\']*\'|[^;"\'])*);/', $match[2], $declarations, PREG_SET_ORDER);
        $rules[] = [
            'selector' => trim(preg_replace('/\s+/', ' ', $match[1])),
            'declarations' => array_map(static fn(array $declaration): array => [$declaration[1], trim($declaration[2])], $declarations),
        ];
    }

    return $rules;
}

function fuiVariablesTokenDefaults(): array
{
    $defaults = [];

    foreach (fuiVariablesRules((string)file_get_contents(fuiVariablesPath('/packages/formie-browser/src/css/theme/_tokens.css'))) as $rule) {
        if ($rule['selector'] === '.formie-form') {
            foreach ($rule['declarations'] as [$property, $value]) {
                $defaults[$property] = $value;
            }
        }
    }

    return $defaults;
}

// Replace each `var(--fui-…, fallback)` with its fallback, which is the value when no Formie 3 variable is set.
function fuiVariablesWithoutFui(string $value): string
{
    while (($start = strpos($value, 'var(--fui-')) !== false) {
        $depth = 0;
        $comma = null;

        for ($i = $start + 4, $length = strlen($value); $i < $length; $i++) {
            $character = $value[$i];

            if ($character === '(') {
                $depth++;
            } elseif ($character === ')') {
                if ($depth === 0) {
                    break;
                }

                $depth--;
            } elseif ($character === ',' && $depth === 0 && $comma === null) {
                $comma = $i;
            }
        }

        expect($comma)->not->toBeNull("{$value} needs a fallback");

        $value = substr($value, 0, $start) . trim(substr($value, $comma + 1, $i - $comma - 1)) . substr($value, $i + 1);
    }

    return $value;
}

function fuiVariablesInGuide(): array
{
    $guide = (string)file_get_contents(fuiVariablesPath('/docs/get-started/upgrading-from-v3.md'));
    $start = strpos($guide, '#### CSS Variables');
    $section = substr($guide, $start, strpos($guide, '#### Theme Configuration Keys', $start) - $start);
    $mapped = [];

    foreach (explode("\n", $section) as $line) {
        if (!preg_match('/^(`--fui-.+?) \| (.+)$/', $line, $match) || str_starts_with($match[2], 'No equivalent')) {
            continue;
        }

        preg_match_all('/`(--fui-[\w-]+)`/', $match[1], $names);
        $names = $names[1];

        if (preg_match('/`--fui-gray-100` to `--fui-gray-900`/', $match[1])) {
            $names = array_map(static fn(int $step): string => "--fui-gray-{$step}", range(100, 900, 100));
        }

        array_push($mapped, ...$names);
    }

    return array_values(array_unique($mapped));
}

it('only sets custom properties', function(): void {
    foreach (fuiVariablesRules((string)file_get_contents(fuiVariablesPath(FUI_VARIABLES_SOURCE))) as $rule) {
        foreach ($rule['declarations'] as [$property]) {
            expect($property)->toStartWith('--formie-', $rule['selector']);
        }
    }
});

it('falls back to the Formie 4 token defaults when no Formie 3 variables are set', function(): void {
    $defaults = fuiVariablesTokenDefaults();
    $rules = fuiVariablesRules((string)file_get_contents(fuiVariablesPath(FUI_VARIABLES_SOURCE)));
    $copies = [];
    $checked = 0;

    foreach ($rules as $rule) {
        foreach ($rule['declarations'] as [$property, $value]) {
            if (str_starts_with($property, '--formie-legacy-') && !str_ends_with($property, '-from-color')) {
                // A copy of the token as it reaches the element, for the component rules.
                expect($value)->toBe('var(' . str_replace('--formie-legacy-', '--formie-', $property) . ')');
                $copies[$property] = true;
            }
        }
    }

    foreach ($rules as $rule) {
        foreach ($rule['declarations'] as [$property, $value]) {
            if (str_starts_with($property, '--formie-legacy-')) {
                continue;
            }

            $fallback = fuiVariablesWithoutFui($value);

            if ($rule['selector'] === '.formie-form') {
                // Global variables are mapped where the theme sets the token, so the fallback is the theme's default.
                expect($defaults)->toHaveKey($property)
                    ->and($fallback)->toBe($defaults[$property], $property);
            } else {
                // Component variables fall back to the token's value from the form or element.
                $copy = str_replace('--formie-', '--formie-legacy-', $property);

                expect($copies)->toHaveKey($copy)
                    ->and($fallback)->toBeIn(["var({$copy})", "var({$copy}-from-color, var({$copy}))"]);
            }

            $checked++;
        }
    }

    expect($checked)->toBeGreaterThan(100);
});

it('bridges every Formie 3 variable the upgrade guide maps', function(): void {
    $css = (string)file_get_contents(fuiVariablesPath(FUI_VARIABLES_SOURCE));
    preg_match_all('/var\((--fui-[\w-]+)/', $css, $matches);
    $bridged = array_values(array_unique($matches[1]));
    $mapped = fuiVariablesInGuide();

    expect(count($mapped))->toBeGreaterThan(100)
        ->and(array_values(array_diff($mapped, $bridged, FUI_VARIABLES_NOT_BRIDGED)))->toBe([])
        // Nothing is bridged that the guide doesn't document.
        ->and(array_values(array_diff($bridged, $mapped)))->toBe([])
        ->and(array_values(array_intersect($bridged, FUI_VARIABLES_NOT_BRIDGED)))->toBe([]);
});

it('ships built stylesheets that match the source', function(string $path, bool $layered): void {
    $source = (string)file_get_contents(fuiVariablesPath(FUI_VARIABLES_SOURCE));
    $built = (string)file_get_contents(fuiVariablesPath($path));
    $names = static function(string $css): array {
        preg_match_all('/(--(?:fui|formie)-[\w-]+)/', $css, $matches);
        $names = array_count_values($matches[1]);
        ksort($names);

        return $names;
    };

    expect($names($built))->toBe($names($source))
        ->and(str_contains($built, '@layer formie-theme'))->toBe($layered);
})->with([
    'unlayered' => ['/src/web/assets/frontend/dist/css/formie-fui-variables.css', false],
    'layered' => ['/src/web/assets/frontend/dist/layered/css/formie-fui-variables.css', true],
]);
