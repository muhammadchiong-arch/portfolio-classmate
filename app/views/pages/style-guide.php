<?php
/** Every component in every state. Opens only in local mode. */
$show = static fn (string $caption, string $html): string => '<figure class="specimen"><figcaption>' . e($caption) . '</figcaption><div>' . $html . '</div></figure>';
$states = ['Default' => [], 'Hover' => ['state' => 'hover'], 'Pressed' => ['state' => 'pressed'], 'Focus' => ['state' => 'focus'],
    'Disabled' => ['disabled' => true], 'Loading' => ['loading' => true]];
$link = static fn (array $change): string => url('style-guide', [], array_filter($change + [
    'theme' => $theme, 'fonts' => $fonts, 'accent' => $wanted,
], static fn (?string $value): bool => $value !== null));
$sections = ['Color', 'Type', 'Shape and space', 'Icons', 'Buttons', 'Form fields', 'Switches', 'File upload', 'Dialog', 'Menu', 'Tabs',
    'Project cards', 'List rows', 'Tags', 'Alerts', 'Toasts', 'Empty state', 'Skeletons', 'Pagination', 'Sidebar', 'Public header', 'Motion'];
$anchor = static fn (string $name): string => strtolower(str_replace(' ', '-', $name));
$open = static fn (string $name): string => '<section id="' . $anchor($name) . '"><h2>' . e($name) . '</h2>';
?>
<div class="guide">
    <div class="guide__intro">
        <h1>Style guide</h1>
        <p class="muted">Every building block of the platform, in every state. Choose a theme to see them all in it.</p>
        <div class="guide__choices">
            <nav class="cluster" aria-label="Theme">
<?php foreach (['system' => 'Platform (follows your device)'] + array_map(static fn (array $t): string => $t['label'], themes()) as $key => $label): ?>
                <a<?= attrs(['href' => $link(['theme' => $key]), 'aria-current' => $theme === $key ? 'true' : null]) ?>><?= e($label) ?></a>
<?php endforeach ?>
            </nav>
            <nav class="cluster" aria-label="Fonts">
<?php foreach (['bricolage-geist' => 'Bricolage and Geist', 'geist' => 'Geist only', 'system' => 'System fonts'] as $key => $label): ?>
                <a<?= attrs(['href' => $link(['fonts' => $key]), 'aria-current' => $fonts === $key ? 'true' : null]) ?>><?= e($label) ?></a>
<?php endforeach ?>
            </nav>
<?php if ($theme !== 'system'): ?>
            <form class="cluster" action="<?= e(url('style-guide')) ?>" method="get">
<?php if (!config('PRETTY_URLS')): ?>
                <input type="hidden" name="r" value="style-guide">
<?php endif ?>
                <input type="hidden" name="theme" value="<?= e($theme) ?>">
                <input type="hidden" name="fonts" value="<?= e($fonts) ?>">
                <?= component('text-field', ['name' => 'accent', 'label' => 'Custom accent', 'type' => 'color', 'value' => strtolower($wanted ?? themes()[$theme]['accent'])]) ?>

                <?= component('button', ['label' => 'Try accent', 'type' => 'submit']) ?>

            </form>
<?php if ($accent): ?>
            <p><?= $accent['adjusted']
                ? 'You chose <code>' . e($wanted) . '</code>. It was too hard to read on this theme, so <code>' . e($accent['accent']) . '</code> is used.'
                : '<code>' . e($accent['accent']) . '</code> is readable on this theme, so it is used as it is.' ?></p>
<?php endif ?>
<?php endif ?>
        </div>
        <nav aria-label="Components"><ul class="guide__index">
<?php foreach ($sections as $name): ?>
            <li><a href="#<?= $anchor($name) ?>"><?= e($name) ?></a></li>
<?php endforeach ?>
        </ul></nav>
    </div>

    <?= $open('Color') ?>

        <style nonce="<?= e(csp_nonce()) ?>">
