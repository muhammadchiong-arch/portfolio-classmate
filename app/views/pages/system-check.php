<?php $problems = count(array_filter($checks, static fn (array $check): bool => !$check['ok'])); ?>
<h1>System check</h1>
<p><?= $problems === 0 ? 'Everything is ready.' : e($problems . ($problems === 1 ? ' item needs' : ' items need') . ' fixing.') ?></p>
<dl>
<?php foreach ($checks as $check): ?>
    <div class="<?= $check['ok'] ? 'ok' : 'fix' ?>">
        <dt><?= e($check['label']) ?></dt>
        <dd><strong><?= $check['ok'] ? 'OK' : 'Fix' ?></strong> <?= e($check['detail']) ?></dd>
    </div>
<?php endforeach ?>
</dl>

<h2>Addresses</h2>
<p>You opened this page with a <strong><?= $usedCleanUrl ? 'clean' : 'fallback' ?></strong> address. Try both:</p>
<ul>
    <li><a href="<?= e(url('system-check', pretty: true)) ?>">Clean address</a></li>
    <li><a href="<?= e(url('system-check', pretty: false)) ?>">Fallback address</a></li>
</ul>
<p>If the clean address fails, set <code>PRETTY_URLS</code> to <code>false</code> and add <code>/public</code> to the end of <code>BASE_URL</code>.</p>
