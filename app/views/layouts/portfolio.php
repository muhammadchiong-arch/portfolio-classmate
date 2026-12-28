<?php
/** An owner's public pages, in the owner's theme. title, content, ownerName, preview, editUrl. Phase 7 adds the menu. */
require __DIR__ . '/head.php';
?>
<body>
    <a class="skip-link" href="#main">Skip to content</a>
<?php if ($preview): ?>
    <aside class="preview-bar" aria-label="Preview">
        <p><?= icon('eye') ?> Preview: only you can see this</p>
        <a href="<?= e($editUrl) ?>">Back to editing</a>
    </aside>
<?php endif ?>
    <main class="page" id="main" tabindex="-1">
<?= $content ?>
    </main>
    <footer class="site-foot small muted"><p><?= e($ownerName) ?></p></footer>
</body>
</html>
