<h1><?= e($title) ?></h1>
<p><?= e($message) ?></p>
<?php if ($reference): ?>
<p>Reference: <code><?= e($reference) ?></code></p>
<?php endif ?>
<?php if ($detail): ?>
<h2>Details (shown only in local mode)</h2>
<pre><?= e(get_class($detail) . ': ' . $detail->getMessage() . "\n" . $detail->getFile() . ':' . $detail->getLine()) ?></pre>
<?php endif ?>
<p><a href="<?= e(url('home')) ?>">Go to the home page</a></p>
