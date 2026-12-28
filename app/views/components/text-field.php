<?php
/** name, label, id, type, value, hint, error, optional, autocomplete, disabled, loading, attrs */
$id = $props['id'] ?? $props['name'];
$loading = !empty($props['loading']);
$control = '<input' . attrs([
    'class' => classes(['control', state_class($props)]),
    'id' => $id,
    'name' => $props['name'],
    'type' => $props['type'] ?? 'text',
    'value' => $props['value'] ?? null,
    'autocomplete' => $props['autocomplete'] ?? null,
    'required' => empty($props['optional']),
    'disabled' => !empty($props['disabled']),
    'aria-busy' => $loading ? 'true' : null,
    'aria-invalid' => !empty($props['error']) ? 'true' : null,
    'aria-describedby' => trim((!empty($props['hint']) ? "$id-hint " : '') . "$id-error"),
] + ($props['attrs'] ?? [])) . '>';

echo component('field', ['id' => $id, 'control_html' => '<div class="control-wrap">' . $control
    . ($loading ? icon('circle-notch', 'control-wrap__icon spinner') : '') . '</div>'] + $props);
