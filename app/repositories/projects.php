<?php
declare(strict_types=1);

/** Projects. Every private function takes the owner's ID first and uses it in the query. */

const PROJECT_STATUSES = ['Live', 'In Development', 'Completed', 'Prototype', 'Maintenance', 'Archived'];
const MAX_GALLERY = 12;

/** The columns an owner can edit. Nothing else from a form reaches the database. */
const PROJECT_FIELDS = [
    'title', 'slug', 'short_description', 'category', 'role', 'technologies', 'dev_status', 'cover_alt',
    'full_description', 'problem', 'solution', 'key_features', 'process', 'challenges', 'results',
    'video_url', 'live_url', 'github_url', 'figma_url',
];

const PROJECT_SELECT = 'SELECT p.*, c.public_id AS cover_public_id, c.original_name AS cover_name, c.size_bytes AS cover_bytes,
    c.width AS cover_width, c.height AS cover_height
    FROM projects p LEFT JOIN files c ON c.id = p.cover_file_id AND c.user_id = p.user_id';

function own_projects(int $userId): array
{
    return run_query(PROJECT_SELECT . ' WHERE p.user_id = ? ORDER BY p.sort_order, p.id', [$userId])->fetchAll();
}

function find_project(int $userId, int $id): ?array
{
    return run_query(PROJECT_SELECT . ' WHERE p.id = ? AND p.user_id = ?', [$id, $userId])->fetch() ?: null;
}

/** For the owner's own preview, published or not. */
function find_project_by_slug(int $userId, string $slug): ?array
{
    return run_query(PROJECT_SELECT . ' WHERE p.slug = ? AND p.user_id = ?', [$slug, $userId])->fetch() ?: null;
}

