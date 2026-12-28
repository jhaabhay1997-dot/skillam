-- Migration 013: Explicit Exam-to-Student Assignments (exam connection)
-- Allows Exam Managers / Admins to assign specific students to running or scheduled exams.

CREATE TABLE IF NOT EXISTS `exam_assignments` (
    `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `exam_id` INT(11) NOT NULL,
    `exmne_id` INT(11) NOT NULL,
    `assigned_by_user_id` INT(11) NULL,
    `assigned_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_exam_assignment` (`exam_id`, `exmne_id`),
    KEY `idx_ea_exmne` (`exmne_id`),
    CONSTRAINT `fk_ea_exam` FOREIGN KEY (`exam_id`) REFERENCES `exam_tbl` (`ex_id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ea_examinee` FOREIGN KEY (`exmne_id`) REFERENCES `examinee_tbl` (`exmne_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
