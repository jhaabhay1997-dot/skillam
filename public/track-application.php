<?php
/**
 * Skillam — Secure Application Status Tracker
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$prefillApp = strtoupper(trim((string) ($_GET['app'] ?? '')));
$prefillPin = trim((string) ($_GET['pin'] ?? ''));

$pageTitle       = 'Track Application Status | Skillam';
$pageDescription = 'Securely track your Skillam admission application status, counselling appointment, and document verification.';
$activeNav       = 'courses';

require __DIR__ . '/includes/header.php';
?>
<main>
    <section class="pub-page-hero">
        <div class="container">
            <span class="pub-eyebrow"><i class="fas fa-shield-check"></i> Secure Tracker</span>
            <h1>Track Your Admission Application</h1>
            <p>Enter your Application Number and 6-digit Tracking PIN to view real-time counselling, document verification, and admission updates.</p>
        </div>
    </section>

    <section class="pub-section">
        <div class="container" style="max-width: 820px;">
            <div class="card card-body" style="margin-bottom: var(--space-6);">
                <form id="trackForm" class="pub-grid-3" style="gap: var(--space-3); align-items: end;">
                    <div class="form-group" style="margin:0;">
                        <label class="form-label" for="trkAppNo">Application Number *</label>
                        <input class="form-control" type="text" id="trkAppNo" value="<?= Response::e($prefillApp) ?>" placeholder="e.g. APP2612XXXX" required>
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label class="form-label" for="trkPin">Tracking PIN *</label>
                        <input class="form-control" type="password" id="trkPin" value="<?= Response::e($prefillPin) ?>" placeholder="6-digit PIN" required>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-magnifying-glass"></i> Check Status
                    </button>
                </form>
                <div id="trkMsg" class="form-hint" role="status" style="margin-top: var(--space-3);"></div>
            </div>

            <div id="trkResult" style="display:none;" class="stack-md">
                <div class="card card-body">
                    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.75rem;margin-bottom:1rem;">
                        <div>
                            <div class="form-hint" style="margin:0;">Application <strong id="outAppNo"></strong></div>
                            <h2 id="outName" style="margin:0; font-family:var(--font-serif); color:var(--color-deep-wine);"></h2>
                        </div>
                        <span id="outStatusBadge" class="badge badge-wine" style="font-size:var(--text-sm);padding:0.4rem 0.85rem;"></span>
                    </div>

                    <!-- Stage Stepper -->
                    <div id="outStepper" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(120px,1fr));gap:0.5rem;margin-bottom:1.25rem;"></div>

                    <div class="pub-grid-2" style="gap: var(--space-3); font-size: var(--text-sm);">
                        <div><strong>Course:</strong> <span id="outCourse"></span></div>
                        <div><strong>Branch:</strong> <span id="outBranch"></span></div>
                        <div><strong>Batch Timing:</strong> <span id="outTiming"></span></div>
                        <div><strong>Counsellor:</strong> <span id="outCounsellor"></span></div>
                        <div><strong>Counselling Appointment:</strong> <span id="outAppt"></span></div>
                        <div><strong>Next Follow-up:</strong> <span id="outFollowUp"></span></div>
                    </div>

                    <div id="outRemarksWrap" style="display:none; margin-top:1rem; padding:0.85rem; background:var(--color-light-beige); border-radius:var(--radius-md); font-size:var(--text-sm);">
                        <strong>Counsellor Remarks:</strong> <span id="outRemarks"></span>
                    </div>

                    <div id="outStudentWrap" style="display:none; margin-top:1rem; padding:1rem; background:var(--color-success-soft); border:1px solid var(--color-success); border-radius:var(--radius-md);">
                        <strong style="color:var(--color-success);"><i class="fas fa-user-graduate"></i> Admission Confirmed &amp; Student Account Active!</strong>
                        <div style="margin-top:0.35rem;font-size:var(--text-sm);">
                            Student ID (U-Card): <strong id="outUCard"></strong> &bull;
                            Allocated Batch: <strong id="outBatch"></strong>
                        </div>
                        <div style="margin-top:0.65rem;">
                            <a href="<?= Response::e(skillam_url('portal/student/')) ?>" class="btn btn-primary btn-sm">Open Student Portal</a>
                        </div>
                    </div>
                </div>

                <div class="card card-body">
                    <h3 style="margin-top:0;">Uploaded Documents &amp; Verification</h3>
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Document</th>
                                    <th>Type</th>
                                    <th>Verification Status</th>
                                    <th>Remarks</th>
                                </tr>
                            </thead>
                            <tbody id="outDocsBody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('trackForm');
    const msg = document.getElementById('trkMsg');
    const resBox = document.getElementById('trkResult');
    const STAGES = [
        ['submitted', 'Submitted'],
        ['under_review', 'Under Review'],
        ['counselling_scheduled', 'Counselling'],
        ['documents_verified', 'Docs Verified'],
        ['admitted', 'Admitted']
    ];

    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
    }

    async function fetchStatus() {
        const appNo = document.getElementById('trkAppNo').value.trim();
        const pin = document.getElementById('trkPin').value.trim();
        if (!appNo || !pin) return;

        msg.className = 'form-hint';
        msg.textContent = 'Verifying credentials...';

        try {
            const url = `<?= Response::e(BASE_URL . '/api/applications.php') ?>?application_no=${encodeURIComponent(appNo)}&tracking_pin=${encodeURIComponent(pin)}`;
            const resp = await fetch(url);
            const json = await resp.json();
            if (!resp.ok || !json.ok) {
                throw new Error(json.message || 'Application not found.');
            }

            msg.textContent = '';
            const a = json.data.application;
            const docs = json.data.documents || [];

            document.getElementById('outAppNo').textContent = a.application_no;
            document.getElementById('outName').textContent = a.full_name;
            document.getElementById('outStatusBadge').textContent = a.status.replace(/_/g, ' ').toUpperCase();
            document.getElementById('outCourse').textContent = a.course_title;
            document.getElementById('outBranch').textContent = a.preferred_branch || '—';
            document.getElementById('outTiming').textContent = a.preferred_batch_timing || '—';
            document.getElementById('outCounsellor').textContent = a.counsellor_name || 'Pending Assignment';
            document.getElementById('outAppt').textContent = a.appointment_at || 'Not scheduled yet';
            document.getElementById('outFollowUp').textContent = a.follow_up_date || '—';

            const currentIdx = STAGES.findIndex(s => s[0] === a.status);
            document.getElementById('outStepper').innerHTML = STAGES.map(([key, label], i) => {
                const done = a.status !== 'rejected' && currentIdx >= i;
                const bg = done ? 'var(--color-wine)' : 'var(--color-light-beige)';
                const fg = done ? '#fff' : 'var(--color-text-muted)';
                return `<div style="padding:0.5rem;border-radius:var(--radius-md);text-align:center;font-size:var(--text-xs);font-weight:600;background:${bg};color:${fg};">${esc(label)}</div>`;
            }).join('');

            const remWrap = document.getElementById('outRemarksWrap');
            if (a.counsellor_remarks) {
                document.getElementById('outRemarks').textContent = a.counsellor_remarks;
                remWrap.style.display = 'block';
            } else {
                remWrap.style.display = 'none';
            }

            const stWrap = document.getElementById('outStudentWrap');
            if (a.student_user_id) {
                document.getElementById('outUCard').textContent = a.student_user_id;
                document.getElementById('outBatch').textContent = a.allocated_batch_name || 'Assigned';
                stWrap.style.display = 'block';
            } else {
                stWrap.style.display = 'none';
            }

            document.getElementById('outDocsBody').innerHTML = docs.length ? docs.map(d => {
                const b = d.verification_status === 'verified' ? 'badge-success' : (d.verification_status === 'rejected' ? 'badge-danger' : 'badge-warning');
                return `<tr>
                    <td><strong>${esc(d.doc_title)}</strong></td>
                    <td>${esc(d.doc_type)}</td>
                    <td><span class="badge ${b}">${esc(d.verification_status)}</span></td>
                    <td>${esc(d.verification_note || '—')}</td>
                </tr>`;
            }).join('') : '<tr><td colspan="4">No documents uploaded with this application.</td></tr>';

            resBox.style.display = 'flex';
        } catch (err) {
            resBox.style.display = 'none';
            msg.className = 'form-error';
            msg.textContent = err.message || 'Unable to verify application.';
        }
    }

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        fetchStatus();
    });

    if (document.getElementById('trkAppNo').value && document.getElementById('trkPin').value) {
        fetchStatus();
    }
});
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
