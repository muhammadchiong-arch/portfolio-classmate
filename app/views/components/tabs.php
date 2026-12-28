<?php
/** label, tabs [id, label, content_html, errors, disabled, loading, state]. Without JavaScript every panel is visible. */
?>
<div class="tabs" data-tabs>
    <div class="tabs__list" aria-label="<?= e($props['label']) ?>">
<?php foreach ($props['tabs'] as $i => $tab): $busy = !empty($tab['loading']); ?>
        <a<?= attrs([
            'class' => classes(['tabs__tab', state_class($tab)]),
            'id' => $tab['id'] . '-tab',
            'href' => empty($tab['disabled']) ? '#' . $tab['id'] : null,
            'aria-disabled' => !empty($tab['disabled']) ? 'true' : null,
            'aria-busy' => $busy ? 'true' : null,
        ]) ?>><?= $busy ? icon('circle-notch', 'spinner') : '' ?><?= e($tab['label']) ?><?php if (!empty($tab['errors'])): ?> <span class="tabs__errors"><?= icon('warning-circle') ?><?= e($tab['errors'] . ($tab['errors'] === 1 ? ' error' : ' errors')) ?></span><?php endif ?></a>
<?php endforeach ?>
    </div>
<?php foreach ($props['tabs'] as $tab): ?>
    <section class="tabs__panel" id="<?= e($tab['id']) ?>"><?= $tab['content_html'] ?></section>
<?php endforeach ?>
</div>
