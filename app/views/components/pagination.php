<?php
/** page, pages, url (a function that turns a page number into an address), label, disabled, loading */
$page = $props['page'];
$pages = $props['pages'];
if ($pages < 2) {
    return;
}
$off = !empty($props['disabled']) || !empty($props['loading']);
$near = array_filter(range(1, $pages), static fn (int $n): bool => $n === 1 || $n === $pages || abs($n - $page) <= 1);
$previous = 0;
?>
<nav class="pagination" aria-label="<?= e($props['label'] ?? 'Pages') ?>"<?= !empty($props['loading']) ? ' aria-busy="true"' : '' ?>>
    <?= component('button', ['label' => 'Previous', 'icon' => 'caret-left', 'variant' => 'quiet', 'href' => $props['url']($page - 1), 'disabled' => $off || $page <= 1]) ?>

    <p class="pagination__short small">Page <?= $page ?> of <?= $pages ?></p>
    <ol class="pagination__pages">
<?php foreach ($near as $n): ?>
<?php if ($n - $previous > 1): ?>
        <li class="pagination__gap" aria-hidden="true">&hellip;</li>
<?php endif ?>
        <li><a<?= attrs([
            'class' => classes(['pagination__page', $n === ($props['state_page'] ?? 0) ? state_class($props) : '']),
            'href' => $off ? null : $props['url']($n),
            'aria-disabled' => $off ? 'true' : null,
            'aria-current' => $n === $page ? 'page' : null,
        ]) ?>><span class="sr-only">Page </span><?= $n ?></a></li>
<?php $previous = $n; endforeach ?>
    </ol>
    <?= component('button', ['label' => 'Next', 'icon_after' => 'caret-right', 'variant' => 'quiet', 'href' => $props['url']($page + 1), 'disabled' => $off || $page >= $pages, 'loading' => !empty($props['loading'])]) ?>

</nav>
