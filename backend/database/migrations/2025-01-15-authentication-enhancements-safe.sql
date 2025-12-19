-- ========================================
-- AUTHENTICATION ENHANCEMENTS MIGRATION (SAFE VERSION)
-- Date: 2025-01-15
-- Purpose: Add email-based authentication, OTP verification, and password reset functionality
-- ========================================

-- 1. Modify users table - Add email, first_login, email_verified columns (if not exists)
SET @email_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = 'new_ascotinv_db' AND TABLE_NAME = 'users' AND COLUMN_NAME = 'email');
SET @first_login_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = 'new_ascotinv_db' AND TABLE_NAME = 'users' AND COLUMN_NAME = 'first_login');
SET @email_verified_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = 'new_ascotinv_db' AND TABLE_NAME = 'users' AND COLUMN_NAME = 'email_verified');
SET @user_created_at_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = 'new_ascotinv_db' AND TABLE_NAME = 'users' AND COLUMN_NAME = 'created_at');
SET @user_updated_at_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = 'new_ascotinv_db' AND TABLE_NAME = 'users' AND COLUMN_NAME = 'updated_at');

-- Add email column
SET @sql = IF(@email_exists = 0, 
    'ALTER TABLE `users` ADD COLUMN `email` VARCHAR(255) UNIQUE NULL AFTER `username`, ADD INDEX `idx_email` (`email`);',
    'SELECT "Column email already exists" AS msg;');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add first_login column
SET @sql = IF(@first_login_exists = 0, 
    'ALTER TABLE `users` ADD COLUMN `first_login` TINYINT(1) DEFAULT 1 COMMENT "Flag to check if user is logging in for first time";',
    'SELECT "Column first_login already exists" AS msg;');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add email_verified column
SET @sql = IF(@email_verified_exists = 0, 
    'ALTER TABLE `users` ADD COLUMN `email_verified` TINYINT(1) DEFAULT 0 COMMENT "Flag to check if email is verified via OTP";',
    'SELECT "Column email_verified already exists" AS msg;');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add created_at column (skip if already exists from previous schema)
SET @sql = IF(@user_created_at_exists = 0, 
    'ALTER TABLE `users` ADD COLUMN `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP;',
    'SELECT "Column created_at already exists" AS msg;');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add updated_at column
SET @sql = IF(@user_updated_at_exists = 0, 
    'ALTER TABLE `users` ADD COLUMN `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;',
    'SELECT "Column updated_at already exists" AS msg;');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 2. Create user_otps table for OTP verification
CREATE TABLE IF NOT EXISTS `user_otps` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL,
    `email` VARCHAR(255) NOT NULL,
    `otp_code` VARCHAR(6) NOT NULL,
    `purpose` ENUM('email_verification', 'password_reset', 'first_login') DEFAULT 'first_login',
    `expires_at` TIMESTAMP NOT NULL,
    `verified` TINYINT(1) DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_email` (`email`),
    INDEX `idx_otp_code` (`otp_code`),
    INDEX `idx_user_id` (`user_id`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 3. Create password_reset_tokens table for forgot password functionality
CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `email` VARCHAR(255) NOT NULL,
    `token` VARCHAR(255) NOT NULL UNIQUE,
    `expires_at` TIMESTAMP NOT NULL,
    `used` TINYINT(1) DEFAULT 0,
    `used_at` TIMESTAMP NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_email` (`email`),
    INDEX `idx_token` (`token`),
    INDEX `idx_expires_at` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 4. Create user_login_history table for audit trail
CREATE TABLE IF NOT EXISTS `user_login_history` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL,
    `email` VARCHAR(255) NOT NULL,
    `login_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `ip_address` VARCHAR(45),
    `user_agent` TEXT,
    `status` ENUM('success', 'failed', 'otp_pending') DEFAULT 'success',
    INDEX `idx_user_id` (`user_id`),
    INDEX `idx_email` (`email`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 5. Update existing users with email addresses and mark as already verified
UPDATE `users` 
SET `email` = CONCAT(username, '@ascot.edu.ph'), 
    `first_login` = 0, 
    `email_verified` = 1 
WHERE `email` IS NULL OR `email` = '';

SELECT 'Migration completed successfully!' AS status;
