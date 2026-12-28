<?php
declare(strict_types=1);

/** Profile, files and social links. Everything belongs to $user, who comes from the session. */

const PROFILE_FILE_TEXT = [
    'photo' => ['Photo', 'A picture of you. Square works best.', 'user'],
    'logo' => ['Logo', 'Shown instead of your name at the top of your portfolio.', 'image'],
    'resume' => ['Resume', 'Visitors can download it once you make it public. Check it for a home address or phone number first.', 'file-pdf'],
];

function page_profile(): void
{
    $user = require_login();
    $userId = (int) $user['id'];
    $here = dashboard_url('profile');
    $profile = find_profile($userId);
    $values = $profile;
    $form = '';
    $errors = [];
    $link = null;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        $form = input('action');
        switch ($form) {
            case 'save':
                [$values, $errors] = read_profile($values);
                if (!$errors) {
                    update_profile($userId, $values);
                    flash('Profile saved');
                    redirect($here);
                }
                break;
            case 'upload':
                $kind = profile_file_kind(input('kind'));
                $errors = [$kind => save_profile_file($userId, $kind)];
                break;
            case 'remove':
                $kind = profile_file_kind(input('kind'));
                remove_stored(set_profile_file($userId, $kind, null));
                flash(PROFILE_FILE_TEXT[$kind][0] . ' removed');
                redirect("$here#$kind");
            case 'resume-show':
            case 'resume-hide':
                $public = $form === 'resume-show';
                set_resume_public($userId, $public);
                flash($public ? 'Resume is public' : 'Resume is hidden', 'success',
                    ['url' => $here, 'fields' => ['action' => $public ? 'resume-hide' : 'resume-show']]);
                redirect("$here#resume");
            default:
                [$link, $errors] = change_social_link($userId, $form);
        }
    } elseif (isset($_GET['link'])) {
        $link = $_GET['link'] === 'new'
            ? ['id' => null, 'platform' => 'github', 'label' => '', 'url' => '', 'is_visible' => 0]
            : (find_social_link($userId, record_id($_GET['link'])) ?? not_found());
    } elseif (isset($_GET['remove'])) {
        $kind = profile_file_kind($_GET['remove']);
        $name = strtolower(PROFILE_FILE_TEXT[$kind][0]);
        show_delete_page("Remove your $name?", 'This deletes the file for good.', $here, ['action' => 'remove', 'kind' => $kind],
            "Remove $name", "$here#$kind", 'profile');
    } elseif (isset($_GET['delete-link'])) {
        $row = find_social_link($userId, record_id($_GET['delete-link'])) ?? not_found();
        show_delete_page('Delete this link?', 'This removes ' . $row['url'] . ' from your profile for good.', $here,
            ['action' => 'link-delete', 'id' => $row['id']], 'Delete link', "$here#links", 'profile');
    }

    show_page('dashboard/profile', ['title' => 'Profile', 'profile' => $profile, 'values' => $values, 'form' => $form, 'errors' => array_filter($errors),
        'links' => social_links($userId), 'link' => $link, 'isPublished' => (bool) find_settings($userId)['is_published'],
        'scripts' => ['form', 'reorder']], array_filter($errors) ? 422 : 200, 'dashboard');
}

function profile_file_kind(mixed $kind): string
{
    return is_string($kind) && isset(PROFILE_FILE_TEXT[$kind]) ? $kind : not_found();
}

function read_profile(array $values): array
{
    foreach (['full_name', 'professional_title', 'contact_email', 'phone', 'location', 'availability'] as $name) {
        $values[$name] = input_line($name);
    }
    $values['intro'] = input_line('intro');
    $values['bio'] = input_text('bio');
    foreach (['show_email', 'show_phone', 'show_location', 'show_availability'] as $name) {
        $values[$name] = input_checked($name);
    }
    return [$values, array_filter([
        'full_name' => check_full_name($values['full_name']),
        'professional_title' => check_length($values['professional_title'], 150),
        'intro' => check_length($values['intro'], 160),
        'bio' => check_length($values['bio'], 5000),
        'availability' => check_length($values['availability'], 150),
        'contact_email' => $values['contact_email'] === '' ? null : check_email($values['contact_email']),
        'phone' => check_length($values['phone'], 40),
        'location' => check_length($values['location'], 150),
    ])];
}

/** Saves an uploaded photo, logo or resume. Returns the problem, if there is one. */
function save_profile_file(int $userId, string $kind): ?string
{
    $file = uploaded_files($kind)[0] ?? null;
    if (!$file) {
        return 'Choose a file first.';
    }
    if ($wait = rate_limit('upload', "user:$userId")) {
        return 'Too many uploads. Try again in ' . wait_text($wait) . '.';
    }
    try {
        $stored = $kind === 'resume' ? store_pdf($file) : store_image($file);
    } catch (UploadException $problem) {
        return $problem->getMessage();
    }
    try {
        $old = set_profile_file($userId, $kind, $stored);
    } catch (Throwable $error) {
        remove_stored([$stored]);
        throw $error;
    }
    remove_stored($old);
    flash(PROFILE_FILE_TEXT[$kind][0] . ' uploaded');
    redirect(dashboard_url('profile') . "#$kind");
}

/** Adds, edits, moves, shows, hides or deletes a social link. Returns [link, errors] when the form has mistakes. */
function change_social_link(int $userId, string $action): array
{
    $here = dashboard_url('profile');
    if ($action === 'link-save') {
        $id = input('id') === '' ? null : record_id(input('id'));
        if ($id !== null) {
            find_social_link($userId, $id) ?? not_found();
        }
        $link = ['id' => $id, 'platform' => input('platform'), 'label' => input_line('label'), 'url' => tidy_url(input_line('url')), 'is_visible' => input_checked('is_visible')];
        $errors = array_filter([
            'platform' => isset(SOCIAL_PLATFORMS[$link['platform']]) ? null : 'Choose one of the options in the list.',
            'label' => $link['platform'] === 'custom' && $link['label'] === '' ? 'Name this link, so visitors know where it goes.' : check_length($link['label'], 150),
            'url' => $link['url'] === '' ? 'Enter the address of your page.' : check_url($link['url']),
        ]);
        if ($errors) {
            return [$link, $errors];
        }
        if ($id === null && count(ordered_ids('social_links', $userId)) >= 20) {
            return [$link, ['url' => 'You have 20 links, which is the limit. Delete one first.']];
        }
        save_social_link($userId, $id, $link);
        flash('Link saved');
        redirect("$here#links");
    }

    if ($action === 'link-order') {
        reorder_and_redirect('social_links', $userId, 'link-order', $here, 'links');
    }

    $id = record_id(input('id'));
    find_social_link($userId, $id) ?? not_found();
    switch ($action) {
        case 'link-up':
        case 'link-down':
            move_and_redirect('social_links', $userId, $id, substr($action, 5), 'link-order', $here, "link-$id");
        case 'link-show':
        case 'link-hide':
            $visible = $action === 'link-show';
            set_social_link_visible($userId, $id, $visible);
            flash($visible ? 'Link is public' : 'Link is hidden', 'success', ['url' => $here, 'fields' => ['action' => $visible ? 'link-hide' : 'link-show', 'id' => $id]]);
            redirect("$here#link-$id");
        case 'link-delete':
            delete_social_link($userId, $id);
            flash('Link deleted');
            redirect("$here#links");
    }
    not_found();
}

