-- ====================================================================
-- STUDHIVE — EXISTING DATABASE UPGRADE MIGRATION
-- Purpose: Safely upgrades an existing SkillSync database to StudHive
-- Safety: 100% ADDITIVE. Preserves all users, passwords, sessions,
--         messages, exchanges, skills, and historical records.
-- ====================================================================

SET FOREIGN_KEY_CHECKS = 0;

-- --------------------------------------------------------------------
-- STEP 1: Baseline Reconciliation (Phase 1 Additions)
-- --------------------------------------------------------------------

-- Safe addition of profile_image and timezone to users table
SET @col_exists = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'profile_image');
SET @sql_users_img = IF(@col_exists = 0, 'ALTER TABLE `users` ADD COLUMN `profile_image` VARCHAR(255) NULL AFTER `bio`', 'SELECT 1');
PREPARE stmt FROM @sql_users_img; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'timezone');
SET @sql_users_tz = IF(@col_exists = 0, 'ALTER TABLE `users` ADD COLUMN `timezone` VARCHAR(50) DEFAULT \'UTC\' AFTER `profile_image`', 'SELECT 1');
PREPARE stmt FROM @sql_users_tz; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Safe addition of timezone columns to sessions table
SET @col_exists = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sessions' AND COLUMN_NAME = 'canonical_start_utc');
SET @sql_sess_utc = IF(@col_exists = 0, 'ALTER TABLE `sessions` ADD COLUMN `canonical_start_utc` DATETIME NULL AFTER `duration`', 'SELECT 1');
PREPARE stmt FROM @sql_sess_utc; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sessions' AND COLUMN_NAME = 'creator_timezone');
SET @sql_sess_tz = IF(@col_exists = 0, 'ALTER TABLE `sessions` ADD COLUMN `creator_timezone` VARCHAR(50) DEFAULT \'UTC\' AFTER `canonical_start_utc`', 'SELECT 1');
PREPARE stmt FROM @sql_sess_tz; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Create announcement_views if missing
CREATE TABLE IF NOT EXISTS `announcement_views` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `announcement_id` INT NOT NULL,
    `user_id` INT NOT NULL,
    `viewed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uq_announcement_user` (`announcement_id`, `user_id`),
    CONSTRAINT `fk_av_announcement` FOREIGN KEY (`announcement_id`) REFERENCES `announcements` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_av_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------
-- STEP 2: Academic Subjects & Learning Tables (Phase 2 Additions)
-- --------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `subjects` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL UNIQUE,
    `description` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `subjects` (`id`, `name`, `description`) VALUES
(1, 'Python Programming', 'Syntax, data structures, loops, functions, OOP, and scripting in Python.'),
(2, 'Web Development', 'HTML5, CSS3, JavaScript, DOM manipulation, responsive layouts, and modern web APIs.'),
(3, 'Data Structures & Algorithms', 'Arrays, linked lists, stacks, queues, trees, graphs, sorting, and Big-O notation.'),
(4, 'Database Systems (SQL)', 'Relational database modeling, SQL queries, normalization, indexing, and transactions.'),
(5, 'Java Programming', 'Object-oriented programming, classes, inheritance, interfaces, and Java collections.'),
(6, 'Computer Networks', 'OSI model, TCP/IP, routing, HTTP/HTTPS, DNS, and socket programming.'),
(7, 'Operating Systems', 'Processes, threads, CPU scheduling, memory management, and file systems.'),
(8, 'AI & Machine Learning', 'Fundamentals of artificial intelligence, machine learning workflows, and neural networks.'),
(9, 'Ai Automation', 'Workflows, automated tasks, and integration pipelines.');

CREATE TABLE IF NOT EXISTS `learning_problems` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `subject_id` INT NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `description` TEXT NOT NULL,
    `difficulty` ENUM('Beginner', 'Intermediate', 'Advanced') NOT NULL DEFAULT 'Beginner',
    `code_snippet` TEXT NULL,
    `resource_url` VARCHAR(500) NULL,
    `status` ENUM('open', 'resolved') NOT NULL DEFAULT 'open',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_lp_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_lp_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE RESTRICT,
    INDEX `idx_lp_user` (`user_id`),
    INDEX `idx_lp_subject` (`subject_id`),
    INDEX `idx_lp_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `problem_responses` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `problem_id` INT NOT NULL,
    `user_id` INT NOT NULL,
    `response_text` TEXT NOT NULL,
    `code_snippet` TEXT NULL,
    `resource_url` VARCHAR(500) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_pr_problem` FOREIGN KEY (`problem_id`) REFERENCES `learning_problems` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_pr_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    INDEX `idx_pr_problem` (`problem_id`),
    INDEX `idx_pr_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `contributions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `subject_id` INT NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `content` TEXT NOT NULL,
    `code_snippet` TEXT NULL,
    `resource_url` VARCHAR(500) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_contrib_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_contrib_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE RESTRICT,
    INDEX `idx_contrib_user` (`user_id`),
    INDEX `idx_contrib_subject` (`subject_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------
-- STEP 3: Study Together Tables (Phase 3 Additions)
-- --------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `study_groups` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `creator_id` INT NOT NULL,
    `subject_id` INT NOT NULL,
    `name` VARCHAR(150) NOT NULL,
    `description` TEXT NOT NULL,
    `visibility` ENUM('public', 'private') NOT NULL DEFAULT 'public',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_sg_creator` FOREIGN KEY (`creator_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_sg_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE RESTRICT,
    INDEX `idx_sg_subject` (`subject_id`),
    INDEX `idx_sg_creator` (`creator_id`),
    INDEX `idx_sg_visibility` (`visibility`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `group_members` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `group_id` INT NOT NULL,
    `user_id` INT NOT NULL,
    `role` ENUM('owner', 'member') NOT NULL DEFAULT 'member',
    `status` ENUM('active', 'pending') NOT NULL DEFAULT 'active',
    `joined_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uq_group_user` (`group_id`, `user_id`),
    CONSTRAINT `fk_gm_group` FOREIGN KEY (`group_id`) REFERENCES `study_groups` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_gm_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    INDEX `idx_gm_group` (`group_id`),
    INDEX `idx_gm_user` (`user_id`),
    INDEX `idx_gm_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `group_posts` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `group_id` INT NOT NULL,
    `user_id` INT NOT NULL,
    `content` TEXT NOT NULL,
    `resource_url` VARCHAR(500) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_gp_group` FOREIGN KEY (`group_id`) REFERENCES `study_groups` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_gp_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    INDEX `idx_gp_group` (`group_id`),
    INDEX `idx_gp_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `group_comments` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `post_id` INT NOT NULL,
    `user_id` INT NOT NULL,
    `comment` TEXT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_gc_post` FOREIGN KEY (`post_id`) REFERENCES `group_posts` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_gc_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    INDEX `idx_gc_post` (`post_id`),
    INDEX `idx_gc_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
