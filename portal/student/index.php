<?php
/**
 * Student Portal Dashboard
 * Personalized welcome, enrolled courses & progress, upcoming batches,
 * upcoming exams, recent results, attendance summary, announcements & notifications.
 */

declare(strict_types=1);

require_once __DIR__ . '/_layout.php';

$ctx = student_resolve_context();
$studentId = $ctx['student_data_id'];
$exmneId = $ctx['exmne_id'];
$batchIds = $ctx['batch_ids'];
$courseCodes = $ctx['course_codes'];
$avatarUrl = BASE_URL . '/api/student/avatar.php';

// 1. Attendance Summary (strictly scoped to student_id)
$attSummary = ['present' => 0, 'absent' => 0, 'late' => 0, 'excused' => 0, 'total' => 0];
if ($studentId !== null) {
    $attRows = Database::fetchAll(
        'SELECT status, COUNT(*) AS cnt FROM attendance WHERE student_id = ? GROUP BY status',
        [$studentId],
        'admission'
    );
    foreach ($attRows as $r) {
        $st = (string) $r['status'];
        $cnt = (int) $r['cnt'];
        if (isset($attSummary[$st])) {
            $attSummary[$st] = $cnt;
        }
        $attSummary['total'] += $cnt;
    }
}
$attPresentLike = $attSummary['present'] + $attSummary['late'] + $attSummary['excused'];
$attPct = $attSummary['total'] > 0 ? (int) round(($attPresentLike / $attSummary['total']) * 100) : 0;

// 2. Learning Materials & Course Progress (scoped to enrolled batches/courses)
$totalMaterials = 0;
$completedMaterials = 0;
$batchProgress = [];

if ($studentId !== null) {
    $matWhere = ['lm.is_published = 1'];
    $matParams = [];
    $scopeParts = ['(lm.batch_id IS NULL AND (lm.course_code IS NULL OR lm.course_code = ""))'];

    if ($batchIds !== []) {
        $ph = implode(',', array_fill(0, count($batchIds), '?'));
        $scopeParts[] = "lm.batch_id IN ($ph)";
        array_push($matParams, ...$batchIds);
    }
    if ($courseCodes !== []) {
        $ph = implode(',', array_fill(0, count($courseCodes), '?'));
        $scopeParts[] = "(lm.batch_id IS NULL AND lm.course_code IN ($ph))";
        array_push($matParams, ...$courseCodes);
    }

    $matSql = 'SELECT lm.id, lm.batch_id, lm.course_code,
                      IF(smp.id IS NOT NULL, 1, 0) AS is_done
               FROM learning_materials lm
               LEFT JOIN student_material_progress smp
                 ON smp.material_id = lm.id AND smp.student_id = ?
               WHERE ' . implode(' AND ', $matWhere) . ' AND (' . implode(' OR ', $scopeParts) . ')';

    $mats = Database::fetchAll($matSql, array_merge([$studentId], $matParams), 'admission');
    $totalMaterials = count($mats);
    foreach ($mats as $m) {
        if ((int) $m['is_done'] === 1) {
            $completedMaterials++;
        }
        $bKey = $m['batch_id'] !== null ? ('b_' . $m['batch_id']) : ('c_' . ($m['course_code'] ?: 'general'));
        if (!isset($batchProgress[$bKey])) {
            $batchProgress[$bKey] = ['total' => 0, 'done' => 0];
        }
        $batchProgress[$bKey]['total']++;
        if ((int) $m['is_done'] === 1) {
            $batchProgress[$bKey]['done']++;
        }
    }
}
$overallProgressPct = $totalMaterials > 0 ? (int) round(($completedMaterials / $totalMaterials) * 100) : 0;

