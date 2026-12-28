<?php
/**
 * Teacher Learning Materials API
 * Upload PDFs, documents, slides, videos, and external links to assigned batches/courses.
 * Strictly scoped to teacher's assigned batches and courses.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';
require_once CORE_PATH . '/Upload.php';
require_once BASE_PATH . '/portal/teacher/_context.php';

Auth::requireApiAuth([ROLE_ADMIN, ROLE_EMPLOYEE]);
$ctx = teacher_resolve_context();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $action = (string) ($_GET['action'] ?? 'list');

    if ($action === 'download') {
        $id = (int) ($_GET['id'] ?? 0);
        $mat = teacher_assert_material($ctx, $id, false);
        $filename = basename((string) ($mat['file_path'] ?? ''));
        if ($filename === '') {
            http_response_code(404);
            exit('No file attached.');
        }
        $fullPath = rtrim(UPLOAD_MATERIALS_PATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filename;
        if (!is_file($fullPath)) {
            http_response_code(404);
            exit('File not found on server.');
        }
        $mime = mime_content_type($fullPath) ?: 'application/octet-stream';
        header('Content-Type: ' . $mime);
        header('Content-Disposition: inline; filename="' . $filename . '"');
        header('Content-Length: ' . (string) filesize($fullPath));
        readfile($fullPath);
        exit;
    }

    if ($ctx['batch_ids'] === [] && $ctx['course_codes'] === []) {
        Response::success(['materials' => []]);
    }

    $batchId = (int) ($_GET['batch_id'] ?? 0);
    if ($batchId > 0) {
        teacher_assert_batch($ctx, $batchId, true);
    }

    $scopeParts = [];
    $params = [];
    if ($batchId > 0) {
        $scopeParts[] = 'lm.batch_id = ?';
        $params[] = $batchId;
    } else {
        if ($ctx['batch_ids'] !== []) {
            $ph = implode(',', array_fill(0, count($ctx['batch_ids']), '?'));
            $scopeParts[] = "lm.batch_id IN ({$ph})";
            array_push($params, ...$ctx['batch_ids']);
        }
        if ($ctx['course_codes'] !== []) {
            $ph = implode(',', array_fill(0, count($ctx['course_codes']), '?'));
            $scopeParts[] = "(lm.batch_id IS NULL AND lm.course_code IN ({$ph}))";
            array_push($params, ...$ctx['course_codes']);
        }
    }

    $materials = Database::fetchAll(
        "SELECT lm.*, b.batch_code, b.batch_name, c.title AS course_title,
                (SELECT COUNT(*) FROM student_material_progress smp WHERE smp.material_id = lm.id) AS completed_count
         FROM learning_materials lm
         LEFT JOIN batches b ON b.id = lm.batch_id
         LEFT JOIN courses c ON c.course_code = COALESCE(lm.course_code, b.course_code)
         WHERE (" . implode(' OR ', $scopeParts) . ")
         ORDER BY lm.id DESC",
        $params,
        'admission'
    );

    Response::success(['materials' => $materials]);
}

if ($method === 'POST') {
    $input = api_input();
    api_verify_csrf($input);

    $action = (string) ($_POST['action'] ?? $input['action'] ?? 'save');

    if ($action === 'delete') {
        $id = (int) ($input['id'] ?? 0);
        $mat = teacher_assert_material($ctx, $id, true);
        if (!empty($mat['file_path'])) {
            $fullPath = rtrim(UPLOAD_MATERIALS_PATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . basename((string) $mat['file_path']);
            if (is_file($fullPath)) {
                @unlink($fullPath);
            }
        }
        Database::execute('DELETE FROM learning_materials WHERE id = ?', [$id], 'admission');
        Auth::logAudit('teacher.material.delete', 'learning_materials', (string) $id);
        Response::success([], 'Learning material deleted.');
    }

    if ($action === 'toggle_publish') {
        $id = (int) ($input['id'] ?? 0);
        $mat = teacher_assert_material($ctx, $id, true);
        $next = ((int) $mat['is_published'] === 1) ? 0 : 1;
        Database::execute('UPDATE learning_materials SET is_published = ? WHERE id = ?', [$next, $id], 'admission');
        Response::success(['is_published' => $next], $next ? 'Material published.' : 'Material unpublished.');
    }

    $batchId      = !empty($_POST['batch_id']) ? (int) $_POST['batch_id'] : (!empty($input['batch_id']) ? (int) $input['batch_id'] : null);
    $courseCode   = trim((string) ($_POST['course_code'] ?? $input['course_code'] ?? ''));
    $moduleName   = trim((string) ($_POST['module_name'] ?? $input['module_name'] ?? ''));
    $title        = trim((string) ($_POST['title'] ?? $input['title'] ?? ''));
    $description  = trim((string) ($_POST['description'] ?? $input['description'] ?? ''));
    $materialType = (string) ($_POST['material_type'] ?? $input['material_type'] ?? 'pdf');
    $externalUrl  = trim((string) ($_POST['external_url'] ?? $input['external_url'] ?? ''));
    $isPublished  = isset($_POST['is_published']) ? (!empty($_POST['is_published']) ? 1 : 0) : (!isset($input['is_published']) || !empty($input['is_published']) ? 1 : 0);

    if ($title === '') {
        Response::error('Material title is required.', 422);
    }
    if (!in_array($materialType, ['pdf', 'video', 'link', 'document', 'slides'], true)) {
        $materialType = 'pdf';
    }

    if ($batchId !== null) {
        teacher_assert_batch($ctx, $batchId, true);
        foreach ($ctx['batches'] as $b) {
            if ((int) $b['id'] === $batchId && $courseCode === '') {
                $courseCode = (string) $b['course_code'];
            }
        }
    } elseif ($courseCode !== '') {
        teacher_assert_course($ctx, $courseCode, true);
    } else {
        Response::error('Please select an assigned batch or course.', 422);
    }

    $filePath = null;
    if (isset($_FILES['file']) && ($_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $uploadRes = Upload::handle($_FILES['file'], UPLOAD_MATERIALS_PATH);
        if (!$uploadRes['ok']) {
            Response::error((string) ($uploadRes['error'] ?? 'File upload failed.'), 422);
        }
        $filePath = (string) $uploadRes['filename'];
    }

    if ($externalUrl !== '' && !filter_var($externalUrl, FILTER_VALIDATE_URL)) {
        Response::error('Please enter a valid URL (including https://).', 422);
    }

    if ($filePath === null && $externalUrl === '') {
        Response::error('Please upload a file or provide an external link/video URL.', 422);
    }

    $newId = Database::insert(
        'INSERT INTO learning_materials (batch_id, course_code, module_name, title, description, material_type, file_path, external_url, uploaded_by, is_published)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [
            $batchId,
            $courseCode !== '' ? $courseCode : null,
            $moduleName !== '' ? $moduleName : null,
            $title,
            $description !== '' ? $description : null,
            $materialType,
            $filePath,
            $externalUrl !== '' ? $externalUrl : null,
            $ctx['user_id'],
            $isPublished,
        ],
        'admission'
    );

    Auth::logAudit('teacher.material.create', 'learning_materials', $newId, ['batch_id' => $batchId, 'type' => $materialType]);
    Response::success(['id' => (int) $newId], 'Learning material added.', 201);
}

Response::error('Method not allowed.', 405);
