-- Migration 005: Admin EMS Extensions (skil3775_admission)
-- Adds courses, faculty_profiles, enquiry_notes, student_documents,
-- and extends enquiries status pipeline + appointment_at.

CREATE TABLE IF NOT EXISTS `courses` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `course_code` VARCHAR(50) NOT NULL,
    `title` VARCHAR(150) NOT NULL,
    `category` VARCHAR(80) NOT NULL DEFAULT 'General',
    `duration` VARCHAR(80) NULL,
    `fees` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `eligibility` VARCHAR(255) NULL,
    `curriculum` TEXT NULL,
    `description` TEXT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_courses_code` (`course_code`),
    KEY `idx_courses_category` (`category`),
    KEY `idx_courses_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `courses` (`course_code`, `title`, `category`, `duration`, `fees`, `eligibility`, `curriculum`, `description`, `is_active`) VALUES
('aviation', 'Aviation, Cabin Crew & Ground Staff', 'Aviation', '6 Months', 0.00, '12th Pass / Graduate', 'Cabin Crew Grooming & Etiquette\nAirport Ground Handling & Security\nIn-Flight Safety & Emergency Procedures\nCommunication & Interview Readiness', 'Career-focused aviation and hospitality training with mock interviews and placement support.', 1),
('english', 'Spoken English & Personality Development', 'Communication', '3 Months', 0.00, 'Open to All Learners', 'Grammar & Vocabulary Foundation\nPronunciation & Fluency Practice\nPublic Speaking & Group Discussions\nInterview & Workplace Communication', 'Practical spoken English and confidence-building program for students and professionals.', 1),
('computer', 'Basic & Advanced Computer Lab', 'IT & Computer', '4 Months', 0.00, '10th Pass / Basic Literacy', 'MS Office (Word, Excel, PowerPoint)\nInternet, Email & Digital Productivity\nTally & Accounting Fundamentals\nPractical Lab Projects', '100% hands-on computer training with dedicated lab practice.', 1);

CREATE TABLE IF NOT EXISTS `faculty_profiles` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) NULL,
    `full_name` VARCHAR(150) NOT NULL,
    `email` VARCHAR(150) NULL,
    `phone` VARCHAR(20) NULL,
    `specialization` VARCHAR(150) NULL,
    `qualification` VARCHAR(150) NULL,
    `experience_years` INT(11) NOT NULL DEFAULT 0,
    `bio` TEXT NULL,
    `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_faculty_user` (`user_id`),
    KEY `idx_faculty_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `enquiries`
    MODIFY COLUMN `status` ENUM('new','contacted','interested','applied','admitted','rejected','follow_up','converted','closed') NOT NULL DEFAULT 'new',
    ADD COLUMN IF NOT EXISTS `appointment_at` DATETIME NULL AFTER `follow_up_date`;

CREATE TABLE IF NOT EXISTS `enquiry_notes` (
    `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `enquiry_id` INT(11) UNSIGNED NOT NULL,
    `note_type` ENUM('note','call','appointment','status_change') NOT NULL DEFAULT 'note',
    `note_text` TEXT NOT NULL,
    `scheduled_at` DATETIME NULL,
    `created_by` INT(11) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_en_enquiry` (`enquiry_id`),
    CONSTRAINT `fk_en_enquiry` FOREIGN KEY (`enquiry_id`) REFERENCES `enquiries` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `student_documents` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `student_id` INT(10) NOT NULL,
    `doc_title` VARCHAR(150) NOT NULL,
    `doc_type` VARCHAR(64) NOT NULL DEFAULT 'other',
    `file_path` VARCHAR(255) NOT NULL,
    `mime_type` VARCHAR(100) NULL,
    `file_size` INT(11) NOT NULL DEFAULT 0,
    `uploaded_by` INT(11) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_sd_student` (`student_id`),
    CONSTRAINT `fk_sd_student` FOREIGN KEY (`student_id`) REFERENCES `student_data` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
