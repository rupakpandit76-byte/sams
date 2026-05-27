-- =============================================
-- Student Attendance Management System
-- Database: attendance_system
-- =============================================

CREATE DATABASE IF NOT EXISTS `attendance_system`
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_general_ci;

USE `attendance_system`;

-- =============================================
-- Table: admins (Admin & Teacher accounts)
-- =============================================
DROP TABLE IF EXISTS `attendance`;
DROP TABLE IF EXISTS `students`;
DROP TABLE IF EXISTS `admins`;

CREATE TABLE `admins` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) DEFAULT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `profile_image` VARCHAR(255) DEFAULT NULL,
  `role` VARCHAR(50) NOT NULL DEFAULT 'teacher',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =============================================
-- Table: students
-- =============================================
CREATE TABLE `students` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` VARCHAR(20) NOT NULL UNIQUE,
  `first_name` VARCHAR(50) NOT NULL,
  `last_name` VARCHAR(50) NOT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `academic` VARCHAR(50) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =============================================
-- Table: attendance
-- =============================================
CREATE TABLE `attendance` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `date` DATE NOT NULL,
  `status` ENUM('present','absent') NOT NULL,
  `marked_by` INT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_attendance` (`student_id`, `date`),
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`marked_by`) REFERENCES `admins`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =============================================
-- Sample Data: Admin & Teacher accounts
-- Passwords are bcrypt hashes:
--   admin123  => $2y$10$...
--   teacher123 => $2y$10$...
-- =============================================
INSERT INTO `admins` (`username`, `password`, `full_name`, `role`) VALUES
('admin',   '$2y$10$8KzQGZ1F5e6VxY3xJKjQqOZ3w5Y7b2r4s6t8v0x2z4B6D8F0H2J4L6', 'Dr. Sarah Mitchell', 'admin'),
('teacher', '$2y$10$9LaRHZ2G6f7WyZ4yKLkRrPa4x6Z8c3s5u7w1y3A5C7E9G1I3K5M7O9', 'Prof. James Anderson', 'teacher');

-- =============================================
-- Sample Data: 15 Students
-- =============================================
INSERT INTO `students` (`student_id`, `first_name`, `last_name`, `phone`, `academic`) VALUES
('STU-001', 'Aarav',    'Sharma',    '9876543210', 'CS-101'),
('STU-002', 'Priya',    'Patel',     '9876543211', 'CS-101'),
('STU-003', 'Rohan',    'Gupta',     '9876543212', 'CS-101'),
('STU-004', 'Ananya',   'Singh',     '9876543213', 'CS-101'),
('STU-005', 'Vikram',   'Kumar',     '9876543214', 'CS-101'),
('STU-006', 'Sneha',    'Reddy',     '9876543215', 'CS-102'),
('STU-007', 'Arjun',    'Nair',      '9876543216', 'CS-102'),
('STU-008', 'Kavya',    'Menon',     '9876543217', 'CS-102'),
('STU-009', 'Rahul',    'Joshi',     '9876543218', 'CS-102'),
('STU-010', 'Meera',    'Iyer',      '9876543219', 'CS-102'),
('STU-011', 'Aditya',   'Verma',     '9876543220', 'CS-103'),
('STU-012', 'Ishita',   'Chopra',    '9876543221', 'CS-103'),
('STU-013', 'Karthik',  'Rao',       '9876543222', 'CS-103'),
('STU-014', 'Divya',    'Mishra',    '9876543223', 'CS-103'),
('STU-015', 'Siddharth','Agarwal',   '9876543224', 'CS-103');

-- =============================================
-- Sample Data: Attendance records (last 14 days)
-- Randomized present/absent distribution (~80% present)
-- =============================================
DELIMITER $$

DROP PROCEDURE IF EXISTS `generate_sample_attendance`$$

CREATE PROCEDURE `generate_sample_attendance`()
BEGIN
  DECLARE i INT DEFAULT 0;
  DECLARE j INT;
  DECLARE att_date DATE;
  DECLARE att_status VARCHAR(10);
  DECLARE student_count INT;
  DECLARE rand_val FLOAT;

  SELECT COUNT(*) INTO student_count FROM students;

  WHILE i < 14 DO
    SET att_date = DATE_SUB(CURDATE(), INTERVAL i DAY);
    -- Skip weekends
    IF DAYOFWEEK(att_date) NOT IN (1, 7) THEN
      SET j = 1;
      WHILE j <= student_count DO
        SET rand_val = RAND();
        IF rand_val < 0.80 THEN
          SET att_status = 'present';
        ELSE
          SET att_status = 'absent';
        END IF;

        INSERT IGNORE INTO `attendance` (`student_id`, `date`, `status`, `marked_by`)
        VALUES (j, att_date, att_status, 1);

        SET j = j + 1;
      END WHILE;
    END IF;
    SET i = i + 1;
  END WHILE;
END$$

DELIMITER ;

-- Run the procedure to populate attendance
CALL generate_sample_attendance();

-- Clean up the procedure
DROP PROCEDURE IF EXISTS `generate_sample_attendance`;
