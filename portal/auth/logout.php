<?php
/**
 * Unified Logout Endpoint
 * Destroys the session cleanly and redirects to login.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verifyOrAbort();
}

Auth::logout();
Response::redirect(portal_url('auth/login.php?logged_out=1'));
