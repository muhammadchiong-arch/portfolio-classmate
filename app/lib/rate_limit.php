<?php
declare(strict_types=1);

/** action => [attempts allowed, within this many seconds] */
const RATE_LIMITS = [
    'login-account' => [5, 900],
    'login-ip' => [20, 900],
    'confirm-password' => [5, 900],
    'reset-email' => [3, 3600],
    'reset-ip' => [10, 3600],
    'register-ip' => [10, 3600],
    'upload' => [200, 3600],
    'username-ip' => [60, 600],
    'contact-ip' => [5, 3600],
    'contact-owner' => [30, 3600],
];

/**
 * Counts an attempt. Returns 0 when it is allowed, or the seconds left to wait.
 * It counts first and checks second, so many requests at once cannot slip through.
 */
function rate_limit(string $action, string $key): int
{
    [$max, $seconds] = RATE_LIMITS[$action];
    $row = count_attempt($action, rate_limit_key($key), $seconds);
    if ((int) $row['attempts'] <= $max) {
        return 0;
    }
    return max(1, strtotime($row['window_started_at'] . ' UTC') + $seconds - time());
}

/** Takes one attempt back, for example after a correct login. */
function rate_limit_forgive(string $action, string $key): void
{
    forgive_attempt($action, rate_limit_key($key));
}

function rate_limit_clear(string $action, string $key): void
{
    clear_attempts($action, rate_limit_key($key));
}

/** The table stores a scrambled key, never the real address or email. */
function rate_limit_key(string $key): string
{
    return hash_hmac('sha256', $key, (string) config('APP_KEY'));
}

/**
 * The address that connected to us. Headers that claim another address are easy to fake.
 * One home can own a huge block of IPv6 addresses, so only the first half is used.
 */
function client_ip(): string
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    $bytes = @inet_pton($ip);
    return $bytes !== false && strlen($bytes) === 16 ? bin2hex(substr($bytes, 0, 8)) : $ip;
}

function wait_text(int $seconds): string
{
    $minutes = (int) ceil($seconds / 60);
    return $minutes === 1 ? '1 minute' : "$minutes minutes";
}
