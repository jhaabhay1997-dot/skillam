<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';
admin_render_header('Executive Dashboard', 'dashboard');
?>

<div class="ems-card" style="padding:0.875rem 1.25rem;">
    <div class="ems-toolbar" style="margin-bottom:0;">
        <span style="font-weight:600;font-size:var(--text-sm);color:var(--color-deep-wine);">
            <i class="fas fa-filter"></i> Date Range:
        </span>
        <select id="dashRange" class="form-select" style="max-width:160px;">
            <option value="7d">Last 7 Days</option>
            <option value="30d" selected>Last 30 Days</option>
            <option value="90d">Last 90 Days</option>
            <option value="1y">Last 1 Year</option>
            <option value="all">All Time</option>
        </select>
        <input type="date" id="dashFrom" class="form-control" style="max-width:160px;" aria-label="From date">
        <input type="date" id="dashTo" class="form-control" style="max-width:160px;" aria-label="To date">
        <button type="button" id="dashApply" class="btn btn-primary btn-sm">
            <i class="fas fa-rotate"></i> Apply Filter
        </button>
    </div>
</div>

<section class="ems-kpi-grid" id="kpiGrid">
    <div class="ems-kpi">
        <div>
            <div class="ems-kpi-label">Total Students</div>
            <div class="ems-kpi-value" id="kpiTotalStudents">—</div>
        </div>
        <div class="ems-kpi-icon"><i class="fas fa-users"></i></div>
    </div>
    <div class="ems-kpi">
        <div>
            <div class="ems-kpi-label">Active Students</div>
            <div class="ems-kpi-value" id="kpiActiveStudents">—</div>
        </div>
        <div class="ems-kpi-icon"><i class="fas fa-user-check"></i></div>
    </div>
    <div class="ems-kpi">
        <div>
            <div class="ems-kpi-label">Pending Enquiries</div>
            <div class="ems-kpi-value" id="kpiPendingEnquiries">—</div>
        </div>
        <div class="ems-kpi-icon"><i class="fas fa-headset"></i></div>
    </div>
    <div class="ems-kpi">
        <div>
            <div class="ems-kpi-label">Active Courses</div>
            <div class="ems-kpi-value" id="kpiCourses">—</div>
        </div>
        <div class="ems-kpi-icon"><i class="fas fa-book-open"></i></div>
    </div>
    <div class="ems-kpi">
        <div>
            <div class="ems-kpi-label">Active Batches</div>
            <div class="ems-kpi-value" id="kpiBatches">—</div>
        </div>
        <div class="ems-kpi-icon"><i class="fas fa-layer-group"></i></div>
    </div>
    <div class="ems-kpi">
        <div>
            <div class="ems-kpi-label">Exams Available</div>
            <div class="ems-kpi-value" id="kpiExams">—</div>
        </div>
        <div class="ems-kpi-icon"><i class="fas fa-file-signature"></i></div>
    </div>
</section>

<div class="ems-grid-2">
    <section class="ems-card">
        <div class="ems-card-header">
            <h2 class="ems-card-title">Student Registrations Trend</h2>
        </div>
        <div style="position:relative;height:260px;">
            <canvas id="trendChart"></canvas>
        </div>
    </section>

    <section class="ems-card">
        <div class="ems-card-header">
            <h2 class="ems-card-title">Course Distribution</h2>
        </div>
        <div style="position:relative;height:260px;">
            <canvas id="courseChart"></canvas>
        </div>
    </section>
</div>

<div class="ems-grid-2">
    <section class="ems-card">
        <div class="ems-card-header">
            <h2 class="ems-card-title">Admission Enquiry Funnel</h2>
            <a href="enquiries.php" class="btn btn-secondary btn-sm">Open Pipeline</a>
        </div>
        <div style="position:relative;height:240px;">
            <canvas id="funnelChart"></canvas>
        </div>
    </section>

    <section class="ems-card">
        <div class="ems-card-header">
            <h2 class="ems-card-title">Attendance Summary (Selected Range)</h2>
            <a href="attendance.php" class="btn btn-secondary btn-sm">Mark Attendance</a>
        </div>
        <div id="attSummaryBox" class="ems-kpi-grid" style="grid-template-columns:repeat(2,1fr);margin-bottom:0;">
            <div class="ems-kpi"><div><div class="ems-kpi-label">Present</div><div class="ems-kpi-value" id="attPresent">0</div></div><span class="badge-pill badge-success">Present</span></div>
            <div class="ems-kpi"><div><div class="ems-kpi-label">Absent</div><div class="ems-kpi-value" id="attAbsent">0</div></div><span class="badge-pill badge-danger">Absent</span></div>
            <div class="ems-kpi"><div><div class="ems-kpi-label">Late</div><div class="ems-kpi-value" id="attLate">0</div></div><span class="badge-pill badge-warning">Late</span></div>
            <div class="ems-kpi"><div><div class="ems-kpi-label">Excused</div><div class="ems-kpi-value" id="attExcused">0</div></div><span class="badge-pill badge-neutral">Excused</span></div>
        </div>
    </section>
</div>

