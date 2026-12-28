-- Migration 003: Extended Exam Tables (skil3775_skillam_test)
-- Non-destructive: does NOT alter or drop existing course_tbl, examinee_tbl,
-- exam_tbl, exam_question_tbl, exam_attempt, exam_answers, or feedbacks_tbl.

CREATE TABLE IF NOT EXISTS `exam_sessions` (
    `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `exam_id` INT(11) NOT NULL,
    `exmne_id` INT(11) NOT NULL,
    `session_token` VARCHAR(64) NOT NULL,
    `question_order` JSON NULL,
    `started_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `expires_at` DATETIME NOT NULL,
    `submitted_at` DATETIME NULL,
    `last_heartbeat_at` DATETIME NULL,
    `status` ENUM('in_progress','submitted','expired','cancelled') NOT NULL DEFAULT 'in_progress',
    `ip_address` VARCHAR(45) NULL,
    `tab_switches` INT(11) NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_exam_session_token` (`session_token`),
    KEY `idx_es_exam_examinee` (`exam_id`, `exmne_id`),
    KEY `idx_es_status` (`status`),
    CONSTRAINT `fk_es_exam` FOREIGN KEY (`exam_id`) REFERENCES `exam_tbl` (`ex_id`) ON DELETE CASCADE,
    CONSTRAINT `fk_es_examinee` FOREIGN KEY (`exmne_id`) REFERENCES `examinee_tbl` (`exmne_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `exam_questions_meta` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `eqt_id` INT(11) NOT NULL,
    `difficulty` ENUM('easy','medium','hard') NOT NULL DEFAULT 'medium',
    `topic_tag` VARCHAR(100) NULL,
    `marks` DECIMAL(5,2) NOT NULL DEFAULT 1.00,
    `negative_marks` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    `explanation` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_eqm_question` (`eqt_id`),
    KEY `idx_eqm_difficulty` (`difficulty`),
    KEY `idx_eqm_topic` (`topic_tag`),
    CONSTRAINT `fk_eqm_question` FOREIGN KEY (`eqt_id`) REFERENCES `exam_question_tbl` (`eqt_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
