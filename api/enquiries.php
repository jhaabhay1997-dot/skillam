<?php
/**
 * Public Admission Enquiry API Endpoint
 *
 * Saves website admission enquiries into `skil3775_admission.enquiries`.
 * Note: Client-side JS also mirrors the submission to the existing Google Apps Script URL.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';
require_once CORE_PATH . '/Database.php';
require_once CORE_PATH . '/Auth.php';
require_once CORE_PATH . '/Csrf.php';
require_once CORE_PATH . '/Response.php';
require_once CORE_PATH . '/Notifier.php';

Auth::startSession();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::error('Method not allowed.', 405);
}

// Parse JSON or form-encoded payload
$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
$input = [];
if (stripos($contentType, 'application/json') !== false) {
    $raw = file_get_contents('php://input');
    $decoded = json_decode((string) $raw, true);
    $input = is_array($decoded) ? $decoded : [];
} else {
    $input = $_POST;
}

$csrfToken = $input['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
if (!Csrf::verify(is_string($csrfToken) ? $csrfToken : null)) {
    Response::error('Security token expired. Please refresh the page and try again.', 419);
}

$fullName = trim((string) ($input['name'] ?? $input['full_name'] ?? ''));
$email    = trim((string) ($input['email'] ?? ''));
$phone    = trim((string) ($input['phone'] ?? ''));
$course   = trim((string) ($input['course'] ?? $input['course_interest'] ?? ''));
$branch   = trim((string) ($input['branch'] ?? ''));
$message  = trim((string) ($input['message'] ?? $input['notes'] ?? ''));
$source   = trim((string) ($input['source'] ?? 'website'));

$errors = [];
if (mb_strlen($fullName) < 2) {
    $errors['name'] = 'Please enter your full name.';
}
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Please enter a valid email address.';
}
$digits = preg_replace('/\D+/', '', $phone);
if (strlen((string) $digits) < 10) {
    $errors['phone'] = 'Please enter a valid 10-digit mobile number.';
}
if ($course === '') {
    $errors['course'] = 'Please select a course.';
}

if ($errors !== []) {
    Response::error('Please check the highlighted fields.', 422, $errors);
}

$notesParts = [];
if ($branch !== '') {
    $notesParts[] = 'Preferred Branch: ' . $branch;
}
if ($message !== '') {
    $notesParts[] = $message;
}
$notes = implode("\n", $notesParts);

try {
    $id = Database::insert(
        'INSERT INTO enquiries (full_name, phone, email, course_interest, source, status, notes)
         VALUES (?, ?, ?, ?, ?, ?, ?)',
        [
            mb_substr($fullName, 0, 150),
            mb_substr($phone, 0, 20),
            $email !== '' ? mb_substr($email, 0, 150) : null,
            mb_substr($course, 0, 100),
            mb_substr($source !== '' ? $source : 'website', 0, 64),
            'new',
            $notes !== '' ? $notes : null,
        ]
    );

    Notifier::notifyStaffRoles(
        [ROLE_ADMIN, ROLE_EMPLOYEE],
        'new_enquiry',
        'New Website Enquiry: ' . $fullName,
        'Course: ' . $course . ' | Phone: ' . $phone,
        BASE_URL . '/portal/counsellor/index.php'
    );

    Response::success(
        ['enquiry_id' => (int) $id],
        'Thank you! Your admission enquiry has been received. Our counsellor will contact you shortly.',
        201
    );
} catch (Throwable $e) {
    if (APP_DEBUG) {
        Response::error('Unable to save enquiry: ' . $e->getMessage(), 500);
    }
    Response::error('Unable to submit right now. Please try again or call +91 81308 46706.', 500);
}
