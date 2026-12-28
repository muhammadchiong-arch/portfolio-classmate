<h1><?= e(config('APP_NAME')) ?></h1>
<p>This site is being built. Please check back later.</p>
<?php if (is_local()): ?>
<p><a href="<?= e(url('system-check')) ?>">Run the system check</a></p>
<?php endif ?>
