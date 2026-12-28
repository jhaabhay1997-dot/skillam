<?php
/**
 * Unified Authentication & Role-Based Access Control (RBAC) Helper
 *
 * Supports:
 *  - Staff/Admin accounts (`skil3775_admission.users`)
 *  - Examinee accounts (`skil3775_skillam_test.examinee_tbl`) with seamless
 *    plaintext -> password_hash() upgrade on first login
 *  - Student ID records (`skil3775_admission.student_data`) via U-Card + DOB
 *    verification or activated password (`student_auth`)
 */

declare(strict_types=1);

class Auth
{
    private const SESSION_USER_KEY = '_skillam_user';
    private const SESSION_LAST_ACTIVITY_KEY = '_skillam_last_activity';

    /**
     * Start a hardened PHP session if not already active.
     */
    public static function startSession(): void
    {
        if (PHP_SAPI === 'cli') {
            if (!isset($_SESSION) || !is_array($_SESSION)) {
                $_SESSION = [];
            }
            return;
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $lifetime = defined('SESSION_LIFETIME') ? (int) SESSION_LIFETIME : 1800;

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.gc_maxlifetime', (string) max(1800, $lifetime));

        session_name(defined('SESSION_NAME') ? SESSION_NAME : 'SKILLAM_SESSID');
        session_set_cookie_params([
            'lifetime' => $lifetime,
            'path'     => '/',
            'domain'   => '',
            'secure'   => defined('SESSION_COOKIE_SECURE') ? SESSION_COOKIE_SECURE : false,
            'httponly' => defined('SESSION_COOKIE_HTTPONLY') ? SESSION_COOKIE_HTTPONLY : true,
            'samesite' => defined('SESSION_COOKIE_SAMESITE') ? SESSION_COOKIE_SAMESITE : 'Lax',
        ]);

        session_start();

        if (isset($_SESSION[self::SESSION_USER_KEY])) {
            $now = time();
            $lastActivity = isset($_SESSION[self::SESSION_LAST_ACTIVITY_KEY])
                ? (int) $_SESSION[self::SESSION_LAST_ACTIVITY_KEY]
                : (int) ($_SESSION[self::SESSION_USER_KEY]['logged_at'] ?? 0);

            if ($lastActivity > 0 && ($now - $lastActivity) > $lifetime) {
                self::logout();
                return;
            }

            $_SESSION[self::SESSION_LAST_ACTIVITY_KEY] = $now;

            if (!headers_sent() && ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(session_name(), session_id(), [
                    'expires'  => $now + $lifetime,
                    'path'     => $params['path'] ?: '/',
                    'domain'   => $params['domain'] ?: '',
                    'secure'   => (bool) $params['secure'],
                    'httponly' => (bool) $params['httponly'],
                    'samesite' => $params['samesite'] ?? 'Lax',
                ]);
            }
        }
    }

    /**
     * Normalize legacy/alias role names to canonical RBAC roles (admin, employee, student).
     */
    public static function normalizeRole(string $role): string
    {
        $role = strtolower(trim($role));
        return match ($role) {
            'super_admin', 'admin' => 'admin',
            'employee', 'counselor', 'counsellor', 'faculty', 'teacher', 'exam_manager' => 'employee',
            'examinee', 'student' => 'student',
            default => 'student',
        };
    }

    /**
     * Log in a user and regenerate the session ID to prevent session fixation.
     *
     * @param array<string, mixed> $user
     */
    public static function login(array $user): void
    {
        self::startSession();
        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }

        $_SESSION[self::SESSION_USER_KEY] = [
            'id'              => (int) $user['id'],
            'username'        => (string) $user['username'],
            'role'            => self::normalizeRole((string) $user['role']),
            'name'            => (string) ($user['name'] ?? $user['username']),
            'email'           => (string) ($user['email'] ?? ''),
            'account_type'    => (string) ($user['account_type'] ?? 'staff'),
            'user_id'          => isset($user['user_id']) ? (string) $user['user_id'] : null,
            'exmne_id'        => isset($user['exmne_id']) ? (int) $user['exmne_id'] : null,
            'student_data_id' => isset($user['student_data_id']) ? (int) $user['student_data_id'] : null,
            'logged_at'       => time(),
        ];
        $_SESSION[self::SESSION_LAST_ACTIVITY_KEY] = time();
    }

