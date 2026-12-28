<?php
/**
 * Admin Student Documents API
 * Upload, list, download, and delete documents for a student.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';
require_once CORE_PATH . '/Upload.php';

Auth::requireApiAuth([ROLE_ADMIN]);

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    if (isset($_GET['download'])) {
        $docId = (int) $_GET['download'];
        $doc = Database::fetchOne('SELECT * FROM student_documents WHERE id = ? LIMIT 1', [$docId]);
        if (!$doc) {
            Response::error('Document not found.', 404);
        }
        $fullPath = UPLOAD_PATH . DIRECTORY_SEPARATOR . 'student_docs' . DIRECTORY_SEPARATOR . basename((string) $doc['file_path']);
        if (!is_file($fullPath)) {
            Response::error('File missing on disk.', 404);
        }
        header('Content-Type: ' . ($doc['mime_type'] ?: 'application/octet-stream'));
        header('Content-Disposition: inline; filename="' . basename((string) $doc['file_path']) . '"');
        header('Content-Length: ' . filesize($fullPath));
        readfile($fullPath);
        exit;
    }

    $studentId = (int) ($_GET['student_id'] ?? 0);
    if ($studentId <= 0) {
        Response::error('student_id is required.', 422);
    }
    $docs = Database::fetchAll(
        'SELECT id, student_id, doc_title, doc_type, file_path, mime_type, file_size, created_at
         FROM student_documents WHERE student_id = ? ORDER BY id DESC',
        [$studentId]
    );
    Response::success(['documents' => $docs]);
}

if ($method === 'POST') {
    $input = api_input();
    api_verify_csrf($input);

    $action = (string) ($input['action'] ?? 'upload');

    if ($action === 'delete') {
        $id = (int) ($input['id'] ?? 0);
        $doc = Database::fetchOne('SELECT * FROM student_documents WHERE id = ? LIMIT 1', [$id]);
        if (!$doc) {
            Response::error('Document not found.', 404);
        }
        $fullPath = UPLOAD_PATH . DIRECTORY_SEPARATOR . 'student_docs' . DIRECTORY_SEPARATOR . basename((string) $doc['file_path']);
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
        Database::execute('DELETE FROM student_documents WHERE id = ?', [$id]);
        Auth::logAudit('student_doc.delete', 'student_documents', (string) $id);
        Response::success([], 'Document deleted.');
    }

    $studentId = (int) ($_POST['student_id'] ?? 0);
    $docTitle  = trim((string) ($_POST['doc_title'] ?? ''));
    $docType   = trim((string) ($_POST['doc_type'] ?? 'other'));

    if ($studentId <= 0 || $docTitle === '' || !isset($_FILES['file'])) {
        Response::error('student_id, doc_title, and file are required.', 422);
    }

    $res = Upload::handle($_FILES['file'], UPLOAD_PATH . DIRECTORY_SEPARATOR . 'student_docs');
    if (!$res['ok']) {
        Response::error((string) ($res['error'] ?? 'Upload failed.'), 422);
    }

    $newId = Database::insert(
        'INSERT INTO student_documents (student_id, doc_title, doc_type, file_path, mime_type, file_size, uploaded_by)
         VALUES (?, ?, ?, ?, ?, ?, ?)',
        [
            $studentId,
            mb_substr($docTitle, 0, 150),
            mb_substr($docType, 0, 64),
            $res['filename'],
            $res['mime'] ?? null,
            $res['size'] ?? 0,
            Auth::id(),
        ]
    );

    Auth::logAudit('student_doc.upload', 'student_documents', $newId, ['student_id' => $studentId]);
    Response::success(['id' => (int) $newId, 'filename' => $res['filename']], 'Document uploaded.', 201);
}

Response::error('Method not allowed.', 405);
