<div class="stack">
    <h1>Hello, <?= e($user['full_name']) ?></h1>
    <p>Tell visitors who you are, then add the work you want to show. Nothing is public yet.</p>
    <div class="cluster">
        <?= component('button', ['label' => 'Add project', 'icon' => 'plus', 'variant' => 'primary', 'href' => dashboard_url('project-edit')]) ?>

        <?= component('button', ['label' => 'Edit profile', 'icon' => 'user', 'href' => dashboard_url('profile')]) ?>

    </div>
</div>
