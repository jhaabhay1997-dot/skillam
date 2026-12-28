<?php
/**
 * Student Learning Management (LMS)
 * Course-wise modules, video lessons, PDF/downloadable resources,
 * assignments & submission upload, and completion tracking.
 */

declare(strict_types=1);

require_once __DIR__ . '/_layout.php';

$ctx = student_resolve_context();
$studentId = $ctx['student_data_id'];
$batchIds = $ctx['batch_ids'];
$courseCodes = $ctx['course_codes'];

// Fetch published learning materials scoped to student's batches/courses
$materials = [];
if ($studentId !== null) {
    $scopeParts = ['(lm.batch_id IS NULL AND (lm.course_code IS NULL OR lm.course_code = ""))'];
    $params = [];

    if ($batchIds !== []) {
        $ph = implode(',', array_fill(0, count($batchIds), '?'));
        $scopeParts[] = "lm.batch_id IN ($ph)";
        array_push($params, ...$batchIds);
    }
    if ($courseCodes !== []) {
        $ph = implode(',', array_fill(0, count($courseCodes), '?'));
        $scopeParts[] = "(lm.batch_id IS NULL AND lm.course_code IN ($ph))";
        array_push($params, ...$courseCodes);
    }

    $materials = Database::fetchAll(
        'SELECT lm.id, lm.batch_id, lm.course_code, lm.title, lm.description, lm.material_type,
                lm.file_path, lm.external_url, lm.created_at,
                b.batch_name, c.title AS course_title,
                IF(smp.id IS NOT NULL, 1, 0) AS is_completed,
                smp.completed_at
         FROM learning_materials lm
         LEFT JOIN batches b ON b.id = lm.batch_id
         LEFT JOIN courses c ON c.course_code = COALESCE(lm.course_code, b.course_code)
         LEFT JOIN student_material_progress smp ON smp.material_id = lm.id AND smp.student_id = ?
         WHERE lm.is_published = 1 AND (' . implode(' OR ', $scopeParts) . ')
         ORDER BY COALESCE(c.title, lm.course_code, "General") ASC, lm.id DESC',
        array_merge([$studentId], $params),
        'admission'
    );
}

// Group materials by course/module
$modules = [];
$completedCount = 0;
foreach ($materials as $m) {
    if ((int) $m['is_completed'] === 1) {
        $completedCount++;
    }
    $groupName = (string) ($m['course_title'] ?: ($m['batch_name'] ?: ($m['course_code'] ?: 'General Resources')));
    $modules[$groupName][] = $m;
}

// Fetch assignments for enrolled batches + student's submissions
$assignments = [];
if ($studentId !== null && $batchIds !== []) {
    $ph = implode(',', array_fill(0, count($batchIds), '?'));
    $assignments = Database::fetchAll(
        "SELECT a.id, a.batch_id, a.title, a.instructions, a.attachment_path, a.due_date, a.max_marks,
                b.batch_name, b.course_code,
                s.id AS submission_id, s.submission_text, s.file_path AS submission_file,
                s.submitted_at, s.marks_obtained, s.feedback, s.status AS submission_status
         FROM assignments a
         INNER JOIN batches b ON b.id = a.batch_id
         LEFT JOIN assignment_submissions s ON s.assignment_id = a.id AND s.student_id = ?
         WHERE a.status = 'published' AND a.batch_id IN ($ph)
         ORDER BY a.due_date IS NULL, a.due_date ASC, a.id DESC",
        array_merge([$studentId], $batchIds),
        'admission'
    );
}

$totalMats = count($materials);
$progressPct = $totalMats > 0 ? (int) round(($completedCount / $totalMats) * 100) : 0;

student_render_header('Learning & LMS', 'learning', $ctx);
?>

<section class="st-card">
    <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:1rem;">
        <div>
            <h2 class="st-card-title"><i class="fas fa-chart-line"></i> Overall Learning Progress</h2>
            <p style="margin:0.25rem 0 0;font-size:var(--text-sm);color:var(--color-text-muted);">
                <span id="stCompletedCount"><?= $completedCount ?></span> of <?= $totalMats ?> lessons &amp; resources completed
            </p>
        </div>
        <span class="st-badge st-badge-wine" id="stProgressBadge" style="font-size:var(--text-sm);padding:0.35rem 0.85rem;">
            <?= $progressPct ?>% Complete
        </span>
    </div>
    <div class="st-progress-track" style="height:10px;margin-top:0.875rem;">
        <div class="st-progress-fill" id="stProgressFill" style="width:<?= $progressPct ?>%;"></div>
    </div>
</section>

