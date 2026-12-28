<?php
/**
 * Skillam - Unified Application Configuration
 *
 * Single source of truth for database connections (admission & exam),
 * application URLs, filesystem/upload paths, session configuration,
 * RBAC roles, and Wine & Beige design system constants.
 */

declare(strict_types=1);

if (defined('SKILLAM_CONFIG_LOADED')) {
    return;
}
define('SKILLAM_CONFIG_LOADED', true);

// Optional local/server-specific overrides (never commit secrets in production)
$localOverrideFile = __DIR__ . DIRECTORY_SEPARATOR . 'config.local.php';
if (is_file($localOverrideFile)) {
    require_once $localOverrideFile;
}

// -----------------------------------------------------------------------------
// Environment & Error Reporting
// -----------------------------------------------------------------------------
$detectedHost = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
$detectedHostNoPort = preg_replace('/:\d+$/', '', $detectedHost);
$isProdHost = in_array($detectedHostNoPort, ['skillamedtech.in', 'www.skillamedtech.in'], true)
    || str_ends_with($detectedHostNoPort, '.skillamedtech.in');

if (!defined('APP_ENV')) {
    $envFromServer = getenv('SKILLAM_ENV');
    define('APP_ENV', ($envFromServer !== false && $envFromServer !== '') ? $envFromServer : ($isProdHost ? 'production' : 'local'));
}
define('APP_DEBUG', APP_ENV === 'local');
define('APP_NAME', 'Skillam');
define('APP_TAGLINE', 'Skillam Platform');
define('APP_TIMEZONE', 'Asia/Kolkata');

date_default_timezone_set(APP_TIMEZONE);

if (APP_DEBUG) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
}

// -----------------------------------------------------------------------------
// Base Paths & URLs
// -----------------------------------------------------------------------------
define('BASE_PATH', dirname(__DIR__));
define('CONFIG_PATH', BASE_PATH . DIRECTORY_SEPARATOR . 'config');
define('CORE_PATH', BASE_PATH . DIRECTORY_SEPARATOR . 'core');
define('PUBLIC_PATH', BASE_PATH . DIRECTORY_SEPARATOR . 'public');
define('STORAGE_PATH', BASE_PATH . DIRECTORY_SEPARATOR . 'storage');
define('UPLOAD_PATH', BASE_PATH . DIRECTORY_SEPARATOR . 'uploads');
define('LOG_PATH', STORAGE_PATH . DIRECTORY_SEPARATOR . 'logs');

// Upload subdirectories
define('UPLOAD_MATERIALS_PATH', UPLOAD_PATH . DIRECTORY_SEPARATOR . 'materials');
define('UPLOAD_ASSIGNMENTS_PATH', UPLOAD_PATH . DIRECTORY_SEPARATOR . 'assignments');
define('UPLOAD_AVATARS_PATH', UPLOAD_PATH . DIRECTORY_SEPARATOR . 'avatars');
define('UPLOAD_APPLICATIONS_PATH', UPLOAD_PATH . DIRECTORY_SEPARATOR . 'applications');
define('UPLOAD_MAX_BYTES', 10 * 1024 * 1024); // 10 MB

// Dynamic Base URL detection (works on both local /Skillam and production root domain)
if (!defined('BASE_URL')) {
    $envBaseUrl = getenv('SKILLAM_BASE_URL');
    if ($envBaseUrl !== false && $envBaseUrl !== '') {
        define('BASE_URL', rtrim($envBaseUrl, '/'));
    } elseif (PHP_SAPI !== 'cli' && isset($_SERVER['HTTP_HOST'])) {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        $scheme = $isHttps ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'];

        $docRootRaw = $_SERVER['DOCUMENT_ROOT'] ?? '';
        $docRoot = $docRootRaw !== '' ? rtrim(str_replace('\\', '/', (string) (realpath($docRootRaw) ?: $docRootRaw)), '/') : '';
        $baseDir = rtrim(str_replace('\\', '/', BASE_PATH), '/');
        $subPath = '';
        if ($docRoot !== '' && stripos($baseDir, $docRoot) === 0) {
            $subPath = substr($baseDir, strlen($docRoot));
        } elseif ($isProdHost) {
            $subPath = '';
        } else {
            $subPath = '/Skillam';
        }

        define('BASE_URL', $scheme . '://' . $host . $subPath);
    } else {
        define('BASE_URL', APP_ENV === 'production' ? 'https://skillamedtech.in' : 'http://localhost/Skillam');
    }
}

define('PUBLIC_URL', BASE_URL . '/public');
define('ASSETS_URL', PUBLIC_URL . '/assets');

// -----------------------------------------------------------------------------
// Database Connections (Single-DB Architecture: skillam_db)
// -----------------------------------------------------------------------------
define('DB_CHARSET', 'utf8mb4');

if (!defined('DB_CONNECTIONS')) {
    $skillamDbConfig = [
        'host'     => getenv('SKILLAM_DB_HOST') ?: 'localhost',
        'port'     => (int) (getenv('SKILLAM_DB_PORT') ?: 3306),
        'dbname'   => getenv('SKILLAM_DB_NAME') ?: 'skil3775_skillam_db',
        'username' => getenv('SKILLAM_DB_USER') ?: 'skil3775_abhay',
        'password' => getenv('SKILLAM_DB_PASS') !== false ? getenv('SKILLAM_DB_PASS') : 'Bhalni#843333',
        'charset'  => DB_CHARSET,
    ];

    define('DB_CONNECTIONS', [
        'admission' => $skillamDbConfig,
        'exam'      => $skillamDbConfig,
    ]);
}

// -----------------------------------------------------------------------------
// Session & Security Settings
// -----------------------------------------------------------------------------
define('SESSION_NAME', 'SKILLAM_SESSID');
define('SESSION_LIFETIME', 1800); // 30 minutes
define('SESSION_COOKIE_HTTPONLY', true);
define('SESSION_COOKIE_SAMESITE', 'Lax');
define('SESSION_COOKIE_SECURE', (PHP_SAPI !== 'cli' && !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'));
define('CSRF_TOKEN_KEY', '_skillam_csrf_token');

// -----------------------------------------------------------------------------
// RBAC Roles & Hierarchy
// -----------------------------------------------------------------------------
define('ROLE_ADMIN', 'admin');
define('ROLE_EMPLOYEE', 'employee');
define('ROLE_STUDENT', 'student');

define('APP_ROLES', [
    ROLE_ADMIN => [
        'label' => 'Administrator',
        'level' => 80,
    ],
    ROLE_EMPLOYEE => [
        'label' => 'Employee',
        'level' => 50,
    ],
    ROLE_STUDENT => [
        'label' => 'Student',
        'level' => 20,
    ],
]);

// -----------------------------------------------------------------------------
// Wine & Beige Design System Constants
// -----------------------------------------------------------------------------
define('THEME_COLORS', [
    'wine'          => '#722F45',
    'deep_wine'     => '#512333',
    'light_wine'    => '#A65D73',
    'beige'         => '#E8DCC8',
    'light_beige'   => '#F5EFE5',
    'warm_cream'    => '#FAF7F0',
    'charcoal'      => '#2B2528',
    'muted_text'    => '#6B5E63',
    'white'         => '#FFFFFF',
    'muted_gold'    => '#B89550',
    'success'       => '#2E7D5B',
    'warning'       => '#C87D28',
    'danger'        => '#B83A4B',
]);
