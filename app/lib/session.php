<?php
declare(strict_types=1);

const IDLE_LIMIT = 30 * 60;           // 30 minutes without a click
const SESSION_LIMIT = 12 * 60 * 60;   // 12 hours in total
const REMEMBER_LIMIT = 30 * 24 * 60 * 60;
const SESSION_COOKIE = 'pp_session';
const REMEMBER_COOKIE = 'pp_remember';

/** Settings shared by every cookie. The path keeps other XAMPP projects from seeing them. */
function cookie_options(int $expires = 0): array
{
    return [
        'expires' => $expires,
        'path' => parse_url(config('BASE_URL'), PHP_URL_PATH) . '/',
        'secure' => str_starts_with(config('BASE_URL'), 'https://'),
        'httponly' => true,
        'samesite' => 'Lax',
    ];
}

/** Starts the session once. Pages without a form or a login never call this, so they set no cookie. */
function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    // Our own folder: in a shared one, another app's cleanup could end our sessions early.
    session_save_path(APP_ROOT . '/storage/sessions');
    session_name(SESSION_COOKIE);
    $options = cookie_options();
    unset($options['expires']);
    session_set_cookie_params(['lifetime' => 0] + $options);
    session_start([
        'use_strict_mode' => 1,
        'use_only_cookies' => 1,
        'gc_maxlifetime' => SESSION_LIMIT,
        'gc_probability' => 1,
        'gc_divisor' => 100,
        'cache_limiter' => 'nocache', // Also stops browsers from storing private pages.
    ]);
}

/** The logged-in account, or null. This is the only place an owner's ID comes from. */
function current_user(bool $refresh = false): ?array
{
    static $user = false;
    if ($user !== false && !$refresh) {
        return $user;
    }
    $user = null;

    if (isset($_COOKIE[SESSION_COOKIE])) {
        start_session();
        if (isset($_SESSION['user_id'])) {
            $now = time();
            $expired = $now - $_SESSION['seen_at'] > IDLE_LIMIT || $now - $_SESSION['started_at'] > SESSION_LIMIT;
            $found = $expired ? null : find_account((int) $_SESSION['user_id']);

            // The version changes when the password does, which ends every older session.
            if ($found && (int) $found['session_version'] === $_SESSION['version']) {
                $_SESSION['seen_at'] = $now;
                return $user = $found;
            }
            $_SESSION = [];
            session_regenerate_id(true);
            if ($expired) {
                $_SESSION['expired'] = true;
            }
        }
    }

    return $user = resume_remembered();
}

/** Connects this browser to an account. A new session ID stops an old, possibly known one from being used. */
function log_in(array $account): void
{
    start_session();
    $_SESSION = [];
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $account['id'];
    $_SESSION['version'] = (int) $account['session_version'];
    $_SESSION['started_at'] = $_SESSION['seen_at'] = time();
    current_user(refresh: true);
}

function log_out(): void
{
    forget_this_browser();
    start_session();
    $_SESSION = [];
    session_regenerate_id(true);
    current_user(refresh: true);
}

/** Dashboard pages call this first. Guests go to the login page and come back afterwards. */
function require_login(): array
{
    $user = current_user();
    if ($user) {
        return $user;
    }
    $next = '';
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $base = (string) parse_url(config('BASE_URL'), PHP_URL_PATH);
        $next = safe_next(substr((string) $_SERVER['REQUEST_URI'], strlen($base)));
    }
    redirect(url('login', [], $next === '' ? [] : ['next' => $next]));
}

function require_guest(): void
{
    if (current_user()) {
        redirect(dashboard_url());
    }
}

/** Only our own dashboard addresses are allowed, so a login link cannot send people to another site. */
function safe_next(string $path): string
{
    return preg_match('~\A/dashboard/([a-z-]+\.php)?(\?[A-Za-z0-9_=&%-]*)?\z~', $path) ? $path : '';
}

// ---------- Remember me ----------
// The cookie holds "selector:validator". The database finds the row by selector and
// stores only a hash of the validator, so a stolen database cannot log anyone in.

function remember_this_browser(int $userId): void
{
    $selector = bin2hex(random_bytes(16));
    $validator = bin2hex(random_bytes(32));
    $expires = time() + REMEMBER_LIMIT;
    add_remember_token($userId, $selector, hash('sha256', $validator), $expires);
    setcookie(REMEMBER_COOKIE, "$selector:$validator", cookie_options($expires));
    $_COOKIE[REMEMBER_COOKIE] = "$selector:$validator";
}

/** Splits the cookie into its two parts, or returns null when it is missing or damaged. */
function remember_cookie(): ?array
{
    $cookie = $_COOKIE[REMEMBER_COOKIE] ?? '';
    return is_string($cookie) && preg_match('/\A([0-9a-f]{32}):([0-9a-f]{64})\z/', $cookie, $match)
        ? [$match[1], $match[2]]
        : null;
}

function forget_this_browser(): void
{
    if ($parts = remember_cookie()) {
        delete_remember_token($parts[0]);
    }
    if (isset($_COOKIE[REMEMBER_COOKIE])) {
        setcookie(REMEMBER_COOKIE, '', cookie_options(1));
        unset($_COOKIE[REMEMBER_COOKIE]);
    }
}

function resume_remembered(): ?array
{
    $parts = remember_cookie();
    $token = $parts ? find_remember_token($parts[0]) : null;
    if (!$token) {
        return null;
    }
    if (!hash_equals($token['validator_hash'], hash('sha256', $parts[1]))) {
        // Someone is guessing or using a copied cookie, so cancel every remembered browser.
        delete_remember_tokens((int) $token['user_id']);
        return null;
    }
    // Each cookie works once and is then replaced. Two tabs may arrive together: only one gets the row.
    if (!delete_remember_token($parts[0])) {
        return null;
    }
    $account = find_account((int) $token['user_id']);
    if (!$account) {
        return null;
    }
    start_session();
    $_SESSION = [];
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $account['id'];
    $_SESSION['version'] = (int) $account['session_version'];
    $_SESSION['started_at'] = $_SESSION['seen_at'] = time();
    remember_this_browser((int) $account['id']);
    return $account;
}

// ---------- Short messages after a redirect ----------

/** $undo: ['url' => ..., 'fields' => [...]] adds an Undo button that sends those fields. */
function flash(string $text, string $tone = 'success', ?array $undo = null): void
{
    start_session();
    $_SESSION['flash'][] = ['text' => $text, 'tone' => $tone, 'undo' => $undo];
}

function take_flashes(): array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        if (!isset($_COOKIE[SESSION_COOKIE])) {
            return [];
        }
        start_session();
    }
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}
