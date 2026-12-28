<?php
/**
 * Platform pages outside the dashboard.
 * title, content. Optional: theme, fonts, accent, noindex, width (narrow or wide), styles, scripts.
 */
$styles = [...($styles ?? []), 'platform'];
$toasts = component('toast', ['messages' => toast_messages($flashes)]);
require __DIR__ . '/head.php';
?>
<body>
    <a class="skip-link" href="#main">Skip to content</a>
    <header class="site-bar">
        <a class="site-bar__name" href="<?= e(url('home')) ?>"><?= e(config('APP_NAME')) ?></a>
    </header>
    <main class="page<?= ($width ?? 'narrow') === 'narrow' ? ' page--narrow' : '' ?>" id="main" tabindex="-1">
        <?= $toasts ?>

<?= $content ?>
    </main>
    <footer class="site-foot small">
        <a href="<?= e(url('terms')) ?>">Terms</a>
        <a href="<?= e(url('privacy')) ?>">Privacy</a>
    </footer>
    <template data-spinner><?= icon('circle-notch', 'spinner') ?></template>
</body>
</html>
