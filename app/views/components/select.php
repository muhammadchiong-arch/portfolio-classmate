<?php
/** name, label, id, options [value => label], value, hint, error, optional, disabled, loading, attrs */
$id = $props['id'] ?? $props['name'];
$loading = !empty($props['loading']);
ob_start();
?>
<div class="control-wrap">
    <select<?= attrs([
        'class' => classes(['control', 'control--select', state_class($props)]),
        'id' => $id,
        'name' => $props['name'],
        'required' => empty($props['optional']),
        'disabled' => !empty($props['disabled']),
        'aria-busy' => $loading ? 'true' : null,
        'aria-invalid' => !empty($props['error']) ? 'true' : null,
        'aria-describedby' => trim((!empty($props['hint']) ? "$id-hint " : '') . "$id-error"),
    ] + ($props['attrs'] ?? [])) ?>>
<?php foreach ($props['options'] as $value => $label): ?>
        <option<?= attrs(['value' => (string) $value, 'selected' => (string) $value === (string) ($props['value'] ?? '')]) ?>><?= e($label) ?></option>
<?php endforeach ?>
    </select>
    <?= $loading ? icon('circle-notch', 'control-wrap__icon spinner') : icon('caret-down', 'control-wrap__icon') ?>
</div>
<?php
echo component('field', ['id' => $id, 'control_html' => ob_get_clean()] + $props);
