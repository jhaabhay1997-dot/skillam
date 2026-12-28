<?php
/**
 * Admin Student Management API
 * Uses unified `users` table (role = 'student') with proper column names
 * including `lmc_start_date` and `lmc_end_date`.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';
require_once CORE_PATH . '/Upload.php';

Auth::requireApiAuth([ROLE_ADMIN]);

$method = $_SERVER['REQUEST_METHOD'];

/**
 * Build WHERE clause & params from query filters.
 *
 * @return array{0: string, 1: array<int, mixed>}
 */
function build_student_filters(array $src): array
{
    $where = ["role = 'student'"];
    $params = [];

    $q = trim((string) ($src['q'] ?? ''));
    if ($q !== '') {
        $like = '%' . $q . '%';
        $where[] = '(user_id LIKE ? OR first_name LIKE ? OR last_name LIKE ? OR phone LIKE ? OR email LIKE ? OR father_name LIKE ?)';
        array_push($params, $like, $like, $like, $like, $like, $like);
    }

    $course = trim((string) ($src['course'] ?? ''));
    if ($course !== '') {
        $where[] = 'TRIM(course) = ?';
        $params[] = $course;
    }

    $timing = trim((string) ($src['timing'] ?? ''));
    if ($timing !== '') {
        $where[] = 'TRIM(batch_timing) = ?';
        $params[] = $timing;
    }

    $validation = trim((string) ($src['validation'] ?? ''));
    if ($validation !== '') {
        $where[] = 'TRIM(lmc_validation) = ?';
        $params[] = $validation;
    }

    $sqlWhere = 'WHERE ' . implode(' AND ', $where);
    return [$sqlWhere, $params];
}

