<?php
declare(strict_types=1);

/** Reset links, remembered browsers, and attempt counters. */

function add_password_reset(int $userId, string $tokenHash, int $expires): void
{
    // Only the newest link works.
    run_query('DELETE FROM password_resets WHERE user_id = ? OR expires_at < ?', [$userId, gmdate('Y-m-d H:i:s', time() - 86400)]);
    run_query('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, ?)',
        [$userId, $tokenHash, gmdate('Y-m-d H:i:s', $expires)]);
}

function find_password_reset(string $tokenHash): ?array
{
    return run_query('SELECT user_id FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > ?',
        [$tokenHash, gmdate('Y-m-d H:i:s')])->fetch() ?: null;
}

/** Marks a link as used. Returns false if it was already used, even a moment ago. */
function use_password_reset(string $tokenHash): bool
{
    $now = gmdate('Y-m-d H:i:s');
    return run_query('UPDATE password_resets SET used_at = ? WHERE token_hash = ? AND used_at IS NULL AND expires_at > ?',
        [$now, $tokenHash, $now])->rowCount() === 1;
}

function add_remember_token(int $userId, string $selector, string $validatorHash, int $expires): void
{
    run_query('DELETE FROM remember_tokens WHERE expires_at < ?', [gmdate('Y-m-d H:i:s')]);
    run_query('INSERT INTO remember_tokens (user_id, selector, validator_hash, expires_at) VALUES (?, ?, ?, ?)',
        [$userId, $selector, $validatorHash, gmdate('Y-m-d H:i:s', $expires)]);
}

function find_remember_token(string $selector): ?array
{
    return run_query('SELECT user_id, validator_hash FROM remember_tokens WHERE selector = ? AND expires_at > ?',
        [$selector, gmdate('Y-m-d H:i:s')])->fetch() ?: null;
}

function delete_remember_token(string $selector): bool
{
    return run_query('DELETE FROM remember_tokens WHERE selector = ?', [$selector])->rowCount() === 1;
}

function delete_remember_tokens(int $userId): void
{
    run_query('DELETE FROM remember_tokens WHERE user_id = ?', [$userId]);
}

/** Adds one attempt, or starts again when the time window has passed. Returns the new count. */
function count_attempt(string $action, string $keyHash, int $seconds): array
{
    $now = gmdate('Y-m-d H:i:s');
    $oldest = gmdate('Y-m-d H:i:s', time() - $seconds);
    run_query('INSERT INTO rate_limits (key_hash, action, attempts, window_started_at) VALUES (?, ?, 1, ?)
        ON DUPLICATE KEY UPDATE
            attempts = IF(window_started_at <= ?, 1, attempts + 1),
            window_started_at = IF(window_started_at <= ?, ?, window_started_at)',
        [$keyHash, $action, $now, $oldest, $oldest, $now]);

    if (random_int(1, 100) === 1) {
        run_query('DELETE FROM rate_limits WHERE window_started_at < ?', [gmdate('Y-m-d H:i:s', time() - 86400)]);
    }
    return run_query('SELECT attempts, window_started_at FROM rate_limits WHERE key_hash = ? AND action = ?',
        [$keyHash, $action])->fetch();
}

function forgive_attempt(string $action, string $keyHash): void
{
    run_query('UPDATE rate_limits SET attempts = attempts - 1 WHERE key_hash = ? AND action = ? AND attempts > 0', [$keyHash, $action]);
}

function clear_attempts(string $action, string $keyHash): void
{
    run_query('DELETE FROM rate_limits WHERE key_hash = ? AND action = ?', [$keyHash, $action]);
}
