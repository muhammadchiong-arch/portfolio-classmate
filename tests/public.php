<?php
declare(strict_types=1);

/**
 * Phase 7 tests: public pages, the contact form, messages, search engines and the data download.
 * Run from the project folder while Apache and MySQL are on:
 *   php tests/public.php
 *
 * It uses the real pages. It creates accounts named test-... and deletes them
 * at the end. It needs APP_ENV 'local' and MAIL_MODE 'file'.
 */

require __DIR__ . '/../app/bootstrap.php';
require APP_ROOT . '/app/repositories/export.php';

if (!is_local() || config('MAIL_MODE') !== 'file') {
    exit("These tests need APP_ENV 'local' and MAIL_MODE 'file'.\n");
}
require __DIR__ . '/browser.php';

function rows(string $sql, array $values = []): array
{
    return run_query($sql, $values)->fetchAll();
}

/** The test's emails: those that mention its accounts. */
function mails(string $tag): array
{
    clearstatcache();
    return array_values(array_filter(glob(APP_ROOT . '/storage/mail/*.txt'), static fn (string $file): bool => str_contains((string) file_get_contents($file), $tag)));
}

function set(int $userId, string $table, array $values): void
{
    run_query("UPDATE $table SET " . implode(' = ?, ', array_keys($values)) . ' = ? WHERE user_id = ?', [...array_values($values), $userId]);
}

$tag = 'test-' . bin2hex(random_bytes(4));
register_shutdown_function(static function () use ($tag): void {
    foreach (rows('SELECT id FROM users WHERE username LIKE ?', ["$tag-%"]) as $user) {
        rate_limit_clear('contact-owner', "user:{$user['id']}");
        remove_stored(all_files((int) $user['id']));
        delete_account((int) $user['id']);
    }
    array_map(unlink(...), mails($tag));
    clear_my_limits();
});
clear_my_limits();
foreach (['ana', 'ben'] as $name) {
    $visitor = new Visitor();
    $visitor->post(url('register'), ['full_name' => ucfirst($name) . ' Test', 'username' => "$tag-$name", 'email' => "$tag-$name@example.com",
        'password' => 'correct horse battery', 'password_again' => 'correct horse battery', 'terms' => '1']);
    $people[$name] = [$visitor, (int) find_account_by_login("$tag-$name")['id']];
}
[[$ana, $anaId], [$ben, $benId]] = array_values($people);
$to = static fn (string $route, array $more = [], array $query = [], string $who = 'ana'): string => url($route, ['username' => "$tag-$who"] + $more, $query);
$open = static fn (string $address): Visitor => (new Visitor())->get($address);
$project = static function (int $userId, string $title, bool $published, array $more = []): int {
    [$id] = save_project($userId, null, $more + ['title' => $title, 'slug' => make_slug($title), 'short_description' => "About $title"] + array_fill_keys(PROJECT_FIELDS, ''), [], null);
    set_project_flag($userId, $id, 'is_published', $published);
    return $id;
};

echo "An empty, private portfolio\n";
check('does not exist for visitors', $open($to('portfolio'))->status === 404 && $open($to('projects'))->status === 404 && $open($to('contact'))->status === 404);
check('looks the same as one that was never made', $open($to('portfolio'))->body === $open(url('portfolio', ['username' => 'nobody-has-this']))->body);
check('its owner can preview it', $ana->get($to('portfolio', [], ['preview' => 1]))->status === 200 && $ana->has('only you can see this'));
check('the form is off in a preview', (bool) preg_match('/<button[^>]*disabled[^>]*>\s*<span>Send message/', $ana->body));
check('the preview is closed to guests and other accounts', $open($to('portfolio', [], ['preview' => 1]))->status === 404 && $ben->get($to('portfolio', [], ['preview' => 1]))->status === 404);
check('without ?preview=1 the owner sees what visitors see', $ana->get($to('portfolio'))->status === 404);
set($anaId, 'portfolio_settings', ['is_published' => 1]);
$page = $open($to('portfolio'));
check('once published it opens, with only a contact section', $page->status === 200 && preg_match_all('/<section[^>]* id="(\w+)"/', $page->body, $found) && $found[1] === ['contact'], implode(' ', $found[1] ?? []));
check('and no menu links, photo or project list', !str_contains($page->body, 'public-header__link"') && !str_contains($page->body, '<img') && $open($to('projects'))->status === 404);

