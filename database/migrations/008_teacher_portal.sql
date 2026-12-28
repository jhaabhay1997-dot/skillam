-- Migration 008: Teacher Portal Extensions (skil3775_admission)
-- Non-destructive: adds test-creation permission flag on faculty_profiles,
-- module_name on learning_materials, and batch_announcements table.

ALTER TABLE `faculty_profiles`
    ADD COLUMN IF NOT EXISTS `can_create_tests` TINYINT(1) NOT NULL DEFAULT 0 AFTER `status`;

ALTER TABLE `learning_materials`
    ADD COLUMN IF NOT EXISTS `module_name` VARCHAR(150) NULL AFTER `course_code`;

CREATE TABLE IF NOT EXISTS `batch_announcements` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `batch_id` INT(11) UNSIGNED NOT NULL,
    `faculty_id` INT(11) UNSIGNED NULL,
    `created_by` INT(11) NULL,
    `title` VARCHAR(200) NOT NULL,
    `message` TEXT NOT NULL,
    `priority` ENUM('normal','important','urgent') NOT NULL DEFAULT 'normal',
    `is_pinned` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_ba_batch` (`batch_id`),
    KEY `idx_ba_created` (`created_at`),
    CONSTRAINT `fk_ba_batch` FOREIGN KEY (`batch_id`) REFERENCES `batches` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
