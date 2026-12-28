<?php
$addCategory = static fn (string $variant): string => component('button', ['label' => 'Add category', 'icon' => 'plus', 'variant' => $variant, 'href' => dashboard_url('skills', ['kind' => 'category', 'id' => 'new'])]);
?>
<div class="page-head" id="list">
    <h1>Skills</h1>
    <?= $categories ? $addCategory('secondary') : '' ?>

</div>
<?php if (!$categories): ?>
<?= component('empty-state', ['icon' => 'wrench', 'title' => 'No skills yet', 'text' => 'Skills sit in categories that you name, such as Languages or Tools. Add a category first, then the skills in it.', 'action_html' => $addCategory('primary')]) ?>

<?php endif ?>
<?php foreach ($categories as $i => $category): $id = (int) $category['id']; $own = $skills[$id] ?? []; ?>
<section class="panel" id="category-<?= $id ?>" aria-labelledby="category-title-<?= $id ?>">
    <div class="group-head">
        <h2 id="category-title-<?= $id ?>"><?= e($category['name']) ?></h2>
        <?= hidden_tag($category) ?>

        <?= item_controls('category', $userId, $category, $i, count($categories), count($own)) ?>

    </div>
<?php if (!$category['is_visible'] && $own): ?>
    <p class="muted small">Visitors see none of these skills while the category is hidden.</p>
<?php endif ?>
    <?= $own ? item_rows('skill', $userId, $own, $id) : '<p class="muted">No skills here yet. Visitors do not see an empty category.</p>' ?>

    <?= component('button', ['label' => 'Add skill', 'icon' => 'plus', 'href' => dashboard_url('skills', ['kind' => 'skill', 'id' => 'new', 'category' => $id]), 'attrs' => ['aria-describedby' => "category-title-$id"]]) ?>

</section>
<?php endforeach ?>
