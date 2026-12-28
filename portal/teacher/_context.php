<?php
/**
 * Teacher Portal Context & Strict Ownership Resolver
 *
 * Enforces strict backend scoping:
 *  - ROLE_TEACHER can ONLY access batches where `batches.faculty_id` matches
 *    their active `faculty_profiles.id`, courses of those batches, and students
 *    enrolled in those batches.
 *  - ROLE_ADMIN without a linked faculty profile enter
 *    Admin Preview Mode (read/preview across batches).
 */

declare(strict_types=1);

/**
 * Resolve full teacher context for the currently authenticated user.
 *
 * @return array{
 *   user: array<string, mixed>,
 *   user_id: int,
 *   role: string,
 *   faculty: ?array<string, mixed>,
 *   faculty_id: ?int,
 *   is_admin_preview: bool,
 *   can_create_tests: bool,
 *   batches: array<int, array<string, mixed>>,
 *   batch_ids: array<int, int>,
 *   courses: array<int, array<string, mixed>>,
 *   course_codes: array<int, string>,
 *   student_ids: array<int, int>,
 *   display_name: string,
 *   specialization: string,
 *   initials: string
 * }
 */
function teacher_resolve_context(): array
{
    $user = Auth::user() ?? [];
    $userId = (int) ($user['id'] ?? 0);
    $role = Auth::role() ?? ROLE_EMPLOYEE;

    $faculty = null;
    if ($userId > 0) {
        $faculty = Database::fetchOne(
            "SELECT * FROM faculty_profiles WHERE user_id = ? AND status = 'active' LIMIT 1",
            [$userId],
            'admission'
        );
    }

    $facultyId = $faculty ? (int) $faculty['id'] : null;
    $isAdminPreview = in_array($role, [ROLE_ADMIN], true) && $facultyId === null;
    $canCreateTests = in_array($role, [ROLE_ADMIN], true)
        || ($faculty !== null && (int) ($faculty['can_create_tests'] ?? 0) === 1);

    $batches = [];
    if ($isAdminPreview) {
        $batches = Database::fetchAll(
            "SELECT b.*, c.title AS course_title, c.category AS course_category, c.duration AS course_duration,
                    f.full_name AS faculty_name,
                    (SELECT COUNT(*) FROM batch_students bs WHERE bs.batch_id = b.id AND bs.status = 'active') AS active_students
             FROM batches b
             LEFT JOIN courses c ON c.course_code = b.course_code
             LEFT JOIN faculty_profiles f ON f.id = b.faculty_id
             WHERE b.status != 'archived'
             ORDER BY FIELD(b.status, 'active', 'upcoming', 'completed'), b.start_date DESC, b.id DESC",
            [],
            'admission'
        );
    } elseif ($facultyId !== null) {
        $batches = Database::fetchAll(
            "SELECT b.*, c.title AS course_title, c.category AS course_category, c.duration AS course_duration,
                    f.full_name AS faculty_name,
                    (SELECT COUNT(*) FROM batch_students bs WHERE bs.batch_id = b.id AND bs.status = 'active') AS active_students
             FROM batches b
             LEFT JOIN courses c ON c.course_code = b.course_code
             LEFT JOIN faculty_profiles f ON f.id = b.faculty_id
             WHERE b.faculty_id = ?
             ORDER BY FIELD(b.status, 'active', 'upcoming', 'completed', 'archived'), b.start_date DESC, b.id DESC",
            [$facultyId],
            'admission'
        );
    }

    $batchIds = [];
    $courseCodes = [];
    $coursesMap = [];

    foreach ($batches as $b) {
        $batchIds[] = (int) $b['id'];
        $cc = trim((string) ($b['course_code'] ?? ''));
        if ($cc !== '') {
            if (!in_array($cc, $courseCodes, true)) {
                $courseCodes[] = $cc;
            }
            if (!isset($coursesMap[$cc])) {
                $coursesMap[$cc] = [
                    'course_code' => $cc,
                    'title'       => (string) ($b['course_title'] ?: $cc),
                    'category'    => (string) ($b['course_category'] ?? ''),
                    'duration'    => (string) ($b['course_duration'] ?? ''),
                ];
            }
        }
    }

    $studentIds = [];
    if ($batchIds !== []) {
        $ph = implode(',', array_fill(0, count($batchIds), '?'));
        $rows = Database::fetchAll(
            "SELECT DISTINCT student_id FROM batch_students WHERE batch_id IN ({$ph})",
            $batchIds,
            'admission'
        );
        foreach ($rows as $r) {
            $studentIds[] = (int) $r['student_id'];
        }
    }

    $displayName = $faculty && trim((string) ($faculty['full_name'] ?? '')) !== ''
        ? trim((string) $faculty['full_name'])
        : (string) ($user['name'] ?? ($user['username'] ?? 'Teacher'));

    $specialization = $faculty && trim((string) ($faculty['specialization'] ?? '')) !== ''
        ? trim((string) $faculty['specialization'])
        : ($isAdminPreview ? 'Admin Preview' : 'Instructor');

    $parts = preg_split('/\s+/', trim($displayName)) ?: ['T'];
    $initials = strtoupper(mb_substr($parts[0], 0, 1) . (isset($parts[1]) ? mb_substr($parts[1], 0, 1) : ''));

    return [
        'user'             => $user,
        'user_id'          => $userId,
        'role'             => $role,
        'faculty'          => $faculty,
        'faculty_id'       => $facultyId,
        'is_admin_preview' => $isAdminPreview,
        'can_create_tests' => $canCreateTests,
        'batches'          => $batches,
        'batch_ids'        => $batchIds,
        'courses'          => array_values($coursesMap),
        'course_codes'     => $courseCodes,
        'student_ids'      => $studentIds,
        'display_name'     => $displayName,
        'specialization'   => $specialization,
        'initials'         => $initials !== '' ? $initials : 'TR',
    ];
}

