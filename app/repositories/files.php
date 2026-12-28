<?php
declare(strict_types=1);

/** Uploaded files. A real file can be opened only through its row here. */

function add_file(int $userId, string $purpose, array $stored): int
{
    run_query('INSERT INTO files (public_id, user_id, purpose, stored_name, original_name, mime, size_bytes, width, height)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)', [$stored['public_id'], $userId, $purpose, $stored['stored_name'],
        $stored['original_name'], $stored['mime'], $stored['size_bytes'], $stored['width'], $stored['height']]);
    return (int) db()->lastInsertId();
}

/** Deletes rows and returns them, so the caller can remove the real files after the transaction. */
function take_files(int $userId, array $fileIds): array
{
    $taken = [];
    foreach (array_filter($fileIds) as $id) {
        $row = run_query('SELECT id, stored_name, mime FROM files WHERE id = ? AND user_id = ?', [$id, $userId])->fetch();
        if ($row) {
            run_query('DELETE FROM files WHERE id = ? AND user_id = ?', [$id, $userId]);
            $taken[] = $row;
        }
    }
    return $taken;
}

function all_files(int $userId): array
{
    return run_query('SELECT id, stored_name, mime FROM files WHERE user_id = ?', [$userId])->fetchAll();
}

function find_own_file(int $userId, string $publicId): ?array
{
    return run_query('SELECT * FROM files WHERE public_id = ? AND user_id = ?', [$publicId, $userId])->fetch() ?: null;
}

/**
 * A file any visitor may open: the portfolio is published, and so is the thing that uses the file.
 * The resume also needs its own switch. A file that nothing uses is never public.
 */
function find_public_file(string $publicId): ?array
{
    return run_query('SELECT f.* FROM files f
        JOIN portfolio_settings s ON s.user_id = f.user_id AND s.is_published = 1
        JOIN portfolio_profiles p ON p.user_id = f.user_id
        WHERE f.public_id = ? AND (
            p.photo_file_id = f.id
            OR p.logo_file_id = f.id
            OR (p.resume_file_id = f.id AND p.show_resume = 1)
            OR EXISTS (SELECT 1 FROM projects c WHERE c.cover_file_id = f.id AND c.user_id = f.user_id AND c.is_published = 1)
            OR EXISTS (SELECT 1 FROM project_images i JOIN projects g ON g.id = i.project_id AND g.user_id = i.user_id
                WHERE i.file_id = f.id AND i.user_id = f.user_id AND g.is_published = 1)
        )', [$publicId])->fetch() ?: null;
}
