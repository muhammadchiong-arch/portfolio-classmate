<?php
declare(strict_types=1);

/** Skills, experience, education and services. Table and column names come only from CONTENT_KINDS. */

/** The owner's records in order. Give a category to read only its skills. */
function own_items(string $kind, int $userId, ?int $categoryId = null): array
{
    $table = CONTENT_KINDS[$kind]['table'];
    return $categoryId === null
        ? run_query("SELECT * FROM $table WHERE user_id = ? ORDER BY sort_order, id", [$userId])->fetchAll()
        : run_query("SELECT * FROM $table WHERE user_id = ? AND category_id = ? ORDER BY sort_order, id", [$userId, $categoryId])->fetchAll();
}

function find_item(string $kind, int $userId, int $id): ?array
{
    return run_query('SELECT * FROM ' . CONTENT_KINDS[$kind]['table'] . ' WHERE id = ? AND user_id = ?', [$id, $userId])->fetch() ?: null;
}

/** Adds a record when $old is null, or changes it. $values: column => value. Returns the record's ID. */
function save_item(string $kind, int $userId, ?array $old, array $values): int
{
    $table = CONTENT_KINDS[$kind]['table'];
    $values = array_intersect_key($values, CONTENT_KINDS[$kind]['fields'] + ['is_visible' => true]);
    $categoryId = $values['category_id'] ?? null;
    if (!$old || ($categoryId !== null && $categoryId !== (int) $old['category_id'])) {
        // New here, or new in this category: it goes last.
        $values['sort_order'] = next_position($table, $userId, $categoryId);
    }

    db()->beginTransaction();
    try {
        $columns = array_keys($values);
        if ($old) {
            run_query("UPDATE $table SET " . implode(' = ?, ', $columns) . ' = ? WHERE id = ? AND user_id = ?', [...array_values($values), $old['id'], $userId]);
            $id = (int) $old['id'];
        } else {
            run_query("INSERT INTO $table (" . implode(', ', $columns) . ', user_id) VALUES (' . str_repeat('?, ', count($columns)) . '?)', [...array_values($values), $userId]);
            $id = (int) db()->lastInsertId();
        }
        add_activity($userId, $kind . ($old ? '.saved' : '.created'), $values[CONTENT_KINDS[$kind]['name']]);
        db()->commit();
        return $id;
    } catch (Throwable $error) {
        db()->rollBack();
        throw $error;
    }
}

function set_item_visible(string $kind, int $userId, int $id, bool $visible): void
{
    run_query('UPDATE ' . CONTENT_KINDS[$kind]['table'] . ' SET is_visible = ? WHERE id = ? AND user_id = ?', [(int) $visible, $id, $userId]);
}

/** Deleting a category also deletes its skills. The database does that part. */
function delete_item(string $kind, int $userId, array $item): void
{
    db()->beginTransaction();
    try {
        run_query('DELETE FROM ' . CONTENT_KINDS[$kind]['table'] . ' WHERE id = ? AND user_id = ?', [$item['id'], $userId]);
        add_activity($userId, "$kind.deleted", $item[CONTENT_KINDS[$kind]['name']]);
        db()->commit();
    } catch (Throwable $error) {
        db()->rollBack();
        throw $error;
    }
}
