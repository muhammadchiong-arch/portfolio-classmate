<?php
declare(strict_types=1);

/**
 * Phase 4 tests. Run from the project folder while Apache and MySQL are on:
 *   php tests/accounts.php
 *
 * It uses the real pages like a visitor would. It needs APP_ENV 'local' and MAIL_MODE 'file'.
 * It creates accounts named test-..., deletes them at the end, and resets the
 * attempt counters of this computer.
 */

require __DIR__ . '/../app/bootstrap.php';
require APP_ROOT . '/app/pages/auth.php';

if (!is_local() || config('MAIL_MODE') !== 'file') {
    exit("These tests need APP_ENV 'local' and MAIL_MODE 'file' in config.local.php.\n");
}

$passed = $failed = 0;

function check(string $label, bool $ok, string $detail = ''): void
{
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    echo ($ok ? '  pass  ' : '  FAIL  ') . $label . ($ok || $detail === '' ? '' : "  ($detail)") . "\n";
}

/** A small browser: keeps cookies, does not follow redirects. */
final class Visitor
{
    public array $cookies = [];
    public int $status = 0;
    public string $body = '';
    public string $headers = '';
    public string $location = '';

    public function get(string $url): self
    {
        return $this->send('GET', $url);
    }

    /** Sends a form. It takes the security token from the page unless told not to. */
    public function post(string $url, array $fields, ?string $page = null): self
    {
        if (!array_key_exists('_csrf', $fields)) {
            $this->get($page ?? $url);
            $fields['_csrf'] = $this->token();
        }
        return $this->send('POST', $url, array_filter($fields, static fn ($value) => $value !== null));
    }

    public function token(): string
    {
        return preg_match('/name="_csrf" value="([0-9a-f]+)"/', $this->body, $match) ? $match[1] : '';
    }

    public function has(string $text): bool
    {
        return str_contains(html_entity_decode($this->body, ENT_QUOTES | ENT_HTML5), $text);
    }

    public function loggedIn(): bool
    {
        return $this->get(dashboard_url())->status === 200;
    }

    private function send(string $method, string $url, array $fields = []): self
    {
        $url = strtok($url, '#');
        $cookies = implode('; ', array_map(static fn ($name, $value) => "$name=$value", array_keys($this->cookies), $this->cookies));
        $context = stream_context_create(['http' => [
            'method' => $method, 'ignore_errors' => true, 'follow_location' => 0, 'timeout' => 20,
            'header' => "Cookie: $cookies\r\nConnection: close\r\n" . ($method === 'POST' ? "Content-Type: application/x-www-form-urlencoded\r\n" : ''),
            'content' => http_build_query($fields),
        ]]);
        $this->body = (string) @file_get_contents($url, false, $context);
        $lines = $http_response_header ?? [];
        if (!$lines) {
            exit("Could not open $url. Check that Apache is on and that BASE_URL is right.\n");
        }
        $this->status = (int) explode(' ', $lines[0])[1];
        $this->headers = implode("\n", $lines);
        $this->location = preg_match('/^Location: (.+)$/mi', $this->headers, $match) ? trim($match[1]) : '';
        foreach ($lines as $line) {
            if (preg_match('/^Set-Cookie: ([^=]+)=([^;]*)(.*)$/i', $line, $match)) {
                $gone = $match[2] === 'deleted' || $match[2] === '' || preg_match('/Max-Age=0/i', $match[3]);
                if ($gone) {
                    unset($this->cookies[$match[1]]);
                } else {
                    $this->cookies[$match[1]] = urldecode($match[2]);
                }
            }
        }
        return $this;
    }
}

/** Moves the clock of a session back, instead of waiting. */
function age_session(Visitor $visitor, string $field, int $seconds): void
{
    $file = APP_ROOT . '/storage/sessions/sess_' . $visitor->cookies[SESSION_COOKIE];
    $data = (string) file_get_contents($file);
    file_put_contents($file, preg_replace_callback("/($field\\|i:)(\\d+)/", static fn ($match) => $match[1] . ($match[2] - $seconds), $data));
}

function clear_my_limits(): void
{
    foreach (['127.0.0.1', '0000000000000000'] as $ip) {
        foreach (array_keys(RATE_LIMITS) as $action) {
            rate_limit_clear($action, $ip);
        }
    }
}

function count_rows(string $table, int $userId): int
{
    return (int) run_query("SELECT COUNT(*) FROM $table WHERE user_id = ?", [$userId])->fetchColumn();
}

