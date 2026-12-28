<?php
/** title, href, description, image [src, srcset, alt, width, height], tags, status, heading (2, 3 or 4), eager, disabled, state, attrs */
$title = $props['title'];
$image = $props['image'] ?? null;
$h = 'h' . (int) ($props['heading'] ?? 3);
// The same title always gets the same cover, and neighbours usually differ.
$cover = ['tight', 'inverse', 'initial'][crc32($title) % 3];
?>
<article<?= attrs(['class' => classes(['project-card', state_class($props), 'is-disabled' => !empty($props['disabled'])])] + ($props['attrs'] ?? [])) ?>>
    <div class="project-card__media">
<?php if ($image): ?>
        <img<?= attrs([
            'src' => $image['src'], 'srcset' => $image['srcset'] ?? null, 'sizes' => $image['sizes'] ?? null,
            'alt' => $image['alt'] ?? '', 'width' => $image['width'], 'height' => $image['height'],
            'loading' => empty($props['eager']) ? 'lazy' : null,
        ]) ?>>
<?php else: ?>
        <div class="cover cover--<?= $cover ?>" aria-hidden="true"><span><?= e($cover === 'initial' ? mb_strtoupper(mb_substr($title, 0, 1)) : $title) ?></span></div>
<?php endif ?>
    </div>
    <div class="project-card__body">
        <<?= $h ?> class="h3"><?php if (!empty($props['disabled'])): ?><?= e($title) ?><?php else: ?><a href="<?= e($props['href']) ?>"><?= e($title) ?></a><?php endif ?></<?= $h ?>>
        <p class="muted"><?= e($props['description']) ?></p>
<?php if (!empty($props['tags']) || !empty($props['status'])): ?>
        <div class="cluster project-card__tags">
<?php if (!empty($props['status'])): ?>
            <?= component('tag', ['label' => $props['status']]) ?>

<?php endif ?>
<?php foreach ($props['tags'] ?? [] as $tag): ?>
            <?= component('tag', ['label' => $tag, 'mono' => true]) ?>

<?php endforeach ?>
        </div>
<?php endif ?>
    </div>
</article>
