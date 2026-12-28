<?php
declare(strict_types=1);

/** Loads a file from app/pages only when its page is opened. */
$page = static fn (string $file, string $function): Closure => static function (array $params) use ($file, $function): void {
    require_once APP_ROOT . "/app/pages/$file.php";
    $function($params);
};

/** Public routes. docs/routes.md lists the ones still to come. */
return [
    'home' => [
        'path' => '/',
        'methods' => ['GET'],
        'handler' => static fn () => show_page('home', ['title' => config('APP_NAME'), 'noindex' => true]),
    ],
    'register' => ['path' => '/register', 'methods' => ['GET', 'POST'], 'handler' => $page('auth', 'page_register')],
    'username-check' => ['path' => '/username-check', 'methods' => ['POST'], 'handler' => $page('auth', 'page_username_check')],
    'login' => ['path' => '/login', 'methods' => ['GET', 'POST'], 'handler' => $page('auth', 'page_login')],
    'logout' => ['path' => '/logout', 'methods' => ['POST'], 'handler' => $page('auth', 'page_logout')],
    'forgot-password' => ['path' => '/forgot-password', 'methods' => ['GET', 'POST'], 'handler' => $page('auth', 'page_forgot_password')],
    'reset-password' => ['path' => '/reset-password', 'methods' => ['GET', 'POST'], 'handler' => $page('auth', 'page_reset_password')],
    'portfolio' => ['path' => '/portfolio/{username}', 'methods' => ['GET'], 'handler' => $page('portfolio', 'page_portfolio')],
    'projects' => ['path' => '/portfolio/{username}/projects', 'methods' => ['GET'], 'handler' => $page('portfolio', 'page_projects_public')],
    'contact' => ['path' => '/portfolio/{username}/contact', 'methods' => ['GET', 'POST'], 'handler' => $page('portfolio', 'page_contact')],
    'project' => ['path' => '/portfolio/{username}/project/{slug}', 'methods' => ['GET'], 'handler' => $page('portfolio', 'page_project')],
    'terms' => ['path' => '/terms', 'methods' => ['GET'], 'handler' => static fn () => show_page('terms', ['title' => 'Terms', 'description' => 'The rules for using ' . config('APP_NAME') . '.', 'canonical' => url('terms')])],
    'privacy' => ['path' => '/privacy', 'methods' => ['GET'], 'handler' => static fn () => show_page('privacy', ['title' => 'Privacy', 'description' => 'What ' . config('APP_NAME') . ' stores about you, who can see it, and how to delete it.', 'canonical' => url('privacy')])],
    'sitemap' => ['path' => '/sitemap.xml', 'methods' => ['GET'], 'handler' => $page('crawlers', 'page_sitemap')],
    'robots' => ['path' => '/robots.txt', 'methods' => ['GET'], 'handler' => $page('crawlers', 'page_robots')],
    'system-check' => [
        'path' => '/system-check',
        'methods' => ['GET'],
        'local_only' => true,
        'handler' => static function (): void {
            require_once APP_ROOT . '/app/lib/system_check.php';
            show_page('system-check', [
                'title' => 'System check',
                'checks' => run_system_checks(),
                'usedCleanUrl' => !isset($_GET['r']),
                'noindex' => true,
            ]);
        },
    ],
    'style-guide' => [
        'path' => '/style-guide',
        'methods' => ['GET'],
        'local_only' => true,
        'handler' => static function (): void {
            $theme = $_GET['theme'] ?? 'system';
            $fonts = $_GET['fonts'] ?? 'bricolage-geist';
            $wanted = $_GET['accent'] ?? null;
            if (!is_string($theme) || ($theme !== 'system' && !isset(themes()[$theme]))
                || !in_array($fonts, FONT_PAIRINGS, true)
                || ($wanted !== null && (!is_string($wanted) || !preg_match('/\A#[0-9a-f]{6}\z/i', $wanted)))) {
                not_found();
            }
            // "System" can be light or dark, so a custom accent needs a real theme.
            $accent = $wanted !== null && $theme !== 'system' ? readable_accent($theme, $wanted) : null;
            show_page('style-guide', [
                'title' => 'Style guide',
                'theme' => $theme,
                'fonts' => $fonts,
                'wanted' => $wanted,
                'accent' => $accent,
                'width' => 'wide',
                'styles' => ['style-guide'],
                'scripts' => ['reveal', 'style-guide'],
                'noindex' => true,
            ]);
        },
    ],
];
