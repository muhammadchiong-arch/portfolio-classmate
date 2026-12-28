<?php
declare(strict_types=1);

/** Create and edit a project. The gallery has its own form, because each change there is saved at once. */

const PROJECT_TABS = [
    'basics' => ['title', 'short_description', 'slug', 'category', 'role', 'technologies', 'dev_status', 'cover', 'cover_alt'],
    'story' => ['full_description', 'problem', 'solution', 'key_features', 'process', 'challenges', 'results'],
    'media' => ['video_url', 'gallery'],
    'links' => ['live_url', 'github_url', 'figma_url', 'links'],
];
const PROJECT_LABELS = [
    'title' => 'Title', 'short_description' => 'Short description', 'slug' => 'Page address', 'category' => 'Category', 'role' => 'Your role',
    'technologies' => 'Technologies', 'dev_status' => 'Status', 'cover' => 'Cover image', 'cover_alt' => 'Cover image description',
    'full_description' => 'Full description', 'problem' => 'Problem', 'solution' => 'Solution', 'key_features' => 'Key features',
    'process' => 'Development process', 'challenges' => 'Challenges and how you solved them', 'results' => 'Results',
    'video_url' => 'Video link', 'live_url' => 'Live site', 'github_url' => 'GitHub', 'figma_url' => 'Figma', 'links' => 'More links',
];
const MAX_PROJECT_LINKS = 10;

function page_project_edit(): void
{
    $user = require_login();
    $userId = (int) $user['id'];
    $id = isset($_GET['id']) ? record_id($_GET['id']) : null;
    $project = $id === null ? null : (find_project($userId, $id) ?? not_found());
    $values = $project ?? array_fill_keys(PROJECT_FIELDS, '');
    $links = $project ? project_links($userId, $id) : [];
    $errors = [];
    $galleryProblem = null;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        if (input('action') === 'gallery') {
            if (!$project) {
                not_found();
            }
            $galleryProblem = change_gallery($userId, $id, $project['title']);
        } else {
            [$values, $links, $errors] = read_project($userId, $id, $values);
            if (!$errors) {
                $errors = store_project($userId, $id, $values, $links);
            }
        }
    } elseif (isset($_GET['delete-image'])) {
        $imageId = record_id($_GET['delete-image']);
        if (!$project || !in_array($imageId, ordered_ids('project_images', $userId, $id), true)) {
            not_found();
        }
        $here = dashboard_url('project-edit', ['id' => $id]);
        show_delete_page('Delete this image?', 'This deletes the image for good.', $here, ['action' => 'gallery', 'do' => "delete:$imageId"],
            'Delete image', "$here#media", 'projects');
    }

    show_page('dashboard/project-edit', [
        'title' => $project ? "Edit {$project['title']}" : 'Add project', 'section' => 'projects', 'project' => $project, 'values' => $values,
        'links' => $links, 'errors' => $errors, 'galleryProblem' => $galleryProblem, 'images' => $project ? gallery($userId, $id) : [],
        'username' => $user['username'], 'isPublished' => (bool) find_settings($userId)['is_published'], 'scripts' => ['form', 'project-editor'],
    ], $errors || $galleryProblem ? 422 : 200, 'dashboard');
}