if ($method === 'GET') {
    $action = (string) ($_GET['action'] ?? 'list');

    if ($action === 'export') {
        $format = strtolower((string) ($_GET['format'] ?? 'csv'));
        [$sqlWhere, $params] = build_student_filters($_GET);

        $rows = Database::fetchAll(
            "SELECT id, user_id, first_name, last_name, father_name, phone, email, gender, date_of_birth,
                    course, joining_date, batch_timing, lmc_validation, lmc_start_date, lmc_end_date,
                    state, address, pincode, uploaded_at
             FROM users
             {$sqlWhere}
             ORDER BY id DESC",
            $params
        );

        Auth::logAudit('students.export', 'users', null, ['format' => $format, 'count' => count($rows)]);

        $headers = [
            'ID', 'U-Card', 'First Name', 'Last Name', 'Father Name', 'Phone', 'Email', 'Gender',
            'DOB', 'Course', 'Joining Date', 'Batch Timing', 'LMC Validation', 'LMC Start Date', 'LMC End Date',
            'State', 'Address', 'Pincode', 'Uploaded At'
        ];

        if ($format === 'excel' || $format === 'xls') {
            header('Content-Type: application/vnd.ms-excel; charset=utf-8');
            header('Content-Disposition: attachment; filename="skillam_students_' . date('Ymd_His') . '.xls"');
            echo "\xEF\xBB\xBF";
            echo '<table border="1"><thead><tr>';
            foreach ($headers as $h) {
                echo '<th>' . htmlspecialchars($h, ENT_QUOTES, 'UTF-8') . '</th>';
            }
            echo '</tr></thead><tbody>';
            foreach ($rows as $r) {
                echo '<tr>';
                foreach ($r as $val) {
                    echo '<td>' . htmlspecialchars((string) ($val ?? ''), ENT_QUOTES, 'UTF-8') . '</td>';
                }
                echo '</tr>';
            }
            echo '</tbody></table>';
            exit;
        }

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="skillam_students_' . date('Ymd_His') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $headers);
        foreach ($rows as $r) {
            fputcsv($out, array_values($r));
        }
        fclose($out);
        exit;
    }

    if (isset($_GET['id'])) {
        $id = (int) $_GET['id'];
        $student = Database::fetchOne(
            "SELECT id, user_id, first_name, last_name, father_name, joining_date, date_of_birth, gender,
                    email, phone, state, address, pincode,
                    batch_timing, course, lmc_validation, lmc_start_date, lmc_end_date,
                    avatar_image, uploaded_at,
                    first_name AS u_f_name, last_name AS u_l_name, father_name AS u_father,
                    joining_date AS u_aadhar, date_of_birth AS u_birthday, gender AS u_gender,
                    email AS u_email, phone AS u_phone, state AS u_state,
                    address AS u_village, pincode AS u_pincode,
                    batch_timing AS u_mother, course AS u_course, lmc_validation AS u_family,
                    avatar_image AS image, uploaded_at AS uploaded
             FROM users WHERE id = ? AND role = 'student' LIMIT 1",
            [$id]
        );
        if (!$student) {
            Response::error('Student not found.', 404);
        }

        $batches = Database::fetchAll(
            'SELECT bs.id AS enrollment_id, bs.batch_id, bs.enrolled_at, bs.status,
                    b.batch_code, b.batch_name, b.course_code, b.schedule_text
             FROM batch_students bs
             INNER JOIN batches b ON b.id = bs.batch_id
             WHERE bs.student_id = ?
             ORDER BY bs.id DESC',
            [$id]
        );

        $docs = Database::fetchAll(
            'SELECT id, doc_title, doc_type, file_path, mime_type, file_size, created_at
             FROM student_documents
             WHERE student_id = ?
             ORDER BY id DESC',
            [$id]
        );

        Response::success([
            'student'   => $student,
            'batches'   => $batches,
            'documents' => $docs,
        ]);
    }

    $page = max(1, (int) ($_GET['page'] ?? 1));
    $limit = min(100, max(5, (int) ($_GET['limit'] ?? 20)));
    $offset = ($page - 1) * $limit;

    [$sqlWhere, $params] = build_student_filters($_GET);

    $total = (int) (Database::fetchOne("SELECT COUNT(*) AS c FROM users {$sqlWhere}", $params)['c'] ?? 0);
    $rows = Database::fetchAll(
        "SELECT id, user_id, first_name, last_name, father_name, phone, email, gender, date_of_birth,
                course, joining_date, batch_timing, lmc_validation, lmc_start_date, lmc_end_date,
                avatar_image, uploaded_at,
                first_name AS u_f_name, last_name AS u_l_name, course AS u_course,
                phone AS u_phone, email AS u_email
         FROM users
         {$sqlWhere}
         ORDER BY id DESC
         LIMIT ? OFFSET ?",
        array_merge($params, [$limit, $offset])
    );

    $filterCourses = array_column(Database::fetchAll("SELECT DISTINCT TRIM(course) AS v FROM users WHERE role = 'student' AND TRIM(COALESCE(course,'')) != '' ORDER BY v ASC"), 'v');
    $filterTimings = array_column(Database::fetchAll("SELECT DISTINCT TRIM(batch_timing) AS v FROM users WHERE role = 'student' AND TRIM(COALESCE(batch_timing,'')) != '' ORDER BY v ASC"), 'v');
    $filterValidations = array_column(Database::fetchAll("SELECT DISTINCT TRIM(lmc_validation) AS v FROM users WHERE role = 'student' AND TRIM(COALESCE(lmc_validation,'')) != '' ORDER BY v ASC"), 'v');

    Response::success([
        'students' => $rows,
        'pagination' => [
            'page'  => $page,
            'limit' => $limit,
            'total' => $total,
            'pages' => (int) ceil($total / $limit),
        ],
        'filters' => [
            'courses'     => $filterCourses,
            'timings'     => $filterTimings,
            'validations' => $filterValidations,
        ],
    ]);
}

