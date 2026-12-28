<?php
declare(strict_types=1);

/** The settings page. Every change applies to $user, who comes from the session. */

function page_settings(): void
{
    $user = require_login();
    $id = (int) $user['id'];
    $form = '';
    $errors = [];
    $values = ['full_name' => $user['full_name'], 'username' => $user['username'], 'email' => $user['email']];
    $settings = find_settings($id);
    $values += ['is_discoverable' => (bool) $settings['is_discoverable'], 'seo_title' => (string) $settings['seo_title'], 'seo_description' => (string) $settings['seo_description']];
    $status = 200;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        $form = input('action');
        $values = match ($form) {
            'names' => ['full_name' => input_line('full_name'), 'username' => strtolower(input_line('username'))] + $values,
            'email' => ['email' => strtolower(input_line('email'))] + $values,
            'discovery' => ['is_discoverable' => input_checked('is_discoverable')] + $values,
            'search' => ['seo_title' => input_line('seo_title'), 'seo_description' => input_line('seo_description')] + $values,
            default => $values,
        };
        $errors = match ($form) {
            'names' => save_names($user, $values),
            'email' => save_email($user, $values['email']),
            'password' => save_password($user),
            'display' => save_display(),
            'discovery' => save_discovery($id, $values['is_discoverable']),
            'search' => save_search_text($id, $values),
            'export' => send_export($user),
            'delete' => save_delete($user),
            default => not_found(),
        };
        // The functions above redirect when they succeed.
        $status = 422;
    }

    show_page('dashboard/settings', ['title' => 'Settings', 'user' => $user, 'form' => $form, 'errors' => $errors, 'values' => $values, 'isPublished' => (bool) $settings['is_published'],
        'deleting' => $form === 'delete' || isset($_GET['delete']), 'scripts' => ['form', 'username-check']], $status, 'dashboard');
}

/** Sensitive changes need the current password. Guessing it is limited too. */
function check_current_password(array $user): ?string
{
    if ($wait = rate_limit('confirm-password', 'user:' . $user['id'])) {
        return 'Too many attempts. Try again in ' . wait_text($wait) . '.';
    }
    if (!password_matches(input('current_password'), $user['password_hash'])) {
        return 'This is not your current password. Try again.';
    }
    rate_limit_clear('confirm-password', 'user:' . $user['id']);
    return null;
}

function save_names(array $user, array $values): array
{
    $id = (int) $user['id'];
    $errors = array_filter([
        'full_name' => check_full_name($values['full_name']),
        'username' => $values['username'] === $user['username'] ? null : check_username($values['username']),
    ]);
    if ($errors) {
        return $errors;
    }
    $taken = ['username' => 'This username is taken. Try adding a word or a number.'];
    if (username_taken($values['username'], $id)) {
        return $taken;
    }
    try {
        update_names($id, $values['full_name'], $values['username']);
    } catch (PDOException $error) {
        if (is_duplicate($error)) {
            return $taken;
        }
        throw $error;
    }
    if ($values['username'] !== $user['username']) {
        add_activity($id, 'account.username_changed', $values['username']);
    }
    flash('Name and username saved');
    redirect(dashboard_url('settings'));
}

function save_email(array $user, string $email): array
{
    $id = (int) $user['id'];
    $errors = array_filter(['email' => check_email($email), 'current_password' => check_current_password($user)]);
    if ($errors) {
        return $errors;
    }
    $taken = ['email' => 'Another account uses this email. Choose a different one.'];
    if (email_taken($email, $id)) {
        return $taken;
    }
    try {
        update_email($id, $email);
    } catch (PDOException $error) {
        if (is_duplicate($error)) {
            return $taken;
        }
        throw $error;
    }
    add_activity($id, 'account.email_changed');
    flash('Email saved');
    redirect(dashboard_url('settings'));
}

function save_password(array $user): array
{
    $id = (int) $user['id'];
    $password = input('password');
    $errors = array_filter([
        'current_password' => check_current_password($user),
        'password' => check_new_password($password, [$user['full_name'], $user['username'], $user['email']]),
        'password_again' => $password === input('password_again') ? null : 'The two passwords are different. Type the same one twice.',
    ]);
    if ($errors) {
        return $errors;
    }
    $remembered = remember_cookie() !== null;
    update_password($id, make_password_hash($password));
    // Every session just ended, so this browser gets a new one.
    log_in(find_account($id));
    if ($remembered) {
        remember_this_browser($id);
    }
    flash('Password changed. Other devices are logged out.');
    redirect(dashboard_url('settings'));
}

function save_display(): array
{
    $scheme = input('scheme');
    if (!in_array($scheme, ['system', 'light', 'dark'], true)) {
        return ['scheme' => 'Choose one of the options in the list.'];
    }
    setcookie('pp_scheme', $scheme, cookie_options(time() + 365 * 86400));
    flash('Display saved');
    redirect(dashboard_url('settings'));
}

/** Publishing makes the address work. This second switch decides whether search engines may list it. */
function save_discovery(int $userId, bool $on): array
{
    set_discoverable($userId, $on);
    flash($on ? 'Search engines may list your portfolio' : 'Search engines are asked not to list your portfolio');
    redirect(dashboard_url('settings') . '#discovery');
}

function save_search_text(int $userId, array $values): array
{
    $errors = array_filter(['seo_title' => check_length($values['seo_title'], 70), 'seo_description' => check_length($values['seo_description'], 160)]);
    if ($errors) {
        return $errors;
    }
    set_search_text($userId, blank_to_null($values['seo_title']), blank_to_null($values['seo_description']));
    flash('Search result saved');
    redirect(dashboard_url('settings') . '#search');
}

/** Sends everything stored about the owner as one file. Passwords and login codes are left out. */
function send_export(array $user): never
{
    require APP_ROOT . '/app/repositories/export.php';
    $json = json_encode(export_account((int) $user['id']), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
    add_activity((int) $user['id'], 'account.exported');
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="portfolio-data-' . $user['username'] . '-' . gmdate('Y-m-d') . '.json"');
    echo $json;
    exit;
}

function save_delete(array $user): array
{
    $errors = array_filter([
        'confirm_username' => strtolower(input_line('confirm_username')) === $user['username'] ? null : "Type {$user['username']} to confirm.",
        'current_password' => check_current_password($user),
    ]);
    if ($errors) {
        return $errors;
    }
    $files = all_files((int) $user['id']);
    delete_account((int) $user['id']);
    remove_stored($files);
    log_out();
    flash('Your account and everything in it is deleted');
    redirect(url('home'));
}
