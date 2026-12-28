<?php
/**
 * Teacher Portal — Mobile-Friendly Attendance Marking & History
 */

declare(strict_types=1);

require_once __DIR__ . '/_layout.php';

$ctx = teacher_resolve_context();
$preselectedBatch = (int) ($_GET['batch_id'] ?? ($ctx['batch_ids'][0] ?? 0));
$initialTab = ($_GET['tab'] ?? '') === 'history' ? 'history' : 'mark';
teacher_render_header('Attendance', 'attendance', $ctx);
?>

<div class="tr-tabs">
    <button type="button" class="tr-tab <?= $initialTab === 'mark' ? 'active' : '' ?>" data-tab="mark">
        <i class="fas fa-clipboard-check"></i> Mark Attendance
    </button>
    <button type="button" class="tr-tab <?= $initialTab === 'history' ? 'active' : '' ?>" data-tab="history">
        <i class="fas fa-clock-rotate-left"></i> Attendance History & Export
    </button>
</div>

<!-- Tab 1: Mark Attendance -->
<section id="tabMark" class="tr-card" style="<?= $initialTab === 'mark' ? '' : 'display:none;' ?>">
    <div class="tr-card-head">
        <h2 class="tr-card-title"><i class="fas fa-user-check"></i> Daily Attendance Sheet</h2>
        <div style="display:flex;gap:0.4rem;flex-wrap:wrap;">
            <button type="button" class="tr-btn tr-btn-sm tr-btn-outline" onclick="markAll('present')">All Present</button>
            <button type="button" class="tr-btn tr-btn-sm tr-btn-outline" onclick="markAll('absent')">All Absent</button>
        </div>
    </div>

    <div class="tr-form-grid" style="margin-bottom:1rem;">
        <div class="tr-field">
            <label for="attBatch">Assigned Batch</label>
            <select id="attBatch" class="tr-select">
                <?php if ($ctx['batches'] === []): ?>
                    <option value="0">No assigned batches</option>
                <?php else: ?>
                    <?php foreach ($ctx['batches'] as $b): ?>
                        <option value="<?= (int) $b['id'] ?>" <?= $preselectedBatch === (int) $b['id'] ? 'selected' : '' ?>>
                            <?= Response::e($b['batch_code'] . ' — ' . $b['batch_name']) ?>
                        </option>
                    <?php endforeach; ?>
                <?php endif; ?>
            </select>
        </div>
        <div class="tr-field">
            <label for="attDate">Attendance Date</label>
            <input type="date" id="attDate" class="tr-input" value="<?= Response::e(date('Y-m-d')) ?>" max="<?= Response::e(date('Y-m-d')) ?>">
        </div>
    </div>

    <div id="attSheetList">
        <div class="tr-empty">Select a batch to load students.</div>
    </div>

    <div style="margin-top:1rem;display:flex;justify-content:flex-end;">
        <button type="button" id="attSaveBtn" class="tr-btn tr-btn-primary">
            <i class="fas fa-floppy-disk"></i> Save Attendance
        </button>
    </div>
</section>

