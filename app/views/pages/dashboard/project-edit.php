<?php
$isNew = $project === null;
used_components('dialog'); // Images added later bring dialogs, even if the gallery is empty now.
$here = $isNew ? dashboard_url('project-edit') : dashboard_url('project-edit', ['id' => $project['id']]);
$count = static fn (string $tab): int => count(array_intersect(array_keys($errors), PROJECT_TABS[$tab])) + ($tab === 'media' && $galleryProblem ? 1 : 0);
$text = static fn (string $name, array $more = []): string => component('text-field',
    ['name' => $name, 'label' => PROJECT_LABELS[$name], 'value' => $values[$name], 'error' => $errors[$name] ?? null, 'optional' => true] + $more);
$area = static fn (string $name, array $more = []): string => component('textarea',
    $more + ['name' => $name, 'label' => PROJECT_LABELS[$name], 'value' => $values[$name], 'error' => $errors[$name] ?? null, 'optional' => true, 'max' => 5000, 'rows' => 6]);
$address = ['attrs' => ['inputmode' => 'url', 'autocapitalize' => 'none', 'spellcheck' => 'false']];
$hasCover = !$isNew && $project['cover_public_id'] !== null;

$basics = component('text-field', ['name' => 'title', 'label' => 'Title', 'value' => $values['title'], 'error' => $errors['title'] ?? null])
    . component('textarea', ['name' => 'short_description', 'label' => 'Short description', 'value' => $values['short_description'], 'error' => $errors['short_description'] ?? null, 'max' => 300, 'rows' => 3, 'hint' => 'What it is and who it helps, in one or two sentences.'])
    . $text('category', ['hint' => 'For example: Web app, Bridge design, Short film.'])
    . $text('role', ['hint' => 'What you did in this project.'])
    . $text('technologies', ['label' => 'Technologies and tools', 'hint' => 'Put a comma between them. For example: PHP, MySQL, Figma.'])
    . component('select', ['name' => 'dev_status', 'label' => 'Status', 'value' => $values['dev_status'], 'error' => $errors['dev_status'] ?? null, 'optional' => true, 'hint' => 'A label for visitors. It does not publish or hide anything.',
        'options' => ['' => 'No status'] + array_combine(PROJECT_STATUSES, PROJECT_STATUSES)])
    . component('file-upload', ['name' => 'cover', 'label' => 'Cover image', 'optional' => true, 'accept' => IMAGE_ACCEPT, 'max_mb' => upload_limit_mb(), 'error' => $errors['cover'] ?? null,
        'hint' => 'JPG, PNG, or WebP, up to ' . upload_limit_mb() . ' MB. Without one, a cover is made from the title.',
        'current' => $hasCover ? ['url' => media_url($project['cover_public_id'], 'thumb'), 'name' => $project['cover_name'], 'detail' => 'Choose a file to replace it'] : null])
    . ($hasCover ? component('switch', ['name' => 'remove_cover', 'label' => 'Remove this cover when I save', 'style' => 'checkbox']) : '')
    . $text('cover_alt', ['hint' => 'What the cover shows, for people who cannot see it.'])
    . $text('slug', ['hint' => 'The last part of the project address. Leave it empty to use the title.' . (!$isNew && $project['is_published'] ? ' Changing it breaks links you have already shared.' : ''),
        'attrs' => ['autocapitalize' => 'none', 'spellcheck' => 'false', 'data-slug' => $isNew ? 'auto' : null]]);

$story = '<p class="muted">Fill in only what fits. Empty parts do not appear on the project page.</p>'
    . $area('full_description', ['rows' => 8]) . $area('problem', ['hint' => 'What was wrong or missing?']) . $area('solution', ['hint' => 'What did you make, and why that way?'])
    . $area('key_features', ['hint' => 'One per line.']) . $area('process') . $area('challenges') . $area('results', ['hint' => 'What changed? Use only numbers you can support.']);

$media = $text('video_url', ['hint' => 'A YouTube or Vimeo address.'] + $address)
    . '<section class="gallery-editor" aria-labelledby="gallery-title"><h2 class="h3" id="gallery-title" tabindex="-1">Gallery</h2>'
    . ($isNew ? '<p class="muted">Save the project first. Then you can add up to ' . MAX_GALLERY . ' images here.</p>'
        : component('file-upload', ['name' => 'images', 'label' => 'Add images', 'optional' => true, 'multiple' => true, 'accept' => IMAGE_ACCEPT, 'max_mb' => upload_limit_mb(), 'error' => $galleryProblem,
            'hint' => 'Up to ' . MAX_GALLERY . ' images, JPG, PNG, or WebP, ' . upload_limit_mb() . ' MB each. Changes to the gallery are saved at once.', 'attrs' => ['form' => 'gallery-form']])
        . '<div>' . component('button', ['label' => 'Upload images', 'icon' => 'upload-simple', 'type' => 'submit', 'attrs' => ['form' => 'gallery-form', 'name' => 'do', 'value' => 'upload', 'formnovalidate' => true]]) . '</div>'
        . '<div data-gallery>' . gallery_html((int) $project['id'], $images, $project['title']) . '</div>')
    . '</section>';

