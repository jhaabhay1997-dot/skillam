-- Migration 004: Unified Auth and Student Portal Activation (skil3775_admission)
-- Non-destructive: preserves all existing users, student_data, and examinee_tbl records.

CREATE TABLE IF NOT EXISTS `student_auth` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `student_data_id` INT(10) NOT NULL,
    `u_card` VARCHAR(12) NOT NULL,
    `password_hash` VARCHAR(255) NULL DEFAULT NULL,
    `examinee_id` INT(11) NULL DEFAULT NULL,
    `activated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `last_login_at` DATETIME NULL DEFAULT NULL,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_student_auth_ucard` (`u_card`),
    KEY `idx_student_auth_sd_id` (`student_data_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