// 3. Pending & Graded Assignments (for notifications)
$pendingAssignments = [];
$gradedAssignments = [];
if ($studentId !== null && $batchIds !== []) {
    $ph = implode(',', array_fill(0, count($batchIds), '?'));
    $pendingAssignments = Database::fetchAll(
        "SELECT a.id, a.title, a.due_date, b.batch_name
         FROM assignments a
         INNER JOIN batches b ON b.id = a.batch_id
         LEFT JOIN assignment_submissions s ON s.assignment_id = a.id AND s.student_id = ?
         WHERE a.status = 'published' AND a.batch_id IN ($ph) AND s.id IS NULL
         ORDER BY a.due_date IS NULL, a.due_date ASC
         LIMIT 5",
        array_merge([$studentId], $batchIds),
        'admission'
    );
    $gradedAssignments = Database::fetchAll(
        "SELECT a.id, a.title, a.max_marks, s.marks_obtained, s.graded_at
         FROM assignment_submissions s
         INNER JOIN assignments a ON a.id = s.assignment_id
         WHERE s.student_id = ? AND s.status = 'graded'
         ORDER BY s.graded_at DESC
         LIMIT 3",
        [$studentId],
        'admission'
    );
}

// 4. Exams & Recent Results (strictly scoped to exmne_id)
$upcomingExams = [];
$recentResults = [];
$completedExamCount = 0;

if ($exmneId !== null) {
    $upcomingExams = Database::fetchAll(
        'SELECT e.ex_id, e.ex_title, e.ex_time_limit, e.ex_questlimit_display, c.cou_name
         FROM exam_tbl e
         LEFT JOIN course_tbl c ON c.cou_id = e.cou_id
         LEFT JOIN exam_attempt ea ON ea.exam_id = e.ex_id AND ea.exmne_id = ?
         WHERE ea.examat_id IS NULL
         ORDER BY e.ex_id DESC
         LIMIT 5',
        [$exmneId],
        'exam'
    );

    $recentResults = Database::fetchAll(
        'SELECT ea.examat_id, ea.exam_id, ea.examat_status,
                e.ex_title, e.ex_questlimit_display, c.cou_name,
                (SELECT COUNT(*)
                 FROM exam_answers ans
                 INNER JOIN exam_question_tbl q ON q.eqt_id = ans.quest_id
                 WHERE ans.axmne_id = ea.exmne_id AND ans.exam_id = ea.exam_id AND ans.exans_answer = q.exam_answer
                ) AS correct_count
         FROM exam_attempt ea
         INNER JOIN exam_tbl e ON e.ex_id = ea.exam_id
         LEFT JOIN course_tbl c ON c.cou_id = e.cou_id
         WHERE ea.exmne_id = ?
         ORDER BY ea.examat_id DESC
         LIMIT 5',
        [$exmneId],
        'exam'
    );

    $cntRow = Database::fetchOne(
        'SELECT COUNT(*) AS cnt FROM exam_attempt WHERE exmne_id = ?',
        [$exmneId],
        'exam'
    );
    $completedExamCount = (int) ($cntRow['cnt'] ?? 0);
}

// 5. Announcements from CMS
$announcements = Database::fetchAll(
    "SELECT id, title, subtitle, body, created_at
     FROM cms_content
     WHERE is_published = 1
       AND (page_slug IN ('announcements', 'announcement', 'notices', 'notice') OR section_key LIKE 'announcement%')
     ORDER BY sort_order ASC, id DESC
     LIMIT 5",
    [],
    'admission'
);

student_render_header('Student Dashboard', 'dashboard', $ctx);
?>

<section class="st-hero">
    <div class="st-hero-top">
        <img src="<?= Response::e($avatarUrl) ?>" alt="<?= Response::e($ctx['display_name']) ?>" class="st-hero-avatar">
        <div>
            <div class="st-hero-kicker">Welcome back</div>
            <h2 class="st-hero-title"><?= Response::e($ctx['display_name']) ?></h2>
            <p class="st-hero-sub">
                ID: <strong><?= Response::e($ctx['user_id']) ?></strong>
                <?php if ($ctx['student'] && !empty($ctx['student']['u_course'])): ?>
                    &bull; <?= Response::e((string) $ctx['student']['u_course']) ?>
                <?php elseif ($ctx['examinee'] && !empty($ctx['examinee']['cou_name'])): ?>
                    &bull; <?= Response::e((string) $ctx['examinee']['cou_name']) ?>
                <?php endif; ?>
                <?php if ($ctx['student'] && !empty($ctx['student']['u_mother'])): ?>
                    &bull; Batch: <?= Response::e((string) $ctx['student']['u_mother']) ?>
                <?php endif; ?>
            </p>
        </div>
    </div>
    <div class="st-hero-actions">
        <a href="<?= Response::e(portal_url('student/learning.php')) ?>" class="st-hero-btn st-hero-btn-primary">
            <i class="fas fa-book-open"></i> Continue Learning
        </a>
        <a href="<?= Response::e(portal_url('student/id-card.php')) ?>" class="st-hero-btn st-hero-btn-ghost">
            <i class="fas fa-id-card"></i> Digital ID Card
        </a>
    </div>
