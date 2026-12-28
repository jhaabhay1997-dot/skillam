<?php
/**
 * Student Learning API
 * - Toggle material completion tracking
 * - Submit assignment (text + file upload)
 * Strictly scoped to logged-in student_data_id.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';
require_once CORE_PATH . '/Upload.php';
require_once BASE_PATH . '/portal/student/_context.php';

Auth::requireApiAuth([ROLE_ADMIN, ROLE_STUDENT]);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::error('Method not allowed.', 405);
}

$input = api_input();
api_verify_csrf($input);

$ctx = student_resolve_context();
$studentId = $ctx['student_data_id'];
if ($studentId === null) {
    Response::error('Student profile required for this action.', 403);
}

$action = (string) ($input['action'] ?? $_POST['action'] ?? '');

if ($action === 'toggle_complete') {
    $materialId = (int) ($input['material_id'] ?? 0);
    if ($materialId <= 0) {
        Response::error('Invalid material ID.', 422);
    }

    $mat = Database::fetchOne(
        'SELECT id, batch_id, course_code FROM learning_materials WHERE id = ? AND is_published = 1 LIMIT 1',
        [$materialId],
        'admission'
    );
    if (!$mat) {
        Response::error('Learning material not found.', 404);
    }

    $matBatch = $mat['batch_id'] !== null ? (int) $mat['batch_id'] : null;
    $matCourse = trim((string) ($mat['course_code'] ?? ''));
    $allowed = ($matBatch !== null && in_array($matBatch, $ctx['batch_ids'], true))
        || ($matBatch === null && $matCourse !== '' && in_array($matCourse, $ctx['course_codes'], true))
        || ($matBatch === null && $matCourse === '');

    if (!$allowed) {
        Response::error('Access denied to this learning material.', 403);
    }

    $existing = Database::fetchOne(
        'SELECT id FROM student_material_progress WHERE student_id = ? AND material_id = ? LIMIT 1',
        [$studentId, $materialId],
        'admission'
    );

    if ($existing) {
        Database::execute(
            'DELETE FROM student_material_progress WHERE id = ? AND student_id = ?',
            [(int) $existing['id'], $studentId],
            'admission'
        );
        Response::success(['completed' => false], 'Marked as incomplete.');
    } else {
        Database::insert(
            'INSERT INTO student_material_progress (student_id, material_id, completed_at) VALUES (?, ?, NOW())',
            [$studentId, $materialId],
            'admission'
        );
        Response::success(['completed' => true], 'Marked as completed!');
    }
}

if ($action === 'submit_assignment') {
    $assignmentId = (int) ($_POST['assignment_id'] ?? $input['assignment_id'] ?? 0);
    $submissionText = trim((string) ($_POST['submission_text'] ?? $input['submission_text'] ?? ''));

    if ($assignmentId <= 0) {
        Response::error('Invalid assignment ID.', 422);
    }

    if ($ctx['batch_ids'] === []) {
        Response::error('You are not enrolled in any batch for this assignment.', 403);
    }

    $placeholders = implode(',', array_fill(0, count($ctx['batch_ids']), '?'));
    $assignment = Database::fetchOne(
        "SELECT id, due_date, status FROM assignments WHERE id = ? AND status = 'published' AND batch_id IN ($placeholders) LIMIT 1",
        array_merge([$assignmentId], $ctx['batch_ids']),
        'admission'
    );

    if (!$assignment) {
        Response::error('Assignment not found or you are not enrolled in its batch.', 403);
    }

    $existingSub = Database::fetchOne(
        'SELECT id, file_path, status FROM assignment_submissions WHERE assignment_id = ? AND student_id = ? LIMIT 1',
        [$assignmentId, $studentId],
        'admission'
    );

    $uploadedFile = null;
    if (isset($_FILES['file']) && ($_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $uploadRes = Upload::handle($_FILES['file'], UPLOAD_ASSIGNMENTS_PATH);
        if (!$uploadRes['ok']) {
            Response::error((string) ($uploadRes['error'] ?? 'File upload failed.'), 422);
        }
        $uploadedFile = (string) $uploadRes['filename'];
    }

    $finalFile = $uploadedFile ?? ($existingSub['file_path'] ?? null);
    if ($submissionText === '' && empty($finalFile)) {
        Response::error('Please enter submission notes or attach a file.', 422);
    }

    $isLate = false;
    if (!empty($assignment['due_date'])) {
        $dueTs = strtotime((string) $assignment['due_date']);
        if ($dueTs !== false && time() > $dueTs) {
            $isLate = true;
        }
    }
    $status = $isLate ? 'late' : 'submitted';

    if ($existingSub) {
        if ($existingSub['status'] === 'graded') {
            Response::error('This assignment has already been graded and cannot be overwritten.', 409);
        }
        Database::execute(
            'UPDATE assignment_submissions
             SET submission_text = ?, file_path = ?, submitted_at = NOW(), status = ?
             WHERE id = ? AND student_id = ?',
            [$submissionText !== '' ? $submissionText : null, $finalFile, $status, (int) $existingSub['id'], $studentId],
            'admission'
        );
        Auth::logAudit('assignment.resubmit', 'assignment_submissions', (string) $existingSub['id'], ['assignment_id' => $assignmentId]);
        Response::success(['status' => $status, 'file_path' => $finalFile], 'Assignment submission updated.');
    } else {
        $subId = Database::insert(
            'INSERT INTO assignment_submissions (assignment_id, student_id, submission_text, file_path, submitted_at, status)
             VALUES (?, ?, ?, ?, NOW(), ?)',
            [$assignmentId, $studentId, $submissionText !== '' ? $submissionText : null, $finalFile, $status],
            'admission'
        );
        Auth::logAudit('assignment.submit', 'assignment_submissions', $subId, ['assignment_id' => $assignmentId]);
        Response::success(['id' => (int) $subId, 'status' => $status, 'file_path' => $finalFile], 'Assignment submitted successfully.', 201);
    }
}

Response::error('Unknown action.', 400);
