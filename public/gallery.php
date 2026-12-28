<?php
/**
 * Skillam — Filterable Gallery & Lightbox Page
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle       = 'Gallery | Skillam';
$pageDescription = 'Discover the Skillam experience — aviation training, classrooms, computer labs, student events, and achievements.';
$activeNav       = 'gallery';

$sections = skillam_gallery_sections('main_gallery');
$items    = skillam_gallery_items();

require __DIR__ . '/includes/header.php';
?>
    <main>
        <section class="pub-page-hero">
            <div class="container">
                <span class="pub-eyebrow"><i class="fas fa-images"></i> Photo Gallery</span>
                <h1>Discover the Skillam Experience</h1>
                <p>From classrooms and practical labs to aviation grooming and student celebrations.</p>
            </div>
        </section>

        <section class="pub-section">
            <div class="container">
                <div class="pub-tabs" role="group" aria-label="Gallery Categories">
                    <button type="button" class="pub-tab-btn is-active" data-gallery-filter="all">All</button>
                    <?php foreach ($sections as $sec): ?>
                        <button type="button" class="pub-tab-btn" data-gallery-filter="<?= Response::e($sec['key']) ?>"><?= Response::e($sec['title']) ?></button>
                    <?php endforeach; ?>
                </div>

                <?php if (empty($items)): ?>
                    <div style="text-align: center; padding: 3rem 1rem; color: var(--color-warm-gray, #6b5e57);">
                        <i class="fas fa-images" style="font-size: 2rem; opacity: 0.45; margin-bottom: 0.75rem; display: block;"></i>
                        <p style="margin: 0; font-size: 1.05rem;">Gallery is empty.</p>
                    </div>
                <?php else: ?>
                    <div class="pub-gallery-grid">
                        <?php foreach ($items as $item): ?>
                            <div class="pub-gallery-item" data-category="<?= Response::e($item['category']) ?>">
                                <img src="<?= Response::e(skillam_url($item['src'])) ?>" alt="<?= Response::e($item['alt']) ?>" loading="lazy">
                                <div class="pub-gallery-overlay"><?= Response::e($item['label']) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <div class="pub-lightbox" id="pubLightbox" role="dialog" aria-modal="true" aria-hidden="true" aria-label="Image Preview">
            <button type="button" class="pub-lightbox-btn pub-lightbox-close" id="pubLightboxClose" aria-label="Close">&times;</button>
            <button type="button" class="pub-lightbox-btn pub-lightbox-prev" id="pubLightboxPrev" aria-label="Previous image">&#10094;</button>
            <img src="" alt="" id="pubLightboxImg">
            <button type="button" class="pub-lightbox-btn pub-lightbox-next" id="pubLightboxNext" aria-label="Next image">&#10095;</button>
        </div>
    </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