/** The newest saved email to this address. */
function newest_mail(string $to): string
{
    for ($try = 0; $try < 20; $try++) {
        $found = array_filter(array_diff(glob(APP_ROOT . '/storage/mail/*.txt') ?: [], $GLOBALS['oldMail']),
            static fn ($file) => str_starts_with((string) file_get_contents($file), "To: $to\n"));
        if ($found) {
            usort($found, static fn ($a, $b) => filemtime($a) <=> filemtime($b));
            $file = array_pop($found);
            $text = (string) file_get_contents($file);
            unlink($file);
            return $text;
        }
        usleep(100_000);
    }
    return '';
}

function link_in(string $mail): string
{
    return preg_match('~^https?://\S+token=[0-9a-f]{64}~m', $mail, $match) ? $match[0] : '';
}

$oldMail = glob(APP_ROOT . '/storage/mail/*.txt') ?: [];
$tag = 'test-' . bin2hex(random_bytes(4));
$password = 'correct horse battery';
$person = static fn (string $suffix, array $changes = []): array => $changes + [
    'full_name' => 'Test Person', 'username' => "$tag-$suffix", 'email' => "$tag-$suffix@example.com",
    'password' => $password, 'password_again' => $password, 'terms' => '1',
];
register_shutdown_function(static function () use ($tag): void {
    run_query('DELETE FROM users WHERE username LIKE ?', ["$tag-%"]);
    clear_my_limits();
});
clear_my_limits();

echo "Register\n";
$ana = new Visitor();
$ana->post(url('register'), $person('ana'));
check('a new account is created and logged in', $ana->status === 303 && $ana->location === dashboard_url() && $ana->loggedIn());
check('the dashboard greets the owner by name', $ana->has('Hello, Test Person'));
$row = find_account_by_login("$tag-ana");
$anaId = (int) $row['id'];
check('the password is stored only as a hash', !str_contains($row['password_hash'], $password) && password_get_info($row['password_hash'])['algo'] !== null);
check('an empty profile and settings are created', count_rows('portfolio_profiles', $anaId) === 1 && count_rows('portfolio_settings', $anaId) === 1);
check('a new portfolio is not published', (int) run_query('SELECT is_published FROM portfolio_settings WHERE user_id = ?', [$anaId])->fetchColumn() === 0);
$guest = new Visitor();
check('a used username is refused', $guest->post(url('register'), $person('ana', ['email' => "$tag-x@example.com"]))->status === 422 && $guest->has('This username is taken'));
check('a used email is refused, also in capitals', $guest->post(url('register'), $person('x', ['email' => strtoupper("$tag-ana@example.com")]))->status === 422 && $guest->has('already has an account'));
check('typed values stay after a mistake, passwords do not', $guest->has("$tag-x") && !$guest->has($password));
foreach ([
    'a reserved username' => [['username' => 'dashboard'], 'reserved'],
    'a username with a symbol' => [['username' => 'a_b_c'], 'lowercase letters'],
    'a double hyphen' => [['username' => 'a--b'], 'single hyphens'],
    'a 2 character username' => [['username' => 'ab'], 'at least 3'],
    'a wrong email' => [['email' => 'nobody'], 'full email address'],
    'a 9 character password' => [['password' => 'abcdefghi', 'password_again' => 'abcdefghi'], 'at least 10'],
    'different passwords' => [['password_again' => 'something else'], 'passwords are different'],
    'a password equal to the email' => [['password' => "$tag-y@example.com", 'password_again' => "$tag-y@example.com"], 'cannot be the same'],
    'no agreement to the terms' => [['terms' => null], 'Tick this box'],
    'an empty name' => [['full_name' => ' '], 'Enter your name'],
] as $label => [$change, $message]) {
    $guest->post(url('register'), $person('y', $change));
    check("refused: $label", $guest->status === 422 && $guest->has($message), (string) $guest->status);
}
$guest->post(url('register'), $person('y', ['full_name' => '<script>alert(1)</script>', 'terms' => null]));
check('script tags are shown as plain text', !str_contains($guest->body, '<script>alert'));
$long = str_repeat('a long passphrase ', 6);
$leo = new Visitor();
$leo->post(url('register'), $person('leo', ['password' => $long . 'one', 'password_again' => $long . 'one']));
$other = new Visitor();
check('every character of a long password counts', $leo->status === 303
    && $other->post(url('login'), ['login' => "$tag-leo", 'password' => $long . 'two'])->status === 422
    && $other->post(url('login'), ['login' => "$tag-leo", 'password' => $long . 'one'])->status === 303);

