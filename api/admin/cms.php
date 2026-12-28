<?php
/**
 * Admin CMS Management API
 * Manage banners, gallery, testimonials, FAQs, announcements, success stories, and contact info.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';
require_once CORE_PATH . '/Upload.php';

Auth::requireApiAuth([ROLE_ADMIN]);

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $pageSlug = trim((string) ($_GET['page_slug'] ?? ''));
    if ($pageSlug !== '') {
        $rows = Database::fetchAll(
            'SELECT * FROM cms_content WHERE page_slug = ? ORDER BY sort_order ASC, id DESC',
            [$pageSlug]
        );
    } else {
        $rows = Database::fetchAll(
            'SELECT * FROM cms_content ORDER BY page_slug ASC, sort_order ASC, id DESC'
        );
    }
    Response::success(['items' => $rows]);
}

if ($method === 'POST') {
    $input = api_input();
    api_verify_csrf($input);

    $action = (string) ($input['action'] ?? 'save');

    if ($action === 'delete') {
        $id = (int) ($input['id'] ?? 0);
        if ($id <= 0) {
            Response::error('Invalid CMS item ID.', 422);
        }
        Database::execute('DELETE FROM cms_content WHERE id = ?', [$id]);
        Auth::logAudit('cms.delete', 'cms_content', (string) $id);
        Response::success([], 'CMS item deleted.');
    }

    $id          = (int) ($input['id'] ?? 0);
    $pageSlug    = trim((string) ($input['page_slug'] ?? 'banners'));
    $sectionKey  = trim((string) ($input['section_key'] ?? ''));
    $title       = trim((string) ($input['title'] ?? ''));
    $subtitle    = trim((string) ($input['subtitle'] ?? ''));
    $body        = trim((string) ($input['body'] ?? ''));
    $mediaPath   = trim((string) ($input['media_path'] ?? ''));
    $metaJsonRaw = $input['meta_json'] ?? null;
    $sortOrder   = (int) ($input['sort_order'] ?? 0);
    $isPublished = isset($input['is_published']) ? (int) (bool) $input['is_published'] : 1;

    if ($sectionKey === '') {
        $sectionKey = $pageSlug . '_' . date('YmdHis') . '_' . random_int(100, 999);
    }

    // Optional uploaded image
    if (isset($_FILES['media_file']) && $_FILES['media_file']['error'] === UPLOAD_ERR_OK) {
        $up = Upload::handle($_FILES['media_file'], UPLOAD_PATH . DIRECTORY_SEPARATOR . 'cms', [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ]);
        if (!$up['ok']) {
            Response::error((string) ($up['error'] ?? 'Image upload failed.'), 422);
        }
        $mediaPath = 'uploads/cms/' . $up['filename'];
    }

    $metaJson = null;
    if (is_array($metaJsonRaw)) {
        $metaJson = json_encode($metaJsonRaw, JSON_UNESCAPED_UNICODE);
    } elseif (is_string($metaJsonRaw) && trim($metaJsonRaw) !== '') {
        $decoded = json_decode($metaJsonRaw, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            $metaJson = json_encode($decoded, JSON_UNESCAPED_UNICODE);
        } else {
            $metaJson = json_encode(['raw' => $metaJsonRaw], JSON_UNESCAPED_UNICODE);
        }
    }

    if ($id > 0) {
        Database::execute(
            'UPDATE cms_content
             SET page_slug = ?, section_key = ?, title = ?, subtitle = ?, body = ?,
                 media_path = ?, meta_json = ?, sort_order = ?, is_published = ?, updated_by = ?
             WHERE id = ?',
            [$pageSlug, $sectionKey, $title, $subtitle, $body, $mediaPath ?: null, $metaJson, $sortOrder, $isPublished, Auth::id(), $id]
        );
        Auth::logAudit('cms.update', 'cms_content', (string) $id, ['page_slug' => $pageSlug]);
        Response::success(['id' => $id], 'CMS content updated.');
    }

    $newId = Database::insert(
        'INSERT INTO cms_content (page_slug, section_key, title, subtitle, body, media_path, meta_json, sort_order, is_published, updated_by)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE
           title = VALUES(title), subtitle = VALUES(subtitle), body = VALUES(body),
           media_path = COALESCE(VALUES(media_path), media_path), meta_json = VALUES(meta_json),
           sort_order = VALUES(sort_order), is_published = VALUES(is_published), updated_by = VALUES(updated_by)',
        [$pageSlug, $sectionKey, $title, $subtitle, $body, $mediaPath ?: null, $metaJson, $sortOrder, $isPublished, Auth::id()]
    );
    Auth::logAudit('cms.save', 'cms_content', $newId, ['page_slug' => $pageSlug, 'section_key' => $sectionKey]);
    Response::success(['id' => (int) $newId], 'CMS content saved.', 201);
}

Response::error('Method not allowed.', 405);
