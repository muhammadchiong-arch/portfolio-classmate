<div class="stack">
    <h1><?= e($title) ?></h1>
    <p><?= e($message) ?></p>
<?php if ($reference): ?>
    <p>Reference: <code><?= e($reference) ?></code></p>
<?php endif ?>
<?php if ($detail): ?>
    <h2>Details (shown only in local mode)</h2>
    <pre><?= e(get_class($detail) . ': ' . $detail->getMessage() . "\n" . $detail->getFile() . ':' . $detail->getLine()) ?></pre>
<?php endif ?>
    <?= component('button', ['label' => 'Go to the home page', 'variant' => 'primary', 'href' => url('home')]) ?>

</div>
