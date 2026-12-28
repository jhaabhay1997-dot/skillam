<?php
/**
 * Public Website Footer & Global Scripts Partial
 */

declare(strict_types=1);

$branches = skillam_branches();
?>
    <footer class="pub-footer">
        <div class="container">
            <div class="pub-footer-grid">
                <div>
                    <a class="pub-brand pub-brand--light" href="<?= Response::e(skillam_url('/')) ?>" aria-label="Skillam Home">
                        <img class="pub-brand-logo" src="<?= Response::e(skillam_url('images/skillam-logo-wordmark.png')) ?>" alt="Skillam" loading="lazy">
                    </a>
                    <p class="pub-footer-desc">
                        Career-focused training in Aviation, Cabin Crew, Ground Staff, Spoken English, Personality Development, and Computer Skills across Delhi &amp; Kanpur.
                    </p>
                    <div class="pub-socials">
                        <a href="https://www.instagram.com/skillam_ed_tech?bqrl=MTdjZjFiZnNoYWtodQ==" target="_blank" rel="noopener" aria-label="Skillam Instagram"><i class="fab fa-instagram"></i></a>
                        <a href="https://www.youtube.com/@SkillamEducation" target="_blank" rel="noopener" aria-label="Skillam YouTube"><i class="fab fa-youtube"></i></a>
                        <a href="https://www.linkedin.com/company/skillameducationtechnology/" target="_blank" rel="noopener" aria-label="Skillam LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                        <a href="https://wa.me/918130846706" target="_blank" rel="noopener" aria-label="Skillam WhatsApp"><i class="fab fa-whatsapp"></i></a>
                    </div>
                </div>

                <div>
                    <h3 class="pub-footer-title">Courses &amp; Portals</h3>
                    <ul class="pub-footer-links">
                        <li><a href="<?= Response::e(public_url('courses/english.php')) ?>">English Language</a></li>
                        <li><a href="<?= Response::e(public_url('courses/aviation.php')) ?>">Aviation Training</a></li>
                        <li><a href="<?= Response::e(public_url('courses/detail.php?course=cabin-crew')) ?>">Cabin Crew Training</a></li>
                        <li><a href="<?= Response::e(public_url('courses/detail.php?course=ground-staff')) ?>">Ground Staff Training</a></li>
                        <li><a href="<?= Response::e(public_url('courses/computer.php')) ?>">Basic &amp; Advanced Computer</a></li>
                        <li><a href="<?= Response::e(skillam_url('portal/auth/login.php')) ?>">Login</a></li>
                    </ul>
                </div>

                <div>
                    <h3 class="pub-footer-title">Branches &amp; Contact</h3>
                    <div class="pub-footer-contact">
                        <p><strong><?= Response::e($branches['delhi']['name']) ?>:</strong> <?= Response::e($branches['delhi']['address']) ?></p>
                        <p><strong><?= Response::e($branches['kanpur']['name']) ?>:</strong> <?= Response::e($branches['kanpur']['address']) ?></p>
                        <p><strong>Email:</strong> <a href="mailto:Info@skillamedtech.in">Info@skillamedtech.in</a></p>
                        <p>
                            <strong>Phone:</strong>
                            <a href="tel:01145066413">011-4506 6413</a>,
                            <a href="tel:+918130846706">+91 81308 46706</a>,
                            <a href="tel:+918840032052">+91 88400 32052</a>
                        </p>
                    </div>
                </div>
            </div>

            <div class="pub-footer-bottom">
                <p>&copy; <?= date('Y') ?> Skillam. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- Floating WhatsApp CTA (Desktop) -->
    <a href="https://wa.me/918130846706?text=Hello%20Skillam%2C%20I%20would%20like%20to%20enquire%20about%20admissions." class="pub-wa-fab" target="_blank" rel="noopener" aria-label="Chat on WhatsApp" title="WhatsApp Counsellor">
        <i class="fab fa-whatsapp" aria-hidden="true"></i>
    </a>

    <!-- Mobile Sticky Action Bar -->
    <div class="pub-mobile-bar" role="region" aria-label="Quick Contact Actions">
        <a href="tel:01145066413"><i class="fas fa-phone-alt" aria-hidden="true"></i> Call</a>
        <a href="https://wa.me/918130846706?text=Hello%20Skillam%2C%20I%20would%20like%20to%20enquire%20about%20admissions." class="pub-mb-wa" target="_blank" rel="noopener"><i class="fab fa-whatsapp"></i> WhatsApp</a>
        <a href="<?= Response::e(public_url('contact.php')) ?>" class="pub-mb-apply"><i class="fas fa-graduation-cap"></i> Enquire</a>
    </div>

    <!-- Simple Enquiry Confirmation Popup Modal -->
    <div class="modal-backdrop enq-modal-backdrop" id="enqSuccessModal" role="dialog" aria-modal="true" aria-labelledby="enqModalTitle" aria-hidden="true">
        <div class="modal enq-modal">
            <button type="button" class="enq-modal-close" data-modal-close aria-label="Close popup">
                <i class="fas fa-times" aria-hidden="true"></i>
            </button>
            <div class="enq-modal-content">
                <div class="enq-modal-check" aria-hidden="true">
                    <i class="fas fa-check"></i>
                </div>
                <h3 id="enqModalTitle">Enquiry Submitted Successfully!</h3>
                <p class="enq-modal-desc">Our team from Skillam will contact you soon. Thank you!</p>
                <p class="enq-modal-redirect">
                    Redirecting to home in <strong class="js-enq-redirect-sec">10</strong>s...
                </p>
                <a href="<?= Response::e(skillam_url('/')) ?>" class="btn btn-primary enq-modal-home-btn js-enq-home-btn">
                    Go to Home
                </a>
            </div>
        </div>
    </div>

    <script>
        window.SKILLAM_CONFIG = {
            homeUrl: <?= json_encode(skillam_url('/')) ?>,
            enquiryApiUrl: <?= json_encode(skillam_url('api/enquiries.php')) ?>,
            googleScriptUrl: "https://script.google.com/macros/s/AKfycbze23gRD-LPNKW2w-7TGhUGb8dpWpuBdhITpDGlaRokgJAqBNFW3Rr9B7Ni9aFT7qAD8Q/exec",
            csrfToken: <?= json_encode(Csrf::token()) ?>
        };
    </script>
    <script src="<?= Response::e(ASSETS_URL . '/js/ui.js') ?>"></script>
    <script src="<?= Response::e(ASSETS_URL . '/js/public.js') ?>"></script>
</body>
</html>
