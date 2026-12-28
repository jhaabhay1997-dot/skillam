<?php
declare(strict_types=1);
require_once __DIR__ . '/_bootstrap.php';

if (Auth::check()) {
    Response::redirect(Auth::dashboardUrl());
}

Response::redirect(portal_url('auth/login.php'));
