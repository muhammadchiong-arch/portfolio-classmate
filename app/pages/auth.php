<?php
declare(strict_types=1);

/** Register, log in, log out, and reset a password. */

function page_register(): void
{
    require_guest();
    $values = ['full_name' => '', 'username' => '', 'email' => '', 'terms' => false];
    $errors = [];
    $status = 200;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        $values = [
            'full_name' => input_line('full_name'),
            'username' => strtolower(input_line('username')),
            'email' => strtolower(input_line('email')),
            'terms' => input_checked('terms'),
        ];
        $password = input('password');
        $errors = array_filter([
            'full_name' => check_full_name($values['full_name']),
            'username' => check_username($values['username']),
            'email' => check_email($values['email']),
            'password' => check_new_password($password, [$values['full_name'], $values['username'], $values['email']]),
            'password_again' => $password === input('password_again') ? null : 'The two passwords are different. Type the same one twice.',
            'terms' => $values['terms'] ? null : 'Tick this box to create your account.',
        ]);

        if (!$errors) {
            if ($wait = rate_limit('register-ip', client_ip())) {
                $status = 429;
                $errors[] = 'Too many new accounts from this connection. Try again in ' . wait_text($wait) . '.';
            } else {
                $errors = taken_errors($values['username'], $values['email']);
            }
        }
        if (!$errors) {
            try {
                log_in(create_account($values['full_name'], $values['username'], $values['email'], make_password_hash($password)));
                flash('Your account is ready');
                redirect(dashboard_url());
            } catch (PDOException $error) {
                // Two people can choose the same name in the same second. The database decides.
                if (!is_duplicate($error)) {
                    throw $error;
                }
                $errors = taken_errors($values['username'], $values['email']);
            }
        }
        $status = $status === 200 ? 422 : $status;
    }

    show_page('register', ['title' => 'Create an account', 'description' => 'Create a free account and build your own portfolio with ' . config('APP_NAME') . '.', 'canonical' => url('register'), 'values' => $values, 'errors' => $errors, 'scripts' => ['form', 'username-check']], $status);
}

function taken_errors(string $username, string $email, int $exceptUserId = 0): array
{
    return array_filter([
        'username' => username_taken($username, $exceptUserId) ? 'This username is taken. Try adding a word or a number.' : null,
        'email' => email_taken($email, $exceptUserId) ? 'This email already has an account. Log in instead, or use a different one.' : null,
    ]);
}

/** Answers the live check beside the username box. */
function page_username_check(): void
{
    verify_csrf();
    $userId = (int) (current_user()['id'] ?? 0);
    session_write_close(); // Lets the next check start without waiting for this one.
    header('Content-Type: application/json');

    if (rate_limit('username-ip', client_ip())) {
        http_response_code(429);
        echo json_encode(['ok' => null, 'message' => '']);
        return;
    }
    $username = strtolower(input_line('username'));
    $problem = check_username($username)
        ?? (username_taken($username, $userId) ? 'This username is taken. Try adding a word or a number.' : null);
    echo json_encode(['ok' => $problem === null, 'message' => $problem ?? 'This username is available.']);
}

function page_login(): void
{
    require_guest();
    $next = safe_next(is_string($_GET['next'] ?? null) ? $_GET['next'] : '');
    $login = '';
    $remember = false;
    $problem = null;
    $status = 200;

    // Say why a working person suddenly sees the login page.
    $expired = !empty($_SESSION['expired']);
    unset($_SESSION['expired']);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        $next = safe_next(input('next'));
        $login = strtolower(input_line('login'));
        $remember = input_checked('remember');
        $account = $login === '' ? null : find_account_by_login($login);
        $accountKey = login_limit_key($account, $login);
        $wait = max(rate_limit('login-account', $accountKey), rate_limit('login-ip', client_ip()));

        if ($wait) {
            $status = 429;
            $problem = 'Too many attempts. Try again in ' . wait_text($wait) . ', or reset your password.';
        } elseif (password_matches(input('password'), $account['password_hash'] ?? null)) {
            rate_limit_clear('login-account', $accountKey);
            rate_limit_forgive('login-ip', client_ip());
            if (password_needs_rehash($account['password_hash'], PASSWORD_DEFAULT)) {
                refresh_password_hash((int) $account['id'], make_password_hash(input('password')));
            }
            log_in($account);
            if ($remember) {
                remember_this_browser((int) $account['id']);
            }
            redirect($next === '' ? dashboard_url() : config('BASE_URL') . $next);
        } else {
            $status = 422;
            $problem = 'The username, email, or password is not right. Check them and try again.';
        }
    }

    show_page('login', ['title' => 'Log in', 'description' => 'Log in to edit your portfolio on ' . config('APP_NAME') . '.', 'canonical' => url('login'), 'login' => $login, 'remember' => $remember, 'next' => $next,
        'problem' => $problem, 'expired' => $expired, 'scripts' => ['form']], $status);
}

