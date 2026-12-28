<?php
declare(strict_types=1);

/**
 * Phase 5 tests: two accounts must never reach each other's data or files.
 * Run from the project folder while Apache and MySQL are on:
 *   php tests/isolation.php
 *
 * It uses the real pages. It creates accounts named test-... and deletes them,
 * with their files, at the end. It needs APP_ENV 'local'.
 */

require __DIR__ . '/../app/bootstrap.php';

if (!is_local() || !extension_loaded('gd')) {
    exit("These tests need APP_ENV 'local' and PHP's gd extension.\n");
}
require __DIR__ . '/browser.php';

// ---------- Test pictures ----------

function picture(string $type = 'jpeg', int $width = 60, int $height = 40): string
{
    $image = imagecreatetruecolor($width, $height);
    imagefill($image, 0, 0, imagecolorallocate($image, 0, 0, 255));
    // A red top left corner shows which way is up.
    imagefilledrectangle($image, 0, 0, intdiv($width, 2) - 1, intdiv($height, 2) - 1, imagecolorallocate($image, 255, 0, 0));
    ob_start();
    match ($type) {
        'jpeg' => imagejpeg($image, null, 95),
        'png' => imagepng($image),
        'webp' => imagewebp($image, null, 95),
        'gif' => imagegif($image),
    };
    return (string) ob_get_clean();
}

/** Adds a phone's hidden notes to a JPG: how to turn it, the camera, and a location. */
function with_photo_notes(string $jpeg, int $turn): string
{
    $entry = static fn (int $tag, int $type, int $count, string $value): string => pack('nnN', $tag, $type, $count) . str_pad($value, 4, "\0");
    $gps = pack('n', 1) . $entry(1, 2, 2, "N\0") . pack('N', 0);
    $main = pack('n', 3) . $entry(0x010F, 2, 4, "Spy\0") . $entry(0x0112, 3, 1, pack('n', $turn)) . $entry(0x8825, 4, 1, pack('N', 8 + 42)) . pack('N', 0);
    $body = "Exif\0\0MM\0*" . pack('N', 8) . $main . $gps . 'SECRET-LOCATION';
    return substr($jpeg, 0, 2) . "\xFF\xE1" . pack('n', strlen($body) + 2) . $body . substr($jpeg, 2);
}

/** A PNG that claims to be enormous. */
function giant_png(int $side): string
{
    $chunk = static fn (string $type, string $data): string => pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
    return "\x89PNG\r\n\x1a\n" . $chunk('IHDR', pack('NNCCCCC', $side, $side, 8, 2, 0, 0, 0)) . $chunk('IDAT', (string) gzcompress(str_repeat("\0", 1000))) . $chunk('IEND', '');
}

function own(string $sql, array $values): array
{
    return run_query($sql, $values)->fetchAll();
}

/** Everything stored for one account: every row of every table, and every real file. */
function snapshot(int $userId): string
{
    $all = own('SELECT * FROM users WHERE id = ?', [$userId]);
    foreach (own("SELECT TABLE_NAME AS name FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND COLUMN_NAME = 'user_id' ORDER BY TABLE_NAME", []) as $table) {
        $all[$table['name']] = own("SELECT * FROM {$table['name']} WHERE user_id = ? ORDER BY id", [$userId]);
    }
    foreach (all_files($userId) as $file) {
        foreach (glob(APP_ROOT . "/storage/uploads/{$file['stored_name']}*") as $path) {
            $all['disk'][] = basename($path) . md5_file($path);
        }
    }
    return md5(serialize($all));
}

function files_on_disk(): int
{
    return count(glob(APP_ROOT . '/storage/uploads/*.*') ?: []);
}

function media(string $publicId, string $size = 'large'): string
{
    return (string) media_url($publicId, $size);
}

$tag = 'test-' . bin2hex(random_bytes(4));
$startFiles = files_on_disk();
register_shutdown_function(static function () use ($tag): void {
    foreach (own('SELECT id FROM users WHERE username LIKE ?', ["$tag-%"]) as $user) {
        $files = all_files((int) $user['id']);
        delete_account((int) $user['id']);
        remove_stored($files);
    }
    clear_my_limits();
});
clear_my_limits();

