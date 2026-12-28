<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';
admin_render_header('Admission & Enquiry Pipeline', 'enquiries');
?>

<section class="ems-kpi-grid" id="pipelineCounts">
    <div class="ems-kpi"><div><div class="ems-kpi-label">New</div><div class="ems-kpi-value" id="cntNew">0</div></div><span class="badge-pill badge-gold">New</span></div>
    <div class="ems-kpi"><div><div class="ems-kpi-label">Contacted</div><div class="ems-kpi-value" id="cntContacted">0</div></div><span class="badge-pill badge-wine">Contacted</span></div>
    <div class="ems-kpi"><div><div class="ems-kpi-label">Interested</div><div class="ems-kpi-value" id="cntInterested">0</div></div><span class="badge-pill badge-wine">Interested</span></div>
    <div class="ems-kpi"><div><div class="ems-kpi-label">Applied</div><div class="ems-kpi-value" id="cntApplied">0</div></div><span class="badge-pill badge-warning">Applied</span></div>
    <div class="ems-kpi"><div><div class="ems-kpi-label">Admitted</div><div class="ems-kpi-value" id="cntAdmitted">0</div></div><span class="badge-pill badge-success">Admitted</span></div>
    <div class="ems-kpi"><div><div class="ems-kpi-label">Rejected</div><div class="ems-kpi-value" id="cntRejected">0</div></div><span class="badge-pill badge-danger">Rejected</span></div>
</section>

<section class="ems-card">
    <div class="ems-card-header">
        <h2 class="ems-card-title">Enquiries & Counsellor Assignment</h2>
        <button type="button" id="btnAddEnquiry" class="btn btn-primary btn-sm">
            <i class="fas fa-plus"></i> New Enquiry
        </button>
    </div>

    <div class="ems-toolbar">
        <input type="search" id="eqQuery" class="form-control" placeholder="Search name, phone, email, course...">
        <select id="eqStatus" class="form-select">
            <option value="">All Pipeline Stages</option>
            <option value="new">New</option>
            <option value="contacted">Contacted</option>
            <option value="interested">Interested</option>
            <option value="applied">Applied</option>
            <option value="admitted">Admitted</option>
            <option value="rejected">Rejected</option>
        </select>
        <select id="eqCounsellor" class="form-select">
            <option value="">All Counsellors</option>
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
            <tbody id="enquiriesBody">
                <tr><td colspan="7">Loading enquiries...</td></tr>
            </tbody>
        </table>
    </div>
</section>

<!-- New Enquiry Drawer -->
<div id="newEnquiryDrawer" class="ems-drawer-overlay" role="dialog" aria-modal="true">
    <div class="ems-drawer">
        <div class="ems-drawer-head">
            <h3>Add Walk-in / Phone Enquiry</h3>
            <button type="button" class="ems-drawer-close" onclick="AdminEMS.closeDrawer('newEnquiryDrawer')"><i class="fas fa-times"></i></button>
        </div>
        <div class="ems-drawer-body">
            <form id="newEnquiryForm">
                <div class="form-group">
                    <label class="form-label" for="neName">Full Name *</label>
                    <input type="text" id="neName" class="form-control" required>
                </div>
                <div class="ems-form-grid cols-2">
                    <div class="form-group">
                        <label class="form-label" for="nePhone">Phone *</label>
                        <input type="text" id="nePhone" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="neEmail">Email</label>
                        <input type="email" id="neEmail" class="form-control">
                    </div>
                </div>
                <div class="ems-form-grid cols-2">
                    <div class="form-group">
                        <label class="form-label" for="neCourse">Course Interest *</label>
                        <input type="text" id="neCourse" class="form-control" placeholder="Aviation / English / Computer" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="neSource">Source</label>
                        <select id="neSource" class="form-select">
                            <option value="walk-in">Walk-in</option>
                            <option value="phone">Phone Call</option>
                            <option value="website">Website</option>
                            <option value="referral">Referral</option>
                            <option value="social">Social Media</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="neAssigned">Assign Counsellor</label>
                    <select id="neAssigned" class="form-select"></select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="neNotes">Initial Notes</label>
                    <textarea id="neNotes" class="form-textarea"></textarea>
                </div>
                <div style="display:flex;gap:0.5rem;justify-content:flex-end;">
                    <button type="button" class="btn btn-secondary" onclick="AdminEMS.closeDrawer('newEnquiryDrawer')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Enquiry</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Enquiry Pipeline & Notes Drawer -->
