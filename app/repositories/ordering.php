<?php
declare(strict_types=1);

/** Shared by every list that owners can reorder. */

/** The lists, and the column that groups them when there is one list per parent. Table names come only from here. */
const ORDERED_LISTS = [
    'projects' => null, 'social_links' => null, 'project_images' => 'project_id', 'skill_categories' => null, 'skills' => 'category_id',
    'experiences' => null, 'education' => null, 'services' => null,
];

function order_scope(string $table, int $userId, ?int $parentId): array
{
    if (!array_key_exists($table, ORDERED_LISTS) || (ORDERED_LISTS[$table] === null) !== ($parentId === null)) {
        throw new LogicException("Not a reorderable list: $table");
    }
    return $parentId === null
        ? ['user_id = ?', [$userId]]
        : ['user_id = ? AND ' . ORDERED_LISTS[$table] . ' = ?', [$userId, $parentId]];
}

/** The owner's record IDs, in order. */
function ordered_ids(string $table, int $userId, ?int $parentId = null): array
{
    [$where, $values] = order_scope($table, $userId, $parentId);
    return array_map('intval', run_query("SELECT id FROM $table WHERE $where ORDER BY sort_order, id", $values)->fetchAll(PDO::FETCH_COLUMN));
}

function next_position(string $table, int $userId, ?int $parentId = null): int
{
    [$where, $values] = order_scope($table, $userId, $parentId);
    return 1 + (int) run_query("SELECT MAX(sort_order) FROM $table WHERE $where", $values)->fetchColumn();
}

function save_order(string $table, int $userId, array $ids, ?int $parentId = null): void
{
    [$where, $values] = order_scope($table, $userId, $parentId);
    db()->beginTransaction();
    try {
        foreach (array_values($ids) as $position => $id) {
            // updated_at stays as it was: moving something is not editing it.
            run_query("UPDATE $table SET sort_order = ?, updated_at = updated_at WHERE id = ? AND $where", [$position + 1, $id, ...$values]);
        }
        db()->commit();
    } catch (Throwable $error) {
        db()->rollBack();
        throw $error;
    }
}
