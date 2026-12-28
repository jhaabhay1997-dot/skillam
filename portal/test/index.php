<?php
/**
 * Distraction-Free Mobile-First Online Examination Portal
 * Replaces legacy Test/Test/ UI while preserving all historical data.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';

Auth::requireRole([ROLE_ADMIN, ROLE_EMPLOYEE, ROLE_STUDENT]);

$user = Auth::user() ?? [];
$logoUrl = BASE_URL . '/images/skillam-logo.png';
$backUrl = Auth::role() === ROLE_STUDENT ? portal_url('student/exams.php') : Auth::dashboardUrl();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= Response::e(Csrf::token()) ?>">
    <title>Online Examination Portal | Skillam EdTech</title>
    <link rel="icon" type="image/png" href="<?= Response::e($logoUrl) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= Response::e(ASSETS_URL . '/css/design-system.css') ?>">
    <link rel="stylesheet" href="<?= Response::e(ASSETS_URL . '/css/components.css') ?>">
    <link rel="stylesheet" href="<?= Response::e(portal_url('test/assets/test.css')) ?>">
</head>
<body class="tp-body">
    <header class="tp-topbar">
        <div class="tp-topbar-inner">
            <a class="tp-brand" href="<?= Response::e($backUrl) ?>">
                <img src="<?= Response::e($logoUrl) ?>" alt="Skillam Logo">
                <div>
                    <div class="tp-brand-title" id="tpTopTitle">Online Examination Portal</div>
                    <div class="tp-brand-sub" id="tpTopSub"><?= Response::e((string) ($user['name'] ?? 'Student')) ?></div>
                </div>
            </a>
            <div class="tp-top-actions">
                <span class="tp-save-pill" id="tpSavePill" style="display:none;">
                    <i class="fas fa-cloud-check" aria-hidden="true"></i> <span>Saved</span>
                </span>
                <span class="tp-timer" id="tpTimer" style="display:none;" aria-live="polite">
                    <i class="fas fa-clock" aria-hidden="true"></i>
                    <span id="tpTimerVal">00:00</span>
                </span>
                <button type="button" class="btn btn-secondary btn-sm tp-mobile-only" id="tpPaletteToggle" style="display:none;">
                    <i class="fas fa-th" aria-hidden="true"></i> Questions Grid
                </button>
                <a href="<?= Response::e($backUrl) ?>" class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrow-left" aria-hidden="true"></i> Portal
                </a>
            </div>
        </div>
    </header>

    <main class="tp-main" id="tpApp">
        <div class="tp-card"><i class="fas fa-spinner fa-spin"></i> Loading examination portal...</div>
    </main>

    <script>
        window.SKILLAM_TEST_CONFIG = {
            apiUrl: <?= json_encode(BASE_URL . '/api/test/session.php') ?>,
            csrfToken: <?= json_encode(Csrf::token()) ?>
        };
    </script>
    <script src="<?= Response::e(portal_url('test/assets/test.js')) ?>"></script>
</body>
</html>
