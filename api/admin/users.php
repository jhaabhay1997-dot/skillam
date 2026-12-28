<?php
/**
 * Unified User & Role Management API
 * Strict RBAC: Admin only. Manages all `users` (admin, employee, student) in one place.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';
require_once CORE_PATH . '/Upload.php';

Auth::requireApiAuth([ROLE_ADMIN]);

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $action = (string) ($_GET['action'] ?? 'list');
    if ($action === 'next_student_id') {
        Response::success(generate_student_user_id());
    }

    $roleFilter = strtolower(trim((string) ($_GET['role'] ?? 'all')));
    $query      = trim((string) ($_GET['q'] ?? ''));

    $where  = ["COALESCE(u.role, 'student') IN ('admin', 'employee', 'student')"];
    $params = [];

    if (in_array($roleFilter, [ROLE_ADMIN, ROLE_EMPLOYEE, ROLE_STUDENT], true)) {
        $where[]  = 'u.role = ?';
        $params[] = $roleFilter;
    }

    if ($query !== '') {
        $like = '%' . $query . '%';
        $where[] = "(u.user_id LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ? OR TRIM(CONCAT_WS(' ', u.first_name, NULLIF(u.last_name, ''))) LIKE ? OR u.email LIKE ? OR CAST(u.id AS CHAR) = ?)";
        array_push($params, $like, $like, $like, $like, $like, ltrim($query, '#'));
    }

    $whereSql = implode(' AND ', $where);

    $users = Database::fetchAll(
        "SELECT u.id,
                u.user_id,
                u.email,
                TRIM(CONCAT_WS(' ', u.first_name, NULLIF(u.last_name, ''))) AS username,
                u.first_name, u.last_name,
                COALESCE(u.role, 'student') AS role,
                u.lmc_validation, u.lmc_start_date, u.lmc_end_date,
                u.created_at, u.updated_at,
                u.created_by, u.updated_by,
                TRIM(CONCAT_WS(' ', cb.first_name, NULLIF(cb.last_name, ''))) AS created_by_name,
                TRIM(CONCAT_WS(' ', ub.first_name, NULLIF(ub.last_name, ''))) AS updated_by_name
         FROM users u
         LEFT JOIN users cb ON cb.id = u.created_by
         LEFT JOIN users ub ON ub.id = u.updated_by
         WHERE {$whereSql}
         ORDER BY u.id DESC",
        $params
    );

    $countRows = Database::fetchAll(
        "SELECT COALESCE(role, 'student') AS role, COUNT(*) AS total
         FROM users
         WHERE COALESCE(role, 'student') IN ('admin', 'employee', 'student')
         GROUP BY COALESCE(role, 'student')"
    );
    $counts = [
        'all'      => 0,
        'admin'    => 0,
        'employee' => 0,
        'student'  => 0,
    ];
    foreach ($countRows as $cr) {
        $r = (string) ($cr['role'] ?? '');
        $c = (int) ($cr['total'] ?? 0);
        if (isset($counts[$r])) {
            $counts[$r] = $c;
            $counts['all'] += $c;
        }
    }

    Response::success([
        'users'        => $users,
        'counts'       => $counts,
        'current_user' => ['id' => Auth::id(), 'role' => Auth::role()],
    ]);
}

if ($method === 'POST') {
    $input = api_input();
    api_verify_csrf($input);

    $action       = (string) ($input['action'] ?? '');
    $allowedRoles = [ROLE_ADMIN, ROLE_EMPLOYEE, ROLE_STUDENT];
    $actorId      = Auth::id();

    if ($action === 'create') {
        $firstName = trim((string) ($input['first_name'] ?? ''));
        $lastName  = trim((string) ($input['last_name'] ?? ''));
        $rawName   = trim((string) ($input['username'] ?? ''));
        if ($firstName === '' && $rawName !== '') {
            $parts = preg_split('/\s+/', $rawName, 2);
            $firstName = $parts[0] ?? '';
            $lastName  = $parts[1] ?? '';
        }
        $fullName  = trim($firstName . ' ' . $lastName);
        $uCard       = trim((string) ($input['user_id'] ?? ''));
        $email       = trim((string) ($input['email'] ?? ''));
        $password    = (string) ($input['password'] ?? '');
        $role        = Auth::normalizeRole((string) ($input['role'] ?? ROLE_STUDENT));
        $joiningDate = trim((string) ($input['joining_date'] ?? ''));
        $phone       = trim((string) ($input['phone'] ?? ''));
        $course      = trim((string) ($input['course'] ?? ''));
        $batchTiming = trim((string) ($input['batch_timing'] ?? ''));
        $fatherName  = trim((string) ($input['father_name'] ?? ''));
        $gender      = trim((string) ($input['gender'] ?? ''));
        $dob         = trim((string) ($input['date_of_birth'] ?? ''));
        $state       = trim((string) ($input['state'] ?? ''));
        $address     = trim((string) ($input['address'] ?? ''));
        $pincode     = trim((string) ($input['pincode'] ?? ''));
        $lmcRaw      = trim((string) ($input['lmc_validation'] ?? 'Active'));
        $lmcLower    = strtolower($lmcRaw);
        $lmcValid    = in_array($lmcLower, ['0', 'false', 'pending'], true)
            ? 'Pending'
            : (in_array($lmcLower, ['inactive', 'rejected'], true) ? 'InActive' : 'Active');
        $lmcStartDate = trim((string) ($input['lmc_start_date'] ?? ''));
        if ($lmcStartDate === '') {
            $lmcStartDate = date('Y-m-d');
        }
        $lmcEndDate = trim((string) ($input['lmc_end_date'] ?? ''));
        if ($lmcEndDate === '') {
            $ts = strtotime($lmcStartDate . ' +90 days');
            $lmcEndDate = $ts !== false ? date('Y-m-d', $ts) : date('Y-m-d', strtotime('+90 days'));
        }

        $avatarImage = null;
        if (isset($_FILES['photo']) && (int) ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $uploadRes = Upload::handle(
                $_FILES['photo'],
                UPLOAD_AVATARS_PATH,
                ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'],
                10 * 1024 * 1024
            );
            if (!$uploadRes['ok']) {
                Response::error((string) ($uploadRes['error'] ?? 'Photo upload failed.'), 422);
            }
            $avatarImage = $uploadRes['filename'];
        }

        if (mb_strlen($firstName) < 2 || mb_strlen($password) < 6) {
            Response::error('First name (min 2 chars) and password (min 6 chars) are required.', 422);
        }
        if (!in_array($role, $allowedRoles, true)) {
            Response::error('Invalid role.', 422);
        }

        if ($role === ROLE_STUDENT && $joiningDate === '') {
            $joiningDate = date('Y-m-d');
        }

        if ($uCard !== '') {
            $dupCard = Database::fetchOne('SELECT id FROM users WHERE user_id = ? LIMIT 1', [$uCard]);
            if ($dupCard) {
                Response::error('A user with this User ID already exists.', 409);
            }
        } elseif ($role === ROLE_STUDENT) {
            $uCard = generate_student_user_id()['user_id'];
        } else {
            do {
                $uCard = date('Y') . str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
                $dupCard = Database::fetchOne('SELECT id FROM users WHERE user_id = ? LIMIT 1', [$uCard]);
            } while ($dupCard);
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $cleanPhone = $phone !== '' ? mb_substr(preg_replace('/\D+/', '', $phone) ?: $phone, 0, 20) : null;

        if ($role === ROLE_STUDENT) {
            $newId = (int) Database::insert(
                'INSERT INTO users (user_id, first_name, last_name, father_name, date_of_birth, gender, email, phone, state, address, pincode, course, joining_date, batch_timing, lmc_validation, lmc_start_date, lmc_end_date, avatar_image, password, role, uploaded_at, created_by, updated_by, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?, ?, NOW())',
                [
                    mb_substr($uCard, 0, 20),
                    $firstName,
                    $lastName !== '' ? $lastName : null,
                    $fatherName !== '' ? mb_substr($fatherName, 0, 150) : null,
                    $dob !== '' ? mb_substr($dob, 0, 30) : null,
                    $gender !== '' ? mb_substr($gender, 0, 15) : null,
                    $email !== '' ? $email : null,
                    $cleanPhone,
                    $state !== '' ? mb_substr($state, 0, 100) : null,
                    $address !== '' ? $address : null,
                    $pincode !== '' ? mb_substr($pincode, 0, 20) : null,
                    $course !== '' ? mb_substr($course, 0, 50) : null,
                    mb_substr($joiningDate, 0, 30),
                    $batchTiming !== '' ? mb_substr($batchTiming, 0, 50) : null,
                    $lmcValid,
                    $lmcStartDate,
                    $lmcEndDate,
                    $avatarImage,
                    $hash,
                    $role,
                    $actorId,
                    $actorId,
                ]
            );
        } else {
            $newId = (int) Database::insert(
                'INSERT INTO users (user_id, first_name, last_name, email, phone, avatar_image, password, role, created_by, updated_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())',
                [
                    $uCard,
                    $firstName,
                    $lastName !== '' ? $lastName : null,
                    $email !== '' ? $email : null,
                    $cleanPhone,
                    $avatarImage,
                    $hash,
                    $role,
                    $actorId,
                    $actorId,
                ]
            );
        }

        Auth::logAudit('user.create', 'users', (string) $newId, ['name' => $fullName, 'user_id' => $uCard, 'role' => $role]);
        Response::success(['id' => $newId, 'user_id' => $uCard], 'User created.', 201);
    }

    $targetId = (int) ($input['user_id'] ?? 0);
    if ($targetId <= 0) {
        Response::error('Invalid user_id.', 422);
    }

    $target = Database::fetchOne(
        "SELECT id, user_id, TRIM(CONCAT_WS(' ', first_name, NULLIF(last_name, ''))) AS username, COALESCE(role, 'student') AS role FROM users WHERE id = ? LIMIT 1",
        [$targetId]
    );
    if (!$target) {
        Response::error('User not found.', 404);
    }

    if ($action === 'update_role') {
        $newRole = Auth::normalizeRole((string) ($input['role'] ?? ''));
        if (!in_array($newRole, $allowedRoles, true)) {
            Response::error('Invalid role.', 422);
        }

        Database::execute(
            'UPDATE users SET role = ?, updated_by = ? WHERE id = ?',
            [$newRole, $actorId, $targetId]
        );
        Auth::logAudit('rbac.role_updated', 'users', (string) $targetId, ['new_role' => $newRole]);
        Response::success([], 'Role updated.');
    }

    if ($action === 'reset_password') {
        $password = (string) ($input['password'] ?? '');
        if (mb_strlen($password) < 6) {
            Response::error('Password must be at least 6 characters.', 422);
        }
        Database::execute(
            'UPDATE users SET password = ?, updated_by = ? WHERE id = ?',
            [password_hash($password, PASSWORD_DEFAULT), $actorId, $targetId]
        );
        Auth::logAudit('user.password_reset', 'users', (string) $targetId);
        Response::success([], 'Password updated.');
    }

    if ($action === 'delete') {
        if ($targetId === $actorId) {
            Response::error('You cannot delete your own account.', 422);
        }
        Database::execute('DELETE FROM users WHERE id = ?', [$targetId]);
        Auth::logAudit('user.delete', 'users', (string) $targetId);
        Response::success([], 'User deleted.');
    }

    Response::error('Unknown action.', 400);
}

Response::error('Method not allowed.', 405);
