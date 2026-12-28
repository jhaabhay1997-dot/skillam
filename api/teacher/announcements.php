<?php
/**
 * Teacher Batch Announcements API
 * Strictly scoped to teacher's assigned batches.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';
require_once BASE_PATH . '/portal/teacher/_context.php';

Auth::requireApiAuth([ROLE_ADMIN, ROLE_EMPLOYEE]);
$ctx = teacher_resolve_context();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    if ($ctx['batch_ids'] === []) {
        Response::success(['announcements' => []]);
    }
    $batchId = (int) ($_GET['batch_id'] ?? 0);
    $targetIds = $ctx['batch_ids'];
    if ($batchId > 0) {
        teacher_assert_batch($ctx, $batchId, true);
        $targetIds = [$batchId];
    }

    $ph = implode(',', array_fill(0, count($targetIds), '?'));
    $rows = Database::fetchAll(
        "SELECT ba.*, b.batch_code, b.batch_name,
                COALESCE(f.full_name, NULLIF(TRIM(CONCAT_WS(' ', u.first_name, NULLIF(u.last_name, ''))), ''), 'Instructor') AS author_name
         FROM batch_announcements ba
         INNER JOIN batches b ON b.id = ba.batch_id
         LEFT JOIN faculty_profiles f ON f.id = ba.faculty_id
         LEFT JOIN users u ON u.id = ba.created_by
         WHERE ba.batch_id IN ({$ph})
         ORDER BY ba.is_pinned DESC, ba.created_at DESC, ba.id DESC",
        $targetIds,
        'admission'
    );

    Response::success(['announcements' => $rows]);
}

if ($method === 'POST') {
    $input = api_input();
    api_verify_csrf($input);

    $action = (string) ($input['action'] ?? 'save');

    if ($action === 'delete') {
        $id = (int) ($input['id'] ?? 0);
        $existing = Database::fetchOne('SELECT id, batch_id FROM batch_announcements WHERE id = ? LIMIT 1', [$id], 'admission');
        if (!$existing) {
            Response::error('Announcement not found.', 404);
        }
        teacher_assert_batch($ctx, (int) $existing['batch_id'], true);
        Database::execute('DELETE FROM batch_announcements WHERE id = ?', [$id], 'admission');
        Auth::logAudit('teacher.announcement.delete', 'batch_announcements', (string) $id);
        Response::success([], 'Announcement deleted.');
    }

    if ($action === 'toggle_pin') {
        $id = (int) ($input['id'] ?? 0);
        $existing = Database::fetchOne('SELECT id, batch_id, is_pinned FROM batch_announcements WHERE id = ? LIMIT 1', [$id], 'admission');
        if (!$existing) {
            Response::error('Announcement not found.', 404);
        }
        teacher_assert_batch($ctx, (int) $existing['batch_id'], true);
        $next = ((int) $existing['is_pinned'] === 1) ? 0 : 1;
        Database::execute('UPDATE batch_announcements SET is_pinned = ? WHERE id = ?', [$next, $id], 'admission');
        Response::success(['is_pinned' => $next], $next ? 'Pinned to top.' : 'Unpinned.');
    }

    $id       = (int) ($input['id'] ?? 0);
    $batchId  = (int) ($input['batch_id'] ?? 0);
    $title    = trim((string) ($input['title'] ?? ''));
    $message  = trim((string) ($input['message'] ?? ''));
    $priority = (string) ($input['priority'] ?? 'normal');
    $isPinned = !empty($input['is_pinned']) ? 1 : 0;

    teacher_assert_batch($ctx, $batchId, true);

    if (!in_array($priority, ['normal', 'important', 'urgent'], true)) {
        $priority = 'normal';
    }
    if ($title === '' || $message === '') {
        Response::error('Title and message are required.', 422);
    }

    if ($id > 0) {
        $existing = Database::fetchOne('SELECT id, batch_id FROM batch_announcements WHERE id = ? LIMIT 1', [$id], 'admission');
        if (!$existing) {
            Response::error('Announcement not found.', 404);
        }
        teacher_assert_batch($ctx, (int) $existing['batch_id'], true);
        Database::execute(
            'UPDATE batch_announcements SET batch_id = ?, title = ?, message = ?, priority = ?, is_pinned = ? WHERE id = ?',
            [$batchId, $title, $message, $priority, $isPinned, $id],
            'admission'
        );
        Auth::logAudit('teacher.announcement.update', 'batch_announcements', (string) $id);
        Response::success(['id' => $id], 'Announcement updated.');
    }

    $newId = Database::insert(
        'INSERT INTO batch_announcements (batch_id, faculty_id, created_by, title, message, priority, is_pinned)
         VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$batchId, $ctx['faculty_id'], $ctx['user_id'], $title, $message, $priority, $isPinned],
        'admission'
    );
    Auth::logAudit('teacher.announcement.create', 'batch_announcements', $newId, ['batch_id' => $batchId]);
    Response::success(['id' => (int) $newId], 'Announcement posted.', 201);
}

Response::error('Method not allowed.', 405);
