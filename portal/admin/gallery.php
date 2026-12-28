<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';
admin_render_header('Gallery Management', 'gallery');
?>

<style>
.gal-fixed-tabs {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
    gap: 0.85rem;
    margin-bottom: 1.25rem;
}
.gal-fixed-tab {
    border: 2px solid #e5dcd3;
    border-radius: 12px;
    background: #fff;
    padding: 0.95rem 1rem;
    text-align: left;
    cursor: pointer;
    transition: all 0.18s ease;
    display: flex;
    flex-direction: column;
    gap: 0.35rem;
}
.gal-fixed-tab:hover {
    border-color: #7c2d3e;
    box-shadow: 0 4px 14px rgba(74, 21, 37, 0.08);
}
.gal-fixed-tab.is-active {
    border-color: #4a1525;
    background: #fdf8f4;
    box-shadow: 0 6px 18px rgba(74, 21, 37, 0.12);
}
.gal-fixed-tab-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
}
.gal-fixed-tab-title {
    font-weight: 700;
    font-size: 0.95rem;
    color: #4a1525;
}
.gal-fixed-tab-meta {
    font-size: 0.78rem;
    color: #6b5e57;
}
.gal-subsection-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.5rem;
    padding: 0.85rem 1rem;
    background: #fcfaf7;
    border: 1px solid #e5dcd3;
    border-radius: 10px;
    margin-bottom: 1rem;
}
.gal-sub-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    padding: 0.38rem 0.75rem;
    border-radius: 999px;
    border: 1px solid #d6c8bc;
    background: #fff;
    font-size: 0.84rem;
    font-weight: 500;
    color: #4a1525;
    cursor: pointer;
}
.gal-sub-pill.is-active {
    background: #4a1525;
    color: #fff;
    border-color: #4a1525;
}
.gal-sub-pill-actions {
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    margin-left: 0.2rem;
}
.gal-sub-pill-actions button {
    border: none;
    background: transparent;
    color: inherit;
    opacity: 0.75;
    cursor: pointer;
    padding: 0 2px;
    font-size: 0.78rem;
}
.gal-sub-pill-actions button:hover {
    opacity: 1;
}
.gal-admin-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap: 1rem;
    margin-top: 1rem;
}
.gal-admin-card {
    border: 1px solid #e5dcd3;
    border-radius: 10px;
    overflow: hidden;
    background: #fff;
    display: flex;
    flex-direction: column;
    transition: box-shadow 0.2s ease;
}
.gal-admin-card:hover {
    box-shadow: 0 6px 18px rgba(74, 21, 37, 0.08);
}
.gal-admin-thumb {
    position: relative;
    aspect-ratio: 4 / 3;
    background: #f5efe8;
    overflow: hidden;
}
.gal-admin-thumb img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.gal-admin-order {
    position: absolute;
    top: 8px;
    left: 8px;
    background: rgba(74, 21, 37, 0.88);
    color: #fff;
    font-size: 0.75rem;
    font-weight: 700;
    padding: 2px 8px;
    border-radius: 999px;
}
.gal-admin-status {
    position: absolute;
    top: 8px;
    right: 8px;
}
.gal-admin-body {
    padding: 0.75rem;
    display: flex;
    flex-direction: column;
    gap: 0.3rem;
    flex: 1;
}
.gal-admin-title {
    font-weight: 600;
    font-size: 0.92rem;
    color: #4a1525;
    word-break: break-word;
}
.gal-admin-meta {
    font-size: 0.78rem;
    color: #6b5e57;
}
.gal-admin-actions {
    display: flex;
    gap: 0.4rem;
    padding: 0.6rem 0.75rem;
    border-top: 1px solid #f0e8df;
    background: #fcfaf7;
}
.gal-admin-actions .btn {
    flex: 1;
}
.gal-section-picker {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0.5rem;
}
.gal-section-opt {
    border: 1.5px solid #d6c8bc;
    border-radius: 8px;
    padding: 0.6rem 0.75rem;
    background: #fff;
    cursor: pointer;
    font-size: 0.84rem;
    font-weight: 600;
    color: #4a1525;
    text-align: left;
    transition: all 0.15s ease;
}
.gal-section-opt.is-selected {
    border-color: #4a1525;
    background: #4a1525;
    color: #fff;
}
.gal-preview-strip {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
    margin-top: 0.5rem;
}
.gal-preview-strip img {
    width: 68px;
    height: 52px;
    object-fit: cover;
    border-radius: 6px;
    border: 1px solid #ddd;
}
</style>

