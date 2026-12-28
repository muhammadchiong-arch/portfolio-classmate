<?php
declare(strict_types=1);

/**
 * Phase 3 tests: design tokens, color contrast, and the "do not ship" list.
 * Needs no database or web server:  php tests/design.php
 */

const APP_ROOT = __DIR__ . '/..';
require APP_ROOT . '/app/lib/color.php';

$passed = 0;
$failed = 0;

function check(string $label, bool $ok, string $detail = ''): void
{
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    echo ($ok ? '  pass  ' : '  FAIL  ') . $label . ($ok || $detail === '' ? '' : "  ($detail)") . "\n";
}

/** All files with these endings, as path => contents. Vendor code and licenses are not ours to judge. */
function files(string $folder, array $endings): array
{
    $found = [];
    $walk = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(APP_ROOT . "/$folder", FilesystemIterator::SKIP_DOTS));
    foreach ($walk as $file) {
        if (in_array($file->getExtension(), $endings, true) && !str_contains($file->getPathname(), 'vendor')) {
            $found[substr($file->getPathname(), strlen(APP_ROOT) + 1)] = file_get_contents($file->getPathname());
        }
    }
    return $found;
}

/** The names of files that match a pattern. */
function matching(array $files, string $pattern): string
{
    return implode(', ', array_keys(array_filter($files, static fn (string $text): bool => preg_match($pattern, $text) === 1)));
}

/** The tokens inside the first block that starts with this selector. */
function tokens(string $css, string $selector): array
{
    preg_match('/' . preg_quote($selector, '/') . '\s*\{(.*?)\}/s', $css, $block);
    preg_match_all('/--([\w-]+):\s*([^;]+);/', $block[1] ?? '', $pairs);
    return array_combine($pairs[1], $pairs[2]);
}

$withoutComments = static fn (string $css): string => preg_replace('~/\*.*?\*/~s', '', $css);
$css = array_map($withoutComments, files('public/assets/css', ['css']));
$tokenFile = $css['public/assets/css/tokens.css'];

echo "Themes\n";
$needed = ['bg', 'surface', 'surface-2', 'surface-3', 'text', 'text-2', 'text-muted', 'border', 'border-input',
    'accent', 'on-accent', 'success', 'warning', 'error', 'on-error', 'shadow', 'scrim'];
foreach (themes() as $name => $theme) {
    $set = tokens($tokenFile, "[data-theme=\"$name\"]");
    check("$name defines every token", !array_diff($needed, array_keys($set)), implode(', ', array_diff($needed, array_keys($set))));
    check("$name matches app/themes.php", [$set['bg'], $set['surface'], $set['surface-2'], $set['accent'], $set['on-accent']]
        === [...$theme['backgrounds'], $theme['accent'], $theme['on_accent']]);

    $low = [];
    foreach (['text', 'text-2', 'text-muted', 'accent', 'success', 'warning', 'error'] as $color) {
        if (worst_contrast($set[$color], $theme['backgrounds']) < 4.5) {
            $low[] = $color;
        }
    }
    check("$name text colors reach 4.5:1", $low === [], implode(', ', $low));
    check("$name input borders reach 3:1", worst_contrast($set['border-input'], $theme['backgrounds']) >= 3);
    check("$name button text reaches 4.5:1", contrast($set['on-accent'], $set['accent']) >= 4.5 && contrast($set['on-error'], $set['error']) >= 4.5);
}
check('the platform in dark mode equals Dark Minimalist',
    tokens($tokenFile, '[data-theme="system"]') === tokens($tokenFile, '[data-theme="dark-minimalist"]'));

