<?php
declare(strict_types=1);

/**
 * Phase 6 tests: skills, experience, education, services and the overview page.
 * Run from the project folder while Apache and MySQL are on:
 *   php tests/content.php
 *
 * It uses the real pages. It creates accounts named test-... and deletes them
 * at the end. It needs APP_ENV 'local'.
 */

require __DIR__ . '/../app/bootstrap.php';
require APP_ROOT . '/app/pages/overview.php';

if (!is_local()) {
    exit("These tests need APP_ENV 'local'.\n");
}
require __DIR__ . '/browser.php';

function rows(string $sql, array $values): array
{
    return run_query($sql, $values)->fetchAll();
}

/** Everything stored for one account, except the log of actions when asked. */
function snapshot(int $userId): string
{
    $all = rows('SELECT * FROM users WHERE id = ?', [$userId]);
    foreach (rows("SELECT TABLE_NAME AS name FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND COLUMN_NAME = 'user_id' ORDER BY TABLE_NAME", []) as $table) {
        $all[$table['name']] = rows("SELECT * FROM {$table['name']} WHERE user_id = ? ORDER BY id", [$userId]);
    }
    return md5(serialize($all));
}

$tag = 'test-' . bin2hex(random_bytes(4));
register_shutdown_function(static function () use ($tag): void {
    foreach (rows('SELECT id FROM users WHERE username LIKE ?', ["$tag-%"]) as $user) {
        delete_account((int) $user['id']);
    }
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

// Valid values for every kind, and one change to make to them.
$full = [
    'category' => [['name' => 'Tools'], ['name' => 'Kitchen tools']],
    'skill' => [['name' => 'Baking', 'icon' => 'fork-knife'], ['name' => 'Bread baking', 'icon' => '']],
    'experience' => [['title' => 'Assistant', 'type' => 'volunteer', 'organization' => 'Food bank', 'location' => 'Cebu', 'start_date_month' => '2', 'start_date_year' => '2022', 'end_date_month' => '11',
        'end_date_year' => '2023', 'description' => "One\nTwo", 'responsibilities' => "Sorting\nPacking", 'achievements' => 'Trained new people'], ['title' => 'Coordinator']],
    'education' => [['institution' => 'City College', 'program' => 'Culinary arts', 'field' => 'Baking', 'location' => 'Cebu', 'start_year' => '2019', 'graduation_year' => '2023', 'description' => 'Text',
        'coursework' => "Bread\nPastry", 'distinctions' => 'Scholar'], ['institution' => 'State College']],
    'service' => [['title' => 'Cakes', 'description' => 'Custom cakes.', 'icon' => 'heart'], ['title' => 'Wedding cakes']],
];
$pageOf = static fn (string $kind): string => dashboard_url(CONTENT_KINDS[$kind]['page']);
$save = static fn (string $kind, array $fields, int|string $id = ''): array => ['action' => 'save', 'kind' => $kind, 'id' => (string) $id, 'is_visible' => '1'] + $fields;
$categoryId = $benCategory = 0;
$anaItems = $benItems = [];

foreach ($full as $kind => [$values, $change]) {
    ['table' => $table, 'name' => $nameColumn, 'noun' => $noun] = CONTENT_KINDS[$kind];
    echo ucfirst($kind) . "\n";
    $page = $pageOf($kind);
    $parent = $kind === 'skill' ? $categoryId : null;
    $more = $kind === 'skill' ? ['category_id' => (string) $categoryId] : [];
    $list = static fn (): array => ordered_ids($table, $anaId, $parent);

    $ana->post($page, $save($kind, $more + [$nameColumn => '', 'description' => 'Kept text']));
    check('an empty name is refused, with help', $ana->status === 422 && $ana->has(CONTENT_KINDS[$kind]['fields'][$nameColumn]['required']) && $list() === []);
    if (isset(CONTENT_KINDS[$kind]['fields']['description'])) {
        check('typed text stays after a mistake', $ana->has('Kept text'));
    }
    $ana->post($page, $save($kind, $more + [$nameColumn => str_repeat('é', 151)] + $values));
    check('151 characters are refused', $ana->status === 422 && $ana->has('Shorten this by 1 character') && $list() === []);

    $ana->post($page, $save($kind, $more + $values + ['user_id' => $benId, 'sort_order' => '99']));
    $id = $list()[0] ?? 0;
    $row = find_item($kind, $anaId, $id) ?? [];
    $kept = true;
    foreach (form_values_for_test($kind, $row) as $name => $value) {
        $kept = $kept && (!isset($values[$name]) || (string) $value === $values[$name]);
    }
    check('create: every field is stored, extra fields are ignored', $ana->status === 303 && $kept && (int) $row['sort_order'] === 1 && ordered_ids($table, $benId, $parent) === []);
    check('it is on the page after a reload', $ana->get($page)->has($values[$nameColumn]));
    check('its form shows what was saved', $ana->get(dashboard_url(CONTENT_KINDS[$kind]['page'], ['kind' => $kind, 'id' => $id]))->status === 200 && $ana->has($values[$nameColumn]));

    $ana->post($page, $save($kind, $more + $change + $values, $id));
    check('edit: the change is stored, in the same record', find_item($kind, $anaId, $id)[$nameColumn] === $change[$nameColumn] && count($list()) === 1);

    foreach (['Second', 'Third'] as $name) {
        $ana->post($page, $save($kind, $more + [$nameColumn => $name] + $values));
    }
    $ids = $list();
    $ana->post($page, ['action' => 'down', 'kind' => $kind, 'id' => $ids[0]]);
    check('reorder: move down', $list() === [$ids[1], $ids[0], $ids[2]]);
    $ana->post($page, ['action' => 'up', 'kind' => $kind, 'id' => $ids[0]]);
    check('reorder: move up', $list() === $ids);
    $ana->post($page, ['action' => 'order', 'kind' => $kind, 'category' => $parent, 'order' => "$ids[2],$ids[0],$ids[1]"]);
    check('reorder: drag, with Undo', $list() === [$ids[2], $ids[0], $ids[1]] && $ana->get($page)->has('>Undo<'));
    $ana->post($page, ['action' => 'order', 'kind' => $kind, 'category' => $parent, 'order' => implode(',', $ids)]);

    $ana->post($page, ['action' => 'hide', 'kind' => $kind, 'id' => $id]);
    check('hide: marked as hidden, with Undo', (int) find_item($kind, $anaId, $id)['is_visible'] === 0 && $ana->get($page)->has('>Undo<') && $ana->has('>Hidden<'));
    $ana->post($page, ['action' => 'show', 'kind' => $kind, 'id' => $id]);
    check('show again', (int) find_item($kind, $anaId, $id)['is_visible'] === 1);

    $question = dashboard_url(CONTENT_KINDS[$kind]['page'], ['kind' => $kind, 'delete' => $ids[2]]);
    check('delete: asks first, and only asking changes nothing', $ana->get($question)->has('Delete Third?') && $list() === $ids);
    $ana->post($page, ['action' => 'delete', 'kind' => $kind, 'id' => $ids[2]]);
    check("delete: the $noun is gone", $list() === [$ids[0], $ids[1]] && $ana->get($question)->status === 404);

    $anaItems[$kind] = $ids[0];
    if ($kind === 'category') {
        $categoryId = $ids[0];
        $ben->post($page, $save($kind, $values));
        $benCategory = ordered_ids($table, $benId)[0];
        $benItems[$kind] = $benCategory;
    } else {
        $ben->post($page, $save($kind, ($kind === 'skill' ? ['category_id' => $benCategory] : []) + $values));
        $benItems[$kind] = ordered_ids($table, $benId, $kind === 'skill' ? $benCategory : null)[0];
    }
    echo "\n";
}

/** Dates are split in two on the form. */
function form_values_for_test(string $kind, array $row): array
{
    foreach (['start_date', 'end_date'] as $name) {
        if (isset($row[$name])) {
            $row["{$name}_month"] = (string) (int) substr($row[$name], 5, 2);
            $row["{$name}_year"] = substr($row[$name], 0, 4);
        }
    }
    return $row;
}

echo "Rules of each form\n";
$experience = $pageOf('experience');
$try = static function (array $fields) use ($ana, $experience, $save): string {
    $ana->post($experience, $save('experience', $fields + ['title' => 'Dates', 'type' => 'employment']));
    return $ana->status === 422 ? (preg_match('/<div data-error-summary.*?<li>(.*?)<\/li>/s', $ana->body, $match) ? trim(strip_tags($match[1])) : '?') : 'saved';
};
$message = $try(['type' => '']);
check('experience needs a type', str_contains($message, 'Choose what kind'), $message);
check('a made up type is refused', str_contains($try(['type' => 'ceo']), 'Choose what kind'));
check('a year without a month is explained', str_contains($try(['start_date_year' => '2020']), 'Choose the month too'));
check('a month without a year is explained', str_contains($try(['start_date_month' => '5']), 'Enter the year too'));
check('month 13 is refused', str_contains($try(['start_date_month' => '13', 'start_date_year' => '2020']), 'Choose a month'));
check('the year 20 is refused', str_contains($try(['start_date_month' => '1', 'start_date_year' => '20']), 'Enter a year between'));
check('an end before the start is refused', str_contains($try(['start_date_month' => '5', 'start_date_year' => '2022', 'end_date_month' => '4', 'end_date_year' => '2022']), 'before the start'));
check('a current role drops its end date', $try(['title' => 'Now', 'is_current' => '1', 'start_date_month' => '5', 'start_date_year' => '2022', 'end_date_month' => '4', 'end_date_year' => '2021']) === 'saved'
    && rows("SELECT end_date FROM experiences WHERE user_id = ? AND title = 'Now'", [$anaId])[0]['end_date'] === null && $ana->get($experience)->has('May 2022 to Present'));
check('no dates at all is fine', $try(['title' => 'Undated', 'type' => 'academic']) === 'saved');
check('school work is labeled as academic', $ana->get($experience)->has('Academic project'));
$ana->post($pageOf('education'), $save('education', ['institution' => 'X', 'start_year' => '2023', 'graduation_year' => '2019']));
check('graduating before starting is refused', $ana->status === 422 && $ana->has('before the start year'));
$ana->post($pageOf('service'), $save('service', ['title' => 'X', 'icon' => '../../secret']));
check('an icon outside the list is refused', $ana->status === 422 && $ana->has('Choose one of the icons'));
$ana->post($pageOf('service'), $save('service', ['title' => 'X', 'description' => str_repeat('a', 601)]));
check('a service description stops at 600 characters', $ana->status === 422);

$skills = $pageOf('skill');
$ana->post($skills, $save('skill', ['name' => 'Another', 'category_id' => $categoryId, 'then' => 'another']));
check('"Save and add another" opens a new form in the same category', str_contains($ana->location, 'id=new') && str_contains($ana->location, "category=$categoryId"));
$second = ordered_ids('skill_categories', $anaId)[1];
$ana->post($skills, $save('skill', ['name' => 'Bread baking', 'category_id' => $second], $anaItems['skill']));
check('a skill can move to another category', (int) find_item('skill', $anaId, $anaItems['skill'])['category_id'] === $second);
$ana->post($skills, ['action' => 'delete', 'kind' => 'category', 'id' => $second]);
check('deleting a category deletes the skills in it, and no others', find_item('skill', $anaId, $anaItems['skill']) === null && count(ordered_ids('skills', $anaId, $categoryId)) === 2);
$anaItems['skill'] = ordered_ids('skills', $anaId, $categoryId)[0];
$rest = CONTENT_LIMIT - count(ordered_ids('services', $anaId));
run_query('INSERT INTO services (user_id, title) VALUES ' . implode(', ', array_fill(0, $rest, "($anaId, 'Filler')")));
$ana->post($pageOf('service'), $save('service', ['title' => 'One too many']));
check('a list stops at ' . CONTENT_LIMIT . ' entries, with the reason', $ana->status === 422 && $ana->has('which is the limit') && count(ordered_ids('services', $anaId)) === CONTENT_LIMIT);
run_query("DELETE FROM services WHERE user_id = ? AND title = 'Filler'", [$anaId]);

echo "\nBen tries to reach what Ana owns\n";
$ben->get($skills);
$token = $ben->token();
$ben->get($skills); // Shows any waiting message, so that nothing is left to change.
$before = [snapshot($anaId), snapshot($benId)];
foreach ($full as $kind => [$values]) {
    $page = $pageOf($kind);
    $file = CONTENT_KINDS[$kind]['page'];
    $id = $anaItems[$kind];
    $mine = ['_csrf' => $token, 'kind' => $kind];
    $more = $kind === 'skill' ? ['category_id' => $benCategory] : [];
    $statuses = [
        $ben->get(dashboard_url($file, ['kind' => $kind, 'id' => $id]))->status,
        $ben->get(dashboard_url($file, ['kind' => $kind, 'delete' => $id]))->status,
        $ben->post($page, $save($kind, $more + $values, $id) + $mine)->status,
        $ben->post($page, ['action' => 'order', 'order' => (string) $id, 'category' => $kind === 'skill' ? $benCategory : null] + $mine)->status,
        $ben->post($page, ['action' => 'order', 'order' => "$benItems[$kind],$id", 'category' => $kind === 'skill' ? $benCategory : null] + $mine)->status,
    ];
    foreach (['up', 'down', 'show', 'hide', 'delete'] as $action) {
        $statuses[] = $ben->post($page, ['action' => $action, 'id' => $id] + $mine)->status;
    }
    if ($kind === 'skill') {
        $statuses[] = $ben->get(dashboard_url('skills', ['kind' => 'skill', 'id' => 'new', 'category' => $categoryId]))->status;
        $statuses[] = $ben->post($page, $save('skill', ['name' => 'Planted', 'category_id' => $categoryId]) + $mine)->status;
        $statuses[] = $ben->post($page, $save('skill', ['name' => 'Moved', 'category_id' => $categoryId], $benItems['skill']) + $mine)->status;
        $statuses[] = $ben->post($page, ['action' => 'order', 'order' => (string) $id, 'category' => $categoryId] + $mine)->status;
    }
    check("$kind: " . count($statuses) . ' tries, all 404, nothing changed', array_unique($statuses) === [404] && $before === [snapshot($anaId), snapshot($benId)], implode(' ', $statuses));
}
check('a record of one kind cannot be reached as another', $ana->get(dashboard_url('experience', ['kind' => 'service', 'id' => $anaItems['service']]))->status === 404);

echo "\nAttacks\n";
$before = snapshot($anaId);
$ana->get($skills);
$token = $ana->token();
$statuses = [];
foreach (["1' OR '1'='1", '1 OR 1=1', '-1', '1e3', "1\0", '99999999999999999999'] as $bad) {
    foreach (array_keys($full) as $kind) {
        $statuses[] = $ana->get(dashboard_url(CONTENT_KINDS[$kind]['page'], ['kind' => $kind, 'id' => $bad]))->status;
        $statuses[] = $ana->post($pageOf($kind), ['action' => 'delete', 'kind' => $kind, 'id' => $bad, '_csrf' => $token])->status;
    }
    $statuses[] = $ana->get(dashboard_url('skills', ['kind' => $bad]))->status;
    $statuses[] = $ana->post($skills, ['action' => $bad, 'kind' => 'skill', 'id' => $anaItems['skill'], '_csrf' => $token])->status;
}
$statuses[] = $ana->get(dashboard_url('skills') . '?kind[]=skill&id[]=1')->status;
check(count($statuses) . ' database tricks and odd values give 404', array_unique($statuses) === [404] && snapshot($anaId) === $before, implode(' ', array_unique($statuses)));
$refused = true;
foreach ([...array_keys($full), null] as $kind) {
    foreach (['save', 'up', 'order', 'hide', 'delete', 'publish'] as $action) {
        foreach ([null, str_repeat('0', 64)] as $wrong) {
            $refused = $refused && $ana->post($kind ? $pageOf($kind) : dashboard_url(), ['action' => $action, 'kind' => $kind, '_csrf' => $wrong])->status === 403;
        }
    }
}
check('every form refuses a missing or wrong security token', $refused && snapshot($anaId) === $before);
$guest = new Visitor();
$sent = array_map(static fn (string $page): int => $guest->get(dashboard_url($page))->status, array_keys(CONTENT_PAGES));
check('logged out visitors are sent to log in', array_unique($sent) === [303] || array_unique($sent) === [302], implode(' ', $sent));
$script = '<script>alert(1)</script>"\'><img src=x onerror=alert(1)>';
$clean = true;
foreach ($full as $kind => [$values]) {
    $text = array_filter(CONTENT_KINDS[$kind]['fields'], static fn (array $field): bool => in_array($field['type'], ['line', 'text'], true));
    $ana->post($pageOf($kind), $save($kind, array_fill_keys(array_keys($text), $script) + ['category_id' => $categoryId] + $values, $anaItems[$kind]));
    foreach ([$pageOf($kind), dashboard_url(CONTENT_KINDS[$kind]['page'], ['kind' => $kind, 'id' => $anaItems[$kind]]), dashboard_url(CONTENT_KINDS[$kind]['page'], ['kind' => $kind, 'delete' => $anaItems[$kind]])] as $address) {
        $ana->get($address);
        $clean = $clean && $ana->status === 200 && $ana->has($script) && !str_contains($ana->body, '<script>') && !str_contains($ana->body, '<img src=x');
    }
}
check('script tags in every field appear as plain text on 15 pages', $clean);

echo "\nOverview\n";
$home = dashboard_url();
$ben->get($home);
check('a new account sees the checklist', $ben->has('0 of 4 done') && $ben->has('Private'));
check('the numbers are its own', preg_match_all('/numbers__value">(\d+)</', $ben->body, $match) && $match[1] === ['0', '0', '1', '1', '0'], implode(' ', $match[1]));
check('recent activity shows its own actions only', $ben->has('Added experience: Assistant') && !$ben->has('Coordinator') && $ben->has('Created your account'));
check('script tags in activity are plain text', $ana->get($home)->has('Edited service: ' . $script) && !str_contains($ana->body, '<script>'));

$ben->post(dashboard_url('profile'), ['action' => 'save', 'full_name' => 'Ben Test', 'professional_title' => 'Baker', 'intro' => 'I bake.']);
$ben->post(dashboard_url('project-edit'), ['action' => 'save', 'title' => 'Bread map', 'short_description' => 'A map.']);
$project = ordered_ids('projects', $benId)[0];
$public = url('project', ['username' => "$tag-ben", 'slug' => 'bread-map']);
$ben->post(dashboard_url('projects'), ['action' => 'publish', 'id' => $project]);
check('steps get ticked', $ben->get($home)->has('3 of 4 done'));
check('the project is still private', (new Visitor())->get($public)->status === 404);
$anaBefore = snapshot($anaId);
$ben->post($home, ['action' => 'publish', 'user_id' => $anaId, 'id' => $anaId]);
check('publishing opens the project to visitors', (int) find_settings($benId)['is_published'] === 1 && (new Visitor())->get($public)->status === 200);
check('and changes nobody else', snapshot($anaId) === $anaBefore);
check('the checklist leaves when everything is done, and Undo is offered', !$ben->get($home)->has('Set up your portfolio') && $ben->has('>Undo<'));
$first = find_settings($benId)['published_at'];
$ben->post($home, ['action' => 'unpublish']);
check('unpublishing closes it at once', (new Visitor())->get($public)->status === 404);
$ben->post($home, ['action' => 'publish']);
check('the first publish date is kept', $first !== null && find_settings($benId)['published_at'] === $first);
check('an unknown action is 404', $ben->post($home, ['action' => 'drop'])->status === 404);

$unknown = [];
foreach ([APP_ROOT . '/app/repositories', APP_ROOT . '/app/pages'] as $folder) {
    foreach (glob("$folder/*.php") as $file) {
        preg_match_all("/add_activity\([^,]+, (?:[^']*? )?'([a-z_]+\.[a-z_]+)'/", file_get_contents($file), $match);
        $unknown = [...$unknown, ...array_filter($match[1], static fn (string $action): bool => activity_text($action, null) === null)];
    }
}
foreach (array_keys(CONTENT_KINDS) as $kind) {
    foreach (['created', 'saved', 'deleted'] as $verb) {
        $unknown = activity_text("$kind.$verb", null) === null ? [...$unknown, "$kind.$verb"] : $unknown;
    }
}
check('every logged action has words', $unknown === [], implode(' ', $unknown));
$now = strtotime('2026-03-10 12:00:00 UTC');
check('times read well', [time_ago('2026-03-10 11:59:40', $now), time_ago('2026-03-10 11:59:00', $now), time_ago('2026-03-10 09:00:00', $now), time_ago('2026-03-08 12:00:00', $now), time_ago('2026-01-02 12:00:00', $now)]
    === ['Just now', '1 minute ago', '3 hours ago', '2 days ago', '2 Jan 2026']);

echo "\n$passed passed, $failed failed\n";
exit($failed === 0 ? 0 : 1);