/** Returns [values, links, errors]. */
function read_project(int $userId, ?int $id, array $values): array
{
    foreach (['title', 'category', 'role', 'dev_status', 'cover_alt', 'short_description'] as $name) {
        $values[$name] = input_line($name);
    }
    foreach (PROJECT_TABS['story'] as $name) {
        $values[$name] = input_text($name);
    }
    foreach (['video_url', 'live_url', 'github_url', 'figma_url'] as $name) {
        $values[$name] = tidy_url(input_line($name));
    }
    $tools = split_list(input('technologies'));
    $values['technologies'] = implode(', ', $tools);
    $values['slug'] = strtolower(input_line('slug'));

    $errors = [
        'title' => check_required($values['title'], 150, 'Give your project a title.'),
        'short_description' => check_required($values['short_description'], 300, 'Describe the project in one or two sentences.'),
        'category' => check_length($values['category'], 150),
        'role' => check_length($values['role'], 150),
        'technologies' => count($tools) > 30 ? 'List 30 technologies or fewer.'
            : (array_filter($tools, static fn (string $tool): bool => mb_strlen($tool) > 60) ? 'Keep each name under 60 characters, and put commas between them.' : null),
        'dev_status' => $values['dev_status'] === '' || in_array($values['dev_status'], PROJECT_STATUSES, true) ? null : 'Choose one of the options in the list.',
        'cover_alt' => check_length($values['cover_alt'], 255),
        'video_url' => $values['video_url'] === '' ? null : (check_length($values['video_url'], 500)
            ?? (video_player($values['video_url']) === null ? 'Paste a link to one YouTube or Vimeo video.' : null)),
        'live_url' => check_url($values['live_url']),
        'github_url' => check_url($values['github_url']),
        'figma_url' => check_url($values['figma_url']),
    ];
    foreach (PROJECT_TABS['story'] as $name) {
        $errors[$name] = check_length($values[$name], 5000);
    }

    // An empty address is filled in from the title. A typed one is checked, never changed silently.
    if ($values['slug'] === '') {
        $values['slug'] = $base = make_slug($values['title']);
        for ($n = 2; slug_taken($userId, $values['slug'], (int) $id); $n++) {
            $values['slug'] = "$base-$n";
        }
    } else {
        $errors['slug'] = check_slug($values['slug'])
            ?? (slug_taken($userId, $values['slug'], (int) $id) ? 'Another of your projects uses this address. Choose a different one.' : null);
    }

    [$labels, $urls] = [input_list('link_label'), input_list('link_url')];
    $links = [];
    foreach ($labels as $i => $label) {
        $url = tidy_url($urls[$i] ?? '');
        if ($label === '' && $url === '') {
            continue;
        }
        $links[] = ['label' => $label, 'url' => $url];
        $errors['links'] ??= $label === '' || $url === '' ? 'Each link needs a name and an address.' : (check_length($label, 150) ?? check_url($url));
    }
    if (count($links) > MAX_PROJECT_LINKS) {
        $errors['links'] = 'Add ' . MAX_PROJECT_LINKS . ' links or fewer.';
    }

    $errors = array_filter($errors);
    if ($errors && uploaded_files('cover')) {
        $errors['cover'] = 'Choose the cover image again. Browsers do not keep files after a mistake.';
    }
    return [$values, $links, $errors];
}

/** Saves everything and redirects. Returns errors when the cover or address cannot be used. */
function store_project(int $userId, ?int $id, array $values, array $links): array
{
    $cover = input_checked('remove_cover') ? false : null;
    if ($file = uploaded_files('cover')[0] ?? null) {
        if ($wait = rate_limit('upload', "user:$userId")) {
            return ['cover' => 'Too many uploads. Try again in ' . wait_text($wait) . '.'];
        }
        try {
            $cover = store_image($file);
        } catch (UploadException $problem) {
            return ['cover' => $problem->getMessage()];
        }
    }
    try {
        [$savedId, $old] = save_project($userId, $id, $values, $links, $cover);
    } catch (Throwable $error) {
        if ($cover) {
            remove_stored([$cover]);
        }
        if ($error instanceof PDOException && is_duplicate($error)) {
            return ['slug' => 'Another of your projects uses this address. Choose a different one.'];
        }
        throw $error;
    }
    remove_stored($old);
    flash($id === null ? 'Project created as a draft. You can add gallery images now.' : 'Project saved');
    redirect(dashboard_url('project-edit', ['id' => $savedId]));
}

/**
 * Upload, describe, move or delete gallery images. JavaScript sends one image at a
 * time and swaps in the returned gallery, so other unsaved changes stay on the page.
 */
