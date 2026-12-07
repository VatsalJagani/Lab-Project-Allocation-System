-- Project Allocation: database and demo data
--
-- Create an empty database, then load this file, for example:
--   mysql -u root -e "CREATE DATABASE project_db CHARACTER SET utf8mb4"
--   mysql -u root project_db < images/database/project_db.sql
--
-- Demo sign-ins (change them before real use):
--   faculty admin 4545, other faculty 157 / 454 / 12121: password  faculty-demo
--   students 1122, 1234, 1478, 4563, 5678, 6547:          password  student-demo
-- Passwords are stored as bcrypt hashes. An older copy of this database can be
-- brought up to date with sql/upgrade_2027.sql instead.

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";
SET NAMES utf8mb4;

CREATE TABLE `allocation_process` (
  `id` int(1) NOT NULL,
  `process` int(2) NOT NULL,
  `news` varchar(200) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `allocation_process` (`id`, `process`, `news`) VALUES
(1, 1, 'Groups are open. Make your group before round 1 starts.');

CREATE TABLE `faculty` (
  `faculty_id` int(6) UNSIGNED NOT NULL,
  `name` varchar(25) NOT NULL,
  `password` varchar(255) DEFAULT NULL,
  `email` varchar(30) NOT NULL,
  `contact_no` varchar(14) NOT NULL,
  `admin` int(1) DEFAULT NULL,
  `enable` int(1) DEFAULT NULL,
  PRIMARY KEY (`faculty_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `faculty` (`faculty_id`, `name`, `password`, `email`, `contact_no`, `admin`, `enable`) VALUES
(157, 'apurva maheta', '$2y$10$x9SB3fHVlGPJUJjq.HBf6eVmxvr5.0YYqEhznXryyiaMxHgzSWtHW', 'aam@example.com', '', 0, 1),
(454, 'sitharth shah', '$2y$10$x9SB3fHVlGPJUJjq.HBf6eVmxvr5.0YYqEhznXryyiaMxHgzSWtHW', 'sfas@example.com', '', 0, 1),
(4545, 'tushar ratanpara', '$2y$10$x9SB3fHVlGPJUJjq.HBf6eVmxvr5.0YYqEhznXryyiaMxHgzSWtHW', 'tvr@example.com', '', 1, 1),
(12121, 'hariom pandya', '$2y$10$x9SB3fHVlGPJUJjq.HBf6eVmxvr5.0YYqEhznXryyiaMxHgzSWtHW', 'hp@example.com', '', 0, 1),
(45454, 'abcd', '$2y$10$x9SB3fHVlGPJUJjq.HBf6eVmxvr5.0YYqEhznXryyiaMxHgzSWtHW', 'abcd@example.com', '', 0, 0);

-- "groups" is a reserved word in MySQL 8, so it is always written in backticks.
CREATE TABLE `groups` (
  `leader` int(6) UNSIGNED NOT NULL,
  `mem1` int(6) DEFAULT NULL,
  `mem2` int(6) DEFAULT NULL,
  `mem3` int(6) DEFAULT NULL,
  `average` float NOT NULL,
  `project` int(6) NOT NULL,
  PRIMARY KEY (`leader`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `projects` (
  `project_id` int(6) UNSIGNED NOT NULL AUTO_INCREMENT,
  `faculty` int(6) NOT NULL,
  `definition` varchar(25) NOT NULL,
  `description` varchar(50) DEFAULT NULL,
  `enable` int(1) DEFAULT NULL,
  `selected` int(1) DEFAULT NULL,
  PRIMARY KEY (`project_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 AUTO_INCREMENT=790;

INSERT INTO `projects` (`project_id`, `faculty`, `definition`, `description`, `enable`, `selected`) VALUES
(123, 4545, 'Online Leave Management', 'Online Leave Management', 1, 0),
(159, 4545, 'Resume Generation', 'Automatic Resume Generation (Admin)', 1, 0),
(456, 4545, 'Resort Management system', 'Resort Management system', 1, 0),
(789, 157, 'Library Booking', 'Room and book booking for the library', 1, 0);

CREATE TABLE `students` (
  `student_id` int(6) UNSIGNED NOT NULL,
  `faculty` int(6) NOT NULL,
  `password` varchar(255) DEFAULT NULL,
  `cpi` float NOT NULL,
  `first_name` varchar(15) DEFAULT NULL,
  `last_name` varchar(15) DEFAULT NULL,
  `birthdate` varchar(10) NOT NULL,
  `participate` int(1) DEFAULT NULL,
  `leader` int(6) DEFAULT NULL,
  `allocated` int(1) DEFAULT NULL,
  `email` varchar(35) NOT NULL,
  `contact_no` varchar(13) NOT NULL,
  PRIMARY KEY (`student_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `students` (`student_id`, `faculty`, `password`, `cpi`, `first_name`, `last_name`, `birthdate`, `participate`, `leader`, `allocated`, `email`, `contact_no`) VALUES
(1122, 4545, '$2y$10$I02ozYqqOGnMKUAq3VDdC.fn5.SCTxT8mK5p7CYvK8RQV.E9hpRH.', 8.5, 'haresh', 'karena', '1997-07-04', 1, 0, 0, 'hsk@example.com', ''),
(1234, 4545, '$2y$10$I02ozYqqOGnMKUAq3VDdC.fn5.SCTxT8mK5p7CYvK8RQV.E9hpRH.', 8.9, 'vatsal', 'jagani', '1996-08-08', 1, 0, 0, 'vj@example.com', ''),
(1478, 4545, '$2y$10$I02ozYqqOGnMKUAq3VDdC.fn5.SCTxT8mK5p7CYvK8RQV.E9hpRH.', 8.5, 'mohit', 'jain', '1996-01-01', 1, 0, 0, 'mj@example.com', ''),
(4563, 4545, '$2y$10$I02ozYqqOGnMKUAq3VDdC.fn5.SCTxT8mK5p7CYvK8RQV.E9hpRH.', 7.9, 'keval', 'dhol', '1996-11-01', 1, 0, 0, 'kd@example.com', ''),
(5678, 4545, '$2y$10$I02ozYqqOGnMKUAq3VDdC.fn5.SCTxT8mK5p7CYvK8RQV.E9hpRH.', 7.9, 'hiren', 'italiya', '1996-11-02', 1, 0, 0, 'hi@example.com', ''),
(6547, 4545, '$2y$10$I02ozYqqOGnMKUAq3VDdC.fn5.SCTxT8mK5p7CYvK8RQV.E9hpRH.', 9.2, 'akshit', 'jariwala', '1996-01-01', 1, 0, 0, 'aj@example.com', ''),
(7561, 4545, '$2y$10$I02ozYqqOGnMKUAq3VDdC.fn5.SCTxT8mK5p7CYvK8RQV.E9hpRH.', 8.8, 'sahdev', 'herma', '1997-09-16', 0, 0, 0, 'sh@example.com', '');

-- After a few wrong passwords an account also needs the picture code.
CREATE TABLE `login_throttle` (
  `user_key` varchar(40) NOT NULL,
  `failures` int NOT NULL DEFAULT 0,
  `last_failure` datetime NOT NULL,
  PRIMARY KEY (`user_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
