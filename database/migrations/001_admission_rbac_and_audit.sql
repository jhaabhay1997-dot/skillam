-- Migration 001: cms_content (skil3775_admission)
-- Non-destructive: does NOT alter or drop existing users or student_data tables.

CREATE TABLE IF NOT EXISTS `cms_content` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `section_key` VARCHAR(100) NOT NULL,
    `page_slug` VARCHAR(64) NOT NULL DEFAULT 'home',
    `title` VARCHAR(255) NULL,
    `subtitle` VARCHAR(255) NULL,
    `body` MEDIUMTEXT NULL,
    `media_path` VARCHAR(255) NULL,
    `meta_json` JSON NULL,
    `sort_order` INT(11) NOT NULL DEFAULT 0,
    `is_published` TINYINT(1) NOT NULL DEFAULT 1,
    `updated_by` INT(11) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_cms_section` (`page_slug`, `section_key`),
    KEY `idx_cms_published` (`is_published`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