echo "\nHidden content\n";
// Every value has its own marker word, so a leak can be named.
$secret = [];
$mark = static function (string $name) use (&$secret): string {
    return $secret[$name] = 'zz' . str_replace(' ', '', $name) . 'zz';
};
update_profile($anaId, ['full_name' => 'Ana Test', 'professional_title' => 'Baker', 'intro' => 'I bake bread.', 'bio' => 'Shown bio.', 'contact_email' => $mark('email') . '@example.com', 'phone' => '555 ' . $mark('phone'),
    'location' => $mark('location'), 'availability' => $mark('availability'), 'show_email' => 0, 'show_phone' => 0, 'show_location' => 0, 'show_availability' => 0]);
$secret['login email'] = "$tag-ana@example.com";
foreach ([['experience', ['title' => 'NAME', 'type' => 'academic', 'organization' => 'Org', 'description' => 'NAME', 'achievements' => 'NAME']], ['education', ['institution' => 'NAME', 'coursework' => 'NAME']],
    ['service', ['title' => 'NAME', 'description' => 'NAME', 'icon' => 'heart']], ['category', ['name' => 'NAME']]] as [$kind, $values]) {
    foreach ([1 => "shown $kind", 0 => "hidden $kind"] as $visible => $label) {
        $word = $visible ? str_replace(' ', '', $label) : $mark($label);
        $made[$label] = save_item($kind, $anaId, null, array_map(static fn (string $value): string => $value === 'NAME' ? $word : $value, $values) + ['is_visible' => $visible]);
    }
}
save_item('skill', $anaId, null, ['name' => 'shownskill', 'category_id' => $made['shown category'], 'is_visible' => 1]);
save_item('skill', $anaId, null, ['name' => $mark('hidden skill'), 'category_id' => $made['shown category'], 'is_visible' => 0]);
save_item('skill', $anaId, null, ['name' => $mark('skill in a hidden category'), 'category_id' => $made['hidden category'], 'is_visible' => 1]);
$emptyCategory = save_item('category', $anaId, null, ['name' => $mark('empty category'), 'is_visible' => 1]);
save_social_link($anaId, null, ['platform' => 'github', 'label' => '', 'url' => 'https://example.com/' . $mark('hidden link'), 'is_visible' => 0]);
save_social_link($anaId, null, ['platform' => 'website', 'label' => '', 'url' => 'https://example.com/shownlink', 'is_visible' => 1]);
$project($anaId, 'Shown project', true);
$draft = $project($anaId, 'Draft ' . $mark('draft project'), false);
$ana->upload(dashboard_url('profile'), ['action' => 'upload', 'kind' => 'resume'], [['resume', $mark('resume name') . '.pdf', "%PDF-1.4\nresume\n%%EOF"]]);
$secret['resume address'] = find_profile($anaId)['resume_public_id'] ?? 'missing';
set($anaId, 'portfolio_settings', ['is_discoverable' => 1]);

