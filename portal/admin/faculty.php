<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';
admin_render_header('Faculty & Trainer Management', 'faculty');
?>

<section class="ems-card">
    <div class="ems-card-header">
        <h2 class="ems-card-title">Faculty & Trainers</h2>
        <button type="button" id="btnAddFaculty" class="btn btn-primary btn-sm">
            <i class="fas fa-plus"></i> Add Trainer
        </button>
    </div>
    <div class="ems-table-wrap">
        <table class="ems-table">
            <thead>
                <tr>
                    <th>Trainer</th>
                    <th>Contact</th>
                    <th>Specialization</th>
                    <th>Experience</th>
                    <th>Assigned Batches</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="facultyBody">
                <tr><td colspan="7">Loading faculty...</td></tr>
            </tbody>
        </table>
    </div>
</section>

<div id="facultyDrawer" class="ems-drawer-overlay" role="dialog" aria-modal="true">
    <div class="ems-drawer">
        <div class="ems-drawer-head">
            <h3 id="fDrawerTitle">Trainer Profile</h3>
            <button type="button" class="ems-drawer-close" onclick="AdminEMS.closeDrawer('facultyDrawer')"><i class="fas fa-times"></i></button>
        </div>
        <div class="ems-drawer-body">
            <form id="facultyForm">
                <input type="hidden" id="fId" value="0">
                <div class="form-group">
                    <label class="form-label" for="fName">Full Name *</label>
                    <input type="text" id="fName" class="form-control" required>
                </div>
                <div class="ems-form-grid cols-2">
                    <div class="form-group">
                        <label class="form-label" for="fEmail">Email</label>
                        <input type="email" id="fEmail" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="fPhone">Phone</label>
                        <input type="text" id="fPhone" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="fSpec">Specialization</label>
                        <input type="text" id="fSpec" class="form-control" placeholder="e.g. Aviation / Spoken English">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="fQual">Qualification</label>
                        <input type="text" id="fQual" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="fExp">Experience (Years)</label>
                        <input type="number" id="fExp" class="form-control" value="0" min="0">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="fUser">Linked Staff Account</label>
                        <select id="fUser" class="form-select"></select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="fStatus">Status</label>
                    <select id="fStatus" class="form-select">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="fBio">Bio / Notes</label>
                    <textarea id="fBio" class="form-textarea"></textarea>
                </div>
                <div style="display:flex;gap:0.5rem;justify-content:flex-end;">
                    <button type="button" class="btn btn-secondary" onclick="AdminEMS.closeDrawer('facultyDrawer')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Trainer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const API = '<?= Response::e(BASE_URL . '/api/admin/faculty.php') ?>';
    let facultyList = [];

    async function loadFaculty() {
        try {
            const res = await AdminEMS.api(API);
            facultyList = res.data.faculty;
            const staff = res.data.staff_users;

            document.getElementById('fUser').innerHTML = '<option value="">None</option>' +
                staff.map(u => `<option value="${u.id}">${AdminEMS.esc(u.username)} (${AdminEMS.esc(u.role)})</option>`).join('');

            const tbody = document.getElementById('facultyBody');
            tbody.innerHTML = facultyList.length ? facultyList.map(f => {
                const batches = (f.assigned_batches || []).map(b =>
                    `<span class="badge-pill badge-wine" style="margin:2px;">${AdminEMS.esc(b.batch_code)}</span>`
                ).join('') || '<span style="color:var(--color-text-muted);">None</span>';

                return `
                    <tr>
                        <td><strong>${AdminEMS.esc(f.full_name)}</strong><br><small>${AdminEMS.esc(f.qualification || '')}</small></td>
                        <td>${AdminEMS.esc(f.phone || '—')}<br><small>${AdminEMS.esc(f.email || '')}</small></td>
                        <td>${AdminEMS.esc(f.specialization || '—')}</td>
                        <td>${f.experience_years} yrs</td>
                        <td>${batches}</td>
                        <td><span class="badge-pill ${f.status === 'active' ? 'badge-success' : 'badge-neutral'}">${AdminEMS.esc(f.status)}</span></td>
                        <td style="white-space:nowrap;">
                            <button type="button" class="btn btn-secondary btn-sm" onclick="editFaculty(${f.id})">Edit</button>
                            <button type="button" class="btn btn-danger btn-sm" onclick="deleteFaculty(${f.id})"><i class="fas fa-trash"></i></button>
                        </td>
                    </tr>
                `;
            }).join('') : '<tr><td colspan="7">No trainers added yet.</td></tr>';
        } catch (err) {
            AdminEMS.toast(err.message, 'error');
        }
    }

    window.editFaculty = (id) => {
        const f = facultyList.find(x => Number(x.id) === id);
        if (!f) return;
        document.getElementById('fDrawerTitle').textContent = `Edit Trainer: ${f.full_name}`;
        document.getElementById('fId').value = f.id;
        document.getElementById('fName').value = f.full_name;
        document.getElementById('fEmail').value = f.email || '';
        document.getElementById('fPhone').value = f.phone || '';
        document.getElementById('fSpec').value = f.specialization || '';
        document.getElementById('fQual').value = f.qualification || '';
        document.getElementById('fExp').value = f.experience_years || 0;
        document.getElementById('fUser').value = f.user_id || '';
        document.getElementById('fStatus').value = f.status || 'active';
        document.getElementById('fBio').value = f.bio || '';
        AdminEMS.openDrawer('facultyDrawer');
    };

    window.deleteFaculty = async (id) => {
        if (!confirm('Delete this trainer profile?')) return;
        await AdminEMS.api(API, { method: 'POST', body: { action: 'delete', id } });
        AdminEMS.toast('Trainer deleted', 'success');
        loadFaculty();
    };

    document.getElementById('btnAddFaculty').addEventListener('click', () => {
        document.getElementById('facultyForm').reset();
        document.getElementById('fId').value = '0';
        document.getElementById('fDrawerTitle').textContent = 'Add Trainer';
        AdminEMS.openDrawer('facultyDrawer');
    });

    document.getElementById('facultyForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            await AdminEMS.api(API, {
                method: 'POST',
                body: {
                    id: Number(document.getElementById('fId').value),
                    full_name: document.getElementById('fName').value,
                    email: document.getElementById('fEmail').value,
                    phone: document.getElementById('fPhone').value,
                    specialization: document.getElementById('fSpec').value,
                    qualification: document.getElementById('fQual').value,
                    experience_years: document.getElementById('fExp').value,
                    user_id: document.getElementById('fUser').value,
                    status: document.getElementById('fStatus').value,
                    bio: document.getElementById('fBio').value,
                }
            });
            AdminEMS.toast('Trainer profile saved', 'success');
            AdminEMS.closeDrawer('facultyDrawer');
            loadFaculty();
        } catch (err) {
            AdminEMS.toast(err.message, 'error');
        }
    });

    loadFaculty();
});
</script>

<?php admin_render_footer(); ?>
