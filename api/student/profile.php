<?php
/**
 * Student Profile & Password API
 * Strictly scoped to the authenticated student's own records.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';
require_once BASE_PATH . '/portal/student/_context.php';

Auth::requireApiAuth([ROLE_ADMIN, ROLE_STUDENT]);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::error('Method not allowed.', 405);
}

$input = api_input();
api_verify_csrf($input);

$ctx = student_resolve_context();
$action = (string) ($input['action'] ?? '');

if ($action === 'update_contact') {
    $studentId = $ctx['student_data_id'];
    if ($studentId === null) {
        Response::error('No student admission record linked to this account.', 403);
    }

    $phone = preg_replace('/\D+/', '', trim((string) ($input['u_phone'] ?? '')));
    $email = trim((string) ($input['u_email'] ?? ''));
    $village = trim((string) ($input['u_village'] ?? ''));
    $state = trim((string) ($input['u_state'] ?? ''));
    $pincode = trim((string) ($input['u_pincode'] ?? ''));

    if ($phone !== '' && strlen($phone) !== 10) {
        Response::error('Phone number must be 10 digits.', 422);
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        Response::error('Please enter a valid email address.', 422);
    }

    Database::execute(
        "UPDATE users
         SET phone = ?, email = ?, address = ?, state = ?, pincode = ?
         WHERE id = ? AND role = 'student'",
        [
            mb_substr($phone, 0, 20),
            $email,
            $village,
            mb_substr($state, 0, 100),
            $pincode,
            $studentId,
        ],
        'admission'
    );

    Auth::logAudit('student.profile_update', 'users', (string) $studentId);
    Response::success([], 'Contact details updated successfully.');
}

if ($action === 'change_password') {
    $currentCred = trim((string) ($input['current_password'] ?? ''));
    $newPassword = (string) ($input['new_password'] ?? '');
    $confirmPassword = (string) ($input['confirm_password'] ?? '');

    if ($currentCred === '' || $newPassword === '') {
        Response::error('Current password (or DOB) and new password are required.', 422);
    }
    if (mb_strlen($newPassword) < 6) {
        Response::error('New password must be at least 6 characters long.', 422);
    }
    if ($newPassword !== $confirmPassword) {
        Response::error('New password and confirmation do not match.', 422);
    }

    $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
    $updatedAny = false;

    if ($ctx['student_data_id'] !== null && $ctx['student']) {
        $studentId = $ctx['student_data_id'];
        $uCard = (string) $ctx['student']['user_id'];
        $authRow = Database::fetchOne(
            'SELECT id, password_hash FROM student_auth WHERE student_data_id = ? LIMIT 1',
            [$studentId],
            'admission'
        );

        $verified = false;
        if ($authRow && !empty($authRow['password_hash'])) {
            $verified = password_verify($currentCred, (string) $authRow['password_hash']);
        } else {
            $storedDob = Auth::normalizeDate((string) ($ctx['student']['u_birthday'] ?? ''));
            $inputDob = Auth::normalizeDate($currentCred);
            if ($storedDob !== null && $inputDob !== null && hash_equals($storedDob, $inputDob)) {
                $verified = true;
            }
        }

        if (!$verified) {
            Response::error('Current password or Date of Birth is incorrect.', 403);
        }

        Database::execute(
            "UPDATE users SET password = ? WHERE id = ? AND role = 'student'",
            [$newHash, $studentId],
            'admission'
        );

        if ($authRow) {
            Database::execute(
                'UPDATE student_auth SET password_hash = ?, activated_at = COALESCE(activated_at, NOW()) WHERE id = ?',
                [$newHash, (int) $authRow['id']],
                'admission'
            );
        } else {
            Database::insert(
                'INSERT INTO student_auth (student_data_id, user_id, password_hash, activated_at) VALUES (?, ?, ?, NOW())',
                [$studentId, $uCard, $newHash],
                'admission'
            );
        }
        $updatedAny = true;
    }

    if ($ctx['exmne_id'] !== null) {
        $exmneId = $ctx['exmne_id'];
        $exmRow = Database::fetchOne(
            'SELECT exmne_password FROM examinee_tbl WHERE exmne_id = ? LIMIT 1',
            [$exmneId],
            'exam'
        );
        if ($exmRow) {
            if (!$updatedAny) {
                $stored = (string) $exmRow['exmne_password'];
                $info = password_get_info($stored);
                $ok = $info['algo'] !== null ? password_verify($currentCred, $stored) : hash_equals($stored, $currentCred);
                if (!$ok) {
                    Response::error('Current password is incorrect.', 403);
                }
            }
            Database::execute(
                'UPDATE examinee_tbl SET exmne_password = ? WHERE exmne_id = ?',
                [$newHash, $exmneId],
                'exam'
            );
            $updatedAny = true;
        }
    }

    if (!$updatedAny) {
        Response::error('No student account found to update.', 400);
    }

    Auth::logAudit('student.password_change', 'student', (string) ($ctx['student_data_id'] ?? $ctx['exmne_id']));
    Response::success([], 'Password updated successfully.');
}

Response::error('Unknown action.', 400);
