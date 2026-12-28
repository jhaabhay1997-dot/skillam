<?php
/**
 * CSRF Protection Helper
 */

declare(strict_types=1);

class Csrf
{
    private static function key(): string
    {
        return defined('CSRF_TOKEN_KEY') ? CSRF_TOKEN_KEY : '_skillam_csrf_token';
    }

    /**
     * Get or generate the current session CSRF token.
     */
    public static function token(): string
    {
        if (class_exists('Auth')) {
            Auth::startSession();
        } elseif (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
            session_start();
        }

        $key = self::key();
        if (empty($_SESSION[$key]) || !is_string($_SESSION[$key])) {
            $_SESSION[$key] = bin2hex(random_bytes(32));
        }

        return $_SESSION[$key];
    }

    /**
     * Render a hidden HTML input field with the CSRF token.
     */
    public static function field(): string
    {
        $token = htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8');
        return '<input type="hidden" name="csrf_token" value="' . $token . '">';
    }

    /**
     * Verify a submitted CSRF token against the session token.
     */
    public static function verify(?string $submittedToken): bool
    {
        if (class_exists('Auth')) {
            Auth::startSession();
        }

        $key = self::key();
        if (empty($_SESSION[$key]) || !is_string($submittedToken) || $submittedToken === '') {
            return false;
        }

        return hash_equals($_SESSION[$key], $submittedToken);
    }

    /**
     * Verify CSRF token from POST body or X-CSRF-Token header, aborting on failure.
     */
    public static function verifyOrAbort(bool $jsonResponse = false): void
    {
        $token = $_POST['csrf_token']
            ?? $_SERVER['HTTP_X_CSRF_TOKEN']
            ?? null;

        if (!self::verify(is_string($token) ? $token : null)) {
            if ($jsonResponse && class_exists('Response')) {
                Response::error('Invalid or missing CSRF token.', 403);
            }
            http_response_code(403);
            echo '403 Forbidden - Invalid CSRF token.';
            exit;
        }
    }
}
