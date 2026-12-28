<?php /** Asks before deleting for good. Used when the dialog cannot open, for example without JavaScript. */ ?>
<div class="stack">
    <h1><?= e($title) ?></h1>
    <p><?= e($text) ?></p>
    <?= post_form($url, $fields, '<div class="form__actions">' . component('button', ['label' => $button, 'variant' => 'danger', 'type' => 'submit'])
        . component('button', ['label' => 'Cancel', 'href' => $back]) . '</div>') ?>

</div>
