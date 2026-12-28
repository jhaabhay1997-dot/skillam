<?php
/**
 * Shared Wine & Beige Portal Shell (for Role-Protected Portal Landing Pages)
 */

declare(strict_types=1);

function render_portal_shell(string $portalTitle, string $portalSubtitle, string $badgeText): void
{
    $user = Auth::user() ?? [];
    $name = (string) ($user['name'] ?? 'User');
    $role = (string) ($user['role'] ?? 'student');
    $roleLabel = APP_ROLES[$role]['label'] ?? ucfirst(str_replace('_', ' ', $role));
    $logoUrl = BASE_URL . '/images/skillam-logo.png';
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= Response::e($portalTitle) ?> | Skillam</title>
    <link rel="icon" type="image/png" href="<?= Response::e($logoUrl) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= Response::e(ASSETS_URL . '/css/design-system.css') ?>">
    <link rel="stylesheet" href="<?= Response::e(ASSETS_URL . '/css/components.css') ?>">
    <style>
        body { background: var(--color-warm-cream); color: var(--color-charcoal); margin: 0; }
        .p-topbar {
            background: linear-gradient(135deg, var(--color-deep-wine), var(--color-wine));
            color: var(--color-white);
            padding: 0.875rem 1rem;
        }
        .p-topbar-inner {
            max-width: 1120px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
        }
        .p-brand {
            display: inline-flex;
            align-items: center;
            gap: 0.625rem;
            color: var(--color-white);
            text-decoration: none;
            font-family: var(--font-serif);
            font-weight: 700;
            font-size: 1.125rem;
        }
        .p-brand img {
            width: 34px;
            height: 34px;
            border-radius: 8px;
            background: var(--color-white);
            padding: 2px;
        }
        .p-user-bar {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            flex-wrap: wrap;
        }
        .p-role-pill {
            background: rgba(255, 255, 255, 0.16);
            border: 1px solid rgba(255, 255, 255, 0.28);
            color: var(--color-white);
            padding: 0.25rem 0.65rem;
            border-radius: var(--radius-pill);
            font-size: var(--text-xs);
            font-weight: 600;
        }
        .p-main {
            max-width: 1120px;
            margin: 1.5rem auto;
            padding: 0 1rem;
        }
        .p-card {
            background: var(--color-white);
            border: 1px solid var(--color-border);
            border-radius: var(--radius-xl);
            padding: 1.5rem;
            box-shadow: var(--shadow-sm);
        }
    </style>
</head>
<body>
    <header class="p-topbar">
        <div class="p-topbar-inner">
            <a class="p-brand" href="<?= Response::e(Auth::dashboardUrl()) ?>">
                <img src="<?= Response::e($logoUrl) ?>" alt="Skillam Logo">
                <span>Skillam Portal</span>
            </a>
            <div class="p-user-bar">
                <span class="p-role-pill"><?= Response::e($roleLabel) ?></span>
                <span style="font-size:var(--text-sm);font-weight:600;"><?= Response::e($name) ?></span>
                <form method="post" action="<?= Response::e(portal_url('auth/logout.php')) ?>" style="margin:0;">
                    <?= Csrf::field() ?>
                    <button type="submit" class="btn btn-secondary btn-sm">
                        <i class="fas fa-right-from-bracket" aria-hidden="true"></i> Sign Out
                    </button>
                </form>
            </div>
        </div>
    </header>
    <main class="p-main">
        <section class="p-card">
            <span class="badge badge-wine" style="display:inline-block;padding:0.25rem 0.625rem;border-radius:999px;background:var(--color-wine-tint);color:var(--color-wine);font-size:var(--text-xs);font-weight:700;margin-bottom:0.75rem;">
                <?= Response::e($badgeText) ?>
            </span>
            <h1 style="margin:0 0 0.35rem;font-family:var(--font-serif);color:var(--color-deep-wine);"><?= Response::e($portalTitle) ?></h1>
            <p style="margin:0 0 1rem;color:var(--color-text-muted);"><?= Response::e($portalSubtitle) ?></p>
            <div style="padding:1rem;border-radius:var(--radius-md);background:var(--color-light-beige);border:1px solid var(--color-border);font-size:var(--text-sm);">
                <strong>Authenticated Session Active</strong> &mdash;
                Account: <code><?= Response::e((string) ($user['username'] ?? '')) ?></code> |
                Role: <code><?= Response::e($role) ?></code> |
                Source: <code><?= Response::e((string) ($user['account_type'] ?? 'staff')) ?></code>
            </div>
        </section>
    </main>
</body>
</html>
    <?php
}
