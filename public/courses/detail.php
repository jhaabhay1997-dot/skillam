<?php
/**
 * Skillam — Interactive Course Detail, Comparison, Filters, Batches & Eligibility
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$courses = skillam_courses();
$slug    = trim((string) ($_GET['course'] ?? ''));
if ($slug === '' || !isset($courses[$slug])) {
    $slug = (string) (array_key_first($courses) ?? '');
}
$selected = $slug !== '' ? $courses[$slug] : null;
$batches  = $selected ? skillam_get_upcoming_batches($selected['category'], 4) : [];

$pageTitle       = ($selected ? $selected['title'] : 'Courses') . ' | Course Details & Comparison | Skillam';
$pageDescription = $selected ? $selected['short_desc'] : 'Explore Skillam courses, curriculum, eligibility, and upcoming batches.';
$activeNav       = $selected['category'] ?? 'aviation';

require dirname(__DIR__) . '/includes/header.php';
if (!$selected): ?>
    <main>
        <section class="pub-section">
            <div class="container" style="text-align:center;padding:4rem 1rem;">
                <h1 class="pub-title">No Courses Published Yet</h1>
                <p class="pub-subtitle" style="margin-top:0.75rem;">Please check back soon or contact our admissions team for upcoming programs.</p>
                <a href="<?= Response::e(public_url('contact.php')) ?>" class="btn btn-primary" style="margin-top:1.5rem;">Contact Us</a>
            </div>
        </section>
    </main>
<?php
require dirname(__DIR__) . '/includes/footer.php';
return;
endif;
?>
    <main>
        <section class="pub-page-hero">
            <div class="container">
                <span class="pub-eyebrow"><i class="fas fa-graduation-cap"></i> <?= Response::e($selected['tag']) ?></span>
                <h1><?= Response::e($selected['title']) ?></h1>
                <p><?= Response::e($selected['short_desc']) ?></p>
                <div style="margin-top: var(--space-5); display: flex; flex-wrap: wrap; justify-content: center; gap: var(--space-3);">
                    <a href="<?= Response::e(public_url('apply.php?course=' . urlencode($selected['slug']))) ?>" class="btn btn-gold">Apply Online Now</a>
                    <a href="<?= Response::e(public_url('contact.php?course=' . urlencode($selected['title']))) ?>" class="btn btn-outline-light">Request Free Counselling</a>
                    <a href="#eligibility-checker" class="btn btn-outline-light">Eligibility Checker</a>
                    <a href="#compare" class="btn btn-outline-light">Compare Courses</a>
                </div>
            </div>
        </section>

        <!-- Selected Course Overview + Curriculum Accordions -->
        <section class="pub-section">
            <div class="container pub-grid-2" style="align-items: start;">
                <div class="card">
                    <img src="<?= Response::e(skillam_url($selected['image'])) ?>" alt="<?= Response::e($selected['title']) ?>" loading="lazy" decoding="async" style="width: 100%; height: 240px; object-fit: cover; display: block;">
                    <div class="card-body">
                        <h3>Program Snapshot</h3>
                        <p class="form-hint" style="font-size: var(--text-sm);"><strong>Duration:</strong> <?= Response::e($selected['duration']) ?></p>
                        <p class="form-hint" style="font-size: var(--text-sm);"><strong>Mode:</strong> <?= Response::e($selected['mode']) ?></p>
                        <p class="form-hint" style="font-size: var(--text-sm);"><strong>Eligibility:</strong> <?= Response::e($selected['eligibility']) ?></p>

                        <h4 style="margin-top: var(--space-4);">Key Highlights</h4>
                        <ul class="pub-course-list">
                            <?php foreach ($selected['highlights'] as $hl): ?>
                                <li><i class="fas fa-check"></i> <?= Response::e($hl) ?></li>
                            <?php endforeach; ?>
                        </ul>

                        <h4>Career Opportunities</h4>
                        <div style="display: flex; flex-wrap: wrap; gap: var(--space-2); margin-bottom: var(--space-5);">
                            <?php foreach ($selected['careers'] as $career): ?>
                                <span class="badge badge-wine"><?= Response::e($career) ?></span>
                            <?php endforeach; ?>
                        </div>

                        <div style="display:grid;gap:0.5rem;">
                            <a href="<?= Response::e(public_url('apply.php?course=' . urlencode($selected['slug']))) ?>" class="btn btn-primary btn-block">Apply Online with Documents</a>
                            <a href="<?= Response::e(public_url('contact.php?course=' . urlencode($selected['title']))) ?>" class="btn btn-outline btn-block">Enquire / Book Counselling</a>
                        </div>
                    </div>
                </div>

                <div class="stack-md">
                    <div>
                        <span class="pub-eyebrow"><i class="fas fa-list-check"></i> Syllabus</span>
                        <h2 class="pub-title" style="font-size: var(--text-2xl);">Interactive <span>Curriculum</span></h2>
                    </div>

                    <div class="pub-accordion-list" style="margin: 0; max-width: none;">
                        <?php foreach ($selected['modules'] as $i => $mod): ?>
                            <div class="pub-accordion-item <?= $i === 0 ? 'is-open' : '' ?>">
                                <button type="button" class="pub-accordion-btn" aria-expanded="<?= $i === 0 ? 'true' : 'false' ?>">
                                    <span><?= Response::e($mod['title']) ?> (<?= Response::e($mod['duration']) ?>)</span>
                                    <i class="fas fa-chevron-down"></i>
                                </button>
                                <div class="pub-accordion-panel">
                                    <p style="margin: 0;"><?= Response::e($mod['topics']) ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="card card-cream card-body">
                        <h3 style="margin-bottom: var(--space-2);">Upcoming Batches</h3>
                        <?php foreach ($batches as $b): ?>
                            <p class="form-hint" style="margin-bottom: var(--space-1); font-size: var(--text-sm);">
                                <i class="fas fa-calendar-alt" style="color: var(--color-wine);"></i>
                                <strong><?= Response::e((string) $b['batch_name']) ?></strong> — <?= Response::e((string) ($b['schedule_text'] ?? 'Offline')) ?>
                            </p>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </section>

        <!-- Eligibility Checker & Course Comparison Tool -->
        <?php require dirname(__DIR__) . '/includes/course-tools.php'; ?>
    </main>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
