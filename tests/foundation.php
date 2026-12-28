<?php
declare(strict_types=1);

/**
 * Phase 2 tests. Run from the project folder while Apache and MySQL are on:
 *   php tests/foundation.php
 *
 * The database part runs inside a transaction that is undone at the end,
 * so it leaves nothing behind.
 */

require __DIR__ . '/../app/bootstrap.php';
require APP_ROOT . '/app/lib/system_check.php';

$passed = 0;
$failed = 0;

function check(string $label, bool $ok, string $detail = ''): void
{
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    echo ($ok ? '  pass  ' : '  FAIL  ') . $label . ($ok || $detail === '' ? '' : "  ($detail)") . "\n";
}

/** Runs an action that the database must refuse. */
function refused(callable $action): bool
{
    try {
        $action();
        return false;
    } catch (PDOException) {
        return true;
    }
}

function insert(string $table, array $row): int
{
    $columns = implode(', ', array_keys($row));
    $marks = implode(', ', array_fill(0, count($row), '?'));
    db()->prepare("INSERT INTO $table ($columns) VALUES ($marks)")->execute(array_values($row));
    return (int) db()->lastInsertId();
}

/** Opens an address without following redirects. Returns [status, headers, body]. */
function fetch(string $url, string $method = 'GET'): array
{
    $context = stream_context_create(['http' => [
        'method' => $method, 'ignore_errors' => true, 'follow_location' => 0, 'timeout' => 10,
    ]]);
    $body = @file_get_contents($url, false, $context);
    if ($body === false) {
        return [0, '', ''];
    }
    preg_match('~^HTTP/\S+ (\d+)~', $http_response_header[0], $match);
    return [(int) $match[1], implode("\n", $http_response_header), $body];
}

echo "Addresses\n";
$sample = [
    'home' => ['path' => '/'],
    'explore' => ['path' => '/explore'],
    'portfolio' => ['path' => '/portfolio/{username}'],
    'project' => ['path' => '/portfolio/{username}/project/{slug}'],
];
$values = ['username' => 'ana-cruz', 'slug' => 'my-app'];
foreach ($sample as $name => $route) {
    preg_match_all('/\{(\w+)\}/', $route['path'], $keys);
    $params = array_intersect_key($values, array_flip($keys[1]));
    foreach ([true, false] as $pretty) {
        foreach (['', '/portfolio-platform'] as $base) {
            $path = $base . build_path($name, $route['path'], $params, [], $pretty);
            parse_str((string) parse_url($path, PHP_URL_QUERY), $get);
            check("$path opens $name", match_route($sample, $base, $path, $get) === [$name, $params]);
        }
    }
}
$bad = [
    ['/nothing', []], ['/portfolio/ana/extra', []], ['/portfolio/Ana', []], ["/portfolio/a'--", []],
    ['/portfolio/%2e%2e', []], ['/index.php?r=nothing', ['r' => 'nothing']],
    ['/index.php?r[]=home', ['r' => ['home']]], ['/index.php?r=portfolio', ['r' => 'portfolio']],
];
foreach ($bad as [$path, $get]) {
    check("$path is not found", match_route($sample, '', $path, $get) === null);
}

echo "\nDatabase (" . db()->query('SELECT VERSION()')->fetchColumn() . ")\n";
$tables = db()->query('SELECT TABLE_NAME, ENGINE, TABLE_COLLATION FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = DATABASE()')->fetchAll(PDO::FETCH_NUM);
check('all ' . count(EXPECTED_TABLES) . ' tables exist', !array_diff(EXPECTED_TABLES, array_column($tables, 0)));
$ours = array_filter($tables, static fn (array $table): bool => in_array($table[0], EXPECTED_TABLES, true));
check('all use InnoDB and utf8mb4_unicode_ci', array_filter($ours,
    static fn (array $table): bool => $table[1] !== 'InnoDB' || $table[2] !== 'utf8mb4_unicode_ci') === []);