$leaks = static function (string $body) use (&$secret): string {
    return implode(', ', array_keys(array_filter($secret, static fn (string $word): bool => stripos($body, $word) !== false)));
};
foreach (array_keys(themes()) as $theme) {
    set($anaId, 'portfolio_settings', ['theme' => $theme]);
    $body = '';
    foreach ([$to('portfolio'), $to('projects'), $to('project', ['slug' => 'shown-project']), url('sitemap')] as $address) {
        $visitor = $open($address);
        $body .= $visitor->status . $visitor->headers . $visitor->body;
    }
    check("$theme: " . count($secret) . ' hidden values are nowhere in the source of 4 pages', $leaks($body) === '', $leaks($body));
    $missing = array_filter(['shownexperience', 'showneducation', 'shownservice', 'showncategory', 'shownskill', 'shownlink', 'Shown project', 'Shown bio.', 'Academic project'], static fn (string $word): bool => !str_contains($body, $word));
    check("$theme: everything shown is there", $missing === [], implode(', ', $missing));
}
check('pages without a form set no cookie, the page with one does', !preg_match('/^set-cookie:/mi', $open($to('projects'))->headers . $open($to('project', ['slug' => 'shown-project']))->headers) && preg_match('/^set-cookie:/mi', $open($to('portfolio'))->headers));
check('a draft project is 404', $open($to('project', ['slug' => make_slug('Draft ' . $secret['draft project'])]))->status === 404);
$ana->get($to('portfolio', [], ['preview' => 1]));
check('the owner sees the draft in the preview, marked as a draft', $ana->has($secret['draft project']) && $ana->has('Draft, hidden from visitors'));
check('but hidden details stay hidden there too', !$ana->has($secret['phone']) && !$ana->has($secret['hidden skill']));
check('links inside the preview stay in the preview', !preg_match('~href="[^"]*/portfolio/[^"?]*"~', str_replace('index.php', '', preg_replace('/<link rel="canonical"[^>]*>/', '', $ana->body))) || !config('PRETTY_URLS'));
set($anaId, 'portfolio_profiles', ['show_email' => 1, 'show_phone' => 1, 'show_location' => 1, 'show_availability' => 1, 'show_resume' => 1]);
$page = $open($to('portfolio'));
check('each detail appears once its switch is on', array_filter(['email', 'phone', 'location', 'availability', 'resume address'], static fn (string $name): bool => !$page->has($secret[$name])) === []);
check('the login email never does', !$page->has($secret['login email']));
$resume = $open(media_url($secret['resume address']));
check('the resume downloads', $resume->status === 200 && str_contains($resume->headers, 'attachment') && str_starts_with($resume->body, '%PDF-'));
foreach (['experiences', 'education', 'services', 'skill_categories', 'projects'] as $table) {
    run_query("UPDATE $table SET " . ($table === 'projects' ? 'is_published' : 'is_visible') . ' = 0 WHERE user_id = ?', [$anaId]);
}
set($anaId, 'portfolio_profiles', ['bio' => null]);
$page = $open($to('portfolio'));
preg_match_all('/<section[^>]* id="(\w+)"/', $page->body, $found);
check('hiding everything removes the sections and their menu links', $found[1] === ['contact'] && !str_contains($page->body, 'public-header__link"'), implode(' ', $found[1]));
set($anaId, 'portfolio_profiles', ['bio' => 'Shown bio.']);
run_query('UPDATE projects SET is_published = 1 WHERE user_id = ? AND id <> ?', [$anaId, $draft]);

echo "\nContent cases in every theme\n";
$long = 'Maria Concepcion Evangelista-Villanueva de los Santos y Buenaventura Macapagal-Dimaculangan';
update_profile($benId, ['full_name' => $long, 'professional_title' => '', 'intro' => '', 'bio' => str_repeat('I bake bread. ', 143), 'contact_email' => '', 'phone' => '', 'location' => '', 'availability' => '',
    'show_email' => 1, 'show_phone' => 1, 'show_location' => 1, 'show_availability' => 1]);
set($benId, 'portfolio_settings', ['is_published' => 1]);
$project($benId, 'Project 1', true);
save_item('experience', $benId, null, ['title' => 'Only a title', 'type' => 'volunteer', 'is_visible' => 1]);
save_item('education', $benId, null, ['institution' => 'Only a name', 'is_visible' => 1]);
save_item('service', $benId, null, ['title' => 'Only a service', 'is_visible' => 1]);
$all = static function (callable $test) use ($benId, $open, $to): string {
    $bad = [];
    foreach (array_keys(themes()) as $theme) {
        set($benId, 'portfolio_settings', ['theme' => $theme]);
        $page = $open($to('portfolio', [], [], 'ben'));
        if ($page->status !== 200 || !$test($page, $theme)) {
            $bad[] = $theme;
        }
    }
    return implode(', ', $bad);
};
$cards = static fn (Visitor $page): int => substr_count($page->body, '<article class="project-card');
$bad = $all(static fn (Visitor $page): bool => $page->has($long) && $page->has('I bake bread.') && !str_contains($page->body, '<img') && $cards($page) === 1 && str_contains($page->body, 'class="cover '));
check('long name, long bio, one project, no photo and no cover: no picture tags at all', $bad === '', $bad);
$bad = $all(static fn (Visitor $page): bool => !preg_match('~<(p|h[1-6]|li|dd)(?![^>]*role="status")[^>]*>\s*</\1>~', $page->body));
check('nothing empty is printed for details that were left blank', $bad === '', $bad);
for ($i = 2; $i <= 30; $i++) {
    $project($benId, "Project $i", true);
}
$bad = $all(static fn (Visitor $page, string $theme): bool => $cards($page) === themes()[$theme]['shown'] && $page->has('View all 30 projects'));
check('30 projects: a few on the page, with a link to the rest', $bad === '', $bad);
$seen = [];
foreach ([1, 2, 3] as $number) {
    $page = $open($to('projects', [], $number > 1 ? ['page' => $number] : [], 'ben'));
    preg_match_all('/<h2 class="h3"><a [^>]*>([^<]+)/', $page->body, $found);
    $seen = [...$seen, ...$found[1]];
}
check('the project pages show all 30 once, in order', $seen === array_map(static fn (int $n): string => "Project $n", range(1, 30)), implode(', ', $seen));
$statuses = array_map(static fn (string $number): int => $open($to('projects', [], ['page' => $number], 'ben'))->status, ['0', '4', '-1', '1x', '99999', "1' OR 1=1"]);
check('made-up page numbers are 404', array_unique($statuses) === [404], implode(' ', $statuses));
set_project_flag($benId, ordered_ids('projects', $benId)[20], 'is_featured', true);
$bad = $all(static fn (Visitor $page): bool => strpos($page->body, 'Project 21') < strpos($page->body, 'Project 2<'));
check('a featured project comes first', $bad === '', $bad);