</section>

<section class="st-kpi-grid" aria-label="Student Summary Metrics">
    <div class="st-kpi">
        <div class="st-kpi-label">Enrolled Batches</div>
        <div class="st-kpi-val"><?= count($ctx['batches']) ?></div>
        <div class="st-kpi-sub"><?= $ctx['course_codes'] !== [] ? Response::e(implode(', ', $ctx['course_codes'])) : 'No active batch' ?></div>
    </div>
    <div class="st-kpi">
        <div class="st-kpi-label">Course Progress</div>
        <div class="st-kpi-val"><?= $overallProgressPct ?>%</div>
        <div class="st-kpi-sub"><?= $completedMaterials ?> / <?= $totalMaterials ?> lessons</div>
    </div>
    <div class="st-kpi">
        <div class="st-kpi-label">Attendance</div>
        <div class="st-kpi-val"><?= $attPct ?>%</div>
        <div class="st-kpi-sub"><?= $attPresentLike ?> / <?= $attSummary['total'] ?> classes</div>
    </div>
    <div class="st-kpi">
        <div class="st-kpi-label">Exams Taken</div>
        <div class="st-kpi-val"><?= $completedExamCount ?></div>
        <div class="st-kpi-sub"><?= count($upcomingExams) ?> available</div>
    </div>
</section>

