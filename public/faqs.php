<?php
/**
 * Skillam — Frequently Asked Questions Page
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle       = 'FAQs | Skillam';
$pageDescription = 'Frequently asked questions about Skillam Aviation, Spoken English, Computer courses, eligibility, and admissions.';
$activeNav       = 'faqs';

$faqs = skillam_faqs('all');

require __DIR__ . '/includes/header.php';
?>
    <main>
        <section class="pub-page-hero">
            <div class="container">
                <span class="pub-eyebrow"><i class="fas fa-question-circle"></i> Help &amp; Answers</span>
                <h1>Frequently Asked Questions</h1>
                <p>Find answers about Skillam courses, eligibility, certificates, and placement assistance.</p>
            </div>
        </section>

        <section class="pub-section">
            <div class="container">
                <div class="pub-accordion-list">
                    <?php foreach ($faqs as $idx => $faq): ?>
                        <div class="pub-accordion-item <?= $idx === 0 ? 'is-open' : '' ?>">
                            <button type="button" class="pub-accordion-btn" aria-expanded="<?= $idx === 0 ? 'true' : 'false' ?>">
                                <span><?= Response::e($faq['q']) ?></span>
                                <i class="fas fa-chevron-down"></i>
                            </button>
                            <div class="pub-accordion-panel">
                                <p style="margin: 0;"><?= Response::e($faq['a']) ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div style="text-align: center; margin-top: var(--space-8);">
                    <p class="form-hint" style="margin-bottom: var(--space-3);">Still have questions? Speak directly with our academic counsellor.</p>
                    <a href="<?= Response::e(public_url('contact.php')) ?>" class="btn btn-primary">Ask a Counsellor</a>
                </div>
            </div>
        </section>
    </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