function change_gallery(int $userId, int $projectId, string $title): ?string
{
    $current = ordered_ids('project_images', $userId, $projectId);
    [$do, $imageId] = array_pad(explode(':', input('do'), 2), 2, '');
    $message = null;
    $undo = null;
    $problem = null;

    // Descriptions are saved with every action, so typed text is never lost.
    $sent = is_array($_POST['alt'] ?? null) ? $_POST['alt'] : [];
    foreach ($sent as $key => $text) {
        $image = record_id((string) $key);
        if (!in_array($image, $current, true)) {
            not_found();
        }
        if (!is_string($text) || !mb_check_encoding($text, 'UTF-8') || mb_strlen($text) > 255) {
            $problem = 'Shorten the image description to 255 characters.';
            continue;
        }
        set_image_alt($userId, $projectId, $image, trim((string) preg_replace('/[\s\p{Cc}]+/u', ' ', $text)));
    }

    switch ($do) {
        case 'upload':
            [$added, $problem] = add_gallery_files($userId, $projectId);
            $message = $added ? ($added === 1 ? 'Image added' : "$added images added") : null;
            break;
        case 'alt':
            $message = $problem ? null : 'Descriptions saved';
            break;
        case 'up':
        case 'down':
            $imageId = record_id($imageId);
            in_array($imageId, $current, true) ?: not_found();
            $after = move_id($current, $imageId, $do);
            if ($after !== $current) {
                save_order('project_images', $userId, $after, $projectId);
                [$message, $undo] = ['Image moved', implode(',', $current)];
            }
            break;
        case 'order':
            $after = read_order($imageId, 'project_images', $userId, $projectId);
            if ($after === null) {
                $problem = 'The gallery changed in another tab. Reload the page and try again.';
            } else {
                save_order('project_images', $userId, $after, $projectId);
                $message = 'Order saved';
            }
            break;
        case 'delete':
            remove_stored(delete_gallery_image($userId, $projectId, record_id($imageId)));
            $message = 'Image deleted';
            break;
        default:
            not_found();
    }

    $here = dashboard_url('project-edit', ['id' => $projectId]);
    if (($_SERVER['HTTP_X_PARTIAL'] ?? '') === '1') {
        header('Content-Type: application/json');
        echo json_encode([
            'html' => gallery_html($projectId, gallery($userId, $projectId), $title),
            'message' => $message, 'undo' => $undo, 'problem' => $problem,
        ], JSON_THROW_ON_ERROR);
        exit;
    }
    if ($message) {
        flash($message, 'success', $undo ? ['url' => $here, 'fields' => ['action' => 'gallery', 'do' => "order:$undo"]] : null);
    }
    if ($problem) {
        return $problem;
    }
    redirect("$here#media");
}

/** Returns [number added, problem]. */
function add_gallery_files(int $userId, int $projectId): array
{
    $files = uploaded_files('images');
    if (!$files) {
        return [0, 'Choose at least one image first.'];
    }
    $added = 0;
    foreach ($files as $file) {
        $prefix = count($files) > 1 ? mb_substr(mb_scrub($file['name'], 'UTF-8'), 0, 60) . ': ' : '';
        if ($wait = rate_limit('upload', "user:$userId")) {
            return [$added, 'Too many uploads. Try again in ' . wait_text($wait) . '.'];
        }
        if (count(ordered_ids('project_images', $userId, $projectId)) >= MAX_GALLERY) {
            return [$added, 'The gallery holds ' . MAX_GALLERY . ' images. Delete one to add another.'];
        }
        try {
            $stored = store_image($file);
        } catch (UploadException $problem) {
            return [$added, $prefix . $problem->getMessage()];
        }
        try {
            $fits = add_gallery_image($userId, $projectId, $stored);
        } catch (Throwable $error) {
            remove_stored([$stored]);
            throw $error;
        }
        if (!$fits) {
            remove_stored([$stored]);
            return [$added, 'The gallery holds ' . MAX_GALLERY . ' images. Delete one to add another.'];
        }
        $added++;
    }
    return [$added, null];
}

function gallery_html(int $projectId, array $images, string $title): string
{
    return render('pages/dashboard/gallery', ['projectId' => $projectId, 'images' => $images, 'title' => $title]);
}
