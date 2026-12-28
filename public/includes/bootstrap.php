<?php
/**
 * Public Website Bootstrap
 * Loads unified config, core helpers, and public CMS/data helper.
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/config.php';
require_once CORE_PATH . '/Database.php';
require_once CORE_PATH . '/Auth.php';
require_once CORE_PATH . '/Csrf.php';
require_once CORE_PATH . '/Response.php';
require_once __DIR__ . '/data.php';

Auth::startSession();

/**
 * Helper to build a URL relative to BASE_URL (e.g. images, api, portals).
 */
function skillam_url(string $path = ''): string
{
    $path = ltrim($path, '/');
    return $path === '' ? BASE_URL : BASE_URL . '/' . $path;
}

/**
 * Helper to build a URL relative to PUBLIC_URL.
 */
function public_url(string $path = ''): string
{
    $path = ltrim($path, '/');
    return $path === '' ? PUBLIC_URL : PUBLIC_URL . '/' . $path;
}
