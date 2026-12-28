<?php
declare(strict_types=1);

/** Turns a template and its data into HTML. $name is always written by us, never by a visitor. */
function render(string $name, array $data = []): string
{
    $draw = static function (string $__file, array $__data): void {
        extract($__data, EXTR_SKIP);
        require $__file;
    };

    ob_start();
    try {
        $draw(APP_ROOT . "/app/views/$name.php", $data);
    } catch (Throwable $error) {
        ob_end_clean();
        throw $error;
    }

    return (string) ob_get_clean();
}

/** Prints a full page: the template placed inside a layout. */
function show_page(string $name, array $data = [], int $status = 200, string $layout = 'plain'): void
{
    // Read the account and messages first: they may set cookies, which must go out before the page.
    $data['viewer'] = array_key_exists('viewer', $data) ? $data['viewer'] : current_user();
    $data['flashes'] ??= take_flashes();
    if ($layout === 'dashboard') {
        $data['unread'] ??= count_messages((int) $data['viewer']['id'], 'unread');
    }
    $content = render("pages/$name", $data);
    $html = render("layouts/$layout", ['content' => $content] + $data);
    http_response_code($status);
    echo $html;
}

/** Plain text as paragraphs. Everything is escaped first, so only our own tags remain. */
function text_html(?string $text): string
{
    $html = '';
    foreach (preg_split('/\n\s*\n/', trim((string) $text)) as $part) {
        $html .= $part === '' ? '' : '<p>' . nl2br(e($part), false) . '</p>';
    }
    return $html;
}
