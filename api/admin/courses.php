<?php
/**
 * Admin Courses Management API
 * CRUD for courses, categories, curriculum, duration, fees, and eligibility.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';
require_once CORE_PATH . '/Upload.php';

Auth::requireApiAuth([ROLE_ADMIN]);

const COURSE_IMAGE_MIMES = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
];

function delete_course_image(?string $relativePath): void
{
    $rel = trim((string) $relativePath);
    if ($rel === '') {
        return;
    }
    if (str_starts_with($rel, 'storage/uploads/courses/')) {
        $rel = substr($rel, strlen('storage/'));
    }
    if (!str_starts_with($rel, 'uploads/courses/')) {
        return;
    }
    $fullPath = ROOT_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
    if (is_file($fullPath)) {
        @unlink($fullPath);
    }
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $q = trim((string) ($_GET['q'] ?? ''));
    $category = trim((string) ($_GET['category'] ?? ''));

    $where = [];
    $params = [];
    if ($q !== '') {
        $like = '%' . $q . '%';
        $where[] = '(c.course_code LIKE ? OR c.title LIKE ? OR c.description LIKE ?)';
        array_push($params, $like, $like, $like);
    }
    if ($category !== '') {
        $where[] = 'c.category = ?';
        $params[] = $category;
    }
    $sqlWhere = $where !== [] ? ('WHERE ' . implode(' AND ', $where)) : '';

    $courses = Database::fetchAll(
        "SELECT c.*,
                (SELECT COUNT(*) FROM batches b WHERE b.course_code = c.course_code) AS batch_count
         FROM courses c
         {$sqlWhere}
         ORDER BY c.id ASC",
        $params
    );

    $categories = array_column(
        Database::fetchAll("SELECT DISTINCT category FROM courses WHERE category != '' ORDER BY category ASC"),
        'category'
    );

    Response::success(['courses' => $courses, 'categories' => $categories]);
}

if ($method === 'POST') {
    $input = !empty($_POST) ? $_POST : api_input();
    api_verify_csrf($input);

    $action = (string) ($input['action'] ?? 'save');

    if ($action === 'delete') {
        $id = (int) ($input['id'] ?? 0);
        if ($id <= 0) {
            Response::error('Invalid course ID.', 422);
        }
        $existing = Database::fetchOne('SELECT image_path FROM courses WHERE id = ?', [$id]);
        Database::execute('DELETE FROM courses WHERE id = ?', [$id]);
        if ($existing) {
            delete_course_image($existing['image_path'] ?? null);
        }
        Auth::logAudit('course.delete', 'courses', (string) $id);
        Response::success([], 'Course deleted.');
    }

    $id          = (int) ($input['id'] ?? 0);
    $courseCode  = strtolower(trim((string) ($input['course_code'] ?? '')));
    $courseCode  = preg_replace('/[^a-z0-9_-]/', '-', $courseCode) ?: '';
    $title       = trim((string) ($input['title'] ?? ''));
    $category    = trim((string) ($input['category'] ?? 'General'));
    $duration    = trim((string) ($input['duration'] ?? ''));
    $fees        = (float) ($input['fees'] ?? 0);
    $eligibility = trim((string) ($input['eligibility'] ?? ''));
    $curriculum  = trim((string) ($input['curriculum'] ?? ''));
    $description = trim((string) ($input['description'] ?? ''));
    $isActive    = isset($input['is_active']) ? (int) (bool) $input['is_active'] : 1;

    if ($courseCode === '' || $title === '') {
        Response::error('Course code and title are required.', 422);
    }

    $existingCourse = $id > 0 ? Database::fetchOne('SELECT id, image_path FROM courses WHERE id = ?', [$id]) : null;
    if ($id > 0 && !$existingCourse) {
        Response::error('Course not found.', 404);
    }

    $existingImagePath = (string) ($existingCourse['image_path'] ?? '');
    $newImagePath = $existingImagePath;
    $hasUpload = isset($_FILES['image']) && (int) ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

    if ($hasUpload) {
        $uploadRes = Upload::handle($_FILES['image'], UPLOAD_PATH . '/courses', COURSE_IMAGE_MIMES, 5 * 1024 * 1024);
        if (!$uploadRes['ok']) {
            Response::error((string) ($uploadRes['error'] ?? 'Image upload failed.'), 422);
        }
        $newImagePath = 'uploads/courses/' . $uploadRes['filename'];
    } elseif ($newImagePath === '') {
        Response::error('Course image is required.', 422);
    }

    if ($id > 0) {
        Database::execute(
            'UPDATE courses
             SET course_code = ?, title = ?, category = ?, duration = ?, fees = ?, eligibility = ?, curriculum = ?, description = ?, image_path = ?, is_active = ?
             WHERE id = ?',
            [$courseCode, $title, $category, $duration, $fees, $eligibility, $curriculum, $description, $newImagePath, $isActive, $id]
        );
        if ($hasUpload && $existingImagePath !== '' && $existingImagePath !== $newImagePath) {
            delete_course_image($existingImagePath);
        }
        Auth::logAudit('course.update', 'courses', (string) $id, ['course_code' => $courseCode]);
        Response::success(['id' => $id, 'image_path' => $newImagePath], 'Course updated.');
    }

    $newId = Database::insert(
        'INSERT INTO courses (course_code, title, category, duration, fees, eligibility, curriculum, description, image_path, is_active)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$courseCode, $title, $category, $duration, $fees, $eligibility, $curriculum, $description, $newImagePath, $isActive]
    );
    Auth::logAudit('course.create', 'courses', $newId, ['course_code' => $courseCode]);
    Response::success(['id' => (int) $newId, 'image_path' => $newImagePath], 'Course created.', 201);
}

Response::error('Method not allowed.', 405);