<?php $colors = ['bg', 'surface', 'surface-2', 'surface-3', 'text', 'text-2', 'text-muted', 'border', 'border-input', 'accent', 'on-accent', 'success', 'warning', 'error'];
foreach ($colors as $color): ?>
            .swatch--<?= $color ?> { background: var(--<?= $color ?>); }
<?php endforeach ?>
<?php foreach ([4, 8, 12, 16, 24, 32, 48, 64, 96, 128] as $size): ?>
            .space--<?= $size ?> { width: var(--space-<?= $size ?>); }
<?php endforeach ?>
        </style>
        <div class="guide__grid guide__grid--swatches">
<?php foreach ($colors as $color): ?>
            <?= $show("--$color", '<div class="swatch swatch--' . $color . '"></div>') ?>

<?php endforeach ?>
        </div>
    </section>

    <?= $open('Type') ?>

<?php foreach (['display' => 'Display', 'h1' => 'Heading 1', 'h2' => 'Heading 2', 'h3' => 'Heading 3'] as $class => $label): ?>
        <div class="type-row"><p class="<?= $class ?>"><?= $label ?></p></div>
<?php endforeach ?>
        <div class="type-row"><p>Body text. Paragraphs stop at 65 characters, because longer lines make it hard to find the start of the next one. Names keep their marks: Zoë, Señora Muñoz, ₱1,200.</p></div>
        <div class="type-row"><p class="small">Small text, for hints and details.</p></div>
        <div class="type-row"><p class="mono">Mono, for https://example.com and PHP</p></div>
    </section>

    <?= $open('Shape and space') ?>

        <div class="stack">
<?php foreach ([4, 8, 12, 16, 24, 32, 48, 64, 96, 128] as $size): ?>
            <div class="cluster"><div class="space space--<?= $size ?>"></div><span class="small muted"><?= $size ?> px</span></div>
<?php endforeach ?>
        </div>
    </section>

    <?= $open('Icons') ?>

        <ul class="icons">
<?php foreach (require APP_ROOT . '/app/icons.php' as $name): ?>
            <li><?= icon($name) ?><span><?= e($name) ?></span></li>
<?php endforeach ?>
        </ul>
    </section>

    <?= $open('Buttons') ?>

<?php foreach (['primary' => 'Save profile', 'secondary' => 'Edit profile', 'quiet' => 'Cancel', 'danger' => 'Delete project'] as $variant => $label): ?>
        <h3><?= ucfirst($variant) ?></h3>
        <div class="guide__grid guide__grid--buttons">
<?php foreach ($states as $name => $state): ?>
            <?= $show($name, component('button', ['label' => $label, 'variant' => $variant] + $state)) ?>

<?php endforeach ?>
        </div>
<?php endforeach ?>
        <h3>With icons</h3>
        <div class="cluster">
            <?= component('button', ['label' => 'Add project', 'icon' => 'plus', 'variant' => 'primary']) ?>

            <?= component('button', ['label' => 'Move up', 'icon' => 'arrow-up', 'icon_only' => true]) ?>

            <?= component('button', ['label' => 'Move down', 'icon' => 'arrow-down', 'icon_only' => true, 'variant' => 'quiet']) ?>

        </div>
    </section>

    <?= $open('Form fields') ?>

<?php $fields = [
    'Text field' => static fn (string $id, array $more): string => component('text-field', ['name' => "text-$id", 'label' => 'Professional title', 'value' => 'Nurse educator', 'optional' => true] + $more),
    'Textarea with counter' => static fn (string $id, array $more): string => component('textarea', ['name' => "area-$id", 'label' => 'Short intro', 'value' => 'I teach new nurses how to stay calm.', 'max' => 160, 'optional' => true] + $more),
    'Select' => static fn (string $id, array $more): string => component('select', ['name' => "select-$id", 'label' => 'Project status', 'value' => 'completed', 'optional' => true,
        'options' => ['' => 'No status', 'live' => 'Live', 'completed' => 'Completed', 'archived' => 'Archived']] + $more),
]; ?>
<?php foreach ($fields as $name => $draw): ?>
        <h3><?= e($name) ?></h3>
        <div class="guide__grid">
