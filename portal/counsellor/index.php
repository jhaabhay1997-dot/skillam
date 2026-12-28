<?php
/**
 * Skillam — Counsellor & Admissions Workspace
 * Manages Admission Applications, Document Verification, Enquiries Pipeline,
 * Follow-up Reminders, Appointments, and One-Click Student Account Conversion.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';

Auth::requireRole([ROLE_ADMIN, ROLE_EMPLOYEE]);

$user = Auth::user() ?? [];
$name = (string) ($user['name'] ?? 'Employee');
$role = (string) ($user['role'] ?? ROLE_EMPLOYEE);
$roleLabel = APP_ROLES[$role]['label'] ?? ucfirst(str_replace('_', ' ', $role));
$logoUrl = BASE_URL . '/images/skillam-logo.png';
$adminAssets = portal_url('admin/assets');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= Response::e(Csrf::token()) ?>">
    <title>Counsellor &amp; Admissions Workspace | Skillam</title>
    <link rel="icon" type="image/png" href="<?= Response::e($logoUrl) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= Response::e(ASSETS_URL . '/css/design-system.css') ?>">
    <link rel="stylesheet" href="<?= Response::e(ASSETS_URL . '/css/components.css') ?>">
    <link rel="stylesheet" href="<?= Response::e(ASSETS_URL . '/css/notifications.css') ?>">
    <link rel="stylesheet" href="<?= Response::e($adminAssets . '/admin.css') ?>">
    <style>
        .cns-tabs { display: flex; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 1.25rem; }
        .cns-tab { padding: 0.55rem 1rem; border-radius: 999px; border: 1px solid var(--color-border); background: #fff; color: var(--color-charcoal); font-weight: 600; font-size: var(--text-sm); cursor: pointer; }
        .cns-tab.is-active { background: var(--color-wine); color: #fff; border-color: var(--color-wine); }
        .cns-panel { display: none; }
        .cns-panel.is-active { display: block; }
    </style>
</head>
<body>
<div class="ems-shell">
    <div id="emsBackdrop" class="ems-backdrop"></div>
    <aside id="emsSidebar" class="ems-sidebar" aria-label="Counsellor Navigation">
        <a class="ems-brand" href="<?= Response::e(portal_url('counsellor/index.php')) ?>">
            <img src="<?= Response::e($logoUrl) ?>" alt="Skillam Logo">
            <div>
                <div class="ems-brand-title">Skillam Admissions</div>
                <div class="ems-brand-sub">Counsellor Desk</div>
            </div>
        </a>
        <nav class="ems-nav">
            <div class="ems-nav-section">Admissions</div>
            <a class="ems-nav-link active" href="#tab-applications" data-switch-tab="applications">
                <i class="fas fa-file-signature"></i><span>Applications</span>
            </a>
            <a class="ems-nav-link" href="#tab-enquiries" data-switch-tab="enquiries">
                <i class="fas fa-headset"></i><span>Enquiries Pipeline</span>
            </a>
            <a class="ems-nav-link" href="#tab-reminders" data-switch-tab="reminders">
                <i class="fas fa-bell"></i><span>Reminders &amp; Appts</span>
            </a>
            <?php if (in_array($role, [ROLE_ADMIN], true)): ?>
                <div class="ems-nav-section">Administration</div>
                <a class="ems-nav-link" href="<?= Response::e(portal_url('admin/index.php')) ?>">
                    <i class="fas fa-shield-halved"></i><span>Admin EMS</span>
                </a>
            <?php endif; ?>
        </nav>
        <div class="ems-sidebar-foot">
            <div>Signed in as <strong><?= Response::e($name) ?></strong></div>
            <div style="opacity:0.8;"><?= Response::e($roleLabel) ?></div>
        </div>
    </aside>

    <div class="ems-main">
        <header class="ems-topbar">
            <div class="ems-topbar-left">
                <button type="button" id="emsMenuToggle" class="ems-menu-btn" aria-label="Toggle Navigation">
                    <i class="fas fa-bars"></i>
                </button>
                <h1 class="ems-page-title">Counsellor &amp; Admissions Workspace</h1>
            </div>
            <div class="ems-topbar-right">
                <div class="sk-notif-wrap" data-notif-widget data-notif-api="<?= Response::e(BASE_URL . '/api/notifications.php') ?>">
                    <button type="button" class="sk-notif-bell" aria-label="Open Notifications" title="Notifications">
                        <i class="fas fa-bell"></i>
                        <span class="sk-notif-badge" style="display:none;">0</span>
                    </button>
                </div>
                <a href="<?= Response::e(PUBLIC_URL . '/apply.php') ?>" class="btn btn-secondary btn-sm" target="_blank" rel="noopener">
                    <i class="fas fa-external-link-alt"></i> Public Apply Form
                </a>
                <span class="ems-role-badge"><i class="fas fa-headset"></i> <?= Response::e($roleLabel) ?></span>
                <form method="post" action="<?= Response::e(portal_url('auth/logout.php')) ?>" style="margin:0;">
                    <?= Csrf::field() ?>
                    <button type="submit" class="btn btn-outline btn-sm">
                        <i class="fas fa-right-from-bracket"></i> Sign Out
                    </button>
                </form>
            </div>
        </header>

        <main class="ems-content">
            <!-- KPI Summary -->
            <section class="ems-kpi-grid">
                <div class="ems-kpi"><div><div class="ems-kpi-label">Submitted Apps</div><div class="ems-kpi-value" id="kpiSubmitted">0</div></div><span class="badge-pill badge-gold">New</span></div>
                <div class="ems-kpi"><div><div class="ems-kpi-label">Counselling</div><div class="ems-kpi-value" id="kpiCounselling">0</div></div><span class="badge-pill badge-wine">Scheduled</span></div>
                <div class="ems-kpi"><div><div class="ems-kpi-label">Docs Verified</div><div class="ems-kpi-value" id="kpiVerified">0</div></div><span class="badge-pill badge-warning">Ready</span></div>
                <div class="ems-kpi"><div><div class="ems-kpi-label">Admitted</div><div class="ems-kpi-value" id="kpiAdmitted">0</div></div><span class="badge-pill badge-success">Admitted</span></div>
                <div class="ems-kpi"><div><div class="ems-kpi-label">Reminders Due</div><div class="ems-kpi-value" id="kpiReminders">0</div></div><span class="badge-pill badge-danger">Action</span></div>
            </section>

            <div class="cns-tabs">
                <button type="button" class="cns-tab is-active" data-tab="applications"><i class="fas fa-file-signature"></i> Admission Applications</button>
                <button type="button" class="cns-tab" data-tab="enquiries"><i class="fas fa-headset"></i> Enquiries Pipeline</button>
                <button type="button" class="cns-tab" data-tab="reminders"><i class="fas fa-calendar-check"></i> Follow-up Reminders &amp; Appointments</button>
            </div>

            <!-- Panel 1: Admission Applications -->
            <section id="panel-applications" class="cns-panel is-active ems-card">
                <div class="ems-card-header">
                    <h2 class="ems-card-title">Admission Applications &amp; Verification</h2>
                    <a href="<?= Response::e(PUBLIC_URL . '/track-application.php') ?>" target="_blank" class="btn btn-secondary btn-sm">
                        <i class="fas fa-magnifying-glass"></i> Applicant Tracker
                    </a>
                </div>
                <div class="ems-toolbar">
                    <input type="search" id="appQuery" class="form-control" placeholder="Search App #, name, phone, course...">
                    <select id="appStatus" class="form-select">
                        <option value="">All Stages</option>
                        <option value="submitted">Submitted</option>
                        <option value="under_review">Under Review</option>
                        <option value="counselling_scheduled">Counselling Scheduled</option>
                        <option value="documents_verified">Documents Verified</option>
                        <option value="admitted">Admitted</option>
                        <option value="rejected">Rejected</option>
                    </select>
                    <select id="appCounsellor" class="form-select">
                        <option value="">All Counsellors</option>
                    </select>
                    <button type="button" id="btnAppFilter" class="btn btn-primary btn-sm">Filter</button>
                </div>
                <div class="ems-table-wrap">
                    <table class="ems-table">
                        <thead>
                            <tr>
                                <th>App #</th>
                                <th>Applicant</th>
                                <th>Course &amp; Branch</th>
                                <th>Docs</th>
                                <th>Stage</th>
                                <th>Counsellor / Appt</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="appsBody">
                            <tr><td colspan="7">Loading applications...</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Panel 2: Enquiries Pipeline -->
            <section id="panel-enquiries" class="cns-panel ems-card">
                <div class="ems-card-header">
                    <h2 class="ems-card-title">Enquiries Pipeline</h2>
                    <button type="button" id="btnNewEnq" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus"></i> Walk-in / Phone Enquiry
                    </button>
                </div>
                <div class="ems-toolbar">
                    <input type="search" id="eqQuery" class="form-control" placeholder="Search name, phone, course...">
                    <select id="eqStatus" class="form-select">
                        <option value="">All Stages</option>
                        <option value="new">New</option>
                        <option value="contacted">Contacted</option>
                        <option value="interested">Interested</option>
                        <option value="applied">Applied</option>
                        <option value="admitted">Admitted</option>
                        <option value="rejected">Rejected</option>
                    </select>
                    <button type="button" id="btnEqFilter" class="btn btn-primary btn-sm">Filter</button>
                </div>
                <div class="ems-table-wrap">
                    <table class="ems-table">
                        <thead>
                            <tr>
                                <th>Lead</th>
                                <th>Contact</th>
                                <th>Course Interest</th>
                                <th>Stage</th>
                                <th>Counsellor</th>
                                <th>Follow-up / Appt</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="eqBody">
                            <tr><td colspan="7">Loading enquiries...</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Panel 3: Follow-up Reminders & Appointments -->
            <section id="panel-reminders" class="cns-panel ems-card">
                <div class="ems-card-header">
                    <h2 class="ems-card-title">Due Follow-ups &amp; Upcoming Appointments (Next 7 Days)</h2>
                </div>
                <div class="ems-table-wrap">
                    <table class="ems-table">
                        <thead>
                            <tr>
                                <th>Type</th>
                                <th>Reference</th>
                                <th>Candidate</th>
                                <th>Course</th>
                                <th>Status</th>
                                <th>Follow-up Date</th>
                                <th>Appointment</th>
                                <th>Counsellor</th>
                            </tr>
                        </thead>
                        <tbody id="remindersBody">
                            <tr><td colspan="8">Loading reminders...</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>
</div>

<!-- Manage Application Drawer -->
<div id="appManageDrawer" class="ems-drawer-overlay" role="dialog" aria-modal="true">
    <div class="ems-drawer">
        <div class="ems-drawer-head">
            <h3 id="amTitle">Manage Application</h3>
            <button type="button" class="ems-drawer-close" onclick="AdminEMS.closeDrawer('appManageDrawer')"><i class="fas fa-times"></i></button>
        </div>
        <div class="ems-drawer-body">
            <div id="amSummary" style="background:#fff;border:1px solid var(--color-border);border-radius:10px;padding:0.875rem;margin-bottom:1rem;font-size:var(--text-sm);"></div>

            <form id="amStatusForm" style="margin-bottom:1.25rem;">
                <input type="hidden" id="amId" value="0">
                <div class="ems-form-grid cols-2">
                    <div class="form-group">
                        <label class="form-label" for="amStatus">Application Stage</label>
                        <select id="amStatus" class="form-select">
                            <option value="submitted">Submitted</option>
                            <option value="under_review">Under Review</option>
                            <option value="counselling_scheduled">Counselling Scheduled</option>
                            <option value="documents_verified">Documents Verified</option>
                            <option value="admitted">Admitted</option>
                            <option value="rejected">Rejected</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="amCounsellor">Assign Counsellor</label>
                        <select id="amCounsellor" class="form-select"></select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="amFollowUp">Follow-up Reminder Date</label>
                        <input type="date" id="amFollowUp" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="amAppt">Counselling Appointment</label>
                        <input type="datetime-local" id="amAppt" class="form-control">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="amRemarks">Counsellor Remarks (visible to applicant)</label>
                    <textarea id="amRemarks" class="form-textarea" style="min-height:64px;"></textarea>
                </div>
                <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-save"></i> Update Application</button>
            </form>

            <!-- Document Verification -->
            <div style="border-top:1px solid var(--color-border);padding-top:1rem;margin-bottom:1.25rem;">
                <h4 style="margin:0 0 0.5rem;">Document Verification</h4>
                <div id="amDocsList" style="display:flex;flex-direction:column;gap:0.5rem;"></div>
            </div>

            <!-- One-Click Convert Admitted -> Active Student -->
            <div id="amConvertBox" style="border-top:1px solid var(--color-border);padding-top:1rem;">
                <h4 style="margin:0 0 0.5rem;color:var(--color-deep-wine);">One-Click Student Onboarding</h4>
                <div id="amConvertedInfo" style="display:none;background:var(--color-success-soft);border:1px solid var(--color-success);border-radius:8px;padding:0.75rem;font-size:var(--text-sm);"></div>
                <form id="amConvertForm">
                    <div class="ems-form-grid cols-2">
                        <div class="form-group">
                            <label class="form-label" for="amBatchId">Allocate Batch *</label>
                            <select id="amBatchId" class="form-select" required></select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="amJoiningDate">Joining Date</label>
                            <input type="date" id="amJoiningDate" class="form-control" value="<?= date('Y-m-d') ?>">
                        </div>
                    </div>
                    <p class="form-hint" style="font-size:var(--text-xs);margin-bottom:0.5rem;">
                        Creates <code>student_data</code> + <code>student_auth</code> + <code>examinee_tbl</code> + allocates to selected batch. Requires status = <strong>Admitted</strong>.
                    </p>
                    <button type="submit" id="btnConvertApp" class="btn btn-primary btn-sm">
                        <i class="fas fa-user-graduate"></i> Convert Admitted Applicant to Active Student
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- New Walk-in Enquiry Drawer -->
<div id="newEqDrawer" class="ems-drawer-overlay" role="dialog" aria-modal="true">
    <div class="ems-drawer">
        <div class="ems-drawer-head">
            <h3>Add Walk-in / Phone Enquiry</h3>
            <button type="button" class="ems-drawer-close" onclick="AdminEMS.closeDrawer('newEqDrawer')"><i class="fas fa-times"></i></button>
        </div>
        <div class="ems-drawer-body">
            <form id="newEqForm">
                <div class="form-group"><label class="form-label">Full Name *</label><input type="text" id="neName" class="form-control" required></div>
                <div class="ems-form-grid cols-2">
                    <div class="form-group"><label class="form-label">Phone *</label><input type="text" id="nePhone" class="form-control" required></div>
                    <div class="form-group"><label class="form-label">Email</label><input type="email" id="neEmail" class="form-control"></div>
                </div>
                <div class="ems-form-grid cols-2">
                    <div class="form-group"><label class="form-label">Course Interest *</label><input type="text" id="neCourse" class="form-control" required></div>
                    <div class="form-group"><label class="form-label">Source</label>
                        <select id="neSource" class="form-select"><option value="walk-in">Walk-in</option><option value="phone">Phone</option><option value="website">Website</option></select>
                    </div>
                </div>
                <div class="form-group"><label class="form-label">Notes</label><textarea id="neNotes" class="form-textarea"></textarea></div>
                <button type="submit" class="btn btn-primary">Create Enquiry</button>
            </form>
        </div>
    </div>
</div>

<!-- Manage Enquiry Drawer -->
<div id="eqManageDrawer" class="ems-drawer-overlay" role="dialog" aria-modal="true">
    <div class="ems-drawer">
        <div class="ems-drawer-head">
            <h3 id="emTitle">Manage Enquiry</h3>
            <button type="button" class="ems-drawer-close" onclick="AdminEMS.closeDrawer('eqManageDrawer')"><i class="fas fa-times"></i></button>
        </div>
        <div class="ems-drawer-body">
            <form id="eqPipelineForm" style="margin-bottom:1rem;">
                <input type="hidden" id="emId" value="0">
                <div class="ems-form-grid cols-2">
                    <div class="form-group"><label class="form-label">Stage</label>
                        <select id="emStatus" class="form-select">
                            <option value="new">New</option><option value="contacted">Contacted</option><option value="interested">Interested</option>
                            <option value="applied">Applied</option><option value="admitted">Admitted</option><option value="rejected">Rejected</option>
                        </select>
                    </div>
                    <div class="form-group"><label class="form-label">Counsellor</label><select id="emCounsellor" class="form-select"></select></div>
                    <div class="form-group"><label class="form-label">Follow-up Date</label><input type="date" id="emFollowUp" class="form-control"></div>
                    <div class="form-group"><label class="form-label">Appointment</label><input type="datetime-local" id="emAppt" class="form-control"></div>
                </div>
                <button type="submit" class="btn btn-primary btn-sm">Update Pipeline</button>
            </form>
            <div style="border-top:1px solid var(--color-border);padding-top:1rem;">
                <h4 style="margin:0 0 0.5rem;">Follow-up Notes</h4>
                <form id="emNoteForm" style="display:flex;flex-direction:column;gap:0.5rem;margin-bottom:0.75rem;">
                    <select id="emNoteType" class="form-select"><option value="note">Note</option><option value="call">Call Log</option><option value="appointment">Appointment</option></select>
                    <textarea id="emNoteText" class="form-textarea" style="min-height:64px;" required></textarea>
                    <button type="submit" class="btn btn-secondary btn-sm">Add Note</button>
                </form>
                <div id="emNotesList" style="display:flex;flex-direction:column;gap:0.4rem;"></div>
            </div>
        </div>
    </div>
</div>

<script src="<?= Response::e($adminAssets . '/admin.js') ?>"></script>
<script src="<?= Response::e(ASSETS_URL . '/js/notifications.js') ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const APP_API = '<?= Response::e(BASE_URL . '/api/admin/applications.php') ?>';
    const ENQ_API = '<?= Response::e(BASE_URL . '/api/admin/enquiries.php') ?>';

    function switchTab(tab) {
        document.querySelectorAll('.cns-tab').forEach(b => b.classList.toggle('is-active', b.dataset.tab === tab));
        document.querySelectorAll('.cns-panel').forEach(p => p.classList.toggle('is-active', p.id === `panel-${tab}`));
    }
    document.querySelectorAll('.cns-tab').forEach(b => b.addEventListener('click', () => switchTab(b.dataset.tab)));
    document.querySelectorAll('[data-switch-tab]').forEach(a => a.addEventListener('click', (e) => {
        e.preventDefault();
        switchTab(a.dataset.switchTab);
    }));

    async function loadApplications() {
        const p = new URLSearchParams();
        const q = document.getElementById('appQuery').value.trim();
        const st = document.getElementById('appStatus').value;
        const cs = document.getElementById('appCounsellor').value;
        if (q) p.set('q', q);
        if (st) p.set('status', st);
        if (cs) p.set('assigned_counsellor_id', cs);

        const res = await AdminEMS.api(`${APP_API}?${p.toString()}`);
        const d = res.data;

        document.getElementById('kpiSubmitted').textContent = d.counts.submitted || 0;
        document.getElementById('kpiCounselling').textContent = d.counts.counselling_scheduled || 0;
        document.getElementById('kpiVerified').textContent = d.counts.documents_verified || 0;
        document.getElementById('kpiAdmitted').textContent = d.counts.admitted || 0;
        document.getElementById('kpiReminders').textContent = (d.reminders || []).length;

        const cOpts = '<option value="">Unassigned</option>' +
            (d.counsellors || []).map(c => `<option value="${c.id}">${AdminEMS.esc(c.username)} (${AdminEMS.esc(c.role)})</option>`).join('');
        document.getElementById('amCounsellor').innerHTML = cOpts;
        document.getElementById('emCounsellor').innerHTML = cOpts;
        if (document.getElementById('appCounsellor').options.length <= 1) {
            document.getElementById('appCounsellor').innerHTML = '<option value="">All Counsellors</option>' +
                (d.counsellors || []).map(c => `<option value="${c.id}">${AdminEMS.esc(c.username)}</option>`).join('');
        }

        document.getElementById('amBatchId').innerHTML = '<option value="">-- Select Batch --</option>' +
            (d.batches || []).map(b => `<option value="${b.id}">${AdminEMS.esc(b.batch_name)} (${AdminEMS.esc(b.course_code)})</option>`).join('');

        document.getElementById('appsBody').innerHTML = d.applications.length ? d.applications.map(a => {
            const b = a.status === 'admitted' ? 'badge-success' : (a.status === 'rejected' ? 'badge-danger' : 'badge-wine');
            const conv = a.converted_user_id ? `<br><small style="color:var(--color-success);font-weight:600;">Student: ${AdminEMS.esc(a.converted_user_id)}</small>` : '';
            return `<tr>
                <td><strong>${AdminEMS.esc(a.application_no)}</strong>${conv}</td>
                <td><strong>${AdminEMS.esc(a.full_name)}</strong><br><small>${AdminEMS.esc(a.phone)}</small></td>
                <td>${AdminEMS.esc(a.course_title)}<br><small>${AdminEMS.esc(a.preferred_branch || '—')}</small></td>
                <td>${a.verified_doc_count}/${a.doc_count} verified</td>
                <td><span class="badge-pill ${b}">${AdminEMS.esc(a.status.replace(/_/g, ' '))}</span></td>
                <td>${AdminEMS.esc(a.counsellor_name || 'Unassigned')}<br><small>${AdminEMS.esc(a.appointment_at || a.follow_up_date || '—')}</small></td>
                <td><button type="button" class="btn btn-secondary btn-sm" onclick="openApp(${a.id})">Manage</button></td>
            </tr>`;
        }).join('') : '<tr><td colspan="7">No applications found.</td></tr>';

        document.getElementById('remindersBody').innerHTML = (d.reminders || []).length ? d.reminders.map(r => `
            <tr>
                <td><span class="badge-pill badge-wine">${AdminEMS.esc(r.item_type)}</span></td>
                <td><strong>${AdminEMS.esc(r.ref_code)}</strong></td>
                <td>${AdminEMS.esc(r.full_name)}<br><small>${AdminEMS.esc(r.phone)}</small></td>
                <td>${AdminEMS.esc(r.course_name)}</td>
                <td>${AdminEMS.esc(r.status)}</td>
                <td>${AdminEMS.esc(r.follow_up_date || '—')}</td>
                <td>${AdminEMS.esc(r.appointment_at || '—')}</td>
                <td>${AdminEMS.esc(r.counsellor_name || 'Unassigned')}</td>
            </tr>
        `).join('') : '<tr><td colspan="8">No follow-ups or appointments due.</td></tr>';
    }

    async function loadEnquiries() {
        const p = new URLSearchParams();
        const q = document.getElementById('eqQuery').value.trim();
        const st = document.getElementById('eqStatus').value;
        if (q) p.set('q', q);
        if (st) p.set('status', st);
        const res = await AdminEMS.api(`${ENQ_API}?${p.toString()}`);
        document.getElementById('eqBody').innerHTML = res.data.enquiries.length ? res.data.enquiries.map(e => `
            <tr>
                <td><strong>${AdminEMS.esc(e.full_name)}</strong><br><small>${AdminEMS.esc(e.source)}</small></td>
                <td>${AdminEMS.esc(e.phone)}<br><small>${AdminEMS.esc(e.email || '')}</small></td>
                <td>${AdminEMS.esc(e.course_interest)}</td>
                <td><span class="badge-pill badge-wine">${AdminEMS.esc(e.status)}</span></td>
                <td>${AdminEMS.esc(e.assigned_username || 'Unassigned')}</td>
                <td>${AdminEMS.esc(e.appointment_at || e.follow_up_date || '—')}</td>
                <td><button type="button" class="btn btn-secondary btn-sm" onclick="openEq(${e.id})">Manage</button></td>
            </tr>
        `).join('') : '<tr><td colspan="7">No enquiries found.</td></tr>';
    }

    window.openApp = async (id) => {
        const res = await AdminEMS.api(`${APP_API}?id=${id}`);
        const a = res.data.application;
        const docs = res.data.documents || [];
        document.getElementById('amId').value = a.id;
        document.getElementById('amTitle').textContent = `Application ${a.application_no}`;
        document.getElementById('amSummary').innerHTML = `
            <strong>${AdminEMS.esc(a.full_name)}</strong> &bull; ${AdminEMS.esc(a.phone)} ${a.email ? '&bull; ' + AdminEMS.esc(a.email) : ''}<br>
            Course: <strong>${AdminEMS.esc(a.course_title)}</strong> | Qualification: ${AdminEMS.esc(a.education_level || '—')} | PIN: <code>${AdminEMS.esc(a.tracking_pin)}</code>
        `;
        document.getElementById('amStatus').value = a.status;
        document.getElementById('amCounsellor').value = a.assigned_counsellor_id || '';
        document.getElementById('amFollowUp').value = a.follow_up_date || '';
        document.getElementById('amAppt').value = a.appointment_at ? a.appointment_at.replace(' ', 'T').slice(0, 16) : '';
        document.getElementById('amRemarks').value = a.counsellor_remarks || '';

        document.getElementById('amDocsList').innerHTML = docs.length ? docs.map(d => {
            const b = d.verification_status === 'verified' ? 'badge-success' : (d.verification_status === 'rejected' ? 'badge-danger' : 'badge-warning');
            return `<div style="background:#fff;border:1px solid var(--color-border);border-radius:8px;padding:0.65rem;display:flex;justify-content:space-between;align-items:center;gap:0.5rem;flex-wrap:wrap;">
                <div>
                    <strong>${AdminEMS.esc(d.doc_title)}</strong> <span class="badge-pill ${b}">${AdminEMS.esc(d.verification_status)}</span>
                    <br><a href="${APP_API}?action=download_doc&doc_id=${d.id}" target="_blank" style="font-size:var(--text-xs);">View / Download File</a>
                </div>
                <div style="display:flex;gap:0.35rem;">
                    <button type="button" class="btn btn-primary btn-sm" onclick="verifyDoc(${d.id}, 'verified', ${a.id})">Verify</button>
                    <button type="button" class="btn btn-danger btn-sm" onclick="verifyDoc(${d.id}, 'rejected', ${a.id})">Reject</button>
                </div>
            </div>`;
        }).join('') : '<div class="form-hint">No documents uploaded.</div>';

        const convInfo = document.getElementById('amConvertedInfo');
        const convForm = document.getElementById('amConvertForm');
        if (a.converted_student_id) {
            convInfo.style.display = 'block';
            convInfo.innerHTML = `Converted to Student <strong>${AdminEMS.esc(a.converted_user_id || '#' + a.converted_student_id)}</strong> &bull; Batch: <strong>${AdminEMS.esc(a.allocated_batch_name || 'Assigned')}</strong>`;
            convForm.style.display = 'none';
        } else {
            convInfo.style.display = 'none';
            convForm.style.display = 'block';
            document.getElementById('btnConvertApp').disabled = (a.status !== 'admitted');
        }

        AdminEMS.openDrawer('appManageDrawer');
    };

    window.verifyDoc = async (docId, status, appId) => {
        const note = status === 'rejected' ? (prompt('Reason for rejecting document (optional):') || '') : 'Verified by counsellor';
        await AdminEMS.api(APP_API, {
            method: 'POST',
            body: { action: 'verify_document', doc_id: docId, verification_status: status, verification_note: note }
        });
        AdminEMS.toast(`Document marked as ${status}.`);
        await window.openApp(appId);
        loadApplications();
    };

    document.getElementById('amStatusForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const id = Number(document.getElementById('amId').value);
        await AdminEMS.api(APP_API, {
            method: 'POST',
            body: {
                action: 'update_status',
                id,
                status: document.getElementById('amStatus').value,
                assigned_counsellor_id: document.getElementById('amCounsellor').value,
                follow_up_date: document.getElementById('amFollowUp').value,
                appointment_at: document.getElementById('amAppt').value,
                counsellor_remarks: document.getElementById('amRemarks').value
            }
        });
        AdminEMS.toast('Application updated.');
        await window.openApp(id);
        loadApplications();
    });

    document.getElementById('amConvertForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const id = Number(document.getElementById('amId').value);
        const batchId = Number(document.getElementById('amBatchId').value);
        if (!batchId) { AdminEMS.toast('Please select a batch.', 'error'); return; }
        const res = await AdminEMS.api(APP_API, {
            method: 'POST',
            body: {
                action: 'convert_to_student',
                id,
                batch_id: batchId,
                joining_date: document.getElementById('amJoiningDate').value
            }
        });
        AdminEMS.toast(`Student ${res.data.user_id} created & allocated to ${res.data.batch_name}!`);
        await window.openApp(id);
        loadApplications();
    });

    window.openEq = async (id) => {
        const res = await AdminEMS.api(`${ENQ_API}?id=${id}`);
        const e = res.data.enquiry;
        document.getElementById('emId').value = e.id;
        document.getElementById('emTitle').textContent = `Enquiry: ${e.full_name}`;
        document.getElementById('emStatus').value = e.status;
        document.getElementById('emCounsellor').value = e.assigned_to || '';
        document.getElementById('emFollowUp').value = e.follow_up_date || '';
        document.getElementById('emAppt').value = e.appointment_at ? e.appointment_at.replace(' ', 'T').slice(0, 16) : '';
        document.getElementById('emNotesList').innerHTML = (res.data.notes || []).map(n => `
            <div style="background:#fff;border:1px solid var(--color-border);border-radius:8px;padding:0.5rem;font-size:var(--text-xs);">
                <strong>${AdminEMS.esc(n.note_type)}</strong> &bull; ${AdminEMS.esc(n.created_at)}<br>${AdminEMS.esc(n.note_text)}
            </div>
        `).join('') || '<div class="form-hint">No notes yet.</div>';
        AdminEMS.openDrawer('eqManageDrawer');
    };

    document.getElementById('eqPipelineForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const id = Number(document.getElementById('emId').value);
        await AdminEMS.api(ENQ_API, {
            method: 'POST',
            body: {
                action: 'update_pipeline',
                id,
                status: document.getElementById('emStatus').value,
                assigned_to: document.getElementById('emCounsellor').value,
                follow_up_date: document.getElementById('emFollowUp').value,
                appointment_at: document.getElementById('emAppt').value
            }
        });
        AdminEMS.toast('Enquiry updated.');
        loadEnquiries();
    });

    document.getElementById('emNoteForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const id = Number(document.getElementById('emId').value);
        await AdminEMS.api(ENQ_API, {
            method: 'POST',
            body: {
                action: 'add_note',
                id,
                note_type: document.getElementById('emNoteType').value,
                note_text: document.getElementById('emNoteText').value
            }
        });
        document.getElementById('emNoteText').value = '';
        await window.openEq(id);
    });

    document.getElementById('btnNewEnq').addEventListener('click', () => AdminEMS.openDrawer('newEqDrawer'));
    document.getElementById('newEqForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        await AdminEMS.api(ENQ_API, {
            method: 'POST',
            body: {
                action: 'create',
                full_name: document.getElementById('neName').value,
                phone: document.getElementById('nePhone').value,
                email: document.getElementById('neEmail').value,
                course_interest: document.getElementById('neCourse').value,
                source: document.getElementById('neSource').value,
                notes: document.getElementById('neNotes').value
            }
        });
        AdminEMS.closeDrawer('newEqDrawer');
        e.target.reset();
        AdminEMS.toast('Enquiry created.');
        loadEnquiries();
    });

    document.getElementById('btnAppFilter').addEventListener('click', loadApplications);
    document.getElementById('btnEqFilter').addEventListener('click', loadEnquiries);

    loadApplications();
    loadEnquiries();
});
</script>
</body>
</html>
