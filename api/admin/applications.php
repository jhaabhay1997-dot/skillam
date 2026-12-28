<?php
/**
 * Admin & Counsellor Admission Applications API
 * Manages full applications, document verification, counselling appointments,
 * follow-up reminders, and one-click conversion from Admitted -> active student
 * (student_data + student_auth + examinee_tbl + batch_students).
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';
require_once CORE_PATH . '/Notifier.php';

Auth::requireApiAuth([ROLE_ADMIN, ROLE_EMPLOYEE]);

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $action = (string) ($_GET['action'] ?? 'list');

    if ($action === 'download_doc') {
        $docId = (int) ($_GET['doc_id'] ?? 0);
        $doc = Database::fetchOne(
            'SELECT file_path, doc_title, mime_type FROM application_documents WHERE id = ? LIMIT 1',
            [$docId],
            'admission'
        );
        if (!$doc) {
            http_response_code(404);
            exit('Document not found.');
        }
        $filename = basename((string) $doc['file_path']);
        $fullPath = rtrim(UPLOAD_APPLICATIONS_PATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filename;
        if ($filename === '' || !is_file($fullPath)) {
            http_response_code(404);
            exit('File missing on disk.');
        }
        $mime = (string) ($doc['mime_type'] ?: mime_content_type($fullPath) ?: 'application/octet-stream');
        header('Content-Type: ' . $mime);
        header('Content-Disposition: inline; filename="' . $filename . '"');
        header('Content-Length: ' . (string) filesize($fullPath));
        readfile($fullPath);
        exit;
    }

    if (isset($_GET['id'])) {
        $id = (int) $_GET['id'];
        $app = Database::fetchOne(
            "SELECT a.*, TRIM(CONCAT_WS(' ', u.first_name, NULLIF(u.last_name, ''))) AS counsellor_name,
                    sd.user_id AS converted_user_id,
                    b.batch_name AS allocated_batch_name
             FROM admission_applications a
             LEFT JOIN users u ON u.id = a.assigned_counsellor_id
             LEFT JOIN users sd ON sd.id = a.converted_student_id
             LEFT JOIN batches b ON b.id = a.allocated_batch_id
             WHERE a.id = ? LIMIT 1",
            [$id],
            'admission'
        );
        if (!$app) {
            Response::error('Application not found.', 404);
        }

        $docs = Database::fetchAll(
            "SELECT d.*, TRIM(CONCAT_WS(' ', u.first_name, NULLIF(u.last_name, ''))) AS verifier_name
             FROM application_documents d
             LEFT JOIN users u ON u.id = d.verified_by
             WHERE d.application_id = ?
             ORDER BY d.id ASC",
            [$id],
            'admission'
        );

        $notes = [];
        if (!empty($app['enquiry_id'])) {
            $notes = Database::fetchAll(
                "SELECT n.*, TRIM(CONCAT_WS(' ', u.first_name, NULLIF(u.last_name, ''))) AS author_name
                 FROM enquiry_notes n
                 LEFT JOIN users u ON u.id = n.created_by
                 WHERE n.enquiry_id = ?
                 ORDER BY n.id DESC",
                [(int) $app['enquiry_id']],
                'admission'
            );
        }

        Response::success([
            'application' => $app,
            'documents'   => $docs,
            'notes'       => $notes,
        ]);
    }

    $status     = trim((string) ($_GET['status'] ?? ''));
    $counsellor = trim((string) ($_GET['assigned_counsellor_id'] ?? ''));
    $q          = trim((string) ($_GET['q'] ?? ''));

    $where = [];
    $params = [];
    if ($status !== '') {
        $where[] = 'a.status = ?';
        $params[] = $status;
    }
    if ($counsellor !== '') {
        $where[] = 'a.assigned_counsellor_id = ?';
        $params[] = (int) $counsellor;
    }
    if ($q !== '') {
        $like = '%' . $q . '%';
        $where[] = '(a.application_no LIKE ? OR a.full_name LIKE ? OR a.phone LIKE ? OR a.email LIKE ? OR a.course_title LIKE ?)';
        array_push($params, $like, $like, $like, $like, $like);
    }
    $sqlWhere = $where !== [] ? ('WHERE ' . implode(' AND ', $where)) : '';

    $rows = Database::fetchAll(
        "SELECT a.*, TRIM(CONCAT_WS(' ', u.first_name, NULLIF(u.last_name, ''))) AS counsellor_name,
                sd.user_id AS converted_user_id,
                b.batch_name AS allocated_batch_name,
                (SELECT COUNT(*) FROM application_documents d WHERE d.application_id = a.id) AS doc_count,
                (SELECT COUNT(*) FROM application_documents d WHERE d.application_id = a.id AND d.verification_status = 'verified') AS verified_doc_count
         FROM admission_applications a
         LEFT JOIN users u ON u.id = a.assigned_counsellor_id
         LEFT JOIN users sd ON sd.id = a.converted_student_id
         LEFT JOIN batches b ON b.id = a.allocated_batch_id
         {$sqlWhere}
         ORDER BY a.id DESC",
        $params,
        'admission'
    );

    $countsRaw = Database::fetchAll('SELECT status, COUNT(*) AS cnt FROM admission_applications GROUP BY status', [], 'admission');
    $counts = [
        'submitted' => 0,
        'under_review' => 0,
        'counselling_scheduled' => 0,
        'documents_verified' => 0,
        'admitted' => 0,
        'rejected' => 0,
    ];
    foreach ($countsRaw as $r) {
        $st = (string) $r['status'];
        if (isset($counts[$st])) {
            $counts[$st] = (int) $r['cnt'];
        }
    }

    $counsellors = Database::fetchAll(
        "SELECT id, TRIM(CONCAT_WS(' ', first_name, NULLIF(last_name, ''))) AS username, COALESCE(role, 'admin') AS role
         FROM users
         WHERE COALESCE(role, 'admin') IN ('admin','employee')
         ORDER BY first_name ASC, last_name ASC",
        [],
        'admission'
    );

    $batches = Database::fetchAll(
        "SELECT id, batch_code, batch_name, course_code, schedule_text, status
         FROM batches
         WHERE status IN ('upcoming','active')
         ORDER BY id DESC",
        [],
        'admission'
    );

    // Follow-up & appointment reminders due today or overdue (not yet admitted/rejected)
    $reminders = Database::fetchAll(
        "SELECT 'application' AS item_type, a.id, a.application_no AS ref_code, a.full_name, a.phone,
                a.course_title AS course_name, a.status, a.follow_up_date, a.appointment_at,
                TRIM(CONCAT_WS(' ', u.first_name, NULLIF(u.last_name, ''))) AS counsellor_name
         FROM admission_applications a
         LEFT JOIN users u ON u.id = a.assigned_counsellor_id
         WHERE a.status NOT IN ('admitted','rejected')
           AND ((a.follow_up_date IS NOT NULL AND a.follow_up_date <= CURDATE())
             OR (a.appointment_at IS NOT NULL AND DATE(a.appointment_at) >= CURDATE() AND DATE(a.appointment_at) <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)))
         UNION ALL
         SELECT 'enquiry' AS item_type, e.id, CONCAT('ENQ-', e.id) AS ref_code, e.full_name, e.phone,
                e.course_interest AS course_name, e.status, e.follow_up_date, e.appointment_at,
                TRIM(CONCAT_WS(' ', u.first_name, NULLIF(u.last_name, ''))) AS counsellor_name
         FROM enquiries e
         LEFT JOIN users u ON u.id = e.assigned_to
         WHERE e.status NOT IN ('admitted','rejected','converted','closed')
           AND ((e.follow_up_date IS NOT NULL AND e.follow_up_date <= CURDATE())
             OR (e.appointment_at IS NOT NULL AND DATE(e.appointment_at) >= CURDATE() AND DATE(e.appointment_at) <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)))
         ORDER BY COALESCE(DATE(appointment_at), follow_up_date) ASC",
        [],
        'admission'
    );

    Response::success([
        'applications' => $rows,
        'counts'       => $counts,
        'counsellors'  => $counsellors,
        'batches'      => $batches,
        'reminders'    => $reminders,
    ]);
}

if ($method === 'POST') {
    $input = api_input();
    api_verify_csrf($input);

    $action = (string) ($input['action'] ?? '');

    if ($action === 'verify_document') {
        $docId  = (int) ($input['doc_id'] ?? 0);
        $status = (string) ($input['verification_status'] ?? '');
        $note   = trim((string) ($input['verification_note'] ?? '')) ?: null;

        if ($docId <= 0 || !in_array($status, ['pending', 'verified', 'rejected'], true)) {
            Response::error('Valid document ID and verification status are required.', 422);
        }

        $doc = Database::fetchOne('SELECT id, application_id, doc_title FROM application_documents WHERE id = ? LIMIT 1', [$docId], 'admission');
        if (!$doc) {
            Response::error('Document not found.', 404);
        }

        Database::execute(
            'UPDATE application_documents
             SET verification_status = ?, verification_note = ?, verified_by = ?, verified_at = NOW()
             WHERE id = ?',
            [$status, $note, Auth::id(), $docId],
            'admission'
        );

        Auth::logAudit('application.verify_doc', 'application_documents', (string) $docId, ['status' => $status]);
        Response::success([], 'Document verification updated.');
    }

    $id = (int) ($input['id'] ?? $input['application_id'] ?? 0);
    if ($id <= 0) {
        Response::error('Application ID is required.', 422);
    }

    $app = Database::fetchOne('SELECT * FROM admission_applications WHERE id = ? LIMIT 1', [$id], 'admission');
    if (!$app) {
        Response::error('Application not found.', 404);
    }

    if ($action === 'update_status') {
        $validStatuses = ['submitted', 'under_review', 'counselling_scheduled', 'documents_verified', 'admitted', 'rejected'];
        $status        = (string) ($input['status'] ?? $app['status']);
        $counsellorId  = array_key_exists('assigned_counsellor_id', $input) && $input['assigned_counsellor_id'] !== ''
            ? (int) $input['assigned_counsellor_id']
            : null;
        $followUp      = trim((string) ($input['follow_up_date'] ?? '')) ?: null;
        $apptAt        = trim((string) ($input['appointment_at'] ?? '')) ?: null;
        $remarks       = trim((string) ($input['counsellor_remarks'] ?? '')) ?: null;

        if (!in_array($status, $validStatuses, true)) {
            Response::error('Invalid application status.', 422);
        }

        $apptSql = $apptAt ? str_replace('T', ' ', $apptAt) : null;

        Database::execute(
            'UPDATE admission_applications
             SET status = ?, assigned_counsellor_id = ?, follow_up_date = ?, appointment_at = ?, counsellor_remarks = ?
             WHERE id = ?',
            [$status, $counsellorId, $followUp, $apptSql, $remarks, $id],
            'admission'
        );

        if (!empty($app['enquiry_id'])) {
            $eqStatus = match ($status) {
                'admitted' => 'admitted',
                'rejected' => 'rejected',
                default    => 'applied',
            };
            Database::execute(
                'UPDATE enquiries SET status = ?, assigned_to = COALESCE(?, assigned_to), follow_up_date = COALESCE(?, follow_up_date), appointment_at = COALESCE(?, appointment_at) WHERE id = ?',
                [$eqStatus, $counsellorId, $followUp, $apptSql, (int) $app['enquiry_id']],
                'admission'
            );
            Database::insert(
                'INSERT INTO enquiry_notes (enquiry_id, note_type, note_text, scheduled_at, created_by)
                 VALUES (?, ?, ?, ?, ?)',
                [
                    (int) $app['enquiry_id'],
                    $apptSql ? 'appointment' : 'status_change',
                    'Application ' . $app['application_no'] . ' updated to "' . $status . '"' . ($remarks ? ': ' . $remarks : ''),
                    $apptSql,
                    Auth::id(),
                ],
                'admission'
            );
        }

        Auth::logAudit('application.update_status', 'admission_applications', (string) $id, ['status' => $status]);

        if ($counsellorId !== null) {
            Notifier::notifyUser(
                'staff',
                $counsellorId,
                $apptSql ? 'appointment_scheduled' : 'application_status_updated',
                $apptSql ? 'Counselling Scheduled: ' . $app['application_no'] : 'Application Updated: ' . $app['application_no'],
                $app['full_name'] . ' (' . $app['course_title'] . ') is now "' . str_replace('_', ' ', $status) . '".',
                BASE_URL . '/portal/counsellor/index.php'
            );
        }

        Response::success([], 'Application updated.');
    }

    if ($action === 'convert_to_student') {
        if (!empty($app['converted_student_id'])) {
            Response::error('Application is already converted to Student #' . $app['converted_student_id'], 409);
        }
        if ((string) $app['status'] !== 'admitted') {
            Response::error('Application must be in "Admitted" status before converting to an active student account.', 422);
        }

        $batchId     = (int) ($input['batch_id'] ?? 0);
        $joiningDate = trim((string) ($input['joining_date'] ?? date('Y-m-d')));
        $batchTiming = trim((string) ($input['batch_timing'] ?? ($app['preferred_batch_timing'] ?: 'Flexible')));

        if ($batchId <= 0) {
            Response::error('Please select a batch to allocate the admitted student.', 422);
        }
        $batch = Database::fetchOne('SELECT id, batch_name FROM batches WHERE id = ? LIMIT 1', [$batchId], 'admission');
        if (!$batch) {
            Response::error('Selected batch not found.', 404);
        }

        $parts = preg_split('/\s+/', trim((string) $app['full_name']), 2);
        $fName = $parts[0] ?? 'Student';
        $lName = $parts[1] ?? '';

        $uCard = 'SET' . date('ym') . str_pad((string) random_int(10, 9999), 4, '0', STR_PAD_LEFT);
        while (Database::fetchOne("SELECT id FROM users WHERE user_id = ? AND role = 'student' LIMIT 1", [$uCard], 'admission')) {
            $uCard = 'SET' . date('ym') . str_pad((string) random_int(10, 9999), 4, '0', STR_PAD_LEFT);
        }

        $phoneDigits = preg_replace('/\D+/', '', (string) $app['phone']) ?: (string) $app['phone'];
        $phone = mb_substr($phoneDigits, 0, 10);
        $email = trim((string) ($app['email'] ?? ''));
        if ($email === '') {
            $email = strtolower($uCard) . '@student.skillam.local';
        }
        $defaultPassword = $phone !== '' ? $phone : $uCard;
        $passwordHash = password_hash($defaultPassword, PASSWORD_BCRYPT);

        $result = Database::transaction(function () use (
            $app,
            $uCard,
            $fName,
            $lName,
            $joiningDate,
            $email,
            $phone,
            $batchTiming,
            $batchId,
            $passwordHash,
            $id
        ) {
            // 1. Create users student record
            $studentId = (int) Database::insert(
                "INSERT INTO users
                 (role, user_id, first_name, last_name, father_name, joining_date, date_of_birth, gender, email, phone,
                  state, address, pincode, batch_timing, course, lmc_validation,
                  uploaded_at, created_by, updated_by, created_at)
                 VALUES ('student', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?, ?, NOW())",
                [
                    $uCard,
                    mb_substr($fName, 0, 100),
                    mb_substr($lName, 0, 100),
                    mb_substr((string) ($app['guardian_name'] ?? ''), 0, 150),
                    mb_substr($joiningDate, 0, 30),
                    mb_substr((string) ($app['date_of_birth'] ?? ''), 0, 30),
                    mb_substr((string) ($app['gender'] ?? ''), 0, 15),
                    mb_substr($email, 0, 150),
                    $phone,
                    mb_substr((string) ($app['state'] ?? ''), 0, 100),
                    (string) ($app['address'] ?? ''),
                    mb_substr((string) ($app['pincode'] ?? ''), 0, 20),
                    mb_substr($batchTiming, 0, 50),
                    mb_substr((string) $app['course_slug'], 0, 50),
                    'Approved',
                    Auth::id(),
                    Auth::id(),
                ],
                'admission'
            );

            // 2. Create or reuse examinee_tbl record in exam DB
            $existingEx = Database::fetchOne(
                'SELECT exmne_id FROM examinee_tbl WHERE exmne_email = ? LIMIT 1',
                [$email],
                'exam'
            );
            if ($existingEx) {
                $examineeId = (int) $existingEx['exmne_id'];
            } else {
                $examineeId = (int) Database::insert(
                    "INSERT INTO examinee_tbl
                        (exmne_fullname, exmne_course, exmne_gender, exmne_birthdate, exmne_year_level, exmne_email, exmne_password, exmne_status)
                     VALUES (?, ?, ?, ?, '1', ?, ?, 'active')",
                    [
                        trim($fName . ' ' . $lName) ?: $uCard,
                        mb_substr((string) $app['course_slug'], 0, 50),
                        (string) ($app['gender'] ?: 'other'),
                        (string) ($app['date_of_birth'] ?: '2000-01-01'),
                        $email,
                        $passwordHash,
                    ],
                    'exam'
                );
            }

            // 3. Create student_auth link
            Database::insert(
                'INSERT INTO student_auth (student_data_id, user_id, password_hash, examinee_id)
                 VALUES (?, ?, ?, ?)',
                [$studentId, $uCard, $passwordHash, $examineeId],
                'admission'
            );

            // 4. Allocate student to selected batch
            Database::execute(
                "INSERT IGNORE INTO batch_students (batch_id, student_id, enrolled_at, status)
                 VALUES (?, ?, CURDATE(), 'active')",
                [$batchId, $studentId],
                'admission'
            );

            // 5. Update application record
            Database::execute(
                'UPDATE admission_applications
                 SET converted_student_id = ?, converted_examinee_id = ?, allocated_batch_id = ?
                 WHERE id = ?',
                [$studentId, $examineeId, $batchId, $id],
                'admission'
            );

            // 6. Sync linked enquiry if present
            if (!empty($app['enquiry_id'])) {
                Database::execute(
                    'UPDATE enquiries SET status = ?, converted_student_id = ? WHERE id = ?',
                    ['admitted', $studentId, (int) $app['enquiry_id']],
                    'admission'
                );
                Database::insert(
                    'INSERT INTO enquiry_notes (enquiry_id, note_type, note_text, created_by)
                     VALUES (?, "status_change", ?, ?)',
                    [(int) $app['enquiry_id'], 'Converted from Application ' . $app['application_no'] . ' to Student (' . $uCard . ')', Auth::id()],
                    'admission'
                );
            }

            return ['student_id' => $studentId, 'examinee_id' => $examineeId];
        });

        Auth::logAudit('application.convert', 'admission_applications', (string) $id, [
            'student_id'  => $result['student_id'],
            'examinee_id' => $result['examinee_id'],
            'batch_id'    => $batchId,
            'user_id'      => $uCard,
        ]);

        Notifier::notifyUser(
            'student',
            $result['student_id'],
            'application_status_updated',
            'Welcome to Skillam! Account Activated',
            'Your admission (' . $app['application_no'] . ') is complete. Student ID: ' . $uCard . ' | Batch: ' . $batch['batch_name'],
            BASE_URL . '/portal/student/index.php',
            ROLE_STUDENT
        );

        Response::success([
            'student_id'       => $result['student_id'],
            'examinee_id'      => $result['examinee_id'],
            'user_id'           => $uCard,
            'batch_name'       => $batch['batch_name'],
            'default_password' => $defaultPassword,
        ], 'Applicant converted to active student account & allocated to batch.');
    }

    Response::error('Unsupported action.', 422);
}

Response::error('Method not allowed.', 405);
