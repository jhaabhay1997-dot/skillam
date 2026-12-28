-- Migration 011: Rename `u_card` column to `user_id` in `users` and `student_auth`

ALTER TABLE `users`
    CHANGE COLUMN `u_card` `user_id` VARCHAR(20) NULL DEFAULT NULL;

ALTER TABLE `student_auth`
    CHANGE COLUMN `u_card` `user_id` VARCHAR(12) NOT NULL;
