<?php
declare(strict_types=1);

const MAX_UPLOAD_BYTES = 5 * 1048576;
const MAX_PIXELS = 50_000_000;
const IMAGE_SIZES = ['thumb' => 480, 'large' => 1600];
const IMAGE_ACCEPT = 'image/jpeg,image/png,image/webp';

/** A problem the owner can fix. The message is shown beside the upload. */
final class UploadException extends RuntimeException
{
}

/** The largest file this server accepts: 5 MB, or less when php.ini is stricter. */
function upload_limit_bytes(): int
{
    $limits = [MAX_UPLOAD_BYTES, ini_size('upload_max_filesize')];
    if ($post = ini_size('post_max_size')) {
        $limits[] = $post - 65536; // Leaves room for the other fields.
    }
    return max(1, min(array_filter($limits)));
}

function upload_limit_mb(): float
{
    return floor(upload_limit_bytes() / 1048576 * 10) / 10;
}

/** Reads a size from php.ini, such as 40M, as bytes. */
function ini_size(string $name): int
{
    $value = trim((string) ini_get($name));
    return (int) $value * match (strtoupper(substr($value, -1))) {
        'G' => 1073741824,
        'M' => 1048576,
        'K' => 1024,
        default => 1,
    };
}

/** The files sent under one name, whether one or many. Empty choices are skipped. */
function uploaded_files(string $name): array
{
    $sent = $_FILES[$name] ?? null;
    if (!$sent) {
        return [];
    }
    $files = [];
    foreach ((array) $sent['error'] as $i => $error) {
        if ($error === UPLOAD_ERR_NO_FILE || !is_int($error)) {
            continue;
        }
        $pick = static fn (string $key) => is_array($sent[$key]) ? $sent[$key][$i] : $sent[$key];
        $files[] = ['name' => (string) $pick('name'), 'tmp' => (string) $pick('tmp_name'), 'size' => (int) $pick('size'), 'error' => $error];
    }
    return $files;
}

/** Checks the size, the extension, and what the file really is. The name alone proves nothing. */
function check_upload(array $file, array $types, string $allowed): string
{
    $limit = rtrim(rtrim(number_format(upload_limit_mb(), 1), '0'), '.') . ' MB';
    if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $file['size'] > MAX_UPLOAD_BYTES) {
        throw new UploadException("This file is too large. Choose one under $limit.");
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp'])) {
        throw new UploadException('The upload was interrupted. Try again.');
    }
    if ($file['size'] === 0) {
        throw new UploadException('This file is empty. Choose a different one.');
    }
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp']);
    if (($types[$extension] ?? null) !== $mime) {
        throw new UploadException("This is not a file we accept. Choose a $allowed file.");
    }
    return $mime;
}

/**
 * Checks an image and saves it again as new WebP files in two sizes.
 * Re-drawing the picture drops everything hidden in the original,
 * including the place where a photo was taken. The original is not kept.
 */
