<?php
declare(strict_types=1);

const PROFILE_FILES = ['photo', 'logo', 'resume'];

/** The profile with the details of its three files. */
function find_profile(int $userId): array
{
    $columns = $joins = '';
    foreach (PROFILE_FILES as $kind) {
        $columns .= ", $kind.public_id AS {$kind}_public_id, $kind.original_name AS {$kind}_name, $kind.size_bytes AS {$kind}_bytes,
            $kind.width AS {$kind}_width, $kind.height AS {$kind}_height";
        $joins .= " LEFT JOIN files $kind ON $kind.id = p.{$kind}_file_id AND $kind.user_id = p.user_id";
    }
    return run_query("SELECT p.*, u.full_name, u.username$columns FROM portfolio_profiles p
        JOIN users u ON u.id = p.user_id$joins WHERE p.user_id = ?", [$userId])->fetch() ?: not_found();
}

function update_profile(int $userId, array $values): void
{
    db()->beginTransaction();
    try {
        run_query('UPDATE users SET full_name = ? WHERE id = ?', [$values['full_name'], $userId]);
        run_query('UPDATE portfolio_profiles SET professional_title = ?, intro = ?, bio = ?, contact_email = ?, phone = ?, location = ?,
            availability = ?, show_email = ?, show_phone = ?, show_location = ?, show_availability = ? WHERE user_id = ?', [
            blank_to_null($values['professional_title']), blank_to_null($values['intro']), blank_to_null($values['bio']),
            blank_to_null($values['contact_email']), blank_to_null($values['phone']), blank_to_null($values['location']),
            blank_to_null($values['availability']), (int) $values['show_email'], (int) $values['show_phone'],
            (int) $values['show_location'], (int) $values['show_availability'], $userId]);
        add_activity($userId, 'profile.saved');
        db()->commit();
    } catch (Throwable $error) {
        db()->rollBack();
        throw $error;
    }
}

function blank_to_null(string $value): ?string
{
    return $value === '' ? null : $value;
}

/** Puts a new file in place, or removes it when $stored is null. Returns the old rows, whose real files must go. */
function set_profile_file(int $userId, string $kind, ?array $stored): array
{
    if (!in_array($kind, PROFILE_FILES, true)) {
        throw new LogicException("Unknown profile file: $kind");
    }
    db()->beginTransaction();
    try {
        $old = run_query("SELECT {$kind}_file_id FROM portfolio_profiles WHERE user_id = ? FOR UPDATE", [$userId])->fetchColumn();
        $new = $stored ? add_file($userId, $kind, $stored) : null;
        run_query("UPDATE portfolio_profiles SET {$kind}_file_id = ? WHERE user_id = ?", [$new, $userId]);
        if ($kind === 'resume' && !$new) {
            // A resume added later must be made public again on purpose.
            run_query('UPDATE portfolio_profiles SET show_resume = 0 WHERE user_id = ?', [$userId]);
        }
        $taken = take_files($userId, [$old]);
        add_activity($userId, $stored ? "profile.{$kind}_uploaded" : "profile.{$kind}_removed");
        db()->commit();
        return $taken;
    } catch (Throwable $error) {
        db()->rollBack();
        throw $error;
    }
}

function set_resume_public(int $userId, bool $public): void
{
    run_query('UPDATE portfolio_profiles SET show_resume = ? WHERE user_id = ? AND resume_file_id IS NOT NULL', [(int) $public, $userId]);
}

// ---------- Social links ----------

const SOCIAL_PLATFORMS = [
    'github' => ['GitHub', 'github-logo'], 'linkedin' => ['LinkedIn', 'linkedin-logo'], 'facebook' => ['Facebook', 'facebook-logo'],
    'instagram' => ['Instagram', 'instagram-logo'], 'website' => ['Website', 'globe'], 'custom' => ['Custom', 'link'],
];

function social_links(int $userId): array
{
    return run_query('SELECT * FROM social_links WHERE user_id = ? ORDER BY sort_order, id', [$userId])->fetchAll();
}

function find_social_link(int $userId, int $id): ?array
{
    return run_query('SELECT * FROM social_links WHERE id = ? AND user_id = ?', [$id, $userId])->fetch() ?: null;
}

function save_social_link(int $userId, ?int $id, array $values): void
{
    $fields = [$values['platform'], blank_to_null($values['label']), $values['url'], (int) $values['is_visible']];
    if ($id === null) {
        run_query('INSERT INTO social_links (platform, label, url, is_visible, sort_order, user_id) VALUES (?, ?, ?, ?, ?, ?)',
            [...$fields, next_position('social_links', $userId), $userId]);
        return;
    }
    run_query('UPDATE social_links SET platform = ?, label = ?, url = ?, is_visible = ? WHERE id = ? AND user_id = ?', [...$fields, $id, $userId]);
}

function set_social_link_visible(int $userId, int $id, bool $visible): void
{
    run_query('UPDATE social_links SET is_visible = ? WHERE id = ? AND user_id = ?', [(int) $visible, $id, $userId]);
}

function delete_social_link(int $userId, int $id): void
{
    run_query('DELETE FROM social_links WHERE id = ? AND user_id = ?', [$id, $userId]);
}
