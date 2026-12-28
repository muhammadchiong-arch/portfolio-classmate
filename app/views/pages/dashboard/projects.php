<?php
$here = dashboard_url('projects');
$add = component('button', ['label' => 'Add project', 'icon' => 'plus', 'variant' => 'primary', 'href' => dashboard_url('project-edit')]);
$button = static fn (array $more): string => component('button', $more + ['type' => 'submit', 'variant' => 'quiet', 'icon_only' => true]);
$published = array_filter($projects, static fn (array $row): bool => (bool) $row['is_published']);
?>
<div class="page-head" id="list">
    <h1>Projects</h1>
    <?= $projects ? $add : '' ?>

</div>
<?php if (!$projects): ?>
<?= component('empty-state', ['icon' => 'folder-open', 'title' => 'No projects yet', 'text' => 'Show something you made. A title and one sentence are enough to start, and it stays private until you publish it.', 'action_html' => $add]) ?>

<?php else: ?>
<?php if ($published && !$isPublished): ?>
<div class="notice"><?= component('alert', ['title' => 'Visitors cannot see these yet', 'body_html' => '<p>A published project appears once your portfolio is published too. <a href="' . e(dashboard_url() . '#status') . '">Publish it on the overview page</a>.</p>']) ?></div>
<?php endif ?>
<ul class="list-rows" data-reorder="project-order">
<?php foreach ($projects as $i => $row):
    $id = (int) $row['id'];
    $isOn = (bool) $row['is_published'];
    $isFeatured = (bool) $row['is_featured']; ?>
    <?= component('list-row', [
        'title' => $row['title'], 'href' => dashboard_url('project-edit', ['id' => $id]),
        'image' => media_url($row['cover_public_id'], 'thumb'), 'icon' => 'folder',
        'tags_html' => component('tag', $isOn ? ['label' => 'Published', 'tone' => 'success'] : ['label' => 'Draft', 'icon' => 'pencil-simple'])
            . ($isFeatured ? component('tag', ['label' => 'Featured', 'icon' => 'star']) : ''),
        'attrs' => ['id' => "project-$id", 'data-id' => $id],
        'actions_html' => post_form($here, ['id' => $id],
            $button(['label' => "Move {$row['title']} up", 'icon' => 'arrow-up', 'disabled' => $i === 0, 'attrs' => ['name' => 'action', 'value' => 'up']])
            . $button(['label' => "Move {$row['title']} down", 'icon' => 'arrow-down', 'disabled' => $i === count($projects) - 1, 'attrs' => ['name' => 'action', 'value' => 'down']])
            . component('menu', ['id' => "menu-$id", 'label' => "More for {$row['title']}", 'icon' => 'dots-three-vertical', 'icon_only' => true, 'variant' => 'quiet', 'align' => 'end', 'items' => [
                ['label' => $isOn ? 'Unpublish project' : 'Publish project', 'icon' => $isOn ? 'eye-slash' : 'eye', 'type' => 'submit', 'attrs' => ['name' => 'action', 'value' => $isOn ? 'unpublish' : 'publish']],
                ['label' => $isFeatured ? 'Stop featuring' : 'Feature project', 'icon' => 'star', 'type' => 'submit', 'attrs' => ['name' => 'action', 'value' => $isFeatured ? 'unfeature' : 'feature']],
                ['label' => 'Preview project', 'icon' => 'arrow-square-out', 'href' => url('project', ['username' => $username, 'slug' => $row['slug']], ['preview' => 1])],
                ['label' => 'Delete project', 'icon' => 'trash', 'danger' => true, 'href' => dashboard_url('projects', ['delete' => $id]), 'attrs' => ['data-dialog-open' => "delete-$id"]],
            ]]), ['class' => 'row-form']),
    ]) ?>

<?php endforeach ?>
</ul>
<?= post_form($here, ['action' => 'order', 'order' => ''], '', ['id' => 'project-order', 'hidden' => true]) ?>

<?php foreach ($projects as $row): ?>
<?= delete_dialog("delete-{$row['id']}", "Delete {$row['title']}?", 'This deletes the project, its images, and its links for good.', $here, ['action' => 'delete', 'id' => $row['id']], 'Delete project') ?>

<?php endforeach ?>
<?php endif ?>
