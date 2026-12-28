<?php
/**
 * Teacher Assignments & Grading API
 * Strictly scoped to teacher's assigned batches.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';
require_once CORE_PATH . '/Upload.php';
require_once CORE_PATH . '/Notifier.php';
require_once BASE_PATH . '/portal/teacher/_context.php';

Auth::requireApiAuth([ROLE_ADMIN, ROLE_EMPLOYEE]);
$ctx = teacher_resolve_context();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $action = (string) ($_GET['action'] ?? 'list');

    if ($action === 'download_submission') {
        $subId = (int) ($_GET['submission_id'] ?? 0);
        $sub = Database::fetchOne(
            'SELECT s.file_path, a.batch_id
             FROM assignment_submissions s
             INNER JOIN assignments a ON a.id = s.assignment_id
             WHERE s.id = ? LIMIT 1',
            [$subId],
            'admission'
        );
        if (!$sub) {
            http_response_code(404);
            exit('Submission not found.');
        }
        teacher_assert_batch($ctx, (int) $sub['batch_id'], false);
        $filename = basename((string) ($sub['file_path'] ?? ''));
        $fullPath = rtrim(UPLOAD_ASSIGNMENTS_PATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filename;
        if ($filename === '' || !is_file($fullPath)) {
            http_response_code(404);
            exit('Submission file not found.');
        }
        $mime = mime_content_type($fullPath) ?: 'application/octet-stream';
        header('Content-Type: ' . $mime);
        header('Content-Disposition: inline; filename="' . $filename . '"');
        header('Content-Length: ' . (string) filesize($fullPath));
        readfile($fullPath);
        exit;
    }

    if ($action === 'submissions') {
        $assignmentId = (int) ($_GET['assignment_id'] ?? 0);
        $assignment = teacher_assert_assignment($ctx, $assignmentId, true);

        $rows = Database::fetchAll(
            "SELECT st.id AS student_id, st.user_id, st.first_name AS u_f_name, st.last_name AS u_l_name, st.phone AS u_phone,
                    sub.id AS submission_id, sub.submission_text, sub.file_path,
                    sub.submitted_at, sub.marks_obtained, sub.feedback, sub.graded_at,
                    COALESCE(sub.status, 'not_submitted') AS submission_status
             FROM batch_students bs
             INNER JOIN users st ON st.id = bs.student_id
             LEFT JOIN assignment_submissions sub ON sub.assignment_id = ? AND sub.student_id = st.id
             WHERE bs.batch_id = ? AND bs.status = 'active'
             ORDER BY FIELD(COALESCE(sub.status, 'not_submitted'), 'submitted', 'late', 'resubmit', 'graded', 'not_submitted'), st.first_name ASC",
            [$assignmentId, (int) $assignment['batch_id']],
            'admission'
        );

        Response::success(['assignment' => $assignment, 'submissions' => $rows]);
    }

    if ($ctx['batch_ids'] === []) {
        Response::success(['assignments' => []]);
    }

    $batchId = (int) ($_GET['batch_id'] ?? 0);
    $targetIds = $ctx['batch_ids'];
    if ($batchId > 0) {
        teacher_assert_batch($ctx, $batchId, true);
        $targetIds = [$batchId];
    }

    $ph = implode(',', array_fill(0, count($targetIds), '?'));
    $assignments = Database::fetchAll(
        "SELECT a.*, b.batch_code, b.batch_name,
                (SELECT COUNT(*) FROM batch_students bs WHERE bs.batch_id = a.batch_id AND bs.status = 'active') AS total_students,
                (SELECT COUNT(*) FROM assignment_submissions s WHERE s.assignment_id = a.id) AS total_submissions,
                (SELECT COUNT(*) FROM assignment_submissions s WHERE s.assignment_id = a.id AND s.status IN ('submitted','late')) AS pending_evaluations
         FROM assignments a
         INNER JOIN batches b ON b.id = a.batch_id
         WHERE a.batch_id IN ({$ph})
         ORDER BY a.id DESC",
        $targetIds,
        'admission'
    );

    Response::success(['assignments' => $assignments]);
}

if ($method === 'POST') {
    $input = api_input();
    api_verify_csrf($input);

    $action = (string) ($_POST['action'] ?? $input['action'] ?? 'save');

    if ($action === 'delete') {
        $id = (int) ($input['id'] ?? 0);
        teacher_assert_assignment($ctx, $id, true);
        Database::execute('DELETE FROM assignments WHERE id = ?', [$id], 'admission');
        Auth::logAudit('teacher.assignment.delete', 'assignments', (string) $id);
        Response::success([], 'Assignment deleted.');
    }

    if ($action === 'grade') {
        $submissionId = (int) ($input['submission_id'] ?? 0);
        $marks        = $input['marks_obtained'] ?? null;
        $feedback     = trim((string) ($input['feedback'] ?? ''));
        $status       = (string) ($input['status'] ?? 'graded');

        if (!in_array($status, ['graded', 'resubmit'], true)) {
            $status = 'graded';
        }

        $sub = Database::fetchOne(
            'SELECT s.id, s.assignment_id, a.batch_id, a.max_marks
             FROM assignment_submissions s
             INNER JOIN assignments a ON a.id = s.assignment_id
             WHERE s.id = ? LIMIT 1',
            [$submissionId],
            'admission'
        );
        if (!$sub) {
            Response::error('Submission not found.', 404);
        }
        teacher_assert_batch($ctx, (int) $sub['batch_id'], true);

        $marksVal = null;
        if ($marks !== null && $marks !== '') {
            $marksVal = (float) $marks;
            $maxMarks = (float) $sub['max_marks'];
            if ($marksVal < 0 || $marksVal > $maxMarks) {
                Response::error("Marks must be between 0 and {$maxMarks}.", 422);
            }
        } elseif ($status === 'graded') {
            Response::error('Please enter marks obtained.', 422);
        }

        Database::execute(
            'UPDATE assignment_submissions
             SET marks_obtained = ?, feedback = ?, status = ?, graded_by = ?, graded_at = NOW()
             WHERE id = ?',
            [$marksVal, $feedback !== '' ? $feedback : null, $status, $ctx['user_id'], $submissionId],
            'admission'
        );

        Auth::logAudit('teacher.assignment.grade', 'assignment_submissions', (string) $submissionId, ['marks' => $marksVal, 'status' => $status]);
        Response::success([], $status === 'resubmit' ? 'Returned for resubmission.' : 'Submission graded.');
    }

    // Create or update assignment
    $id           = (int) ($_POST['id'] ?? $input['id'] ?? 0);
    $batchId      = (int) ($_POST['batch_id'] ?? $input['batch_id'] ?? 0);
    $title        = trim((string) ($_POST['title'] ?? $input['title'] ?? ''));
    $instructions = trim((string) ($_POST['instructions'] ?? $input['instructions'] ?? ''));
    $dueDate      = trim((string) ($_POST['due_date'] ?? $input['due_date'] ?? ''));
    $maxMarks     = max(1, (int) ($_POST['max_marks'] ?? $input['max_marks'] ?? 100));
    $status       = (string) ($_POST['status'] ?? $input['status'] ?? 'published');

    teacher_assert_batch($ctx, $batchId, true);

    if (!in_array($status, ['draft', 'published', 'closed'], true)) {
        $status = 'published';
    }
    if ($title === '') {
        Response::error('Assignment title is required.', 422);
    }

    $dueSql = null;
    if ($dueDate !== '') {
        $ts = strtotime($dueDate);
        $dueSql = $ts !== false ? date('Y-m-d H:i:s', $ts) : null;
    }

    $attachmentPath = null;
    if (isset($_FILES['attachment']) && ($_FILES['attachment']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $uploadRes = Upload::handle($_FILES['attachment'], UPLOAD_ASSIGNMENTS_PATH);
        if (!$uploadRes['ok']) {
            Response::error((string) ($uploadRes['error'] ?? 'Attachment upload failed.'), 422);
        }
        $attachmentPath = (string) $uploadRes['filename'];
    }

    if ($id > 0) {
        $existing = teacher_assert_assignment($ctx, $id, true);
        $finalAttachment = $attachmentPath ?? $existing['attachment_path'];
        Database::execute(
            'UPDATE assignments
             SET batch_id = ?, title = ?, instructions = ?, attachment_path = ?, due_date = ?, max_marks = ?, status = ?
             WHERE id = ?',
            [$batchId, $title, $instructions !== '' ? $instructions : null, $finalAttachment, $dueSql, $maxMarks, $status, $id],
            'admission'
        );
        Auth::logAudit('teacher.assignment.update', 'assignments', (string) $id);
        Response::success(['id' => $id], 'Assignment updated.');
    }

    $newId = Database::insert(
        'INSERT INTO assignments (batch_id, title, instructions, attachment_path, due_date, max_marks, created_by, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [$batchId, $title, $instructions !== '' ? $instructions : null, $attachmentPath, $dueSql, $maxMarks, $ctx['user_id'], $status],
        'admission'
    );
    Auth::logAudit('teacher.assignment.create', 'assignments', $newId, ['batch_id' => $batchId]);
    if ($status === 'published') {
        Notifier::notifyBatchStudents(
            $batchId,
            'assignment_posted',
            'New Assignment: ' . $title,
            $dueSql ? ('Due by ' . $dueSql . ' (Max Marks: ' . $maxMarks . ')') : ('Max Marks: ' . $maxMarks),
            BASE_URL . '/portal/student/learning.php'
        );
    }
    Response::success(['id' => (int) $newId], 'Assignment created.', 201);
}

Response::error('Method not allowed.', 405);