<?php foreach ($states as $caption => $state): ?>
            <?= $show($caption, $draw($anchor($caption), $state)) ?>

<?php endforeach ?>
            <?= $show('With hint', $draw('hint', ['hint' => 'Visitors see this at the top of your portfolio.'])) ?>

            <?= $show('With error', $draw('error', ['error' => 'Use letters and numbers only, for example Web designer.'])) ?>

        </div>
<?php endforeach ?>
        <h3>Placeholder and over the limit</h3>
        <div class="guide__grid">
            <?= $show('Placeholder', component('text-field', ['name' => 'text-placeholder', 'label' => 'Website', 'optional' => true, 'attrs' => ['placeholder' => 'https://example.com']])) ?>

            <?= $show('Too long', component('textarea', ['name' => 'area-long', 'label' => 'Short intro', 'max' => 20, 'value' => 'This is longer than twenty.', 'optional' => true])) ?>

        </div>
    </section>

    <?= $open('Switches') ?>

        <div class="guide__grid">
<?php foreach ([false, true] as $on): foreach ($states as $caption => $state): ?>
            <?= $show($caption . ($on ? ', on' : ', off'), component('switch', ['name' => 'switch-' . $anchor($caption) . ($on ? '-on' : '-off'), 'label' => 'Show publicly', 'checked' => $on] + $state)) ?>

<?php endforeach; endforeach ?>
            <?= $show('With hint', component('switch', ['name' => 'switch-hint', 'label' => 'List on Explore', 'hint' => 'People can find your portfolio without knowing its address.'])) ?>

        </div>
        <h3>Checkbox, for agreements</h3>
        <div class="guide__grid">
<?php foreach ($states as $caption => $state): ?>
            <?= $show($caption, component('switch', ['style' => 'checkbox', 'name' => 'check-' . $anchor($caption), 'label' => 'Remember me', 'checked' => $caption !== 'Default'] + $state)) ?>

<?php endforeach ?>
            <?= $show('With error', component('switch', ['style' => 'checkbox', 'name' => 'check-error', 'label' => 'I agree to the terms', 'error' => 'Tick this box to create your account.'])) ?>

        </div>
        <h3>Icon picker</h3>
        <?= component('icon-picker', ['name' => 'icon-demo', 'label' => 'Icon', 'value' => 'camera', 'options' => array_slice(ICON_CHOICES, 0, 24)]) ?>

        <?= component('icon-picker', ['name' => 'icon-error', 'label' => 'Icon, with error', 'options' => array_slice(ICON_CHOICES, 24, 6), 'error' => 'Choose one of the icons shown.']) ?>

        <?= component('icon-picker', ['name' => 'icon-off', 'label' => 'Icon, disabled', 'options' => array_slice(ICON_CHOICES, 30, 6), 'disabled' => true]) ?>

    </section>

    <?= $open('File upload') ?>

        <div class="guide__grid">
<?php foreach ($states as $caption => $state): ?>
            <?= $show($caption, component('file-upload', ['name' => 'file-' . $anchor($caption), 'label' => 'Photo', 'accept' => 'image/jpeg,image/png,image/webp', 'max_mb' => 5, 'optional' => true] + $state)) ?>

<?php endforeach ?>
            <?= $show('With a file', component('file-upload', ['name' => 'file-current', 'label' => 'Resume', 'accept' => 'application/pdf', 'max_mb' => 5, 'optional' => true, 'current' => ['name' => 'resume.pdf', 'detail' => 'PDF, 0.4 MB']])) ?>

            <?= $show('With error', component('file-upload', ['name' => 'file-error', 'label' => 'Resume', 'accept' => 'application/pdf', 'max_mb' => 5, 'optional' => true, 'error' => 'This file is 7.2 MB. Choose a PDF under 5 MB.'])) ?>

        </div>
    </section>

    <?= $open('Dialog') ?>

        <p class="muted">Used only before something is deleted for good.</p>
        <div class="cluster">
            <?= component('button', ['label' => 'Open dialog', 'attrs' => ['data-dialog-open' => 'demo-dialog', 'aria-haspopup' => 'dialog']]) ?>

        </div>
        <?= component('dialog', ['id' => 'demo-dialog', 'title' => 'Delete this project?',
            'body_html' => '<p>The project and its images will be removed. This cannot be undone.</p>',
            'actions_html' => component('button', ['label' => 'Keep project', 'attrs' => ['data-dialog-close' => true]])
                . component('button', ['label' => 'Delete project', 'variant' => 'danger', 'attrs' => ['data-dialog-close' => true]])]) ?>

    </section>

    <?= $open('Menu') ?>

