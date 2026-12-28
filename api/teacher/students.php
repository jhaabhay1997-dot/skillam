<?php
/**
 * Teacher Students & Academic Progress API
 * Strictly scoped to students enrolled in the teacher's assigned batches.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';
require_once BASE_PATH . '/portal/teacher/_context.php';

Auth::requireApiAuth([ROLE_ADMIN, ROLE_EMPLOYEE]);
$ctx = teacher_resolve_context();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    Response::error('Method not allowed.', 405);
}

$action = (string) ($_GET['action'] ?? 'list');

if ($action === 'detail') {
    $studentId = (int) ($_GET['student_id'] ?? 0);
    teacher_assert_student($ctx, $studentId, true);

    $student = Database::fetchOne(
        "SELECT id, user_id, first_name AS u_f_name, last_name AS u_l_name, phone AS u_phone, email AS u_email, course AS u_course, gender AS u_gender, date_of_birth AS u_birthday
         FROM users WHERE id = ? AND role = 'student' LIMIT 1",
        [$studentId],
        'admission'
    );
    if (!$student) {
        Response::error('Student not found.', 404);
    }

    $batchPh = implode(',', array_fill(0, count($ctx['batch_ids']), '?'));
    $enrollments = Database::fetchAll(
        "SELECT bs.batch_id, bs.enrolled_at, bs.status AS enrollment_status,
                b.batch_code, b.batch_name, b.course_code, b.schedule_text
         FROM batch_students bs
         INNER JOIN batches b ON b.id = bs.batch_id
         WHERE bs.student_id = ? AND bs.batch_id IN ({$batchPh})
         ORDER BY bs.id DESC",
        array_merge([$studentId], $ctx['batch_ids']),
        'admission'
    );

    $attendance = Database::fetchOne(
        "SELECT COUNT(*) AS total_days,
                SUM(status = 'present') AS present_days,
                SUM(status = 'late') AS late_days,
                SUM(status = 'absent') AS absent_days,
                SUM(status = 'excused') AS excused_days
         FROM attendance
         WHERE student_id = ? AND batch_id IN ({$batchPh})",
        array_merge([$studentId], $ctx['batch_ids']),
        'admission'
    );

    $submissions = Database::fetchAll(
        "SELECT a.id AS assignment_id, a.title, a.max_marks, a.due_date, b.batch_code,
                s.status AS submission_status, s.marks_obtained, s.submitted_at, s.feedback
         FROM assignments a
         INNER JOIN batches b ON b.id = a.batch_id
         INNER JOIN batch_students bs ON bs.batch_id = a.batch_id AND bs.student_id = ?
         LEFT JOIN assignment_submissions s ON s.assignment_id = a.id AND s.student_id = ?
         WHERE a.batch_id IN ({$batchPh}) AND a.status = 'published'
         ORDER BY a.id DESC",
        array_merge([$studentId, $studentId], $ctx['batch_ids']),
        'admission'
    );

    $recentAttendance = Database::fetchAll(
        "SELECT a.attendance_date, a.status, a.remarks, b.batch_code
         FROM attendance a
         INNER JOIN batches b ON b.id = a.batch_id
         WHERE a.student_id = ? AND a.batch_id IN ({$batchPh})
         ORDER BY a.attendance_date DESC
         LIMIT 20",
        array_merge([$studentId], $ctx['batch_ids']),
        'admission'
    );

    // Exam results if student has linked examinee_id
    $examResults = [];
    $authLink = Database::fetchOne(
        'SELECT examinee_id FROM student_auth WHERE student_data_id = ? LIMIT 1',
        [$studentId],
        'admission'
    );
    if ($authLink && !empty($authLink['examinee_id'])) {
        $exmneId = (int) $authLink['examinee_id'];
        $examResults = Database::fetchAll(
            'SELECT ers.exam_id, ers.obtained_marks, ers.total_marks, ers.percentage, ers.passed, ers.evaluated_at,
                    e.ex_title, c.cou_name
             FROM exam_results_summary ers
             INNER JOIN exam_tbl e ON e.ex_id = ers.exam_id
             LEFT JOIN course_tbl c ON c.cou_id = e.cou_id
             WHERE ers.exmne_id = ?
             ORDER BY ers.evaluated_at DESC',
            [$exmneId],
            'exam'
        );
    }

    Response::success([
        'student'           => $student,
        'enrollments'       => $enrollments,
        'attendance'        => $attendance,
        'recent_attendance' => $recentAttendance,
        'submissions'       => $submissions,
        'exam_results'      => $examResults,
    ]);
}

// List students across teacher's assigned batches (optionally filtered by batch_id)
$batchId = (int) ($_GET['batch_id'] ?? 0);
$search = trim((string) ($_GET['q'] ?? ''));

if ($ctx['batch_ids'] === []) {
    Response::success(['students' => []]);
}

$targetBatchIds = $ctx['batch_ids'];
if ($batchId > 0) {
    teacher_assert_batch($ctx, $batchId, true);
    $targetBatchIds = [$batchId];
}

$ph = implode(',', array_fill(0, count($targetBatchIds), '?'));
$params = $targetBatchIds;
$searchSql = '';
if ($search !== '') {
    $searchSql = " AND (s.user_id LIKE ? OR CONCAT_WS(' ', s.first_name, s.last_name) LIKE ? OR s.phone LIKE ?)";
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$students = Database::fetchAll(
    "SELECT s.id AS student_id, s.user_id, s.first_name AS u_f_name, s.last_name AS u_l_name, s.phone AS u_phone, s.email AS u_email,
            b.id AS batch_id, b.batch_code, b.batch_name, b.course_code,
            bs.status AS enrollment_status, bs.enrolled_at,
            (SELECT COUNT(*) FROM attendance a WHERE a.student_id = s.id AND a.batch_id = b.id) AS att_total,
            (SELECT SUM(a.status IN ('present','late')) FROM attendance a WHERE a.student_id = s.id AND a.batch_id = b.id) AS att_present,
            (SELECT COUNT(*) FROM assignments asgn WHERE asgn.batch_id = b.id AND asgn.status = 'published') AS total_assignments,
            (SELECT COUNT(*) FROM assignment_submissions sub
             INNER JOIN assignments asgn2 ON asgn2.id = sub.assignment_id
             WHERE sub.student_id = s.id AND asgn2.batch_id = b.id) AS submitted_assignments,
            (SELECT ROUND(AVG(CASE WHEN sub2.status = 'graded' AND asgn3.max_marks > 0
                                   THEN (sub2.marks_obtained / asgn3.max_marks) * 100 END), 1)
             FROM assignment_submissions sub2
             INNER JOIN assignments asgn3 ON asgn3.id = sub2.assignment_id
             WHERE sub2.student_id = s.id AND asgn3.batch_id = b.id) AS avg_assignment_pct
     FROM batch_students bs
     INNER JOIN users s ON s.id = bs.student_id
     INNER JOIN batches b ON b.id = bs.batch_id
     WHERE bs.batch_id IN ({$ph}) {$searchSql}
     ORDER BY b.batch_code ASC, s.first_name ASC, s.last_name ASC",
    $params,
    'admission'
);

foreach ($students as &$st) {
    $tot = (int) ($st['att_total'] ?? 0);
    $pres = (int) ($st['att_present'] ?? 0);
    $st['attendance_pct'] = $tot > 0 ? round(($pres / $tot) * 100, 1) : null;
}
unset($st);

Response::success(['students' => $students]);
