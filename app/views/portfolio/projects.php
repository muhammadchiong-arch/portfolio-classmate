<?= work_list($work, $layout, $link, 3) ?>

<?php if ($projectCount > count($work) + ($lead ? 1 : 0)): ?>
<p class="part__more"><?= component('button', ['label' => "View all $projectCount projects", 'icon_after' => 'arrow-right', 'href' => $link('projects')]) ?></p>
<?php endif ?>
