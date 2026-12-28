<?php
/**
 * Admin RBAC Role Management API
 * Restricted to admin.
 */

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

Auth::requireApiAuth([ROLE_ADMIN]);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $rows = Database::fetchAll(
        "SELECT u.id, TRIM(CONCAT_WS(' ', u.first_name, NULLIF(u.last_name, ''))) AS username,
                u.first_name, u.last_name, COALESCE(u.role, 'admin') AS role,
                u.created_at, u.updated_at, u.created_by, u.updated_by,
                TRIM(CONCAT_WS(' ', cb.first_name, NULLIF(cb.last_name, ''))) AS created_by_name,
                TRIM(CONCAT_WS(' ', ub.first_name, NULLIF(ub.last_name, ''))) AS updated_by_name
         FROM users u
         LEFT JOIN users cb ON cb.id = u.created_by
         LEFT JOIN users ub ON ub.id = u.updated_by
         WHERE u.role IN ('admin', 'employee')
         ORDER BY u.id ASC",
        [],
        'admission'
    );
    Response::success(['users' => $rows]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = api_input();
    api_verify_csrf($input);

    $targetUserId = (int) ($input['user_id'] ?? 0);
    $newRole      = Auth::normalizeRole((string) ($input['role'] ?? ''));
    $allowedRoles = [ROLE_ADMIN, ROLE_EMPLOYEE, ROLE_STUDENT];

    if ($targetUserId <= 0 || !in_array($newRole, $allowedRoles, true)) {
        Response::error('Invalid user_id or role.', 422);
    }

    $exists = Database::fetchOne('SELECT id FROM users WHERE id = ? LIMIT 1', [$targetUserId], 'admission');
    if (!$exists) {
        Response::error('Staff user not found.', 404);
    }

    Database::execute(
        'UPDATE users SET role = ?, updated_by = ? WHERE id = ?',
        [$newRole, Auth::id(), $targetUserId],
        'admission'
    );

    Auth::logAudit('rbac.role_updated', 'staff', (string) $targetUserId, ['new_role' => $newRole]);
    Response::success(['user_id' => $targetUserId, 'role' => $newRole], 'Role updated.');
}

Response::error('Method not allowed.', 405);
