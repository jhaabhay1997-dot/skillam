-- Migration 010: Single `users` table with `role`, `created_by`, `updated_by`, `updated_at`
-- Removes `super_admin` role and drops the separate `user_roles` table.

ALTER TABLE `users`
    ADD COLUMN IF NOT EXISTS `role` ENUM(
        'admin',
        'counsellor',
        'counselor',
        'teacher',
        'faculty',
        'exam_manager',
        'student',
        'examinee'
    ) NOT NULL DEFAULT 'admin' AFTER `password`,
    ADD COLUMN IF NOT EXISTS `created_by` INT(11) NULL DEFAULT NULL AFTER `created_at`,
    ADD COLUMN IF NOT EXISTS `updated_by` INT(11) NULL DEFAULT NULL AFTER `created_by`,
    ADD COLUMN IF NOT EXISTS `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `updated_by`;

SET @has_user_roles := (
    SELECT COUNT(*)
    FROM information_schema.tables
    WHERE table_schema = DATABASE() AND table_name = 'user_roles'
);

SET @migrate_roles_sql := IF(
    @has_user_roles > 0,
    "UPDATE `users` u INNER JOIN `user_roles` ur ON ur.user_id = u.id SET u.role = IF(ur.role = 'super_admin', 'admin', ur.role), u.created_by = COALESCE(u.created_by, ur.assigned_by), u.updated_by = COALESCE(u.updated_by, ur.assigned_by)",
    'DO 0'
);

PREPARE stmt_migrate_roles FROM @migrate_roles_sql;
EXECUTE stmt_migrate_roles;
DEALLOCATE PREPARE stmt_migrate_roles;

DROP TABLE IF EXISTS `user_roles`;
