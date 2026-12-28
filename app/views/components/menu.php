<?php
/** id, label, items [label, icon, href or attrs, type, danger, disabled, loading, state], icon, icon_only, align (start, end), disabled, loading */
$id = $props['id'];
?>
<div class="menu menu--<?= e($props['align'] ?? 'start') ?>" data-menu data-align="<?= e($props['align'] ?? 'start') ?>">
    <?= component('button', [
        'label' => $props['label'],
        'icon' => $props['icon'] ?? null,
        'icon_only' => !empty($props['icon_only']),
        'icon_after' => empty($props['icon_only']) ? 'caret-down' : null,
        'variant' => $props['variant'] ?? 'secondary',
        'disabled' => !empty($props['disabled']),
        'loading' => !empty($props['loading']),
        'state' => $props['state'] ?? null,
        'attrs' => ['id' => "$id-button", 'data-menu-button' => true, 'aria-controls' => $id],
    ]) ?>

    <div class="menu__list" id="<?= e($id) ?>" aria-labelledby="<?= e($id) ?>-button">
<?php foreach ($props['items'] as $item):
    $tag = isset($item['href']) ? 'a' : 'button';
    $busy = !empty($item['loading']); ?>
        <<?= $tag . attrs([
            'class' => classes(['menu__item', 'menu__item--danger' => !empty($item['danger']), state_class($item)]),
            'type' => $tag === 'button' ? ($item['type'] ?? 'button') : null,
            'href' => $item['href'] ?? null,
            'aria-disabled' => !empty($item['disabled']) || $busy ? 'true' : null,
            'aria-busy' => $busy ? 'true' : null,
        ] + ($item['attrs'] ?? [])) ?>><?= $busy ? icon('circle-notch', 'spinner') : icon($item['icon']) ?><span><?= e($item['label']) ?></span></<?= $tag ?>>
<?php endforeach ?>
    </div>
</div>
