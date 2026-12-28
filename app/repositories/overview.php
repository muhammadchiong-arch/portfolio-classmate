<?php
declare(strict_types=1);

/** Numbers for the owner's overview page. */
function own_counts(int $userId): array
{
    return array_map('intval', run_query("SELECT
        (SELECT COUNT(*) FROM projects WHERE user_id = ?) AS projects,
        (SELECT COUNT(*) FROM projects WHERE user_id = ? AND is_published = 1) AS published,
        (SELECT COUNT(*) FROM skills WHERE user_id = ?) AS skills,
        (SELECT COUNT(*) FROM experiences WHERE user_id = ?) AS experience,
        (SELECT COUNT(*) FROM contact_messages WHERE user_id = ? AND status = 'unread') AS unread", array_fill(0, 5, $userId))->fetch());
}

/** The newest actions. Doing the same thing several times shows once, with the latest time. */
function recent_activity(int $userId, int $max): array
{
    $rows = run_query('SELECT action, subject, created_at FROM activity_logs WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 60', [$userId])->fetchAll();
    $seen = [];
    foreach ($rows as $row) {
        $seen["{$row['action']}\n{$row['subject']}"] ??= $row;
    }
    return array_slice(array_values($seen), 0, $max);
}

function set_portfolio_published(int $userId, bool $on): void
{
    db()->beginTransaction();
    try {
        // published_at keeps the first date, so hiding a portfolio for a day does not make it look new.
        run_query('UPDATE portfolio_settings SET is_published = ?, published_at = CASE WHEN ? = 1 THEN COALESCE(published_at, UTC_TIMESTAMP()) ELSE published_at END WHERE user_id = ?',
            [(int) $on, (int) $on, $userId]);
        add_activity($userId, $on ? 'portfolio.publish' : 'portfolio.unpublish');
        db()->commit();
    } catch (Throwable $error) {
        db()->rollBack();
        throw $error;
    }
}

function set_discoverable(int $userId, bool $on): void
{
    $changed = run_query('UPDATE portfolio_settings SET is_discoverable = ? WHERE user_id = ? AND is_discoverable <> ?', [(int) $on, $userId, (int) $on])->rowCount();
    if ($changed) {
        add_activity($userId, $on ? 'portfolio.listed' : 'portfolio.unlisted');
    }
}

function set_search_text(int $userId, ?string $title, ?string $description): void
{
    run_query('UPDATE portfolio_settings SET seo_title = ?, seo_description = ? WHERE user_id = ?', [$title, $description, $userId]);
    add_activity($userId, 'portfolio.search_saved');
}