echo "\nCustom accents\n";
$bad = [];
$count = 0;
$steps = [0, 51, 102, 153, 204, 255];
foreach (themes() as $name => $theme) {
    foreach ($steps as $r) {
        foreach ($steps as $g) {
            foreach ($steps as $b) {
                $wanted = sprintf('#%02X%02X%02X', $r, $g, $b);
                $result = readable_accent($name, $wanted);
                $count++;
                $fine = worst_contrast($wanted, $theme['backgrounds']) >= 4.5;
                if (worst_contrast($result['accent'], $theme['backgrounds']) < 4.5
                    || contrast($result['accent'], $result['on_accent']) < 4.5
                    || ($fine && $result['accent'] !== $wanted) || $result['adjusted'] === $fine) {
                    $bad[] = "$name $wanted";
                }
            }
        }
    }
}
check("$count colors stay readable, and good ones are left alone", $bad === [], implode(', ', array_slice($bad, 0, 5)));
foreach (['red', '#FFF', '#12345G', "#123456\n", '#123456;}'] as $wrong) {
    try {
        readable_accent('modern-blue', $wrong);
        check('refuses ' . json_encode($wrong), false);
    } catch (InvalidArgumentException) {
        check('refuses ' . json_encode($wrong), true);
    }
}

echo "\nStyle rules\n";
$others = array_diff_key($css, ['public/assets/css/tokens.css' => 1]);
$views = files('app/views', ['php']);
$scripts = files('public/assets/js', ['js']);
check('raw colors only in tokens.css', matching($others, '/#[0-9a-f]{3,8}\b|\b(rgb|hsl|oklch)a?\(/i') === '', matching($others, '/#[0-9a-f]{3,8}\b|\b(rgb|hsl|oklch)a?\(/i'));
check('only the allowed corner sizes', matching($others, '/border-radius:(?!\s*0;)(?![^;]*var\(--radius)[^;]*;/') === '', matching($others, '/border-radius:(?!\s*0;)(?![^;]*var\(--radius)[^;]*;/'));
check('no gradients', matching($css, '/gradient\(/') === '');
check('blur only on the public header', matching($css, '/backdrop-filter:\s*blur/') === 'public/assets/css/components/public-header.css');
check('shadows only on things that float', !array_diff(explode(', ', matching($others, '/var\(--shadow\)/')),
    array_map(static fn (string $n): string => "public/assets/css/components/$n.css", ['dialog', 'drawer', 'menu', 'toast'])));
check('no uppercase labels', matching($css, '/text-transform:\s*uppercase/') === '');
check('dvh, not vh', matching($css, '/\d(?<!d)vh\b/') === '');
check('no scroll event listeners', matching($scripts, '/[\'"]scroll[\'"]/') === '');
check('animations move only transform and opacity', matching($css, '/@keyframes[^@]*?(width|height|margin|top|left|right|bottom):/') === '');
check('no em dashes in the interface', matching($views, '/\x{2014}|&mdash;/u') === '');
check('no emoji in the interface', matching($views, '/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u') === '');
check('no filler words', matching($views, '/\b(elevate|seamless|unleash|empower|next-gen)/i') === '');
check('no "Submit" labels', matching($views, "/'label' => 'Submit/i") === '');
check('no outside fonts, icons or scripts', matching($css + $scripts + $views, '~(fonts\.googleapis|cdn\.|unpkg|jsdelivr)~') === '');
check('no inline styles or scripts', matching($views, '/\sstyle="|\son(click|change|submit)=/i') === '');

$icons = require APP_ROOT . '/app/icons.php';
preg_match_all('/<symbol id="([\w-]+)"/', file_get_contents(APP_ROOT . '/public/assets/icons/phosphor-2.1.1.svg'), $symbols);
check(count($icons) . ' icon names match the icon file', $icons === $symbols[1]);

$guide = $views['app/views/pages/style-guide.php'];
$parts = array_diff(array_map(static fn (string $p): string => basename($p, '.php'), glob(APP_ROOT . '/app/views/components/*.php')), ['field']);
$absent = array_filter($parts, static fn (string $part): bool => !str_contains($guide . $views['app/views/layouts/plain.php'], "component('$part'"));
check('the style guide shows all ' . count($parts) . ' components', $absent === [], implode(', ', $absent));

echo "\n$passed passed, $failed failed\n";
exit($failed === 0 ? 0 : 1);