$words = ['category', 'role', 'technologies', 'dev_status', 'full_description', 'problem', 'solution', 'key_features', 'process', 'challenges', 'results'];
$fill = array_combine($words, array_map(static fn (string $name): string => "filled $name", $words));
$fill += ['live_url' => 'https://example.com/live', 'github_url' => 'https://example.com/code', 'figma_url' => 'https://example.com/design', 'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'];
$fullId = $project($benId, 'Full project', true, $fill);
save_project($benId, $fullId, $fill + ['title' => 'Full project', 'slug' => 'full-project', 'short_description' => 'Everything'] + array_fill_keys(PROJECT_FIELDS, ''), [['label' => 'Slides', 'url' => 'https://example.com/slides'], ['label' => 'Paper', 'url' => 'https://example.com/paper']], null);
$expected = [...array_map(static fn (string $name): string => "filled $name", $words), 'example.com/live', 'example.com/code', 'example.com/design', 'example.com/slides', 'example.com/paper', 'youtube-nocookie.com/embed/dQw4w9WgXcQ', 'View all projects'];
$page = $open($to('project', ['slug' => 'full-project'], [], 'ben'));
$missing = array_filter($expected, static fn (string $word): bool => !$page->has($word));
check('a project with every field, a video and extra links shows all of it', $page->status === 200 && $missing === [], "$page->status " . implode(', ', $missing));
$page = $open($to('project', ['slug' => 'project-2'], [], 'ben'));
check('a project with only a title and a summary shows no empty parts', $page->status === 200 && !str_contains($page->body, 'case__part') && !str_contains($page->body, '<iframe'));

echo "\nContact form\n";
$form = $to('portfolio');
$post = $to('contact');
$good = ['name' => 'Vera Visitor', 'email' => 'vera@example.com', 'subject' => 'A cake', 'message' => "Hello Ana,\n\ncan you bake a cake for $tag?", 'leave_empty' => ''];
$vera = new Visitor();
$messages = static fn (int $userId): array => rows('SELECT * FROM contact_messages WHERE user_id = ? ORDER BY id', [$userId]);
$bad = [];
foreach (['no name' => ['name' => ''], 'long name' => ['name' => str_repeat('a', 101)], 'no email' => ['email' => ''], 'bad email' => ['email' => 'vera'], 'two emails' => ['email' => 'a@example.com, b@example.com'],
    'email with a new line' => ['email' => "vera@example.com\nBcc: x@example.com"], 'long subject' => ['subject' => str_repeat('a', 151)], 'short message' => ['message' => 'Hi'], 'spaces only' => ['message' => str_repeat(' ', 50)],
    'long message' => ['message' => str_repeat('a', 3001)]] as $label => $change) {
    $vera->post($post, $change + $good, $form);
    if ($vera->status !== 422 || !$vera->has('needs your attention') || !$vera->has('value="A cake"') === ($label !== 'long subject')) {
        $bad[] = "$label ($vera->status)";
    }
}
check('10 kinds of mistakes are explained and the text is kept', $bad === [] && $messages($anaId) === [], implode(', ', $bad));
$vera->post($post, $good + ['_csrf' => null], $form);
check('without its token it sends nothing, and keeps the text', $vera->status === 403 && $vera->has('can you bake a cake') && $messages($anaId) === []);
$vera->post($post, ['_csrf' => str_repeat('0', 64)] + $good, $form);
check('a wrong token is refused too', $vera->status === 403 && $messages($anaId) === []);
$vera->post($post, ['leave_empty' => 'http://spam.example'] + $good, $form);
check('a program that fills in every field is refused', $vera->status === 422 && $vera->has('automatic message') && $messages($anaId) === []);