<!-- 4 Fixed Sections -->
<div id="fixedSectionsTabs" class="gal-fixed-tabs"></div>

<!-- Main Management Card -->
<section class="ems-card">
    <div class="ems-card-header">
        <div>
            <h2 id="activeSectionHeading" class="ems-card-title">Gallery</h2>
            <p id="activeSectionDesc" class="form-hint" style="margin: 0;">Upload photos, manage their display names and order numbers.</p>
        </div>
        <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
            <button type="button" id="btnAddSubsection" class="btn btn-secondary btn-sm" style="display: none;">
                <i class="fas fa-folder-plus"></i> Add Subsection
            </button>
            <button type="button" id="btnUploadImages" class="btn btn-primary btn-sm">
                <i class="fas fa-cloud-arrow-up"></i> Add Photo
            </button>
        </div>
    </div>

    <!-- Gallery Subsections Bar (visible only when 'Gallery' is active) -->
    <div id="subsectionBar" class="gal-subsection-bar" style="display: none;"></div>

    <!-- Images Grid -->
    <div id="imagesGrid" class="gal-admin-grid">
        <div style="grid-column: 1 / -1; padding: 2rem; text-align: center; color: #6b5e57;">Loading gallery...</div>
    </div>
</section>

<!-- Gallery Subsection Drawer -->
<div id="subsectionDrawer" class="ems-drawer-overlay" role="dialog" aria-modal="true" aria-labelledby="subsectionDrawerTitle">
    <div class="ems-drawer">
        <div class="ems-drawer-head">
            <h3 id="subsectionDrawerTitle">Add Gallery Subsection</h3>
            <button type="button" class="ems-drawer-close" onclick="AdminEMS.closeDrawer('subsectionDrawer')"><i class="fas fa-times"></i></button>
        </div>
        <div class="ems-drawer-body">
            <form id="subsectionForm">
                <input type="hidden" id="subId" value="0">
                <div class="form-group">
                    <label class="form-label" for="subTitle">Subsection Name *</label>
                    <input type="text" id="subTitle" class="form-control" placeholder="e.g., Campus Events" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="subKey">Key / Slug (Optional)</label>
                    <input type="text" id="subKey" class="form-control" placeholder="Auto-generated from name if blank">
                </div>
                <div class="ems-form-grid cols-2">
                    <div class="form-group">
                        <label class="form-label" for="subOrder">Tab Order</label>
                        <input type="number" id="subOrder" class="form-control" value="0">
                    </div>
                    <div class="form-group" style="justify-content: center;">
                        <label><input type="checkbox" id="subPublished" checked> Published</label>
                    </div>
                </div>
                <div style="display: flex; gap: 0.5rem; justify-content: flex-end; margin-top: 1rem;">
                    <button type="button" class="btn btn-secondary" onclick="AdminEMS.closeDrawer('subsectionDrawer')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Subsection</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Image Upload / Edit Drawer -->
