<div class="auth stack">
    <h1>Choose a new password</h1>
<?php if (!$valid): ?>
    <?= component('alert', ['tone' => 'error', 'title' => 'This link no longer works', 'text' => 'Reset links work once and stop after 30 minutes. Ask for a new one.',
        'actions_html' => component('button', ['label' => 'Get a new link', 'href' => url('forgot-password')])]) ?>

<?php else: ?>
    <p class="muted">You will be logged out on every device.</p>
    <?= error_summary($errors, ['password' => 'New password', 'password_again' => 'Confirm new password']) ?>

    <form class="form" method="post" action="<?= e(url('reset-password')) ?>" data-form>
        <?= csrf_field() ?>

        <input type="hidden" name="token" value="<?= e($token) ?>">
        <?= component('text-field', ['name' => 'password', 'label' => 'New password', 'type' => 'password', 'error' => $errors['password'] ?? null, 'autocomplete' => 'new-password', 'hint' => 'At least ' . PASSWORD_MIN . ' characters. A few random words work well.']) ?>

        <?= component('text-field', ['name' => 'password_again', 'label' => 'Confirm new password', 'type' => 'password', 'error' => $errors['password_again'] ?? null, 'autocomplete' => 'new-password']) ?>

        <?= component('button', ['label' => 'Change password', 'variant' => 'primary', 'type' => 'submit']) ?>

    </form>
<?php endif ?>
</div>
