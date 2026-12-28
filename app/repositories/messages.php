<?php
declare(strict_types=1);

/** Messages from visitors. They belong to the person who received them. */

const MESSAGE_STATUSES = ['unread', 'read', 'replied', 'archived'];

/** $userId is the owner of the portfolio the visitor was looking at. */
function add_message(int $userId, array $values): int
{
    run_query('INSERT INTO contact_messages (user_id, sender_name, sender_email, subject, body) VALUES (?, ?, ?, ?, ?)',
        [$userId, $values['name'], $values['email'], blank_to_null($values['subject']), $values['message']]);
    return (int) db()->lastInsertId();
}

function mark_message_emailed(int $userId, int $id): void
{
    run_query('UPDATE contact_messages SET emailed_at = UTC_TIMESTAMP() WHERE id = ? AND user_id = ?', [$id, $userId]);
}

/** Without a status: everything except the archive. */
function own_messages(int $userId, ?string $status, int $limit, int $offset): array
{
    [$where, $values] = message_filter($userId, $status);
    return run_query("SELECT * FROM contact_messages WHERE $where ORDER BY created_at DESC, id DESC LIMIT ? OFFSET ?", [...$values, $limit, $offset])->fetchAll();
}

function count_messages(int $userId, ?string $status = null): int
{
    [$where, $values] = message_filter($userId, $status);
    return (int) run_query("SELECT COUNT(*) FROM contact_messages WHERE $where", $values)->fetchColumn();
}

function message_filter(int $userId, ?string $status): array
{
    return $status === null ? ["user_id = ? AND status <> 'archived'", [$userId]] : ['user_id = ? AND status = ?', [$userId, $status]];
}

function find_message(int $userId, int $id): ?array
{
    return run_query('SELECT * FROM contact_messages WHERE id = ? AND user_id = ?', [$id, $userId])->fetch() ?: null;
}

function set_message_status(int $userId, int $id, string $status): void
{
    if (!in_array($status, MESSAGE_STATUSES, true)) {
        throw new LogicException("Unknown message status: $status");
    }
    run_query('UPDATE contact_messages SET status = ? WHERE id = ? AND user_id = ?', [$status, $id, $userId]);
}

function delete_message(int $userId, int $id): void
{
    run_query('DELETE FROM contact_messages WHERE id = ? AND user_id = ?', [$id, $userId]);
    // Without the sender's name, so that nothing of the message stays behind.
    add_activity($userId, 'message.deleted');
}
