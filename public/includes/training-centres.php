<?php
/**
 * Reusable Our Training Centres Section
 * Optional: $centresSectionClass (string, e.g. 'pub-section--beige')
 */

declare(strict_types=1);

$centresSectionClass = $centresSectionClass ?? '';
$branches            = skillam_branches();
?>
<section id="centres" class="pub-section <?= Response::e($centresSectionClass) ?>">
    <div class="container">
        <div class="pub-section-head">
            <span class="pub-eyebrow"><i class="fas fa-map-marker-alt"></i> Visit Us</span>
            <h2 class="pub-title">Our Training <span>Centres</span></h2>
            <p class="pub-subtitle">Visit our New Delhi or Kanpur campus for free career counselling and demo classes.</p>
        </div>

        <div class="pub-grid-2 enq-centres-grid">
            <?php foreach ($branches as $key => $branch): ?>
                <?php
                $cityBadge = stripos($branch['name'], 'Delhi') !== false ? 'New Delhi' : 'Kanpur';
                $mapsQuery = urlencode('Skillam Education and Technology, ' . $branch['address']);
                $mapsHref  = 'https://www.google.com/maps/search/?api=1&query=' . $mapsQuery;
                ?>
                <article class="card enq-centre-card">
                    <div class="enq-centre-head">
                        <div class="enq-centre-icon" aria-hidden="true">
                            <i class="fas fa-building"></i>
                        </div>
                        <div class="enq-centre-title-wrap">
                            <span class="enq-centre-city"><?= Response::e($cityBadge) ?></span>
                            <h3 class="enq-centre-name"><?= Response::e($branch['name']) ?></h3>
                        </div>
                    </div>

                    <div class="card-body enq-centre-body">
                        <ul class="enq-centre-details">
                            <li>
                                <i class="fas fa-location-dot" aria-hidden="true"></i>
                                <span><?= Response::e($branch['address']) ?></span>
                            </li>
                            <li>
                                <i class="fas fa-phone-alt" aria-hidden="true"></i>
                                <span>
                                    <a href="tel:<?= Response::e($branch['tel1']) ?>"><?= Response::e($branch['phone1']) ?></a>
                                    <span class="enq-sep">&bull;</span>
                                    <a href="tel:<?= Response::e($branch['tel2']) ?>"><?= Response::e($branch['phone2']) ?></a>
                                </span>
                            </li>
                            <li>
                                <i class="fas fa-envelope" aria-hidden="true"></i>
                                <a href="mailto:<?= Response::e($branch['email']) ?>"><?= Response::e($branch['email']) ?></a>
                            </li>
                        </ul>

                        <div class="enq-centre-actions">
                            <a href="tel:<?= Response::e($branch['tel2']) ?>" class="btn btn-primary btn-sm">
                                <i class="fas fa-phone-alt" aria-hidden="true"></i> Call Branch
                            </a>
                            <a href="<?= Response::e($mapsHref) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm">
                                <i class="fas fa-map-marked-alt" aria-hidden="true"></i> Map
                            </a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
