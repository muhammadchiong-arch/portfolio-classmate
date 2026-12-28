<?php
declare(strict_types=1);

const PASSWORD_MIN = 10;
const PASSWORD_MAX = 200;

/**
 * PHP's default method ignores everything after 72 bytes. Shrinking the password
 * to a fixed length first means that every character of a long passphrase counts.
 */
function prepare_password(string $password): string
{
    return base64_encode(hash('sha384', $password, true));
}

function make_password_hash(string $password): string
{
    return password_hash(prepare_password($password), PASSWORD_DEFAULT);
}

/**
 * Checks a login. When the account does not exist it does the same amount of
 * work, so the response time does not reveal which accounts exist.
 */
function password_matches(string $password, ?string $hash): bool
{
    if ($hash === null) {
        make_password_hash($password);
        return false;
    }
    return password_verify(prepare_password($password), $hash);
}
