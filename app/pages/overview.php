<?php
declare(strict_types=1);

function page_overview(): void
{
    $user = require_login();
    $userId = (int) $user['id'];
    $here = dashboard_url();
    $counts = own_counts($userId);
    $settings = find_settings($userId);
    $isPublished = (bool) $settings['is_published'];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        $publish = input('action') === 'publish';
        if (!$publish && input('action') !== 'unpublish') {
            not_found();
        }
        if ($publish !== $isPublished) {
            set_portfolio_published($userId, $publish);
            flash(match (true) {
                !$publish => 'Portfolio unpublished',
                $counts['published'] === 0 => 'Portfolio published. Publish a project too, so visitors have something to open.',
                default => 'Portfolio published',
            }, 'success', ['url' => $here, 'fields' => ['action' => $publish ? 'unpublish' : 'publish']]);
        }
        redirect($here);
    }

    $profile = find_profile($userId);
    show_page('dashboard/index', [
        'title' => 'Overview', 'user' => $user, 'isPublished' => $isPublished, 'isDiscoverable' => (bool) $settings['is_discoverable'], 'scripts' => ['copy'],
         'counts' => $counts, 'activity' => recent_activity($userId, 8), 'hasResume' => $profile['resume_public_id'] !== null,
        'steps' => [
            ['Add your professional title and a short intro', dashboard_url('profile'), $profile['professional_title'] !== null && $profile['intro'] !== null],
            ['Add your first project', dashboard_url('project-edit'), $counts['projects'] > 0],
            ['Publish a project', dashboard_url('projects'), $counts['published'] > 0],
            ['Publish your portfolio', "$here#status", $isPublished],
        ],
    ], 200, 'dashboard');
}

/** Turns "project.publish" and a title into "Published project: Recipe Archive". Null for something unknown. */
function activity_text(string $action, ?string $subject): ?string
{
    $whole = [
        'account.created' => 'Created your account', 'account.password_changed' => 'Changed your password', 'account.email_changed' => 'Changed your email',
        'account.username_changed' => 'Changed your username', 'account.exported' => 'Downloaded your data', 'message.deleted' => 'Deleted a message',
        'portfolio.search_saved' => 'Edited your search result', 'portfolio.listed' => 'Allowed search engines to list your portfolio', 'portfolio.unlisted' => 'Asked search engines not to list your portfolio',
        'profile.saved' => 'Edited your profile',
        'profile.photo_uploaded' => 'Uploaded a photo', 'profile.photo_removed' => 'Removed your photo', 'profile.logo_uploaded' => 'Uploaded a logo', 'profile.logo_removed' => 'Removed your logo',
        'profile.resume_uploaded' => 'Uploaded a resume', 'profile.resume_removed' => 'Removed your resume',
        'portfolio.publish' => 'Published your portfolio', 'portfolio.unpublish' => 'Unpublished your portfolio',
    ];
    $verbs = ['created' => 'Added', 'saved' => 'Edited', 'deleted' => 'Deleted', 'publish' => 'Published', 'unpublish' => 'Unpublished', 'feature' => 'Featured', 'unfeature' => 'Stopped featuring'];
    [$kind, $verb] = explode('.', $action) + [1 => ''];
    $noun = $kind === 'project' ? 'project' : (CONTENT_KINDS[$kind]['noun'] ?? null);
    $text = $whole[$action] ?? ($noun && isset($verbs[$verb]) ? "$verbs[$verb] $noun" : null);
    return $text === null || $subject === null ? $text : "$text: $subject";
}