$cascades = db()->query("SELECT k.TABLE_NAME FROM information_schema.KEY_COLUMN_USAGE k
    JOIN information_schema.REFERENTIAL_CONSTRAINTS r
      ON r.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA AND r.CONSTRAINT_NAME = k.CONSTRAINT_NAME AND r.TABLE_NAME = k.TABLE_NAME
    WHERE k.TABLE_SCHEMA = DATABASE() AND k.COLUMN_NAME = 'user_id'
      AND k.REFERENCED_TABLE_NAME = 'users' AND r.DELETE_RULE = 'CASCADE'")->fetchAll(PDO::FETCH_COLUMN);
$owned = array_diff(EXPECTED_TABLES, ['users', 'rate_limits']);
check('every owned table is deleted with its user', !array_diff($owned, $cascades), implode(', ', array_diff($owned, $cascades)));

db()->beginTransaction();
try {
    $mark = bin2hex(random_bytes(5));
    $now = gmdate('Y-m-d H:i:s');
    $user = static fn (string $letter): array => ['full_name' => "Test $letter", 'username' => "test-$letter-$mark",
        'email' => "$letter-$mark@example.com", 'password_hash' => 'x', 'terms_accepted_at' => $now];
    $file = static fn (int $owner, string $name): array => ['public_id' => bin2hex(random_bytes(16)), 'user_id' => $owner,
        'purpose' => 'gallery', 'stored_name' => "$name-$mark", 'original_name' => 'a.jpg', 'mime' => 'image/jpeg', 'size_bytes' => 1];
    $project = static fn (int $owner, string $slug): array => ['user_id' => $owner, 'title' => 'T', 'slug' => $slug, 'short_description' => 'S'];

    $a = insert('users', $user('a'));
    $b = insert('users', $user('b'));
    check('duplicate username refused', refused(fn () => insert('users', ['email' => 'c@example.com'] + $user('a'))));
    check('duplicate email refused', refused(fn () => insert('users', ['username' => "other-$mark"] + $user('a'))));

    $fileA = insert('files', $file($a, 'one'));
    $coverA = insert('files', $file($a, 'two'));
    $fileB = insert('files', $file($b, 'three'));
    $projectA = insert('projects', ['cover_file_id' => $coverA] + $project($a, 'same-slug'));
    insert('projects', $project($b, 'same-slug'));
    check('two users can use the same project slug', true);
    check('one user cannot use a slug twice', refused(fn () => insert('projects', $project($a, 'same-slug'))));

    check("B cannot add an image to A's project", refused(fn () => insert('project_images', ['user_id' => $b, 'project_id' => $projectA, 'file_id' => $fileB])));
    check("A cannot use B's file in a gallery", refused(fn () => insert('project_images', ['user_id' => $a, 'project_id' => $projectA, 'file_id' => $fileB])));
    check("B cannot add a link to A's project", refused(fn () => insert('project_links', ['user_id' => $b, 'project_id' => $projectA, 'label' => 'L', 'url' => 'https://example.com'])));
    $categoryA = insert('skill_categories', ['user_id' => $a, 'name' => 'C']);
    check("B cannot add a skill to A's category", refused(fn () => insert('skills', ['user_id' => $b, 'category_id' => $categoryA, 'name' => 'S'])));

    insert('project_images', ['user_id' => $a, 'project_id' => $projectA, 'file_id' => $fileA]);
    insert('project_links', ['user_id' => $a, 'project_id' => $projectA, 'label' => 'L', 'url' => 'https://example.com']);
    insert('skills', ['user_id' => $a, 'category_id' => $categoryA, 'name' => 'S']);
    insert('portfolio_profiles', ['user_id' => $a, 'photo_file_id' => $coverA]);
    insert('portfolio_settings', ['user_id' => $a]);
    insert('experiences', ['user_id' => $a, 'title' => 'T', 'type' => 'academic']);
    insert('education', ['user_id' => $a, 'institution' => 'I']);
    insert('services', ['user_id' => $a, 'title' => 'T']);
    insert('social_links', ['user_id' => $a, 'platform' => 'website', 'url' => 'https://example.com']);
    insert('contact_messages', ['user_id' => $a, 'sender_name' => 'N', 'sender_email' => 'n@example.com', 'body' => 'B']);
    insert('activity_logs', ['user_id' => $a, 'action' => 'x']);
    insert('password_resets', ['user_id' => $a, 'token_hash' => hash('sha256', $mark), 'expires_at' => $now]);
    insert('remember_tokens', ['user_id' => $a, 'selector' => bin2hex(random_bytes(16)), 'validator_hash' => hash('sha256', $mark), 'expires_at' => $now]);

    $profile = db()->query("SELECT show_email + show_phone + show_location + show_availability + show_resume AS shown
        FROM portfolio_profiles WHERE user_id = $a")->fetchColumn();
    $settings = db()->query("SELECT is_published + is_discoverable FROM portfolio_settings WHERE user_id = $a")->fetchColumn();
    check('contact details start hidden', (int) $profile === 0);
    check('portfolios start unpublished and not discoverable', (int) $settings === 0);

    $same = db()->prepare('UPDATE users SET full_name = full_name WHERE id = ?');
    $same->execute([$a]);
    check('saving without changes still counts as found', $same->rowCount() === 1);
    check('text that is too long is refused, not cut', refused(fn () => insert('users', ['full_name' => str_repeat('x', 101)] + $user('d'))));

    $emoji = "Zoë 山田 \u{1F680}";
    db()->prepare('UPDATE users SET full_name = ? WHERE id = ?')->execute([$emoji, $a]);
    check('names in any language are kept exactly', db()->query("SELECT full_name FROM users WHERE id = $a")->fetchColumn() === $emoji);

    $find = db()->prepare('SELECT COUNT(*) FROM users WHERE email = ?');
    $find->execute(["\u{E1}-$mark@example.com"]);
    check('look-alike email does not match', (int) $find->fetchColumn() === 0);

    db()->exec("DELETE FROM files WHERE id = $coverA");
    $kept = db()->query("SELECT COUNT(*) FROM projects WHERE id = $projectA AND cover_file_id IS NULL")->fetchColumn();
    check('deleting a cover file keeps the project', (int) $kept === 1);

    db()->exec("DELETE FROM users WHERE id = $a");
    $left = [];
    foreach ($owned as $table) {
        if ((int) db()->query("SELECT COUNT(*) FROM $table WHERE user_id = $a")->fetchColumn() > 0) {
            $left[] = $table;
        }
    }
    check("deleting A removes all of A's rows", $left === [], implode(', ', $left));
    check("deleting A keeps B's rows", (int) db()->query("SELECT COUNT(*) FROM projects WHERE user_id = $b")->fetchColumn() === 1);
} finally {
    db()->rollBack();
}

echo "\nWeb server (" . config('BASE_URL') . ")\n";
[$status, $headers] = fetch(url('home'));
if ($status === 0) {
    check('the site answers', false, 'Is Apache running, and is BASE_URL right?');
} else {
    check('home page opens', $status === 200, "status $status");
    foreach (['Content-Security-Policy', 'X-Content-Type-Options', 'Referrer-Policy'] as $header) {
        check("sends $header", stripos($headers, "$header:") !== false);
    }
    check('does not reveal the PHP version', stripos($headers, 'X-Powered-By') === false);

    $expected = is_local() ? 200 : 404;
    [$status, , $body] = fetch(url('system-check', pretty: false));
    check("fallback address gives $expected", $status === $expected, "status $status");
    if (config('PRETTY_URLS')) {
        [$status, , $body] = fetch(url('system-check', pretty: true));
        check("clean address gives $expected", $status === $expected, "status $status");
        check('clean unknown address gives our 404 page', fetch(config('BASE_URL') . '/no/such/page')[0] === 404);
    } else {
        echo "  skip  clean addresses (PRETTY_URLS is false)\n";
    }
    [$status, , $body] = fetch(config('BASE_URL') . '/index.php?r=nothing');
    check('unknown page gives our 404 page', $status === 404 && str_contains($body, 'Page not found'), "status $status");
    check('wrong method gives 405', fetch(config('BASE_URL') . '/index.php?r=home', 'POST')[0] === 405);

    preg_match('~href="([^"]+foundation\.css[^"]*)"~', fetch(url('home'))[2], $css);
    check('style sheet loads', fetch($css[1] ?? config('BASE_URL'))[0] === 200 && isset($css[1]));

    // With /public in BASE_URL, the project folder is one level up and must be closed too.
    $roots = array_unique([config('BASE_URL'), preg_replace('~/public$~', '', config('BASE_URL'))]);
    $private = ['config.local.php', 'config.local.example.php', 'CLAUDE.md', '.gitignore', '.git/config', '.git/HEAD', 'app/config.php',
        'app/routes.php', 'database/schema.sql', 'docs/erd.md', 'tests/foundation.php', 'storage/logs/.gitkeep', 'storage/'];
    foreach ($roots as $root) {
        $open = array_filter($private, static fn (string $path): bool => !in_array(fetch("$root/$path")[0], [403, 404], true));
        check("private files are closed under $root", $open === [], implode(', ', $open));
    }
}

echo "\n$passed passed, $failed failed\n";
exit($failed === 0 ? 0 : 1);
