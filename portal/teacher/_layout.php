<?php
/**
 * Shared Wine & Beige Teacher Portal Shell
 * Mobile-first bottom navigation + responsive desktop sidebar.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';
require_once __DIR__ . '/_context.php';

Auth::requireRole([ROLE_ADMIN, ROLE_EMPLOYEE]);

function teacher_render_header(string $pageTitle, string $activeNav, array $ctx): void
{
    $logoUrl = BASE_URL . '/images/skillam-logo.png';
    $teacherBase = portal_url('teacher');

    $navItems = [
        ['id' => 'dashboard',     'label' => 'Home',     'full' => 'Dashboard',            'icon' => 'fa-house',           'href' => $teacherBase . '/index.php'],
        ['id' => 'students',      'label' => 'Students', 'full' => 'Batches & Students',   'icon' => 'fa-user-graduate',   'href' => $teacherBase . '/students.php'],
        ['id' => 'attendance',    'label' => 'Attend',   'full' => 'Attendance',           'icon' => 'fa-clipboard-check', 'href' => $teacherBase . '/attendance.php'],
        ['id' => 'materials',     'label' => 'LMS',      'full' => 'Learning Materials',   'icon' => 'fa-book-open',       'href' => $teacherBase . '/materials.php'],
        ['id' => 'assignments',   'label' => 'Tasks',    'full' => 'Assignments & Grading','icon' => 'fa-list-check',      'href' => $teacherBase . '/assignments.php'],
        ['id' => 'tests',         'label' => 'Tests',    'full' => 'Tests & Analytics',    'icon' => 'fa-chart-column',    'href' => $teacherBase . '/tests.php'],
        ['id' => 'announcements', 'label' => 'Notices',  'full' => 'Batch Announcements',  'icon' => 'fa-bullhorn',        'href' => $teacherBase . '/announcements.php'],
        ['id' => 'profile',       'label' => 'Profile',  'full' => 'My Profile',           'icon' => 'fa-user-tie',        'href' => $teacherBase . '/profile.php'],
    ];
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="<?= Response::e(Csrf::token()) ?>">
    <title><?= Response::e($pageTitle) ?> | Skillam Teacher Portal</title>
    <link rel="icon" type="image/png" href="<?= Response::e($logoUrl) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= Response::e(ASSETS_URL . '/css/design-system.css') ?>">
    <link rel="stylesheet" href="<?= Response::e(ASSETS_URL . '/css/components.css') ?>">
    <link rel="stylesheet" href="<?= Response::e(ASSETS_URL . '/css/notifications.css') ?>">
    <link rel="stylesheet" href="<?= Response::e($teacherBase . '/assets/teacher.css') ?>">
</head>
<body>
<div class="tr-shell">
    <div id="trBackdrop" class="tr-backdrop"></div>

    <aside id="trSidebar" class="tr-sidebar" aria-label="Teacher Navigation">
        <a class="tr-brand" href="<?= Response::e($teacherBase . '/index.php') ?>">
            <img src="<?= Response::e($logoUrl) ?>" alt="Skillam Logo">
            <div>
                <div class="tr-brand-title">Skillam</div>
                <div class="tr-brand-sub">Teacher Portal</div>
            </div>
        </a>

        <div class="tr-sidebar-profile">
            <div class="tr-sidebar-avatar"><?= Response::e($ctx['initials']) ?></div>
            <div class="tr-sidebar-meta">
                <div class="tr-sidebar-name"><?= Response::e($ctx['display_name']) ?></div>
                <div class="tr-sidebar-role"><?= Response::e($ctx['specialization']) ?></div>
            </div>
        </div>

        <nav class="tr-nav">
            <div class="tr-nav-section">Teaching Workspace</div>
            <?php foreach ($navItems as $item): ?>
                <a class="tr-nav-link <?= $activeNav === $item['id'] ? 'active' : '' ?>" href="<?= Response::e($item['href']) ?>">
                    <i class="fas <?= Response::e($item['icon']) ?>" aria-hidden="true"></i>
                    <span><?= Response::e($item['full']) ?></span>
                </a>
            <?php endforeach; ?>

            <?php if (in_array($ctx['role'], [ROLE_ADMIN], true)): ?>
                <div class="tr-nav-section">Administration</div>
                <a class="tr-nav-link" href="<?= Response::e(portal_url('admin/')) ?>">
                    <i class="fas fa-shield-halved" aria-hidden="true"></i>
                    <span>Admin EMS</span>
                </a>
            <?php endif; ?>
        </nav>

        <div class="tr-sidebar-foot">
            <form method="post" action="<?= Response::e(portal_url('auth/logout.php')) ?>" style="margin:0;">
                <?= Csrf::field() ?>
                <button type="submit" class="tr-logout-btn">
                    <i class="fas fa-right-from-bracket" aria-hidden="true"></i>
                    <span>Sign Out</span>
                </button>
            </form>
        </div>
    </aside>

    <div class="tr-main">
        <header class="tr-topbar">
            <div class="tr-topbar-left">
                <button type="button" id="trMenuToggle" class="tr-menu-btn" aria-label="Open Menu">
                    <i class="fas fa-bars"></i>
                </button>
                <a href="<?= Response::e($teacherBase . '/index.php') ?>" class="tr-mobile-logo">
                    <img src="<?= Response::e($logoUrl) ?>" alt="Skillam">
                </a>
                <div>
                    <h1 class="tr-page-title"><?= Response::e($pageTitle) ?></h1>
                </div>
            </div>
            <div class="tr-topbar-right">
                <div class="sk-notif-wrap" data-notif-widget data-notif-api="<?= Response::e(BASE_URL . '/api/notifications.php') ?>">
                    <button type="button" class="sk-notif-bell" aria-label="Open Notifications" title="Notifications">
                        <i class="fas fa-bell"></i>
                        <span class="sk-notif-badge" style="display:none;">0</span>
                    </button>
                </div>
                <span class="tr-batch-pill" title="Assigned Batches">
                    <i class="fas fa-layer-group"></i>
                    <span><?= count($ctx['batches']) ?> Batch<?= count($ctx['batches']) === 1 ? '' : 'es' ?></span>
                </span>
                <a href="<?= Response::e($teacherBase . '/profile.php') ?>" class="tr-topbar-avatar" title="My Profile">
                    <?= Response::e($ctx['initials']) ?>
                </a>
            </div>
        </header>

        <main class="tr-content">
            <?php if ($ctx['is_admin_preview']): ?>
                <div class="tr-alert tr-alert-info" role="status">
                    <i class="fas fa-circle-info"></i>
                    <div>
                        <strong>Admin Preview Mode:</strong> You are signed in as an Administrator without a linked faculty profile.
                        You are previewing active batches. <a href="<?= Response::e(portal_url('admin/')) ?>" style="color:inherit;font-weight:700;text-decoration:underline;">Return to Admin EMS</a>
                    </div>
                </div>
            <?php elseif ($ctx['faculty'] === null): ?>
                <div class="tr-alert tr-alert-warn" role="status">
                    <i class="fas fa-triangle-exclamation"></i>
                    <div>
                        <strong>Faculty Profile Not Linked:</strong> Your user account is not yet linked to an active faculty profile. Please contact the Administrator to assign your batches.
                    </div>
                </div>
            <?php endif; ?>
    <?php
}

function teacher_render_footer(string $activeNav, array $ctx): void
{
    $teacherBase = portal_url('teacher');
    $bottomNav = [
        ['id' => 'dashboard',   'label' => 'Home',     'icon' => 'fa-house',           'href' => $teacherBase . '/index.php'],
        ['id' => 'students',    'label' => 'Students', 'icon' => 'fa-user-graduate',   'href' => $teacherBase . '/students.php'],
        ['id' => 'attendance',  'label' => 'Attend',   'icon' => 'fa-clipboard-check', 'href' => $teacherBase . '/attendance.php'],
        ['id' => 'materials',   'label' => 'LMS',      'icon' => 'fa-book-open',       'href' => $teacherBase . '/materials.php'],
        ['id' => 'assignments', 'label' => 'Tasks',    'icon' => 'fa-list-check',      'href' => $teacherBase . '/assignments.php'],
    ];
    ?>
        </main>
    </div>

    <nav class="tr-bottom-nav" aria-label="Mobile Navigation">
        <?php foreach ($bottomNav as $item): ?>
            <a class="tr-bottom-link <?= $activeNav === $item['id'] ? 'active' : '' ?>" href="<?= Response::e($item['href']) ?>">
                <i class="fas <?= Response::e($item['icon']) ?>" aria-hidden="true"></i>
                <span><?= Response::e($item['label']) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
</div>

<div id="trToast" class="tr-toast" role="status" aria-live="polite"></div>
<script src="<?= Response::e($teacherBase . '/assets/teacher.js') ?>"></script>
<script src="<?= Response::e(ASSETS_URL . '/js/notifications.js') ?>"></script>
</body>
</html>
    <?php
}
