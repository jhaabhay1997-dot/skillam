<?php
/**
 * Admin Gallery Management API (Admin-Only)
 *
 * Structure:
 *  - 4 Fixed Top-Level Sections (undeletable):
 *      1. english-sessions  -> Interactive Classroom Sessions (public/courses/english.php)
 *      2. computer-sessions -> Classroom & Lab Sessions (public/courses/computer.php)
 *      3. aviation-sessions -> Practical Aviation Sessions (public/courses/aviation.php)
 *      4. main-gallery      -> Gallery (public/gallery.php, contains subsections)
 *  - Gallery Subsections (stored in cms_content with page_slug = 'gallery_section', target = 'main_gallery')
 *  - Gallery Images (stored in cms_content with page_slug = 'gallery_item')
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';
require_once CORE_PATH . '/Upload.php';

Auth::requireApiAuth([ROLE_ADMIN]);

const GALLERY_FIXED_SECTIONS = [
    'english-sessions' => [
        'key'    => 'english-sessions',
        'title'  => 'Interactive Classroom Sessions',
        'target' => 'english',
        'has_subsections' => false,
    ],
    'computer-sessions' => [
        'key'    => 'computer-sessions',
        'title'  => 'Classroom & Lab Sessions',
        'target' => 'computer',
        'has_subsections' => false,
    ],
    'aviation-sessions' => [
        'key'    => 'aviation-sessions',
        'title'  => 'Practical Aviation Sessions',
        'target' => 'aviation',
        'has_subsections' => false,
    ],
    'main-gallery' => [
        'key'    => 'main-gallery',
        'title'  => 'Gallery',
        'target' => 'main_gallery',
        'has_subsections' => true,
    ],
];

const GALLERY_ALLOWED_MIMES = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
];

/**
 * Ensure the 3 course fixed sections and default Gallery subsections exist in cms_content.
 */
function gallery_ensure_defaults(): void
{
    $courseSections = [
        ['key' => 'english-sessions',  'title' => 'Interactive Classroom Sessions', 'target' => 'english',  'order' => 1],
        ['key' => 'computer-sessions', 'title' => 'Classroom & Lab Sessions',       'target' => 'computer', 'order' => 2],
        ['key' => 'aviation-sessions', 'title' => 'Practical Aviation Sessions',    'target' => 'aviation', 'order' => 3],
    ];

    foreach ($courseSections as $sec) {
        Database::insert(
            "INSERT INTO cms_content (page_slug, section_key, title, subtitle, meta_json, sort_order, is_published, updated_by)
             VALUES ('gallery_section', ?, ?, '', ?, ?, 1, ?)
             ON DUPLICATE KEY UPDATE title = title",
            [
                $sec['key'],
                $sec['title'],
                json_encode(['target' => $sec['target']], JSON_UNESCAPED_UNICODE),
                $sec['order'],
                Auth::id(),
            ]
        );
    }
}

function gallery_slugify(string $text): string
{
    $slug = strtolower(trim($text));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
    return trim($slug, '-');
}

function gallery_delete_uploaded_file(?string $mediaPath): void
{
    if (!$mediaPath || (!str_starts_with($mediaPath, 'uploads/gallery/') && !str_starts_with($mediaPath, 'storage/uploads/gallery/'))) {
        return;
    }
    $filename = basename($mediaPath);
    if ($filename === '' || $filename === '.' || $filename === '..') {
        return;
    }
    $fullPath = UPLOAD_PATH . DIRECTORY_SEPARATOR . 'gallery' . DIRECTORY_SEPARATOR . $filename;
    if (is_file($fullPath)) {
        @unlink($fullPath);
    }
}

/**
 * Count existing images in a given section (or subsection for main-gallery).
 */
