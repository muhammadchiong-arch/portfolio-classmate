<?php
declare(strict_types=1);

/**
 * Color checks for custom accents.
 * "Contrast" runs from 1 (identical) to 21 (black on white). Text needs 4.5.
 */

const MIN_CONTRAST = 4.5;

function themes(): array
{
    static $themes = null;
    return $themes ??= require APP_ROOT . '/app/themes.php';
}

/** Red, green and blue as light amounts from 0 to 1. */
function hex_to_linear(string $hex): array
{
    return array_map(static function (string $pair): float {
        $value = hexdec($pair) / 255;
        return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
    }, str_split(substr($hex, 1), 2));
}

function luminance(string $hex): float
{
    [$r, $g, $b] = hex_to_linear($hex);
    return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
}

function contrast(string $one, string $two): float
{
    $a = luminance($one);
    $b = luminance($two);
    return (max($a, $b) + 0.05) / (min($a, $b) + 0.05);
}

/** The lowest contrast against the page, cards, and quiet areas of a theme. */
function worst_contrast(string $color, array $backgrounds): float
{
    return min(array_map(static fn (string $background): float => contrast($color, $background), $backgrounds));
}

/**
 * Makes an owner's accent readable on their theme.
 * Keeps the hue and changes only the lightness, by as little as possible.
 * Returns ['accent' => ..., 'on_accent' => ..., 'adjusted' => bool].
 */
function readable_accent(string $theme, ?string $wanted): array
{
    $settings = themes()[$theme] ?? throw new InvalidArgumentException('Unknown theme');
    if ($wanted === null) {
        return ['accent' => $settings['accent'], 'on_accent' => $settings['on_accent'], 'adjusted' => false];
    }
    if (!preg_match('/\A#[0-9a-f]{6}\z/i', $wanted)) {
        throw new InvalidArgumentException('Not a color');
    }

    $accent = strtoupper($wanted);
    $backgrounds = $settings['backgrounds'];
    $adjusted = false;

    if (worst_contrast($accent, $backgrounds) < MIN_CONTRAST) {
        [$lightness, $chroma, $hue] = hex_to_oklch($accent);
        // Halve the gap repeatedly to find the lightness closest to the original that passes.
        $fails = $lightness;
        $passes = $settings['dark'] ? 1.0 : 0.0;
        for ($i = 0; $i < 20; $i++) {
            $middle = ($fails + $passes) / 2;
            if (worst_contrast(oklch_to_hex($middle, $chroma, $hue), $backgrounds) >= MIN_CONTRAST) {
                $passes = $middle;
            } else {
                $fails = $middle;
            }
        }
        $accent = oklch_to_hex($passes, $chroma, $hue);
        $adjusted = true;
    }

    $dark = '#0B0D10';
    $light = '#FFFFFF';
    return [
        'accent' => $accent,
        'on_accent' => contrast($accent, $dark) >= contrast($accent, $light) ? $dark : $light,
        'adjusted' => $adjusted,
    ];
}

/** OKLCH describes a color as lightness, strength and hue, close to how people see it. */
function hex_to_oklch(string $hex): array
{
    [$r, $g, $b] = hex_to_linear($hex);
    $l = (0.4122214708 * $r + 0.5363325363 * $g + 0.0514459929 * $b) ** (1 / 3);
    $m = (0.2119034982 * $r + 0.6806995451 * $g + 0.1073969566 * $b) ** (1 / 3);
    $s = (0.0883024619 * $r + 0.2817188376 * $g + 0.6299787005 * $b) ** (1 / 3);
    $lightness = 0.2104542553 * $l + 0.7936177850 * $m - 0.0040720468 * $s;
    $a = 1.9779984951 * $l - 2.4285922050 * $m + 0.4505937099 * $s;
    $bb = 0.0259040371 * $l + 0.7827717662 * $m - 0.8086757660 * $s;
    return [$lightness, hypot($a, $bb), atan2($bb, $a)];
}

/** Some strong colors do not exist at every lightness, so the strength is lowered until one does. */
function oklch_to_hex(float $lightness, float $chroma, float $hue): string
{
    for ($step = 0; $step <= 50; $step++) {
        $a = $chroma * (1 - $step / 50) * cos($hue);
        $b = $chroma * (1 - $step / 50) * sin($hue);
        $l = ($lightness + 0.3963377774 * $a + 0.2158037573 * $b) ** 3;
        $m = ($lightness - 0.1055613458 * $a - 0.0638541728 * $b) ** 3;
        $s = ($lightness - 0.0894841775 * $a - 1.2914855480 * $b) ** 3;
        $rgb = [
            4.0767416621 * $l - 3.3077115913 * $m + 0.2309699292 * $s,
            -1.2684380046 * $l + 2.6097574011 * $m - 0.3413193965 * $s,
            -0.0041960863 * $l - 0.7034186147 * $m + 1.7076147010 * $s,
        ];
        if (min($rgb) >= -0.0005 && max($rgb) <= 1.0005) {
            break;
        }
    }
    return '#' . implode('', array_map(static function (float $value): string {
        $value = min(1, max(0, $value));
        $value = $value <= 0.0031308 ? $value * 12.92 : 1.055 * $value ** (1 / 2.4) - 0.055;
        return sprintf('%02X', (int) round($value * 255));
    }, $rgb));
}
