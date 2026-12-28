<?php
$left = array_filter($steps, static fn (array $step): bool => !$step[2]);
$ready = $counts['published'] > 0;
$address = url('portfolio', ['username' => $user['username']]);
$numbers = [
    ['Projects', $counts['projects'], 'projects'], ['Published projects', $counts['published'], 'projects'],
    ['Skills', $counts['skills'], 'skills'], ['Experience', $counts['experience'], 'experience'],
    ['Unread messages', $counts['unread'], 'messages'],
];
?>
<h1>Hello, <?= e($user['full_name']) ?></h1>

<section class="panel" id="status" aria-labelledby="status-title">
    <div class="panel__head">
        <div class="cluster">
            <h2 id="status-title">Your portfolio</h2>
            <?= component('tag', $isPublished ? ['label' => 'Published', 'tone' => 'success'] : ['label' => 'Private', 'icon' => 'lock']) ?>

        </div>
        <p class="muted"><?= $isPublished
            ? 'Anyone with the address can open it. Drafts and hidden details stay private. ' . ($isDiscoverable ? 'Search engines may list it.' : 'Search engines are asked not to list it.')
            : 'Only you can see it. Publishing opens it to anyone with the address. Drafts and hidden details stay private, and you can unpublish at any time.' ?></p>
    </div>
<?php if ($isPublished): ?>
    <div class="address">
        <a href="<?= e($address) ?>"><?= e($address) ?></a>
        <?= component('button', ['label' => 'Copy address', 'icon' => 'copy', 'attrs' => ['data-copy' => $address, 'hidden' => true, 'aria-describedby' => 'copy-status']]) ?>

        <p class="small muted" id="copy-status" role="status"></p>
    </div>
<?php endif ?>
    <div class="cluster">
    <?= post_form(dashboard_url(), ['action' => $isPublished ? 'unpublish' : 'publish'], component('button', [
        'label' => $isPublished ? 'Unpublish portfolio' : 'Publish portfolio', 'type' => 'submit', 'variant' => !$isPublished && $ready ? 'primary' : 'secondary'])) ?>

    <?= $isPublished ? component('button', ['label' => 'Change who can find it', 'icon' => 'magnifying-glass', 'href' => dashboard_url('settings') . '#discovery'])
        : component('button', ['label' => 'Preview portfolio', 'icon' => 'eye', 'href' => url('portfolio', ['username' => $user['username']], ['preview' => 1])]) ?>

    </div>

</section>

<?php if ($left): ?>
<section class="panel" aria-labelledby="steps-title">
    <div class="panel__head">
        <h2 id="steps-title">Set up your portfolio</h2>
        <p class="muted"><?= count($steps) - count($left) ?> of <?= count($steps) ?> done</p>
    </div>
    <ul class="checklist">
<?php foreach ($steps as [$label, $href, $done]): ?>
        <li class="<?= classes(['checklist__item', 'is-done' => $done]) ?>"><?= icon($done ? 'check-circle' : 'circle') ?>
            <?php if ($done): ?><span><?= e($label) ?><span class="sr-only"> (done)</span></span><?php else: ?><a href="<?= e($href) ?>"><?= e($label) ?></a><?php endif ?></li>
<?php endforeach ?>
    </ul>
</section>
<?php endif ?>

<section class="panel" aria-labelledby="numbers-title">
    <h2 id="numbers-title">At a glance</h2>
    <ul class="numbers">
<?php foreach ($numbers as [$label, $number, $page]): ?>
        <li><a href="<?= e(dashboard_url($page)) ?>"><span class="numbers__value"><?= number_format($number) ?></span> <span class="small muted"><?= e($label) ?></span></a></li>
<?php endforeach ?>
    </ul>
    <div class="cluster">
        <?= component('button', ['label' => 'Add project', 'icon' => 'plus', 'variant' => $ready ? 'secondary' : 'primary', 'href' => dashboard_url('project-edit')]) ?>

        <?= component('button', ['label' => 'Edit profile', 'icon' => 'user', 'href' => dashboard_url('profile')]) ?>

        <?= component('button', ['label' => $hasResume ? 'Replace resume' : 'Upload resume', 'icon' => 'file-pdf', 'href' => dashboard_url('profile') . '#resume']) ?>

    </div>
</section>

<section class="panel" aria-labelledby="activity-title">
    <h2 id="activity-title">Recent activity</h2>
    <ul class="activity">
<?php foreach ($activity as $row): $text = activity_text($row['action'], $row['subject']); if ($text === null) { continue; } ?>
        <li><span><?= e($text) ?></span> <time class="small muted" datetime="<?= e(str_replace(' ', 'T', $row['created_at'])) ?>Z"><?= e(time_ago($row['created_at'])) ?></time></li>
<?php endforeach ?>
    </ul>
</section>
