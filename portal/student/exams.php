<?php
/**
 * Student Examinations Portal View
 * Available, in-progress, and completed tests, instructions, test history & analytics.
 */

declare(strict_types=1);

require_once __DIR__ . '/_layout.php';

$ctx = student_resolve_context();
$exmneId = $ctx['exmne_id'];

$availableExams = [];
$inProgressSessions = [];
$completedExams = [];

if ($exmneId !== null) {
    // Active / in-progress exam sessions
    $inProgressSessions = Database::fetchAll(
        "SELECT es.id, es.exam_id, es.started_at, es.expires_at, e.ex_title, e.ex_time_limit, c.cou_name
         FROM exam_sessions es
         INNER JOIN exam_tbl e ON e.ex_id = es.exam_id
         LEFT JOIN course_tbl c ON c.cou_id = e.cou_id
         WHERE es.exmne_id = ? AND es.status = 'in_progress' AND es.expires_at > NOW()
         ORDER BY es.started_at DESC",
        [$exmneId],
        'exam'
    );

    // Available exams assigned to this student and not yet attempted
    $availableExams = Database::fetchAll(
        'SELECT e.ex_id, e.cou_id, e.ex_title, e.ex_time_limit, e.ex_questlimit_display, e.ex_description, e.ex_created,
                c.cou_name
         FROM exam_tbl e
         INNER JOIN exam_assignments asg ON asg.exam_id = e.ex_id AND asg.exmne_id = ?
         LEFT JOIN course_tbl c ON c.cou_id = e.cou_id
         LEFT JOIN exam_settings s ON s.exam_id = e.ex_id
         LEFT JOIN exam_attempt ea ON ea.exam_id = e.ex_id AND ea.exmne_id = ?
         WHERE ea.examat_id IS NULL
           AND COALESCE(s.is_published, 1) = 1
           AND (s.scheduled_end IS NULL OR s.scheduled_end >= NOW())
         ORDER BY e.ex_id DESC',
        [$exmneId, $exmneId],
        'exam'
    );

    // Completed exam attempts with score breakdown
    $completedExams = Database::fetchAll(
        'SELECT ea.examat_id, ea.exam_id, ea.examat_status,
                e.ex_title, e.ex_time_limit, e.ex_questlimit_display, e.ex_description,
                c.cou_name,
                (SELECT COUNT(*)
                 FROM exam_answers ans
                 INNER JOIN exam_question_tbl q ON q.eqt_id = ans.quest_id
                 WHERE ans.axmne_id = ea.exmne_id AND ans.exam_id = ea.exam_id AND ans.exans_answer = q.exam_answer
                ) AS correct_count,
                (SELECT COUNT(*)
                 FROM exam_answers ans
                 WHERE ans.axmne_id = ea.exmne_id AND ans.exam_id = ea.exam_id
                ) AS answered_count
         FROM exam_attempt ea
         INNER JOIN exam_tbl e ON e.ex_id = ea.exam_id
         LEFT JOIN course_tbl c ON c.cou_id = e.cou_id
         WHERE ea.exmne_id = ?
         ORDER BY ea.examat_id DESC',
        [$exmneId],
        'exam'
    );
}

// Compute Analytics
$totalTaken = count($completedExams);
$sumPct = 0;
$bestPct = 0;
$passCount = 0;

foreach ($completedExams as &$ce) {
    $totalQ = max(1, (int) $ce['ex_questlimit_display']);
    $correct = (int) $ce['correct_count'];
    $pct = (int) round(($correct / $totalQ) * 100);
    $ce['computed_pct'] = $pct;
    $ce['computed_total'] = $totalQ;
    $sumPct += $pct;
    if ($pct > $bestPct) {
        $bestPct = $pct;
    }
    if ($pct >= 50) {
        $passCount++;
    }
}
unset($ce);

$avgPct = $totalTaken > 0 ? (int) round($sumPct / $totalTaken) : 0;
$passRate = $totalTaken > 0 ? (int) round(($passCount / $totalTaken) * 100) : 0;

student_render_header('Examinations', 'exams', $ctx);
?>

<!-- Analytics KPIs -->
<section class="st-kpi-grid" aria-label="Exam Analytics">
    <div class="st-kpi">
        <div class="st-kpi-label">Available Tests</div>
        <div class="st-kpi-val"><?= count($availableExams) ?></div>
        <div class="st-kpi-sub"><?= count($inProgressSessions) ?> in progress</div>
    </div>
    <div class="st-kpi">
        <div class="st-kpi-label">Completed Tests</div>
        <div class="st-kpi-val"><?= $totalTaken ?></div>
        <div class="st-kpi-sub"><?= $passCount ?> passed (&ge;50%)</div>
    </div>
    <div class="st-kpi">
        <div class="st-kpi-label">Average Score</div>
        <div class="st-kpi-val"><?= $avgPct ?>%</div>
        <div class="st-kpi-sub">Across all attempts</div>
    </div>
    <div class="st-kpi">
        <div class="st-kpi-label">Best Score</div>
        <div class="st-kpi-val"><?= $bestPct ?>%</div>
        <div class="st-kpi-sub">Pass Rate: <?= $passRate ?>%</div>
    </div>
</section>