<?php $items = [['label' => 'Edit', 'icon' => 'pencil-simple'], ['label' => 'Hide', 'icon' => 'eye-slash'], ['label' => 'Publish', 'icon' => 'globe', 'disabled' => true], ['label' => 'Delete', 'icon' => 'trash', 'danger' => true]]; ?>
        <h3>The button</h3>
        <div class="guide__grid guide__grid--buttons">
<?php foreach ($states as $caption => $state): ?>
            <?= $show($caption, component('menu', ['id' => 'menu-' . $anchor($caption), 'label' => 'Options', 'items' => $items] + $state)) ?>

<?php endforeach ?>
            <?= $show('Icon only', component('menu', ['id' => 'menu-icon', 'label' => 'More options', 'icon' => 'dots-three-vertical', 'icon_only' => true, 'variant' => 'quiet', 'items' => $items])) ?>

        </div>
        <h3>The items</h3>
        <div class="guide__grid guide__grid--buttons">
<?php foreach ($states as $caption => $state): $class = classes(['menu__item', state_class($state)]); $off = isset($state['disabled']) || isset($state['loading']); ?>
            <?= $show($caption, '<button' . attrs(['type' => 'button', 'class' => $class, 'aria-disabled' => $off ? 'true' : null, 'aria-busy' => isset($state['loading']) ? 'true' : null]) . '>'
                . (isset($state['loading']) ? icon('circle-notch', 'spinner') : icon('copy')) . '<span>Copy link</span></button>') ?>

<?php endforeach ?>
        </div>
    </section>

    <?= $open('Tabs') ?>

        <?= component('tabs', ['label' => 'Project details', 'tabs' => [
            ['id' => 'demo-basics', 'label' => 'Basics', 'content_html' => '<p>Title, category, and cover image.</p>'],
            ['id' => 'demo-story', 'label' => 'Story', 'content_html' => '<p>The problem, the solution, and what you learned.</p>'],
            ['id' => 'demo-media', 'label' => 'Media', 'content_html' => '<p>Gallery and video link.</p>'],
            ['id' => 'demo-links', 'label' => 'Links', 'content_html' => '<p>Where people can see the work.</p>'],
        ]]) ?>

        <h3>States</h3>
        <?= component('tabs', ['label' => 'Tab states', 'tabs' => [
            ['id' => 'state-current', 'label' => 'Current', 'content_html' => '<p>Each tab above shows one state.</p>'],
            ['id' => 'state-default', 'label' => 'Default', 'content_html' => '<p>Default</p>'],
            ['id' => 'state-hover', 'label' => 'Hover', 'state' => 'hover', 'content_html' => '<p>Hover</p>'],
            ['id' => 'state-pressed', 'label' => 'Pressed', 'state' => 'pressed', 'content_html' => '<p>Pressed</p>'],
            ['id' => 'state-focus', 'label' => 'Focus', 'state' => 'focus', 'content_html' => '<p>Focus</p>'],
            ['id' => 'state-disabled', 'label' => 'Disabled', 'disabled' => true, 'content_html' => '<p>Disabled</p>'],
            ['id' => 'state-loading', 'label' => 'Loading', 'loading' => true, 'content_html' => '<p>Loading</p>'],
        ]]) ?>

    </section>

    <?= $open('Project cards') ?>

        <p class="muted">Sample projects. Without an image, the cover is made from the title.</p>
        <br>
        <div class="guide__grid">
