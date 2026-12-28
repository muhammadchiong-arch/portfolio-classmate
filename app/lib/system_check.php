<?php
declare(strict_types=1);

const EXPECTED_TABLES = [
    'users', 'password_resets', 'remember_tokens', 'rate_limits', 'files', 'portfolio_profiles',
    'portfolio_settings', 'projects', 'project_images', 'project_links', 'skill_categories', 'skills',
    'experiences', 'education', 'services', 'social_links', 'contact_messages', 'activity_logs',
];

/** Checks this computer or server. Returns a list of [label, passed, detail]. */
function run_system_checks(): array
{
    $checks = [];
    $add = static function (string $label, bool $ok, string $good, string $fix) use (&$checks): void {
        $checks[] = ['label' => $label, 'ok' => $ok, 'detail' => $ok ? $good : $fix];
    };

    $add('PHP version', PHP_VERSION_ID >= 80100, PHP_VERSION, PHP_VERSION . ' is too old. Install PHP 8.1 or newer.');

    $needs = [
        'pdo_mysql' => 'the database', 'mbstring' => 'text in all languages', 'fileinfo' => 'checking uploads',
        'gd' => 'resizing images', 'exif' => 'turning phone photos upright', 'openssl' => 'sending email',
    ];
    foreach ($needs as $extension => $purpose) {
        $add("PHP extension: $extension", extension_loaded($extension), "Ready for $purpose",
            "Needed for $purpose. In php.ini, remove the ; before extension=$extension, then restart Apache.");
    }
    if (extension_loaded('gd')) {
        $gd = gd_info();
        $all = !empty($gd['JPEG Support']) && !empty($gd['PNG Support']) && !empty($gd['WebP Support']);
        $add('Image types', $all, 'JPG, PNG and WebP', 'This copy of GD cannot read JPG, PNG and WebP. Use a different PHP build.');
    }

    // The form adds a little on top of the 5 MB file.
    $upload = ini_bytes((string) ini_get('upload_max_filesize'));
    $post = ini_bytes((string) ini_get('post_max_size'));
    $add('Upload size', $upload >= 5 * 1048576 && ($post === 0 || $post >= 6 * 1048576),
        ini_get('upload_max_filesize') . ' per file, ' . ini_get('post_max_size') . ' per form',
        'In php.ini, set upload_max_filesize to at least 5M and post_max_size to at least 6M, then restart Apache.');

    foreach (['uploads', 'logs', 'mail', 'sessions'] as $folder) {
        $add("Folder: storage/$folder", is_writable(APP_ROOT . "/storage/$folder"), 'Can be written to',
            'PHP cannot save files here. Check that the folder exists and its permissions.');
    }

    $add('APP_KEY', strlen((string) config('APP_KEY')) >= 32, 'Set',
        'Empty or too short. Follow the note above APP_KEY in config.local.php.');

    try {
        $version = (string) db()->query('SELECT VERSION()')->fetchColumn();
        $add('Database connection', true, $version, '');

        $found = db()->query('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()')
            ->fetchAll(PDO::FETCH_COLUMN);
        $missing = array_diff(EXPECTED_TABLES, $found);
        $add('Database tables', !$missing, count(EXPECTED_TABLES) . ' tables found',
            'Import database/schema.sql. Missing: ' . implode(', ', $missing) . '.');
    } catch (PDOException $error) {
        $add('Database connection', false, '', 'Start MySQL and check the DB_ settings. The database said: ' . $error->getMessage());
    }

    return $checks;
}

/** Turns a php.ini size such as 40M into bytes. */
function ini_bytes(string $value): int
{
    $number = (int) $value;
    return match (strtoupper(substr(trim($value), -1))) {
        'G' => $number * 1073741824,
        'M' => $number * 1048576,
        'K' => $number * 1024,
        default => $number,
    };
}
