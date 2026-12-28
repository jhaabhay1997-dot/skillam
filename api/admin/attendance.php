<?php
/**
 * Admin Attendance Management API
 * Batch-wise & date-wise attendance marking, reports, and CSV/Excel export.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';

Auth::requireApiAuth([ROLE_ADMIN]);

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $action  = (string) ($_GET['action'] ?? 'sheet');
    $batchId = (int) ($_GET['batch_id'] ?? 0);

    if ($action === 'report' || $action === 'export') {
        $from = trim((string) ($_GET['from'] ?? date('Y-m-01')));
        $to   = trim((string) ($_GET['to'] ?? date('Y-m-d')));

        $where = ['a.attendance_date BETWEEN ? AND ?'];
        $params = [$from, $to];
        if ($batchId > 0) {
            $where[] = 'a.batch_id = ?';
            $params[] = $batchId;
        }
        $sqlWhere = implode(' AND ', $where);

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
             WHERE {$sqlWhere}
             GROUP BY s.id, s.user_id, s.first_name, s.last_name, b.id, b.batch_code, b.batch_name
             ORDER BY b.batch_code ASC, student_name ASC",
            $params
        );

        foreach ($rows as &$r) {
            $tot = max(1, (int) $r['total_days']);
            $r['attendance_pct'] = round((((int) $r['present_days'] + (int) $r['late_days']) / $tot) * 100, 1);
        }
        unset($r);

        if ($action === 'export') {
            $format = strtolower((string) ($_GET['format'] ?? 'csv'));
            $headers = ['Student ID', 'U-Card', 'Student Name', 'Batch Code', 'Batch Name', 'Present', 'Absent', 'Late', 'Excused', 'Total Days', 'Attendance %'];

            if ($format === 'excel' || $format === 'xls') {
                header('Content-Type: application/vnd.ms-excel; charset=utf-8');
                header('Content-Disposition: attachment; filename="attendance_report_' . date('Ymd_His') . '.xls"');
                echo "\xEF\xBB\xBF<table border='1'><thead><tr>";
                foreach ($headers as $h) {
                    echo '<th>' . htmlspecialchars($h, ENT_QUOTES, 'UTF-8') . '</th>';
                }
                echo '</tr></thead><tbody>';
                foreach ($rows as $r) {
                    echo '<tr>';
                    foreach ($r as $v) {
                        echo '<td>' . htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8') . '</td>';
                    }
                    echo '</tr>';
                }
                echo '</tbody></table>';
                exit;
            }

            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="attendance_report_' . date('Ymd_His') . '.csv"');
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers);
            foreach ($rows as $r) {
                fputcsv($out, array_values($r));
            }
            fclose($out);
            exit;
        }

        Response::success(['report' => $rows, 'from' => $from, 'to' => $to]);
    }

    // Sheet for marking attendance
    $date = trim((string) ($_GET['date'] ?? date('Y-m-d')));
    if ($batchId <= 0) {
        $batches = Database::fetchAll("SELECT id, batch_code, batch_name, course_code, status FROM batches ORDER BY id DESC");
        Response::success(['batches' => $batches, 'students' => []]);
    }

    $students = Database::fetchAll(
        "SELECT s.id AS student_id, s.user_id, s.first_name AS u_f_name, s.last_name AS u_l_name, s.phone AS u_phone,
                COALESCE(a.status, 'present') AS status,
                COALESCE(a.remarks, '') AS remarks,
                CASE WHEN a.id IS NULL THEN 0 ELSE 1 END AS is_marked
         FROM batch_students bs
         INNER JOIN users s ON s.id = bs.student_id
         LEFT JOIN attendance a ON a.batch_id = bs.batch_id AND a.student_id = bs.student_id AND a.attendance_date = ?
         WHERE bs.batch_id = ? AND bs.status = 'active'
         ORDER BY s.first_name ASC, s.last_name ASC",
        [$date, $batchId]
    );

    Response::success(['students' => $students, 'batch_id' => $batchId, 'date' => $date]);
}

if ($method === 'POST') {
    $input = api_input();
    api_verify_csrf($input);

    $batchId = (int) ($input['batch_id'] ?? 0);
    $date    = trim((string) ($input['attendance_date'] ?? date('Y-m-d')));
    $records = $input['records'] ?? [];

    if ($batchId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !is_array($records)) {
        Response::error('batch_id, valid attendance_date, and records array are required.', 422);
    }

    $allowed = ['present', 'absent', 'late', 'excused'];
    $saved = 0;

    Database::transaction(function () use ($batchId, $date, $records, $allowed, &$saved) {
        foreach ($records as $rec) {
            $sid    = (int) ($rec['student_id'] ?? 0);
            $status = (string) ($rec['status'] ?? 'present');
            $remark = mb_substr(trim((string) ($rec['remarks'] ?? '')), 0, 255);
            if ($sid <= 0 || !in_array($status, $allowed, true)) {
                continue;
            }
            Database::execute(
                'INSERT INTO attendance (batch_id, student_id, attendance_date, status, marked_by, remarks)
                 VALUES (?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE status = VALUES(status), marked_by = VALUES(marked_by), remarks = VALUES(remarks)',
                [$batchId, $sid, $date, $status, Auth::id(), $remark ?: null]
            );
            $saved++;
        }
    });

    Auth::logAudit('attendance.mark', 'batches', (string) $batchId, ['date' => $date, 'count' => $saved]);
    Response::success(['saved' => $saved], "Attendance saved for {$saved} student(s).");
}

Response::error('Method not allowed.', 405);