<!-- Course-wise Modules & Resources -->
<section class="st-card">
    <div class="st-card-head">
        <h3 class="st-card-title"><i class="fas fa-layer-group"></i> Course Modules, Videos &amp; Resources</h3>
    </div>

    <?php if ($modules !== []): ?>
        <div style="display:flex;flex-direction:column;gap:1.25rem;">
            <?php foreach ($modules as $moduleName => $items): ?>
                <div>
                    <div style="font-family:var(--font-serif);font-weight:700;color:var(--color-deep-wine);margin-bottom:0.625rem;padding-bottom:0.35rem;border-bottom:1px solid var(--color-border);">
                        <?= Response::e($moduleName) ?>
                    </div>
                    <div class="st-list">
                        <?php foreach ($items as $m):
                            $isDone = (int) $m['is_completed'] === 1;
                            $type = (string) $m['material_type'];
                            $icon = match ($type) {
                                'video'  => 'fa-circle-play',
                                'pdf'    => 'fa-file-pdf',
                                'slides' => 'fa-file-powerpoint',
                                'link'   => 'fa-link',
                                default  => 'fa-file-lines',
                            };
                            ?>
                            <div class="st-item" style="flex-wrap:wrap;align-items:center;">
                                <div style="display:flex;align-items:flex-start;gap:0.75rem;flex:1;min-width:220px;">
                                    <div style="width:38px;height:38px;border-radius:10px;background:var(--color-wine-tint);color:var(--color-wine);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                                        <i class="fas <?= $icon ?>"></i>
                                    </div>
                                    <div>
                                        <div class="st-item-title"><?= Response::e((string) $m['title']) ?></div>
                                        <?php if (!empty($m['description'])): ?>
                                            <div class="st-item-meta"><?= Response::e((string) $m['description']) ?></div>
                                        <?php endif; ?>
                                        <div class="st-item-meta">
                                            <span class="st-badge st-badge-beige"><?= Response::e(strtoupper($type)) ?></span>
                                            &bull; Added <?= Response::e(student_format_date((string) $m['created_at'])) ?>
                                        </div>
                                    </div>
                                </div>
                                <div style="display:flex;align-items:center;gap:0.5rem;flex-wrap:wrap;">
                                    <?php if (!empty($m['external_url'])): ?>
                                        <a href="<?= Response::e((string) $m['external_url']) ?>" target="_blank" rel="noopener" class="btn btn-secondary btn-sm">
                                            <i class="fas <?= $type === 'video' ? 'fa-play' : 'fa-arrow-up-right-from-square' ?>"></i>
                                            <?= $type === 'video' ? 'Watch' : 'Open' ?>
                                        </a>
                                    <?php endif; ?>
                                    <?php if (!empty($m['file_path'])): ?>
                                        <a href="<?= Response::e(BASE_URL . '/api/student/download.php?type=material&id=' . (int) $m['id']) ?>" target="_blank" rel="noopener" class="btn btn-secondary btn-sm">
                                            <i class="fas fa-download"></i> Download
                                        </a>
                                    <?php endif; ?>
                                    <button type="button"
                                            class="btn btn-sm <?= $isDone ? 'btn-primary' : 'btn-outline' ?> js-toggle-complete"
                                            data-id="<?= (int) $m['id'] ?>"
                                            data-done="<?= $isDone ? '1' : '0' ?>">
                                        <i class="fas <?= $isDone ? 'fa-circle-check' : 'fa-circle' ?>"></i>
                                        <span><?= $isDone ? 'Completed' : 'Mark Done' ?></span>
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="st-empty">
            <i class="fas fa-folder-open"></i>
            No learning materials published for your enrolled courses yet.
        </div>
    <?php endif; ?>
</section>

