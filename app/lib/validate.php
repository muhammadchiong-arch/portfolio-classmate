<?php
declare(strict_types=1);

const RESERVED_USERNAMES = [
    'admin', 'administrator', 'api', 'app', 'assets', 'contact', 'dashboard', 'explore', 'forgot-password',
    'help', 'home', 'index', 'login', 'logout', 'media', 'portfolio', 'privacy', 'project', 'projects',
    'register', 'reset-password', 'robots', 'root', 'security', 'settings', 'sitemap', 'style-guide',
    'support', 'system', 'system-check', 'terms', 'username-check', 'www',
];

/** Reads one text value from a form. Anything that is not proper text becomes empty. */
function input(string $name): string
{
    $value = $_POST[$name] ?? '';
    if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
        return '';
    }
    return str_replace(["\r\n", "\r"], "\n", $value);
}

/** One line of text: spaces tidied, invisible control characters removed. */
function input_line(string $name): string
{
    return trim((string) preg_replace('/[\s\p{Cc}]+/u', ' ', input($name)));
}

function input_checked(string $name): bool
{
    return ($_POST[$name] ?? '') === '1';
}

// Each check returns a message that says how to fix the problem, or null when all is well.

function check_full_name(string $name): ?string
{
    return match (true) {
        $name === '' => 'Enter your name as you want visitors to see it.',
        mb_strlen($name) > 100 => 'Shorten your name to 100 characters or fewer.',
        default => null,
    };
}

function check_username(string $username): ?string
{
    return match (true) {
        $username === '' => 'Choose a username. It becomes part of your portfolio address.',
        strlen($username) < 3 => 'Use at least 3 characters.',
        strlen($username) > 30 => 'Use 30 characters or fewer.',
        !preg_match('/\A[a-z0-9]+(-[a-z0-9]+)*\z/', $username) => 'Use only lowercase letters, numbers, and single hyphens between them.',
        in_array($username, RESERVED_USERNAMES, true) => 'This name is reserved. Choose a different one.',
        default => null,
    };
}

function check_email(string $email): ?string
{
    return match (true) {
        $email === '' => 'Enter your email address.',
        strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL) => 'Enter a full email address, like name@example.com.',
        default => null,
    };
}

/** $personal holds values that are too easy to guess, such as the username. */
function check_new_password(string $password, array $personal = []): ?string
{
    return match (true) {
        $password === '' => 'Choose a password.',
        mb_strlen($password) < PASSWORD_MIN => 'Use at least ' . PASSWORD_MIN . ' characters. A few random words work well.',
        mb_strlen($password) > PASSWORD_MAX => 'Use ' . PASSWORD_MAX . ' characters or fewer.',
        in_array(mb_strtolower($password), array_map(mb_strtolower(...), $personal), true) => 'Your password cannot be the same as your name, username, or email.',
        count(array_unique(mb_str_split($password))) < 4 => 'This repeats the same few characters. Add some variety.',
        default => null,
    };
}
