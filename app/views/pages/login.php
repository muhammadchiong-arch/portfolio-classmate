<div class="auth stack">
    <h1>Log in</h1>
    <p class="muted">New here? <a href="<?= e(url('register')) ?>">Create an account</a></p>
    <?php if ($expired && !$problem): ?><?= component('alert', ['title' => 'You were logged out', 'text' => 'This happens after 30 minutes without activity. Log in to continue.']) ?><?php endif ?>

    <?= error_summary(['login' => $problem], []) ?>

    <form class="form" method="post" action="<?= e(url('login')) ?>" data-form>
        <?= csrf_field() ?>

        <input type="hidden" name="next" value="<?= e($next) ?>">
        <?= component('text-field', ['name' => 'login', 'label' => 'Email or username', 'value' => $login, 'autocomplete' => 'username', 'attrs' => ['autocapitalize' => 'none', 'spellcheck' => 'false']]) ?>

        <?= component('text-field', ['name' => 'password', 'label' => 'Password', 'type' => 'password', 'autocomplete' => 'current-password']) ?>

        <?= component('switch', ['style' => 'checkbox', 'name' => 'remember', 'label' => 'Remember me', 'checked' => $remember, 'hint' => 'Stay logged in for 30 days. Leave this off on a shared computer.']) ?>

        <?= component('button', ['label' => 'Log in', 'variant' => 'primary', 'type' => 'submit']) ?>

    </form>
    <p><a href="<?= e(url('forgot-password')) ?>">Forgot your password?</a></p>
</div>
