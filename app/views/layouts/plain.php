<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?></title>
<?php if (!empty($noindex)): ?>
    <meta name="robots" content="noindex">
<?php endif ?>
    <link rel="stylesheet" href="<?= e(asset('css/foundation.css')) ?>">
</head>
<body>
    <main>
<?= $content ?>
    </main>
</body>
</html>
