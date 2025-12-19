-- Create property_tags table to store individual property numbers for each quantity unit
CREATE TABLE IF NOT EXISTS `property_tags` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `property_number` VARCHAR(50) NOT NULL UNIQUE,
    `item_type` ENUM('ics', 'par') NOT NULL COMMENT 'Type of item - ICS or PAR',
    `item_id` INT NOT NULL COMMENT 'ID from ics_items or par_items table',
    `request_id` INT NOT NULL COMMENT 'Purchase request ID',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_property_number` (`property_number`),
    INDEX `idx_item_type_id` (`item_type`, `item_id`),
    INDEX `idx_request_id` (`request_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
