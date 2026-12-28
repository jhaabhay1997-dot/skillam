<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';
admin_render_header('Courses & Batches', 'courses');
?>

<style>
.cb-tabs {
    display: flex;
    flex-wrap: wrap;
    gap: 0.75rem;
    margin-bottom: 1.25rem;
}
.cb-tab {
    display: inline-flex;
    align-items: center;
    gap: 0.6rem;
    padding: 0.7rem 1.15rem;
    border-radius: 12px;
    border: 1px solid rgba(81, 35, 51, 0.14);
    background: #fff;
    color: var(--color-charcoal);
    font-weight: 600;
    font-size: 0.92rem;
    cursor: pointer;
    transition: all 0.18s ease;
    box-shadow: 0 1px 2px rgba(43, 37, 40, 0.04);
}
.cb-tab:hover {
    border-color: var(--color-deep-wine);
    transform: translateY(-1px);
}
.cb-tab.active {
    background: var(--color-deep-wine);
    color: #fff;
    border-color: var(--color-deep-wine);
    box-shadow: 0 6px 16px rgba(81, 35, 51, 0.22);
}
.cb-tab-count {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 24px;
    height: 22px;
    padding: 0 7px;
    border-radius: 999px;
    font-size: 0.75rem;
    font-weight: 700;
    background: rgba(81, 35, 51, 0.09);
    color: var(--color-deep-wine);
}
.cb-tab.active .cb-tab-count {
    background: rgba(255, 255, 255, 0.22);
    color: #fff;
}
.cb-toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    padding-bottom: 1.15rem;
    margin-bottom: 1.25rem;
    border-bottom: 1px solid rgba(81, 35, 51, 0.1);
}
.cb-toolbar-title h2 {
    margin: 0;
    font-size: 1.18rem;
    display: flex;
    align-items: center;
    gap: 0.55rem;
}
.cb-toolbar-title p {
    margin: 0.25rem 0 0;
    font-size: 0.84rem;
    color: #6b5e63;
}
.cb-controls {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.65rem;
}
.cb-search {
    position: relative;
}
.cb-search i {
    position: absolute;
    left: 0.75rem;
    top: 50%;
    transform: translateY(-50%);
    color: #8c7b82;
    font-size: 0.85rem;
    pointer-events: none;
}
.cb-search input {
    padding-left: 2.15rem;
    min-width: 210px;
}
.cb-course-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(285px, 1fr));
    gap: 1.15rem;
}
.cb-course-card {
    background: #fff;
    border: 1px solid rgba(81, 35, 51, 0.11);
    border-radius: 14px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    transition: transform 0.18s ease, box-shadow 0.18s ease;
}
.cb-course-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 24px rgba(81, 35, 51, 0.1);
}
.cb-course-media {
    position: relative;
    height: 155px;
    background: #f5efe6;
    overflow: hidden;
}
.cb-course-media img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.cb-course-placeholder {
    width: 100%;
    height: 100%;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 0.35rem;
    color: #8c7b82;
    font-size: 0.82rem;
}
.cb-course-placeholder i {
    font-size: 1.65rem;
    color: var(--color-deep-wine);
    opacity: 0.45;
}
.cb-course-code {
    position: absolute;
    left: 0.75rem;
    bottom: 0.65rem;
    background: rgba(43, 37, 40, 0.82);
    color: #fff;
    font-size: 0.72rem;
    font-family: monospace;
    padding: 0.2rem 0.55rem;
    border-radius: 6px;
}
.cb-course-status {
    position: absolute;
    right: 0.75rem;
    top: 0.65rem;
}
.cb-course-body {
    padding: 1rem 1.05rem;
    display: flex;
    flex-direction: column;
    gap: 0.55rem;
    flex: 1;
}
.cb-course-title {
    margin: 0;
    font-size: 1.02rem;
    font-weight: 700;
    color: var(--color-charcoal);
    line-height: 1.3;
}
.cb-course-desc {
    margin: 0;
    font-size: 0.84rem;
    color: #6b5e63;
    line-height: 1.45;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.cb-course-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 0.45rem;
    margin-top: auto;
    padding-top: 0.35rem;
}
.cb-meta-chip {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    padding: 0.25rem 0.6rem;
    border-radius: 999px;
    background: #faf6f0;
    border: 1px solid rgba(81, 35, 51, 0.09);
    font-size: 0.76rem;
    color: #514449;
    font-weight: 500;
}
.cb-course-actions {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.8rem 1.05rem;
    background: #fcfaf7;
    border-top: 1px solid rgba(81, 35, 51, 0.08);
}
.cb-empty {
    text-align: center;
    padding: 2.75rem 1.25rem;
    border: 1.5px dashed rgba(81, 35, 51, 0.2);
    border-radius: 14px;
    background: #fcfaf7;
}
.cb-empty i {
    font-size: 2rem;
    color: var(--color-deep-wine);
    opacity: 0.45;
    margin-bottom: 0.6rem;
}
.cb-empty h3 {
    margin: 0 0 0.35rem;
    font-size: 1.02rem;
}
.cb-empty p {
    margin: 0 0 1rem;
    font-size: 0.86rem;
    color: #6b5e63;
}
</style>

