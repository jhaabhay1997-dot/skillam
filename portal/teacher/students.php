<?php
/**
 * Teacher Portal — Batch-wise Student Lists & Academic Progress
 */

declare(strict_types=1);

require_once __DIR__ . '/_layout.php';

$ctx = teacher_resolve_context();
$preselectedBatch = (int) ($_GET['batch_id'] ?? 0);
teacher_render_header('Batches & Students', 'students', $ctx);
?>

<div class="tr-card">
    <div class="tr-card-head">
        <h2 class="tr-card-title"><i class="fas fa-user-graduate"></i> Batch-wise Student Roster & Progress</h2>
    </div>

    <div class="tr-form-grid" style="margin-bottom:0.85rem;">
        <div class="tr-field">
            <label for="stBatchFilter">Filter by Assigned Batch</label>
            <select id="stBatchFilter" class="tr-select">
                <option value="0">All Assigned Batches (<?= count($ctx['batches']) ?>)</option>
                <?php foreach ($ctx['batches'] as $b): ?>
                    <option value="<?= (int) $b['id'] ?>" <?= $preselectedBatch === (int) $b['id'] ? 'selected' : '' ?>>
                        <?= Response::e($b['batch_code'] . ' — ' . $b['batch_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="tr-field">
            <label for="stSearchInput">Search Student (Name, U-Card, Phone)</label>
            <input type="search" id="stSearchInput" class="tr-input" placeholder="Type name or U-Card...">
        </div>
    </div>

    <div id="stListWrap" class="tr-table-wrap">
        <div class="tr-empty">Loading student roster...</div>
    </div>
</div>

<!-- Student Progress Detail Modal -->
<div id="stDetailModal" class="tr-modal" role="dialog" aria-modal="true" aria-labelledby="stModalTitle">
    <div class="tr-modal-card">
        <div class="tr-card-head">
            <h3 id="stModalTitle" class="tr-card-title">Student Academic Progress</h3>
            <button type="button" class="tr-btn tr-btn-sm tr-btn-outline" onclick="closeStudentModal()">Close</button>
        </div>
        <div id="stModalBody">Loading...</div>
    </div>
</div>

<script>
(function () {
    const apiUrl = <?= json_encode(BASE_URL . '/api/teacher/students.php') ?>;
    const batchSel = document.getElementById('stBatchFilter');
    const searchInp = document.getElementById('stSearchInput');
    const listWrap = document.getElementById('stListWrap');
    const modal = document.getElementById('stDetailModal');
    const modalBody = document.getElementById('stModalBody');
    let timer = null;

    async function loadStudents() {
        const batchId = batchSel.value;
        const q = searchInp.value.trim();
        const url = `${apiUrl}?action=list&batch_id=${encodeURIComponent(batchId)}&q=${encodeURIComponent(q)}`;
        try {
            const res = await trFetch(url);
            const rows = res.data.students || [];
            if (!rows.length) {
                listWrap.innerHTML = '<div class="tr-empty">No students found for the selected batch/filter.</div>';
                return;
            }
            let html = `<table class="tr-table">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Batch</th>
                        <th>Attendance</th>
                        <th>Assignments</th>
                        <th>Avg Score</th>
                        <th>Action</th>
                    </tr>
                </thead><tbody>`;
            for (const s of rows) {
                const name = trEscape(((s.u_f_name || '') + ' ' + (s.u_l_name || '')).trim() || 'Student');
                const att = s.attendance_pct !== null ? `${s.attendance_pct}%` : '—';
                const asgn = `${s.submitted_assignments || 0}/${s.total_assignments || 0}`;
                const avg = s.avg_assignment_pct !== null ? `${s.avg_assignment_pct}%` : '—';
                html += `<tr>
                    <td>
                        <div style="font-weight:700;color:var(--color-deep-wine);">${name}</div>
                        <div style="font-size:0.78rem;color:var(--color-text-muted);">${trEscape(s.user_id)} · ${trEscape(s.u_phone || '')}</div>
                    </td>
                    <td><span class="tr-badge">${trEscape(s.batch_code)}</span></td>
                    <td><strong>${att}</strong></td>
                    <td>${asgn}</td>
                    <td>${avg}</td>
                    <td>
                        <button type="button" class="tr-btn tr-btn-sm tr-btn-beige" onclick="openStudentDetail(${Number(s.student_id)})">
                            Progress
                        </button>
                    </td>
                </tr>`;
            }
            html += '</tbody></table>';
            listWrap.innerHTML = html;
        } catch (err) {
            listWrap.innerHTML = `<div class="tr-empty">${trEscape(err.message)}</div>`;
        }
    }

    window.openStudentDetail = async function (studentId) {
        modal.classList.add('open');
        modalBody.innerHTML = '<div class="tr-empty">Loading academic progress...</div>';
        try {
            const res = await trFetch(`${apiUrl}?action=detail&student_id=${studentId}`);
            const d = res.data;
            const st = d.student;
            const att = d.attendance || {};
            const totAtt = Number(att.total_days || 0);
            const presAtt = Number(att.present_days || 0) + Number(att.late_days || 0);
            const attPct = totAtt > 0 ? Math.round((presAtt / totAtt) * 1000) / 10 : 0;

            let html = `
                <div style="padding:0.85rem;border-radius:var(--radius-lg);background:var(--color-light-beige);margin-bottom:1rem;">
                    <div style="font-weight:700;font-size:1.05rem;color:var(--color-deep-wine);">
                        ${trEscape((st.u_f_name || '') + ' ' + (st.u_l_name || ''))}
                    </div>
                    <div style="font-size:0.82rem;color:var(--color-text-muted);margin-top:0.2rem;">
                        U-Card: <strong>${trEscape(st.user_id)}</strong> · Phone: ${trEscape(st.u_phone || '—')} · Email: ${trEscape(st.u_email || '—')}
                    </div>
                </div>
                <div class="tr-kpi-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:1rem;">
                    <div class="tr-kpi-card"><div class="tr-kpi-label">Attendance</div><div class="tr-kpi-value" style="font-size:1.25rem;">${attPct}%</div><div class="tr-kpi-meta">${presAtt}/${totAtt} days</div></div>
                    <div class="tr-kpi-card"><div class="tr-kpi-label">Assignments</div><div class="tr-kpi-value" style="font-size:1.25rem;">${(d.submissions || []).filter(x => x.submission_status).length}/${(d.submissions || []).length}</div><div class="tr-kpi-meta">Submitted</div></div>
                    <div class="tr-kpi-card"><div class="tr-kpi-label">Exams Taken</div><div class="tr-kpi-value" style="font-size:1.25rem;">${(d.exam_results || []).length}</div><div class="tr-kpi-meta">Evaluated</div></div>
                </div>
                <h4 style="margin:0.75rem 0 0.4rem;color:var(--color-deep-wine);">Assignments</h4>
            `;

            if (!(d.submissions || []).length) {
                html += '<p style="font-size:0.85rem;color:var(--color-text-muted);">No published assignments in assigned batches.</p>';
            } else {
                html += '<div class="tr-table-wrap"><table class="tr-table"><thead><tr><th>Title</th><th>Status</th><th>Marks</th></tr></thead><tbody>';
                for (const sub of d.submissions) {
                    const stLabel = sub.submission_status || 'pending';
                    const marks = sub.marks_obtained !== null ? `${sub.marks_obtained} / ${sub.max_marks}` : '—';
                    html += `<tr><td>${trEscape(sub.title)}</td><td><span class="tr-badge">${trEscape(stLabel)}</span></td><td>${marks}</td></tr>`;
                }
                html += '</tbody></table></div>';
            }

            if ((d.exam_results || []).length) {
                html += '<h4 style="margin:1rem 0 0.4rem;color:var(--color-deep-wine);">Exam Results</h4><div class="tr-table-wrap"><table class="tr-table"><thead><tr><th>Exam</th><th>Score</th><th>Result</th></tr></thead><tbody>';
                for (const er of d.exam_results) {
                    html += `<tr><td>${trEscape(er.ex_title)}</td><td>${er.obtained_marks}/${er.total_marks} (${er.percentage}%)</td><td><span class="tr-badge ${Number(er.passed) ? 'tr-badge-success' : 'tr-badge-danger'}">${Number(er.passed) ? 'Pass' : 'Needs Review'}</span></td></tr>`;
                }
                html += '</tbody></table></div>';
            }

            modalBody.innerHTML = html;
        } catch (err) {
            modalBody.innerHTML = `<div class="tr-empty">${trEscape(err.message)}</div>`;
        }
    };

    window.closeStudentModal = function () {
        modal.classList.remove('open');
    };
    modal.addEventListener('click', (e) => {
        if (e.target === modal) closeStudentModal();
    });

    batchSel.addEventListener('change', loadStudents);
    searchInp.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(loadStudents, 250);
    });

    loadStudents();
})();
</script>

<?php teacher_render_footer('students', $ctx); ?>
