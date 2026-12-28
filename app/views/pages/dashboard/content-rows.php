<?php
/** kind, userId, items, categoryId. Reused by every content page. */
['name' => $nameColumn, 'page' => $page, 'icon' => $kindIcon] = CONTENT_KINDS[$kind];
$orderForm = $kind . '-order' . ($categoryId ? "-$categoryId" : '');
?>
<ul class="list-rows" data-reorder="<?= e($orderForm) ?>">
<?php foreach ($items as $i => $item): ?>
    <?= component('list-row', [
        'title' => $item[$nameColumn], 'meta' => item_summary($kind, $item), 'icon' => $item['icon'] ?? $kindIcon,
        'href' => dashboard_url($page, ['kind' => $kind, 'id' => $item['id']]), 'tags_html' => hidden_tag($item),
        'attrs' => ['id' => "$kind-{$item['id']}", 'data-id' => $item['id']],
        'actions_html' => item_controls($kind, $userId, $item, $i, count($items)),
    ]) ?>

<?php endforeach ?>
</ul>
<?= post_form(dashboard_url($page), ['action' => 'order', 'kind' => $kind, 'order' => ''] + ($categoryId ? ['category' => $categoryId] : []), '', ['id' => $orderForm, 'hidden' => true]) ?>
