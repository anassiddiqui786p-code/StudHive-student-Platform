USE skillsync_db;

-- 1. Ensure all existing users are verified so none are locked out
UPDATE users 
SET is_verified = 1, 
    otp_code = NULL, 
    otp_expires_at = NULL;

-- 2. Modify default value of is_verified to 1 for direct authentication
ALTER TABLE users 
MODIFY COLUMN is_verified TINYINT(1) DEFAULT 1;

