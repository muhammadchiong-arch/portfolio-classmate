<?php
/** name, label, id, value, options [icon => label], error. Normal radio buttons, so the arrow keys work and it needs no script. */
$id = $props['id'] ?? $props['name'];
$value = (string) ($props['value'] ?? '');
?>
<fieldset class="<?= classes(['icon-picker', 'has-error' => !empty($props['error'])]) ?>"<?= attrs(['aria-describedby' => !empty($props['error']) ? "$id-error" : null]) ?>>
    <legend class="field__label"><?= e($props['label']) ?> <span class="field__optional">(optional)</span></legend>
    <div class="icon-picker__list">
<?php foreach (['' => 'No icon'] + $props['options'] as $name => $label): ?>
        <label class="icon-picker__choice" title="<?= e($label) ?>">
            <input<?= attrs(['type' => 'radio', 'name' => $props['name'], 'value' => $name, 'checked' => $value === (string) $name, 'id' => $name === '' ? $id : null, 'aria-label' => $label, 'disabled' => !empty($props['disabled'])]) ?>>
            <?= $name === '' ? '<span class="small" aria-hidden="true">None</span>' : icon($name) ?>

        </label>
<?php endforeach ?>
    </div>
<?php if (!empty($props['error'])): ?>
    <p class="field__error small" id="<?= e($id) ?>-error"><?= icon('warning-circle') ?> <span><?= e($props['error']) ?></span></p>
<?php endif ?>
</fieldset>