    /**
     * Destroy the current authenticated session and expire its cookie.
     */
    public static function logout(): void
    {
        self::startSession();

        if (isset($_SESSION[self::SESSION_USER_KEY])) {
            self::logAudit('auth.logout', (string) ($_SESSION[self::SESSION_USER_KEY]['account_type'] ?? 'user'), (string) ($_SESSION[self::SESSION_USER_KEY]['id'] ?? ''));
        }

        unset($_SESSION[self::SESSION_USER_KEY]);

        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', [
                    'expires'  => time() - 42000,
                    'path'     => $params['path'] ?: '/',
                    'domain'   => $params['domain'] ?: '',
                    'secure'   => (bool) $params['secure'],
                    'httponly' => (bool) $params['httponly'],
                    'samesite' => $params['samesite'] ?? 'Lax',
                ]);
            }
            session_destroy();
        }
    }

    /**
     * Check if a user is currently authenticated.
     */
    public static function check(): bool
    {
        self::startSession();
        return isset($_SESSION[self::SESSION_USER_KEY]['id']);
    }

    /**
     * Return the current authenticated user array, or null.
     *
     * @return array<string, mixed>|null
     */
    public static function user(): ?array
    {
        self::startSession();
        return $_SESSION[self::SESSION_USER_KEY] ?? null;
    }

    /**
     * Return the current user's ID, or null.
     */
    public static function id(): ?int
    {
        $user = self::user();
        return $user !== null ? (int) $user['id'] : null;
    }

    /**
     * Return the current user's normalized role, or null.
     */
    public static function role(): ?string
    {
        $user = self::user();
        return $user !== null ? (string) $user['role'] : null;
    }

    /**
     * Check if the current user has one of the allowed roles.
     *
     * @param string|array<int, string> $roles
     */
    public static function hasRole($roles): bool
    {
        $currentRole = self::role();
        if ($currentRole === null) {
            return false;
        }

        $allowed = array_map([self::class, 'normalizeRole'], is_array($roles) ? $roles : [$roles]);
        return in_array($currentRole, $allowed, true);
    }

    /**
     * Check if the current user's role level meets or exceeds a minimum role.
     */
    public static function hasMinRole(string $minRole): bool
    {
        $currentRole = self::role();
        if ($currentRole === null || !defined('APP_ROLES')) {
            return false;
        }

        $currentLevel = APP_ROLES[$currentRole]['level'] ?? 0;
        $requiredLevel = APP_ROLES[self::normalizeRole($minRole)]['level'] ?? PHP_INT_MAX;

        return $currentLevel >= $requiredLevel;
    }

    /**
     * Return the default portal dashboard URL for a role.
     */
    public static function dashboardUrl(?string $role = null): string
    {
        $base = defined('BASE_URL') ? BASE_URL : '/Skillam';
        $resolved = self::normalizeRole($role ?? (self::role() ?? 'student'));

        return match ($resolved) {
            'admin'    => $base . '/portal/admin/',
            'employee' => $base . '/portal/teacher/',
            default    => $base . '/portal/student/',
        };
    }

    /**
     * Require authentication (and optionally specific roles), otherwise abort/redirect.
     *
     * @param string|array<int, string>|null $roles
     */
    public static function requireAuth($roles = null, bool $jsonResponse = false): void
    {
        $base = defined('BASE_URL') ? BASE_URL : '/Skillam';

        if (!self::check()) {
            if ($jsonResponse && class_exists('Response')) {
                Response::error('Authentication required.', 401);
            }
            http_response_code(401);
            $redirect = isset($_SERVER['REQUEST_URI']) ? '?redirect=' . urlencode((string) $_SERVER['REQUEST_URI']) : '';
            header('Location: ' . $base . '/portal/auth/login.php' . $redirect);
            exit;
        }

        if ($roles !== null && !self::hasRole($roles)) {
            self::logAudit('auth.access_denied', 'route', (string) ($_SERVER['REQUEST_URI'] ?? ''), [
                'required_roles' => is_array($roles) ? $roles : [$roles],
                'actual_role'    => self::role(),
            ]);

            if ($jsonResponse && class_exists('Response')) {
                Response::error('Access denied for your role.', 403);
            }
            http_response_code(403);
            self::renderForbiddenPage();
            exit;
        }
    }

    /**
     * Convenience middleware for portal pages requiring specific roles.
     *
     * @param string|array<int, string> $roles
     */
    public static function requireRole($roles, bool $jsonResponse = false): void
    {
        self::requireAuth($roles, $jsonResponse);
    }

    /**
     * Convenience middleware for JSON API endpoints.
     *
     * @param string|array<int, string>|null $roles
     */
    public static function requireApiAuth($roles = null): void
    {
        self::requireAuth($roles, true);
    }

    /**
     * Render a clean Wine & Beige 403 Forbidden page for unauthorized portal access.
     */
    private static function renderForbiddenPage(): void
    {
        $base = defined('BASE_URL') ? BASE_URL : '/Skillam';
        $assets = defined('ASSETS_URL') ? ASSETS_URL : ($base . '/public/assets');
        $dashboard = self::dashboardUrl();
        $role = htmlspecialchars((string) (self::role() ?? 'guest'), ENT_QUOTES, 'UTF-8');

        echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
            . '<title>403 Access Denied | Skillam</title>'
            . '<link rel="stylesheet" href="' . htmlspecialchars($assets . '/css/design-system.css', ENT_QUOTES, 'UTF-8') . '">'
            . '<link rel="stylesheet" href="' . htmlspecialchars($assets . '/css/components.css', ENT_QUOTES, 'UTF-8') . '">'
            . '</head><body style="background:var(--color-warm-cream);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:1.5rem;">'
            . '<main class="card" style="max-width:440px;width:100%;padding:2rem;text-align:center;border:1px solid var(--color-border);border-radius:var(--radius-xl);background:var(--color-white);box-shadow:var(--shadow-md);">'
            . '<div style="width:56px;height:56px;margin:0 auto 1rem;border-radius:999px;background:var(--color-danger-soft);color:var(--color-danger);display:flex;align-items:center;justify-content:center;font-weight:800;font-size:1.25rem;">403</div>'
            . '<h1 style="margin:0 0 0.5rem;font-family:var(--font-serif);color:var(--color-deep-wine);font-size:1.5rem;">Access Denied</h1>'
            . '<p style="margin:0 0 1.25rem;color:var(--color-text-muted);font-size:0.95rem;">Your current role (<strong>' . $role . '</strong>) does not have permission to view this page.</p>'
            . '<a href="' . htmlspecialchars($dashboard, ENT_QUOTES, 'UTF-8') . '" class="btn btn-primary btn-block">Go to My Dashboard</a>'
            . '</main></body></html>';
    }

    /**
     * Resolve a staff/admin user's normalized role from users.role (defaults to admin).
     */
    public static function resolveStaffRole(int $userId, ?string $username = null): string
    {
        if (!class_exists('Database')) {
            return 'admin';
        }

        $row = Database::fetchOne(
            'SELECT role FROM users WHERE id = ? LIMIT 1',
            [$userId],
            'admission'
        );

        if ($row && !empty($row['role'])) {
            return self::normalizeRole((string) $row['role']);
        }

        return 'admin';
    }

    /**
     * Authenticate a staff/admin account against `users`.
     *
     * @return array{ok:bool, message:string, user?:array<string,mixed>}
     */
    public static function attemptStaffLogin(string $username, string $password): array
    {
        $username = trim($username);
        if ($username === '' || $password === '') {
            return ['ok' => false, 'message' => 'Please enter both username and password.'];
        }

        $row = Database::fetchOne(
            "SELECT id, first_name, last_name, password, role
             FROM users
             WHERE (TRIM(CONCAT_WS(' ', first_name, NULLIF(last_name, ''))) = ? OR first_name = ?)
               AND role IN ('admin', 'employee')
             LIMIT 1",
            [$username, $username],
            'admission'
        );

        if (!$row || empty($row['password']) || !password_verify($password, (string) $row['password'])) {
            self::logAudit('auth.login_failed', 'staff', $username);
            return ['ok' => false, 'message' => 'Invalid staff username or password.'];
        }

        if (password_needs_rehash((string) $row['password'], PASSWORD_DEFAULT)) {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            Database::execute('UPDATE users SET password = ? WHERE id = ?', [$newHash, (int) $row['id']], 'admission');
        }

        $role = self::normalizeRole((string) ($row['role'] ?? 'admin'));
        $fullName = trim((string) ($row['first_name'] ?? '') . ' ' . (string) ($row['last_name'] ?? ''));
        $user = [
            'id'           => (int) $row['id'],
            'username'     => $fullName,
            'role'         => $role,
            'name'         => $fullName,
            'email'        => '',
            'account_type' => 'staff',
        ];

        self::login($user);
        self::logAudit('auth.login_success', 'staff', (string) $row['id'], ['role' => $role]);

        return ['ok' => true, 'message' => 'Signed in successfully.', 'user' => self::user()];
    }

    /**
     * Authenticate an examinee against `skil3775_skillam_test.examinee_tbl`.
     * Seamlessly upgrades legacy plaintext passwords to password_hash() on first login.
     *
     * @return array{ok:bool, message:string, user?:array<string,mixed>, upgraded?:bool}
     */
    public static function attemptExamineeLogin(string $email, string $password): array
    {
        $email = trim($email);
        if ($email === '' || $password === '') {
            return ['ok' => false, 'message' => 'Please enter both email and password.'];
        }

        $row = Database::fetchOne(
            'SELECT exmne_id, exmne_fullname, exmne_email, exmne_password, exmne_status
             FROM examinee_tbl
             WHERE exmne_email = ?
             LIMIT 1',
            [$email],
            'exam'
        );

        if (!$row) {
            self::logAudit('auth.login_failed', 'examinee', $email);
            return ['ok' => false, 'message' => 'Invalid examinee email or password.'];
        }

        if (strtolower((string) ($row['exmne_status'] ?? 'active')) !== 'active') {
            return ['ok' => false, 'message' => 'This examinee account is currently inactive. Please contact Skillam support.'];
        }

        $stored = (string) $row['exmne_password'];
        $info = password_get_info($stored);
        $upgraded = false;

        if ($info['algo'] !== null) {
            $valid = password_verify($password, $stored);
            if ($valid && password_needs_rehash($stored, PASSWORD_DEFAULT)) {
                $newHash = password_hash($password, PASSWORD_DEFAULT);
                Database::execute('UPDATE examinee_tbl SET exmne_password = ? WHERE exmne_id = ?', [$newHash, (int) $row['exmne_id']], 'exam');
            }
        } else {
            // Legacy plaintext comparison + seamless upgrade to password_hash()
            $valid = hash_equals($stored, $password);
            if ($valid) {
                $newHash = password_hash($password, PASSWORD_DEFAULT);
                Database::execute('UPDATE examinee_tbl SET exmne_password = ? WHERE exmne_id = ?', [$newHash, (int) $row['exmne_id']], 'exam');
                $upgraded = true;
            }
        }

        if (!$valid) {
            self::logAudit('auth.login_failed', 'examinee', $email);
            return ['ok' => false, 'message' => 'Invalid examinee email or password.'];
        }

        $user = [
            'id'           => (int) $row['exmne_id'],
            'username'     => (string) $row['exmne_email'],
            'role'         => 'student',
            'name'         => trim((string) $row['exmne_fullname']) ?: (string) $row['exmne_email'],
            'email'        => (string) $row['exmne_email'],
            'account_type' => 'examinee',
            'exmne_id'     => (int) $row['exmne_id'],
        ];

        self::login($user);
        self::logAudit('auth.login_success', 'examinee', (string) $row['exmne_id'], ['password_upgraded' => $upgraded]);

        return [
            'ok'       => true,
            'message'  => 'Signed in successfully.',
            'user'     => self::user(),
            'upgraded' => $upgraded,
        ];
    }

    /**
     * Normalize date strings (YYYY-MM-DD, DD-MM-YYYY, DD/MM/YYYY) to YYYY-MM-DD for DOB matching.
     */
    public static function normalizeDate(string $input): ?string
    {
        $input = trim($input);
        if ($input === '') {
            return null;
        }

        foreach (['Y-m-d', 'd-m-Y', 'd/m/Y', 'Y/m/d'] as $fmt) {
            $dt = DateTimeImmutable::createFromFormat('!' . $fmt, $input);
            if ($dt !== false && $dt->format($fmt) === $input) {
                return $dt->format('Y-m-d');
            }
        }

        $ts = strtotime($input);
        return $ts !== false ? date('Y-m-d', $ts) : null;
    }

    /**
     * Authenticate any user strictly by User ID (`users.user_id`) and password.
     *
     * @return array{ok:bool, message:string, user?:array<string,mixed>}
     */
    public static function attemptUserIdLogin(string $userId, string $password): array
    {
        $userId = trim($userId);

        if ($userId === '' || $password === '') {
            return ['ok' => false, 'message' => 'Please enter both User ID and Password.'];
        }

        $row = Database::fetchOne(
            'SELECT id, user_id, first_name, last_name, email, password, role
             FROM users
             WHERE user_id = ?
             LIMIT 1',
            [$userId],
            'admission'
        );

        if (!$row || empty($row['password']) || !password_verify($password, (string) $row['password'])) {
            self::logAudit('auth.login_failed', 'user_id', $userId);
            return ['ok' => false, 'message' => 'Invalid User ID or Password.'];
        }

        if (password_needs_rehash((string) $row['password'], PASSWORD_DEFAULT)) {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            Database::execute('UPDATE users SET password = ? WHERE id = ?', [$newHash, (int) $row['id']], 'admission');
        }

        $role = self::normalizeRole((string) ($row['role'] ?? 'student'));
        $fullName = trim((string) ($row['first_name'] ?? '') . ' ' . (string) ($row['last_name'] ?? ''));

        $user = [
            'id'              => (int) $row['id'],
            'username'        => (string) $row['user_id'],
            'role'            => $role,
            'name'            => $fullName !== '' ? $fullName : (string) $row['user_id'],
            'email'           => (string) ($row['email'] ?? ''),
            'account_type'    => $role === 'student' ? 'student' : 'staff',
            'user_id'          => (string) $row['user_id'],
            'student_data_id' => $role === 'student' ? (int) $row['id'] : null,
        ];

        self::login($user);
        self::logAudit('auth.login_success', $user['account_type'], (string) $row['id'], ['role' => $role, 'user_id' => (string) $row['user_id']]);

        return ['ok' => true, 'message' => 'Signed in successfully.', 'user' => self::user()];
    }

    /**
     * Single smart login: delegates to strict User ID (`user_id`) + password authentication.
     *
     * @return array{ok:bool, message:string, user?:array<string,mixed>}
     */
    public static function attemptUnifiedLogin(string $identifier, string $credential): array
    {
        return self::attemptUserIdLogin($identifier, $credential);
    }

    /**
     * Unified student authentication: supports both Student ID (U-Card + DOB/Password)
     * and Examinee (Email + Password) through a single Student Login form.
     *
     * @return array{ok:bool, message:string, user?:array<string,mixed>}
     */
    public static function attemptStudentLogin(string $identifier, string $credential): array
    {
        $identifier = trim($identifier);
        $credential = trim($credential);

        if ($identifier === '' || $credential === '') {
            return ['ok' => false, 'message' => 'Please enter your Student ID (U-Card) or Email, and your Password or Date of Birth.'];
        }

        if (str_contains($identifier, '@')) {
            return self::attemptExamineeLogin($identifier, $credential);
        }

        return self::attemptStudentCardLogin($identifier, $credential);
    }

    /**
     * Authenticate or activate a student using `student_data` (user_id + DOB or activated password).
     *
     * @return array{ok:bool, message:string, user?:array<string,mixed>}
     */
    public static function attemptStudentCardLogin(string $uCard, string $credential): array
    {
        $uCard = trim($uCard);
        $credential = trim($credential);

        if ($uCard === '' || $credential === '') {
            return ['ok' => false, 'message' => 'Please enter your Student ID (U-Card) and Date of Birth or Password.'];
        }

        $student = Database::fetchOne(
            "SELECT id, user_id, first_name, last_name, date_of_birth, email, course, password
             FROM users
             WHERE user_id = ? AND role = 'student'
             LIMIT 1",
            [$uCard],
            'admission'
        );

        if (!$student) {
            self::logAudit('auth.login_failed', 'student', $uCard);
            return ['ok' => false, 'message' => 'Student ID (U-Card) not found.'];
        }

        $authRow = Database::fetchOne(
            'SELECT id, password_hash, examinee_id FROM student_auth WHERE user_id = ? LIMIT 1',
            [$uCard],
            'admission'
        );

        $verified = false;
        if (!empty($student['password']) && password_verify($credential, (string) $student['password'])) {
            $verified = true;
        } elseif ($authRow && !empty($authRow['password_hash']) && password_verify($credential, (string) $authRow['password_hash'])) {
            $verified = true;
        } else {
            $storedDob = self::normalizeDate((string) ($student['date_of_birth'] ?? ''));
            $inputDob = self::normalizeDate($credential);
            if ($storedDob !== null && $inputDob !== null && hash_equals($storedDob, $inputDob)) {
                $verified = true;
            }
        }

        if (!$verified) {
            self::logAudit('auth.login_failed', 'student', $uCard);
            return ['ok' => false, 'message' => 'Invalid Date of Birth or Password for this Student ID.'];
        }

        // Record/update activation in student_auth
        if ($authRow) {
            Database::execute('UPDATE student_auth SET last_login_at = NOW() WHERE id = ?', [(int) $authRow['id']], 'admission');
        } else {
            Database::insert(
                'INSERT INTO student_auth (student_data_id, user_id, last_login_at) VALUES (?, ?, NOW())',
                [(int) $student['id'], $uCard],
                'admission'
            );
        }

        $fullName = trim((string) ($student['first_name'] ?? '') . ' ' . (string) ($student['last_name'] ?? ''));
        $user = [
            'id'              => (int) $student['id'],
            'username'        => (string) $student['user_id'],
            'role'            => 'student',
            'name'            => $fullName !== '' ? $fullName : (string) $student['user_id'],
            'email'           => trim((string) ($student['email'] ?? '')),
            'account_type'    => 'student',
            'user_id'          => (string) $student['user_id'],
            'student_data_id' => (int) $student['id'],
            'exmne_id'        => $authRow && !empty($authRow['examinee_id']) ? (int) $authRow['examinee_id'] : null,
        ];

        self::login($user);
        self::logAudit('auth.login_success', 'student', $uCard);

        return ['ok' => true, 'message' => 'Signed in successfully.', 'user' => self::user()];
    }

    /**
     * Activate a student portal password using U-Card + DOB verification.
     *
     * @return array{ok:bool, message:string, user?:array<string,mixed>}
     */
    public static function activateStudentAccount(string $uCard, string $dob, string $newPassword): array
    {
        $uCard = trim($uCard);
        if (mb_strlen($newPassword) < 6) {
            return ['ok' => false, 'message' => 'Password must be at least 6 characters long.'];
        }

        $student = Database::fetchOne(
            "SELECT id, user_id, first_name, last_name, date_of_birth, email
             FROM users
             WHERE user_id = ? AND role = 'student'
             LIMIT 1",
            [$uCard],
            'admission'
        );

        if (!$student) {
            return ['ok' => false, 'message' => 'Student ID (U-Card) not found.'];
        }

        $storedDob = self::normalizeDate((string) ($student['date_of_birth'] ?? ''));
        $inputDob = self::normalizeDate($dob);
        if ($storedDob === null || $inputDob === null || !hash_equals($storedDob, $inputDob)) {
            return ['ok' => false, 'message' => 'Date of Birth does not match our records.'];
        }

        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        Database::execute(
            'UPDATE users SET password = ? WHERE id = ?',
            [$hash, (int) $student['id']],
            'admission'
        );
        $existing = Database::fetchOne('SELECT id FROM student_auth WHERE user_id = ? LIMIT 1', [$uCard], 'admission');

        if ($existing) {
            Database::execute(
                'UPDATE student_auth SET password_hash = ?, last_login_at = NOW() WHERE id = ?',
                [$hash, (int) $existing['id']],
                'admission'
            );
        } else {
            Database::insert(
                'INSERT INTO student_auth (student_data_id, user_id, password_hash, last_login_at) VALUES (?, ?, ?, NOW())',
                [(int) $student['id'], $uCard, $hash],
                'admission'
            );
        }

        $fullName = trim((string) ($student['first_name'] ?? '') . ' ' . (string) ($student['last_name'] ?? ''));
        self::login([
            'id'              => (int) $student['id'],
            'username'        => $uCard,
            'role'            => 'student',
            'name'            => $fullName !== '' ? $fullName : $uCard,
            'email'           => trim((string) ($student['email'] ?? '')),
            'account_type'    => 'student',
            'user_id'          => $uCard,
            'student_data_id' => (int) $student['id'],
        ]);

        self::logAudit('auth.student_activated', 'student', $uCard);
        return ['ok' => true, 'message' => 'Student portal activated successfully.', 'user' => self::user()];
    }

    /**
     * Audit logging is disabled (audit_logs table removed).
     *
     * @param array<string, mixed> $details
     */
    public static function logAudit(string $action, ?string $entityType = null, ?string $entityId = null, array $details = []): void
    {
        // No-op: audit_logs has been removed from the database.
    }
}
