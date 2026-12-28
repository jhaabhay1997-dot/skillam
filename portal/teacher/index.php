<?php
/**
 * Teacher Portal Dashboard
 * Assigned batches, today's schedule, pending assignment evaluations,
 * attendance overview, and recent batch announcements.
 */

declare(strict_types=1);

require_once __DIR__ . '/_layout.php';

$ctx = teacher_resolve_context();
$batchIds = $ctx['batch_ids'];

$totalStudents = count($ctx['student_ids']);
$pendingEvaluations = [];
$pendingEvalCount = 0;
$attendanceOverview = [];
$avgAttendancePct = 0.0;
$recentAnnouncements = [];

if ($batchIds !== []) {
    $ph = implode(',', array_fill(0, count($batchIds), '?'));

    // Pending assignment evaluations
    $pendingEvaluations = Database::fetchAll(
        "SELECT sub.id AS submission_id, sub.submitted_at, sub.status AS submission_status,
                a.id AS assignment_id, a.title AS assignment_title, a.max_marks,
                b.batch_code, b.batch_name,
                st.user_id, CONCAT_WS(' ', st.first_name, st.last_name) AS student_name
         FROM assignment_submissions sub
         INNER JOIN assignments a ON a.id = sub.assignment_id
         INNER JOIN batches b ON b.id = a.batch_id
         INNER JOIN users st ON st.id = sub.student_id
         WHERE a.batch_id IN ({$ph}) AND sub.status IN ('submitted', 'late')
         ORDER BY sub.submitted_at ASC
         LIMIT 8",
        $batchIds,
        'admission'
    );

    $cntRow = Database::fetchOne(
        "SELECT COUNT(*) AS cnt
         FROM assignment_submissions sub
         INNER JOIN assignments a ON a.id = sub.assignment_id
         WHERE a.batch_id IN ({$ph}) AND sub.status IN ('submitted', 'late')",
        $batchIds,
        'admission'
    );
    $pendingEvalCount = (int) ($cntRow['cnt'] ?? 0);

    // 30-day attendance overview per batch
    $sinceDate = date('Y-m-d', strtotime('-30 days'));
    $attRows = Database::fetchAll(
        "SELECT b.id AS batch_id, b.batch_code, b.batch_name,
                COUNT(a.id) AS total_marks,
                SUM(a.status IN ('present','late')) AS present_marks
         FROM batches b
         LEFT JOIN attendance a ON a.batch_id = b.id AND a.attendance_date >= ?
         WHERE b.id IN ({$ph})
         GROUP BY b.id, b.batch_code, b.batch_name
         ORDER BY b.batch_code ASC",
        array_merge([$sinceDate], $batchIds),
        'admission'
    );

    $sumPct = 0.0;
    $countedBatches = 0;
    foreach ($attRows as $r) {
        $tot = (int) ($r['total_marks'] ?? 0);
        $pres = (int) ($r['present_marks'] ?? 0);
        $pct = $tot > 0 ? round(($pres / $tot) * 100, 1) : null;
        if ($pct !== null) {
            $sumPct += $pct;
            $countedBatches++;
        }
        $attendanceOverview[] = [
            'batch_id'   => (int) $r['batch_id'],
            'batch_code' => $r['batch_code'],
            'batch_name' => $r['batch_name'],
            'total'      => $tot,
            'pct'        => $pct,
        ];
    }
    $avgAttendancePct = $countedBatches > 0 ? round($sumPct / $countedBatches, 1) : 0.0;

    // Recent announcements
    $recentAnnouncements = Database::fetchAll(
        "SELECT ba.id, ba.title, ba.message, ba.priority, ba.is_pinned, ba.created_at,
                b.batch_code, b.batch_name
         FROM batch_announcements ba
         INNER JOIN batches b ON b.id = ba.batch_id
         WHERE ba.batch_id IN ({$ph})
         ORDER BY ba.is_pinned DESC, ba.created_at DESC
         LIMIT 5",
        $batchIds,
        'admission'
    );
}

$todayStr = date('l, d M Y');
teacher_render_header('Teacher Dashboard', 'dashboard', $ctx);
?>

