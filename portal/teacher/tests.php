<?php
/**
 * Teacher Portal — Test Creation (when permitted) & Student Performance Charts
 */

declare(strict_types=1);

require_once __DIR__ . '/_layout.php';

$ctx = teacher_resolve_context();
teacher_render_header('Tests & Performance Analytics', 'tests', $ctx);
?>

<div class="tr-grid-2">
    <!-- Batch Performance Comparison Chart -->
    <section class="tr-card">
        <div class="tr-card-head">
            <h2 class="tr-card-title"><i class="fas fa-chart-column"></i> Batch Performance Overview</h2>
        </div>
        <div id="batchChartWrap">
            <div class="tr-empty">Loading batch performance chart...</div>
        </div>
    </section>

    <!-- Exam Score Distribution Chart -->
    <section class="tr-card">
        <div class="tr-card-head">
            <h2 class="tr-card-title"><i class="fas fa-chart-pie"></i> Student Exam Score Distribution</h2>
        </div>
        <div id="distChartWrap">
            <div class="tr-empty">Loading score distribution...</div>
        </div>
    </section>
</div>

<!-- Student Exam Performance Table -->
<section class="tr-card">
    <div class="tr-card-head">
        <h2 class="tr-card-title"><i class="fas fa-ranking-star"></i> Student Exam Performance</h2>
    </div>
    <div id="perfTableWrap" class="tr-table-wrap">
        <div class="tr-empty">Loading student performance...</div>
    </div>
</section>

<!-- Test Creation & Question Bank (Permission-Gated) -->
<section class="tr-card">
    <div class="tr-card-head">
        <h2 class="tr-card-title"><i class="fas fa-file-pen"></i> Test Creation & Question Bank</h2>
        <span class="tr-badge <?= $ctx['can_create_tests'] ? 'tr-badge-success' : 'tr-badge-warn' ?>">
            <?= $ctx['can_create_tests'] ? 'Permitted' : 'View Only (Admin Permission Required)' ?>
        </span>
    </div>

    <?php if (!$ctx['can_create_tests']): ?>
        <div class="tr-alert tr-alert-info">
            <i class="fas fa-lock"></i>
            <div>
                Test creation is currently restricted to Administrators, Exam Managers, or Teachers granted test-creation permission.
                You can still view all student performance charts above for your assigned batches.
            </div>
        </div>
    <?php else: ?>
        <div class="tr-grid-2">
            <!-- Create Test Form -->
            <form id="createTestForm" style="padding:1rem;border:1px solid var(--color-border);border-radius:var(--radius-lg);background:var(--color-warm-cream);">
                <h3 style="margin:0 0 0.75rem;font-size:1rem;color:var(--color-deep-wine);">Create New Test</h3>
                <div class="tr-field" style="margin-bottom:0.65rem;">
                    <label for="testCourse">Exam Course Category *</label>
                    <select id="testCourse" name="cou_id" class="tr-select" required></select>
                </div>
                <div class="tr-field" style="margin-bottom:0.65rem;">
                    <label for="testTitle">Test Title *</label>
                    <input type="text" id="testTitle" name="ex_title" class="tr-input" required placeholder="e.g. Spoken English Mid-Term">
                </div>
                <div class="tr-form-grid" style="margin-bottom:0.65rem;">
                    <div class="tr-field">
                        <label for="testTime">Duration (Minutes)</label>
                        <input type="number" id="testTime" name="ex_time_limit" class="tr-input" value="30" min="5">
                    </div>
                    <div class="tr-field">
                        <label for="testDisplayLimit">Questions to Display</label>
                        <input type="number" id="testDisplayLimit" name="ex_questlimit_display" class="tr-input" value="20" min="1">
                    </div>
                    <div class="tr-field">
                        <label for="testPassPct">Pass Percentage (%)</label>
                        <input type="number" id="testPassPct" name="pass_percentage" class="tr-input" value="50" min="1" max="100">
                    </div>
                    <div class="tr-field" style="display:flex;align-items:flex-end;">
                        <label style="display:flex;align-items:center;gap:0.4rem;margin:0;padding-bottom:0.6rem;">
                            <input type="checkbox" name="is_published" value="1" checked> Publish immediately
                        </label>
                    </div>
                </div>
                <div class="tr-field" style="margin-bottom:0.75rem;">
                    <label for="testDesc">Description</label>
                    <textarea id="testDesc" name="ex_description" class="tr-textarea" placeholder="Test syllabus or instructions..."></textarea>
                </div>
                <button type="submit" class="tr-btn tr-btn-primary">
                    <i class="fas fa-plus"></i> Create Test
                </button>
            </form>

            <!-- Add Question Form -->
            <form id="addQuestionForm" style="padding:1rem;border:1px solid var(--color-border);border-radius:var(--radius-lg);background:var(--color-warm-cream);">
                <h3 style="margin:0 0 0.75rem;font-size:1rem;color:var(--color-deep-wine);">Add Question to Test</h3>
                <div class="tr-form-grid" style="margin-bottom:0.65rem;">
                    <div class="tr-field">
                        <label for="qExamId">Select Test *</label>
                        <select id="qExamId" name="exam_id" class="tr-select" required></select>
                    </div>
                    <div class="tr-field">
                        <label for="qType">Question Type</label>
                        <select id="qType" name="question_type" class="tr-select">
                            <option value="single_mcq">Single Choice MCQ</option>
                            <option value="true_false">True / False</option>
                            <option value="short_answer">Short Answer</option>
                            <option value="descriptive">Descriptive</option>
                        </select>
                    </div>
                </div>
                <div class="tr-field" style="margin-bottom:0.65rem;">
                    <label for="qText">Question Text *</label>
                    <textarea id="qText" name="exam_question" class="tr-textarea" required placeholder="Enter question..."></textarea>
                </div>
                <div id="mcqOptionsWrap" class="tr-form-grid" style="margin-bottom:0.65rem;">
                    <div class="tr-field"><label>Option A</label><input type="text" name="exam_ch1" class="tr-input"></div>
                    <div class="tr-field"><label>Option B</label><input type="text" name="exam_ch2" class="tr-input"></div>
                    <div class="tr-field"><label>Option C</label><input type="text" name="exam_ch3" class="tr-input"></div>
                    <div class="tr-field"><label>Option D</label><input type="text" name="exam_ch4" class="tr-input"></div>
                </div>
                <div class="tr-form-grid" style="margin-bottom:0.75rem;">
                    <div class="tr-field">
                        <label for="qAns">Correct Answer</label>
                        <input type="text" id="qAns" name="exam_answer" class="tr-input" placeholder="Exact option text or True/False">
                    </div>
                    <div class="tr-field">
                        <label for="qMarks">Marks</label>
                        <input type="number" id="qMarks" name="marks" class="tr-input" value="1" step="0.5" min="0.5">
                    </div>
                </div>
                <button type="submit" class="tr-btn tr-btn-beige">
                    <i class="fas fa-plus"></i> Add Question
                </button>
            </form>
        </div>
    <?php endif; ?>