<div class="cb-tabs" role="tablist" aria-label="Course Categories">
    <button type="button" class="cb-tab active" data-section="language" role="tab" aria-selected="true">
        <i class="fas fa-language"></i>
        <span>Language</span>
        <span class="cb-tab-count" id="count-language">0</span>
    </button>
    <button type="button" class="cb-tab" data-section="aviation" role="tab" aria-selected="false">
        <i class="fas fa-plane"></i>
        <span>Aviation</span>
        <span class="cb-tab-count" id="count-aviation">0</span>
    </button>
    <button type="button" class="cb-tab" data-section="computer" role="tab" aria-selected="false">
        <i class="fas fa-laptop-code"></i>
        <span>Computer</span>
        <span class="cb-tab-count" id="count-computer">0</span>
    </button>
</div>

<section class="ems-card">
    <div class="cb-toolbar">
        <div class="cb-toolbar-title">
            <h2 id="activeSectionTitle"><i class="fas fa-language"></i> Language Courses</h2>
            <p id="activeSectionSub">Courses shown in the Language section on the public website.</p>
        </div>
        <div class="cb-controls">
            <div class="cb-search">
                <i class="fas fa-search"></i>
                <input type="search" id="courseSearch" class="form-control" placeholder="Search courses...">
            </div>
            <select id="courseStatusFilter" class="form-select" style="width:auto;">
                <option value="all">All Status</option>
                <option value="active">Active Only</option>
                <option value="inactive">Inactive Only</option>
            </select>
            <button type="button" id="btnAddActiveCourse" class="btn btn-primary btn-sm">
                <i class="fas fa-plus"></i> <span id="btnAddCourseLabel">Add Language Course</span>
            </button>
        </div>
    </div>

    <div id="coursesGrid" class="cb-course-grid">
        <div style="grid-column:1/-1;color:#6b5e63;">Loading courses...</div>
    </div>
</section>

<section class="ems-card">
    <div class="ems-card-header">
        <h2 class="ems-card-title">Batches & Schedules</h2>
        <button type="button" id="btnAddBatch" class="btn btn-primary btn-sm">
            <i class="fas fa-plus"></i> Add Batch
        </button>
    </div>
    <div class="ems-table-wrap">
        <table class="ems-table">
            <thead>
                <tr>
                    <th>Batch Code</th>
                    <th>Batch Name</th>
                    <th>Course</th>
                    <th>Trainer</th>
                    <th>Schedule</th>
                    <th>Capacity</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="batchesBody">
                <tr><td colspan="8">Loading batches...</td></tr>
            </tbody>
        </table>
    </div>
</section>

