<?php
declare(strict_types=1);

/**
 * Draws a component from app/views/components.
 * Its CSS and JavaScript are then added to the page automatically.
 *
 * Values are escaped inside the component. A name ending in _html is the
 * exception: it must already be safe HTML, such as another component.
 */
function component(string $name, array $props = []): string
{
    used_components($name);
    return trim(render("components/$name", ['props' => $props]));
}

/** Remembers which components a page used. Call without a name to read the list. */
function used_components(?string $add = null): array
{
    static $used = [];
    if ($add !== null) {
        $used[$add] = true;
    }
    // Shared pieces load first, so the components built on them can adjust them.
    $first = array_intersect(['button', 'field', 'tag'], array_keys($used));
    return array_values(array_unique([...$first, ...array_keys($used)]));
}

/** Prints HTML attributes. False and null are left out, true prints only the name. */
function attrs(array $attributes): string
{
    $html = '';
    foreach ($attributes as $name => $value) {
        if ($value === null || $value === false) {
            continue;
        }
        $html .= ' ' . $name . ($value === true ? '' : '="' . e($value) . '"');
    }
    return $html;
}

/** Joins class names. ['is-on' => $condition] adds a class only when true. */
function classes(array $names): string
{
    $kept = [];
    foreach ($names as $key => $value) {
        if (is_int($key)) {
            $kept[] = $value;
        } elseif ($value) {
            $kept[] = $key;
        }
    }
    return implode(' ', array_filter($kept));
}

/** The style guide freezes a component in one state, such as "hover". Real pages never set this. */
function state_class(array $props): string
{
    $state = $props['state'] ?? '';
    return in_array($state, ['hover', 'pressed', 'focus'], true) ? "is-$state" : '';
}

/** An icon next to text is decoration. Give $label only when the icon stands alone. */
function icon(string $name, string $class = '', ?string $label = null): string
{
    static $names = null;
    $names ??= array_flip(require APP_ROOT . '/app/icons.php');
    if (!isset($names[$name])) {
        throw new LogicException("Unknown icon: $name");
    }
    return '<svg' . attrs([
        'class' => classes(['icon', $class]),
        'aria-hidden' => $label === null ? 'true' : null,
        'role' => $label === null ? null : 'img',
        'aria-label' => $label,
    ]) . '><use href="' . e(asset('icons/phosphor-2.1.1.svg')) . '#' . $name . '"></use></svg>';
}

/** The three font choices. The first one is the default. */
const FONT_PAIRINGS = ['bricolage-geist', 'geist', 'system'];

/** The fonts worth loading early for a pairing. */
function preload_fonts(string $pairing): array
{
    return match ($pairing) {
        'system' => [],
        'geist' => ['geist-6.0.1-latin.woff2'],
        default => ['bricolage-6.0.2-latin.woff2', 'geist-6.0.1-latin.woff2'],
    };
}
