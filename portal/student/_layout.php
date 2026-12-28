<?php
/**
 * Shared Wine & Beige Student Portal Shell
 * Mobile-first bottom navigation + responsive desktop sidebar.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';
require_once __DIR__ . '/_context.php';

Auth::requireRole([ROLE_ADMIN, ROLE_STUDENT]);

function student_render_header(string $pageTitle, string $activeNav, array $ctx): void
{
    $logoUrl = BASE_URL . '/images/skillam-logo.png';
    $studentBase = portal_url('student');
    $avatarUrl = BASE_URL . '/api/student/avatar.php';

    $navItems = [
        ['id' => 'dashboard', 'label' => 'Home',     'full' => 'Dashboard',       'icon' => 'fa-house',     'href' => $studentBase . '/index.php'],
        ['id' => 'learning',  'label' => 'Learning', 'full' => 'Learning & LMS',  'icon' => 'fa-book-open', 'href' => $studentBase . '/learning.php'],
        ['id' => 'exams',     'label' => 'Exams',    'full' => 'Examinations',    'icon' => 'fa-file-pen',  'href' => $studentBase . '/exams.php'],
        ['id' => 'id-card',   'label' => 'ID Card',  'full' => 'Digital ID Card', 'icon' => 'fa-id-card',   'href' => $studentBase . '/id-card.php'],
        ['id' => 'profile',   'label' => 'Profile',  'full' => 'My Profile',      'icon' => 'fa-user',      'href' => $studentBase . '/profile.php'],
    ];
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="<?= Response::e(Csrf::token()) ?>">
    <title><?= Response::e($pageTitle) ?> | Skillam Student Portal</title>
    <link rel="icon" type="image/png" href="<?= Response::e($logoUrl) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= Response::e(ASSETS_URL . '/css/design-system.css') ?>">
    <link rel="stylesheet" href="<?= Response::e(ASSETS_URL . '/css/components.css') ?>">
    <link rel="stylesheet" href="<?= Response::e(ASSETS_URL . '/css/notifications.css') ?>">
    <link rel="stylesheet" href="<?= Response::e($studentBase . '/assets/student.css') ?>">
</head>
<body>
<div class="st-shell">
    <div id="stBackdrop" class="st-backdrop"></div>

    <aside id="stSidebar" class="st-sidebar" aria-label="Student Navigation">
        <a class="st-brand" href="<?= Response::e($studentBase . '/index.php') ?>">
            <img src="<?= Response::e($logoUrl) ?>" alt="Skillam Logo">
            <div>
                <div class="st-brand-title">Skillam</div>
                <div class="st-brand-sub">Student Portal</div>
            </div>
        </a>

        <div class="st-sidebar-profile">
            <img src="<?= Response::e($avatarUrl) ?>" alt="<?= Response::e($ctx['display_name']) ?>" class="st-sidebar-avatar">
            <div class="st-sidebar-meta">
                <div class="st-sidebar-name"><?= Response::e($ctx['display_name']) ?></div>
                <div class="st-sidebar-ucard">ID: <?= Response::e($ctx['user_id']) ?></div>
            </div>
        </div>

        <nav class="st-nav">
            <div class="st-nav-section">Student Workspace</div>
            <?php foreach ($navItems as $item): ?>
                <a class="st-nav-link <?= $activeNav === $item['id'] ? 'active' : '' ?>" href="<?= Response::e($item['href']) ?>">
                    <i class="fas <?= Response::e($item['icon']) ?>" aria-hidden="true"></i>
                    <span><?= Response::e($item['full']) ?></span>
                </a>
            <?php endforeach; ?>

            <div class="st-nav-section">Quick Links</div>
            <a class="st-nav-link" href="<?= Response::e(portal_url('test/')) ?>">
                <i class="fas fa-laptop-code" aria-hidden="true"></i>
                <span>Open Test Portal</span>
            </a>
            <a class="st-nav-link" href="<?= Response::e(PUBLIC_URL . '/index.php') ?>" target="_blank" rel="noopener">
                <i class="fas fa-globe" aria-hidden="true"></i>
                <span>Skillam Website</span>
            </a>
        </nav>

        <div class="st-sidebar-foot">
            <form method="post" action="<?= Response::e(portal_url('auth/logout.php')) ?>" style="margin:0;">
                <?= Csrf::field() ?>
                <button type="submit" class="st-logout-btn">
                    <i class="fas fa-right-from-bracket" aria-hidden="true"></i>
                    <span>Sign Out</span>
                </button>
            </form>
        </div>
    </aside>

    <div class="st-main">
        <header class="st-topbar">
            <div class="st-topbar-left">
                <button type="button" id="stMenuToggle" class="st-menu-btn" aria-label="Open Menu">
                    <i class="fas fa-bars"></i>
                </button>
                <a href="<?= Response::e($studentBase . '/index.php') ?>" class="st-mobile-logo">
                    <img src="<?= Response::e($logoUrl) ?>" alt="Skillam">
                </a>
                <div>
                    <h1 class="st-page-title"><?= Response::e($pageTitle) ?></h1>
                </div>
            </div>
            <div class="st-topbar-right">
                <div class="sk-notif-wrap" data-notif-widget data-notif-api="<?= Response::e(BASE_URL . '/api/notifications.php') ?>">
                    <button type="button" class="sk-notif-bell" aria-label="Open Notifications" title="Notifications">
                        <i class="fas fa-bell"></i>
                        <span class="sk-notif-badge" style="display:none;">0</span>
                    </button>
                </div>
                <a href="<?= Response::e($studentBase . '/id-card.php') ?>" class="st-id-pill" title="Digital Student ID">
                    <i class="fas fa-id-card"></i>
                    <span><?= Response::e($ctx['user_id']) ?></span>
                </a>
                <a href="<?= Response::e($studentBase . '/profile.php') ?>" class="st-topbar-avatar" title="My Profile">
                    <img src="<?= Response::e($avatarUrl) ?>" alt="<?= Response::e($ctx['display_name']) ?>">
                </a>
            </div>
        </header>

        <main class="st-content">
            <?php if ($ctx['is_admin_preview']): ?>
                <div class="st-alert st-alert-info" role="status">
                    <i class="fas fa-circle-info"></i>
                    <div>
                        <strong>Admin Preview Mode:</strong> You are signed in as an Administrator without a linked student record.
                        Student-scoped tables are empty here. <a href="<?= Response::e(portal_url('admin/')) ?>" style="color:inherit;font-weight:700;text-decoration:underline;">Return to Admin EMS</a>
                    </div>
                </div>
            <?php endif; ?>
    <?php
}

function student_render_footer(string $activeNav, array $ctx): void
{
    $studentBase = portal_url('student');
    $navItems = [
        ['id' => 'dashboard', 'label' => 'Home',     'icon' => 'fa-house',     'href' => $studentBase . '/index.php'],
        ['id' => 'learning',  'label' => 'Learning', 'icon' => 'fa-book-open', 'href' => $studentBase . '/learning.php'],
        ['id' => 'exams',     'label' => 'Exams',    'icon' => 'fa-file-pen',  'href' => $studentBase . '/exams.php'],
        ['id' => 'id-card',   'label' => 'ID Card',  'icon' => 'fa-id-card',   'href' => $studentBase . '/id-card.php'],
        ['id' => 'profile',   'label' => 'Profile',  'icon' => 'fa-user',      'href' => $studentBase . '/profile.php'],
    ];
    ?>
        </main>
    </div>

    <nav class="st-bottom-nav" aria-label="Mobile Navigation">
        <?php foreach ($navItems as $item): ?>
            <a class="st-bottom-link <?= $activeNav === $item['id'] ? 'active' : '' ?>" href="<?= Response::e($item['href']) ?>">
                <i class="fas <?= Response::e($item['icon']) ?>" aria-hidden="true"></i>
                <span><?= Response::e($item['label']) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
</div>

<div id="stToastContainer" class="st-toast-container" aria-live="polite"></div>
<script>window.SKILLAM_BASE = <?= json_encode(BASE_URL, JSON_UNESCAPED_SLASHES) ?>;</script>
<script src="<?= Response::e($studentBase . '/assets/student.js') ?>"></script>
<script src="<?= Response::e(ASSETS_URL . '/js/notifications.js') ?>"></script>
</body>
</html>
    <?php
}
