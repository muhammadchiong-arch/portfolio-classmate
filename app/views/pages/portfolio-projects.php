<div class="page-title">
    <h1>Projects</h1>
    <p class="muted"><?= $projectCount ?> <?= $projectCount === 1 ? 'project' : 'projects' ?> by <a href="<?= e($link('portfolio')) ?>"><?= e($owner['full_name']) ?></a></p>
</div>
<?= work_list($projects, $layout, $link, 2, 2) ?>

<div class="part__more"><?= component('pagination', ['page' => $page, 'pages' => $pages, 'label' => 'Project pages', 'url' => static fn (int $n): string => $link('projects', [], $n > 1 ? ['page' => $n] : [])]) ?></div>
