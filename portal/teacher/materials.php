<?php
/**
 * Teacher Portal — Learning Materials (PDFs, Links, Videos)
 */

declare(strict_types=1);

require_once __DIR__ . '/_layout.php';

$ctx = teacher_resolve_context();
teacher_render_header('Learning Materials', 'materials', $ctx);
?>

<div class="tr-grid-2">
    <!-- Upload / Add Material -->
    <section class="tr-card">
        <div class="tr-card-head">
            <h2 class="tr-card-title"><i class="fas fa-cloud-arrow-up"></i> Upload Learning Material</h2>
        </div>

        <form id="matForm" enctype="multipart/form-data">
            <div class="tr-form-grid">
                <div class="tr-field">
                    <label for="matBatch">Target Batch</label>
                    <select id="matBatch" name="batch_id" class="tr-select">
                        <option value="">Course-wide (All my batches in course)</option>
                        <?php foreach ($ctx['batches'] as $b): ?>
                            <option value="<?= (int) $b['id'] ?>"><?= Response::e($b['batch_code'] . ' — ' . $b['batch_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="tr-field">
                    <label for="matCourse">Assigned Course</label>
                    <select id="matCourse" name="course_code" class="tr-select">
                        <?php if ($ctx['courses'] === []): ?>
                            <option value="">No assigned courses</option>
                        <?php else: ?>
                            <?php foreach ($ctx['courses'] as $c): ?>
                                <option value="<?= Response::e($c['course_code']) ?>"><?= Response::e($c['title']) ?></option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="tr-field">
                    <label for="matModule">Module / Topic Name</label>
                    <input type="text" id="matModule" name="module_name" class="tr-input" placeholder="e.g. Module 1: Grammar Basics">
                </div>
                <div class="tr-field">
                    <label for="matType">Material Type</label>
                    <select id="matType" name="material_type" class="tr-select">
                        <option value="pdf">PDF Document</option>
                        <option value="video">Video Lesson (Link)</option>
                        <option value="link">External Resource Link</option>
                        <option value="slides">Presentation Slides</option>
                        <option value="document">Word / Text Document</option>
                    </select>
                </div>
            </div>

            <div class="tr-field" style="margin-top:0.75rem;">
                <label for="matTitle">Title *</label>
                <input type="text" id="matTitle" name="title" class="tr-input" required placeholder="e.g. Spoken English Day 1 Notes">
            </div>

            <div class="tr-field" style="margin-top:0.75rem;">
                <label for="matDesc">Description / Instructions</label>
                <textarea id="matDesc" name="description" class="tr-textarea" placeholder="Short summary for students..."></textarea>
            </div>

            <div class="tr-form-grid" style="margin-top:0.75rem;">
                <div class="tr-field">
                    <label for="matFile">Upload File (PDF, DOC, PPT, IMG, ZIP — Max 10MB)</label>
                    <input type="file" id="matFile" name="file" class="tr-input" style="padding:0.45rem;">
                </div>
                <div class="tr-field">
                    <label for="matUrl">Or External / Video URL</label>
                    <input type="url" id="matUrl" name="external_url" class="tr-input" placeholder="https://youtube.com/...">
                </div>
            </div>

            <div style="display:flex;align-items:center;justify-content:space-between;margin-top:1rem;flex-wrap:wrap;gap:0.75rem;">
                <label style="display:flex;align-items:center;gap:0.45rem;font-size:0.88rem;font-weight:600;color:var(--color-deep-wine);">
                    <input type="checkbox" name="is_published" value="1" checked> Publish immediately to students
                </label>
                <button type="submit" id="matSubmitBtn" class="tr-btn tr-btn-primary">
                    <i class="fas fa-plus"></i> Add Material
                </button>
            </div>
        </form>
    </section>

    <!-- Published Materials List -->
    <section class="tr-card">
        <div class="tr-card-head">
            <h2 class="tr-card-title"><i class="fas fa-book-open"></i> My Uploaded Materials</h2>
            <select id="matFilterBatch" class="tr-select" style="width:auto;min-width:160px;">
                <option value="0">All Batches</option>
                <?php foreach ($ctx['batches'] as $b): ?>
                    <option value="<?= (int) $b['id'] ?>"><?= Response::e($b['batch_code']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div id="matListWrap">
            <div class="tr-empty">Loading materials...</div>
        </div>
    </section>
</div>

<script>
(function () {
    const apiUrl = <?= json_encode(BASE_URL . '/api/teacher/materials.php') ?>;
    const form = document.getElementById('matForm');
    const listWrap = document.getElementById('matListWrap');
    const filterSel = document.getElementById('matFilterBatch');

    async function loadMaterials() {
        listWrap.innerHTML = '<div class="tr-empty">Loading...</div>';
        try {
            const res = await trFetch(`${apiUrl}?batch_id=${filterSel.value}`);
            const items = res.data.materials || [];
            if (!items.length) {
                listWrap.innerHTML = '<div class="tr-empty">No learning materials uploaded yet.</div>';
                return;
            }
            listWrap.innerHTML = items.map(m => {
                const scope = m.batch_code ? `Batch: ${trEscape(m.batch_code)}` : `Course: ${trEscape(m.course_title || m.course_code || 'General')}`;
                const mod = m.module_name ? ` · ${trEscape(m.module_name)}` : '';
                const pubBadge = Number(m.is_published) === 1
                    ? '<span class="tr-badge tr-badge-success">Published</span>'
                    : '<span class="tr-badge tr-badge-warn">Draft</span>';
                const linkBtn = m.file_path
                    ? `<a class="tr-btn tr-btn-sm tr-btn-outline" target="_blank" href="${apiUrl}?action=download&id=${m.id}"><i class="fas fa-file-arrow-down"></i> File</a>`
                    : (m.external_url ? `<a class="tr-btn tr-btn-sm tr-btn-outline" target="_blank" rel="noopener" href="${trEscape(m.external_url)}"><i class="fas fa-arrow-up-right-from-square"></i> Open</a>` : '');
                return `
                <div style="padding:0.85rem;border:1px solid var(--color-border);border-radius:var(--radius-lg);margin-bottom:0.65rem;background:var(--color-warm-cream);">
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:0.5rem;flex-wrap:wrap;">
                        <div>
                            <div style="font-weight:700;color:var(--color-deep-wine);">${trEscape(m.title)}</div>
                            <div style="font-size:0.78rem;color:var(--color-text-muted);margin-top:0.2rem;">
                                <span class="tr-badge">${trEscape((m.material_type || '').toUpperCase())}</span>
                                ${scope}${mod} · ${Number(m.completed_count || 0)} student(s) completed
                            </div>
                        </div>
                        ${pubBadge}
                    </div>
                    ${m.description ? `<p style="font-size:0.83rem;margin:0.5rem 0 0;color:var(--color-charcoal);">${trEscape(m.description)}</p>` : ''}
                    <div style="display:flex;gap:0.4rem;flex-wrap:wrap;margin-top:0.65rem;">
                        ${linkBtn}
                        <button type="button" class="tr-btn tr-btn-sm tr-btn-beige" onclick="togglePublish(${m.id})">
                            ${Number(m.is_published) === 1 ? 'Unpublish' : 'Publish'}
                        </button>
                        <button type="button" class="tr-btn tr-btn-sm tr-btn-danger" onclick="deleteMaterial(${m.id})">
                            Delete
                        </button>
                    </div>
                </div>`;
            }).join('');
        } catch (err) {
            listWrap.innerHTML = `<div class="tr-empty">${trEscape(err.message)}</div>`;
        }
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const btn = document.getElementById('matSubmitBtn');
        btn.disabled = true;
        try {
            const fd = new FormData(form);
            const res = await trFetch(apiUrl, { method: 'POST', body: fd });
            trToast(res.message || 'Material added.');
            form.reset();
            loadMaterials();
        } catch (err) {
            trToast(err.message, true);
        } finally {
            btn.disabled = false;
        }
    });

    window.togglePublish = async function (id) {
        try {
            const res = await trFetch(apiUrl, { method: 'POST', body: JSON.stringify({ action: 'toggle_publish', id }) });
            trToast(res.message);
            loadMaterials();
        } catch (err) {
            trToast(err.message, true);
        }
    };

    window.deleteMaterial = async function (id) {
        if (!confirm('Delete this learning material?')) return;
        try {
            const res = await trFetch(apiUrl, { method: 'POST', body: JSON.stringify({ action: 'delete', id }) });
            trToast(res.message);
            loadMaterials();
        } catch (err) {
            trToast(err.message, true);
        }
    };

    filterSel.addEventListener('change', loadMaterials);
    loadMaterials();
})();
</script>

<?php teacher_render_footer('materials', $ctx); ?>
