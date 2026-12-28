<?php /** The images of one project. Its buttons belong to the form "gallery-form". JavaScript replaces this part after each change. */ ?>
<?php if (!$images): ?>
<p class="muted">No images yet.</p>
<?php else: ?>
<ol class="gallery-list">
<?php foreach ($images as $i => $image):
    $n = $i + 1;
    $alt = $image['alt_text'] ?? '';
    $button = static fn (string $label, string $iconName, string $do, bool $off): string => component('button', ['label' => $label, 'icon' => $iconName, 'icon_only' => true, 'variant' => 'quiet', 'type' => 'submit', 'disabled' => $off,
        'attrs' => ['form' => 'gallery-form', 'name' => 'do', 'value' => $do]]); ?>
    <li class="gallery-list__item">
        <img src="<?= e(media_url($image['public_id'], 'thumb')) ?>" alt="<?= e($alt) ?>" width="<?= e($image['width']) ?>" height="<?= e($image['height']) ?>">
        <?= component('text-field', ['name' => "alt[{$image['id']}]", 'id' => "alt-{$image['id']}", 'label' => "Image $n description", 'value' => $alt, 'optional' => true, 'attrs' => ['form' => 'gallery-form']]) ?>

        <div class="cluster">
            <?= $button("Move image $n earlier", 'arrow-up', "up:{$image['id']}", $i === 0) ?>

            <?= $button("Move image $n later", 'arrow-down', "down:{$image['id']}", $n === count($images)) ?>

            <?= component('button', ['label' => "Delete image $n", 'icon' => 'trash', 'icon_only' => true, 'variant' => 'quiet', 'href' => dashboard_url('project-edit', ['id' => $projectId, 'delete-image' => $image['id']]), 'attrs' => ['data-dialog-open' => "delete-image-{$image['id']}", 'aria-haspopup' => 'dialog']]) ?>

        </div>
        <?= component('dialog', ['id' => "delete-image-{$image['id']}", 'title' => 'Delete this image?', 'body_html' => '<p>This deletes the image for good.</p><div class="form__actions">'
            . component('button', ['label' => 'Delete image', 'variant' => 'danger', 'type' => 'submit', 'attrs' => ['form' => 'gallery-form', 'name' => 'do', 'value' => "delete:{$image['id']}"]])
            . component('button', ['label' => 'Cancel', 'attrs' => ['data-dialog-close' => true]]) . '</div>']) ?>

    </li>
<?php endforeach ?>
</ol>
<div><?= component('button', ['label' => 'Save descriptions', 'type' => 'submit', 'attrs' => ['form' => 'gallery-form', 'name' => 'do', 'value' => 'alt']]) ?></div>
<?php endif ?>
