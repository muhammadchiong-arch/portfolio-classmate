<?php
/** icon, title, text, action_html (one button), heading */
$h = 'h' . (int) ($props['heading'] ?? 2);
?>
<div class="empty-state">
    <?= icon($props['icon']) ?>

    <<?= $h ?> class="h3"><?= e($props['title']) ?></<?= $h ?>>
    <p class="muted"><?= e($props['text']) ?></p>
    <?= $props['action_html'] ?? '' ?>

</div>
