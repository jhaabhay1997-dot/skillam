<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';
admin_render_header('Attendance Management', 'attendance');
?>

<section class="ems-card">
    <div class="ems-card-header">
        <h2 class="ems-card-title">Mark Batch Attendance</h2>
    </div>
    <div class="ems-toolbar">
        <select id="attBatch" class="form-select"><option value="">Select Batch...</option></select>
        <input type="date" id="attDate" class="form-control" value="<?= date('Y-m-d') ?>" style="max-width:170px;">
        <button type="button" id="btnLoadSheet" class="btn btn-primary btn-sm">Load Sheet</button>
        <button type="button" id="btnMarkAllPresent" class="btn btn-secondary btn-sm">Mark All Present</button>
    </div>

    <div class="ems-table-wrap">
        <table class="ems-table">
            <thead>
                <tr>
                    <th>U-Card</th>
                    <th>Student Name</th>
                    <th>Status</th>
                    <th>Remarks</th>
                </tr>
            </thead>
            <tbody id="attSheetBody">
                <tr><td colspan="4">Select a batch and date to mark attendance.</td></tr>
            </tbody>
        </table>
    </div>
    <div style="margin-top:1rem;display:flex;justify-content:flex-end;">
        <button type="button" id="btnSaveAtt" class="btn btn-primary"><i class="fas fa-save"></i> Save Attendance</button>
    </div>
</section>

