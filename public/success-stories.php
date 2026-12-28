<?php
/**
 * Skillam — Success Stories & Placements Page
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle       = 'Success Stories & Placements | Skillam';
$pageDescription = 'Explore Skillam placement highlights, partnered airlines, and student testimonials.';
$activeNav       = 'stories';

$airlines     = skillam_airlines();
$testimonials = skillam_testimonials();
$cmsStories   = skillam_cms_section('success-stories', 'highlights');

require __DIR__ . '/includes/header.php';
?>
    <main>
        <section class="pub-page-hero">
            <div class="container">
                <span class="pub-eyebrow"><i class="fas fa-trophy"></i> Placements &amp; Student Voices</span>
                <h1>Success Stories at Skillam</h1>
                <p>200+ students placed across 10+ partnered airlines and leading corporate organizations.</p>
            </div>
        </section>

        <section class="pub-section pub-section--beige">
            <div class="container">
                <div class="pub-grid-4">
                    <div class="pub-stat-card">
                        <div class="pub-stat-value">200+</div>
                        <div class="pub-stat-label">Students Placed</div>
                    </div>
                    <div class="pub-stat-card">
                        <div class="pub-stat-value">10+</div>
                        <div class="pub-stat-label">Partnered Airlines</div>
                    </div>
                    <div class="pub-stat-card">
                        <div class="pub-stat-value">₹5 - ₹12 LPA</div>
                        <div class="pub-stat-label">Average Salary</div>
                    </div>
                    <div class="pub-stat-card">
                        <div class="pub-stat-value">98%</div>
                        <div class="pub-stat-label">Placement Rate</div>
                    </div>
                </div>

                <div class="pub-airlines">
                    <?php foreach ($airlines as $airline): ?>
                        <a class="pub-airline-item" href="<?= Response::e($airline['url']) ?>" target="_blank" rel="noopener">
                            <img src="<?= Response::e(skillam_url($airline['logo'])) ?>" alt="<?= Response::e($airline['name']) ?>" loading="lazy">
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <section class="pub-section">
            <div class="container">
                <div class="pub-section-head">
                    <span class="pub-eyebrow"><i class="fas fa-quote-left"></i> Student Testimonials</span>
                    <h2 class="pub-title">Hear From <span>Our Learners</span></h2>
                </div>

                <div class="pub-grid-3">
                    <?php foreach ($testimonials as $t): ?>
                        <article class="card card-body">
                            <div style="display: flex; align-items: center; gap: var(--space-3); margin-bottom: var(--space-3);">
                                <img src="<?= Response::e(skillam_url($t['image'])) ?>" alt="<?= Response::e($t['name']) ?>" style="width: 56px; height: 56px; border-radius: 50%; object-fit: cover; border: 2px solid var(--color-beige);" loading="lazy">
                                <div>
                                    <h3 style="margin: 0; font-size: var(--text-base);"><?= Response::e($t['name']) ?></h3>
                                    <span class="badge badge-wine"><?= Response::e($t['role']) ?></span>
                                </div>
                            </div>
                            <p style="font-style: italic; color: var(--color-charcoal); margin-bottom: var(--space-2);">"<?= Response::e($t['quote']) ?>"</p>
                            <div style="color: var(--color-gold);">★★★★★</div>
                        </article>
                    <?php endforeach; ?>
                </div>

                <?php if ($cmsStories && !empty($cmsStories['body'])): ?>
                    <div class="card card-cream card-body" style="margin-top: var(--space-8);">
                        <h3><?= Response::e((string) ($cmsStories['title'] ?? 'Featured Placement Update')) ?></h3>
                        <p style="margin: 0;"><?= nl2br(Response::e((string) $cmsStories['body'])) ?></p>
                    </div>
                <?php endif; ?>

                <div style="text-align: center; margin-top: var(--space-8);">
                    <a href="<?= Response::e(public_url('contact.php')) ?>" class="btn btn-primary">Start Your Career Journey</a>
                </div>
            </div>
        </section>
    </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
