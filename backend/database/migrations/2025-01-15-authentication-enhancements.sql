-- ========================================
-- AUTHENTICATION ENHANCEMENTS MIGRATION
-- Date: 2025-01-15
-- Purpose: Add email-based authentication, OTP verification, and password reset functionality
-- ========================================

-- 1. Modify users table - Add email, first_login, email_verified columns
ALTER TABLE `users` 
ADD COLUMN `email` VARCHAR(255) UNIQUE NOT NULL AFTER `username`,
ADD COLUMN `first_login` TINYINT(1) DEFAULT 1 COMMENT 'Flag to check if user is logging in for first time',
ADD COLUMN `email_verified` TINYINT(1) DEFAULT 0 COMMENT 'Flag to check if email is verified via OTP',
ADD COLUMN `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
ADD COLUMN `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
ADD INDEX `idx_email` (`email`);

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

-- Note: After running this migration, you need to:
-- 1. Update existing users to have email addresses
-- 2. Set first_login = 0 for existing users (so they don't need OTP verification)
-- Example: UPDATE users SET email = CONCAT(username, '@ascot.edu.ph'), first_login = 0 WHERE email IS NULL;
