<?php $labels = ['full_name' => 'Full name', 'username' => 'Username', 'email' => 'Email', 'password' => 'Password', 'password_again' => 'Confirm password', 'terms' => 'Terms and Privacy']; ?>
<div class="auth stack">
    <h1>Create an account</h1>
    <p class="muted">Already have one? <a href="<?= e(url('login')) ?>">Log in</a></p>
    <?= error_summary($errors, $labels) ?>

    <form class="form" method="post" action="<?= e(url('register')) ?>" data-form>
        <?= csrf_field() ?>

        <?= component('text-field', ['name' => 'full_name', 'label' => $labels['full_name'], 'value' => $values['full_name'], 'error' => $errors['full_name'] ?? null, 'autocomplete' => 'name']) ?>

        <?= component('text-field', ['name' => 'username', 'label' => $labels['username'], 'value' => $values['username'], 'error' => $errors['username'] ?? null, 'autocomplete' => 'username', 'status' => '',
            'hint' => 'This becomes your portfolio address. Use lowercase letters, numbers, and hyphens.',
            'attrs' => ['data-username-check' => url('username-check'), 'autocapitalize' => 'none', 'spellcheck' => 'false']]) ?>

        <?= component('text-field', ['name' => 'email', 'label' => $labels['email'], 'type' => 'email', 'value' => $values['email'], 'error' => $errors['email'] ?? null, 'autocomplete' => 'email', 'hint' => 'For logging in and resetting your password. Visitors do not see it.']) ?>

        <?= component('text-field', ['name' => 'password', 'label' => $labels['password'], 'type' => 'password', 'error' => $errors['password'] ?? null, 'autocomplete' => 'new-password', 'hint' => 'At least ' . PASSWORD_MIN . ' characters. A few random words work well.']) ?>

        <?= component('text-field', ['name' => 'password_again', 'label' => $labels['password_again'], 'type' => 'password', 'error' => $errors['password_again'] ?? null, 'autocomplete' => 'new-password']) ?>

        <?= component('switch', ['style' => 'checkbox', 'name' => 'terms', 'label' => '', 'checked' => $values['terms'], 'error' => $errors['terms'] ?? null, 'attrs' => ['required' => true],
            'label_html' => 'I agree to the <a href="' . e(url('terms')) . '" target="_blank" rel="noopener">Terms</a> and <a href="' . e(url('privacy')) . '" target="_blank" rel="noopener">Privacy</a> pages (open in a new tab)']) ?>

        <?= component('button', ['label' => 'Create account', 'variant' => 'primary', 'type' => 'submit']) ?>

    </form>
</div>
