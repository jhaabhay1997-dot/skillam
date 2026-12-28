<?php
/**
 * Teacher Portal — Batch Announcements
 */

declare(strict_types=1);

require_once __DIR__ . '/_layout.php';

$ctx = teacher_resolve_context();
teacher_render_header('Batch Announcements', 'announcements', $ctx);
?>

<div class="tr-grid-2">
    <!-- Post Announcement -->
    <section class="tr-card">
        <div class="tr-card-head">
            <h2 class="tr-card-title" id="annFormTitle"><i class="fas fa-bullhorn"></i> Post Batch Announcement</h2>
            <button type="button" id="annResetBtn" class="tr-btn tr-btn-sm tr-btn-outline" style="display:none;" onclick="resetAnnForm()">New</button>
        </div>

        <form id="annForm">
            <input type="hidden" id="annId" value="0">
            <div class="tr-form-grid">
                <div class="tr-field">
                    <label for="annBatch">Assigned Batch *</label>
                    <select id="annBatch" class="tr-select" required>
                        <?php if ($ctx['batches'] === []): ?>
                            <option value="">No assigned batches</option>
                        <?php else: ?>
                            <?php foreach ($ctx['batches'] as $b): ?>
                                <option value="<?= (int) $b['id'] ?>"><?= Response::e($b['batch_code'] . ' — ' . $b['batch_name']) ?></option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="tr-field">
                    <label for="annPriority">Priority</label>
                    <select id="annPriority" class="tr-select">
                        <option value="normal">Normal</option>
                        <option value="important">Important</option>
                        <option value="urgent">Urgent</option>
                    </select>
                </div>
            </div>

            <div class="tr-field" style="margin-top:0.75rem;">
                <label for="annTitle">Title *</label>
                <input type="text" id="annTitle" class="tr-input" required placeholder="e.g. Tomorrow's Lab Session Timing">
            </div>

            <div class="tr-field" style="margin-top:0.75rem;">
                <label for="annMessage">Message *</label>
                <textarea id="annMessage" class="tr-textarea" required placeholder="Write announcement details for students..."></textarea>
            </div>

            <div style="display:flex;justify-content:space-between;align-items:center;margin-top:1rem;flex-wrap:wrap;gap:0.75rem;">
                <label style="display:flex;align-items:center;gap:0.45rem;font-size:0.88rem;font-weight:600;color:var(--color-deep-wine);">
                    <input type="checkbox" id="annPinned"> Pin announcement to top
                </label>
                <button type="submit" class="tr-btn tr-btn-primary">
                    <i class="fas fa-paper-plane"></i> Post Announcement
                </button>
            </div>
        </form>
    </section>

    <!-- Announcements Feed -->
    <section class="tr-card">
        <div class="tr-card-head">
            <h2 class="tr-card-title"><i class="fas fa-bell"></i> Posted Announcements</h2>
            <select id="annFilterBatch" class="tr-select" style="width:auto;min-width:150px;">
                <option value="0">All Batches</option>
                <?php foreach ($ctx['batches'] as $b): ?>
                    <option value="<?= (int) $b['id'] ?>"><?= Response::e($b['batch_code']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div id="annListWrap">
            <div class="tr-empty">Loading announcements...</div>
        </div>
    </section>
</div>

<script>
(function () {
    const apiUrl = <?= json_encode(BASE_URL . '/api/teacher/announcements.php') ?>;
    const form = document.getElementById('annForm');
    const listWrap = document.getElementById('annListWrap');
    const filterSel = document.getElementById('annFilterBatch');
    let cached = [];

    async function loadAnnouncements() {
        listWrap.innerHTML = '<div class="tr-empty">Loading...</div>';
        try {
            const res = await trFetch(`${apiUrl}?batch_id=${filterSel.value}`);
            cached = res.data.announcements || [];
            if (!cached.length) {
                listWrap.innerHTML = '<div class="tr-empty">No announcements posted yet.</div>';
                return;
            }
            listWrap.innerHTML = cached.map(a => {
                const pCls = a.priority === 'urgent' ? 'tr-badge-danger' : (a.priority === 'important' ? 'tr-badge-warn' : '');
                return `
                <div style="padding:0.85rem;border:1px solid var(--color-border);border-radius:var(--radius-lg);margin-bottom:0.65rem;background:var(--color-warm-cream);">
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:0.5rem;flex-wrap:wrap;">
                        <div>
                            <div style="font-weight:700;color:var(--color-deep-wine);">
                                ${Number(a.is_pinned) ? '<i class="fas fa-thumbtack" style="color:var(--color-wine);"></i> ' : ''}
                                ${trEscape(a.title)}
                            </div>
                            <div style="font-size:0.76rem;color:var(--color-text-muted);margin-top:0.2rem;">
                                <span class="tr-badge">${trEscape(a.batch_code)}</span>
                                · ${trEscape(a.created_at)}
                            </div>
                        </div>
                        <span class="tr-badge ${pCls}">${trEscape(a.priority)}</span>
                    </div>
                    <p style="font-size:0.86rem;margin:0.55rem 0 0;white-space:pre-line;">${trEscape(a.message)}</p>
                    <div style="display:flex;gap:0.4rem;margin-top:0.65rem;">
                        <button type="button" class="tr-btn tr-btn-sm tr-btn-beige" onclick="togglePin(${a.id})">${Number(a.is_pinned) ? 'Unpin' : 'Pin'}</button>
                        <button type="button" class="tr-btn tr-btn-sm tr-btn-outline" onclick="editAnn(${a.id})">Edit</button>
                        <button type="button" class="tr-btn tr-btn-sm tr-btn-danger" onclick="deleteAnn(${a.id})">Delete</button>
                    </div>
                </div>`;
            }).join('');
        } catch (err) {
            listWrap.innerHTML = `<div class="tr-empty">${trEscape(err.message)}</div>`;
        }
    }

    window.editAnn = function (id) {
        const a = cached.find(x => Number(x.id) === Number(id));
        if (!a) return;
        document.getElementById('annId').value = a.id;
        document.getElementById('annBatch').value = a.batch_id;
        document.getElementById('annPriority').value = a.priority || 'normal';
        document.getElementById('annTitle').value = a.title || '';
        document.getElementById('annMessage').value = a.message || '';
        document.getElementById('annPinned').checked = Number(a.is_pinned) === 1;
        document.getElementById('annFormTitle').innerHTML = '<i class="fas fa-pen"></i> Edit Announcement';
        document.getElementById('annResetBtn').style.display = '';
    };

    window.resetAnnForm = function () {
        form.reset();
        document.getElementById('annId').value = '0';
        document.getElementById('annFormTitle').innerHTML = '<i class="fas fa-bullhorn"></i> Post Batch Announcement';
        document.getElementById('annResetBtn').style.display = 'none';
    };

    window.togglePin = async function (id) {
        try {
            const res = await trFetch(apiUrl, { method: 'POST', body: JSON.stringify({ action: 'toggle_pin', id }) });
            trToast(res.message);
            loadAnnouncements();
        } catch (err) {
            trToast(err.message, true);
        }
    };

    window.deleteAnn = async function (id) {
        if (!confirm('Delete this announcement?')) return;
        try {
            const res = await trFetch(apiUrl, { method: 'POST', body: JSON.stringify({ action: 'delete', id }) });
            trToast(res.message);
            loadAnnouncements();
        } catch (err) {
            trToast(err.message, true);
        }
    };

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            const res = await trFetch(apiUrl, {
                method: 'POST',
                body: JSON.stringify({
                    action: 'save',
                    id: Number(document.getElementById('annId').value || 0),
                    batch_id: Number(document.getElementById('annBatch').value || 0),
                    priority: document.getElementById('annPriority').value,
                    title: document.getElementById('annTitle').value,
                    message: document.getElementById('annMessage').value,
                    is_pinned: document.getElementById('annPinned').checked ? 1 : 0
                })
            });
            trToast(res.message);
            resetAnnForm();
            loadAnnouncements();
        } catch (err) {
            trToast(err.message, true);
        }
    });

    filterSel.addEventListener('change', loadAnnouncements);
    loadAnnouncements();
})();
</script>

<?php teacher_render_footer('announcements', $ctx); ?>
