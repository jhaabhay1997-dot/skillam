<?php
/**
 * Student Avatar Endpoint (Strictly scoped to logged-in student)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';
require_once BASE_PATH . '/portal/student/_context.php';

Auth::requireAuth([ROLE_ADMIN, ROLE_STUDENT]);

$ctx = student_resolve_context();
$imageName = basename(trim((string) ($ctx['student']['image'] ?? '')));

$foundPath = null;
if ($imageName !== '' && $imageName !== '.' && $imageName !== '..') {
    $candidates = [
        UPLOAD_AVATARS_PATH . DIRECTORY_SEPARATOR . $imageName,
        BASE_PATH . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . $imageName,
        BASE_PATH . DIRECTORY_SEPARATOR . '_archive' . DIRECTORY_SEPARATOR . 'nested_duplicates' . DIRECTORY_SEPARATOR . 'admin_admin' . DIRECTORY_SEPARATOR . 'upload_images' . DIRECTORY_SEPARATOR . $imageName,
    ];
    foreach ($candidates as $path) {
        if (is_file($path)) {
            $foundPath = $path;
            break;
        }
    }
}

if ($foundPath !== null) {
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($foundPath) ?: 'image/jpeg';
    if (str_starts_with($mime, 'image/')) {
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($foundPath));
        header('Cache-Control: private, max-age=300');
        readfile($foundPath);
        exit;
    }
}

// Fallback SVG avatar with student initials in Wine & Beige palette
$initials = htmlspecialchars($ctx['initials'], ENT_QUOTES, 'UTF-8');
header('Content-Type: image/svg+xml; charset=utf-8');
header('Cache-Control: private, max-age=300');
echo '<svg xmlns="http://www.w3.org/2000/svg" width="160" height="160" viewBox="0 0 160 160">'
    . '<rect width="160" height="160" rx="24" fill="#722F45"/>'
    . '<text x="50%" y="54%" dominant-baseline="middle" text-anchor="middle" '
    . 'fill="#FAF7F0" font-family="Inter,Arial,sans-serif" font-size="56" font-weight="700">'
    . $initials . '</text></svg>';
exit;
