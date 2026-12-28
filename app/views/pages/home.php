<div class="stack">
    <h1><?= e(config('APP_NAME')) ?></h1>
    <p>Create, customize, and manage your own professional portfolio through one simple platform.</p>
    <div class="cluster">
<?php if ($viewer): ?>
        <?= component('button', ['label' => 'Open dashboard', 'variant' => 'primary', 'href' => dashboard_url()]) ?>

<?php else: ?>
        <?= component('button', ['label' => 'Get Started', 'variant' => 'primary', 'href' => url('register')]) ?>

        <?= component('button', ['label' => 'Log in', 'href' => url('login')]) ?>

<?php endif ?>
    </div>
<?php if (is_local()): ?>
    <p class="small muted">Local tools: <a href="<?= e(url('system-check')) ?>">system check</a>, <a href="<?= e(url('style-guide')) ?>">style guide</a></p>
<?php endif ?>
</div>
