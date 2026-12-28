<?php
/**
 * Settings for one computer or server.
 *
 * Copy this file, name the copy config.local.php, and edit the copy.
 * Never upload config.local.php to GitHub: it holds passwords.
 */

return [
    // 'local' shows error details and the system check page.
    // 'production' hides both. Always use 'production' on a live site.
    'APP_ENV' => 'local',

    'APP_NAME' => 'Portfolio Platform',

    // Receives reports about portfolios. Shown to the public.
    'CONTACT_EMAIL' => 'contact@example.com',

    // The address of the app, without a slash at the end.
    // It must match the folder name inside htdocs.
    // If URL rewriting is off, add /public to the end.
    'BASE_URL' => 'http://localhost/portfolio-platform',

    // true  = clean addresses such as /explore (needs Apache's mod_rewrite)
    // false = index.php?r=explore, which works everywhere
    'PRETTY_URLS' => true,

    // A long random secret. Create your own with this command:
    //   C:\xampp\php\php.exe -r "echo bin2hex(random_bytes(32));"
    'APP_KEY' => '',

    // XAMPP starts with the user "root" and an empty password.
    'DB_HOST' => '127.0.0.1',
    'DB_PORT' => 3306,
    'DB_NAME' => 'portfolio_platform',
    'DB_USER' => 'root',
    'DB_PASS' => '',

    // 'file' saves emails in storage/mail so you can test without a mail server.
    // 'smtp' really sends them. A live site must use 'smtp'.
    'MAIL_MODE' => 'file',
    'MAIL_FROM' => 'no-reply@example.com',
    'SMTP_HOST' => '',
    'SMTP_PORT' => 587,
    'SMTP_SECURE' => 'tls', // 'tls' for port 587, 'ssl' for port 465
    'SMTP_USER' => '',
    'SMTP_PASS' => '',
];