<!-- Tab 2: Attendance History -->
<section id="tabHistory" class="tr-card" style="<?= $initialTab === 'history' ? '' : 'display:none;' ?>">
    <div class="tr-card-head">
        <h2 class="tr-card-title"><i class="fas fa-chart-bar"></i> Attendance History</h2>
        <button type="button" id="attExportBtn" class="tr-btn tr-btn-sm tr-btn-beige">
            <i class="fas fa-file-csv"></i> Export CSV
        </button>
    </div>

    <div class="tr-form-grid" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr));margin-bottom:1rem;">
        <div class="tr-field">
            <label for="histBatch">Batch</label>
            <select id="histBatch" class="tr-select">
                <option value="0">All Assigned Batches</option>
                <?php foreach ($ctx['batches'] as $b): ?>
                    <option value="<?= (int) $b['id'] ?>"><?= Response::e($b['batch_code'] . ' — ' . $b['batch_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="tr-field">
            <label for="histFrom">From Date</label>
            <input type="date" id="histFrom" class="tr-input" value="<?= Response::e(date('Y-m-01')) ?>">
        </div>
        <div class="tr-field">
            <label for="histTo">To Date</label>
            <input type="date" id="histTo" class="tr-input" value="<?= Response::e(date('Y-m-d')) ?>">
        </div>
    </div>

    <div id="histTableWrap" class="tr-table-wrap">
        <div class="tr-empty">Loading attendance history...</div>
    </div>
</section>

<script>
(function () {
    const apiUrl = <?= json_encode(BASE_URL . '/api/teacher/attendance.php') ?>;
    const batchSel = document.getElementById('attBatch');
    const dateInp = document.getElementById('attDate');
    const sheetList = document.getElementById('attSheetList');
    const saveBtn = document.getElementById('attSaveBtn');

    const histBatch = document.getElementById('histBatch');
    const histFrom = document.getElementById('histFrom');
    const histTo = document.getElementById('histTo');
    const histWrap = document.getElementById('histTableWrap');

    let currentRows = [];

    document.querySelectorAll('.tr-tab').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.tr-tab').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            const tab = btn.getAttribute('data-tab');
            document.getElementById('tabMark').style.display = tab === 'mark' ? '' : 'none';
            document.getElementById('tabHistory').style.display = tab === 'history' ? '' : 'none';
            if (tab === 'history') loadHistory();
        });
    });

    async function loadSheet() {
        const batchId = Number(batchSel.value || 0);
        if (!batchId) {
            sheetList.innerHTML = '<div class="tr-empty">No assigned batch selected.</div>';
            return;
        }
        sheetList.innerHTML = '<div class="tr-empty">Loading students...</div>';
        try {
            const res = await trFetch(`${apiUrl}?action=sheet&batch_id=${batchId}&date=${encodeURIComponent(dateInp.value)}`);
            currentRows = (res.data.students || []).map(s => ({
                student_id: Number(s.student_id),
                name: ((s.u_f_name || '') + ' ' + (s.u_l_name || '')).trim(),
                user_id: s.user_id || '',
                status: s.status || 'present',
                remarks: s.remarks || '',
                is_marked: Number(s.is_marked || 0)
            }));
            renderSheet();
        } catch (err) {
            sheetList.innerHTML = `<div class="tr-empty">${trEscape(err.message)}</div>`;
        }
    }

    function renderSheet() {
        if (!currentRows.length) {
            sheetList.innerHTML = '<div class="tr-empty">No active students enrolled in this batch.</div>';
            return;
        }
        sheetList.innerHTML = currentRows.map((r, idx) => `
            <div class="tr-att-row" data-idx="${idx}">
                <div style="min-width:180px;">
                    <div style="font-weight:700;color:var(--color-deep-wine);">${trEscape(r.name)}</div>
                    <div style="font-size:0.78rem;color:var(--color-text-muted);">
                        ${trEscape(r.user_id)} ${r.is_marked ? '<span class="tr-badge tr-badge-success">Saved</span>' : ''}
                    </div>
                </div>
                <div class="tr-att-pills">
                    ${['present', 'absent', 'late', 'excused'].map(st => `
                        <button type="button" class="tr-att-pill ${r.status === st ? 'active' : ''}"
                                data-status="${st}" onclick="setRowStatus(${idx}, '${st}')">
                            ${st.charAt(0).toUpperCase() + st.slice(1)}
                        </button>
                    `).join('')}
                </div>
                <input type="text" class="tr-input" style="max-width:200px;" placeholder="Remarks (optional)"
                       value="${trEscape(r.remarks)}" onchange="setRowRemarks(${idx}, this.value)">
            </div>
        `).join('');
    }

    window.setRowStatus = function (idx, status) {
        if (!currentRows[idx]) return;
        currentRows[idx].status = status;
        renderSheet();
    };
    window.setRowRemarks = function (idx, val) {
        if (currentRows[idx]) currentRows[idx].remarks = val;
    };
    window.markAll = function (status) {
        currentRows.forEach(r => { r.status = status; });
        renderSheet();
    };

    saveBtn.addEventListener('click', async () => {
        const batchId = Number(batchSel.value || 0);
        if (!batchId || !currentRows.length) {
            trToast('No students to save.', true);
            return;
        }
        saveBtn.disabled = true;
        try {
            const res = await trFetch(apiUrl, {
                method: 'POST',
                body: JSON.stringify({
                    batch_id: batchId,
                    date: dateInp.value,
                    records: currentRows.map(r => ({
                        student_id: r.student_id,
                        status: r.status,
                        remarks: r.remarks
                    }))
                })
            });
            trToast(res.message || 'Attendance saved.');
            loadSheet();
        } catch (err) {
            trToast(err.message, true);
        } finally {
            saveBtn.disabled = false;
        }
    });

    async function loadHistory() {
        histWrap.innerHTML = '<div class="tr-empty">Loading history...</div>';
        try {
            const url = `${apiUrl}?action=history&batch_id=${histBatch.value}&from=${encodeURIComponent(histFrom.value)}&to=${encodeURIComponent(histTo.value)}`;
            const res = await trFetch(url);
            const rows = res.data.report || [];
            if (!rows.length) {
                histWrap.innerHTML = '<div class="tr-empty">No attendance records in this date range.</div>';
                return;
            }
            let html = '<table class="tr-table"><thead><tr><th>Student</th><th>Batch</th><th>Present</th><th>Absent</th><th>Late</th><th>Excused</th><th>%</th></tr></thead><tbody>';
            for (const r of rows) {
                html += `<tr>
                    <td><strong>${trEscape(r.student_name)}</strong><br><span style="font-size:0.76rem;color:var(--color-text-muted);">${trEscape(r.user_id)}</span></td>
                    <td><span class="tr-badge">${trEscape(r.batch_code)}</span></td>
                    <td>${r.present_days}</td>
                    <td>${r.absent_days}</td>
                    <td>${r.late_days}</td>
                    <td>${r.excused_days}</td>
                    <td><strong>${r.attendance_pct}%</strong></td>
                </tr>`;
            }
            html += '</tbody></table>';
            histWrap.innerHTML = html;
        } catch (err) {
            histWrap.innerHTML = `<div class="tr-empty">${trEscape(err.message)}</div>`;
        }
    }

    document.getElementById('attExportBtn').addEventListener('click', () => {
        window.location.href = `${apiUrl}?action=export&batch_id=${histBatch.value}&from=${encodeURIComponent(histFrom.value)}&to=${encodeURIComponent(histTo.value)}`;
    });

    batchSel.addEventListener('change', loadSheet);
    dateInp.addEventListener('change', loadSheet);
    histBatch.addEventListener('change', loadHistory);
    histFrom.addEventListener('change', loadHistory);
    histTo.addEventListener('change', loadHistory);

    loadSheet();
    <?php if ($initialTab === 'history'): ?>loadHistory();<?php endif; ?>
})();
</script>

<?php teacher_render_footer('attendance', $ctx); ?>
