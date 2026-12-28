<?php
/** name, label, id, value, max, rows, hint, error, optional, disabled, loading, attrs */
$id = $props['id'] ?? $props['name'];
$value = (string) ($props['value'] ?? '');
$max = $props['max'] ?? null;
$used = mb_strlen($value);
$loading = !empty($props['loading']);
$control = '<div class="control-wrap"><textarea' . attrs([
    'class' => classes(['control', 'control--area', state_class($props)]),
    'id' => $id,
    'name' => $props['name'],
    'rows' => $props['rows'] ?? 4,
    'required' => empty($props['optional']),
    'disabled' => !empty($props['disabled']),
    'aria-busy' => $loading ? 'true' : null,
    'aria-invalid' => !empty($props['error']) ? 'true' : null,
    'aria-describedby' => trim((!empty($props['hint']) ? "$id-hint " : '') . ($max ? "$id-count " : '') . "$id-error"),
    // No maxlength: it would silently cut pasted text. The counter warns instead.
    'data-max' => $max,
] + ($props['attrs'] ?? [])) . ">\n" . e($value) . '</textarea>'
    . ($loading ? icon('circle-notch', 'control-wrap__icon spinner') : '') . '</div>';

$count = $max === null ? '' : '<p class="' . classes(['count', 'small', 'is-over' => $used > $max]) . '" id="' . e("$id-count") . '">'
    . '<span data-count>' . e(number_format($used) . ' of ' . number_format($max) . ' characters') . '</span></p>'
    . '<p class="sr-only" role="status" data-count-status></p>';

echo component('field', ['id' => $id, 'control_html' => $control, 'count_html' => $count] + $props);