if ($method === 'POST') {
    $input = api_input();
    api_verify_csrf($input);

    $action = (string) ($input['action'] ?? 'create');

    if ($action === 'assign_batch') {
        $studentId = (int) ($input['student_id'] ?? 0);
        $batchId   = (int) ($input['batch_id'] ?? 0);
        $status    = (string) ($input['status'] ?? 'active');
        if ($studentId <= 0 || $batchId <= 0) {
            Response::error('Invalid student or batch.', 422);
        }
        Database::execute(
            'INSERT INTO batch_students (batch_id, student_id, enrolled_at, status)
             VALUES (?, ?, CURDATE(), ?)
             ON DUPLICATE KEY UPDATE status = VALUES(status)',
            [$batchId, $studentId, $status]
        );
        Auth::logAudit('student.assign_batch', 'student_data', (string) $studentId, ['batch_id' => $batchId]);
        Response::success([], 'Batch assigned to student.');
    }

    if ($action === 'remove_batch') {
        $enrollmentId = (int) ($input['enrollment_id'] ?? 0);
        if ($enrollmentId <= 0) {
            Response::error('Invalid enrollment ID.', 422);
        }
        Database::execute('DELETE FROM batch_students WHERE id = ?', [$enrollmentId]);
        Response::success([], 'Batch assignment removed.');
    }

    if ($action === 'reset_password') {
        $id = (int) ($input['id'] ?? 0);
        $password = (string) ($input['password'] ?? '');
        if ($id <= 0) {
            Response::error('Invalid student ID.', 422);
        }
        if (mb_strlen($password) < 6) {
            Response::error('Password must be at least 6 characters.', 422);
        }

        $student = Database::fetchOne("SELECT id, user_id FROM users WHERE id = ? AND role = 'student' LIMIT 1", [$id]);
        if (!$student) {
            Response::error('Student not found.', 404);
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        Database::execute('UPDATE users SET password = ?, updated_by = ? WHERE id = ?', [$hash, Auth::id(), $id]);
        $authRow = Database::fetchOne('SELECT id, examinee_id FROM student_auth WHERE student_data_id = ? LIMIT 1', [$id]);
        if ($authRow) {
            Database::execute('UPDATE student_auth SET password_hash = ? WHERE id = ?', [$hash, (int) $authRow['id']]);
            if (!empty($authRow['examinee_id'])) {
                try {
                    Database::execute('UPDATE examinee_tbl SET exmne_password = ? WHERE exmne_id = ?', [$hash, (int) $authRow['examinee_id']], 'exam');
                } catch (Throwable $e) {
                    // Exam DB sync is best-effort if examinee record is unavailable.
                }
            }
        } else {
            Database::insert(
                'INSERT INTO student_auth (student_data_id, user_id, password_hash) VALUES (?, ?, ?)',
                [$id, (string) $student['user_id'], $hash]
            );
        }

        Auth::logAudit('student.password_reset', 'student_data', (string) $id);
        Response::success([], 'Student password updated.');
    }

    if ($action === 'delete') {
        $id = (int) ($input['id'] ?? 0);
        if ($id <= 0) {
            Response::error('Invalid student ID.', 422);
        }
        $affected = Database::execute("DELETE FROM users WHERE id = ? AND role = 'student'", [$id]);
        if ($affected === 0) {
            Response::error('Student not found.', 404);
        }
        Auth::logAudit('student.delete', 'users', (string) $id);
        Response::success([], 'Student deleted.');
    }

    // Create or Update users (role = 'student')
    $id           = (int) ($input['id'] ?? 0);
    $uCard        = trim((string) ($input['user_id'] ?? ''));
    $fName        = trim((string) ($input['first_name'] ?? $input['u_f_name'] ?? ''));
    $lName        = trim((string) ($input['last_name'] ?? $input['u_l_name'] ?? ''));
    $father       = trim((string) ($input['father_name'] ?? $input['u_father'] ?? ''));
    $dob          = trim((string) ($input['date_of_birth'] ?? $input['u_birthday'] ?? ''));
    $gender       = trim((string) ($input['gender'] ?? $input['u_gender'] ?? ''));
    $email        = trim((string) ($input['email'] ?? $input['u_email'] ?? ''));
    $phone        = trim((string) ($input['phone'] ?? $input['u_phone'] ?? ''));
    $course       = trim((string) ($input['course'] ?? $input['u_course'] ?? ''));
    $joiningDate  = trim((string) ($input['joining_date'] ?? $input['u_aadhar'] ?? ''));
    $batchTiming  = trim((string) ($input['batch_timing'] ?? $input['u_mother'] ?? ''));
    $lmcValid     = trim((string) ($input['lmc_validation'] ?? $input['u_family'] ?? 'Approved'));
    $lmcStartRaw  = trim((string) ($input['lmc_start_date'] ?? ''));
    $lmcEndRaw    = trim((string) ($input['lmc_end_date'] ?? ''));
    $lmcStartDate = $lmcStartRaw !== '' ? $lmcStartRaw : null;
    $lmcEndDate   = $lmcEndRaw !== '' ? $lmcEndRaw : null;
    $state        = trim((string) ($input['state'] ?? $input['u_state'] ?? ''));
    $village      = trim((string) ($input['address'] ?? $input['u_village'] ?? ''));
    $pincode      = trim((string) ($input['pincode'] ?? $input['u_pincode'] ?? ''));

    if ($fName === '' || $phone === '') {
        Response::error('First name and phone number are required.', 422);
    }

    if ($action === 'create' || $id === 0) {
        $effectiveJoiningDate = $joiningDate !== '' ? $joiningDate : date('Y-m-d');
        if ($uCard === '') {
            $uCard = generate_student_user_id($effectiveJoiningDate)['user_id'];
        }
        $uCard = mb_substr($uCard, 0, 20);

        $newId = Database::insert(
            "INSERT INTO users
             (role, user_id, first_name, last_name, father_name, joining_date, date_of_birth, gender, email, phone,
              state, address, pincode, batch_timing, course, lmc_validation,
              lmc_start_date, lmc_end_date, uploaded_at, created_by, updated_by, created_at)
             VALUES ('student', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?, ?, NOW())",
            [
                $uCard,
                $fName,
                $lName,
                $father,
                mb_substr($joiningDate !== '' ? $joiningDate : date('Y-m-d'), 0, 30),
                $dob,
                mb_substr($gender, 0, 15),
                $email,
                mb_substr(preg_replace('/\D+/', '', $phone) ?: $phone, 0, 20),
                mb_substr($state, 0, 100),
                $village,
                $pincode,
                mb_substr($batchTiming, 0, 50),
                mb_substr($course, 0, 50),
                $lmcValid !== '' ? $lmcValid : 'Approved',
                $lmcStartDate,
                $lmcEndDate,
                Auth::id(),
                Auth::id(),
            ]
        );

        Auth::logAudit('student.create', 'users', $newId, ['user_id' => $uCard]);
        Response::success(['id' => (int) $newId, 'user_id' => $uCard], 'Student created successfully.', 201);
    }

    $avatarImage = null;
    if (isset($_FILES['photo']) && (int) ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $uploadRes = Upload::handle(
            $_FILES['photo'],
            UPLOAD_AVATARS_PATH,
            ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'],
            10 * 1024 * 1024
        );
        if (!$uploadRes['ok']) {
            Response::error((string) ($uploadRes['error'] ?? 'Photo upload failed.'), 422);
        }
        $avatarImage = $uploadRes['filename'];
    }

    // Update
    $avatarSql = $avatarImage !== null ? ', avatar_image = ?' : '';
    $updateParams = [
        $fName,
        $lName,
        $father,
        mb_substr($joiningDate, 0, 30),
        $dob,
        mb_substr($gender, 0, 15),
        $email,
        mb_substr(preg_replace('/\D+/', '', $phone) ?: $phone, 0, 20),
        mb_substr($state, 0, 100),
        $village,
        $pincode,
        mb_substr($batchTiming, 0, 50),
        mb_substr($course, 0, 50),
        $lmcValid,
        $lmcStartDate,
        $lmcEndDate,
        Auth::id(),
    ];
    if ($avatarImage !== null) {
        $updateParams[] = $avatarImage;
    }
    $updateParams[] = $id;

    Database::execute(
        "UPDATE users SET
            first_name = ?,
            last_name = ?,
            father_name = ?,
            joining_date = ?,
            date_of_birth = ?,
            gender = ?,
            email = ?,
            phone = ?,
            state = ?,
            address = ?,
            pincode = ?,
            batch_timing = ?,
            course = ?,
            lmc_validation = ?,
            lmc_start_date = ?,
            lmc_end_date = ?,
            updated_by = ?{$avatarSql}
         WHERE id = ? AND role = 'student'",
        $updateParams
    );

    Auth::logAudit('student.update', 'users', (string) $id);
    Response::success(['id' => $id], 'Student updated successfully.');
}

Response::error('Method not allowed.', 405);