function store_image(array $file): array
{
    $mime = check_upload($file, ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'], 'JPG, PNG, or WebP');

    // Look at the dimensions before opening it: a tiny file can unpack into gigabytes.
    [$width, $height] = @getimagesize($file['tmp']) ?: [0, 0];
    if ($width < 1 || $height < 1) {
        throw new UploadException('This image cannot be read. Save it again as JPG or PNG and try once more.');
    }
    if ($width * $height > MAX_PIXELS) {
        throw new UploadException('This image has too many pixels. Resize it to 8000 by 6000 or smaller.');
    }
    make_room_for_pixels($width * $height);

    $image = match ($mime) {
        'image/jpeg' => @imagecreatefromjpeg($file['tmp']),
        'image/png' => @imagecreatefrompng($file['tmp']),
        'image/webp' => @imagecreatefromwebp($file['tmp']),
    };
    if (!$image) {
        throw new UploadException('This image cannot be read. Animated images do not work. Save it as JPG or PNG and try once more.');
    }

    $name = bin2hex(random_bytes(16));
    $bytes = 0;
    try {
        // Largest first, so each smaller one is made from an already smaller picture.
        $turn = $mime === 'image/jpeg' ? photo_rotation($file['tmp']) : [0, false];
        foreach (array_reverse(IMAGE_SIZES) as $size => $side) {
            $image = shrink_image($image, $side);
            [$degrees, $mirror] = $turn;
            if ($mirror) {
                imageflip($image, IMG_FLIP_HORIZONTAL);
            }
            if ($degrees) {
                $image = imagerotate($image, $degrees, 0) ?: throw new RuntimeException('Could not turn an image.');
            }
            $turn = [0, false];
            if ($size === 'large') {
                [$width, $height] = [imagesx($image), imagesy($image)];
            }
            imagesavealpha($image, true);
            $path = stored_path($name, 'image/webp', $size);
            if (!imagewebp($image, $path, 84) || !filesize($path)) {
                throw new RuntimeException('Could not save an image in storage/uploads.');
            }
            $bytes += filesize($path);
        }
    } catch (Throwable $error) {
        remove_stored([['stored_name' => $name, 'mime' => 'image/webp']]);
        throw $error;
    }
    return stored_details($file, $name, 'image/webp', $bytes, $width, $height);
}

function store_pdf(array $file): array
{
    $mime = check_upload($file, ['pdf' => 'application/pdf'], 'PDF');
    if (file_get_contents($file['tmp'], false, null, 0, 5) !== '%PDF-') {
        throw new UploadException('This file is not a PDF. Export your resume as PDF and try again.');
    }
    $name = bin2hex(random_bytes(16));
    if (!move_uploaded_file($file['tmp'], stored_path($name, $mime))) {
        throw new RuntimeException('Could not save a file in storage/uploads.');
    }
    return stored_details($file, $name, $mime, $file['size'], null, null);
}

function stored_details(array $file, string $name, string $mime, int $bytes, ?int $width, ?int $height): array
{
    // The original name is only a label. It is never used as a path.
    $label = mb_scrub($file['name'], 'UTF-8');
    $label = trim((string) preg_replace('/[\p{C}\/\\\\:*?"<>|]+/u', ' ', $label));
    return [
        'public_id' => bin2hex(random_bytes(16)), 'stored_name' => $name, 'original_name' => mb_substr($label, -200) ?: 'file',
        'mime' => $mime, 'size_bytes' => $bytes, 'width' => $width, 'height' => $height,
    ];
}

/** Makes a picture fit inside a square. Small pictures keep their size. */
function shrink_image(GdImage $image, int $side): GdImage
{
    [$width, $height] = [imagesx($image), imagesy($image)];
    $scale = min(1, $side / max($width, $height));
    [$newWidth, $newHeight] = [max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale))];
    $new = imagecreatetruecolor($newWidth, $newHeight);
    imagealphablending($new, false);
    imagefill($new, 0, 0, imagecolorallocatealpha($new, 0, 0, 0, 127));
    imagecopyresampled($new, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
    return $new;
}

/** Phones save photos sideways with a note on how to turn them. Returns [degrees, mirror first]. */
function photo_rotation(string $path): array
{
    $data = function_exists('exif_read_data') ? @exif_read_data($path) : false;
    return match ((int) ($data['Orientation'] ?? 1)) {
        2 => [0, true],
        3 => [180, false],
        4 => [180, true],
        5 => [90, true],
        6 => [270, false],
        7 => [270, true],
        8 => [90, false],
        default => [0, false],
    };
}

/** An open picture needs about 5 bytes per pixel. Asks for more memory only when needed. */
function make_room_for_pixels(int $pixels): void
{
    $needed = memory_get_usage() + $pixels * 5 + 64 * 1048576;
    $limit = ini_size('memory_limit');
    if ($limit > 0 && $limit < $needed && @ini_set('memory_limit', (string) $needed) === false) {
        throw new UploadException('This image is too large for the server. Resize it to 3000 by 2000 or smaller.');
    }
}

function stored_path(string $name, string $mime, string $size = 'large'): string
{
    if (!preg_match('/\A[0-9a-f]{32}\z/', $name)) {
        throw new LogicException('Unexpected stored file name.');
    }
    return APP_ROOT . "/storage/uploads/$name" . ($mime === 'application/pdf' ? '.pdf' : "-$size.webp");
}

/** Deletes the real files after their database rows are gone. Without a row, nothing can open them. */
function remove_stored(array $rows): void
{
    foreach ($rows as $row) {
        $sizes = $row['mime'] === 'application/pdf' ? ['large'] : array_keys(IMAGE_SIZES);
        foreach ($sizes as $size) {
            $path = stored_path($row['stored_name'], $row['mime'], $size);
            if (is_file($path) && !@unlink($path)) {
                write_log("Could not delete storage/uploads/{$row['stored_name']}. Delete it by hand.");
            }
        }
    }
}

function media_url(?string $publicId, string $size = 'large'): ?string
{
    return $publicId === null ? null : config('BASE_URL') . "/media.php?f=$publicId" . ($size === 'large' ? '' : "&s=$size");
}

/** Both sizes of an uploaded image, so a browser can load the one that fits. $width and $height are those of the large one. */
function media_srcset(string $publicId, int $width, int $height): string
{
    $small = (int) round($width * min(1, IMAGE_SIZES['thumb'] / max($width, $height)));
    return media_url($publicId, 'thumb') . " {$small}w, " . media_url($publicId) . " {$width}w";
}
