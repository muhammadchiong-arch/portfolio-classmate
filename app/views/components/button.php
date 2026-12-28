<?php
/** label, variant (primary, secondary, quiet, danger), href, type, icon, icon_after, icon_only, disabled, loading, attrs */
$loading = !empty($props['loading']);
$disabled = !empty($props['disabled']);
$href = $props['href'] ?? null;
$iconOnly = !empty($props['icon_only']);
$tag = $href !== null ? 'a' : 'button';
$attributes = [
    'class' => classes(['button', 'button--' . ($props['variant'] ?? 'secondary'), 'button--icon' => $iconOnly, state_class($props)]),
    'type' => $href === null ? ($props['type'] ?? 'button') : null,
    'href' => $disabled ? null : $href,
    // A loading button keeps focus, so it is marked as busy instead of disabled.
    'disabled' => $disabled && $href === null,
    'aria-disabled' => $loading || ($disabled && $href !== null) ? 'true' : null,
    'aria-busy' => $loading ? 'true' : null,
    'aria-label' => $iconOnly ? $props['label'] : null,
    'title' => $iconOnly ? $props['label'] : null,
] + ($props['attrs'] ?? []);
?>
<<?= $tag . attrs($attributes) ?>>
<?= $loading ? icon('circle-notch', 'spinner') : (isset($props['icon']) ? icon($props['icon']) : '') ?>
<?php if (!$iconOnly): ?><span><?= e($props['label']) ?></span><?php endif ?>
<?= isset($props['icon_after']) ? icon($props['icon_after']) : '' ?>
</<?= $tag ?>>
