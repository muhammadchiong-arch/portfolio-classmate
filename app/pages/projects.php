<?php
declare(strict_types=1);

/** The project list. */

function page_projects(): void
{
    $user = require_login();
    $userId = (int) $user['id'];
    $here = dashboard_url('projects');

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        change_project($userId, input('action'), $here);
    }
    if (isset($_GET['delete'])) {
        $project = find_project($userId, record_id($_GET['delete'])) ?? not_found();
        show_delete_page("Delete {$project['title']}?", 'This deletes the project, its images, and its links for good.', $here,
            ['action' => 'delete', 'id' => $project['id']], 'Delete project', $here, 'projects');
    }
    show_page('dashboard/projects', ['title' => 'Projects', 'projects' => own_projects($userId), 'username' => $user['username'],
        'isPublished' => (bool) find_settings($userId)['is_published'], 'scripts' => ['reorder']], 200, 'dashboard');
}

function change_project(int $userId, string $action, string $here): never
{
    if ($action === 'order') {
        reorder_and_redirect('projects', $userId, 'order', $here, 'list');
    }
    $id = record_id(input('id'));
    $project = find_project($userId, $id) ?? not_found();
    // The same buttons are used in the list and in the editor.
    $fromEditor = input('from') === 'editor';
    $back = $fromEditor ? dashboard_url('project-edit', ['id' => $id]) : "$here#project-$id";

    $flags = [
        'publish' => ['is_published', true, 'unpublish', 'Project published'],
        'unpublish' => ['is_published', false, 'publish', 'Project unpublished'],
        'feature' => ['is_featured', true, 'unfeature', 'Project featured'],
        'unfeature' => ['is_featured', false, 'feature', 'Project no longer featured'],
    ];
    if (isset($flags[$action])) {
        [$flag, $on, $opposite, $message] = $flags[$action];
        if ((bool) $project[$flag] !== $on) {
            set_project_flag($userId, $id, $flag, $on);
            add_activity($userId, "project.$action", $project['title']);
            if ($action === 'publish' && !find_settings($userId)['is_published']) {
                $message = 'Project published. Visitors will see it once your portfolio is published too.';
            }
            flash($message, 'success', ['url' => $here, 'fields' => ['action' => $opposite, 'id' => $id] + ($fromEditor ? ['from' => 'editor'] : [])]);
        }
        redirect($back);
    }
    if ($action === 'up' || $action === 'down') {
        move_and_redirect('projects', $userId, $id, $action, 'order', $here, "project-$id");
    }
    if ($action === 'delete') {
        remove_stored(delete_project($userId, $id));
        flash("{$project['title']} is deleted");
        redirect($here);
    }
    not_found();
}
