<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';
admin_render_header('CMS Content Management', 'cms');
?>

<section class="ems-card">
    <div class="ems-card-header">
        <h2 class="ems-card-title">Website Content & Media</h2>
        <button type="button" id="btnAddCms" class="btn btn-primary btn-sm">
            <i class="fas fa-plus"></i> Add Content Block
        </button>
    </div>

    <div class="ems-toolbar">
        <select id="cmsFilterSlug" class="form-select" style="max-width:240px;">
            <option value="">All Sections</option>
            <option value="banners">Banners</option>
            <option value="gallery">Gallery</option>
            <option value="testimonials">Testimonials</option>
            <option value="faqs">FAQs</option>
            <option value="announcements">Announcements</option>
            <option value="success_stories">Success Stories</option>
            <option value="contact">Contact Info</option>
        </select>
        <button type="button" id="btnLoadCms" class="btn btn-secondary btn-sm">Refresh</button>
    </div>

    <div class="ems-table-wrap">
        <table class="ems-table">
            <thead>
                <tr>
                    <th>Section</th>
                    <th>Key</th>
                    <th>Title / Subtitle</th>
                    <th>Order</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="cmsBody">
                <tr><td colspan="6">Loading CMS content...</td></tr>
            </tbody>
        </table>
    </div>
</section>

