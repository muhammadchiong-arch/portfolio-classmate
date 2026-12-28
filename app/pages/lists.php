<?php
declare(strict_types=1);

/**
 * Reordering for every list. Undo sends the previous order back.
 * $parentId and $extra are for lists inside something, such as the skills of one category.
 */

function move_and_redirect(string $table, int $userId, int $id, string $direction, string $orderAction, string $page, string $anchor, ?int $parentId = null, array $extra = []): never
{
    $before = ordered_ids($table, $userId, $parentId);
    $after = move_id($before, $id, $direction);
    if ($after !== $before) {
        save_order($table, $userId, $after, $parentId);
        flash($direction === 'up' ? 'Moved up' : 'Moved down', 'success', undo_order($page, $orderAction, $before, $extra));
    }
    redirect("$page#$anchor");
}

function reorder_and_redirect(string $table, int $userId, string $orderAction, string $page, string $anchor, ?int $parentId = null, array $extra = []): never
{
    $before = ordered_ids($table, $userId, $parentId);
    $after = read_order(input('order'), $table, $userId, $parentId);
    if ($after === null) {
        flash('The list changed in another tab. Try again.', 'error');
    } elseif ($after !== $before) {
        save_order($table, $userId, $after, $parentId);
        flash('Order saved', 'success', undo_order($page, $orderAction, $before, $extra));
    }
    redirect("$page#$anchor");
}

function undo_order(string $page, string $orderAction, array $before, array $extra): array
{
    return ['url' => $page, 'fields' => ['action' => $orderAction, 'order' => implode(',', $before)] + $extra];
}
