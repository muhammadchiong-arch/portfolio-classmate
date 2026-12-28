<ul class="services">
<?php foreach ($services as $row): ?>
    <li class="services__item">
        <?= $row['icon'] === null ? '' : icon($row['icon']) ?>

        <div class="stack">
            <h3><?= e($row['title']) ?></h3>
            <?= text_html($row['description']) ?>

        </div>
    </li>
<?php endforeach ?>
</ul>
