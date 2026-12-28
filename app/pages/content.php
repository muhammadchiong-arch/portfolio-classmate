<?php
declare(strict_types=1);

/** Skills, experience, education and services. One page each, all working the same way. */

function page_content(string $page): void
{
    $user = require_login();
    $userId = (int) $user['id'];
    $here = dashboard_url($page);
    $kind = $_SERVER['REQUEST_METHOD'] === 'POST' ? input('kind') : ($_GET['kind'] ?? '');
    if ($kind === '') {
        $kind = CONTENT_PAGES[$page][0];
    } elseif (!in_array($kind, CONTENT_PAGES[$page], true)) {
        not_found();
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        if (input('action') !== 'save') {
            change_item($kind, $userId, input('action'), $here);
        }
        $item = input('id') === '' ? null : own_item($kind, $userId, input('id'));
        [$values, $errors] = read_item($kind, $userId);
        if (!$item && !$errors && count(ordered_ids(CONTENT_KINDS[$kind]['table'], $userId, $values['category_id'] ?? null)) >= CONTENT_LIMIT) {
            $errors = ['limit' => 'This list has ' . CONTENT_LIMIT . ' entries, which is the limit. Delete one first.'];
        }
        if (!$errors) {
            $id = save_item($kind, $userId, $item, item_columns($kind, $values));
            flash(ucfirst(CONTENT_KINDS[$kind]['noun']) . ($item ? ' saved' : ' added'));
            redirect($kind === 'skill' && input('then') === 'another'
                ? dashboard_url($page, ['kind' => $kind, 'id' => 'new', 'category' => $values['category_id']]) : "$here#$kind-$id");
        }
        show_item_form($kind, $userId, $item, $values, $errors);
    }
    if (isset($_GET['delete'])) {
        $item = own_item($kind, $userId, $_GET['delete']);
        show_delete_page(...[...delete_question($kind, $userId, $item), 'url' => $here, 'back' => "$here#$kind-{$item['id']}", 'section' => $page]);
    }
    if (isset($_GET['id'])) {
        $item = $_GET['id'] === 'new' ? null : own_item($kind, $userId, $_GET['id']);
        $values = $item ? form_values($kind, $item) : ['is_visible' => 1];
        if ($kind === 'skill' && !$item) {
            if (!ordered_ids('skill_categories', $userId)) {
                redirect($here);
            }
            $values['category_id'] = isset($_GET['category']) ? (int) own_item('category', $userId, $_GET['category'])['id'] : null;
        }
        show_item_form($kind, $userId, $item, $values, []);
    }

    $data = ['title' => ucfirst($page), 'page' => $page, 'userId' => $userId, 'scripts' => ['reorder']];
    if ($page === 'skills') {
        $skills = [];
        foreach (own_items('skill', $userId) as $skill) {
            $skills[$skill['category_id']][] = $skill;
        }
        show_page('dashboard/skills', $data + ['categories' => own_items('category', $userId), 'skills' => $skills], 200, 'dashboard');
        return;
    }
    show_page('dashboard/content', $data + ['kind' => $kind, 'items' => own_items($kind, $userId)], 200, 'dashboard');
}

/** One of this owner's records, or 404. */
function own_item(string $kind, int $userId, mixed $id): array
{
    return find_item($kind, $userId, record_id($id)) ?? not_found();
}

function show_item_form(string $kind, int $userId, ?array $item, array $values, array $errors): never
{
    show_page('dashboard/content-form', [
        'title' => ($item ? 'Edit ' : 'Add ') . CONTENT_KINDS[$kind]['noun'], 'section' => CONTENT_KINDS[$kind]['page'], 'kind' => $kind, 'item' => $item, 'values' => $values, 'errors' => $errors,
        'categories' => $kind === 'skill' ? array_column(own_items('category', $userId), 'name', 'id') : [], 'scripts' => ['form'],
    ], $errors ? 422 : 200, 'dashboard');
    exit;
}

