-- One-time upgrade for a database made from the original project_db.sql.
-- Safe to run more than once.
--
--   mysql -u root project_db < sql/upgrade_2027.sql
--
-- 1. Password columns grow from 20 to 255 characters so they can hold hashes.
--    Existing plain-text passwords keep working and are replaced by a hash the
--    next time each person signs in.
-- 2. Text columns move to utf8mb4.
-- 3. A small table counts wrong passwords per account for the picture code.

ALTER TABLE `students` MODIFY `password` varchar(255) DEFAULT NULL;
ALTER TABLE `faculty`  MODIFY `password` varchar(255) DEFAULT NULL;

ALTER TABLE `allocation_process` CONVERT TO CHARACTER SET utf8mb4;
ALTER TABLE `faculty`  CONVERT TO CHARACTER SET utf8mb4;
ALTER TABLE `groups`   CONVERT TO CHARACTER SET utf8mb4;
ALTER TABLE `projects` CONVERT TO CHARACTER SET utf8mb4;
ALTER TABLE `students` CONVERT TO CHARACTER SET utf8mb4;

CREATE TABLE IF NOT EXISTS `login_throttle` (
  `user_key` varchar(40) NOT NULL,
  `failures` int NOT NULL DEFAULT 0,
  `last_failure` datetime NOT NULL,
  PRIMARY KEY (`user_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Birthdates saved as dd/mm/yyyy by the old forms become yyyy-mm-dd.
UPDATE `students`
SET `birthdate` = CONCAT(SUBSTRING(`birthdate`, 7, 4), '-', SUBSTRING(`birthdate`, 4, 2), '-', SUBSTRING(`birthdate`, 1, 2))
WHERE `birthdate` REGEXP '^[0-9]{2}/[0-9]{2}/[0-9]{4}$';
