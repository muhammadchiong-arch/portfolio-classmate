<?php
/** title, href, meta, icon, image (address of a small picture), tags_html, actions_html, heading, disabled, loading, state. Use inside <ul class="list-rows">. */
$busy = !empty($props['loading']);
$off = !empty($props['disabled']);
?>
<li<?= attrs(['class' => classes(['list-row', state_class($props), 'is-disabled' => $off]), 'aria-busy' => $busy ? 'true' : null] + ($props['attrs'] ?? [])) ?>>
    <?= $busy ? icon('circle-notch', 'spinner') : (isset($props['image']) ? '<img class="list-row__image" src="' . e($props['image']) . '" alt="" width="56" height="40" loading="lazy">'
        : (isset($props['icon']) ? icon($props['icon']) : '')) ?>

    <div class="list-row__text">
        <?php if (isset($props['href']) && !$off): ?><a class="list-row__title" href="<?= e($props['href']) ?>"><?= e($props['title']) ?></a><?php else: ?><span class="list-row__title"><?= e($props['title']) ?></span><?php endif ?>

<?php if (!empty($props['meta'])): ?>
        <span class="small muted"><?= e($props['meta']) ?></span>
<?php endif ?>
    </div>
    <?php if (!empty($props['tags_html'])): ?><div class="list-row__tags"><?= $props['tags_html'] ?></div><?php endif ?>

    <?php if (!empty($props['actions_html'])): ?><div class="list-row__actions"><?= $props['actions_html'] ?></div><?php endif ?>

</li>