<div id="manageEnquiryDrawer" class="ems-drawer-overlay" role="dialog" aria-modal="true">
    <div class="ems-drawer">
        <div class="ems-drawer-head">
            <h3 id="meTitle">Manage Enquiry</h3>
            <button type="button" class="ems-drawer-close" onclick="AdminEMS.closeDrawer('manageEnquiryDrawer')"><i class="fas fa-times"></i></button>
        </div>
        <div class="ems-drawer-body">
            <div id="meSummary" style="background:#fff;border:1px solid var(--color-border);border-radius:10px;padding:0.875rem;margin-bottom:1rem;font-size:var(--text-sm);"></div>

            <form id="pipelineForm">
                <input type="hidden" id="meId" value="0">
                <div class="ems-form-grid cols-2">
                    <div class="form-group">
                        <label class="form-label" for="meStatus">Pipeline Stage</label>
                        <select id="meStatus" class="form-select">
                            <option value="new">New</option>
                            <option value="contacted">Contacted</option>
                            <option value="interested">Interested</option>
                            <option value="applied">Applied</option>
                            <option value="admitted">Admitted</option>
                            <option value="rejected">Rejected</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="meCounsellor">Counsellor</label>
                        <select id="meCounsellor" class="form-select"></select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="meFollowUp">Follow-up Date</label>
                        <input type="date" id="meFollowUp" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="meAppt">Appointment Date & Time</label>
                        <input type="datetime-local" id="meAppt" class="form-control">
                    </div>
                </div>
                <div style="display:flex;gap:0.5rem;flex-wrap:wrap;justify-content:space-between;margin-bottom:1.25rem;">
                    <button type="button" id="btnConvertStudent" class="btn btn-secondary btn-sm">
                        <i class="fas fa-user-plus"></i> Convert to Student
                    </button>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="fas fa-save"></i> Update Pipeline
                    </button>
                </div>
            </form>

            <div style="border-top:1px solid var(--color-border);padding-top:1rem;">
                <h4 style="margin-bottom:0.5rem;">Notes & Appointments Log</h4>
                <form id="addNoteForm" style="display:flex;flex-direction:column;gap:0.5rem;margin-bottom:1rem;">
                    <div style="display:flex;gap:0.5rem;">
                        <select id="noteType" class="form-select" style="max-width:160px;">
                            <option value="note">Note</option>
                            <option value="call">Call Log</option>
                            <option value="appointment">Appointment</option>
                        </select>
                        <input type="datetime-local" id="noteSched" class="form-control">
                    </div>
                    <textarea id="noteText" class="form-textarea" style="min-height:72px;" placeholder="Add call summary, counselling notes, or appointment details..." required></textarea>
                    <button type="submit" class="btn btn-secondary btn-sm">Add Note</button>
                </form>
                <div id="notesTimeline" style="display:flex;flex-direction:column;gap:0.5rem;"></div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const API = '<?= Response::e(BASE_URL . '/api/admin/enquiries.php') ?>';
    let counsellors = [];

    async function loadEnquiries() {
        const p = new URLSearchParams();
        const q = document.getElementById('eqQuery').value.trim();
        const st = document.getElementById('eqStatus').value;
        const cs = document.getElementById('eqCounsellor').value;
        if (q) p.set('q', q);
        if (st) p.set('status', st);
        if (cs) p.set('assigned_to', cs);

        try {
            const res = await AdminEMS.api(`${API}?${p.toString()}`);
            const d = res.data;
            counsellors = d.counsellors;

            document.getElementById('cntNew').textContent = d.counts.new;
            document.getElementById('cntContacted').textContent = d.counts.contacted;
            document.getElementById('cntInterested').textContent = d.counts.interested;
            document.getElementById('cntApplied').textContent = d.counts.applied;
            document.getElementById('cntAdmitted').textContent = d.counts.admitted;
            document.getElementById('cntRejected').textContent = d.counts.rejected;

            const cOpts = '<option value="">Unassigned</option>' +
                counsellors.map(c => `<option value="${c.id}">${AdminEMS.esc(c.username)} (${AdminEMS.esc(c.role)})</option>`).join('');
            document.getElementById('neAssigned').innerHTML = cOpts;
            document.getElementById('meCounsellor').innerHTML = cOpts;
            if (document.getElementById('eqCounsellor').options.length <= 1) {
                document.getElementById('eqCounsellor').innerHTML = '<option value="">All Counsellors</option>' +
                    counsellors.map(c => `<option value="${c.id}">${AdminEMS.esc(c.username)}</option>`).join('');
            }

            const tbody = document.getElementById('enquiriesBody');
            tbody.innerHTML = d.enquiries.length ? d.enquiries.map(e => {
                const badge = e.status === 'admitted' ? 'badge-success' : (e.status === 'rejected' ? 'badge-danger' : 'badge-wine');
                return `
                    <tr>
                        <td><strong>${AdminEMS.esc(e.full_name)}</strong><br><small style="color:var(--color-text-muted);">${AdminEMS.esc(e.source)}</small></td>
                        <td>${AdminEMS.esc(e.phone)}<br><small>${AdminEMS.esc(e.email || '')}</small></td>
                        <td>${AdminEMS.esc(e.course_interest)}</td>
                        <td><span class="badge-pill ${badge}">${AdminEMS.esc(e.status)}</span></td>
                        <td>${AdminEMS.esc(e.assigned_username || 'Unassigned')}</td>
                        <td>${AdminEMS.esc(e.appointment_at || e.follow_up_date || '—')}</td>
                        <td style="white-space:nowrap;">
                            <button type="button" class="btn btn-secondary btn-sm" onclick="manageEnquiry(${e.id})">Manage</button>
                            <button type="button" class="btn btn-danger btn-sm" onclick="deleteEnquiry(${e.id})"><i class="fas fa-trash"></i></button>
                        </td>
                    </tr>
                `;
            }).join('') : '<tr><td colspan="7">No enquiries found.</td></tr>';
        } catch (err) {
            AdminEMS.toast(err.message, 'error');
        }
    }

    window.manageEnquiry = async (id) => {
        try {
            const res = await AdminEMS.api(`${API}?id=${id}`);
            const e = res.data.enquiry;
            const notes = res.data.notes;

            document.getElementById('meId').value = e.id;
            document.getElementById('meTitle').textContent = `Enquiry: ${e.full_name}`;
            document.getElementById('meSummary').innerHTML = `
                <div><strong>Phone:</strong> ${AdminEMS.esc(e.phone)} | <strong>Email:</strong> ${AdminEMS.esc(e.email || '—')}</div>
                <div><strong>Course:</strong> ${AdminEMS.esc(e.course_interest)} | <strong>Source:</strong> ${AdminEMS.esc(e.source)}</div>
                ${e.converted_student_id ? `<div style="margin-top:0.35rem;"><span class="badge-pill badge-success">Converted to Student #${e.converted_student_id}</span></div>` : ''}
            `;
            document.getElementById('meStatus').value = e.status;
            document.getElementById('meCounsellor').value = e.assigned_to || '';
            document.getElementById('meFollowUp').value = e.follow_up_date || '';
            document.getElementById('meAppt').value = e.appointment_at ? e.appointment_at.replace(' ', 'T').slice(0, 16) : '';
            document.getElementById('btnConvertStudent').disabled = Boolean(e.converted_student_id);

            const tl = document.getElementById('notesTimeline');
            tl.innerHTML = notes.length ? notes.map(n => `
                <div style="background:#fff;border:1px solid var(--color-border);border-radius:8px;padding:0.625rem 0.75rem;font-size:var(--text-sm);">
                    <div style="display:flex;justify-content:space-between;margin-bottom:0.2rem;">
                        <span class="badge-pill badge-neutral">${AdminEMS.esc(n.note_type)}</span>
                        <small style="color:var(--color-text-muted);">${AdminEMS.esc(n.author_name || 'System')} • ${AdminEMS.esc(n.created_at)}</small>
                    </div>
                    <div>${AdminEMS.esc(n.note_text)}</div>
                </div>
            `).join('') : '<div style="color:var(--color-text-muted);font-size:var(--text-sm);">No notes yet.</div>';

            AdminEMS.openDrawer('manageEnquiryDrawer');
        } catch (err) {
            AdminEMS.toast(err.message, 'error');
        }
    };

    window.deleteEnquiry = async (id) => {
        if (!confirm('Delete this enquiry?')) return;
        await AdminEMS.api(API, { method: 'POST', body: { action: 'delete', id } });
        AdminEMS.toast('Enquiry deleted', 'success');
        loadEnquiries();
    };

    document.getElementById('btnAddEnquiry').addEventListener('click', () => {
        document.getElementById('newEnquiryForm').reset();
        AdminEMS.openDrawer('newEnquiryDrawer');
    });

    document.getElementById('newEnquiryForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            await AdminEMS.api(API, {
                method: 'POST',
                body: {
                    action: 'create',
                    full_name: document.getElementById('neName').value,
                    phone: document.getElementById('nePhone').value,
                    email: document.getElementById('neEmail').value,
                    course_interest: document.getElementById('neCourse').value,
                    source: document.getElementById('neSource').value,
                    assigned_to: document.getElementById('neAssigned').value,
                    notes: document.getElementById('neNotes').value,
                }
            });
            AdminEMS.toast('Enquiry created', 'success');
            AdminEMS.closeDrawer('newEnquiryDrawer');
            loadEnquiries();
        } catch (err) {
            AdminEMS.toast(err.message, 'error');
        }
    });

    document.getElementById('pipelineForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const id = Number(document.getElementById('meId').value);
        try {
            await AdminEMS.api(API, {
                method: 'POST',
                body: {
                    action: 'update_pipeline',
                    id,
                    status: document.getElementById('meStatus').value,
                    assigned_to: document.getElementById('meCounsellor').value,
                    follow_up_date: document.getElementById('meFollowUp').value,
                    appointment_at: document.getElementById('meAppt').value,
                }
            });
            AdminEMS.toast('Pipeline updated', 'success');
            loadEnquiries();
            window.manageEnquiry(id);
        } catch (err) {
            AdminEMS.toast(err.message, 'error');
        }
    });

    document.getElementById('addNoteForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const id = Number(document.getElementById('meId').value);
        try {
            await AdminEMS.api(API, {
                method: 'POST',
                body: {
                    action: 'add_note',
                    id,
                    note_type: document.getElementById('noteType').value,
                    scheduled_at: document.getElementById('noteSched').value,
                    note_text: document.getElementById('noteText').value,
                }
            });
            AdminEMS.toast('Note added', 'success');
            document.getElementById('addNoteForm').reset();
            window.manageEnquiry(id);
        } catch (err) {
            AdminEMS.toast(err.message, 'error');
        }
    });

    document.getElementById('btnConvertStudent').addEventListener('click', async () => {
        const id = Number(document.getElementById('meId').value);
        if (!confirm('Convert this enquiry into a student record in users?')) return;
        try {
            const res = await AdminEMS.api(API, { method: 'POST', body: { action: 'convert_to_student', id } });
            AdminEMS.toast(`Converted! New U-Card: ${res.data.user_id}`, 'success');
            loadEnquiries();
            window.manageEnquiry(id);
        } catch (err) {
            AdminEMS.toast(err.message, 'error');
        }
    });

    document.getElementById('btnEqFilter').addEventListener('click', loadEnquiries);
    loadEnquiries();
});
</script>

<?php admin_render_footer(); ?>