<section class="tr-hero">
    <div>
        <div class="tr-hero-kicker"><?= Response::e($todayStr) ?> · <?= Response::e($ctx['specialization']) ?></div>
        <h2 class="tr-hero-title">Welcome back, <?= Response::e($ctx['display_name']) ?></h2>
        <p class="tr-hero-sub">
            You have <?= count($ctx['batches']) ?> assigned batch<?= count($ctx['batches']) === 1 ? '' : 'es' ?>
            across <?= count($ctx['courses']) ?> course<?= count($ctx['courses']) === 1 ? '' : 's' ?>
            with <?= $pendingEvalCount ?> pending assignment evaluation<?= $pendingEvalCount === 1 ? '' : 's' ?>.
        </p>
    </div>
    <div class="tr-hero-actions">
        <a href="<?= Response::e(portal_url('teacher/attendance.php')) ?>" class="tr-btn tr-btn-beige">
            <i class="fas fa-clipboard-check"></i> Mark Attendance
        </a>
        <a href="<?= Response::e(portal_url('teacher/materials.php')) ?>" class="tr-btn tr-btn-outline">
            <i class="fas fa-cloud-arrow-up"></i> Upload Material
        </a>
        <a href="<?= Response::e(portal_url('teacher/assignments.php')) ?>" class="tr-btn tr-btn-outline">
            <i class="fas fa-list-check"></i> Grade Submissions
        </a>
    </div>
</section>

<section class="tr-kpi-grid" aria-label="Key Metrics">
    <div class="tr-kpi-card">
        <div class="tr-kpi-label">Assigned Batches</div>
        <div class="tr-kpi-value"><?= count($ctx['batches']) ?></div>
        <div class="tr-kpi-meta"><?= count($ctx['courses']) ?> active course(s)</div>
    </div>
    <div class="tr-kpi-card">
        <div class="tr-kpi-label">My Students</div>
        <div class="tr-kpi-value"><?= $totalStudents ?></div>
        <div class="tr-kpi-meta">Enrolled in your batches</div>
    </div>
    <div class="tr-kpi-card">
        <div class="tr-kpi-label">Pending Grading</div>
        <div class="tr-kpi-value"><?= $pendingEvalCount ?></div>
        <div class="tr-kpi-meta">Awaiting evaluation</div>
    </div>
    <div class="tr-kpi-card">
        <div class="tr-kpi-label">30-Day Attendance</div>
        <div class="tr-kpi-value"><?= $avgAttendancePct ?>%</div>
        <div class="tr-kpi-meta">Across assigned batches</div>
    </div>
</section>

<div class="tr-grid-2">
    <!-- Today's Schedule & Assigned Batches -->
    <section class="tr-card">
        <div class="tr-card-head">
            <h3 class="tr-card-title"><i class="fas fa-calendar-day"></i> Today's Schedule & Batches</h3>
            <a href="<?= Response::e(portal_url('teacher/students.php')) ?>" class="tr-btn tr-btn-sm tr-btn-outline">View All</a>
        </div>
        <?php if ($ctx['batches'] === []): ?>
            <div class="tr-empty">No batches are currently assigned to your profile.</div>
        <?php else: ?>
            <?php foreach ($ctx['batches'] as $b): ?>
                <div style="padding:0.75rem;border:1px solid var(--color-border);border-radius:var(--radius-lg);margin-bottom:0.65rem;background:var(--color-warm-cream);">
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:0.5rem;flex-wrap:wrap;">
                        <div>
                            <div style="font-weight:700;color:var(--color-deep-wine);">
                                <?= Response::e($b['batch_name']) ?>
                                <span class="tr-badge"><?= Response::e($b['batch_code']) ?></span>
                            </div>
                            <div style="font-size:0.82rem;color:var(--color-text-muted);margin-top:0.2rem;">
                                <i class="fas fa-book"></i> <?= Response::e($b['course_title'] ?: $b['course_code']) ?>
                                · <i class="fas fa-users"></i> <?= (int) $b['active_students'] ?>/<?= (int) $b['capacity'] ?> students
                            </div>
                            <div style="font-size:0.82rem;color:var(--color-wine);font-weight:600;margin-top:0.25rem;">
                                <i class="fas fa-clock"></i> <?= Response::e($b['schedule_text'] ?: 'Schedule TBA') ?>
                            </div>
                        </div>
                        <div style="display:flex;gap:0.4rem;">
                            <a href="<?= Response::e(portal_url('teacher/attendance.php?batch_id=' . (int) $b['id'])) ?>" class="tr-btn tr-btn-sm tr-btn-primary">Attend</a>
                            <a href="<?= Response::e(portal_url('teacher/students.php?batch_id=' . (int) $b['id'])) ?>" class="tr-btn tr-btn-sm tr-btn-outline">Roster</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <!-- Pending Assignment Evaluations -->
    <section class="tr-card">
        <div class="tr-card-head">
            <h3 class="tr-card-title"><i class="fas fa-pen-to-square"></i> Pending Assignment Evaluations</h3>
            <a href="<?= Response::e(portal_url('teacher/assignments.php')) ?>" class="tr-btn tr-btn-sm tr-btn-outline">All Tasks</a>
        </div>
        <?php if ($pendingEvaluations === []): ?>
            <div class="tr-empty">All caught up! No pending assignment submissions to grade.</div>
        <?php else: ?>
            <?php foreach ($pendingEvaluations as $pe): ?>
                <div style="display:flex;justify-content:space-between;align-items:center;gap:0.75rem;padding:0.7rem 0;border-bottom:1px solid var(--color-border);">
                    <div style="min-width:0;">
                        <div style="font-weight:700;font-size:0.9rem;color:var(--color-deep-wine);">
                            <?= Response::e($pe['student_name']) ?>
                            <span class="tr-badge"><?= Response::e($pe['batch_code']) ?></span>
                        </div>
                        <div style="font-size:0.8rem;color:var(--color-text-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                            <?= Response::e($pe['assignment_title']) ?> · <?= Response::e(teacher_format_date($pe['submitted_at'], 'd M, h:i A')) ?>
                        </div>
                    </div>
                    <a href="<?= Response::e(portal_url('teacher/assignments.php?assignment_id=' . (int) $pe['assignment_id'])) ?>" class="tr-btn tr-btn-sm tr-btn-beige">
                        Grade
                    </a>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</div>

