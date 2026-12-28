<?php
/** id, title, body_html, actions_html. Open it with a button or link that has data-dialog-open="id". */
$id = $props['id'];
?>
<dialog class="dialog" id="<?= e($id) ?>" aria-labelledby="<?= e($id) ?>-title">
    <div class="dialog__head">
        <h2 class="h3" id="<?= e($id) ?>-title"><?= e($props['title']) ?></h2>
        <?= component('button', ['label' => 'Close', 'icon' => 'x', 'icon_only' => true, 'variant' => 'quiet', 'attrs' => ['data-dialog-close' => true]]) ?>

    </div>
    <div class="dialog__body stack"><?= $props['body_html'] ?></div>
<?php if (!empty($props['actions_html'])): ?>
    <div class="dialog__actions"><?= $props['actions_html'] ?></div>
<?php endif ?>
</dialog>
