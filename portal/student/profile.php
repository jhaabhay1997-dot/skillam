<?php
/**
 * Student Profile, Contact Update, Password Change & Documents View
 */

declare(strict_types=1);

require_once __DIR__ . '/_layout.php';

$ctx = student_resolve_context();
$s = $ctx['student'];
$exm = $ctx['examinee'];
$studentId = $ctx['student_data_id'];
$avatarUrl = BASE_URL . '/api/student/avatar.php';

$documents = [];
if ($studentId !== null) {
    $documents = Database::fetchAll(
        'SELECT id, doc_title, doc_type, file_path, mime_type, file_size, created_at
         FROM student_documents
         WHERE student_id = ?
         ORDER BY id DESC',
        [$studentId],
        'admission'
    );
}

student_render_header('My Profile', 'profile', $ctx);
?>

<section class="st-card">
    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:1rem;">
        <img src="<?= Response::e($avatarUrl) ?>" alt="<?= Response::e($ctx['display_name']) ?>" style="width:72px;height:72px;border-radius:16px;object-fit:cover;border:2px solid var(--color-wine);">
        <div style="flex:1;min-width:200px;">
            <h2 style="margin:0;font-family:var(--font-serif);color:var(--color-deep-wine);"><?= Response::e($ctx['display_name']) ?></h2>
            <div style="font-size:var(--text-sm);color:var(--color-text-muted);margin-top:0.2rem;">
                U-Card / ID: <strong style="font-family:var(--font-mono);"><?= Response::e($ctx['user_id']) ?></strong>
                &bull; Account Type: <strong><?= Response::e(ucfirst((string) ($ctx['user']['account_type'] ?? 'student'))) ?></strong>
            </div>
        </div>
        <a href="<?= Response::e(portal_url('student/id-card.php')) ?>" class="btn btn-primary btn-sm">
            <i class="fas fa-id-card"></i> View Digital ID Card
        </a>
    </div>
</section>