echo "\nLive username check\n";
$guest->get(url('register'));
$token = $guest->token();
$ask = static fn (string $name): array => (array) json_decode($guest->post(url('username-check'), ['username' => $name, '_csrf' => $token])->body, true);
check('a taken name', $ask("$tag-ana")['ok'] === false);
check('a free name', $ask("$tag-free")['ok'] === true);
check('a reserved name', $ask('admin')['ok'] === false);

echo "\nLog in and out\n";
$bo = new Visitor();
check('with a username', $bo->post(url('login'), ['login' => "$tag-ana", 'password' => $password])->status === 303 && $bo->loggedIn());
$before = $bo->cookies[SESSION_COOKIE];
check('with an email in capitals', (new Visitor())->post(url('login'), ['login' => strtoupper("$tag-ana@example.com"), 'password' => $password])->status === 303);
$fresh = new Visitor();
$fresh->get(url('login'));
$first = $fresh->cookies[SESSION_COOKIE];
$fresh->post(url('login'), ['login' => "$tag-ana", 'password' => $password]);
check('the session ID changes at login', $fresh->cookies[SESSION_COOKIE] !== $first);
$cookie = (new Visitor())->get(url('login'))->headers;
check('the cookie is HttpOnly and SameSite=Lax', (bool) preg_match('/^Set-Cookie: pp_session=.*HttpOnly.*SameSite=Lax/mi', $cookie));
$folder = parse_url(config('BASE_URL'), PHP_URL_PATH) . '/';
check('the cookie is limited to this app', (bool) preg_match('~^Set-Cookie: pp_session=.*path=' . preg_quote($folder, '~') . ';~mi', $cookie));
$made = new Visitor();
$made->cookies[SESSION_COOKIE] = str_repeat('a', 32);
$made->get(url('login'));
check('a made-up session ID is not accepted', $made->cookies[SESSION_COOKIE] !== str_repeat('a', 32));
check('private pages are not stored by the browser', str_contains(strtolower($bo->get(dashboard_url())->headers), 'no-store'));
$wrong = new Visitor();
$wrong->post(url('login'), ['login' => "$tag-ana", 'password' => 'wrong password']);
$unknown = new Visitor();
$unknown->post(url('login'), ['login' => "$tag-nobody", 'password' => 'wrong password']);
$clean = static fn (Visitor $visitor): string => preg_replace(['/value="[^"]*"/', '/nonce="[^"]*"/'], '', $visitor->body);
check('a wrong password and an unknown account look the same', $wrong->status === 422 && $unknown->status === 422 && $clean($wrong) === $clean($unknown));
$guest = new Visitor();
$guest->get(dashboard_url('settings'));
check('a guest is sent to log in', $guest->status === 303 && str_starts_with($guest->location, url('login')));
$loginPage = $guest->location;
$guest->get($loginPage);
$guest->post(url('login'), ['login' => "$tag-ana", 'password' => $password, 'next' => '/dashboard/settings.php', '_csrf' => $guest->token()]);
check('and returns to the page they wanted', $guest->location === dashboard_url('settings'), $guest->location);
$safe = true;
foreach (['https://evil.example', '//evil.example', '/\\evil.example', '/dashboard/../../x', "/dashboard/\r\nX: y"] as $next) {
    $safe = $safe && (new Visitor())->post(url('login'), ['login' => "$tag-ana", 'password' => $password, 'next' => $next])->location === dashboard_url();
}
check('but never to another website', $safe);
check('opening /logout does not log out', $bo->get(url('logout'))->status === 405 && $bo->loggedIn());
$bo->post(url('logout'), [], dashboard_url());
check('log out works', $bo->location === url('login') && !$bo->loggedIn());
$old = new Visitor();
$old->cookies[SESSION_COOKIE] = $before;
check('the old session cookie is useless afterwards', !$old->loggedIn());
check('logging out twice is not an error', $bo->post(url('logout'), ['_csrf' => 'x'])->status === 303);

