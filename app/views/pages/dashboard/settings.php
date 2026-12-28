<?php
/** Each part is its own form, so one mistake never blocks the others. */
$error = static fn (string $which, string $field): ?string => $form === $which ? ($errors[$field] ?? null) : null;
$start = static fn (string $which): string => '<form class="form" method="post" action="' . e(dashboard_url('settings')) . '#' . $which . '" data-form data-warn-unsaved'
    . ($form === $which ? ' data-dirty' : '') . '>' . csrf_field() . '<input type="hidden" name="action" value="' . $which . '">';
$summary = static fn (string $which, array $labels, string $prefix): string => $form === $which ? error_summary($errors, $labels, $prefix) : '';
$password = static fn (string $which): string => component('text-field', ['name' => 'current_password', 'id' => "$which-current_password", 'label' => 'Current password', 'type' => 'password',
    'autocomplete' => 'current-password', 'error' => $error($which, 'current_password')]);

$deleteForm = $start('delete')
    . $summary('delete', ['confirm_username' => 'Your username', 'current_password' => 'Current password'], 'delete-')
    . '<p>This removes your account and everything in it, at once and for good. Nobody can bring it back.</p>'
    . component('text-field', ['name' => 'confirm_username', 'id' => 'delete-confirm_username', 'label' => "Type {$user['username']} to confirm", 'error' => $error('delete', 'confirm_username'),
        'autocomplete' => 'off', 'attrs' => ['autocapitalize' => 'none', 'spellcheck' => 'false']])
    . $password('delete')
    . '<div class="form__actions">' . component('button', ['label' => 'Delete account', 'variant' => 'danger', 'type' => 'submit']);
?>
<h1>Settings</h1>

<section class="panel" id="names">
    <h2>Name and username</h2>
    <?= $start('names') . $summary('names', ['full_name' => 'Full name', 'username' => 'Username'], 'names-') ?>

        <?= component('text-field', ['name' => 'full_name', 'id' => 'names-full_name', 'label' => 'Full name', 'value' => $values['full_name'], 'autocomplete' => 'name', 'error' => $error('names', 'full_name')]) ?>

        <?= component('text-field', ['name' => 'username', 'id' => 'names-username', 'label' => 'Username', 'value' => $values['username'], 'autocomplete' => 'username', 'error' => $error('names', 'username'), 'status' => '',
            'hint' => 'Your username is part of your portfolio address. Changing it breaks links you have already shared, and someone else can take the old one.',
            'attrs' => ['data-username-check' => url('username-check'), 'autocapitalize' => 'none', 'spellcheck' => 'false']]) ?>

        <?= component('button', ['label' => 'Save name', 'variant' => 'primary', 'type' => 'submit']) ?>

    </form>
</section>

<section class="panel" id="email">
    <h2>Email</h2>
    <?= $start('email') . $summary('email', ['email' => 'Email', 'current_password' => 'Current password'], 'email-') ?>

        <?= component('text-field', ['name' => 'email', 'id' => 'email-email', 'label' => 'Email', 'type' => 'email', 'value' => $values['email'], 'autocomplete' => 'email', 'error' => $error('email', 'email'), 'hint' => 'For logging in and resetting your password. Visitors do not see it.']) ?>

        <?= $password('email') ?>

        <?= component('button', ['label' => 'Save email', 'variant' => 'primary', 'type' => 'submit']) ?>

    </form>
</section>

<section class="panel" id="password">
    <div class="panel__head">
        <h2>Password</h2>
        <p class="muted">Changing it logs you out on every other device.</p>
    </div>
    <?= $start('password') . $summary('password', ['current_password' => 'Current password', 'password' => 'New password', 'password_again' => 'Confirm new password'], 'password-') ?>

        <?= $password('password') ?>

        <?= component('text-field', ['name' => 'password', 'id' => 'password-password', 'label' => 'New password', 'type' => 'password', 'autocomplete' => 'new-password', 'error' => $error('password', 'password'), 'hint' => 'At least ' . PASSWORD_MIN . ' characters. A few random words work well.']) ?>

        <?= component('text-field', ['name' => 'password_again', 'id' => 'password-password_again', 'label' => 'Confirm new password', 'type' => 'password', 'autocomplete' => 'new-password', 'error' => $error('password', 'password_again')]) ?>

        <?= component('button', ['label' => 'Change password', 'variant' => 'primary', 'type' => 'submit']) ?>

    </form>