$rows = array_pad($links, min(MAX_PROJECT_LINKS, max(count($links) + 1, 3)), ['label' => '', 'url' => '']);
$more = '<fieldset class="link-rows" id="links-group"' . (isset($errors['links']) ? ' aria-describedby="links-error"' : '') . '><legend class="h3">More links</legend>'
    . '<p class="muted">For example: Case study, Slides, Press article. Empty rows are ignored.</p>'
    . (isset($errors['links']) ? '<p class="toggle__error small link-rows__error" id="links-error">' . icon('warning-circle') . ' <span>' . e($errors['links']) . '</span></p>' : '');
foreach ($rows as $i => $row) {
    $n = $i + 1;
    $more .= '<div class="link-rows__row">'
        . component('text-field', ['name' => 'link_label[]', 'id' => $i ? "link-label-$n" : 'links', 'label' => "Link $n name", 'value' => $row['label'], 'optional' => true])
        . component('text-field', ['name' => 'link_url[]', 'id' => "link-url-$n", 'label' => "Link $n address", 'value' => $row['url'], 'optional' => true] + $address) . '</div>';
}
$more .= '</fieldset>';
$linksTab = $text('live_url', $address) . $text('github_url', $address) . $text('figma_url', $address) . $more;
?>
<a class="back-link" href="<?= e(dashboard_url('projects')) ?>"><?= icon('arrow-left') ?> Projects</a>
<div class="page-head">
    <h1><?= e($isNew ? 'Add project' : $project['title']) ?></h1>
<?php if (!$isNew): $isOn = (bool) $project['is_published']; ?>
    <div class="cluster">
        <?= component('tag', $isOn ? ['label' => 'Published', 'tone' => 'success'] : ['label' => 'Draft', 'icon' => 'pencil-simple']) ?>

        <?= component('button', ['label' => 'Preview project', 'icon' => 'eye', 'href' => url('project', ['username' => $username, 'slug' => $project['slug']], ['preview' => 1])]) ?>

        <?= post_form(dashboard_url('projects'), ['action' => $isOn ? 'unpublish' : 'publish', 'id' => $project['id'], 'from' => 'editor'], component('button', ['label' => $isOn ? 'Unpublish project' : 'Publish project', 'type' => 'submit'])) ?>

    </div>
<?php endif ?>
</div>
<?php if (!$isNew && $isOn && !$isPublished): ?>
<div class="notice"><?= component('alert', ['title' => 'Visitors cannot see this yet', 'body_html' => '<p>A published project appears once your portfolio is published too. <a href="' . e(dashboard_url() . '#status') . '">Publish it on the overview page</a>.</p>']) ?></div>
<?php endif ?>

<?php if (!$isNew): ?>
<?php /* Forms cannot be nested, so the gallery's fields point here. The first button is what the Enter key uses. */ ?>
<?= post_form($here . '#media', ['action' => 'gallery'], '<button type="submit" name="do" value="alt">Save descriptions</button>', ['id' => 'gallery-form', 'enctype' => 'multipart/form-data', 'hidden' => true]) ?>

<?php endif ?>
<form class="form" id="project-form" method="post" action="<?= e($here) ?>" enctype="multipart/form-data" data-form data-warn-unsaved<?= $errors ? ' data-dirty' : '' ?>>
    <?= csrf_field() ?>

    <input type="hidden" name="action" value="save">
    <?= error_summary($errors, PROJECT_LABELS) ?>

    <?= component('tabs', ['label' => 'Project details', 'tabs' => [
        ['id' => 'basics', 'label' => 'Basics', 'content_html' => "<div class=\"form\">$basics</div>", 'errors' => $count('basics')],
        ['id' => 'story', 'label' => 'Story', 'content_html' => "<div class=\"form\">$story</div>", 'errors' => $count('story')],
        ['id' => 'media', 'label' => 'Media', 'content_html' => "<div class=\"form\">$media</div>", 'errors' => $count('media')],
        ['id' => 'links-tab-panel', 'label' => 'Links', 'content_html' => "<div class=\"form\">$linksTab</div>", 'errors' => $count('links')],
    ]]) ?>

    <div class="save-bar">
        <?= component('button', ['label' => 'Save project', 'variant' => 'primary', 'type' => 'submit', 'attrs' => ['data-main-submit' => true]]) ?>

        <?= component('button', ['label' => 'Cancel', 'variant' => 'quiet', 'href' => dashboard_url('projects')]) ?>

    </div>
</form>
