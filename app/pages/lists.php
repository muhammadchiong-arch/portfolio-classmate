<?php
declare(strict_types=1);

/** Reordering for every list. Undo sends the previous order back. */

function move_and_redirect(string $table, int $userId, int $id, string $direction, string $orderAction, string $page, string $anchor): never
{
    $before = ordered_ids($table, $userId);
    $after = move_id($before, $id, $direction);
    if ($after !== $before) {
        save_order($table, $userId, $after);
        flash($direction === 'up' ? 'Moved up' : 'Moved down', 'success', undo_order($page, $orderAction, $before));
    }
    redirect("$page#$anchor");
}

function reorder_and_redirect(string $table, int $userId, string $orderAction, string $page, string $anchor): never
{
    $before = ordered_ids($table, $userId);
    $after = read_order(input('order'), $table, $userId);
    if ($after === null) {
        flash('The list changed in another tab. Try again.', 'error');
    } elseif ($after !== $before) {
        save_order($table, $userId, $after);
        flash('Order saved', 'success', undo_order($page, $orderAction, $before));
    }
    redirect("$page#$anchor");
}

function undo_order(string $page, string $orderAction, array $before): array
{
    return ['url' => $page, 'fields' => ['action' => $orderAction, 'order' => implode(',', $before)]];
}