<!-- Exam Instructions Card -->
<section class="st-card">
    <div class="st-card-head">
        <h2 class="st-card-title"><i class="fas fa-circle-info"></i> Examination Instructions</h2>
        <a href="<?= Response::e(portal_url('test/')) ?>" class="btn btn-secondary btn-sm">
            <i class="fas fa-laptop-code"></i> Open Test Portal
        </a>
    </div>
    <ul style="margin:0;padding-left:1.25rem;font-size:var(--text-sm);color:var(--color-charcoal);display:grid;gap:0.35rem;">
        <li>Ensure a stable internet connection before clicking <strong>Start Exam</strong>.</li>
        <li>Each test has a strict countdown timer; answers auto-save and auto-submit when time expires.</li>
        <li>Avoid switching browser tabs or refreshing during an active test session.</li>
        <li>Results and accuracy analytics appear immediately in your Test History below after submission.</li>
    </ul>
</section>

<?php if ($inProgressSessions !== []): ?>
<section class="st-card" style="border-color:var(--color-warning);">
    <div class="st-card-head">
        <h3 class="st-card-title"><i class="fas fa-hourglass-half"></i> In-Progress Sessions</h3>
    </div>
    <div class="st-list">
        <?php foreach ($inProgressSessions as $sess): ?>
            <div class="st-item">
                <div>
                    <div class="st-item-title">
                        <span class="st-badge st-badge-beige" style="margin-right:0.35rem;"><?= Response::e(str_pad((string) ((int) $sess['exam_id']), 4, '0', STR_PAD_LEFT)) ?></span>
                        <?= Response::e((string) $sess['ex_title']) ?>
                    </div>
                    <div class="st-item-meta">
                        <?= Response::e((string) ($sess['cou_name'] ?: 'General')) ?>
                        &bull; Expires: <?= Response::e(student_format_date((string) $sess['expires_at'], 'd M Y, h:i A')) ?>
                    </div>
                </div>
                <a href="<?= Response::e(portal_url('test/?exam_id=' . (int) $sess['exam_id'])) ?>" class="btn btn-primary btn-sm">Resume</a>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<div class="st-grid-2">
    <!-- Available / Upcoming Tests -->
    <section class="st-card">
        <div class="st-card-head">
            <h3 class="st-card-title"><i class="fas fa-file-pen"></i> Available &amp; Upcoming Tests</h3>
            <span class="st-badge st-badge-wine"><?= count($availableExams) ?></span>
        </div>
        <?php if ($availableExams !== []): ?>
            <div class="st-list">
                <?php foreach ($availableExams as $ex): ?>
                    <div class="st-item" style="flex-wrap:wrap;align-items:center;">
                        <div style="flex:1;min-width:200px;">
                            <div class="st-item-title">
                                <span class="st-badge st-badge-beige" style="margin-right:0.35rem;"><?= Response::e(str_pad((string) ((int) $ex['ex_id']), 4, '0', STR_PAD_LEFT)) ?></span>
                                <?= Response::e((string) $ex['ex_title']) ?>
                            </div>
                            <div class="st-item-meta">
                                <?= Response::e((string) ($ex['cou_name'] ?: 'General')) ?>
                                &bull; <?= (int) $ex['ex_questlimit_display'] ?> Questions
                                &bull; <?= Response::e((string) $ex['ex_time_limit']) ?> mins
                            </div>
                            <?php if (!empty($ex['ex_description'])): ?>
                                <div class="st-item-meta"><?= Response::e((string) $ex['ex_description']) ?></div>
                            <?php endif; ?>
                        </div>
                        <a href="<?= Response::e(portal_url('test/?exam_id=' . (int) $ex['ex_id'])) ?>" class="btn btn-primary btn-sm">
                            <i class="fas fa-play"></i> Start Exam
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="st-empty">
                <i class="fas fa-clipboard-check"></i>
                <?= $exmneId === null ? 'No examinee profile linked to this account yet.' : 'You have completed all available exams.' ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- Completed Test History & Results -->
    <section id="history" class="st-card">
        <div class="st-card-head">
            <h3 class="st-card-title"><i class="fas fa-award"></i> Test History &amp; Results</h3>
            <span class="st-badge st-badge-beige"><?= $totalTaken ?></span>
        </div>
        <?php if ($completedExams !== []): ?>
            <div class="st-list">
                <?php foreach ($completedExams as $ce):
                    $pct = (int) $ce['computed_pct'];
                    $totalQ = (int) $ce['computed_total'];
                    $correct = (int) $ce['correct_count'];
                    $answered = (int) $ce['answered_count'];
                    ?>
                    <div class="st-item" style="flex-direction:column;align-items:stretch;gap:0.45rem;">
                        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:0.5rem;">
                            <div>
                                <div class="st-item-title">
                                    <span class="st-badge st-badge-beige" style="margin-right:0.35rem;"><?= Response::e(str_pad((string) ((int) ($ce['exam_id'] ?? 0)), 4, '0', STR_PAD_LEFT)) ?></span>
                                    <?= Response::e((string) $ce['ex_title']) ?>
                                </div>
                                <div class="st-item-meta">
                                    <?= Response::e((string) ($ce['cou_name'] ?: 'Assessment')) ?>
                                    &bull; Correct: <?= $correct ?> / <?= $totalQ ?>
                                    &bull; Attempted: <?= $answered ?>
                                </div>
                            </div>
                            <span class="st-badge <?= $pct >= 50 ? 'st-badge-success' : 'st-badge-danger' ?>">
                                <?= $pct ?>% (<?= $pct >= 50 ? 'Pass' : 'Needs Review' ?>)
                            </span>
                        </div>
                        <div class="st-progress-track">
                            <div class="st-progress-fill" style="width:<?= $pct ?>%;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="st-empty">
                <i class="fas fa-chart-column"></i>
                No completed exam history yet.
            </div>
        <?php endif; ?>
    </section>
</div>

<?php student_render_footer('exams', $ctx); ?>