$anaMail = count(mails($tag));
$vera->post($post, ['user_id' => $benId, 'status' => 'archived'] + $good, $form);
$stored = $messages($anaId);
check('a good message is stored for the right owner only', $vera->status === 303 && count($stored) === 1 && $messages($benId) === [] && $stored[0]['status'] === 'unread'
    && $stored[0]['body'] === $good['message'] && $stored[0]['sender_email'] === 'vera@example.com');
check('the visitor is told once', $vera->get($form)->has('Message sent') && !$vera->get($form)->has('Message sent'));
usleep(300000); // The email goes out after the visitor has their answer.
$new = array_slice(mails($tag), $anaMail);
$mail = $new ? (string) file_get_contents($new[0]) : '';
check('the owner gets one email, and the visitor is only the reply address', count($new) === 1 && str_starts_with($mail, "To: $tag-ana@example.com\nReply-To: Vera Visitor <vera@example.com>\n") && str_contains($mail, 'can you bake a cake'));
check('the time of that email is noted', $messages($anaId)[0]['emailed_at'] !== null);

// The page after sending shows "Message sent" instead of the form, so each new message starts by opening it again.
$send = static function (array $change) use ($vera, $form, $post, $good): Visitor {
    $vera->get($form);
    return $vera->post($post, $change + $good, $form);
};
$send(['name' => "Eve\r\nBcc: victim@example.com", 'subject' => "Hi\nX-Bad: 1"]);
usleep(300000);
$mail = implode('', array_filter(array_map(file_get_contents(...), mails($tag)), static fn (string $text): bool => str_contains($text, 'Reply-To: Eve')));
check('line breaks in a name cannot add email headers', count($messages($anaId)) === 2 && $mail !== '' && !preg_match('/^(Bcc|X-Bad):/mi', explode("\n\n", $mail)[0]));

foreach (['Third', 'Fourth', 'Fifth', 'Sixth'] as $name) {
    $send(['name' => $name]);
}
check('the sixth message in an hour from one connection has to wait', $vera->status === 429 && $vera->has('Try again in') && $vera->has('can you bake a cake') && count($messages($anaId)) === 5, "$vera->status, " . count($messages($anaId)));
$other = new Visitor();
$other->post($to('contact', [], [], 'ben'), $good, $to('portfolio', [], [], 'ben'));
check('also when writing to someone else', $other->status === 429 && $messages($benId) === []);
clear_my_limits();
for ($i = 0; $i < 30; $i++) {
    rate_limit('contact-owner', "user:$benId");
}
$other->post($to('contact', [], [], 'ben'), $good, $to('portfolio', [], [], 'ben'));
check('an owner receives at most 30 an hour, whoever sends them', $other->status === 429 && $other->has('many messages') && $messages($benId) === []);
clear_my_limits();

$folder = APP_ROOT . '/storage/mail';
$mode = fileperms($folder) & 0777;
rate_limit_clear('contact-owner', "user:$anaId");
// The folder cannot be moved on Windows while in use, so this part is skipped when the move fails.
if (@rename($folder, "$folder-off")) {
    $send(['name' => 'Kept']);
    usleep(300000);
    rename("$folder-off", $folder);
    $last = array_slice($messages($anaId), -1)[0];
    check('when the email fails, the message is still there', $vera->status === 303 && $last['sender_name'] === 'Kept' && $last['emailed_at'] === null);
} else {
    echo "  skip  email failure (the mail folder could not be moved)\n";
}
check('opening the form address goes back to the form', $open($post)->status === 303 && $vera->get($post)->location === "$form#contact");
set($anaId, 'portfolio_settings', ['is_published' => 0]);
$count = count($messages($anaId));
$token = $vera->get($to('portfolio', [], [], 'ben'))->token();
check('a private portfolio takes no messages', $vera->post($post, ['_csrf' => $token] + $good)->status === 404 && count($messages($anaId)) === $count);
set($anaId, 'portfolio_settings', ['is_published' => 1]);

