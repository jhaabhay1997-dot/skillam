<?php
/**
 * Exam Manager & Admin Assessment Console
 *
 * Accessible to: admin, exam_manager
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';

Auth::requireRole([ROLE_ADMIN, ROLE_EMPLOYEE]);

$user = Auth::user() ?? [];
$name = (string) ($user['name'] ?? 'Employee');
$role = (string) ($user['role'] ?? ROLE_EMPLOYEE);
$roleLabel = APP_ROLES[$role]['label'] ?? ucfirst(str_replace('_', ' ', $role));
$logoUrl = BASE_URL . '/images/skillam-logo.png';
$adminUrl = portal_url('admin/index.php');
$isAdminShell = ($role === ROLE_ADMIN);

if ($isAdminShell) {
    require_once dirname(__DIR__) . '/admin/_layout.php';
    admin_render_header('Exam Manager', 'exam_manager');
} else {
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= Response::e(Csrf::token()) ?>">
    <title>Exam Manager Console | Skillam</title>
    <link rel="icon" type="image/png" href="<?= Response::e($logoUrl) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= Response::e(ASSETS_URL . '/css/design-system.css') ?>">
    <link rel="stylesheet" href="<?= Response::e(ASSETS_URL . '/css/components.css') ?>">
<?php } ?>
    <style>
        body { background: var(--color-warm-cream); color: var(--color-charcoal); margin: 0; }
        .em-topbar {
            background: linear-gradient(135deg, var(--color-deep-wine), var(--color-wine));
            color: var(--color-white);
            padding: 0.875rem 1rem;
        }
        .em-topbar-inner {
            max-width: 1240px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            flex-wrap: wrap;
        }
        .em-brand {
            display: inline-flex;
            align-items: center;
            gap: 0.625rem;
            color: var(--color-white);
            text-decoration: none;
            font-family: var(--font-serif);
            font-weight: 700;
            font-size: 1.1rem;
        }
        .em-brand img { width: 34px; height: 34px; border-radius: 8px; background: #fff; padding: 2px; }
        .em-main { max-width: 1240px; margin: 1.25rem auto; padding: 0 1rem; }
        .em-tabs {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
            margin-bottom: 1rem;
        }
        .em-tab {
            padding: 0.55rem 1rem;
            border-radius: var(--radius-pill);
            border: 1px solid var(--color-border-strong);
            background: var(--color-white);
            color: var(--color-deep-wine);
            font-weight: 600;
            font-size: 0.88rem;
            cursor: pointer;
        }
        .em-tab.active {
            background: var(--color-wine);
            border-color: var(--color-wine);
            color: var(--color-white);
        }
        .em-card {
            background: var(--color-white);
            border: 1px solid var(--color-border);
            border-radius: var(--radius-xl);
            padding: 1.25rem;
            margin-bottom: 1rem;
            box-shadow: var(--shadow-xs);
        }
        .em-grid-2 {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 0.75rem;
        }
        .em-field label {
            display: block;
            font-size: 0.8rem;
            font-weight: 600;
            margin-bottom: 0.25rem;
            color: var(--color-deep-wine);
        }
        .em-input, .em-select, .em-textarea {
            width: 100%;
            padding: 0.55rem 0.75rem;
            border: 1px solid var(--color-border-strong);
            border-radius: var(--radius-md);
            background: var(--color-warm-cream);
            font-family: var(--font-sans);
            font-size: 0.9rem;
        }
        .em-table-wrap { overflow-x: auto; }
        .em-table { width: 100%; border-collapse: collapse; font-size: 0.87rem; }
        .em-table th, .em-table td {
            padding: 0.65rem 0.75rem;
            border-bottom: 1px solid var(--color-border);
            text-align: left;
            vertical-align: top;
        }
        .em-table th {
            background: var(--color-light-beige);
            color: var(--color-deep-wine);
            font-weight: 700;
        }
        .em-pill {
            display: inline-block;
            padding: 0.18rem 0.55rem;
            border-radius: var(--radius-pill);
            font-size: 0.74rem;
            font-weight: 600;
            background: var(--color-light-beige);
            color: var(--color-deep-wine);
        }
        .em-pill.ok { background: var(--color-success-soft); color: var(--color-success); }
        .em-pill.warn { background: var(--color-warning-soft); color: var(--color-warning); }
        .em-pill.bad { background: var(--color-danger-soft); color: var(--color-danger); }
        .em-modal-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(34, 16, 24, 0.45);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
            z-index: 9999;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.18s ease;
        }
        .em-modal-backdrop.open {
            opacity: 1;
            pointer-events: auto;
        }
        .em-modal {
            background: var(--color-white);
            border: 1px solid var(--color-border);
            border-radius: var(--radius-xl);
            max-width: 420px;
            width: 100%;
            padding: 1.5rem;
            text-align: center;
            box-shadow: 0 20px 45px rgba(0, 0, 0, 0.18);
            transform: translateY(8px) scale(0.98);
            transition: transform 0.18s ease;
        }
        .em-modal-backdrop.open .em-modal {
            transform: translateY(0) scale(1);
        }
        .em-modal-icon {
            width: 52px;
            height: 52px;
            border-radius: 50%;
            margin: 0 auto 0.85rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
            background: var(--color-success-soft);
            color: var(--color-success);
        }
        .em-modal-icon.error {
            background: var(--color-danger-soft);
            color: var(--color-danger);
        }
        .em-modal-title {
            font-family: var(--font-serif);
            color: var(--color-deep-wine);
            margin: 0 0 0.4rem;
            font-size: 1.25rem;
        }
        .em-modal-msg {
            color: var(--color-text-muted);
            font-size: 0.92rem;
            margin: 0 0 1.25rem;
            line-height: 1.45;
        }
        .em-modal.em-modal-lg {
            max-width: 680px;
            text-align: left;
        }
        .em-summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 0.65rem;
            margin-bottom: 1rem;
        }
        .em-stat-card {
            background: var(--color-warm-cream);
            border: 1px solid var(--color-border);
            border-radius: var(--radius-lg, 12px);
            padding: 0.75rem 0.9rem;
            cursor: pointer;
            text-align: left;
            transition: border-color 0.15s ease, background 0.15s ease, transform 0.15s ease;
        }
        .em-stat-card:hover {
            border-color: var(--color-wine);
            transform: translateY(-1px);
        }
        .em-stat-card.active {
            background: var(--color-light-beige);
            border-color: var(--color-wine);
            box-shadow: inset 0 0 0 1px var(--color-wine);
        }
        .em-stat-label {
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--color-text-muted);
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }
        .em-stat-value {
            font-family: var(--font-serif);
            font-size: 1.45rem;
            font-weight: 700;
            color: var(--color-deep-wine);
            margin-top: 0.15rem;
        }
        .em-toolbar {
            display: flex;
            gap: 0.6rem;
            flex-wrap: wrap;
            align-items: center;
            margin-bottom: 0.85rem;
        }
        .em-toolbar .em-input { flex: 1; min-width: 210px; }
        .em-toolbar .em-select { width: auto; min-width: 155px; }
        .em-table tbody tr.em-exam-row {
            cursor: pointer;
            transition: background 0.12s ease;
        }
        .em-table tbody tr.em-exam-row:hover {
            background: var(--color-warm-cream);
        }
        .em-detail-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 0.75rem;
            margin: 1rem 0;
        }
        .em-detail-item {
            background: var(--color-warm-cream);
            border: 1px solid var(--color-border);
            border-radius: var(--radius-md);
            padding: 0.6rem 0.75rem;
        }
        .em-detail-item span {
            display: block;
            font-size: 0.73rem;
            font-weight: 600;
            color: var(--color-text-muted);
            margin-bottom: 0.15rem;
        }
        .em-detail-item strong {
            font-size: 0.9rem;
            color: var(--color-deep-wine);
        }
    </style>
<?php if (!$isAdminShell): ?>
</head>
<body>
    <header class="em-topbar">
        <div class="em-topbar-inner">
            <a class="em-brand" href="<?= Response::e(Auth::dashboardUrl()) ?>">
                <img src="<?= Response::e($logoUrl) ?>" alt="Skillam Logo">
                <span>Exam Manager Console</span>
            </a>
            <div style="display:flex;align-items:center;gap:0.6rem;flex-wrap:wrap;">
                <span class="em-pill"><?= Response::e($roleLabel) ?>: <?= Response::e($name) ?></span>
                <form method="post" action="<?= Response::e(portal_url('auth/logout.php')) ?>" style="margin:0;">
                    <?= Csrf::field() ?>
                    <button type="submit" class="btn btn-secondary btn-sm">Sign Out</button>
                </form>
            </div>
        </div>
    </header>

    <main class="em-main">
<?php else: ?>
    <div class="em-main" style="max-width:none;padding:0;">
<?php endif; ?>
        <nav class="em-tabs" role="tablist">
            <button type="button" class="em-tab active" data-tab="exams"><i class="fas fa-calendar-check"></i> Exams &amp; Scheduling</button>
            <button type="button" class="em-tab" data-tab="questions"><i class="fas fa-database"></i> Question Bank</button>
            <button type="button" class="em-tab" data-tab="assign"><i class="fas fa-user-check"></i> Assign Students</button>
            <button type="button" class="em-tab" data-tab="evaluate"><i class="fas fa-pen-nib"></i> Descriptive Evaluation <span id="emPendingBadge" class="em-pill warn">0</span></button>
            <button type="button" class="em-tab" data-tab="results"><i class="fas fa-chart-column"></i> Results &amp; Export</button>
        </nav>

        <div id="emContent">
            <div class="em-card"><i class="fas fa-spinner fa-spin"></i> Loading Exam Manager Console...</div>
        </div>
<?php if (!$isAdminShell): ?>
    </main>
<?php else: ?>
    </div>
<?php endif; ?>

    <script>
        window.SKILLAM_EM_CONFIG = {
            apiUrl: <?= json_encode(BASE_URL . '/api/exam-manager/manage.php') ?>,
            csrfToken: <?= json_encode(Csrf::token()) ?>
        };
    </script>
    <script src="<?= Response::e(portal_url('exam-manager/assets/exam-manager.js')) ?>"></script>
<?php if ($isAdminShell): ?>
<?php admin_render_footer(); ?>
<?php else: ?>
</body>
</html>
<?php endif; ?>
