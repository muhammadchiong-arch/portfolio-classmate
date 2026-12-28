<?php
declare(strict_types=1);

/** Throw this to stop and show an error page, for example new HttpException(404). */
final class HttpException extends RuntimeException
{
    public function __construct(public readonly int $status, public readonly array $headers = [])
    {
        parent::__construct("HTTP $status");
    }
}

function not_found(): never
{
    throw new HttpException(404);
}

function register_error_handling(): void
{
    // Treat warnings as errors, so mistakes are noticed. Deprecations are only logged.
    set_error_handler(static function (int $level, string $message, string $file, int $line): bool {
        if (!(error_reporting() & $level)) {
            return true;
        }
        if (in_array($level, [E_DEPRECATED, E_USER_DEPRECATED], true)) {
            write_log("Deprecated: $message in $file:$line");
            return true;
        }
        throw new ErrorException($message, 0, $level, $file, $line);
    });

    set_exception_handler('handle_exception');

    // Fatal errors skip the handler above, so they are caught as the script ends.
    register_shutdown_function(static function (): void {
        $last = error_get_last();
        if ($last && in_array($last['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
            handle_exception(new ErrorException($last['message'], 0, $last['type'], $last['file'], $last['line']));
        }
    });
}

function handle_exception(Throwable $error): void
{
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, get_class($error) . ': ' . $error->getMessage() . "\n");
        exit(1);
    }

    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    if ($error instanceof HttpException) {
        if (!headers_sent()) {
            foreach ($error->headers as $name => $value) {
                header("$name: $value");
            }
        }
        show_error_page($error->status);
        return;
    }

    if ($error instanceof SetupException) {
        write_log('Setup: ' . $error->getMessage());
        show_basic_page(503, 'Setup needed', $error->getMessage());
        return;
    }

    $reference = bin2hex(random_bytes(4));
    write_log("[$reference] " . get_class($error) . ': ' . $error->getMessage()
        . " in {$error->getFile()}:{$error->getLine()}\n" . $error->getTraceAsString());
    try {
        show_error_page(500, $reference, is_local() ? $error : null);
    } catch (Throwable $second) {
        // The normal error page needs routes and views. If those are what broke, use the simplest page.
        write_log("[$reference] The error page failed too: " . $second->getMessage());
        show_basic_page(500, 'Something went wrong', "The problem has been recorded. Reference: $reference");
    }
}

function show_error_page(int $status, ?string $reference = null, ?Throwable $detail = null): void
{
    $text = [
        404 => ['Page not found', 'This page does not exist, or it is not public. Check the address for typing mistakes.'],
        403 => ['This form expired', 'Forms stop working after a while to keep your account safe. Go back, reload the page, and try again.'],
        405 => ['That did not work', 'This address does not accept that kind of request. Go back and try again.'],
        413 => ['Too much to upload', 'Together these files are larger than the server accepts. Go back and choose files under ' . upload_limit_mb() . ' MB, one at a time.'],
        429 => ['Too many attempts', 'Wait a few minutes and try again.'],
        500 => ['Something went wrong', 'The problem is on our side and has been recorded. Try again in a few minutes.'],
    ];
    [$title, $message] = $text[$status] ?? $text[500];

    // The error page must work even if the session or database is what failed.
    show_page('error', [
        'viewer' => null,
        'flashes' => [],
        'title' => $title,
        'message' => $message,
        'reference' => $reference,
        'detail' => $detail,
        'noindex' => true,
    ], $status);
}

/** A page that works even when settings, routes or views are broken. */
function show_basic_page(int $status, string $title, string $message): void
{
    http_response_code($status);
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . e($title) . '</title></head><body><main><h1>' . e($title) . '</h1><p>'
        . e($message) . '</p></main></body></html>';
}

/** Adds a line to today's file in storage/logs, or to PHP's own log if that fails. */
function write_log(string $message): void
{
    $line = '[' . gmdate('Y-m-d H:i:s') . ' UTC] ' . $message . "\n";
    $file = APP_ROOT . '/storage/logs/app-' . gmdate('Y-m-d') . '.log';
    if (@file_put_contents($file, $line, FILE_APPEND | LOCK_EX) === false) {
        error_log($line);
    }
}
