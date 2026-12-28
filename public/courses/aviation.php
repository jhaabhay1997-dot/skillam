<?php
/**
 * Skillam — Aviation Promotional Landing Page
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

if (PHP_SAPI !== 'cli' && realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) {
    Response::redirect(skillam_url('/'), 302);
}

$pageTitle           = 'Aviation Training | Skillam';
$pageDescription     = 'Turn your passion for aviation into a career with Skillam: Cabin Crew, Ground Staff, and Hospitality Training in Delhi & Kanpur.';
$activeNav           = 'aviation';
$aviationCourses     = skillam_courses_by_category('aviation');
$airlines            = skillam_airlines();
$firstCourseTitle    = !empty($aviationCourses) ? (string) reset($aviationCourses)['title'] : 'Cabin Crew Training';
$preselectedCategory = 'aviation';
$preselectedCourse   = $firstCourseTitle;
$enquirySource       = 'aviation_landing';

$highlights = [
    ['icon' => 'fa-shield-halved', 'title' => 'Safety & Mock Drills',  'desc' => 'In-flight safety procedures, evacuation drills, and cabin readiness.'],
    ['icon' => 'fa-user-tie',      'title' => 'Grooming & Etiquette',  'desc' => 'Professional presentation, body language, and hospitality standards.'],
    ['icon' => 'fa-plane-arrival', 'title' => 'Airport Operations',    'desc' => 'Check-in counters, boarding, baggage, and ticketing workflows.'],
    ['icon' => 'fa-comments',      'title' => 'Interview Readiness',   'desc' => 'Mock airline rounds, group discussions, and placement assistance.'],
];

$careers = [
    [
        'title'       => 'Cabin Crew / Air Hostess',
        'icon'        => 'fa-plane-up',
        'tag'         => 'In-Flight',
        'environment' => 'Domestic & International Flights',
        'summary'     => 'Lead in-flight hospitality, passenger safety briefings, emergency readiness, and premium cabin service.',
        'skills'      => ['Safety & Evacuation', 'Grooming & Poise', 'In-Flight Service'],
        'course'      => 'Cabin Crew Training',
    ],
    [
        'title'       => 'Airport Ground Staff',
        'icon'        => 'fa-luggage-cart',
        'tag'         => 'Terminal Ops',
        'environment' => 'Airport Terminals & Gates',
        'summary'     => 'Coordinate seamless passenger boarding, baggage handling, ramp communication, and flight turnaround.',
        'skills'      => ['Boarding Control', 'Baggage Handling', 'Passenger Assist'],
        'course'      => 'Ground Staff Training',
    ],
    [
        'title'       => 'Aviation & Hotel Hospitality',
        'icon'        => 'fa-concierge-bell',
        'tag'         => 'Hospitality',
        'environment' => 'Airlines & 5-Star Hotels',
        'summary'     => 'Deliver world-class guest relations, etiquette, and front-office excellence across aviation and luxury hospitality.',
        'skills'      => ['Guest Relations', 'Etiquette & Tone', 'VIP Protocol'],
        'course'      => 'Aviation & Hospitality',
    ],
    [
        'title'       => 'Ticketing Specialist',
        'icon'        => 'fa-ticket',
        'tag'         => 'Reservations',
        'environment' => 'Airline Desks & Travel Hubs',
        'summary'     => 'Manage flight reservations, fare rules, itinerary changes, and GDS/CRS booking workflows accurately.',
        'skills'      => ['GDS / CRS Basics', 'Fare Calculation', 'Re-issuance'],
        'course'      => 'Ground Staff Training',
    ],
    [
        'title'       => 'Airline Customer Service',
        'icon'        => 'fa-headset',
        'tag'         => 'Guest Care',
        'environment' => 'Airport & Support Centers',
        'summary'     => 'Resolve traveler queries, handle priority requests, and represent the airline brand with calm confidence.',
        'skills'      => ['Conflict Resolution', 'Spoken English', 'Service Recovery'],
        'course'      => 'Ground Staff Training',
    ],
    [
        'title'       => 'VIP Lounge Coordinator',
        'icon'        => 'fa-crown',
        'tag'         => 'Executive Lounge',
        'environment' => 'First & Business Class Lounges',
        'summary'     => 'Curate bespoke pre-flight experiences for business travelers, diplomats, and frequent-flyer guests.',
        'skills'      => ['Luxury Hosting', 'Executive Etiquette', 'Lounge Ops'],
        'course'      => 'Aviation & Hospitality',
    ],
    [
        'title'       => 'Airport Security Officer',
        'icon'        => 'fa-shield-halved',
        'tag'         => 'Aviation Safety',
        'environment' => 'Terminal Screening & Airside',
        'summary'     => 'Uphold strict aviation compliance, passenger screening protocols, and vigilant terminal safety standards.',
        'skills'      => ['AVSEC Awareness', 'Threat Screening', 'Situational Alertness'],
        'course'      => 'Ground Staff Training',
    ],
    [
        'title'       => 'Check-in Executive',
        'icon'        => 'fa-id-badge',
        'tag'         => 'Frontline Desk',
        'environment' => 'Departure Check-in Counters',
        'summary'     => 'Verify travel documents, issue boarding passes, manage seat upgrades, and welcome passengers at departure.',
        'skills'      => ['Document Verification', 'DCS Check-in', 'Queue Management'],
        'course'      => 'Ground Staff Training',
    ],
];

$photos = skillam_gallery_items_for_target('aviation', []);

$whySkillam = [
    ['icon' => 'fa-plane-departure', 'title' => 'Industry Trainers',     'desc' => 'Learn from experienced aviation, cabin crew, and ground staff mentors.'],
    ['icon' => 'fa-handshake',       'title' => 'Placement Assistance',  'desc' => 'Dedicated resume prep, mock interviews, and airline interview support.'],
    ['icon' => 'fa-wallet',          'title' => 'Pay After Placement',   'desc' => 'Available on eligible aviation career programs at Skillam.'],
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
                    <h1 class="cat-hero-title">Give Wings to Your Career <span>at Skillam!</span></h1>
                    <p class="av-hero-tagline">Cabin Crew &bull; Ground Staff &bull; Hospitality</p>
                    <div class="cat-hero-actions av-hero-actions">
                        <a href="#courses" class="btn btn-gold"><i class="fas fa-plane"></i> Explore Programs</a>
                        <a href="#contact" class="btn pub-btn-cta av-btn-enroll js-enquire-course" data-category="aviation" data-course="<?= Response::e($firstCourseTitle) ?>">ENROLL - FREE COUNSELLING</a>
                    </div>
                    <p class="av-hero-note">10+2 Eligible &middot; Pay After Placement on eligible programs</p>
                </div>
            </div>
            <div class="av-hero-media">
                <img src="<?= Response::e(skillam_url('images/Smiling Airline Crew at the Airport.png')) ?>" alt="Skillam Aviation Training Academy" loading="eager" decoding="async">
            </div>
        </section>

        <!-- All Aviation Subcourses -->
        <section id="courses" class="pub-section">
            <div class="container">
                <div class="pub-section-head">
                    <span class="pub-eyebrow"><i class="fas fa-plane"></i> Aviation Programs</span>
                    <h2 class="pub-title">Explore <span>Aviation Courses</span></h2>
                    <p class="pub-subtitle">Compare all available aviation programs and view full curriculum details.</p>
                </div>

                <?php if (empty($aviationCourses)): ?>
                    <div class="card card-body" style="text-align:center;">
                        <p style="margin:0;color:var(--text-muted);">No aviation courses are currently published. Please check back soon or enquire for upcoming batches.</p>
                    </div>
                <?php else: ?>
                <div class="cat-swipe-hint"><i class="fas fa-arrows-left-right"></i> Swipe to browse programs</div>
                <div class="cat-courses-rail">
                    <?php foreach ($aviationCourses as $course): ?>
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
                                    <button type="button" class="btn btn-primary btn-sm js-enquire-course" data-category="aviation" data-course="<?= Response::e($course['title']) ?>" style="flex: 1;">Enquire Now</button>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- Aviation Training Highlights -->
        <section class="pub-section pub-section--beige">
            <div class="container">
                <div class="pub-section-head">
                    <span class="pub-eyebrow"><i class="fas fa-star"></i> Training Modules</span>
                    <h2 class="pub-title">Aviation <span>Training Highlights</span></h2>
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

        <!-- Aviation Training Photographs -->
        <section class="pub-section">
            <div class="container">
                <div class="pub-section-head">
                    <span class="pub-eyebrow"><i class="fas fa-camera"></i> Training in Action</span>
                    <h2 class="pub-title">Practical <span>Aviation Sessions</span></h2>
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

        <!-- Career Opportunities & Airlines -->
        <section class="pub-section pub-section--beige av-careers-section">
            <div class="container">
                <div class="pub-section-head">
                    <span class="pub-eyebrow"><i class="fas fa-briefcase"></i> Aviation Careers</span>
                    <h2 class="pub-title">Career <span>Opportunities</span></h2>
                    <p class="pub-subtitle">Explore top hiring airlines and the high-growth aviation roles Skillam prepares you for.</p>
                </div>

                <div class="av-airlines-showcase js-av-airlines">
                    <div class="av-airlines-header">
                        <div class="av-airlines-label">
                            <i class="fas fa-plane-departure" aria-hidden="true"></i>
                            <span>Students get placed in</span>
                        </div>
                        <div class="av-airlines-nav" aria-label="Scroll airlines">
                            <button type="button" class="av-airlines-nav-btn js-av-airlines-prev" aria-label="Previous airlines">
                                <i class="fas fa-chevron-left" aria-hidden="true"></i>
                            </button>
                            <button type="button" class="av-airlines-nav-btn js-av-airlines-next" aria-label="Next airlines">
                                <i class="fas fa-chevron-right" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <div class="av-airlines-scroller js-av-airlines-scroller" tabindex="0" role="region" aria-label="Partner airlines list">
                        <?php foreach ($airlines as $idx => $airline): ?>
                            <a
                                class="av-airline-card cat-reveal"
                                style="--stagger: <?= $idx ?>;"
                                href="<?= Response::e($airline['url'] ?? '#') ?>"
                                target="_blank"
                                rel="noopener noreferrer"
                                title="<?= Response::e($airline['name']) ?>"
                            >
                                <div class="av-airline-logo-box">
                                    <img src="<?= Response::e(skillam_url($airline['logo'])) ?>" alt="<?= Response::e($airline['name']) ?>" loading="lazy" decoding="async">
                                </div>
                                <span class="av-airline-name"><?= Response::e($airline['name']) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="av-career-list av-career-list--full">
                    <?php foreach ($careers as $idx => $career): ?>
                        <div
                            class="av-career-btn cat-reveal"
                            style="--stagger: <?= $idx ?>;"
                        >
                            <span class="av-career-btn-icon" aria-hidden="true">
                                <i class="fas <?= Response::e($career['icon']) ?>"></i>
                            </span>
                            <span class="av-career-btn-body">
                                <span class="av-career-btn-title"><?= Response::e($career['title']) ?></span>
                                <span class="av-career-btn-tag"><?= Response::e($career['tag']) ?></span>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- Why Choose Skillam -->
        <section class="pub-section">
            <div class="container">
                <div class="pub-section-head">
                    <span class="pub-eyebrow"><i class="fas fa-award"></i> The Skillam Advantage</span>
                    <h2 class="pub-title">Why Choose <span>Skillam?</span></h2>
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
                    <h2 class="pub-title">Enquire for <span>Aviation Courses</span></h2>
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