[$profilePage, $projectsPage, $editPage] = [dashboard_url('profile'), dashboard_url('projects'), dashboard_url('project-edit')];
$people = [];
foreach (['ana', 'ben'] as $name) {
    $visitor = new Visitor();
    $visitor->post(url('register'), ['full_name' => ucfirst($name) . ' Test', 'username' => "$tag-$name", 'email' => "$tag-$name@example.com",
        'password' => 'correct horse battery', 'password_again' => 'correct horse battery', 'terms' => '1']);
    $people[$name] = [$visitor, (int) find_account_by_login("$tag-$name")['id']];
}
[[$ana, $anaId], [$ben, $benId]] = array_values($people);

echo "Projects\n";
$ana->post($editPage, ['action' => 'save', 'title' => '', 'short_description' => 'Kept after a mistake', 'problem' => 'Also kept', 'live_url' => 'javascript:alert(1)']);
check('a missing title is refused and typed text stays', $ana->status === 422 && $ana->has('Give your project a title') && $ana->has('Kept after a mistake') && $ana->has('Also kept'));
check('a javascript: link is refused', $ana->has('Enter a web address'));
$ana->upload($editPage, ['action' => 'save', 'title' => "Lola's Recipe Archive", 'short_description' => 'Family recipes, saved.', 'technologies' => 'PHP, MySQL,, php ,Figma',
    'full_description' => "First line\nSecond line", 'key_features' => "Search\nPrint", 'dev_status' => 'Live', 'video_url' => 'https://youtu.be/dQw4w9WgXcQ', 'github_url' => 'github.com/ana/recipes',
    'link_label[0]' => 'Slides', 'link_url[0]' => 'https://example.com/slides', 'cover_alt' => 'A recipe card', 'user_id' => $benId, 'is_published' => '1'],
    [['cover', 'cover.jpg', picture()]]);
$first = own('SELECT * FROM projects WHERE user_id = ?', [$anaId])[0] ?? null;
$firstId = (int) ($first['id'] ?? 0);
check('a project is created, with a cover', $ana->status === 303 && $first && $first['cover_file_id'] !== null);
check('the address is made from the title', $first['slug'] === 'lolas-recipe-archive', (string) $first['slug']);
check('technologies are tidied', $first['technologies'] === 'PHP, MySQL, Figma', (string) $first['technologies']);
check('https:// is added when missing', $first['github_url'] === 'https://github.com/ana/recipes');
check('extra links are saved', project_links($anaId, $firstId) === [['label' => 'Slides', 'url' => 'https://example.com/slides']]);
check('hidden fields such as user_id and is_published are ignored', (int) $first['is_published'] === 0 && own('SELECT id FROM projects WHERE user_id = ?', [$benId]) === []);
$edit = dashboard_url('project-edit', ['id' => $firstId]);
$ana->post($editPage, ['action' => 'save', 'title' => "Lola's Recipe Archive", 'short_description' => 'Same title again.']);
$ana->post($editPage, ['action' => 'save', 'title' => 'Third', 'short_description' => 'Another one.']);
$ids = ordered_ids('projects', $anaId);
check('a second project with the same title gets its own address', own('SELECT slug FROM projects WHERE id = ?', [$ids[1]])[0]['slug'] === 'lolas-recipe-archive-2');
$fields = ['action' => 'save', 'title' => 'New title', 'short_description' => 'Changed', 'slug' => 'lolas-recipe-archive'];
check('an address already in use is refused', $ana->post(dashboard_url('project-edit', ['id' => $ids[1]]), $fields)->status === 422 && $ana->has('Another of your projects uses this address'));
$ana->post($edit, $fields + ['results' => 'It works']);
$saved = find_project($anaId, $firstId);
check('editing saves changes and keeps the cover', $saved['title'] === 'New title' && $saved['results'] === 'It works' && $saved['cover_file_id'] === $first['cover_file_id']);
check('changes are still there after a reload', $ana->get($edit)->has('New title') && $ana->has('It works'));
$ana->post($projectsPage, ['action' => 'down', 'id' => $firstId]);
check('moving down changes the order', ordered_ids('projects', $anaId) === [$ids[1], $firstId, $ids[2]]);
check('Undo is offered and restores the order', $ana->get($projectsPage)->has('>Undo<') && $ana->post($projectsPage, ['action' => 'order', 'order' => implode(',', $ids)])->status === 303 && ordered_ids('projects', $anaId) === $ids);
check('an order with a repeated project is refused', $ana->post($projectsPage, ['action' => 'order', 'order' => "$ids[0],$ids[0],$ids[1]"])->status === 303 && ordered_ids('projects', $anaId) === $ids);
foreach (['publish' => ['is_published', 1], 'feature' => ['is_featured', 1], 'unfeature' => ['is_featured', 0], 'unpublish' => ['is_published', 0]] as $action => [$flag, $value]) {
    $ana->post($projectsPage, ['action' => $action, 'id' => $firstId]);
    check("$action works", (int) find_project($anaId, $firstId)[$flag] === $value);
}

