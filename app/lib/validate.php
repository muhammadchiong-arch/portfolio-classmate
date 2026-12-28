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

/** Long text: keeps line breaks, removes invisible characters and spaces at both ends. */
function input_text(string $name): string
{
    return trim((string) preg_replace('/[^\P{C}\n\t\x{200C}\x{200D}]+/u', '', input($name)));
}

/** All values sent as name[], in order. */
function input_list(string $name): array
{
    $values = $_POST[$name] ?? [];
    return is_array($values) ? array_values(array_map(
        static fn ($value): string => is_string($value) && mb_check_encoding($value, 'UTF-8') ? trim((string) preg_replace('/[\s\p{Cc}]+/u', ' ', $value)) : '',
        $values
    )) : [];
}

/** A record ID from an address or form. It is only a request: the query still checks the owner. */
function record_id(mixed $value): int
{
    if (!is_string($value) || !preg_match('/\A[1-9][0-9]{0,8}\z/', $value)) {
        not_found();
    }
    return (int) $value;
}

function check_length(string $value, int $max): ?string
{
    $over = mb_strlen($value) - $max;
    return $over > 0 ? "Shorten this by $over " . ($over === 1 ? 'character' : 'characters') . ". The limit is $max." : null;
}

function check_required(string $value, int $max, string $message): ?string
{
    return $value === '' ? $message : check_length($value, $max);
}

/** Adds https:// when someone types only "github.com/ana". */
function tidy_url(string $url): string
{
    return preg_match('~\A(?!https?:)[a-z0-9-]+(\.[a-z0-9-]+)*\.[a-z]{2,}(:\d+)?([/?#]|\z)~i', $url) ? "https://$url" : $url;
}

/** Only normal web addresses. This is what stops "javascript:" links. */
function check_url(string $url): ?string
{
    if ($url === '') {
        return null;
    }
    $parts = parse_url($url);
    $ok = is_array($parts)
        && in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
        && preg_match('/\A[\p{L}\p{N}.-]+\z/u', $parts['host'] ?? '')
        && !isset($parts['user'])
        && !preg_match('/[\s<>"\'\\\\\p{C}]/u', $url);
    return $ok ? check_length($url, 500) : 'Enter a web address, like https://example.com.';
}

/** Turns a YouTube or Vimeo address into the address of its player. Null when it is neither. */
function video_player(string $url): ?string
{
    $parts = parse_url($url);
    if (!is_array($parts) || !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)) {
        return null;
    }
    $host = preg_replace('/\A(www|m)\./', '', strtolower($parts['host'] ?? ''));
    $path = $parts['path'] ?? '';
    parse_str($parts['query'] ?? '', $query);

    if (in_array($host, ['youtube.com', 'youtube-nocookie.com', 'youtu.be'], true)) {
        $id = match (true) {
            $host === 'youtu.be' => ltrim($path, '/'),
            $path === '/watch' => $query['v'] ?? '',
            default => preg_replace('~\A/(embed|shorts|live)/~', '', $path),
        };
        return is_string($id) && preg_match('/\A[\w-]{11}\z/', $id) ? "https://www.youtube-nocookie.com/embed/$id" : null;
    }
    if (in_array($host, ['vimeo.com', 'player.vimeo.com'], true) && preg_match('~\A/(?:video/)?(\d{5,12})(?:/([0-9a-f]{6,20}))?/?\z~', $path, $match)) {
        // Unlisted Vimeo videos need their extra code.
        $code = $match[2] ?? ($query['h'] ?? '');
        return "https://player.vimeo.com/video/{$match[1]}" . (is_string($code) && preg_match('/\A[0-9a-f]{6,20}\z/', $code) ? "?h=$code" : '');
    }
    return null;
}

/** Makes "Lola's Recipe Archive" into "lolas-recipe-archive". */
function make_slug(string $title): string
{
    $plain = str_replace(['ñ', 'Ñ', 'ß', "'", '’'], ['n', 'n', 'ss', '', ''], $title);
    $ascii = function_exists('iconv') ? (string) @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $plain) : $plain;
    $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower(str_replace(['"', "'", '^', '`', '~'], '', $ascii))), '-');
    return trim(substr($slug, 0, 70), '-') ?: 'project';
}

function check_slug(string $slug): ?string
{
    return match (true) {
        strlen($slug) > 80 => 'Use 80 characters or fewer.',
        !preg_match('/\A[a-z0-9]+(-[a-z0-9]+)*\z/', $slug) => 'Use only lowercase letters, numbers, and single hyphens between them.',
        default => null,
    };
}

/** "PHP, MySQL, , php" becomes ["PHP", "MySQL"]. */
function split_list(?string $text): array
{
    $items = [];
    foreach (preg_split('/[,\n]+/', (string) $text) as $item) {
        $item = trim($item);
        if ($item !== '') {
            $items[mb_strtolower($item)] ??= $item;
        }
    }
    return array_values($items);
}

/**
 * Reads a new order, such as "3,1,2". It must hold exactly the owner's records:
 * someone else's ID gives 404. Null means the list changed in the meantime.
 */
function read_order(string $sent, string $table, int $userId, ?int $parentId = null): ?array
{
    $current = ordered_ids($table, $userId, $parentId);
    $ids = array_map(record_id(...), explode(',', $sent));
    if (array_diff($ids, $current)) {
        not_found();
    }
    return count($ids) === count($current) && count(array_unique($ids)) === count($ids) ? $ids : null;
}

/** Moves one ID a place up or down. Returns the list unchanged at either end. */
function move_id(array $ids, int $id, string $direction): array
{
    $from = array_search($id, $ids, true);
    $to = $from === false ? false : $from + ($direction === 'up' ? -1 : 1);
    if ($from !== false && isset($ids[$to])) {
        [$ids[$from], $ids[$to]] = [$ids[$to], $ids[$from]];
    }
    return $ids;
}
