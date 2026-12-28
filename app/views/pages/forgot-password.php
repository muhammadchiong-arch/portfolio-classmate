<div class="auth stack">
    <h1>Reset your password</h1>
<?php if ($sent): ?>
    <?= component('alert', ['tone' => 'success', 'title' => 'Check your email', 'text' => 'If an account uses that address, a reset link is on its way. It works once, for 30 minutes. Look in your spam folder too.']) ?>

<?php if (config('MAIL_MODE') === 'file'): ?>
    <p class="small muted">Local mode: the email is saved as a file in <code>storage/mail</code>.</p>
<?php endif ?>
    <p><a href="<?= e(url('forgot-password')) ?>">Use a different address</a></p>
<?php else: ?>
    <p class="muted">Enter the email of your account. We will send a link to choose a new password.</p>
    <?= error_summary(['email' => $error], ['email' => 'Email']) ?>

    <form class="form" method="post" action="<?= e(url('forgot-password')) ?>" data-form>
        <?= csrf_field() ?>

        <?= component('text-field', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'value' => $email, 'error' => $error, 'autocomplete' => 'email']) ?>

        <?= component('button', ['label' => 'Send reset link', 'variant' => 'primary', 'type' => 'submit']) ?>

    </form>
<?php endif ?>
    <p><a href="<?= e(url('login')) ?>">Back to log in</a></p>
</div>