echo "\nForms from other websites\n";
foreach (['login', 'register', 'forgot-password', 'reset-password', 'username-check'] as $route) {
    $attacker = new Visitor();
    $attacker->get(url('login'));
    $missing = $attacker->post(url($route), ['_csrf' => null])->status;
    $bad = $attacker->post(url($route), ['_csrf' => str_repeat('0', 64)])->status;
    check("$route refuses a missing or wrong token", $missing === 403 && $bad === 403, "$missing, $bad");
}
$refused = true;
foreach (['names', 'email', 'password', 'display', 'delete'] as $action) {
    $refused = $refused && $ana->post(dashboard_url('settings'), ['action' => $action, '_csrf' => 'wrong'])->status === 403;
}
check('every settings form refuses a wrong token', $refused);
check('logout refuses a wrong token', $ana->post(url('logout'), ['_csrf' => 'wrong'])->status === 403 && $ana->loggedIn());

echo "\nLimits\n";
clear_my_limits();
$guess = new Visitor();
$statuses = [];
for ($try = 1; $try <= 6; $try++) {
    $statuses[] = $guess->post(url('login'), ['login' => "$tag-leo", 'password' => "guess number $try"])->status;
}
check('5 wrong passwords, then blocked', $statuses === [422, 422, 422, 422, 422, 429], implode(' ', $statuses));
check('blocked even with the right password', $guess->post(url('login'), ['login' => "$tag-leo", 'password' => $long . 'one'])->status === 429);
$statuses = [];
for ($try = 1; $try <= 6; $try++) {
    $statuses[] = $guess->post(url('login'), ['login' => "$tag-ghost", 'password' => "guess number $try"])->status;
}
check('an unknown account is blocked the same way', $statuses === [422, 422, 422, 422, 422, 429], implode(' ', $statuses));
check('a lockout does not reveal which email belongs to a username', $guess->post(url('login'), ['login' => "$tag-leo@example.com", 'password' => 'x'])->status === 422);
run_query('UPDATE rate_limits SET window_started_at = ? WHERE action = ?', [gmdate('Y-m-d H:i:s', time() - 901), 'login-account']);
check('allowed again after 15 minutes', $guess->post(url('login'), ['login' => "$tag-leo", 'password' => $long . 'one'])->status === 303);
clear_my_limits();
for ($i = 0; $i < 20; $i++) {
    foreach (['127.0.0.1', '0000000000000000'] as $ip) {
        rate_limit('login-ip', $ip);
    }
}
check('one connection is blocked after 20 tries', (new Visitor())->post(url('login'), ['login' => "$tag-ana", 'password' => $password])->status === 429);
for ($i = 0; $i < 10; $i++) {
    foreach (['127.0.0.1', '0000000000000000'] as $ip) {
        rate_limit('register-ip', $ip);
        rate_limit('reset-ip', $ip);
    }
}
check('new accounts are limited per connection', (new Visitor())->post(url('register'), $person('z'))->status === 429 && !username_taken("$tag-z"));
check('reset requests are limited per connection', (new Visitor())->post(url('forgot-password'), ['email' => "$tag-ana@example.com"])->status === 429);
clear_my_limits();

echo "\nSession expiry\n";
$idle = new Visitor();
$idle->post(url('login'), ['login' => "$tag-ana", 'password' => $password]);
$idle->loggedIn();
age_session($idle, 'seen_at', 29 * 60);
check('29 minutes without a click: still logged in', $idle->loggedIn());
age_session($idle, 'seen_at', 31 * 60);
check('31 minutes without a click: logged out', !$idle->loggedIn());
check('and the login page says why', $idle->get(url('login'))->has('You were logged out'));
$busy = new Visitor();
$busy->post(url('login'), ['login' => "$tag-ana", 'password' => $password]);
$busy->loggedIn();
age_session($busy, 'started_at', 12 * 3600 + 60);
check('12 hours in total: logged out, even when active', !$busy->loggedIn());