echo "\nImages\n";
$file = static fn (string $name): array => own("SELECT f.* FROM files f JOIN portfolio_profiles p ON p.{$name}_file_id = f.id WHERE p.user_id = ?", [$anaId])[0] ?? [];
$send = static fn (string $kind, string $name, string $content): Visitor => $ana->upload($profilePage, ['action' => 'upload', 'kind' => $kind], [[$kind, $name, $content]]);
foreach (['jpeg' => 'me.jpg', 'png' => 'me.PNG', 'webp' => 'me.webp'] as $type => $name) {
    check("$type is accepted", $send('photo', $name, picture($type))->status === 303 && $file('photo')['mime'] === 'image/webp');
}
$beforeBad = snapshot($anaId);
$php = '<?php echo "hacked"; ?>';
foreach ([
    'a PHP file renamed to .jpg' => ['shell.jpg', $php],
    'a real picture named .php' => ['shell.php', picture()],
    'a real picture named .jpg.php' => ['shell.jpg.php', picture()],
    'SVG' => ['logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'],
    'SVG named .png' => ['logo.png', '<svg xmlns="http://www.w3.org/2000/svg"></svg>'],
    'GIF named .jpg' => ['a.jpg', picture('gif')],
    'PNG named .jpg' => ['a.jpg', picture('png')],
    'a broken JPG' => ['a.jpg', substr(picture(), 0, 30)],
    'an empty file' => ['a.jpg', ''],
    'a tiny file that unpacks to 30000 by 30000 pixels' => ['a.png', giant_png(30000)],
    'a PDF as a photo' => ['a.jpg', "%PDF-1.4\n"],
] as $label => [$name, $content]) {
    check("refused: $label", $send('photo', $name, $content)->status === 422, (string) $ana->status);
}
$big = $send('photo', 'big.jpg', picture() . random_bytes(6 * 1048576));
check('refused: a 6 MB file, with the limit named', in_array($big->status, [413, 422], true) && $big->has(' MB'), (string) $big->status);
check('nothing changed after all those', snapshot($anaId) === $beforeBad);
$send('photo', 'evil.jpg', with_photo_notes(picture(), 6) . $php);
$stored = $file('photo');
$disk = '';
foreach (glob(APP_ROOT . "/storage/uploads/{$stored['stored_name']}*") as $path) {
    $disk .= file_get_contents($path);
}
check('code and location hidden in a photo are removed', $disk !== '' && !str_contains($disk, 'hacked') && !str_contains($disk, 'SECRET') && !str_contains($disk, 'Spy') && !str_contains($disk, 'Exif'));
$corner = [1 => 'top left', 2 => 'top right', 3 => 'bottom right', 4 => 'bottom left', 5 => 'top left', 6 => 'top right', 7 => 'bottom right', 8 => 'bottom left'];
$right = true;
foreach ($corner as $turn => $expected) {
    $send('photo', 'turned.jpg', with_photo_notes(picture('jpeg', 60, 40), $turn));
    $image = imagecreatefromwebp(stored_path($file('photo')['stored_name'], 'image/webp'));
    [$w, $h] = [imagesx($image), imagesy($image)];
    $points = ['top left' => [5, 5], 'top right' => [$w - 6, 5], 'bottom left' => [5, $h - 6], 'bottom right' => [$w - 6, $h - 6]];
    $red = array_keys(array_filter($points, static fn (array $at): bool => ((imagecolorat($image, ...$at) >> 16) & 255) > 150));
    $right = $right && $red === [$expected] && [$w, $h] === ($turn > 4 ? [40, 60] : [60, 40]);
}
check('all 8 ways a phone can turn a photo come out upright', $right);
$send('photo', 'wide.jpg', picture('jpeg', 3000, 1500));
$stored = $file('photo');
$thumb = getimagesize(stored_path($stored['stored_name'], 'image/webp', 'thumb'));
check('two sizes are made: 1600 and 480 pixels', [(int) $stored['width'], (int) $stored['height'], $thumb[0], $thumb[1]] === [1600, 800, 480, 240]);
$image = imagecreatetruecolor(20, 20);
imagesavealpha($image, true);
imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
ob_start();
imagepng($image);
$send('logo', 'clear.png', (string) ob_get_clean());
$logo = imagecreatefromwebp(stored_path($file('logo')['stored_name'], 'image/webp'));
check('transparent logos stay transparent', ((imagecolorat($logo, 5, 5) >> 24) & 127) === 127);
$old = $stored['stored_name'];
$send('photo', 'new.jpg', picture());
check('replacing a photo deletes the old files', glob(APP_ROOT . "/storage/uploads/$old*") === []);