echo "\nMessages\n";
$inbox = dashboard_url('messages');
$first = (int) $messages($anaId)[0]['id'];
$status = static fn () => find_message($anaId, $first)['status'];
$one = dashboard_url('messages', ['id' => $first]);
check('the owner sees them, with a count in the menu', $ana->get($inbox)->has('Vera Visitor') && preg_match('/sidebar__count">' . $count . '</', $ana->body));
check('opening one changes nothing by itself', $ana->get($one)->has('can you bake a cake') && $status() === 'unread');
check('the reply opens an email to the visitor', $ana->has('mailto:vera@example.com?subject=Re%3A%20A%20cake'));
$ana->post($inbox, ['action' => 'read', 'id' => $first, 'opened' => '1'], $one);
check('the page then marks it as read', $ana->status === 204 && $status() === 'read');
$ana->post($inbox, ['action' => 'replied', 'id' => $first], $one);
$ana->post($inbox, ['action' => 'read', 'id' => $first, 'opened' => '1'], $one);
check('marked as replied, and an old tab does not undo it', $status() === 'replied');
$ana->post($inbox, ['action' => 'archive', 'id' => $first], $one);
check('archived messages leave the inbox, with Undo', $status() === 'archived' && $ana->get($inbox)->has('>Undo<') && !str_contains($ana->body, "id=$first\"") && $ana->get(dashboard_url('messages', ['status' => 'archived']))->has('Vera Visitor'));
$ana->post($inbox, ['action' => 'replied', 'id' => $first], $one);
check('Undo puts it back as it was', $status() === 'replied');
$ana->post($inbox, ['action' => 'archive', 'id' => $first], $one);
$ana->post($inbox, ['action' => 'restore', 'id' => $first], $one);
check('it can leave the archive later', $status() === 'read');
$ana->post($inbox, ['action' => 'unread', 'id' => $first], $one);
check('marked as unread again', $status() === 'unread' && $ana->location === $inbox);
$filters = array_map(static fn (string $name): int => $ana->get(dashboard_url('messages', ['status' => $name]))->status, ['unread', 'read', 'replied', 'archived']);
check('every filter opens, a made-up one is 404', array_unique($filters) === [200] && $ana->get(dashboard_url('messages', ['status' => "x' OR 1=1"]))->status === 404);

$before = $messages($anaId);
$statuses = [$ben->get($one)->status, $ben->get(dashboard_url('messages', ['delete' => $first]))->status];
foreach (['read', 'unread', 'replied', 'archive', 'restore', 'delete'] as $action) {
    $statuses[] = $ben->post($inbox, ['action' => $action, 'id' => $first, 'user_id' => $anaId], dashboard_url('settings'))->status;
}
check('another account gets 404 for every action and changes nothing', array_unique($statuses) === [404] && $messages($anaId) === $before, implode(' ', $statuses));
check('and sees none of them in its list', !$ben->get($inbox)->has('Vera'));
$statuses = array_map(static fn (string $id): int => $ana->get(dashboard_url('messages', ['id' => $id]))->status, ['0', '-1', "$first OR 1=1", "$first' --", '999999999', '']);
check('odd IDs are 404', array_unique($statuses) === [404], implode(' ', $statuses));
$refused = array_map(static fn (?string $token): int => $ana->post($inbox, ['action' => 'delete', 'id' => $first, '_csrf' => $token])->status, [null, str_repeat('0', 64)]);
check('a missing or wrong token is refused', $refused === [403, 403] && $messages($anaId) === $before);
check('guests are sent to log in', in_array($open($inbox)->status, [302, 303], true) && str_contains($open($one)->location, 'login'));
$ana->post($inbox, ['action' => 'delete', 'id' => $first], $one);
check('deleting removes it for good', find_message($anaId, $first) === null && count($messages($anaId)) === count($before) - 1);
check('the history does not keep the sender', $ana->get(dashboard_url())->has('Deleted a message') && !$ana->has('Vera'));