<div id="imageDrawer" class="ems-drawer-overlay" role="dialog" aria-modal="true" aria-labelledby="imageDrawerTitle">
    <div class="ems-drawer">
        <div class="ems-drawer-head">
            <h3 id="imageDrawerTitle">Add Photo</h3>
            <button type="button" class="ems-drawer-close" onclick="AdminEMS.closeDrawer('imageDrawer')"><i class="fas fa-times"></i></button>
        </div>
        <div class="ems-drawer-body">
            <form id="imageForm">
                <input type="hidden" id="imgId" value="0">
                <input type="hidden" id="imgParentSection" value="english-sessions">

                <div class="form-group">
                    <label class="form-label">Select Section *</label>
                    <div id="imgSectionPicker" class="gal-section-picker"></div>
                </div>

                <div id="imgSubsectionGroup" class="form-group" style="display: none;">
                    <label class="form-label" for="imgSubsection">Select Gallery Subsection *</label>
                    <select id="imgSubsection" class="form-select"></select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="imgTitle">Name to be Shown on Image *</label>
                    <input type="text" id="imgTitle" class="form-control" placeholder="e.g., Cabin Crew Grooming Session" required>
                </div>

                <div class="ems-form-grid cols-2">
                    <div class="form-group">
                        <label class="form-label" for="imgOrder">Order Number *</label>
                        <input type="number" id="imgOrder" class="form-control" min="1" value="1" required>
                        <span id="imgOrderHint" class="form-hint">Auto-fetched as count + 1 (editable).</span>
                    </div>
                    <div class="form-group" style="justify-content: center;">
                        <label><input type="checkbox" id="imgPublished" checked> Published</label>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="imgFiles">Upload Image(s) (JPG, PNG, WebP)</label>
                    <input type="file" id="imgFiles" class="form-control" accept="image/jpeg,image/png,image/webp" multiple>
                    <div id="imgPreviewStrip" class="gal-preview-strip"></div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="imgAlt">Alt Text (Optional)</label>
                    <input type="text" id="imgAlt" class="form-control" placeholder="Defaults to image name">
                </div>

                <div style="display: flex; gap: 0.5rem; justify-content: flex-end; margin-top: 1rem;">
                    <button type="button" class="btn btn-secondary" onclick="AdminEMS.closeDrawer('imageDrawer')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Photo</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const API = '<?= Response::e(BASE_URL . '/api/admin/gallery.php') ?>';
    const BASE_URL = '<?= Response::e(rtrim(BASE_URL, '/')) ?>';

    let fixedSections = [];
    let subsections = [];
    let items = [];

    let activeSectionKey = 'english-sessions';
    let activeSubsectionKey = ''; // '' means All subsections when in main-gallery

    function resolveMediaUrl(path) {
        if (!path) return '';
        if (/^https?:\/\//i.test(path)) return path;
        return `${BASE_URL}/${path.replace(/^\/+/, '')}`;
    }

    function renderFixedTabs() {
        const counts = {};
        items.forEach(it => {
            counts[it.parent_section] = (counts[it.parent_section] || 0) + 1;
        });

        const container = document.getElementById('fixedSectionsTabs');
        container.innerHTML = fixedSections.map(sec => {
            const isActive = sec.key === activeSectionKey;
            const count = counts[sec.key] || 0;
            return `
                <button type="button" class="gal-fixed-tab ${isActive ? 'is-active' : ''}" data-fixed-key="${AdminEMS.esc(sec.key)}">
                    <div class="gal-fixed-tab-head">
                        <span class="gal-fixed-tab-title">${AdminEMS.esc(sec.title)}</span>
                        <span class="badge-pill badge-neutral"><i class="fas fa-lock"></i> Fixed</span>
                    </div>
                    <div class="gal-fixed-tab-meta">
                        ${count} photo${count === 1 ? '' : 's'}
                        ${sec.has_subsections ? ` &bull; ${subsections.length} subsection${subsections.length === 1 ? '' : 's'}` : ''}
                    </div>
                </button>
            `;
        }).join('');

        container.querySelectorAll('[data-fixed-key]').forEach(btn => {
            btn.addEventListener('click', () => {
                activeSectionKey = btn.getAttribute('data-fixed-key');
                activeSubsectionKey = '';
                renderAll();
            });
        });
    }

    function renderSubsectionBar() {
        const sec = fixedSections.find(s => s.key === activeSectionKey);
        const isGallery = Boolean(sec && sec.has_subsections);

        document.getElementById('btnAddSubsection').style.display = isGallery ? '' : 'none';
        const bar = document.getElementById('subsectionBar');
        bar.style.display = isGallery ? 'flex' : 'none';

        document.getElementById('activeSectionHeading').textContent = sec ? sec.title : 'Gallery';
        document.getElementById('activeSectionDesc').textContent = isGallery
            ? 'Manage Gallery subsections and upload photos into any subsection.'
            : 'Upload and manage photos for this fixed course section.';

        if (!isGallery) return;

        const subCounts = {};
        items.filter(it => it.parent_section === 'main-gallery').forEach(it => {
            subCounts[it.subsection] = (subCounts[it.subsection] || 0) + 1;
        });

        let html = `<button type="button" class="gal-sub-pill ${activeSubsectionKey === '' ? 'is-active' : ''}" data-sub-key="">All Subsections</button>`;
        html += subsections.map(sub => {
            const isActive = activeSubsectionKey === sub.section_key;
            const cnt = subCounts[sub.section_key] || 0;
            return `
                <div class="gal-sub-pill ${isActive ? 'is-active' : ''}" data-sub-key="${AdminEMS.esc(sub.section_key)}">
                    <span>${AdminEMS.esc(sub.title)} (${cnt})</span>
                    <span class="gal-sub-pill-actions">
                        <button type="button" title="Edit Subsection" onclick="event.stopPropagation(); editSubsection(${sub.id})"><i class="fas fa-pen"></i></button>
                        <button type="button" title="Delete Subsection" onclick="event.stopPropagation(); deleteSubsection(${sub.id})"><i class="fas fa-trash"></i></button>
                    </span>
                </div>
            `;
        }).join('');

        bar.innerHTML = html;
        bar.querySelectorAll('[data-sub-key]').forEach(el => {
            el.addEventListener('click', () => {
                activeSubsectionKey = el.getAttribute('data-sub-key') || '';
                renderSubsectionBar();
                renderImages();
            });
        });
    }

    function renderImages() {
        const subMap = {};
        subsections.forEach(s => { subMap[s.section_key] = s.title; });

        const filtered = items
            .filter(it => {
                if (it.parent_section !== activeSectionKey) return false;
                if (activeSectionKey === 'main-gallery' && activeSubsectionKey && it.subsection !== activeSubsectionKey) {
                    return false;
                }
                return true;
            })
            .sort((a, b) => a.sort_order - b.sort_order || b.id - a.id);

        const grid = document.getElementById('imagesGrid');
        if (!filtered.length) {
            grid.innerHTML = '<div style="grid-column: 1 / -1; padding: 2rem; text-align: center; color: #6b5e57;">No photos here yet. Click <strong>Add Photo</strong> to upload.</div>';
            return;
        }

        grid.innerHTML = filtered.map(it => {
            const subLabel = it.parent_section === 'main-gallery'
                ? (subMap[it.subsection] || it.subsection || 'Unassigned')
                : (fixedSections.find(s => s.key === it.parent_section)?.title || it.parent_section);

            return `
                <article class="gal-admin-card">
                    <div class="gal-admin-thumb">
                        <img src="${AdminEMS.esc(resolveMediaUrl(it.media_path))}" alt="${AdminEMS.esc(it.alt || it.title)}" loading="lazy">
                        <span class="gal-admin-order">#${it.sort_order}</span>
                        <span class="gal-admin-status badge-pill ${it.is_published ? 'badge-success' : 'badge-neutral'}">
                            ${it.is_published ? 'Published' : 'Hidden'}
                        </span>
                    </div>
                    <div class="gal-admin-body">
                        <div class="gal-admin-title">${AdminEMS.esc(it.title || 'Untitled')}</div>
                        <div class="gal-admin-meta"><strong>${it.parent_section === 'main-gallery' ? 'Subsection' : 'Section'}:</strong> ${AdminEMS.esc(subLabel)}</div>
                    </div>
                    <div class="gal-admin-actions">
                        <button type="button" class="btn btn-secondary btn-sm" onclick="editImage(${it.id})">Edit</button>
                        <button type="button" class="btn btn-outline btn-sm" onclick="toggleImage(${it.id}, ${it.is_published ? 0 : 1})">
                            ${it.is_published ? 'Hide' : 'Show'}
                        </button>
                        <button type="button" class="btn btn-danger btn-sm" onclick="deleteImage(${it.id})" title="Delete Photo">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </article>
            `;
        }).join('');
    }

    function renderAll() {
        renderFixedTabs();
        renderSubsectionBar();
        renderImages();
    }

    async function loadGallery() {
        try {
            const res = await AdminEMS.api(API);
            fixedSections = res.data.fixed_sections || [];
            subsections = res.data.subsections || [];
            items = res.data.items || [];
            renderAll();
        } catch (err) {
            AdminEMS.toast(err.message, 'error');
        }
    }

    // --- Subsection CRUD ---
    document.getElementById('btnAddSubsection').addEventListener('click', () => {
        document.getElementById('subsectionForm').reset();
        document.getElementById('subId').value = '0';
        document.getElementById('subOrder').value = subsections.length + 1;
        document.getElementById('subPublished').checked = true;
        document.getElementById('subsectionDrawerTitle').textContent = 'Add Gallery Subsection';
        AdminEMS.openDrawer('subsectionDrawer');
    });

    window.editSubsection = (id) => {
        const sub = subsections.find(s => s.id === id);
        if (!sub) return;
        document.getElementById('subId').value = sub.id;
        document.getElementById('subTitle').value = sub.title;
        document.getElementById('subKey').value = sub.section_key;
        document.getElementById('subOrder').value = sub.sort_order;
        document.getElementById('subPublished').checked = Boolean(sub.is_published);
        document.getElementById('subsectionDrawerTitle').textContent = `Edit Subsection: ${sub.title}`;
        AdminEMS.openDrawer('subsectionDrawer');
    };

    window.deleteSubsection = async (id) => {
        if (!confirm('Delete this Gallery subsection?')) return;
        try {
            await AdminEMS.api(API, { method: 'POST', body: { action: 'delete_subsection', id } });
            AdminEMS.toast('Subsection deleted', 'success');
            if (activeSubsectionKey && !subsections.some(s => s.id !== id && s.section_key === activeSubsectionKey)) {
                activeSubsectionKey = '';
            }
            loadGallery();
        } catch (err) {
            AdminEMS.toast(err.message, 'error');
        }
    };

    document.getElementById('subsectionForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            await AdminEMS.api(API, {
                method: 'POST',
                body: {
                    action: 'save_subsection',
                    id: Number(document.getElementById('subId').value),
                    title: document.getElementById('subTitle').value,
                    section_key: document.getElementById('subKey').value,
                    sort_order: Number(document.getElementById('subOrder').value),
                    is_published: document.getElementById('subPublished').checked ? 1 : 0,
                },
            });
            AdminEMS.toast('Subsection saved', 'success');
            AdminEMS.closeDrawer('subsectionDrawer');
            loadGallery();
        } catch (err) {
            AdminEMS.toast(err.message, 'error');
        }
    });

    // --- Image Upload / Edit & Auto-Order Query ---
    async function fetchNextOrder(parentSec, subSec) {
        const orderInput = document.getElementById('imgOrder');
        const hint = document.getElementById('imgOrderHint');
        try {
            const qs = new URLSearchParams({
                action: 'next_order',
                section: parentSec,
                subsection: subSec || '',
            });
            const res = await AdminEMS.api(`${API}?${qs.toString()}`);
            const nextOrder = Number(res.data.next_order || 1);
            const cnt = Number(res.data.count || 0);
            orderInput.value = nextOrder;
            hint.textContent = `${cnt} photo(s) already in this section -> next order is ${nextOrder} (editable).`;
        } catch (err) {
            orderInput.value = 1;
            hint.textContent = 'Editable order number.';
        }
    }

    function renderSectionPicker(selectedParent, shouldFetchOrder) {
        document.getElementById('imgParentSection').value = selectedParent;
        const picker = document.getElementById('imgSectionPicker');
        picker.innerHTML = fixedSections.map(sec => `
            <button type="button" class="gal-section-opt ${sec.key === selectedParent ? 'is-selected' : ''}" data-pick-sec="${AdminEMS.esc(sec.key)}">
                ${AdminEMS.esc(sec.title)}
            </button>
        `).join('');

        const subGroup = document.getElementById('imgSubsectionGroup');
        const subSelect = document.getElementById('imgSubsection');
        const isGallery = selectedParent === 'main-gallery';
        subGroup.style.display = isGallery ? '' : 'none';
        subSelect.required = isGallery;

        if (isGallery) {
            subSelect.innerHTML = subsections.length
                ? subsections.map(s => `<option value="${AdminEMS.esc(s.section_key)}">${AdminEMS.esc(s.title)}</option>`).join('')
                : '<option value="">Create a Gallery subsection first</option>';
            if (activeSubsectionKey && subsections.some(s => s.section_key === activeSubsectionKey)) {
                subSelect.value = activeSubsectionKey;
            }
        }

        picker.querySelectorAll('[data-pick-sec]').forEach(btn => {
            btn.addEventListener('click', () => {
                const picked = btn.getAttribute('data-pick-sec');
                renderSectionPicker(picked, true);
            });
        });

        if (shouldFetchOrder) {
            fetchNextOrder(selectedParent, isGallery ? subSelect.value : '');
        }
    }

    document.getElementById('imgSubsection').addEventListener('change', () => {
        const isNew = Number(document.getElementById('imgId').value) === 0;
        if (isNew) {
            fetchNextOrder(
                document.getElementById('imgParentSection').value,
                document.getElementById('imgSubsection').value
            );
        }
    });

    document.getElementById('btnUploadImages').addEventListener('click', () => {
        document.getElementById('imageForm').reset();
        document.getElementById('imgId').value = '0';
        document.getElementById('imgPublished').checked = true;
        document.getElementById('imgFiles').multiple = true;
        document.getElementById('imgPreviewStrip').innerHTML = '';
        document.getElementById('imageDrawerTitle').textContent = 'Add Photo';
        renderSectionPicker(activeSectionKey, true);
        AdminEMS.openDrawer('imageDrawer');
    });

    document.getElementById('imgFiles').addEventListener('change', (e) => {
        const strip = document.getElementById('imgPreviewStrip');
        strip.innerHTML = '';
        Array.from(e.target.files || []).forEach(file => {
            const reader = new FileReader();
            reader.onload = (ev) => {
                const img = document.createElement('img');
                img.src = ev.target.result;
                img.alt = file.name;
                strip.appendChild(img);
            };
            reader.readAsDataURL(file);
        });
    });

    window.editImage = (id) => {
        const it = items.find(x => x.id === id);
        if (!it) return;
        document.getElementById('imageForm').reset();
        document.getElementById('imgId').value = it.id;
        renderSectionPicker(it.parent_section, false);
        if (it.parent_section === 'main-gallery' && it.subsection) {
            document.getElementById('imgSubsection').value = it.subsection;
        }
        document.getElementById('imgTitle').value = it.title;
        document.getElementById('imgAlt').value = it.alt;
        document.getElementById('imgOrder').value = it.sort_order;
        document.getElementById('imgOrderHint').textContent = 'Edit order number for this photo.';
        document.getElementById('imgPublished').checked = Boolean(it.is_published);
        document.getElementById('imgFiles').multiple = false;
        document.getElementById('imgPreviewStrip').innerHTML = it.media_path
            ? `<img src="${AdminEMS.esc(resolveMediaUrl(it.media_path))}" alt="">`
            : '';
        document.getElementById('imageDrawerTitle').textContent = 'Edit Photo';
        AdminEMS.openDrawer('imageDrawer');
    };

    window.toggleImage = async (id, isPublished) => {
        try {
            await AdminEMS.api(API, {
                method: 'POST',
                body: { action: 'toggle_image', id, is_published: isPublished },
            });
            AdminEMS.toast(isPublished ? 'Photo published' : 'Photo hidden', 'success');
            loadGallery();
        } catch (err) {
            AdminEMS.toast(err.message, 'error');
        }
    };

    window.deleteImage = async (id) => {
        if (!confirm('Delete this photo?')) return;
        try {
            await AdminEMS.api(API, { method: 'POST', body: { action: 'delete_image', id } });
            AdminEMS.toast('Photo deleted', 'success');
            loadGallery();
        } catch (err) {
            AdminEMS.toast(err.message, 'error');
        }
    };

    document.getElementById('imageForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData();
        fd.append('action', 'save_image');
        fd.append('id', document.getElementById('imgId').value);
        fd.append('parent_section', document.getElementById('imgParentSection').value);
        fd.append('subsection', document.getElementById('imgSubsection').value);
        fd.append('title', document.getElementById('imgTitle').value);
        fd.append('alt', document.getElementById('imgAlt').value);
        fd.append('sort_order', document.getElementById('imgOrder').value);
        fd.append('is_published', document.getElementById('imgPublished').checked ? '1' : '0');

        const files = document.getElementById('imgFiles').files;
        for (let i = 0; i < files.length; i++) {
            fd.append('images[]', files[i]);
        }

        try {
            const res = await AdminEMS.api(API, { method: 'POST', body: fd });
            AdminEMS.toast(res.message || 'Saved', 'success');
            AdminEMS.closeDrawer('imageDrawer');
            loadGallery();
        } catch (err) {
            AdminEMS.toast(err.message, 'error');
        }
    });

    loadGallery();
});
</script>

<?php admin_render_footer(); ?>
