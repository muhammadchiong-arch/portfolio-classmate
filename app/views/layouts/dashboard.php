<?php
/** Private pages: title, content, viewer, unread (number of messages). Optional: section (the menu item to mark), styles, scripts. */
$styles = [...($styles ?? []), 'platform'];
$here = $section ?? basename((string) $_SERVER['SCRIPT_NAME'], '.php');
// A page joins this list when it exists.
$links = [
    'index' => ['Overview', 'house'],
    'profile' => ['Profile', 'user'],
    'projects' => ['Projects', 'folder'],
    'skills' => ['Skills', 'wrench'],
    'experience' => ['Experience', 'briefcase'],
    'education' => ['Education', 'graduation-cap'],
    'services' => ['Services', 'handshake'],
    'messages' => ['Messages', 'envelope-simple'],
    'settings' => ['Settings', 'gear'],
];
$items = [];
foreach ($links as $page => [$label, $iconName]) {
    $items[] = ['label' => $label, 'icon' => $iconName, 'href' => dashboard_url($page), 'current' => $page === $here] + ($page === 'messages' ? ['count' => $unread, 'count_label' => 'unread'] : []);
}
$sidebar = component('sidebar', [
    'name' => config('APP_NAME'),
    'home' => dashboard_url(),
    'items' => $items,
    'footer_html' => '<p class="small muted dash__who">Logged in as ' . e($viewer['username']) . '</p>'
        . '<form method="post" action="' . e(url('logout')) . '">' . csrf_field()
        . component('button', ['label' => 'Log out', 'icon' => 'sign-out', 'type' => 'submit', 'variant' => 'quiet']) . '</form>',
]);
$toasts = component('toast', ['messages' => toast_messages($flashes)]);
$title .= ' - ' . config('APP_NAME');
$noindex = true;
require __DIR__ . '/head.php';
?>
<body class="dash">
    <a class="skip-link" href="#main">Skip to content</a>
    <header class="dash__side"><?= $sidebar ?></header>
    <main class="dash__main" id="main" tabindex="-1">
        <?= $toasts ?>

<?= $content ?>
    </main>
    <template data-drag-icon><?= icon('dots-six-vertical') ?></template>
    <template data-spinner><?= icon('circle-notch', 'spinner') ?></template>
</body>
</html>
