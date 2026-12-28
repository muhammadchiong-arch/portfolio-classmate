<div class="stack">
    <h1>Hello, <?= e($user['full_name']) ?></h1>
    <p>Your account is ready. You can change your name, username, email, and password in Settings.</p>
    <?= component('button', ['label' => 'Open settings', 'icon' => 'gear', 'href' => dashboard_url('settings')]) ?>

</div>