<div class="st-grid-2">
    <!-- Enrolled Courses & Progress -->
    <section class="st-card">
        <div class="st-card-head">
            <h3 class="st-card-title"><i class="fas fa-graduation-cap"></i> Enrolled Courses &amp; Batches</h3>
            <a href="<?= Response::e(portal_url('student/learning.php')) ?>" class="st-card-link">Open LMS &rarr;</a>
        </div>
        <?php if ($ctx['batches'] !== []): ?>
            <div class="st-list">
                <?php foreach ($ctx['batches'] as $b):
                    $bp = $batchProgress['b_' . $b['batch_id']] ?? ['total' => 0, 'done' => 0];
                    $pct = $bp['total'] > 0 ? (int) round(($bp['done'] / $bp['total']) * 100) : 0;
                    ?>
                    <div class="st-item" style="flex-direction:column;align-items:stretch;gap:0.5rem;">
                        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:0.5rem;">
                            <div>
                                <div class="st-item-title"><?= Response::e((string) ($b['course_title'] ?: $b['batch_name'])) ?></div>
                                <div class="st-item-meta">
                                    Batch: <?= Response::e((string) $b['batch_name']) ?> (<?= Response::e((string) $b['batch_code']) ?>)
                                    <?php if (!empty($b['schedule_text'])): ?>
                                        &bull; <?= Response::e((string) $b['schedule_text']) ?>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($b['faculty_name'])): ?>
                                    <div class="st-item-meta"><i class="fas fa-chalkboard-user"></i> Trainer: <?= Response::e((string) $b['faculty_name']) ?></div>
                                <?php endif; ?>
                            </div>
                            <span class="st-badge st-badge-wine"><?= Response::e(ucfirst((string) $b['batch_status'])) ?></span>
                        </div>
                        <div>
                            <div style="display:flex;justify-content:space-between;font-size:0.75rem;color:var(--color-text-muted);margin-bottom:0.25rem;">
                                <span>Module Progress</span>
                                <strong><?= $pct ?>% (<?= $bp['done'] ?>/<?= $bp['total'] ?>)</strong>
                            </div>
                            <div class="st-progress-track">
                                <div class="st-progress-fill" style="width:<?= $pct ?>%;"></div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php elseif ($ctx['student'] && !empty($ctx['student']['u_course'])): ?>
            <div class="st-item">
                <div>
                    <div class="st-item-title"><?= Response::e((string) $ctx['student']['u_course']) ?></div>
                    <div class="st-item-meta">
                        Batch Timing: <?= Response::e((string) ($ctx['student']['u_mother'] ?: 'To be assigned')) ?>
                        &bull; Joined: <?= Response::e((string) ($ctx['student']['u_aadhar'] ?: '—')) ?>
                    </div>
                </div>
                <span class="st-badge st-badge-beige">Enrolled</span>
            </div>
        <?php else: ?>
            <div class="st-empty">
                <i class="fas fa-book-open"></i>
                No active batch enrollments found yet.
            </div>
        <?php endif; ?>
    </section>

    <!-- Attendance Summary -->
    <section class="st-card">
        <div class="st-card-head">
            <h3 class="st-card-title"><i class="fas fa-calendar-check"></i> Attendance Summary</h3>
            <span class="st-badge <?= $attPct >= 75 ? 'st-badge-success' : 'st-badge-warning' ?>"><?= $attPct ?>% Overall</span>
        </div>
        <?php if ($attSummary['total'] > 0): ?>
            <div class="st-progress-track" style="height:10px;margin-bottom:1rem;">
                <div class="st-progress-fill" style="width:<?= $attPct ?>%;"></div>
            </div>
            <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:0.5rem;text-align:center;">
                <div class="st-item" style="flex-direction:column;align-items:center;padding:0.625rem 0.25rem;">
                    <strong style="color:var(--color-success);font-size:1.125rem;"><?= $attSummary['present'] ?></strong>
                    <span class="st-item-meta">Present</span>
                </div>
                <div class="st-item" style="flex-direction:column;align-items:center;padding:0.625rem 0.25rem;">
                    <strong style="color:var(--color-danger);font-size:1.125rem;"><?= $attSummary['absent'] ?></strong>
                    <span class="st-item-meta">Absent</span>
                </div>
                <div class="st-item" style="flex-direction:column;align-items:center;padding:0.625rem 0.25rem;">
                    <strong style="color:var(--color-warning);font-size:1.125rem;"><?= $attSummary['late'] ?></strong>
                    <span class="st-item-meta">Late</span>
                </div>
                <div class="st-item" style="flex-direction:column;align-items:center;padding:0.625rem 0.25rem;">
                    <strong style="color:var(--color-wine);font-size:1.125rem;"><?= $attSummary['excused'] ?></strong>
                    <span class="st-item-meta">Excused</span>
                </div>
            </div>
        <?php else: ?>
            <div class="st-empty">
                <i class="fas fa-calendar-day"></i>
                No attendance records logged yet.
            </div>
        <?php endif; ?>
    </section>

    <!-- Upcoming & Available Exams -->
    <section class="st-card">
        <div class="st-card-head">
            <h3 class="st-card-title"><i class="fas fa-file-pen"></i> Available Exams</h3>
            <a href="<?= Response::e(portal_url('student/exams.php')) ?>" class="st-card-link">All Exams &rarr;</a>
        </div>
        <?php if ($upcomingExams !== []): ?>
            <div class="st-list">
                <?php foreach ($upcomingExams as $ex): ?>
                    <div class="st-item">
                        <div>
                            <div class="st-item-title">
                                <span class="st-badge st-badge-beige" style="margin-right:0.35rem;"><?= Response::e(str_pad((string) ((int) $ex['ex_id']), 4, '0', STR_PAD_LEFT)) ?></span>
                                <?= Response::e((string) $ex['ex_title']) ?>
                            </div>
                            <div class="st-item-meta">
                                <?= Response::e((string) ($ex['cou_name'] ?: 'General')) ?>
                                &bull; <?= (int) $ex['ex_questlimit_display'] ?> Qs
                                &bull; <?= Response::e((string) $ex['ex_time_limit']) ?> mins
                            </div>
                        </div>
                        <a href="<?= Response::e(portal_url('test/?exam_id=' . (int) $ex['ex_id'])) ?>" class="btn btn-primary btn-sm">Start</a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="st-empty">
                <i class="fas fa-clipboard-check"></i>
                <?= $exmneId === null ? 'Link an examinee account to view available exams.' : 'All available exams have been attempted.' ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- Recent Results -->
    <section class="st-card">
        <div class="st-card-head">
            <h3 class="st-card-title"><i class="fas fa-award"></i> Recent Exam Results</h3>
            <a href="<?= Response::e(portal_url('student/exams.php#history')) ?>" class="st-card-link">Analytics &rarr;</a>
        </div>
        <?php if ($recentResults !== []): ?>
            <div class="st-list">
                <?php foreach ($recentResults as $res):
                    $totalQ = max(1, (int) $res['ex_questlimit_display']);
                    $correct = (int) $res['correct_count'];
                    $pct = (int) round(($correct / $totalQ) * 100);
                    ?>
                    <div class="st-item">
                        <div>
                            <div class="st-item-title">
                                <span class="st-badge st-badge-beige" style="margin-right:0.35rem;"><?= Response::e(str_pad((string) ((int) ($res['exam_id'] ?? 0)), 4, '0', STR_PAD_LEFT)) ?></span>
                                <?= Response::e((string) $res['ex_title']) ?>
                            </div>
                            <div class="st-item-meta"><?= Response::e((string) ($res['cou_name'] ?: 'Assessment')) ?> &bull; Score: <?= $correct ?> / <?= $totalQ ?></div>
                        </div>
                        <span class="st-badge <?= $pct >= 50 ? 'st-badge-success' : 'st-badge-danger' ?>"><?= $pct ?>%</span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="st-empty">
                <i class="fas fa-chart-simple"></i>
                No exam results recorded yet.
            </div>
        <?php endif; ?>
    </section>

    <!-- Notifications -->
    <section class="st-card">
        <div class="st-card-head">
            <h3 class="st-card-title"><i class="fas fa-bell"></i> Notifications</h3>
        </div>
        <?php if ($pendingAssignments !== [] || $gradedAssignments !== []): ?>
            <div class="st-list">
                <?php foreach ($pendingAssignments as $pa): ?>
                    <div class="st-item">
                        <div>
                            <div class="st-item-title">Pending Assignment: <?= Response::e((string) $pa['title']) ?></div>
                            <div class="st-item-meta">
                                <?= Response::e((string) $pa['batch_name']) ?>
                                <?php if (!empty($pa['due_date'])): ?>
                                    &bull; Due <?= Response::e(student_format_date((string) $pa['due_date'], 'd M Y, h:i A')) ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <a href="<?= Response::e(portal_url('student/learning.php#assignments')) ?>" class="st-badge st-badge-warning">Submit</a>
                    </div>
                <?php endforeach; ?>
                <?php foreach ($gradedAssignments as $ga): ?>
                    <div class="st-item">
                        <div>
                            <div class="st-item-title">Graded: <?= Response::e((string) $ga['title']) ?></div>
                            <div class="st-item-meta">Score: <?= Response::e((string) $ga['marks_obtained']) ?> / <?= (int) $ga['max_marks'] ?></div>
                        </div>
                        <span class="st-badge st-badge-success">Graded</span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="st-empty">
                <i class="fas fa-bell-slash"></i>
                You are all caught up! No pending notifications.
            </div>
        <?php endif; ?>
    </section>

    <!-- Announcements -->
    <section class="st-card">
        <div class="st-card-head">
            <h3 class="st-card-title"><i class="fas fa-bullhorn"></i> Announcements</h3>
        </div>
        <?php if ($announcements !== []): ?>
            <div class="st-list">
                <?php foreach ($announcements as $ann): ?>
                    <div class="st-item" style="flex-direction:column;gap:0.25rem;">
                        <div style="display:flex;justify-content:space-between;width:100%;gap:0.5rem;">
                            <div class="st-item-title"><?= Response::e((string) $ann['title']) ?></div>
                            <span class="st-item-meta"><?= Response::e(student_format_date((string) $ann['created_at'])) ?></span>
                        </div>
                        <?php if (!empty($ann['body'])): ?>
                            <div class="st-item-meta" style="color:var(--color-charcoal);"><?= nl2br(Response::e((string) $ann['body'])) ?></div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="st-empty">
                <i class="fas fa-bullhorn"></i>
                No institute announcements at this moment.
            </div>
        <?php endif; ?>
    </section>
</div>

<?php student_render_footer('dashboard', $ctx); ?>