function teacher_has_batch(array $ctx, int $batchId): bool
{
    return $batchId > 0 && in_array($batchId, $ctx['batch_ids'], true);
}

function teacher_assert_batch(array $ctx, int $batchId, bool $json = true): void
{
    if (teacher_has_batch($ctx, $batchId)) {
        return;
    }
    Auth::logAudit('teacher.scope_denied', 'batches', (string) $batchId, ['user_id' => $ctx['user_id']]);
    if ($json && class_exists('Response')) {
        Response::error('Access denied: you are not assigned to this batch.', 403);
    }
    http_response_code(403);
    exit('Access denied: unassigned batch.');
}

function teacher_assert_course(array $ctx, string $courseCode, bool $json = true): void
{
    $courseCode = trim($courseCode);
    if ($courseCode !== '' && in_array($courseCode, $ctx['course_codes'], true)) {
        return;
    }
    Auth::logAudit('teacher.scope_denied', 'courses', $courseCode, ['user_id' => $ctx['user_id']]);
    if ($json && class_exists('Response')) {
        Response::error('Access denied: you are not assigned to this course.', 403);
    }
    http_response_code(403);
    exit('Access denied: unassigned course.');
}

function teacher_assert_student(array $ctx, int $studentId, bool $json = true): void
{
    if ($studentId > 0 && in_array($studentId, $ctx['student_ids'], true)) {
        return;
    }
    Auth::logAudit('teacher.scope_denied', 'student_data', (string) $studentId, ['user_id' => $ctx['user_id']]);
    if ($json && class_exists('Response')) {
        Response::error('Access denied: student is not enrolled in your assigned batches.', 403);
    }
    http_response_code(403);
    exit('Access denied: unassigned student.');
}

/**
 * Verify teacher owns/can access a learning material.
 *
 * @return array<string, mixed>
 */
function teacher_assert_material(array $ctx, int $materialId, bool $json = true): array
{
    $mat = Database::fetchOne(
        'SELECT * FROM learning_materials WHERE id = ? LIMIT 1',
        [$materialId],
        'admission'
    );
    if (!$mat) {
        if ($json && class_exists('Response')) {
            Response::error('Learning material not found.', 404);
        }
        http_response_code(404);
        exit('Material not found.');
    }

    $batchId = $mat['batch_id'] !== null ? (int) $mat['batch_id'] : null;
    $courseCode = trim((string) ($mat['course_code'] ?? ''));

    $allowed = false;
    if ($ctx['is_admin_preview']) {
        $allowed = true;
    } elseif ($batchId !== null) {
        $allowed = teacher_has_batch($ctx, $batchId);
    } elseif ($courseCode !== '') {
        $allowed = in_array($courseCode, $ctx['course_codes'], true);
    }

    if (!$allowed) {
        Auth::logAudit('teacher.scope_denied', 'learning_materials', (string) $materialId, ['user_id' => $ctx['user_id']]);
        if ($json && class_exists('Response')) {
            Response::error('Access denied to this learning material.', 403);
        }
        http_response_code(403);
        exit('Access denied.');
    }

    return $mat;
}

/**
 * Verify teacher owns/can access an assignment.
 *
 * @return array<string, mixed>
 */
function teacher_assert_assignment(array $ctx, int $assignmentId, bool $json = true): array
{
    $assignment = Database::fetchOne(
        'SELECT * FROM assignments WHERE id = ? LIMIT 1',
        [$assignmentId],
        'admission'
    );
    if (!$assignment) {
        if ($json && class_exists('Response')) {
            Response::error('Assignment not found.', 404);
        }
        http_response_code(404);
        exit('Assignment not found.');
    }

    teacher_assert_batch($ctx, (int) $assignment['batch_id'], $json);
    return $assignment;
}

function teacher_format_date(?string $val, string $format = 'd M Y', string $fallback = '—'): string
{
    $val = trim((string) $val);
    if ($val === '' || $val === '0000-00-00' || $val === '0000-00-00 00:00:00') {
        return $fallback;
    }
    $ts = strtotime($val);
    return $ts !== false ? date($format, $ts) : $val;
}