echo "\nScript tags and links\n";
$script = '<script>alert(1)</script>"\'><img src=x onerror=alert(1)>';
clear_my_limits();
$send(['name' => $script, 'subject' => $script, 'message' => $script]);
$evil = (int) array_slice($messages($anaId), -1)[0]['id'];
$clean = true;
foreach ([$inbox, dashboard_url('messages', ['id' => $evil]), dashboard_url('messages', ['delete' => $evil])] as $address) {
    $ana->get($address);
    $clean = $clean && $ana->status === 200 && $ana->has('<script>alert(1)') && !str_contains($ana->body, '<script>') && !str_contains($ana->body, '<img src=x');
}
check('a message full of script tags is plain text on 3 pages', $clean);
$close = "</script>$script";
update_profile($anaId, ['full_name' => mb_substr($close, 0, 100), 'professional_title' => $script, 'intro' => $script, 'bio' => $script, 'contact_email' => 'a@example.com', 'phone' => mb_substr($script, 0, 40), 'location' => $script, 'availability' => $script,
    'show_email' => 1, 'show_phone' => 1, 'show_location' => 1, 'show_availability' => 1]);
set($anaId, 'portfolio_settings', ['hero_heading' => $script, 'hero_text' => $script, 'footer_text' => $script, 'projects_button_label' => '<b>x</b>', 'contact_button_label' => '<b>x</b>', 'resume_button_label' => '<b>x</b>', 'seo_title' => mb_substr($script, 0, 70), 'seo_description' => $script]);
foreach ([['experiences', 'title'], ['experiences', 'achievements'], ['education', 'institution'], ['services', 'title'], ['skills', 'name'], ['skill_categories', 'name'], ['projects', 'title'], ['projects', 'technologies'], ['projects', 'short_description']] as [$table, $column]) {
    run_query("UPDATE $table SET $column = ?" . (in_array($table, ['projects', 'skills'], true) ? '' : ', is_visible = 1') . ' WHERE user_id = ?', [$script, $anaId]);
}
$bad = [];
foreach (array_keys(themes()) as $theme) {
    set($anaId, 'portfolio_settings', ['theme' => $theme]);
    foreach ([$to('portfolio'), $to('projects'), $to('project', ['slug' => 'shown-project']), url('sitemap')] as $address) {
        $visitor = $open($address);
        $rest = str_replace('<script type="application/ld+json">', '', $visitor->body);
        if ($visitor->status !== 200 || preg_match('~<script>|<img src=x|<b>x~', $rest) || substr_count($rest, '</script>') !== preg_match_all('~<script (src|type="module" src)=~', $rest) + substr_count($visitor->body, 'ld+json')) {
            $bad[] = "$theme $address";
        }
    }
}
check('script tags in every field are plain text on 16 pages', $bad === [], implode(', ', $bad));
$page = $open($form);
preg_match('~<script type="application/ld\+json">(.*?)</script>~s', $page->body, $found);
$person = json_decode($found[1] ?? '', true);
check('the data for search engines is still valid', is_array($person) && $person['@type'] === 'Person' && $person['jobTitle'] === $script);
check('outside links are safe', !preg_match('~href="(javascript|data):~i', $page->body) && !preg_match('~<a [^>]*href="https://example\.com[^>]*>~', preg_replace('~<a [^>]*rel="noopener"[^>]*>~', '', $page->body)));

