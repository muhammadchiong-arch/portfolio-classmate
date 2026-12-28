<div class="skills">
<?php foreach ($skills as $group): ?>
    <div class="skills__group">
        <h3><?= e($group['name']) ?></h3>
        <ul class="cluster">
<?php foreach ($group['skills'] as $skill): ?>
            <li><?= component('tag', ['label' => $skill['name'], 'icon' => $skill['icon']]) ?></li>
<?php endforeach ?>
        </ul>
    </div>
<?php endforeach ?>
</div>
