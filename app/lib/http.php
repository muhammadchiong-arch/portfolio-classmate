<?php
declare(strict_types=1);

/** Makes text safe to print inside HTML. Use it on every value. */
function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
}

/** The one-time code that allows our own <style> tags on this response. */
function csp_nonce(): string
{
    static $nonce = null;
    return $nonce ??= base64_encode(random_bytes(16));
}

function send_security_headers(): void
{
    header_remove('X-Powered-By');
    header('Content-Type: text/html; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Content-Security-Policy: ' . implode('; ', [
        "default-src 'self'",
        "script-src 'self'",
        "style-src 'self' 'nonce-" . csp_nonce() . "'",
        "img-src 'self' data: blob:",
        "frame-src 'self' https://www.youtube-nocookie.com https://player.vimeo.com",
        "object-src 'none'",
        "base-uri 'none'",
        "form-action 'self'",
        "frame-ancestors 'self'",
    ]));
}

/** Address of a file in public/assets. The version changes when the file does. */
function asset(string $path): string
{
    $file = APP_ROOT . '/public/assets/' . $path;
    $version = is_file($file) ? filemtime($file) : 0;
    return config('BASE_URL') . '/assets/' . $path . '?v=' . $version;
}

/** Address of a dashboard page. These are real files, so they work without rewriting. */
function dashboard_url(string $page = 'index', array $query = []): string
{
    return config('BASE_URL') . '/dashboard/' . ($page === 'index' ? '' : "$page.php")
        . ($query ? '?' . http_build_query($query) : '');
}

function redirect(string $address): never
{
    http_response_code(303);
    header("Location: $address");
    exit;
}

/**
 * Redirects at once and does slow work, such as sending email, afterwards.
 * The visitor cannot tell from the waiting time whether an email was sent.
 */
function redirect_then(string $address, callable $work): never
{
    ignore_user_abort(true);
    http_response_code(303);
    header("Location: $address");
    header('Content-Length: 0');
    header('Connection: close');
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    flush();
    if (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
    }
    try {
        $work();
    } catch (Throwable $error) {
        write_log('After redirect: ' . $error->getMessage());
    }
    exit;
}

/**
 * Local only: http://127.0.0.1 and http://localhost are different sites to a browser,
 * and so are /App and /app. Cookies and forms need the exact address from BASE_URL.
 */
function use_configured_address(): void
{
    if (!is_local() || $_SERVER['REQUEST_METHOD'] !== 'GET') {
        return;
    }
    $base = parse_url(config('BASE_URL'));
    $port = $base['port'] ?? null;
    // Browsers leave out the normal ports, 80 and 443.
    $wanted = $base['host'] . (in_array($port, [null, 80, 443], true) ? '' : ":$port");
    $folder = $base['path'] ?? '';
    $uri = (string) $_SERVER['REQUEST_URI'];
    $sameFolder = stripos($uri, $folder . '/') === 0;
    $exact = str_starts_with($uri, $folder . '/');

    if ($sameFolder && (!$exact || strcasecmp((string) ($_SERVER['HTTP_HOST'] ?? ''), $wanted) !== 0)) {
        redirect(config('BASE_URL') . substr($uri, strlen($folder)));
    }
}

/** The public contact address, marked while it is still the example. */
function contact_email(): string
{
    $email = (string) config('CONTACT_EMAIL');
    return str_ends_with($email, '@example.com') ? "$email (placeholder)" : $email;
}
