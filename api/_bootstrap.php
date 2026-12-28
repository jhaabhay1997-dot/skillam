<?php
/**
 * API Bootstrap
 * Loads unified config, database, auth, CSRF, and JSON response helpers.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';
require_once CORE_PATH . '/Database.php';
require_once CORE_PATH . '/Auth.php';
require_once CORE_PATH . '/Csrf.php';
require_once CORE_PATH . '/Response.php';

Auth::startSession();

/**
 * Parse JSON or form-encoded request body.
 *
 * @return array<string, mixed>
 */
function api_input(): array
{
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($contentType, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        $decoded = json_decode((string) $raw, true);
        return is_array($decoded) ? $decoded : [];
    }
    return $_POST;
}

/**
 * Verify CSRF token from JSON body, POST body, or X-CSRF-Token header.
 *
 * @param array<string, mixed> $input
 */
function api_verify_csrf(array $input = []): void
{
    $token = $input['csrf_token']
        ?? $_POST['csrf_token']
        ?? $_SERVER['HTTP_X_CSRF_TOKEN']
        ?? null;

    if (!Csrf::verify(is_string($token) ? $token : null)) {
        Response::error('Invalid or missing CSRF token.', 419);
    }
}

/**
 * Generate the next student User ID (user_id) using SETYYMMSN format.
 *
 * - SET: fixed prefix
 * - YY:  2-digit current year
 * - MM:  2-digit current month
 * - SN:  2+ digit sequence number = count of students with SETYYMM% ID + 1
 *
 * @return array{user_id: string, cnt: int, sn: string, yy: string, mm: string}
 */
function generate_student_user_id(?string $joiningDate = null): array
{
    $yy = date('y');
    $mm = date('m');
    $prefix = 'SET' . $yy . $mm;

    $row = Database::fetchOne(
        "SELECT COUNT(*) AS cnt FROM users WHERE role = 'student' AND user_id LIKE ?",
        [$prefix . '%']
    );
    $cnt = (int) ($row['cnt'] ?? 0);
    $seq = $cnt + 1;

    do {
        $sn = str_pad((string) $seq, 2, '0', STR_PAD_LEFT);
        $uCard = $prefix . $sn;
        $dup = Database::fetchOne('SELECT id FROM users WHERE user_id = ? LIMIT 1', [$uCard]);
        if ($dup) {
            $seq++;
        }
    } while ($dup);

    return [
        'user_id' => $uCard,
        'cnt'     => $cnt,
        'sn'      => $sn,
        'yy'      => $yy,
        'mm'      => $mm,
    ];
}
