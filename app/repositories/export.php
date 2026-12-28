<?php
declare(strict_types=1);

/** Everything the app stores about one owner, for the download in Settings. */

const EXPORT_TABLES = [
    'portfolio_profiles', 'portfolio_settings', 'projects', 'project_images', 'project_links', 'skill_categories', 'skills',
    'experiences', 'education', 'services', 'social_links', 'contact_messages', 'files', 'activity_logs',
];
/** Left out: these hold only scrambled login secrets. tests/public.php fails when a new table is in neither list. */
const EXPORT_SKIPPED = ['password_resets', 'remember_tokens'];

function export_account(int $userId): array
{
    $data = ['account' => run_query('SELECT full_name, username, email, terms_accepted_at, created_at, updated_at FROM users WHERE id = ?', [$userId])->fetch()];
    foreach (EXPORT_TABLES as $table) {
        $data[$table] = array_map(static function (array $row): array {
            // The owner's number and the name on our disk mean nothing outside this site.
            unset($row['user_id'], $row['stored_name']);
            return $row;
        }, run_query("SELECT * FROM $table WHERE user_id = ? ORDER BY id", [$userId])->fetchAll());
    }
    return $data;
}