echo "\nResume\n";
check('a picture is refused as a resume', $send('resume', 'cv.pdf', picture())->status === 422);
$send('resume', 'Ana Résumé.pdf', "%PDF-1.4\nAna's resume\n%%EOF");
$resume = $file('resume');
check('a PDF is accepted and hidden at first', $resume !== [] && (int) find_profile($anaId)['show_resume'] === 0);
$ana->get(media($resume['public_id']));
check('it downloads, with its own name', $ana->status === 200 && str_contains($ana->body, "Ana's resume") && str_contains($ana->headers, 'attachment; filename=') && str_contains($ana->headers, rawurlencode('Ana Résumé.pdf')));

echo "\nGallery\n";
$ana->upload($edit, ['action' => 'gallery', 'do' => 'upload'], [['images[]', 'one.jpg', picture()], ['images[]', 'two.png', picture('png')], ['images[]', 'three.webp', picture('webp')]]);
$images = ordered_ids('project_images', $anaId, $firstId);
check('three images are added at once', count($images) === 3);
$ana->post($edit, ['action' => 'gallery', 'do' => "down:$images[0]", "alt[$images[0]]" => 'The front page']);
check('moving also saves the typed description', ordered_ids('project_images', $anaId, $firstId) === [$images[1], $images[0], $images[2]] && own('SELECT alt_text FROM project_images WHERE id = ?', [$images[0]])[0]['alt_text'] === 'The front page');
$ana->extra = ['X-Partial: 1'];
$answer = json_decode($ana->post($edit, ['action' => 'gallery', 'do' => "delete:$images[2]"])->body, true);
$ana->extra = [];
check('deleting without a reload returns the new gallery', ($answer['message'] ?? '') === 'Image deleted' && substr_count($answer['html'], '<li ') === 2);
$many = array_fill(0, 11, ['images[]', 'x.jpg', picture()]);
$ana->upload($edit, ['action' => 'gallery', 'do' => 'upload'], $many);
check('the gallery stops at 12 images', $ana->status === 422 && count(ordered_ids('project_images', $anaId, $firstId)) === 12 && $ana->has('holds 12 images'));

