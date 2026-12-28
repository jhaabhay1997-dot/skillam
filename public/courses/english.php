<?php
/**
 * Skillam — Language & Communication Promotional Landing Page
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$pageTitle           = 'Language & Spoken English | Skillam';
$pageDescription     = 'Speak confidently and communicate better with Skillam: Spoken English, Grammar, Pronunciation, Public Speaking, and Personality Development.';
$activeNav           = 'english';
$languageCourses     = skillam_courses_by_category('english');
$testimonials        = array_slice(skillam_testimonials(), 0, 3);
$firstCourseTitle    = !empty($languageCourses) ? (string) reset($languageCourses)['title'] : 'English Language';
$preselectedCategory = 'english';
$preselectedCourse   = $firstCourseTitle;
$enquirySource       = 'language_landing';

$highlights = [
    ['icon' => 'fa-comments',     'title' => 'Speaking Practice',       'desc' => 'Daily conversations, role-plays, and hesitation removal.'],
    ['icon' => 'fa-book-open',    'title' => 'Grammar & Vocabulary',    'desc' => 'Clear sentence structure and everyday workplace vocabulary.'],
    ['icon' => 'fa-microphone',   'title' => 'Pronunciation & Fluency', 'desc' => 'Guided listening, phonetics, and accent clarity sessions.'],
    ['icon' => 'fa-user-check',   'title' => 'Personality & GD Prep',   'desc' => 'Stage confidence, group discussions, and HR interview skills.'],
];

$photos = skillam_gallery_items_for_target('english', []);

$whySkillam = [
    ['icon' => 'fa-users',           'title' => 'Small Interactive Batches', 'desc' => 'Every learner gets speaking time and personal feedback.'],
    ['icon' => 'fa-bullseye',        'title' => 'Real-Life Communication',   'desc' => 'Practice interviews, presentations, and workplace English.'],
    ['icon' => 'fa-certificate',     'title' => 'IELTS & Career Ready',      'desc' => 'Structured 3-month progression with verified certification.'],
];

require dirname(__DIR__) . '/includes/header.php';
?>
    <main>
        <!-- Promotional Hero -->
        <section class="cat-hero av-hero">
            <div class="container av-hero-inner">
                <div class="av-hero-content">
                    <div class="pub-motto-pill">
                        <i class="fas fa-sparkles" aria-hidden="true"></i>
                        <span>Transforming a person into a personality</span>
                    </div>
                    <h1 class="cat-hero-title">Speak Confidently. <span>Communicate Better.</span></h1>
                    <p class="av-hero-tagline">Spoken English &bull; Grammar &bull; Personality Development</p>
                    <div class="cat-hero-actions av-hero-actions">
                        <a href="#courses" class="btn btn-gold"><i class="fas fa-book-open"></i> Explore Programs</a>
                        <a href="#contact" class="btn pub-btn-cta av-btn-enroll js-enquire-course" data-category="english" data-course="<?= Response::e($firstCourseTitle) ?>">ENROLL - FREE COUNSELLING</a>
                    </div>
                    <p class="av-hero-note">Free Demo Class &middot; Speaking, Grammar, Pronunciation &amp; Interviews</p>
                </div>
            </div>
            <div class="av-hero-media">
                <img src="<?= Response::e(skillam_url('images/english-hero.jpg')) ?>" alt="Students practicing English communication at Skillam" loading="eager" decoding="async">
            </div>
        </section>

        <!-- All Language Subcourses -->
        <section id="courses" class="pub-section">
            <div class="container">
                <div class="pub-section-head">
                    <span class="pub-eyebrow"><i class="fas fa-language"></i> Language Programs</span>
                    <h2 class="pub-title">Available <span>Language Courses</span></h2>
                    <p class="pub-subtitle">Explore our communication programs and start speaking with confidence.</p>
                </div>

                <?php if (empty($languageCourses)): ?>
                    <div class="card card-body" style="text-align:center;">
                        <p style="margin:0;color:var(--text-muted);">No language courses are currently published. Please check back soon or enquire for upcoming batches.</p>
                    </div>
                <?php else: ?>
                <div class="cat-swipe-hint"><i class="fas fa-arrows-left-right"></i> Swipe to browse courses</div>
                <div class="cat-courses-rail">
                    <?php foreach ($languageCourses as $course): ?>
                        <article class="cat-course-card cat-reveal">
                            <div class="pub-course-media">
                                <img src="<?= Response::e(skillam_url($course['image'])) ?>" alt="<?= Response::e($course['title']) ?>" loading="lazy" decoding="async">
                            </div>
                            <div class="pub-course-body">
                                <h3><?= Response::e($course['title']) ?></h3>
                                <div class="pub-course-meta">
                                    <span><i class="fas fa-clock"></i> <?= Response::e($course['duration']) ?></span>
                                    <span><i class="fas fa-user-graduate"></i> <?= Response::e($course['eligibility']) ?></span>
                                </div>
                                <p class="cat-course-desc"><?= Response::e($course['short_desc']) ?></p>
                                <div class="pub-course-actions">
                                    <a href="<?= Response::e(public_url('courses/detail.php?course=' . urlencode($course['slug']))) ?>" class="btn btn-outline btn-sm" style="flex: 1;">View Course</a>
                                    <button type="button" class="btn btn-primary btn-sm js-enquire-course" data-category="english" data-course="<?= Response::e($course['title']) ?>" style="flex: 1;">Enquire Now</button>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- Core Communication Skills -->
        <section class="pub-section pub-section--beige">
            <div class="container">
                <div class="pub-section-head">
                    <span class="pub-eyebrow"><i class="fas fa-sparkles"></i> Skill Pillars</span>
                    <h2 class="pub-title">What You <span>Master</span></h2>
                </div>
                <div class="pub-grid-4">
                    <?php foreach ($highlights as $hl): ?>
                        <div class="cat-highlight-card cat-reveal">
                            <div class="cat-highlight-icon"><i class="fas <?= Response::e($hl['icon']) ?>"></i></div>
                            <h3><?= Response::e($hl['title']) ?></h3>
                            <p><?= Response::e($hl['desc']) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- Classroom Photographs -->
        <section class="pub-section">
            <div class="container">
                <div class="pub-section-head">
                    <span class="pub-eyebrow"><i class="fas fa-images"></i> Classroom Life</span>
                    <h2 class="pub-title">Interactive <span>Classroom Sessions</span></h2>
                </div>
                <?php if (empty($photos)): ?>
                    <p style="text-align: center; color: var(--color-warm-gray, #6b5e57); padding: 2rem 0; margin: 0;">No photos added yet.</p>
                <?php else: ?>
                    <div class="cat-photo-grid">
                        <?php foreach ($photos as $photo): ?>
                            <div class="cat-photo-card cat-reveal">
                                <img src="<?= Response::e(skillam_url($photo['src'])) ?>" alt="<?= Response::e($photo['label']) ?>" loading="lazy" decoding="async">
                                <span class="cat-photo-label"><?= Response::e($photo['label']) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- Student Testimonials -->
        <section class="pub-section pub-section--beige">
            <div class="container">
                <div class="pub-section-head">
                    <span class="pub-eyebrow"><i class="fas fa-quote-left"></i> Student Voices</span>
                    <h2 class="pub-title">Student <span>Testimonials</span></h2>
                </div>
                <div class="pub-grid-3">
                    <?php foreach ($testimonials as $t): ?>
                        <div class="card card-body cat-reveal">
                            <div style="display: flex; align-items: center; gap: var(--space-3); margin-bottom: var(--space-3);">
                                <img src="<?= Response::e(skillam_url($t['image'])) ?>" alt="<?= Response::e($t['name']) ?>" width="48" height="48" loading="lazy" style="border-radius: 50%; object-fit: cover;">
                                <div>
                                    <strong style="display: block; color: var(--color-deep-wine);"><?= Response::e($t['name']) ?></strong>
                                    <span class="form-hint" style="font-size: var(--text-xs);"><?= Response::e($t['role']) ?></span>
                                </div>
                            </div>
                            <p style="font-size: var(--text-sm); color: var(--color-charcoal); margin: 0;">"<?= Response::e($t['quote']) ?>"</p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- Why Learn With Skillam -->
        <section class="pub-section">
            <div class="container">
                <div class="pub-section-head">
                    <span class="pub-eyebrow"><i class="fas fa-award"></i> The Skillam Advantage</span>
                    <h2 class="pub-title">Why Learn With <span>Skillam?</span></h2>
                </div>
                <div class="pub-grid-3">
                    <?php foreach ($whySkillam as $item): ?>
                        <div class="cat-highlight-card cat-reveal">
                            <div class="cat-highlight-icon"><i class="fas <?= Response::e($item['icon']) ?>"></i></div>
                            <h3><?= Response::e($item['title']) ?></h3>
                            <p><?= Response::e($item['desc']) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- Instant Course Enquiry -->
        <section id="contact" class="pub-section pub-section--beige">
            <div class="container">
                <div class="pub-section-head">
                    <span class="pub-eyebrow"><i class="fas fa-paper-plane"></i> Quick Enquire</span>
                    <h2 class="pub-title">Enquire for <span>Language Courses</span></h2>
                </div>
                <?php require dirname(__DIR__) . '/includes/enquiry-form.php'; ?>
            </div>
        </section>

        <?php
        $centresSectionClass = '';
        require dirname(__DIR__) . '/includes/training-centres.php';
        ?>
    </main>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
