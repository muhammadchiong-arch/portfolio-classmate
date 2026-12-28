<?php
/** The top of every page. Draw all components before this file, so that their styles are included. */
$fonts ??= FONT_PAIRINGS[0];
$components = used_components();
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= e($theme ?? platform_theme()) ?>" data-fonts="<?= e($fonts) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?></title>
<?php if (!empty($noindex)): ?>
    <meta name="robots" content="noindex">
<?php endif ?>
<?php foreach (preload_fonts($fonts) as $font): ?>
    <link rel="preload" href="<?= e(config('BASE_URL') . "/assets/fonts/$font") ?>" as="font" type="font/woff2" crossorigin>
<?php endforeach ?>
<?php foreach (['tokens', 'fonts', 'base'] as $sheet): ?>
    <link rel="stylesheet" href="<?= e(asset("css/$sheet.css")) ?>">
<?php endforeach ?>
<?php foreach ($components as $name): if (is_file(APP_ROOT . "/public/assets/css/components/$name.css")): ?>
    <link rel="stylesheet" href="<?= e(asset("css/components/$name.css")) ?>">
<?php endif; endforeach ?>
<?php foreach ($styles ?? [] as $sheet): ?>
    <link rel="stylesheet" href="<?= e(asset("css/$sheet.css")) ?>">
<?php endforeach ?>
<?php if (!empty($accent)): ?>
    <style nonce="<?= e(csp_nonce()) ?>">:root[data-theme] { --accent: <?= e($accent['accent']) ?>; --on-accent: <?= e($accent['on_accent']) ?>; }</style>
<?php endif ?>
    <script src="<?= e(asset('js/ready.js')) ?>"></script>
<?php foreach ($components as $name): if (is_file(APP_ROOT . "/public/assets/js/components/$name.js")): ?>
    <script type="module" src="<?= e(asset("js/components/$name.js")) ?>"></script>
<?php endif; endforeach ?>
<?php foreach ($scripts ?? [] as $script): ?>
    <script type="module" src="<?= e(asset("js/$script.js")) ?>"></script>
<?php endforeach ?>
</head>
