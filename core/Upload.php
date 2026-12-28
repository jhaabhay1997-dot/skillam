<?php
/**
 * Secure File Upload Helper
 */

declare(strict_types=1);

class Upload
{
    /** @var array<string, string> Default allowed MIME types to extensions */
    public const ALLOWED_TYPES = [
        'application/pdf'                                                         => 'pdf',
        'image/jpeg'                                                              => 'jpg',
        'image/png'                                                               => 'png',
        'image/webp'                                                              => 'webp',
        'application/msword'                                                      => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.ms-powerpoint'                                           => 'ppt',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
        'text/plain'                                                              => 'txt',
        'application/zip'                                                         => 'zip',
    ];

    /**
     * Validate and store an uploaded file into a target directory.
     *
     * @param array<string, mixed>      $file         Entry from $_FILES
     * @param string                    $targetDir    Absolute destination directory
     * @param array<string, string>|null $allowedTypes MIME => ext map
     * @return array{ok:bool, path?:string, filename?:string, mime?:string, size?:int, error?:string}
     */
    public static function handle(
        array $file,
        string $targetDir,
        ?array $allowedTypes = null,
        ?int $maxBytes = null
    ): array {
        $allowedTypes = $allowedTypes ?? self::ALLOWED_TYPES;
        $maxBytes = $maxBytes ?? (defined('UPLOAD_MAX_BYTES') ? UPLOAD_MAX_BYTES : 10 * 1024 * 1024);

        if (!isset($file['error']) || is_array($file['error'])) {
            return ['ok' => false, 'error' => 'Invalid upload payload.'];
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => self::uploadErrorMessage((int) $file['error'])];
        }

        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > $maxBytes) {
            return ['ok' => false, 'error' => 'File size exceeds allowed limit.'];
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            return ['ok' => false, 'error' => 'Upload verification failed.'];
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmpPath);
        if (!is_string($mime) || !isset($allowedTypes[$mime])) {
            return ['ok' => false, 'error' => 'Unsupported file type.'];
        }

        if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            return ['ok' => false, 'error' => 'Failed to create upload directory.'];
        }

        $ext = $allowedTypes[$mime];
        $filename = date('Ymd_His') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $destination = rtrim($targetDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filename;

        if (!move_uploaded_file($tmpPath, $destination)) {
            return ['ok' => false, 'error' => 'Failed to move uploaded file.'];
        }

        return [
            'ok'       => true,
            'path'     => $destination,
            'filename' => $filename,
            'mime'     => $mime,
            'size'     => $size,
        ];
    }

    private static function uploadErrorMessage(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Uploaded file is too large.',
            UPLOAD_ERR_PARTIAL                        => 'File was only partially uploaded.',
            UPLOAD_ERR_NO_FILE                        => 'No file was uploaded.',
            UPLOAD_ERR_NO_TMP_DIR                     => 'Missing temporary folder.',
            UPLOAD_ERR_CANT_WRITE                     => 'Failed to write file to disk.',
            UPLOAD_ERR_EXTENSION                      => 'Upload stopped by PHP extension.',
            default                                   => 'Unknown upload error.',
        };
    }
}
