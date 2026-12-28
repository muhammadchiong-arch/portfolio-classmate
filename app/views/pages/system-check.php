<?php $problems = count(array_filter($checks, static fn (array $check): bool => !$check['ok'])); ?>
<div class="stack">
    <h1>System check</h1>
    <p><?= $problems === 0 ? 'Everything is ready.' : e($problems . ($problems === 1 ? ' item needs' : ' items need') . ' fixing.') ?></p>
    <ul class="list-rows">
<?php foreach ($checks as $check): ?>
        <?= component('list-row', [
            'title' => $check['label'],
            'meta' => $check['detail'],
            'tags_html' => component('tag', $check['ok'] ? ['label' => 'OK', 'tone' => 'success'] : ['label' => 'Fix', 'tone' => 'error']),
        ]) ?>

<?php endforeach ?>
    </ul>

    <h2>Addresses</h2>
    <p>You opened this page with a <strong><?= $usedCleanUrl ? 'clean' : 'fallback' ?></strong> address. Try both:</p>
    <div class="cluster">
        <?= component('button', ['label' => 'Clean address', 'href' => url('system-check', pretty: true)]) ?>

        <?= component('button', ['label' => 'Fallback address', 'href' => url('system-check', pretty: false)]) ?>

    </div>
    <p>If the clean address fails, set <code>PRETTY_URLS</code> to <code>false</code> and add <code>/public</code> to the end of <code>BASE_URL</code>.</p>
</div>