/**
 * Email and username are counted apart. With one shared counter, a lockout on
 * the username would confirm which private email address belongs to it.
 */
function login_limit_key(?array $account, string $login): string
{
    $kind = str_contains($login, '@') ? 'email' : 'username';
    return $account ? "user:{$account['id']}:$kind" : "name:$login";
}

function page_logout(): void
{
    if (!current_user()) {
        redirect(url('login')); // Already logged out, for example in another tab.
    }
    verify_csrf();
    log_out();
    flash('You are logged out');
    redirect(url('login'));
}

function page_forgot_password(): void
{
    $email = '';
    $error = null;
    $status = 200;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        $email = strtolower(input_line('email'));
        if ($error = check_email($email)) {
            $status = 422;
        } elseif ($wait = rate_limit('reset-ip', client_ip())) {
            $status = 429;
            $error = 'Too many requests from this connection. Try again in ' . wait_text($wait) . '.';
        } else {
            $_SESSION['reset_sent'] = true;
            // Everything that differs between known and unknown addresses happens after the answer.
            redirect_then(url('forgot-password', [], ['sent' => 1]), static fn () => send_reset_link($email));
        }
    }

    $sent = false;
    if (isset($_GET['sent'], $_COOKIE[SESSION_COOKIE])) {
        start_session();
        $sent = !empty($_SESSION['reset_sent']);
    }
    show_page('forgot-password', ['title' => 'Reset your password', 'email' => $email, 'error' => $error,
        'sent' => $sent, 'scripts' => ['form']], $status);
}

function send_reset_link(string $email): void
{
    $account = find_account_by_login($email);
    if (!$account || rate_limit('reset-email', 'user:' . $account['id'])) {
        return;
    }
    $token = bin2hex(random_bytes(32));
    add_password_reset((int) $account['id'], hash('sha256', $token), time() + 30 * 60);
    $app = config('APP_NAME');
    send_mail($account['email'], "Reset your $app password", implode("\n\n", [
        "Hello {$account['full_name']},",
        "Someone asked to reset the password of your $app account. Open this link to choose a new one:",
        url('reset-password', [], ['token' => $token]),
        'The link works once and stops working after 30 minutes.',
        'If this was not you, ignore this email. Your password has not changed.',
    ]));
}

function page_reset_password(): void
{
    // Keeps the secret link out of the address that other sites receive.
    header('Referrer-Policy: no-referrer');
    $isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
    if ($isPost) {
        verify_csrf();
    }
    $token = $isPost ? input('token') : ($_GET['token'] ?? '');
    $token = is_string($token) && preg_match('/\A[0-9a-f]{64}\z/', $token) ? $token : '';
    $hash = hash('sha256', $token);
    $reset = $token === '' ? null : find_password_reset($hash);
    $account = $reset ? find_account((int) $reset['user_id']) : null;
    $errors = [];

    if ($account && $isPost) {
        $password = input('password');
        $errors = array_filter([
            'password' => check_new_password($password, [$account['full_name'], $account['username'], $account['email']]),
            'password_again' => $password === input('password_again') ? null : 'The two passwords are different. Type the same one twice.',
        ]);
        if (!$errors) {
            if (use_password_reset($hash)) {
                update_password((int) $account['id'], make_password_hash($password));
                rate_limit_clear('login-account', login_limit_key($account, $account['email']));
                rate_limit_clear('login-account', login_limit_key($account, $account['username']));
                log_out();
                flash('Your password is changed. Log in with the new one.');
                redirect(url('login'));
            }
            $account = null;
        }
    }

    show_page('reset-password', ['title' => 'Choose a new password', 'token' => $token, 'valid' => $account !== null,
        'errors' => $errors, 'noindex' => true, 'scripts' => ['form']], $account === null ? 410 : ($errors ? 422 : 200));
}
