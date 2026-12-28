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
