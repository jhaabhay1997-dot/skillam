<?php
/**
 * Shared Wine & Beige Admin EMS Shell
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';

Auth::requireRole([ROLE_ADMIN]);

function admin_render_header(string $pageTitle, string $activeNav): void
{
    $user = Auth::user() ?? [];
    $name = (string) ($user['name'] ?? 'Admin');
    $role = (string) ($user['role'] ?? ROLE_ADMIN);
    $roleLabel = APP_ROLES[$role]['label'] ?? ucfirst(str_replace('_', ' ', $role));
    $logoUrl = BASE_URL . '/images/skillam-logo.png';
    $adminBase = portal_url('admin');

    $navItems = [
        ['group' => 'Overview', 'items' => [
            ['id' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'fa-chart-pie', 'href' => $adminBase . '/index.php'],
        ]],
        ['group' => 'Academics & Admissions', 'items' => [
            ['id' => 'courses', 'label' => 'Courses & Batches', 'icon' => 'fa-book-open', 'href' => $adminBase . '/courses.php'],
            ['id' => 'enquiries', 'label' => 'Enquiries Pipeline', 'icon' => 'fa-headset', 'href' => $adminBase . '/enquiries.php'],
            ['id' => 'counsellor', 'label' => 'Applications & Counsellor', 'icon' => 'fa-file-signature', 'href' => portal_url('counsellor/index.php')],
            ['id' => 'faculty', 'label' => 'Faculty & Trainers', 'icon' => 'fa-chalkboard-user', 'href' => $adminBase . '/faculty.php'],
            ['id' => 'attendance', 'label' => 'Attendance', 'icon' => 'fa-calendar-check', 'href' => $adminBase . '/attendance.php'],
            ['id' => 'exam_manager', 'label' => 'Exam Manager', 'icon' => 'fa-file-pen', 'href' => portal_url('exam-manager/index.php')],
        ]],
        ['group' => 'Platform & Governance', 'items' => [
            ['id' => 'cms', 'label' => 'CMS Content', 'icon' => 'fa-newspaper', 'href' => $adminBase . '/cms.php'],
            ['id' => 'gallery', 'label' => 'Gallery Manager', 'icon' => 'fa-images', 'href' => $adminBase . '/gallery.php'],
            ['id' => 'reports', 'label' => 'Reports & Analytics', 'icon' => 'fa-chart-line', 'href' => $adminBase . '/reports.php'],
            ['id' => 'users', 'label' => 'Users', 'icon' => 'fa-user-shield', 'href' => $adminBase . '/users.php'],
        ]],
    ];
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= Response::e(Csrf::token()) ?>">
    <title><?= Response::e($pageTitle) ?> | Skillam Admin EMS</title>
    <link rel="icon" type="image/png" href="<?= Response::e($logoUrl) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= Response::e(ASSETS_URL . '/css/design-system.css') ?>">
    <link rel="stylesheet" href="<?= Response::e(ASSETS_URL . '/css/components.css') ?>">
    <link rel="stylesheet" href="<?= Response::e(ASSETS_URL . '/css/notifications.css') ?>">
    <link rel="stylesheet" href="<?= Response::e($adminBase . '/assets/admin.css') ?>">
</head>
<body>
<div class="ems-shell">
    <div id="emsBackdrop" class="ems-backdrop"></div>
    <aside id="emsSidebar" class="ems-sidebar" aria-label="Admin Navigation">
        <a class="ems-brand" href="<?= Response::e($adminBase . '/index.php') ?>">
            <img src="<?= Response::e($logoUrl) ?>" alt="Skillam Logo">
            <div>
                <div class="ems-brand-title">Skillam EMS</div>
                <div class="ems-brand-sub">Admin Control</div>
            </div>
        </a>
        <nav class="ems-nav">
            <?php foreach ($navItems as $group): ?>
                <div class="ems-nav-section"><?= Response::e($group['group']) ?></div>
                <?php foreach ($group['items'] as $item): ?>
                    <a class="ems-nav-link <?= $activeNav === $item['id'] ? 'active' : '' ?>" href="<?= Response::e($item['href']) ?>" title="<?= Response::e($item['label']) ?>">
                        <i class="fas <?= Response::e($item['icon']) ?>" aria-hidden="true"></i>
                        <span><?= Response::e($item['label']) ?></span>
                    </a>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </nav>
        <div class="ems-sidebar-foot">
            <div>Signed in as <strong><?= Response::e($name) ?></strong></div>
            <div style="opacity:0.8;"><?= Response::e($roleLabel) ?></div>
        </div>
    </aside>

    <div class="ems-main">
        <header class="ems-topbar">
            <div class="ems-topbar-left">
                <button type="button" id="emsMenuToggle" class="ems-menu-btn" aria-label="Toggle Navigation">
                    <i class="fas fa-bars"></i>
                </button>
                <h1 class="ems-page-title"><?= Response::e($pageTitle) ?></h1>
            </div>
            <div class="ems-topbar-right">
                <div class="sk-notif-wrap" data-notif-widget data-notif-api="<?= Response::e(BASE_URL . '/api/notifications.php') ?>">
                    <button type="button" class="sk-notif-bell" aria-label="Open Notifications" title="Notifications">
                        <i class="fas fa-bell"></i>
                        <span class="sk-notif-badge" style="display:none;">0</span>
                    </button>
                </div>
                <a href="<?= Response::e(PUBLIC_URL . '/index.php') ?>" class="btn btn-secondary btn-sm" target="_blank" rel="noopener">
                    <i class="fas fa-globe"></i> Public Site
                </a>
                <span class="ems-role-badge">
                    <i class="fas fa-shield-halved"></i> <?= Response::e($roleLabel) ?>
                </span>
                <form method="post" action="<?= Response::e(portal_url('auth/logout.php')) ?>" style="margin:0;">
                    <?= Csrf::field() ?>
                    <button type="submit" class="btn btn-outline btn-sm">
                        <i class="fas fa-right-from-bracket"></i> Sign Out
                    </button>
                </form>
            </div>
        </header>
        <main class="ems-content">
    <?php
}

function admin_render_footer(): void
{
    $adminBase = portal_url('admin');
    ?>
        </main>
    </div>
</div>
<script src="<?= Response::e($adminBase . '/assets/admin.js') ?>"></script>
<script src="<?= Response::e(ASSETS_URL . '/js/notifications.js') ?>"></script>
</body>
</html>
    <?php
}
