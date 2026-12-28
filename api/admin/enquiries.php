<?php
/**
 * Admin Admission & Enquiry Management API
 * Pipeline: new -> contacted -> interested -> applied -> admitted / rejected
 * Supports counsellor assignment, notes, appointments, and convert-to-student.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';
require_once CORE_PATH . '/Notifier.php';

Auth::requireApiAuth([ROLE_ADMIN, ROLE_EMPLOYEE]);

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    if (isset($_GET['id'])) {
        $id = (int) $_GET['id'];
        $enquiry = Database::fetchOne(
            "SELECT e.*, TRIM(CONCAT_WS(' ', u.first_name, NULLIF(u.last_name, ''))) AS assigned_username
             FROM enquiries e
             LEFT JOIN users u ON u.id = e.assigned_to
             WHERE e.id = ? LIMIT 1",
            [$id]
        );
        if (!$enquiry) {
            Response::error('Enquiry not found.', 404);
        }
        $notes = Database::fetchAll(
            "SELECT n.*, TRIM(CONCAT_WS(' ', u.first_name, NULLIF(u.last_name, ''))) AS author_name
             FROM enquiry_notes n
             LEFT JOIN users u ON u.id = n.created_by
             WHERE n.enquiry_id = ?
             ORDER BY n.id DESC",
            [$id]
        );
        Response::success(['enquiry' => $enquiry, 'notes' => $notes]);
    }

    $status     = trim((string) ($_GET['status'] ?? ''));
    $assignedTo = trim((string) ($_GET['assigned_to'] ?? ''));
    $q          = trim((string) ($_GET['q'] ?? ''));

    $where = [];
    $params = [];
    if ($status !== '') {
        $where[] = 'e.status = ?';
        $params[] = $status;
    }
    if ($assignedTo !== '') {
        $where[] = 'e.assigned_to = ?';
        $params[] = (int) $assignedTo;
    }
    if ($q !== '') {
        $like = '%' . $q . '%';
        $where[] = '(e.full_name LIKE ? OR e.phone LIKE ? OR e.email LIKE ? OR e.course_interest LIKE ?)';
        array_push($params, $like, $like, $like, $like);
    }
    $sqlWhere = $where !== [] ? ('WHERE ' . implode(' AND ', $where)) : '';

    $rows = Database::fetchAll(
        "SELECT e.*, TRIM(CONCAT_WS(' ', u.first_name, NULLIF(u.last_name, ''))) AS assigned_username
         FROM enquiries e
         LEFT JOIN users u ON u.id = e.assigned_to
         {$sqlWhere}
         ORDER BY e.id DESC",
        $params
    );

    $counsellors = Database::fetchAll(
        "SELECT id, TRIM(CONCAT_WS(' ', first_name, NULLIF(last_name, ''))) AS username, COALESCE(role, 'admin') AS role
         FROM users
         WHERE COALESCE(role, 'admin') IN ('admin','employee')
         ORDER BY first_name ASC, last_name ASC"
    );

    $countsRaw = Database::fetchAll('SELECT status, COUNT(*) AS cnt FROM enquiries GROUP BY status');
    $counts = ['new' => 0, 'contacted' => 0, 'interested' => 0, 'applied' => 0, 'admitted' => 0, 'rejected' => 0];
    foreach ($countsRaw as $r) {
        $st = (string) $r['status'];
        if (isset($counts[$st])) {
            $counts[$st] += (int) $r['cnt'];
        }
    }

    Response::success([
        'enquiries'   => $rows,
        'counsellors' => $counsellors,
        'counts'      => $counts,
    ]);
}

if ($method === 'POST') {
    $input = api_input();
    api_verify_csrf($input);

    $action = (string) ($input['action'] ?? 'create');
    $validStatuses = ['new', 'contacted', 'interested', 'applied', 'admitted', 'rejected', 'follow_up', 'converted', 'closed'];

    if ($action === 'create') {
        $fullName = trim((string) ($input['full_name'] ?? ''));
        $phone    = trim((string) ($input['phone'] ?? ''));
        $email    = trim((string) ($input['email'] ?? ''));
        $course   = trim((string) ($input['course_interest'] ?? ''));
        $source   = trim((string) ($input['source'] ?? 'walk-in'));
        $notes    = trim((string) ($input['notes'] ?? ''));
        $assigned = !empty($input['assigned_to']) ? (int) $input['assigned_to'] : null;

        if ($fullName === '' || $phone === '' || $course === '') {
            Response::error('Full name, phone, and course interest are required.', 422);
        }

        $newId = Database::insert(
            'INSERT INTO enquiries (full_name, phone, email, course_interest, source, status, assigned_to, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$fullName, $phone, $email !== '' ? $email : null, $course, $source, 'new', $assigned, $notes !== '' ? $notes : null]
        );
        Auth::logAudit('enquiry.create', 'enquiries', $newId);
        if ($assigned !== null) {
            Notifier::notifyUser(
                'staff',
                $assigned,
                'new_enquiry',
                'Enquiry Assigned: ' . $fullName,
                'Course: ' . $course . ' | Phone: ' . $phone,
                BASE_URL . '/portal/counsellor/index.php'
            );
        } else {
            Notifier::notifyStaffRoles(
                [ROLE_ADMIN, ROLE_EMPLOYEE],
                'new_enquiry',
                'New Enquiry: ' . $fullName,
                'Course: ' . $course . ' | Source: ' . $source,
                BASE_URL . '/portal/counsellor/index.php'
            );
        }
        Response::success(['id' => (int) $newId], 'Enquiry created.', 201);
    }

    $id = (int) ($input['id'] ?? $input['enquiry_id'] ?? 0);
    if ($id <= 0) {
        Response::error('Enquiry ID is required.', 422);
    }

    if ($action === 'update_pipeline') {
        $status      = (string) ($input['status'] ?? '');
        $assignedTo  = array_key_exists('assigned_to', $input) && $input['assigned_to'] !== '' ? (int) $input['assigned_to'] : null;
        $followUp    = trim((string) ($input['follow_up_date'] ?? '')) ?: null;
        $apptAt      = trim((string) ($input['appointment_at'] ?? '')) ?: null;

        if (!in_array($status, $validStatuses, true)) {
            Response::error('Invalid pipeline status.', 422);
        }

        Database::execute(
            'UPDATE enquiries SET status = ?, assigned_to = ?, follow_up_date = ?, appointment_at = ? WHERE id = ?',
            [$status, $assignedTo, $followUp, $apptAt ? str_replace('T', ' ', $apptAt) : null, $id]
        );

        Database::insert(
            'INSERT INTO enquiry_notes (enquiry_id, note_type, note_text, scheduled_at, created_by)
             VALUES (?, ?, ?, ?, ?)',
            [
                $id,
                $apptAt ? 'appointment' : 'status_change',
                'Pipeline updated to "' . $status . '"' . ($apptAt ? ' (Appointment: ' . $apptAt . ')' : ''),
                $apptAt ? str_replace('T', ' ', $apptAt) : null,
                Auth::id(),
            ]
        );

        Auth::logAudit('enquiry.pipeline', 'enquiries', (string) $id, ['status' => $status]);
        if ($assignedTo !== null) {
            Notifier::notifyUser(
                'staff',
                $assignedTo,
                $apptAt ? 'appointment_scheduled' : 'application_status_updated',
                $apptAt ? 'Counselling Appointment Scheduled' : 'Enquiry Pipeline Updated',
                'Enquiry #' . $id . ' moved to "' . $status . '"' . ($apptAt ? ' (Appt: ' . $apptAt . ')' : '') . '.',
                BASE_URL . '/portal/counsellor/index.php'
            );
        }
        Response::success([], 'Enquiry pipeline updated.');
    }

    if ($action === 'add_note') {
        $noteType = (string) ($input['note_type'] ?? 'note');
        if (!in_array($noteType, ['note', 'call', 'appointment', 'status_change'], true)) {
            $noteType = 'note';
        }
        $noteText    = trim((string) ($input['note_text'] ?? ''));
        $scheduledAt = trim((string) ($input['scheduled_at'] ?? '')) ?: null;

        if ($noteText === '') {
            Response::error('Note text is required.', 422);
        }

        Database::insert(
            'INSERT INTO enquiry_notes (enquiry_id, note_type, note_text, scheduled_at, created_by)
             VALUES (?, ?, ?, ?, ?)',
            [$id, $noteType, $noteText, $scheduledAt ? str_replace('T', ' ', $scheduledAt) : null, Auth::id()]
        );

        if ($noteType === 'appointment' && $scheduledAt !== null) {
            Database::execute('UPDATE enquiries SET appointment_at = ? WHERE id = ?', [str_replace('T', ' ', $scheduledAt), $id]);
        }

        Response::success([], 'Note added.');
    }

    if ($action === 'convert_to_student') {
        $enquiry = Database::fetchOne('SELECT * FROM enquiries WHERE id = ? LIMIT 1', [$id]);
        if (!$enquiry) {
            Response::error('Enquiry not found.', 404);
        }
        if (!empty($enquiry['converted_student_id'])) {
            Response::error('Enquiry is already converted to student #' . $enquiry['converted_student_id'], 409);
        }

        $batchTiming = trim((string) ($input['batch_timing'] ?? 'Flexible'));
        $course      = trim((string) ($input['course'] ?? $enquiry['course_interest']));
        $joiningDate = trim((string) ($input['joining_date'] ?? date('Y-m-d')));

        $parts = preg_split('/\s+/', trim((string) $enquiry['full_name']), 2);
        $fName = $parts[0] ?? 'Student';
        $lName = $parts[1] ?? '';

        $uCard = 'SET' . date('ym') . str_pad((string) random_int(10, 9999), 4, '0', STR_PAD_LEFT);
        $phone = mb_substr(preg_replace('/\D+/', '', (string) $enquiry['phone']) ?: (string) $enquiry['phone'], 0, 10);

        $studentId = Database::transaction(function () use ($uCard, $fName, $lName, $joiningDate, $enquiry, $phone, $batchTiming, $course, $id) {
            $sid = Database::insert(
                "INSERT INTO users
                 (role, user_id, first_name, last_name, joining_date, email, phone,
                  batch_timing, course, lmc_validation, uploaded_at, created_by, updated_by, created_at)
                 VALUES ('student', ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?, ?, NOW())",
                [
                    $uCard,
                    $fName,
                    $lName,
                    mb_substr($joiningDate, 0, 30),
                    (string) ($enquiry['email'] ?? ''),
                    $phone,
                    mb_substr($batchTiming, 0, 50),
                    mb_substr($course, 0, 50),
                    'Approved',
                    Auth::id(),
                    Auth::id(),
                ]
            );

            Database::execute(
                'UPDATE enquiries SET status = ?, converted_student_id = ? WHERE id = ?',
                ['admitted', (int) $sid, $id]
            );

            Database::insert(
                'INSERT INTO enquiry_notes (enquiry_id, note_type, note_text, created_by)
                 VALUES (?, "status_change", ?, ?)',
                [$id, 'Converted to Student (' . $uCard . ')', Auth::id()]
            );

            return (int) $sid;
        });

        Auth::logAudit('enquiry.convert', 'enquiries', (string) $id, ['student_id' => $studentId, 'user_id' => $uCard]);
        Response::success(['student_id' => $studentId, 'user_id' => $uCard], 'Enquiry converted to student.');
    }

    if ($action === 'delete') {
        Database::execute('DELETE FROM enquiries WHERE id = ?', [$id]);
        Auth::logAudit('enquiry.delete', 'enquiries', (string) $id);
        Response::success([], 'Enquiry deleted.');
    }
}

Response::error('Method not allowed.', 405);
