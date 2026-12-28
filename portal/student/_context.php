<?php
/**
 * Student Portal Context & Strict Ownership Resolver
 *
 * Resolves the authenticated student's identity strictly from PHP session
 * (`student_data_id` / `exmne_id`) — never from request parameters.
 */

declare(strict_types=1);

/**
 * Resolve full student context for the currently logged-in user.
 *
 * @return array{
 *   user: array<string, mixed>,
 *   role: string,
 *   is_admin_preview: bool,
 *   student_data_id: ?int,
 *   exmne_id: ?int,
 *   student: ?array<string, mixed>,
 *   examinee: ?array<string, mixed>,
 *   batches: array<int, array<string, mixed>>,
 *   batch_ids: array<int, int>,
 *   course_codes: array<int, string>,
 *   display_name: string,
 *   user_id: string,
 *   initials: string
 * }
 */
function student_resolve_context(): array
{
    $user = Auth::user() ?? [];
    $role = Auth::role() ?? ROLE_STUDENT;

    $studentDataId = isset($user['student_data_id']) && (int) $user['student_data_id'] > 0
        ? (int) $user['student_data_id']
        : null;
    $exmneId = isset($user['exmne_id']) && (int) $user['exmne_id'] > 0
        ? (int) $user['exmne_id']
        : null;

    // Cross-link via student_auth if one ID is present and the other is missing
    if ($studentDataId !== null && $exmneId === null) {
        $authLink = Database::fetchOne(
            'SELECT examinee_id FROM student_auth WHERE student_data_id = ? LIMIT 1',
            [$studentDataId],
            'admission'
        );
        if ($authLink && !empty($authLink['examinee_id'])) {
            $exmneId = (int) $authLink['examinee_id'];
        }
    } elseif ($exmneId !== null && $studentDataId === null) {
        $authLink = Database::fetchOne(
            'SELECT student_data_id FROM student_auth WHERE examinee_id = ? LIMIT 1',
            [$exmneId],
            'admission'
        );
        if ($authLink && !empty($authLink['student_data_id'])) {
            $studentDataId = (int) $authLink['student_data_id'];
        }
    }

    $student = null;
    if ($studentDataId !== null) {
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
             FROM users
             WHERE id = ? AND role = 'student'
             LIMIT 1",
            [$studentDataId],
            'admission'
        );
    }

    $examinee = null;
    if ($exmneId !== null) {
        $examinee = Database::fetchOne(
            'SELECT e.exmne_id, e.exmne_fullname, e.exmne_course, e.exmne_gender,
                    e.exmne_birthdate, e.exmne_year_level, e.exmne_email, e.exmne_status,
                    c.cou_name
             FROM examinee_tbl e
             LEFT JOIN course_tbl c ON c.cou_id = CAST(e.exmne_course AS UNSIGNED)
             WHERE e.exmne_id = ?
             LIMIT 1',
            [$exmneId],
            'exam'
        );
    }

    $batches = [];
    $batchIds = [];
    $courseCodes = [];

    if ($studentDataId !== null) {
        $batches = Database::fetchAll(
            'SELECT bs.id AS enrollment_id, bs.enrolled_at, bs.status AS enrollment_status,
                    b.id AS batch_id, b.batch_code, b.batch_name, b.course_code, b.schedule_text,
                    b.start_date, b.end_date, b.status AS batch_status,
                    c.title AS course_title, c.category AS course_category, c.duration AS course_duration,
                    f.full_name AS faculty_name, f.specialization AS faculty_specialization
             FROM batch_students bs
             INNER JOIN batches b ON b.id = bs.batch_id
             LEFT JOIN courses c ON c.course_code = b.course_code
             LEFT JOIN faculty_profiles f ON f.id = b.faculty_id
             WHERE bs.student_id = ?
             ORDER BY FIELD(bs.status, "active", "completed", "transferred", "dropped"), b.start_date DESC, b.id DESC',
            [$studentDataId],
            'admission'
        );

        foreach ($batches as $b) {
            $batchIds[] = (int) $b['batch_id'];
            $cc = trim((string) ($b['course_code'] ?? ''));
            if ($cc !== '' && !in_array($cc, $courseCodes, true)) {
                $courseCodes[] = $cc;
            }
        }
    }

    if ($student && trim((string) ($student['u_course'] ?? '')) !== '') {
        $uc = trim((string) $student['u_course']);
        if (!in_array($uc, $courseCodes, true)) {
            $courseCodes[] = $uc;
        }
    }

    $isAdminPreview = in_array($role, [ROLE_ADMIN], true)
        && $studentDataId === null
        && $exmneId === null;

    $displayName = (string) ($user['name'] ?? 'Student');
    if ($student) {
        $full = trim((string) $student['u_f_name'] . ' ' . (string) $student['u_l_name']);
        if ($full !== '') {
            $displayName = $full;
        }
    } elseif ($examinee && trim((string) ($examinee['exmne_fullname'] ?? '')) !== '') {
        $displayName = trim((string) $examinee['exmne_fullname']);
    }

    $uCard = $student ? (string) $student['user_id'] : (string) ($user['user_id'] ?? ($examinee ? 'EXM-' . $examinee['exmne_id'] : '—'));

    $parts = preg_split('/\s+/', trim($displayName)) ?: ['S'];
    $initials = strtoupper(mb_substr($parts[0], 0, 1) . (isset($parts[1]) ? mb_substr($parts[1], 0, 1) : ''));

    return [
        'user'             => $user,
        'role'             => $role,
        'is_admin_preview' => $isAdminPreview,
        'student_data_id'  => $studentDataId,
        'exmne_id'         => $exmneId,
        'student'          => $student,
        'examinee'         => $examinee,
        'batches'          => $batches,
        'batch_ids'        => $batchIds,
        'course_codes'     => $courseCodes,
        'display_name'     => $displayName,
        'user_id'           => $uCard,
        'initials'         => $initials !== '' ? $initials : 'ST',
    ];
}

/**
 * Format a date string safely for display.
 */
function student_format_date(?string $val, string $format = 'd M Y', string $fallback = '—'): string
{
    $val = trim((string) $val);
    if ($val === '' || $val === '0000-00-00' || $val === '0000-00-00 00:00:00') {
        return $fallback;
    }
    $ts = strtotime($val);
    return $ts !== false ? date($format, $ts) : $val;
}
