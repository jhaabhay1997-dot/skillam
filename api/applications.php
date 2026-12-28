<?php
/**
 * Public Admission Application Submission & Secure Status Tracker API
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';
require_once CORE_PATH . '/Database.php';
require_once CORE_PATH . '/Auth.php';
require_once CORE_PATH . '/Csrf.php';
require_once CORE_PATH . '/Response.php';
require_once CORE_PATH . '/Upload.php';
require_once CORE_PATH . '/Notifier.php';
require_once PUBLIC_PATH . '/includes/data.php';

Auth::startSession();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $appNo = strtoupper(trim((string) ($_GET['application_no'] ?? '')));
    $pin   = trim((string) ($_GET['tracking_pin'] ?? ''));

    if ($appNo === '' || $pin === '') {
        Response::error('Application Number and Tracking PIN are required.', 422);
    }

    $app = Database::fetchOne(
        "SELECT a.id, a.application_no, a.tracking_pin, a.full_name, a.phone, a.email,
                a.course_slug, a.course_title, a.preferred_branch, a.preferred_batch_timing,
                a.status, a.appointment_at, a.follow_up_date, a.counsellor_remarks,
                a.converted_student_id, a.allocated_batch_id, a.created_at, a.updated_at,
                TRIM(CONCAT_WS(' ', u.first_name, NULLIF(u.last_name, ''))) AS counsellor_name,
                sd.user_id AS student_user_id,
                b.batch_name AS allocated_batch_name,
                b.schedule_text AS allocated_batch_schedule
         FROM admission_applications a
         LEFT JOIN users u ON u.id = a.assigned_counsellor_id
         LEFT JOIN users sd ON sd.id = a.converted_student_id
         LEFT JOIN batches b ON b.id = a.allocated_batch_id
         WHERE a.application_no = ?
         LIMIT 1",
        [$appNo],
        'admission'
    );

    if (!$app || !hash_equals((string) $app['tracking_pin'], $pin)) {
        Response::error('Invalid Application Number or Tracking PIN.', 404);
    }

    unset($app['tracking_pin']);

    $docs = Database::fetchAll(
        'SELECT id, doc_type, doc_title, verification_status, verification_note, verified_at, created_at
         FROM application_documents
         WHERE application_id = ?
         ORDER BY id ASC',
        [(int) $app['id']],
        'admission'
    );

    // Mask phone for privacy
    $rawPhone = (string) ($app['phone'] ?? '');
    if (strlen($rawPhone) >= 4) {
        $app['phone_masked'] = str_repeat('*', max(0, strlen($rawPhone) - 4)) . substr($rawPhone, -4);
    } else {
        $app['phone_masked'] = $rawPhone;
    }
    unset($app['phone']);

    Response::success([
        'application' => $app,
        'documents'   => $docs,
    ]);
}

if ($method !== 'POST') {
    Response::error('Method not allowed.', 405);
}

$token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
if (!Csrf::verify(is_string($token) ? $token : null)) {
    Response::error('Security token expired. Please refresh the page and try again.', 419);
}

$fullName       = trim((string) ($_POST['full_name'] ?? ''));
$phone          = trim((string) ($_POST['phone'] ?? ''));
$email          = trim((string) ($_POST['email'] ?? ''));
$dob            = trim((string) ($_POST['date_of_birth'] ?? '')) ?: null;
$gender         = trim((string) ($_POST['gender'] ?? '')) ?: null;
$guardian       = trim((string) ($_POST['guardian_name'] ?? '')) ?: null;
$address        = trim((string) ($_POST['address'] ?? '')) ?: null;
$city           = trim((string) ($_POST['city'] ?? '')) ?: null;
$state          = trim((string) ($_POST['state'] ?? '')) ?: null;
$pincode        = trim((string) ($_POST['pincode'] ?? '')) ?: null;
$education      = trim((string) ($_POST['education_level'] ?? '')) ?: null;
$courseSlug     = trim((string) ($_POST['course_slug'] ?? ''));
$branch         = trim((string) ($_POST['preferred_branch'] ?? '')) ?: null;
$batchTiming    = trim((string) ($_POST['preferred_batch_timing'] ?? '')) ?: null;
$enquiryIdParam = !empty($_POST['enquiry_id']) ? (int) $_POST['enquiry_id'] : null;

$errors = [];
if (mb_strlen($fullName) < 2) {
    $errors['full_name'] = 'Please enter your full name.';
}
$digits = preg_replace('/\D+/', '', $phone);
if (strlen((string) $digits) < 10) {
    $errors['phone'] = 'Please enter a valid 10-digit mobile number.';
}
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Please enter a valid email address.';
}

$courses = skillam_courses();
if ($courseSlug === '' || !isset($courses[$courseSlug])) {
    $errors['course_slug'] = 'Please select a valid course.';
}

if ($errors !== []) {
    Response::error('Please check the highlighted fields.', 422, $errors);
}

$courseTitle = $courses[$courseSlug]['title'];

// Process uploaded documents via core/Upload.php
$docSlots = [
    'doc_photo'     => ['type' => 'photo',     'title' => 'Passport Photograph', 'mimes' => ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp']],
    'doc_id_proof'  => ['type' => 'id_proof',  'title' => 'Government ID Proof', 'mimes' => null],
    'doc_marksheet' => ['type' => 'marksheet', 'title' => 'Academic Marksheet',  'mimes' => null],
    'doc_other'     => ['type' => 'other',     'title' => 'Supporting Document', 'mimes' => null],
];

$uploadedDocs = [];
foreach ($docSlots as $field => $meta) {
    if (!isset($_FILES[$field]) || (int) ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        continue;
    }
    $res = Upload::handle($_FILES[$field], UPLOAD_APPLICATIONS_PATH, $meta['mimes']);
    if (!$res['ok']) {
        Response::error($meta['title'] . ': ' . ($res['error'] ?? 'Upload failed.'), 422);
    }
    $uploadedDocs[] = [
        'doc_type'  => $meta['type'],
        'doc_title' => $meta['title'],
        'file_path' => $res['filename'],
        'mime_type' => $res['mime'],
        'file_size' => $res['size'],
    ];
}

// Generate unique Application Number & Tracking PIN
$appNo = 'APP' . date('ym') . str_pad((string) random_int(100, 9999), 4, '0', STR_PAD_LEFT);
$trackingPin = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);

try {
    $appId = Database::transaction(function () use (
        &$appNo,
        $trackingPin,
        $enquiryIdParam,
        $fullName,
        $phone,
        $email,
        $dob,
        $gender,
        $guardian,
        $address,
        $city,
        $state,
        $pincode,
        $education,
        $courseSlug,
        $courseTitle,
        $branch,
        $batchTiming,
        $uploadedDocs,
        $digits
    ) {
        // Ensure unique application_no
        while (Database::fetchOne('SELECT id FROM admission_applications WHERE application_no = ? LIMIT 1', [$appNo])) {
            $appNo = 'APP' . date('ym') . str_pad((string) random_int(100, 9999), 4, '0', STR_PAD_LEFT);
        }

        // Link existing enquiry if available
        $linkedEnquiryId = $enquiryIdParam;
        if ($linkedEnquiryId === null) {
            $tail = substr((string) $digits, -10);
            $eq = Database::fetchOne(
                'SELECT id FROM enquiries WHERE REPLACE(REPLACE(REPLACE(phone, " ", ""), "-", ""), "+91", "") LIKE ? ORDER BY id DESC LIMIT 1',
                ['%' . $tail],
                'admission'
            );
            if ($eq) {
                $linkedEnquiryId = (int) $eq['id'];
            }
        }

        $aid = (int) Database::insert(
            'INSERT INTO admission_applications
                (application_no, tracking_pin, enquiry_id, full_name, phone, email, date_of_birth, gender,
                 guardian_name, address, city, state, pincode, education_level, course_slug, course_title,
                 preferred_branch, preferred_batch_timing, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $appNo,
                $trackingPin,
                $linkedEnquiryId,
                mb_substr($fullName, 0, 150),
                mb_substr($phone, 0, 20),
                $email !== '' ? mb_substr($email, 0, 150) : null,
                $dob,
                $gender,
                $guardian,
                $address,
                $city,
                $state,
                $pincode,
                $education,
                $courseSlug,
                mb_substr($courseTitle, 0, 150),
                $branch,
                $batchTiming,
                'submitted',
            ],
            'admission'
        );

        foreach ($uploadedDocs as $doc) {
            Database::insert(
                'INSERT INTO application_documents (application_id, doc_type, doc_title, file_path, mime_type, file_size)
                 VALUES (?, ?, ?, ?, ?, ?)',
                [$aid, $doc['doc_type'], $doc['doc_title'], $doc['file_path'], $doc['mime_type'], $doc['file_size']],
                'admission'
            );
        }

        if ($linkedEnquiryId !== null) {
            Database::execute(
                'UPDATE enquiries SET status = ? WHERE id = ? AND status IN ("new","contacted","interested","follow_up")',
                ['applied', $linkedEnquiryId],
                'admission'
            );
            Database::insert(
                'INSERT INTO enquiry_notes (enquiry_id, note_type, note_text) VALUES (?, "status_change", ?)',
                [$linkedEnquiryId, 'Online application submitted (' . $appNo . ')'],
                'admission'
            );
        }

        return $aid;
    });

    // Notify Admins & Counsellors
    Notifier::notifyStaffRoles(
        [ROLE_ADMIN, ROLE_EMPLOYEE],
        'application_submitted',
        'New Admission Application: ' . $appNo,
        $fullName . ' applied for ' . $courseTitle . ' (' . count($uploadedDocs) . ' document(s) uploaded).',
        BASE_URL . '/portal/counsellor/index.php'
    );

    Response::success(
        [
            'application_id'     => $appId,
            'application_no'     => $appNo,
            'tracking_pin'       => $trackingPin,
            'documents_uploaded' => count($uploadedDocs),
            'track_url'          => PUBLIC_URL . '/track-application.php?app=' . urlencode($appNo) . '&pin=' . urlencode($trackingPin),
        ],
        'Application submitted successfully! Save your Application Number and Tracking PIN to track your status.',
        201
    );
} catch (Throwable $e) {
    if (APP_DEBUG) {
        Response::error('Unable to submit application: ' . $e->getMessage(), 500);
    }
    Response::error('Unable to submit application right now. Please try again.', 500);
}
