<?php
declare(strict_types=1);

/**
 * A summary above a form that has mistakes. Each line links to its field.
 * $errors: field name => message. $labels: field name => label.
 */
function error_summary(array $errors, array $labels, string $prefix = ''): string
{
    $errors = array_filter($errors);
    if (!$errors) {
        return '';
    }
    $items = '';
    foreach ($errors as $name => $message) {
        $items .= isset($labels[$name])
            ? '<li><a href="#' . e($prefix . $name) . '">' . e($labels[$name]) . '</a>: ' . e($message) . '</li>'
            : '<li>' . e($message) . '</li>';
    }
    return '<div data-error-summary tabindex="-1">' . component('alert', [
        'tone' => 'error',
        'title' => count($errors) === 1 ? 'One thing needs your attention' : count($errors) . ' things need your attention',
        'body_html' => "<ul>$items</ul>",
    ]) . '</div>';
}

/** Gives waiting messages their Undo buttons. An undo is a normal form that does the opposite. */
function toast_messages(array $flashes): array
{
    return array_map(static fn (array $flash): array => $flash + ['undo_html' => empty($flash['undo']) ? '' : post_form(
        $flash['undo']['url'], $flash['undo']['fields'],
        component('button', ['label' => 'Undo', 'variant' => 'quiet', 'type' => 'submit', 'attrs' => ['data-undo' => true]])
    )], $flashes);
}

/** A small form that sends fixed values with one button. */
function post_form(string $url, array $fields, string $inner_html, array $attributes = []): string
{
    $html = '<form' . attrs(['method' => 'post', 'action' => $url] + $attributes) . '>' . csrf_field();
    foreach ($fields as $name => $value) {
        $html .= '<input' . attrs(['type' => 'hidden', 'name' => $name, 'value' => (string) $value]) . '>';
    }
    return $html . $inner_html . '</form>';
}

/**
 * A dialog that asks before deleting for good. Open it with a link to $page that
 * has data-dialog-open: without JavaScript the link shows the same question as a page.
 */
function delete_dialog(string $id, string $title, string $text, string $url, array $fields, string $button): string
{
    return component('dialog', [
        'id' => $id,
        'title' => $title,
        'body_html' => '<p>' . e($text) . '</p>' . post_form($url, $fields, '<div class="form__actions">'
            . component('button', ['label' => $button, 'variant' => 'danger', 'type' => 'submit'])
            . component('button', ['label' => 'Cancel', 'attrs' => ['data-dialog-close' => true]]) . '</div>'),
    ]);
}

/** The same question as a full page. */
function show_delete_page(string $title, string $text, string $url, array $fields, string $button, string $back, string $section): never
{
    show_page('dashboard/confirm', compact('title', 'text', 'url', 'fields', 'button', 'back', 'section'), 200, 'dashboard');
    exit;
}

/** "system", "light" or "dark": the owner's choice for the platform's own pages. */
function chosen_scheme(): string
{
    $choice = $_COOKIE['pp_scheme'] ?? '';
    return in_array($choice, ['light', 'dark'], true) ? $choice : 'system';
}

function platform_theme(): string
{
    return ['system' => 'system', 'light' => 'light-corporate', 'dark' => 'dark-minimalist'][chosen_scheme()];
}
