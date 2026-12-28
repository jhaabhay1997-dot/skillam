<?php
/**
 * Shared Wine & Beige Mobile-First Layout for Auth Pages
 */

declare(strict_types=1);

function render_auth_header(string $title, string $subtitle = ''): void
{
    $logoUrl = BASE_URL . '/images/skillam-logo.png';
    $homeUrl = PUBLIC_URL . '/index.php';
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= Response::e($title) ?> | Skillam</title>
    <link rel="icon" type="image/png" href="<?= Response::e($logoUrl) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= Response::e(ASSETS_URL . '/css/design-system.css') ?>">
    <link rel="stylesheet" href="<?= Response::e(ASSETS_URL . '/css/components.css') ?>">
    <style>
        body {
            background: var(--color-warm-cream);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            color: var(--color-charcoal);
        }

        .auth-shell {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem 1rem;
        }

        .auth-card {
            width: 100%;
            max-width: 420px;
            background: var(--color-white);
            border: 1px solid var(--color-border);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-md);
            overflow: hidden;
        }

        .auth-header {
            padding: 1.75rem 1.5rem 1.25rem;
            text-align: center;
            border-bottom: 1px solid var(--color-light-beige);
        }

        .auth-brand-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--color-deep-wine);
            text-decoration: none;
            margin-bottom: 0.75rem;
        }

        .auth-brand-link img {
            width: 34px;
            height: 34px;
            border-radius: 8px;
            object-fit: contain;
        }

        .auth-brand-link span {
            font-family: var(--font-serif);
            font-size: 1.15rem;
            font-weight: 700;
        }

        .auth-title {
            margin: 0;
            font-family: var(--font-serif);
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--color-deep-wine);
        }

        .auth-subtitle {
            margin: 0.25rem 0 0;
            font-size: var(--text-sm);
            color: var(--color-text-muted);
        }

        .auth-body {
            padding: 1.5rem;
        }

        .auth-pw-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }

        .auth-pw-wrap .form-control {
            padding-right: 2.75rem;
        }

        .auth-pw-toggle {
            position: absolute;
            right: 0.35rem;
            width: 36px;
            height: 36px;
            border: none;
            background: transparent;
            color: var(--color-text-muted);
            border-radius: var(--radius-sm);
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .auth-pw-toggle:hover {
            color: var(--color-wine);
            background: var(--color-light-beige);
        }

        .auth-alert {
            padding: 0.7rem 0.9rem;
            border-radius: var(--radius-md);
            font-size: var(--text-sm);
            margin-bottom: 1rem;
            display: flex;
            align-items: flex-start;
            gap: 0.5rem;
        }

        .auth-alert i {
            margin-top: 0.15rem;
            flex-shrink: 0;
        }

        .auth-alert-error {
            background: var(--color-danger-soft);
            color: var(--color-danger);
            border: 1px solid rgba(184, 58, 75, 0.25);
        }

        .auth-alert-success {
            background: var(--color-success-soft);
            color: var(--color-success);
            border: 1px solid rgba(46, 125, 91, 0.25);
        }

        .auth-hint {
            font-size: var(--text-xs);
            color: var(--color-text-muted);
            margin-top: 0.3rem;
        }

        .auth-links {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-top: 1.25rem;
            padding-top: 1rem;
            border-top: 1px solid var(--color-border);
            font-size: var(--text-xs);
            color: var(--color-text-muted);
        }

        .auth-links a {
            color: var(--color-wine);
            font-weight: 600;
            text-decoration: none;
        }

        .auth-links a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
<div class="auth-shell">
    <main class="auth-card">
        <header class="auth-header">
            <a class="auth-brand-link" href="<?= Response::e($homeUrl) ?>">
                <img src="<?= Response::e($logoUrl) ?>" alt="Skillam Logo">
                <span>Skillam</span>
            </a>
            <h1 class="auth-title"><?= Response::e($title) ?></h1>
            <?php if ($subtitle !== ''): ?>
                <p class="auth-subtitle"><?= Response::e($subtitle) ?></p>
            <?php endif; ?>
        </header>
        <div class="auth-body">
    <?php
}

function render_auth_footer(): void
{
    ?>
        </div>
    </main>
</div>
</body>
</html>
    <?php
}
