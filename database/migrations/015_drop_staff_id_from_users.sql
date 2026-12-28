-- Migration 015: Drop `staff_id` column from `users` table

SET @has_staff_id := (
    SELECT COUNT(*)
    FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'users'
      AND column_name = 'staff_id'
);

SET @drop_staff_id_sql := IF(
    @has_staff_id > 0,
    'ALTER TABLE `users` DROP COLUMN `staff_id`',
    'DO 0'
);

PREPARE stmt_drop_staff_id FROM @drop_staff_id_sql;
EXECUTE stmt_drop_staff_id;
DEALLOCATE PREPARE stmt_drop_staff_id;
