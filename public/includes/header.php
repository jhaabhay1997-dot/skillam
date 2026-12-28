<?php
/**
 * Public Website Header & Navigation Partial
 *
 * Expected optional variables before include:
 *   $pageTitle       (string)
 *   $pageDescription (string)
 *   $activeNav       (string: 'aviation'|'about'|'english'|'computer'|'gallery'|'stories'|'faqs'|'contact')
 */

declare(strict_types=1);

$pageTitle       = $pageTitle ?? 'Skillam | Aviation, Cabin Crew, Spoken English & Computer Training';
$pageDescription = $pageDescription ?? 'Skillam is a career-focused institute in Delhi and Kanpur offering Aviation Training, Cabin Crew, Ground Staff, Hospitality, Spoken English, Personality Development, and Computer Courses.';
$activeNav       = $activeNav ?? 'aviation';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= Response::e($pageTitle) ?></title>
    <meta name="description" content="<?= Response::e($pageDescription) ?>">
    <link rel="icon" type="image/png" href="<?= Response::e(skillam_url('images/skillam-logo.png')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= Response::e(ASSETS_URL . '/css/design-system.css') ?>">
    <link rel="stylesheet" href="<?= Response::e(ASSETS_URL . '/css/components.css') ?>">
    <link rel="stylesheet" href="<?= Response::e(ASSETS_URL . '/css/public.css') ?>">
</head>
<body>
    <!-- Sticky Main Header -->
    <header class="pub-header" id="pubHeader">
        <div class="container pub-nav-inner">
            <a class="pub-brand" href="<?= Response::e(skillam_url('/')) ?>" aria-label="Skillam Home">
                <img class="pub-brand-logo" src="<?= Response::e(skillam_url('images/skillam-logo-wordmark.png')) ?>" alt="Skillam">
            </a>

            <nav class="pub-nav" aria-label="Primary Navigation">
                <ul class="pub-nav-list">
                    <li><a class="pub-nav-link <?= $activeNav === 'aviation' ? 'is-active' : '' ?>" href="<?= Response::e(skillam_url('/')) ?>">Home</a></li>
                    <li><a class="pub-nav-link <?= $activeNav === 'computer' ? 'is-active' : '' ?>" href="<?= Response::e(public_url('courses/computer.php')) ?>">Computer</a></li>
                    <li><a class="pub-nav-link <?= $activeNav === 'english' ? 'is-active' : '' ?>" href="<?= Response::e(public_url('courses/english.php')) ?>">Language</a></li>
                    <li><a class="pub-nav-link <?= $activeNav === 'gallery' ? 'is-active' : '' ?>" href="<?= Response::e(public_url('gallery.php')) ?>">Gallery</a></li>
                    <li><a class="pub-nav-link <?= $activeNav === 'about' ? 'is-active' : '' ?>" href="<?= Response::e(public_url('about.php')) ?>">About Us</a></li>
                    <li><a class="pub-nav-link <?= $activeNav === 'contact' ? 'is-active' : '' ?>" href="<?= Response::e(public_url('contact.php') . '#centres') ?>">Contact Us</a></li>
                </ul>
            </nav>

            <div class="pub-nav-actions">
                <div class="pub-phone-stack">
                    <a href="tel:+918130846706" class="pub-phone-link" aria-label="Mobile 8130846706">
                        <i class="fas fa-mobile-screen-button" aria-hidden="true"></i> 8130846706
                    </a>
                </div>
                <a href="<?= Response::e(public_url('contact.php')) ?>" class="btn btn-sm pub-btn-cta">Enquire Now</a>
                <a href="<?= Response::e(skillam_url('portal/auth/login.php')) ?>" class="btn btn-sm pub-btn-portal">
                    <i class="fas fa-right-to-bracket"></i> Login
                </a>
                <button type="button" class="pub-hamburger" data-drawer-open="#mobileNavDrawer" aria-label="Open menu">
                    <i class="fas fa-bars"></i>
                </button>
            </div>
        </div>
    </header>

    <!-- Mobile Navigation Drawer -->
    <div class="drawer-backdrop"></div>
    <aside class="drawer" id="mobileNavDrawer" aria-hidden="true" aria-label="Mobile Navigation">
        <div class="pub-drawer-head">
            <a class="pub-brand" href="<?= Response::e(skillam_url('/')) ?>" aria-label="Skillam Home">
                <img class="pub-brand-logo pub-brand-logo--sm" src="<?= Response::e(skillam_url('images/skillam-logo-wordmark.png')) ?>" alt="Skillam">
            </a>
            <button type="button" class="pub-drawer-close" data-drawer-close aria-label="Close menu">&times;</button>
        </div>
        <div class="pub-drawer-body">
            <a class="pub-drawer-link <?= $activeNav === 'aviation' ? 'is-active' : '' ?>" href="<?= Response::e(skillam_url('/')) ?>">Home</a>
            <a class="pub-drawer-link <?= $activeNav === 'computer' ? 'is-active' : '' ?>" href="<?= Response::e(public_url('courses/computer.php')) ?>">Computer &amp; IT</a>
            <a class="pub-drawer-link <?= $activeNav === 'english' ? 'is-active' : '' ?>" href="<?= Response::e(public_url('courses/english.php')) ?>">Language</a>
            <a class="pub-drawer-link <?= $activeNav === 'gallery' ? 'is-active' : '' ?>" href="<?= Response::e(public_url('gallery.php')) ?>">Gallery</a>
            <a class="pub-drawer-link <?= $activeNav === 'about' ? 'is-active' : '' ?>" href="<?= Response::e(public_url('about.php')) ?>">About Us</a>
            <a class="pub-drawer-link <?= $activeNav === 'contact' ? 'is-active' : '' ?>" href="<?= Response::e(public_url('contact.php') . '#centres') ?>">Contact Us</a>

            <div class="pub-drawer-group" style="margin-top: var(--space-4);">
                <div class="pub-drawer-group-title">Portal</div>
                <a class="pub-drawer-sublink" href="<?= Response::e(skillam_url('portal/auth/login.php')) ?>"><i class="fas fa-right-to-bracket"></i> Login</a>
            </div>

            <div style="margin-top: var(--space-5); display: grid; gap: var(--space-2);">
                <a href="<?= Response::e(public_url('contact.php')) ?>" class="btn btn-primary btn-block">Enquire Now</a>
                <a href="tel:01145066413" class="btn btn-outline btn-block"><i class="fas fa-phone" aria-hidden="true"></i> 011-45066413</a>
                <a href="tel:+918130846706" class="btn btn-outline btn-block"><i class="fas fa-mobile-screen-button" aria-hidden="true"></i> 8130846706</a>
            </div>
        </div>
    </aside>
