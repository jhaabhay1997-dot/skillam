<?php
/**
 * In-App Notification Helper
 *
 * Dispatches non-blocking notifications to staff (super_admin, admin, counsellor,
 * teacher, exam_manager) and students (`student_data.id`).
 */

declare(strict_types=1);

class Notifier
{
    /**
     * Notify a single recipient.
     */
    public static function notifyUser(
        string $recipientType,
        int $recipientId,
        string $eventType,
        string $title,
        string $message,
        ?string $linkUrl = null,
        ?string $recipientRole = null
    ): int {
        if ($recipientId <= 0) {
            return 0;
        }
        try {
            $id = Database::insert(
                'INSERT INTO notifications (recipient_type, recipient_id, recipient_role, event_type, title, message, link_url)
                 VALUES (?, ?, ?, ?, ?, ?, ?)',
                [
                    $recipientType === 'student' ? 'student' : 'staff',
                    $recipientId,
                    $recipientRole,
                    mb_substr($eventType, 0, 64),
                    mb_substr($title, 0, 200),
                    $message,
                    $linkUrl !== null ? mb_substr($linkUrl, 0, 255) : null,
                ],
                'admission'
            );
            return (int) $id;
        } catch (Throwable $e) {
            return 0;
        }
    }

    /**
     * Notify all staff users matching any of the given RBAC roles.
     *
     * @param array<int, string> $roles
     */
    public static function notifyStaffRoles(
        array $roles,
        string $eventType,
        string $title,
        string $message,
        ?string $linkUrl = null
    ): int {
        if ($roles === []) {
            return 0;
        }
        try {
            $placeholders = implode(',', array_fill(0, count($roles), '?'));
            $staff = Database::fetchAll(
                "SELECT id, COALESCE(role, 'admin') AS role
                 FROM users
                 WHERE COALESCE(role, 'admin') IN ({$placeholders})",
                array_values($roles),
                'admission'
            );
            $count = 0;
            foreach ($staff as $s) {
                $uid = (int) $s['id'];
                if ($uid > 0 && self::notifyUser('staff', $uid, $eventType, $title, $message, $linkUrl, (string) $s['role']) > 0) {
                    $count++;
                }
            }
            return $count;
        } catch (Throwable $e) {
            return 0;
        }
    }

    /**
     * Notify all active students enrolled in a batch.
     */
    public static function notifyBatchStudents(
        int $batchId,
        string $eventType,
        string $title,
        string $message,
        ?string $linkUrl = null
    ): int {
        if ($batchId <= 0) {
            return 0;
        }
        try {
            $students = Database::fetchAll(
                "SELECT DISTINCT student_id FROM batch_students WHERE batch_id = ? AND status = 'active'",
                [$batchId],
                'admission'
            );
            $count = 0;
            foreach ($students as $st) {
                $sid = (int) $st['student_id'];
                if ($sid > 0 && self::notifyUser('student', $sid, $eventType, $title, $message, $linkUrl, ROLE_STUDENT) > 0) {
                    $count++;
                }
            }
            return $count;
        } catch (Throwable $e) {
            return 0;
        }
    }

    /**
     * Notify students for an exam event (by exam_tbl.cou_id -> course_tbl.cou_name -> batches/student_data).
     */
    public static function notifyExamCourseStudents(
        int $couId,
        string $eventType,
        string $title,
        string $message,
        ?string $linkUrl = null
    ): int {
        try {
            $courseName = '';
            if ($couId > 0) {
                $c = Database::fetchOne('SELECT cou_name FROM course_tbl WHERE cou_id = ? LIMIT 1', [$couId], 'exam');
                $courseName = trim((string) ($c['cou_name'] ?? ''));
            }

            $studentIds = [];
            if ($courseName !== '') {
                $like = '%' . $courseName . '%';
                $rows = Database::fetchAll(
                    "SELECT DISTINCT bs.student_id
                     FROM batch_students bs
                     INNER JOIN batches b ON b.id = bs.batch_id
                     WHERE bs.status = 'active' AND (b.course_code LIKE ? OR b.batch_name LIKE ?)",
                    [$like, $like],
                    'admission'
                );
                foreach ($rows as $r) {
                    $studentIds[(int) $r['student_id']] = true;
                }
            }

            // Fallback: notify active students in student_auth if no specific batch matched
            if ($studentIds === []) {
                $rows = Database::fetchAll('SELECT DISTINCT student_data_id FROM student_auth', [], 'admission');
                foreach ($rows as $r) {
                    $studentIds[(int) $r['student_data_id']] = true;
                }
            }

            $count = 0;
            foreach (array_keys($studentIds) as $sid) {
                if ($sid > 0 && self::notifyUser('student', $sid, $eventType, $title, $message, $linkUrl, ROLE_STUDENT) > 0) {
                    $count++;
                }
            }
            return $count;
        } catch (Throwable $e) {
            return 0;
        }
    }

    /**
     * Notify a student corresponding to an examinee_tbl.exmne_id.
     */
    public static function notifyExaminee(
        int $exmneId,
        string $eventType,
        string $title,
        string $message,
        ?string $linkUrl = null
    ): int {
        if ($exmneId <= 0) {
            return 0;
        }
        try {
            $sa = Database::fetchOne(
                'SELECT student_data_id FROM student_auth WHERE examinee_id = ? LIMIT 1',
                [$exmneId],
                'admission'
            );
            $studentId = $sa ? (int) $sa['student_data_id'] : 0;

            if ($studentId <= 0) {
                $ex = Database::fetchOne('SELECT exmne_email FROM examinee_tbl WHERE exmne_id = ? LIMIT 1', [$exmneId], 'exam');
                $email = trim((string) ($ex['exmne_email'] ?? ''));
                if ($email !== '') {
                    $sd = Database::fetchOne("SELECT id FROM users WHERE email = ? AND role = 'student' ORDER BY id DESC LIMIT 1", [$email], 'admission');
                    if ($sd) {
                        $studentId = (int) $sd['id'];
                    }
                }
            }

            if ($studentId > 0) {
                return self::notifyUser('student', $studentId, $eventType, $title, $message, $linkUrl, ROLE_STUDENT);
            }
            return 0;
        } catch (Throwable $e) {
            return 0;
        }
    }

    /**
     * Resolve current user's recipient tuple: [recipient_type, recipient_id].
     *
     * @return array{0: string, 1: int}|null
     */
    public static function currentRecipient(): ?array
    {
        $user = Auth::user();
        if (!$user) {
            return null;
        }
        $role = (string) ($user['role'] ?? '');
        $acctType = (string) ($user['account_type'] ?? 'staff');
        if ($role === ROLE_STUDENT || $acctType === 'student' || $acctType === 'examinee') {
            $sid = (int) ($user['student_data_id'] ?? 0);
            if ($sid <= 0 && !empty($user['exmne_id'])) {
                $sa = Database::fetchOne(
                    'SELECT student_data_id FROM student_auth WHERE examinee_id = ? LIMIT 1',
                    [(int) $user['exmne_id']],
                    'admission'
                );
                $sid = $sa ? (int) $sa['student_data_id'] : 0;
            }
            return $sid > 0 ? ['student', $sid] : null;
        }

        $uid = (int) ($user['id'] ?? 0);
        return $uid > 0 ? ['staff', $uid] : null;
    }
}
