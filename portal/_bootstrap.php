<?php
/**
 * Portal Bootstrap
 * Loads unified config, database, auth, CSRF, and response helpers.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';
require_once CORE_PATH . '/Database.php';
require_once CORE_PATH . '/Auth.php';
require_once CORE_PATH . '/Csrf.php';
require_once CORE_PATH . '/Response.php';

Auth::startSession();

function portal_url(string $path = ''): string
{
    $path = ltrim($path, '/');
    return $path === '' ? BASE_URL . '/portal' : BASE_URL . '/portal/' . $path;
}