<!-- Assignments & Submissions -->
<section id="assignments" class="st-card">
    <div class="st-card-head">
        <h3 class="st-card-title"><i class="fas fa-tasks"></i> Assignments &amp; Submissions</h3>
    </div>

    <?php if ($assignments !== []): ?>
        <div class="st-list">
            <?php foreach ($assignments as $a):
                $subStatus = (string) ($a['submission_status'] ?? '');
                $badgeClass = match ($subStatus) {
                    'graded'    => 'st-badge-success',
                    'submitted' => 'st-badge-wine',
                    'late'      => 'st-badge-warning',
                    'resubmit'  => 'st-badge-danger',
                    default     => 'st-badge-beige',
                };
                $badgeText = $subStatus !== '' ? ucfirst($subStatus) : 'Pending';
                ?>
                <div class="st-item" style="flex-direction:column;align-items:stretch;gap:0.75rem;">
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:0.75rem;flex-wrap:wrap;">
                        <div>
                            <div class="st-item-title"><?= Response::e((string) $a['title']) ?></div>
                            <div class="st-item-meta">
                                <?= Response::e((string) $a['batch_name']) ?>
                                &bull; Max Marks: <?= (int) $a['max_marks'] ?>
                                <?php if (!empty($a['due_date'])): ?>
                                    &bull; Due: <?= Response::e(student_format_date((string) $a['due_date'], 'd M Y, h:i A')) ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <span class="st-badge <?= $badgeClass ?>"><?= Response::e($badgeText) ?></span>
                    </div>

                    <?php if (!empty($a['instructions'])): ?>
                        <div style="font-size:var(--text-sm);color:var(--color-charcoal);background:var(--color-white);padding:0.625rem 0.75rem;border-radius:var(--radius-sm);border:1px solid var(--color-border);">
                            <?= nl2br(Response::e((string) $a['instructions'])) ?>
                        </div>
                    <?php endif; ?>

                    <div style="display:flex;flex-wrap:wrap;gap:0.5rem;align-items:center;">
                        <?php if (!empty($a['attachment_path'])): ?>
                            <a href="<?= Response::e(BASE_URL . '/api/student/download.php?type=assignment&id=' . (int) $a['id']) ?>" target="_blank" rel="noopener" class="btn btn-secondary btn-sm">
                                <i class="fas fa-paperclip"></i> Reference File
                            </a>
                        <?php endif; ?>
                        <?php if (!empty($a['submission_file'])): ?>
                            <a href="<?= Response::e(BASE_URL . '/api/student/download.php?type=submission&id=' . (int) $a['submission_id']) ?>" target="_blank" rel="noopener" class="btn btn-secondary btn-sm">
                                <i class="fas fa-file-arrow-down"></i> My Uploaded File
                            </a>
                        <?php endif; ?>
                    </div>

                    <?php if ($subStatus === 'graded'): ?>
                        <div style="padding:0.75rem;border-radius:var(--radius-md);background:var(--color-success-soft);border:1px solid var(--color-success);font-size:var(--text-sm);">
                            <strong>Marks Obtained:</strong> <?= Response::e((string) $a['marks_obtained']) ?> / <?= (int) $a['max_marks'] ?>
                            <?php if (!empty($a['feedback'])): ?>
                                <div style="margin-top:0.25rem;"><strong>Feedback:</strong> <?= Response::e((string) $a['feedback']) ?></div>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <form class="js-assignment-form" data-assignment-id="<?= (int) $a['id'] ?>" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:0.5rem;border-top:1px dashed var(--color-border);padding-top:0.75rem;">
                            <textarea name="submission_text" class="form-control" rows="2" placeholder="Write your answer or submission notes..."><?= Response::e((string) ($a['submission_text'] ?? '')) ?></textarea>
                            <div style="display:flex;flex-wrap:wrap;gap:0.5rem;align-items:center;justify-content:space-between;">
                                <input type="file" name="file" class="form-control" style="max-width:320px;" accept=".pdf,.doc,.docx,.ppt,.pptx,.txt,.zip,.jpg,.jpeg,.png">
                                <button type="submit" class="btn btn-primary btn-sm">
                                    <i class="fas fa-upload"></i> <?= $subStatus !== '' ? 'Update Submission' : 'Submit Assignment' ?>
                                </button>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="st-empty">
            <i class="fas fa-clipboard-list"></i>
            No assignments posted for your batches yet.
        </div>
    <?php endif; ?>
</section>

<script>
(function () {
  const totalMats = <?= (int) $totalMats ?>;
  let completed = <?= (int) $completedCount ?>;

  function refreshBar() {
    const pct = totalMats > 0 ? Math.round((completed / totalMats) * 100) : 0;
    const countEl = document.getElementById('stCompletedCount');
    const badgeEl = document.getElementById('stProgressBadge');
    const fillEl = document.getElementById('stProgressFill');
    if (countEl) countEl.textContent = String(completed);
    if (badgeEl) badgeEl.textContent = pct + '% Complete';
    if (fillEl) fillEl.style.width = pct + '%';
  }

  document.querySelectorAll('.js-toggle-complete').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const id = Number(btn.dataset.id);
      btn.disabled = true;
      try {
        const res = await window.stPostJson(window.SKILLAM_BASE + '/api/student/learning.php', {
          action: 'toggle_complete',
          material_id: id
        });
        const done = !!res.data.completed;
        const wasDone = btn.dataset.done === '1';
        if (done && !wasDone) completed++;
        if (!done && wasDone) completed = Math.max(0, completed - 1);
        btn.dataset.done = done ? '1' : '0';
        btn.classList.toggle('btn-primary', done);
        btn.classList.toggle('btn-outline', !done);
        btn.innerHTML = `<i class="fas ${done ? 'fa-circle-check' : 'fa-circle'}"></i><span>${done ? 'Completed' : 'Mark Done'}</span>`;
        refreshBar();
        window.stToast(res.message);
      } catch (err) {
        window.stToast(err.message, true);
      } finally {
        btn.disabled = false;
      }
    });
  });

  document.querySelectorAll('.js-assignment-form').forEach((form) => {
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const btn = form.querySelector('button[type="submit"]');
      const fd = new FormData(form);
      fd.append('action', 'submit_assignment');
      fd.append('assignment_id', form.dataset.assignmentId);
      fd.append('csrf_token', window.stCsrf());
      if (btn) btn.disabled = true;
      try {
        const res = await fetch(window.SKILLAM_BASE + '/api/student/learning.php', {
          method: 'POST',
          headers: { 'X-CSRF-Token': window.stCsrf() },
          body: fd
        });
        const data = await res.json();
        if (!res.ok || !data.ok) throw new Error(data.message || 'Submission failed');
        window.stToast(data.message);
        setTimeout(() => window.location.reload(), 700);
      } catch (err) {
        window.stToast(err.message, true);
        if (btn) btn.disabled = false;
      }
    });
  });
})();
</script>

<?php student_render_footer('learning', $ctx); ?>
