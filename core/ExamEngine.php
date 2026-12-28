<?php
/**
 * Core Examination Engine
 *
 * Server-authoritative session management, timer synchronization, auto-save,
 * atomic submission (duplicate-submission proof), multi-type grading,
 * result-release gating, and topic-wise analytics.
 */

declare(strict_types=1);

class ExamEngine
{
    public const QUESTION_TYPES = [
        'single_mcq'      => 'Single Choice MCQ',
        'multi_mcq'       => 'Multiple Choice',
        'true_false'      => 'True / False',
        'fill_blank'      => 'Fill in the Blanks',
        'short_answer'    => 'Short Answer',
        'descriptive'     => 'Descriptive',
        'voice_recording' => 'Voice Recording',
    ];

    /**
     * Resolve examinee ID for the current authenticated user.
     * Auto-links or provisions an examinee_tbl record for student_data accounts if needed.
     */
    public static function resolveExamineeId(?array $user = null): ?int
    {
        $user = $user ?? Auth::user();
        if (!$user) {
            return null;
        }

        if (!empty($user['exmne_id']) && (int) $user['exmne_id'] > 0) {
            return (int) $user['exmne_id'];
        }

        $studentDataId = !empty($user['student_data_id']) ? (int) $user['student_data_id'] : null;
        if ($studentDataId !== null) {
            $exId = self::ensureExamineeForStudentId($studentDataId);
            if ($exId !== null && isset($_SESSION['_skillam_user'])) {
                $_SESSION['_skillam_user']['exmne_id'] = $exId;
            }
            return $exId;
        }

        return null;
    }

    /**
     * Resolve or provision an examinee_tbl record for a given student user ID (users.id).
     */
    public static function ensureExamineeForStudentId(int $studentDataId): ?int
    {
        if ($studentDataId <= 0) {
            return null;
        }

        $link = Database::fetchOne(
            'SELECT examinee_id FROM student_auth WHERE student_data_id = ? LIMIT 1',
            [$studentDataId],
            'admission'
        );
        if ($link && !empty($link['examinee_id'])) {
            return (int) $link['examinee_id'];
        }

        // Provision an examinee_tbl record from users so student can take exams
        $student = Database::fetchOne(
            "SELECT id, user_id, first_name, last_name, gender, date_of_birth, email, course
             FROM users WHERE id = ? AND role = 'student' LIMIT 1",
            [$studentDataId],
            'admission'
        );
        if (!$student) {
            return null;
        }

        $fullName = trim((string) ($student['first_name'] ?? '') . ' ' . (string) ($student['last_name'] ?? ''));
        $email = trim((string) ($student['email'] ?? ''));
        if ($email === '') {
            $email = strtolower((string) $student['user_id']) . '@student.skillam.local';
        }

        // Check if examinee already exists by email
        $existing = Database::fetchOne(
            'SELECT exmne_id FROM examinee_tbl WHERE exmne_email = ? LIMIT 1',
            [$email],
            'exam'
        );
        if ($existing) {
            $exId = (int) $existing['exmne_id'];
        } else {
            $exId = (int) Database::insert(
                "INSERT INTO examinee_tbl
                    (exmne_fullname, exmne_course, exmne_gender, exmne_birthdate, exmne_year_level, exmne_email, exmne_password, exmne_status)
                 VALUES (?, ?, ?, ?, '1', ?, ?, 'active')",
                [
                    $fullName !== '' ? $fullName : (string) $student['user_id'],
                    (string) ($student['course'] ?: '0'),
                    (string) ($student['gender'] ?: 'other'),
                    (string) ($student['date_of_birth'] ?: '2000-01-01'),
                    $email,
                    password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT),
                ],
                'exam'
            );
        }

        // Link in student_auth if row exists
        Database::execute(
            'UPDATE student_auth SET examinee_id = ? WHERE student_data_id = ? AND examinee_id IS NULL',
            [$exId, $studentDataId],
            'admission'
        );

