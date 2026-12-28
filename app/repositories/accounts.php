<?php
declare(strict_types=1);

/** Accounts. Functions that change an account take the owner's ID first, from current_user(). */

function run_query(string $sql, array $values = []): PDOStatement
{
    $query = db()->prepare($sql);
    $query->execute($values);
    return $query;
}

function find_account(int $userId): ?array
{
    return run_query('SELECT id, full_name, username, email, password_hash, session_version, created_at
        FROM users WHERE id = ?', [$userId])->fetch() ?: null;
}

/** Usernames cannot contain @, so one box can accept either. */
function find_account_by_login(string $login): ?array
{
    $column = str_contains($login, '@') ? 'email' : 'username';
    return run_query("SELECT id, full_name, username, email, password_hash, session_version, created_at
        FROM users WHERE $column = ?", [$login])->fetch() ?: null;
}

function username_taken(string $username, int $exceptUserId = 0): bool
{
    return (bool) run_query('SELECT 1 FROM users WHERE username = ? AND id <> ?', [$username, $exceptUserId])->fetchColumn();
}

function email_taken(string $email, int $exceptUserId = 0): bool
{
    return (bool) run_query('SELECT 1 FROM users WHERE email = ? AND id <> ?', [$email, $exceptUserId])->fetchColumn();
}

/** Creates the account with its empty profile and settings, or nothing at all if one step fails. */
function create_account(string $name, string $username, string $email, string $passwordHash): array
{
    db()->beginTransaction();
    try {
        run_query('INSERT INTO users (full_name, username, email, password_hash, terms_accepted_at)
            VALUES (?, ?, ?, ?, ?)', [$name, $username, $email, $passwordHash, gmdate('Y-m-d H:i:s')]);
        $userId = (int) db()->lastInsertId();
        run_query('INSERT INTO portfolio_profiles (user_id) VALUES (?)', [$userId]);
        run_query('INSERT INTO portfolio_settings (user_id) VALUES (?)', [$userId]);
        add_activity($userId, 'account.created');
        db()->commit();
    } catch (Throwable $error) {
        db()->rollBack();
        throw $error;
    }
    return find_account($userId);
}

/** True when the database refused a row because the value already exists. */
function is_duplicate(PDOException $error): bool
{
    return ($error->errorInfo[1] ?? 0) === 1062;
}

function update_names(int $userId, string $name, string $username): void
{
    run_query('UPDATE users SET full_name = ?, username = ? WHERE id = ?', [$name, $username, $userId]);
}

function update_email(int $userId, string $email): void
{
    // A reset link already sent to the old address must stop working.
    run_query('DELETE FROM password_resets WHERE user_id = ? AND used_at IS NULL', [$userId]);
    run_query('UPDATE users SET email = ? WHERE id = ?', [$email, $userId]);
}

/** Changes the password and ends every session, remembered browser, and open reset link. */
function update_password(int $userId, string $passwordHash): void
{
    db()->beginTransaction();
    try {
        run_query('UPDATE users SET password_hash = ?, session_version = session_version + 1 WHERE id = ?', [$passwordHash, $userId]);
        delete_remember_tokens($userId);
        run_query('DELETE FROM password_resets WHERE user_id = ? AND used_at IS NULL', [$userId]);
        add_activity($userId, 'account.password_changed');
        db()->commit();
    } catch (Throwable $error) {
        db()->rollBack();
        throw $error;
    }
}

/** Stores a stronger hash of the same password. Nobody is logged out. */
function refresh_password_hash(int $userId, string $passwordHash): void
{
    run_query('UPDATE users SET password_hash = ? WHERE id = ?', [$passwordHash, $userId]);
}

/** The database removes everything that belongs to the user along with the account. */
function delete_account(int $userId): void
{
    run_query('DELETE FROM users WHERE id = ?', [$userId]);
}

function add_activity(int $userId, string $action, ?string $subject = null): void
{
    run_query('INSERT INTO activity_logs (user_id, action, subject) VALUES (?, ?, ?)', [$userId, $action, $subject]);
}