function gallery_count_items(string $parentSection, string $subsection = ''): int
{
    $targetKey = ($parentSection === 'main-gallery') ? $subsection : $parentSection;
    if ($targetKey === '') {
        return 0;
    }

    $rows = Database::fetchAll(
        "SELECT meta_json FROM cms_content WHERE page_slug = 'gallery_item'"
    );
    $cnt = 0;
    foreach ($rows as $row) {
        $m = json_decode((string) ($row['meta_json'] ?? '{}'), true);
        if (is_array($m) && ($m['section'] ?? '') === $targetKey) {
            $cnt++;
        }
    }
    return $cnt;
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    gallery_ensure_defaults();

    $action = trim((string) ($_GET['action'] ?? ''));
    if ($action === 'next_order') {
        $parentSection = trim((string) ($_GET['section'] ?? ''));
        $subsection    = trim((string) ($_GET['subsection'] ?? ''));
        $count         = gallery_count_items($parentSection, $subsection);
        Response::success([
            'count'      => $count,
            'next_order' => $count + 1,
        ]);
    }

    $sectionRows = Database::fetchAll(
        "SELECT id, section_key, title, subtitle, meta_json, sort_order, is_published
         FROM cms_content
         WHERE page_slug = 'gallery_section'
         ORDER BY sort_order ASC, id ASC"
    );

    $subsections = [];
    foreach ($sectionRows as $row) {
        $meta = json_decode((string) ($row['meta_json'] ?? '{}'), true);
        if (!is_array($meta)) {
            $meta = [];
        }
        $target = (string) ($meta['target'] ?? 'main_gallery');
        if ($target === 'main_gallery') {
            $subsections[] = [
                'id'           => (int) $row['id'],
                'section_key'  => (string) $row['section_key'],
                'title'        => (string) ($row['title'] ?? ''),
                'subtitle'     => (string) ($row['subtitle'] ?? ''),
                'sort_order'   => (int) $row['sort_order'],
                'is_published' => (int) $row['is_published'],
            ];
        }
    }

    $itemRows = Database::fetchAll(
        "SELECT id, section_key, title, subtitle, media_path, meta_json, sort_order, is_published, updated_at
         FROM cms_content
         WHERE page_slug = 'gallery_item'
         ORDER BY sort_order ASC, id DESC"
    );

    $items = [];
    foreach ($itemRows as $row) {
        $meta = json_decode((string) ($row['meta_json'] ?? '{}'), true);
        if (!is_array($meta)) {
            $meta = [];
        }
        $secKey = (string) ($meta['section'] ?? '');
        $parent = isset(GALLERY_FIXED_SECTIONS[$secKey]) && $secKey !== 'main-gallery'
            ? $secKey
            : 'main-gallery';

        $items[] = [
            'id'             => (int) $row['id'],
            'section_key'    => (string) $row['section_key'],
            'parent_section' => $parent,
            'subsection'     => $parent === 'main-gallery' ? $secKey : '',
            'section'        => $secKey,
            'title'          => (string) ($row['title'] ?? ''),
            'alt'            => (string) ($row['subtitle'] ?? ''),
            'media_path'     => (string) ($row['media_path'] ?? ''),
            'sort_order'     => (int) $row['sort_order'],
            'is_published'   => (int) $row['is_published'],
            'updated_at'     => (string) ($row['updated_at'] ?? ''),
        ];
    }

    Response::success([
        'fixed_sections' => array_values(GALLERY_FIXED_SECTIONS),
        'subsections'    => $subsections,
        'items'          => $items,
    ]);
}

