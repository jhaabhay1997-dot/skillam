<?php
/**
 * Teacher Portal — Assignment Creation & Grading / Evaluation
 */

declare(strict_types=1);

require_once __DIR__ . '/_layout.php';

$ctx = teacher_resolve_context();
$preselectedAssignment = (int) ($_GET['assignment_id'] ?? 0);
teacher_render_header('Assignments & Grading', 'assignments', $ctx);
?>

<div class="tr-grid-2">
    <!-- Create / Edit Assignment -->
    <section class="tr-card">
        <div class="tr-card-head">
            <h2 class="tr-card-title" id="asgnFormTitle"><i class="fas fa-plus-circle"></i> Create Assignment</h2>
            <button type="button" id="asgnResetBtn" class="tr-btn tr-btn-sm tr-btn-outline" style="display:none;" onclick="resetAsgnForm()">New</button>
        </div>

        <form id="asgnForm" enctype="multipart/form-data">
            <input type="hidden" name="id" id="asgnId" value="0">
            <div class="tr-form-grid">
                <div class="tr-field">
                    <label for="asgnBatch">Assigned Batch *</label>
                    <select id="asgnBatch" name="batch_id" class="tr-select" required>
                        <?php if ($ctx['batches'] === []): ?>
                            <option value="">No assigned batches</option>
                        <?php else: ?>
                            <?php foreach ($ctx['batches'] as $b): ?>
                                <option value="<?= (int) $b['id'] ?>"><?= Response::e($b['batch_code'] . ' — ' . $b['batch_name']) ?></option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="tr-field">
                    <label for="asgnMaxMarks">Max Marks</label>
                    <input type="number" id="asgnMaxMarks" name="max_marks" class="tr-input" value="100" min="1" max="1000">
                </div>
                <div class="tr-field">
                    <label for="asgnDueDate">Due Date & Time</label>
                    <input type="datetime-local" id="asgnDueDate" name="due_date" class="tr-input">
                </div>
                <div class="tr-field">
                    <label for="asgnStatus">Status</label>
                    <select id="asgnStatus" name="status" class="tr-select">
                        <option value="published">Published</option>
                        <option value="draft">Draft</option>
                        <option value="closed">Closed</option>
                    </select>
                </div>
            </div>

            <div class="tr-field" style="margin-top:0.75rem;">
                <label for="asgnTitle">Assignment Title *</label>
                <input type="text" id="asgnTitle" name="title" class="tr-input" required placeholder="e.g. Week 2 Practical Worksheet">
            </div>

            <div class="tr-field" style="margin-top:0.75rem;">
                <label for="asgnInstructions">Instructions</label>
                <textarea id="asgnInstructions" name="instructions" class="tr-textarea" placeholder="Explain deliverables, format, and rubric..."></textarea>
            </div>

            <div class="tr-field" style="margin-top:0.75rem;">
                <label for="asgnAttachment">Optional Reference Attachment</label>
                <input type="file" id="asgnAttachment" name="attachment" class="tr-input" style="padding:0.45rem;">
            </div>

            <div style="margin-top:1rem;display:flex;justify-content:flex-end;">
                <button type="submit" id="asgnSubmitBtn" class="tr-btn tr-btn-primary">
                    <i class="fas fa-floppy-disk"></i> Save Assignment
                </button>
            </div>
        </form>
    </section>

    <!-- Assignments List -->
    <section class="tr-card">
        <div class="tr-card-head">
            <h2 class="tr-card-title"><i class="fas fa-list-check"></i> Batch Assignments</h2>
            <select id="asgnFilterBatch" class="tr-select" style="width:auto;min-width:150px;">
                <option value="0">All Batches</option>
                <?php foreach ($ctx['batches'] as $b): ?>
                    <option value="<?= (int) $b['id'] ?>"><?= Response::e($b['batch_code']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div id="asgnListWrap">
            <div class="tr-empty">Loading assignments...</div>
        </div>
    </section>
</div>

<!-- Submissions & Grading Panel -->
<section id="submissionsCard" class="tr-card" style="<?= $preselectedAssignment > 0 ? '' : 'display:none;' ?>">
    <div class="tr-card-head">
        <h2 class="tr-card-title" id="subPanelTitle"><i class="fas fa-marker"></i> Submissions & Evaluation</h2>
        <button type="button" class="tr-btn tr-btn-sm tr-btn-outline" onclick="document.getElementById('submissionsCard').style.display='none'">Hide</button>
    </div>
    <div id="subTableWrap" class="tr-table-wrap">
        <div class="tr-empty">Select an assignment to evaluate submissions.</div>
    </div>
</section>

<script>
(function () {
    const apiUrl = <?= json_encode(BASE_URL . '/api/teacher/assignments.php') ?>;
    const form = document.getElementById('asgnForm');
    const listWrap = document.getElementById('asgnListWrap');
    const filterSel = document.getElementById('asgnFilterBatch');
    const subCard = document.getElementById('submissionsCard');
    const subWrap = document.getElementById('subTableWrap');
    const subTitle = document.getElementById('subPanelTitle');
    let cachedAssignments = [];
    let activeAssignmentId = <?= $preselectedAssignment ?>;

    async function loadAssignments() {
        listWrap.innerHTML = '<div class="tr-empty">Loading...</div>';
        try {
            const res = await trFetch(`${apiUrl}?batch_id=${filterSel.value}`);
            cachedAssignments = res.data.assignments || [];
            if (!cachedAssignments.length) {
                listWrap.innerHTML = '<div class="tr-empty">No assignments created yet.</div>';
                return;
            }
            listWrap.innerHTML = cachedAssignments.map(a => `
                <div style="padding:0.85rem;border:1px solid var(--color-border);border-radius:var(--radius-lg);margin-bottom:0.65rem;background:var(--color-warm-cream);">
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:0.5rem;flex-wrap:wrap;">
                        <div>
                            <div style="font-weight:700;color:var(--color-deep-wine);">${trEscape(a.title)}</div>
                            <div style="font-size:0.78rem;color:var(--color-text-muted);margin-top:0.2rem;">
                                <span class="tr-badge">${trEscape(a.batch_code)}</span>
                                Max: ${a.max_marks} · Submissions: ${a.total_submissions}/${a.total_students}
                                ${Number(a.pending_evaluations) > 0 ? `<span class="tr-badge tr-badge-warn">${a.pending_evaluations} Pending</span>` : ''}
                            </div>
                        </div>
                        <span class="tr-badge ${a.status === 'published' ? 'tr-badge-success' : ''}">${trEscape(a.status)}</span>
                    </div>
                    <div style="display:flex;gap:0.4rem;flex-wrap:wrap;margin-top:0.65rem;">
                        <button type="button" class="tr-btn tr-btn-sm tr-btn-primary" onclick="loadSubmissions(${a.id})">
                            <i class="fas fa-marker"></i> Evaluate (${a.total_submissions})
                        </button>
                        <button type="button" class="tr-btn tr-btn-sm tr-btn-outline" onclick="editAssignment(${a.id})">Edit</button>
                        <button type="button" class="tr-btn tr-btn-sm tr-btn-danger" onclick="deleteAssignment(${a.id})">Delete</button>
                    </div>
                </div>
            `).join('');
        } catch (err) {
            listWrap.innerHTML = `<div class="tr-empty">${trEscape(err.message)}</div>`;
        }
    }

    window.loadSubmissions = async function (assignmentId) {
        activeAssignmentId = assignmentId;
        subCard.style.display = '';
        subWrap.innerHTML = '<div class="tr-empty">Loading student submissions...</div>';
        subCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
        try {
            const res = await trFetch(`${apiUrl}?action=submissions&assignment_id=${assignmentId}`);
            const a = res.data.assignment;
            const rows = res.data.submissions || [];
            subTitle.innerHTML = `<i class="fas fa-marker"></i> Evaluate: ${trEscape(a.title)} (Max ${a.max_marks})`;
            if (!rows.length) {
                subWrap.innerHTML = '<div class="tr-empty">No active students in this batch.</div>';
                return;
            }
            let html = '<table class="tr-table"><thead><tr><th>Student</th><th>Status</th><th>Submission</th><th>Marks & Feedback</th><th>Save</th></tr></thead><tbody>';
            for (const s of rows) {
                const name = trEscape(((s.u_f_name || '') + ' ' + (s.u_l_name || '')).trim());
                const hasSub = Number(s.submission_id || 0) > 0;
                const fileLink = s.file_path
                    ? `<a class="tr-btn tr-btn-sm tr-btn-outline" target="_blank" href="${apiUrl}?action=download_submission&submission_id=${s.submission_id}"><i class="fas fa-paperclip"></i> File</a>`
                    : '';
                const badgeCls = s.submission_status === 'graded' ? 'tr-badge-success' : (s.submission_status === 'not_submitted' ? '' : 'tr-badge-warn');
                html += `<tr>
                    <td><strong>${name}</strong><br><span style="font-size:0.76rem;color:var(--color-text-muted);">${trEscape(s.user_id)}</span></td>
                    <td><span class="tr-badge ${badgeCls}">${trEscape(s.submission_status)}</span></td>
                    <td style="max-width:240px;">
                        ${hasSub ? `<div style="font-size:0.82rem;margin-bottom:0.3rem;">${trEscape(s.submission_text || '—')}</div>${fileLink}` : '<span style="color:var(--color-text-muted);font-size:0.82rem;">Not submitted</span>'}
                    </td>
                    <td>
                        ${hasSub ? `
                            <div style="display:flex;flex-direction:column;gap:0.35rem;min-width:180px;">
                                <div style="display:flex;gap:0.35rem;">
                                    <input type="number" step="0.5" min="0" max="${a.max_marks}" id="marks_${s.submission_id}" class="tr-input" style="min-height:36px;" placeholder="Marks" value="${s.marks_obtained !== null ? s.marks_obtained : ''}">
                                    <select id="stat_${s.submission_id}" class="tr-select" style="min-height:36px;">
                                        <option value="graded" ${s.submission_status !== 'resubmit' ? 'selected' : ''}>Graded</option>
                                        <option value="resubmit" ${s.submission_status === 'resubmit' ? 'selected' : ''}>Resubmit</option>
                                    </select>
                                </div>
                                <input type="text" id="fb_${s.submission_id}" class="tr-input" style="min-height:36px;" placeholder="Feedback..." value="${trEscape(s.feedback || '')}">
                            </div>
                        ` : '—'}
                    </td>
                    <td>
                        ${hasSub ? `<button type="button" class="tr-btn tr-btn-sm tr-btn-primary" onclick="gradeSub(${s.submission_id})">Save</button>` : ''}
                    </td>
                </tr>`;
            }
            html += '</tbody></table>';
            subWrap.innerHTML = html;
        } catch (err) {
            subWrap.innerHTML = `<div class="tr-empty">${trEscape(err.message)}</div>`;
        }
    };

    window.gradeSub = async function (submissionId) {
        const marks = document.getElementById(`marks_${submissionId}`).value;
        const status = document.getElementById(`stat_${submissionId}`).value;
        const feedback = document.getElementById(`fb_${submissionId}`).value;
        try {
            const res = await trFetch(apiUrl, {
                method: 'POST',
                body: JSON.stringify({
                    action: 'grade',
                    submission_id: submissionId,
                    marks_obtained: marks,
                    status,
                    feedback
                })
            });
            trToast(res.message);
            loadSubmissions(activeAssignmentId);
            loadAssignments();
        } catch (err) {
            trToast(err.message, true);
        }
    };

    window.editAssignment = function (id) {
        const a = cachedAssignments.find(x => Number(x.id) === Number(id));
        if (!a) return;
        document.getElementById('asgnId').value = a.id;
        document.getElementById('asgnBatch').value = a.batch_id;
        document.getElementById('asgnTitle').value = a.title || '';
        document.getElementById('asgnInstructions').value = a.instructions || '';
        document.getElementById('asgnMaxMarks').value = a.max_marks || 100;
        document.getElementById('asgnStatus').value = a.status || 'published';
        document.getElementById('asgnDueDate').value = a.due_date ? a.due_date.replace(' ', 'T').slice(0, 16) : '';
        document.getElementById('asgnFormTitle').innerHTML = '<i class="fas fa-pen"></i> Edit Assignment';
        document.getElementById('asgnResetBtn').style.display = '';
        window.scrollTo({ top: 0, behavior: 'smooth' });
    };

    window.resetAsgnForm = function () {
        form.reset();
        document.getElementById('asgnId').value = '0';
        document.getElementById('asgnFormTitle').innerHTML = '<i class="fas fa-plus-circle"></i> Create Assignment';
        document.getElementById('asgnResetBtn').style.display = 'none';
    };

    window.deleteAssignment = async function (id) {
        if (!confirm('Delete this assignment and all its submissions?')) return;
        try {
            const res = await trFetch(apiUrl, { method: 'POST', body: JSON.stringify({ action: 'delete', id }) });
            trToast(res.message);
            loadAssignments();
        } catch (err) {
            trToast(err.message, true);
        }
    };

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const btn = document.getElementById('asgnSubmitBtn');
        btn.disabled = true;
        try {
            const fd = new FormData(form);
            const res = await trFetch(apiUrl, { method: 'POST', body: fd });
            trToast(res.message);
            resetAsgnForm();
            loadAssignments();
        } catch (err) {
            trToast(err.message, true);
        } finally {
            btn.disabled = false;
        }
    });

    filterSel.addEventListener('change', loadAssignments);
    loadAssignments();
    if (activeAssignmentId > 0) loadSubmissions(activeAssignmentId);
})();
</script>

<?php teacher_render_footer('assignments', $ctx); ?>
