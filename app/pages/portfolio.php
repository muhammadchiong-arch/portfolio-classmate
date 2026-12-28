<?php
declare(strict_types=1);

/** Public pages. Phase 7 adds the portfolio itself and finishes the layout. */

function page_project(array $params): void
{
    $preview = false;
    $project = find_public_project($params['username'], $params['slug']);
    if (($_GET['preview'] ?? '') === '1') {
        // Preview works only for the owner. For everyone else the normal rules apply.
        $viewer = current_user();
        if ($viewer && $viewer['username'] === $params['username']) {
            $project = find_project_by_slug((int) $viewer['id'], $params['slug']);
            $preview = true;
        }
    }
    if (!$project) {
        not_found();
    }

    $ownerId = (int) $project['user_id'];
    $settings = find_settings($ownerId);
    $owner = find_profile($ownerId);
    show_page('project', [
        'title' => "{$project['title']} - {$owner['full_name']}",
        'project' => $project,
        'links' => project_links($ownerId, (int) $project['id']),
        'images' => gallery($ownerId, (int) $project['id']),
        'ownerName' => $owner['full_name'],
        'preview' => $preview,
        'editUrl' => $preview ? dashboard_url('project-edit', ['id' => $project['id']]) : null,
        'theme' => $settings['theme'],
        'fonts' => $settings['font_pairing'],
        'accent' => $settings['accent'] ? readable_accent($settings['theme'], $settings['accent']) : null,
        'noindex' => $preview || !$settings['is_discoverable'],
        'styles' => ['portfolio'],
    ], 200, 'portfolio');
}
