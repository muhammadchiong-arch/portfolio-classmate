<?php
/** name, label, id, checked, hint, disabled, loading, attrs. Also style => 'checkbox' for agreements such as the terms. */
$id = $props['id'] ?? $props['name'];
$checkbox = ($props['style'] ?? 'switch') === 'checkbox';
$loading = !empty($props['loading']);
$error = $props['error'] ?? null;
?>
<div class="<?= classes(['toggle', 'toggle--checkbox' => $checkbox, 'has-error' => $error]) ?>">
    <label class="toggle__row" for="<?= e($id) ?>">
        <span class="toggle__control">
            <input<?= attrs([
                'class' => classes(['toggle__input', state_class($props)]),
                'type' => 'checkbox',
                'role' => $checkbox ? null : 'switch',
                'id' => $id,
                'name' => $props['name'],
                'value' => '1',
                'checked' => !empty($props['checked']),
                'disabled' => !empty($props['disabled']) || $loading,
                'aria-busy' => $loading ? 'true' : null,
                'aria-invalid' => $error ? 'true' : null,
                'aria-describedby' => trim((!empty($props['hint']) ? "$id-hint " : '') . ($error ? "$id-error" : '')) ?: null,
            ] + ($props['attrs'] ?? [])) ?>>
            <span class="toggle__mark" aria-hidden="true"><?= $loading ? icon('circle-notch', 'spinner') : icon('check') ?></span>
        </span>
        <span class="toggle__label"><?= $props['label_html'] ?? e($props['label']) ?></span>
    </label>
<?php if (!empty($props['hint'])): ?>
    <p class="toggle__hint small" id="<?= e($id) ?>-hint"><?= e($props['hint']) ?></p>
<?php endif ?>
<?php if ($error): ?>
    <p class="toggle__error small" id="<?= e($id) ?>-error"><?= icon('warning-circle') ?> <span><?= e($error) ?></span></p>
<?php endif ?>
</div>
