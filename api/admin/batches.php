<?php
/**
 * Admin Batches Management API
 * CRUD for batches, trainer assignment, capacity, and schedules.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';

Auth::requireApiAuth([ROLE_ADMIN]);

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $courseCode = trim((string) ($_GET['course_code'] ?? ''));
    $status     = trim((string) ($_GET['status'] ?? ''));

    $where = [];
    $params = [];
    if ($courseCode !== '') {
        $where[] = 'b.course_code = ?';
        $params[] = $courseCode;
    }
    if ($status !== '') {
        $where[] = 'b.status = ?';
        $params[] = $status;
    }
    $sqlWhere = $where !== [] ? ('WHERE ' . implode(' AND ', $where)) : '';

    $batches = Database::fetchAll(
        "SELECT b.*,
                c.title AS course_title,
                f.full_name AS trainer_name,
                (SELECT COUNT(*) FROM batch_students bs WHERE bs.batch_id = b.id AND bs.status = 'active') AS enrolled_count
         FROM batches b
         LEFT JOIN courses c ON c.course_code = b.course_code
         LEFT JOIN faculty_profiles f ON f.id = b.faculty_id
         {$sqlWhere}
         ORDER BY b.id DESC",
        $params
    );

    Response::success(['batches' => $batches]);
}

if ($method === 'POST') {
    $input = api_input();
    api_verify_csrf($input);

    $action = (string) ($input['action'] ?? 'save');

    if ($action === 'delete') {
        $id = (int) ($input['id'] ?? 0);
        if ($id <= 0) {
            Response::error('Invalid batch ID.', 422);
        }
        Database::execute('DELETE FROM batches WHERE id = ?', [$id]);
        Auth::logAudit('batch.delete', 'batches', (string) $id);
        Response::success([], 'Batch deleted.');
    }

    $id           = (int) ($input['id'] ?? 0);
    $batchCode    = strtoupper(trim((string) ($input['batch_code'] ?? '')));
    $batchName    = trim((string) ($input['batch_name'] ?? ''));
    $courseCode   = trim((string) ($input['course_code'] ?? ''));
    $facultyId    = !empty($input['faculty_id']) ? (int) $input['faculty_id'] : null;
    $scheduleText = trim((string) ($input['schedule_text'] ?? ''));
    $startDate    = trim((string) ($input['start_date'] ?? '')) ?: null;
    $endDate      = trim((string) ($input['end_date'] ?? '')) ?: null;
    $capacity     = max(1, (int) ($input['capacity'] ?? 30));
    $status       = (string) ($input['status'] ?? 'active');

    if (!in_array($status, ['upcoming', 'active', 'completed', 'archived'], true)) {
        $status = 'active';
    }

    if ($batchCode === '' || $batchName === '' || $courseCode === '') {
        Response::error('Batch code, batch name, and course are required.', 422);
    }

    if ($id > 0) {
        Database::execute(
            'UPDATE batches
             SET batch_code = ?, batch_name = ?, course_code = ?, faculty_id = ?,
                 schedule_text = ?, start_date = ?, end_date = ?, capacity = ?, status = ?
             WHERE id = ?',
            [$batchCode, $batchName, $courseCode, $facultyId, $scheduleText, $startDate, $endDate, $capacity, $status, $id]
        );
        Auth::logAudit('batch.update', 'batches', (string) $id, ['batch_code' => $batchCode]);
        Response::success(['id' => $id], 'Batch updated.');
    }

    $newId = Database::insert(
        'INSERT INTO batches (batch_code, batch_name, course_code, faculty_id, schedule_text, start_date, end_date, capacity, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$batchCode, $batchName, $courseCode, $facultyId, $scheduleText, $startDate, $endDate, $capacity, $status]
    );
    Auth::logAudit('batch.create', 'batches', $newId, ['batch_code' => $batchCode]);
    Response::success(['id' => (int) $newId], 'Batch created.', 201);
}

Response::error('Method not allowed.', 405);
