<?php
declare(strict_types=1);

/** The shared database connection. Only repositories should use it. */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    // Makes rowCount() count the rows that were found, not only those that changed.
    // Saving a form without changes must not look like "record not found".
    // PHP 8.4 renamed the setting, so both names are supported.
    $foundRows = defined('Pdo\Mysql::ATTR_FOUND_ROWS')
        ? constant('Pdo\Mysql::ATTR_FOUND_ROWS')
        : constant('PDO::MYSQL_ATTR_FOUND_ROWS');

    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        config('DB_HOST'), config('DB_PORT'), config('DB_NAME'));

    $connection = new PDO($dsn, (string) config('DB_USER'), (string) config('DB_PASS'), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_TIMEOUT => 5,
        $foundRows => true,
    ]);

    // XAMPP does not use strict mode, so it would silently cut long text.
    // Strict mode turns that into an error. Dates are always UTC.
    $connection->exec("SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,"
        . "ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION', time_zone = '+00:00'");
    $connection->exec('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci');

    return $pdo = $connection;
}