<section class="ems-card">
    <div class="ems-card-header">
        <h2 class="ems-card-title">Attendance Reports</h2>
        <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
            <button type="button" id="btnAttCsv" class="btn btn-secondary btn-sm"><i class="fas fa-file-csv"></i> Export CSV</button>
            <button type="button" id="btnAttExcel" class="btn btn-secondary btn-sm"><i class="fas fa-file-excel"></i> Export Excel</button>
        </div>
    </div>
    <div class="ems-toolbar">
        <select id="repBatch" class="form-select"><option value="">All Batches</option></select>
        <input type="date" id="repFrom" class="form-control" value="<?= date('Y-m-01') ?>" style="max-width:170px;">
        <input type="date" id="repTo" class="form-control" value="<?= date('Y-m-d') ?>" style="max-width:170px;">
        <button type="button" id="btnLoadReport" class="btn btn-primary btn-sm">Generate Report</button>
    </div>
    <div class="ems-table-wrap">
        <table class="ems-table">
            <thead>
                <tr>
                    <th>U-Card</th>
                    <th>Student</th>
                    <th>Batch</th>
                    <th>Present</th>
                    <th>Absent</th>
                    <th>Late</th>
                    <th>Excused</th>
                    <th>Total</th>
                    <th>%</th>
                </tr>
            </thead>
            <tbody id="attReportBody">
                <tr><td colspan="9">Click "Generate Report" to view attendance summary.</td></tr>
            </tbody>
        </table>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const API = '<?= Response::e(BASE_URL . '/api/admin/attendance.php') ?>';

    async function loadBatches() {
        const res = await AdminEMS.api(API);
        const batches = res.data.batches || [];
        const opts = batches.map(b => `<option value="${b.id}">${AdminEMS.esc(b.batch_code + ' — ' + b.batch_name)}</option>`).join('');
        document.getElementById('attBatch').innerHTML = '<option value="">Select Batch...</option>' + opts;
        document.getElementById('repBatch').innerHTML = '<option value="">All Batches</option>' + opts;
    }

    async function loadSheet() {
        const batchId = document.getElementById('attBatch').value;
        const date = document.getElementById('attDate').value;
        if (!batchId) {
            AdminEMS.toast('Please select a batch first.', 'error');
            return;
        }
        try {
            const res = await AdminEMS.api(`${API}?batch_id=${batchId}&date=${date}`);
            const students = res.data.students || [];
            const tbody = document.getElementById('attSheetBody');
            if (!students.length) {
                tbody.innerHTML = '<tr><td colspan="4">No active students enrolled in this batch.</td></tr>';
                return;
            }
            tbody.innerHTML = students.map(s => `
                <tr data-sid="${s.student_id}">
                    <td><code>${AdminEMS.esc(s.user_id)}</code></td>
                    <td><strong>${AdminEMS.esc((s.u_f_name || '') + ' ' + (s.u_l_name || ''))}</strong></td>
                    <td>
                        <select class="form-select att-status" style="min-width:130px;">
                            <option value="present" ${s.status === 'present' ? 'selected' : ''}>Present</option>
                            <option value="absent" ${s.status === 'absent' ? 'selected' : ''}>Absent</option>
                            <option value="late" ${s.status === 'late' ? 'selected' : ''}>Late</option>
                            <option value="excused" ${s.status === 'excused' ? 'selected' : ''}>Excused</option>
                        </select>
                    </td>
                    <td><input type="text" class="form-control att-remarks" value="${AdminEMS.esc(s.remarks || '')}" placeholder="Optional remarks"></td>
                </tr>
            `).join('');
        } catch (err) {
            AdminEMS.toast(err.message, 'error');
        }
    }

    async function loadReport() {
        const batchId = document.getElementById('repBatch').value;
        const from = document.getElementById('repFrom').value;
        const to = document.getElementById('repTo').value;
        const p = new URLSearchParams({ action: 'report', from, to });
        if (batchId) p.set('batch_id', batchId);

        try {
            const res = await AdminEMS.api(`${API}?${p.toString()}`);
            const rows = res.data.report || [];
            document.getElementById('attReportBody').innerHTML = rows.length ? rows.map(r => `
                <tr>
                    <td><code>${AdminEMS.esc(r.user_id)}</code></td>
                    <td><strong>${AdminEMS.esc(r.student_name)}</strong></td>
                    <td>${AdminEMS.esc(r.batch_code)}</td>
                    <td>${r.present_days}</td>
                    <td>${r.absent_days}</td>
                    <td>${r.late_days}</td>
                    <td>${r.excused_days}</td>
                    <td>${r.total_days}</td>
                    <td><span class="badge-pill ${r.attendance_pct >= 75 ? 'badge-success' : 'badge-warning'}">${r.attendance_pct}%</span></td>
                </tr>
            `).join('') : '<tr><td colspan="9">No attendance records in this date range.</td></tr>';
        } catch (err) {
            AdminEMS.toast(err.message, 'error');
        }
    }

    document.getElementById('btnLoadSheet').addEventListener('click', loadSheet);
    document.getElementById('btnMarkAllPresent').addEventListener('click', () => {
        document.querySelectorAll('#attSheetBody .att-status').forEach(sel => sel.value = 'present');
    });

    document.getElementById('btnSaveAtt').addEventListener('click', async () => {
        const batchId = Number(document.getElementById('attBatch').value);
        const date = document.getElementById('attDate').value;
        const records = Array.from(document.querySelectorAll('#attSheetBody tr[data-sid]')).map(tr => ({
            student_id: Number(tr.dataset.sid),
            status: tr.querySelector('.att-status').value,
            remarks: tr.querySelector('.att-remarks').value,
        }));
        if (!batchId || !records.length) {
            AdminEMS.toast('Load a batch sheet with students first.', 'error');
            return;
        }
        try {
            const res = await AdminEMS.api(API, {
                method: 'POST',
                body: { batch_id: batchId, attendance_date: date, records }
            });
            AdminEMS.toast(res.message, 'success');
            loadReport();
        } catch (err) {
            AdminEMS.toast(err.message, 'error');
        }
    });

    document.getElementById('btnLoadReport').addEventListener('click', loadReport);
    document.getElementById('btnAttCsv').addEventListener('click', () => {
        const p = new URLSearchParams({ action: 'export', format: 'csv', from: document.getElementById('repFrom').value, to: document.getElementById('repTo').value });
        if (document.getElementById('repBatch').value) p.set('batch_id', document.getElementById('repBatch').value);
        window.location.href = `${API}?${p.toString()}`;
    });
    document.getElementById('btnAttExcel').addEventListener('click', () => {
        const p = new URLSearchParams({ action: 'export', format: 'excel', from: document.getElementById('repFrom').value, to: document.getElementById('repTo').value });
        if (document.getElementById('repBatch').value) p.set('batch_id', document.getElementById('repBatch').value);
        window.location.href = `${API}?${p.toString()}`;
    });

    loadBatches();
});
</script>

<?php admin_render_footer(); ?>
