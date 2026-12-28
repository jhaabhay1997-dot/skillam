<?php
/**
 * Authenticated Session Info API
 * Requires any authenticated role.
 */

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

Auth::requireApiAuth();
Response::success([
    'user'       => Auth::user(),
    'csrf_token' => Csrf::token(),
]);