echo "\nProfile and links\n";
$ana->post($profilePage, ['action' => 'save', 'full_name' => 'Ana Test', 'professional_title' => 'Designer', 'intro' => str_repeat('a', 161), 'bio' => 'My story', 'phone' => '+63 900 000 0000']);
check('an intro of 161 characters is refused and the rest stays', $ana->status === 422 && $ana->has('Shorten this by 1 character') && $ana->has('My story'));
$ana->post($profilePage, ['action' => 'save', 'full_name' => 'Ana Test', 'professional_title' => 'Designer', 'intro' => 'Hello', 'bio' => "Line one\nLine two", 'phone' => '+63 900 000 0000', 'contact_email' => 'work@example.com']);
$profile = find_profile($anaId);
check('the profile is saved, line breaks included', $profile['professional_title'] === 'Designer' && $profile['bio'] === "Line one\nLine two");
check('every contact detail starts hidden', array_sum([$profile['show_email'], $profile['show_phone'], $profile['show_location'], $profile['show_availability']]) === 0);
$ana->post($profilePage, ['action' => 'link-save', 'id' => '', 'platform' => 'github', 'url' => 'github.com/ana', 'label' => '']);
$ana->post($profilePage, ['action' => 'link-save', 'id' => '', 'platform' => 'custom', 'url' => 'https://example.com/blog', 'label' => 'Blog', 'is_visible' => '1']);
$links = social_links($anaId);
check('links are added, hidden unless asked', count($links) === 2 && (int) $links[0]['is_visible'] === 0 && (int) $links[1]['is_visible'] === 1);
$linkId = (int) $links[0]['id'];
$ana->post($profilePage, ['action' => 'link-show', 'id' => $linkId]);
$ana->post($profilePage, ['action' => 'link-down', 'id' => $linkId]);
check('show and reorder work', (int) social_links($anaId)[1]['id'] === $linkId && (int) social_links($anaId)[1]['is_visible'] === 1);
foreach (['javascript:alert(1)', 'JaVaScRiPt://example.com/%0aalert(1)', 'data:text/html,x', 'ftp://example.com', '//example.com', 'https://user:pass@example.com', "https://example.com/\"onclick=x", 'https://'] as $bad) {
    $refusedLinks[] = $ana->post($profilePage, ['action' => 'link-save', 'id' => '', 'platform' => 'website', 'url' => $bad, 'label' => ''])->status;
}
check('8 kinds of dangerous or broken links are refused', array_unique($refusedLinks) === [422] && count(social_links($anaId)) === 2, implode(' ', $refusedLinks));

echo "\nBen tries to reach everything Ana owns\n";
$ben->post($editPage, ['action' => 'save', 'title' => 'Ben project', 'short_description' => 'Mine.']);
$benProject = ordered_ids('projects', $benId)[0];
$ben->upload(dashboard_url('project-edit', ['id' => $benProject]), ['action' => 'gallery', 'do' => 'upload'], [['images[]', 'b.jpg', picture()]]);
$benImage = ordered_ids('project_images', $benId, $benProject)[0];
$ben->post($profilePage, ['action' => 'link-save', 'id' => '', 'platform' => 'github', 'url' => 'github.com/ben', 'label' => '']);
$benLink = (int) social_links($benId)[0]['id'];
$ben->get($profilePage);
$token = $ben->token();
$anaBefore = snapshot($anaId);
$benBefore = snapshot($benId);
$tries = 0;
$leaks = [];
$expect404 = static function (string $label, Visitor $visitor) use (&$tries, &$leaks): void {
    $tries++;
    if ($visitor->status !== 404) {
        $leaks[] = "$label gave $visitor->status";
    }
};
$group = static function (string $label) use (&$tries, &$leaks, $anaId, $benId, $anaBefore, $benBefore): void {
    $same = snapshot($anaId) === $anaBefore && snapshot($benId) === $benBefore;
    check("$label: $tries tries, all 404, nothing changed", $leaks === [] && $same, implode('; ', $leaks) . ($same ? '' : ' DATA CHANGED'));
    $tries = 0;
    $leaks = [];
};
$benEdit = dashboard_url('project-edit', ['id' => $benProject]);
$image = ordered_ids('project_images', $anaId, $firstId)[0];

