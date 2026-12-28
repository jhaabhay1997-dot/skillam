<?php
/**
 * Test Portal API
 *
 * Handles exam listing, session start/resume, auto-save, heartbeat/timer sync,
 * atomic submission, result retrieval (with release-time gating), and feedback.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';
require_once CORE_PATH . '/ExamEngine.php';

if (!Auth::check()) {
    Response::error('Authentication required.', 401);
}

$role = Auth::role() ?? ROLE_STUDENT;
if (!in_array($role, [ROLE_ADMIN, ROLE_EMPLOYEE, ROLE_STUDENT], true)) {
    Response::error('Forbidden.', 403);
}

$exmneId = ExamEngine::resolveExamineeId();
$user = Auth::user() ?? [];

// Allow staff/admin previewing the test portal by provisioning/finding a staff examinee record
if ($exmneId === null && in_array($role, [ROLE_ADMIN, ROLE_EMPLOYEE], true)) {
    $staffEmail = trim((string) ($user['email'] ?? ''));
    if ($staffEmail === '') {
        $staffEmail = 'staff_' . (int) ($user['id'] ?? 0) . '@skillam.local';
    }
    $existing = Database::fetchOne(
        'SELECT exmne_id FROM examinee_tbl WHERE exmne_email = ? LIMIT 1',
        [$staffEmail],
        'exam'
    );
    if ($existing) {
        $exmneId = (int) $existing['exmne_id'];
    } else {
        $exmneId = (int) Database::insert(
            "INSERT INTO examinee_tbl
                (exmne_fullname, exmne_course, exmne_gender, exmne_birthdate, exmne_year_level, exmne_email, exmne_password, exmne_status)
             VALUES (?, '0', 'other', '2000-01-01', '1', ?, ?, 'active')",
            [
                (string) ($user['name'] ?? 'Staff Preview'),
                $staffEmail,
                password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT),
            ],
            'exam'
        );
    }
    $_SESSION['_skillam_user']['exmne_id'] = $exmneId;
}

if ($exmneId === null) {
    Response::error('Examinee profile not linked to this account.', 400);
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    if ($method === 'GET') {
        $action = (string) ($_GET['action'] ?? 'list');

        if ($action === 'list') {
            $inProgress = Database::fetchAll(
                "SELECT es.id, es.exam_id, es.started_at, es.expires_at,
                        TIMESTAMPDIFF(SECOND, NOW(), es.expires_at) AS remaining_seconds,
                        e.ex_title, e.ex_time_limit, e.ex_questlimit_display, c.cou_name
                 FROM exam_sessions es
                 INNER JOIN exam_tbl e ON e.ex_id = es.exam_id
                 LEFT JOIN course_tbl c ON c.cou_id = e.cou_id
                 WHERE es.exmne_id = ? AND es.status = 'in_progress' AND es.expires_at > NOW()
                 ORDER BY es.id DESC",
                [$exmneId],
                'exam'
            );

            $isStudent = ($role === ROLE_STUDENT);
            $assignJoin = $isStudent
                ? 'INNER JOIN exam_assignments asg ON asg.exam_id = e.ex_id AND asg.exmne_id = ?'
                : '';
            $availParams = $isStudent ? [$exmneId, $exmneId] : [$exmneId];

            $available = Database::fetchAll(
                "SELECT e.ex_id, e.cou_id, e.ex_title, e.ex_time_limit, e.ex_questlimit_display, e.ex_description,
                        c.cou_name,
                        COALESCE(s.is_published, 1) AS is_published,
                        s.scheduled_start, s.scheduled_end,
                        COALESCE(s.negative_marking_enabled, 0) AS negative_marking_enabled,
                        COALESCE(s.default_marks, 1.00) AS default_marks,
                        COALESCE(s.default_negative_marks, 0.00) AS default_negative_marks,
                        COALESCE(s.max_attempts, 1) AS max_attempts,
                        (SELECT COUNT(*) FROM exam_question_tbl q WHERE q.exam_id = e.ex_id AND q.exam_status = 'active') AS active_questions,
                        (SELECT COUNT(*) FROM exam_attempt ea WHERE ea.exam_id = e.ex_id AND ea.exmne_id = ?) AS attempts_used,
                        CASE
                            WHEN s.scheduled_start IS NOT NULL AND NOW() < s.scheduled_start THEN 'upcoming'
                            WHEN s.scheduled_end IS NOT NULL AND NOW() > s.scheduled_end THEN 'closed'
                            ELSE 'open'
                        END AS schedule_state
                 FROM exam_tbl e
                 {$assignJoin}
                 LEFT JOIN course_tbl c ON c.cou_id = e.cou_id
                 LEFT JOIN exam_settings s ON s.exam_id = e.ex_id
                 WHERE COALESCE(s.is_published, 1) = 1
                 HAVING active_questions > 0 AND attempts_used < max_attempts
                 ORDER BY e.ex_id DESC",
                $availParams,
                'exam'
            );

            $completed = Database::fetchAll(
                "SELECT ea.examat_id, ea.exam_id, e.ex_title, e.ex_time_limit, e.ex_questlimit_display,
                        c.cou_name,
                        COALESCE(s.results_published, 1) AS results_published,
                        s.result_release_at,
                        CASE
                            WHEN COALESCE(s.results_published, 1) = 0 THEN 0
                            WHEN s.result_release_at IS NOT NULL AND NOW() < s.result_release_at THEN 0
                            ELSE 1
                        END AS results_released,
                        ers.percentage, ers.obtained_marks, ers.total_marks, ers.passed, ers.pending_eval_count
                 FROM exam_attempt ea
                 INNER JOIN exam_tbl e ON e.ex_id = ea.exam_id
                 LEFT JOIN course_tbl c ON c.cou_id = e.cou_id
                 LEFT JOIN exam_settings s ON s.exam_id = e.ex_id
                 LEFT JOIN exam_results_summary ers ON ers.exam_id = ea.exam_id AND ers.exmne_id = ea.exmne_id
                 WHERE ea.exmne_id = ?
                 ORDER BY ea.examat_id DESC",
                [$exmneId],
                'exam'
            );

            // Hide scores in completed list if results are not yet released
            foreach ($completed as &$comp) {
                if ((int) $comp['results_released'] !== 1) {
                    $comp['percentage'] = null;
                    $comp['obtained_marks'] = null;
                    $comp['total_marks'] = null;
                    $comp['passed'] = null;
                }
            }
            unset($comp);

            Response::success([
                'exmne_id'    => $exmneId,
                'in_progress' => $inProgress,
                'available'   => $available,
                'completed'   => $completed,
            ]);
        }

        if ($action === 'result') {
            $examId = (int) ($_GET['exam_id'] ?? 0);
            if ($examId <= 0) {
                Response::error('Invalid exam_id.', 400);
            }
            $payload = ExamEngine::getResultPayload($examId, $exmneId, false);
            Response::success($payload);
        }

        Response::error('Unsupported GET action.', 400);
    }

    if ($method === 'POST') {
        $input = api_input();
        api_verify_csrf($input);
        $action = (string) ($input['action'] ?? '');

        if ($action === 'start') {
            $examId = (int) ($input['exam_id'] ?? 0);
            if ($examId <= 0) {
                Response::error('Invalid exam_id.', 400);
            }
            $isStaffPreview = in_array($role, [ROLE_ADMIN, ROLE_EMPLOYEE], true);
            $res = ExamEngine::startOrResumeSession($examId, $exmneId, $isStaffPreview);
            Response::success($res);
        }

        if ($action === 'save') {
            $token = trim((string) ($input['session_token'] ?? ''));
            $questId = (int) ($input['quest_id'] ?? 0);
            if ($token === '' || $questId <= 0) {
                Response::error('Missing session_token or quest_id.', 400);
            }
            $answerText = array_key_exists('answer_text', $input)
                ? (is_array($input['answer_text']) ? json_encode($input['answer_text']) : (string) $input['answer_text'])
                : null;
            $marked = array_key_exists('marked_for_review', $input)
                ? (bool) $input['marked_for_review']
                : null;

            $res = ExamEngine::saveAnswer($token, $exmneId, $questId, $answerText, $marked);
            Response::success($res);
        }

        if ($action === 'upload_audio') {
            $token = trim((string) ($_POST['session_token'] ?? ''));
            $questId = (int) ($_POST['quest_id'] ?? 0);
            if ($token === '' || $questId <= 0) {
                Response::error('Missing session_token or quest_id.', 400);
            }
            if (empty($_FILES['audio']) || ($_FILES['audio']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                Response::error('No valid audio file uploaded.', 400);
            }

            $file = $_FILES['audio'];
            if ((int) ($file['size'] ?? 0) > 15 * 1024 * 1024) {
                Response::error('Audio recording exceeds maximum size of 15 MB.', 400);
            }

            $origName = (string) ($file['name'] ?? 'recording.webm');
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            $allowedExts = ['webm', 'ogg', 'mp3', 'wav', 'm4a', 'mp4'];
            if (!in_array($ext, $allowedExts, true)) {
                $ext = 'webm';
            }

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = (string) $finfo->file((string) $file['tmp_name']);
            if (strpos($mime, 'audio/') !== 0 && $mime !== 'video/webm' && $mime !== 'application/ogg') {
                Response::error('Unsupported audio file type.', 400);
            }

            $relDir = 'uploads/exam_audio';
            $absDir = ROOT_PATH . '/' . $relDir;
            if (!is_dir($absDir) && !mkdir($absDir, 0755, true) && !is_dir($absDir)) {
                Response::error('Unable to create audio upload directory.', 500);
            }

            $filename = sprintf('rec_%d_%d_%d_%s.%s', $exmneId, $questId, time(), bin2hex(random_bytes(4)), $ext);
            $destPath = $absDir . '/' . $filename;
            if (!move_uploaded_file((string) $file['tmp_name'], $destPath)) {
                Response::error('Failed to store uploaded audio.', 500);
            }

            $relPath = $relDir . '/' . $filename;
            $saved = ExamEngine::saveAnswer($token, $exmneId, $questId, $relPath, null);
            Response::success(['file_path' => $relPath, 'saved' => $saved], 'Audio recording saved.');
        }

        if ($action === 'heartbeat') {
            $token = trim((string) ($input['session_token'] ?? ''));
            $tabDelta = (int) ($input['tab_switch_delta'] ?? 0);
            if ($token === '') {
                Response::error('Missing session_token.', 400);
            }
            $res = ExamEngine::recordHeartbeat($token, $exmneId, $tabDelta);
            Response::success($res);
        }

        if ($action === 'submit') {
            $token = trim((string) ($input['session_token'] ?? ''));
            $isTimeout = !empty($input['is_timeout']);
            if ($token === '') {
                Response::error('Missing session_token.', 400);
            }
            $res = ExamEngine::submitSession($token, $exmneId, $isTimeout);
            Response::success($res);
        }

        if ($action === 'feedback') {
            $feedbackText = trim((string) ($input['feedback'] ?? ''));
            if ($feedbackText === '') {
                Response::error('Please enter your feedback before submitting.', 400);
            }
            $asName = (string) ($user['name'] ?? 'Student');
            Database::insert(
                'INSERT INTO feedbacks_tbl (exmne_id, fb_exmne_as, fb_feedbacks, fb_date) VALUES (?, ?, ?, ?)',
                [$exmneId, mb_substr($asName, 0, 200), mb_substr($feedbackText, 0, 1000), date('Y-m-d H:i:s')],
                'exam'
            );
            Response::success(['saved' => true], 'Thank you for your feedback!');
        }

        Response::error('Unsupported POST action.', 400);
    }

    Response::error('Method not allowed.', 405);
} catch (RuntimeException $e) {
    Response::error($e->getMessage(), 400);
} catch (Throwable $e) {
    Response::error(APP_DEBUG ? $e->getMessage() : 'An unexpected error occurred.', 500);
}