<section class="ems-card">
    <div class="ems-card-header">
        <h2 class="ems-card-title">Recent Student Registrations</h2>
        <a href="users.php?role=student" class="btn btn-primary btn-sm">Manage All Students</a>
    </div>
    <div class="ems-table-wrap">
        <table class="ems-table">
            <thead>
                <tr>
                    <th>U-Card</th>
                    <th>Student Name</th>
                    <th>Course</th>
                    <th>Joining Date</th>
                    <th>Batch Timing</th>
                    <th>LMC Validation</th>
                    <th>Registered</th>
                </tr>
            </thead>
            <tbody id="recentStudentsBody">
                <tr><td colspan="7">Loading...</td></tr>
            </tbody>
        </table>
    </div>
</section>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const API = '<?= Response::e(BASE_URL . '/api/admin/dashboard.php') ?>';
    let trendChart, courseChart, funnelChart;

    async function loadDashboard() {
        const range = document.getElementById('dashRange').value;
        const from = document.getElementById('dashFrom').value;
        const to = document.getElementById('dashTo').value;
        const params = new URLSearchParams({ range });
        if (from) params.set('from', from);
        if (to) params.set('to', to);

        try {
            const res = await AdminEMS.api(`${API}?${params.toString()}`);
            const d = res.data;

            document.getElementById('dashFrom').value = d.range.from;
            document.getElementById('dashTo').value = d.range.to;

            document.getElementById('kpiTotalStudents').textContent = d.counts.total_students;
            document.getElementById('kpiActiveStudents').textContent = d.counts.active_students;
            document.getElementById('kpiPendingEnquiries').textContent = d.counts.pending_enquiries;
            document.getElementById('kpiCourses').textContent = d.counts.total_courses;
            document.getElementById('kpiBatches').textContent = d.counts.active_batches;
            document.getElementById('kpiExams').textContent = d.counts.upcoming_exams;

            document.getElementById('attPresent').textContent = d.attendance_summary.present;
            document.getElementById('attAbsent').textContent = d.attendance_summary.absent;
            document.getElementById('attLate').textContent = d.attendance_summary.late;
            document.getElementById('attExcused').textContent = d.attendance_summary.excused;

            // Recent registrations table
            const tbody = document.getElementById('recentStudentsBody');
            if (!d.recent_registrations.length) {
                tbody.innerHTML = '<tr><td colspan="7">No registrations found.</td></tr>';
            } else {
                tbody.innerHTML = d.recent_registrations.map(r => `
                    <tr>
                        <td><code>${AdminEMS.esc(r.user_id)}</code></td>
                        <td><strong>${AdminEMS.esc((r.u_f_name || '') + ' ' + (r.u_l_name || ''))}</strong></td>
                        <td>${AdminEMS.esc(r.u_course || '—')}</td>
                        <td>${AdminEMS.esc(r.joining_date || '—')}</td>
                        <td>${AdminEMS.esc(r.batch_timing || '—')}</td>
                        <td><span class="badge-pill badge-wine">${AdminEMS.esc(r.lmc_validation || 'Approved')}</span></td>
                        <td>${AdminEMS.esc((r.uploaded || '').slice(0, 10))}</td>
                    </tr>
                `).join('');
            }

            // Charts
            const trendLabels = d.charts.registrations_trend.map(x => x.label);
            const trendVals = d.charts.registrations_trend.map(x => Number(x.cnt));
            if (trendChart) trendChart.destroy();
            trendChart = new Chart(document.getElementById('trendChart'), {
                type: 'line',
                data: {
                    labels: trendLabels.length ? trendLabels : ['No data'],
                    datasets: [{
                        label: 'Registrations',
                        data: trendVals.length ? trendVals : [0],
                        borderColor: '#722F45',
                        backgroundColor: 'rgba(114,47,69,0.12)',
                        fill: true,
                        tension: 0.35
                    }]
                },
                options: { responsive: true, maintainAspectRatio: false }
            });

            const cLabels = d.charts.course_distribution.map(x => x.label);
            const cVals = d.charts.course_distribution.map(x => Number(x.cnt));
            if (courseChart) courseChart.destroy();
            courseChart = new Chart(document.getElementById('courseChart'), {
                type: 'doughnut',
                data: {
                    labels: cLabels,
                    datasets: [{
                        data: cVals,
                        backgroundColor: ['#722F45', '#B89550', '#2E7D5B', '#A65D73', '#512333', '#C87D28', '#6B5E63', '#E8DCC8']
                    }]
                },
                options: { responsive: true, maintainAspectRatio: false }
            });

            const fMap = d.charts.enquiry_funnel;
            if (funnelChart) funnelChart.destroy();
            funnelChart = new Chart(document.getElementById('funnelChart'), {
                type: 'bar',
                data: {
                    labels: ['New', 'Contacted', 'Interested', 'Applied', 'Admitted', 'Rejected'],
                    datasets: [{
                        label: 'Enquiries',
                        data: [fMap.new, fMap.contacted, fMap.interested, fMap.applied, fMap.admitted, fMap.rejected],
                        backgroundColor: ['#B89550', '#A65D73', '#722F45', '#512333', '#2E7D5B', '#B83A4B']
                    }]
                },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
            });
        } catch (err) {
            AdminEMS.toast(err.message, 'error');
        }
    }

    document.getElementById('dashRange').addEventListener('change', () => {
        document.getElementById('dashFrom').value = '';
        document.getElementById('dashTo').value = '';
        loadDashboard();
    });
    document.getElementById('dashApply').addEventListener('click', loadDashboard);
    loadDashboard();
});
</script>

<?php admin_render_footer(); ?>