$expect404('open editor', $ben->get($edit));
$expect404('open delete page', $ben->get(dashboard_url('projects', ['delete' => $firstId])));
$expect404('open image delete page', $ben->get(dashboard_url('project-edit', ['id' => $firstId, 'delete-image' => $image])));
$expect404('open image delete page through own project', $ben->get(dashboard_url('project-edit', ['id' => $benProject, 'delete-image' => $image])));
$expect404('open link', $ben->get(dashboard_url('profile', ['link' => $linkId])));
$expect404('open link delete page', $ben->get(dashboard_url('profile', ['delete-link' => $linkId])));
$expect404('preview', $ben->get(url('project', ['username' => "$tag-ana", 'slug' => 'lolas-recipe-archive'], ['preview' => 1])));
$group('view');

$expect404('edit', $ben->post($edit, ['action' => 'save', 'title' => 'Taken over', 'short_description' => 'x', '_csrf' => $token]));
$expect404('replace cover', $ben->upload($edit, ['action' => 'save', 'title' => 'Taken over', 'short_description' => 'x', '_csrf' => $token], [['cover', 'c.jpg', picture()]]));
$expect404('edit link', $ben->post($profilePage, ['action' => 'link-save', 'id' => $linkId, 'platform' => 'github', 'url' => 'https://evil.example', '_csrf' => $token]));
$group('edit');

foreach (['publish', 'unpublish', 'feature', 'unfeature', 'up', 'down', 'delete'] as $action) {
    $expect404($action, $ben->post($projectsPage, ['action' => $action, 'id' => $firstId, '_csrf' => $token]));
}
foreach (['link-up', 'link-down', 'link-show', 'link-hide', 'link-delete'] as $action) {
    $expect404($action, $ben->post($profilePage, ['action' => $action, 'id' => $linkId, '_csrf' => $token]));
}
$group('publish, feature, move, hide and delete');

$expect404('order', $ben->post($projectsPage, ['action' => 'order', 'order' => implode(',', array_reverse($ids)), '_csrf' => $token]));
$expect404('order mixed with own', $ben->post($projectsPage, ['action' => 'order', 'order' => "$benProject,$firstId", '_csrf' => $token]));
$expect404('link order', $ben->post($profilePage, ['action' => 'link-order', 'order' => "$linkId,$benLink", '_csrf' => $token]));
$expect404('gallery order', $ben->post($benEdit, ['action' => 'gallery', 'do' => "order:$image", '_csrf' => $token]));
$group('reorder');

foreach ([$edit, $benEdit] as $where) {
    foreach (["up:$image", "down:$image", "delete:$image", "order:$image,$benImage"] as $do) {
        $expect404($do, $ben->post($where, ['action' => 'gallery', 'do' => $do, '_csrf' => $token]));
    }
    $expect404('description', $ben->post($where, ['action' => 'gallery', 'do' => 'alt', "alt[$image]" => 'Taken over', '_csrf' => $token]));
}
$expect404('upload into gallery', $ben->upload($edit, ['action' => 'gallery', 'do' => 'upload', '_csrf' => $token], [['images[]', 'x.jpg', picture()]]));
$group('gallery images, through either project');

$anaFiles = own('SELECT public_id, purpose FROM files WHERE user_id = ?', [$anaId]);
$guest = new Visitor();
foreach ($anaFiles as $row) {
    foreach (['large', 'thumb'] as $size) {
        $expect404("{$row['purpose']} $size", $ben->get(media($row['public_id'], $size)));
        $expect404("{$row['purpose']} $size, logged out", $guest->get(media($row['public_id'], $size)));
    }
}
$group('files through media.php, as Ben and logged out');
$opened = true;
foreach ($anaFiles as $row) {
    $opened = $opened && $ana->get(media($row['public_id']))->status === 200;
}
check('Ana can open all ' . count($anaFiles) . ' of them', $opened);

