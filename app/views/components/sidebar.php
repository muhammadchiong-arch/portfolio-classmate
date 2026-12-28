<?php
/** This menu becomes a slide-in drawer on small screens. */
used_components('drawer');
/** name, home, items [label, href, icon, current, count, count_label, disabled, loading, state], footer_html, id */
$id = $props['id'] ?? 'dashboard-nav';
?>
<div class="sidebar">
    <div class="sidebar__bar">
        <a class="sidebar__name" href="<?= e($props['home']) ?>"><?= e($props['name']) ?></a>
        <?= component('button', ['label' => 'Open menu', 'icon' => 'list', 'icon_only' => true, 'variant' => 'quiet', 'attrs' => ['data-drawer-open' => $id, 'data-drawer-edge' => 'start']]) ?>

    </div>
    <nav class="sidebar__nav" id="<?= e($id) ?>" aria-label="<?= e($props['label'] ?? 'Dashboard') ?>">
        <ul class="sidebar__list">
<?php foreach ($props['items'] as $item): $busy = !empty($item['loading']); $off = !empty($item['disabled']); ?>
            <li><a<?= attrs([
                'class' => classes(['sidebar__link', state_class($item)]),
                'href' => $off ? null : $item['href'],
                'aria-current' => !empty($item['current']) ? 'page' : null,
                'aria-disabled' => $off ? 'true' : null,
                'aria-busy' => $busy ? 'true' : null,
            ]) ?>><?= $busy ? icon('circle-notch', 'spinner') : icon($item['icon']) ?><span><?= e($item['label']) ?></span><?php if (!empty($item['count'])): ?><span class="sidebar__count"><?= e($item['count']) ?><span class="sr-only"> <?= e($item['count_label']) ?></span></span><?php endif ?></a></li>
<?php endforeach ?>
        </ul>
        <?php if (!empty($props['footer_html'])): ?><div class="sidebar__footer"><?= $props['footer_html'] ?></div><?php endif ?>

    </nav>
</div>
