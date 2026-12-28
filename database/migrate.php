<?php
/**
 * Non-destructive Migration Runner
 *
 * Usage: C:\xampp\php\php.exe database/migrate.php
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';
require_once CORE_PATH . '/Database.php';

$migrations = [
    [
        'file' => __DIR__ . '/migrations/001_admission_rbac_and_audit.sql',
        'conn' => 'admission',
    ],
    [
        'file' => __DIR__ . '/migrations/002_admission_enquiries_and_lms.sql',
        'conn' => 'admission',
    ],
    [
        'file' => __DIR__ . '/migrations/003_exam_extensions.sql',
        'conn' => 'exam',
    ],
    [
        'file' => __DIR__ . '/migrations/004_auth_rbac_and_password_resets.sql',
        'conn' => 'admission',
    ],
    [
        'file' => __DIR__ . '/migrations/005_admin_ems_extensions.sql',
        'conn' => 'admission',
    ],
    [
        'file' => __DIR__ . '/migrations/007_test_portal_and_exam_management.sql',
        'conn' => 'exam',
    ],
    [
        'file' => __DIR__ . '/migrations/008_teacher_portal.sql',
        'conn' => 'admission',
    ],
    [
        'file' => __DIR__ . '/migrations/009_admission_and_notifications.sql',
        'conn' => 'admission',
    ],
    [
        'file' => __DIR__ . '/migrations/010_single_users_table_no_super_admin.sql',
        'conn' => 'admission',
    ],
    [
        'file' => __DIR__ . '/migrations/013_exam_student_assignments.sql',
        'conn' => 'exam',
    ],
    [
        'file' => __DIR__ . '/migrations/015_drop_staff_id_from_users.sql',
        'conn' => 'admission',
    ],
];

foreach ($migrations as $item) {
    $file = $item['file'];
    $connName = $item['conn'];

    if (!is_file($file)) {
        fwrite(STDERR, "Missing migration file: {$file}\n");
        exit(1);
    }

    $sql = file_get_contents($file);
    if ($sql === false) {
        fwrite(STDERR, "Unable to read migration file: {$file}\n");
        exit(1);
    }

    $pdo = Database::connection($connName);
    $normalized = str_replace("\r\n", "\n", $sql);
    $lines = array_filter(
        explode("\n", $normalized),
        static fn(string $line): bool => !str_starts_with(ltrim($line), '--')
    );
    $cleanScript = implode("\n", $lines);
    $statements = array_filter(
        array_map('trim', explode(';', $cleanScript)),
        static fn(string $stmt): bool => $stmt !== ''
    );

    foreach ($statements as $cleanSql) {
        $pdo->exec($cleanSql);
    }

    echo sprintf("[OK] Applied %s on '%s'\n", basename($file), $connName);
}

echo "All migrations completed safely.\n";
