<?php
/** tone (info, success, warning, error), title, text, body_html, actions_html */
$tone = $props['tone'] ?? 'info';
$icon = ['info' => 'info', 'success' => 'check-circle', 'warning' => 'warning', 'error' => 'warning-circle'][$tone];
?>
<div class="alert alert--<?= $tone ?>" role="<?= $tone === 'error' ? 'alert' : 'note' ?>">
    <?= icon($icon) ?>

    <div class="alert__text">
        <p><strong><?= e($props['title']) ?></strong></p>
        <?php if (!empty($props['text'])): ?><p><?= e($props['text']) ?></p><?php endif ?>

        <?= $props['body_html'] ?? '' ?>

        <?php if (!empty($props['actions_html'])): ?><div class="cluster alert__actions"><?= $props['actions_html'] ?></div><?php endif ?>

    </div>
</div>
