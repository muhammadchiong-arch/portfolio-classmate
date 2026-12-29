<?php
$empty = [
    '' => ['No messages yet', $isPublished ? 'When someone uses the contact form on your portfolio, their message appears here and in your email.' : 'Publish your portfolio to open its contact form. Messages from visitors appear here and in your email.'],
    'unread' => ['Nothing unread', 'You have opened every message.'],
    'read' => ['Nothing here', 'Messages you have opened and not answered appear here.'],
    'replied' => ['No replies marked yet', 'After you answer someone, mark their message as replied to keep track.'],
    'archived' => ['The archive is empty', 'Archive messages you are done with. They stay here until you delete them.'],
][$filter];
?>
<div class="page-head" id="list"><h1>Messages</h1></div>
<nav class="cluster filters" aria-label="Show">
<?php foreach (MESSAGE_FILTERS as $key => $label): ?>
    <?= component('button', ['label' => $label, 'variant' => $key === $filter ? 'secondary' : 'quiet', 'href' => dashboard_url('messages', $key === '' ? [] : ['status' => $key]), 'attrs' => ['aria-current' => $key === $filter ? 'page' : null]]) ?>

<?php endforeach ?>
</nav>
<?php if (!$messages): ?>
<?= component('empty-state', ['icon' => 'envelope-simple', 'title' => $empty[0], 'text' => $empty[1],
    'action_html' => $filter === '' && !$isPublished ? component('button', ['label' => 'Go to publishing', 'href' => dashboard_url() . '#status']) : '']) ?>

<?php else: ?>
<ul class="list-rows">
<?php foreach ($messages as $row): ?>
    <?= component('list-row', [
        'title' => $row['sender_name'], 'href' => dashboard_url('messages', ['id' => $row['id']]),
        'icon' => $row['status'] === 'unread' ? 'envelope-simple' : 'envelope-open',
        'meta' => time_ago($row['created_at']) . ': ' . mb_strimwidth($row['subject'] ?? str_replace("\n", ' ', $row['body']), 0, 90, '...'),
        'tags_html' => message_tag($row),
        'attrs' => ['data-unread' => $row['status'] === 'unread'],
    ]) ?>

<?php endforeach ?>
</ul>
<?= component('pagination', ['page' => $page, 'pages' => $pages, 'label' => 'Message pages', 'url' => static fn (int $n): string => dashboard_url('messages', array_filter(['status' => $filter, 'page' => $n > 1 ? $n : null]))]) ?>

<?php endif ?>