foreach ([['remove', 'photo'], ['remove', 'resume'], ['resume-show', '']] as [$action, $kind]) {
    $ben->post($profilePage, ['action' => $action, 'kind' => $kind, 'user_id' => $anaId, 'id' => $anaId, '_csrf' => $token]);
}
$ben->post($profilePage, ['action' => 'save', 'full_name' => 'Ben Test', 'user_id' => $anaId, 'id' => $anaId, '_csrf' => $token]);
check('sending Ana\'s user ID changes only Ben\'s own profile', snapshot($anaId) === $anaBefore);
$unknown = $ben->get(dashboard_url('project-edit', ['id' => 999999999]));
$same = preg_replace('/nonce="[^"]*"/', '', $unknown->body) === preg_replace('/nonce="[^"]*"/', '', $ben->get($edit)->body);
check('someone else\'s project and one that does not exist look the same', $unknown->status === 404 && $same);

echo "\nAttacks\n";
foreach (["1' OR '1'='1", '1 OR 1=1', '0 UNION SELECT 1', '-1', '1.0', '1e3', '', "1\0", '99999999999999999999'] as $bad) {
    $statuses[] = $ana->get("$editPage?id=" . rawurlencode($bad))->status;
    $statuses[] = $ana->post($projectsPage, ['action' => 'delete', 'id' => $bad, '_csrf' => $ana->token()])->status;
    $statuses[] = $ana->get(config('BASE_URL') . '/media.php?f=' . rawurlencode($bad))->status;
}
$statuses[] = $ana->get("$editPage?id[]=1")->status;
$statuses[] = $ana->get(config('BASE_URL') . '/media.php?f[]=1')->status;
$statuses[] = $ana->get(config('BASE_URL') . '/media.php?f=../../config.local.php')->status;
$statuses[] = $ana->get(media($resume['public_id'], '../x'))->status;
check(count($statuses) . ' database tricks and odd IDs do nothing', !array_diff($statuses, [404, 403]) && count(ordered_ids('projects', $anaId)) === 3, implode(' ', array_unique($statuses)));
$refused = true;
foreach ([[$profilePage, ['save', 'upload', 'remove', 'resume-show', 'link-save', 'link-delete', 'link-order']], [$projectsPage, ['publish', 'delete', 'order', 'up']], [$edit, ['save', 'gallery']]] as [$page, $actions]) {
    foreach ($actions as $action) {
        foreach ([null, str_repeat('0', 64)] as $wrong) {
            $refused = $refused && $ana->post($page, ['action' => $action, 'id' => $firstId, '_csrf' => $wrong])->status === 403;
        }
    }
}
check('every form refuses a missing or wrong security token', $refused);
$script = '<script>alert(1)</script>"\'><img src=x onerror=alert(1)>';
$ana->post($edit, ['action' => 'save', 'slug' => 'lolas-recipe-archive', 'link_label[]' => $script, 'link_url[]' => 'https://example.com'] + array_fill_keys(
    ['title', 'short_description', 'category', 'role', 'cover_alt', 'full_description', 'problem', 'solution', 'key_features', 'process', 'challenges', 'results'], $script) + ['technologies' => '<script>x</script>']);
check('the script text was really saved', $ana->status === 303 && find_project($anaId, $firstId)['title'] === $script);
$ana->post($edit, ['action' => 'gallery', 'do' => 'alt', "alt[$image]" => $script]);
$ana->post($profilePage, ['action' => 'save', 'full_name' => $script, 'professional_title' => $script, 'intro' => $script, 'bio' => $script, 'phone' => '<script>1</script>', 'location' => $script, 'availability' => $script]);
$ana->post($profilePage, ['action' => 'link-save', 'id' => $linkId, 'platform' => 'custom', 'url' => 'https://example.com', 'label' => $script]);
$preview = url('project', ['username' => "$tag-ana", 'slug' => 'lolas-recipe-archive'], ['preview' => 1]);
$clean = true;
foreach ([$edit, $projectsPage, $profilePage, dashboard_url(), $preview, dashboard_url('projects', ['delete' => $firstId]), dashboard_url('profile', ['link' => $linkId])] as $page) {
    $ana->get($page);
    $clean = $clean && $ana->status === 200 && !str_contains($ana->body, '<script>') && !str_contains($ana->body, '<img src=x');
}
check('script tags in every field appear as plain text on 7 pages', $clean);