<div class="tr-grid-2">
    <!-- Attendance Overview -->
    <section class="tr-card">
        <div class="tr-card-head">
            <h3 class="tr-card-title"><i class="fas fa-chart-line"></i> Attendance Overview (Last 30 Days)</h3>
            <a href="<?= Response::e(portal_url('teacher/attendance.php?tab=history')) ?>" class="tr-btn tr-btn-sm tr-btn-outline">History</a>
        </div>
        <?php if ($attendanceOverview === []): ?>
            <div class="tr-empty">No attendance data yet.</div>
        <?php else: ?>
            <?php foreach ($attendanceOverview as $ao): ?>
                <div style="margin-bottom:0.85rem;">
                    <div style="display:flex;justify-content:space-between;font-size:0.85rem;font-weight:600;margin-bottom:0.3rem;">
                        <span><?= Response::e($ao['batch_code']) ?> — <?= Response::e($ao['batch_name']) ?></span>
                        <span style="color:var(--color-wine);"><?= $ao['pct'] !== null ? $ao['pct'] . '%' : 'No records' ?></span>
                    </div>
                    <div class="tr-progress">
                        <div class="tr-progress-fill" style="width:<?= $ao['pct'] !== null ? min(100, max(0, $ao['pct'])) : 0 ?>%;"></div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <!-- Recent Announcements -->
    <section class="tr-card">
        <div class="tr-card-head">
            <h3 class="tr-card-title"><i class="fas fa-bullhorn"></i> Recent Batch Announcements</h3>
            <a href="<?= Response::e(portal_url('teacher/announcements.php')) ?>" class="tr-btn tr-btn-sm tr-btn-primary">Post Notice</a>
        </div>
        <?php if ($recentAnnouncements === []): ?>
            <div class="tr-empty">No announcements posted yet.</div>
        <?php else: ?>
            <?php foreach ($recentAnnouncements as $ann): ?>
                <div style="padding:0.7rem 0;border-bottom:1px solid var(--color-border);">
                    <div style="display:flex;justify-content:space-between;gap:0.5rem;align-items:center;">
                        <strong style="color:var(--color-deep-wine);font-size:0.9rem;">
                            <?php if ((int) $ann['is_pinned'] === 1): ?><i class="fas fa-thumbtack" style="color:var(--color-wine);"></i> <?php endif; ?>
                            <?= Response::e($ann['title']) ?>
                        </strong>
                        <span class="tr-badge <?= $ann['priority'] === 'urgent' ? 'tr-badge-danger' : ($ann['priority'] === 'important' ? 'tr-badge-warn' : '') ?>">
                            <?= Response::e($ann['batch_code']) ?>
                        </span>
                    </div>
                    <div style="font-size:0.82rem;color:var(--color-text-muted);margin-top:0.2rem;">
                        <?= Response::e(mb_strimwidth((string) $ann['message'], 0, 110, '…')) ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</div>

<?php teacher_render_footer('dashboard', $ctx); ?>
