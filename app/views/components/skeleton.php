<?php
/** shape (text, row, card), count, label */
$shape = $props['shape'] ?? 'text';
?>
<div class="skeleton skeleton--<?= e($shape) ?>" role="status">
    <span class="sr-only"><?= e($props['label'] ?? 'Loading') ?></span>
<?php for ($i = 0; $i < ($props['count'] ?? 3); $i++): ?>
    <div class="skeleton__item" aria-hidden="true"><?php if ($shape !== 'text'): ?><i></i><i></i><i></i><?php endif ?></div>
<?php endfor ?>
</div>
