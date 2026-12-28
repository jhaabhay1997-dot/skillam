<?php
/**
 * Teacher Attendance Management API
 * Strictly scoped to teacher's assigned batches.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';
require_once BASE_PATH . '/portal/teacher/_context.php';

Auth::requireApiAuth([ROLE_ADMIN, ROLE_EMPLOYEE]);
$ctx = teacher_resolve_context();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $action  = (string) ($_GET['action'] ?? 'sheet');
    $batchId = (int) ($_GET['batch_id'] ?? 0);

    if ($action === 'history' || $action === 'export') {
        $from = trim((string) ($_GET['from'] ?? date('Y-m-01')));
        $to   = trim((string) ($_GET['to'] ?? date('Y-m-d')));

        if ($ctx['batch_ids'] === []) {
            if ($action === 'export') {
                header('Content-Type: text/csv; charset=utf-8');
                header('Content-Disposition: attachment; filename="teacher_attendance.csv"');
                echo "Student ID,U-Card,Student Name,Batch Code,Present,Absent,Late,Excused,Total Days,Attendance %\n";
                exit;
            }
            Response::success(['report' => [], 'from' => $from, 'to' => $to]);
        }

        $targetBatchIds = $ctx['batch_ids'];
        if ($batchId > 0) {
            teacher_assert_batch($ctx, $batchId, true);
            $targetBatchIds = [$batchId];
        }

        $ph = implode(',', array_fill(0, count($targetBatchIds), '?'));
        $rows = Database::fetchAll(
            "SELECT s.id AS student_id, s.user_id, CONCAT_WS(' ', s.first_name, s.last_name) AS student_name,
                    b.batch_code, b.batch_name,
                    SUM(a.status = 'present') AS present_days,
                    SUM(a.status = 'absent') AS absent_days,
                    SUM(a.status = 'late') AS late_days,
                    SUM(a.status = 'excused') AS excused_days,
                    COUNT(*) AS total_days
             FROM attendance a
             INNER JOIN users s ON s.id = a.student_id
             INNER JOIN batches b ON b.id = a.batch_id
             WHERE a.attendance_date BETWEEN ? AND ? AND a.batch_id IN ({$ph})
             GROUP BY s.id, s.user_id, s.first_name, s.last_name, b.id, b.batch_code, b.batch_name
             ORDER BY b.batch_code ASC, student_name ASC",
            array_merge([$from, $to], $targetBatchIds),
            'admission'
        );

        foreach ($rows as &$r) {
            $tot = max(1, (int) $r['total_days']);
            $r['attendance_pct'] = round((((int) $r['present_days'] + (int) $r['late_days']) / $tot) * 100, 1);
        }
        unset($r);

        if ($action === 'export') {
            $headers = ['Student ID', 'U-Card', 'Student Name', 'Batch Code', 'Batch Name', 'Present', 'Absent', 'Late', 'Excused', 'Total Days', 'Attendance %'];
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="teacher_attendance_' . date('Ymd_His') . '.csv"');
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r['student_id'], $r['user_id'], $r['student_name'], $r['batch_code'], $r['batch_name'],
                    $r['present_days'], $r['absent_days'], $r['late_days'], $r['excused_days'], $r['total_days'], $r['attendance_pct'],
                ]);
            }
            fclose($out);
            exit;
        }

        Response::success(['report' => $rows, 'from' => $from, 'to' => $to]);
    }

    // Sheet for marking attendance
    $date = trim((string) ($_GET['date'] ?? date('Y-m-d')));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        $date = date('Y-m-d');
    }

    if ($batchId <= 0) {
        Response::success(['students' => [], 'date' => $date]);
    }

    teacher_assert_batch($ctx, $batchId, true);

    $students = Database::fetchAll(
        "SELECT s.id AS student_id, s.user_id, s.first_name AS u_f_name, s.last_name AS u_l_name, s.phone AS u_phone,
                COALESCE(a.status, 'present') AS status,
                COALESCE(a.remarks, '') AS remarks,
                IF(a.id IS NOT NULL, 1, 0) AS is_marked
         FROM batch_students bs
         INNER JOIN users s ON s.id = bs.student_id
         LEFT JOIN attendance a ON a.batch_id = bs.batch_id AND a.student_id = bs.student_id AND a.attendance_date = ?
         WHERE bs.batch_id = ? AND bs.status = 'active'
         ORDER BY s.first_name ASC, s.last_name ASC",
        [$date, $batchId],
        'admission'
    );

    Response::success(['students' => $students, 'batch_id' => $batchId, 'date' => $date]);
}

if ($method === 'POST') {
    $input = api_input();
    api_verify_csrf($input);

    $batchId = (int) ($input['batch_id'] ?? 0);
    $date    = trim((string) ($input['date'] ?? date('Y-m-d')));
    $records = is_array($input['records'] ?? null) ? $input['records'] : [];

    teacher_assert_batch($ctx, $batchId, true);

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        Response::error('Invalid attendance date.', 422);
    }

    // Verify all submitted student IDs actually belong to this batch
    $enrolledRows = Database::fetchAll(
        "SELECT student_id FROM batch_students WHERE batch_id = ? AND status = 'active'",
        [$batchId],
        'admission'
    );
    $enrolledMap = [];
    foreach ($enrolledRows as $er) {
        $enrolledMap[(int) $er['student_id']] = true;
    }

    $markedBy = $ctx['user_id'] ?: null;
    $saved = 0;

    foreach ($records as $rec) {
        $studentId = (int) ($rec['student_id'] ?? 0);
        if (!isset($enrolledMap[$studentId])) {
            continue;
        }
        $status = (string) ($rec['status'] ?? 'present');
        if (!in_array($status, ['present', 'absent', 'late', 'excused'], true)) {
            $status = 'present';
        }
        $remarks = trim((string) ($rec['remarks'] ?? ''));

        Database::execute(
            'INSERT INTO attendance (batch_id, student_id, attendance_date, status, marked_by, remarks)
             VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE status = VALUES(status), marked_by = VALUES(marked_by), remarks = VALUES(remarks)',
            [$batchId, $studentId, $date, $status, $markedBy, $remarks !== '' ? $remarks : null],
            'admission'
        );
        $saved++;
    }

    Auth::logAudit('teacher.attendance.mark', 'batches', (string) $batchId, ['date' => $date, 'count' => $saved]);
    Response::success(['saved' => $saved, 'date' => $date], "Attendance saved for {$saved} student(s).");
}

Response::error('Method not allowed.', 405);
