<?php
/**
 * Reusable Quick Enquiry Form Partial
 * Optional: $preselectedCourse (string), $preselectedCategory (string), $enquirySource (string)
 */

declare(strict_types=1);

$preselectedCourse   = $preselectedCourse ?? '';
$preselectedCategory = $preselectedCategory ?? '';
$enquirySource       = $enquirySource ?? 'website';
$coursesList         = skillam_courses();

if ($preselectedCourse !== '') {
    foreach ($coursesList as $c) {
        if (strcasecmp($c['title'], $preselectedCourse) === 0 || strcasecmp($c['slug'], $preselectedCourse) === 0) {
            $preselectedCourse = $c['title'];
            break;
        }
    }
}

$categoryLabels = [
    'computer' => 'Computer & IT',
    'aviation' => 'Aviation & Hospitality',
    'english'  => 'Spoken English & Personality',
];

$groupedCourses = [];
foreach ($coursesList as $c) {
    $cat = (string) ($c['category'] ?? 'other');
    if ($preselectedCategory !== '' && strcasecmp($cat, $preselectedCategory) !== 0) {
        continue;
    }
    $groupedCourses[$cat][] = $c;
}
?>
<div class="enq-form-wrap">
    <div class="card enq-card">
        <div class="card-header enq-card-header">
            <div>
                <h2 class="enq-heading">Quick Enquiry</h2>
                <p class="enq-subheading">Share your details and our counsellor will call you back.</p>
            </div>
            <span class="badge badge-wine">Free Counselling</span>
        </div>

        <div class="card-body enq-card-body">
            <form class="js-enquiry-form enq-form" method="POST" novalidate>
                <?= Csrf::field() ?>
                <input type="hidden" name="source" value="<?= Response::e($enquirySource) ?>">

                <div class="enq-row-2">
                    <div class="form-group enq-field" data-field="name">
                        <label class="form-label" for="enquiryName">Full Name <span class="enq-req">*</span></label>
                        <input class="form-control" type="text" id="enquiryName" name="name" required autocomplete="name" placeholder="Your full name">
                        <div class="enq-field-error js-field-error" role="alert"></div>
                    </div>

                    <div class="form-group enq-field" data-field="phone">
                        <label class="form-label" for="enquiryPhone">Phone Number <span class="enq-req">*</span></label>
                        <input class="form-control" type="tel" id="enquiryPhone" name="phone" required autocomplete="tel" inputmode="numeric" maxlength="15" placeholder="10-digit mobile number">
                        <div class="enq-field-error js-field-error" role="alert"></div>
                    </div>
                </div>

                <div class="enq-row-2">
                    <div class="form-group enq-field" data-field="email">
                        <label class="form-label" for="enquiryEmail">Email <span class="enq-opt">(Optional)</span></label>
                        <input class="form-control" type="email" id="enquiryEmail" name="email" autocomplete="email" placeholder="you@example.com">
                        <div class="enq-field-error js-field-error" role="alert"></div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="enquiryBranch">Preferred Branch</label>
                        <select class="form-select" id="enquiryBranch" name="branch">
                            <option value="">Any / Online Counselling</option>
                            <option value="Delhi (Dwarka Mor)">Delhi (Dwarka Mor)</option>
                            <option value="Kanpur (Barra)">Kanpur (Barra)</option>
                        </select>
                    </div>
                </div>

                <div class="form-group enq-field" data-field="course">
                    <label class="form-label" for="enquiryCourse">Course Interested In <span class="enq-req">*</span></label>
                    <select class="form-select" id="enquiryCourse" name="course" required>
                        <option value="">Select a course...</option>
                        <?php if ($preselectedCategory !== ''): ?>
                            <?php foreach ($groupedCourses as $items): ?>
                                <?php foreach ($items as $c): ?>
                                    <option value="<?= Response::e($c['title']) ?>"
                                            data-category="<?= Response::e((string) ($c['category'] ?? '')) ?>"
                                            data-duration="<?= Response::e((string) ($c['duration'] ?? '')) ?>"
                                            data-mode="<?= Response::e((string) ($c['mode'] ?? '')) ?>"
                                            data-eligibility="<?= Response::e((string) ($c['eligibility'] ?? '')) ?>"
                                            <?= $preselectedCourse === $c['title'] ? 'selected' : '' ?>>
                                        <?= Response::e($c['title']) ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <?php foreach ($groupedCourses as $catKey => $items): ?>
                                <optgroup label="<?= Response::e($categoryLabels[$catKey] ?? ucfirst($catKey)) ?>">
                                    <?php foreach ($items as $c): ?>
                                        <option value="<?= Response::e($c['title']) ?>"
                                                data-category="<?= Response::e((string) ($c['category'] ?? '')) ?>"
                                                data-duration="<?= Response::e((string) ($c['duration'] ?? '')) ?>"
                                                data-mode="<?= Response::e((string) ($c['mode'] ?? '')) ?>"
                                                data-eligibility="<?= Response::e((string) ($c['eligibility'] ?? '')) ?>"
                                                <?= $preselectedCourse === $c['title'] ? 'selected' : '' ?>>
                                            <?= Response::e($c['title']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                    <div class="enq-field-error js-field-error" role="alert"></div>

                    <div class="enq-course-meta js-enq-course-preview" hidden>
                        <span><i class="far fa-clock" aria-hidden="true"></i> <span class="js-preview-duration"></span></span>
                        <span><i class="fas fa-chalkboard-teacher" aria-hidden="true"></i> <span class="js-preview-mode"></span></span>
                        <span><i class="fas fa-user-graduate" aria-hidden="true"></i> <span class="js-preview-eligibility"></span></span>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="enquiryMessage">Message <span class="enq-opt">(Optional)</span></label>
                    <textarea class="form-textarea enq-textarea" id="enquiryMessage" name="message" rows="3" maxlength="400" placeholder="Any questions about fees, batch timings, or demo classes?"></textarea>
                </div>

                <div class="enq-submit-wrap">
                    <button type="submit" class="btn btn-primary btn-block enq-submit-btn">
                        <span class="js-submit-text">Submit Enquiry</span>
                        <i class="fas fa-arrow-right" aria-hidden="true"></i>
                    </button>
                    <p class="enq-privacy-note"><i class="fas fa-lock" aria-hidden="true"></i> Your details are safe with us. No spam calls.</p>
                </div>

                <div class="js-form-status form-hint" role="status" aria-live="polite"></div>
            </form>
        </div>
    </div>
</div>
