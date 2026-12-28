-- Migration 002: Enquiries & LMS Tables (skil3775_admission)
-- Non-destructive: creates new tables only.

CREATE TABLE IF NOT EXISTS `enquiries` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `full_name` VARCHAR(150) NOT NULL,
    `phone` VARCHAR(20) NOT NULL,
    `email` VARCHAR(150) NULL,
    `course_interest` VARCHAR(100) NOT NULL,
    `source` VARCHAR(64) NOT NULL DEFAULT 'website',
    `status` ENUM('new','contacted','follow_up','converted','closed') NOT NULL DEFAULT 'new',
    `assigned_to` INT(11) NULL,
    `notes` TEXT NULL,
    `follow_up_date` DATE NULL,
    `converted_student_id` INT(10) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_enquiries_status` (`status`),
    KEY `idx_enquiries_phone` (`phone`),
    KEY `idx_enquiries_assigned` (`assigned_to`),
    KEY `idx_enquiries_followup` (`follow_up_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `batches` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `batch_code` VARCHAR(50) NOT NULL,
    `batch_name` VARCHAR(150) NOT NULL,
    `course_code` VARCHAR(50) NOT NULL,
    `faculty_id` INT(11) NULL,
    `schedule_text` VARCHAR(150) NULL,
    `start_date` DATE NULL,
    `end_date` DATE NULL,
    `capacity` INT(11) NOT NULL DEFAULT 30,
    `status` ENUM('upcoming','active','completed','archived') NOT NULL DEFAULT 'active',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_batches_code` (`batch_code`),
    KEY `idx_batches_course` (`course_code`),
    KEY `idx_batches_faculty` (`faculty_id`),
    KEY `idx_batches_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `batch_students` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `batch_id` INT(11) UNSIGNED NOT NULL,
    `student_id` INT(10) NOT NULL,
    `enrolled_at` DATE NOT NULL,
    `status` ENUM('active','completed','dropped','transferred') NOT NULL DEFAULT 'active',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_batch_student` (`batch_id`, `student_id`),
    KEY `idx_bs_student` (`student_id`),
    CONSTRAINT `fk_bs_batch` FOREIGN KEY (`batch_id`) REFERENCES `batches` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_bs_student` FOREIGN KEY (`student_id`) REFERENCES `student_data` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `attendance` (
    `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `batch_id` INT(11) UNSIGNED NOT NULL,
    `student_id` INT(10) NOT NULL,
    `attendance_date` DATE NOT NULL,
    `status` ENUM('present','absent','late','excused') NOT NULL DEFAULT 'present',
    `marked_by` INT(11) NULL,
    `remarks` VARCHAR(255) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_attendance_day` (`batch_id`, `student_id`, `attendance_date`),
    KEY `idx_att_date` (`attendance_date`),
    KEY `idx_att_student` (`student_id`),
    CONSTRAINT `fk_att_batch` FOREIGN KEY (`batch_id`) REFERENCES `batches` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_att_student` FOREIGN KEY (`student_id`) REFERENCES `student_data` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `learning_materials` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `batch_id` INT(11) UNSIGNED NULL,
    `course_code` VARCHAR(50) NULL,
    `title` VARCHAR(200) NOT NULL,
    `description` TEXT NULL,
    `material_type` ENUM('pdf','video','link','document','slides') NOT NULL DEFAULT 'pdf',
    `file_path` VARCHAR(255) NULL,
    `external_url` VARCHAR(500) NULL,
    `uploaded_by` INT(11) NULL,
    `is_published` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_lm_batch` (`batch_id`),
    KEY `idx_lm_course` (`course_code`),
    CONSTRAINT `fk_lm_batch` FOREIGN KEY (`batch_id`) REFERENCES `batches` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `assignments` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `batch_id` INT(11) UNSIGNED NOT NULL,
    `title` VARCHAR(200) NOT NULL,
    `instructions` TEXT NULL,
    `attachment_path` VARCHAR(255) NULL,
    `due_date` DATETIME NULL,
    `max_marks` INT(11) NOT NULL DEFAULT 100,
    `created_by` INT(11) NULL,
    `status` ENUM('draft','published','closed') NOT NULL DEFAULT 'published',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_asgn_batch` (`batch_id`),
    KEY `idx_asgn_due` (`due_date`),
    CONSTRAINT `fk_asgn_batch` FOREIGN KEY (`batch_id`) REFERENCES `batches` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `assignment_submissions` (
    `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `assignment_id` INT(11) UNSIGNED NOT NULL,
    `student_id` INT(10) NOT NULL,
    `submission_text` TEXT NULL,
    `file_path` VARCHAR(255) NULL,
    `submitted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `marks_obtained` DECIMAL(6,2) NULL,
    `feedback` TEXT NULL,
    `graded_by` INT(11) NULL,
    `graded_at` DATETIME NULL,
    `status` ENUM('submitted','late','graded','resubmit') NOT NULL DEFAULT 'submitted',
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_sub_assignment_student` (`assignment_id`, `student_id`),
    KEY `idx_sub_student` (`student_id`),
    CONSTRAINT `fk_sub_assignment` FOREIGN KEY (`assignment_id`) REFERENCES `assignments` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_sub_student` FOREIGN KEY (`student_id`) REFERENCES `student_data` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
