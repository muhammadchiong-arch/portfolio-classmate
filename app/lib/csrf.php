<?php
declare(strict_types=1);

/**
 * CSRF protection: every form carries a secret that only our own pages know.
 * Another website can make a browser send a form here, but cannot include the secret.
 */
function csrf_token(): string
{
    start_session();
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

/** Call this before acting on any POST. */
function verify_csrf(): void
{
    // When an upload is larger than PHP allows, PHP throws the whole form away, token included.
    if (!$_POST && !$_FILES && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0
        && str_starts_with((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'multipart/form-data')) {
        throw new HttpException(413);
    }
    $sent = $_POST['_csrf'] ?? '';
    if (!isset($_COOKIE[SESSION_COOKIE]) || !is_string($sent) || $sent === '') {
        throw new HttpException(403);
    }
    start_session();
    if (!hash_equals($_SESSION['csrf'] ?? '', $sent)) {
        throw new HttpException(403);
    }
}