/** What visitors may open: the project AND the portfolio must be published. */
function find_public_project(string $username, string $slug): ?array
{
    return run_query(PROJECT_SELECT . ' JOIN users u ON u.id = p.user_id
        JOIN portfolio_settings s ON s.user_id = p.user_id AND s.is_published = 1
        WHERE u.username = ? AND p.slug = ? AND p.is_published = 1', [$username, $slug])->fetch() ?: null;
}

/** How a portfolio looks, and whether it is public. */
function find_settings(int $userId): array
{
    return run_query('SELECT * FROM portfolio_settings WHERE user_id = ?', [$userId])->fetch() ?: not_found();
}

function slug_taken(int $userId, string $slug, int $exceptId = 0): bool
{
    return (bool) run_query('SELECT 1 FROM projects WHERE user_id = ? AND slug = ? AND id <> ?', [$userId, $slug, $exceptId])->fetchColumn();
}

/**
 * Creates or updates a project together with its links and cover.
 * $cover: an array of stored details for a new cover, false to remove it, null to leave it.
 * Returns [project ID, old file rows whose real files must go].
 */
function save_project(int $userId, ?int $id, array $values, array $links, array|false|null $cover): array
{
    $fields = [];
    foreach (PROJECT_FIELDS as $name) {
        $fields[$name] = in_array($name, ['title', 'slug', 'short_description'], true) ? $values[$name] : blank_to_null($values[$name]);
    }
    db()->beginTransaction();
    try {
        if ($id === null) {
            $columns = implode(', ', PROJECT_FIELDS);
            $marks = implode(', ', array_fill(0, count(PROJECT_FIELDS), '?'));
            run_query("INSERT INTO projects ($columns, sort_order, user_id) VALUES ($marks, ?, ?)",
                [...array_values($fields), next_position('projects', $userId), $userId]);
            $id = (int) db()->lastInsertId();
            add_activity($userId, 'project.created', $values['title']);
        } else {
            // Lock first, so that two tabs cannot change the cover at the same time.
            run_query('SELECT id FROM projects WHERE id = ? AND user_id = ? FOR UPDATE', [$id, $userId])->fetch() ?: not_found();
            $sets = implode(' = ?, ', PROJECT_FIELDS) . ' = ?';
            run_query("UPDATE projects SET $sets WHERE id = ? AND user_id = ?", [...array_values($fields), $id, $userId]);
            add_activity($userId, 'project.saved', $values['title']);
        }

        // The links arrive as a complete list, so the old list is simply replaced.
        run_query('DELETE FROM project_links WHERE project_id = ? AND user_id = ?', [$id, $userId]);
        foreach ($links as $position => $link) {
            run_query('INSERT INTO project_links (user_id, project_id, label, url, sort_order) VALUES (?, ?, ?, ?, ?)',
                [$userId, $id, $link['label'], $link['url'], $position + 1]);
        }

        $taken = [];
        if ($cover !== null) {
            $old = run_query('SELECT cover_file_id FROM projects WHERE id = ? AND user_id = ?', [$id, $userId])->fetchColumn();
            $new = $cover ? add_file($userId, 'cover', $cover) : null;
            run_query('UPDATE projects SET cover_file_id = ? WHERE id = ? AND user_id = ?', [$new, $id, $userId]);
            $taken = take_files($userId, [$old]);
        }
        db()->commit();
        return [$id, $taken];
    } catch (Throwable $error) {
        db()->rollBack();
        throw $error;
    }
}

function set_project_flag(int $userId, int $id, string $flag, bool $on): void
{
    if (!in_array($flag, ['is_published', 'is_featured'], true)) {
        throw new LogicException("Unknown project flag: $flag");
    }
    run_query("UPDATE projects SET $flag = ? WHERE id = ? AND user_id = ?", [(int) $on, $id, $userId]);
}

/** Deletes a project with its links and images. Returns the file rows whose real files must go. */
function delete_project(int $userId, int $id): array
{
    db()->beginTransaction();
    try {
        $project = run_query('SELECT title, cover_file_id FROM projects WHERE id = ? AND user_id = ? FOR UPDATE', [$id, $userId])->fetch() ?: not_found();
        $files = run_query('SELECT file_id FROM project_images WHERE project_id = ? AND user_id = ?', [$id, $userId])->fetchAll(PDO::FETCH_COLUMN);
        $taken = take_files($userId, [...$files, $project['cover_file_id']]);
        run_query('DELETE FROM projects WHERE id = ? AND user_id = ?', [$id, $userId]);
        add_activity($userId, 'project.deleted', $project['title']);
        db()->commit();
        return $taken;
    } catch (Throwable $error) {
        db()->rollBack();
        throw $error;
    }
}

function project_links(int $userId, int $projectId): array
{
    return run_query('SELECT label, url FROM project_links WHERE project_id = ? AND user_id = ? ORDER BY sort_order, id', [$projectId, $userId])->fetchAll();
}

// ---------- Gallery ----------

function gallery(int $userId, int $projectId): array
{
    return run_query('SELECT i.id, i.alt_text, f.public_id, f.original_name, f.width, f.height FROM project_images i
        JOIN files f ON f.id = i.file_id AND f.user_id = i.user_id
        WHERE i.project_id = ? AND i.user_id = ? ORDER BY i.sort_order, i.id', [$projectId, $userId])->fetchAll();
}

/** Returns false when the gallery is already full. */
function add_gallery_image(int $userId, int $projectId, array $stored): bool
{
    db()->beginTransaction();
    try {
        // The lock makes simultaneous uploads wait, so together they cannot pass the limit.
        run_query('SELECT id FROM projects WHERE id = ? AND user_id = ? FOR UPDATE', [$projectId, $userId])->fetch() ?: not_found();
        $count = (int) run_query('SELECT COUNT(*) FROM project_images WHERE project_id = ? AND user_id = ?', [$projectId, $userId])->fetchColumn();
        if ($count < MAX_GALLERY) {
            run_query('INSERT INTO project_images (user_id, project_id, file_id, sort_order) VALUES (?, ?, ?, ?)',
                [$userId, $projectId, add_file($userId, 'gallery', $stored), next_position('project_images', $userId, $projectId)]);
        }
        db()->commit();
        return $count < MAX_GALLERY;
    } catch (Throwable $error) {
        db()->rollBack();
        throw $error;
    }
}

function set_image_alt(int $userId, int $projectId, int $imageId, string $alt): void
{
    run_query('UPDATE project_images SET alt_text = ? WHERE id = ? AND project_id = ? AND user_id = ?', [blank_to_null($alt), $imageId, $projectId, $userId]);
}

function delete_gallery_image(int $userId, int $projectId, int $imageId): array
{
    db()->beginTransaction();
    try {
        $file = run_query('SELECT file_id FROM project_images WHERE id = ? AND project_id = ? AND user_id = ?', [$imageId, $projectId, $userId])->fetchColumn() ?: not_found();
        $taken = take_files($userId, [$file]); // The image row goes with its file.
        db()->commit();
        return $taken;
    } catch (Throwable $error) {
        db()->rollBack();
        throw $error;
    }
}
