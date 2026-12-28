<?php
declare(strict_types=1);

require __DIR__ . '/../../app/bootstrap.php';

$user = require_login();
show_page('dashboard/index', ['title' => 'Overview', 'user' => $user], 200, 'dashboard');