if ($method === 'POST') {
    $input = api_input();
    api_verify_csrf($input);

    $action = (string) ($input['action'] ?? '');

    // --- Gallery Subsection CRUD (inside 'Gallery' only; the 4 top-level sections are fixed) ---
    if ($action === 'save_subsection') {
        $id          = (int) ($input['id'] ?? 0);
        $title       = trim((string) ($input['title'] ?? ''));
        $sectionKey  = gallery_slugify((string) ($input['section_key'] ?? ''));
        $subtitle    = trim((string) ($input['subtitle'] ?? ''));
        $sortOrder   = (int) ($input['sort_order'] ?? 0);
        $isPublished = isset($input['is_published']) ? (int) (bool) $input['is_published'] : 1;

        if ($title === '') {
            Response::error('Subsection name is required.', 422);
        }
        if ($sectionKey === '') {
            $sectionKey = gallery_slugify($title);
        }
        if ($sectionKey === '' || isset(GALLERY_FIXED_SECTIONS[$sectionKey])) {
            $sectionKey = 'sub-' . ($sectionKey !== '' ? $sectionKey : random_int(100, 999));
        }

        $metaJson = json_encode(['target' => 'main_gallery'], JSON_UNESCAPED_UNICODE);

        if ($id > 0) {
            $existing = Database::fetchOne(
                "SELECT id, section_key FROM cms_content WHERE id = ? AND page_slug = 'gallery_section'",
                [$id]
            );
            if (!$existing) {
                Response::error('Subsection not found.', 404);
            }
            $oldKey = (string) $existing['section_key'];
            if (isset(GALLERY_FIXED_SECTIONS[$oldKey])) {
                Response::error('Fixed sections cannot be modified here.', 422);
            }

            $dup = Database::fetchOne(
                "SELECT id FROM cms_content WHERE page_slug = 'gallery_section' AND section_key = ? AND id <> ?",
                [$sectionKey, $id]
            );
            if ($dup) {
                Response::error('A subsection with this key already exists.', 422);
            }

            Database::execute(
                "UPDATE cms_content
                 SET section_key = ?, title = ?, subtitle = ?, meta_json = ?, sort_order = ?, is_published = ?, updated_by = ?
                 WHERE id = ? AND page_slug = 'gallery_section'",
                [$sectionKey, $title, $subtitle, $metaJson, $sortOrder, $isPublished, Auth::id(), $id]
            );

            if ($oldKey !== $sectionKey) {
                $linked = Database::fetchAll("SELECT id, meta_json FROM cms_content WHERE page_slug = 'gallery_item'");
                foreach ($linked as $item) {
                    $m = json_decode((string) ($item['meta_json'] ?? '{}'), true);
                    if (is_array($m) && ($m['section'] ?? '') === $oldKey) {
                        $m['section'] = $sectionKey;
                        Database::execute(
                            'UPDATE cms_content SET meta_json = ? WHERE id = ?',
                            [json_encode($m, JSON_UNESCAPED_UNICODE), (int) $item['id']]
                        );
                    }
                }
            }

            Auth::logAudit('gallery.subsection.update', 'cms_content', (string) $id, ['section_key' => $sectionKey]);
            Response::success(['id' => $id, 'section_key' => $sectionKey], 'Gallery subsection updated.');
        }

        $dup = Database::fetchOne(
            "SELECT id FROM cms_content WHERE page_slug = 'gallery_section' AND section_key = ?",
            [$sectionKey]
        );
        if ($dup) {
            Response::error('A subsection with this key already exists.', 422);
        }

        $newId = Database::insert(
            "INSERT INTO cms_content (page_slug, section_key, title, subtitle, meta_json, sort_order, is_published, updated_by)
             VALUES ('gallery_section', ?, ?, ?, ?, ?, ?, ?)",
            [$sectionKey, $title, $subtitle, $metaJson, $sortOrder, $isPublished, Auth::id()]
        );

        Auth::logAudit('gallery.subsection.create', 'cms_content', (string) $newId, ['section_key' => $sectionKey]);
        Response::success(['id' => (int) $newId, 'section_key' => $sectionKey], 'Gallery subsection created.', 201);
    }

    if ($action === 'delete_subsection') {
        $id = (int) ($input['id'] ?? 0);
        if ($id <= 0) {
            Response::error('Invalid subsection ID.', 422);
        }
        $existing = Database::fetchOne(
            "SELECT id, section_key FROM cms_content WHERE id = ? AND page_slug = 'gallery_section'",
            [$id]
        );
        if (!$existing) {
            Response::error('Subsection not found.', 404);
        }
        $secKey = (string) $existing['section_key'];
        if (isset(GALLERY_FIXED_SECTIONS[$secKey])) {
            Response::error('This is a fixed section and cannot be deleted.', 422);
        }

        $items = Database::fetchAll("SELECT id, meta_json FROM cms_content WHERE page_slug = 'gallery_item'");
        foreach ($items as $item) {
            $m = json_decode((string) ($item['meta_json'] ?? '{}'), true);
            if (is_array($m) && ($m['section'] ?? '') === $secKey) {
                Response::error('Cannot delete subsection while it still contains images. Move or delete its images first.', 422);
            }
        }

        Database::execute("DELETE FROM cms_content WHERE id = ? AND page_slug = 'gallery_section'", [$id]);
        Auth::logAudit('gallery.subsection.delete', 'cms_content', (string) $id, ['section_key' => $secKey]);
        Response::success([], 'Gallery subsection deleted.');
    }

    // --- Image Upload / Update / Delete ---
    if ($action === 'save_image') {
        $id            = (int) ($input['id'] ?? 0);
        $parentSection = trim((string) ($input['parent_section'] ?? ''));
        $subsection    = trim((string) ($input['subsection'] ?? ''));
        $title         = trim((string) ($input['title'] ?? ''));
        $alt           = trim((string) ($input['alt'] ?? ''));
        $mediaPath     = trim((string) ($input['media_path'] ?? ''));
        $sortOrder     = (int) ($input['sort_order'] ?? 1);
        $isPublished   = isset($input['is_published']) ? (int) (bool) $input['is_published'] : 1;

        if (!isset(GALLERY_FIXED_SECTIONS[$parentSection])) {
            Response::error('Please select a valid section.', 422);
        }
        if ($parentSection === 'main-gallery' && $subsection === '') {
            Response::error('Please select a subsection of Gallery.', 422);
        }

        $targetSectionKey = ($parentSection === 'main-gallery') ? $subsection : $parentSection;
        $metaJson = json_encode([
            'parent'  => $parentSection,
            'section' => $targetSectionKey,
        ], JSON_UNESCAPED_UNICODE);

        $targetDir = UPLOAD_PATH . DIRECTORY_SEPARATOR . 'gallery';

        // Edit existing image
        if ($id > 0) {
            $existing = Database::fetchOne(
                "SELECT id, media_path FROM cms_content WHERE id = ? AND page_slug = 'gallery_item'",
                [$id]
            );
            if (!$existing) {
                Response::error('Gallery image not found.', 404);
            }

            if (isset($_FILES['images']) && is_array($_FILES['images']['error']) && (int) $_FILES['images']['error'][0] === UPLOAD_ERR_OK) {
                $singleFile = [
                    'name'     => $_FILES['images']['name'][0],
                    'type'     => $_FILES['images']['type'][0],
                    'tmp_name' => $_FILES['images']['tmp_name'][0],
                    'error'    => $_FILES['images']['error'][0],
                    'size'     => $_FILES['images']['size'][0],
                ];
                $up = Upload::handle($singleFile, $targetDir, GALLERY_ALLOWED_MIMES);
                if (!$up['ok']) {
                    Response::error((string) ($up['error'] ?? 'Image upload failed.'), 422);
                }
                gallery_delete_uploaded_file((string) ($existing['media_path'] ?? ''));
                $mediaPath = 'uploads/gallery/' . $up['filename'];
            } elseif (isset($_FILES['image']) && (int) $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $up = Upload::handle($_FILES['image'], $targetDir, GALLERY_ALLOWED_MIMES);
                if (!$up['ok']) {
                    Response::error((string) ($up['error'] ?? 'Image upload failed.'), 422);
                }
                gallery_delete_uploaded_file((string) ($existing['media_path'] ?? ''));
                $mediaPath = 'uploads/gallery/' . $up['filename'];
            }

            if ($mediaPath === '') {
                $mediaPath = (string) ($existing['media_path'] ?? '');
            }
            if ($mediaPath === '') {
                Response::error('Image file or path is required.', 422);
            }
            if ($title === '') {
                Response::error('Image name is required.', 422);
            }

            Database::execute(
                "UPDATE cms_content
                 SET title = ?, subtitle = ?, media_path = ?, meta_json = ?, sort_order = ?, is_published = ?, updated_by = ?
                 WHERE id = ? AND page_slug = 'gallery_item'",
                [$title, $alt !== '' ? $alt : $title, $mediaPath, $metaJson, $sortOrder, $isPublished, Auth::id(), $id]
            );

            Auth::logAudit('gallery.image.update', 'cms_content', (string) $id, ['section' => $targetSectionKey]);
            Response::success(['id' => $id], 'Gallery image updated.');
        }

        // New upload(s)
        $uploadedFiles = [];
        if (isset($_FILES['images']) && is_array($_FILES['images']['name'])) {
            $count = count($_FILES['images']['name']);
            for ($i = 0; $i < $count; $i++) {
                if ((int) $_FILES['images']['error'][$i] === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                $singleFile = [
                    'name'     => $_FILES['images']['name'][$i],
                    'type'     => $_FILES['images']['type'][$i],
                    'tmp_name' => $_FILES['images']['tmp_name'][$i],
                    'error'    => $_FILES['images']['error'][$i],
                    'size'     => $_FILES['images']['size'][$i],
                ];
                $up = Upload::handle($singleFile, $targetDir, GALLERY_ALLOWED_MIMES);
                if (!$up['ok']) {
                    Response::error((string) ($up['error'] ?? 'Image upload failed.'), 422);
                }
                $uploadedFiles[] = [
                    'path' => 'uploads/gallery/' . $up['filename'],
                    'name' => pathinfo((string) $_FILES['images']['name'][$i], PATHINFO_FILENAME),
                ];
            }
        } elseif (isset($_FILES['image']) && (int) $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $up = Upload::handle($_FILES['image'], $targetDir, GALLERY_ALLOWED_MIMES);
            if (!$up['ok']) {
                Response::error((string) ($up['error'] ?? 'Image upload failed.'), 422);
            }
            $uploadedFiles[] = [
                'path' => 'uploads/gallery/' . $up['filename'],
                'name' => pathinfo((string) $_FILES['image']['name'], PATHINFO_FILENAME),
            ];
        }

        if (empty($uploadedFiles) && $mediaPath !== '') {
            $uploadedFiles[] = [
                'path' => $mediaPath,
                'name' => $title !== '' ? $title : 'Gallery Photo',
            ];
        }

        if (empty($uploadedFiles)) {
            Response::error('Please select at least one image to upload (JPG, PNG, or WebP).', 422);
        }

        $createdIds = [];
        foreach ($uploadedFiles as $idx => $fileInfo) {
            $itemTitle = $title !== '' ? $title : ucwords(str_replace(['-', '_'], ' ', $fileInfo['name']));
            $itemAlt   = $alt !== '' ? $alt : $itemTitle;
            $itemKey   = 'img_' . date('YmdHis') . '_' . bin2hex(random_bytes(3));
            $newId = Database::insert(
                "INSERT INTO cms_content (page_slug, section_key, title, subtitle, media_path, meta_json, sort_order, is_published, updated_by)
                 VALUES ('gallery_item', ?, ?, ?, ?, ?, ?, ?, ?)",
                [$itemKey, $itemTitle, $itemAlt, $fileInfo['path'], $metaJson, $sortOrder + $idx, $isPublished, Auth::id()]
            );
            $createdIds[] = (int) $newId;
        }

        Auth::logAudit('gallery.image.create', 'cms_content', implode(',', $createdIds), ['section' => $targetSectionKey, 'count' => count($createdIds)]);
        Response::success(['ids' => $createdIds], count($createdIds) . ' image(s) added.', 201);
    }

    if ($action === 'toggle_image') {
        $id = (int) ($input['id'] ?? 0);
        $isPublished = (int) (bool) ($input['is_published'] ?? 1);
        if ($id <= 0) {
            Response::error('Invalid image ID.', 422);
        }
        Database::execute(
            "UPDATE cms_content SET is_published = ?, updated_by = ? WHERE id = ? AND page_slug = 'gallery_item'",
            [$isPublished, Auth::id(), $id]
        );
        Response::success([], 'Image visibility updated.');
    }

    if ($action === 'delete_image') {
        $id = (int) ($input['id'] ?? 0);
        if ($id <= 0) {
            Response::error('Invalid image ID.', 422);
        }
        $existing = Database::fetchOne(
            "SELECT id, media_path FROM cms_content WHERE id = ? AND page_slug = 'gallery_item'",
            [$id]
        );
        if (!$existing) {
            Response::error('Gallery image not found.', 404);
        }
        gallery_delete_uploaded_file((string) ($existing['media_path'] ?? ''));
        Database::execute("DELETE FROM cms_content WHERE id = ? AND page_slug = 'gallery_item'", [$id]);
        Auth::logAudit('gallery.image.delete', 'cms_content', (string) $id);
        Response::success([], 'Gallery image deleted.');
    }

    Response::error('Unknown action.', 422);
}

Response::error('Method not allowed.', 405);
