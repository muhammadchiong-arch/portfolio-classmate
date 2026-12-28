<div class="stack">
    <h1><?= e(config('APP_NAME')) ?></h1>
    <p>This site is being built. Please check back later.</p>
<?php if (is_local()): ?>
    <div class="cluster">
        <?= component('button', ['label' => 'Run system check', 'variant' => 'primary', 'href' => url('system-check')]) ?>

        <?= component('button', ['label' => 'Open style guide', 'href' => url('style-guide')]) ?>

    </div>
<?php endif ?>
</div>
