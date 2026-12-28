<?php
['noun' => $noun, 'icon' => $kindIcon] = CONTENT_KINDS[$kind];
$add = component('button', ['label' => "Add $noun", 'icon' => 'plus', 'variant' => 'primary', 'href' => dashboard_url($page, ['id' => 'new'])]);
$empty = [
    'experience' => ['No experience yet', 'Jobs, internships, freelance work, volunteering, and school projects all count. Each one is labeled as what it was.'],
    'education' => ['No education yet', 'Add a school, course, or training. Only its name is required.'],
    'service' => ['No services yet', 'Add what people can ask you to do. If you do not offer services, leave this empty and visitors will not see the section.'],
][$kind];
?>
<div class="page-head" id="list">
    <h1><?= e($title) ?></h1>
    <?= $items ? $add : '' ?>

</div>
<?= $items ? item_rows($kind, $userId, $items) : component('empty-state', ['icon' => $kindIcon, 'title' => $empty[0], 'text' => $empty[1], 'action_html' => $add]) ?>
