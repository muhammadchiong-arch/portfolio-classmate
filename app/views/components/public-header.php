<?php
/** This menu becomes a slide-in drawer on small screens. */
used_components('drawer');
/** name, home, logo [src, width, height], links [label, href, state, disabled], action_html (one contact button), id */
$id = $props['id'] ?? 'site-nav';
$logo = $props['logo'] ?? null;
?>
<header class="public-header" data-public-header>
    <div class="public-header__inner">
        <a class="public-header__name" href="<?= e($props['home']) ?>"><?php if ($logo): ?><img src="<?= e($logo['src']) ?>" alt="<?= e($props['name']) ?>" width="<?= e($logo['width']) ?>" height="<?= e($logo['height']) ?>"><?php else: ?><span><?= e($props['name']) ?></span><?php endif ?></a>
        <nav class="public-header__nav" id="<?= e($id) ?>" aria-label="<?= e($props['label'] ?? 'Main') ?>">
<?php if (!empty($props['links'])): ?>
            <ul class="public-header__links">
<?php foreach ($props['links'] as $link): ?>
                <li><a<?= attrs([
                    'class' => classes(['public-header__link', state_class($link)]),
                    'href' => empty($link['disabled']) ? $link['href'] : null,
                    'aria-disabled' => !empty($link['disabled']) ? 'true' : null,
                    'aria-current' => !empty($link['current']) ? 'true' : null,
                ]) ?>><?= e($link['label']) ?></a></li>
<?php endforeach ?>
            </ul>
<?php endif ?>
            <?= $props['action_html'] ?? '' ?>

        </nav>
        <?= component('button', ['label' => 'Open menu', 'icon' => 'list', 'icon_only' => true, 'variant' => 'quiet', 'attrs' => ['data-drawer-open' => $id, 'data-drawer-edge' => 'end']]) ?>

    </div>
</header>
