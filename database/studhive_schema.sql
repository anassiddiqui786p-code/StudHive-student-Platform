-- ====================================================================
-- STUDHIVE — STUDENT PEER LEARNING PLATFORM
-- Unified Fresh Installation Schema (BCA Final Release)
-- Target Database: MariaDB / MySQL (XAMPP on Windows)
-- Character Set: utf8mb4 | Collation: utf8mb4_unicode_ci
-- ====================================================================
--
-- CRITICAL DATABASE SAFETY NOTICE:
-- 1. This schema is strictly NON-DESTRUCTIVE.
-- 2. It contains ZERO "DROP TABLE" statements.
-- 3. All tables use "CREATE TABLE IF NOT EXISTS".
-- 4. All seed data uses "INSERT IGNORE INTO".
-- 5. It will NEVER overwrite, truncate, or drop existing data if executed.
--
-- EXACT TABLE INVENTORY (20 TABLES TOTAL):
-- A. 15 Active StudHive Tables:
--    1. users               6. study_groups        11. notifications
--    2. subjects            7. group_members       12. announcements
--    3. learning_problems   8. group_posts         13. announcement_views
--    4. problem_responses   9. group_comments      14. reports
--    5. contributions      10. messages            15. audit_logs
-- B. 5 Historical Compatibility Tables (Preserves Legacy SkillSync entities):
--   16. skills             18. requirement_offers  20. sessions
--   17. requirements       19. exchanges
--
-- DEPLOYMENT INSTRUCTIONS:
-- For fresh installation, create a new empty database in phpMyAdmin:
--   CREATE DATABASE IF NOT EXISTS `studhive_db`
--     CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
--   USE `studhive_db`;
-- Then import this SQL file.
--
-- For upgrading an existing database, refer to `database/upgrade_existing_db.sql`.
-- ====================================================================

SET FOREIGN_KEY_CHECKS = 0;

-- --------------------------------------------------------------------
-- 1. USERS TABLE (Active StudHive Entity 1/15)
-- Stores student accounts, administrator profiles, roles, and settings
-- --------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `bio` TEXT NULL,
    `profile_image` VARCHAR(255) NULL,
    `timezone` VARCHAR(50) DEFAULT 'UTC',
    `role` ENUM('student', 'admin', 'super_admin') DEFAULT 'student',
    `is_verified` TINYINT(1) DEFAULT 1,
    `status` ENUM('Active', 'Suspended') DEFAULT 'Active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_users_email` (`email`),
    INDEX `idx_users_role` (`role`),
    INDEX `idx_users_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------
-- 2. ACADEMIC SUBJECTS TABLE (Active StudHive Entity 2/15)
-- Curated academic course categories for the three learning pillars
-- --------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `subjects` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL UNIQUE,
    `description` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------
-- 3. PILLAR 1: LEARNING PROBLEMS (Active StudHive Entity 3/15)
-- Student-posted specific coding & academic queries
-- --------------------------------------------------------------------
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

-- --------------------------------------------------------------------
-- 4. PILLAR 1: PROBLEM RESPONSES (Active StudHive Entity 4/15)
-- Peer-provided answers, code solutions, and explanations
-- --------------------------------------------------------------------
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

-- --------------------------------------------------------------------
-- 5. PILLAR 2: KNOWLEDGE CONTRIBUTIONS (Active StudHive Entity 5/15)
-- Freely shared study notes, cheat sheets, and tutorial guides
-- --------------------------------------------------------------------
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
-- 6. PILLAR 3: STUDY GROUPS (Active StudHive Entity 6/15)
-- Collaborative academic circles formed around subjects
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

-- --------------------------------------------------------------------
-- 7. PILLAR 3: GROUP MEMBERSHIPS (Active StudHive Entity 7/15)
-- Member participation tracking, roles, and private approvals
-- --------------------------------------------------------------------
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

-- --------------------------------------------------------------------
-- 8. PILLAR 3: GROUP POSTS (Active StudHive Entity 8/15)
-- Discussion threads, questions, and notes posted within study groups
-- --------------------------------------------------------------------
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

-- --------------------------------------------------------------------
-- 9. PILLAR 3: GROUP COMMENTS (Active StudHive Entity 9/15)
-- Threaded peer discussions replying to specific group posts
-- --------------------------------------------------------------------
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

-- --------------------------------------------------------------------
-- 10. DIRECT MESSAGES (Active StudHive Entity 10/15)
-- Private student-to-student academic messaging
-- --------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `messages` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `sender_id` INT NOT NULL,
    `receiver_id` INT NOT NULL,
    `message` TEXT NOT NULL,
    `is_read` TINYINT(1) DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_msg_sender` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_msg_receiver` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    INDEX `idx_msg_users` (`sender_id`, `receiver_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------
