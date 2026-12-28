<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';
admin_render_header('Reports & Analytics', 'reports');
?>

<section class="ems-card">
    <div class="ems-card-header">
        <h2 class="ems-card-title">Analytics & Exports</h2>
        <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
            <button type="button" id="expStudentsCsv" class="btn btn-secondary btn-sm"><i class="fas fa-file-csv"></i> Enrollments CSV</button>
            <button type="button" id="expStudentsXls" class="btn btn-secondary btn-sm"><i class="fas fa-file-excel"></i> Enrollments Excel</button>
            <button type="button" id="expEnqCsv" class="btn btn-secondary btn-sm"><i class="fas fa-file-csv"></i> Enquiries CSV</button>
        </div>
    </div>
    <div class="ems-toolbar">
        <input type="date" id="rFrom" class="form-control" value="<?= date('Y-m-d', strtotime('-89 days')) ?>" style="max-width:170px;">
        <input type="date" id="rTo" class="form-control" value="<?= date('Y-m-d') ?>" style="max-width:170px;">
        <button type="button" id="btnRefreshReports" class="btn btn-primary btn-sm">Refresh Analytics</button>
    </div>
</section>

<div class="ems-grid-2">
    <section class="ems-card">
        <div class="ems-card-header"><h2 class="ems-card-title">Course-wise Enrollments</h2></div>
        <div class="ems-table-wrap">
            <table class="ems-table">
                <thead><tr><th>Course</th><th>Total Students</th></tr></thead>
                <tbody id="repCourses"><tr><td colspan="2">Loading...</td></tr></tbody>
            </table>
        </div>
    </section>

    <section class="ems-card">
        <div class="ems-card-header"><h2 class="ems-card-title">Batch Capacity Utilization</h2></div>
        <div class="ems-table-wrap">
            <table class="ems-table">
                <thead><tr><th>Batch</th><th>Enrolled / Capacity</th><th>Status</th></tr></thead>
                <tbody id="repBatches"><tr><td colspan="3">Loading...</td></tr></tbody>
            </table>
        </div>
    </section>
</div>

<section class="ems-card">
    <div class="ems-card-header"><h2 class="ems-card-title">Top Exams by Attempt Volume</h2></div>
    <div class="ems-table-wrap">
        <table class="ems-table">
            <thead><tr><th>Exam Title</th><th>Total Attempts</th></tr></thead>
            <tbody id="repExams"><tr><td colspan="2">Loading...</td></tr></tbody>
        </table>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const API = '<?= Response::e(BASE_URL . '/api/admin/reports.php') ?>';

    async function loadReports() {
        const from = document.getElementById('rFrom').value;
        const to = document.getElementById('rTo').value;
        try {
            const res = await AdminEMS.api(`${API}?from=${from}&to=${to}`);
            const d = res.data;

            document.getElementById('repCourses').innerHTML = d.course_stats.map(c =>
                `<tr><td><strong>${AdminEMS.esc(c.course)}</strong></td><td>${c.total}</td></tr>`
            ).join('') || '<tr><td colspan="2">No data</td></tr>';

            document.getElementById('repBatches').innerHTML = d.batch_utilization.map(b =>
                `<tr><td><code>${AdminEMS.esc(b.batch_code)}</code> ${AdminEMS.esc(b.batch_name)}</td><td>${b.enrolled} / ${b.capacity}</td><td><span class="badge-pill badge-wine">${AdminEMS.esc(b.status)}</span></td></tr>`
            ).join('') || '<tr><td colspan="3">No batches</td></tr>';

            document.getElementById('repExams').innerHTML = d.exam_stats.map(e =>
                `<tr><td>${AdminEMS.esc(e.ex_title)}</td><td>${e.attempts}</td></tr>`
            ).join('') || '<tr><td colspan="2">No exam attempts</td></tr>';
        } catch (err) {
            AdminEMS.toast(err.message, 'error');
        }
    }

    const doExport = (type, format) => {
        const from = document.getElementById('rFrom').value;
        const to = document.getElementById('rTo').value;
        window.location.href = `${API}?action=export&type=${type}&format=${format}&from=${from}&to=${to}`;
    };

    document.getElementById('expStudentsCsv').addEventListener('click', () => doExport('enrollments', 'csv'));
    document.getElementById('expStudentsXls').addEventListener('click', () => doExport('enrollments', 'excel'));
    document.getElementById('expEnqCsv').addEventListener('click', () => doExport('enquiries', 'csv'));
    document.getElementById('btnRefreshReports').addEventListener('click', loadReports);
    loadReports();
});
</script>

<?php admin_render_footer(); ?>
