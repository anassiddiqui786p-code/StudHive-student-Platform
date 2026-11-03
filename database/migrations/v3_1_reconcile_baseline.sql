-- ============================================================================
-- StudHive / SkillSync — Database Baseline Reconciliation Migration
-- File: v3_1_reconcile_baseline.sql
-- ============================================================================
-- Purpose:
--   Synchronizes the repository migration history with the actual running database.
--   Formally establishes the untracked schema elements that were added during v2/v3
--   development (profile images, timezone preferences, canonical UTC session times,
--   and announcement viewing history).
--
-- Safety Guarantees:
--   - 100% NON-DESTRUCTIVE: Uses ADD COLUMN IF NOT EXISTS and CREATE TABLE IF NOT EXISTS.
--   - IDEMPOTENT: Safe to execute multiple times without error or duplicates.
--   - PRESERVES ALL DATA: Zero rows deleted, zero tables dropped, zero foreign keys broken.
--
-- Pre-Migration Backup Instructions (XAMPP):
--   mysqldump -u root skillsync_db > backup_skillsync_db_phase1.sql
--
-- Post-Migration Verification Queries:
--   SHOW COLUMNS FROM users LIKE 'profile_image';
--   SHOW COLUMNS FROM users LIKE 'timezone';
--   SHOW COLUMNS FROM sessions LIKE 'canonical_start_utc';
--   SHOW COLUMNS FROM sessions LIKE 'creator_timezone';
--   SHOW TABLES LIKE 'announcement_views';
-- ============================================================================

USE skillsync_db;

-- 1. Ensure user profile image and timezone preference columns exist
ALTER TABLE users 
ADD COLUMN IF NOT EXISTS profile_image VARCHAR(255) NULL AFTER bio,
ADD COLUMN IF NOT EXISTS timezone VARCHAR(64) NULL AFTER status;

-- 2. Ensure session canonical UTC timestamp and creator timezone columns exist
ALTER TABLE sessions
ADD COLUMN IF NOT EXISTS canonical_start_utc DATETIME NULL AFTER proposed_time,
ADD COLUMN IF NOT EXISTS creator_timezone VARCHAR(64) NULL AFTER canonical_start_utc;

-- 3. Ensure announcement_views tracking table exists
CREATE TABLE IF NOT EXISTS announcement_views (
    user_id INT(11) NOT NULL,
    announcement_id INT(11) NOT NULL,
    viewed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, announcement_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