<div class="st-grid-2">
    <!-- Personal & Educational Info -->
    <section class="st-card">
        <div class="st-card-head">
            <h3 class="st-card-title"><i class="fas fa-user-graduate"></i> Personal &amp; Academic Info</h3>
        </div>
        <?php if ($s || $exm): ?>
            <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:0.75rem;font-size:var(--text-sm);">
                <div>
                    <div class="st-idfield-label">Full Name</div>
                    <div class="st-idfield-val"><?= Response::e($ctx['display_name']) ?></div>
                </div>
                <div>
                    <div class="st-idfield-label">Course</div>
                    <div class="st-idfield-val"><?= Response::e($s ? (string) ($s['u_course'] ?: '—') : (string) ($exm['cou_name'] ?? '—')) ?></div>
                </div>
                <div>
                    <div class="st-idfield-label">Father's Name</div>
                    <div class="st-idfield-val"><?= Response::e($s ? (string) ($s['u_father'] ?: '—') : '—') ?></div>
                </div>
                <div>
                    <div class="st-idfield-label">Date of Birth</div>
                    <div class="st-idfield-val"><?= Response::e($s ? (string) ($s['u_birthday'] ?: '—') : (string) ($exm['exmne_birthdate'] ?? '—')) ?></div>
                </div>
                <div>
                    <div class="st-idfield-label">Joining Date</div>
                    <div class="st-idfield-val"><?= Response::e($s ? (string) ($s['u_aadhar'] ?: '—') : '—') ?></div>
                </div>
                <div>
                    <div class="st-idfield-label">Batch Timing</div>
                    <div class="st-idfield-val"><?= Response::e($s ? (string) ($s['u_mother'] ?: '—') : '—') ?></div>
                </div>
                <div>
                    <div class="st-idfield-label">LMC Validation</div>
                    <div class="st-idfield-val"><?= Response::e($s ? (string) ($s['u_family'] ?: '—') : '—') ?></div>
                </div>
                <div>
                    <div class="st-idfield-label">Gender</div>
                    <div class="st-idfield-val"><?= Response::e($s ? (string) ($s['u_gender'] ?: '—') : (string) ($exm['exmne_gender'] ?? '—')) ?></div>
                </div>
            </div>
        <?php else: ?>
            <div class="st-empty">
                <i class="fas fa-user-slash"></i>
                No student academic record linked.
            </div>
        <?php endif; ?>
    </section>

    <!-- Contact Details Form -->
    <section class="st-card">
        <div class="st-card-head">
            <h3 class="st-card-title"><i class="fas fa-address-book"></i> Contact Details</h3>
        </div>
        <?php if ($s): ?>
            <form id="stContactForm" style="display:grid;gap:0.75rem;">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.75rem;">
                    <div>
                        <label class="form-label" for="u_phone">Phone (10 digits)</label>
                        <input id="u_phone" name="u_phone" class="form-control" maxlength="10" value="<?= Response::e((string) ($s['u_phone'] ?? '')) ?>">
                    </div>
                    <div>
                        <label class="form-label" for="u_email">Email</label>
                        <input id="u_email" name="u_email" type="email" class="form-control" value="<?= Response::e((string) ($s['u_email'] ?? '')) ?>">
                    </div>
                </div>
                <div>
                    <label class="form-label" for="u_village">Address / Locality</label>
                    <input id="u_village" name="u_village" class="form-control" value="<?= Response::e((string) ($s['u_village'] ?? '')) ?>">
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.5rem;">
                    <div>
                        <label class="form-label" for="u_state">State</label>
                        <input id="u_state" name="u_state" class="form-control" value="<?= Response::e((string) ($s['u_state'] ?? '')) ?>">
                    </div>
                    <div>
                        <label class="form-label" for="u_pincode">Pincode</label>
                        <input id="u_pincode" name="u_pincode" class="form-control" value="<?= Response::e((string) ($s['u_pincode'] ?? '')) ?>">
                    </div>
                </div>
                <div>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="fas fa-floppy-disk"></i> Save Contact Details
                    </button>
                </div>
            </form>
        <?php else: ?>
            <div class="st-empty">
                <i class="fas fa-address-card"></i>
                Contact editing is available for U-Card student records.
            </div>
        <?php endif; ?>
    </section>

    <!-- Password Change -->
    <section class="st-card">
        <div class="st-card-head">
            <h3 class="st-card-title"><i class="fas fa-key"></i> Change Password</h3>
        </div>
        <form id="stPasswordForm" style="display:grid;gap:0.75rem;">
            <div>
                <label class="form-label" for="current_password">Current Password (or DOB if not set)</label>
                <input id="current_password" name="current_password" type="password" class="form-control" required autocomplete="current-password">
            </div>
            <div>
                <label class="form-label" for="new_password">New Password (min 6 chars)</label>
                <input id="new_password" name="new_password" type="password" class="form-control" required minlength="6" autocomplete="new-password">
            </div>
            <div>
                <label class="form-label" for="confirm_password">Confirm New Password</label>
                <input id="confirm_password" name="confirm_password" type="password" class="form-control" required minlength="6" autocomplete="new-password">
            </div>
            <div>
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="fas fa-lock"></i> Update Password
                </button>
            </div>
        </form>
    </section>

    <!-- Documents View -->
    <section class="st-card">
        <div class="st-card-head">
            <h3 class="st-card-title"><i class="fas fa-folder-open"></i> My Documents</h3>
            <span class="st-badge st-badge-beige"><?= count($documents) ?></span>
        </div>
        <?php if ($documents !== []): ?>
            <div class="st-list">
                <?php foreach ($documents as $doc): ?>
                    <div class="st-item">
                        <div>
                            <div class="st-item-title"><?= Response::e((string) $doc['doc_title']) ?></div>
                            <div class="st-item-meta">
                                <?= Response::e(strtoupper((string) $doc['doc_type'])) ?>
                                &bull; <?= round(((int) $doc['file_size']) / 1024, 1) ?> KB
                                &bull; <?= Response::e(student_format_date((string) $doc['created_at'])) ?>
                            </div>
                        </div>
                        <a href="<?= Response::e(BASE_URL . '/api/student/download.php?type=document&id=' . (int) $doc['id']) ?>" target="_blank" rel="noopener" class="btn btn-secondary btn-sm">
                            <i class="fas fa-download"></i> View
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="st-empty">
                <i class="fas fa-file-circle-xmark"></i>
                No documents uploaded to your profile yet.
            </div>
        <?php endif; ?>
    </section>
</div>

<script>
(function () {
  const contactForm = document.getElementById('stContactForm');
  if (contactForm) {
    contactForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const payload = Object.fromEntries(new FormData(contactForm).entries());
      payload.action = 'update_contact';
      try {
        const res = await window.stPostJson(window.SKILLAM_BASE + '/api/student/profile.php', payload);
        window.stToast(res.message);
      } catch (err) {
        window.stToast(err.message, true);
      }
    });
  }

  const passForm = document.getElementById('stPasswordForm');
  if (passForm) {
    passForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const payload = Object.fromEntries(new FormData(passForm).entries());
      payload.action = 'change_password';
      try {
        const res = await window.stPostJson(window.SKILLAM_BASE + '/api/student/profile.php', payload);
        window.stToast(res.message);
        passForm.reset();
      } catch (err) {
        window.stToast(err.message, true);
      }
    });
  }
})();
</script>

<?php student_render_footer('profile', $ctx); ?>
