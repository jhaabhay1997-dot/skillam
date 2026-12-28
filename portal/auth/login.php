<?php
/**
 * Portal Login
 * Authenticates users strictly by User ID (user_id) and password.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';
require_once __DIR__ . '/_layout.php';

$redirectParam = isset($_GET['redirect']) ? (string) $_GET['redirect'] : '';
$safeRedirect = '';
if ($redirectParam !== '' && str_starts_with($redirectParam, '/Skillam/') && !str_contains($redirectParam, '//')) {
    $safeRedirect = $redirectParam;
}

if (Auth::check()) {
    Response::redirect($safeRedirect !== '' ? $safeRedirect : Auth::dashboardUrl());
}

$error = '';
$success = isset($_GET['logged_out']) ? 'You have been signed out safely.' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verifyOrAbort();

    $result = Auth::attemptUserIdLogin(
        (string) ($_POST['u_id'] ?? ''),
        (string) ($_POST['password'] ?? '')
    );

    if ($result['ok']) {
        $target = $safeRedirect !== '' ? $safeRedirect : Auth::dashboardUrl();
        Response::redirect($target);
    } else {
        $error = (string) $result['message'];
    }
}

render_auth_header('Sign In', 'Sign in with your User ID and password');
?>

<?php if ($error !== ''): ?>
    <div class="auth-alert auth-alert-error" role="alert">
        <i class="fas fa-circle-exclamation" aria-hidden="true"></i>
        <span><?= Response::e($error) ?></span>
    </div>
<?php endif; ?>

<?php if ($success !== ''): ?>
    <div class="auth-alert auth-alert-success" role="status">
        <i class="fas fa-circle-check" aria-hidden="true"></i>
        <span><?= Response::e($success) ?></span>
    </div>
<?php endif; ?>

<form id="login-form" method="post" action="<?= Response::e(portal_url('auth/login.php') . ($safeRedirect !== '' ? '?redirect=' . urlencode($safeRedirect) : '')) ?>">
    <?= Csrf::field() ?>

    <div class="form-group">
        <label class="form-label" for="login-uid">User ID</label>
        <input class="form-control"
               type="text"
               id="login-uid"
               name="u_id"
               required
               autocomplete="username"
               placeholder="Enter your User ID"
               value="<?= Response::e((string) ($_POST['u_id'] ?? '')) ?>">
    </div>

    <div class="form-group">
        <label class="form-label" for="login-password">Password</label>
        <div class="auth-pw-wrap">
            <input class="form-control"
                   type="password"
                   id="login-password"
                   name="password"
                   required
                   autocomplete="current-password"
                   placeholder="Enter your password">
            <button type="button"
                    class="auth-pw-toggle"
                    data-toggle-password="login-password"
                    aria-label="Show password"
                    aria-pressed="false">
                <i class="fas fa-eye" aria-hidden="true"></i>
            </button>
        </div>
    </div>

    <button type="submit" id="auth-submit-btn" class="btn btn-primary btn-block">
        Sign In
    </button>
</form>

<div class="auth-links">
    <span>Forgot password? Contact an administrator.</span>
    <a href="<?= Response::e(PUBLIC_URL . '/index.php') ?>">Back to Website</a>
</div>

<script>
(function () {
    const form = document.getElementById('login-form');
    const submitBtn = document.getElementById('auth-submit-btn');

    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = document.getElementById(btn.getAttribute('data-toggle-password'));
            if (!target) return;
            const show = target.type === 'password';
            target.type = show ? 'text' : 'password';
            btn.setAttribute('aria-pressed', String(show));
            btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            const icon = btn.querySelector('i');
            if (icon) {
                icon.className = show ? 'fas fa-eye-slash' : 'fas fa-eye';
            }
        });
    });

    if (form && submitBtn) {
        form.addEventListener('submit', () => {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Signing in...';
        });
    }
})();
</script>

<?php render_auth_footer(); ?>
