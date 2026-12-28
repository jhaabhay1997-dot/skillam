<?php
/**
 * HTTP & JSON Response Helper
 */

declare(strict_types=1);

class Response
{
    /**
     * Send a JSON response and terminate execution.
     *
     * @param mixed $data
     */
    public static function json($data, int $status = 200): void
    {
        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: application/json; charset=utf-8');
            header('X-Content-Type-Options: nosniff');
        }

        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /**
     * Send a standardized success JSON payload.
     *
     * @param mixed $data
     */
    public static function success($data = null, string $message = 'OK', int $status = 200): void
    {
        self::json([
            'ok'      => true,
            'message' => $message,
            'data'    => $data,
        ], $status);
    }

    /**
     * Send a standardized error JSON payload.
     *
     * @param array<string, mixed> $errors
     */
    public static function error(string $message, int $status = 400, array $errors = []): void
    {
        $payload = [
            'ok'      => false,
            'message' => $message,
        ];

        if ($errors !== []) {
            $payload['errors'] = $errors;
        }

        self::json($payload, $status);
    }

    /**
     * Redirect to a URL and terminate execution.
     */
    public static function redirect(string $url, int $status = 302): void
    {
        if (!headers_sent()) {
            http_response_code($status);
            header('Location: ' . $url);
        }
        exit;
    }

    /**
     * Escape HTML safely for views.
     */
    public static function e(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
