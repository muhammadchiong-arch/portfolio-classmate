<?php
/** The portfolio page. Each section is a file in app/views/portfolio. */
$all = get_defined_vars();
echo render('portfolio/hero', $all);
foreach ($sections as $name):
    // With one project, Modern Blue has already shown it at the top.
    if ($name === 'projects' && !$work) {
        continue;
    }
?>
<section class="part part--<?= $name ?>" id="<?= $name ?>" aria-labelledby="<?= $name ?>-title"<?= $name === 'contact' ? '' : ' data-reveal' ?>>
    <h2 id="<?= $name ?>-title"><?= $name === 'projects' && $lead ? 'More projects' : PORTFOLIO_SECTIONS[$name] ?></h2>
    <div class="part__body">
<?= render("portfolio/$name", $all) ?>
    </div>
</section>
<?php endforeach ?>
