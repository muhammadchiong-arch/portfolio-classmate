<?php
$here = dashboard_url('profile');
$error = static fn (string $field): ?string => $form === 'save' ? ($errors[$field] ?? null) : null;
$field = static fn (string $name, string $label, array $more = []): string => component('text-field',
    ['name' => $name, 'label' => $label, 'value' => $values[$name], 'error' => $error($name), 'optional' => true] + $more);
$public = static fn (string $name, string $label): string => component('switch', ['name' => $name, 'label' => $label, 'checked' => !empty($values[$name])]);
$labels = ['full_name' => 'Full name', 'professional_title' => 'Professional title', 'intro' => 'Short intro', 'bio' => 'Bio', 'availability' => 'Availability',
    'contact_email' => 'Contact email', 'phone' => 'Phone', 'location' => 'Location'];
?>
<h1>Profile</h1>

<form class="form form--panels" method="post" action="<?= e($here) ?>" data-form data-warn-unsaved<?= $form === 'save' ? ' data-dirty' : '' ?>>
    <?= csrf_field() ?>

    <input type="hidden" name="action" value="save">
    <?= $form === 'save' ? error_summary($errors, $labels) : '' ?>

    <section class="panel" aria-labelledby="about-title">
        <h2 id="about-title">About you</h2>
        <?= component('text-field', ['name' => 'full_name', 'label' => $labels['full_name'], 'value' => $values['full_name'], 'error' => $error('full_name'), 'autocomplete' => 'name']) ?>

        <?= $field('professional_title', $labels['professional_title'], ['hint' => 'What you do, in a few words. For example: Civil engineering student.', 'autocomplete' => 'organization-title']) ?>

        <?= component('textarea', ['name' => 'intro', 'label' => $labels['intro'], 'value' => $values['intro'], 'max' => 160, 'rows' => 2, 'optional' => true, 'error' => $error('intro'), 'hint' => 'One or two sentences at the top of your portfolio.']) ?>

        <?= component('textarea', ['name' => 'bio', 'label' => $labels['bio'], 'value' => $values['bio'], 'max' => 5000, 'rows' => 8, 'optional' => true, 'error' => $error('bio')]) ?>

    </section>

    <section class="panel" aria-labelledby="contact-title">
        <div class="panel__head">
            <h2 id="contact-title">Contact details</h2>
            <p class="muted">Everything here stays private until you turn on its switch.</p>
        </div>
        <div class="paired">
            <?= $field('contact_email', $labels['contact_email'], ['type' => 'email', 'autocomplete' => 'email', 'hint' => 'This can differ from the email you log in with.']) ?>

            <?= $public('show_email', 'Show email publicly') ?>

        </div>
        <div class="paired">
            <?= $field('phone', $labels['phone'], ['type' => 'tel', 'autocomplete' => 'tel']) ?>

            <?= $public('show_phone', 'Show phone publicly') ?>

        </div>
        <div class="paired">
            <?= $field('location', $labels['location'], ['hint' => 'A city or region is enough.']) ?>

            <?= $public('show_location', 'Show location publicly') ?>

        </div>
        <div class="paired">
            <?= $field('availability', $labels['availability'], ['hint' => 'For example: Open to internships from June.']) ?>

            <?= $public('show_availability', 'Show availability publicly') ?>

        </div>
        <?= component('button', ['label' => 'Save profile', 'variant' => 'primary', 'type' => 'submit']) ?>

    </section>
</form>

<?php foreach (PROFILE_FILE_TEXT as $kind => [$name, $hint, $iconName]):
    $has = $profile["{$kind}_public_id"] !== null;
    $isResume = $kind === 'resume';
    $url = media_url($profile["{$kind}_public_id"], $isResume ? 'large' : 'thumb');
    $detail = $has ? number_format($profile["{$kind}_bytes"] / 1024) . ' KB' . ($isResume ? '' : ", {$profile["{$kind}_width"]} by {$profile["{$kind}_height"]} pixels") : null; ?>
