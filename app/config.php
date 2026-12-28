<?php
declare(strict_types=1);

/** A problem with the setup that the person installing the app can fix. */
final class SetupException extends RuntimeException
{
}

/** Returns one setting, for example config('APP_NAME'). */
function config(string $key): mixed
{
    static $values = null;

    if ($values === null) {
        $values = load_config(APP_ROOT . '/config.local.php');
    }
    if (!array_key_exists($key, $values)) {
        throw new LogicException("Unknown setting: $key");
    }

    return $values[$key];
}

function is_local(): bool
{
    return config('APP_ENV') === 'local';
}

/** Reads the settings file and refuses values that would break the app later. */
function load_config(string $file): array
{
    if (!is_file($file)) {
        throw new SetupException('Copy config.local.example.php, name the copy config.local.php, and fill it in.');
    }

    $values = require $file;
    if (!is_array($values)) {
        throw new SetupException('config.local.php must return a list of settings, like the example file.');
    }

    $required = ['APP_ENV', 'APP_NAME', 'CONTACT_EMAIL', 'BASE_URL', 'PRETTY_URLS', 'APP_KEY',
        'DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER', 'DB_PASS'];
    $missing = array_diff($required, array_keys($values));
    if ($missing) {
        throw new SetupException('config.local.php is missing: ' . implode(', ', $missing) . '.');
    }

    if (!in_array($values['APP_ENV'], ['local', 'production'], true)) {
        throw new SetupException("APP_ENV must be 'local' or 'production'.");
    }

    $values['BASE_URL'] = rtrim((string) $values['BASE_URL'], '/');
    if (!preg_match('~^https?://[^/?#\s]+(/[^?#\s]*)?$~', $values['BASE_URL'])) {
        throw new SetupException('BASE_URL must look like http://localhost/portfolio-platform.');
    }

    if ($values['APP_ENV'] === 'production' && strlen((string) $values['APP_KEY']) < 32) {
        throw new SetupException('APP_KEY must be a random secret of at least 32 characters.');
    }

    return $values;
}