</section>

<section class="panel" id="display">
    <h2>Display</h2>
    <?= $start('display') . $summary('display', ['scheme' => 'Light or dark'], 'display-') ?>

        <?= component('select', ['name' => 'scheme', 'id' => 'display-scheme', 'label' => 'Light or dark', 'value' => chosen_scheme(), 'error' => $error('display', 'scheme'),
            'options' => ['system' => 'Same as my device', 'light' => 'Light', 'dark' => 'Dark'], 'hint' => 'For the dashboard in this browser. It does not change your portfolio.']) ?>

        <?= component('button', ['label' => 'Save display', 'variant' => 'primary', 'type' => 'submit']) ?>

    </form>
</section>

<section class="panel" id="discovery">
    <div class="panel__head">
        <h2>Who can find your portfolio</h2>
        <p class="muted">Publishing makes your address work for anyone who has it. This switch is separate: it decides whether search engines may list your portfolio.<?= $isPublished ? '' : ' Your portfolio is private now, so the switch has no effect until you publish.' ?></p>
    </div>
    <?= $start('discovery') ?>

        <?= component('switch', ['name' => 'is_discoverable', 'id' => 'discovery-on', 'label' => 'Let search engines list my portfolio', 'checked' => $values['is_discoverable'],
            'hint' => 'When off, your pages ask search engines to leave them out. It is a request, not a lock. Search engines can take days or weeks to notice a change.']) ?>

        <?= component('button', ['label' => 'Save who can find it', 'variant' => 'primary', 'type' => 'submit']) ?>

    </form>
</section>

<section class="panel" id="search">
    <div class="panel__head">
        <h2>Search result</h2>
        <p class="muted">The title and text people see in search results and when someone shares your link. Leave them empty to use your name, professional title, and short intro.</p>
    </div>
    <?= $start('search') . $summary('search', ['seo_title' => 'Title', 'seo_description' => 'Description'], 'search-') ?>

        <?= component('text-field', ['name' => 'seo_title', 'id' => 'search-seo_title', 'label' => 'Title', 'value' => $values['seo_title'], 'optional' => true, 'hint' => 'Up to 70 characters.', 'error' => $error('search', 'seo_title')]) ?>

        <?= component('textarea', ['name' => 'seo_description', 'id' => 'search-seo_description', 'label' => 'Description', 'value' => $values['seo_description'], 'optional' => true, 'max' => 160, 'rows' => 3, 'error' => $error('search', 'seo_description')]) ?>

        <?= component('button', ['label' => 'Save search result', 'variant' => 'primary', 'type' => 'submit']) ?>

    </form>
</section>

<section class="panel" id="export">
    <div class="panel__head">
        <h2>Your data</h2>
        <p class="muted">Download everything you entered, the messages you received, and your recent activity as one JSON file. Photos and your resume are listed in it but not included. Keep the file private: it holds your hidden contact details and other people's messages.</p>
    </div>
    <?= post_form(dashboard_url('settings'), ['action' => 'export'], component('button', ['label' => 'Download my data', 'icon' => 'download-simple', 'type' => 'submit'])) ?>

</section>

<section class="panel" id="delete">
    <div class="panel__head">
        <h2>Delete account</h2>
<?php if (!$deleting): ?>
        <p class="muted">Removes your account and everything in it for good.</p>
<?php endif ?>
    </div>
<?php if ($deleting): ?>
    <?= $deleteForm . component('button', ['label' => 'Keep account', 'href' => dashboard_url('settings')]) ?></div></form>
<?php else: ?>
    <div><?= component('button', ['label' => 'Delete account', 'variant' => 'danger', 'href' => dashboard_url('settings', ['delete' => 1]) . '#delete',
        'attrs' => ['data-dialog-open' => 'delete-dialog', 'aria-haspopup' => 'dialog']]) ?></div>
    <?= component('dialog', ['id' => 'delete-dialog', 'title' => 'Delete your account?',
        'body_html' => $deleteForm . component('button', ['label' => 'Keep account', 'attrs' => ['data-dialog-close' => true]]) . '</div></form>']) ?>

<?php endif ?>
</section>
