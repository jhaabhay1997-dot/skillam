<?php
/**
 * Admin Faculty / Trainer Management API
 * CRUD for trainer profiles and assigned courses/batches.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';

Auth::requireApiAuth([ROLE_ADMIN]);

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $faculty = Database::fetchAll(
        "SELECT f.*, TRIM(CONCAT_WS(' ', u.first_name, NULLIF(u.last_name, ''))) AS username
         FROM faculty_profiles f
         LEFT JOIN users u ON u.id = f.user_id
         ORDER BY f.id DESC"
    );

    $batches = Database::fetchAll(
        'SELECT id, batch_code, batch_name, course_code, faculty_id, schedule_text, status
         FROM batches
         ORDER BY id DESC'
    );

    $batchesByFaculty = [];
    foreach ($batches as $b) {
        $fid = (int) ($b['faculty_id'] ?? 0);
        if ($fid > 0) {
            $batchesByFaculty[$fid][] = $b;
        }
    }

    foreach ($faculty as &$f) {
        $f['assigned_batches'] = $batchesByFaculty[(int) $f['id']] ?? [];
    }
    unset($f);

    $staffUsers = Database::fetchAll(
        "SELECT id, TRIM(CONCAT_WS(' ', first_name, NULLIF(last_name, ''))) AS username, COALESCE(role, 'admin') AS role
         FROM users
         WHERE role IN ('admin', 'employee')
         ORDER BY first_name ASC, last_name ASC"
    );

    Response::success([
        'faculty'     => $faculty,
        'all_batches' => $batches,
        'staff_users' => $staffUsers,
    ]);
}

if ($method === 'POST') {
    $input = api_input();
    api_verify_csrf($input);

    $action = (string) ($input['action'] ?? 'save');

    if ($action === 'delete') {
        $id = (int) ($input['id'] ?? 0);
        if ($id <= 0) {
            Response::error('Invalid faculty ID.', 422);
        }
        Database::execute('UPDATE batches SET faculty_id = NULL WHERE faculty_id = ?', [$id]);
        Database::execute('DELETE FROM faculty_profiles WHERE id = ?', [$id]);
        Auth::logAudit('faculty.delete', 'faculty_profiles', (string) $id);
        Response::success([], 'Faculty profile deleted.');
    }

    $id         = (int) ($input['id'] ?? 0);
    $fullName   = trim((string) ($input['full_name'] ?? ''));
    $email      = trim((string) ($input['email'] ?? ''));
    $phone      = trim((string) ($input['phone'] ?? ''));
    $spec       = trim((string) ($input['specialization'] ?? ''));
    $qual       = trim((string) ($input['qualification'] ?? ''));
    $exp        = max(0, (int) ($input['experience_years'] ?? 0));
    $bio        = trim((string) ($input['bio'] ?? ''));
    $status     = ($input['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
    $userId     = !empty($input['user_id']) ? (int) $input['user_id'] : null;

    if ($fullName === '') {
        Response::error('Full name is required.', 422);
    }

    if ($id > 0) {
        Database::execute(
            'UPDATE faculty_profiles
             SET user_id = ?, full_name = ?, email = ?, phone = ?, specialization = ?,
                 qualification = ?, experience_years = ?, bio = ?, status = ?
             WHERE id = ?',
            [$userId, $fullName, $email ?: null, $phone ?: null, $spec ?: null, $qual ?: null, $exp, $bio ?: null, $status, $id]
        );
        Auth::logAudit('faculty.update', 'faculty_profiles', (string) $id);
        Response::success(['id' => $id], 'Faculty profile updated.');
    }

    $newId = Database::insert(
        'INSERT INTO faculty_profiles (user_id, full_name, email, phone, specialization, qualification, experience_years, bio, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$userId, $fullName, $email ?: null, $phone ?: null, $spec ?: null, $qual ?: null, $exp, $bio ?: null, $status]
    );
    Auth::logAudit('faculty.create', 'faculty_profiles', $newId);
    Response::success(['id' => (int) $newId], 'Faculty profile created.', 201);
}

Response::error('Method not allowed.', 405);
