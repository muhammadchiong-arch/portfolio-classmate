<?php
declare(strict_types=1);

/**
 * What visitors may read. Hidden values are left out here, in the query,
 * so a page cannot show them by mistake.
 */

/** The settings of a published portfolio, with its owner's ID. */
function find_public_settings(string $username): ?array
{
    return run_query('SELECT s.* FROM portfolio_settings s JOIN users u ON u.id = s.user_id
        WHERE u.username = ? AND s.is_published = 1', [$username])->fetch() ?: null;
}

/** The profile without anything the owner keeps private. The login email is never read. */
function public_profile(int $userId): array
{
    return run_query('SELECT u.full_name, u.username, p.professional_title, p.intro, p.bio,
            IF(p.show_email = 1, p.contact_email, NULL) AS email,
            IF(p.show_phone = 1, p.phone, NULL) AS phone,
            IF(p.show_location = 1, p.location, NULL) AS location,
            IF(p.show_availability = 1, p.availability, NULL) AS availability,
            photo.public_id AS photo_public_id, photo.width AS photo_width, photo.height AS photo_height,
            logo.public_id AS logo_public_id, logo.width AS logo_width, logo.height AS logo_height,
            resume.public_id AS resume_public_id, resume.size_bytes AS resume_bytes
        FROM portfolio_profiles p
        JOIN users u ON u.id = p.user_id
        LEFT JOIN files photo ON photo.id = p.photo_file_id AND photo.user_id = p.user_id
        LEFT JOIN files logo ON logo.id = p.logo_file_id AND logo.user_id = p.user_id
        LEFT JOIN files resume ON resume.id = p.resume_file_id AND resume.user_id = p.user_id AND p.show_resume = 1
        WHERE p.user_id = ?', [$userId])->fetch() ?: not_found();
}

/** Shown experience, education, services or social links, in the owner's order. */
function public_items(string $table, int $userId): array
{
    if (!in_array($table, ['experiences', 'education', 'services', 'social_links'], true)) {
        throw new LogicException("Not a public list: $table");
    }
    return run_query("SELECT * FROM $table WHERE user_id = ? AND is_visible = 1 ORDER BY sort_order, id", [$userId])->fetchAll();
}

/** Shown skills as category name => skills. A hidden category hides its skills, an empty one is skipped. */
function public_skills(int $userId): array
{
    $rows = run_query('SELECT c.id AS category_id, c.name AS category, s.name, s.icon FROM skills s
        JOIN skill_categories c ON c.id = s.category_id AND c.user_id = s.user_id AND c.is_visible = 1
        WHERE s.user_id = ? AND s.is_visible = 1 ORDER BY c.sort_order, c.id, s.sort_order, s.id', [$userId])->fetchAll();
    $groups = [];
    foreach ($rows as $row) {
        $groups[$row['category_id']]['name'] = $row['category'];
        $groups[$row['category_id']]['skills'][] = $row;
    }
    return array_values($groups);
}

/** $drafts is true only in the owner's own preview. */
function public_projects(int $userId, bool $drafts, int $limit, int $offset = 0, bool $featuredFirst = false): array
{
    return run_query(PROJECT_SELECT . ' WHERE p.user_id = ?' . ($drafts ? '' : ' AND p.is_published = 1')
        . ' ORDER BY ' . ($featuredFirst ? 'p.is_featured DESC, ' : '') . 'p.sort_order, p.id LIMIT ? OFFSET ?', [$userId, $limit, $offset])->fetchAll();
}

function count_public_projects(int $userId, bool $drafts): int
{
    return (int) run_query('SELECT COUNT(*) FROM projects WHERE user_id = ?' . ($drafts ? '' : ' AND is_published = 1'), [$userId])->fetchColumn();
}

/** Portfolios whose owners allowed search engines, with their published projects. One row per project, or one with no slug. */
function sitemap_rows(): array
{
    return run_query('SELECT u.username, p.slug, GREATEST(s.updated_at, f.updated_at) AS portfolio_changed, p.updated_at AS project_changed
        FROM portfolio_settings s
        JOIN users u ON u.id = s.user_id
        JOIN portfolio_profiles f ON f.user_id = s.user_id
        LEFT JOIN projects p ON p.user_id = s.user_id AND p.is_published = 1
        WHERE s.is_published = 1 AND s.is_discoverable = 1
        ORDER BY s.user_id, p.sort_order, p.id LIMIT 20000')->fetchAll();
}
