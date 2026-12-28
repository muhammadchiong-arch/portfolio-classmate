<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

/** The only way to open an uploaded file. "Not found" and "not allowed" look the same. */

if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) {
    throw new HttpException(405, ['Allow' => 'GET, HEAD']);
}
$id = $_GET['f'] ?? '';
$size = $_GET['s'] ?? 'large';
if (!is_string($id) || !preg_match('/\A[0-9a-f]{32}\z/', $id) || !is_string($size) || !isset(IMAGE_SIZES[$size])) {
    not_found();
}

$file = find_public_file($id);
$isPublic = $file !== null;
if (!$isPublic) {
    $user = current_user();
    $file = $user ? find_own_file((int) $user['id'], $id) : null;
}
if (!$file) {
    not_found();
}
$path = stored_path($file['stored_name'], $file['mime'], $size);
if (!is_file($path)) {
    write_log("A file is missing from storage/uploads: {$file['stored_name']}");
    not_found();
}
// Other images of the same page do not have to wait for this one.
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

// "no-cache" lets browsers keep a copy, but they must ask first. Unpublishing works at once.
header_remove('Pragma');
header_remove('Expires');
header('Cache-Control: private, no-cache');
$tag = '"' . $file['public_id'] . "-$size\"";
header("ETag: $tag");
if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $tag) {
    http_response_code(304);
    exit;
}

if ($file['mime'] === 'application/pdf') {
    $plain = trim((string) preg_replace('/[^A-Za-z0-9._ -]+/', '_', $file['original_name'])) ?: 'resume.pdf';
    header('Content-Type: application/pdf');
    header("Content-Disposition: attachment; filename=\"$plain\"; filename*=UTF-8''" . rawurlencode($file['original_name']));
} else {
    header('Content-Type: image/webp');
}
header('X-Robots-Tag: noindex');
header('Content-Length: ' . filesize($path));
while (ob_get_level() > 0) {
    ob_end_clean();
}
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    readfile($path);
}
