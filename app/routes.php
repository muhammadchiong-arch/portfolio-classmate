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
];