<?php foreach (['Default' => 'Community garden map', 'Hover' => 'Night shift handover', 'Pressed' => 'Paper to pixels', 'Focus' => 'Lola\'s recipe archive', 'Disabled' => 'Harbor signage'] as $caption => $name): ?>
            <?= $show($caption, component('project-card', ['title' => $name, 'href' => '#project-cards', 'description' => 'A short description of the project and who it helped.', 'tags' => ['Research', 'Figma'], 'status' => 'Completed', 'heading' => 3] + $states[$caption])) ?>

<?php endforeach ?>
            <?= $show('Loading', component('skeleton', ['shape' => 'card', 'count' => 1, 'label' => 'Loading projects'])) ?>

            <?= $show('Very long title', component('project-card', ['title' => 'An interdisciplinary investigation of neighborhood transportation accessibility and wayfinding', 'href' => '#project-cards', 'description' => 'Long titles wrap and never push the card wider.'])) ?>

        </div>
    </section>

    <?= $open('List rows') ?>

        <ul class="list-rows">
<?php foreach ($states as $caption => $state): ?>
            <?= component('list-row', ['title' => "$caption row", 'href' => '#list-rows', 'meta' => 'Edited 2 days ago', 'tags_html' => component('tag', ['label' => 'Published', 'tone' => 'success', 'icon' => 'globe']),
                'actions_html' => component('button', ['label' => "Move $caption row up", 'icon' => 'arrow-up', 'icon_only' => true, 'variant' => 'quiet'])
                    . component('button', ['label' => "Move $caption row down", 'icon' => 'arrow-down', 'icon_only' => true, 'variant' => 'quiet'])] + $state) ?>

<?php endforeach ?>
        </ul>
    </section>

    <?= $open('Tags') ?>

        <div class="cluster">
            <?= component('tag', ['label' => 'Academic']) ?>

            <?= component('tag', ['label' => 'PHP 8.1', 'mono' => true]) ?>

            <?= component('tag', ['label' => 'Published', 'tone' => 'success']) ?>

            <?= component('tag', ['label' => 'Missing alt text', 'tone' => 'warning']) ?>

            <?= component('tag', ['label' => 'Upload failed', 'tone' => 'error']) ?>

            <?= component('tag', ['label' => 'Hidden', 'icon' => 'eye-slash']) ?>

        </div>
    </section>

    <?= $open('Alerts') ?>

        <div class="stack">
            <?= component('alert', ['title' => 'Your portfolio is not published', 'text' => 'Only you can see it. Publish it when you are ready.', 'actions_html' => component('button', ['label' => 'Publish portfolio'])]) ?>

            <?= component('alert', ['tone' => 'success', 'title' => 'Your portfolio is live']) ?>

            <?= component('alert', ['tone' => 'warning', 'title' => 'Changing your username breaks old links', 'text' => 'Anyone using your current address will see a "page not found" message.']) ?>

            <?= component('alert', ['tone' => 'error', 'title' => 'Two fields need your attention', 'text' => 'Your changes are still here. Fix the fields marked below and save again.']) ?>

        </div>
    </section>

    <?= $open('Toasts') ?>

        <div class="cluster">
            <?= component('button', ['label' => 'Show confirmation', 'attrs' => ['data-demo-toast' => 'plain']]) ?>

            <?= component('button', ['label' => 'Show with undo', 'attrs' => ['data-demo-toast' => 'undo']]) ?>

            <?= component('button', ['label' => 'Show error', 'attrs' => ['data-demo-toast' => 'error']]) ?>

        </div>
    </section>

    <?= $open('Empty state') ?>

        <?= component('empty-state', ['icon' => 'folder-open', 'heading' => 3, 'title' => 'No projects yet', 'text' => 'Projects show people what you can do. A title and one sentence are enough to start.',
            'action_html' => component('button', ['label' => 'Add project', 'icon' => 'plus', 'variant' => 'primary'])]) ?>

    </section>

    <?= $open('Skeletons') ?>

        <div class="guide__grid">
            <?= $show('Text', component('skeleton')) ?>

            <?= $show('Rows', component('skeleton', ['shape' => 'row', 'count' => 2])) ?>

        </div>
    </section>

    <?= $open('Pagination') ?>

        <div class="stack">
