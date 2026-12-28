<?php
declare(strict_types=1);

/** An owner's public pages: the portfolio, all projects, one project, and the contact form. */

/** Every section, in its normal order. Contact is always there, because the form always works. */
const PORTFOLIO_SECTIONS = [
    'projects' => 'Projects', 'about' => 'About', 'experience' => 'Experience', 'education' => 'Education',
    'skills' => 'Skills', 'services' => 'Services', 'contact' => 'Contact',
];
const PROJECTS_PER_PAGE = 12;
const MESSAGE_MIN = 10;
const MESSAGE_MAX = 3000;

function page_portfolio(array $params): void
{
    $data = open_portfolio($params['username']);
    csrf_token(); // Starts the session, which also remembers a message that was just sent.
    $sent = ($_SESSION['message_sent'] ?? 0) === $data['userId'];
    unset($_SESSION['message_sent']);
    show_portfolio($data, ['sent' => $sent], 200);
}

function page_projects_public(array $params): void
{
    $data = open_portfolio($params['username']);
    $page = $_GET['page'] ?? '1';
    $pages = (int) ceil($data['projectCount'] / PROJECTS_PER_PAGE);
    if (!is_string($page) || !preg_match('/\A[1-9][0-9]{0,3}\z/', $page) || $page > $pages) {
        not_found();
    }
    $page = (int) $page;
    $name = $data['owner']['full_name'];
    show_page('portfolio-projects', [
        'title' => ($page > 1 ? "Projects, page $page" : 'Projects') . " - $name",
        'description' => short_text("All projects by $name" . ($data['owner']['professional_title'] ? ", {$data['owner']['professional_title']}" : '') . ($page > 1 ? ", page $page" : '') . '.'),
        'canonical' => url('projects', ['username' => $params['username']], $page > 1 ? ['page' => $page] : []),
        'projects' => public_projects($data['userId'], $data['preview'], PROJECTS_PER_PAGE, ($page - 1) * PROJECTS_PER_PAGE),
        'page' => $page, 'pages' => $pages, 'here' => 'projects',
    ] + $data, 200, 'portfolio');
}

function page_project(array $params): void
{
    $data = open_portfolio($params['username']);
    $project = $data['preview'] ? find_project_by_slug($data['userId'], $params['slug']) : find_public_project($params['username'], $params['slug']);
    if (!$project) {
        not_found();
    }
    show_page('project', [
        'title' => "{$project['title']} - {$data['owner']['full_name']}",
        'description' => short_text($project['short_description']),
        'canonical' => url('project', $params),
        'shareImage' => media_url($project['cover_public_id']),
        'project' => $project,
        'links' => project_links($data['userId'], (int) $project['id']),
        'images' => gallery($data['userId'], (int) $project['id']),
        'editUrl' => dashboard_url('project-edit', ['id' => $project['id']]),
        'here' => 'projects',
    ] + $data, 200, 'portfolio');
}

/** The contact form. The message is stored first and emailed after the visitor has their answer. */
function page_contact(array $params): void
{
    $data = open_portfolio($params['username'], false);
    $here = url('portfolio', $params) . '#contact';
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        // Someone reloaded or shared the address that a form error was shown on.
        redirect($here);
    }
    $owner = $data['owner']['full_name'];
    $values = ['name' => input_line('name'), 'email' => input_line('email'), 'subject' => input_line('subject'), 'message' => input_text('message')];
    $errors = array_filter([
        'name' => check_required($values['name'], 100, 'Enter your name.'),
        'email' => check_email($values['email']),
        'subject' => check_length($values['subject'], 150),
        'message' => mb_strlen($values['message']) < MESSAGE_MIN ? 'Write at least ' . MESSAGE_MIN . " characters, so $owner knows what you need." : check_length($values['message'], MESSAGE_MAX),
    ]);
    $status = 422;
    try {
        verify_csrf();
    } catch (HttpException $error) {
        if ($error->status !== 403) {
            throw $error;
        }
        $errors['form'] = 'This page was open for a long time, so nothing was sent. Your text is still here: send it again. If this keeps happening, allow cookies for this site.';
        $status = 403;
    }
    if (!$errors && input('leave_empty') !== '') {
        // People cannot see this field. Programs that fill in every field can.
        $errors['form'] = 'This looked like an automatic message, so it was not sent. Your text is still here: send it again.';
    }
    if (!$errors) {
        $wait = rate_limit('contact-ip', client_ip());
        $busy = $wait ? 0 : rate_limit('contact-owner', "user:{$data['userId']}");
        if ($wait || $busy) {
            $errors['form'] = ($wait ? 'Several messages were just sent from your connection.' : "$owner received many messages in the last hour.")
                . ' Try again in ' . wait_text($wait ?: $busy) . '.';
            $status = 429;
        }
    }
    if ($errors) {
        show_portfolio($data, ['values' => $values, 'errors' => $errors], $status);
        return;
    }

    $id = add_message($data['userId'], $values);
    $_SESSION['message_sent'] = $data['userId'];
    redirect_then($here, static fn () => email_message($data['userId'], $id, $values));
}

