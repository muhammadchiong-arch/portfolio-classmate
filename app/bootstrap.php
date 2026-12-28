<?php
declare(strict_types=1);

/** Every page starts here. */

const APP_ROOT = __DIR__ . '/..';

// Hide errors first, so that nothing leaks if the steps below fail.
error_reporting(E_ALL);
ini_set('display_errors', '0');
// Keep function arguments, such as passwords, out of error logs.
ini_set('zend.exception_ignore_args', '1');
date_default_timezone_set('UTC');

require __DIR__ . '/config.php';
require __DIR__ . '/lib/http.php';
require __DIR__ . '/lib/view.php';
require __DIR__ . '/lib/components.php';
require __DIR__ . '/lib/color.php';
require __DIR__ . '/lib/errors.php';
require __DIR__ . '/lib/router.php';
require __DIR__ . '/lib/db.php';
require __DIR__ . '/lib/session.php';
require __DIR__ . '/lib/csrf.php';
require __DIR__ . '/lib/password.php';
require __DIR__ . '/lib/rate_limit.php';
require __DIR__ . '/lib/validate.php';
require __DIR__ . '/lib/mail.php';
require __DIR__ . '/lib/forms.php';
require __DIR__ . '/lib/upload.php';
require __DIR__ . '/lib/dates.php';
require __DIR__ . '/lib/portfolio_parts.php';
require __DIR__ . '/content-kinds.php';
require __DIR__ . '/repositories/accounts.php';
require __DIR__ . '/repositories/security.php';
require __DIR__ . '/repositories/files.php';
require __DIR__ . '/repositories/ordering.php';
require __DIR__ . '/repositories/profiles.php';
require __DIR__ . '/repositories/projects.php';
require __DIR__ . '/repositories/content.php';
require __DIR__ . '/repositories/overview.php';
require __DIR__ . '/repositories/public.php';
require __DIR__ . '/repositories/messages.php';

register_error_handling();

if (PHP_SAPI !== 'cli') {
    send_security_headers();
    use_configured_address();
}
