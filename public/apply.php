<?php
/**
 * Skillam — Online Admission Application & Document Upload
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$courses = skillam_courses();
$selectedSlug = trim((string) ($_GET['course'] ?? ''));
if ($selectedSlug !== '' && !isset($courses[$selectedSlug])) {
    // Allow matching by title as well
    foreach ($courses as $slug => $c) {
        if (strcasecmp($c['title'], $selectedSlug) === 0) {
            $selectedSlug = $slug;
            break;
        }
    }
    if (!isset($courses[$selectedSlug])) {
        $selectedSlug = '';
    }
}

$pageTitle       = 'Online Admission Application | Skillam';
$pageDescription = 'Submit your Skillam admission application online with required documents and receive an instant tracking ID.';
$activeNav       = 'courses';

require __DIR__ . '/includes/header.php';
?>
<main>
    <section class="pub-page-hero">
        <div class="container">
            <span class="pub-eyebrow"><i class="fas fa-file-signature"></i> Online Admission</span>
            <h1>Admission Application Form</h1>
            <p>Complete your application and upload your documents. You will receive an Application Number &amp; Tracking PIN immediately.</p>
            <div style="margin-top: var(--space-4);">
                <a href="<?= Response::e(public_url('track-application.php')) ?>" class="btn btn-outline-light btn-sm">
                    <i class="fas fa-magnifying-glass"></i> Already Applied? Track Status
                </a>
            </div>
        </div>
    </section>

    <section class="pub-section">
        <div class="container" style="max-width: 920px;">
            <div id="appSuccessBox" class="card card-cream card-body" style="display:none; margin-bottom: var(--space-6); border: 2px solid var(--color-success);">
                <h2 style="margin-top:0; color: var(--color-success);"><i class="fas fa-circle-check"></i> Application Submitted!</h2>
                <p>Please save your credentials below to track counselling schedule, document verification, and admission status:</p>
                <div class="pub-grid-2" style="gap: var(--space-3); margin: var(--space-4) 0;">
                    <div style="background:#fff; padding: 1rem; border-radius: var(--radius-md); border:1px solid var(--color-border);">
                        <div class="form-hint" style="margin:0;">Application Number</div>
                        <strong id="resAppNo" style="font-size: 1.35rem; color: var(--color-deep-wine);"></strong>
                    </div>
                    <div style="background:#fff; padding: 1rem; border-radius: var(--radius-md); border:1px solid var(--color-border);">
                        <div class="form-hint" style="margin:0;">Secure Tracking PIN</div>
                        <strong id="resPin" style="font-size: 1.35rem; color: var(--color-deep-wine);"></strong>
                    </div>
                </div>
                <div style="display:flex; gap: 0.75rem; flex-wrap:wrap;">
                    <a id="resTrackLink" href="<?= Response::e(public_url('track-application.php')) ?>" class="btn btn-primary">
                        <i class="fas fa-location-arrow"></i> Track Application Now
                    </a>
                    <button type="button" class="btn btn-secondary" onclick="window.print()">
                        <i class="fas fa-print"></i> Print Receipt
                    </button>
                </div>
            </div>

            <div class="card" id="appFormCard">
                <div class="card-header">
                    <h2 style="margin:0; font-size: var(--text-xl);">Applicant Details &amp; Documents</h2>
                    <span class="badge badge-wine">Step 1 of 1</span>
                </div>
                <div class="card-body">
                    <form id="admissionApplicationForm" enctype="multipart/form-data" class="stack-md" novalidate>
                        <?= Csrf::field() ?>

                        <h3 style="margin:0; font-size: var(--text-lg); color: var(--color-deep-wine);">1. Personal Information</h3>
                        <div class="pub-grid-2" style="gap: var(--space-3);">
                            <div class="form-group">
                                <label class="form-label" for="appFullName">Full Name *</label>
                                <input class="form-control" type="text" id="appFullName" name="full_name" required placeholder="As per academic records">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="appGuardian">Father / Guardian Name</label>
                                <input class="form-control" type="text" id="appGuardian" name="guardian_name" placeholder="Father or Guardian full name">
                            </div>
                        </div>

                        <div class="pub-grid-3" style="gap: var(--space-3);">
                            <div class="form-group">
                                <label class="form-label" for="appPhone">Mobile Number *</label>
                                <input class="form-control" type="tel" id="appPhone" name="phone" required placeholder="10-digit mobile number">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="appEmail">Email Address</label>
                                <input class="form-control" type="email" id="appEmail" name="email" placeholder="you@example.com">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="appDob">Date of Birth</label>
                                <input class="form-control" type="date" id="appDob" name="date_of_birth">
                            </div>
                        </div>

                        <div class="pub-grid-2" style="gap: var(--space-3);">
                            <div class="form-group">
                                <label class="form-label" for="appGender">Gender</label>
                                <select class="form-select" id="appGender" name="gender">
                                    <option value="">Select Gender</option>
                                    <option value="Female">Female</option>
                                    <option value="Male">Male</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="appEducation">Highest Qualification *</label>
                                <select class="form-select" id="appEducation" name="education_level" required>
                                    <option value="10th Pass">10th Pass</option>
                                    <option value="12th Pass" selected>12th Pass</option>
                                    <option value="Graduate">Graduate</option>
                                    <option value="Post-Graduate">Post-Graduate</option>
                                </select>
                            </div>
                        </div>

                        <h3 style="margin: var(--space-2) 0 0; font-size: var(--text-lg); color: var(--color-deep-wine);">2. Address Details</h3>
                        <div class="form-group">
                            <label class="form-label" for="appAddress">Street / House Address</label>
                            <input class="form-control" type="text" id="appAddress" name="address" placeholder="House no, street, locality">
                        </div>
                        <div class="pub-grid-3" style="gap: var(--space-3);">
                            <div class="form-group">
                                <label class="form-label" for="appCity">City</label>
                                <input class="form-control" type="text" id="appCity" name="city" placeholder="New Delhi / Kanpur">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="appState">State</label>
                                <input class="form-control" type="text" id="appState" name="state" placeholder="Delhi / Uttar Pradesh">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="appPincode">Pincode</label>
                                <input class="form-control" type="text" id="appPincode" name="pincode" maxlength="10" placeholder="110059">
                            </div>
                        </div>

                        <h3 style="margin: var(--space-2) 0 0; font-size: var(--text-lg); color: var(--color-deep-wine);">3. Course &amp; Campus Preference</h3>
                        <div class="pub-grid-3" style="gap: var(--space-3);">
                            <div class="form-group">
                                <label class="form-label" for="appCourse">Select Course *</label>
                                <select class="form-select" id="appCourse" name="course_slug" required>
                                    <option value="">-- Choose Program --</option>
                                    <?php foreach ($courses as $c): ?>
                                        <option value="<?= Response::e($c['slug']) ?>" <?= $selectedSlug === $c['slug'] ? 'selected' : '' ?>>
                                            <?= Response::e($c['title']) ?> (<?= Response::e($c['duration']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="appBranch">Preferred Branch</label>
                                <select class="form-select" id="appBranch" name="preferred_branch">
                                    <option value="Delhi (Dwarka Mor)">Delhi (Dwarka Mor)</option>
                                    <option value="Kanpur (Barra)">Kanpur (Barra)</option>
                                    <option value="Online / Flexible">Online / Flexible</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="appTiming">Preferred Batch Timing</label>
                                <select class="form-select" id="appTiming" name="preferred_batch_timing">
                                    <option value="Morning (9 AM - 12 PM)">Morning (9 AM - 12 PM)</option>
                                    <option value="Afternoon (12 PM - 3 PM)">Afternoon (12 PM - 3 PM)</option>
                                    <option value="Evening (4 PM - 7 PM)">Evening (4 PM - 7 PM)</option>
                                    <option value="Weekend Batch">Weekend Batch</option>
                                </select>
                            </div>
                        </div>

                        <h3 style="margin: var(--space-2) 0 0; font-size: var(--text-lg); color: var(--color-deep-wine);">4. Document Uploads (PDF / JPG / PNG, max 10 MB each)</h3>
                        <div class="pub-grid-2" style="gap: var(--space-3);">
                            <div class="form-group">
                                <label class="form-label" for="docPhoto">Passport Size Photo (JPG/PNG)</label>
                                <input class="form-control" type="file" id="docPhoto" name="doc_photo" accept=".jpg,.jpeg,.png,.webp">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="docIdProof">Government ID Proof (Aadhaar / PAN / Passport)</label>
                                <input class="form-control" type="file" id="docIdProof" name="doc_id_proof" accept=".pdf,.jpg,.jpeg,.png,.webp">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="docMarksheet">Latest Marksheet / Certificate</label>
                                <input class="form-control" type="file" id="docMarksheet" name="doc_marksheet" accept=".pdf,.jpg,.jpeg,.png,.webp">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="docOther">Resume / Other Supporting Document (Optional)</label>
                                <input class="form-control" type="file" id="docOther" name="doc_other" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                            </div>
                        </div>

                        <div id="appStatusMsg" class="form-hint" role="status" aria-live="polite"></div>

                        <button type="submit" id="appSubmitBtn" class="btn btn-primary btn-lg btn-block">
                            <i class="fas fa-paper-plane"></i> Submit Admission Application
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>
</main>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('admissionApplicationForm');
    const statusMsg = document.getElementById('appStatusMsg');
    const submitBtn = document.getElementById('appSubmitBtn');

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        statusMsg.className = 'form-hint';
        statusMsg.textContent = 'Submitting application and uploading documents...';
        submitBtn.disabled = true;

        try {
            const fd = new FormData(form);
            const resp = await fetch('<?= Response::e(BASE_URL . '/api/applications.php') ?>', {
                method: 'POST',
                body: fd
            });
            const json = await resp.json();
            if (!resp.ok || !json.ok) {
                throw new Error(json.message || 'Submission failed.');
            }

            const d = json.data;
            document.getElementById('resAppNo').textContent = d.application_no;
            document.getElementById('resPin').textContent = d.tracking_pin;
            document.getElementById('resTrackLink').href = d.track_url;
            document.getElementById('appFormCard').style.display = 'none';
            document.getElementById('appSuccessBox').style.display = 'block';
            window.scrollTo({ top: 0, behavior: 'smooth' });
        } catch (err) {
            statusMsg.className = 'form-error';
            statusMsg.textContent = err.message || 'Unable to submit application.';
        } finally {
            submitBtn.disabled = false;
        }
    });
});
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