/** The message is already safe in the database, so a failed email loses nothing. */
function email_message(int $userId, int $id, array $values): void
{
    $sent = send_mail(find_account($userId)['email'], "New message from {$values['name']}",
        "{$values['name']} ({$values['email']}) wrote to you through your portfolio."
        . ($values['subject'] === '' ? '' : "\n\nSubject: {$values['subject']}")
        . "\n\n{$values['message']}\n\nAnswer this email to reply to them directly.\nAll your messages: " . dashboard_url('messages', ['id' => $id]),
        [$values['email'], $values['name']]);
    if ($sent) {
        mark_message_emailed($userId, $id);
    }
}

/**
 * What every public page needs, or 404 when visitors may not see this portfolio.
 * Preview works only for the logged-in owner. For everyone else the normal rules apply.
 */
function open_portfolio(string $username, bool $allowPreview = true): array
{
    $settings = find_public_settings($username);
    $preview = false;
    if ($allowPreview && ($_GET['preview'] ?? '') === '1') {
        $viewer = current_user();
        if ($viewer && $viewer['username'] === $username) {
            $settings = find_settings((int) $viewer['id']);
            $preview = true;
        }
    }
    if (!$settings) {
        not_found();
    }
    $userId = (int) $settings['user_id'];
    $theme = themes()[$settings['theme']];
    $owner = public_profile($userId);
    $lists = [
        'experience' => public_items('experiences', $userId), 'education' => public_items('education', $userId),
        'skills' => public_skills($userId), 'services' => public_items('services', $userId),
    ];
    $projectCount = count_public_projects($userId, $preview);
    // An empty section disappears, together with its link in the menu.
    $filled = ['projects' => $projectCount > 0, 'about' => $owner['bio'] !== null || ($theme['work'] === 'list' && $owner['photo_public_id']), 'contact' => true] + $lists;
    return $lists + [
        'userId' => $userId, 'settings' => $settings, 'owner' => $owner, 'preview' => $preview, 'projectCount' => $projectCount,
        'sections' => array_values(array_filter(array_keys(PORTFOLIO_SECTIONS), static fn (string $name): bool => (bool) $filled[$name])),
        'socials' => public_items('social_links', $userId),
        'layout' => $theme['work'], 'shown' => $theme['shown'],
        'theme' => $settings['theme'], 'fonts' => $settings['font_pairing'],
        'accent' => $settings['accent'] ? readable_accent($settings['theme'], $settings['accent']) : null,
        'noindex' => $preview || !$settings['is_discoverable'],
        'contactLabel' => $settings['contact_button_label'] ?? 'Contact',
        'editUrl' => dashboard_url(), 'styles' => ['portfolio'], 'here' => null,
        // Addresses inside this portfolio. A preview stays a preview while you click around.
        'link' => static fn (string $route, array $more = [], array $query = []): string => url($route, ['username' => $username] + $more, $query + ($preview ? ['preview' => 1] : [])),
    ];
}

function show_portfolio(array $data, array $form, int $status): void
{
    $owner = $data['owner'];
    $settings = $data['settings'];
    $work = in_array('projects', $data['sections'], true) ? public_projects($data['userId'], $data['preview'], $data['shown'], 0, true) : [];
    // Modern Blue shows its first project beside the introduction.
    $lead = $data['layout'] === 'lead' ? array_shift($work) : null;
    $plain = $owner['full_name'] . ($owner['professional_title'] ? " - {$owner['professional_title']}" : '');
    show_page('portfolio', $form + [
        'title' => $settings['seo_title'] ?? $plain,
        'description' => short_text($settings['seo_description'] ?? $owner['intro'] ?? "Portfolio of $plain"),
        'canonical' => url('portfolio', ['username' => $owner['username']]),
        'shareImage' => media_url($owner['photo_public_id']),
        'person' => $data['preview'] ? null : person_data($owner, $data['socials']),
        'work' => $work, 'lead' => $lead, 'values' => [], 'errors' => [], 'sent' => false,
        'scripts' => ['form', 'reveal'],
    ] + $data, $status, 'portfolio');
}

/** A description of the person for search engines. $owner holds only public values. */
function person_data(array $owner, array $socials): array
{
    return array_filter([
        '@context' => 'https://schema.org', '@type' => 'Person',
        'name' => $owner['full_name'], 'url' => url('portfolio', ['username' => $owner['username']]),
        'jobTitle' => $owner['professional_title'], 'description' => $owner['intro'], 'image' => media_url($owner['photo_public_id']),
        'email' => $owner['email'], 'telephone' => $owner['phone'], 'address' => $owner['location'],
        'sameAs' => array_column($socials, 'url'),
    ]);
}

/** One line that fits where search results and shared links show it. */
function short_text(string $text): string
{
    return mb_strimwidth(trim((string) preg_replace('/\s+/u', ' ', $text)), 0, 160, '...');
}