function change_item(string $kind, int $userId, string $action, string $here): never
{
    $table = CONTENT_KINDS[$kind]['table'];
    $noun = CONTENT_KINDS[$kind]['noun'];
    $fields = ['kind' => $kind];
    if ($action === 'order') {
        // Skills are ordered inside their category.
        $categoryId = $kind === 'skill' ? (int) own_item('category', $userId, input('category'))['id'] : null;
        reorder_and_redirect($table, $userId, 'order', $here, $categoryId ? "category-$categoryId" : 'list', $categoryId, $fields + ($categoryId ? ['category' => $categoryId] : []));
    }
    $item = own_item($kind, $userId, input('id'));
    $id = (int) $item['id'];
    switch ($action) {
        case 'up':
        case 'down':
            $categoryId = $kind === 'skill' ? (int) $item['category_id'] : null;
            move_and_redirect($table, $userId, $id, $action, 'order', $here, "$kind-$id", $categoryId, $fields + ($categoryId ? ['category' => $categoryId] : []));
        case 'show':
        case 'hide':
            $visible = $action === 'show';
            set_item_visible($kind, $userId, $id, $visible);
            flash(ucfirst($noun) . ($visible ? ' is shown' : ' is hidden'), 'success', ['url' => $here, 'fields' => ['action' => $visible ? 'hide' : 'show', 'id' => $id] + $fields]);
            redirect("$here#$kind-$id");
        case 'delete':
            delete_item($kind, $userId, $item);
            flash(ucfirst($noun) . ' deleted');
            redirect("$here#list");
    }
    not_found();
}

/** Reads the form. Returns [values as typed, errors]. */
function read_item(string $kind, int $userId): array
{
    $values = ['is_visible' => (int) input_checked('is_visible')];
    $errors = [];
    foreach (CONTENT_KINDS[$kind]['fields'] as $name => $field) {
        if ($field['type'] === 'month') {
            $values["{$name}_month"] = input_line("{$name}_month");
            $values["{$name}_year"] = input_line("{$name}_year");
            continue;
        }
        $values[$name] = match ($field['type']) {
            'text' => input_text($name),
            'switch' => (int) input_checked($name),
            'category' => (int) own_item('category', $userId, input($name))['id'],
            default => input_line($name),
        };
        $errors[$name] = match ($field['type']) {
            'line', 'text' => isset($field['required']) ? check_required($values[$name], $field['max'], $field['required']) : check_length($values[$name], $field['max']),
            'choice' => $values[$name] !== '' && isset($field['options'][$values[$name]]) ? null : $field['required'],
            'icon' => $values[$name] === '' || isset(ICON_CHOICES[$values[$name]]) ? null : 'Choose one of the icons shown.',
            'year' => check_year($values[$name]),
            default => null,
        };
    }
    if ($kind === 'experience') {
        if ($values['is_current']) {
            $values['end_date_month'] = $values['end_date_year'] = '';
        }
        $errors += check_month('start_date', $values) + check_month('end_date', $values);
        [$start, $end] = [month_column('start_date', $values), month_column('end_date', $values)];
        if (!array_filter($errors) && $start && $end && $end < $start) {
            $errors['end_date_year'] = 'The end is before the start. Check both dates.';
        }
    }
    if ($kind === 'education' && !array_filter($errors) && $values['start_year'] !== '' && $values['graduation_year'] !== '' && $values['graduation_year'] < $values['start_year']) {
        $errors['graduation_year'] = 'This is before the start year. Check both years.';
    }
    return [$values, array_filter($errors)];
}

function check_year(string $year): ?string
{
    $last = (int) date('Y') + 10;
    return $year === '' || (preg_match('/\A\d{4}\z/', $year) && $year >= 1900 && $year <= $last) ? null : "Enter a year between 1900 and $last, such as 2024.";
}

/** A month needs its year, and a year needs its month. Both may be empty. */
function check_month(string $name, array $values): array
{
    [$month, $year] = [$values["{$name}_month"], $values["{$name}_year"]];
    return match (true) {
        $month !== '' && !isset(MONTHS[(int) $month - 1]) => ["{$name}_month" => 'Choose a month from the list.'],
        $year === '' && $month !== '' => ["{$name}_year" => 'Enter the year too, or leave both empty.'],
        $year !== '' && check_year($year) !== null => ["{$name}_year" => check_year($year)],
        $year !== '' && $month === '' => ["{$name}_month" => 'Choose the month too, or leave both empty.'],
        default => [],
    };
}

function month_column(string $name, array $values): ?string
{
    return $values["{$name}_year"] === '' ? null : sprintf('%04d-%02d-01', $values["{$name}_year"], $values["{$name}_month"]);
}

/** Checked form values, as the database wants them. */
function item_columns(string $kind, array $values): array
{
    $columns = ['is_visible' => $values['is_visible']];
    foreach (CONTENT_KINDS[$kind]['fields'] as $name => $field) {
        $columns[$name] = $field['type'] === 'month' ? month_column($name, $values) : ($values[$name] === '' ? null : $values[$name]);
    }
    return $columns;
}