<section class="panel" id="<?= e($kind) ?>" aria-labelledby="<?= e($kind) ?>-title">
    <div class="panel__head">
        <h2 id="<?= e($kind) ?>-title"><?= e($name) ?></h2>
        <p class="muted"><?= e($hint) ?></p>
    </div>
    <form class="form" method="post" action="<?= e("$here#$kind") ?>" enctype="multipart/form-data" data-form>
        <?= csrf_field() ?>

        <input type="hidden" name="action" value="upload">
        <input type="hidden" name="kind" value="<?= e($kind) ?>">
        <?= component('file-upload', ['name' => $kind, 'id' => "$kind-file", 'label' => $has ? 'Replace ' . strtolower($name) : 'Add ' . strtolower($name),
            'accept' => $isResume ? 'application/pdf' : IMAGE_ACCEPT, 'max_mb' => upload_limit_mb(),
            'hint' => ($isResume ? 'PDF' : 'JPG, PNG, or WebP') . ', up to ' . upload_limit_mb() . ' MB.', 'error' => $form === 'upload' ? ($errors[$kind] ?? null) : null,
            'current' => $has ? ['url' => $isResume ? null : $url, 'name' => $profile["{$kind}_name"], 'detail' => $detail] : null]) ?>

        <?= component('button', ['label' => 'Upload ' . strtolower($name), 'type' => 'submit']) ?>

    </form>
<?php if ($has): ?>
    <div class="cluster">
<?php if ($isResume): $shown = (bool) $profile['show_resume']; ?>
        <?= component('tag', $shown ? ['label' => 'Public', 'icon' => 'eye'] : ['label' => 'Hidden', 'icon' => 'eye-slash']) ?>

        <?= post_form($here, ['action' => $shown ? 'resume-hide' : 'resume-show'], component('button', ['label' => $shown ? 'Hide resume' : 'Make resume public', 'type' => 'submit'])) ?>

        <?= component('button', ['label' => 'Download resume', 'icon' => 'download-simple', 'variant' => 'quiet', 'href' => $url]) ?>

<?php endif ?>
        <?= component('button', ['label' => 'Remove ' . strtolower($name), 'icon' => 'trash', 'variant' => 'quiet', 'href' => dashboard_url('profile', ['remove' => $kind]), 'attrs' => ['data-dialog-open' => "remove-$kind", 'aria-haspopup' => 'dialog']]) ?>

        <?= delete_dialog("remove-$kind", 'Remove your ' . strtolower($name) . '?', 'This deletes the file for good.', $here, ['action' => 'remove', 'kind' => $kind], 'Remove ' . strtolower($name)) ?>

    </div>
<?php endif ?>
</section>
<?php endforeach ?>

<section class="panel" id="links" aria-labelledby="links-title">
    <div class="panel__head">
        <h2 id="links-title">Social links</h2>
        <p class="muted">Links are hidden from visitors until you make them public.</p>
    </div>
<?php if ($links): ?>
    <ul class="list-rows" data-reorder="link-order">
<?php foreach ($links as $i => $row):
    $rowName = $row['label'] ?: SOCIAL_PLATFORMS[$row['platform']][0];
    $visible = (bool) $row['is_visible'];
    $button = static fn (array $more): string => component('button', $more + ['type' => 'submit', 'variant' => 'quiet', 'icon_only' => true]); ?>
        <?= component('list-row', [
            'title' => $rowName, 'meta' => preg_replace('~^https?://(www\.)?~', '', $row['url']), 'icon' => SOCIAL_PLATFORMS[$row['platform']][1],
            'href' => dashboard_url('profile', ['link' => $row['id']]) . '#link-form',
            'tags_html' => component('tag', $visible ? ['label' => 'Public', 'icon' => 'eye'] : ['label' => 'Hidden', 'icon' => 'eye-slash']),
            'attrs' => ['id' => "link-{$row['id']}", 'data-id' => $row['id']],
            'actions_html' => post_form($here, ['id' => $row['id']],
                $button(['label' => "Move $rowName up", 'icon' => 'arrow-up', 'disabled' => $i === 0, 'attrs' => ['name' => 'action', 'value' => 'link-up']])
                . $button(['label' => "Move $rowName down", 'icon' => 'arrow-down', 'disabled' => $i === count($links) - 1, 'attrs' => ['name' => 'action', 'value' => 'link-down']])
                . component('menu', ['id' => "link-menu-{$row['id']}", 'label' => "More for $rowName", 'icon' => 'dots-three-vertical', 'icon_only' => true, 'variant' => 'quiet', 'align' => 'end', 'items' => [
                    ['label' => $visible ? 'Hide link' : 'Make link public', 'icon' => $visible ? 'eye-slash' : 'eye', 'type' => 'submit', 'attrs' => ['name' => 'action', 'value' => $visible ? 'link-hide' : 'link-show']],
                    ['label' => 'Delete link', 'icon' => 'trash', 'danger' => true, 'href' => dashboard_url('profile', ['delete-link' => $row['id']]), 'attrs' => ['data-dialog-open' => "delete-link-{$row['id']}"]],
                ]]), ['class' => 'row-form']),
        ]) ?>

