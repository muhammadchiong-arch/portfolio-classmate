<?php
/**
 * The frame every form control shares: label above, hint and error below.
 * id, label, control_html, hint, error, optional, count_html
 */
$id = $props['id'];
?>
<div class="<?= classes(['field', 'has-error' => !empty($props['error'])]) ?>">
    <label class="field__label" for="<?= e($id) ?>"><?= e($props['label']) ?><?php if (!empty($props['optional'])): ?> <span class="field__optional">(optional)</span><?php endif ?></label>
<?php if (!empty($props['hint'])): ?>
    <p class="field__hint small" id="<?= e($id) ?>-hint"><?= e($props['hint']) ?></p>
<?php endif ?>
    <?= $props['control_html'] ?>

    <?= $props['count_html'] ?? '' ?>

    <p class="field__error small" id="<?= e($id) ?>-error"<?= empty($props['error']) ? ' hidden' : '' ?>><?= icon('warning-circle') ?> <span><?= e($props['error'] ?? '') ?></span></p>
</div>
