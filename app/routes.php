<?php
declare(strict_types=1);

/** Public routes. docs/routes.md lists the ones still to come. */
return [
    'home' => [
        'path' => '/',
        'methods' => ['GET'],
        'handler' => static fn () => show_page('home', ['title' => config('APP_NAME'), 'noindex' => true]),
    ],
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
