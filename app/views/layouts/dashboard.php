<?php
/** Private pages: title, content, viewer. Optional: styles, scripts. */
$styles = [...($styles ?? []), 'platform'];
$here = basename((string) $_SERVER['SCRIPT_NAME'], '.php');
// A page joins this list when it exists.
$links = [
    'index' => ['Overview', 'house'],
    'settings' => ['Settings', 'gear'],
];
$items = [];
foreach ($links as $page => [$label, $iconName]) {
    $items[] = ['label' => $label, 'icon' => $iconName, 'href' => dashboard_url($page), 'current' => $page === $here];
}
$sidebar = component('sidebar', [
    'name' => config('APP_NAME'),
    'home' => dashboard_url(),
    'items' => $items,
    'footer_html' => '<p class="small muted dash__who">Logged in as ' . e($viewer['username']) . '</p>'
        . '<form method="post" action="' . e(url('logout')) . '">' . csrf_field()
        . component('button', ['label' => 'Log out', 'icon' => 'sign-out', 'type' => 'submit', 'variant' => 'quiet']) . '</form>',
]);
$toasts = component('toast', ['messages' => $flashes]);
$title .= ' - ' . config('APP_NAME');
$noindex = true;
require __DIR__ . '/head.php';
?>
<body class="dash">
    <a class="skip-link" href="#main">Skip to content</a>
    <header class="dash__side"><?= $sidebar ?></header>
    <main class="dash__main" id="main" tabindex="-1">
<?= $content ?>
    </main>
    <?= $toasts ?>

    <template data-spinner><?= icon('circle-notch', 'spinner') ?></template>
</body>
</html>