<!-- Course Drawer -->
<div id="courseDrawer" class="ems-drawer-overlay" role="dialog" aria-modal="true">
    <div class="ems-drawer">
        <div class="ems-drawer-head">
            <h3 id="courseDrawerTitle">Course Details</h3>
            <button type="button" class="ems-drawer-close" onclick="AdminEMS.closeDrawer('courseDrawer')"><i class="fas fa-times"></i></button>
        </div>
        <div class="ems-drawer-body">
            <form id="courseForm">
                <input type="hidden" id="cId" value="0">
                <div class="ems-form-grid cols-2">
                    <div class="form-group">
                        <label class="form-label" for="cCode">Course Code *</label>
                        <input type="text" id="cCode" class="form-control" required placeholder="e.g. aviation">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="cCategory">Section / Category *</label>
                        <select id="cCategory" class="form-select" required>
                            <option value="Language">Language</option>
                            <option value="Aviation">Aviation</option>
                            <option value="Computer">Computer</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="cTitle">Course Title *</label>
                    <input type="text" id="cTitle" class="form-control" required>
                </div>
                <div class="ems-form-grid cols-2">
                    <div class="form-group">
                        <label class="form-label" for="cDuration">Duration</label>
                        <input type="text" id="cDuration" class="form-control" placeholder="e.g. 6 Months">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="cFees">Fees (₹)</label>
                        <input type="number" step="0.01" id="cFees" class="form-control" value="0">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="cEligibility">Eligibility</label>
                    <input type="text" id="cEligibility" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label" for="cCurriculum">Curriculum (One module per line)</label>
                    <textarea id="cCurriculum" class="form-textarea"></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label" for="cImage">Course Image <span id="cImageReq">*</span> <small style="color:var(--text-muted);">(JPG, PNG, WEBP, max 5 MB)</small></label>
                    <input type="file" id="cImage" name="image" class="form-control" accept="image/jpeg,image/png,image/webp">
                    <div id="cImagePreviewWrap" style="display:none;margin-top:0.5rem;">
                        <img id="cImagePreview" src="" alt="Course preview" style="max-height:110px;border-radius:8px;border:1px solid var(--border-color);object-fit:cover;">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="cDesc">Description</label>
                    <textarea id="cDesc" class="form-textarea"></textarea>
                </div>
                <div class="form-group">
                    <label><input type="checkbox" id="cActive" checked> Active Course</label>
                </div>
                <div style="display:flex;gap:0.5rem;justify-content:flex-end;">
                    <button type="button" class="btn btn-secondary" onclick="AdminEMS.closeDrawer('courseDrawer')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Course</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Batch Drawer -->