</section>

<script>
(function () {
    const apiUrl = <?= json_encode(BASE_URL . '/api/teacher/tests.php') ?>;
    const canCreate = <?= json_encode($ctx['can_create_tests']) ?>;

    function renderBarRow(label, pct, color) {
        const w = Math.min(100, Math.max(0, Number(pct || 0)));
        return `
            <div style="margin-bottom:0.45rem;">
                <div style="display:flex;justify-content:space-between;font-size:0.78rem;font-weight:600;">
                    <span>${trEscape(label)}</span>
                    <span>${w}%</span>
                </div>
                <div class="tr-progress" style="height:9px;">
                    <div class="tr-progress-fill" style="width:${w}%;background:${color};"></div>
                </div>
            </div>
        `;
    }

    async function loadAnalytics() {
        try {
            const res = await trFetch(`${apiUrl}?action=overview`);
            const d = res.data;

            // Batch Chart
            const batchWrap = document.getElementById('batchChartWrap');
            const batches = d.batch_analytics || [];
            if (!batches.length) {
                batchWrap.innerHTML = '<div class="tr-empty">No assigned batches to chart.</div>';
            } else {
                batchWrap.innerHTML = batches.map(b => `
                    <div style="padding:0.75rem;border:1px solid var(--color-border);border-radius:var(--radius-lg);margin-bottom:0.65rem;background:var(--color-warm-cream);">
                        <div style="font-weight:700;color:var(--color-deep-wine);margin-bottom:0.45rem;">
                            ${trEscape(b.batch_code)} — ${trEscape(b.batch_name)}
                        </div>
                        ${renderBarRow('Attendance', b.attendance_pct, 'var(--color-success)')}
                        ${renderBarRow('Assignment Avg', b.assignment_pct, 'var(--color-wine)')}
                        ${renderBarRow('Exam Avg', b.exam_pct, 'var(--color-gold)')}
                    </div>
                `).join('');
            }

            // Score Distribution Chart
            const distWrap = document.getElementById('distChartWrap');
            const dist = d.score_distribution || {};
            const distEntries = Object.entries(dist);
            const totalScored = distEntries.reduce((acc, [, v]) => acc + Number(v), 0);
            if (!totalScored) {
                distWrap.innerHTML = '<div class="tr-empty">No evaluated exam results yet for your students.</div>';
            } else {
                const colors = { '0-39%': 'var(--color-danger)', '40-59%': 'var(--color-warning)', '60-79%': 'var(--color-wine)', '80-100%': 'var(--color-success)' };
                distWrap.innerHTML = distEntries.map(([label, cnt]) => {
                    const pct = Math.round((Number(cnt) / totalScored) * 100);
                    return `
                        <div style="margin-bottom:0.85rem;">
                            <div style="display:flex;justify-content:space-between;font-size:0.85rem;font-weight:600;margin-bottom:0.25rem;">
                                <span>Score Range ${trEscape(label)}</span>
                                <span>${cnt} attempt(s) (${pct}%)</span>
                            </div>
                            <div class="tr-progress" style="height:12px;">
                                <div class="tr-progress-fill" style="width:${pct}%;background:${colors[label] || 'var(--color-wine)'};"></div>
                            </div>
                        </div>
                    `;
                }).join('');
            }

            // Student Performance Table
            const perfWrap = document.getElementById('perfTableWrap');
            const perf = d.student_performance || [];
            if (!perf.length) {
                perfWrap.innerHTML = '<div class="tr-empty">No students in assigned batches.</div>';
            } else {
                let html = '<table class="tr-table"><thead><tr><th>Student</th><th>Batch</th><th>Exams Taken</th><th>Average Score</th></tr></thead><tbody>';
                for (const s of perf) {
                    const avg = s.avg_exam_pct !== null ? `${s.avg_exam_pct}%` : '—';
                    html += `<tr>
                        <td><strong>${trEscape(s.student_name)}</strong><br><span style="font-size:0.76rem;color:var(--color-text-muted);">${trEscape(s.user_id)}</span></td>
                        <td><span class="tr-badge">${trEscape(s.batch_code)}</span></td>
                        <td>${s.exam_count}</td>
                        <td><strong>${avg}</strong></td>
                    </tr>`;
                }
                html += '</tbody></table>';
                perfWrap.innerHTML = html;
            }

            if (canCreate) {
                const courseSel = document.getElementById('testCourse');
                const examSel = document.getElementById('qExamId');
                courseSel.innerHTML = (d.exam_courses || []).map(c => `<option value="${c.cou_id}">${trEscape(c.cou_name)}</option>`).join('');
                examSel.innerHTML = (d.exams || []).map(e => `<option value="${e.ex_id}">${trEscape(e.ex_title)} (${e.question_count} Qs)</option>`).join('');
            }
        } catch (err) {
            trToast(err.message, true);
        }
    }

    if (canCreate) {
        const qType = document.getElementById('qType');
        const mcqWrap = document.getElementById('mcqOptionsWrap');
        qType.addEventListener('change', () => {
            mcqWrap.style.display = qType.value === 'single_mcq' ? '' : 'none';
        });

        document.getElementById('createTestForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            const payload = Object.fromEntries(fd.entries());
            payload.action = 'create_exam';
            payload.is_published = fd.get('is_published') ? 1 : 0;
            try {
                const res = await trFetch(apiUrl, { method: 'POST', body: JSON.stringify(payload) });
                trToast(res.message);
                e.target.reset();
                loadAnalytics();
            } catch (err) {
                trToast(err.message, true);
            }
        });

        document.getElementById('addQuestionForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            const payload = Object.fromEntries(fd.entries());
            payload.action = 'add_question';
            try {
                const res = await trFetch(apiUrl, { method: 'POST', body: JSON.stringify(payload) });
                trToast(res.message);
                e.target.reset();
                loadAnalytics();
            } catch (err) {
                trToast(err.message, true);
            }
        });
    }

    loadAnalytics();
})();
</script>

<?php teacher_render_footer('tests', $ctx); ?>
