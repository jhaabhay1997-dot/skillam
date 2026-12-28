-- Migration 007: Phase 7 Test Portal & Exam Management Extensions (skil3775_skillam_test)
-- Non-destructive: preserves all historical data in course_tbl, examinee_tbl,
-- exam_tbl, exam_question_tbl, exam_attempt, exam_answers, and feedbacks_tbl.

ALTER TABLE `exam_questions_meta`
    ADD COLUMN IF NOT EXISTS `question_type` ENUM('single_mcq','multi_mcq','true_false','fill_blank','short_answer','descriptive') NOT NULL DEFAULT 'single_mcq' AFTER `eqt_id`,
    ADD COLUMN IF NOT EXISTS `options_json` LONGTEXT NULL AFTER `explanation`;

CREATE TABLE IF NOT EXISTS `exam_settings` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `exam_id` INT(11) NOT NULL,
    `is_published` TINYINT(1) NOT NULL DEFAULT 1,
    `scheduled_start` DATETIME NULL,
    `scheduled_end` DATETIME NULL,
    `result_release_at` DATETIME NULL,
    `results_published` TINYINT(1) NOT NULL DEFAULT 1,
    `negative_marking_enabled` TINYINT(1) NOT NULL DEFAULT 0,
    `default_marks` DECIMAL(5,2) NOT NULL DEFAULT 1.00,
    `default_negative_marks` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    `pass_percentage` DECIMAL(5,2) NOT NULL DEFAULT 50.00,
    `shuffle_questions` TINYINT(1) NOT NULL DEFAULT 0,
    `shuffle_options` TINYINT(1) NOT NULL DEFAULT 0,
    `max_attempts` INT(11) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_exam_settings_exam` (`exam_id`),
    CONSTRAINT `fk_exam_settings_exam` FOREIGN KEY (`exam_id`) REFERENCES `exam_tbl` (`ex_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `exam_session_answers` (
    `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `session_id` BIGINT(20) UNSIGNED NOT NULL,
    `quest_id` INT(11) NOT NULL,
    `answer_text` TEXT NULL,
    `marked_for_review` TINYINT(1) NOT NULL DEFAULT 0,
    `answered_at` DATETIME NULL,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_esa_session_quest` (`session_id`, `quest_id`),
    KEY `idx_esa_quest` (`quest_id`),
    CONSTRAINT `fk_esa_session` FOREIGN KEY (`session_id`) REFERENCES `exam_sessions` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_esa_quest` FOREIGN KEY (`quest_id`) REFERENCES `exam_question_tbl` (`eqt_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `exam_answer_evaluations` (
    `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `session_id` BIGINT(20) UNSIGNED NULL,
    `exam_id` INT(11) NOT NULL,
    `exmne_id` INT(11) NOT NULL,
    `quest_id` INT(11) NOT NULL,
    `marks_awarded` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    `max_marks` DECIMAL(6,2) NOT NULL DEFAULT 1.00,
    `is_correct` TINYINT(1) NULL,
    `evaluation_status` ENUM('auto','pending','graded') NOT NULL DEFAULT 'auto',
    `evaluator_user_id` INT(11) NULL,
    `feedback` TEXT NULL,
    `evaluated_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_eae_exam_exmne_quest` (`exam_id`, `exmne_id`, `quest_id`),
    KEY `idx_eae_status` (`evaluation_status`),
    KEY `idx_eae_session` (`session_id`),
    CONSTRAINT `fk_eae_exam` FOREIGN KEY (`exam_id`) REFERENCES `exam_tbl` (`ex_id`) ON DELETE CASCADE,
    CONSTRAINT `fk_eae_examinee` FOREIGN KEY (`exmne_id`) REFERENCES `examinee_tbl` (`exmne_id`) ON DELETE CASCADE,
    CONSTRAINT `fk_eae_quest` FOREIGN KEY (`quest_id`) REFERENCES `exam_question_tbl` (`eqt_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `exam_results_summary` (
    `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `session_id` BIGINT(20) UNSIGNED NULL,
    `exam_id` INT(11) NOT NULL,
    `exmne_id` INT(11) NOT NULL,
    `total_questions` INT(11) NOT NULL DEFAULT 0,
    `answered_count` INT(11) NOT NULL DEFAULT 0,
    `correct_count` INT(11) NOT NULL DEFAULT 0,
    `incorrect_count` INT(11) NOT NULL DEFAULT 0,
    `unanswered_count` INT(11) NOT NULL DEFAULT 0,
    `pending_eval_count` INT(11) NOT NULL DEFAULT 0,
    `total_marks` DECIMAL(8,2) NOT NULL DEFAULT 0.00,
    `obtained_marks` DECIMAL(8,2) NOT NULL DEFAULT 0.00,
    `percentage` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    `time_taken_seconds` INT(11) NOT NULL DEFAULT 0,
    `passed` TINYINT(1) NOT NULL DEFAULT 0,
    `evaluated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_ers_exam_exmne` (`exam_id`, `exmne_id`),
    KEY `idx_ers_session` (`session_id`),
    CONSTRAINT `fk_ers_exam` FOREIGN KEY (`exam_id`) REFERENCES `exam_tbl` (`ex_id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ers_examinee` FOREIGN KEY (`exmne_id`) REFERENCES `examinee_tbl` (`exmne_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