echo "\nSearch engines\n";
$clear = ['full_name' => 'Ana Test', 'professional_title' => 'Baker', 'intro' => 'I bake bread.', 'bio' => 'Bio', 'contact_email' => '', 'phone' => '', 'location' => '', 'availability' => '', 'show_email' => 0, 'show_phone' => 0, 'show_location' => 0, 'show_availability' => 0];
update_profile($anaId, $clear);
run_query("UPDATE projects SET title = 'Shown project', short_description = 'Bread' WHERE user_id = ? AND id <> ?", [$anaId, $draft]);
set($anaId, 'portfolio_settings', ['hero_heading' => null, 'hero_text' => null, 'seo_title' => null, 'seo_description' => null, 'is_discoverable' => 0]);
$pages = [$to('portfolio'), $to('projects'), $to('project', ['slug' => 'shown-project'])];
$robots = static fn (): array => array_map(static fn (string $address): bool => str_contains($open($address)->body, '<meta name="robots" content="noindex">'), $pages);
check('published but not discoverable: noindex, and absent from the sitemap', $robots() === [true, true, true] && !str_contains($open(url('sitemap'))->body, "$tag-ana"));
$settings = dashboard_url('settings');
$ana->post($settings, ['action' => 'discovery', 'is_discoverable' => '1', 'user_id' => $benId]);
check('the switch in Settings changes that, for this owner only', $robots() === [false, false, false] && !(int) find_settings($benId)['is_discoverable']);
$map = $open(url('sitemap'));
$xml = simplexml_load_string($map->body);
$listed = $xml ? array_map(static fn ($entry): string => (string) $entry->loc, iterator_to_array($xml->url, false)) : [];
check('the sitemap lists the 3 public pages, not the draft', !array_diff($pages, $listed) && count(array_filter($listed, static fn (string $address): bool => str_contains($address, "$tag-"))) === 3 && str_contains($map->headers, 'application/xml'));
$rules = $open(url('robots'));
check('robots.txt closes the dashboard and names the sitemap', str_contains($rules->body, 'Disallow: ' . parse_url(dashboard_url(), PHP_URL_PATH)) && str_contains($rules->body, 'Sitemap: ' . url('sitemap')) && str_contains($rules->headers, 'text/plain'));
$titles = $descriptions = [];
$canonical = true;
foreach ($pages as $address) {
    $page = $open($address . (str_contains($address, '?') ? '&' : '?') . 'from=elsewhere');
    $canonical = $canonical && $page->has('<link rel="canonical" href="' . $address . '">') && $page->has('<meta property="og:url" content="' . $address . '">');
    preg_match('~<title>(.*?)</title>~', $page->body, $title);
    preg_match('~<meta name="description" content="(.*?)">~', $page->body, $description);
    $titles[] = $title[1];
    $descriptions[] = $description[1];
}
check('each page has its own title, description and one true address', $canonical && count(array_unique($titles)) === 3 && count(array_unique($descriptions)) === 3, implode(' | ', [...$titles, ...$descriptions]));
$ana->post($settings, ['action' => 'search', 'seo_title' => str_repeat('a', 71), 'seo_description' => str_repeat('b', 161)]);
check('a search text that is too long is refused and kept', $ana->status === 422 && $ana->has(str_repeat('a', 71)) && find_settings($anaId)['seo_title'] === null);
$ana->post($settings, ['action' => 'search', 'seo_title' => 'Ana, baker in Cebu', 'seo_description' => 'Bread to order.']);
$page = $open($form);
check('a good one is used', $page->has('<title>Ana, baker in Cebu</title>') && $page->has('content="Bread to order."'));
set($anaId, 'portfolio_settings', ['is_published' => 0]);
check('unpublishing closes all of it at once', array_unique(array_map(static fn (string $address): int => $open($address)->status, $pages)) === [404] && !str_contains($open(url('sitemap'))->body, "$tag-ana"));
set($anaId, 'portfolio_settings', ['is_published' => 1]);

echo "\nPublic link and download\n";
check('the overview shows the address of the portfolio', $ana->get(dashboard_url())->has('data-copy="' . $form . '"'));
$ana->post($settings, ['action' => 'export', 'user_id' => $benId]);
$data = json_decode($ana->body, true);
check('the download is a JSON file', $ana->status === 200 && is_array($data) && str_contains($ana->headers, "attachment; filename=\"portfolio-data-$tag-ana-"));
check('it holds the hidden details and the messages of this owner', $data['account']['username'] === "$tag-ana" && count($data['contact_messages']) === count($messages($anaId)) && count($data['projects']) === 2);
check('and nothing of the other account', !str_contains($ana->body, "$tag-ben") && !str_contains($ana->body, 'Project 21'));
$account = find_account($anaId);
$keys = [];
array_walk_recursive($data, static function (mixed $value, int|string $key) use (&$keys): void {
    $keys[$key] = true;
});
check('no password or internal names', !str_contains($ana->body, $account['password_hash']) && !array_filter(array_keys($keys), static fn (int|string $key): bool => (bool) preg_match('/hash|token|validator|session|stored_name|user_id/', (string) $key)), implode(' ', array_keys($keys)));
$tables = array_column(rows("SELECT TABLE_NAME AS name FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND COLUMN_NAME = 'user_id'"), 'name');
check('no table is forgotten', !array_diff($tables, EXPORT_TABLES, EXPORT_SKIPPED), implode(', ', array_diff($tables, EXPORT_TABLES, EXPORT_SKIPPED)));
$refused = [];
foreach (['discovery', 'search', 'export'] as $action) {
    foreach ([null, str_repeat('0', 64)] as $token) {
        $refused[] = $ana->post($settings, ['action' => $action, '_csrf' => $token])->status;
    }
}
check('all three need the security token', array_unique($refused) === [403] && (int) find_settings($anaId)['is_discoverable'] === 1);

echo "\n$passed passed, $failed failed\n";
exit($failed === 0 ? 0 : 1);