echo "\nRemember me\n";
$home = new Visitor();
$home->post(url('login'), ['login' => "$tag-ana", 'password' => $password, 'remember' => '1']);
$copy = $home->cookies[REMEMBER_COOKIE] ?? '';
check('sets a cookie only when asked', $copy !== '' && !isset($fresh->cookies[REMEMBER_COOKIE]));
$stored = (string) run_query('SELECT validator_hash FROM remember_tokens WHERE user_id = ?', [$anaId])->fetchColumn();
check('the database keeps only a hash of it', !str_contains($copy, $stored) && $stored === hash('sha256', explode(':', $copy)[1]));
unset($home->cookies[SESSION_COOKIE]);
check('logs in again after the browser was closed', $home->loggedIn());
check('and the cookie is replaced', $home->cookies[REMEMBER_COOKIE] !== $copy);
$thief = new Visitor();
$thief->cookies[REMEMBER_COOKIE] = $copy;
check('a copy of the old cookie does not work', !$thief->loggedIn());
$thief->cookies[REMEMBER_COOKIE] = explode(':', $home->cookies[REMEMBER_COOKIE])[0] . ':' . str_repeat('0', 64);
check('a guessed cookie fails and cancels all remembered browsers', !$thief->loggedIn() && count_rows('remember_tokens', $anaId) === 0);
$home->post(url('logout'), [], dashboard_url());
$home->post(url('login'), ['login' => "$tag-ana", 'password' => $password, 'remember' => '1']);
$copy = $home->cookies[REMEMBER_COOKIE];
$home->post(url('logout'), [], dashboard_url());
$thief->cookies = [REMEMBER_COOKIE => $copy];
check('logging out forgets this browser', !isset($home->cookies[REMEMBER_COOKIE]) && !$thief->loggedIn());
$home->post(url('login'), ['login' => "$tag-ana", 'password' => $password, 'remember' => '1']);
run_query('UPDATE remember_tokens SET expires_at = ? WHERE user_id = ?', [gmdate('Y-m-d H:i:s', time() - 1), $anaId]);
unset($home->cookies[SESSION_COOKIE]);
check('stops after 30 days', !$home->loggedIn());

echo "\nPassword reset\n";
clear_my_limits();
$known = new Visitor();
$known->post(url('forgot-password'), ['email' => "$tag-ana@example.com"]);
$unknown = new Visitor();
$unknown->post(url('forgot-password'), ['email' => "$tag-nobody@example.com"]);
check('known and unknown addresses get the same answer', $known->status === 303 && $known->location === $unknown->location
    && $clean($known->get($known->location)) === $clean($unknown->get($unknown->location)) && $known->has('Check your email'));
$link = link_in(newest_mail("$tag-ana@example.com"));
check('a link is emailed, built from BASE_URL', str_starts_with($link, url('reset-password')), $link);
check('an unknown address gets no email', !array_filter(array_diff(glob(APP_ROOT . '/storage/mail/*.txt') ?: [], $oldMail), static fn ($file) => str_contains((string) file_get_contents($file), 'nobody')));
$secret = substr($link, -64);
check('the database keeps only a hash of the link', (string) run_query('SELECT token_hash FROM password_resets WHERE user_id = ?', [$anaId])->fetchColumn() === hash('sha256', $secret));
$device = new Visitor();
$device->post(url('login'), ['login' => "$tag-ana", 'password' => $password, 'remember' => '1']);
$new = 'a brand new password';
$reset = new Visitor();
check('the link opens the form', $reset->get($link)->status === 200 && str_contains($reset->headers, 'no-referrer'));
$weak = $reset->post(url('reset-password'), ['token' => $secret, 'password' => 'short', 'password_again' => 'short'], $link);
check('a weak password does not use up the link', $weak->status === 422 && $reset->get($link)->status === 200);
$reset->post(url('reset-password'), ['token' => $secret, 'password' => $new, 'password_again' => $new], $link);
check('the new password is saved', $reset->status === 303 && $reset->location === url('login'));
check('the link works once and then fails', $reset->get($link)->status === 410 && $reset->has('no longer works'));
check('sending the used link again changes nothing', $reset->post(url('reset-password'), ['token' => $secret, 'password' => 'yet another one', 'password_again' => 'yet another one'], url('login'))->status === 410);
check('other devices are logged out', !$device->loggedIn() && count_rows('remember_tokens', $anaId) === 0);
check('the old password no longer works', (new Visitor())->post(url('login'), ['login' => "$tag-ana", 'password' => $password])->status === 422);
check('the new password works', $ana->post(url('login'), ['login' => "$tag-ana", 'password' => $new])->status === 303);
(new Visitor())->post(url('forgot-password'), ['email' => "$tag-ana@example.com"]);
$late = link_in(newest_mail("$tag-ana@example.com"));
run_query('UPDATE password_resets SET expires_at = ? WHERE user_id = ?', [gmdate('Y-m-d H:i:s', time() - 1), $anaId]);
check('an expired link fails', $late !== '' && $reset->get($late)->status === 410);
(new Visitor())->post(url('forgot-password'), ['email' => "$tag-ana@example.com"]);
$third = link_in(newest_mail("$tag-ana@example.com"));
check('a newer request replaces the older link', $third !== '' && $reset->get($third)->status === 200);
$fourth = (new Visitor())->post(url('forgot-password'), ['email' => "$tag-ana@example.com"]);
check('the 4th request in an hour sends nothing, with the same answer', $fourth->location === url('forgot-password', [], ['sent' => 1]) && $reset->get($third)->status === 200 && newest_mail("$tag-ana@example.com") === '');

