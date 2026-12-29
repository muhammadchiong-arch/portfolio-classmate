<?php
/** A project as a case study. Every part the owner left blank is skipped. */
$tools = split_list($project['technologies']);
$features = array_filter(array_map('trim', explode("\n", (string) $project['key_features'])));
$part = static fn (string $heading, ?string $text): string => $text === null ? ''
    : '<section class="case__part stack"><h2>' . e($heading) . '</h2>' . text_html($text) . '</section>';
$facts = array_filter(['Role' => $project['role'], 'Category' => $project['category'], 'Status' => $project['dev_status']]);
$player = $project['video_url'] === null ? null : video_player($project['video_url']);
$allLinks = array_filter([['Live site', $project['live_url']], ['GitHub', $project['github_url']], ['Figma', $project['figma_url']]], static fn (array $link): bool => $link[1] !== null);
// Not named $link: that is the helper that builds addresses inside this portfolio.
foreach ($links as $extra) {
    $allLinks[] = [$extra['label'], $extra['url']];
}
?>
<article class="case">
    <header class="case__head stack">
<?php if (!$project['is_published']): ?>
        <p><?= component('tag', ['label' => 'Draft, hidden from visitors', 'icon' => 'pencil-simple']) ?></p>
<?php endif ?>
        <h1 data-enter><?= e($project['title']) ?></h1>
        <p class="case__lead" data-enter><?= e($project['short_description']) ?></p>
    </header>
<?php if ($project['cover_public_id']): ?>
    <img class="case__cover" src="<?= e(media_url($project['cover_public_id'])) ?>" srcset="<?= e(media_srcset($project['cover_public_id'], (int) $project['cover_width'], (int) $project['cover_height'])) ?>" sizes="(min-width: 75rem) 75rem, 100vw" alt="<?= e($project['cover_alt']) ?>" width="<?= e($project['cover_width']) ?>" height="<?= e($project['cover_height']) ?>">
<?php endif ?>
    <?= $part('Overview', $project['full_description']) . $part('Problem', $project['problem']) . $part('Solution', $project['solution']) ?>

<?php if ($facts || $tools): ?>
    <section class="case__part stack">
        <h2>Details</h2>
<?php if ($facts): ?>
        <dl class="case__facts">
<?php foreach ($facts as $name => $value): ?>
            <div><dt class="small muted"><?= e($name) ?></dt><dd><?= e($value) ?></dd></div>
<?php endforeach ?>
        </dl>
<?php endif ?>
<?php if ($tools): ?>
        <h3>Technologies</h3>
        <div class="cluster"><?php foreach ($tools as $tool): ?><?= component('tag', ['label' => $tool, 'mono' => true]) ?> <?php endforeach ?></div>
<?php endif ?>
    </section>
<?php endif ?>
<?php if ($features): ?>
    <section class="case__part stack">
        <h2>Key features</h2>
        <ul><?php foreach ($features as $feature): ?><li><?= e($feature) ?></li><?php endforeach ?></ul>
    </section>
<?php endif ?>
    <?= $part('Process', $project['process']) . $part('Challenges', $project['challenges']) ?>

<?php if ($images || $player): ?>
    <section class="case__part case__part--wide stack">
        <h2><?= $images ? 'Gallery' : 'Video' ?></h2>
<?php if ($player): ?>
        <div class="case__video"><iframe src="<?= e($player) ?>" title="<?= e("Video about {$project['title']}") ?>" loading="lazy" allow="fullscreen; picture-in-picture" allowfullscreen></iframe></div>
<?php endif ?>
<?php if ($images): ?>
        <div class="case__gallery">
<?php foreach ($images as $i => $image): ?>
            <img src="<?= e(media_url($image['public_id'])) ?>" srcset="<?= e(media_srcset($image['public_id'], (int) $image['width'], (int) $image['height'])) ?>" sizes="(min-width: 45rem) 50vw, 100vw" alt="<?= e($image['alt_text'] ?? "{$project['title']}, image " . ($i + 1)) ?>" width="<?= e($image['width']) ?>" height="<?= e($image['height']) ?>" loading="lazy">
<?php endforeach ?>
        </div>
<?php endif ?>
    </section>
<?php endif ?>
    <?= $part('Results', $project['results']) ?>

<?php if ($allLinks): ?>
    <section class="case__part stack">
        <h2>Links</h2>
        <ul class="case__links">
<?php foreach ($allLinks as [$label, $address]): ?>
            <li><a href="<?= e($address) ?>" rel="noopener" target="_blank"><?= e($label) ?> <?= icon('arrow-square-out') ?><span class="sr-only"> (opens in a new tab)</span></a></li>
<?php endforeach ?>
        </ul>
    </section>
<?php endif ?>
    <nav class="cluster" aria-label="More">
        <?= component('button', ['label' => 'View all projects', 'icon' => 'arrow-left', 'href' => $link('projects')]) ?>

    </nav>
</article>
