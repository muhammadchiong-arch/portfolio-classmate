<?php
/** name, label, id, accept, max_mb, hint, error, optional, multiple, disabled, loading, current [url, name, detail], attrs */
$id = $props['id'] ?? $props['name'];
$loading = !empty($props['loading']);
$current = $props['current'] ?? null;
ob_start();
?>
<div class="<?= classes(['upload', state_class($props), 'is-disabled' => !empty($props['disabled']), 'is-loading' => $loading]) ?>">
    <span class="upload__preview">
<?php if (!empty($current['url'])): ?>
        <img src="<?= e($current['url']) ?>" alt="" width="64" height="64">
<?php else: ?>
        <?= $loading ? icon('circle-notch', 'spinner') : icon($current ? 'file-pdf' : 'upload-simple') ?>
<?php endif ?>
    </span>
    <span class="upload__text">
        <strong data-upload-name><?= e($loading ? 'Uploading' : ($current['name'] ?? 'Choose a file or drop it here')) ?></strong>
        <span class="small" data-upload-detail><?= e($current['detail'] ?? 'Up to ' . $props['max_mb'] . ' MB') ?></span>
    </span>
    <input<?= attrs([
        'class' => 'upload__input',
        'type' => 'file',
        'id' => $id,
        'name' => $props['name'] . (!empty($props['multiple']) ? '[]' : ''),
        'accept' => $props['accept'],
        'multiple' => !empty($props['multiple']),
        'required' => empty($props['optional']) && !$current,
        'disabled' => !empty($props['disabled']) || $loading,
        'aria-invalid' => !empty($props['error']) ? 'true' : null,
        'aria-describedby' => trim((!empty($props['hint']) ? "$id-hint " : '') . "$id-error"),
        'data-max-mb' => $props['max_mb'],
    ] + ($props['attrs'] ?? [])) ?>>
</div>
<?php
echo component('field', ['id' => $id, 'control_html' => ob_get_clean()] + $props);