<?php $address = static fn (int $page): string => '#pagination'; ?>
<?php foreach ($states as $caption => $state): ?>
            <?= $show($caption, component('pagination', ['page' => 4, 'pages' => 9, 'url' => $address, 'label' => "Pages, $caption", 'state_page' => 5] + $state)) ?>

<?php endforeach ?>
        </div>
    </section>

    <?= $open('Sidebar') ?>

        <div class="guide__grid">
            <?= $show('On small screens this becomes a slide-in menu', '<div class="frame">' . component('sidebar', ['name' => config('APP_NAME'), 'home' => '#sidebar', 'items' => [
                ['label' => 'Overview (current)', 'href' => '#sidebar', 'icon' => 'house', 'current' => true],
                ['label' => 'Profile (default)', 'href' => '#sidebar', 'icon' => 'user'],
                ['label' => 'Projects (hover)', 'href' => '#sidebar', 'icon' => 'folder', 'state' => 'hover'],
                ['label' => 'Skills (pressed)', 'href' => '#sidebar', 'icon' => 'wrench', 'state' => 'pressed'],
                ['label' => 'Services (focus)', 'href' => '#sidebar', 'icon' => 'handshake', 'state' => 'focus'],
                ['label' => 'Appearance (disabled)', 'href' => '#sidebar', 'icon' => 'palette', 'disabled' => true],
                ['label' => 'Settings (loading)', 'href' => '#sidebar', 'icon' => 'gear', 'loading' => true],
                ['label' => 'Messages', 'href' => '#sidebar', 'icon' => 'envelope-simple', 'count' => 3, 'count_label' => 'unread'],
            ]]) . '</div>') ?>

        </div>
    </section>

    <?= $open('Public header') ?>

        <p class="muted">Scroll inside the box. The header stays, and the link of the current section is underlined.</p>
        <br>
        <div class="frame scroll-demo" tabindex="0" role="region" aria-label="Header example">
            <?= component('public-header', ['name' => 'Sample name', 'home' => '#public-header',
                'links' => [['label' => 'Work', 'href' => '#demo-work'], ['label' => 'About', 'href' => '#demo-about']],
                'action_html' => component('button', ['label' => 'Contact', 'variant' => 'primary', 'href' => '#demo-about'])]) ?>

            <section id="demo-work"><p class="h3">Work</p><p>Text slides under the header, which stays readable because it is mostly solid.</p></section>
            <section id="demo-about"><p class="h3">About</p><p>The link above changes when this part is reached.</p></section>
        </div>
        <h3>Link states</h3>
        <ul class="public-header__links">
<?php foreach (['Default' => [], 'Current' => ['aria-current' => 'true'], 'Hover' => ['class' => 'is-hover'], 'Pressed' => ['class' => 'is-pressed'], 'Focus' => ['class' => 'is-focus'], 'Disabled' => ['aria-disabled' => 'true']] as $caption => $more): ?>
            <li><a<?= attrs(['class' => 'public-header__link ' . ($more['class'] ?? ''), 'href' => $caption === 'Disabled' ? null : '#public-header'] + $more) ?>><?= $caption ?></a></li>
<?php endforeach ?>
        </ul>
    </section>

    <?= $open('Motion') ?>

        <p class="muted">The entrance used once, at the top of a page. It finishes in under 700 ms.</p>
        <div class="stack" data-reveal>
            <p class="h1" data-enter>A heading arrives first</p>
            <p class="enter-2" data-enter>Then one line of text</p>
            <div class="enter-3" data-enter><?= component('button', ['label' => 'Play again', 'attrs' => ['data-demo-motion' => true]]) ?></div>
        </div>
    </section>
</div>
