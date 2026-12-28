<?php
/**
 * Student Secure File Download Endpoint
 * Enforces strict ownership/enrollment checks before serving any file.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';
require_once BASE_PATH . '/portal/student/_context.php';

Auth::requireApiAuth([ROLE_ADMIN, ROLE_STUDENT]);

$ctx = student_resolve_context();
$type = (string) ($_GET['type'] ?? '');
$id = (int) ($_GET['id'] ?? 0);

if ($id <= 0 || !in_array($type, ['material', 'assignment', 'submission', 'document'], true)) {
    Response::error('Invalid download request.', 400);
}

$studentId = $ctx['student_data_id'];
$batchIds = $ctx['batch_ids'];
$courseCodes = $ctx['course_codes'];

$filePath = null;
$mime = null;
$downloadName = null;

if ($type === 'document') {
    if ($studentId === null) {
        Response::error('Access denied.', 403);
    }
    $doc = Database::fetchOne(
        'SELECT file_path, mime_type, doc_title FROM student_documents WHERE id = ? AND student_id = ? LIMIT 1',
        [$id, $studentId],
        'admission'
    );
    if (!$doc) {
        Response::error('Document not found or access denied.', 404);
    }
    $filePath = UPLOAD_PATH . DIRECTORY_SEPARATOR . 'student_docs' . DIRECTORY_SEPARATOR . basename((string) $doc['file_path']);
    $mime = $doc['mime_type'] ?: null;
    $downloadName = basename((string) $doc['file_path']);
} elseif ($type === 'submission') {
    if ($studentId === null) {
        Response::error('Access denied.', 403);
    }
    $sub = Database::fetchOne(
        'SELECT file_path FROM assignment_submissions WHERE id = ? AND student_id = ? LIMIT 1',
        [$id, $studentId],
        'admission'
    );
    if (!$sub || empty($sub['file_path'])) {
        Response::error('Submission file not found or access denied.', 404);
    }
    $filePath = UPLOAD_ASSIGNMENTS_PATH . DIRECTORY_SEPARATOR . basename((string) $sub['file_path']);
    $downloadName = basename((string) $sub['file_path']);
} elseif ($type === 'assignment') {
    if ($batchIds === []) {
        Response::error('Access denied.', 403);
    }
    $placeholders = implode(',', array_fill(0, count($batchIds), '?'));
    $asgn = Database::fetchOne(
        "SELECT attachment_path FROM assignments WHERE id = ? AND status = 'published' AND batch_id IN ($placeholders) LIMIT 1",
        array_merge([$id], $batchIds),
        'admission'
    );
    if (!$asgn || empty($asgn['attachment_path'])) {
        Response::error('Assignment attachment not found or access denied.', 404);
    }
    $filePath = UPLOAD_ASSIGNMENTS_PATH . DIRECTORY_SEPARATOR . basename((string) $asgn['attachment_path']);
    if (!is_file($filePath)) {
        $filePath = UPLOAD_MATERIALS_PATH . DIRECTORY_SEPARATOR . basename((string) $asgn['attachment_path']);
    }
    $downloadName = basename((string) $asgn['attachment_path']);
} elseif ($type === 'material') {
    $mat = Database::fetchOne(
        'SELECT batch_id, course_code, file_path FROM learning_materials WHERE id = ? AND is_published = 1 LIMIT 1',
        [$id],
        'admission'
    );
    if (!$mat || empty($mat['file_path'])) {
        Response::error('Material not found.', 404);
    }
    $matBatch = $mat['batch_id'] !== null ? (int) $mat['batch_id'] : null;
    $matCourse = trim((string) ($mat['course_code'] ?? ''));

    $allowed = false;
    if ($matBatch !== null && in_array($matBatch, $batchIds, true)) {
        $allowed = true;
    } elseif ($matBatch === null && $matCourse !== '' && in_array($matCourse, $courseCodes, true)) {
        $allowed = true;
    } elseif ($matBatch === null && $matCourse === '' && ($studentId !== null || $ctx['exmne_id'] !== null)) {
        $allowed = true;
    }

    if (!$allowed) {
        Response::error('You are not enrolled in this course or batch.', 403);
    }

    $filePath = UPLOAD_MATERIALS_PATH . DIRECTORY_SEPARATOR . basename((string) $mat['file_path']);
    $downloadName = basename((string) $mat['file_path']);
}

if ($filePath === null || !is_file($filePath)) {
    Response::error('File not found on server.', 404);
}

if ($mime === null) {
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($filePath) ?: 'application/octet-stream';
}

header('Content-Type: ' . $mime);
header('Content-Disposition: inline; filename="' . ($downloadName ?: 'download') . '"');
header('Content-Length: ' . filesize($filePath));
header('X-Content-Type-Options: nosniff');
readfile($filePath);
exit;
