-- Migration 006: Student Learning Progress Tracking (skil3775_admission)
-- Non-destructive: adds student_material_progress table for completion tracking.

CREATE TABLE IF NOT EXISTS `student_material_progress` (
    `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `student_id` INT(10) NOT NULL,
    `material_id` INT(11) UNSIGNED NOT NULL,
    `completed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_smp_student_material` (`student_id`, `material_id`),
    KEY `idx_smp_student` (`student_id`),
    CONSTRAINT `fk_smp_student` FOREIGN KEY (`student_id`) REFERENCES `student_data` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_smp_material` FOREIGN KEY (`material_id`) REFERENCES `learning_materials` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