<div id="cmsDrawer" class="ems-drawer-overlay" role="dialog" aria-modal="true">
    <div class="ems-drawer">
        <div class="ems-drawer-head">
            <h3 id="cmsDrawerTitle">CMS Content Block</h3>
            <button type="button" class="ems-drawer-close" onclick="AdminEMS.closeDrawer('cmsDrawer')"><i class="fas fa-times"></i></button>
        </div>
        <div class="ems-drawer-body">
            <form id="cmsForm">
                <input type="hidden" id="cmsId" value="0">
                <div class="ems-form-grid cols-2">
                    <div class="form-group">
                        <label class="form-label" for="cmsSlug">Content Category *</label>
                        <select id="cmsSlug" class="form-select" required>
                            <option value="banners">Banners</option>
                            <option value="gallery">Gallery</option>
                            <option value="testimonials">Testimonials</option>
                            <option value="faqs">FAQs</option>
                            <option value="announcements">Announcements</option>
                            <option value="success_stories">Success Stories</option>
                            <option value="contact">Contact Info</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="cmsKey">Section Key</label>
                        <input type="text" id="cmsKey" class="form-control" placeholder="Auto-generated if blank">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="cmsTitle">Title *</label>
                    <input type="text" id="cmsTitle" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="cmsSubtitle">Subtitle / Role / Label</label>
                    <input type="text" id="cmsSubtitle" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label" for="cmsBodyText">Body / Description / Answer</label>
                    <textarea id="cmsBodyText" class="form-textarea"></textarea>
                </div>
                <div class="ems-form-grid cols-2">
                    <div class="form-group">
                        <label class="form-label" for="cmsMedia">Media Path / URL</label>
                        <input type="text" id="cmsMedia" class="form-control" placeholder="images/...">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="cmsFile">Or Upload Image</label>
                        <input type="file" id="cmsFile" class="form-control" accept="image/*">
                    </div>
                </div>
                <div class="ems-form-grid cols-2">
                    <div class="form-group">
                        <label class="form-label" for="cmsOrder">Sort Order</label>
                        <input type="number" id="cmsOrder" class="form-control" value="0">
                    </div>
                    <div class="form-group" style="justify-content:center;">
                        <label><input type="checkbox" id="cmsPublished" checked> Published</label>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="cmsMeta">Extra Metadata (JSON optional)</label>
                    <textarea id="cmsMeta" class="form-textarea" style="min-height:70px;" placeholder='{"phone":"+91 ...","cta":"/public/contact.php"}'></textarea>
                </div>
                <div style="display:flex;gap:0.5rem;justify-content:flex-end;">
                    <button type="button" class="btn btn-secondary" onclick="AdminEMS.closeDrawer('cmsDrawer')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Content</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const API = '<?= Response::e(BASE_URL . '/api/admin/cms.php') ?>';
    let cmsItems = [];

    async function loadCms() {
        const slug = document.getElementById('cmsFilterSlug').value;
        const url = slug ? `${API}?page_slug=${encodeURIComponent(slug)}` : API;
        try {
            const res = await AdminEMS.api(url);
            cmsItems = res.data.items || [];
            document.getElementById('cmsBody').innerHTML = cmsItems.length ? cmsItems.map(item => `
                <tr>
                    <td><span class="badge-pill badge-wine">${AdminEMS.esc(item.page_slug)}</span></td>
                    <td><code>${AdminEMS.esc(item.section_key)}</code></td>
                    <td><strong>${AdminEMS.esc(item.title || '—')}</strong><br><small>${AdminEMS.esc(item.subtitle || '')}</small></td>
                    <td>${item.sort_order}</td>
                    <td><span class="badge-pill ${Number(item.is_published) ? 'badge-success' : 'badge-neutral'}">${Number(item.is_published) ? 'Published' : 'Draft'}</span></td>
                    <td style="white-space:nowrap;">
                        <button type="button" class="btn btn-secondary btn-sm" onclick="editCms(${item.id})">Edit</button>
                        <button type="button" class="btn btn-danger btn-sm" onclick="deleteCms(${item.id})"><i class="fas fa-trash"></i></button>
                    </td>
                </tr>
            `).join('') : '<tr><td colspan="6">No CMS content blocks yet.</td></tr>';
        } catch (err) {
            AdminEMS.toast(err.message, 'error');
        }
    }

    window.editCms = (id) => {
        const item = cmsItems.find(x => Number(x.id) === id);
        if (!item) return;
        document.getElementById('cmsDrawerTitle').textContent = `Edit: ${item.section_key}`;
        document.getElementById('cmsId').value = item.id;
        document.getElementById('cmsSlug').value = item.page_slug;
        document.getElementById('cmsKey').value = item.section_key;
        document.getElementById('cmsTitle').value = item.title || '';
        document.getElementById('cmsSubtitle').value = item.subtitle || '';
        document.getElementById('cmsBodyText').value = item.body || '';
        document.getElementById('cmsMedia').value = item.media_path || '';
        document.getElementById('cmsOrder').value = item.sort_order || 0;
        document.getElementById('cmsPublished').checked = Number(item.is_published) === 1;
        document.getElementById('cmsMeta').value = item.meta_json || '';
        AdminEMS.openDrawer('cmsDrawer');
    };

    window.deleteCms = async (id) => {
        if (!confirm('Delete this CMS block?')) return;
        await AdminEMS.api(API, { method: 'POST', body: { action: 'delete', id } });
        AdminEMS.toast('CMS block deleted', 'success');
        loadCms();
    };

    document.getElementById('btnAddCms').addEventListener('click', () => {
        document.getElementById('cmsForm').reset();
        document.getElementById('cmsId').value = '0';
        document.getElementById('cmsPublished').checked = true;
        document.getElementById('cmsDrawerTitle').textContent = 'Add CMS Content Block';
        AdminEMS.openDrawer('cmsDrawer');
    });

    document.getElementById('cmsForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData();
        fd.append('id', document.getElementById('cmsId').value);
        fd.append('page_slug', document.getElementById('cmsSlug').value);
        fd.append('section_key', document.getElementById('cmsKey').value);
        fd.append('title', document.getElementById('cmsTitle').value);
        fd.append('subtitle', document.getElementById('cmsSubtitle').value);
        fd.append('body', document.getElementById('cmsBodyText').value);
        fd.append('media_path', document.getElementById('cmsMedia').value);
        fd.append('sort_order', document.getElementById('cmsOrder').value);
        fd.append('is_published', document.getElementById('cmsPublished').checked ? '1' : '0');
        fd.append('meta_json', document.getElementById('cmsMeta').value);
        const fileEl = document.getElementById('cmsFile');
        if (fileEl.files.length) fd.append('media_file', fileEl.files[0]);

        try {
            await AdminEMS.api(API, { method: 'POST', body: fd });
            AdminEMS.toast('CMS content saved', 'success');
            AdminEMS.closeDrawer('cmsDrawer');
            loadCms();
        } catch (err) {
            AdminEMS.toast(err.message, 'error');
        }
    });

    document.getElementById('btnLoadCms').addEventListener('click', loadCms);
    document.getElementById('cmsFilterSlug').addEventListener('change', loadCms);
    loadCms();
});
</script>

<?php admin_render_footer(); ?>