-- 11. NOTIFICATIONS (Active StudHive Entity 11/15)
-- In-app alert dispatching for group approvals, replies, and messages
-- --------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `notifications` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `type` VARCHAR(50) NOT NULL,
    `message` TEXT NOT NULL,
    `is_read` TINYINT(1) DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    INDEX `idx_notif_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------
-- 12. CAMPUS ANNOUNCEMENTS & VIEWS (Active StudHive Entities 12 & 13/15)
-- Broadcast announcements from platform administrators
-- --------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `announcements` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(255) NOT NULL,
    `content` TEXT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
-- 13. CONTENT REPORTS (Active StudHive Entity 14/15)
-- Flagged content queue for moderation review
-- --------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `reports` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `reporter_id` INT NOT NULL,
    `reported_user_id` INT NULL,
    `reason` TEXT NOT NULL,
    `status` ENUM('Pending', 'Reviewed', 'Dismissed') DEFAULT 'Pending',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_rep_reporter` FOREIGN KEY (`reporter_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_rep_reported` FOREIGN KEY (`reported_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------
-- 14. ADMINISTRATIVE AUDIT LOGS (Active StudHive Entity 15/15)
-- Immutable log of moderation, status toggling, and administrative actions
-- --------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `audit_logs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `admin_id` INT NOT NULL,
    `action` VARCHAR(255) NOT NULL,
    `target_type` VARCHAR(100) NULL,
    `target_id` INT NULL,
    `reason` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_audit_admin` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    INDEX `idx_audit_admin` (`admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ====================================================================
-- HISTORICAL COMPATIBILITY TABLES (Entities 16 to 20 of 20)
-- Preserves backwards compatibility with legacy SkillSync routes & schema
-- ====================================================================

-- 15. SKILLS CATALOG (Historical Compatibility Entity 1/5)
CREATE TABLE IF NOT EXISTS `skills` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `skill_name` VARCHAR(100) NOT NULL,
    `description` TEXT,
    `level` ENUM('Basic', 'Intermediate', 'Pro') NOT NULL DEFAULT 'Intermediate',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_skills_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 16. REQUIREMENTS (Historical Compatibility Entity 2/5)
CREATE TABLE IF NOT EXISTS `requirements` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `want_to_learn` VARCHAR(100) NOT NULL,
    `description` TEXT,
    `status` ENUM('Active', 'Fulfilled') DEFAULT 'Active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_req_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 17. REQUIREMENT OFFERS (Historical Compatibility Entity 3/5)
CREATE TABLE IF NOT EXISTS `requirement_offers` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `requirement_id` INT NOT NULL,
    `skill_id` INT NOT NULL,
    CONSTRAINT `fk_ro_req` FOREIGN KEY (`requirement_id`) REFERENCES `requirements` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ro_skill` FOREIGN KEY (`skill_id`) REFERENCES `skills` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 18. EXCHANGES (Historical Compatibility Entity 4/5)
CREATE TABLE IF NOT EXISTS `exchanges` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `sender_id` INT NOT NULL,
    `receiver_id` INT NOT NULL,
    `requirement_id` INT NULL,
    `offer_skill_id` INT NOT NULL,
    `learn_skill_name` VARCHAR(100) NOT NULL,
    `message` TEXT,
    `status` ENUM('Pending', 'Active', 'Completed', 'Rejected') DEFAULT 'Pending',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_ex_sender` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ex_receiver` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ex_req` FOREIGN KEY (`requirement_id`) REFERENCES `requirements` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_ex_skill` FOREIGN KEY (`offer_skill_id`) REFERENCES `skills` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 19. SESSIONS (Historical Compatibility Entity 5/5)
CREATE TABLE IF NOT EXISTS `sessions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `exchange_id` INT NOT NULL,
    `proposed_by` INT NOT NULL,
    `proposed_date` DATE NOT NULL,
    `proposed_time` TIME NOT NULL,
    `meeting_link` VARCHAR(255) NULL,
    `duration_minutes` INT DEFAULT 60,
    `canonical_start_utc` DATETIME NULL,
    `creator_timezone` VARCHAR(50) DEFAULT 'UTC',
    `status` ENUM('Proposed', 'Confirmed', 'Completed', 'Cancelled') DEFAULT 'Proposed',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_sess_exchange` FOREIGN KEY (`exchange_id`) REFERENCES `exchanges` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ====================================================================
-- DEFAULT SEED DATA (Non-Destructive INSERT IGNORE)
-- ====================================================================

-- 1. Academic Subjects Catalog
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

-- 2. Initial Setup Administrator Account
-- SECURITY NOTICE: The administrator must update their password upon first login in profile.php.
INSERT IGNORE INTO `users` (`id`, `name`, `email`, `password`, `bio`, `timezone`, `role`, `is_verified`, `status`) VALUES
(1, 'System Administrator', 'admin@studhive.edu', '$2y$10$Di4DuJNxHMUF5DzSDln4Fev/FOh2iHTlbGjlizM/v86rmb3XJ2qXa', 'Initial setup administrator account. Change password upon first login.', 'UTC', 'super_admin', 1, 'Active');