<div id="batchDrawer" class="ems-drawer-overlay" role="dialog" aria-modal="true">
    <div class="ems-drawer">
        <div class="ems-drawer-head">
            <h3 id="batchDrawerTitle">Batch Details</h3>
            <button type="button" class="ems-drawer-close" onclick="AdminEMS.closeDrawer('batchDrawer')"><i class="fas fa-times"></i></button>
        </div>
        <div class="ems-drawer-body">
            <form id="batchForm">
                <input type="hidden" id="bId" value="0">
                <div class="ems-form-grid cols-2">
                    <div class="form-group">
                        <label class="form-label" for="bCode">Batch Code *</label>
                        <input type="text" id="bCode" class="form-control" required placeholder="e.g. AVN-2026-M1">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="bCourse">Course *</label>
                        <select id="bCourse" class="form-select" required></select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="bName">Batch Name *</label>
                    <input type="text" id="bName" class="form-control" required>
                </div>
                <div class="ems-form-grid cols-2">
                    <div class="form-group">
                        <label class="form-label" for="bFaculty">Assigned Trainer</label>
                        <select id="bFaculty" class="form-select"></select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="bCapacity">Capacity</label>
                        <input type="number" id="bCapacity" class="form-control" value="30" min="1">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="bStart">Start Date</label>
                        <input type="date" id="bStart" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="bEnd">End Date</label>
                        <input type="date" id="bEnd" class="form-control">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="bSchedule">Schedule</label>
                    <input type="text" id="bSchedule" class="form-control" placeholder="e.g. Mon-Fri, 10:00 AM - 12:00 PM">
                </div>
                <div class="form-group">
                    <label class="form-label" for="bStatus">Status</label>
                    <select id="bStatus" class="form-select">
                        <option value="upcoming">Upcoming</option>
                        <option value="active" selected>Active</option>
                        <option value="completed">Completed</option>
                        <option value="archived">Archived</option>
                    </select>
                </div>
                <div style="display:flex;gap:0.5rem;justify-content:flex-end;">
                    <button type="button" class="btn btn-secondary" onclick="AdminEMS.closeDrawer('batchDrawer')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Batch</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const C_API = '<?= Response::e(BASE_URL . '/api/admin/courses.php') ?>';
    const B_API = '<?= Response::e(BASE_URL . '/api/admin/batches.php') ?>';
    const F_API = '<?= Response::e(BASE_URL . '/api/admin/faculty.php') ?>';

    const BASE_URL = '<?= Response::e(BASE_URL . '/') ?>';
    let coursesData = [];
    let batchesData = [];
    let facultyData = [];
    let activeSection = 'language';

    const SECTION_META = {
        language: {
            category: 'Language',
            title: 'Language Courses',
            sub: 'Courses shown in the Language section on the public website.',
            icon: 'fa-language',
            btnLabel: 'Add Language Course',
        },
        aviation: {
            category: 'Aviation',
            title: 'Aviation Courses',
            sub: 'Courses shown in the Aviation section on the public website.',
            icon: 'fa-plane',
            btnLabel: 'Add Aviation Course',
        },
        computer: {
            category: 'Computer',
            title: 'Computer Courses',
            sub: 'Courses shown in the Computer section on the public website.',
            icon: 'fa-laptop-code',
            btnLabel: 'Add Computer Course',
        },
    };

    function normalizeSection(rawCategory) {
        const cat = String(rawCategory || '').toLowerCase().trim();
        if (cat.includes('aviation') || cat.includes('cabin') || cat.includes('ground')) return 'aviation';
        if (cat.includes('english') || cat.includes('language') || cat.includes('communication')) return 'language';
        if (cat.includes('computer') || cat.includes('it') || cat.includes('tech')) return 'computer';
        return 'computer';
    }

    function renderActiveSection() {
        const meta = SECTION_META[activeSection];
        document.getElementById('activeSectionTitle').innerHTML = `<i class="fas ${meta.icon}"></i> ${AdminEMS.esc(meta.title)}`;
        document.getElementById('activeSectionSub').textContent = meta.sub;
        document.getElementById('btnAddCourseLabel').textContent = meta.btnLabel;

        document.querySelectorAll('.cb-tab').forEach(tab => {
            const isAct = tab.dataset.section === activeSection;
            tab.classList.toggle('active', isAct);
            tab.setAttribute('aria-selected', isAct ? 'true' : 'false');
        });

        const counts = { language: 0, aviation: 0, computer: 0 };
        coursesData.forEach(c => { counts[normalizeSection(c.category)]++; });
        Object.entries(counts).forEach(([k, v]) => {
            document.getElementById(`count-${k}`).textContent = String(v);
        });

        const q = (document.getElementById('courseSearch').value || '').toLowerCase().trim();
        const statusFilter = document.getElementById('courseStatusFilter').value;

        const filtered = coursesData.filter(c => {
            if (normalizeSection(c.category) !== activeSection) return false;
            if (statusFilter === 'active' && Number(c.is_active) !== 1) return false;
            if (statusFilter === 'inactive' && Number(c.is_active) === 1) return false;
            if (q) {
                const hay = `${c.title} ${c.course_code} ${c.description || ''}`.toLowerCase();
                if (!hay.includes(q)) return false;
            }
            return true;
        });

        const grid = document.getElementById('coursesGrid');
        if (!filtered.length) {
            grid.innerHTML = `
                <div class="cb-empty" style="grid-column:1/-1;">
                    <i class="fas ${meta.icon}"></i>
                    <h3>No ${AdminEMS.esc(meta.title)} Found</h3>
                    <p>${q || statusFilter !== 'all' ? 'Try clearing your search or status filter.' : `Create your first ${AdminEMS.esc(meta.category)} course to publish it.`}</p>
                    <button type="button" class="btn btn-primary btn-sm" onclick="openAddCourse('${meta.category}')">
                        <i class="fas fa-plus"></i> ${AdminEMS.esc(meta.btnLabel)}
                    </button>
                </div>`;
            return;
        }

        grid.innerHTML = filtered.map(c => {
            const isActive = Number(c.is_active) === 1;
            const media = c.image_path
                ? `<img src="${BASE_URL}${AdminEMS.esc(c.image_path)}" alt="${AdminEMS.esc(c.title)}">`
                : `<div class="cb-course-placeholder"><i class="fas fa-image"></i><span>No image uploaded</span></div>`;
            const feesText = Number(c.fees || 0) > 0 ? `₹${Number(c.fees).toLocaleString('en-IN')}` : 'Free / Custom';

            return `
            <article class="cb-course-card">
                <div class="cb-course-media">
                    ${media}
                    <span class="cb-course-code">${AdminEMS.esc(c.course_code)}</span>
                    <span class="badge-pill cb-course-status ${isActive ? 'badge-success' : 'badge-neutral'}">${isActive ? 'Active' : 'Inactive'}</span>
                </div>
                <div class="cb-course-body">
                    <h3 class="cb-course-title">${AdminEMS.esc(c.title)}</h3>
                    <p class="cb-course-desc">${AdminEMS.esc(c.description || 'No description added yet.')}</p>
                    <div class="cb-course-meta">
                        <span class="cb-meta-chip"><i class="fas fa-clock"></i> ${AdminEMS.esc(c.duration || 'Flexible')}</span>
                        <span class="cb-meta-chip"><i class="fas fa-indian-rupee-sign"></i> ${feesText}</span>
                        <span class="cb-meta-chip"><i class="fas fa-layer-group"></i> ${c.batch_count} Batches</span>
                    </div>
                </div>
                <div class="cb-course-actions">
                    <button type="button" class="btn btn-secondary btn-sm" style="flex:1;" onclick="editCourse(${c.id})">
                        <i class="fas fa-pen"></i> Edit
                    </button>
                    <button type="button" class="btn btn-secondary btn-sm" onclick="toggleCourseStatus(${c.id})" title="${isActive ? 'Deactivate' : 'Activate'}">
                        <i class="fas ${isActive ? 'fa-eye-slash' : 'fa-eye'}"></i>
                    </button>
                    <button type="button" class="btn btn-danger btn-sm" onclick="deleteCourse(${c.id})" title="Delete">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </article>`;
        }).join('');
    }

    async function loadAll() {
        try {
            const [cRes, bRes, fRes] = await Promise.all([
                AdminEMS.api(C_API),
                AdminEMS.api(B_API),
                AdminEMS.api(F_API),
            ]);
            coursesData = cRes.data.courses;
            batchesData = bRes.data.batches;
            facultyData = fRes.data.faculty;

            renderActiveSection();

            document.getElementById('batchesBody').innerHTML = batchesData.length ? batchesData.map(b => `
                <tr>
                    <td><code>${AdminEMS.esc(b.batch_code)}</code></td>
                    <td><strong>${AdminEMS.esc(b.batch_name)}</strong></td>
                    <td>${AdminEMS.esc(b.course_title || b.course_code)}</td>
                    <td>${AdminEMS.esc(b.trainer_name || 'Unassigned')}</td>
                    <td>${AdminEMS.esc(b.schedule_text || '—')}</td>
                    <td>${b.enrolled_count} / ${b.capacity}</td>
                    <td><span class="badge-pill badge-wine">${AdminEMS.esc(b.status)}</span></td>
                    <td style="white-space:nowrap;">
                        <button type="button" class="btn btn-secondary btn-sm" onclick="editBatch(${b.id})">Edit</button>
                        <button type="button" class="btn btn-danger btn-sm" onclick="deleteBatch(${b.id})"><i class="fas fa-trash"></i></button>
                    </td>
                </tr>
            `).join('') : '<tr><td colspan="8">No batches created yet.</td></tr>';

            document.getElementById('bCourse').innerHTML = coursesData.map(c =>
                `<option value="${AdminEMS.esc(c.course_code)}">${AdminEMS.esc(c.title)}</option>`
            ).join('');
            document.getElementById('bFaculty').innerHTML = '<option value="">Unassigned</option>' +
                facultyData.map(f => `<option value="${f.id}">${AdminEMS.esc(f.full_name)}</option>`).join('');
        } catch (err) {
            AdminEMS.toast(err.message, 'error');
        }
    }

    window.editCourse = (id) => {
        const c = coursesData.find(x => Number(x.id) === id);
        if (!c) return;
        document.getElementById('courseDrawerTitle').textContent = `Edit Course: ${c.title}`;
        document.getElementById('cId').value = c.id;
        document.getElementById('cCode').value = c.course_code;
        document.getElementById('cCategory').value = SECTION_META[normalizeSection(c.category)].category;
        document.getElementById('cTitle').value = c.title;
        document.getElementById('cDuration').value = c.duration || '';
        document.getElementById('cFees').value = c.fees || 0;
        document.getElementById('cEligibility').value = c.eligibility || '';
        document.getElementById('cCurriculum').value = c.curriculum || '';
        document.getElementById('cDesc').value = c.description || '';
        document.getElementById('cActive').checked = Number(c.is_active) === 1;
        const imgInput = document.getElementById('cImage');
        const previewWrap = document.getElementById('cImagePreviewWrap');
        const previewImg = document.getElementById('cImagePreview');
        imgInput.value = '';
        imgInput.required = !c.image_path;
        document.getElementById('cImageReq').style.display = c.image_path ? 'none' : 'inline';
        if (c.image_path) {
            previewImg.src = '<?= Response::e(BASE_URL . '/') ?>' + c.image_path;
            previewWrap.style.display = 'block';
        } else {
            previewImg.src = '';
            previewWrap.style.display = 'none';
        }
        AdminEMS.openDrawer('courseDrawer');
    };

    window.deleteCourse = async (id) => {
        if (!confirm('Delete this course?')) return;
        await AdminEMS.api(C_API, { method: 'POST', body: { action: 'delete', id } });
        AdminEMS.toast('Course deleted', 'success');
        loadAll();
    };

    window.editBatch = (id) => {
        const b = batchesData.find(x => Number(x.id) === id);
        if (!b) return;
        document.getElementById('batchDrawerTitle').textContent = `Edit Batch: ${b.batch_code}`;
        document.getElementById('bId').value = b.id;
        document.getElementById('bCode').value = b.batch_code;
        document.getElementById('bCourse').value = b.course_code;
        document.getElementById('bName').value = b.batch_name;
        document.getElementById('bFaculty').value = b.faculty_id || '';
        document.getElementById('bCapacity').value = b.capacity || 30;
        document.getElementById('bStart').value = b.start_date || '';
        document.getElementById('bEnd').value = b.end_date || '';
        document.getElementById('bSchedule').value = b.schedule_text || '';
        document.getElementById('bStatus').value = b.status || 'active';
        AdminEMS.openDrawer('batchDrawer');
    };

    window.deleteBatch = async (id) => {
        if (!confirm('Delete this batch?')) return;
        await AdminEMS.api(B_API, { method: 'POST', body: { action: 'delete', id } });
        AdminEMS.toast('Batch deleted', 'success');
        loadAll();
    };

    window.openAddCourse = (cat) => {
        const targetCat = cat || SECTION_META[activeSection].category;
        document.getElementById('courseForm').reset();
        document.getElementById('cId').value = '0';
        document.getElementById('cCategory').value = targetCat;
        document.getElementById('cActive').checked = true;
        document.getElementById('cImage').required = true;
        document.getElementById('cImageReq').style.display = 'inline';
        document.getElementById('cImagePreview').src = '';
        document.getElementById('cImagePreviewWrap').style.display = 'none';
        document.getElementById('courseDrawerTitle').textContent = `Add ${targetCat} Course`;
        AdminEMS.openDrawer('courseDrawer');
    };

    window.toggleCourseStatus = async (id) => {
        const c = coursesData.find(x => Number(x.id) === id);
        if (!c) return;
        if (!c.image_path) {
            AdminEMS.toast('Please upload a course image first.', 'error');
            editCourse(id);
            return;
        }
        try {
            const fd = new FormData();
            fd.append('id', String(c.id));
            fd.append('course_code', c.course_code);
            fd.append('category', SECTION_META[normalizeSection(c.category)].category);
            fd.append('title', c.title);
            fd.append('duration', c.duration || '');
            fd.append('fees', String(c.fees || 0));
            fd.append('eligibility', c.eligibility || '');
            fd.append('curriculum', c.curriculum || '');
            fd.append('description', c.description || '');
            fd.append('is_active', Number(c.is_active) === 1 ? '0' : '1');
            await AdminEMS.api(C_API, { method: 'POST', body: fd });
            AdminEMS.toast(Number(c.is_active) === 1 ? 'Course deactivated' : 'Course activated', 'success');
            loadAll();
        } catch (err) {
            AdminEMS.toast(err.message, 'error');
        }
    };

    document.querySelectorAll('.cb-tab').forEach(tab => {
        tab.addEventListener('click', () => {
            activeSection = tab.dataset.section || 'language';
            renderActiveSection();
        });
    });

    document.getElementById('courseSearch').addEventListener('input', renderActiveSection);
    document.getElementById('courseStatusFilter').addEventListener('change', renderActiveSection);
    document.getElementById('btnAddActiveCourse').addEventListener('click', () => openAddCourse());

    document.getElementById('cImage').addEventListener('change', (e) => {
        const file = e.target.files && e.target.files[0];
        const previewWrap = document.getElementById('cImagePreviewWrap');
        const previewImg = document.getElementById('cImagePreview');
        if (file) {
            previewImg.src = URL.createObjectURL(file);
            previewWrap.style.display = 'block';
        }
    });

    document.getElementById('btnAddBatch').addEventListener('click', () => {
        document.getElementById('batchForm').reset();
        document.getElementById('bId').value = '0';
        document.getElementById('batchDrawerTitle').textContent = 'Add Batch';
        AdminEMS.openDrawer('batchDrawer');
    });

    document.getElementById('courseForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            const fd = new FormData();
            fd.append('id', document.getElementById('cId').value);
            fd.append('course_code', document.getElementById('cCode').value);
            fd.append('category', document.getElementById('cCategory').value);
            fd.append('title', document.getElementById('cTitle').value);
            fd.append('duration', document.getElementById('cDuration').value);
            fd.append('fees', document.getElementById('cFees').value);
            fd.append('eligibility', document.getElementById('cEligibility').value);
            fd.append('curriculum', document.getElementById('cCurriculum').value);
            fd.append('description', document.getElementById('cDesc').value);
            fd.append('is_active', document.getElementById('cActive').checked ? '1' : '0');
            const imgFile = document.getElementById('cImage').files[0];
            if (imgFile) {
                fd.append('image', imgFile);
            }
            await AdminEMS.api(C_API, {
                method: 'POST',
                body: fd,
            });
            AdminEMS.toast('Course saved', 'success');
            AdminEMS.closeDrawer('courseDrawer');
            loadAll();
        } catch (err) {
            AdminEMS.toast(err.message, 'error');
        }
    });

    document.getElementById('batchForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            await AdminEMS.api(B_API, {
                method: 'POST',
                body: {
                    id: Number(document.getElementById('bId').value),
                    batch_code: document.getElementById('bCode').value,
                    course_code: document.getElementById('bCourse').value,
                    batch_name: document.getElementById('bName').value,
                    faculty_id: document.getElementById('bFaculty').value,
                    capacity: document.getElementById('bCapacity').value,
                    start_date: document.getElementById('bStart').value,
                    end_date: document.getElementById('bEnd').value,
                    schedule_text: document.getElementById('bSchedule').value,
                    status: document.getElementById('bStatus').value,
                }
            });
            AdminEMS.toast('Batch saved', 'success');
            AdminEMS.closeDrawer('batchDrawer');
            loadAll();
        } catch (err) {
            AdminEMS.toast(err.message, 'error');
        }
    });

    loadAll();
});
</script>

<?php admin_render_footer(); ?>