echo "\nSettings\n";
$settings = dashboard_url('settings');
check('a taken username is refused', $ana->post($settings, ['action' => 'names', 'full_name' => 'Ana', 'username' => "$tag-leo"])->status === 422 && $ana->has('This username is taken'));
$ana->post($settings, ['action' => 'names', 'full_name' => 'Ana Reyes', 'username' => "$tag-ana2", 'user_id' => '1', 'id' => '1']);
check('name and username are saved', $ana->status === 303 && $ana->get($settings)->has('Ana Reyes') && $ana->has("$tag-ana2"));
check('a confirmation is shown once', $ana->has('Name and username saved') && !$ana->get($settings)->has('Name and username saved'));
check('a user ID in the form is ignored', (int) find_account_by_login("$tag-ana2")['id'] === $anaId && find_account_by_login("$tag-leo")['full_name'] === 'Test Person');
check('email needs the current password', $ana->post($settings, ['action' => 'email', 'email' => "$tag-new@example.com", 'current_password' => 'wrong'])->status === 422 && !email_taken("$tag-new@example.com"));
check('a taken email is refused', $ana->post($settings, ['action' => 'email', 'email' => "$tag-leo@example.com", 'current_password' => $new])->status === 422);
$ana->post($settings, ['action' => 'email', 'email' => "$tag-new@example.com", 'current_password' => $new]);
check('email is saved', $ana->status === 303 && email_taken("$tag-new@example.com"));
check('a reset link sent to the old address stops working', $reset->get($third)->status === 410);
check('password needs the current one', $ana->post($settings, ['action' => 'password', 'current_password' => 'wrong', 'password' => 'one more password', 'password_again' => 'one more password'])->status === 422);
$device->post(url('login'), ['login' => "$tag-ana2", 'password' => $new, 'remember' => '1']);
$before = $ana->cookies[SESSION_COOKIE];
$ana->post($settings, ['action' => 'password', 'current_password' => $new, 'password' => 'one more password', 'password_again' => 'one more password']);
check('password is changed and this browser stays logged in', $ana->status === 303 && $ana->loggedIn());
check('with a new session ID', $ana->cookies[SESSION_COOKIE] !== $before);
check('other devices are logged out', !$device->loggedIn());
$ana->post($settings, ['action' => 'display', 'scheme' => 'dark']);
check('dark display is remembered', $ana->get($settings)->has('data-theme="dark-minimalist"'));
check('an unknown display value is refused', $ana->post($settings, ['action' => 'display', 'scheme' => 'x"><script>'])->status === 422);
check('an unknown action is refused', $ana->post($settings, ['action' => 'make-admin'])->status === 404);
$statuses = [];
for ($try = 1; $try <= 6; $try++) {
    $ana->post($settings, ['action' => 'delete', 'confirm_username' => "$tag-ana2", 'current_password' => "guess $try"]);
    $statuses[] = $ana->has('Too many attempts');
}
check('guessing the current password is limited', $statuses === [false, false, false, false, false, true]);
rate_limit_clear('confirm-password', "user:$anaId");

echo "\nDelete account\n";
check('opening the page deletes nothing', $ana->get(dashboard_url('settings', ['delete' => 1]))->status === 200 && find_account($anaId) !== null);
check('needs the username typed', $ana->post($settings, ['action' => 'delete', 'confirm_username' => 'x', 'current_password' => 'one more password'])->status === 422 && find_account($anaId) !== null);
$device->post(url('login'), ['login' => "$tag-ana2", 'password' => 'one more password', 'remember' => '1']);
$ana->post($settings, ['action' => 'delete', 'confirm_username' => "$tag-ana2", 'current_password' => 'one more password']);
check('the account is gone', $ana->status === 303 && find_account($anaId) === null);
$left = 0;
foreach (run_query("SELECT TABLE_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND COLUMN_NAME = 'user_id'")->fetchAll(PDO::FETCH_COLUMN) as $table) {
    $left += count_rows($table, $anaId);
}
check('nothing of it is left in any table', $left === 0, "$left rows");
check('every device is logged out', !$ana->loggedIn() && !$device->loggedIn());
check('other accounts are untouched', $leo->loggedIn());

echo "\n$passed passed, $failed failed\n";
exit($failed === 0 ? 0 : 1);
