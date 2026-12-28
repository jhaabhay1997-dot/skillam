<?php
/**
 * Admin Reports & Analytics API
 * Cross-module analytics + CSV/Excel exports.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';

Auth::requireApiAuth([ROLE_ADMIN]);

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    Response::error('Method not allowed.', 405);
}

$from = trim((string) ($_GET['from'] ?? date('Y-m-d', strtotime('-89 days'))));
$to   = trim((string) ($_GET['to'] ?? date('Y-m-d')));
$action = (string) ($_GET['action'] ?? 'summary');

if ($action === 'export') {
    $type   = (string) ($_GET['type'] ?? 'enrollments');
    $format = strtolower((string) ($_GET['format'] ?? 'csv'));

    if ($type === 'enquiries') {
        $rows = Database::fetchAll(
            'SELECT id, full_name, phone, email, course_interest, source, status, follow_up_date, created_at
             FROM enquiries
             WHERE DATE(created_at) BETWEEN ? AND ?
             ORDER BY id DESC',
            [$from, $to]
        );
        $headers = ['ID', 'Full Name', 'Phone', 'Email', 'Course Interest', 'Source', 'Status', 'Follow Up Date', 'Created At'];
    } else {
        $rows = Database::fetchAll(
            "SELECT id, user_id, first_name, last_name, phone, course, joining_date, batch_timing, lmc_validation, lmc_start_date, lmc_end_date, uploaded_at
             FROM users
             WHERE role = 'student' AND DATE(uploaded_at) BETWEEN ? AND ?
             ORDER BY id DESC",
            [$from, $to]
        );
        $headers = ['ID', 'U-Card', 'First Name', 'Last Name', 'Phone', 'Course', 'Joining Date', 'Batch Timing', 'LMC Validation', 'LMC Start Date', 'LMC End Date', 'Uploaded'];
    }

    if ($format === 'excel' || $format === 'xls') {
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="skillam_report_' . $type . '_' . date('Ymd') . '.xls"');
        echo "\xEF\xBB\xBF<table border='1'><thead><tr>";
        foreach ($headers as $h) {
            echo '<th>' . htmlspecialchars($h, ENT_QUOTES, 'UTF-8') . '</th>';
        }
        echo '</tr></thead><tbody>';
        foreach ($rows as $r) {
            echo '<tr>';
            foreach ($r as $v) {
                echo '<td>' . htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8') . '</td>';
            }
            echo '</tr>';
        }
        echo '</tbody></table>';
        exit;
    }

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="skillam_report_' . $type . '_' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, $headers);
    foreach ($rows as $r) {
        fputcsv($out, array_values($r));
    }
    fclose($out);
    exit;
}

$courseStats = Database::fetchAll(
    "SELECT COALESCE(NULLIF(TRIM(course), ''), 'Unspecified') AS course, COUNT(*) AS total
     FROM users
     WHERE role = 'student'
     GROUP BY COALESCE(NULLIF(TRIM(course), ''), 'Unspecified')
     ORDER BY total DESC"
);

$enquiryStats = Database::fetchAll(
    'SELECT status, COUNT(*) AS total FROM enquiries GROUP BY status'
);

$batchUtilization = Database::fetchAll(
    "SELECT b.batch_code, b.batch_name, b.capacity, b.status,
            COUNT(bs.id) AS enrolled
     FROM batches b
     LEFT JOIN batch_students bs ON bs.batch_id = b.id AND bs.status = 'active'
     GROUP BY b.id
     ORDER BY b.id DESC
     LIMIT 12"
);

$examStats = [];
try {
    $examStats = Database::fetchAll(
        'SELECT e.ex_title, COUNT(ea.examat_id) AS attempts
         FROM exam_tbl e
         LEFT JOIN exam_attempt ea ON ea.exam_id = e.ex_id
         GROUP BY e.ex_id, e.ex_title
         ORDER BY attempts DESC
         LIMIT 10',
        [],
        'exam'
    );
} catch (Throwable $e) {
    $examStats = [];
}

Response::success([
    'range'             => ['from' => $from, 'to' => $to],
    'course_stats'      => $courseStats,
    'enquiry_stats'     => $enquiryStats,
    'batch_utilization' => $batchUtilization,
    'exam_stats'        => $examStats,
]);
