<?php
/**
 * Teacher Profile & Password Management API
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';
require_once BASE_PATH . '/portal/teacher/_context.php';

Auth::requireApiAuth([ROLE_ADMIN, ROLE_EMPLOYEE]);
$ctx = teacher_resolve_context();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    Response::error('Method not allowed.', 405);
}

$input = api_input();
api_verify_csrf($input);

$action = (string) ($input['action'] ?? 'update_profile');

if ($action === 'update_profile') {
    if ($ctx['faculty_id'] === null) {
        Response::error('No linked faculty profile found for this account.', 403);
    }

    $fullName       = trim((string) ($input['full_name'] ?? ''));
    $email          = trim((string) ($input['email'] ?? ''));
    $phone          = trim((string) ($input['phone'] ?? ''));
    $specialization = trim((string) ($input['specialization'] ?? ''));
    $qualification  = trim((string) ($input['qualification'] ?? ''));
    $expYears       = max(0, (int) ($input['experience_years'] ?? 0));
    $bio            = trim((string) ($input['bio'] ?? ''));

    if ($fullName === '') {
        Response::error('Full name is required.', 422);
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        Response::error('Please enter a valid email address.', 422);
    }

    Database::execute(
        'UPDATE faculty_profiles
         SET full_name = ?, email = ?, phone = ?, specialization = ?, qualification = ?, experience_years = ?, bio = ?
         WHERE id = ? AND user_id = ?',
        [
            $fullName,
            $email !== '' ? $email : null,
            $phone !== '' ? $phone : null,
            $specialization !== '' ? $specialization : null,
            $qualification !== '' ? $qualification : null,
            $expYears,
            $bio !== '' ? $bio : null,
            $ctx['faculty_id'],
            $ctx['user_id'],
        ],
        'admission'
    );

    Auth::logAudit('teacher.profile.update', 'faculty_profiles', (string) $ctx['faculty_id']);
    Response::success([], 'Profile updated successfully.');
}

if ($action === 'change_password') {
    $currentPassword = (string) ($input['current_password'] ?? '');
    $newPassword     = (string) ($input['new_password'] ?? '');
    $confirmPassword = (string) ($input['confirm_password'] ?? '');

    if ($currentPassword === '' || $newPassword === '') {
        Response::error('Current and new passwords are required.', 422);
    }
    if (strlen($newPassword) < 6) {
        Response::error('New password must be at least 6 characters.', 422);
    }
    if ($newPassword !== $confirmPassword) {
        Response::error('New password and confirmation do not match.', 422);
    }

    $userRow = Database::fetchOne(
        'SELECT id, password FROM users WHERE id = ? LIMIT 1',
        [$ctx['user_id']],
        'admission'
    );
    if (!$userRow) {
        Response::error('User account not found.', 404);
    }

    $stored = (string) ($userRow['password'] ?? '');
    $valid = password_verify($currentPassword, $stored) || hash_equals($stored, $currentPassword);
    if (!$valid) {
        Response::error('Current password is incorrect.', 422);
    }

    $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
    Database::execute(
        'UPDATE users SET password = ? WHERE id = ?',
        [$newHash, $ctx['user_id']],
        'admission'
    );

    Auth::logAudit('teacher.password.change', 'users', (string) $ctx['user_id']);
    Response::success([], 'Password changed successfully.');
}

Response::error('Unknown action.', 400);
