<?php
/** An owner's public pages, in the owner's theme. Values come from open_portfolio(). $here: the section this page belongs to. */
$home = $link('portfolio');
$onHome = $here === null;
$menu = [];
foreach (array_diff($sections, ['contact']) as $section) {
    $menu[] = ['label' => PORTFOLIO_SECTIONS[$section], 'href' => ($onHome ? '' : $home) . "#$section", 'current' => $section === $here];
}
$header = component('public-header', [
    'name' => $owner['full_name'], 'home' => $home, 'links' => $menu, 'label' => 'Portfolio',
    'logo' => $owner['logo_public_id'] === null ? null : ['src' => media_url($owner['logo_public_id'], 'thumb'), 'width' => $owner['logo_width'], 'height' => $owner['logo_height']],
    'action_html' => component('button', ['label' => $contactLabel, 'variant' => 'primary', 'href' => ($onHome ? '' : $home) . '#contact']),
]);
$report = 'mailto:' . config('CONTACT_EMAIL') . '?subject=' . rawurlencode('Report about a portfolio')
    . '&body=' . rawurlencode("Page: $canonical\n\nWhat is wrong with it:\n");
require __DIR__ . '/head.php';
?>
<body class="theme-<?= e($theme) ?>">
    <a class="skip-link" href="#main">Skip to content</a>
<?php if ($preview): ?>
    <aside class="preview-bar" aria-label="Preview">
        <p><?= icon('eye') ?> Preview: only you can see this</p>
        <a href="<?= e($editUrl) ?>">Back to editing</a>
    </aside>
<?php endif ?>
    <?= $header ?>

    <main class="page" id="main" tabindex="-1">
<?= $content ?>
    </main>
    <footer class="site-foot small">
        <p><?= e($settings['footer_text'] ?? $owner['full_name']) ?></p>
        <ul class="site-foot__links">
            <li><a href="<?= e(url('privacy')) ?>">Privacy</a></li>
            <li><a href="<?= e($report) ?>">Report this page</a></li>
        </ul>
    </footer>
    <template data-spinner><?= icon('circle-notch', 'spinner') ?></template>
</body>
</html>
