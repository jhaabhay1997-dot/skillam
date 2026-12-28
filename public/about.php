<?php
/**
 * Skillam — About Us Page
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle       = 'About Us | Skillam';
$pageDescription = 'Learn about Skillam, our vision, mission, training team, and achievements across New Delhi and Kanpur.';
$activeNav       = 'about';

$stats   = skillam_stats();

require __DIR__ . '/includes/header.php';
?>
    <main>
        <section class="pub-page-hero">
            <div class="container">
                <span class="pub-eyebrow"><i class="fas fa-shield-alt"></i> About Skillam</span>
                <h1>Empowering Learners, Shaping Careers!</h1>
                <p>At Skillam, we provide career-focused training in Aviation, Spoken English, Personality Development, and Computer Skills across Delhi and Kanpur.</p>
            </div>
        </section>

        <section class="pub-section">
            <div class="container pub-grid-2" style="align-items: center;">
                <div class="stack-md">
                    <h2 class="pub-title">Our <span>Vision &amp; Mission</span></h2>
                    <div class="card card-cream card-body">
                        <h3><i class="fas fa-rocket" style="color: var(--color-wine);"></i> Vision</h3>
                        <p style="margin: 0;">To become a leading education institute that transforms careers through innovative, practical, and high-quality training.</p>
                    </div>
                    <div class="card card-cream card-body">
                        <h3><i class="fas fa-bullseye" style="color: var(--color-wine);"></i> Mission</h3>
                        <p style="margin: 0;">Providing industry-relevant courses, hands-on training, affordable education, and job placement support.</p>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3 style="margin: 0;">Why Skillam Stands Out</h3>
                    </div>
                    <div class="card-body">
                        <ul class="pub-course-list" style="margin-bottom: var(--space-4);">
                            <li><i class="fas fa-check-circle"></i> Curriculum aligned with aviation and corporate standards</li>
                            <li><i class="fas fa-check-circle"></i> Practical role-plays, cabin simulations &amp; computer lab sessions</li>
                            <li><i class="fas fa-check-circle"></i> Experienced mentors providing one-on-one guidance</li>
                            <li><i class="fas fa-check-circle"></i> Mock interviews, grooming workshops &amp; placement assistance</li>
                            <li><i class="fas fa-check-circle"></i> Verified certification upon course completion</li>
                        </ul>
                        <a href="<?= Response::e(public_url('contact.php')) ?>" class="btn btn-primary">Book Free Career Counselling</a>
                    </div>
                </div>
            </div>
        </section>

        <section class="pub-section pub-section--beige">
            <div class="container">
                <div class="pub-grid-4">
                    <?php foreach ($stats as $stat): ?>
                        <div class="pub-stat-card">
                            <div class="pub-stat-icon">
                                <img src="<?= Response::e(skillam_url((string) $stat['icon'])) ?>" alt="<?= Response::e((string) $stat['label']) ?>" loading="lazy">
                            </div>
                            <div class="pub-stat-value"><?= Response::e((string) $stat['display']) ?></div>
                            <div class="pub-stat-label"><?= Response::e((string) $stat['label']) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <section class="pub-section pub-section--beige">
            <div class="container">
                <div class="pub-section-head">
                    <span class="pub-eyebrow"><i class="fas fa-award"></i> Milestones</span>
                    <h2 class="pub-title">Our <span>Achievements</span></h2>
                </div>
                <div class="pub-grid-3">
                    <div class="card card-body">
                        <h3><i class="fas fa-award" style="color: var(--color-wine);"></i> Recognized Excellence</h3>
                        <p class="form-hint" style="margin: 0;">Honored with 20+ industry awards for education and skill training.</p>
                    </div>
                    <div class="card card-body">
                        <h3><i class="fas fa-user-graduate" style="color: var(--color-wine);"></i> Empowering Students</h3>
                        <p class="form-hint" style="margin: 0;">1,500+ students trained across aviation, spoken English, and computer programs.</p>
                    </div>
                    <div class="card card-body">
                        <h3><i class="fas fa-briefcase" style="color: var(--color-wine);"></i> Career Transformations</h3>
                        <p class="form-hint" style="margin: 0;">200+ successful placements across airlines, hospitality, and corporate roles.</p>
                    </div>
                </div>
            </div>
        </section>
    </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
