<?php
/** The top of the page. The theme decides the layout: see .hero--... in portfolio.css. */
$name = $owner['full_name'];
$heading = $settings['hero_heading'] ?? $name;
$intro = $settings['hero_text'] ?? $owner['intro'];
$hasProjects = in_array('projects', $sections, true);
// Where the photo goes. Neutral Professional opens with text only and shows the photo under About.
$photoPlace = $owner['photo_public_id'] === null ? null : ['mixed' => 'side', 'even' => 'small', 'lead' => $lead ? 'small' : 'side', 'list' => null][$layout];
$photo = $photoPlace === null ? '' : '<img' . attrs([
    'class' => "hero__photo hero__photo--$photoPlace", 'src' => media_url($owner['photo_public_id']), 'alt' => "Photo of $name",
    'srcset' => media_srcset($owner['photo_public_id'], (int) $owner['photo_width'], (int) $owner['photo_height']),
    'sizes' => $photoPlace === 'small' ? '9rem' : '(min-width: 48rem) 26rem, 100vw', 'width' => $owner['photo_width'], 'height' => $owner['photo_height'], 'fetchpriority' => $photoPlace === 'side' ? 'high' : null,
]) . '>';
$buttons = [];
if ($hasProjects) {
    $buttons[] = ['label' => $settings['projects_button_label'] ?? ($projectCount === 1 ? 'View project' : 'View projects'), 'href' => $lead && !$work ? $link('project', ['slug' => $lead['slug']]) : '#projects'];
}
$buttons[] = ['label' => $contactLabel, 'href' => '#contact'];
if ($layout === 'even') {
    // Light Corporate puts the ways to reach someone first.
    $buttons = array_reverse($buttons);
    if ($owner['email']) {
        $buttons[] = ['label' => 'Email', 'icon' => 'envelope-simple', 'href' => 'mailto:' . $owner['email']];
    }
}
if ($owner['resume_public_id']) {
    $buttons[] = ['label' => $settings['resume_button_label'] ?? 'Download resume', 'icon' => 'download-simple', 'href' => media_url($owner['resume_public_id'])];
}
?>
<div class="<?= classes(['hero', "hero--$theme", 'has-aside' => $lead || $photoPlace === 'side', 'has-photo' => $photoPlace === 'small']) ?>">
    <?= $photoPlace === 'small' ? $photo : '' ?>

    <div class="hero__text">
        <h1 class="<?= mb_strlen($heading) > 36 ? 'h1' : 'display' ?>" data-enter><?= e($heading) ?></h1>
<?php if ($settings['hero_heading'] !== null || $owner['professional_title'] !== null): ?>
        <p class="hero__role" data-enter><?= e(implode(', ', array_filter([$settings['hero_heading'] !== null ? $name : null, $owner['professional_title']]))) ?></p>
<?php endif ?>
<?php if ($intro !== null): ?>
        <p class="hero__intro" data-enter><?= e($intro) ?></p>
<?php endif ?>
<?php if ($owner['availability'] !== null): ?>
        <p data-enter><?= component('tag', ['label' => $owner['availability'], 'icon' => 'clock']) ?></p>
<?php endif ?>
        <div class="cluster hero__actions" data-enter>
<?php foreach ($buttons as $i => $button): ?>
            <?= component('button', $button + ['variant' => $i === 0 ? 'primary' : 'secondary']) ?>

<?php endforeach ?>
        </div>
    </div>
<?php if ($lead): ?>
    <div class="hero__aside"<?= $work ? '' : ' id="projects"' ?> data-enter>
        <?= work_card($lead, $link, '(min-width: 64rem) 36rem, 100vw', 2, true) ?>

    </div>
<?php elseif ($photoPlace === 'side'): ?>
    <div class="hero__aside" data-enter><?= $photo ?></div>
<?php endif ?>
</div>