/** A stored record, as the form wants it. */
function form_values(string $kind, array $item): array
{
    foreach (CONTENT_KINDS[$kind]['fields'] as $name => $field) {
        if ($field['type'] === 'month') {
            $item["{$name}_month"] = $item[$name] ? (string) (int) substr($item[$name], 5, 2) : '';
            $item["{$name}_year"] = $item[$name] ? substr($item[$name], 0, 4) : '';
        }
    }
    return $item;
}

/** The words and fields of the question before deleting. */
function delete_question(string $kind, int $userId, array $item, ?int $skillCount = null): array
{
    ['noun' => $noun, 'name' => $name] = CONTENT_KINDS[$kind];
    $skillCount ??= $kind === 'category' ? count(ordered_ids('skills', $userId, (int) $item['id'])) : 0;
    return [
        'title' => "Delete {$item[$name]}?",
        'text' => $skillCount ? "This deletes the category and its $skillCount " . ($skillCount === 1 ? 'skill' : 'skills') . ' for good.' : "This deletes the $noun for good.",
        'fields' => ['action' => 'delete', 'kind' => $kind, 'id' => $item['id']],
        'button' => "Delete $noun",
    ];
}

/** The small grey line under a name in the list. */
function item_summary(string $kind, array $item): string
{
    return implode(', ', array_filter(match ($kind) {
        'experience' => [EXPERIENCE_TYPES[$item['type']] ?? null, $item['organization'], period_text(month_text($item['start_date']), month_text($item['end_date']), (bool) $item['is_current'])],
        'education' => [$item['program'], $item['field'], period_text($item['start_year'], $item['graduation_year'])],
        'service' => [mb_strimwidth(str_replace("\n", ' ', (string) $item['description']), 0, 90, '...')],
        default => [],
    }));
}

/** The Move, Show, Hide and Delete controls of one record. */
function item_controls(string $kind, int $userId, array $item, int $position, int $count, ?int $skillCount = null): string
{
    ['noun' => $noun, 'name' => $nameColumn, 'page' => $page] = CONTENT_KINDS[$kind];
    [$id, $name, $visible, $here] = [(int) $item['id'], $item[$nameColumn], (bool) $item['is_visible'], dashboard_url($page)];
    $button = static fn (string $label, string $iconName, string $action, bool $off): string => component('button',
        ['label' => $label, 'icon' => $iconName, 'icon_only' => true, 'variant' => 'quiet', 'type' => 'submit', 'disabled' => $off, 'attrs' => ['name' => 'action', 'value' => $action]]);
    $address = static fn (string $what): string => dashboard_url($page, ['kind' => $kind, $what => $id]);
    $question = delete_question($kind, $userId, $item, $skillCount);
    return post_form($here, ['kind' => $kind, 'id' => $id],
        $button("Move $name up", 'arrow-up', 'up', $position === 0) . $button("Move $name down", 'arrow-down', 'down', $position === $count - 1)
        . component('menu', ['id' => "$kind-menu-$id", 'label' => "More for $name", 'icon' => 'dots-three-vertical', 'icon_only' => true, 'variant' => 'quiet', 'align' => 'end', 'items' => [
            ['label' => "Edit $noun", 'icon' => 'pencil-simple', 'href' => $address('id')],
            ['label' => ($visible ? 'Hide ' : 'Show ') . $noun, 'icon' => $visible ? 'eye-slash' : 'eye', 'type' => 'submit', 'attrs' => ['name' => 'action', 'value' => $visible ? 'hide' : 'show']],
            ['label' => "Delete $noun", 'icon' => 'trash', 'danger' => true, 'href' => $address('delete'), 'attrs' => ['data-dialog-open' => "delete-$kind-$id"]],
        ]]), ['class' => 'row-form'])
        . delete_dialog("delete-$kind-$id", $question['title'], $question['text'], $here, $question['fields'], $question['button']);
}

function hidden_tag(array $item): string
{
    return $item['is_visible'] ? '' : component('tag', ['label' => 'Hidden', 'icon' => 'eye-slash']);
}

/** A list of records with everything needed to change them. */
function item_rows(string $kind, int $userId, array $items, ?int $categoryId = null): string
{
    return render('pages/dashboard/content-rows', compact('kind', 'userId', 'items', 'categoryId'));
}
