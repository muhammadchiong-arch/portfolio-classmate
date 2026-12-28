<?php
/** Add or edit one record. The fields come from CONTENT_KINDS. */
['noun' => $noun, 'page' => $page, 'fields' => $fields] = CONTENT_KINDS[$kind];
$back = dashboard_url($page) . ($item ? "#$kind-{$item['id']}" : '');
$months = ['' => 'Month'] + array_combine(range(1, 12), MONTHS);
$labels = [];
$html = '';
foreach ($fields as $name => $field) {
    $shared = ['name' => $name, 'label' => $field['label'], 'value' => $values[$name] ?? '', 'error' => $errors[$name] ?? null, 'hint' => $field['hint'] ?? null, 'optional' => !isset($field['required'])];
    $labels[$name] = $field['label'];
    switch ($field['type']) {
        case 'line':
            $ideas = $field['suggest'] ?? [];
            $html .= component('text-field', $shared + ['attrs' => $ideas ? ['list' => "$name-ideas"] : [], 'autocomplete' => $ideas ? 'off' : null]);
            if ($ideas) {
                $html .= "<datalist id=\"$name-ideas\">" . implode('', array_map(static fn (string $idea): string => '<option value="' . e($idea) . '"></option>', $ideas)) . '</datalist>';
            }
            break;
        case 'text':
            $html .= component('textarea', $shared + ['max' => $field['max'], 'rows' => $field['rows'] ?? 5]);
            break;
        case 'choice':
            $html .= component('select', $shared + ['options' => $field['options']]);
            break;
        case 'category':
            $html .= component('select', ['optional' => false, 'options' => $categories] + $shared);
            break;
        case 'year':
            $html .= component('text-field', $shared + ['attrs' => ['inputmode' => 'numeric', 'maxlength' => 4]]);
            break;
        case 'icon':
            $html .= component('icon-picker', $shared + ['options' => ICON_CHOICES]);
            break;
        case 'switch':
            $html .= component('switch', ['name' => $name, 'label' => $field['label'], 'checked' => !empty($values[$name])]);
            break;
        case 'month':
            $labels["{$name}_month"] = "{$field['label']} month";
            $labels["{$name}_year"] = "{$field['label']} year";
            $html .= '<div class="month-fields" data-field="' . e($name) . '">'
                . component('select', ['name' => "{$name}_month", 'label' => $labels["{$name}_month"], 'value' => $values["{$name}_month"] ?? '', 'options' => $months, 'optional' => true, 'error' => $errors["{$name}_month"] ?? null])
                . component('text-field', ['name' => "{$name}_year", 'label' => $labels["{$name}_year"], 'value' => $values["{$name}_year"] ?? '', 'optional' => true, 'error' => $errors["{$name}_year"] ?? null, 'attrs' => ['inputmode' => 'numeric', 'maxlength' => 4]])
                . '</div>';
    }
}
?>
<a class="back-link" href="<?= e($back) ?>"><?= icon('arrow-left') ?> <?= e(ucfirst($page)) ?></a>
<h1><?= e($title) ?></h1>
<form class="form form--page" method="post" action="<?= e(dashboard_url($page)) ?>" data-form data-warn-unsaved<?= $errors ? ' data-dirty' : '' ?>>
    <?= csrf_field() ?>

    <input type="hidden" name="action" value="save">
    <input type="hidden" name="kind" value="<?= e($kind) ?>">
    <input type="hidden" name="id" value="<?= e($item['id'] ?? '') ?>">
    <?= error_summary($errors, $labels) ?>

    <?= $html ?>

    <?= component('switch', ['name' => 'is_visible', 'label' => 'Show on my portfolio', 'checked' => !empty($values['is_visible']), 'hint' => 'Turn this off to keep it here without showing it to visitors.']) ?>

    <div class="form__actions">
        <?= component('button', ['label' => "Save $noun", 'variant' => 'primary', 'type' => 'submit']) ?>

<?php if ($kind === 'skill' && !$item): ?>
        <?= component('button', ['label' => 'Save and add another', 'type' => 'submit', 'attrs' => ['name' => 'then', 'value' => 'another']]) ?>

<?php endif ?>
        <?= component('button', ['label' => 'Cancel', 'variant' => 'quiet', 'href' => $back]) ?>

    </div>
</form>