echo "\nPublishing\n";
$public = url('project', ['username' => "$tag-ana", 'slug' => 'lolas-recipe-archive']);
$cover = find_project($anaId, $firstId)['cover_public_id'];
$galleryFile = own('SELECT public_id FROM files f JOIN project_images i ON i.file_id = f.id WHERE i.id = ?', [$image])[0]['public_id'];
$photo = find_profile($anaId)['photo_public_id'];
$look = static function () use ($public, $cover, $galleryFile, $photo, $resume): string {
    $visitor = new Visitor();
    return implode(' ', array_map(static fn (string $address): int => $visitor->get($address)->status, [$public, media($cover), media($galleryFile), media($photo), media($resume['public_id'])]));
};
check('the owner can preview an unpublished project', $ana->get($preview)->status === 200 && $ana->has('Preview: only you can see this') && $ana->has('noindex'));
check('nothing published: page, cover, gallery, photo, resume are all 404', $look() === '404 404 404 404 404', $look());
set_project_flag($anaId, $firstId, 'is_published', true);
check('only the project published: all 404', $look() === '404 404 404 404 404', $look());
set_project_flag($anaId, $firstId, 'is_published', false);
run_query('UPDATE portfolio_settings SET is_published = 1 WHERE user_id = ?', [$anaId]);
check('only the portfolio published: just the photo opens', $look() === '404 404 404 200 404', $look());
set_project_flag($anaId, $firstId, 'is_published', true);
check('both published: everything except the hidden resume', $look() === '200 200 200 200 404', $look());
set_resume_public($anaId, true);
check('resume made public: it opens too', $look() === '200 200 200 200 200', $look());
$guest = (new Visitor())->get($public);
check('visitors get no preview bar and no cookie', !$guest->has('only you can see this') && $guest->cookies === []);
check('a preview address shared with others is just the public page', !(new Visitor())->get($preview)->has('only you can see this'));
$guest->get(media($cover));
preg_match('/^ETag: (.+)$/mi', $guest->headers, $etag);
$guest->extra = ['If-None-Match: ' . trim($etag[1] ?? '')];
check('browsers must ask again, and unchanged pictures are not sent twice', str_contains($guest->headers, 'no-cache') && $guest->get(media($cover))->status === 304);
$ana->post($projectsPage, ['action' => 'unpublish', 'id' => $firstId]);
check('unpublishing works at once, even for a cached picture', $guest->get(media($cover))->status === 404 && $look() === '404 404 404 200 200', $look());

echo "\nDeleting\n";
$count = files_on_disk();
$ana->post($edit, ['action' => 'save', 'title' => 'T', 'short_description' => 'S', 'slug' => 'lolas-recipe-archive', 'remove_cover' => '1']);
check('removing a cover deletes its 2 files', files_on_disk() === $count - 2 && $ana->get(media($cover))->status === 404);
$ana->post($projectsPage, ['action' => 'delete', 'id' => $firstId]);
check('deleting a project deletes its 12 gallery images', files_on_disk() === $count - 26 && find_project($anaId, $firstId) === null && $ana->get(media($galleryFile))->status === 404);
$ana->post($profilePage, ['action' => 'remove', 'kind' => 'resume']);
check('removing the resume deletes it and turns its switch off', $ana->get(media($resume['public_id']))->status === 404 && (int) find_profile($anaId)['show_resume'] === 0);
$benNow = snapshot($benId);
$ana->post(dashboard_url('settings'), ['action' => 'delete', 'confirm_username' => "$tag-ana", 'current_password' => 'correct horse battery']);
check('deleting an account deletes all its files', find_account($anaId) === null && files_on_disk() === $startFiles + 2);
check('and nothing of the other account', snapshot($benId) === $benNow);

echo "\n$passed passed, $failed failed\n";
exit($failed === 0 ? 0 : 1);
