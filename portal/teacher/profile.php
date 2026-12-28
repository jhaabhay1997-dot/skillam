<?php
/**
 * Teacher Portal — Profile & Password Management
 */

declare(strict_types=1);

require_once __DIR__ . '/_layout.php';

$ctx = teacher_resolve_context();
$f = $ctx['faculty'] ?? [];
teacher_render_header('My Profile', 'profile', $ctx);
?>

<div class="tr-grid-2">
    <!-- Faculty Profile Details -->
    <section class="tr-card">
        <div class="tr-card-head">
            <h2 class="tr-card-title"><i class="fas fa-user-tie"></i> Instructor Profile</h2>
            <span class="tr-badge"><?= Response::e(APP_ROLES[$ctx['role']]['label'] ?? $ctx['role']) ?></span>
        </div>

        <?php if ($ctx['faculty'] === null): ?>
            <div class="tr-empty">No faculty profile linked to this account.</div>
        <?php else: ?>
            <form id="profForm">
                <div class="tr-form-grid">
                    <div class="tr-field">
                        <label for="profName">Full Name *</label>
                        <input type="text" id="profName" class="tr-input" required value="<?= Response::e((string) ($f['full_name'] ?? '')) ?>">
                    </div>
                    <div class="tr-field">
                        <label for="profEmail">Email</label>
                        <input type="email" id="profEmail" class="tr-input" value="<?= Response::e((string) ($f['email'] ?? '')) ?>">
                    </div>
                    <div class="tr-field">
                        <label for="profPhone">Phone</label>
                        <input type="text" id="profPhone" class="tr-input" value="<?= Response::e((string) ($f['phone'] ?? '')) ?>">
                    </div>
                    <div class="tr-field">
                        <label for="profSpec">Specialization</label>
                        <input type="text" id="profSpec" class="tr-input" value="<?= Response::e((string) ($f['specialization'] ?? '')) ?>">
                    </div>
                    <div class="tr-field">
                        <label for="profQual">Qualification</label>
                        <input type="text" id="profQual" class="tr-input" value="<?= Response::e((string) ($f['qualification'] ?? '')) ?>">
                    </div>
                    <div class="tr-field">
                        <label for="profExp">Experience (Years)</label>
                        <input type="number" id="profExp" class="tr-input" min="0" value="<?= (int) ($f['experience_years'] ?? 0) ?>">
                    </div>
                </div>
                <div class="tr-field" style="margin-top:0.75rem;">
                    <label for="profBio">Bio</label>
                    <textarea id="profBio" class="tr-textarea"><?= Response::e((string) ($f['bio'] ?? '')) ?></textarea>
                </div>
                <div style="margin-top:1rem;display:flex;justify-content:flex-end;">
                    <button type="submit" class="tr-btn tr-btn-primary">
                        <i class="fas fa-floppy-disk"></i> Save Profile
                    </button>
                </div>
            </form>
        <?php endif; ?>
    </section>

    <!-- Security & Permissions -->
    <div>
        <section class="tr-card">
            <div class="tr-card-head">
                <h2 class="tr-card-title"><i class="fas fa-key"></i> Change Password</h2>
            </div>
            <form id="pwForm">
                <div class="tr-field" style="margin-bottom:0.65rem;">
                    <label for="curPw">Current Password *</label>
                    <input type="password" id="curPw" class="tr-input" required>
                </div>
                <div class="tr-field" style="margin-bottom:0.65rem;">
                    <label for="newPw">New Password (min 6 chars) *</label>
                    <input type="password" id="newPw" class="tr-input" required minlength="6">
                </div>
                <div class="tr-field" style="margin-bottom:0.85rem;">
                    <label for="confPw">Confirm New Password *</label>
                    <input type="password" id="confPw" class="tr-input" required minlength="6">
                </div>
                <button type="submit" class="tr-btn tr-btn-beige">
                    <i class="fas fa-shield-halved"></i> Update Password
                </button>
            </form>
        </section>

        <section class="tr-card">
            <div class="tr-card-head">
                <h2 class="tr-card-title"><i class="fas fa-id-badge"></i> Assigned Scope & Permissions</h2>
            </div>
            <p style="font-size:0.86rem;margin:0 0 0.5rem;">
                <strong>Username:</strong> <?= Response::e((string) ($ctx['user']['username'] ?? '—')) ?><br>
                <strong>Test Creation Permission:</strong>
                <span class="tr-badge <?= $ctx['can_create_tests'] ? 'tr-badge-success' : '' ?>">
                    <?= $ctx['can_create_tests'] ? 'Enabled' : 'Disabled' ?>
                </span>
            </p>
            <p style="font-size:0.82rem;color:var(--color-text-muted);margin:0;">
                Your portal access is strictly scoped to your <?= count($ctx['batches']) ?> assigned batch(es) and their enrolled students.
            </p>
        </section>
    </div>
</div>

<script>
(function () {
    const apiUrl = <?= json_encode(BASE_URL . '/api/teacher/profile.php') ?>;
    const profForm = document.getElementById('profForm');
    if (profForm) {
        profForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            try {
                const res = await trFetch(apiUrl, {
                    method: 'POST',
                    body: JSON.stringify({
                        action: 'update_profile',
                        full_name: document.getElementById('profName').value,
                        email: document.getElementById('profEmail').value,
                        phone: document.getElementById('profPhone').value,
                        specialization: document.getElementById('profSpec').value,
                        qualification: document.getElementById('profQual').value,
                        experience_years: document.getElementById('profExp').value,
                        bio: document.getElementById('profBio').value
                    })
                });
                trToast(res.message);
            } catch (err) {
                trToast(err.message, true);
            }
        });
    }

    document.getElementById('pwForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            const res = await trFetch(apiUrl, {
                method: 'POST',
                body: JSON.stringify({
                    action: 'change_password',
                    current_password: document.getElementById('curPw').value,
                    new_password: document.getElementById('newPw').value,
                    confirm_password: document.getElementById('confPw').value
                })
            });
            trToast(res.message);
            e.target.reset();
        } catch (err) {
            trToast(err.message, true);
        }
    });
})();
</script>

<?php teacher_render_footer('profile', $ctx); ?>
