<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/_bootstrap.php';
Auth::requireRole([ROLE_ADMIN]);
header('Location: ' . portal_url('admin/users.php?role=student'));
exit;
