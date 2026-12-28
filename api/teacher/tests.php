<?php
/**
 * Teacher Tests & Student Performance Analytics API
 * - Performance charts & analytics strictly scoped to students in teacher's assigned batches.
 * - Test & question creation gated by `$ctx['can_create_tests']`.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';
require_once BASE_PATH . '/portal/teacher/_context.php';

Auth::requireApiAuth([ROLE_ADMIN, ROLE_EMPLOYEE]);
$ctx = teacher_resolve_context();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $action = (string) ($_GET['action'] ?? 'overview');

    if ($action === 'questions') {
        $examId = (int) ($_GET['exam_id'] ?? 0);
        if ($examId <= 0) {
            Response::error('Invalid exam_id.', 422);
        }
        $questions = Database::fetchAll(
            "SELECT q.eqt_id, q.exam_id, q.exam_question, q.exam_ch1, q.exam_ch2, q.exam_ch3, q.exam_ch4,
                    q.exam_answer, q.exam_status,
                    COALESCE(m.question_type, 'single_mcq') AS question_type,
                    COALESCE(m.marks, 1.00) AS marks
             FROM exam_question_tbl q
             LEFT JOIN exam_questions_meta m ON m.eqt_id = q.eqt_id
             WHERE q.exam_id = ?
             ORDER BY q.eqt_id DESC",
            [$examId],
            'exam'
        );
        Response::success(['questions' => $questions]);
    }

    // 1. Batch-wise performance metrics (Attendance %, Assignment Avg %, Exam Avg %)
    $batchAnalytics = [];
    $studentExmneMap = []; // student_data_id => examinee_id
    if ($ctx['student_ids'] !== []) {
        $sph = implode(',', array_fill(0, count($ctx['student_ids']), '?'));
        $links = Database::fetchAll(
            "SELECT student_data_id, examinee_id FROM student_auth WHERE student_data_id IN ({$sph}) AND examinee_id IS NOT NULL",
            $ctx['student_ids'],
            'admission'
        );
        foreach ($links as $lnk) {
            $studentExmneMap[(int) $lnk['student_data_id']] = (int) $lnk['examinee_id'];
        }
    }

    $allExmneIds = array_values(array_unique(array_values($studentExmneMap)));
    $examResultsByExmne = [];
    if ($allExmneIds !== []) {
        $eph = implode(',', array_fill(0, count($allExmneIds), '?'));
        $ersRows = Database::fetchAll(
            "SELECT ers.exmne_id, ers.exam_id, ers.percentage, ers.passed, ers.obtained_marks, ers.total_marks,
                    e.ex_title
             FROM exam_results_summary ers
             INNER JOIN exam_tbl e ON e.ex_id = ers.exam_id
             WHERE ers.exmne_id IN ({$eph})
             ORDER BY ers.evaluated_at DESC",
            $allExmneIds,
            'exam'
        );
        foreach ($ersRows as $r) {
            $examResultsByExmne[(int) $r['exmne_id']][] = $r;
        }
    }

    $buckets = ['0-39%' => 0, '40-59%' => 0, '60-79%' => 0, '80-100%' => 0];
    $studentPerfRows = [];

    foreach ($ctx['batches'] as $b) {
        $bid = (int) $b['id'];

        $att = Database::fetchOne(
            "SELECT COUNT(*) AS tot, SUM(status IN ('present','late')) AS pres FROM attendance WHERE batch_id = ?",
            [$bid],
            'admission'
        );
        $attPct = ((int) ($att['tot'] ?? 0)) > 0
            ? round(((int) $att['pres'] / (int) $att['tot']) * 100, 1)
            : 0.0;

        $asgn = Database::fetchOne(
            "SELECT ROUND(AVG(CASE WHEN s.status = 'graded' AND a.max_marks > 0 THEN (s.marks_obtained / a.max_marks) * 100 END), 1) AS avg_pct
             FROM assignment_submissions s
             INNER JOIN assignments a ON a.id = s.assignment_id
             WHERE a.batch_id = ?",
            [$bid],
            'admission'
        );
        $asgnPct = $asgn && $asgn['avg_pct'] !== null ? (float) $asgn['avg_pct'] : 0.0;

        $batchStudents = Database::fetchAll(
            "SELECT st.id, st.user_id, CONCAT_WS(' ', st.first_name, st.last_name) AS student_name
             FROM batch_students bs
             INNER JOIN users st ON st.id = bs.student_id
             WHERE bs.batch_id = ? AND bs.status = 'active'",
            [$bid],
            'admission'
        );

        $batchExamPcts = [];
        foreach ($batchStudents as $bs) {
            $sid = (int) $bs['id'];
            $exId = $studentExmneMap[$sid] ?? null;
            $exResults = $exId !== null ? ($examResultsByExmne[$exId] ?? []) : [];
            $avgEx = null;
            if ($exResults !== []) {
                $sum = 0.0;
                foreach ($exResults as $er) {
                    $pct = (float) $er['percentage'];
                    $sum += $pct;
                    $batchExamPcts[] = $pct;
                    if ($pct < 40) {
                        $buckets['0-39%']++;
                    } elseif ($pct < 60) {
                        $buckets['40-59%']++;
                    } elseif ($pct < 80) {
                        $buckets['60-79%']++;
                    } else {
                        $buckets['80-100%']++;
                    }
                }
                $avgEx = round($sum / count($exResults), 1);
            }
            $studentPerfRows[] = [
                'student_id'   => $sid,
                'user_id'       => $bs['user_id'],
                'student_name' => $bs['student_name'],
                'batch_code'   => $b['batch_code'],
                'exam_count'   => count($exResults),
                'avg_exam_pct' => $avgEx,
            ];
        }

        $examAvg = $batchExamPcts !== [] ? round(array_sum($batchExamPcts) / count($batchExamPcts), 1) : 0.0;

        $batchAnalytics[] = [
            'batch_id'       => $bid,
            'batch_code'     => $b['batch_code'],
            'batch_name'     => $b['batch_name'],
            'attendance_pct' => $attPct,
            'assignment_pct' => $asgnPct,
            'exam_pct'       => $examAvg,
        ];
    }

    // Exam courses & recent exams
    $examCourses = Database::fetchAll('SELECT cou_id, cou_name FROM course_tbl ORDER BY cou_name ASC', [], 'exam');
    $exams = Database::fetchAll(
        "SELECT e.ex_id, e.cou_id, e.ex_title, e.ex_time_limit, e.ex_questlimit_display, e.ex_description, e.ex_created,
                c.cou_name,
                COALESCE(s.is_published, 1) AS is_published,
                COALESCE(s.pass_percentage, 50.00) AS pass_percentage,
                (SELECT COUNT(*) FROM exam_question_tbl q WHERE q.exam_id = e.ex_id AND q.exam_status = 'active') AS question_count
         FROM exam_tbl e
         LEFT JOIN course_tbl c ON c.cou_id = e.cou_id
         LEFT JOIN exam_settings s ON s.exam_id = e.ex_id
         ORDER BY e.ex_id DESC
         LIMIT 40",
        [],
        'exam'
    );

    Response::success([
        'can_create_tests'    => $ctx['can_create_tests'],
        'batch_analytics'     => $batchAnalytics,
        'score_distribution'  => $buckets,
        'student_performance' => $studentPerfRows,
        'exam_courses'        => $examCourses,
        'exams'               => $exams,
    ]);
}

if ($method === 'POST') {
    $input = api_input();
    api_verify_csrf($input);

    if (!$ctx['can_create_tests']) {
        Auth::logAudit('teacher.test_denied', 'exam_tbl', '', ['user_id' => $ctx['user_id']]);
        Response::error('Test creation is not permitted for your account. Contact Administrator.', 403);
    }

    $action = (string) ($input['action'] ?? '');

    if ($action === 'create_exam') {
        $couId       = (int) ($input['cou_id'] ?? 0);
        $title       = trim((string) ($input['ex_title'] ?? ''));
        $timeLimit   = max(5, (int) ($input['ex_time_limit'] ?? 30));
        $questLimit  = max(1, (int) ($input['ex_questlimit_display'] ?? 20));
        $description = trim((string) ($input['ex_description'] ?? ''));
        $passPct     = max(1, min(100, (float) ($input['pass_percentage'] ?? 50)));
        $isPublished = !empty($input['is_published']) ? 1 : 0;

        if ($couId <= 0 || $title === '') {
            Response::error('Course category and exam title are required.', 422);
        }

        $examId = (int) Database::insert(
            'INSERT INTO exam_tbl (cou_id, ex_title, ex_time_limit, ex_questlimit_display, ex_description, ex_created)
             VALUES (?, ?, ?, ?, ?, NOW())',
            [$couId, $title, (string) $timeLimit, $questLimit, $description],
            'exam'
        );

        Database::execute(
            'INSERT INTO exam_settings (exam_id, is_published, pass_percentage, default_marks, shuffle_questions, max_attempts)
             VALUES (?, ?, ?, 1.00, 0, 1)
             ON DUPLICATE KEY UPDATE is_published = VALUES(is_published), pass_percentage = VALUES(pass_percentage)',
            [$examId, $isPublished, $passPct],
            'exam'
        );

        Auth::logAudit('teacher.exam.create', 'exam_tbl', (string) $examId, ['title' => $title]);
        Response::success(['exam_id' => $examId], 'Test created successfully.', 201);
    }

    if ($action === 'add_question') {
        $examId = (int) ($input['exam_id'] ?? 0);
        $qType  = (string) ($input['question_type'] ?? 'single_mcq');
        $qText  = trim((string) ($input['exam_question'] ?? ''));
        $ch1    = trim((string) ($input['exam_ch1'] ?? ''));
        $ch2    = trim((string) ($input['exam_ch2'] ?? ''));
        $ch3    = trim((string) ($input['exam_ch3'] ?? ''));
        $ch4    = trim((string) ($input['exam_ch4'] ?? ''));
        $ans    = trim((string) ($input['exam_answer'] ?? ''));
        $marks  = max(0.5, (float) ($input['marks'] ?? 1));

        if ($examId <= 0 || $qText === '') {
            Response::error('Exam and question text are required.', 422);
        }
        if (!in_array($qType, ['single_mcq', 'true_false', 'short_answer', 'descriptive'], true)) {
            $qType = 'single_mcq';
        }
        if ($qType === 'true_false') {
            $ch1 = 'True';
            $ch2 = 'False';
            $ch3 = '';
            $ch4 = '';
        }

        $qId = (int) Database::insert(
            "INSERT INTO exam_question_tbl (exam_id, exam_question, exam_ch1, exam_ch2, exam_ch3, exam_ch4, exam_answer, exam_status)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'active')",
            [$examId, $qText, $ch1, $ch2, $ch3, $ch4, $ans],
            'exam'
        );

        Database::execute(
            'INSERT INTO exam_questions_meta (eqt_id, question_type, marks, negative_marks)
             VALUES (?, ?, ?, 0.00)
             ON DUPLICATE KEY UPDATE question_type = VALUES(question_type), marks = VALUES(marks)',
            [$qId, $qType, $marks],
            'exam'
        );

        Auth::logAudit('teacher.question.create', 'exam_question_tbl', (string) $qId, ['exam_id' => $examId]);
        Response::success(['question_id' => $qId], 'Question added.', 201);
    }

    Response::error('Unknown action.', 400);
}

Response::error('Method not allowed.', 405);
