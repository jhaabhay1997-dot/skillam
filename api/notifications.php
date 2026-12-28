<?php
/**
 * In-App Notifications API
 * Available to all authenticated portal users (Admin, Counsellor, Teacher, Exam Manager, Student).
 */

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';
require_once CORE_PATH . '/Notifier.php';

Auth::requireApiAuth();

$recipient = Notifier::currentRecipient();
if ($recipient === null) {
    Response::success(['notifications' => [], 'unread_count' => 0]);
}
[$rType, $rId] = $recipient;

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $limit = max(1, min(50, (int) ($_GET['limit'] ?? 30)));
    $rows = Database::fetchAll(
        'SELECT id, event_type, title, message, link_url, is_read, read_at, created_at
         FROM notifications
         WHERE recipient_type = ? AND recipient_id = ?
         ORDER BY id DESC
         LIMIT ?',
        [$rType, $rId, $limit],
        'admission'
    );

    $unread = Database::fetchOne(
        'SELECT COUNT(*) AS cnt FROM notifications WHERE recipient_type = ? AND recipient_id = ? AND is_read = 0',
        [$rType, $rId],
        'admission'
    );

    Response::success([
        'notifications' => $rows,
        'unread_count'  => (int) ($unread['cnt'] ?? 0),
    ]);
}

if ($method === 'POST') {
    $input = api_input();
    api_verify_csrf($input);

    $action = (string) ($input['action'] ?? 'mark_read');

    if ($action === 'mark_all_read') {
        Database::execute(
            'UPDATE notifications SET is_read = 1, read_at = NOW()
             WHERE recipient_type = ? AND recipient_id = ? AND is_read = 0',
            [$rType, $rId],
            'admission'
        );
        Response::success([], 'All notifications marked as read.');
    }

    if ($action === 'mark_read') {
        $id = (int) ($input['id'] ?? 0);
        if ($id <= 0) {
            Response::error('Notification ID required.', 422);
        }
        Database::execute(
            'UPDATE notifications SET is_read = 1, read_at = NOW()
             WHERE id = ? AND recipient_type = ? AND recipient_id = ?',
            [$id, $rType, $rId],
            'admission'
        );
        Response::success([], 'Notification marked as read.');
    }

    Response::error('Invalid action.', 422);
}

Response::error('Method not allowed.', 405);