        return $exId;
    }

    /**
     * Fetch exam with merged settings and course name.
     *
     * @return array<string, mixed>|null
     */
    public static function getExamWithSettings(int $examId): ?array
    {
        $row = Database::fetchOne(
            "SELECT e.ex_id, e.cou_id, e.ex_title, e.ex_time_limit, e.ex_questlimit_display,
                    e.ex_description, e.ex_created, c.cou_name,
                    COALESCE(s.is_published, 1) AS is_published,
                    s.scheduled_start,
                    s.scheduled_end,
                    s.result_release_at,
                    COALESCE(s.results_published, 1) AS results_published,
                    COALESCE(s.negative_marking_enabled, 0) AS negative_marking_enabled,
                    COALESCE(s.default_marks, 1.00) AS default_marks,
                    COALESCE(s.default_negative_marks, 0.00) AS default_negative_marks,
                    COALESCE(s.pass_percentage, 50.00) AS pass_percentage,
                    COALESCE(s.shuffle_questions, 0) AS shuffle_questions,
                    COALESCE(s.shuffle_options, 0) AS shuffle_options,
                    COALESCE(s.max_attempts, 1) AS max_attempts,
                    (SELECT COUNT(*) FROM exam_question_tbl q WHERE q.exam_id = e.ex_id AND q.exam_status = 'active') AS active_question_count
             FROM exam_tbl e
             LEFT JOIN course_tbl c ON c.cou_id = e.cou_id
             LEFT JOIN exam_settings s ON s.exam_id = e.ex_id
             WHERE e.ex_id = ?
             LIMIT 1",
            [$examId],
            'exam'
        );

        return $row;
    }

    /**
     * Validate whether an examinee is eligible to start or resume an exam right now.
     *
     * @return array{ok: bool, reason?: string, exam?: array<string, mixed>, attempts_used?: int}
     */
    public static function validateEligibility(int $examId, int $exmneId, bool $bypassAssignment = false): array
    {
        $exam = self::getExamWithSettings($examId);
        if (!$exam) {
            return ['ok' => false, 'reason' => 'Examination not found.'];
        }

        if ((int) $exam['is_published'] !== 1) {
            return ['ok' => false, 'reason' => 'This examination is not currently published.'];
        }

        if ((int) $exam['active_question_count'] <= 0) {
            return ['ok' => false, 'reason' => 'This examination has no active questions yet.'];
        }

        if (!$bypassAssignment) {
            $assigned = Database::fetchOne(
                'SELECT id FROM exam_assignments WHERE exam_id = ? AND exmne_id = ? LIMIT 1',
                [$examId, $exmneId],
                'exam'
            );
            if (!$assigned) {
                return ['ok' => false, 'reason' => 'You are not assigned to this examination.'];
            }
        }

        // Check active in-progress session first (can resume even if scheduled_start passed)
        $activeSession = Database::fetchOne(
            "SELECT id, status, TIMESTAMPDIFF(SECOND, NOW(), expires_at) AS remaining_seconds
             FROM exam_sessions
             WHERE exam_id = ? AND exmne_id = ? AND status = 'in_progress'
             ORDER BY id DESC LIMIT 1",
            [$examId, $exmneId],
            'exam'
        );

        $nowCheck = Database::fetchOne(
            "SELECT NOW() AS db_now,
                    CASE WHEN ? IS NOT NULL AND NOW() < ? THEN 1 ELSE 0 END AS before_start,
                    CASE WHEN ? IS NOT NULL AND NOW() > ? THEN 1 ELSE 0 END AS after_end",
            [
                $exam['scheduled_start'], $exam['scheduled_start'],
                $exam['scheduled_end'], $exam['scheduled_end'],
            ],
            'exam'
        );

        if (!$activeSession) {
            if ((int) ($nowCheck['before_start'] ?? 0) === 1) {
                return ['ok' => false, 'reason' => 'This examination has not started yet. Scheduled start: ' . $exam['scheduled_start']];
            }
            if ((int) ($nowCheck['after_end'] ?? 0) === 1) {
                return ['ok' => false, 'reason' => 'The deadline for this examination has passed.'];
            }
        }

        $attemptRow = Database::fetchOne(
            'SELECT COUNT(*) AS cnt FROM exam_attempt WHERE exam_id = ? AND exmne_id = ?',
            [$examId, $exmneId],
            'exam'
        );
        $attemptsUsed = (int) ($attemptRow['cnt'] ?? 0);
        $maxAttempts = max(1, (int) $exam['max_attempts']);

        if (!$activeSession && $attemptsUsed >= $maxAttempts) {
            return [
                'ok'            => false,
                'reason'        => 'You have already completed this examination.',
                'exam'          => $exam,
                'attempts_used' => $attemptsUsed,
            ];
        }

        return [
            'ok'            => true,
            'exam'          => $exam,
            'attempts_used' => $attemptsUsed,
        ];
    }

    /**
     * Start a new exam session or resume an existing in-progress session.
     * Auto-submits if an existing in-progress session has expired.
     *
     * @return array<string, mixed>
     */
    public static function startOrResumeSession(int $examId, int $exmneId, bool $bypassAssignment = false): array
    {
        $existing = Database::fetchOne(
            "SELECT *, TIMESTAMPDIFF(SECOND, NOW(), expires_at) AS remaining_seconds
             FROM exam_sessions
             WHERE exam_id = ? AND exmne_id = ? AND status = 'in_progress'
             ORDER BY id DESC LIMIT 1",
            [$examId, $exmneId],
            'exam'
        );

        if ($existing) {
            if ((int) $existing['remaining_seconds'] <= 0) {
                // Auto-submit expired session on the server
                $sub = self::submitSession((string) $existing['session_token'], $exmneId, true);
                return [
                    'expired' => true,
                    'session' => $sub,
                ];
            }

            Database::execute(
                'UPDATE exam_sessions SET last_heartbeat_at = NOW() WHERE id = ?',
                [(int) $existing['id']],
                'exam'
            );

            return [
                'expired' => false,
                'resumed' => true,
                'state'   => self::buildSessionState($existing),
            ];
        }

        $elig = self::validateEligibility($examId, $exmneId, $bypassAssignment);
        if (!$elig['ok']) {
            throw new RuntimeException($elig['reason'] ?? 'Not eligible to start this exam.');
        }
        $exam = $elig['exam'];

        $limit = (int) $exam['ex_questlimit_display'];
        $questions = Database::fetchAll(
            "SELECT eqt_id FROM exam_question_tbl WHERE exam_id = ? AND exam_status = 'active' ORDER BY eqt_id ASC",
            [$examId],
            'exam'
        );
        $qIds = array_map(static fn(array $r): int => (int) $r['eqt_id'], $questions);

        if ((int) $exam['shuffle_questions'] === 1) {
            shuffle($qIds);
        }
        if ($limit > 0 && count($qIds) > $limit) {
            $qIds = array_slice($qIds, 0, $limit);
        }

        if ($qIds === []) {
            throw new RuntimeException('No active questions found for this exam.');
        }

        $minutes = max(1, (int) $exam['ex_time_limit']);
        $token = bin2hex(random_bytes(32));
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;

        // Cap expires_at by scheduled_end if set
        $expiresExpr = "DATE_ADD(NOW(), INTERVAL ? MINUTE)";
        $params = [$examId, $exmneId, $token, json_encode($qIds), $minutes, $ip];
        if (!empty($exam['scheduled_end'])) {
            $expiresExpr = "LEAST(DATE_ADD(NOW(), INTERVAL ? MINUTE), ?)";
            $params = [$examId, $exmneId, $token, json_encode($qIds), $minutes, $exam['scheduled_end'], $ip];
        }

        $sessionId = (int) Database::insert(
            "INSERT INTO exam_sessions
                (exam_id, exmne_id, session_token, question_order, started_at, expires_at, last_heartbeat_at, status, ip_address)
             VALUES (?, ?, ?, ?, NOW(), {$expiresExpr}, NOW(), 'in_progress', ?)",
            $params,
            'exam'
        );

        Auth::logAudit('exam.session_start', 'exam_session', (string) $sessionId, [
            'exam_id'  => $examId,
            'exmne_id' => $exmneId,
            'q_count'  => count($qIds),
        ]);

        $sessionRow = Database::fetchOne(
            "SELECT *, TIMESTAMPDIFF(SECOND, NOW(), expires_at) AS remaining_seconds
             FROM exam_sessions WHERE id = ? LIMIT 1",
            [$sessionId],
            'exam'
        );

        return [
            'expired' => false,
            'resumed' => false,
            'state'   => self::buildSessionState($sessionRow),
        ];
    }

    /**
     * Build sanitized client payload for an active exam session (NO answer keys!).
     *
     * @param array<string, mixed> $session
     * @return array<string, mixed>
     */
    public static function buildSessionState(array $session): array
    {
        $examId = (int) $session['exam_id'];
        $sessionId = (int) $session['id'];
        $exam = self::getExamWithSettings($examId);

        $order = json_decode((string) ($session['question_order'] ?? '[]'), true);
        if (!is_array($order) || $order === []) {
            $rows = Database::fetchAll(
                "SELECT eqt_id FROM exam_question_tbl WHERE exam_id = ? AND exam_status = 'active' ORDER BY eqt_id ASC",
                [$examId],
                'exam'
            );
            $order = array_map(static fn(array $r): int => (int) $r['eqt_id'], $rows);
        }
        $order = array_values(array_map('intval', $order));

        $placeholders = implode(',', array_fill(0, count($order), '?'));
        $rawQuestions = Database::fetchAll(
            "SELECT q.eqt_id, q.exam_question, q.exam_ch1, q.exam_ch2, q.exam_ch3, q.exam_ch4,
                    COALESCE(m.question_type, 'single_mcq') AS question_type,
                    COALESCE(m.difficulty, 'medium') AS difficulty,
                    m.topic_tag,
                    COALESCE(m.marks, ?) AS marks,
                    COALESCE(m.negative_marks, ?) AS negative_marks,
                    m.options_json
             FROM exam_question_tbl q
             LEFT JOIN exam_questions_meta m ON m.eqt_id = q.eqt_id
             WHERE q.eqt_id IN ({$placeholders})",
            array_merge(
                [(float) ($exam['default_marks'] ?? 1.0), (float) ($exam['default_negative_marks'] ?? 0.0)],
                $order
            ),
            'exam'
        );

        $qMap = [];
        foreach ($rawQuestions as $q) {
            $qMap[(int) $q['eqt_id']] = $q;
        }

        $savedRows = Database::fetchAll(
            'SELECT quest_id, answer_text, marked_for_review FROM exam_session_answers WHERE session_id = ?',
            [$sessionId],
            'exam'
        );
        $savedMap = [];
        foreach ($savedRows as $sr) {
            $savedMap[(int) $sr['quest_id']] = [
                'answer' => $sr['answer_text'],
                'marked' => (int) $sr['marked_for_review'] === 1,
            ];
        }

        $questionsOut = [];
        foreach ($order as $idx => $qId) {
            if (!isset($qMap[$qId])) {
                continue;
            }
            $q = $qMap[$qId];
            $qType = (string) $q['question_type'];
            $extra = json_decode((string) ($q['options_json'] ?? '{}'), true);
            if (!is_array($extra)) {
                $extra = [];
            }

            $options = [];
            if ($qType === 'true_false') {
                $options = ['True', 'False'];
            } elseif (in_array($qType, ['single_mcq', 'multi_mcq'], true)) {
                if (!empty($extra['options']) && is_array($extra['options'])) {
                    $options = array_values(array_filter(array_map('strval', $extra['options']), static fn($v) => trim($v) !== ''));
                } else {
                    foreach (['exam_ch1', 'exam_ch2', 'exam_ch3', 'exam_ch4'] as $col) {
                        $val = trim((string) ($q[$col] ?? ''));
                        if ($val !== '') {
                            $options[] = $val;
                        }
                    }
                }
            }

            $saved = $savedMap[$qId] ?? ['answer' => null, 'marked' => false];

            $questionsOut[] = [
                'index'          => count($questionsOut),
                'eqt_id'         => $qId,
                'question'       => (string) $q['exam_question'],
                'question_type'  => $qType,
                'difficulty'     => (string) $q['difficulty'],
                'topic_tag'      => $q['topic_tag'],
                'marks'          => (float) $q['marks'],
                'negative_marks' => (int) ($exam['negative_marking_enabled'] ?? 0) === 1 ? (float) $q['negative_marks'] : 0.0,
                'options'        => $options,
                'saved_answer'   => $saved['answer'],
                'marked'         => $saved['marked'],
            ];
        }

        return [
            'session_id'        => $sessionId,
            'session_token'     => (string) $session['session_token'],
            'exam_id'           => $examId,
            'exam_title'        => (string) ($exam['ex_title'] ?? 'Examination'),
            'course_name'       => (string) ($exam['cou_name'] ?? 'General'),
            'time_limit_min'    => (int) ($exam['ex_time_limit'] ?? 0),
            'negative_marking'  => (int) ($exam['negative_marking_enabled'] ?? 0) === 1,
            'started_at'        => (string) $session['started_at'],
            'expires_at'        => (string) $session['expires_at'],
            'remaining_seconds' => max(0, (int) $session['remaining_seconds']),
            'tab_switches'      => (int) ($session['tab_switches'] ?? 0),
            'questions'         => $questionsOut,
        ];
    }

    /**
     * Save or update a single answer / mark-for-review state.
     *
     * @return array<string, mixed>
     */
    public static function saveAnswer(
        string $sessionToken,
        int $exmneId,
        int $questId,
        ?string $answerText,
        ?bool $markedForReview = null
    ): array {
        $session = Database::fetchOne(
            "SELECT id, exam_id, status, TIMESTAMPDIFF(SECOND, NOW(), expires_at) AS remaining_seconds
             FROM exam_sessions
             WHERE session_token = ? AND exmne_id = ?
             LIMIT 1",
            [$sessionToken, $exmneId],
            'exam'
        );

        if (!$session) {
            throw new RuntimeException('Exam session not found.');
        }

        if ($session['status'] !== 'in_progress') {
            return [
                'saved'     => false,
                'submitted' => true,
                'status'    => $session['status'],
            ];
        }

        if ((int) $session['remaining_seconds'] <= 0) {
            $sub = self::submitSession($sessionToken, $exmneId, true);
            return [
                'saved'     => false,
                'expired'   => true,
                'submitted' => true,
                'result'    => $sub,
            ];
        }

        $sessionId = (int) $session['id'];
        $cleanAnswer = $answerText !== null ? trim($answerText) : null;
        if ($cleanAnswer === '') {
            $cleanAnswer = null;
        }

        $existing = Database::fetchOne(
            'SELECT id, answer_text, marked_for_review FROM exam_session_answers WHERE session_id = ? AND quest_id = ? LIMIT 1',
            [$sessionId, $questId],
            'exam'
        );

        $markedInt = $markedForReview !== null
            ? ($markedForReview ? 1 : 0)
            : ($existing ? (int) $existing['marked_for_review'] : 0);

        if ($existing) {
            Database::execute(
                'UPDATE exam_session_answers
                 SET answer_text = ?, marked_for_review = ?, answered_at = IF(? IS NOT NULL, COALESCE(answered_at, NOW()), NULL), updated_at = NOW()
                 WHERE id = ?',
                [$cleanAnswer, $markedInt, $cleanAnswer, (int) $existing['id']],
                'exam'
            );
        } else {
            Database::insert(
                'INSERT INTO exam_session_answers (session_id, quest_id, answer_text, marked_for_review, answered_at)
                 VALUES (?, ?, ?, ?, IF(? IS NOT NULL, NOW(), NULL))',
                [$sessionId, $questId, $cleanAnswer, $markedInt, $cleanAnswer],
                'exam'
            );
        }

        Database::execute(
            'UPDATE exam_sessions SET last_heartbeat_at = NOW() WHERE id = ?',
            [$sessionId],
            'exam'
        );

        return [
            'saved'             => true,
            'quest_id'          => $questId,
            'marked'            => $markedInt === 1,
            'remaining_seconds' => max(0, (int) $session['remaining_seconds']),
        ];
    }

    /**
     * Record heartbeat and optional tab-switch increment; auto-submits if expired.
     *
     * @return array<string, mixed>
     */
    public static function recordHeartbeat(string $sessionToken, int $exmneId, int $tabSwitchDelta = 0): array
    {
        $session = Database::fetchOne(
            "SELECT id, status, TIMESTAMPDIFF(SECOND, NOW(), expires_at) AS remaining_seconds
             FROM exam_sessions
             WHERE session_token = ? AND exmne_id = ?
             LIMIT 1",
            [$sessionToken, $exmneId],
            'exam'
        );

        if (!$session) {
            throw new RuntimeException('Exam session not found.');
        }

        if ($session['status'] !== 'in_progress') {
            return [
                'status'            => $session['status'],
                'remaining_seconds' => 0,
                'submitted'         => true,
            ];
        }

        if ((int) $session['remaining_seconds'] <= 0) {
            $sub = self::submitSession($sessionToken, $exmneId, true);
            return [
                'status'            => 'expired',
                'remaining_seconds' => 0,
                'expired'           => true,
                'submitted'         => true,
                'result'            => $sub,
            ];
        }

        $delta = max(0, min(10, $tabSwitchDelta));
        Database::execute(
            'UPDATE exam_sessions SET last_heartbeat_at = NOW(), tab_switches = tab_switches + ? WHERE id = ?',
            [$delta, (int) $session['id']],
            'exam'
        );

        return [
            'status'            => 'in_progress',
            'remaining_seconds' => max(0, (int) $session['remaining_seconds']),
            'submitted'         => false,
        ];
    }

    /**
     * Atomically submit an exam session with row-level locking to prevent duplicate submissions.
     *
     * @return array<string, mixed>
     */
    public static function submitSession(string $sessionToken, int $exmneId, bool $isTimeout = false): array
    {
        $txResult = Database::transaction(static function (PDO $pdo) use ($sessionToken, $exmneId, $isTimeout): array {
            $stmt = $pdo->prepare(
                "SELECT *, TIMESTAMPDIFF(SECOND, started_at, NOW()) AS elapsed_seconds
                 FROM exam_sessions
                 WHERE session_token = ? AND exmne_id = ?
                 LIMIT 1 FOR UPDATE"
            );
            $stmt->execute([$sessionToken, $exmneId]);
            $session = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$session) {
                throw new RuntimeException('Exam session not found.');
            }

            $examId = (int) $session['exam_id'];
            $sessionId = (int) $session['id'];

            // Idempotent return if already submitted/expired (duplicate-submission prevention)
            if ($session['status'] !== 'in_progress') {
                return [
                    'already_submitted' => true,
                    'exam_id'           => $examId,
                    'session_id'        => $sessionId,
                    'status'            => $session['status'],
                ];
            }

            $finalStatus = $isTimeout ? 'expired' : 'submitted';
            $upd = $pdo->prepare(
                'UPDATE exam_sessions SET status = ?, submitted_at = NOW(), last_heartbeat_at = NOW() WHERE id = ?'
            );
            $upd->execute([$finalStatus, $sessionId]);

            // Fetch exam settings
            $exam = self::getExamWithSettings($examId);
            $negEnabled = (int) ($exam['negative_marking_enabled'] ?? 0) === 1;
            $defMarks = (float) ($exam['default_marks'] ?? 1.0);
            $defNeg = (float) ($exam['default_negative_marks'] ?? 0.0);
            $passPct = (float) ($exam['pass_percentage'] ?? 50.0);

            // Prevent duplicate exam_attempt for max_attempts = 1
            $maxAttempts = max(1, (int) ($exam['max_attempts'] ?? 1));
            $attStmt = $pdo->prepare('SELECT COUNT(*) FROM exam_attempt WHERE exam_id = ? AND exmne_id = ?');
            $attStmt->execute([$examId, $exmneId]);
            $existingAttempts = (int) $attStmt->fetchColumn();

            if ($existingAttempts < $maxAttempts) {
                $insAtt = $pdo->prepare("INSERT INTO exam_attempt (exmne_id, exam_id, examat_status) VALUES (?, ?, 'used')");
                $insAtt->execute([$exmneId, $examId]);
            }

            $order = json_decode((string) ($session['question_order'] ?? '[]'), true);
            if (!is_array($order) || $order === []) {
                $qStmt = $pdo->prepare("SELECT eqt_id FROM exam_question_tbl WHERE exam_id = ? AND exam_status = 'active'");
                $qStmt->execute([$examId]);
                $order = array_map('intval', $qStmt->fetchAll(PDO::FETCH_COLUMN));
            }
            $order = array_values(array_map('intval', $order));

            // Load draft answers
            $ansStmt = $pdo->prepare('SELECT quest_id, answer_text FROM exam_session_answers WHERE session_id = ?');
            $ansStmt->execute([$sessionId]);
            $draftMap = [];
            foreach ($ansStmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $draftMap[(int) $r['quest_id']] = $r['answer_text'];
            }

            // Load questions & meta
            $placeholders = implode(',', array_fill(0, count($order), '?'));
            $qDataStmt = $pdo->prepare(
                "SELECT q.eqt_id, q.exam_answer,
                        COALESCE(m.question_type, 'single_mcq') AS question_type,
                        COALESCE(m.marks, ?) AS marks,
                        COALESCE(m.negative_marks, ?) AS negative_marks,
                        m.options_json
                 FROM exam_question_tbl q
                 LEFT JOIN exam_questions_meta m ON m.eqt_id = q.eqt_id
                 WHERE q.eqt_id IN ({$placeholders})"
            );
            $qDataStmt->execute(array_merge([$defMarks, $defNeg], $order));
            $qMap = [];
            foreach ($qDataStmt->fetchAll(PDO::FETCH_ASSOC) as $qr) {
                $qMap[(int) $qr['eqt_id']] = $qr;
            }

            $insLegacyAns = $pdo->prepare(
                "INSERT INTO exam_answers (axmne_id, exam_id, quest_id, exans_answer, exans_status)
                 VALUES (?, ?, ?, ?, 'new')"
            );
            $upsertEval = $pdo->prepare(
                "INSERT INTO exam_answer_evaluations
                    (session_id, exam_id, exmne_id, quest_id, marks_awarded, max_marks, is_correct, evaluation_status, evaluated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, IF(? = 'auto', NOW(), NULL))
                 ON DUPLICATE KEY UPDATE
                    session_id = VALUES(session_id),
                    marks_awarded = VALUES(marks_awarded),
                    max_marks = VALUES(max_marks),
                    is_correct = VALUES(is_correct),
                    evaluation_status = VALUES(evaluation_status),
                    evaluated_at = VALUES(evaluated_at)"
            );

            $totalQ = count($order);
            $answeredCount = 0;
            $correctCount = 0;
            $incorrectCount = 0;
            $unansweredCount = 0;
            $pendingCount = 0;
            $totalMarks = 0.0;
            $obtainedMarks = 0.0;

            foreach ($order as $qId) {
                if (!isset($qMap[$qId])) {
                    continue;
                }
                $q = $qMap[$qId];
                $qType = (string) $q['question_type'];
                $maxMarks = (float) $q['marks'];
                $negMarks = $negEnabled ? (float) $q['negative_marks'] : 0.0;
                $totalMarks += $maxMarks;

                $userAns = isset($draftMap[$qId]) ? trim((string) $draftMap[$qId]) : '';
                if ($userAns !== '') {
                    $answeredCount++;
                    // Write to legacy exam_answers (truncate safely to 1000 chars for varchar(1000))
                    $insLegacyAns->execute([$exmneId, $examId, $qId, mb_substr($userAns, 0, 1000)]);
                } else {
                    $unansweredCount++;
                }

                $eval = self::evaluateQuestion($qType, $userAns, (string) $q['exam_answer'], $q['options_json'], $maxMarks, $negMarks);

                if ($eval['status'] === 'pending') {
                    $pendingCount++;
                } elseif ($eval['is_correct'] === 1) {
                    $correctCount++;
                } elseif ($eval['is_correct'] === 0) {
                    $incorrectCount++;
                }

                $obtainedMarks += $eval['marks_awarded'];

                $upsertEval->execute([
                    $sessionId,
                    $examId,
                    $exmneId,
                    $qId,
                    $eval['marks_awarded'],
                    $maxMarks,
                    $eval['is_correct'],
                    $eval['status'],
                    $eval['status'],
                ]);
            }

            $pct = $totalMarks > 0 ? round(($obtainedMarks / $totalMarks) * 100, 2) : 0.0;
            $passed = ($pct >= $passPct && $pendingCount === 0) ? 1 : 0;
            $timeLimitSec = max(1, (int) ($exam['ex_time_limit'] ?? 10)) * 60;
            $elapsed = max(0, min($timeLimitSec, (int) $session['elapsed_seconds']));

            $upsertSummary = $pdo->prepare(
                "INSERT INTO exam_results_summary
                    (session_id, exam_id, exmne_id, total_questions, answered_count, correct_count, incorrect_count,
                     unanswered_count, pending_eval_count, total_marks, obtained_marks, percentage, time_taken_seconds, passed, evaluated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                 ON DUPLICATE KEY UPDATE
                    session_id = VALUES(session_id),
                    total_questions = VALUES(total_questions),
                    answered_count = VALUES(answered_count),
                    correct_count = VALUES(correct_count),
                    incorrect_count = VALUES(incorrect_count),
                    unanswered_count = VALUES(unanswered_count),
                    pending_eval_count = VALUES(pending_eval_count),
                    total_marks = VALUES(total_marks),
                    obtained_marks = VALUES(obtained_marks),
                    percentage = VALUES(percentage),
                    time_taken_seconds = VALUES(time_taken_seconds),
                    passed = VALUES(passed),
                    evaluated_at = NOW()"
            );
            $upsertSummary->execute([
                $sessionId,
                $examId,
                $exmneId,
                $totalQ,
                $answeredCount,
                $correctCount,
                $incorrectCount,
                $unansweredCount,
                $pendingCount,
                $totalMarks,
                $obtainedMarks,
                $pct,
                $elapsed,
                $passed,
            ]);

            return [
                'already_submitted' => false,
                'exam_id'           => $examId,
                'session_id'        => $sessionId,
                'status'            => $finalStatus,
            ];
        }, 'exam');

        if (empty($txResult['already_submitted'])) {
            Auth::logAudit(
                $isTimeout ? 'exam.timeout_submitted' : 'exam.submitted',
                'exam_session',
                (string) $txResult['session_id'],
                ['exam_id' => $txResult['exam_id'], 'exmne_id' => $exmneId]
            );
        }

        return $txResult;
    }

    /**
     * Evaluate a single question answer.
     *
     * @return array{marks_awarded: float, is_correct: ?int, status: string}
     */
    public static function evaluateQuestion(
        string $qType,
        string $userAnswer,
        string $correctAnswer,
        ?string $optionsJson,
        float $maxMarks,
        float $negMarks
    ): array {
        if ($userAnswer === '') {
            return ['marks_awarded' => 0.0, 'is_correct' => null, 'status' => 'auto'];
        }

        if (in_array($qType, ['short_answer', 'descriptive', 'voice_recording'], true)) {
            return ['marks_awarded' => 0.0, 'is_correct' => null, 'status' => 'pending'];
        }

        if ($qType === 'multi_mcq') {
            $userSet = self::normalizeMultiSet($userAnswer);
            $extra = json_decode((string) $optionsJson, true);
            $rawCorrect = (!empty($extra['correct_answers']) && is_array($extra['correct_answers']))
                ? $extra['correct_answers']
                : $correctAnswer;
            $correctSet = self::normalizeMultiSet($rawCorrect);

            if ($userSet !== [] && $userSet === $correctSet) {
                return ['marks_awarded' => $maxMarks, 'is_correct' => 1, 'status' => 'auto'];
            }
            return ['marks_awarded' => -$negMarks, 'is_correct' => 0, 'status' => 'auto'];
        }

        if ($qType === 'fill_blank') {
            $normUser = mb_strtolower(trim($userAnswer));
            $accepted = [mb_strtolower(trim($correctAnswer))];
            $extra = json_decode((string) $optionsJson, true);
            if (!empty($extra['accepted_answers']) && is_array($extra['accepted_answers'])) {
                foreach ($extra['accepted_answers'] as $acc) {
                    $t = mb_strtolower(trim((string) $acc));
                    if ($t !== '') {
                        $accepted[] = $t;
                    }
                }
            }
            if (in_array($normUser, array_filter($accepted), true)) {
                return ['marks_awarded' => $maxMarks, 'is_correct' => 1, 'status' => 'auto'];
            }
            return ['marks_awarded' => -$negMarks, 'is_correct' => 0, 'status' => 'auto'];
        }

        // single_mcq and true_false
        $isCorrect = mb_strtolower(trim($userAnswer)) === mb_strtolower(trim($correctAnswer));
        return [
            'marks_awarded' => $isCorrect ? $maxMarks : -$negMarks,
            'is_correct'    => $isCorrect ? 1 : 0,
            'status'        => 'auto',
        ];
    }

    /**
     * Normalize a multi-choice answer (JSON array or comma-separated) into a sorted unique lowercase array.
     *
     * @param string|array<int, mixed> $val
     * @return array<int, string>
     */
    private static function normalizeMultiSet($val): array
    {
        if (is_string($val)) {
            $decoded = json_decode($val, true);
            if (is_array($decoded)) {
                $val = $decoded;
            } else {
                $val = array_map('trim', explode(',', $val));
            }
        }
        if (!is_array($val)) {
            return [];
        }
        $clean = [];
        foreach ($val as $item) {
            $s = mb_strtolower(trim((string) $item));
            if ($s !== '') {
                $clean[$s] = $s;
            }
        }
        sort($clean);
        return array_values($clean);
    }

    /**
     * Recalculate summary after manual descriptive/short-answer grading.
     */
    public static function recalculateSummary(int $examId, int $exmneId): void
    {
        $exam = self::getExamWithSettings($examId);
        $passPct = (float) ($exam['pass_percentage'] ?? 50.0);

        $evals = Database::fetchAll(
            'SELECT marks_awarded, max_marks, is_correct, evaluation_status
             FROM exam_answer_evaluations
             WHERE exam_id = ? AND exmne_id = ?',
            [$examId, $exmneId],
            'exam'
        );

        if ($evals === []) {
            return;
        }

        $totalQ = count($evals);
        $correct = 0;
        $incorrect = 0;
        $unanswered = 0;
        $pending = 0;
        $totalMarks = 0.0;
        $obtained = 0.0;

        foreach ($evals as $ev) {
            $totalMarks += (float) $ev['max_marks'];
            $obtained += (float) $ev['marks_awarded'];
            if ($ev['evaluation_status'] === 'pending') {
                $pending++;
            } elseif ($ev['is_correct'] === 1 || $ev['is_correct'] === '1') {
                $correct++;
            } elseif ($ev['is_correct'] === 0 || $ev['is_correct'] === '0') {
                $incorrect++;
            } else {
                $unanswered++;
            }
        }

        $answered = $totalQ - $unanswered;
        $pct = $totalMarks > 0 ? round(($obtained / $totalMarks) * 100, 2) : 0.0;
        $passed = ($pct >= $passPct && $pending === 0) ? 1 : 0;

        Database::execute(
            "UPDATE exam_results_summary
             SET total_questions = ?, answered_count = ?, correct_count = ?, incorrect_count = ?,
                 unanswered_count = ?, pending_eval_count = ?, total_marks = ?, obtained_marks = ?,
                 percentage = ?, passed = ?, evaluated_at = NOW()
             WHERE exam_id = ? AND exmne_id = ?",
            [$totalQ, $answered, $correct, $incorrect, $unanswered, $pending, $totalMarks, $obtained, $pct, $passed, $examId, $exmneId],
            'exam'
        );
    }

    /**
     * Build the result payload for an examinee's completed exam, strictly enforcing result-release gating.
     *
     * @return array<string, mixed>
     */
    public static function getResultPayload(int $examId, int $exmneId, bool $bypassReleaseGate = false): array
    {
        $exam = self::getExamWithSettings($examId);
        if (!$exam) {
            throw new RuntimeException('Examination not found.');
        }

        $attempt = Database::fetchOne(
            'SELECT examat_id FROM exam_attempt WHERE exam_id = ? AND exmne_id = ? ORDER BY examat_id DESC LIMIT 1',
            [$examId, $exmneId],
            'exam'
        );
        if (!$attempt) {
            throw new RuntimeException('No completed attempt found for this examination.');
        }

        $summary = Database::fetchOne(
            'SELECT * FROM exam_results_summary WHERE exam_id = ? AND exmne_id = ? LIMIT 1',
            [$examId, $exmneId],
            'exam'
        );

        // Check if result release is gated
        $resultsReleased = true;
        if (!$bypassReleaseGate) {
            if ((int) $exam['results_published'] !== 1) {
                $resultsReleased = false;
            } elseif (!empty($exam['result_release_at'])) {
                $gate = Database::fetchOne(
                    'SELECT CASE WHEN NOW() >= ? THEN 1 ELSE 0 END AS released',
                    [$exam['result_release_at']],
                    'exam'
                );
                if ((int) ($gate['released'] ?? 0) !== 1) {
                    $resultsReleased = false;
                }
            }
        }

        if (!$resultsReleased) {
            return [
                'results_released'  => false,
                'result_release_at' => $exam['result_release_at'],
                'exam_id'           => $examId,
                'exam_title'        => (string) $exam['ex_title'],
                'course_name'       => (string) ($exam['cou_name'] ?? 'General'),
                'answered_count'    => $summary ? (int) $summary['answered_count'] : null,
                'unanswered_count'  => $summary ? (int) $summary['unanswered_count'] : null,
                'total_questions'   => $summary ? (int) $summary['total_questions'] : (int) $exam['ex_questlimit_display'],
                'time_taken_seconds'=> $summary ? (int) $summary['time_taken_seconds'] : null,
            ];
        }

        // Full result breakdown (supports both new exam_results_summary & legacy exam_answers!)
        $questions = [];
        $topicStats = [];

        if ($summary && !empty($summary['session_id'])) {
            $sessionId = (int) $summary['session_id'];
            $rows = Database::fetchAll(
                "SELECT q.eqt_id, q.exam_question, q.exam_answer,
                        COALESCE(m.question_type, 'single_mcq') AS question_type,
                        COALESCE(m.topic_tag, 'General') AS topic_tag,
                        m.explanation,
                        sa.answer_text AS user_answer,
                        ev.marks_awarded, ev.max_marks, ev.is_correct, ev.evaluation_status, ev.feedback
                 FROM exam_answer_evaluations ev
                 INNER JOIN exam_question_tbl q ON q.eqt_id = ev.quest_id
                 LEFT JOIN exam_questions_meta m ON m.eqt_id = q.eqt_id
                 LEFT JOIN exam_session_answers sa ON sa.session_id = ? AND sa.quest_id = q.eqt_id
                 WHERE ev.exam_id = ? AND ev.exmne_id = ?
                 ORDER BY ev.id ASC",
                [$sessionId, $examId, $exmneId],
                'exam'
            );
        } else {
            // Historical legacy attempt fallback
            $rows = Database::fetchAll(
                "SELECT q.eqt_id, q.exam_question, q.exam_answer,
                        COALESCE(m.question_type, 'single_mcq') AS question_type,
                        COALESCE(m.topic_tag, 'General') AS topic_tag,
                        m.explanation,
                        ans.exans_answer AS user_answer,
                        CASE WHEN LOWER(TRIM(ans.exans_answer)) = LOWER(TRIM(q.exam_answer)) THEN 1 ELSE 0 END AS is_correct,
                        CASE WHEN LOWER(TRIM(ans.exans_answer)) = LOWER(TRIM(q.exam_answer)) THEN 1.00 ELSE 0.00 END AS marks_awarded,
                        1.00 AS max_marks,
                        'auto' AS evaluation_status,
                        NULL AS feedback
                 FROM exam_answers ans
                 INNER JOIN exam_question_tbl q ON q.eqt_id = ans.quest_id
                 LEFT JOIN exam_questions_meta m ON m.eqt_id = q.eqt_id
                 WHERE ans.axmne_id = ? AND ans.exam_id = ?
                 ORDER BY ans.exans_id ASC",
                [$exmneId, $examId],
                'exam'
            );
        }

        $calcTotalQ = count($rows);
        $calcCorrect = 0;
        $calcIncorrect = 0;
        $calcUnanswered = 0;
        $calcPending = 0;
        $calcTotalMarks = 0.0;
        $calcObtained = 0.0;

        foreach ($rows as $r) {
            $topic = trim((string) ($r['topic_tag'] ?: 'General'));
            if (!isset($topicStats[$topic])) {
                $topicStats[$topic] = ['topic' => $topic, 'total' => 0, 'correct' => 0, 'marks' => 0.0, 'max_marks' => 0.0];
            }
            $topicStats[$topic]['total']++;
            $topicStats[$topic]['max_marks'] += (float) $r['max_marks'];
            $topicStats[$topic]['marks'] += (float) $r['marks_awarded'];

            $calcTotalMarks += (float) $r['max_marks'];
            $calcObtained += (float) $r['marks_awarded'];

            $userAns = trim((string) ($r['user_answer'] ?? ''));
            if ($r['evaluation_status'] === 'pending') {
                $calcPending++;
            } elseif ($userAns === '') {
                $calcUnanswered++;
            } elseif ((int) $r['is_correct'] === 1) {
                $calcCorrect++;
                $topicStats[$topic]['correct']++;
            } else {
                $calcIncorrect++;
            }

            $questions[] = [
                'eqt_id'            => (int) $r['eqt_id'],
                'question'          => (string) $r['exam_question'],
                'question_type'     => (string) $r['question_type'],
                'topic_tag'         => $topic,
                'user_answer'       => $userAns !== '' ? $userAns : null,
                'correct_answer'    => (string) $r['exam_answer'],
                'is_correct'        => $r['is_correct'] !== null ? (int) $r['is_correct'] === 1 : null,
                'marks_awarded'     => (float) $r['marks_awarded'],
                'max_marks'         => (float) $r['max_marks'],
                'evaluation_status' => (string) $r['evaluation_status'],
                'feedback'          => $r['feedback'],
                'explanation'       => $r['explanation'],
            ];
        }

        $totalQ = $summary ? (int) $summary['total_questions'] : max($calcTotalQ, (int) $exam['ex_questlimit_display']);
        $correct = $summary ? (int) $summary['correct_count'] : $calcCorrect;
        $incorrect = $summary ? (int) $summary['incorrect_count'] : $calcIncorrect;
        $unanswered = $summary ? (int) $summary['unanswered_count'] : max(0, $totalQ - $calcCorrect - $calcIncorrect);
        $pending = $summary ? (int) $summary['pending_eval_count'] : $calcPending;
        $totalMarks = $summary ? (float) $summary['total_marks'] : max(1.0, (float) $totalQ);
        $obtainedMarks = $summary ? (float) $summary['obtained_marks'] : $calcObtained;
        $pct = $summary ? (float) $summary['percentage'] : ($totalMarks > 0 ? round(($obtainedMarks / $totalMarks) * 100, 2) : 0.0);

        // History comparison for this examinee across recent completed exams
        $history = Database::fetchAll(
            "SELECT ea.exam_id, e.ex_title,
                    COALESCE(ers.percentage,
                        ROUND((
                            (SELECT COUNT(*) FROM exam_answers a INNER JOIN exam_question_tbl q ON q.eqt_id = a.quest_id
                             WHERE a.axmne_id = ea.exmne_id AND a.exam_id = ea.exam_id AND LOWER(TRIM(a.exans_answer)) = LOWER(TRIM(q.exam_answer)))
                            / GREATEST(1, e.ex_questlimit_display)
                        ) * 100, 2)
                    ) AS percentage
             FROM exam_attempt ea
             INNER JOIN exam_tbl e ON e.ex_id = ea.exam_id
             LEFT JOIN exam_results_summary ers ON ers.exam_id = ea.exam_id AND ers.exmne_id = ea.exmne_id
             WHERE ea.exmne_id = ?
             ORDER BY ea.examat_id DESC
             LIMIT 6",
            [$exmneId],
            'exam'
        );

        return [
            'results_released'   => true,
            'exam_id'            => $examId,
            'exam_title'         => (string) $exam['ex_title'],
            'course_name'        => (string) ($exam['cou_name'] ?? 'General'),
            'total_questions'    => $totalQ,
            'answered_count'     => $totalQ - $unanswered,
            'correct_count'      => $correct,
            'incorrect_count'    => $incorrect,
            'unanswered_count'   => $unanswered,
            'pending_eval_count' => $pending,
            'total_marks'        => $totalMarks,
            'obtained_marks'     => $obtainedMarks,
            'percentage'         => $pct,
            'pass_percentage'    => (float) $exam['pass_percentage'],
            'passed'             => $pct >= (float) $exam['pass_percentage'] && $pending === 0,
            'time_taken_seconds' => $summary ? (int) $summary['time_taken_seconds'] : null,
            'topic_performance'  => array_values($topicStats),
            'history'            => $history,
            'questions'          => $questions,
        ];
    }
}