<?php endforeach ?>
    </ul>
    <?= post_form($here, ['action' => 'link-order', 'order' => ''], '', ['id' => 'link-order', 'hidden' => true]) ?>

<?php foreach ($links as $row): ?>
    <?= delete_dialog("delete-link-{$row['id']}", 'Delete this link?', "This removes {$row['url']} from your profile for good.", $here, ['action' => 'link-delete', 'id' => $row['id']], 'Delete link') ?>

<?php endforeach ?>
<?php endif ?>
<?php if ($link): $linkError = static fn (string $name): ?string => $form === 'link-save' ? ($errors[$name] ?? null) : null; ?>
    <form class="form box" id="link-form" method="post" action="<?= e("$here#link-form") ?>" data-form>
        <h3><?= $link['id'] === null ? 'Add a link' : 'Edit link' ?></h3>
        <?= csrf_field() ?>

        <input type="hidden" name="action" value="link-save">
        <input type="hidden" name="id" value="<?= e($link['id']) ?>">
        <?= $form === 'link-save' ? error_summary($errors, ['platform' => 'Type', 'label' => 'Name', 'url' => 'Address'], 'link-') : '' ?>

        <?= component('select', ['name' => 'platform', 'id' => 'link-platform', 'label' => 'Type', 'value' => $link['platform'], 'error' => $linkError('platform'), 'options' => array_map(static fn (array $platform): string => $platform[0], SOCIAL_PLATFORMS)]) ?>

        <?= component('text-field', ['name' => 'url', 'id' => 'link-url', 'label' => 'Address', 'value' => $link['url'], 'error' => $linkError('url'), 'hint' => 'The full address of your page.', 'attrs' => ['inputmode' => 'url', 'autocapitalize' => 'none', 'spellcheck' => 'false']]) ?>

        <?= component('text-field', ['name' => 'label', 'id' => 'link-label', 'label' => 'Name', 'value' => $link['label'], 'error' => $linkError('label'), 'optional' => true, 'hint' => 'Needed only for a custom link. For example: My blog.']) ?>

        <?= component('switch', ['name' => 'is_visible', 'id' => 'link-visible', 'label' => 'Show link publicly', 'checked' => !empty($link['is_visible'])]) ?>

        <div class="form__actions">
            <?= component('button', ['label' => 'Save link', 'variant' => 'primary', 'type' => 'submit']) ?>

            <?= component('button', ['label' => 'Cancel', 'href' => "$here#links"]) ?>

        </div>
    </form>
<?php elseif ($links): ?>
    <div><?= component('button', ['label' => 'Add link', 'icon' => 'plus', 'href' => dashboard_url('profile', ['link' => 'new']) . '#link-form']) ?></div>
<?php else: ?>
    <?= component('empty-state', ['icon' => 'link', 'title' => 'No links yet', 'text' => 'Add GitHub, LinkedIn, or any page where people can see more of your work.', 'heading' => 3,
        'action_html' => component('button', ['label' => 'Add link', 'icon' => 'plus', 'href' => dashboard_url('profile', ['link' => 'new']) . '#link-form'])]) ?>

<?php endif ?>
</section>
